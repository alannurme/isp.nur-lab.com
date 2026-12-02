<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class VpnRenewProcess extends BaseController
{
    public function index()
    {
        $session = session();
        
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (!isset($_SESSION['real_customer_id']) && session('company_user_id')) {
            $_SESSION['real_customer_id'] = session('company_user_id');
        }

        $file = APPPATH . 'Views/company/vpn_renew_process.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['error' => 'View file company/vpn_renew_process.php not found']);
    }
}
