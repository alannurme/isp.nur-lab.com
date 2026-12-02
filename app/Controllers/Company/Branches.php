<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Branches extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request ?? \Config\Services::request();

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

        $site_name = 'NUR LAB ISP';
        try {
            $site_row = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")->getRowArray();
            if ($site_row && !empty($site_row['setting_value'])) {
                $site_name = $site_row['setting_value'];
            }
        } catch (\Throwable $e) {}

        // Ensure branches table exists
        try {
            $db->query("CREATE TABLE IF NOT EXISTS branches (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL,
                name VARCHAR(191) NOT NULL,
                code VARCHAR(50) DEFAULT NULL,
                phone VARCHAR(50) DEFAULT NULL,
                email VARCHAR(191) DEFAULT NULL,
                address TEXT DEFAULT NULL,
                status VARCHAR(50) DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            try { $db->query("ALTER TABLE users ADD COLUMN branch_id INT DEFAULT NULL"); } catch (\Throwable $e) {}
            try { $db->query("ALTER TABLE routers ADD COLUMN branch_id INT DEFAULT NULL"); } catch (\Throwable $e) {}
            try { $db->query("ALTER TABLE olts ADD COLUMN branch_id INT DEFAULT NULL"); } catch (\Throwable $e) {}

            // Auto-create 1:1 Branch for existing routers without a branch
            $unlinked_routers = $db->query("SELECT id, name, ip_address FROM routers WHERE company_id = ? AND (branch_id IS NULL OR branch_id = 0)", [$company_id])->getResultArray() ?? [];
            foreach ($unlinked_routers as $ur) {
                $db->query("INSERT INTO branches (company_id, name, code, address, status) VALUES (?, ?, ?, ?, 'active')", [$company_id, $ur['name'], 'RTR-' . $ur['id'], "Router IP: " . ($ur['ip_address'] ?? '')]);
                $new_b_id = $db->insertID();
                $db->query("UPDATE routers SET branch_id = ? WHERE id = ?", [$new_b_id, $ur['id']]);
            }
        } catch (\Throwable $e) {}

        $redirect_url = function_exists('base_url') ? base_url('company/branches') : 'company/branches';

        // Switch Active Branch Selection in Session
        if ($request->getGet('action') === 'select_branch') {
            $user_actual_role = $session->get('actual_role') ?? $session->get('role') ?? '';
            if (function_exists('has_role_permission') && !has_role_permission($user_actual_role, 'branch_switch')) {
                return redirect()->to(base_url('company/dashboard'));
            }
            $sel_branch = $request->getGet('branch_id');
            if ($sel_branch === 'all' || empty($sel_branch)) {
                $session->remove('selected_branch_id');
                $session->remove('selected_branch_name');
            } else {
                $b = $db->query("SELECT id, name FROM branches WHERE id = ? AND company_id = ?", [(int)$sel_branch, $company_id])->getRowArray();
                if ($b) {
                    $session->set('selected_branch_id', $b['id']);
                    $session->set('selected_branch_name', $b['name']);
                }
            }
            $return_to = $request->getGet('redirect');
            if (!empty($return_to)) {
                if (preg_match('/^https?:\/\//i', $return_to)) {
                    return redirect()->to($return_to);
                }
                $base_path = trim(parse_url(base_url(), PHP_URL_PATH) ?? '', '/');
                if (!empty($base_path)) {
                    $return_to = preg_replace('/^\/?' . preg_quote($base_path, '/') . '\//i', '', $return_to);
                    $return_to = preg_replace('/^' . preg_quote($base_path, '/') . '$/i', '', $return_to);
                }
                return redirect()->to(base_url(ltrim($return_to, '/')));
            }
            return redirect()->to($redirect_url);
        }

        // POST Handler (Add / Edit Branch)
        if (strtolower($request->getMethod()) === 'post' || !empty($_POST)) {
            $id      = $request->getPost('id');
            $name    = trim($request->getPost('name') ?? '');
            $code    = trim($request->getPost('code') ?? '');
            $phone   = trim($request->getPost('phone') ?? '');
            $email   = trim($request->getPost('email') ?? '');
            $address = trim($request->getPost('address') ?? '');
            $status  = trim($request->getPost('status') ?? 'active');

            if (empty($name)) {
                return redirect()->to($redirect_url)->with('error', "Branch name is required.");
            }

            if (!empty($id)) {
                // Edit Mode
                try {
                    $db->query(
                        "UPDATE branches SET name=?, code=?, phone=?, email=?, address=?, status=? WHERE id=? AND company_id=?",
                        [$name, $code, $phone, $email, $address, $status, (int)$id, $company_id]
                    );
                    return redirect()->to($redirect_url)->with('msg', "Branch updated successfully!");
                } catch (\Throwable $e) {
                    return redirect()->to($redirect_url)->with('error', "Error updating branch: " . $e->getMessage());
                }
            } else {
                // Add Mode
                try {
                    $db->query(
                        "INSERT INTO branches (company_id, name, code, phone, email, address, status) VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [$company_id, $name, $code, $phone, $email, $address, $status]
                    );
                    return redirect()->to($redirect_url)->with('msg', "New branch added successfully!");
                } catch (\Throwable $e) {
                    return redirect()->to($redirect_url)->with('error', "Error adding branch: " . $e->getMessage());
                }
            }
        }

        // Delete Handler
        if ($request->getGet('action') === 'delete' && $request->getGet('id') !== null) {
            $del_id = (int)$request->getGet('id');
            try {
                // Unset branch_id from users/routers/olts before deleting branch
                $db->query("UPDATE users SET branch_id = NULL WHERE branch_id = ? AND company_id = ?", [$del_id, $company_id]);
                $db->query("UPDATE routers SET branch_id = NULL WHERE branch_id = ? AND company_id = ?", [$del_id, $company_id]);
                $db->query("UPDATE olts SET branch_id = NULL WHERE branch_id = ? AND company_id = ?", [$del_id, $company_id]);
                $db->query("DELETE FROM branches WHERE id = ? AND company_id = ?", [$del_id, $company_id]);
                
                if ($session->get('selected_branch_id') == $del_id) {
                    $session->remove('selected_branch_id');
                    $session->remove('selected_branch_name');
                }
                return redirect()->to($redirect_url)->with('msg', "Branch deleted successfully.");
            } catch (\Throwable $e) {
                return redirect()->to($redirect_url)->with('error', "Error deleting branch: " . $e->getMessage());
            }
        }

        // Toggle Status Handler
        if ($request->getGet('action') === 'toggle_status' && $request->getGet('id') !== null) {
            $t_id = (int)$request->getGet('id');
            try {
                $b = $db->query("SELECT status FROM branches WHERE id = ? AND company_id = ?", [$t_id, $company_id])->getRowArray();
                if ($b) {
                    $new_status = ($b['status'] === 'active') ? 'inactive' : 'active';
                    $db->query("UPDATE branches SET status = ? WHERE id = ? AND company_id = ?", [$new_status, $t_id, $company_id]);
                    return redirect()->to($redirect_url)->with('msg', "Branch status updated to " . ucfirst($new_status) . "!");
                }
            } catch (\Throwable $e) {
                return redirect()->to($redirect_url)->with('error', "Error toggling branch status.");
            }
        }

        // Fetch Branches with counts
        $branches = [];
        try {
            $branches = $db->query("
                SELECT b.*,
                       COUNT(DISTINCT u.id) as total_customers,
                       COUNT(DISTINCT r.id) as total_routers,
                       COUNT(DISTINCT o.id) as total_olts
                FROM branches b
                LEFT JOIN users u ON u.branch_id = b.id AND u.role = 'customer'
                LEFT JOIN routers r ON r.branch_id = b.id
                LEFT JOIN olts o ON o.branch_id = b.id
                WHERE b.company_id = ?
                GROUP BY b.id
                ORDER BY b.id DESC
            ", [$company_id])->getResultArray();
        } catch (\Throwable $e) {}

        $data = [
            'company'    => $company,
            'site_name'  => $site_name,
            'branches'   => $branches,
            'success'    => session()->getFlashdata('msg') ?? session()->getFlashdata('success'),
            'error'      => session()->getFlashdata('error'),
        ];

        return view('company/branches/index', $data);
    }
}
