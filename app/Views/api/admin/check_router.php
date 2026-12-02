<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

// Disable error display to prevent JSON corruption
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Custom error handler to catch warnings and log them to JSON
function jsonErrorHandler($errno, $errstr, $errfile, $errline)
{
    if (!(error_reporting() & $errno))
        return;
    echo json_encode(['success' => false, 'error' => "PHP Error: $errstr in $errfile:$errline"]);
    exit;
}
set_error_handler("jsonErrorHandler");

if (!isset($_SESSION['admin_logged_in'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$project_root = defined('ROOTPATH') ? ROOTPATH : realpath(FCPATH . '../') . '/';
if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists(__DIR__ . '/../../includes/db.php')) {
        require_once __DIR__ . '/../../includes/db.php';
    }
}
$db = Database::getInstance();

$router_id = $_GET['id'] ?? null;

if (!$router_id) {
    echo json_encode(['success' => false, 'error' => 'No router ID provided']);
    exit;
}

$router = $db->fetchOne("SELECT * FROM routers WHERE id = ?", [$router_id]);

if (!$router) {
    echo json_encode(['success' => false, 'error' => 'Router not found']);
    exit;
}

// Clear offline cache for this router since we are checking it explicitly
unset($_SESSION['router_offline_' . md5($router['ip_address'])]);

// Release session lock immediately so other requests (like dashboard access) aren't blocked
// while we wait for MikroTik connection
define('SESSION_WRITE_CLOSED', true);
session_write_close();

if (file_exists($project_root . 'includes/schema.php')) {
    require_once $project_root . 'includes/schema.php';
} elseif (file_exists(__DIR__ . '/../../includes/schema.php')) {
    require_once __DIR__ . '/../../includes/schema.php';
}
if (function_exists('initializeSchema')) {
    initializeSchema();
}

if (!class_exists('RouterosAPI')) {
    if (file_exists($project_root . 'includes/routeros_api.class.php')) {
        require_once $project_root . 'includes/routeros_api.class.php';
    } elseif (file_exists($project_root . 'includes/RouterosAPI.php')) {
        require_once $project_root . 'includes/RouterosAPI.php';
    } elseif (file_exists(__DIR__ . '/../../includes/routeros_api.class.php')) {
        require_once __DIR__ . '/../../includes/routeros_api.class.php';
    }
}

$API = new RouterosAPI();
// $API->debug = true; 

if (isset($router['port']) && !empty($router['port'])) {
    $API->port = $router['port'];
}

// Fast-fail Reachability Check
$probeHost = function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address'];
$fp = @fsockopen($probeHost, $API->port, $errno, $errstr, 3);
if (!$fp) {
    // If it wasn't already marked offline, create a new downtime record
    if (($router['health_status'] ?? 'unknown') !== 'offline') {
        $open_downtime = $db->fetchOne("SELECT id FROM router_downtimes WHERE router_id = ? AND online_time IS NULL ORDER BY id DESC LIMIT 1", [$router['id']]);
        if (!$open_downtime) {
            $db->exec("INSERT INTO router_downtimes (company_id, router_id, offline_time) VALUES (?, ?, NOW())", [$router['company_id'], $router_id]);
        }
    }

    // Update persistent status to offline
    $db->exec("UPDATE routers SET health_status = 'offline', last_health_check = NOW(), last_error = ? WHERE id = ?", ["Router unreachable: $errstr ($errno)", $router_id]);

    echo json_encode(['success' => false, 'is_online' => false, 'error' => "Router unreachable: $errstr ($errno)"]);
    exit;
}
fclose($fp);

if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
    // Success - Fetch Full System Resources
    $res = $API->comm("/system/resource/print");
    $rb = $API->comm("/system/routerboard/print");
    $clock = $API->comm("/system/clock/print");

    $resource = $res[0] ?? [];
    $routerboard = $rb[0] ?? [];
    $sys_clock = $clock[0] ?? [];

    $cpu_load = $resource['cpu-load'] ?? '0';
    $free_memory = isset($resource['free-memory']) ? number_format(($resource['free-memory'] / 1024 / 1024), 2) : '0';
    $free_hdd = isset($resource['free-hdd-space']) ? number_format(($resource['free-hdd-space'] / 1024 / 1024), 2) : '0';
    $uptime = $resource['uptime'] ?? 'Unknown';
    $board_name = $resource['board-name'] ?? 'Unknown';
    $model = $routerboard['model'] ?? $board_name;
    $version = $resource['version'] ?? 'N/A';

    // Date Time
    $date = $sys_clock['date'] ?? date('M/d/Y');
    $time = $sys_clock['time'] ?? date('H:i:s');

    // Fetch Active Users
    $hotspot_active = $API->comm("/ip/hotspot/active/print", [".proplist" => ".id"]);
    $pppoe_active = $API->comm("/ppp/active/print", [".proplist" => ".id"]);
    $active_hotspot = is_array($hotspot_active) ? count($hotspot_active) : 0;
    $active_pppoe = is_array($pppoe_active) ? count($pppoe_active) : 0;

    $cache_data = [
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
        'date' => $date,
        'time' => $time,
        'datetime' => "$date $time",
        'last_check' => date('Y-m-d H:i:s')
    ];

    // Mark as Online for 10 minutes
    $db->exec("REPLACE INTO router_cache (router_id, cache_key, cache_value, expires_at) VALUES (?, 'system_status', ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))", [
        $router_id,
        json_encode($cache_data)
    ]);
    
    // Close any open downtime record if it exists (Ensures reports are accurate)
    $open_downtime = $db->fetchOne("SELECT id FROM router_downtimes WHERE router_id = ? AND online_time IS NULL ORDER BY id DESC LIMIT 1", [$router_id]);
    if ($open_downtime) {
        $db->exec("UPDATE router_downtimes SET online_time = NOW(), duration_minutes = TIMESTAMPDIFF(MINUTE, offline_time, NOW()) WHERE id = ?", [$open_downtime['id']]);
    }

    // Auto-Recovery: Update persistent status
    $db->exec("UPDATE routers SET health_status = 'online', last_health_check = NOW(), last_error = NULL WHERE id = ?", [$router_id]);

    $API->disconnect();
    echo json_encode(['success' => true, 'is_online' => true, 'data' => $cache_data]);
} else {
    // Connection Failed
    $error_msg = "Connection failed";
    if (isset($API->error_str)) {
        $error_msg .= ": " . $API->error_str;
    } elseif (isset($API->error_no)) {
        $error_msg .= " (Error #" . $API->error_no . ")";
    }

    $error_data = [
        'success' => false,
        'error' => $error_msg,
        'last_check' => date('Y-m-d H:i:s')
    ];

    // Cache the error for 2 minutes to avoid hammering a dead router
    $db->exec("REPLACE INTO router_cache (router_id, cache_key, cache_value, expires_at) VALUES (?, 'system_status', ?, DATE_ADD(NOW(), INTERVAL 2 MINUTE))", [
        $router_id,
        json_encode($error_data)
    ]);

    // If it wasn't already marked offline, create a new downtime record
    if (($router['health_status'] ?? 'unknown') !== 'offline') {
        $open_downtime = $db->fetchOne("SELECT id FROM router_downtimes WHERE router_id = ? AND online_time IS NULL", [$router['id']]);
        if (!$open_downtime) {
            $db->exec("INSERT INTO router_downtimes (company_id, router_id, offline_time) VALUES (?, ?, NOW())", [$router['company_id'], $router['id']]);
        }
    }

    // Update persistent status to offline
    $db->exec("UPDATE routers SET health_status = 'offline', last_health_check = NOW(), last_error = ? WHERE id = ?", [$error_msg, $router_id]);

    echo json_encode(['success' => false, 'is_online' => false, 'error' => $error_msg]);
}
?>