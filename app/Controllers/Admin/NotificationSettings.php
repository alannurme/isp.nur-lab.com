<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class NotificationSettings extends BaseController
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
            $notif_settings = [
                'reg_notify_superadmin'  => $request->getPost('reg_notify_superadmin') ?? 'off',
                'reg_notify_company'     => $request->getPost('reg_notify_company') ?? 'off',
                'customer_notify_add'    => $request->getPost('customer_notify_add') ?? 'off',
                'customer_notify_expiry' => $request->getPost('customer_notify_expiry') ?? 'off',
                'customer_notify_renew'  => $request->getPost('customer_notify_renew') ?? 'off',
                'tpl_reg_superadmin'     => $request->getPost('tpl_reg_superadmin') ?? '',
                'tpl_reg_company'        => $request->getPost('tpl_reg_company') ?? '',
                'tpl_customer_add'       => $request->getPost('tpl_customer_add') ?? '',
                'tpl_customer_expiry'    => $request->getPost('tpl_customer_expiry') ?? '',
                'tpl_customer_renew'     => $request->getPost('tpl_customer_renew') ?? ''
            ];

            try {
                $db->transStart();
                foreach ($notif_settings as $key => $val) {
                    $chk = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
                    if ($chk) {
                        $db->table('settings')->where('setting_key', $key)->update(['setting_value' => $val]);
                    } else {
                        $db->table('settings')->insert(['setting_key' => $key, 'setting_value' => $val]);
                    }
                }
                $db->transComplete();

                if ($db->transStatus() === false) {
                    $error = "Failed to save Notification settings.";
                } else {
                    $success = "Notification settings & email templates updated successfully!";
                }
            } catch (\Exception $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }

        $settings_rows = $db->table('settings')->get()->getResultArray();
        $current_settings = [];
        foreach ($settings_rows as $row) {
            $current_settings[$row['setting_key']] = $row['setting_value'];
        }

        return view('admin/notification_settings/index', [
            'current_settings' => $current_settings,
            'success'          => $success,
            'error'            => $error
        ]);
    }
}
