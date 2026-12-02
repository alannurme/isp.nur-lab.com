<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class SmtpSettings extends BaseController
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
            if ($request->getPost('test_smtp') !== null) {
                $smtp_host       = trim($request->getPost('smtp_host') ?? '');
                $smtp_port       = trim($request->getPost('smtp_port') ?? '587');
                $smtp_user       = trim($request->getPost('smtp_user') ?? '');
                $smtp_pass       = $request->getPost('smtp_pass') ?? '';
                $smtp_enc        = trim($request->getPost('smtp_encryption') ?? 'tls');
                $smtp_from_email = trim($request->getPost('smtp_from_email') ?? '');
                $smtp_from_name  = trim($request->getPost('smtp_from_name') ?? 'NUR LAB ISP');

                $email = \Config\Services::email();
                $config = [
                    'protocol'   => 'smtp',
                    'SMTPHost'   => $smtp_host,
                    'SMTPUser'   => $smtp_user,
                    'SMTPPass'   => $smtp_pass,
                    'SMTPPort'   => (int)$smtp_port,
                    'SMTPCrypto' => ($smtp_enc === 'none') ? '' : $smtp_enc,
                    'mailType'   => 'html',
                    'charset'    => 'utf-8',
                    'wordWrap'   => true
                ];
                $email->initialize($config);

                $test_email = $session->get('admin_email');
                if (!$test_email) {
                    $error = "Cannot test SMTP: Current admin has no email address configured.";
                } else {
                    $email->setFrom($smtp_from_email, $smtp_from_name);
                    $email->setTo($test_email);
                    $email->setSubject("SMTP Test - NUR LAB ISP System");
                    $email->setMessage("<h1>SMTP Test Successful</h1><p>Your SMTP mail settings are configured properly.</p>");

                    if ($email->send()) {
                        $success = "SMTP Test Successful! Sent test message to " . htmlspecialchars($test_email);
                    } else {
                        $error = "SMTP Test Failed: " . $email->printDebugger(['headers']);
                    }
                }
            } else {
                $smtp_settings = [
                    'smtp_host'       => trim($request->getPost('smtp_host') ?? ''),
                    'smtp_port'       => trim($request->getPost('smtp_port') ?? '587'),
                    'smtp_user'       => trim($request->getPost('smtp_user') ?? ''),
                    'smtp_pass'       => $request->getPost('smtp_pass') ?? '',
                    'smtp_encryption' => trim($request->getPost('smtp_encryption') ?? 'tls'),
                    'smtp_from_email' => trim($request->getPost('smtp_from_email') ?? ''),
                    'smtp_from_name'  => trim($request->getPost('smtp_from_name') ?? '')
                ];

                try {
                    $db->transStart();
                    foreach ($smtp_settings as $key => $val) {
                        $chk = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
                        if ($chk) {
                            $db->table('settings')->where('setting_key', $key)->update(['setting_value' => $val]);
                        } else {
                            $db->table('settings')->insert(['setting_key' => $key, 'setting_value' => $val]);
                        }
                    }
                    $db->transComplete();

                    if ($db->transStatus() === false) {
                        $error = "Failed to save SMTP settings to database.";
                    } else {
                        $success = "SMTP Mail server configuration updated successfully!";
                    }
                } catch (\Exception $e) {
                    $error = "Database Error: " . $e->getMessage();
                }
            }
        }

        $settings_rows = $db->table('settings')->get()->getResultArray();
        $current_settings = [];
        foreach ($settings_rows as $row) {
            $current_settings[$row['setting_key']] = $row['setting_value'];
        }

        return view('admin/smtp_settings/index', [
            'current_settings' => $current_settings,
            'success'          => $success,
            'error'            => $error
        ]);
    }
}
