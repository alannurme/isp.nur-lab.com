<?php
// company/api/get_hotspot_active.php
header('Content-Type: application/json');

ini_set('display_errors', 0);
error_reporting(E_ALL);

$db = \Config\Database::connect();
$session = session();
$request = \Config\Services::request();

$company_id = $session->get('company_id');
if (!$company_id && $session->get('admin_logged_in') && $request->getGet('super_admin_view_company_id')) {
    $company_id = (int)$request->getGet('super_admin_view_company_id');
}

if (!$company_id) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$router_id = $session->get('router_id') ?? 0;
if (!$router_id) {
    echo json_encode(['success' => false, 'error' => 'No router selected']);
    exit;
}

$router = $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id])->getRowArray();
if (!$router) {
    echo json_encode(['success' => false, 'error' => 'Router not found']);
    exit;
}

// Always attempt live refresh unless explicitly disabled (refresh=0)
if ($request->getGet('refresh') !== '0') {
    if (!class_exists('RouterosAPI')) {
        $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
        if (file_exists($routeros_path)) {
            require_once $routeros_path;
        }
    }

    $API = new \RouterosAPI();
    $API->timeout = 3;
    if (isset($router['port']) && !empty($router['port'])) {
        $API->port = (int)$router['port'];
    }

    if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
        $active_sessions = $API->comm("/ip/hotspot/active/print");

        $db->query("DELETE FROM sync_hotspot_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);

        if (is_array($active_sessions) && !empty($active_sessions)) {
            $value_strings = [];
            $params = [];
            foreach ($active_sessions as $sess) {
                $u = $sess['user'] ?? '';
                $mac = $sess['mac-address'] ?? '';
                $bytes_in = (float)($sess['bytes-in'] ?? 0);
                $bytes_out = (float)($sess['bytes-out'] ?? 0);
                $host_name = 'Generic Device';

                $value_strings[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                array_push($params, $company_id, $router_id, $sess['.id'] ?? '', $u, $sess['address'] ?? '', $mac, $sess['uptime'] ?? '', $sess['login-by'] ?? '', $bytes_in, $bytes_out, $host_name);
            }

            if (!empty($value_strings)) {
                $db->query("INSERT INTO sync_hotspot_active (
                    company_id, router_id, mikrotik_id, user, address, mac_address,
                    uptime, login_by, bytes_in, bytes_out, host_name, last_synced
                ) VALUES " . implode(',', $value_strings), $params);
            }
        }
        $API->disconnect();
    }
}

$sessions = $db->query("
    SELECT * FROM sync_hotspot_active 
    WHERE company_id = ? AND router_id = ? 
    ORDER BY uptime DESC
", [$company_id, $router_id])->getResultArray();

$users = $db->query("
    SELECT id, username, mac_address 
    FROM users 
    WHERE company_id = ?
", [$company_id])->getResultArray();

$user_map = [];
foreach ($users as $u) {
    if (!empty($u['username'])) {
        $user_map[strtolower(trim($u['username']))] = $u;
    }
}

foreach ($sessions as &$s) {
    $username = strtolower(trim($s['user'] ?? ''));
    $db_user = $user_map[$username] ?? null;
    $s['db_user_id'] = $db_user ? $db_user['id'] : null;
    $s['is_locked'] = false;

    if ($db_user) {
        $db_mac = strtolower(trim($db_user['mac_address'] ?? ''));
        $current_mac = strtolower(trim($s['mac_address'] ?? ''));
        if (!empty($db_mac) && $db_mac === $current_mac) {
            $s['is_locked'] = true;
        }
    }
}

$last_synced = !empty($sessions) ? $sessions[0]['last_synced'] : null;

echo json_encode([
    'success'     => true,
    'sessions'    => $sessions,
    'last_synced' => $last_synced,
    'count'       => count($sessions)
]);
exit;