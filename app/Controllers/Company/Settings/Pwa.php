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
            $pwa_icon_url         = trim($request->getPost('pwa_icon_url') ?? '');

            try {
                if ($pwa_icon_url === '' || filter_var($pwa_icon_url, FILTER_VALIDATE_URL) || strpos($pwa_icon_url, 'assets/') === 0) {
                    $db->query("UPDATE companies SET pwa_icon = ? WHERE id = ?", [$pwa_icon_url, $company_id]);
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
