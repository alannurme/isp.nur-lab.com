<?php
// company/api/terminal_api.php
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
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$router_id = $session->get('router_id') ?? 0;
$router = $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id])->getRowArray();

if (!$router) {
    echo json_encode(['error' => 'Router not found or not selected']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$command_raw = $input['command'] ?? '';

if (empty($command_raw)) {
    echo json_encode(['error' => 'No command provided']);
    exit;
}

if (!class_exists('RouterosAPI')) {
    $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
    if (file_exists($routeros_path)) {
        require_once $routeros_path;
    }
}

$API = new \RouterosAPI();
$API->timeout = 2;
if (isset($router['port']) && !empty($router['port'])) {
    $API->port = (int)$router['port'];
}

if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
    $results = [];
    $lines = preg_split("/\r\n|\n|\r/", $command_raw);
    
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line)) continue;
        
        if (strpos($line, '/') === 0) {
            $parts = preg_split('/\s+(?=(?:[^"]*"[^"]*")*[^"]*$)/', $line);
            $cmd_path = "";
            $args = [];
            
            foreach ($parts as $part) {
                if (strpos($part, '=') !== false) {
                    list($key, $val) = explode('=', $part, 2);
                    $args[trim($key, '=')] = trim($val, '"');
                } else {
                    if (empty($cmd_path)) {
                        $cmd_path = $part;
                    } else {
                        $cmd_path .= " " . $part;
                    }
                }
            }
            
            $normalized_cmd = str_replace(' ', '/', $cmd_path);
            
            try {
                $response = $API->comm($normalized_cmd, $args);
                $results[] = [
                    'command' => $line,
                    'response' => $response
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'command' => $line,
                    'error' => $e->getMessage()
                ];
            }
        } else {
            $results[] = [
                'command' => $line,
                'error' => 'Commands must start with /'
            ];
        }
    }
    
    $API->debug = false;
    $API->disconnect();
    echo json_encode(['results' => $results]);
} else {
    echo json_encode(['error' => 'Could not connect to router']);
}
exit;
