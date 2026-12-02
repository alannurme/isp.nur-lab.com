<?php

namespace App\Controllers\Company\Settings;

use App\Controllers\BaseController;

class Users extends BaseController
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

        // Ensure branch_id column exists in users table
        try {
            $db->query("ALTER TABLE users ADD COLUMN branch_id INT DEFAULT NULL");
        } catch (\Throwable $e) {}

        if (strtolower($request->getMethod()) === 'post' || !empty($_POST)) {
            $action = $request->getPost('action');

            if ($action === 'add') {
                $username  = trim($request->getPost('username') ?? '');
                $password  = trim($request->getPost('password') ?? '');
                $role      = $request->getPost('role') ?? 'staff';
                $fullname  = trim($request->getPost('fullname') ?? '');
                $email     = trim($request->getPost('email') ?? '');
                $phone     = trim($request->getPost('phone') ?? '');
                $branch_id = !empty($request->getPost('branch_id')) ? (int)$request->getPost('branch_id') : null;

                if (!empty($username) && !empty($password)) {
                    $chk = $db->query("SELECT id FROM users WHERE username = ?", [$username])->getRowArray();
                    if ($chk) {
                        $session->setFlashdata('error', 'Username already exists.');
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $db->query("INSERT INTO users (company_id, username, password, password_raw, role, fullname, email, phone, branch_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')", [
                            $company_id, $username, $hash, $password, $role, $fullname, $email, $phone, $branch_id
                        ]);
                        $session->setFlashdata('success', 'User added successfully!');
                    }
                }
            } elseif ($action === 'update') {
                $user_id   = (int)$request->getPost('user_id');
                $username  = trim($request->getPost('username') ?? '');
                $fullname  = trim($request->getPost('fullname') ?? '');
                $email     = trim($request->getPost('email') ?? '');
                $phone     = trim($request->getPost('phone') ?? '');
                $role      = $request->getPost('role') ?? 'staff';
                $status    = $request->getPost('status') ?? 'active';
                $branch_id = !empty($request->getPost('branch_id')) ? (int)$request->getPost('branch_id') : null;

                if ($user_id > 0 && !empty($username)) {
                    $db->query("UPDATE users SET username = ?, fullname = ?, email = ?, phone = ?, role = ?, branch_id = ?, status = ? WHERE id = ? AND company_id = ?", [
                        $username, $fullname, $email, $phone, $role, $branch_id, $status, $user_id, $company_id
                    ]);
                    $session->setFlashdata('success', 'User updated successfully!');
                }
            } elseif ($action === 'change_password') {
                $user_id  = (int)$request->getPost('user_id');
                $new_pass = trim($request->getPost('password') ?? '');
                if ($user_id > 0 && !empty($new_pass)) {
                    $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                    $db->query("UPDATE users SET password = ?, password_raw = ? WHERE id = ? AND company_id = ?", [$hash, $new_pass, $user_id, $company_id]);
                    $session->setFlashdata('success', 'Password updated successfully!');
                }
            } elseif ($action === 'delete') {
                $user_id = (int)$request->getPost('user_id');
                if ($user_id > 0) {
                    $db->query("DELETE FROM users WHERE id = ? AND company_id = ?", [$user_id, $company_id]);
                    $session->setFlashdata('success', 'User deleted successfully!');
                }
            }

            return redirect()->to(base_url('company/settings/users'));
        }

        $users = [];
        try {
            $users = $db->query("SELECT u.*, b.name as branch_name, b.code as branch_code FROM users u LEFT JOIN branches b ON b.id = u.branch_id WHERE u.company_id = ? AND u.role != 'customer' ORDER BY u.id DESC", [$company_id])->getResultArray() ?? [];
        } catch (\Throwable $e) {}

        $branches = [];
        try {
            $branches = $db->query("SELECT id, name, code FROM branches WHERE company_id = ? AND status = 'active' ORDER BY name ASC", [$company_id])->getResultArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company'  => $company,
            'users'    => $users,
            'branches' => $branches,
        ];

        return view('company/settings/users', $data);
    }
}
