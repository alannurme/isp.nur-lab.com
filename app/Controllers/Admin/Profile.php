<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Profile extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = service('request');

        if (!$session->get('admin_logged_in')) {
            return redirect()->to(base_url('admin/login'));
        }

        $admin_id = $session->get('admin_id');
        $success = '';
        $error = '';

        $isPost = strtolower($request->getMethod()) === 'post' || (method_exists($request, 'is') && $request->is('post'));

        if ($isPost) {
            $username = trim($request->getPost('username') ?? '');
            $email = trim($request->getPost('email') ?? '');
            $password = $request->getPost('password');
            $confirm_password = $request->getPost('confirm_password');

            $photo_file = $request->getFile('profile_photo');
            if ($photo_file && $photo_file->isValid() && !$photo_file->hasMoved()) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $ext = strtolower($photo_file->getClientExtension());
                if (in_array($ext, $allowed)) {
                    $upload_dir_base = FCPATH . 'uploads/profiles/';
                    if (!is_dir($upload_dir_base)) {
                        @mkdir($upload_dir_base, 0777, true);
                    }
                    $new_filename = 'admin_' . $admin_id . '_' . time() . '.' . $ext;
                    try {
                        $photo_file->move($upload_dir_base, $new_filename, true);
                        $photo_path_db = 'uploads/profiles/' . $new_filename;
                        $db->table('admins')->where('id', $admin_id)->update(['photo' => $photo_path_db]);
                        $session->set('admin_photo', $photo_path_db);
                    } catch (\Exception $e) {
                        $error = "Failed to upload photo: " . $e->getMessage();
                    }
                } else {
                    $error = "Invalid image file type. Allowed: jpg, jpeg, png, gif, webp.";
                }
            }

            if (empty($error)) {
                if (!empty($password) && $password !== $confirm_password) {
                    $error = "Passwords do not match.";
                } else {
                    try {
                        $update_data = [
                            'username' => $username,
                            'email'    => $email
                        ];
                        if (!empty($password)) {
                            $update_data['password'] = password_hash($password, PASSWORD_DEFAULT);
                        }
                        $db->table('admins')->where('id', $admin_id)->update($update_data);

                        $session->set('admin_username', $username);
                        $session->set('admin_email', $email);
                        $success = "Admin Profile updated successfully!";
                    } catch (\Exception $e) {
                        $error = "Error updating profile: " . $e->getMessage();
                    }
                }
            }
        }

        $admin_profile = $db->table('admins')->where('id', $admin_id)->get()->getRowArray() ?? [
            'username' => $session->get('admin_username') ?? 'Admin',
            'email'    => $session->get('admin_email') ?? 'admin@example.com',
            'photo'    => $session->get('admin_photo') ?? ''
        ];

        return view('admin/profile/index', [
            'admin_profile' => $admin_profile,
            'success'       => $success,
            'error'         => $error
        ]);
    }
}
