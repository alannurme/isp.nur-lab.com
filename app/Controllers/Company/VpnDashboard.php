<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class VpnDashboard extends BaseController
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

        // Auto-register/retrieve VPN customer for this company
        $email = $company['email'] ?? '';
        $customer = [];
        if ($email) {
            try {
                $customer = $db->query("SELECT * FROM vpn_customers WHERE email = ?", [$email])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        if (empty($customer) && !empty($company)) {
            $phone = $company['phone'] ?? '123456';
            $password_hash = password_hash($phone, PASSWORD_DEFAULT);
            try {
                $db->query(
                    "INSERT INTO vpn_customers (name, email, password, phone, address, balance) VALUES (?, ?, ?, ?, ?, ?)",
                    [$company['company_name'] ?? 'Company', $email, $password_hash, $phone, $company['address'] ?? '', 0.00]
                );
                $customer = $db->query("SELECT * FROM vpn_customers WHERE email = ?", [$email])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        $customer_id_real = $customer['id'] ?? 0;
        if ($customer_id_real) {
            $session->set('real_customer_id', $customer_id_real);
            $session->set('customer_name', $customer['name'] ?? '');
        }

        // Self-healing column check for branch_id
        try {
            $db->query("ALTER TABLE vpn_accounts ADD COLUMN branch_id INT DEFAULT NULL");
        } catch (\Throwable $e) {}

        // Check if switching VPN
        $switch_id = (int)($request->getGet('switch') ?? $request->getGet('vpn_id') ?? 0);
        if ($switch_id && $customer_id_real) {
            $session->set('active_vpn_id_' . $customer_id_real, $switch_id);
            $vpn_id = $switch_id;
        } else {
            $vpn_id = $session->get('active_vpn_id_' . $customer_id_real) ?? 0;
        }

        if (!$vpn_id && $customer_id_real) {
            try {
                $first_vpn = $db->query("SELECT v.id FROM vpn_accounts v WHERE v.customer_id = ? ORDER BY v.id DESC LIMIT 1", [$customer_id_real])->getRowArray();
                if ($first_vpn) {
                    $vpn_id = $first_vpn['id'];
                    $session->set('active_vpn_id_' . $customer_id_real, $vpn_id);
                }
            } catch (\Throwable $e) {}
        }

        $all_vpns = [];
        if ($customer_id_real) {
            try {
                $all_vpns = $db->query("SELECT v.id, v.vpn_user, b.name as branch_name FROM vpn_accounts v LEFT JOIN branches b ON b.id = v.branch_id WHERE v.customer_id = ? ORDER BY v.id DESC", [$customer_id_real])->getResultArray();
            } catch (\Throwable $e) {}
        }

        $vpn = null;
        if ($vpn_id && $customer_id_real) {
            try {
                $vpn = $db->query("SELECT v.*, r.name as router_name, r.ip_address, b.name as branch_name 
                                  FROM vpn_accounts v 
                                  LEFT JOIN vpn_routers r ON v.router_id = r.id 
                                  LEFT JOIN branches b ON b.id = v.branch_id
                                  WHERE v.id = ? AND v.customer_id = ?", [$vpn_id, $customer_id_real])->getRowArray();
            } catch (\Throwable $e) {}
        }

        $ports = [];
        if ($vpn_id) {
            try {
                $ports = $db->query("SELECT * FROM vpn_port_forwards WHERE vpn_id = ?", [$vpn_id])->getResultArray();
            } catch (\Throwable $e) {}
        }

        $wallet_balance = (float)($customer['balance'] ?? 0);

        $pending_pay = null;
        if ($customer_id_real) {
            try {
                $pending_pay = $db->query("SELECT id, invoice_id, status, amount, created_at FROM vpn_payments WHERE customer_id = ? AND status != 'COMPLETED' ORDER BY id DESC LIMIT 1", [$customer_id_real])->getRowArray();
            } catch (\Throwable $e) {}
        }

        $site_name = 'NUR LAB ISP';
        try {
            $site_row = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")->getRowArray();
            if ($site_row && !empty($site_row['setting_value'])) {
                $site_name = $site_row['setting_value'];
            }
        } catch (\Throwable $e) {}

        $pkgs = [];
        try {
            // Self healing column check
            try {
                $db->query("ALTER TABLE vpn_packages ADD COLUMN router_id INT DEFAULT NULL");
            } catch (\Throwable $e) {}
            
            $pkgs = $db->query("SELECT p.*, r.name as router_name, r.vpn_type as router_vpn_type FROM vpn_packages p LEFT JOIN vpn_routers r ON p.router_id = r.id ORDER BY p.price ASC")->getResultArray();
        } catch (\Throwable $e) {}

        $data = [
            'company'          => $company,
            'customer'         => $customer,
            'customer_id_real' => $customer_id_real,
            'vpn_id'           => $vpn_id,
            'all_vpns'         => $all_vpns,
            'vpn'              => $vpn,
            'ports'            => $ports,
            'wallet_balance'   => $wallet_balance,
            'pending_pay'      => $pending_pay,
            'site_name'        => $site_name,
            'pkgs'             => $pkgs,
        ];

        return view('company/vpn_dashboard', $data);
    }
}
