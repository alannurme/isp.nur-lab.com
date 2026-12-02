<?php
// reseller/recharge_process.php — 1:1 Migrated to CodeIgniter 4
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if (!isset($_SESSION["user_logged_in"]) || $_SESSION["role"] != "reseller") {
    echo json_encode(['status' => 'error', 'message' => 'Session expired or unauthorized.']);
    exit;
}

$user = $_SESSION["username"];
$user_id = $_SESSION["user_id"];
$company_id = $_SESSION["company_id"];

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (file_exists($project_root . 'includes/schema.php')) {
    require_once $project_root . 'includes/schema.php';
} elseif (file_exists($project_root . 'backup/includes/schema.php')) {
    require_once $project_root . 'backup/includes/schema.php';
}

if (file_exists($project_root . 'includes/routeros_api.class.php')) {
    require_once $project_root . 'includes/routeros_api.class.php';
} elseif (file_exists($project_root . 'backup/includes/routeros_api.class.php')) {
    require_once $project_root . 'backup/includes/routeros_api.class.php';
}

if (file_exists($project_root . 'includes/sms_helper.php')) {
    require_once $project_root . 'includes/sms_helper.php';
} elseif (file_exists($project_root . 'backup/includes/sms_helper.php')) {
    require_once $project_root . 'backup/includes/sms_helper.php';
}

$db_sq = Database::getInstance();
if (function_exists('initializeSchema')) {
    initializeSchema();
}

// Ensure correct timezone context
$comp_tz = $db_sq->fetchOne("SELECT timezone FROM companies WHERE id = ?", [$company_id]);
$tz = !empty($comp_tz['timezone']) ? $comp_tz['timezone'] : (!empty($_SESSION['timezone']) ? $_SESSION['timezone'] : 'Asia/Dhaka');
date_default_timezone_set($tz);
if (method_exists($db_sq, 'setTimezone')) {
    $db_sq->setTimezone($tz);
}

if (!isset($_POST['customer_user']) || !isset($_POST['entry_type'])) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required input.']);
    exit;
}

$customer_user = $_POST['customer_user'];
$entry_type = $_POST['entry_type'] ?? 'select';
if ($entry_type == 'manual') {
    $voucher_code = $_POST['voucher_code_manual'] ?? '';
} else {
    $voucher_code = $_POST['voucher_code_select'] ?? '';
}

$API = class_exists('RouterosAPI') ? new RouterosAPI() : null;

// 1. Verify Voucher
$v = $db_sq->fetchOne("SELECT * FROM vouchers WHERE code = ? AND status = 'unused' AND assigned_to = ? AND company_id = ?", [$voucher_code, $user, $company_id]);

if (!$v) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid, used, or unassigned voucher!']);
    exit;
}

// 2. Verify Customer (from Local DB first)
$customer = $db_sq->fetchOne("SELECT * FROM users WHERE username = ? AND role = 'customer' AND company_id = ?", [$customer_user, $company_id]);

if (!$customer) {
    // Try Auto-Import from Router
    $router = $db_sq->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
    $imported = false;
    $c_pass = '1234';
    $c_type = 'hotspot';

    if ($router && $API) {
        $API->port = !empty($router['port']) ? $router['port'] : 8728;
        if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
            // Check Hotspot
            $hs = $API->comm("/ip/hotspot/user/print", ["?name" => $customer_user]);
            if (isset($hs[0])) {
                $c_pass = $hs[0]['password'] ?? '1234';
                $c_type = 'hotspot';
                $imported = true;
            } else {
                // Check PPPoE
                $ppp = $API->comm("/ppp/secret/print", ["?name" => $customer_user]);
                if (isset($ppp[0])) {
                    $c_pass = $ppp[0]['password'] ?? '1234';
                    $c_type = 'pppoe';
                    $imported = true;
                }
            }
            $API->disconnect();
        }
    }

    if ($imported) {
        // Create Local User (Auto-Imported)
        $db_sq->exec("INSERT INTO users (company_id, reseller_id, role, username, password, fullname, status, connection_type, router_id) VALUES (?, ?, 'customer', ?, ?, ?, 'active', ?, ?)", [
            $company_id,
            $user_id,
            $customer_user,
            $c_pass,
            'Imported User',
            $c_type,
            $router['id']
        ]);
        // Refetch
        $customer = $db_sq->fetchOne("SELECT * FROM users WHERE username = ? AND role = 'customer' AND company_id = ?", [$customer_user, $company_id]);
    }

    if (!$customer) {
        echo json_encode(['status' => 'error', 'message' => "Customer $customer_user not found in system or router!"]);
        exit;
    }

    // Check if customer was recharged within last 5 minutes
    $five_minutes_ago = date("Y-m-d H:i:s", strtotime("-5 minutes"));
    $recent_recharge = $db_sq->fetchOne("SELECT * FROM sales WHERE customer = ? AND company_id = ? AND date >= ? ORDER BY id DESC LIMIT 1", [
        $customer_user,
        $company_id,
        $five_minutes_ago
    ]);

    if ($recent_recharge) {
        $recharge_time = strtotime($recent_recharge['date']);
        $seconds_ago = time() - $recharge_time;
        $remaining_seconds = 300 - $seconds_ago;
        $remaining_minutes = ceil($remaining_seconds / 60);
        echo json_encode(['status' => 'error', 'message' => "Error: This customer was recharged less than 5 minutes ago. Please wait $remaining_minutes minutes."]);
        exit;
    }
}

// 3. Get Voucher Profile (Mapping & Validation)
$v_profile = $db_sq->fetchOne("SELECT * FROM voucher_profiles WHERE name = ? AND company_id = ?", [$v['profile_name'], $company_id]);

if (!$v_profile) {
    $v_profile = $db_sq->fetchOne("SELECT * FROM voucher_profiles WHERE company_id = ? AND (name LIKE ? OR mikrotik_profile = ?)", [$company_id, $v['profile_name'], $v['profile_name']]);
}

$mt_profile = $v_profile ? $v_profile['mikrotik_profile'] : $v['profile_name'];
$v_type = $v_profile['type'] ?? 'hotspot';

// STRICT TYPE CHECK
$c_type = $customer['connection_type'] ?? 'hotspot';
if ($c_type !== $v_type) {
    echo json_encode(['status' => 'error', 'message' => "Type Mismatch! You cannot use a " . strtoupper($v_type) . " voucher for a " . strtoupper($c_type) . " customer."]);
    exit;
}

// 4. Calculate Expiry
$validity = $v['validity'] ?? ($v_profile['validity'] ?? '30d');
$current_expiry = $customer['expiry_date'] ? strtotime($customer['expiry_date']) : time();
$base_time = ($current_expiry > time()) ? $current_expiry : time();

$unit = substr($validity, -1);
$val = (int) substr($validity, 0, -1);

if ($unit === 'd') $seconds = $val * 86400;
elseif ($unit === 'h') $seconds = $val * 3600;
elseif ($unit === 'm') $seconds = $val * 60;
elseif ($unit === 'w') $seconds = $val * 604800;
else $seconds = 30 * 86400;

$new_expiry_ts = $base_time + $seconds;
if ($unit === 'M') $new_expiry_ts = strtotime("+$val month", $base_time);

// 6. DB Updates FIRST
$new_expiry_str = date("Y-m-d H:i:s", $new_expiry_ts);
$expiry_display = date("Y-m-d", $new_expiry_ts);

// Mark Voucher Used
$db_sq->exec("UPDATE vouchers SET status = 'used', used_by = ?, used_at = ? WHERE id = ?", [
    $customer_user,
    date("Y-m-d H:i:s"),
    $v['id']
]);

// Log Sale
$db_sq->exec("INSERT INTO sales (company_id, reseller, customer, profile, price, cost_price, service_type, voucher_code, comment, date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
    $company_id,
    $user,
    $customer_user,
    $v['profile_name'],
    $v['selling_price'],
    $v['price'],
    $v_type,
    $voucher_code,
    "Recharged until $expiry_display",
    date("Y-m-d H:i:s")
]);

// Mark user with sync required initially
$db_sq->exec("UPDATE users SET expiry_date = ?, status = 'active', sync_required = 1 WHERE id = ?", [
    $new_expiry_str, 
    $customer['id']
]);

// SEND IMMEDIATE RESPONSE
echo json_encode(['status' => 'success', 'message' => "Success! Customer $customer_user recharged until $expiry_display."]);

if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
ignore_user_abort(true);
set_time_limit(60);

// 7. Background MikroTik Sync
$mt_error_msg = "";
$mt_success = false;

$router_id = $customer['router_id'];
if (empty($router_id)) {
    $router = $db_sq->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
    $router_id = $router ? $router['id'] : null;
} else {
    $router = $db_sq->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
}

if ($router && $API) {
    $API->port = !empty($router['port']) ? $router['port'] : 8728;
    if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
        $final_comment = "Exp: $expiry_display | By: $user | V: $voucher_code";
        $conn_type = $customer['connection_type'] ?? 'hotspot';
        $path = ($conn_type === 'hotspot') ? "/ip/hotspot/user" : "/ppp/secret";

        $get_mt = $API->comm($path . "/print", ["?name" => $customer_user]);

        if (isset($get_mt[0])) {
            $set_data = [
                ".id" => $get_mt[0]['.id'],
                "profile" => $mt_profile,
                "disabled" => "no",
                "comment" => $final_comment
            ];
            $response = $API->comm($path . "/set", $set_data);
            $API->comm($path . "/enable", [".id" => $get_mt[0]['.id']]);
        } else {
            $add_data = [
                "name" => trim($customer_user),
                "password" => "", 
                "profile" => $mt_profile,
                "disabled" => "no",
                "comment" => "Re-added: " . $final_comment
            ];
            if ($conn_type === 'pppoe') $add_data["service"] = "pppoe";
            $response = $API->comm($path . "/add", $add_data);
            if (!isset($response['!trap'])) {
                $API->comm($path . "/enable", ["numbers" => trim($customer_user)]);
            }
        }

        if (!isset($response['!trap'])) {
            $mt_success = true;
            if ($conn_type === 'hotspot') {
                $activeH = $API->comm("/ip/hotspot/active/print", ["?user" => $customer_user]);
                foreach ($activeH as $act) { $API->comm("/ip/hotspot/active/remove", [".id" => $act['.id']]); }
            } else {
                $active = $API->comm("/ppp/active/print", ["?name" => $customer_user]);
                foreach ($active as $act) { $API->comm("/ppp/active/remove", [".id" => $act['.id']]); }
            }
        } else {
            $mt_error_msg = $response['!trap'][0]['message'] ?? "MikroTik Sync Error";
        }
        $API->disconnect();
    } else {
        $mt_error_msg = "Could not connect to router.";
    }
} else {
    $mt_error_msg = "No router found.";
}

if ($mt_success) {
    $db_sq->exec("UPDATE users SET sync_required = 0, last_sync_error = NULL WHERE id = ?", [$customer['id']]);
} else {
    $db_sq->exec("UPDATE users SET last_sync_error = ? WHERE id = ?", [$mt_error_msg, $customer['id']]);
}

if (class_exists('SMSHelper')) {
    try {
        SMSHelper::sendRechargeSMS($customer['id'], $v['selling_price'], $new_expiry_str, $v['profile_name']);
    } catch (Exception $sms_e) {
        error_log("Failed to send recharge SMS: " . $sms_e->getMessage());
    }
}
