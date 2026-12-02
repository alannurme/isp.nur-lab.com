<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class WhatsApp extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;

        $success = null;
        $error = null;

        if (strtolower($this->request->getMethod()) === 'post') {
            $status_post = $this->request->getPost('whatsapp_status');
            if (is_array($status_post)) {
                $status = in_array('on', $status_post) ? 'on' : 'off';
            } else {
                $status = ($status_post === 'on' || $status_post === '1') ? 'on' : 'off';
            }

            $settings = [
                'whatsapp_status'  => $status,
                'whatsapp_number'  => trim($this->request->getPost('whatsapp_number') ?? ''),
                'whatsapp_message' => trim($this->request->getPost('whatsapp_message') ?? '')
            ];

            foreach ($settings as $key => $val) {
                $chk = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
                if ($chk) {
                    $db->table('settings')->where('setting_key', $key)->update(['setting_value' => $val]);
                } else {
                    $db->table('settings')->insert(['setting_key' => $key, 'setting_value' => $val]);
                }
            }
            return redirect()->to(base_url('admin/whatsapp'))->with('success', 'WhatsApp Support settings saved successfully! Status is now ' . strtoupper($status));
        }

        // Fetch existing WhatsApp settings
        $whatsapp_settings = [
            'whatsapp_status'  => 'off',
            'whatsapp_number'  => '',
            'whatsapp_message' => ''
        ];
        $settings_rows = $db->table('settings')->like('setting_key', 'whatsapp_', 'after')->get()->getResultArray();
        foreach ($settings_rows as $row) {
            if (isset($row['setting_key']) && isset($row['setting_value'])) {
                $whatsapp_settings[$row['setting_key']] = $row['setting_value'];
            }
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
            'settings'          => $all_settings,
            'whatsapp_settings' => $whatsapp_settings,
            'success'           => $success ?? session()->getFlashdata('success'),
            'error'             => $error ?? session()->getFlashdata('error'),
        ];

        return view('admin/whatsapp/index', $data);
    }
}

