<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Api extends BaseController
{
    public function handle($script = '')
    {
        $session = session();
        
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // Strict Super Admin Authentication Check
        $isAdmin = (session('admin_logged_in') === true || !empty($_SESSION['admin_logged_in']));
        if (!$isAdmin) {
            if ($this->request->isAJAX() || $this->request->getHeaderLine('Accept') === 'application/json') {
                return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => 'Super Admin authentication required']);
            }
            return redirect()->to('/login')->with('error', 'Please log in as Super Admin first.');
        }

        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_role']      = session('admin_role') ?? $_SESSION['admin_role'] ?? 'superadmin';
        $_SESSION['admin_username']  = session('admin_username') ?? $_SESSION['admin_username'] ?? 'admin';
        $_SESSION['admin_id']        = session('admin_id') ?? $_SESSION['admin_id'] ?? 1;

        // Path Traversal Sanitization & Alphanumeric Whitelist
        $cleanScript = str_replace('.php', '', basename(trim($script)));
        if ($cleanScript === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $cleanScript)) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'error' => 'Invalid script request']);
        }

        $project_root = defined('ROOTPATH') ? ROOTPATH : realpath(FCPATH . '../') . '/';
        $target_file = null;
        $candidate = APPPATH . 'Views/api/admin/' . $cleanScript . '.php';
        $realCand = realpath($candidate);
        $realAdminDir = realpath(APPPATH . 'Views/api/admin');

        if ($realCand && $realAdminDir && str_starts_with($realCand, $realAdminDir) && is_file($realCand)) {
            $target_file = $realCand;
        }

        if ($target_file) {
            if (!class_exists('Database')) {
                if (file_exists($project_root . 'includes/db.php')) {
                    require_once $project_root . 'includes/db.php';
                }
            }
            chdir(dirname($target_file));
            require $target_file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => 'Admin API endpoint not found']);
    }
}

