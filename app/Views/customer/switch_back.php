<?php
// customer/switch_back.php — 1:1 Migrated to CodeIgniter 4
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$impersonator_id = $_SESSION['impersonator_id'] ?? $_SESSION['original_admin_id'] ?? null;
$impersonator_role = $_SESSION['impersonator_role'] ?? $_SESSION['admin_role'] ?? 'company_admin';

if ($impersonator_id) {
    // Restore Admin / Reseller session context
    $_SESSION['user_logged_in'] = true;
    $_SESSION['user_id'] = $impersonator_id;
    $_SESSION['role'] = $impersonator_role;
    if (isset($_SESSION['original_admin_id'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $_SESSION['original_admin_id'];
    }

    if (function_exists('session')) {
        session()->set([
            'user_logged_in' => true,
            'user_id'       => $impersonator_id,
            'role'          => $impersonator_role
        ]);
    }

    // Clear Customer impersonation session keys
    unset($_SESSION['impersonator_id']);
    unset($_SESSION['impersonator_role']);

    if ($impersonator_role === 'reseller') {
        $redirect = function_exists('base_url') ? base_url('reseller/dashboard') : '../reseller/dashboard.php';
    } elseif ($impersonator_role === 'superadmin') {
        $redirect = function_exists('base_url') ? base_url('admin/dashboard') : '../admin/dashboard.php';
    } else {
        $redirect = function_exists('base_url') ? base_url('company/dashboard') : '../company/dashboard.php';
    }
} else {
    $redirect = function_exists('base_url') ? base_url('customer/dashboard') : 'dashboard.php';
}

if (!headers_sent()) {
    header("Location: " . $redirect);
}

echo '<!DOCTYPE html><html><head><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($redirect) . '"><script>window.location.href="' . addslashes($redirect) . '";</script></head><body>Redirecting...</body></html>';
exit;
