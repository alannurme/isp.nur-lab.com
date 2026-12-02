<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class NtpSettings extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = service('request');

        if (!$session->get('admin_logged_in')) {
            return redirect()->to(base_url('admin/login'));
        }

        $success = '';
        $error = '';

        $isPost = strtolower($request->getMethod()) === 'post' || (method_exists($request, 'is') && $request->is('post'));

        if ($isPost) {
            $ntp_server = trim($request->getPost('ntp_server') ?? 'time.google.com');
            if (empty($ntp_server)) {
                $ntp_server = 'time.google.com';
            }
            $system_timezone = trim($request->getPost('system_timezone') ?? 'Asia/Dhaka');

            $ntp_settings = [
                'ntp_server' => $ntp_server,
                'system_timezone' => $system_timezone
            ];

            try {
                $db->transStart();
                foreach ($ntp_settings as $key => $val) {
                    $chk = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
                    if ($chk) {
                        $db->table('settings')->where('setting_key', $key)->update(['setting_value' => $val]);
                    } else {
                        $db->table('settings')->insert(['setting_key' => $key, 'setting_value' => $val]);
                    }
                }
                $db->transComplete();
            } catch (\Exception $e) {
                $error = "Database Error: " . $e->getMessage();
            }

            if (empty($error)) {
                // Connect to NTP Server and calculate offset via UDP socket
                $fp = @fsockopen("udp://" . $ntp_server, 123, $errno, $errstr, 3);
                if (!$fp) {
                    $error = "Timezone saved, but failed to connect to NTP server ({$ntp_server}): {$errstr} ({$errno})";
                } else {
                    stream_set_timeout($fp, 3);
                    $packet = chr(0x1b) . str_repeat(chr(0x00), 47);
                    if (!@fwrite($fp, $packet)) {
                        $error = "Timezone saved, but failed to send UDP packet to NTP server.";
                        fclose($fp);
                    } else {
                        $response = @fread($fp, 48);
                        fclose($fp);
                        if (strlen($response) < 48) {
                            $error = "Timezone saved, but NTP server returned invalid packet length.";
                        } else {
                            $data = unpack('N12', $response);
                            $ntp_time = $data[11] - 2208988800;
                            $local_time = time();
                            $offset = $ntp_time - $local_time;

                            $chk = $db->table('settings')->where('setting_key', 'ntp_offset')->get()->getRowArray();
                            if ($chk) {
                                $db->table('settings')->where('setting_key', 'ntp_offset')->update(['setting_value' => $offset]);
                            } else {
                                $db->table('settings')->insert(['setting_key' => 'ntp_offset', 'setting_value' => $offset]);
                            }

                            $success = "NTP settings & Timezone updated successfully! Calculated time offset: {$offset} seconds.";
                        }
                    }
                }
            }
        }

        // Fetch All Settings
        $settings_rows = $db->table('settings')->get()->getResultArray();
        $current_settings = [];
        foreach ($settings_rows as $row) {
            $current_settings[$row['setting_key']] = $row['setting_value'];
        }

        return view('admin/ntp_settings/index', [
            'current_settings' => $current_settings,
            'success'          => $success,
            'error'            => $error
        ]);
    }
}
