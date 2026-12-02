<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use ZipArchive;
use Exception;

class SystemUpdate extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;
        $session = session();

        $fm_password = 'Al04@95annur';
        $fm_authenticated = $session->get('fm_authenticated') === true;

        // Handle Auth POST via AJAX
        if ($request->getPost('fm_auth_password') !== null) {
            if ($request->getPost('fm_auth_password') === $fm_password) {
                $session->set('fm_authenticated', true);
                return $this->response->setJSON(['success' => true]);
            } else {
                return $this->response->setJSON(['success' => false, 'error' => 'Incorrect password']);
            }
        }

        // Handle AJAX actions for authenticated users
        if ($fm_authenticated && $request->getGet('fm_action') !== null) {
            $root_dir = realpath(ROOTPATH);
            if (!$root_dir) {
                $root_dir = realpath(FCPATH . '../');
            }

            $safe_path = function($subpath) use ($root_dir) {
                $path = $root_dir . DIRECTORY_SEPARATOR . ltrim(str_replace(['../', '..\\'], '', $subpath), DIRECTORY_SEPARATOR);
                $real = realpath($path);
                if ($real === false) {
                    $parent = realpath(dirname($path));
                    if ($parent !== false && strpos($parent, $root_dir) === 0) {
                        return $path;
                    }
                    return false;
                }
                if (strpos($real, $root_dir) === 0) {
                    return $real;
                }
                return false;
            };

            $action = $request->getGet('fm_action');

            try {
                if ($action === 'list') {
                    $req_path = $request->getGet('path') ?? '';
                    $dir = $safe_path($req_path);
                    if ($dir === false || !is_dir($dir)) {
                        throw new Exception('Invalid directory path');
                    }

                    $items = [];
                    $files = scandir($dir);
                    foreach ($files as $file) {
                        if ($file === '.' || $file === '..') continue;
                        $full_path = $dir . DIRECTORY_SEPARATOR . $file;
                        $rel_path = ltrim(substr($full_path, strlen($root_dir)), DIRECTORY_SEPARATOR);
                        $rel_path = str_replace(DIRECTORY_SEPARATOR, '/', $rel_path);

                        $items[] = [
                            'name'     => $file,
                            'path'     => $rel_path,
                            'is_dir'   => is_dir($full_path),
                            'size'     => is_dir($full_path) ? 0 : filesize($full_path),
                            'modified' => date('Y-m-d H:i:s', filemtime($full_path))
                        ];
                    }

                    usort($items, function($a, $b) {
                        if ($a['is_dir'] && !$b['is_dir']) return -1;
                        if (!$a['is_dir'] && $b['is_dir']) return 1;
                        return strcasecmp($a['name'], $b['name']);
                    });

                    return $this->response->setJSON([
                        'success'      => true,
                        'items'        => $items,
                        'current_path' => str_replace(DIRECTORY_SEPARATOR, '/', ltrim(substr($dir, strlen($root_dir)), DIRECTORY_SEPARATOR))
                    ]);
                }

                if ($action === 'read') {
                    $file_path = $safe_path($request->getGet('file') ?? '');
                    if ($file_path === false || !is_file($file_path)) {
                        throw new Exception('Invalid file path');
                    }
                    return $this->response->setJSON(['success' => true, 'content' => file_get_contents($file_path)]);
                }

                if ($action === 'save') {
                    $input = json_decode($request->getBody(), true);
                    $file_path = $safe_path($input['file'] ?? '');
                    if ($file_path === false) {
                        throw new Exception('Invalid file path');
                    }
                    file_put_contents($file_path, $input['content'] ?? '');
                    return $this->response->setJSON(['success' => true]);
                }

                if ($action === 'delete') {
                    $input = json_decode($request->getBody(), true);
                    $path = $safe_path($input['path'] ?? '');
                    if ($path === false) {
                        throw new Exception('Invalid path');
                    }
                    if (is_dir($path)) {
                        $delete_dir = function($dirPath) use (&$delete_dir) {
                            if (!is_dir($dirPath)) return;
                            if (substr($dirPath, strlen($dirPath) - 1, 1) != '/') {
                                $dirPath .= '/';
                            }
                            $files = glob($dirPath . '*', GLOB_MARK);
                            foreach ($files as $file) {
                                if (is_dir($file)) {
                                    $delete_dir($file);
                                } else {
                                    unlink($file);
                                }
                            }
                            rmdir($dirPath);
                        };
                        $delete_dir($path);
                    } else {
                        unlink($path);
                    }
                    return $this->response->setJSON(['success' => true]);
                }

                if ($action === 'create') {
                    $input = json_decode($request->getBody(), true);
                    $path = $input['path'] ?? '';
                    $name = trim($input['name'] ?? '');
                    $type = $input['type'] ?? 'file';

                    if ($name === '') throw new Exception('Name cannot be empty');

                    $target = $safe_path($path . DIRECTORY_SEPARATOR . $name);
                    if ($target === false) {
                        throw new Exception('Invalid path or creation target');
                    }

                    if (file_exists($target)) {
                        throw new Exception('File or folder already exists');
                    }

                    if ($type === 'dir') {
                        mkdir($target, 0755, true);
                    } else {
                        file_put_contents($target, '');
                    }

                    return $this->response->setJSON(['success' => true]);
                }

                if ($action === 'upload') {
                    $path = $request->getPost('path') ?? '';
                    $rel_subpath = $request->getPost('rel_subpath') ?? '';

                    $target_dir = $safe_path($path . ($rel_subpath ? DIRECTORY_SEPARATOR . $rel_subpath : ''));
                    if ($target_dir === false) {
                        throw new Exception('Invalid upload directory');
                    }
                    if (!is_dir($target_dir)) {
                        mkdir($target_dir, 0755, true);
                    }

                    $file = $request->getFile('file');
                    if ($file && $file->isValid()) {
                        $target_file = $target_dir . DIRECTORY_SEPARATOR . basename($file->getName());
                        if ($file->move(dirname($target_file), basename($target_file))) {
                            return $this->response->setJSON(['success' => true]);
                        } else {
                            throw new Exception('Failed to save uploaded file');
                        }
                    } else {
                        throw new Exception('No file uploaded or upload error');
                    }
                }

                if ($action === 'logout') {
                    $session->remove('fm_authenticated');
                    return $this->response->setJSON(['success' => true]);
                }
            } catch (Exception $e) {
                return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()]);
            }
        }

        // Handle AJAX progress check
        if ($request->getGet('ajax') === 'progress') {
            $progress_file = sys_get_temp_dir() . '/update_progress.txt';
            $progress = file_exists($progress_file) ? file_get_contents($progress_file) : '0';
            return $this->response->setBody($progress);
        }

        $success = $request->getGet('success') !== null ? "System updated successfully!" : null;
        $error = null;

        // Handle Update Package POST
        if ($request->getMethod() === 'post' && $request->getFile('update_zip') !== null) {
            $uploaded_file = $request->getFile('update_zip');
            if ($uploaded_file && $uploaded_file->isValid()) {
                $filename = $uploaded_file->getName();
                $ext = strtolower($uploaded_file->getClientExtension());

                if ($ext === 'zip') {
                    if (!class_exists('ZipArchive')) {
                        $error = "PHP 'zip' extension is not enabled on this server. Please enable it in php.ini.";
                    } else {
                        $temp_zip = $uploaded_file->getTempName();
                        $zip = new ZipArchive;
                        if ($zip->open($temp_zip) === TRUE) {
                            $extract_path = realpath(ROOTPATH);
                            if (!$extract_path) {
                                $extract_path = realpath(FCPATH . '../');
                            }

                            $prefix_to_strip = '';
                            if ($zip->numFiles > 0) {
                                $first_entry = str_replace('\\', '/', $zip->getNameIndex(0));
                                $first_parts = explode('/', $first_entry);
                                if (count($first_parts) > 1 && !empty($first_parts[0])) {
                                    $potential_prefix = $first_parts[0] . '/';
                                    $all_share_prefix = true;
                                    for ($i = 0; $i < $zip->numFiles; $i++) {
                                        $entry_name = str_replace('\\', '/', $zip->getNameIndex($i));
                                        if (strpos($entry_name, $potential_prefix) !== 0) {
                                            $all_share_prefix = false;
                                            break;
                                        }
                                    }
                                    if ($all_share_prefix) {
                                        $prefix_to_strip = $potential_prefix;
                                    }
                                }
                            }

                            @set_time_limit(300);
                            @ini_set('memory_limit', '256M');

                            $progress_file = sys_get_temp_dir() . '/update_progress.txt';
                            file_put_contents($progress_file, '10');

                            $extracted_count = 0;
                            $failed_files = [];
                            $excluded_files = [
                                'data/nurlab.sqlite',
                                'database.sqlite',
                                'includes/db.php',
                                'admin/includes/db.php'
                            ];

                            for ($i = 0; $i < $zip->numFiles; $i++) {
                                $stat = $zip->statIndex($i);
                                $entry_name = str_replace('\\', '/', $stat['name']);

                                if (!empty($prefix_to_strip) && strpos($entry_name, $prefix_to_strip) === 0) {
                                    $relative_path = substr($entry_name, strlen($prefix_to_strip));
                                } else {
                                    $relative_path = $entry_name;
                                }

                                if (empty($relative_path)) continue;

                                $path_lower = strtolower($relative_path);
                                if (in_array($path_lower, $excluded_files)) {
                                    continue;
                                }

                                if (
                                    substr($path_lower, -5) === '.lock' ||
                                    substr($path_lower, -4) === '.log' ||
                                    substr($path_lower, -4) === '.tmp' ||
                                    strpos($path_lower, 'cron/lock') !== false ||
                                    strpos($path_lower, '.git/') !== false ||
                                    basename($path_lower) === '.ds_store'
                                ) {
                                    continue;
                                }

                                $dest_target = $extract_path . '/' . $relative_path;

                                if (substr($entry_name, -1) === '/') {
                                    if (!is_dir($dest_target)) {
                                        if (!@mkdir($dest_target, 0755, true)) {
                                            $failed_files[] = $relative_path;
                                        }
                                    }
                                    continue;
                                }

                                $parent_dir = dirname($dest_target);
                                if (!is_dir($parent_dir)) {
                                    @mkdir($parent_dir, 0755, true);
                                }

                                $fp_in = $zip->getStream($stat['name']);
                                if ($fp_in) {
                                    $fp_out = @fopen($dest_target, 'wb');
                                    if ($fp_out) {
                                        stream_copy_to_stream($fp_in, $fp_out);
                                        fclose($fp_out);
                                        $extracted_count++;
                                    } else {
                                        $failed_files[] = $relative_path;
                                    }
                                    fclose($fp_in);
                                } else {
                                    $failed_files[] = $relative_path;
                                }
                            }

                            $zip->close();
                            @unlink($progress_file);

                            if (empty($failed_files) && $extracted_count > 0) {
                                try {
                                    $schema_file = $extract_path . '/includes/schema.php';
                                    if (file_exists($schema_file)) {
                                        require_once $schema_file;
                                        if (function_exists('initializeSchema')) {
                                            initializeSchema(true);
                                        }
                                        $success = "System updated successfully! " . $extracted_count . " files were processed, and the database schema was automatically updated/sync'd.";
                                    } else {
                                        $success = "System updated successfully! " . $extracted_count . " files were processed. (Schema file not found)";
                                    }
                                } catch (Exception $e) {
                                    $success = "System updated successfully! " . $extracted_count . " files were processed, but database auto-update encountered an error: " . $e->getMessage();
                                }
                            } else {
                                if (!empty($failed_files)) {
                                    $error = "Failed to extract update files. Could not write: " . implode(', ', array_slice($failed_files, 0, 4)) . (count($failed_files) > 4 ? " and " . (count($failed_files) - 4) . " more files." : ".") . " Check folder write permissions on your server.";
                                } else {
                                    $error = "No files were extracted from the update archive.";
                                }
                            }
                        } else {
                            $error = "Failed to open ZIP file.";
                        }
                    }
                } else {
                    $error = "Please upload a valid .zip file.";
                }
            } else {
                $error = "Please select an update ZIP file to upload.";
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
            'settings'         => $settings,
            'fm_authenticated' => $fm_authenticated,
            'success'          => $success ?? session()->getFlashdata('success'),
            'error'            => $error ?? session()->getFlashdata('error'),
        ];

        return view('admin/system_update/index', $data);
    }
}

