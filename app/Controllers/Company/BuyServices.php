<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class BuyServices extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $is_super_admin_viewing = $session->get('admin_logged_in') && $request->getGet('super_admin_view_company_id') !== null;

        if (!$is_super_admin_viewing) {
            $company_id = $session->get('company_id');
            if (!$company_id || ($session->get('role') !== 'company_admin' && $session->get('role') !== 'manager')) {
                return redirect()->to('/login');
            }
        } else {
            $company_id = (int)$request->getGet('super_admin_view_company_id');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $services = [];
        try {
            $services = $db->query("SELECT * FROM landing_services ORDER BY sort_order ASC, id DESC")->getResultArray();
        } catch (\Throwable $e) {}

        $gateway_map = [];
        try {
            $settings_rows = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('uddoktapay_status', 'paystation_status', 'piprapay_status', 'aamarpay_status', 'eps_status')")->getResultArray();
            foreach ($settings_rows as $s) {
                $gateway_map[$s['setting_key']] = $s['setting_value'];
            }
        } catch (\Throwable $e) {}

        $data = [
            'company_id'  => $company_id,
            'company'     => $company,
            'services'    => $services,
            'gateway_map' => $gateway_map,
        ];

        return view('company/buy_services', $data);
    }
}
