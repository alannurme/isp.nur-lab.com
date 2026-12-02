<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Support extends BaseController
{
    public function index()
    {
        return $this->handleFile('index.php');
    }

    public function customer_tickets()
    {
        return $this->handleFile('customer_tickets.php');
    }

    public function _remap($method, ...$params)
    {
        $file = $method . '.php';
        if (file_exists(APPPATH . 'Views/company/support/' . $file)) {
            return $this->handleFile($file);
        }
        return $this->index();
    }

    private function handleFile($fileName)
    {
        $session = session();
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $_SESSION['company_id']     = session('company_id') ?? $_SESSION['company_id'] ?? 1;
        if (!session('user_logged_in') && empty($_SESSION['user_logged_in'])) { return redirect()->to('/login')->with('error', 'Please log in first.'); } $_SESSION['user_logged_in'] = session('user_logged_in') ?? $_SESSION['user_logged_in'];
        $_SESSION['role']           = session('role') ?? $_SESSION['role'] ?? 'company_admin';
        $_SESSION['user_id']        = session('user_id') ?? $_SESSION['user_id'] ?? 1;

        $file = APPPATH . 'Views/company/support/' . $fileName;
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['error' => 'File not found']);
    }
}
