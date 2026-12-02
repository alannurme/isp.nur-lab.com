<?php
// company/resellers/login_as.php
$project_root = defined('ROOTPATH') ? ROOTPATH : realpath(__DIR__ . '/../../../../') . '/';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Check if requester is a Company Admin
if (!isset($_SESSION['user_logged_in']) || $_SESSION['role'] !== 'company_admin') {
    $target = function_exists('base_url') ? base_url('company/login') : '../../index.php';
    header("Location: " . $target);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(__DIR__ . '/../../../../includes/db.php')) {
        require_once __DIR__ . '/../../../../includes/db.php';
    }
}

$db = Database::getInstance();

$reseller_id = $_GET['id'] ?? null;
$company_id = $_SESSION['company_id'] ?? 1;

if ($reseller_id) {
    // Verify the reseller belongs to this company
    $reseller = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ? AND role = 'reseller' AND status = 'active'", [$reseller_id, $company_id]);

    if ($reseller) {
        // Save current company admin session data
        $_SESSION['original_company_user_id'] = $_SESSION['user_id'] ?? null;
        $_SESSION['original_company_role'] = $_SESSION['role'] ?? null;
        $_SESSION['original_company_username'] = $_SESSION['username'] ?? null;

        // Switch to Reseller session
        $_SESSION['user_id'] = $reseller['id'];
        $_SESSION['role'] = $reseller['role'];
        $_SESSION['username'] = $reseller['username'];

        if (function_exists('session')) {
            $sess_data = [
                'user_id' => $reseller['id'],
                'role' => $reseller['role'],
                'username' => $reseller['username'],
                'original_company_user_id' => $_SESSION['original_company_user_id'],
                'original_company_role' => $_SESSION['original_company_role'],
                'original_company_username' => $_SESSION['original_company_username']
            ];
            if (isset($_SESSION['original_admin_id'])) {
                $sess_data['original_admin_id'] = $_SESSION['original_admin_id'];
                $sess_data['original_admin_username'] = $_SESSION['original_admin_username'] ?? 'admin';
            }
            session()->set($sess_data);
        }

        // Initialise Router Connection for Reseller if needed
        if (!empty($reseller['last_router_id'])) {
            $last_router = $db->fetchOne(
                "SELECT * FROM routers WHERE id = ? AND company_id = ? AND status = 'enabled'",
                [$reseller['last_router_id'], $company_id]
            );
            if ($last_router) {
                $_SESSION['router_id'] = $last_router['id'];
                $_SESSION['router_name'] = $last_router['name'];
            }
        }

        $target = function_exists('base_url') ? base_url('reseller/dashboard') : '../../reseller/dashboard.php';
        header("Location: " . $target);
        exit;
    } else {
        die("Reseller not found, inactive, or unauthorized.");
    }
} else {
    $target = function_exists('base_url') ? base_url('company/resellers') : 'index.php';
    header("Location: " . $target);
    exit;
}
