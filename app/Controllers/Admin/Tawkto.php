<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Tawkto extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;

        $success = null;
        $error = null;

        if ($request->getMethod() === 'post') {
            if ($request->getPost('save_tawkto') !== null) {
                $settings = [
                    'tawkto_status'     => $request->getPost('tawkto_status') ?? 'off',
                    'tawkto_embed_code' => trim($request->getPost('tawkto_embed_code') ?? '')
                ];

                foreach ($settings as $key => $val) {
                    $chk = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
                    if ($chk) {
                        $db->table('settings')->where('setting_key', $key)->update(['setting_value' => $val]);
                    } else {
                        $db->table('settings')->insert(['setting_key' => $key, 'setting_value' => $val]);
                    }
                }
                return redirect()->to(base_url('admin/tawkto'))->with('success', 'Tawk.to settings saved successfully!');
            }
        }

        // Fetch existing Tawk.to settings
        $settings_rows = $db->query("SELECT * FROM settings WHERE setting_key LIKE 'tawkto_%'")->getResultArray();
        $tawkto_settings = [];
        foreach ($settings_rows as $row) {
            $tawkto_settings[$row['setting_key']] = $row['setting_value'];
        }

        $all_settings = [];
        try {
            $all_settings_rows = $db->table('settings')->get()->getResultArray();
            foreach ($all_settings_rows as $row) {
                if (isset($row['setting_key'])) {
                    $all_settings[$row['setting_key']] = $row['setting_value'];
                }
            }
        } catch (\Throwable $e) {}

        $data = [
            'settings'        => $all_settings,
            'tawkto_settings' => $tawkto_settings,
            'success'         => $success ?? session()->getFlashdata('success'),
            'error'           => $error ?? session()->getFlashdata('error'),
        ];

        return view('admin/tawkto/index', $data);
    }
}

