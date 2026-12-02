<?php
header('Content-Type: application/json');

$db = \Config\Database::connect();
$session = session();
$request = \Config\Services::request();

$company_id = $session->get('company_id');
$router_id = $session->get('router_id');

if (!$session->get('user_logged_in') && !$session->get('admin_logged_in')) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!$router_id) {
    echo json_encode(['success' => false, 'error' => 'No router selected']);
    exit;
}

$router = $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id])->getRowArray();
if (!$router) {
    echo json_encode(['success' => false, 'error' => 'Router not found']);
    exit;
}

if (!class_exists('RouterosAPI')) {
    $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
    if (file_exists($routeros_path)) {
        require_once $routeros_path;
    }
}

// Logic to refresh from MikroTik unless explicitly disabled (refresh=0)
if ($request->getGet('refresh') === '1') {
    $API = new \RouterosAPI();
    $API->timeout = 1.5;
    if (isset($router['port']) && !empty($router['port'])) {
        $API->port = (int)$router['port'];
    }
    
    if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
        $active_sessions = $API->comm("/ppp/active/print");
        
        $host_name = 'Generic Device';

        try {
            $db->query("DELETE FROM sync_pppoe_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);
            if (is_array($active_sessions) && !empty($active_sessions)) {
                $value_strings = [];
                $params = [];
                foreach ($active_sessions as $session) {
                    $u = $session['name'] ?? '';
                    $mac = $session['caller-id'] ?? '';
                    $b_in = (float)($session['bytes-in'] ?? 0);
                    $b_out = (float)($session['bytes-out'] ?? 0);
                    
                    $value_strings[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    array_push($params, $company_id, $router_id, $session['.id'] ?? '', $u, $session['service'] ?? '', $mac, $session['address'] ?? '', $session['uptime'] ?? '', $b_in, $b_out, $host_name);
                }

                if (!empty($value_strings)) {
                    $db->query("INSERT INTO sync_pppoe_active (
                        company_id, router_id, mikrotik_id, name, service, caller_id, address, 
                        uptime, bytes_in, bytes_out, host_name, last_synced
                    ) VALUES " . implode(',', $value_strings), $params);
                }
            }
        } catch (\Throwable $e) {}
        $API->disconnect();
    }
}

// Handle lock action
if ($request->getGet('lock_action') == 1) {
    $uname = $request->getGet('user');
    $mac = $request->getGet('mac');
    
    if ($uname && $mac) {
        $user = $db->query("SELECT id FROM users WHERE username = ? AND company_id = ?", [$uname, $company_id])->getRowArray();
        if ($user) {
            $db->query("UPDATE users SET mac_address = ?, connection_type = 'pppoe' WHERE id = ?", [$mac, $user['id']]);
            
            $API = new \RouterosAPI();
            $API->timeout = 2;
            if (isset($router['port']) && !empty($router['port'])) {
                $API->port = (int)$router['port'];
            }
            if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
                $secrets = $API->comm('/ppp/secret/print', ["?name" => $uname]);
                if (is_array($secrets) && count($secrets) > 0) {
                    $API->comm('/ppp/secret/set', [".id" => $secrets[0]['.id'], "mac-address" => $mac]);
                }
                
                $active_sessions = $API->comm("/ppp/active/print");
                $db->query("DELETE FROM sync_pppoe_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);
                if (is_array($active_sessions)) {
                    foreach ($active_sessions as $session) {
                        $db->query("INSERT INTO sync_pppoe_active (
                            company_id, router_id, mikrotik_id, name, service, caller_id, address, 
                            uptime, last_synced
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())", [
                            $company_id,
                            $router_id,
                            $session['.id'] ?? '',
                            $session['name'] ?? '',
                            $session['service'] ?? '',
                            $session['caller-id'] ?? '',
                            $session['address'] ?? '',
                            $session['uptime'] ?? ''
                        ]);
                    }
                }
                $API->disconnect();
                echo json_encode(['success' => true, 'message' => "Device locked successfully for user: $uname"]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Could not connect to router']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'User not found in database']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Missing user or MAC address']);
    }
    exit;
}

// Fetch sessions from cache
$sessions = $db->query("
    SELECT * FROM sync_pppoe_active 
    WHERE company_id = ? AND router_id = ? 
    ORDER BY uptime DESC
", [$company_id, $router_id])->getResultArray();

$users = $db->query("
    SELECT id, username, mac_address 
    FROM users 
    WHERE company_id = ? AND role = 'customer'
", [$company_id])->getResultArray();

$user_map = [];
foreach ($users as $u) {
    if (!empty($u['username'])) {
        $user_map[strtolower(trim($u['username']))] = $u;
    }
}

foreach ($sessions as &$s) {
    $username = strtolower(trim($s['name'] ?? ''));
    $db_user = $user_map[$username] ?? null;
    $s['db_user_id'] = $db_user ? $db_user['id'] : null;
    $s['is_locked'] = false;
    
    if ($db_user) {
        $db_mac = strtolower(trim($db_user['mac_address'] ?? ''));
        $current_mac = strtolower(trim($s['caller_id'] ?? ''));
        if (!empty($db_mac) && $db_mac === $current_mac) {
            $s['is_locked'] = true;
        }
    }
}

$last_synced = null;
if (!empty($sessions)) {
    $last_synced = $sessions[0]['last_synced'];
}

echo json_encode([
    'success' => true,
    'sessions' => $sessions,
    'last_synced' => $last_synced,
    'count' => count($sessions)
]);
exit;