<?php
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 0;
$router_id = isset($_GET['router_id']) ? (int)$_GET['router_id'] : (isset($_POST['router_id']) ? (int)$_POST['router_id'] : 0);

if (!$router_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid router ID']);
    exit;
}

$router = $db->fetchOne("SELECT id, name FROM routers WHERE id = ? AND company_id = ? AND status = 'enabled'", [$router_id, $company_id]);

if (!$router) {
    echo json_encode(['success' => false, 'message' => 'Router not found or disabled']);
    exit;
}

$_SESSION['router_id'] = $router['id'];
$_SESSION['router_name'] = $router['name'];

if (isset($_SESSION['user_id'])) {
    $db->exec("UPDATE users SET last_router_id = ? WHERE id = ?", [$router['id'], $_SESSION['user_id']]);
}

echo json_encode(['success' => true, 'router_id' => $router['id'], 'router_name' => $router['name']]);