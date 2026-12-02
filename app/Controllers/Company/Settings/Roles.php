<?php

namespace App\Controllers\Company\Settings;

use App\Controllers\BaseController;

class Roles extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request ?? \Config\Services::request();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        // Auto create required tables
        try {
            $db->query("CREATE TABLE IF NOT EXISTS custom_roles (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL,
                role_key VARCHAR(50) NOT NULL,
                role_name VARCHAR(100) NOT NULL,
                UNIQUE KEY uq_company_role (company_id, role_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $db->query("CREATE TABLE IF NOT EXISTS role_permissions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL,
                role VARCHAR(50) NOT NULL,
                permission_key VARCHAR(100) NOT NULL,
                allowed TINYINT(1) DEFAULT 0,
                UNIQUE KEY uq_role_perm (company_id, role, permission_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (\Throwable $e) {}

        // Ensure default roles
        try {
            $chk = $db->query("SELECT COUNT(*) as cnt FROM custom_roles WHERE company_id = ?", [$company_id])->getRowArray()['cnt'] ?? 0;
            if ((int)$chk === 0) {
                $db->query("INSERT INTO custom_roles (company_id, role_key, role_name) VALUES (?, 'branch_admin', 'Branch Admin')", [$company_id]);
                $db->query("INSERT INTO custom_roles (company_id, role_key, role_name) VALUES (?, 'manager', 'Manager')", [$company_id]);
                $db->query("INSERT INTO custom_roles (company_id, role_key, role_name) VALUES (?, 'staff', 'Staff / Technician')", [$company_id]);
            } else {
                $chk_ba = $db->query("SELECT COUNT(*) as cnt FROM custom_roles WHERE company_id = ? AND role_key = 'branch_admin'", [$company_id])->getRowArray()['cnt'] ?? 0;
                if ((int)$chk_ba === 0) {
                    $db->query("INSERT INTO custom_roles (company_id, role_key, role_name) VALUES (?, 'branch_admin', 'Branch Admin')", [$company_id]);
                }
            }
        } catch (\Throwable $e) {}

        if ($request->getMethod() === 'post') {
            $action = $request->getPost('action');

            if ($action === 'add_role') {
                $name = trim($request->getPost('role_name') ?? '');
                $key  = preg_replace('/[^a-z0-9_]/', '', strtolower(str_replace(' ', '_', $name)));

                if (!empty($name) && !empty($key) && !in_array($key, ['company_admin', 'reseller', 'customer'])) {
                    try {
                        $db->query("INSERT INTO custom_roles (company_id, role_key, role_name) VALUES (?, ?, ?)", [$company_id, $key, $name]);
                        $session->setFlashdata('success', "Role '$name' added successfully!");
                    } catch (\Throwable $e) {
                        $session->setFlashdata('error', 'Role already exists.');
                    }
                }
            } elseif ($action === 'delete_role') {
                $del_key = $request->getPost('role_key');
                if (!in_array($del_key, ['manager', 'staff', 'branch_admin'])) {
                    $db->query("DELETE FROM custom_roles WHERE company_id = ? AND role_key = ?", [$company_id, $del_key]);
                    $db->query("DELETE FROM role_permissions WHERE company_id = ? AND role = ?", [$company_id, $del_key]);
                    $session->setFlashdata('success', 'Role deleted successfully!');
                }
            } else {
                $role = $request->getPost('role') ?? 'manager';
                $perms = $request->getPost('perms') ?? [];

                $modules = [
                    'dashboard', 'branch_switch', 'settings', 'appearance', 'users_manage',
                    'payment_gateways', 'pwa_settings', 'subscription', 'routers', 'mikrotik',
                    'mikrotik_terminal', 'hotspot', 'pppoe', 'olt', 'network_diagram', 'vpn',
                    'buy_services', 'customers', 'customer_add_edit', 'customer_recharge',
                    'customer_delete', 'resellers', 'vouchers', 'admin_recharge', 'recharge_history',
                    'sms', 'billing', 'reports', 'ip_logs', 'staff', 'inventory', 'tools',
                    'support', 'announcement', 'documents', 'portal_links'
                ];

                foreach ($modules as $mod) {
                    $allowed = isset($perms[$mod]) ? 1 : 0;
                    $chk_perm = $db->query("SELECT id FROM role_permissions WHERE company_id = ? AND role = ? AND permission_key = ?", [$company_id, $role, $mod])->getRowArray();
                    if ($chk_perm) {
                        $db->query("UPDATE role_permissions SET allowed = ? WHERE id = ?", [$allowed, $chk_perm['id']]);
                    } else {
                        $db->query("INSERT INTO role_permissions (company_id, role, permission_key, allowed) VALUES (?, ?, ?, ?)", [$company_id, $role, $mod, $allowed]);
                    }
                }
                $session->setFlashdata('success', 'Role permissions saved successfully!');
            }
            return redirect()->to(base_url('company/settings/roles'));
        }

        $roles = [];
        $permissions = [];
        try {
            $roles = $db->query("SELECT * FROM custom_roles WHERE company_id = ? ORDER BY id ASC", [$company_id])->getResultArray() ?? [];
            $perm_rows = $db->query("SELECT * FROM role_permissions WHERE company_id = ?", [$company_id])->getResultArray() ?? [];
            foreach ($perm_rows as $pr) {
                $permissions[$pr['role']][$pr['permission_key']] = (int)$pr['allowed'];
            }
        } catch (\Throwable $e) {}

        $data = [
            'company'     => $company,
            'roles'       => $roles,
            'permissions' => $permissions,
        ];

        return view('company/settings/roles', $data);
    }
}
