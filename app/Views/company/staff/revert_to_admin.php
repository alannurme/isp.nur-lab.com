<?php
// company/staff/revert_to_admin.php — Revert Staff Impersonation Back to Company Admin
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$redirect_staff = function_exists('base_url') ? base_url('company/staff') : 'index.php';
$redirect_dash  = function_exists('base_url') ? base_url('company/dashboard') : '../dashboard.php';

if (!isset($_SESSION['original_company_user_id'])) {
    header("Location: " . $redirect_dash);
    exit;
}

// Restore Company Admin session
$_SESSION['user_id']        = $_SESSION['original_company_user_id'];
$_SESSION['role']           = $_SESSION['original_company_role'] ?? 'company_admin';
$_SESSION['actual_role']    = $_SESSION['original_company_role'] ?? 'company_admin';
$_SESSION['username']        = $_SESSION['original_company_username'] ?? 'admin';
$_SESSION['user_logged_in'] = true;

if (function_exists('session')) {
    $restore_data = [
        'user_id'        => $_SESSION['original_company_user_id'],
        'role'           => $_SESSION['original_company_role'] ?? 'company_admin',
        'actual_role'    => $_SESSION['original_company_role'] ?? 'company_admin',
        'username'       => $_SESSION['original_company_username'] ?? 'admin',
        'user_logged_in' => true
    ];
    if (isset($_SESSION['original_admin_id'])) {
        $restore_data['original_admin_id']       = $_SESSION['original_admin_id'];
        $restore_data['original_admin_username'] = $_SESSION['original_admin_username'] ?? 'admin';
    }
    session()->set($restore_data);
}

// Clean up Staff impersonation data
unset($_SESSION['original_company_user_id']);
unset($_SESSION['original_company_role']);
unset($_SESSION['original_company_username']);

header("Location: " . $redirect_staff);
exit;