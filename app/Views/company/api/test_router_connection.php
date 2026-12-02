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

$endpoints_report = [];

if (class_exists('RouterosAPI')) {
    $endpoints = [
        [
            'label' => 'Primary',
            'ip'    => trim((string)$router['ip_address']),
            'port'  => !empty($router['port']) ? (int)$router['port'] : 8728,
        ]
    ];

    if (!empty($router['backup_endpoints'])) {
        $decoded_backups = json_decode($router['backup_endpoints'], true);
        if (is_array($decoded_backups)) {
            $bIdx = 1;
            foreach ($decoded_backups as $bk) {
                $bkIp = trim((string)($bk['ip'] ?? ''));
                if ($bkIp === '') continue;
                $bkPort = (int)($bk['port'] ?? 8728);
                if ($bkPort <= 0 || $bkPort > 65535) $bkPort = 8728;
                $endpoints[] = [
                    'label' => 'Backup #' . $bIdx++,
                    'ip'    => $bkIp,
                    'port'  => $bkPort,
                ];
            }
        }
    }

    $connected_labels = [];
    foreach ($endpoints as $ep) {
        echo "=== Testing {$ep['label']}: {$ep['ip']}:{$ep['port']} ===\n";
        $API = new \RouterosAPI();
        $API->ignore_session_cache = true;
        $API->disable_backup_failover = true;
        $API->attempts = 1;
        $API->timeout = 3;
        $API->debug = true;
        $API->port = $ep['port'];

        $ep_success = false;
        $ep_error = null;
        $t0 = microtime(true);

        try {
            if (@$API->connect($ep['ip'], $router['username'], $router['password'])) {
                $ep_success = true;
                $connection_success = true;
                $connected_labels[] = "{$ep['label']} ({$ep['ip']}:{$ep['port']})";
                $API->disconnect();
            } else {
                $ep_error = "Connection failed";
                if (isset($API->error_str) && !empty($API->error_str)) {
                    $ep_error .= ": " . $API->error_str;
                } elseif (isset($API->error_no)) {
                    $ep_error .= " (Error #" . $API->error_no . ")";
                }
                if (empty($error_msg)) {
                    $error_msg = $ep_error;
                }
            }
        } catch (\Throwable $e) {
            $ep_error = "Exception: " . $e->getMessage();
            if (empty($error_msg)) {
                $error_msg = $ep_error;
            }
        }

        $latency_ms = (int)round((microtime(true) - $t0) * 1000);
        // Disable debug on object before capture ends to prevent destructor from outputting 'Disconnected...'
        $API->debug = false;

        $endpoints_report[] = [
            'label'      => $ep['label'],
            'ip'         => $ep['ip'],
            'port'       => $ep['port'],
            'success'    => $ep_success,
            'latency_ms' => $latency_ms,
            'error'      => $ep_error,
        ];
        echo "\n";
    }
} else {
    $error_msg = "RouterosAPI class unavailable.";
}

restore_error_handler();
$debug_output = ob_get_clean();

if (!empty($php_errors)) {
    $debug_output = implode("\n", $php_errors) . "\n\n" . $debug_output;
}

if ($connection_success) {
    $ok_count = count(array_filter($endpoints_report, fn($e) => $e['success']));
    $total_count = count($endpoints_report);
    echo json_encode([
        'success'          => true,
        'message'          => 'Connected to ' . ($router['name'] ?? 'MikroTik Router') . " ({$ok_count}/{$total_count} endpoints reachable)",
        'error'            => null,
        'endpoints_report' => $endpoints_report,
        'debug'            => !empty($debug_output) ? trim($debug_output) : 'Connection established successfully.'
    ]);
} else {
    $final_error = !empty($error_msg) ? $error_msg : 'Connection failed to MikroTik router.';
    echo json_encode([
        'success'          => false,
        'error'            => $final_error,
        'message'          => $final_error,
        'endpoints_report' => $endpoints_report,
        'debug'            => !empty($debug_output) ? trim($debug_output) : 'Could not connect to MikroTik router at ' . ($router['ip_address'] ?? 'unknown IP') . ':' . ($router['port'] ?? 8728)
    ]);
}
exit;