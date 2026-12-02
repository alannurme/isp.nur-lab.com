<?php
// reseller/revert_to_company.php — 1:1 Migrated to CodeIgniter 4
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$redirect_dashboard = function_exists('base_url') ? base_url('reseller/dashboard') : 'dashboard.php';
$redirect_company = function_exists('base_url') ? base_url('company/resellers') : '../company/resellers/index.php';

if (!isset($_SESSION['original_company_user_id'])) {
    header("Location: " . $redirect_dashboard);
    exit;
}

// Restore Company Admin session
$_SESSION['user_id'] = $_SESSION['original_company_user_id'];
$_SESSION['role'] = $_SESSION['original_company_role'];
$_SESSION['username'] = $_SESSION['original_company_username'];
$_SESSION['user_logged_in'] = true;

if (function_exists('session')) {
    $restore_data = [
        'user_id' => $_SESSION['original_company_user_id'],
        'role' => $_SESSION['original_company_role'],
        'username' => $_SESSION['original_company_username'],
        'user_logged_in' => true
    ];
    if (isset($_SESSION['original_admin_id'])) {
        $restore_data['original_admin_id'] = $_SESSION['original_admin_id'];
        $restore_data['original_admin_username'] = $_SESSION['original_admin_username'] ?? 'admin';
    }
    session()->set($restore_data);
}

// Clean up Reseller impersonation data and caches (Keep original_admin_id intact)
unset($_SESSION['original_company_user_id']);
unset($_SESSION['original_company_role']);
unset($_SESSION['original_company_username']);
unset($_SESSION['reseller_router_cache']);

header("Location: " . $redirect_company);
exit;
