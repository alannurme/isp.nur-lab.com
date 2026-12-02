<?php
// Global Subscription Check for Company Panel
// Ensures company has an active, non-expired subscription.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once defined('ROOTPATH') ? ROOTPATH . 'includes/db.php' : __DIR__ . '/../../../includes/db.php';
// Redundant schema check removed for performance
// require_once __DIR__ . '/../../includes/schema.php';
// initializeSchema();
$db = Database::getInstance();

$is_super_admin_viewing = isset($_SESSION['admin_logged_in']) && isset($_GET['super_admin_view_company_id']);
if ($is_super_admin_viewing) {
    $company_id = (int)$_GET['super_admin_view_company_id'];
} else {
    $company_id = $_SESSION['company_id'] ?? null;
}
if (!$company_id) {
    header("Location: ../../index.php");
    exit;
}

// Skip check if on the subscription page itself to avoid loops
$request_uri = $_SERVER['REQUEST_URI'] ?? '';
$current_page = basename($_SERVER['PHP_SELF'] ?? '');
if (strpos($request_uri, 'subscription') !== false || $current_page === 'subscription.php') {
    return;
}

// Fetch active subscription using SubscriptionHelper
if (file_exists(ROOTPATH . 'includes/subscription_helper.php')) {
    require_once ROOTPATH . 'includes/subscription_helper.php';
} elseif (file_exists(APPPATH . '../includes/subscription_helper.php')) {
    require_once APPPATH . '../includes/subscription_helper.php';
}

$active_sub = class_exists('SubscriptionHelper') ? SubscriptionHelper::getActiveSubscription($company_id) : $db->fetchOne("
    SELECT * FROM subscriptions 
    WHERE company_id = ? 
    AND DATE(end_date) >= CURDATE()
    AND status NOT IN ('cancelled', 'refunded', 'inactive')
    ORDER BY end_date DESC, id DESC LIMIT 1
", [$company_id]);

if (!$active_sub) {
    $_SESSION['subscription_expired'] = true;
    $_SESSION['subscription_expired_company_id'] = $company_id;
} else {
    $_SESSION['subscription_expired'] = false;
    $_SESSION['subscription_expired_company_id'] = $company_id;
}

if ($_SESSION['subscription_expired']) {
    $allowed_pages = ['subscription.php', 'logout.php', 'payment_gateway.php', 'recharge_process.php', 'subscription'];

    if (!in_array($current_page, $allowed_pages)) {
        if (class_exists('SubscriptionHelper')) {
            SubscriptionHelper::enforceSubscriptionGuard();
        }

        // Fallback redirect if guard didn't exit
        $redirect_url = function_exists('cb_url') ? cb_url('settings/subscription.php') : '/company/settings/subscription.php';
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Subscription expired.', 'redirect' => $redirect_url]);
            exit;
        }

        $_SESSION['subscription_error'] = "Your subscription has expired. Please renew your plan to continue.";
        header("Location: " . $redirect_url . "?reason=expired");
        exit;
    }
}

// Export for use in other files
$_SESSION['active_subscription'] = $active_sub;
