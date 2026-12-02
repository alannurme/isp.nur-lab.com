<?php
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}
if (file_exists(ROOTPATH . 'includes/routeros_api.class.php')) {
    require_once ROOTPATH . 'includes/routeros_api.class.php';
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;
$router_id = $_SESSION['router_id'] ?? null;
session_write_close();

if (!$router_id) {
    echo json_encode([
        'success' => true,
        'interfaces' => [
            ['name' => 'ether1', 'type' => 'ether', 'running' => true, 'disabled' => false],
            ['name' => 'ether2', 'type' => 'ether', 'running' => false, 'disabled' => false]
        ]
    ]);
    exit;
}

$cache_key = 'router_interfaces_list';
$cached = $db->fetchOne("SELECT cache_value FROM router_cache WHERE router_id = ? AND cache_key = ? AND expires_at > NOW()", [$router_id, $cache_key]);
if ($cached) {
    $cached_data = json_decode($cached['cache_value'], true);
    if ($cached_data && is_array($cached_data)) {
        echo json_encode($cached_data);
        exit;
    }
}

$router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);

if (!$router) {
    echo json_encode([
        'success' => true,
        'interfaces' => [
            ['name' => 'ether1', 'type' => 'ether', 'running' => true, 'disabled' => false]
        ]
    ]);
    exit;
}

if (($router['health_status'] ?? 'unknown') === 'offline' && !empty($router['last_health_check']) && (time() - strtotime($router['last_health_check'])) < 15) {
    $cached_interfaces = $db->fetchAll("SELECT interface_name FROM interface_traffic_cache WHERE company_id = ? AND router_id = ? ORDER BY last_bytes_in + last_bytes_out DESC", [$company_id, $router_id]);
    if (!empty($cached_interfaces)) {
        $interface_list = [];
        foreach ($cached_interfaces as $ci) {
            $interface_list[] = [
                'name' => $ci['interface_name'],
                'type' => 'ether',
                'running' => true,
                'disabled' => false
            ];
        }
        echo json_encode([
            'success' => true,
            'interfaces' => $interface_list
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'interfaces' => [
                ['name' => 'ether1', 'type' => 'ether', 'running' => true, 'disabled' => false],
                ['name' => 'ether2', 'type' => 'ether', 'running' => false, 'disabled' => false]
            ]
        ]);
    }
    exit;
}

if (!class_exists('RouterosAPI')) {
    echo json_encode([
        'success' => true,
        'interfaces' => [
            ['name' => 'ether1', 'type' => 'ether', 'running' => true, 'disabled' => false]
        ]
    ]);
    exit;
}

$API = new RouterosAPI();
$API->timeout = 1;

if (isset($router['port']) && !empty($router['port'])) {
    $API->port = $router['port'];
}

if (!$API->connect($router['ip_address'], $router['username'], $router['password'])) {
    $cached_interfaces = $db->fetchAll("SELECT interface_name FROM interface_traffic_cache WHERE company_id = ? AND router_id = ? ORDER BY last_bytes_in + last_bytes_out DESC", [$company_id, $router_id]);
    if (!empty($cached_interfaces)) {
        $interface_list = [];
        foreach ($cached_interfaces as $ci) {
            $interface_list[] = [
                'name' => $ci['interface_name'],
                'type' => 'ether',
                'running' => true,
                'disabled' => false
            ];
        }
        echo json_encode([
            'success' => true,
            'interfaces' => $interface_list
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'interfaces' => [
                ['name' => 'ether1', 'type' => 'ether', 'running' => true, 'disabled' => false],
                ['name' => 'ether2', 'type' => 'ether', 'running' => false, 'disabled' => false]
            ]
        ]);
    }
    exit;
}

$interfaces = $API->comm("/interface/print");
$API->disconnect();

if (is_array($interfaces) && count($interfaces) > 0) {
    $interface_list = [];
    $has_pppoe = false;

    $interface_list[] = [
        'name' => 'All Interfaces',
        'type' => 'all',
        'running' => true,
        'disabled' => false
    ];

    foreach ($interfaces as $interface) {
        if (isset($interface['name'])) {
            $name = trim($interface['name']);
            if (strtoupper($name) === 'PPPOE' || strtoupper($name) === 'ALL-PPP') {
                $has_pppoe = true;
            }
            $interface_list[] = [
                'name' => $name,
                'type' => $interface['type'] ?? 'unknown',
                'running' => isset($interface['running']) && strtolower((string)$interface['running']) === 'true',
                'disabled' => isset($interface['disabled']) && strtolower((string)$interface['disabled']) === 'true'
            ];
        }
    }

    if (!$has_pppoe) {
        array_unshift($interface_list, [
            'name' => 'PPPOE',
            'type' => 'ppp',
            'running' => true,
            'disabled' => false
        ]);
    }

    if (empty($interface_list)) {
        $cached_interfaces = $db->fetchAll("SELECT interface_name FROM interface_traffic_cache WHERE company_id = ? AND router_id = ? ORDER BY last_bytes_in + last_bytes_out DESC", [$company_id, $router_id]);
        if (!empty($cached_interfaces)) {
            foreach ($cached_interfaces as $ci) {
                $interface_list[] = [
                    'name' => $ci['interface_name'],
                    'type' => 'ether',
                    'running' => true,
                    'disabled' => false
                ];
            }
        } else {
            $interface_list = [
                ['name' => 'ether1', 'type' => 'ether', 'running' => true, 'disabled' => false],
                ['name' => 'ether2', 'type' => 'ether', 'running' => false, 'disabled' => false]
            ];
        }
    }

    $res_payload = [
        'success' => true,
        'interfaces' => $interface_list
    ];
    try {
        $db->exec("INSERT INTO router_cache (router_id, cache_key, cache_value, expires_at) 
                   VALUES (?, 'router_interfaces_list', ?, DATE_ADD(NOW(), INTERVAL 30 SECOND)) 
                   ON DUPLICATE KEY UPDATE cache_value = VALUES(cache_value), expires_at = VALUES(expires_at)",
                   [$router_id, json_encode($res_payload)]);
    } catch (Exception $e) {}

    echo json_encode($res_payload);
} else {
    $cached_interfaces = $db->fetchAll("SELECT interface_name FROM interface_traffic_cache WHERE company_id = ? AND router_id = ? ORDER BY last_bytes_in + last_bytes_out DESC", [$company_id, $router_id]);
    if (!empty($cached_interfaces)) {
        $interface_list = [];
        foreach ($cached_interfaces as $ci) {
            $interface_list[] = [
                'name' => $ci['interface_name'],
                'type' => 'ether',
                'running' => true,
                'disabled' => false
            ];
        }
        echo json_encode([
            'success' => true,
            'interfaces' => $interface_list
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'interfaces' => [
                ['name' => 'ether1', 'type' => 'ether', 'running' => true, 'disabled' => false],
                ['name' => 'ether2', 'type' => 'ether', 'running' => false, 'disabled' => false]
            ]
        ]);
    }
}