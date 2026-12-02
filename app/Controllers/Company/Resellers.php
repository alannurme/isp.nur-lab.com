<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Resellers extends BaseController
{
    private function prepareSessionAndData()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $is_super_admin_viewing = $session->get('admin_logged_in') && $request->getGet('super_admin_view_company_id') !== null;

        if (!$is_super_admin_viewing) {
            $company_id = $session->get('company_id');
            if (!$company_id || ($session->get('role') !== 'company_admin' && $session->get('role') !== 'manager')) {
                return false;
            }
        } else {
            $company_id = (int)$request->getGet('super_admin_view_company_id');
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['company_id'] = $company_id;
        $_SESSION['user_logged_in'] = true;
        $_SESSION['role'] = $session->get('role') ?? $_SESSION['role'] ?? 'company_admin';
        $_SESSION['user_id'] = $session->get('user_id') ?? $_SESSION['user_id'] ?? 1;
        $_SESSION['username'] = $session->get('username') ?? $_SESSION['username'] ?? 'admin';

        $company = [];
        if ($company_id) {
            try {
                $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        return ['company_id' => $company_id, 'company' => $company];
    }

    public function index()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/resellers/index', $data);
    }

    public function billing()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/resellers/billing', $data);
    }

    public function custom_rates()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/resellers/custom_rates', $data);
    }

    public function login_as()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/resellers/login_as', $data);
    }

    public function view_invoice()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false && empty($_GET['token'])) {
            return redirect()->to('/login');
        }
        return view('company/resellers/view_invoice', $data ?: []);
    }
}
