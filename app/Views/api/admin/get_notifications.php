<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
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
if (!class_exists('NotificationHelper')) {
    if (file_exists($project_root . 'includes/notification_helper.php')) {
        require_once $project_root . 'includes/notification_helper.php';
    } elseif (file_exists(__DIR__ . '/../../includes/notification_helper.php')) {
        require_once __DIR__ . '/../../includes/notification_helper.php';
    }
}

$db = Database::getInstance();
$admin_id = $_SESSION['admin_id'];

$unread_count = NotificationHelper::getUnreadCount($admin_id, 'superadmin');
$latest = NotificationHelper::getLatest($admin_id, 'superadmin', null, 5);

echo json_encode([
    'success' => true,
    'unread_count' => $unread_count,
    'notifications' => $latest
]);
