<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class LoginAs extends BaseController
{
    public function index()
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (!isset($_SESSION['admin_logged_in'])) {
            return redirect()->to(base_url('login'));
        }

        if (!class_exists('Database')) {
            if (file_exists(ROOTPATH . 'includes/db.php')) {
                require_once ROOTPATH . 'includes/db.php';
            }
        }
        $db = \Database::getInstance();

        $company_id = $this->request->getGet('company_id') ?? $this->request->getGet('id') ?? $_GET['company_id'] ?? $_GET['id'] ?? null;

        if ($company_id) {
            $user = $db->fetchOne("SELECT * FROM users WHERE company_id = ? AND role = 'company_admin' AND status = 'active'", [$company_id]);

            if ($user) {
                $admin_id = $_SESSION['admin_id'] ?? session()->get('admin_id') ?? 1;
                $admin_user = $_SESSION['admin_username'] ?? session()->get('admin_username') ?? 'admin';
                $admin_email = $_SESSION['admin_email'] ?? session()->get('admin_email') ?? '';
                $admin_role = $_SESSION['admin_role'] ?? session()->get('admin_role') ?? 'superadmin';

                // Create revert token in database for maximum reliability across session/domain switches
                $token = bin2hex(random_bytes(16));
                try {
                    $db->exec("CREATE TABLE IF NOT EXISTS admin_revert_tokens (
                        token VARCHAR(100) PRIMARY KEY,
                        admin_id INT NOT NULL,
                        created_at DATETIME NOT NULL
                    )");
                    $db->exec("DELETE FROM admin_revert_tokens WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
                    $db->exec("INSERT INTO admin_revert_tokens (token, admin_id, created_at) VALUES (?, ?, NOW())", [$token, $admin_id]);
                } catch (\Throwable $e) {
                    // Ignore DB table errors if already existing
                }

                $_SESSION['original_admin_id'] = $admin_id;
                $_SESSION['original_admin_username'] = $admin_user;
                $_SESSION['original_admin_email'] = $admin_email;
                $_SESSION['original_admin_role'] = $admin_role;
                $_SESSION['admin_revert_token'] = $token;

                $_SESSION['user_logged_in'] = true;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['company_id'] = $user['company_id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['username'] = $user['username'];

                session()->set([
                    'user_logged_in'           => true,
                    'user_id'                  => $user['id'],
                    'company_id'               => $user['company_id'],
                    'role'                     => $user['role'],
                    'username'                 => $user['username'],
                    'original_admin_id'        => $admin_id,
                    'original_admin_username'  => $admin_user,
                    'original_admin_email'     => $admin_email,
                    'original_admin_role'      => $admin_role,
                    'admin_revert_token'       => $token,
                ]);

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
                    $routers = $db->fetchAll("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled'", [$user['company_id']]);
                    if (count($routers) === 1) {
                        $single_router = $routers[0];
                        $_SESSION['router_id'] = $single_router['id'];
                        $_SESSION['router_name'] = $single_router['name'];
                        $db->exec("UPDATE users SET last_router_id = ? WHERE id = ?", [$single_router['id'], $user['id']]);
                    }
                }

                return redirect()->to(base_url('company/dashboard'));
            }
        }

        return redirect()->to(base_url('admin/companies'));
    }

    public function revert()
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $token = $this->request->getGet('token') ?? $_GET['token'] ?? $_SESSION['admin_revert_token'] ?? null;
        $admin_id = null;

        if (!class_exists('Database')) {
            if (file_exists(ROOTPATH . 'includes/db.php')) {
                require_once ROOTPATH . 'includes/db.php';
            }
        }
        $db = \Database::getInstance();

        if ($token) {
            try {
                $row = $db->fetchOne("SELECT admin_id FROM admin_revert_tokens WHERE token = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)", [$token]);
                if ($row) {
                    $admin_id = (int)$row['admin_id'];
                    $db->exec("DELETE FROM admin_revert_tokens WHERE token = ?", [$token]);
                }
            } catch (\Throwable $e) {}
        }

        if (!$admin_id && isset($_SESSION['original_admin_id'])) {
            $admin_id = (int)$_SESSION['original_admin_id'];
        }

        if (!$admin_id && session()->get('original_admin_id')) {
            $admin_id = (int)session()->get('original_admin_id');
        }

        // Fallback to primary admin account if needed
        if (!$admin_id) {
            $admin_id = 1;
        }

        $admin = $db->fetchOne("SELECT * FROM admins WHERE id = ?", [$admin_id]);
        if ($admin) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_role'] = $admin['role'] ?? 'superadmin';
            $_SESSION['admin_email'] = $admin['email'] ?? 'admin@isp.nur-lab.com';

            session()->set([
                'admin_id'        => $admin['id'],
                'admin_username'  => $admin['username'],
                'admin_logged_in' => true,
                'admin_role'      => $admin['role'] ?? 'superadmin',
                'admin_email'     => $admin['email'] ?? 'admin@isp.nur-lab.com',
            ]);
        }

        unset($_SESSION['user_logged_in'], $_SESSION['user_id'], $_SESSION['company_id'], $_SESSION['role'], $_SESSION['username'], $_SESSION['original_admin_id'], $_SESSION['original_admin_username'], $_SESSION['original_admin_email'], $_SESSION['original_admin_role'], $_SESSION['admin_revert_token']);
        session()->remove(['user_logged_in', 'user_id', 'company_id', 'role', 'username', 'original_admin_id', 'original_admin_username', 'original_admin_email', 'original_admin_role', 'admin_revert_token']);

        return redirect()->to(base_url('admin/dashboard'));
    }
}
