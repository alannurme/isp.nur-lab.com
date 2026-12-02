<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Tutorials extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;

        $msg = null;
        $err = null;

        // Ensure table exists
        try {
            $db->query("CREATE TABLE IF NOT EXISTS tutorial_videos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                video_url TEXT NOT NULL,
                description TEXT DEFAULT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (\Throwable $e) {}

        // Handle POST actions
        if ($request->getMethod() === 'post') {
            $action = $request->getPost('action');
            if ($action === 'add') {
                $title       = trim($request->getPost('title') ?? '');
                $video_url   = trim($request->getPost('video_url') ?? '');
                $description = trim($request->getPost('description') ?? '');
                $sort_order  = (int)($request->getPost('sort_order') ?? 0);

                if (empty($title) || empty($video_url)) {
                    return redirect()->to('admin/tutorials')->with('err', 'Title and Video URL are required.');
                } else {
                    $db->query("INSERT INTO tutorial_videos (title, video_url, description, sort_order) VALUES (?, ?, ?, ?)", [$title, $video_url, $description, $sort_order]);
                    return redirect()->to('admin/tutorials')->with('msg', 'Video added successfully!');
                }
            } elseif ($action === 'edit') {
                $id          = (int)$request->getPost('id');
                $title       = trim($request->getPost('title') ?? '');
                $video_url   = trim($request->getPost('video_url') ?? '');
                $description = trim($request->getPost('description') ?? '');
                $sort_order  = (int)($request->getPost('sort_order') ?? 0);

                if (empty($title) || empty($video_url)) {
                    return redirect()->to('admin/tutorials')->with('err', 'Title and Video URL are required.');
                } else {
                    $db->query("UPDATE tutorial_videos SET title = ?, video_url = ?, description = ?, sort_order = ? WHERE id = ?", [$title, $video_url, $description, $sort_order, $id]);
                    return redirect()->to('admin/tutorials')->with('msg', 'Video updated successfully!');
                }
            }
        }

        // Handle Delete via GET
        if ($request->getGet('delete') !== null) {
            $id = (int)$request->getGet('delete');
            $db->query("DELETE FROM tutorial_videos WHERE id = ?", [$id]);
            return redirect()->to('admin/tutorials')->with('msg', 'Video deleted successfully!');
        }

        // Fetch videos
        $videos = [];
        try {
            $videos = $db->query("SELECT * FROM tutorial_videos ORDER BY sort_order ASC, id DESC")->getResultArray();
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
            'videos'   => $videos,
            'msg'      => $msg ?? session()->getFlashdata('msg'),
            'err'      => $err ?? session()->getFlashdata('err'),
        ];

        return view('admin/tutorials/index', $data);
    }
}
