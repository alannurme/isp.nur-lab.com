<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class VpnCronSettings extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        
        $settings = [];
        try {
            $settings_rows = $db->table('settings')->get()->getResultArray();
            foreach ($settings_rows as $row) {
                if (isset($row['setting_key'])) {
                    $settings[$row['setting_key']] = $row['setting_value'];
                }
            }
        } catch (\Throwable $e) {}

        $config = [];
        try {
            $vpn_settings_rows = $db->table('vpn_settings')->get()->getResultArray();
            foreach ($vpn_settings_rows as $row) {
                if (isset($row['key'])) {
                    $config[$row['key']] = $row['value'];
                }
            }
        } catch (\Throwable $e) {}

        $last_run = $config['cron_last_run'] ?? null;
        $last_processed = $config['cron_last_processed'] ?? 0;
        $last_status = $config['cron_last_status'] ?? 'none';

        $is_healthy = false;
        $health_text = 'Not Run Yet';

        if ($last_run) {
            $last_run_time = strtotime($last_run);
            $time_diff = time() - $last_run_time;
            if ($time_diff <= 86400) {
                $is_healthy = true;
                $health_text = 'Active & Healthy';
            } else {
                $health_text = 'Inactive (Warning)';
            }
        }

        $data = [
            'settings'       => $settings,
            'config'         => $config,
            'last_run'       => $last_run,
            'last_processed' => $last_processed,
            'last_status'    => $last_status,
            'is_healthy'     => $is_healthy,
            'health_text'    => $health_text,
            'header_title'   => 'Cron Job Settings',
            'header_subtitle'=> 'Automate expiry checks and manage system background tasks',
        ];

        return view('admin/vpn_cron_settings', $data);
    }
}
