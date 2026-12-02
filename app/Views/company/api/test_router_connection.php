<?php
// company/api/test_router_connection.php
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
        'success' => false,
        'error'   => 'Unauthorized access. Please login.',
        'debug'   => 'Session unauthorized or company ID missing.'
    ]);
    exit;
}

$router_id = $request->getGet('id');
if (!$router_id) {
    echo json_encode([
        'success' => false,
        'error'   => 'Router ID is missing.',
        'debug'   => 'No router ID provided in request parameters.'
    ]);
    exit;
}

$router = $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id])->getRowArray();
if (!$router) {
    echo json_encode([
        'success' => false,
        'error'   => 'Router not found.',
        'debug'   => 'Router ID ' . $router_id . ' not found in database for company ID ' . $company_id
    ]);
    exit;
}

if (!class_exists('RouterosAPI')) {
    $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
    if (file_exists($routeros_path)) {
        require_once $routeros_path;
    }
}

$php_errors = [];
set_error_handler(function($errno, $errstr, $errfile, $errline) use (&$php_errors) {
    $php_errors[] = "PHP Note: $errstr in " . basename($errfile) . ":$errline";
    return true;
});

$connection_success = false;
$error_msg = '';

// Clear offline cache for this router so the connection debugger always tests the live router
if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['router_offline_' . md5($router['ip_address'])])) {
    unset($_SESSION['router_offline_' . md5($router['ip_address'])]);
}
if (!defined('SESSION_WRITE_CLOSED')) {
    define('SESSION_WRITE_CLOSED', true);
    @session_write_close();
}

ob_start();

if (class_exists('RouterosAPI')) {
    $API = new \RouterosAPI();
    $API->ignore_session_cache = true;
    $API->debug = true;
    if (!empty($router['port'])) {
        $API->port = (int)$router['port'];
    }

    try {
        if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
            $connection_success = true;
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
    
    // Disable debug on object before capture ends to prevent destructor from outputting 'Disconnected...'
    $API->debug = false;
} else {
    $error_msg = "RouterosAPI class unavailable.";
}

restore_error_handler();
$debug_output = ob_get_clean();

if (!empty($php_errors)) {
    $debug_output = implode("\n", $php_errors) . "\n\n" . $debug_output;
}

if ($connection_success) {
    echo json_encode([
        'success' => true,
        'message' => 'Connected successfully to ' . ($router['name'] ?? 'MikroTik Router'),
        'error'   => null,
        'debug'   => !empty($debug_output) ? trim($debug_output) : 'Connection established successfully.'
    ]);
} else {
    $final_error = !empty($error_msg) ? $error_msg : 'Connection failed to MikroTik router.';
    echo json_encode([
        'success' => false,
        'error'   => $final_error,
        'message' => $final_error,
        'debug'   => !empty($debug_output) ? trim($debug_output) : 'Could not connect to MikroTik router at ' . ($router['ip_address'] ?? 'unknown IP') . ':' . ($router['port'] ?? 8728)
    ]);
}
exit;