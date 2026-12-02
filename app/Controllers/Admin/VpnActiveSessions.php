<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class VpnActiveSessions extends BaseController
{
    public function index()
    {
        $session = session();
        
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (!session('admin_logged_in') && empty($_SESSION['admin_logged_in'])) { return redirect()->to('/login')->with('error', 'Please log in as Super Admin first.'); } $_SESSION['admin_logged_in'] = session('admin_logged_in') ?? $_SESSION['admin_logged_in'];
        $_SESSION['admin_role'] = session('admin_role') ?? $_SESSION['admin_role'] ?? 'superadmin';
        $_SESSION['admin_username'] = session('admin_username') ?? $_SESSION['admin_username'] ?? 'admin';
        $_SESSION['admin_id'] = session('admin_id') ?? $_SESSION['admin_id'] ?? 1;

        $file = APPPATH . 'Views/admin/vpn_active_sessions.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['error' => 'Backup vpn active sessions file not found']);
    }

    public function getActiveSessions()
    {
        $session = session();
        
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (!session('admin_logged_in') && empty($_SESSION['admin_logged_in'])) { return redirect()->to('/login')->with('error', 'Please log in as Super Admin first.'); } $_SESSION['admin_logged_in'] = session('admin_logged_in') ?? $_SESSION['admin_logged_in'];
        $_SESSION['admin_role'] = session('admin_role') ?? $_SESSION['admin_role'] ?? 'superadmin';
        $_SESSION['admin_username'] = session('admin_username') ?? $_SESSION['admin_username'] ?? 'admin';
        $_SESSION['admin_id'] = session('admin_id') ?? $_SESSION['admin_id'] ?? 1;

        $file = APPPATH . 'Views/vpn/admin/api/get_active_sessions.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'API script not found']);
    }

    public function kickSession()
    {
        $session = session();
        
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (!session('admin_logged_in') && empty($_SESSION['admin_logged_in'])) { return redirect()->to('/login')->with('error', 'Please log in as Super Admin first.'); } $_SESSION['admin_logged_in'] = session('admin_logged_in') ?? $_SESSION['admin_logged_in'];
        $_SESSION['admin_role'] = session('admin_role') ?? $_SESSION['admin_role'] ?? 'superadmin';
        $_SESSION['admin_username'] = session('admin_username') ?? $_SESSION['admin_username'] ?? 'admin';
        $_SESSION['admin_id'] = session('admin_id') ?? $_SESSION['admin_id'] ?? 1;

        $file = APPPATH . 'Views/vpn/admin/api/kick_session.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'API script not found']);
    }
}
