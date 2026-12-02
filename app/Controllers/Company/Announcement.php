<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Announcement extends BaseController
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

        // Ensure table exists (Run once per session for maximum speed)
        if (empty($_SESSION['tbl_company_announcements_created'])) {
            try {
                $db->query("CREATE TABLE IF NOT EXISTS company_announcements (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    company_id INT NOT NULL,
                    text TEXT NOT NULL,
                    target_type VARCHAR(50) DEFAULT 'all',
                    status VARCHAR(10) DEFAULT 'on',
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
                $_SESSION['tbl_company_announcements_created'] = true;
            } catch (\Throwable $e) {}
        }

        $status_key = "company_announcement_status_" . $company_id;

        if ($request->getMethod() === 'post') {
            $action = $request->getPost('action');

            if ($action === 'toggle_status') {
                $ann_status = $request->getPost('announcement_status') ?? 'off';
                $chk = $db->query("SELECT id FROM settings WHERE setting_key = ?", [$status_key])->getRowArray();
                if ($chk) {
                    $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$ann_status, $status_key]);
                } else {
                    $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$status_key, $ann_status]);
                }
                $session->setFlashdata('success', 'Announcement display status updated!');
            } elseif ($action === 'add_announcement') {
                $text = trim($request->getPost('new_announcement') ?? '');
                $target_type = $request->getPost('target_type') ?? 'all';

                if (!empty($text)) {
                    $text = str_replace(["\r", "\n"], " ", $text);
                    $db->query("INSERT INTO company_announcements (company_id, text, target_type, status) VALUES (?, ?, ?, 'on')", [$company_id, $text, $target_type]);
                    $session->setFlashdata('success', 'New announcement added successfully!');
                }
            } elseif ($action === 'edit_announcement') {
                $edit_id = (int)$request->getPost('edit_id');
                $text = trim($request->getPost('new_announcement') ?? '');
                $target_type = $request->getPost('target_type') ?? 'all';

                if (!empty($text) && $edit_id > 0) {
                    $text = str_replace(["\r", "\n"], " ", $text);
                    $db->query("UPDATE company_announcements SET text = ?, target_type = ? WHERE id = ? AND company_id = ?", [$text, $target_type, $edit_id, $company_id]);
                    $session->setFlashdata('success', 'Announcement updated successfully!');
                }
            }
            return redirect()->to(base_url('company/announcement'));
        }

        if ($request->getGet('action') === 'delete' && $request->getGet('id')) {
            $del_id = (int)$request->getGet('id');
            $db->query("DELETE FROM company_announcements WHERE id = ? AND company_id = ?", [$del_id, $company_id]);
            $session->setFlashdata('success', 'Announcement removed successfully!');
            return redirect()->to(base_url('company/announcement'));
        }

        $ann_status = $db->query("SELECT setting_value FROM settings WHERE setting_key = ?", [$status_key])->getRowArray()['setting_value'] ?? 'off';
        $announcements = [];
        try {
            $announcements = $db->query("SELECT * FROM company_announcements WHERE company_id = ? ORDER BY id DESC", [$company_id])->getResultArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company'       => $company,
            'ann_status'    => $ann_status,
            'announcements' => $announcements,
        ];

        return view('company/announcement/index', $data);
    }
}
