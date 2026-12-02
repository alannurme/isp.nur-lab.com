<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Recharge extends BaseController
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
        if (file_exists(APPPATH . 'Views/company/recharge.php')) {
            return view('company/recharge', $data);
        }
        return view('company/recharge/index', $data);
    }

    public function process()
    {
        $this->prepareSessionAndData();
        if (file_exists(APPPATH . 'Views/company/recharge_process.php')) {
            require APPPATH . 'Views/company/recharge_process.php';
            exit;
        }
        $project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
        if (file_exists($project_root . 'backup/company/recharge_process.php')) {
            require $project_root . 'backup/company/recharge_process.php';
            exit;
        }
        return redirect()->to('company/recharge');
    }

    public function reverseProcess()
    {
        $this->prepareSessionAndData();
        if (file_exists(APPPATH . 'Views/company/recharge_reverse_process.php')) {
            require APPPATH . 'Views/company/recharge_reverse_process.php';
            exit;
        }
        return redirect()->to('company/recharge_history');
    }

    public function checkCustomer()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $username = trim($request->getPost('username') ?? '');
        if (empty($username)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Empty username']);
        }

        $user = $db->query("SELECT id, username, fullname, connection_type FROM users WHERE username = ? AND company_id = ? AND role = 'customer'", [$username, $company_id])->getRowArray();

        if ($user) {
            return $this->response->setJSON([
                'status'   => 'found',
                'type'     => $user['connection_type'] ?? 'hotspot',
                'fullname' => $user['fullname'] ?? 'Unknown'
            ]);
        } else {
            return $this->response->setJSON(['status' => 'not_found']);
        }
    }
}
