<?php

namespace App\Controllers\Company\Settings;

use App\Controllers\BaseController;

class PortalLinks extends BaseController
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

        // Ensure portal_links table exists
        try {
            $db->query("CREATE TABLE IF NOT EXISTS portal_links (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NULL,
                title VARCHAR(255) NOT NULL,
                url VARCHAR(255) NOT NULL,
                icon VARCHAR(50) DEFAULT 'fa-globe',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (\Throwable $e) {}

        // Ensure company_disabled_links table exists
        try {
            $db->query("CREATE TABLE IF NOT EXISTS company_disabled_links (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL,
                link_id INT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (\Throwable $e) {}

        if ($request->getMethod() === 'post') {
            $action = $request->getPost('action');

            if ($action === 'add') {
                $title = trim($request->getPost('title') ?? '');
                $url   = trim($request->getPost('url') ?? '');
                $icon  = trim($request->getPost('icon') ?? 'fa-globe');

                if (!empty($title) && !empty($url)) {
                    $db->query("INSERT INTO portal_links (company_id, title, url, icon) VALUES (?, ?, ?, ?)", [$company_id, $title, $url, $icon]);
                    $session->setFlashdata('success', 'Custom link added successfully!');
                }
            } elseif ($action === 'edit') {
                $id    = (int)$request->getPost('id');
                $title = trim($request->getPost('title') ?? '');
                $url   = trim($request->getPost('url') ?? '');
                $icon  = trim($request->getPost('icon') ?? 'fa-globe');

                if (!empty($title) && !empty($url) && $id > 0) {
                    $db->query("UPDATE portal_links SET title = ?, url = ?, icon = ? WHERE id = ? AND company_id = ?", [$title, $url, $icon, $id, $company_id]);
                    $session->setFlashdata('success', 'Custom link updated successfully!');
                }
            } elseif ($action === 'delete') {
                $id = (int)$request->getPost('id');
                if ($id > 0) {
                    $db->query("DELETE FROM portal_links WHERE id = ? AND company_id = ?", [$id, $company_id]);
                    $session->setFlashdata('success', 'Custom link deleted successfully!');
                }
            } elseif ($action === 'disable_global') {
                $link_id = (int)$request->getPost('link_id');
                $chk = $db->query("SELECT id FROM company_disabled_links WHERE company_id = ? AND link_id = ?", [$company_id, $link_id])->getRowArray();
                if (!$chk) {
                    $db->query("INSERT INTO company_disabled_links (company_id, link_id) VALUES (?, ?)", [$company_id, $link_id]);
                }
                $session->setFlashdata('success', 'Global link hidden for your customers.');
            } elseif ($action === 'enable_global') {
                $link_id = (int)$request->getPost('link_id');
                $db->query("DELETE FROM company_disabled_links WHERE company_id = ? AND link_id = ?", [$company_id, $link_id]);
                $session->setFlashdata('success', 'Global link made visible to your customers.');
            }
            return redirect()->to(base_url('company/settings/portal_links'));
        }

        $global_links = [];
        $custom_links = [];
        $disabled_link_ids = [];

        try {
            $global_links = $db->query("SELECT * FROM portal_links WHERE company_id IS NULL ORDER BY id DESC")->getResultArray() ?? [];
            $custom_links = $db->query("SELECT * FROM portal_links WHERE company_id = ? ORDER BY id DESC", [$company_id])->getResultArray() ?? [];
            $disabled_rows = $db->query("SELECT link_id FROM company_disabled_links WHERE company_id = ?", [$company_id])->getResultArray() ?? [];
            $disabled_link_ids = array_column($disabled_rows, 'link_id');
        } catch (\Throwable $e) {}

        $data = [
            'company'           => $company,
            'global_links'      => $global_links,
            'custom_links'      => $custom_links,
            'disabled_link_ids' => $disabled_link_ids,
        ];

        return view('company/settings/portal_links', $data);
    }
}
