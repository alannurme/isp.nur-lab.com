<?php

namespace App\Controllers\Reseller;

use App\Controllers\BaseController;

class ManageCustomers extends BaseController
{
    public function index()
    {
        $session = session();
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (session('user_id')) {
            $_SESSION['company_id']     = session('company_id');
            $_SESSION['user_logged_in'] = session('user_logged_in');
            $_SESSION['role']           = session('role');
            $_SESSION['user_id']        = session('user_id');
            $_SESSION['username']       = session('username');
        }

        $file = APPPATH . 'Views/reseller/manage_customers.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['error' => 'File not found']);
    }
}
