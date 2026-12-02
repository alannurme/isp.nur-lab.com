<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['admin_logged_in'])) {
    echo json_encode(['error' => 'Unauthorized']);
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
if (!class_exists('RouterosAPI')) {
    if (file_exists($project_root . 'includes/routeros_api.class.php')) {
        require_once $project_root . 'includes/routeros_api.class.php';
    } elseif (file_exists($project_root . 'includes/RouterosAPI.php')) {
        require_once $project_root . 'includes/RouterosAPI.php';
    } elseif (file_exists(__DIR__ . '/../../includes/routeros_api.class.php')) {
        require_once __DIR__ . '/../../includes/routeros_api.class.php';
    }
}

$db = Database::getInstance();
$router_id = $_GET['router_id'] ?? null;
$interface = $_GET['interface'] ?? 'ether1';

// Release session lock early so other pages can load
session_write_close(); 

if (!$router_id) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No router specified']);
    exit;
}

$router = $db->fetchOne("SELECT * FROM routers WHERE id = ?", [$router_id]);
if (!$router) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Router not found']);
    exit;
}

// Reachability check (fast-fail)
$ip = $router['ip_address'];
$port = $router['port'] ?: 8728;
$probeHost = function_exists('formatSocketHost') ? formatSocketHost($ip) : $ip;
$wait = @fsockopen($probeHost, $port, $errno, $errstr, 2);
if (!$wait) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Router unreachable (2s timeout)']);
    exit;
}
fclose($wait);

$API = new RouterosAPI();
if (isset($router['port']) && !empty($router['port'])) {
    $API->port = $router['port'];
}

if (!$API->connect($router['ip_address'], $router['username'], $router['password'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Cannot connect to router']);
    exit;
}

$interface = preg_replace('/\s*\((Default|Running|Disabled)\)/i', '', $interface);
$interface = trim(htmlspecialchars_decode($interface));

$traffic = $API->comm("/interface/monitor-traffic", array(
    "interface" => $interface,
    "once" => ""
));

if (!isset($traffic[0]) || isset($traffic[0]['!trap'])) {
    $ifaces = $API->comm("/interface/print");
    if (is_array($ifaces) && !empty($ifaces)) {
        foreach ($ifaces as $if) {
            if (isset($if['name'])) {
                $traffic = $API->comm("/interface/monitor-traffic", array(
                    "interface" => $if['name'],
                    "once" => ""
                ));
                if (isset($traffic[0]) && !isset($traffic[0]['!trap'])) {
                    $interface = $if['name'];
                    break;
                }
            }
        }
    }
}

$API->disconnect();

if (isset($traffic[0])) {
    $data = $traffic[0];
    $tx_bps = isset($data['tx-bits-per-second']) ? $data['tx-bits-per-second'] : 0;
    $rx_bps = isset($data['rx-bits-per-second']) ? $data['rx-bits-per-second'] : 0;
    $tx_mbps = round($tx_bps / 1000000, 2);
    $rx_mbps = round($rx_bps / 1000000, 2);

    $response = [
        'success' => true,
        'interface' => $interface,
        'tx' => $tx_mbps,
        'rx' => $rx_mbps,
        'timestamp' => time()
    ];

    $response_json = json_encode($response);
    // $db->exec("REPLACE INTO router_cache (router_id, cache_key, cache_value, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 2 SECOND))", [
    //     $router_id,
    //     $cache_key,
    //     $response_json
    // ]);

    echo $response_json;
} else {
    echo json_encode(['error' => 'No traffic data available']);
}
?>