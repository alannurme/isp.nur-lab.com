<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class VpnDashboard extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        // Fetch settings
        $settings = [];
        try {
            $rows = $db->table('settings')->get()->getResultArray();
            foreach ($rows as $row) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (\Throwable $e) {}

        // Fetch stats safely
        $total_customers = 0;
        try {
            $total_customers = (int)($db->table('vpn_customers')->countAllResults() ?? 0);
        } catch (\Throwable $e) {}

        $total_vpns = 0;
        try {
            $total_vpns = (int)($db->table('vpn_accounts')->countAllResults() ?? 0);
        } catch (\Throwable $e) {}

        $total_forwards = 0;
        try {
            $total_forwards = (int)($db->table('vpn_port_forwards')->countAllResults() ?? 0);
        } catch (\Throwable $e) {}

        // Fetch recent VPNs
        $recent_vpns = [];
        try {
            $recent_vpns = $db->query("
                SELECT v.*, c.name as customer_name 
                FROM vpn_accounts v 
                LEFT JOIN vpn_customers c ON v.customer_id = c.id 
                ORDER BY v.id DESC LIMIT 5
            ")->getResultArray();
        } catch (\Throwable $e) {}

        $data = [
            'settings'        => $settings,
            'total_customers' => $total_customers,
            'total_vpns'      => $total_vpns,
            'total_forwards'  => $total_forwards,
            'recent_vpns'     => $recent_vpns
        ];

        return view('admin/vpn/dashboard', $data);
    }
}
