<?php
// company/recharge_process.php — Customer Recharge Execution Logic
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

// Ensure correct timezone context
$company_row = $db->query("SELECT timezone FROM companies WHERE id = ?", [$company_id])->getRowArray();
$company_tz = !empty($company_row['timezone']) ? $company_row['timezone'] : (!empty($_SESSION['timezone']) ? $_SESSION['timezone'] : 'Asia/Dhaka');
date_default_timezone_set($company_tz);

$customer_user  = trim($_POST['customer_user'] ?? '');
$profile_direct = trim($_POST['profile_direct'] ?? '');
$payment_status = trim($_POST['payment_status'] ?? 'paid');
$action_purpose = trim($_POST['action_purpose'] ?? 'activate');
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$default_target = !empty($referer) ? $referer : (!empty($redirect_to) ? base_url('company/' . ltrim($redirect_to, '/')) : base_url('company/customers'));

$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

if (empty($customer_user) || empty($profile_direct)) {
    $err = "Customer username and profile plan are required.";
    $_SESSION['flash_error'] = $err;
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $err]);
        exit;
    }
    header("Location: " . $default_target);
    exit;
}

// Fetch Customer
$customer = $db->query("SELECT * FROM users WHERE username = ? AND company_id = ? AND role = 'customer'", [$customer_user, $company_id])->getRowArray();

if (!$customer) {
    $err = "Customer {$customer_user} not found.";
    $_SESSION['flash_error'] = $err;
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $err]);
        exit;
    }
    header("Location: " . $default_target);
    exit;
}

// Fetch Profile Details
$v_profile = $db->query("SELECT * FROM voucher_profiles WHERE name = ? AND company_id = ?", [$profile_direct, $company_id])->getRowArray();
if (!$v_profile) {
    $v_profile = $db->query("SELECT * FROM voucher_profiles WHERE company_id = ? AND (name LIKE ? OR mikrotik_profile = ?)", [$company_id, $profile_direct, $profile_direct])->getRowArray();
}

$validity = trim($v_profile['validity'] ?? '30d');
$price      = (float)($v_profile['price'] ?? 0);
$service_tp = $v_profile['type'] ?? $customer['connection_type'] ?? 'pppoe';
$mt_profile = $v_profile['mikrotik_profile'] ?? $profile_direct;

// Calculate New Expiry Date
$current_expiry = (!empty($customer['expiry_date']) && $customer['expiry_date'] !== '0000-00-00 00:00:00') ? strtotime($customer['expiry_date']) : time();
$base_time      = ($current_expiry > time()) ? $current_expiry : time();

// Robust validity string parsing (handles "30d", "30 Days", "1M", "1 Month", "12h", etc.)
if (preg_match('/^(\d+)\s*([a-zA-Z]+)?$/', $validity, $matches)) {
    $val = (int)$matches[1];
    $unit_str = strtolower($matches[2] ?? 'd');
    
    if (strpos($unit_str, 'h') === 0) {
        $new_expiry_ts = $base_time + ($val * 3600);
    } elseif (strpos($unit_str, 'w') === 0) {
        $new_expiry_ts = $base_time + ($val * 604800);
    } elseif ($unit_str === 'm' || strpos($unit_str, 'mo') === 0) {
        $new_expiry_ts = strtotime("+$val month", $base_time);
    } elseif (strpos($unit_str, 'min') === 0) {
        $new_expiry_ts = $base_time + ($val * 60);
    } else {
        // Default Days
        $new_expiry_ts = $base_time + ($val * 86400);
    }
} else {
    $new_expiry_ts = strtotime("+1 month", $base_time);
}

$new_expiry_str = date("Y-m-d H:i:s", $new_expiry_ts);
$expiry_display = date("Y-m-d", $new_expiry_ts);
$now_str        = date("Y-m-d H:i:s");

// Update Customer Record
$db->query("UPDATE users SET expiry_date = ?, status = 'active', sync_required = 1 WHERE id = ?", [
    $new_expiry_str,
    $customer['id']
]);

// Record Sale Transaction
try {
    $db->query("INSERT INTO sales (company_id, reseller, customer, profile, price, cost_price, service_type, payment_status, comment, date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
        $company_id,
        'Company Admin (' . ($_SESSION['username'] ?? 'Admin') . ')',
        $customer_user,
        $profile_direct,
        $price,
        $price,
        $service_tp,
        $payment_status,
        "Admin Recharged until {$expiry_display}",
        $now_str
    ]);
} catch (\Throwable $e) {}

// Background Sync to MikroTik Router if available
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
$routeros_file = file_exists($project_root . 'includes/RouterosAPI.php') ? $project_root . 'includes/RouterosAPI.php' : (file_exists($project_root . 'includes/routeros_api.class.php') ? $project_root . 'includes/routeros_api.class.php' : null);

if ($routeros_file) {
    require_once $routeros_file;
    $r_id = $customer['router_id'] ?? null;
    $router = null;
    if ($r_id) {
        $router = $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$r_id, $company_id])->getRowArray();
    }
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
                $path = (strtolower($service_tp) === 'hotspot') ? "/ip/hotspot/user" : "/ppp/secret";
                $get_user = $API->comm($path . "/print", ["?name" => $customer_user]);
                if (isset($get_user[0])) {
                    $API->comm($path . "/set", [
                        ".id"      => $get_user[0]['.id'],
                        "profile"  => $mt_profile,
                        "disabled" => "no",
                        "comment"  => "Exp: {$expiry_display} | Admin Recharge"
                    ]);

                    // Instantly kick active session so user reconnects with updated profile/speed
                    $active_path = (strtolower($service_tp) === 'hotspot') ? "/ip/hotspot/active" : "/ppp/active";
                    $active_users = $API->comm($active_path . "/print", ["?name" => $customer_user]);
                    if (!empty($active_users)) {
                        foreach ($active_users as $act_u) {
                            if (isset($act_u['.id'])) {
                                $API->comm($active_path . "/remove", [".id" => $act_u['.id']]);
                            }
                        }
                    }
                }
                $API->disconnect();
                $db->query("UPDATE users SET sync_required = 0 WHERE id = ?", [$customer['id']]);
            }
        }
    }
}

// Send Recharge Confirmation SMS
if (file_exists($project_root . 'includes/sms_helper.php')) {
    require_once $project_root . 'includes/sms_helper.php';
}
if (class_exists('SMSHelper')) {
    try {
        SMSHelper::sendRechargeSMS($customer['id'], $price, $new_expiry_str, $profile_direct);
    } catch (\Throwable $sms_e) {
        error_log("Recharge SMS Error: " . $sms_e->getMessage());
    }
}

$msg = "Customer {$customer_user} successfully recharged until {$expiry_display}!";
$_SESSION['flash_success'] = $msg;

// Check if request is AJAX
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

if ($is_ajax) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => $msg,
        'expiry_date' => $expiry_display
    ]);
    exit;
}

// Redirect back to referring page or custom target
$referer = $_SERVER['HTTP_REFERER'] ?? '';
if (!empty($referer)) {
    $target_url = $referer;
} elseif (!empty($redirect_to)) {
    $target_url = (strpos($redirect_to, 'http') === 0) ? $redirect_to : base_url('company/' . ltrim($redirect_to, '/'));
} else {
    $target_url = base_url('company/customers');
}

header("Location: " . $target_url);
exit;