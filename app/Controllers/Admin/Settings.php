<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Settings extends BaseController
{
    public function index()
    {
        $session = session();
        $request = service('request');

        if (!$session->get('admin_logged_in')) {
            return redirect()->to(base_url('admin/login'));
        }

        $tab = $request->getGet('tab') ?? $request->getPost('tab') ?? 'profile';

        if ($tab === 'smtp') {
            return redirect()->to(base_url('admin/smtp-settings'));
        } elseif ($tab === 'notifications') {
            return redirect()->to(base_url('admin/notification-settings'));
        } elseif ($tab === 'ntp') {
            return redirect()->to(base_url('admin/ntp-settings'));
        } elseif ($tab === 'general') {
            return redirect()->to(base_url('admin/general-settings'));
        } else {
            return redirect()->to(base_url('admin/profile'));
        }
    }
}
