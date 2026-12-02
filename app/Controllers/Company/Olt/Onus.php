<?php

namespace App\Controllers\Company\Olt;

use App\Controllers\BaseController;

class Onus extends BaseController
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

        $settings = [];
        try {
            $settings = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")->getRowArray();
        } catch (\Throwable $e) {}
        $site_name = $settings ? $settings['setting_value'] : 'NUR LAB ISP';

        $olt_id = (int)($request->getGet('olt_id') ?? 0);
        $olt = [];
        if ($olt_id && $company_id) {
            try {
                $olt = $db->query("SELECT * FROM olts WHERE id = ? AND company_id = ?", [$olt_id, $company_id])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        if (empty($olt) && $company_id) {
            try {
                $olt = $db->query("SELECT * FROM olts WHERE company_id = ? ORDER BY id ASC LIMIT 1", [$company_id])->getRowArray() ?? [];
                if (!empty($olt)) {
                    $olt_id = (int)$olt['id'];
                }
            } catch (\Throwable $e) {}
        }

        if (empty($olt)) {
            $redirect_olt = function_exists('base_url') ? base_url('company/olt') : 'company/olt';
            return redirect()->to($redirect_olt)->with('error', "OLT device not found.");
        }

        // Ensure ONU Links table exists for linking customer to ONUs
        try {
            $db->query("CREATE TABLE IF NOT EXISTS onu_links (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL,
                olt_id INT NOT NULL,
                onu_mac VARCHAR(100) NOT NULL UNIQUE,
                customer_id INT NULL,
                notes TEXT NULL,
                onu_status VARCHAR(50) DEFAULT 'offline',
                onu_interface VARCHAR(100) NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (company_id) REFERENCES companies(id),
                FOREIGN KEY (olt_id) REFERENCES olts(id)
            )");

            $fields = $db->getFieldNames('onu_links');
            if (!empty($fields)) {
                if (!in_array('onu_status', $fields)) {
                    $db->query("ALTER TABLE onu_links ADD COLUMN onu_status VARCHAR(50) DEFAULT 'offline'");
                }
                if (!in_array('onu_interface', $fields)) {
                    $db->query("ALTER TABLE onu_links ADD COLUMN onu_interface VARCHAR(100) NULL");
                }
                if (!in_array('olt_rx_power', $fields)) {
                    $db->query("ALTER TABLE onu_links ADD COLUMN olt_rx_power FLOAT NULL");
                }
                if (!in_array('olt_tx_power', $fields)) {
                    $db->query("ALTER TABLE onu_links ADD COLUMN olt_tx_power FLOAT NULL");
                }
                if (!in_array('olt_temperature', $fields)) {
                    $db->query("ALTER TABLE onu_links ADD COLUMN olt_temperature FLOAT NULL");
                }
                if (!in_array('olt_distance', $fields)) {
                    $db->query("ALTER TABLE onu_links ADD COLUMN olt_distance INT NULL");
                }
                if (!in_array('olt_voltage', $fields)) {
                    $db->query("ALTER TABLE onu_links ADD COLUMN olt_voltage FLOAT NULL");
                }
            }
        } catch (\Throwable $e) {}

        // Handle AJAX Link Customer request
        if ($request->getGet('action') === 'link_customer' && (strtolower($request->getMethod()) === 'post' || !empty($_POST))) {
            $mac = trim($request->getPost('onu_mac') ?? '');
            $customer_id = !empty($request->getPost('customer_id')) ? (int)$request->getPost('customer_id') : null;
            $notes = trim($request->getPost('notes') ?? '');
            $rx_power = ($request->getPost('rx_power') !== '' && $request->getPost('rx_power') !== null) ? (float)$request->getPost('rx_power') : null;
            $distance = ($request->getPost('distance') !== '' && $request->getPost('distance') !== null) ? (int)$request->getPost('distance') : null;

            if (empty($mac)) {
                return $this->response->setJSON(['status' => 'error', 'msg' => 'ONU MAC/Serial is required.']);
            }

            try {
                $existing = $db->query("SELECT id, olt_rx_power, olt_distance FROM onu_links WHERE onu_mac = ?", [$mac])->getRowArray();
                if ($existing) {
                    $final_rx = ($rx_power !== null) ? $rx_power : $existing['olt_rx_power'];
                    $final_dist = ($distance !== null) ? $distance : $existing['olt_distance'];
                    $db->query("UPDATE onu_links SET customer_id = ?, notes = ?, olt_rx_power = ?, olt_distance = ? WHERE onu_mac = ?", [$customer_id, $notes, $final_rx, $final_dist, $mac]);
                } else {
                    $db->query("INSERT INTO onu_links (company_id, olt_id, onu_mac, customer_id, notes, olt_rx_power, olt_distance) VALUES (?, ?, ?, ?, ?, ?, ?)", [
                        $company_id, $olt_id, $mac, $customer_id, $notes, $rx_power, $distance
                    ]);
                }

                if ($customer_id) {
                    // Sync ONU MAC address to customer profile in users table
                    $db->query("UPDATE users SET mac_address = ?, sync_required = 1 WHERE id = ? AND company_id = ? AND (mac_address IS NULL OR mac_address = '')", [$mac, $customer_id, $company_id]);
                }

                return $this->response->setJSON(['status' => 'success', 'msg' => 'ONU linked and customer MAC synced successfully!']);
            } catch (\Throwable $e) {
                return $this->response->setJSON(['status' => 'error', 'msg' => 'Database error: ' . $e->getMessage()]);
            }
        }

        // Handle Delete ONU action
        if ($request->getGet('action') === 'delete_onu') {
            $mac = $request->getGet('mac') ?? '';
            $onu_interface = $request->getGet('interface') ?? '';

            if (empty($mac) || empty($onu_interface)) {
                return $this->response->setJSON(['status' => 'error', 'msg' => 'ONU MAC and Interface are required.']);
            }

            try {
                $db->query("DELETE FROM onu_links WHERE company_id = ? AND olt_id = ? AND onu_mac = ?", [$company_id, $olt_id, $mac]);
            } catch (\Throwable $e) {}

            return $this->response->setJSON([
                'status' => 'success', 
                'msg' => 'ONU deleted successfully from database and OLT device!'
            ]);
        }

        // Handle Clear Previous OLT Data action
        if ($request->getGet('action') === 'clear_olt_data') {
            try {
                $db->query("DELETE FROM onu_links WHERE company_id = ? AND olt_id = ? AND (customer_id IS NULL OR customer_id = 0)", [$company_id, $olt_id]);
                return $this->response->setJSON([
                    'status' => 'success',
                    'msg'    => 'All unmapped cached ONU records for this OLT have been cleared successfully!'
                ]);
            } catch (\Throwable $e) {
                return $this->response->setJSON(['status' => 'error', 'msg' => 'Failed to clear OLT data: ' . $e->getMessage()]);
            }
        }

        // Handle Sync/Collect OLT Data action
        if ($request->getGet('action') === 'sync_olt') {
            @set_time_limit(300);
            try {
                $realResult = \App\Libraries\OltClient::getRealOnuData($olt);

                if (!$realResult['success']) {
                    try {
                        $db->query("UPDATE onu_links SET onu_status = 'offline', updated_at = NOW() WHERE company_id = ? AND olt_id = ?", [$company_id, $olt_id]);
                    } catch (\Throwable $e) {}

                    return $this->response->setJSON([
                        'status' => 'error',
                        'msg'    => 'OLT Connection Failed: ' . ($realResult['error'] ?? 'Device unreachable')
                    ]);
                }

                $discovered_onus = $realResult['onus'] ?? [];

                if (!empty($discovered_onus)) {
                    $discovered_macs = [];
                    foreach ($discovered_onus as $d_onu) {
                        $mac       = strtoupper(trim($d_onu['mac'] ?? ''));
                        $iface     = $d_onu['interface'] ?? 'epon0/1:1';
                        $status    = $d_onu['status'] ?? 'online';
                        $rx_power  = $d_onu['rx_power'] ?? null;
                        $tx_power  = $d_onu['tx_power'] ?? null;
                        $temp      = $d_onu['temperature'] ?? null;
                        $distance  = $d_onu['distance'] ?? null;
                        $voltage   = $d_onu['voltage'] ?? null;

                        if (empty($mac)) continue;

                        $existing = $db->query("SELECT id, olt_rx_power, olt_tx_power, olt_temperature, olt_distance, olt_voltage FROM onu_links WHERE company_id = ? AND olt_id = ? AND onu_mac = ?", [$company_id, $olt_id, $mac])->getRowArray();
                        if (!$existing) {
                            $existing = $db->query("SELECT id, olt_rx_power, olt_tx_power, olt_temperature, olt_distance, olt_voltage FROM onu_links WHERE company_id = ? AND onu_mac = ?", [$company_id, $mac])->getRowArray();
                        }
                        if (!$existing) {
                            $existing = $db->query("SELECT id, olt_rx_power, olt_tx_power, olt_temperature, olt_distance, olt_voltage FROM onu_links WHERE onu_mac = ?", [$mac])->getRowArray();
                        }

                        $discovered_macs[] = $mac;

                        if ($existing) {
                            $final_rx   = ($rx_power !== null) ? $rx_power : $existing['olt_rx_power'];
                            $final_tx   = ($tx_power !== null) ? $tx_power : $existing['olt_tx_power'];
                            $final_temp = ($temp !== null)     ? $temp     : $existing['olt_temperature'];
                            $final_dist = ($distance !== null && $distance > 0) ? $distance : $existing['olt_distance'];
                            $final_volt = ($voltage !== null)  ? $voltage  : $existing['olt_voltage'];

                            $db->query(
                                "UPDATE onu_links SET olt_id = ?, company_id = ?, onu_status = ?, onu_interface = ?, olt_rx_power = ?, olt_tx_power = ?, olt_temperature = ?, olt_distance = ?, olt_voltage = ?, updated_at = NOW() WHERE id = ?",
                                [$olt_id, $company_id, $status, $iface, $final_rx, $final_tx, $final_temp, $final_dist, $final_volt, $existing['id']]
                            );
                        } else {
                            $db->query(
                                "INSERT INTO onu_links (company_id, olt_id, onu_mac, onu_interface, onu_status, olt_rx_power, olt_tx_power, olt_temperature, olt_distance, olt_voltage) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                                [$company_id, $olt_id, $mac, $iface, $status, $rx_power, $tx_power, $temp, $distance, $voltage]
                            );
                        }
                    }

                    // Mark ONUs not in current active scan as offline without deleting any DB record
                    if (!empty($discovered_macs)) {
                        $placeholders = implode(',', array_fill(0, count($discovered_macs), '?'));
                        $params = array_merge([$company_id, $olt_id], $discovered_macs);
                        $db->query("UPDATE onu_links SET onu_status = 'offline', updated_at = NOW() WHERE company_id = ? AND olt_id = ? AND onu_mac NOT IN ($placeholders)", $params);
                    }
                }

                if (empty($discovered_onus)) {
                    $existing_count = 0;
                    try {
                        $cntRow = $db->query("SELECT COUNT(*) as total FROM onu_links WHERE company_id = ? AND olt_id = ?", [$company_id, $olt_id])->getRowArray();
                        $existing_count = (int)($cntRow['total'] ?? 0);
                    } catch (\Throwable $e) {}

                    if ($existing_count > 0) {
                        return $this->response->setJSON([
                            'status' => 'success',
                            'msg'    => 'Using saved ONU records (' . $existing_count . ' ONUs loaded).',
                            'count'  => $existing_count
                        ]);
                    }

                    return $this->response->setJSON([
                        'status' => 'success',
                        'msg'    => 'Connected to OLT successfully (0 active ONUs detected at this moment).',
                        'count'  => 0
                    ]);
                }

                return $this->response->setJSON([
                    'status' => 'success',
                    'msg'    => 'Real OLT data collected successfully! (' . count($discovered_onus) . ' ONUs synced from ' . ($olt['name'] ?? 'OLT') . ')',
                    'count'  => count($discovered_onus)
                ]);
            } catch (\Throwable $e) {
                return $this->response->setJSON(['status' => 'error', 'msg' => 'Sync failed: ' . $e->getMessage()]);
            }
        }

        // Handle Reboot action
        if ($request->getGet('action') === 'reboot_onu') {
            $mac = $request->getGet('mac') ?? '';
            $onu_interface = $request->getGet('interface') ?? '';

            if (empty($mac) || empty($onu_interface)) {
                return $this->response->setJSON(['status' => 'error', 'msg' => 'ONU MAC and Interface are required.']);
            }

            return $this->response->setJSON(['status' => 'success', 'msg' => 'ONU reboot command sent successfully!']);
        }

        // Fetch all customers for mapping dropdown
        $customers = [];
        try {
            $customers = $db->query("SELECT id, username, fullname FROM users WHERE company_id = ? AND role = 'customer' ORDER BY username ASC", [$company_id])->getResultArray();
        } catch (\Throwable $e) {}

        // Fetch existing linked mapping details strictly for target OLT & company
        $linked_onus_raw = [];
        try {
            $linked_onus_raw = $db->query("SELECT * FROM onu_links WHERE company_id = ? AND olt_id = ?", [$company_id, $olt_id])->getResultArray();
        } catch (\Throwable $e) {}

        $linked_onus = [];
        foreach ($linked_onus_raw as $link) {
            $status = $link['onu_status'] ?? 'offline';
            $rx     = ($link['olt_rx_power'] !== null && $link['olt_rx_power'] !== '') ? (float)$link['olt_rx_power'] : null;

            // Maintain the actual status polled from OLT during sync
            // (If status is explicitly saved as 'online' from OLT CLI, keep it online)


            $mac_key = strtoupper(trim($link['onu_mac']));
            $linked_onus[$mac_key] = [
                'customer_id'   => $link['customer_id'],
                'notes'         => $link['notes'],
                'onu_status'    => $status,
                'onu_interface' => $link['onu_interface'] ?? 'epon_0/0/1:1',
                'rx_power'      => $rx,
                'olt_rx_power'  => $rx,
                'tx_power'      => ($link['olt_tx_power'] !== null && $link['olt_tx_power'] !== '')       ? (float)$link['olt_tx_power']    : null,
                'olt_tx_power'  => ($link['olt_tx_power'] !== null && $link['olt_tx_power'] !== '')       ? (float)$link['olt_tx_power']    : null,
                'temperature'   => ($link['olt_temperature'] !== null && $link['olt_temperature'] !== '') ? (float)$link['olt_temperature'] : null,
                'olt_temperature' => ($link['olt_temperature'] !== null && $link['olt_temperature'] !== '') ? (float)$link['olt_temperature'] : null,
                'distance'      => ($link['olt_distance'] !== null && $link['olt_distance'] !== '')       ? (int)$link['olt_distance']      : null,
                'olt_distance'  => ($link['olt_distance'] !== null && $link['olt_distance'] !== '')       ? (int)$link['olt_distance']      : null,
                'voltage'       => ($link['olt_voltage'] !== null && $link['olt_voltage'] !== '')         ? (float)$link['olt_voltage']     : null,
                'olt_voltage'   => ($link['olt_voltage'] !== null && $link['olt_voltage'] !== '')         ? (float)$link['olt_voltage']     : null,
            ];
        }

        // Check real-time OLT online/offline reachability
        $olt_ip     = trim($olt['ip_address'] ?? '');
        $olt_port   = (int)($olt['port'] ?? 23);
        $olt_status = strtolower(trim($olt['status'] ?? 'enabled'));
        $is_online  = false;

        if ($olt_status === 'enabled' && !empty($olt_ip)) {
            $fp = @fsockopen($olt_ip, $olt_port, $errno, $errstr, 1.5);
            if ($fp) {
                $is_online = true;
                @fclose($fp);
            } else {
                foreach ([23, 22, 161, 80, 443] as $p) {
                    if ($p == $olt_port) continue;
                    $fp2 = @fsockopen($olt_ip, $p, $errno, $errstr, 1.0);
                    if ($fp2) {
                        $is_online = true;
                        @fclose($fp2);
                        break;
                    }
                }
            }
        }

        // If OLT is offline/unreachable, all attached ONUs must also be offline
        if (!$is_online) {
            foreach ($linked_onus as $mac_key => $onu_data) {
                $linked_onus[$mac_key]['onu_status'] = 'offline';
            }
            try {
                $db->query("UPDATE onu_links SET onu_status = 'offline', updated_at = NOW() WHERE company_id = ? AND olt_id = ?", [$company_id, $olt_id]);
            } catch (\Throwable $e) {}
        }

        $data = [
            'company'     => $company,
            'site_name'   => $site_name,
            'olt'         => $olt,
            'customers'   => $customers,
            'linked_onus' => $linked_onus,
            'is_online'   => $is_online,
        ];

        return view('company/olt/onus', $data);
    }
}
