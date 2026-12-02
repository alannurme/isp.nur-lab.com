<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Reports extends BaseController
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
        return redirect()->to(base_url('company/reports/sales_report'));
    }

    public function sales_report()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/reports/sales_report', $data);
    }

    public function activity_report()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/reports/activity_report', $data);
    }

    public function login_report()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/reports/login_report', $data);
    }

    public function income_report()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/reports/income_report', $data);
    }

    public function reseller_purchases()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/reports/reseller_purchases', $data);
    }

    public function router_offline_report()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/reports/router_offline_report', $data);
    }

    public function due_report()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/reports/due_report', $data);
    }

    public function sms_report()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/reports/sms_report', $data);
    }

    public function ip_logs()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/reports/ip_logs', $data);
    }

    public function _remap($method, ...$params)
    {
        if (method_exists($this, $method)) {
            return $this->$method(...$params);
        }

        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }

        $view_path = 'company/reports/' . $method;
        if (file_exists(APPPATH . 'Views/' . $view_path . '.php')) {
            return view($view_path, $data);
        }

        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
}
