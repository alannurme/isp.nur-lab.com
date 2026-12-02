<?php
// company/reports/get_activities.php — Return JSON activity logs for a specific login session
if (session_status() === PHP_SESSION_NONE) { session_start(); }

header('Content-Type: application/json');

$project_root = defined('ROOTPATH') ? ROOTPATH : realpath(__DIR__ . '/../../../../') . '/';

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

$login_id = $_GET['login_id'] ?? null;
if (!$login_id) {
    echo json_encode(['success' => false, 'message' => 'Login ID required.']);
    exit;
}

// Fetch session info from ip_logs
$session_log = $db->fetchOne("SELECT * FROM ip_logs WHERE id = ? AND company_id = ?", [$login_id, $company_id]);
if (!$session_log) {
    echo json_encode(['success' => false, 'activities' => []]);
    exit;
}

$username = $session_log['username'];
$login_time = $session_log['created_at'] ?? $session_log['login_time'] ?? null;

// Find next login time or 24h window
$next_log = $db->fetchOne(
    "SELECT created_at FROM ip_logs WHERE username = ? AND company_id = ? AND id > ? ORDER BY id ASC LIMIT 1",
    [$username, $company_id, $login_id]
);
$logout_time = $next_log ? $next_log['created_at'] : date('Y-m-d H:i:s', strtotime($login_time . ' +24 hours'));

// Fetch activities by user created between login_time and logout_time
$activities = [];
if ($login_time) {
    $activities = $db->fetchAll(
        "SELECT action, description, target_type, target_id, created_at 
         FROM activity_logs 
         WHERE company_id = ? AND created_at >= ? AND created_at <= ? 
         ORDER BY created_at ASC LIMIT 100",
        [$company_id, $login_time, $logout_time]
    );
}

echo json_encode([
    'success'    => true,
    'activities' => $activities
]);