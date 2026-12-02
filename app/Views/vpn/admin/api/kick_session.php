<?php
// admin/api/kick_session.php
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
session_write_close(); // Release session file lock early

header('Content-Type: application/json');

// Check request method and inputs
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$router_id = isset($_POST['router_id']) ? (int)$_POST['router_id'] : 0;
$vpn_user = isset($_POST['vpn_user']) ? trim($_POST['vpn_user']) : '';

if ($router_id <= 0 || empty($vpn_user)) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

try {
    // 1. Fetch router credentials from db
    $stmt = $db->prepare("SELECT * FROM vpn_routers WHERE id = :id");
    $stmt->bindValue(':id', $router_id, PDO::PARAM_INT);
    $stmt->execute();
    $router = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$router) {
        echo json_encode(['success' => false, 'message' => 'Router not found']);
        exit;
    }

    // 2. Connect to the router and kick session
    $api = new RouterosAPI();
    $api->port = (int)$router['api_port'];

    if ($api->connect($router['ip_address'], $router['username'], $router['password'])) {
        // Query active session matching user name to find current active id
        $active_sessions = $api->comm("/ppp/active/print", [
            "?name" => $vpn_user
        ]);

        if (is_array($active_sessions) && !empty($active_sessions)) {
            $kicked_count = 0;
            foreach ($active_sessions as $session) {
                if (isset($session['.id'])) {
                    $api->comm("/ppp/active/remove", [
                        ".id" => $session['.id']
                    ]);
                    $kicked_count++;
                }
            }
            $api->disconnect();

            echo json_encode([
                'success' => true,
                'message' => "Successfully disconnected {$vpn_user} ({$kicked_count} session(s) terminated)"
            ]);
        } else {
            $api->disconnect();
            echo json_encode([
                'success' => false,
                'message' => "User {$vpn_user} is not currently active on this router"
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => "Failed to connect to router API: " . $api->error_str
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while terminating the session: ' . $e->getMessage()
    ]);
}
?>
