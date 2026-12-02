<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class AdminActiveSessions extends BaseController
{
    private function initTable($db)
    {
        $db->query("CREATE TABLE IF NOT EXISTS admin_active_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id VARCHAR(128) NOT NULL UNIQUE,
            admin_id INT NOT NULL,
            admin_username VARCHAR(100) NOT NULL,
            admin_role VARCHAR(50) DEFAULT 'superadmin',
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT,
            device_type VARCHAR(50) DEFAULT 'Desktop',
            browser VARCHAR(100) DEFAULT 'Unknown',
            os VARCHAR(100) DEFAULT 'Unknown',
            location VARCHAR(255) DEFAULT 'Unknown',
            last_activity DATETIME NOT NULL,
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }

    private function parseUserAgent($ua)
    {
        $device = 'Desktop';
        $os = 'Unknown OS';
        $browser = 'Unknown Browser';

        if (preg_match('/mobile/i', $ua)) {
            $device = 'Mobile';
        } elseif (preg_match('/tablet|ipad/i', $ua)) {
            $device = 'Tablet';
        }

        if (preg_match('/windows nt 10.0/i', $ua)) $os = 'Windows 10/11';
        elseif (preg_match('/windows nt 6.3/i', $ua)) $os = 'Windows 8.1';
        elseif (preg_match('/windows nt 6.1/i', $ua)) $os = 'Windows 7';
        elseif (preg_match('/mac os x/i', $ua)) $os = 'macOS';
        elseif (preg_match('/android/i', $ua)) $os = 'Android';
        elseif (preg_match('/iphone|ipad|ipod/i', $ua)) $os = 'iOS';
        elseif (preg_match('/linux/i', $ua)) $os = 'Linux';

        if (preg_match('/edg\/([0-9.]+)/i', $ua, $m)) $browser = 'Microsoft Edge ' . explode('.', $m[1])[0];
        elseif (preg_match('/chrome\/([0-9.]+)/i', $ua, $m)) $browser = 'Chrome ' . explode('.', $m[1])[0];
        elseif (preg_match('/firefox\/([0-9.]+)/i', $ua, $m)) $browser = 'Firefox ' . explode('.', $m[1])[0];
        elseif (preg_match('/safari\/([0-9.]+)/i', $ua, $m) && !preg_match('/chrome/i', $ua)) $browser = 'Safari ' . explode('.', $m[1])[0];

        return ['device' => $device, 'os' => $os, 'browser' => $browser];
    }

    private function getLocation($ip)
    {
        if ($ip === '127.0.0.1' || $ip === '::1' || strpos($ip, '192.168.') === 0 || strpos($ip, '10.') === 0) {
            return 'Localhost / Private Network';
        }

        try {
            $ctx = stream_context_create(['http' => ['timeout' => 2]]);
            $json = @file_get_contents("http://ip-api.com/json/{$ip}?fields=status,city,country,isp", false, $ctx);
            if ($json) {
                $data = json_decode($json, true);
                if (($data['status'] ?? '') === 'success') {
                    $parts = array_filter([$data['city'] ?? '', $data['country'] ?? '', $data['isp'] ?? '']);
                    return implode(', ', $parts);
                }
            }
        } catch (\Throwable $e) {}

        return 'Unknown Location';
    }

    public function index()
    {
        $session = session();
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (!session('admin_logged_in') && empty($_SESSION['admin_logged_in'])) {
            return redirect()->to('/login')->with('error', 'Please log in as Super Admin first.');
        }

        $db = \Config\Database::connect();
        $this->initTable($db);

        $sess_id = session_id();
        $admin_id = $_SESSION['admin_id'] ?? 1;
        $admin_user = $_SESSION['admin_username'] ?? 'admin';
        $admin_role = $_SESSION['admin_role'] ?? 'superadmin';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $ua_data = $this->parseUserAgent($ua);

        // Check existing session record
        $existing = $db->table('admin_active_sessions')->where('session_id', $sess_id)->get()->getRowArray();
        $now = date('Y-m-d H:i:s');

        if ($existing) {
            $db->table('admin_active_sessions')->where('session_id', $sess_id)->update([
                'admin_id'       => $admin_id,
                'admin_username' => $admin_user,
                'admin_role'     => $admin_role,
                'ip_address'     => $ip,
                'user_agent'     => $ua,
                'device_type'    => $ua_data['device'],
                'browser'        => $ua_data['browser'],
                'os'             => $ua_data['os'],
                'last_activity'  => $now
            ]);
        } else {
            $loc = $this->getLocation($ip);
            $db->table('admin_active_sessions')->insert([
                'session_id'     => $sess_id,
                'admin_id'       => $admin_id,
                'admin_username' => $admin_user,
                'admin_role'     => $admin_role,
                'ip_address'     => $ip,
                'user_agent'     => $ua,
                'device_type'    => $ua_data['device'],
                'browser'        => $ua_data['browser'],
                'os'             => $ua_data['os'],
                'location'       => $loc,
                'last_activity'  => $now,
                'created_at'     => $now
            ]);
        }

        // Cleanup sessions inactive for more than 7 days
        $db->query("DELETE FROM admin_active_sessions WHERE last_activity < DATE_SUB(NOW(), INTERVAL 7 DAY)");

        // Fetch active sessions
        $sessions = $db->table('admin_active_sessions')
            ->orderBy('last_activity', 'DESC')
            ->get()->getResultArray();

        $data = [
            'sessions'       => $sessions,
            'current_sess_id'=> $sess_id,
            'title'          => 'Admin Active Sessions | System Settings'
        ];

        return view('admin/active_sessions', $data);
    }

    public function terminate($sess_id = null)
    {
        $session = session();
        if (!session('admin_logged_in') && empty($_SESSION['admin_logged_in'])) {
            return redirect()->to('/login')->with('error', 'Please log in as Super Admin first.');
        }

        if (empty($sess_id)) {
            return redirect()->to('/admin/active-sessions')->with('error', 'Invalid session ID');
        }

        $db = \Config\Database::connect();
        $db->table('admin_active_sessions')->where('session_id', $sess_id)->delete();

        // If terminating current session, destroy and logout
        if ($sess_id === session_id()) {
            session()->destroy();
            return redirect()->to('/login')->with('success', 'Your session was terminated.');
        }

        return redirect()->to('/admin/active-sessions')->with('success', 'Session terminated successfully.');
    }
}
