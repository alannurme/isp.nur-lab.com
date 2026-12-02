<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Routers extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $is_super_admin_viewing = $session->get('admin_logged_in') && $request->getGet('super_admin_view_company_id') !== null;

        if (!$is_super_admin_viewing) {
            $company_id = $session->get('company_id');
            if (!$company_id || $session->get('role') !== 'company_admin') {
                return redirect()->to('/login');
            }
        } else {
            $company_id = (int)$request->getGet('super_admin_view_company_id');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $site_name = 'NUR LAB ISP';
        try {
            $site_row = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")->getRowArray();
            if ($site_row && !empty($site_row['setting_value'])) {
                $site_name = $site_row['setting_value'];
            }
        } catch (\Throwable $e) {}

        $action  = $request->getGet('action') ?? 'list';
        $edit_id = $request->getGet('edit') ?? null;
        $error   = null;
        $success = null;

        // Ensure branches table exists and columns are present
        try {
            $db->query("CREATE TABLE IF NOT EXISTS branches (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL,
                name VARCHAR(191) NOT NULL,
                code VARCHAR(50) DEFAULT NULL,
                phone VARCHAR(50) DEFAULT NULL,
                email VARCHAR(191) DEFAULT NULL,
                address TEXT DEFAULT NULL,
                status VARCHAR(50) DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            try { $db->query("ALTER TABLE users ADD COLUMN branch_id INT DEFAULT NULL"); } catch (\Throwable $e) {}
            try { $db->query("ALTER TABLE routers ADD COLUMN branch_id INT DEFAULT NULL"); } catch (\Throwable $e) {}
            try { $db->query("ALTER TABLE routers ADD COLUMN backup_endpoints LONGTEXT DEFAULT NULL"); } catch (\Throwable $e) {}
            try { $db->query("ALTER TABLE olts ADD COLUMN branch_id INT DEFAULT NULL"); } catch (\Throwable $e) {}
        } catch (\Throwable $e) {}

        // Auto-sync unlinked routers into 1:1 branches if any exist
        try {
            $unlinked = $db->query("SELECT * FROM routers WHERE company_id = ? AND (branch_id IS NULL OR branch_id = 0)", [$company_id])->getResultArray();
            foreach ($unlinked as $ur) {
                $existing_b = $db->query("SELECT id FROM branches WHERE company_id = ? AND (code = ? OR name = ?)", [$company_id, 'RTR-' . $ur['id'], $ur['name']])->getRowArray();
                if ($existing_b) {
                    $b_id = $existing_b['id'];
                } else {
                    $db->query("INSERT INTO branches (company_id, name, code, address, status) VALUES (?, ?, ?, ?, 'active')", [$company_id, $ur['name'], 'RTR-' . $ur['id'], "Router IP: " . ($ur['ip_address'] ?? '')]);
                    $b_id = $db->insertID();
                }
                $db->query("UPDATE routers SET branch_id = ? WHERE id = ?", [$b_id, $ur['id']]);
            }
        } catch (\Throwable $e) {}

        $connected_router_id = $session->get('router_id');
        $user_id             = $session->get('user_id');

        if (!$connected_router_id && $user_id) {
            $user_data = $db->query("SELECT last_router_id FROM users WHERE id = ?", [$user_id])->getRowArray();
            $router_to_connect = null;

            if (!empty($user_data['last_router_id'])) {
                $router_to_connect = $db->query("SELECT id, name FROM routers WHERE id = ? AND company_id = ? AND status = 'enabled'", [$user_data['last_router_id'], $company_id])->getRowArray();
            }

            if (!$router_to_connect) {
                $router_to_connect = $db->query("SELECT id, name FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$company_id])->getRowArray();
            }

            if ($router_to_connect) {
                $session->set('router_id', $router_to_connect['id']);
                $session->set('router_name', $router_to_connect['name']);
                $connected_router_id = $router_to_connect['id'];

                $db->query("UPDATE users SET last_router_id = ? WHERE id = ?", [$connected_router_id, $user_id]);
            }
        }

        if (strtolower($request->getMethod()) === 'post' || !empty($_POST)) {
            $name      = trim($request->getPost('name') ?? '');
            $ip        = trim($request->getPost('ip_address') ?? '');
            $user      = trim($request->getPost('username') ?? '');
            $pass      = $request->getPost('password') ?? '';
            $port      = (int)($request->getPost('port') ?? 8728);
            $status    = $request->getPost('status') ?? 'enabled';
            $branch_id = !empty($request->getPost('branch_id')) ? (int)$request->getPost('branch_id') : null;
            $id        = $request->getPost('id');

            $backup_ips = $request->getPost('backup_ip') ?? [];
            $backup_ports = $request->getPost('backup_port') ?? [];
            $backup_endpoints = [];
            if (is_array($backup_ips)) {
                foreach ($backup_ips as $idx => $b_ip) {
                    $b_ip = trim((string)$b_ip);
                    if ($b_ip === '') continue;
                    $b_port = isset($backup_ports[$idx]) ? (int)$backup_ports[$idx] : 8728;
                    if ($b_port <= 0 || $b_port > 65535) $b_port = 8728;
                    $backup_endpoints[] = ['ip' => $b_ip, 'port' => $b_port];
                }
            }
            $backup_endpoints_json = !empty($backup_endpoints) ? json_encode($backup_endpoints) : null;

            $branch_code    = trim($request->getPost('branch_code') ?? '');
            $branch_phone   = trim($request->getPost('branch_phone') ?? '');
            $branch_email   = trim($request->getPost('branch_email') ?? '');
            $branch_address = trim($request->getPost('branch_address') ?? '');

            $redirect_url = function_exists('base_url') ? base_url('company/routers') : 'company/routers';

            if ($id) {
                try {
                    $db->query("UPDATE routers SET name=?, ip_address=?, username=?, password=?, port=?, status=?, backup_endpoints=? WHERE id=? AND company_id=?", [$name, $ip, $user, $pass, $port, $status, $backup_endpoints_json, $id, $company_id]);
                    
                    // Clear offline cache for this IP upon update
                    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['router_offline_' . md5($ip)])) {
                        unset($_SESSION['router_offline_' . md5($ip)]);
                    }

                    // Sync corresponding Branch 1:1 with code, phone, email & address
                    $existing_b = $db->query("SELECT id FROM branches WHERE company_id = ? AND (code = ? OR name = ?)", [$company_id, 'RTR-' . $id, $name])->getRowArray();
                    $code_to_save = !empty($branch_code) ? $branch_code : ('RTR-' . $id);
                    $addr_to_save = !empty($branch_address) ? $branch_address : ("Router IP: " . $ip);

                    if ($existing_b) {
                        $branch_id = $existing_b['id'];
                        $db->query("UPDATE branches SET name = ?, code = ?, phone = ?, email = ?, address = ? WHERE id = ?", [$name, $code_to_save, $branch_phone, $branch_email, $addr_to_save, $branch_id]);
                    } else {
                        $db->query("INSERT INTO branches (company_id, name, code, phone, email, address, status) VALUES (?, ?, ?, ?, ?, ?, 'active')", [$company_id, $name, $code_to_save, $branch_phone, $branch_email, $addr_to_save]);
                        $branch_id = $db->insertID();
                    }
                    $db->query("UPDATE routers SET branch_id = ? WHERE id = ?", [$branch_id, $id]);

                    if ($session->get('router_id') == $id) {
                        $session->set('router_name', $name);
                    }
                    return redirect()->to($redirect_url)->with('msg', "Router updated successfully!");
                } catch (\Throwable $e) {
                    return redirect()->to($redirect_url . '?edit=' . $id)->with('error', "Error updating router: " . $e->getMessage());
                }
            } else {
                try {
                    $active_sub = $session->get('active_subscription');
                    if (!$active_sub) {
                        return redirect()->to($redirect_url . '?action=add')->with('error', "No active subscription found.");
                    }

                    $router_limit = (int)($active_sub['max_routers'] ?? 0);
                    $cnt_row = $db->query("SELECT count(*) as count FROM routers WHERE company_id = ?", [$company_id])->getRowArray();
                    $current_routers = (int)($cnt_row['count'] ?? 0);

                    if ($router_limit > 0 && $current_routers >= $router_limit) {
                        return redirect()->to($redirect_url . '?action=add')->with('error', "Router limit reached! Your plan allows only $router_limit routers.");
                    }

                    $db->query("INSERT INTO routers (company_id, name, ip_address, username, password, port, status, backup_endpoints) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", [$company_id, $name, $ip, $user, $pass, $port, $status, $backup_endpoints_json]);
                    $new_router_id = $db->insertID();

                    // Clear offline cache for this IP upon adding
                    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['router_offline_' . md5($ip)])) {
                        unset($_SESSION['router_offline_' . md5($ip)]);
                    }

                    // Create Branch 1:1 for this Router
                    $code_to_save = !empty($branch_code) ? $branch_code : ('RTR-' . $new_router_id);
                    $addr_to_save = !empty($branch_address) ? $branch_address : ("Router IP: " . $ip);

                    $db->query("INSERT INTO branches (company_id, name, code, phone, email, address, status) VALUES (?, ?, ?, ?, ?, ?, 'active')", [$company_id, $name, $code_to_save, $branch_phone, $branch_email, $addr_to_save]);
                    $branch_id = $db->insertID();
                    $db->query("UPDATE routers SET branch_id = ? WHERE id = ?", [$branch_id, $new_router_id]);

                    return redirect()->to($redirect_url)->with('msg', "Router added successfully!");
                } catch (\Throwable $e) {
                    return redirect()->to($redirect_url . '?action=add')->with('error', "Error adding router: " . $e->getMessage());
                }
            }
        } elseif ($action === 'delete') {
            $del_id = $request->getGet('id');
            $redirect_url = function_exists('base_url') ? base_url('company/routers') : 'company/routers';
            if ($del_id) {
                try {
                    $db->transStart();
                    $r_info = $db->query("SELECT branch_id FROM routers WHERE id = ? AND company_id = ?", [$del_id, $company_id])->getRowArray();
                    if ($r_info && !empty($r_info['branch_id'])) {
                        $db->query("DELETE FROM branches WHERE id = ? AND company_id = ?", [$r_info['branch_id'], $company_id]);
                    }
                    $db->query("DELETE FROM router_downtimes WHERE router_id = ?", [$del_id]);
                    $db->query("DELETE FROM ip_logs WHERE router_id = ?", [$del_id]);
                    $db->query("DELETE FROM logs WHERE router_id = ?", [$del_id]);
                    $db->query("DELETE FROM router_cache WHERE router_id = ?", [$del_id]);
                    $db->query("DELETE FROM sync_hotspot_active WHERE router_id = ?", [$del_id]);
                    $db->query("DELETE FROM sync_hotspot_profiles WHERE router_id = ?", [$del_id]);
                    $db->query("DELETE FROM sync_hotspot_users WHERE router_id = ?", [$del_id]);
                    $db->query("DELETE FROM sync_pppoe_active WHERE router_id = ?", [$del_id]);
                    $db->query("DELETE FROM sync_pppoe_profiles WHERE router_id = ?", [$del_id]);
                    $db->query("DELETE FROM sync_pppoe_secrets WHERE router_id = ?", [$del_id]);
                    $db->query("UPDATE users SET router_id = NULL, branch_id = NULL WHERE router_id = ?", [$del_id]);
                    $db->query("DELETE FROM routers WHERE id = ? AND company_id = ?", [$del_id, $company_id]);
                    $db->transComplete();

                    return redirect()->to($redirect_url)->with('msg', "Router and all associated logs/cache deleted successfully!");
                } catch (\Throwable $e) {
                    return redirect()->to($redirect_url)->with('error', "Error deleting router: " . $e->getMessage());
                }
            }
        } elseif ($action === 'toggle_status') {
            $toggle_id = $request->getGet('id');
            $redirect_url = function_exists('base_url') ? base_url('company/routers') : 'company/routers';
            if ($toggle_id) {
                try {
                    $router = $db->query("SELECT status FROM routers WHERE id = ? AND company_id = ?", [$toggle_id, $company_id])->getRowArray();
                    if ($router) {
                        $new_status = ($router['status'] === 'enabled') ? 'disabled' : 'enabled';
                        $db->query("UPDATE routers SET status = ? WHERE id = ? AND company_id = ?", [$new_status, $toggle_id, $company_id]);

                        if ($new_status === 'disabled' && ($connected_router_id == $toggle_id)) {
                            $session->remove('router_id');
                            $session->remove('router_name');
                        }

                        return redirect()->to($redirect_url)->with('msg', "Router status updated to " . ucfirst($new_status) . " successfully!");
                    }
                } catch (\Throwable $e) {
                    return redirect()->to($redirect_url)->with('error', "Error toggling status: " . $e->getMessage());
                }
            }
        } elseif ($action === 'sync_wg') {
            $sync_id = $request->getGet('id');
            $redirect_url = function_exists('base_url') ? base_url('company/routers') : 'company/routers';
            if ($sync_id) {
                $router = $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$sync_id, $company_id])->getRowArray();
                if ($router) {
                    if (!class_exists('RouterosAPI')) {
                        $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
                        if (file_exists($routeros_path)) {
                            require_once $routeros_path;
                        }
                    }

                    if (class_exists('RouterosAPI')) {
                        $API = new \RouterosAPI();
                        if (isset($router['port']) && !empty($router['port'])) {
                            $API->port = $router['port'];
                        }

                        if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
                            $target_domain = 'isp.nur-lab.com';
                            $target_ip = gethostbyname($target_domain);

                            // 1. Setup Hotspot Walled Garden (Domain / Host: /ip/hotspot/walled-garden)
                            $existing_wg = $API->comm("/ip/hotspot/walled-garden/print");
                            $already_exists = false;
                            if (is_array($existing_wg)) {
                                foreach ($existing_wg as $wg_entry) {
                                    if (isset($wg_entry['dst-host']) && strtolower($wg_entry['dst-host']) === strtolower($target_domain)) {
                                        $already_exists = true;
                                        break;
                                    }
                                }
                            }

                            if (!$already_exists) {
                                $API->comm("/ip/hotspot/walled-garden/add", [
                                    "dst-host" => $target_domain,
                                    "action"   => "allow",
                                    "comment"  => "Auto-added by ISP Billing System"
                                ]);
                            }

                            // 2. Setup Hotspot Walled Garden IP List (/ip/hotspot/walled-garden/ip)
                            if (!empty($target_ip) && filter_var($target_ip, FILTER_VALIDATE_IP)) {
                                $existing_wg_ip = $API->comm("/ip/hotspot/walled-garden/ip/print");
                                $ip_already_exists = false;
                                if (is_array($existing_wg_ip)) {
                                    foreach ($existing_wg_ip as $wgi_entry) {
                                        if (isset($wgi_entry['dst-address']) && strpos($wgi_entry['dst-address'], $target_ip) !== false) {
                                            $ip_already_exists = true;
                                            break;
                                        }
                                    }
                                }

                                if (!$ip_already_exists) {
                                    $API->comm("/ip/hotspot/walled-garden/ip/add", [
                                        "dst-address" => $target_ip,
                                        "action"      => "accept",
                                        "comment"     => "Auto-added by ISP Billing System ({$target_domain})"
                                    ]);
                                }
                            }

                            // 2. Optional: Sync WireGuard DNS / Static rule if WireGuard interface exists
                            $wg_interfaces = $API->comm("/interface/wireguard/print");
                            $wg_name = "";
                            if (!empty($wg_interfaces) && is_array($wg_interfaces)) {
                                foreach ($wg_interfaces as $wgi) {
                                    if (strpos(strtolower($wgi['name'] ?? ''), 'vpn') !== false || strpos(strtolower($wgi['name'] ?? ''), 'wg') !== false) {
                                        $wg_name = $wgi['name'];
                                        break;
                                    }
                                }
                                if (empty($wg_name) && isset($wg_interfaces[0]['name'])) {
                                    $wg_name = $wg_interfaces[0]['name'];
                                }
                            }

                            if (!empty($wg_name)) {
                                $existing_list = $API->comm("/ip/dns/static/print", ["?name" => $target_domain]);
                                if (empty($existing_list)) {
                                    $API->comm("/ip/dns/static/add", [
                                        "name" => $target_domain,
                                        "type" => "FWD",
                                        "forward-to" => "8.8.8.8",
                                        "match-subdomains" => "no",
                                        "comment" => "Auto-added by ISP Billing System"
                                    ]);
                                }
                            }

                            $API->disconnect();
                            return redirect()->to($redirect_url)->with('msg', "Hotspot Walled Garden for {$target_domain} synced successfully to router {$router['name']}!");
                        } else {
                            return redirect()->to($redirect_url)->with('error', "Could not connect to router.");
                        }
                    }
                }
            }
        }

        $edit_data = null;
        if ($edit_id) {
            try {
                $edit_data = $db->query("SELECT r.*, b.code as branch_code, b.phone as branch_phone, b.email as branch_email, b.address as branch_address FROM routers r LEFT JOIN branches b ON r.branch_id = b.id WHERE r.id = ? AND r.company_id = ?", [$edit_id, $company_id])->getRowArray();
            } catch (\Throwable $e) {
                try {
                    $edit_data = $db->query("SELECT r.* FROM routers r WHERE r.id = ? AND r.company_id = ?", [$edit_id, $company_id])->getRowArray();
                } catch (\Throwable $ex) {}
            }
            $action = 'form';
        }

        $selected_branch_id = $session->get('selected_branch_id');
        $branch_sql = $selected_branch_id ? " AND (r.branch_id = " . (int)$selected_branch_id . " OR r.branch_id IS NULL OR r.branch_id = 0)" : "";

        $routers = [];
        try {
            $routers = $db->query("SELECT r.*, b.name as branch_name, b.code as branch_code FROM routers r LEFT JOIN branches b ON b.id = r.branch_id WHERE r.company_id = ? {$branch_sql} ORDER BY r.id DESC", [$company_id])->getResultArray();
        } catch (\Throwable $e) {
            try {
                $routers = $db->query("SELECT r.* FROM routers r WHERE r.company_id = ? ORDER BY r.id DESC", [$company_id])->getResultArray();
            } catch (\Throwable $ex) {}
        }

        $branches = [];
        try {
            $branches = $db->query("SELECT id, name, code FROM branches WHERE company_id = ? AND status = 'active' ORDER BY name ASC", [$company_id])->getResultArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company'    => $company,
            'site_name'  => $site_name,
            'action'     => $action,
            'edit_id'    => $edit_id,
            'edit_data'  => $edit_data,
            'routers'    => $routers,
            'branches'   => $branches,
            'success'    => session()->getFlashdata('msg'),
            'error'      => session()->getFlashdata('error'),
        ];

        return view('company/routers/index', $data);
    }
}
