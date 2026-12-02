<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class VpnPayments extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $is_super_admin_viewing = $session->get('admin_logged_in') && $request->getGet('super_admin_view_company_id') !== null;

        if (!$is_super_admin_viewing) {
            $company_id = $session->get('company_id');
            if (!$company_id || $session->get('role') !== 'company_admin') {
                return redirect()->to('/login');
            }
        } else {
            $company_id = (int)$request->getGet('super_admin_view_company_id');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $email = $company['email'] ?? '';
        $customer = [];
        if ($email) {
            try {
                $customer = $db->query("SELECT id FROM vpn_customers WHERE email = ?", [$email])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }
        $real_cid = $customer['id'] ?? 0;

        $payments = [];
        if ($real_cid) {
            try {
                $payments = $db->query("SELECT * FROM vpn_payments WHERE customer_id = ? ORDER BY id DESC LIMIT 100", [$real_cid])->getResultArray();
            } catch (\Throwable $e) {}
        }

        $site_name = 'NUR LAB ISP';
        try {
            $site_row = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")->getRowArray();
            if ($site_row && !empty($site_row['setting_value'])) {
                $site_name = $site_row['setting_value'];
            }
        } catch (\Throwable $e) {}

        $data = [
            'company'   => $company,
            'customer'  => $customer,
            'real_cid'  => $real_cid,
            'payments'  => $payments,
            'site_name' => $site_name,
        ];

        return view('company/vpn_payments', $data);
    }
}
