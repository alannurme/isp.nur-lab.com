<?php
// company/api/check_router.php - API endpoint to check router connectivity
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
    echo json_encode([
        'success'   => false,
        'is_online' => false,
        'error'     => 'Unauthorized access. Please login.'
    ]);
    exit;
}

$router_id = (int)($request->getGet('id') ?? 0);
if (!$router_id) {
    echo json_encode([
        'success'   => false,
        'is_online' => false,
        'error'     => 'Router ID is missing.'
    ]);
    exit;
}

$router = $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id])->getRowArray();
if (!$router) {
    echo json_encode([
        'success'   => false,
        'is_online' => false,
        'error'     => 'Router not found.'
    ]);
    exit;
}

if (!class_exists('RouterosAPI')) {
    $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
    if (file_exists($routeros_path)) {
        require_once $routeros_path;
    }
}

$is_online = false;
$error_msg = '';

// Clear offline cache for this router so explicit check always pings the router
if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['router_offline_' . md5($router['ip_address'])])) {
    unset($_SESSION['router_offline_' . md5($router['ip_address'])]);
}
if (!defined('SESSION_WRITE_CLOSED')) {
    define('SESSION_WRITE_CLOSED', true);
    @session_write_close();
}

if (class_exists('RouterosAPI')) {
    $API = new \RouterosAPI();
    $API->ignore_session_cache = true;
    $API->timeout = 3;
    if (!empty($router['port'])) {
        $API->port = (int)$router['port'];
    }

    try {
        if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
            $is_online = true;
            $API->disconnect();
        } else {
            $error_msg = "Connection failed";
            if (isset($API->error_str) && !empty($API->error_str)) {
                $error_msg .= ": " . $API->error_str;
            } elseif (isset($API->error_no)) {
                $error_msg .= " (Error #" . $API->error_no . ")";
            }
        }
    } catch (\Throwable $e) {
        $error_msg = "Exception: " . $e->getMessage();
    }
} else {
    $error_msg = "RouterosAPI class unavailable.";
}

if ($is_online) {
    $db->query("UPDATE routers SET health_status = 'online', last_health_check = NOW(), last_error = NULL WHERE id = ?", [$router_id]);
    
    // Update router cache table if available
    try {
        $db->query("INSERT INTO router_cache (router_id, cache_key, cache_value, expires_at) VALUES (?, 'router_health_status', 'online', DATE_ADD(NOW(), INTERVAL 10 MINUTE)) ON DUPLICATE KEY UPDATE expires_at = DATE_ADD(NOW(), INTERVAL 10 MINUTE)", [$router_id]);
    } catch (\Throwable $e) {}

    echo json_encode([
        'success'   => true,
        'is_online' => true,
        'message'   => 'Router is online.'
    ]);
} else {
    $db->query("UPDATE routers SET health_status = 'offline', last_health_check = NOW(), last_error = ? WHERE id = ?", [$error_msg, $router_id]);
    try {
        $db->query("DELETE FROM router_cache WHERE router_id = ?", [$router_id]);
    } catch (\Throwable $e) {}
    
    echo json_encode([
        'success'   => false,
        'is_online' => false,
        'error'     => $error_msg
    ]);
}
exit;