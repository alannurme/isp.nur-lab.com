<?php
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
header('Content-Type: application/json');
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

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
    $first_r = $db->fetchOne("SELECT id FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$company_id]);
    if ($first_r) {
        $router_id = (int)$first_r['id'];
    } else {
        echo json_encode(['error' => 'No router connected']);
        exit;
    }
}

$router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);

if (!$router) {
    echo json_encode(['error' => 'Router not found']);
    exit;
}

$force_refresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';
if (!$force_refresh && ($router['health_status'] ?? 'unknown') === 'offline' && !empty($router['last_health_check']) && (time() - strtotime($router['last_health_check'])) < 15) {
    echo json_encode(['success' => false, 'error' => 'Router is offline', 'active_pppoe' => 0, 'active_hotspot' => 0]);
    exit;
}

$cache_key = 'system_status';
if (!$force_refresh) {
    $cached = $db->fetchOne("SELECT * FROM router_cache WHERE router_id = ? AND cache_key = ? AND expires_at > NOW()", [$router_id, $cache_key]);
    if ($cached) {
        $data = json_decode($cached['cache_value'], true);
        if (is_array($data)) {
            $counts = $db->fetchOne("
                SELECT 
                    SUM(CASE WHEN role = 'customer' AND connection_type = 'pppoe' THEN 1 ELSE 0 END) as pppoe_count,
                    SUM(CASE WHEN role = 'customer' AND connection_type = 'hotspot' THEN 1 ELSE 0 END) as hotspot_count
                FROM users 
                WHERE company_id = ?", [$company_id]);
            $data['total_hotspot'] = (int)($counts['hotspot_count'] ?? 0);
            $data['total_pppoe'] = (int)($counts['pppoe_count'] ?? 0);
            $live_pp = $db->fetchOne("SELECT COUNT(*) as cnt FROM sync_pppoe_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);
            $live_hs = $db->fetchOne("SELECT COUNT(*) as cnt FROM sync_hotspot_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);
            if (isset($live_pp['cnt'])) $data['active_pppoe'] = (int)$live_pp['cnt'];
            if (isset($live_hs['cnt'])) $data['active_hotspot'] = (int)$live_hs['cnt'];
            echo json_encode($data);
            exit;
        }
    }
}

if (!class_exists('RouterosAPI')) {
    echo json_encode(['success' => false, 'error' => 'RouterOS API library missing', 'active_pppoe' => 0, 'active_hotspot' => 0]);
    exit;
}

[$api_ip, $api_port] = function_exists('parseRouterHostPort')
    ? parseRouterHostPort($router['ip_address'], $router['port'] ?? 8728)
    : [trim($router['ip_address']), (int)($router['port'] ?? 8728)];

$API = new RouterosAPI();
$API->timeout = 6; // 6-second timeout for full session reading on WAN/live servers
$API->ignore_session_cache = true;
$API->port = $api_port;

$max_attempts = 2;
$connected = false;
for ($attempt = 1; $attempt <= $max_attempts; $attempt++) {
    if ($API->connect($api_ip, $router['username'], $router['password'])) {
        $connected = true;
        break;
    }
    if ($attempt < $max_attempts) {
        usleep(150000);
    }
}

if (!$connected) {
    // Serve recent cached stats if available so transient IPv6 hiccups don't flicker UI to Offline
    $stale_cached = $db->fetchOne("SELECT cache_value, expires_at FROM router_cache WHERE router_id = ? AND cache_key = ? AND expires_at > DATE_SUB(NOW(), INTERVAL 45 SECOND)", [$router_id, $cache_key]);
    if ($stale_cached) {
        $stale_data = json_decode($stale_cached['cache_value'], true);
        if (is_array($stale_data)) {
            $stale_data['stale'] = true;
            echo json_encode($stale_data);
            exit;
        }
    }
    $db->exec("UPDATE routers SET health_status = 'offline', last_health_check = NOW(), last_error = 'Connection failed' WHERE id = ?", [$router_id]);
    echo json_encode(['success' => false, 'error' => 'Cannot connect to router', 'active_pppoe' => 0, 'active_hotspot' => 0]);
    exit;
}

$res = $API->comm("/system/resource/print");
$rb = $API->comm("/system/routerboard/print");
$clock = $API->comm("/system/clock/print");

$hotspot_active_raw = $API->comm("/ip/hotspot/active/print");
$pppoe_active_raw = $API->comm("/ppp/active/print");

// Sync active PPPoE sessions to DB in real-time
if (is_array($pppoe_active_raw)) {
    try {
        $db->exec("DELETE FROM sync_pppoe_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);
        if (!empty($pppoe_active_raw)) {
            $value_strings = [];
            $params = [];
            foreach ($pppoe_active_raw as $session) {
                $u = trim($session['name'] ?? '');
                $mac = trim($session['caller-id'] ?? '');
                if (!empty($u)) {
                    $value_strings[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    array_push($params, $company_id, $router_id, $session['.id'] ?? '', $u, $session['service'] ?? '', $mac, $session['address'] ?? '', $session['uptime'] ?? '', (float)($session['bytes-in'] ?? 0), (float)($session['bytes-out'] ?? 0));
                }
            }
            if (!empty($value_strings)) {
                $db->exec("INSERT INTO sync_pppoe_active (company_id, router_id, mikrotik_id, name, service, caller_id, address, uptime, bytes_in, bytes_out, last_synced) VALUES " . implode(',', $value_strings), $params);
            }
        }
    } catch (\Throwable $e) {}
}

// Sync active Hotspot sessions to DB in real-time
if (is_array($hotspot_active_raw)) {
    try {
        $db->exec("DELETE FROM sync_hotspot_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);
        if (!empty($hotspot_active_raw)) {
            $value_strings = [];
            $params = [];
            foreach ($hotspot_active_raw as $session) {
                $u = trim($session['user'] ?? '');
                $mac = trim($session['mac-address'] ?? '');
                if (!empty($u) || !empty($mac)) {
                    $value_strings[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    array_push($params, $company_id, $router_id, $session['.id'] ?? '', $u, $session['address'] ?? '', $mac, $session['uptime'] ?? '', $session['login-by'] ?? '', (float)($session['bytes-in'] ?? 0), (float)($session['bytes-out'] ?? 0));
                }
            }
            if (!empty($value_strings)) {
                $db->exec("INSERT INTO sync_hotspot_active (company_id, router_id, mikrotik_id, user, address, mac_address, uptime, login_by, bytes_in, bytes_out, last_synced) VALUES " . implode(',', $value_strings), $params);
            }
        }
    } catch (\Throwable $e) {}
}

$counts = $db->fetchOne("
    SELECT 
        SUM(CASE WHEN role = 'customer' AND connection_type = 'pppoe' THEN 1 ELSE 0 END) as pppoe_count,
        SUM(CASE WHEN role = 'customer' AND connection_type = 'hotspot' THEN 1 ELSE 0 END) as hotspot_count
    FROM users 
    WHERE company_id = ?", [$company_id]);

$total_hotspot = (int)($counts['hotspot_count'] ?? 0);
$total_pppoe = (int)($counts['pppoe_count'] ?? 0);

$active_hotspot = is_array($hotspot_active_raw) ? count($hotspot_active_raw) : 0;
$active_pppoe = is_array($pppoe_active_raw) ? count($pppoe_active_raw) : 0;

$db->exec("DELETE FROM router_cache WHERE router_id = ?", [$router_id]);

if (isset($res[0])) {
    $system_resource = $res[0];
    $system_routerboard = $rb[0] ?? [];
    $system_clock = $clock[0] ?? [];

    $cpu_load = $system_resource['cpu-load'] ?? '0';
    $free_memory = isset($system_resource['free-memory']) ? number_format(($system_resource['free-memory'] / 1024 / 1024), 2) : '0';
    $free_hdd = isset($system_resource['free-hdd-space']) ? number_format(($system_resource['free-hdd-space'] / 1024 / 1024), 2) : '0';
    $uptime = $system_resource['uptime'] ?? 'N/A';
    $board_name = $system_resource['board-name'] ?? 'Unknown';
    $model = $system_routerboard['model'] ?? $board_name;
    $version = $system_resource['version'] ?? 'N/A';

    $date_obj = new DateTime('now', new DateTimeZone('Asia/Dhaka'));
    $formatted_datetime = $date_obj->format('M d, Y h:i:s A');

    $response = [
        'success' => true,
        'cpu_load' => $cpu_load,
        'free_memory' => $free_memory,
        'free_hdd' => $free_hdd,
        'uptime' => $uptime,
        'board_name' => $board_name,
        'model' => $model,
        'version' => $version,
        'active_hotspot' => $active_hotspot,
        'active_pppoe' => $active_pppoe,
        'total_hotspot' => $total_hotspot,
        'total_pppoe' => $total_pppoe,
        'date' => $date_obj->format('M/d/Y'),
        'time' => $date_obj->format('h:i:s A'),
        'datetime' => $formatted_datetime
    ];

    $response_json = json_encode($response);

    $db->exec("REPLACE INTO router_cache (router_id, cache_key, cache_value, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 8 SECOND))", [
        $router_id,
        $cache_key,
        $response_json
    ]);

    $db->exec("UPDATE routers SET health_status = 'online', last_health_check = NOW(), last_error = NULL WHERE id = ?", [$router_id]);

    $open_downtime = $db->fetchOne("SELECT id FROM router_downtimes WHERE router_id = ? AND online_time IS NULL ORDER BY id DESC LIMIT 1", [$router_id]);
    if ($open_downtime) {
        $db->exec("UPDATE router_downtimes SET online_time = NOW(), duration_minutes = TIMESTAMPDIFF(MINUTE, offline_time, NOW()) WHERE id = ?", [$open_downtime['id']]);
    }

    $API->disconnect();
    echo $response_json;
} else {
    $API->disconnect();
    echo json_encode(['error' => 'No system data available']);
}