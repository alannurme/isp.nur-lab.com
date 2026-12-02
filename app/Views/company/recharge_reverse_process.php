<?php
// company/recharge_reverse_process.php — Customer Recharge Reversal Execution Logic
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_logged_in']) || !in_array($_SESSION['role'] ?? '', ['company_admin', 'manager', 'admin', 'superadmin'])) {
    header("Location: " . (function_exists('base_url') ? base_url('login') : "../index.php"));
    exit;
}

$db = \Config\Database::connect();
$session = session();
$company_id = $_SESSION['company_id'] ?? null;

if (!$company_id) {
    die("Company ID not found in session.");
}

$sale_id = intval($_POST['sale_id'] ?? 0);
$reason  = trim($_POST['reason'] ?? '');
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$default_target = !empty($referer) ? $referer : (function_exists('base_url') ? base_url('company/recharge_history') : 'recharge_history.php');

$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

if (empty($sale_id)) {
    $err = "Sale ID is required to reverse recharge.";
    $_SESSION['flash_error'] = $err;
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $err]);
        exit;
    }
    header("Location: " . $default_target);
    exit;
}

// Fetch Sale Record
$sale = $db->query("SELECT * FROM sales WHERE id = ? AND company_id = ?", [$sale_id, $company_id])->getRowArray();

if (!$sale) {
    $err = "Recharge transaction #{$sale_id} not found.";
    $_SESSION['flash_error'] = $err;
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $err]);
        exit;
    }
    header("Location: " . $default_target);
    exit;
}

if (!empty($sale['reversed'])) {
    $err = "This recharge transaction has already been reversed.";
    $_SESSION['flash_error'] = $err;
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $err]);
        exit;
    }
    header("Location: " . $default_target);
    exit;
}

// Mark sale as reversed
$db->query("UPDATE sales SET reversed = 1, comment = CONCAT(IFNULL(comment, ''), ' | Reversed: ', ?) WHERE id = ?", [
    $reason ?: 'Admin Reversal',
    $sale_id
]);

// Adjust customer expiry date / status if customer exists
if (!empty($sale['customer'])) {
    $customer = $db->query("SELECT * FROM users WHERE username = ? AND company_id = ? AND role = 'customer'", [$sale['customer'], $company_id])->getRowArray();
    if ($customer) {
        $profile_name = $sale['profile'] ?? '';
        $v_profile = $db->query("SELECT * FROM voucher_profiles WHERE name = ? AND company_id = ?", [$profile_name, $company_id])->getRowArray();
        $validity = trim($v_profile['validity'] ?? '30d');
        
        $current_expiry = (!empty($customer['expiry_date']) && $customer['expiry_date'] !== '0000-00-00 00:00:00') ? strtotime($customer['expiry_date']) : time();
        
        // Subtract validity
        if (preg_match('/^(\d+)\s*([a-zA-Z]+)?$/', $validity, $matches)) {
            $val = (int)$matches[1];
            $unit_str = strtolower($matches[2] ?? 'd');
            if (strpos($unit_str, 'h') === 0) {
                $new_expiry_ts = $current_expiry - ($val * 3600);
            } elseif ($unit_str === 'm' || strpos($unit_str, 'mo') === 0) {
                $new_expiry_ts = strtotime("-$val month", $current_expiry);
            } else {
                $new_expiry_ts = $current_expiry - ($val * 86400);
            }
        } else {
            $new_expiry_ts = strtotime("-1 month", $current_expiry);
        }
        
        $new_expiry_str = date("Y-m-d H:i:s", $new_expiry_ts);
        $new_status     = ($new_expiry_ts > time()) ? 'active' : 'inactive';
        
        $db->query("UPDATE users SET expiry_date = ?, status = ?, sync_required = 1 WHERE id = ?", [
            $new_expiry_str,
            $new_status,
            $customer['id']
        ]);

        // Sync reversal to MikroTik Router
        $project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
        $routeros_file = file_exists($project_root . 'includes/RouterosAPI.php') ? $project_root . 'includes/RouterosAPI.php' : (file_exists($project_root . 'includes/routeros_api.class.php') ? $project_root . 'includes/routeros_api.class.php' : null);
        if ($routeros_file) {
            require_once $routeros_file;
            $r_id = $customer['router_id'] ?? null;
            $router = $r_id ? $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$r_id, $company_id])->getRowArray() : null;
            if (!$router) {
                $router = $db->query("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$company_id])->getRowArray();
            }

            if ($router && class_exists('RouterosAPI')) {
                $port = !empty($router['port']) ? (int)$router['port'] : 8728;
                $probeHost = function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address'];
                $socket = @fsockopen($probeHost, $port, $errno, $errstr, 2);
                if ($socket) {
                    fclose($socket);
                    $API = new \RouterosAPI();
                    $API->port = $port;
                    $API->timeout = 3;
                    if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
                        $service_tp = $customer['connection_type'] ?? 'pppoe';
                        $path = (strtolower($service_tp) === 'hotspot') ? "/ip/hotspot/user" : "/ppp/secret";
                        $get_user = $API->comm($path . "/print", ["?name" => $customer['username']]);
                        if (isset($get_user[0])) {
                            $is_disabled = ($new_status === 'inactive') ? "yes" : "no";
                            $exp_disp = date("Y-m-d", $new_expiry_ts);
                            $API->comm($path . "/set", [
                                ".id"      => $get_user[0]['.id'],
                                "disabled" => $is_disabled,
                                "comment"  => "Exp: {$exp_disp} | Reversed"
                            ]);

                            // Kick active session if expired or status changed
                            $active_path = (strtolower($service_tp) === 'hotspot') ? "/ip/hotspot/active" : "/ppp/active";
                            $active_users = $API->comm($active_path . "/print", ["?name" => $customer['username']]);
                            if (!empty($active_users)) {
                                foreach ($active_users as $act_u) {
                                    if (isset($act_u['.id'])) {
                                        $API->comm($active_path . "/remove", [".id" => $act_u['.id']]);
                                    }
                                }
                            }
                        }
                        $API->disconnect();
                    }
                }
            }
        }
    }
}

$msg = "Recharge transaction #{$sale_id} successfully reversed!";
$_SESSION['flash_success'] = $msg;

if ($is_ajax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => $msg]);
    exit;
}

header("Location: " . $default_target);
exit;