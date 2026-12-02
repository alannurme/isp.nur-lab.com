<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}

if (!class_exists('Database')) {
    if (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(ROOTPATH . 'includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

$db = Database::getInstance();

$token = $_GET['token'] ?? $_POST['token'] ?? null;
$admin_id = null;

if ($token) {
    // Validate token
    $db->exec("CREATE TABLE IF NOT EXISTS admin_revert_tokens (
        token VARCHAR(100) PRIMARY KEY,
        admin_id INT NOT NULL,
        created_at DATETIME NOT NULL
    )");
    
    // Cleanup old tokens (older than 10 minutes)
    $db->exec("DELETE FROM admin_revert_tokens WHERE created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
    
    $row = $db->fetchOne("SELECT admin_id FROM admin_revert_tokens WHERE token = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)", [$token]);
    if ($row) {
        $admin_id = (int)$row['admin_id'];
        // Consume token
        $db->exec("DELETE FROM admin_revert_tokens WHERE token = ?", [$token]);
    }
}

// Fallback to session if no token or token invalid
if (!$admin_id && isset($_SESSION['original_admin_id'])) {
    $admin_id = (int)$_SESSION['original_admin_id'];
}

if (!$admin_id) {
    $redirect_target = function_exists('base_url') ? base_url('login') : "../index.php";
    header("Location: " . $redirect_target);
    exit;
}

// Restore admin session
$admin = $db->fetchOne("SELECT * FROM admins WHERE id = ?", [$admin_id]);
if ($admin) {
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_role'] = $admin['role'] ?? 'superadmin';
    $_SESSION['admin_email'] = $admin['email'];

    if (function_exists('session')) {
        session()->set([
            'admin_id'        => $admin['id'],
            'admin_username'  => $admin['username'],
            'admin_logged_in' => true,
            'admin_role'      => $admin['role'] ?? 'superadmin',
            'admin_email'     => $admin['email'],
        ]);
        session()->remove(['user_logged_in', 'user_id', 'company_id', 'role', 'username', 'original_admin_id', 'original_admin_username']);
    }
} else {
    $redirect_target = function_exists('base_url') ? base_url('login') : "../index.php";
    header("Location: " . $redirect_target);
    exit;
}

// Clean up company session from $_SESSION
unset($_SESSION['user_logged_in']);
unset($_SESSION['user_id']);
unset($_SESSION['company_id']);
unset($_SESSION['role']);
unset($_SESSION['username']);
unset($_SESSION['original_admin_id']);
unset($_SESSION['original_admin_username']);

$redirect_target = function_exists('base_url') ? base_url('admin/dashboard') : '../admin/dashboard.php';

// Instant force redirect
if (!headers_sent()) {
    header("Location: " . $redirect_target);
}
echo '<!DOCTYPE html><html><head><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($redirect_target) . '"><script>window.location.replace("' . addslashes($redirect_target) . '");</script></head><body onload="window.location.replace(\'' . addslashes($redirect_target) . '\')"></body></html>';
exit;
