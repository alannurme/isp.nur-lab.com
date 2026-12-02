<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class SmsSettings extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;

        $success = session()->getFlashdata('success');
        $error   = session()->getFlashdata('error');

        // Auto-create settings table key if not exists
        try {
            $db->query("CREATE TABLE IF NOT EXISTS settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) UNIQUE NOT NULL,
                setting_value TEXT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (\Throwable $e) {}

        // Helper to get setting value
        $getSetting = function($key, $default = '') use ($db) {
            $row = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
            return $row['setting_value'] ?? $default;
        };

        // Helper to save setting value
        $saveSetting = function($key, $val) use ($db) {
            $chk = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
            if ($chk) {
                $db->table('settings')->where('setting_key', $key)->update(['setting_value' => $val]);
            } else {
                $db->table('settings')->insert(['setting_key' => $key, 'setting_value' => $val]);
            }
        };

        // Check if request is POST
        $isPost = strtolower($request->getMethod()) === 'post' || (method_exists($request, 'is') && $request->is('post')) || !empty($_POST);

        if ($isPost) {
            $action = $request->getPost('action') ?: ($_POST['action'] ?? '');

            if ($action === 'save_gateway_config') {
                $raw_url = trim($request->getPost('server_url') ?: ($_POST['server_url'] ?? ''));
                $clean_base = str_replace('/services/send.php', '', $raw_url);
                $server_url = rtrim($clean_base, '/');
                if (!empty($server_url) && !preg_match("~^(?:f|ht)tps?://~i", $server_url)) {
                    $server_url = "https://" . $server_url;
                }
                $api_key    = trim($request->getPost('api_key') ?: ($_POST['api_key'] ?? ''));
                $device_id  = trim($request->getPost('device_id') ?: ($_POST['device_id'] ?? '0'));
                $prioritize = (int)($request->getPost('prioritize') ?: ($_POST['prioritize'] ?? 0));
                $status     = $request->getPost('status') ?: ($_POST['status'] ?? 'active');

                $param_api_key   = trim($request->getPost('param_api_key') ?: ($_POST['param_api_key'] ?? 'key'));
                $param_number    = trim($request->getPost('param_number') ?: ($_POST['param_number'] ?? 'number'));
                $param_message   = trim($request->getPost('param_message') ?: ($_POST['param_message'] ?? 'message'));
                $param_sender_id = trim($request->getPost('param_sender_id') ?: ($_POST['param_sender_id'] ?? 'sender_id'));

                $saveSetting('nurlab_sms_server_url', $server_url);
                $saveSetting('nurlab_sms_api_key', $api_key);
                $saveSetting('nurlab_sms_device_id', $device_id);
                $saveSetting('nurlab_sms_prioritize', $prioritize);
                $saveSetting('nurlab_sms_status', $status);
                $saveSetting('nurlab_sms_param_api_key', $param_api_key);
                $saveSetting('nurlab_sms_param_number', $param_number);
                $saveSetting('nurlab_sms_param_message', $param_message);
                $saveSetting('nurlab_sms_param_sender_id', $param_sender_id);

                // Also sync with sms_gateways table for compatibility
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS sms_gateways (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        name VARCHAR(100) NOT NULL,
                        api_url TEXT NOT NULL,
                        api_key VARCHAR(255) NULL,
                        device_id VARCHAR(100) DEFAULT '0',
                        prioritize TINYINT DEFAULT 0,
                        status VARCHAR(20) DEFAULT 'active',
                        is_default TINYINT DEFAULT 1
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

                    $gw = $db->table('sms_gateways')->where('is_default', 1)->get()->getRowArray();
                    $full_url = $server_url . '/services/send.php';
                    $sync_data = [
                        'name'            => 'NUR-LAB SMS Gateway',
                        'api_url'         => $full_url,
                        'api_key'         => $api_key,
                        'device_id'       => $device_id,
                        'prioritize'      => $prioritize,
                        'status'          => $status,
                        'param_api_key'   => $param_api_key,
                        'param_number'    => $param_number,
                        'param_message'   => $param_message,
                        'param_sender_id' => $param_sender_id
                    ];

                    if ($gw) {
                        $db->table('sms_gateways')->where('id', $gw['id'])->update($sync_data);
                    } else {
                        $sync_data['is_default'] = 1;
                        $db->table('sms_gateways')->insert($sync_data);
                    }
                } catch (\Throwable $e) {}

                return redirect()->to('admin/sms-settings')->with('success', "NUR-LAB SMS Gateway configuration saved successfully!");

            } elseif ($action === 'update_rate') {
                $price = trim($request->getPost('sms_price') ?: ($_POST['sms_price'] ?? '0.50'));
                $saveSetting('sms_price', $price);
                return redirect()->to('admin/sms-settings')->with('success', "SMS Selling Rate updated to ৳{$price} per SMS.");

            } elseif ($action === 'send_test_sms') {
                $number   = trim($request->getPost('test_number') ?: ($_POST['test_number'] ?? ''));
                $message  = trim($request->getPost('test_message') ?: ($_POST['test_message'] ?? ''));
                $device   = trim($request->getPost('test_device') ?: ($_POST['test_device'] ?? '0'));
                $priority = (int)($request->getPost('test_prioritize') ?: ($_POST['test_prioritize'] ?? 0));

                $server = $getSetting('nurlab_sms_server_url', 'https://sms.nur-lab.com');
                $apiKey = $getSetting('nurlab_sms_api_key', '51732ac0a1341eddcca39eef196a6c90d0a09220');

                if (empty($number) || empty($message)) {
                    return redirect()->to('admin/sms-settings')->with('error', "Please provide both recipient number and message text.");
                }

                $clean_num = preg_replace('/[^0-9]/', '', $number);
                if (strlen($clean_num) == 11 && strpos($clean_num, '0') === 0) {
                    $clean_num = '88' . $clean_num;
                }

                $url = rtrim($server, '/') . '/services/send.php';
                $postData = [
                    'number'     => $clean_num,
                    'message'    => $message,
                    'key'        => $apiKey,
                    'devices'    => $device,
                    'type'       => 'sms',
                    'prioritize' => $priority
                ];

                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $err = curl_error($ch);
                curl_close($ch);

                if ($err) {
                    return redirect()->to('admin/sms-settings')->with('error', "cURL Error: {$err}");
                }

                $json = json_decode($response, true);
                if ($httpCode == 200 && is_array($json) && isset($json['success']) && $json['success']) {
                    $msgInfo = $json['data']['messages'][0] ?? [];
                    $msgId = $msgInfo['ID'] ?? 'N/A';
                    $status = $msgInfo['status'] ?? 'Sent';
                    return redirect()->to('admin/sms-settings')->with('success', "Test SMS Sent Successfully! Message ID: {$msgId} | Status: {$status}");
                } else {
                    $errMsg = is_array($json) && isset($json['error']['message']) ? $json['error']['message'] : (is_string($response) ? substr($response, 0, 150) : "HTTP Error {$httpCode}");
                    return redirect()->to('admin/sms-settings')->with('error', "Failed to send SMS: {$errMsg}");
                }

            } elseif ($action === 'send_ussd') {
                $ussd = trim($request->getPost('ussd_code') ?: ($_POST['ussd_code'] ?? '*150#'));
                $device = (int)($request->getPost('ussd_device') ?: ($_POST['ussd_device'] ?? 1));
                $simSlot = isset($_POST['ussd_sim']) && $_POST['ussd_sim'] !== '' ? (int)$_POST['ussd_sim'] : null;

                $server = $getSetting('nurlab_sms_server_url', 'https://sms.nur-lab.com');
                $apiKey = $getSetting('nurlab_sms_api_key', '51732ac0a1341eddcca39eef196a6c90d0a09220');

                $url = rtrim($server, '/') . '/services/send-ussd-request.php';
                $postData = [
                    'key'     => $apiKey,
                    'request' => $ussd,
                    'device'  => $device,
                    'sim'     => $simSlot
                ];

                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                $json = json_decode($response, true);
                if ($httpCode == 200 && is_array($json) && isset($json['success']) && $json['success']) {
                    return redirect()->to('admin/sms-settings')->with('success', "USSD Request '{$ussd}' sent successfully!");
                } else {
                    $errMsg = is_array($json) && isset($json['error']['message']) ? $json['error']['message'] : "HTTP Code {$httpCode}";
                    return redirect()->to('admin/sms-settings')->with('error', "USSD Error: {$errMsg}");
                }
            }
        }

        // Live Balance Check
        $serverUrl = $getSetting('nurlab_sms_server_url', 'https://sms.nur-lab.com');
        $apiKey    = $getSetting('nurlab_sms_api_key', '51732ac0a1341eddcca39eef196a6c90d0a09220');
        $deviceId  = $getSetting('nurlab_sms_device_id', '0');
        $prioritize= (int)$getSetting('nurlab_sms_prioritize', 0);
        $gwStatus  = $getSetting('nurlab_sms_status', 'active');
        $smsRate   = $getSetting('sms_price', '0.50');

        $creditsLeft = 'Unlimited';
        $apiConnected = false;

        if (!empty($apiKey)) {
            try {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, rtrim($serverUrl, '/') . '/services/send.php');
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 4);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['key' => $apiKey]));

                $resp = curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($code == 200 && !empty($resp)) {
                    $j = json_decode($resp, true);
                    if (is_array($j) && isset($j['success']) && $j['success']) {
                        $apiConnected = true;
                        $credits = $j['data']['credits'] ?? null;
                        $creditsLeft = is_null($credits) ? 'Unlimited' : $credits;
                    }
                }
            } catch (\Throwable $e) {}
        }

        $paramApiKey  = $getSetting('nurlab_sms_param_api_key', 'key');
        $paramNumber  = $getSetting('nurlab_sms_param_number', 'number');
        $paramMessage = $getSetting('nurlab_sms_param_message', 'message');
        $paramSenderId= $getSetting('nurlab_sms_param_sender_id', 'sender_id');

        $data = [
            'server_url'      => $serverUrl,
            'api_key'         => $apiKey,
            'device_id'       => $deviceId,
            'prioritize'      => $prioritize,
            'status'          => $gwStatus,
            'param_api_key'   => $paramApiKey,
            'param_number'    => $paramNumber,
            'param_message'   => $paramMessage,
            'param_sender_id' => $paramSenderId,
            'sms_rate'        => $smsRate,
            'credits_left'    => $creditsLeft,
            'connected'       => $apiConnected,
            'success'         => $success,
            'error'           => $error
        ];

        return view('admin/sms_settings/index', $data);
    }
}
