<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class CmsPopups extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;

        $msg = null;
        $error = null;

        // Auto-create system_popups table
        try {
            $db->query("CREATE TABLE IF NOT EXISTS system_popups (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                image_path VARCHAR(255) NOT NULL,
                link_url VARCHAR(255) DEFAULT NULL,
                target_company TINYINT(1) DEFAULT 0,
                target_reseller TINYINT(1) DEFAULT 0,
                target_customer TINYINT(1) DEFAULT 0,
                target_hotspot TINYINT(1) DEFAULT 0,
                status VARCHAR(50) DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (\Throwable $e) {}

        // Handle POST actions
        $action = $request->getPost('action') ?: ($_POST['action'] ?? null);

        // Process Image Upload across both FCPATH and ROOTPATH uploads directories
        $handleUpload = function($fileParamName) use ($request) {
            $hasNative = isset($_FILES[$fileParamName]) && $_FILES[$fileParamName]['error'] === UPLOAD_ERR_OK;
            $ciFile = $request->getFile($fileParamName);
            
            if (!$hasNative && (!$ciFile || !$ciFile->isValid())) {
                return null;
            }

            $ext = '';
            $tmpPath = '';

            if ($hasNative) {
                $ext = pathinfo($_FILES[$fileParamName]['name'], PATHINFO_EXTENSION);
                $tmpPath = $_FILES[$fileParamName]['tmp_name'];
            } elseif ($ciFile && $ciFile->isValid()) {
                $ext = $ciFile->getExtension() ?: pathinfo($ciFile->getClientName(), PATHINFO_EXTENSION);
                $tmpPath = $ciFile->getTempName();
            }

            $ext = strtolower($ext ?: 'jpg');
            $newName = 'popup_' . time() . '_' . bin2hex(random_bytes(5)) . '.' . $ext;

            $targetDirs = array_unique([
                rtrim(FCPATH, '/\\') . '/uploads',
                rtrim(ROOTPATH, '/\\') . '/uploads',
                rtrim(ROOTPATH, '/\\') . '/public/uploads'
            ]);

            $saved = false;
            foreach ($targetDirs as $dir) {
                if (!is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
                $dest = $dir . '/' . $newName;
                if (!empty($tmpPath) && file_exists($tmpPath)) {
                    if (@copy($tmpPath, $dest) || @move_uploaded_file($tmpPath, $dest)) {
                        $saved = true;
                    }
                }
            }

            if (!$saved && $ciFile && $ciFile->isValid() && !$ciFile->hasMoved()) {
                $firstDir = $targetDirs[0];
                if ($ciFile->move($firstDir, $newName)) {
                    $saved = true;
                    $firstFile = $firstDir . '/' . $newName;
                    foreach (array_slice($targetDirs, 1) as $dir) {
                        if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
                        @copy($firstFile, $dir . '/' . $newName);
                    }
                }
            }

            return $saved ? 'uploads/' . $newName : null;
        };

        if ($action) {
            if ($action === 'add_popup') {
                $title           = trim($request->getPost('title') ?: ($_POST['title'] ?? ''));
                $link_url        = trim($request->getPost('link_url') ?: ($_POST['link_url'] ?? ''));
                $target_company  = (isset($_POST['target_company']) || $request->getPost('target_company') !== null) ? 1 : 0;
                $target_reseller = (isset($_POST['target_reseller']) || $request->getPost('target_reseller') !== null) ? 1 : 0;
                $target_customer = (isset($_POST['target_customer']) || $request->getPost('target_customer') !== null) ? 1 : 0;
                $target_hotspot  = (isset($_POST['target_hotspot']) || $request->getPost('target_hotspot') !== null) ? 1 : 0;
                $status          = $request->getPost('status') ?: ($_POST['status'] ?? 'active');

                if (empty($title)) {
                    return redirect()->to('admin/cms/popups')->with('error', "Title cannot be empty.");
                } else {
                    $uploadedPath = $handleUpload('image');
                    if (!$uploadedPath) {
                        return redirect()->to('admin/cms/popups')->with('error', "Please upload a valid image file.");
                    }
                    $db->query(
                        "INSERT INTO system_popups (title, image_path, link_url, target_company, target_reseller, target_customer, target_hotspot, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                        [$title, $uploadedPath, $link_url, $target_company, $target_reseller, $target_customer, $target_hotspot, $status]
                    );
                    return redirect()->to('admin/cms/popups')->with('msg', "Popup created successfully!");
                }
            } elseif ($action === 'edit_popup') {
                $id              = (int)($request->getPost('popup_id') ?: ($_POST['popup_id'] ?? 0));
                $title           = trim($request->getPost('title') ?: ($_POST['title'] ?? ''));
                $link_url        = trim($request->getPost('link_url') ?: ($_POST['link_url'] ?? ''));
                $target_company  = (isset($_POST['target_company']) || $request->getPost('target_company') !== null) ? 1 : 0;
                $target_reseller = (isset($_POST['target_reseller']) || $request->getPost('target_reseller') !== null) ? 1 : 0;
                $target_customer = (isset($_POST['target_customer']) || $request->getPost('target_customer') !== null) ? 1 : 0;
                $target_hotspot  = (isset($_POST['target_hotspot']) || $request->getPost('target_hotspot') !== null) ? 1 : 0;
                $status          = $request->getPost('status') ?: ($_POST['status'] ?? 'active');

                if (empty($title)) {
                    return redirect()->to('admin/cms/popups')->with('error', "Title cannot be empty.");
                } else {
                    $existing = $db->table('system_popups')->where('id', $id)->get()->getRowArray();
                    if (!$existing) {
                        return redirect()->to('admin/cms/popups')->with('error', "Popup not found.");
                    } else {
                        $image_path = $existing['image_path'];
                        $uploadedPath = $handleUpload('image');
                        if ($uploadedPath) {
                            $image_path = $uploadedPath;
                        }

                        $db->query(
                            "UPDATE system_popups SET title = ?, image_path = ?, link_url = ?, target_company = ?, target_reseller = ?, target_customer = ?, target_hotspot = ?, status = ? WHERE id = ?",
                            [$title, $image_path, $link_url, $target_company, $target_reseller, $target_customer, $target_hotspot, $status, $id]
                        );
                        return redirect()->to('admin/cms/popups')->with('msg', "Popup updated successfully!");
                    }
                }
            } elseif ($action === 'toggle_status') {
                $id = (int)($request->getPost('popup_id') ?: ($_POST['popup_id'] ?? 0));
                $existing = $db->table('system_popups')->where('id', $id)->get()->getRowArray();
                if ($existing) {
                    $new_status = $existing['status'] === 'active' ? 'inactive' : 'active';
                    $db->query("UPDATE system_popups SET status = ? WHERE id = ?", [$new_status, $id]);
                    return redirect()->to('admin/cms/popups')->with('msg', "Popup status toggled to " . $new_status . "!");
                } else {
                    return redirect()->to('admin/cms/popups')->with('error', "Popup not found.");
                }
            } elseif ($action === 'delete_popup') {
                $id = (int)($request->getPost('popup_id') ?: ($_POST['popup_id'] ?? 0));
                $existing = $db->table('system_popups')->where('id', $id)->get()->getRowArray();
                if ($existing) {
                    $db->query("DELETE FROM system_popups WHERE id = ?", [$id]);
                    return redirect()->to('admin/cms/popups')->with('msg', "Popup deleted successfully!");
                } else {
                    return redirect()->to('admin/cms/popups')->with('error', "Popup not found.");
                }
            }
        }

        // Fetch all popups
        $popups = [];
        try {
            $popups = $db->query("SELECT * FROM system_popups ORDER BY id DESC")->getResultArray();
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
            'popups'   => $popups,
            'msg'      => $msg ?? session()->getFlashdata('msg'),
            'error'    => $error ?? session()->getFlashdata('error'),
        ];

        return view('admin/cms_popups/index', $data);
    }
}
