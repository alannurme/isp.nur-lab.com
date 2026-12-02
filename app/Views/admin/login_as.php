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

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: " . (function_exists('base_url') ? base_url('login') : "../index.php"));
    exit;
}

if (!class_exists('Database')) {
    if (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(ROOTPATH . 'includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

$db = Database::getInstance();

$company_id = $_GET['company_id'] ?? $_GET['id'] ?? null;

if ($company_id) {
    $user = $db->fetchOne("SELECT * FROM users WHERE company_id = ? AND role = 'company_admin' AND status = 'active'", [$company_id]);

    if ($user) {
        // preserve super admin session data
        $_SESSION['original_admin_id'] = $_SESSION['admin_id'];
        $_SESSION['original_admin_username'] = $_SESSION['admin_username'];

        // set company admin session data
        $_SESSION['user_logged_in'] = true;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['company_id'] = $user['company_id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['username'] = $user['username'];

        if (function_exists('session')) {
            session()->set([
                'user_logged_in' => true,
                'user_id'        => $user['id'],
                'company_id'     => $user['company_id'],
                'role'           => $user['role'],
                'username'       => $user['username'],
                'original_admin_id'       => $_SESSION['admin_id'],
                'original_admin_username' => $_SESSION['admin_username'],
            ]);
        }

        // Initialise Router Connection
        if (!empty($user['last_router_id'])) {
            $last_router = $db->fetchOne(
                "SELECT * FROM routers WHERE id = ? AND company_id = ? AND status = 'enabled'",
                [$user['last_router_id'], $user['company_id']]
            );
            if ($last_router) {
                $_SESSION['router_id'] = $last_router['id'];
                $_SESSION['router_name'] = $last_router['name'];
            }
        } else {
            // Fallback: If only one router exists, auto-connect
            $routers = $db->fetchAll("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled'", [$user['company_id']]);
            if (count($routers) === 1) {
                $single_router = $routers[0];
                $_SESSION['router_id'] = $single_router['id'];
                $_SESSION['router_name'] = $single_router['name'];
                $db->exec("UPDATE users SET last_router_id = ? WHERE id = ?", [$single_router['id'], $user['id']]);
            }
        }

        $target_redirect = function_exists('base_url') ? base_url('company/dashboard') : "../company/dashboard.php";
        if (!headers_sent()) {
            header("Location: " . $target_redirect);
        }
        echo '<!DOCTYPE html><html><head><script>window.location.replace("' . addslashes($target_redirect) . '");</script></head><body><script>window.location.replace("' . addslashes($target_redirect) . '");</script></body></html>';
        exit;
    } else {
        $target_redirect = function_exists('base_url') ? base_url('admin/companies') : "companies.php";
        if (!headers_sent()) {
            header("Location: " . $target_redirect);
        }
        echo '<!DOCTYPE html><html><head><script>window.location.replace("' . addslashes($target_redirect) . '");</script></head><body><script>window.location.replace("' . addslashes($target_redirect) . '");</script></body></html>';
        exit;
    }
} else {
    $target_redirect = function_exists('base_url') ? base_url('admin/companies') : "companies.php";
    if (!headers_sent()) {
        header("Location: " . $target_redirect);
    }
    echo '<!DOCTYPE html><html><head><script>window.location.replace("' . addslashes($target_redirect) . '");</script></head><body><script>window.location.replace("' . addslashes($target_redirect) . '");</script></body></html>';
    exit;
}
