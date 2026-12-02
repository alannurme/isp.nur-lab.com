<?php
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['company_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$company_id = $_SESSION['company_id'];
session_write_close();

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}
if (file_exists(ROOTPATH . 'includes/routeros_api.class.php')) {
    require_once ROOTPATH . 'includes/routeros_api.class.php';
}

$db = Database::getInstance();
$router_id = $_GET['id'] ?? null;

if (!$router_id) {
    echo json_encode(['success' => false, 'error' => 'No router ID specified']);
    exit;
}

$router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
if (!$router) {
    echo json_encode(['success' => false, 'error' => 'Router not found']);
    exit;
}

if (($router['status'] ?? 'enabled') === 'disabled') {
    echo json_encode(['success' => false, 'error' => 'Router is disabled']);
    exit;
}

$cache_key = 'chassis_monitor_details';
$cached = $db->fetchOne("SELECT cache_value FROM router_cache WHERE router_id = ? AND cache_key = ? AND expires_at > NOW()", [$router_id, $cache_key]);
if ($cached) {
    $cached_data = json_decode($cached['cache_value'], true);
    if ($cached_data && is_array($cached_data)) {
        echo json_encode($cached_data);
        exit;
    }
}

if (!class_exists('RouterosAPI')) {
    echo json_encode(['success' => false, 'error' => 'RouterOS API missing']);
    exit;
}

$API = new RouterosAPI();
if (!empty($router['port'])) {
    $API->port = $router['port'];
}

$API->timeout = 3;
$API->attempts = 2;
$API->ignore_session_cache = true;

if (!$API->connect($router['ip_address'], $router['username'], $router['password'])) {
    $stale_cached = $db->fetchOne("SELECT cache_value FROM router_cache WHERE router_id = ? AND cache_key = 'chassis_monitor_details'", [$router_id]);
    if ($stale_cached) {
        $stale_data = json_decode($stale_cached['cache_value'], true);
        if ($stale_data && is_array($stale_data)) {
            echo json_encode($stale_data);
            exit;
        }
    }

    $offline_res = [
        'success' => false,
        'error' => 'Could not connect to MikroTik API',
        'router' => [
            'id' => $router['id'],
            'name' => $router['name'],
            'ip' => $router['ip_address'],
            'model' => $router['name'],
            'status' => 'offline',
            'ports' => [
                ['name' => 'ether1', 'running' => false],
                ['name' => 'ether2', 'running' => false],
                ['name' => 'ether3', 'running' => false],
                ['name' => 'ether4', 'running' => false],
                ['name' => 'ether5', 'running' => false]
            ]
        ]
    ];
    echo json_encode($offline_res);
    exit;
}

$res = $API->comm("/system/resource/print");
$rb = $API->comm("/system/routerboard/print");
$interfaces_raw = $API->comm("/interface/print");

$API->disconnect();

$resource = $res[0] ?? [];
$routerboard = $rb[0] ?? [];

$cpu_load = (int)($resource['cpu-load'] ?? 0);
$total_memory = (float)($resource['total-memory'] ?? 0);
$free_memory = (float)($resource['free-memory'] ?? 0);
$used_memory_bytes = max(0, $total_memory - $free_memory);
$used_memory_pct = $total_memory > 0 ? round(($used_memory_bytes / $total_memory) * 100, 1) : 0;

$formatBytes = function($bytes) {
    if ($bytes >= 1073741824) {
        return round($bytes / 1073741824, 1) . ' GiB';
    }
    return round($bytes / 1048576, 1) . ' MiB';
};

$free_mem_formatted = $formatBytes($free_memory);
$total_mem_formatted = $formatBytes($total_memory);
$used_mem_formatted = $formatBytes($used_memory_bytes);

$model = !empty($routerboard['model']) ? $routerboard['model'] : (!empty($resource['board-name']) ? $resource['board-name'] : ($router['name'] ?? 'MikroTik Router'));
$routeros = $resource['version'] ?? 'N/A';
$serial = $routerboard['serial-number'] ?? 'N/A';
$uptime = $resource['uptime'] ?? 'N/A';
$board = !empty($resource['board-name']) ? $resource['board-name'] : (!empty($routerboard['model']) ? $routerboard['model'] : 'Cloud Core Router');

$ports = [];
$total_ports = 0;
$running_ports = 0;

if (is_array($interfaces_raw)) {
    foreach ($interfaces_raw as $iface) {
        $name = $iface['name'] ?? '';
        $type = $iface['type'] ?? '';
        
        $type_lower = strtolower($type);
        $is_port = (in_array($type_lower, ['ether', 'sfp', 'sfpplus', 'wlan', 'combo', 'ethernet'])
                    || preg_match('/^(ether|eth|sfp|sfpplus|wlan|combo|port)\d+/i', $name))
                   && $type_lower !== 'bridge' && $type_lower !== 'loopback' && $type_lower !== 'vlan';

        if ($is_port && strpos($name, '<') === false) {
            $total_ports++;
            
            $is_running = (isset($iface['running']) && strtolower((string)$iface['running']) === 'true');
            if ($is_running) $running_ports++;

            $mac_address = $iface['mac-address'] ?? ($iface['orig-mac-address'] ?? 'N/A');
            $comment = $iface['comment'] ?? '';
            $link_downs = $iface['link-downs'] ?? '0';
            $mtu = $iface['actual-mtu'] ?? ($iface['mtu'] ?? '1500');
            $speed = $iface['speed'] ?? ($iface['rx-10min-average'] ?? 'Auto');
            $last_link_up = $iface['last-link-up-time'] ?? ($iface['last-link-down-time'] ?? '');

            $ports[] = [
                'name' => $name,
                'type' => $type,
                'mac' => $mac_address,
                'comment' => $comment,
                'link_downs' => $link_downs,
                'mtu' => $mtu,
                'speed' => $speed,
                'last_link_up' => $last_link_up,
                'running' => $is_running,
                'disabled' => (isset($iface['disabled']) && strtolower((string)$iface['disabled']) === 'true'),
                'slave' => (isset($iface['slave']) && strtolower((string)$iface['slave']) === 'true')
            ];
        }
    }
}

$sys_status_cache = $db->fetchOne("SELECT cache_value FROM router_cache WHERE router_id = ? AND cache_key = 'system_status'", [$router_id]);
if ($sys_status_cache && !empty($sys_status_cache['cache_value'])) {
    $sys_dec = json_decode($sys_status_cache['cache_value'], true);
    $active_pppoe = (int)($sys_dec['active_pppoe'] ?? 0);
    $active_hotspot = (int)($sys_dec['active_hotspot'] ?? 0);
} else {
    $p_cnt = $db->fetchOne("SELECT COUNT(*) as cnt FROM sync_pppoe_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);
    $active_pppoe = (int)($p_cnt['cnt'] ?? 0);

    $h_cnt = $db->fetchOne("SELECT COUNT(*) as cnt FROM sync_hotspot_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);
    $active_hotspot = (int)($h_cnt['cnt'] ?? 0);
}

$sec_cnt = $db->fetchOne("SELECT COUNT(*) as cnt FROM users WHERE company_id = ? AND connection_type = 'pppoe'", [$company_id]);
$total_secrets = (int)($sec_cnt['cnt'] ?? 0);

$prof_cnt = $db->fetchOne("SELECT COUNT(*) as cnt FROM sync_pppoe_profiles WHERE router_id = ?", [$router_id]);
$total_profiles = (int)($prof_cnt['cnt'] ?? 0);
if ($total_profiles === 0) {
    $prof_cnt = $db->fetchOne("SELECT COUNT(*) as cnt FROM pppoe_profiles WHERE company_id = ?", [$company_id]);
    $total_profiles = (int)($prof_cnt['cnt'] ?? 0);
}

$response_payload = [
    'success' => true,
    'router' => [
        'id' => $router['id'],
        'name' => $router['name'],
        'ip' => $router['ip_address'],
        'model' => $model,
        'routeros' => $routeros,
        'serial' => $serial,
        'uptime' => $uptime,
        'board' => $board,
        'status' => 'online',
        'cpu_load' => $cpu_load,
        'memory_load' => $used_memory_pct,
        'free_memory' => $free_mem_formatted,
        'used_memory' => $used_mem_formatted,
        'total_memory' => $total_mem_formatted,
        'total_ports' => $total_ports,
        'running_ports' => $running_ports,
        'active_interfaces' => $running_ports,
        'active_pppoe' => $active_pppoe,
        'active_hotspot' => $active_hotspot,
        'total_secrets' => $total_secrets,
        'total_profiles' => $total_profiles,
        'ports' => $ports
    ]
];

try {
    $db->exec("INSERT INTO router_cache (router_id, cache_key, cache_value, expires_at) 
               VALUES (?, 'chassis_monitor_details', ?, DATE_ADD(NOW(), INTERVAL 3 SECOND)) 
               ON DUPLICATE KEY UPDATE cache_value = VALUES(cache_value), expires_at = VALUES(expires_at)",
               [$router_id, json_encode($response_payload)]);
} catch (Exception $e) {}

echo json_encode($response_payload);