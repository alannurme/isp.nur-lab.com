<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Vouchers extends BaseController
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
        return view('company/vouchers/index', $data);
    }

    public function profiles()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/vouchers/profiles', $data);
    }

    public function templates()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/vouchers/templates', $data);
    }

    public function stock()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/vouchers/stock', $data);
    }

    public function history()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/vouchers/history', $data);
    }

    public function unassigned()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/vouchers/unassigned', $data);
    }

    public function print()
    {
        $data = $this->prepareSessionAndData();
        if ($data === false) {
            return redirect()->to('/login');
        }
        return view('company/vouchers/print', $data);
    }
}
