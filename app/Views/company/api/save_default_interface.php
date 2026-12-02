<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$interface = trim($input['interface'] ?? $_POST['interface'] ?? '');

if (empty($interface)) {
    echo json_encode(['success' => false, 'error' => 'Interface name is required']);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;
$router_id = $_SESSION['router_id'] ?? null;

if ($router_id) {
    try {
        $db->exec("UPDATE routers SET default_interface = ? WHERE id = ? AND company_id = ?", [$interface, $router_id, $company_id]);
        echo json_encode(['success' => true, 'interface' => $interface]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'No active router found']);
}
exit;