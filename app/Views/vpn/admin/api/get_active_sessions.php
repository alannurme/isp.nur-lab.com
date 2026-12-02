<?php
// admin/api/get_active_sessions.php
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../../';
if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(ROOTPATH . 'includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}
if (file_exists($project_root . 'includes/RouterosAPI.php')) {
    require_once $project_root . 'includes/RouterosAPI.php';
} elseif (file_exists($project_root . 'backup/includes/RouterosAPI.php')) {
    require_once $project_root . 'backup/includes/RouterosAPI.php';
} elseif (file_exists(__DIR__ . '/../../includes/RouterosAPI.php')) {
    require_once __DIR__ . '/../../includes/RouterosAPI.php';
}
$db = Database::getInstance()->getPdo();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
session_write_close(); // Release session file lock early to prevent session blocking on concurrent requests

header('Content-Type: application/json');

function formatBytes($bytes, $precision = 2) {
    $bytes = (float)$bytes;
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

try {
    // 1. Fetch all routers
    $stmt = $db->query("SELECT * FROM vpn_routers ORDER BY id DESC");
    $routers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Fetch local VPN accounts and customer mappings
    $lookup_stmt = $db->query("
        SELECT v.vpn_user, c.name as customer_name, c.phone as customer_phone, 
               r.name as router_name, v.vpn_ip, v.vpn_type, v.id as vpn_id
        FROM vpn_accounts v 
        JOIN vpn_customers c ON v.customer_id = c.id 
        JOIN vpn_routers r ON v.router_id = r.id
    ");
    $vpn_lookup = [];
    while ($row = $lookup_stmt->fetch(PDO::FETCH_ASSOC)) {
        $vpn_lookup[$row['vpn_user']] = $row;
    }

    $active_sessions = [];
    $routers_status = [];

    // 3. Loop through routers and fetch active sessions
    foreach ($routers as $r) {
        $api = new RouterosAPI();
        $api->port = (int)$r['api_port'];
        $api->timeout = 2;
        
        $online = false;
        $error_msg = '';
        
        if ($api->connect($r['ip_address'], $r['username'], $r['password'])) {
            $online = true;
            $print_res = $api->comm("/ppp/active/print");
            
            if (is_array($print_res)) {
                foreach ($print_res as $session) {
                    $vpn_user = $session['name'] ?? '';
                    if (empty($vpn_user)) continue;

                    // Match against database
                    $db_info = $vpn_lookup[$vpn_user] ?? null;
                    
                    $customer_name = $db_info ? $db_info['customer_name'] : 'Unknown (Manual)';
                    $customer_phone = $db_info ? $db_info['customer_phone'] : 'N/A';
                    $vpn_id = $db_info ? $db_info['vpn_id'] : null;

                    // Parse byte stats
                    $bytes_in = (float)($session['bytes-in'] ?? 0);
                    $bytes_out = (float)($session['bytes-out'] ?? 0);

                    $active_sessions[] = [
                        'router_id' => $r['id'],
                        'router_name' => $r['name'],
                        'vpn_user' => $vpn_user,
                        'vpn_id' => $vpn_id,
                        'customer_name' => $customer_name,
                        'customer_phone' => $customer_phone,
                        'caller_id' => $session['caller-id'] ?? 'N/A',
                        'vpn_ip' => $session['address'] ?? 'N/A',
                        'uptime' => $session['uptime'] ?? 'N/A',
                        'service' => $session['service'] ?? 'N/A',
                        'bytes_in' => $bytes_in,
                        'bytes_out' => $bytes_out,
                        'upload_formatted' => formatBytes($bytes_in),
                        'download_formatted' => formatBytes($bytes_out),
                        'session_id' => $session['.id'] ?? ''
                    ];
                }
            }
            $api->disconnect();
        } else {
            $error_msg = $api->error_str;
        }

        $routers_status[] = [
            'id' => $r['id'],
            'name' => $r['name'],
            'ip' => $r['ip_address'],
            'online' => $online,
            'error' => $error_msg
        ];
    }

    echo json_encode([
        'success' => true,
        'sessions' => $active_sessions,
        'vpn_routers' => $routers_status,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch active sessions: ' . $e->getMessage()
    ]);
}
?>
