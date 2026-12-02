<?php

namespace App\Controllers\Company\Settings;

use App\Controllers\BaseController;

class Pwa extends BaseController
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

        if ($request->getMethod() === 'post') {
            $pwa_name             = trim($request->getPost('pwa_name') ?? '');
            $pwa_short_name       = trim($request->getPost('pwa_short_name') ?? '');
            $pwa_theme_color      = trim($request->getPost('pwa_theme_color') ?? '#6366f1');
            $pwa_background_color = trim($request->getPost('pwa_background_color') ?? '#0f172a');

            try {
                $icon = $request->getFile('pwa_icon');
                if ($icon && $icon->isValid() && !$icon->hasMoved()) {
                    $fcpath_upload_dir   = rtrim(FCPATH, '/\\') . '/assets/uploads/pwa/';
                    $rootpath_upload_dir = rtrim(ROOTPATH, '/\\') . '/assets/uploads/pwa/';

                    if (!is_dir($fcpath_upload_dir)) {
                        @mkdir($fcpath_upload_dir, 0777, true);
                    }
                    if (!is_dir($rootpath_upload_dir)) {
                        @mkdir($rootpath_upload_dir, 0777, true);
                    }

                    $ext = strtolower($icon->getClientExtension());
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'ico'])) {
                        $newName = 'pwa_icon_' . $company_id . '_' . time() . '.' . $ext;
                        if ($icon->move($fcpath_upload_dir, $newName, true)) {
                            @copy($fcpath_upload_dir . $newName, $rootpath_upload_dir . $newName);
                            $icon_path = 'assets/uploads/pwa/' . $newName;
                            $db->query("UPDATE companies SET pwa_icon = ? WHERE id = ?", [$icon_path, $company_id]);
                        }
                    }
                }

                $db->query("UPDATE companies SET pwa_name = ?, pwa_short_name = ?, pwa_theme_color = ?, pwa_background_color = ? WHERE id = ?", [
                    $pwa_name, $pwa_short_name, $pwa_theme_color, $pwa_background_color, $company_id
                ]);

                $session->setFlashdata('success', 'PWA Settings updated successfully!');
            } catch (\Throwable $e) {
                $session->setFlashdata('error', 'Error updating PWA settings: ' . $e->getMessage());
            }

            return redirect()->to(base_url('company/settings/pwa'));
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        if (empty($company['pwa_name'])) {
            $company['pwa_name'] = ($company['company_name'] ?? 'ISP') . ' App';
        }
        if (empty($company['pwa_short_name'])) {
            $company['pwa_short_name'] = $company['company_name'] ?? 'ISP';
        }

        $data = [
            'company' => $company,
        ];

        return view('company/settings/pwa', $data);
    }
}
