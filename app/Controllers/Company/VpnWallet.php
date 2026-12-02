<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class VpnWallet extends BaseController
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
                $customer = $db->query("SELECT id, balance FROM vpn_customers WHERE email = ?", [$email])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        $real_cid = $customer['id'] ?? 0;
        $balance  = (float)($customer['balance'] ?? 0.00);

        if ($real_cid) {
            $session->set('real_customer_id', $real_cid);
        }

        $transactions = [];
        if ($real_cid) {
            try {
                $transactions = $db->query("SELECT * FROM vpn_wallet_transactions WHERE customer_id = ? ORDER BY id DESC LIMIT 30", [$real_cid])->getResultArray();
            } catch (\Throwable $e) {}
        }

        $config = [];
        try {
            $settings_rows = $db->query("SELECT setting_key AS `key`, setting_value AS value FROM settings WHERE setting_key IN ('uddoktapay_api_key', 'uddoktapay_api_url', 'uddoktapay_status', 'piprapay_api_key', 'piprapay_api_url', 'piprapay_status', 'site_name')")->getResultArray();
            foreach ($settings_rows as $row) {
                $config[$row['key']] = $row['value'];
            }
        } catch (\Throwable $e) {}

        $up_api_key = $config['uddoktapay_api_key'] ?? '';
        $up_api_url = $config['uddoktapay_api_url'] ?? '';
        $up_active  = !empty($up_api_key) && !empty($up_api_url) && in_array($config['uddoktapay_status'] ?? 'inactive', ['active', 'enabled', 'on']);

        $pp_api_key = $config['piprapay_api_key'] ?? '';
        $pp_api_url = !empty($config['piprapay_api_url']) ? $config['piprapay_api_url'] : 'https://pay.nur-lab.com';
        $pp_active  = !empty($pp_api_key) && !empty($pp_api_url) && in_array($config['piprapay_status'] ?? 'inactive', ['active', 'enabled', 'on']);

        $any_active = $up_active || $pp_active;
        $site_name  = $config['site_name'] ?? 'NUR LAB ISP';

        $data = [
            'company'      => $company,
            'customer'     => $customer,
            'real_cid'     => $real_cid,
            'balance'      => $balance,
            'transactions' => $transactions,
            'config'       => $config,
            'up_active'    => $up_active,
            'pp_active'    => $pp_active,
            'any_active'   => $any_active,
            'site_name'    => $site_name,
            'error'        => session()->getFlashdata('error'),
            'msg'          => session()->getFlashdata('msg'),
        ];

        return view('company/vpn_wallet', $data);
    }
}
