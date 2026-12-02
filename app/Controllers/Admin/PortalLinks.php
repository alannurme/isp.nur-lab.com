<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class PortalLinks extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;

        $msg = null;
        $err = null;

        // Auto-create table
        try {
            $db->query("CREATE TABLE IF NOT EXISTS portal_links (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NULL,
                title VARCHAR(255) NOT NULL,
                url VARCHAR(255) NOT NULL,
                icon VARCHAR(100) DEFAULT 'fa-globe',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (\Throwable $e) {}

        // Handle POST actions
        if ($request->getMethod() === 'post') {
            $action = $request->getPost('action');

            if ($action === 'add') {
                $title = trim($request->getPost('title') ?? '');
                $url   = trim($request->getPost('url') ?? '');
                $icon  = trim($request->getPost('icon') ?: 'fa-globe');

                if (empty($title) || empty($url)) {
                    return redirect()->to('admin/portal-links')->with('err', 'Title and URL are required.');
                } else {
                    $db->query("INSERT INTO portal_links (company_id, title, url, icon) VALUES (NULL, ?, ?, ?)", [$title, $url, $icon]);
                    return redirect()->to('admin/portal-links')->with('msg', 'Global link added successfully!');
                }
            } elseif ($action === 'edit') {
                $id    = (int)$request->getPost('id');
                $title = trim($request->getPost('title') ?? '');
                $url   = trim($request->getPost('url') ?? '');
                $icon  = trim($request->getPost('icon') ?: 'fa-globe');

                if (empty($title) || empty($url)) {
                    return redirect()->to('admin/portal-links')->with('err', 'Title and URL are required.');
                } else {
                    $db->query("UPDATE portal_links SET title = ?, url = ?, icon = ? WHERE id = ? AND company_id IS NULL", [$title, $url, $icon, $id]);
                    return redirect()->to('admin/portal-links')->with('msg', 'Global link updated successfully!');
                }
            }
        }

        // Handle Delete via GET
        if ($request->getGet('delete') !== null) {
            $id = (int)$request->getGet('delete');
            $db->query("DELETE FROM portal_links WHERE id = ? AND company_id IS NULL", [$id]);
            return redirect()->to('admin/portal-links')->with('msg', 'Global link deleted successfully!');
        }

        // Fetch all global links
        $links = [];
        try {
            $links = $db->query("SELECT * FROM portal_links WHERE company_id IS NULL ORDER BY id DESC")->getResultArray();
        } catch (\Throwable $e) {}

        $settings = [];
        try {
            $settings_rows = $db->table('settings')->get()->getResultArray();
            foreach ($settings_rows as $row) {
                if (isset($row['setting_key'])) {
                    $settings[$row['setting_key']] = $row['setting_value'];
                }
            }
        } catch (\Throwable $e) {}

        $data = [
            'settings' => $settings,
            'links'    => $links,
            'msg'      => $msg ?? session()->getFlashdata('msg'),
            'err'      => $err ?? session()->getFlashdata('err'),
        ];

        return view('admin/portal_links/index', $data);
    }
}
