<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class AutomatedPaymentProcess extends BaseController
{
    public function index()
    {
        $session = session();
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $file = APPPATH . 'Views/company/automated_payment_process.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['error' => 'Automated payment process view not found']);
    }
}
