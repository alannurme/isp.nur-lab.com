<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Olt extends BaseController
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

        // Connection test AJAX handler
        if ($request->getGet('test_connection') !== null) {
            $olt_id = (int)$request->getGet('test_connection');
            $olt = $db->query("SELECT * FROM olts WHERE id = ? AND company_id = ?", [$olt_id, $company_id])->getRowArray();
            if ($olt) {
                $res = $this->testOltConnection($olt['ip_address'], $olt['port'], $olt['protocol'] ?? 'telnet', $olt['snmp_community'] ?? 'public');
                return $this->response->setJSON($res);
            }
            return $this->response->setJSON(['status' => 'error', 'msg' => 'OLT not found']);
        }

        $error = null;
        $success = null;
        $redirect_olt = function_exists('base_url') ? base_url('company/olt') : 'company/olt';

        // POST Handler (Add/Edit OLT)
        if (strtolower($request->getMethod()) === 'post' || !empty($_POST)) {
            $name           = trim($request->getPost('name') ?? '');
            $ip             = trim($request->getPost('ip_address') ?? '');
            $protocol       = trim($request->getPost('protocol') ?? 'telnet');
            $port           = (int)($request->getPost('port') ?? 23);
            $username       = trim($request->getPost('username') ?? '');
            $password       = trim($request->getPost('password') ?? '');
            $snmp_community = trim($request->getPost('snmp_community') ?? 'public');
            $brand          = trim($request->getPost('olt_brand') ?? 'generic');
            $status         = trim($request->getPost('status') ?? 'enabled');
            $branch_id      = !empty($request->getPost('branch_id')) ? (int)$request->getPost('branch_id') : null;
            $id             = $request->getPost('id');

            if (empty($name) || empty($ip)) {
                $error = "OLT Name and IP Address are required.";
            } else {
                if (!empty($id)) {
                    // Edit Mode
                    try {
                        $db->query(
                            "UPDATE olts SET name=?, ip_address=?, protocol=?, port=?, username=?, password=?, snmp_community=?, olt_brand=?, status=?, branch_id=? WHERE id=? AND company_id=?",
                            [$name, $ip, $protocol, $port, $username, $password, $snmp_community, $brand, $status, $branch_id, (int)$id, $company_id]
                        );
                        return redirect()->to($redirect_olt)->with('msg', "OLT updated successfully!");
                    } catch (\Throwable $e) {
                        $error = "Error updating OLT: " . $e->getMessage();
                    }
                } else {
                    // Add Mode
                    try {
                        $db->query(
                            "INSERT INTO olts (company_id, name, ip_address, protocol, port, username, password, snmp_community, olt_brand, status, branch_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                            [$company_id, $name, $ip, $protocol, $port, $username, $password, $snmp_community, $brand, $status, $branch_id]
                        );
                        return redirect()->to($redirect_olt)->with('msg', "OLT added successfully!");
                    } catch (\Throwable $e) {
                        $error = "Error adding OLT: " . $e->getMessage();
                    }
                }
            }
        }

        // Delete Handler
        if ($request->getGet('action') === 'delete' && $request->getGet('id') !== null) {
            $del_id = (int)$request->getGet('id');
            try {
                $db->query("DELETE FROM onu_links WHERE olt_id = ?", [$del_id]);
                $db->query("DELETE FROM olts WHERE id = ? AND company_id = ?", [$del_id, $company_id]);
                return redirect()->to($redirect_olt)->with('msg', "OLT deleted successfully.");
            } catch (\Throwable $e) {
                $error = "Error deleting OLT: " . $e->getMessage();
            }
        }

        // Fetch OLTs with ONU counts
        $selected_branch_id = $session->get('selected_branch_id');
        $branch_sql = $selected_branch_id ? " AND (o.branch_id = " . (int)$selected_branch_id . " OR o.branch_id IS NULL)" : "";
        $olts = [];
        try {
            $olts = $db->query("
                SELECT o.*, b.name as branch_name, b.code as branch_code, 
                       COUNT(l.id) as total_onus,
                       SUM(CASE WHEN l.onu_status = 'online' THEN 1 ELSE 0 END) as online_onus
                FROM olts o
                LEFT JOIN branches b ON b.id = o.branch_id
                LEFT JOIN onu_links l ON l.olt_id = o.id
                WHERE o.company_id = ? {$branch_sql}
                GROUP BY o.id
                ORDER BY o.id DESC
            ", [$company_id])->getResultArray();
        } catch (\Throwable $e) {}

        $branches = [];
        try {
            $branches = $db->query("SELECT id, name, code FROM branches WHERE company_id = ? AND status = 'active' ORDER BY name ASC", [$company_id])->getResultArray() ?? [];
        } catch (\Throwable $e) {}

        $total_olts = count($olts);
        $total_onus = 0;
        $online_onus = 0;
        foreach ($olts as $o) {
            $total_onus += (int)($o['total_onus'] ?? 0);
            $online_onus += (int)($o['online_onus'] ?? 0);
        }

        $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
        $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);

        $data = [
            'company'       => $company,
            'site_name'     => $site_name,
            'olts'          => $olts,
            'branches'      => $branches,
            'total_olts'    => $total_olts,
            'total_onus'    => $total_onus,
            'online_onus'   => $online_onus,
            'is_light_mode' => $is_light_mode,
            'success'       => session()->getFlashdata('msg'),
            'error'         => $error ?? session()->getFlashdata('error'),
        ];

        return view('company/olt/index', $data);
    }

    private function testOltConnection($ip, $port, $protocol = 'telnet', $community = 'public', $timeout = 2.5)
    {
        $port = (int)$port;
        if ($port <= 0) {
            $port = (strtolower($protocol) === 'snmp') ? 161 : ((strtolower($protocol) === 'ssh') ? 22 : 23);
        }

        if (strtolower($protocol) === 'snmp' || $port === 161) {
            $socket = @fsockopen("udp://" . $ip, $port, $errno, $errstr, $timeout);
            if ($socket) {
                $comm_len = strlen($community);
                $varbind = hex2bin("300c06082b060102010101000500");
                $varbind_list = hex2bin("300e") . $varbind;
                $pdu = hex2bin("a01c02041a2b3c4d020100020100") . $varbind_list;
                $msg_payload = hex2bin("02010104") . chr($comm_len) . $community . $pdu;
                $packet = chr(0x30) . chr(strlen($msg_payload)) . $msg_payload;

                @fwrite($socket, $packet);
                @stream_set_timeout($socket, $timeout);
                $response = @fread($socket, 1024);
                @fclose($socket);

                if ($response) {
                    return ['status' => 'online', 'msg' => 'SNMP Connection successful. Response received.'];
                }
            }
        }

        // Try primary configured port
        $fp = @fsockopen($ip, $port, $errno, $errstr, $timeout);
        if ($fp) {
            @fclose($fp);
            return ['status' => 'online', 'msg' => "Port $port is open. Connection successful."];
        }

        // Try common fallback ports (23, 22, 80, 8080, 2323)
        $fallback_ports = [23, 22, 80, 8080, 2323];
        foreach ($fallback_ports as $fp_port) {
            if ($fp_port === $port) continue;
            $fp_test = @fsockopen($ip, $fp_port, $eNo, $eStr, 1.5);
            if ($fp_test) {
                @fclose($fp_test);
                return ['status' => 'online', 'msg' => "OLT reachable on fallback port $fp_port."];
            }
        }

        return ['status' => 'offline', 'msg' => "Connection failed: $errstr ($errno) on port $port"];
    }
}
