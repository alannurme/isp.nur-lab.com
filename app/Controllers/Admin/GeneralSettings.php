<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class GeneralSettings extends BaseController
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
            $settings = [
                'site_name'             => $request->getPost('site_name') ?? '',
                'copyright_text'        => $request->getPost('copyright_text') ?? '',
                'gateway_commission'    => $request->getPost('gateway_commission') ?? '0',
                'maintenance_mode'      => $request->getPost('maintenance_mode') ?? 'off',
                'remote_vpn_status'     => $request->getPost('remote_vpn_status') ?? 'off',
                'manual_payment_status' => $request->getPost('manual_payment_status') ?? 'off'
            ];

            $logo_input = $request->getPost('logo_path');
            if ($logo_input !== null && trim((string)$logo_input) !== '') {
                $settings['logo_path'] = trim((string)$logo_input);
            }
            $favicon_input = $request->getPost('favicon_path');
            if ($favicon_input !== null && trim((string)$favicon_input) !== '') {
                $settings['favicon_path'] = trim((string)$favicon_input);
            }

            // Direct File Upload Handling using CodeIgniter 4 File Upload API
            $uploads = ['logo_path' => 'site_logo', 'favicon_path' => 'site_favicon'];
            $fcpath_upload_dir = FCPATH . 'uploads/';
            $rootpath_upload_dir = ROOTPATH . 'uploads/';

            if (!is_dir($fcpath_upload_dir)) {
                @mkdir($fcpath_upload_dir, 0777, true);
            }
            if (!is_dir($rootpath_upload_dir)) {
                @mkdir($rootpath_upload_dir, 0777, true);
            }

            $allowed = ['png', 'jpg', 'jpeg', 'svg', 'webp', 'ico', 'gif'];

            foreach ($uploads as $db_key => $input_name) {
                $file = $request->getFile($input_name);

                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $ext = strtolower($file->getClientExtension());

                    if (in_array($ext, $allowed)) {
                        $prefix = ($input_name === 'site_logo') ? 'site_logo' : 'site_favicon';
                        $new_filename = $prefix . '.' . $ext;

                        // Clean up old files with other extensions
                        foreach ($allowed as $old_ext) {
                            $old_f1 = $fcpath_upload_dir . $prefix . '.' . $old_ext;
                            $old_f2 = $rootpath_upload_dir . $prefix . '.' . $old_ext;
                            if (file_exists($old_f1)) { @unlink($old_f1); }
                            if (file_exists($old_f2)) { @unlink($old_f2); }
                        }

                        try {
                            if ($file->move($fcpath_upload_dir, $new_filename, true)) {
                                @copy($fcpath_upload_dir . $new_filename, $rootpath_upload_dir . $new_filename);
                                $settings[$db_key] = 'uploads/' . $new_filename;
                            } else {
                                $error = 'Failed to move uploaded ' . ($input_name === 'site_logo' ? 'logo' : 'favicon') . ' file. Check uploads/ directory permissions.';
                            }
                        } catch (\Exception $e) {
                            $error = 'Failed to upload ' . ($input_name === 'site_logo' ? 'logo' : 'favicon') . ': ' . $e->getMessage();
                        }
                    } else {
                        $error = "Invalid file type for " . ($input_name === 'site_logo' ? "logo" : "favicon") . ". Allowed extensions: png, jpg, jpeg, svg, webp, ico, gif.";
                    }
                } else if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                    $error = "Upload error for " . ($input_name === 'site_logo' ? "logo" : "favicon") . ": " . $file->getErrorString() . " (Code: " . $file->getError() . ")";
                }
            }

            // Sync landing_logo_url with logo_path for landing page compatibility
            if (isset($settings['logo_path'])) {
                $settings['landing_logo_url'] = $settings['logo_path'];
            }

            // Database Save with Transaction & Error Handling
            if (empty($error)) {
                try {
                    $db->transStart();

                    foreach ($settings as $key => $val) {
                        if ($val === null) continue;
                        $chk = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
                        if ($chk) {
                            $db->table('settings')->where('setting_key', $key)->update(['setting_value' => (string)$val]);
                        } else {
                            $db->table('settings')->insert(['setting_key' => $key, 'setting_value' => (string)$val]);
                        }
                    }

                    $db->transComplete();

                    if ($db->transStatus() === false) {
                        $error = "Database transaction failed while saving settings.";
                    } else {
                        $this->clearLandingCaches();
                        $success = "General settings updated successfully!";
                    }
                } catch (\Exception $e) {
                    $db->transRollback();
                    $error = "Database Error: " . $e->getMessage();
                }
            }
        }

        // Fetch All Settings
        $settings_rows = $db->table('settings')->get()->getResultArray();
        $current_settings = [];
        foreach ($settings_rows as $row) {
            $current_settings[$row['setting_key']] = $row['setting_value'];
        }

        return view('admin/general_settings/index', [
            'current_settings' => $current_settings,
            'success'          => $success,
            'error'            => $error
        ]);
    }

    /**
     * Wipe any cached landing-page HTML/data so that updates
     * to settings take effect immediately on the homepage.
     */
    private function clearLandingCaches(): void
    {
        clear_landing_cache();
    }
}
