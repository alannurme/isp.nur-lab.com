<?php
// reseller/api/sync_customers.php — 1:1 Migrated to CodeIgniter 4
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 0);
set_time_limit(600);
ini_set('memory_limit', '256M');

header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || $_SESSION['role'] !== 'reseller') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access.']);
    exit;
}

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../../';
if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (file_exists($project_root . 'includes/routeros_api.class.php')) {
    require_once $project_root . 'includes/routeros_api.class.php';
} elseif (file_exists($project_root . 'backup/includes/routeros_api.class.php')) {
    require_once $project_root . 'backup/includes/routeros_api.class.php';
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
$reseller_id = $_SESSION['user_id'];

// Get the primary company router
$router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$company_id]);

if (!$router) {
    echo json_encode(['success' => false, 'error' => 'No enabled MikroTik router found for this company. Please contact support.']);
    exit;
}

$target_username = $_POST['username'] ?? null;

$where_clause = "u.company_id = ? AND u.reseller_id = ? AND u.role = 'customer'";
$where_params = [$company_id, $reseller_id];

if ($target_username) {
    $where_clause .= " AND u.username = ?";
    $where_params[] = $target_username;
}

$customers = $db->fetchAll(
    "SELECT u.*, 
            (SELECT profile FROM sales 
             WHERE customer = u.username AND company_id = u.company_id AND reversed = 0 
             ORDER BY date DESC LIMIT 1) as latest_profile
     FROM users u 
     WHERE $where_clause",
    $where_params
);

if (empty($customers)) {
    echo json_encode(['success' => false, 'error' => 'You have no customers to sync.']);
    exit;
}

$API = class_exists('RouterosAPI') ? new RouterosAPI() : null;
if (!$API) {
    echo json_encode(['success' => false, 'error' => 'Router API client unavailable.']);
    exit;
}

if (isset($router['port']) && !empty($router['port'])) {
    $API->port = $router['port'];
}

$API->timeout = 10;
$API->attempts = 2;

$probeHost = function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address'];
$socket = @fsockopen($probeHost, !empty($router['port']) ? $router['port'] : $API->port, $errno, $errstr, 4);
if (!$socket) {
    echo json_encode(['success' => false, 'error' => 'Router is currently unreachable. Please check connectivity.']);
    exit;
}
fclose($socket);

if (!$API->connect($router['ip_address'], $router['username'], $router['password'])) {
    echo json_encode(['success' => false, 'error' => 'Could not connect to MikroTik router. Contact admin.']);
    exit;
}

$success_count = 0;
$error_count = 0;
$errors = [];
$skipped_count = 0;

$mikrotik_hotspot_users = $API->comm("/ip/hotspot/user/print", [".proplist" => ".id,name"]);
$mikrotik_pppoe_secrets = $API->comm("/ppp/secret/print", [".proplist" => ".id,name"]);

$hotspot_map = [];
foreach ($mikrotik_hotspot_users as $u) {
    if (!empty($u['name'])) {
        $hotspot_map[strtolower($u['name'])] = $u['.id'];
    }
}
$pppoe_map = [];
foreach ($mikrotik_pppoe_secrets as $s) {
    if (!empty($s['name'])) {
        $pppoe_map[strtolower($s['name'])] = $s['.id'];
    }
}

$now = date('Y-m-d H:i:s');

foreach ($customers as $customer) {
    $username = trim($customer['username']);
    $password = $customer['password_raw'] ?? '';
    $connection_type = $customer['connection_type'] ?? 'hotspot';
    
    $profile_name = !empty($customer['latest_profile']) ? $customer['latest_profile'] : 'default';
    
    $mt_profile = $profile_name;
    if ($profile_name !== 'default') {
        $v_profile = $db->fetchOne(
            "SELECT mikrotik_profile FROM voucher_profiles WHERE name = ? AND company_id = ?", 
            [$profile_name, $company_id]
        );
        if (!$v_profile) {
            $v_profile = $db->fetchOne(
                "SELECT mikrotik_profile FROM voucher_profiles WHERE company_id = ? AND (name LIKE ? OR mikrotik_profile = ?)", 
                [$company_id, $profile_name, $profile_name]
            );
        }
        if ($v_profile) {
            $mt_profile = $v_profile['mikrotik_profile'];
        }
    }
    
    $mac = !empty($customer['mac_address']) ? $customer['mac_address'] : '';
    
    $is_active_status = ($customer['status'] === 'active');
    $is_not_expired = (empty($customer['expiry_date']) || $customer['expiry_date'] >= $now);
    $disabled = ($is_active_status && $is_not_expired) ? "no" : "yes";
    
    if (empty($password)) {
        $skipped_count++;
        continue;
    }
    
    $user_lower = strtolower($username);
    $exists_on_mt = ($connection_type === 'pppoe') ? isset($pppoe_map[$user_lower]) : isset($hotspot_map[$user_lower]);
    $mt_id = $exists_on_mt ? (($connection_type === 'pppoe') ? $pppoe_map[$user_lower] : $hotspot_map[$user_lower]) : null;

    $mt_data = [
        "name" => $username,
        "password" => $password,
        "profile" => $mt_profile,
        "disabled" => $disabled,
        "comment" => "Reseller " . $_SESSION['username'] . " Sync - " . date('Y-m-d H:i:s')
    ];
    
    if (!empty($mac)) {
        if ($connection_type === 'pppoe') {
            $mt_data["caller-id"] = $mac;
        } else {
            $mt_data["mac-address"] = $mac;
        }
    }
    
    try {
        if ($exists_on_mt) {
            $mt_data[".id"] = $mt_id;
            $path = ($connection_type === 'hotspot') ? "/ip/hotspot/user/set" : "/ppp/secret/set";
            $response = $API->comm($path, $mt_data);
        } else {
            if ($connection_type === 'hotspot') {
                $response = $API->comm("/ip/hotspot/user/add", $mt_data);
            } else {
                $mt_data["service"] = "pppoe";
                $response = $API->comm("/ppp/secret/add", $mt_data);
            }
        }
        
        if (isset($response['!trap'])) {
            $error_msg = $response['!trap'][0]['message'] ?? 'Unknown error';
            $error_count++;
            $errors[] = "$username: $error_msg";
        } else {
            if ($disabled === 'no') {
                if ($connection_type === 'hotspot') {
                    $active = $API->comm("/ip/hotspot/active/print", ["?user" => $username]);
                    foreach ($active as $a) {
                        $API->comm("/ip/hotspot/active/remove", [".id" => $a['.id']]);
                    }
                } else {
                    $active = $API->comm("/ppp/active/print", ["?name" => $username]);
                    foreach ($active as $a) {
                        $API->comm("/ppp/active/remove", [".id" => $a['.id']]);
                    }
                }
            }

            if (empty($customer['router_id'])) {
                $db->exec("UPDATE users SET router_id = ? WHERE id = ?", [$router['id'], $customer['id']]);
            }
            $success_count++;
        }
    } catch (Exception $e) {
        $error_count++;
        $errors[] = "$username: " . $e->getMessage();
    }
}

$API->disconnect();

$result = [
    'success' => true,
    'message' => "Sync completed successfully.",
    'stats' => [
        'total' => count($customers),
        'synced' => $success_count,
        'skipped' => $skipped_count,
        'errors' => $error_count
    ]
];

if (!empty($errors)) {
    $result['error_details'] = array_slice($errors, 0, 10);
    if (count($errors) > 10) {
        $result['error_details'][] = "... and more";
    }
}

echo json_encode($result);
exit;
