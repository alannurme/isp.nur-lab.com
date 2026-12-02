<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class FileManager extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;
        $session = session();

        $success_msg = null;
        $error_msg = null;

        $base_root = realpath(ROOTPATH);
        if (!$base_root) {
            $base_root = realpath(FCPATH . '../');
        }

        // Get current directory path from query parameter (relative to root)
        $relative_dir = $request->getGet('dir') ?? '';
        $current_abs_dir = realpath($base_root . '/' . $relative_dir);

        // Safety Check: Prevent directory traversal outside project root
        if ($current_abs_dir === false || strpos($current_abs_dir, $base_root) !== 0) {
            $current_abs_dir = $base_root;
            $relative_dir = '';
        }

        // Convert absolute path back to project-relative format for URLs
        $project_relative_dir = ltrim(substr($current_abs_dir, strlen($base_root)), '/\\');

        // Handle Lock/Unlock state
        if ($request->getGet('lock') !== null) {
            $session->set('file_manager_locked', true);
            return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)));
        }

        if ($request->getMethod() === 'post' && $request->getPost('action') === 'unlock') {
            $password = $request->getPost('unlock_password') ?? '';
            $admin_id = $session->get('admin_id') ?? 1;

            $admin = $db->table('admins')->where('id', $admin_id)->get()->getRowArray();
            if ($admin && password_verify($password, $admin['password'])) {
                $session->set('file_manager_locked', false);
                $success_msg = "File Manager unlocked successfully!";
            } else {
                $error_msg = "Error: Invalid admin password.";
            }
        }

        $is_locked = $session->get('file_manager_locked') ?? false;

        // Handle Actions when not locked
        if (!$is_locked && $request->getMethod() === 'post') {
            $action = $request->getPost('action') ?? '';

            if ($action === 'edit_file') {
                $file_path_rel = $request->getPost('file_path') ?? '';
                $file_abs_path = realpath($base_root . '/' . $file_path_rel);

                if ($file_abs_path !== false && strpos($file_abs_path, $base_root) === 0 && is_file($file_abs_path)) {
                    $content = $request->getPost('content') ?? '';
                    if (file_put_contents($file_abs_path, $content) !== false) {
                        return redirect()->to(base_url('admin/file-manager?edit=' . urlencode($file_path_rel)))->with('success_msg', "File '" . esc(basename($file_abs_path)) . "' updated successfully!");
                    } else {
                        return redirect()->to(base_url('admin/file-manager?edit=' . urlencode($file_path_rel)))->with('error_msg', "Error: Failed to write to file.");
                    }
                } else {
                    return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('error_msg', "Error: Invalid file path.");
                }
            } elseif ($action === 'create_item') {
                $item_name = trim($request->getPost('item_name') ?? '');
                $item_type = $request->getPost('item_type') ?? 'file';

                if (empty($item_name) || preg_match('/[\/\\\\\:\*\?\"\<\>\|]/', $item_name)) {
                    return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('error_msg', "Error: Invalid name specified.");
                } else {
                    $new_abs_path = $current_abs_dir . DIRECTORY_SEPARATOR . $item_name;
                    if (file_exists($new_abs_path)) {
                        return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('error_msg', "Error: Item already exists.");
                    } else {
                        if ($item_type === 'folder') {
                            if (mkdir($new_abs_path, 0755, true)) {
                                return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('success_msg', "Folder created successfully!");
                            } else {
                                return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('error_msg', "Error: Failed to create folder.");
                            }
                        } else {
                            if (file_put_contents($new_abs_path, '') !== false) {
                                return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('success_msg', "File created successfully!");
                            } else {
                                return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('error_msg', "Error: Failed to create file.");
                            }
                        }
                    }
                }
            } elseif ($action === 'upload_file') {
                $file = $request->getFile('uploaded_file');
                if ($file && $file->isValid()) {
                    $file_name = basename($file->getName());
                    $rel_path = $request->getPost('relative_path') ?? '';

                    if (!empty($rel_path)) {
                        $rel_path = ltrim(str_replace(['../', '..\\'], '', $rel_path), '/\\');
                        $dest_path = $current_abs_dir . DIRECTORY_SEPARATOR . $rel_path;
                        $parent_dir = dirname($dest_path);
                        if (!is_dir($parent_dir)) {
                            mkdir($parent_dir, 0755, true);
                        }
                    } else {
                        $dest_path = $current_abs_dir . DIRECTORY_SEPARATOR . $file_name;
                    }

                    if ($file->move(dirname($dest_path), basename($dest_path))) {
                        return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('success_msg', "File uploaded successfully!");
                    } else {
                        return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('error_msg', "Error: Failed to move uploaded file.");
                    }
                } else {
                    return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('error_msg', "Error uploading file.");
                }
            } elseif ($action === 'delete_item') {
                $item_path_rel = $request->getPost('item_path') ?? '';
                $item_abs_path = realpath($base_root . '/' . $item_path_rel);

                if ($item_abs_path !== false && strpos($item_abs_path, $base_root) === 0) {
                    if ($item_abs_path === $base_root) {
                        return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('error_msg', "Error: Cannot delete project root.");
                    } else {
                        if (is_dir($item_abs_path)) {
                            $files_to_delete = new \RecursiveIteratorIterator(
                                new \RecursiveDirectoryIterator($item_abs_path, \RecursiveDirectoryIterator::SKIP_DOTS),
                                \RecursiveIteratorIterator::CHILD_FIRST
                            );
                            try {
                                foreach ($files_to_delete as $fileinfo) {
                                    $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
                                    $todo($fileinfo->getRealPath());
                                }
                                rmdir($item_abs_path);
                                return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('success_msg', "Folder deleted successfully!");
                            } catch (\Throwable $e) {
                                return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('error_msg', "Error: Failed to delete folder. It might lack write permissions.");
                            }
                        } else {
                            if (unlink($item_abs_path)) {
                                return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('success_msg', "File deleted successfully!");
                            } else {
                                return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('error_msg', "Error: Failed to delete file.");
                            }
                        }
                    }
                } else {
                    return redirect()->to(base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)))->with('error_msg', "Error: Invalid path.");
                }
            }
        }

        // Read Current File if requested for editing
        $edit_file_rel = $request->getGet('edit') ?? '';
        $edit_abs_file = realpath($base_root . '/' . $edit_file_rel);
        $edit_file_content = '';
        $is_editing = false;

        if (!$is_locked && $edit_abs_file !== false && strpos($edit_abs_file, $base_root) === 0 && is_file($edit_abs_file)) {
            $is_editing = true;
            $edit_file_content = file_get_contents($edit_abs_file);
        }

        // Scan Current Directory contents
        $directories = [];
        $files = [];

        if (!$is_locked && is_dir($current_abs_dir)) {
            $scan = scandir($current_abs_dir);
            foreach ($scan as $item) {
                if ($item === '.' || $item === '..') continue;

                $item_abs = $current_abs_dir . DIRECTORY_SEPARATOR . $item;
                $item_rel = ltrim(substr($item_abs, strlen($base_root)), '/\\');

                if (is_dir($item_abs)) {
                    $directories[] = [
                        'name'     => $item,
                        'path'     => $item_rel,
                        'modified' => date('Y-m-d H:i:s', filemtime($item_abs))
                    ];
                } else {
                    $files[] = [
                        'name'     => $item,
                        'path'     => $item_rel,
                        'size'     => filesize($item_abs),
                        'modified' => date('Y-m-d H:i:s', filemtime($item_abs))
                    ];
                }
            }
        }

        $settings = [];
        try {
            $settings_rows = $db->table('settings')->get()->getResultArray();
            foreach ($settings_rows as $row) {
                if (isset($row['setting_key'])) {
                    $settings[$row['setting_key']] = $row['setting_value'];
                }
            }
        } catch (\Throwable $e) {}

        $data = [
            'settings'             => $settings,
            'is_locked'            => $is_locked,
            'current_abs_dir'      => $current_abs_dir,
            'project_relative_dir' => $project_relative_dir,
            'directories'          => $directories,
            'files'                => $files,
            'is_editing'           => $is_editing,
            'edit_file_rel'        => $edit_file_rel,
            'edit_file_content'    => $edit_file_content,
            'success_msg'          => $success_msg ?? session()->getFlashdata('success_msg'),
            'error_msg'            => $error_msg ?? session()->getFlashdata('error_msg'),
        ];

        return view('admin/file_manager/index', $data);
    }
}
