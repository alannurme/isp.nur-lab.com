<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Companies extends BaseController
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

        $file = APPPATH . 'Views/admin/companies.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['error' => 'Backup admin companies file not found']);
    }

    public function loginAs($id = null)
    {
        $session = session();
        
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $_GET['action'] = 'login_as';
        $_GET['id'] = $id;

        $file = APPPATH . 'Views/admin/companies.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return redirect()->to('/company/dashboard');
    }

    public function revert()
    {
        $session = session();
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $file = APPPATH . 'Views/admin/revert_to_admin.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return redirect()->to('admin/companies');
    }
}
