<?php

namespace App\Controllers\Company\Hotspot;

use App\Controllers\BaseController;
use ZipArchive;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;

class DownloadTemplate extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $is_super_admin_viewing = $session->get('admin_logged_in') && $request->getGet('super_admin_view_company_id') !== null;

        if (!$is_super_admin_viewing) {
            $company_id = $session->get('company_id');
            if (!$company_id || ($session->get('role') !== 'company_admin' && $session->get('role') !== 'manager')) {
                return redirect()->to('/login');
            }
        } else {
            $company_id = (int)$request->getGet('super_admin_view_company_id');
        }

        $company = [];
        if ($company_id) {
            try {
                $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        $settings = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")->getRowArray();
        $site_name = $settings ? $settings['setting_value'] : 'NUR LAB ISP';

        $candidate_paths = [
            realpath(ROOTPATH . 'Axoma/hotspot'),
            realpath(ROOTPATH . 'public/Axoma/hotspot'),
            realpath(ROOTPATH . 'backup/Axoma/hotspot'),
        ];

        $source_dir = false;
        foreach ($candidate_paths as $path) {
            if ($path && is_dir($path)) {
                $source_dir = $path;
                break;
            }
        }

        // --- ZIP DOWNLOAD LOGIC ---
        if ($request->getGet('action') === 'download') {
            if (!class_exists('ZipArchive')) {
                die("Error: PHP 'zip' extension is not enabled on this server. Please enable it in php.ini.");
            }

            if (!$source_dir || !is_dir($source_dir)) {
                die("Error: Hotspot template directory not found.");
            }

            $selected_branch_id = $session->get('selected_branch_id');
            $branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";

            $selected_ids = $request->getGet('selected_packages') ?? [];
            if (!empty($selected_ids) && is_array($selected_ids)) {
                $sanitized_ids = array_map('intval', $selected_ids);
                $placeholders = implode(',', array_fill(0, count($sanitized_ids), '?'));
                $sql = "SELECT * FROM voucher_profiles WHERE company_id = ? AND type IN ('hotspot', 'pppoe') AND id IN ($placeholders) {$branch_sql} ORDER BY price ASC";
                $params = array_merge([$company_id], $sanitized_ids);
                $profiles = $db->query($sql, $params)->getResultArray();
            } else {
                $profiles = $db->query(
                    "SELECT * FROM voucher_profiles WHERE company_id = ? AND type IN ('hotspot', 'pppoe') {$branch_sql} ORDER BY price ASC",
                    [$company_id]
                )->getResultArray();
            }

            $packages_html = "";
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $base_url = $protocol . '://' . $_SERVER['HTTP_HOST'];
            $buy_url = $base_url . '/customer/buy_voucher.php';

            if (empty($profiles)) {
                $packages_html .= '
                  <div class="col-md-6 col-lg-4 m-15px-tb">
                    <div class="price-table-01">
                      <div class="price-header">
                        <h4 class="price-title font-alt dark-color">No Package</h4>
                        <p>No active hotspot plans</p>
                        <div class="price-value theme-color"><span>BDT</span>0.00</div>
                      </div>
                      <div class="price-body">
                        <ul>
                          <li>Please contact administrator</li>
                        </ul>
                      </div>
                    </div>
                  </div>';
            } else {
                foreach ($profiles as $index => $p) {
                    $isActive = ($index % 2 === 1);
                    $cardClass = $isActive ? "price-table-01 theme-bg active" : "price-table-01";
                    $titleClass = $isActive ? "price-title font-alt white-color" : "price-title font-alt dark-color";
                    $pClass = $isActive ? "white-color-light" : "";
                    $priceContainerClass = $isActive ? "price-value white-color" : "price-value theme-color";
                    $bdtSpan = $isActive ? "<span>BDT&nbsp;</span>" : "<span>BDT</span>";
                    $ulClass = $isActive ? 'class="white-color-light"' : '';
                    $btnClass = $isActive ? "btn btn-t-white" : "btn btn-theme";

                    $validityText = htmlspecialchars($p['validity']);
                    $validityUpper = strtoupper($validityText);
                    $speed_raw = !empty($p['base_speed']) ? htmlspecialchars($p['base_speed']) : 'Best Effort';
                    $speed = is_numeric($speed_raw) ? $speed_raw . ' Mbps' : $speed_raw;
                    $limit = (!empty($p['fup_limit']) && $p['fup_limit'] > 0) ? htmlspecialchars($p['fup_limit']) . ' GB Data' : 'Unlimited data';
                    $typeText = (strtolower($p['type']) === 'pppoe') ? 'PPPoE' : 'Hotspot';
                    $name = htmlspecialchars($p['name']);
                    $price = number_format($p['price'], 0);

                    $packages_html .= '
                      <div class="col-md-6 col-lg-4 m-15px-tb">
                        <div class="' . $cardClass . '">
                          <div class="price-header">
                            <h4 class="' . $titleClass . '">' . $name . '</h4>
                            <p class="' . $pClass . '">' . $validityText . ' Package</p>
                            <div class="' . $priceContainerClass . '">' . $bdtSpan . $price . '<span class="mo">/' . $validityUpper . '</span></div>
                          </div>
                          <div class="price-body">
                            <ul ' . $ulClass . '>
                              <li>Speed: ' . $speed . '</li>
                              <li>Data: ' . $limit . '</li>
                              <li>Type: ' . $typeText . '</li>
                            </ul>
                          </div>
                          <div class="price-footer">
                            <a href="' . $buy_url . '" class="' . $btnClass . '">BUY</a>
                          </div>
                        </div>
                      </div>';
                }
            }

            $temp_zip = tempnam(sys_get_temp_dir(), 'hotspot_') . '.zip';

            $zip = new ZipArchive();
            if ($zip->open($temp_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
                die("Error: Could not create temporary ZIP archive.");
            }

            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($source_dir),
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($files as $name => $file) {
                if (!$file->isDir()) {
                    $filePath = $file->getRealPath();
                    $relativePath = 'hotspot/' . substr($filePath, strlen($source_dir) + 1);
                    $relativePath = str_replace('\\', '/', $relativePath);

                    if ($relativePath === 'hotspot/static/img/logo.png') {
                        $company_logo_file = '';
                        if (!empty($company['logo'])) {
                            $company_logo_file = realpath(ROOTPATH . $company['logo']);
                        }

                        if (empty($company_logo_file) || !file_exists($company_logo_file)) {
                            $global_logo = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'logo_path'")->getRowArray();
                            if ($global_logo && !empty($global_logo['setting_value'])) {
                                $company_logo_file = realpath(ROOTPATH . $global_logo['setting_value']);
                            }
                        }

                        if ($company_logo_file && file_exists($company_logo_file)) {
                            $zip->addFile($company_logo_file, $relativePath);
                        } else {
                            $zip->addFile($filePath, $relativePath);
                        }
                    } else {
                        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                        if (in_array($ext, ['html', 'css', 'js', 'txt'])) {
                            $content = file_get_contents($filePath);

                            if (!empty($company['company_name'])) {
                                $content = str_replace('NUR-LAB', htmlspecialchars($company['company_name']), $content);
                            }

                            if (!empty($company['address'])) {
                                $content = str_replace('Gossai Jowair,Tangail-1900', htmlspecialchars($company['address']), $content);
                            }

                            if (!empty($company['phone'])) {
                                $content = str_replace('+8801621-520890', htmlspecialchars($company['phone']), $content);
                            }

                            if (!empty($company['email'])) {
                                $content = str_replace('admin@nur-lab.com', htmlspecialchars($company['email']), $content);
                            }

                            if (strpos($content, '<!-- VOUCHER_PACKAGES_START -->') !== false && strpos($content, '<!-- VOUCHER_PACKAGES_END -->') !== false) {
                                $pattern = '/<!-- VOUCHER_PACKAGES_START -->.*?<!-- VOUCHER_PACKAGES_END -->/s';
                                $replacement = "<!-- VOUCHER_PACKAGES_START -->" . $packages_html . "\n              <!-- VOUCHER_PACKAGES_END -->";
                                $content = preg_replace($pattern, $replacement, $content);
                            }

                            $zip->addFromString($relativePath, $content);
                        } else {
                            $zip->addFile($filePath, $relativePath);
                        }
                    }
                }
            }

            $zip->close();

            if (file_exists($temp_zip)) {
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="hotspot_template.zip"');
                header('Content-Length: ' . filesize($temp_zip));
                header('Pragma: no-cache');
                header('Expires: 0');

                if (ob_get_level()) {
                    ob_end_clean();
                }

                readfile($temp_zip);
                unlink($temp_zip);
                exit;
            } else {
                die("Error: ZIP file generation failed.");
            }
        }

        // --- FILE LISTING LOGIC ---
        $file_list = [];
        $total_size = 0;
        $total_files = 0;
        $load_error = "";

        if ($source_dir && is_dir($source_dir)) {
            try {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($source_dir),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );

                foreach ($iterator as $file) {
                    if (!$file->isDir()) {
                        $filePath = $file->getRealPath();
                        $relativePath = 'hotspot/' . substr($filePath, strlen($source_dir) + 1);
                        $relativePath = str_replace('\\', '/', $relativePath);

                        $size = $file->getSize();
                        $total_size += $size;
                        $total_files++;

                        $file_list[] = [
                            'name'     => $relativePath,
                            'size'     => $size,
                            'modified' => $file->getMTime(),
                            'type'     => strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) ?: 'file'
                        ];
                    }
                }

                usort($file_list, function($a, $b) {
                    return strcmp($a['name'], $b['name']);
                });
            } catch (\Throwable $e) {
                $load_error = "Error scanning directory: " . $e->getMessage();
            }
        } else {
            $load_error = "Template source directory does not exist or is inaccessible.";
        }

        $selected_branch_id = $session->get('selected_branch_id');
        $branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";
        $all_profiles = [];
        try {
            $all_profiles = $db->query(
                "SELECT * FROM voucher_profiles WHERE company_id = ? AND type IN ('hotspot', 'pppoe') {$branch_sql} ORDER BY price ASC",
                [$company_id]
            )->getResultArray();
        } catch (\Throwable $e) {}

        $data = [
            'company'      => $company,
            'site_name'    => $site_name,
            'file_list'    => $file_list,
            'total_size'   => $total_size,
            'total_files'  => $total_files,
            'load_error'   => $load_error,
            'all_profiles' => $all_profiles,
        ];

        return view('company/hotspot/download_template', $data);
    }

    public function preview()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $page = $request->getGet('page') ?? 'login.html';
        $page = basename($page); // Security sanitize

        $candidate_paths = [
            realpath(ROOTPATH . 'Axoma/hotspot'),
            realpath(ROOTPATH . 'public/Axoma/hotspot'),
        ];

        $source_dir = false;
        foreach ($candidate_paths as $path) {
            if ($path && is_dir($path)) {
                $source_dir = $path;
                break;
            }
        }

        if (!$source_dir || !file_exists($source_dir . '/' . $page)) {
            return $this->response->setStatusCode(404)->setBody("Page not found: " . esc($page));
        }

        $content = file_get_contents($source_dir . '/' . $page);

        // Fetch selected packages and replace VOUCHER_PACKAGES if on login/status pages
        $company_id = $session->get('company_id') ?? 1;
        $selected_ids = $request->getGet('selected_packages') ?? [];

        if (!empty($selected_ids) && is_array($selected_ids)) {
            $sanitized_ids = array_map('intval', $selected_ids);
            $placeholders = implode(',', array_fill(0, count($sanitized_ids), '?'));
            $sql = "SELECT * FROM voucher_profiles WHERE company_id = ? AND type IN ('hotspot', 'pppoe') AND id IN ($placeholders) ORDER BY price ASC";
            $params = array_merge([$company_id], $sanitized_ids);
            $profiles = $db->query($sql, $params)->getResultArray();
        } else {
            $profiles = $db->query(
                "SELECT * FROM voucher_profiles WHERE company_id = ? AND type IN ('hotspot', 'pppoe') ORDER BY price ASC",
                [$company_id]
            )->getResultArray();
        }

        $packages_html = "";
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $base_url = $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $buy_url = $base_url . '/customer/buy_voucher.php';

        if (!empty($profiles)) {
            foreach ($profiles as $index => $p) {
                $isActive = ($index % 2 === 1);
                $activeClass = $isActive ? ' active' : '';
                $btnClass = $isActive ? 'btn-theme' : 'btn-theme-border';

                $packages_html .= '
                  <div class="col-md-6 col-lg-4 m-15px-tb">
                    <div class="price-table-01' . $activeClass . '">
                      <div class="price-header">
                        <h4 class="price-title font-alt dark-color">' . htmlspecialchars($p['name']) . '</h4>
                        <p>' . htmlspecialchars($p['validity'] ?? 'Unlimited') . '</p>
                        <div class="price-value theme-color"><span>BDT</span>' . number_format($p['price'], 2) . '</div>
                      </div>
                      <div class="price-body">
                        <ul>
                          <li>Speed: ' . htmlspecialchars($p['speed_limit'] ?? 'Best Effort') . '</li>
                          <li>Validity: ' . htmlspecialchars($p['validity'] ?? 'N/A') . '</li>
                        </ul>
                      </div>
                      <div class="price-footer">
                        <a href="' . $buy_url . '?profile_id=' . $p['id'] . '" target="_blank" class="btn ' . $btnClass . '">Buy Package</a>
                      </div>
                    </div>
                  </div>';
            }
        }

        $pattern = '/<!-- VOUCHER_PACKAGES_START -->.*?<!-- VOUCHER_PACKAGES_END -->/s';
        if (preg_match($pattern, $content)) {
            $replacement = "<!-- VOUCHER_PACKAGES_START -->" . $packages_html . "\n              <!-- VOUCHER_PACKAGES_END -->";
            $content = preg_replace($pattern, $replacement, $content);
        }

        // Adjust base relative static paths for preview display
        $preview_base = base_url('Axoma/hotspot') . '/';
        $content = str_replace('<head>', "<head>\n    <base href=\"" . $preview_base . "\">", $content);

        return $this->response->setBody($content);
    }

    public function editTemplate()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $company_id = $session->get('company_id') ?? 1;

        $company = [];
        if ($company_id) {
            try {
                $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        $data = [
            'company' => $company,
            'file'    => $request->getGet('file') ?? 'login.html'
        ];

        return view('company/hotspot/edit_template', $data);
    }
}
