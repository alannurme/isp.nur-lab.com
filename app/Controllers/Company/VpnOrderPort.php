<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class VpnOrderPort extends BaseController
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

        $email = $company['email'] ?? '';
        $customer = [];
        if ($email) {
            try {
                $customer = $db->query("SELECT * FROM vpn_customers WHERE email = ?", [$email])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        if (empty($customer) && !empty($company)) {
            $phone = $company['phone'] ?? '123456';
            $password_hash = password_hash($phone, PASSWORD_DEFAULT);
            try {
                $db->query(
                    "INSERT INTO vpn_customers (name, email, password, phone, address, balance) VALUES (?, ?, ?, ?, ?, ?)",
                    [$company['company_name'] ?? 'Company', $email, $password_hash, $phone, $company['address'] ?? '', 0.00]
                );
                $customer = $db->query("SELECT * FROM vpn_customers WHERE email = ?", [$email])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        $real_cid = $customer['id'] ?? 0;
        $balance  = (float)($customer['balance'] ?? 0.00);

        if ($real_cid) {
            $session->set('real_customer_id', $real_cid);
            $session->set('customer_name', $customer['name'] ?? '');
        }

        $selected_branch_id = $session->get('selected_branch_id');
        $branch_sql = $selected_branch_id ? " AND (v.branch_id = " . (int)$selected_branch_id . " OR v.branch_id IS NULL)" : "";

        $vpns = [];
        if ($real_cid) {
            try {
                $vpns = $db->query("SELECT v.id, v.vpn_user, v.vpn_ip, p.extra_port_price 
                                      FROM vpn_accounts v 
                                      LEFT JOIN vpn_packages p ON v.package_id = p.id
                                      WHERE v.customer_id = ? {$branch_sql} ORDER BY v.id DESC", [$real_cid])->getResultArray();
            } catch (\Throwable $e) {}
        }

        if (strtolower($request->getMethod()) === 'post') {
            $vpn_id       = (int)($request->getPost('vpn_id') ?? 0);
            $private_port = (int)($request->getPost('private_port') ?? 0);
            $protocol     = $request->getPost('protocol') ?? 'tcp';
            $comment      = trim($request->getPost('comment') ?? 'Extra Port');

            $redirect_back = function_exists('base_url') ? base_url('company/vpn_order_port') : 'company/vpn_order_port';

            if ($vpn_id <= 0) {
                return redirect()->to($redirect_back)->with('error', "Please select a VPN account.");
            } elseif ($private_port <= 0 || $private_port > 65535) {
                return redirect()->to($redirect_back)->with('error', "Please enter a valid private port number (1 - 65535).");
            } elseif (!in_array($protocol, ['tcp', 'udp'])) {
                return redirect()->to($redirect_back)->with('error', "Invalid protocol selected.");
            } else {
                $vpn = null;
                try {
                    $vpn = $db->query("SELECT v.*, r.ip_address, r.username as r_user, r.password as r_pass, r.api_port, p.extra_port_price 
                                      FROM vpn_accounts v 
                                      JOIN vpn_routers r ON v.router_id = r.id 
                                      LEFT JOIN vpn_packages p ON v.package_id = p.id
                                      WHERE v.id = ? AND v.customer_id = ? {$branch_sql}", [$vpn_id, $real_cid])->getRowArray();
                } catch (\Throwable $e) {}

                if (!$vpn) {
                    return redirect()->to($redirect_back)->with('error', "Selected VPN account was not found.");
                } else {
                    $extra_port_price = (float)($vpn['extra_port_price'] ?? 50.00);

                    if ($balance < $extra_port_price) {
                        return redirect()->to($redirect_back)->with('error', "Insufficient balance! Each port costs ৳" . number_format($extra_port_price, 2) . ".");
                    } else {
                        // Deduct balance
                        $db->query("UPDATE vpn_customers SET balance = balance - ? WHERE id = ? AND balance >= ?", [$extra_port_price, $real_cid, $extra_port_price]);

                        $check = $db->query("SELECT balance FROM vpn_customers WHERE id = ?", [$real_cid])->getRowArray();
                        $new_balance = (float)($check['balance'] ?? 0);

                        if ($new_balance <= $balance - $extra_port_price + 0.01) {
                            if (!class_exists('RouterosAPI')) {
                                $routeros_path = ROOTPATH . 'includes/routeros_api.class.php';
                                if (file_exists($routeros_path)) {
                                    require_once $routeros_path;
                                }
                            }

                            $api_connected = false;
                            $public_port = 0;

                            if (class_exists('RouterosAPI')) {
                                $api = new \RouterosAPI();
                                $r_ip = trim($vpn['ip_address'] ?? '103.143.139.134');
                                $r_user = trim($vpn['r_user'] ?? 'api');
                                $r_pass = trim($vpn['r_pass'] ?? 'Al04@95annur');
                                $r_port = (int)($vpn['api_port'] ?? 15301);

                                $api->port = $r_port;
                                $api->timeout = 5;

                                if (@$api->connect($r_ip, $r_user, $r_pass)) {
                                    $api_connected = true;
                                } else {
                                    $api->port = 15301;
                                    if (@$api->connect($r_ip, $r_user, $r_pass)) {
                                        $api_connected = true;
                                    } elseif ($api->port !== 8728) {
                                        $api->port = 8728;
                                        if (@$api->connect($r_ip, $r_user, $r_pass)) {
                                            $api_connected = true;
                                        }
                                    }
                                }

                                if ($api_connected) {
                                    // Allocate free public port
                                    $used_ports = [];
                                    try {
                                        $rows = $db->query("SELECT public_port FROM vpn_port_forwards")->getResultArray();
                                        foreach ($rows as $r) { $used_ports[] = (int)$r['public_port']; }
                                    } catch (\Throwable $e) {}

                                    $candidate = rand(10000, 65000);
                                    while (in_array($candidate, $used_ports)) {
                                        $candidate = rand(10000, 65000);
                                    }
                                    $public_port = $candidate;

                                    // Add NAT Rule
                                    $api->comm("/ip/firewall/nat/add", [
                                        "chain"        => "dstnat",
                                        "protocol"     => $protocol,
                                        "dst-port"     => (string)$public_port,
                                        "action"       => "dst-nat",
                                        "to-addresses" => $vpn['vpn_ip'],
                                        "to-ports"     => (string)$private_port,
                                        "comment"      => "EXTRA_" . strtoupper($protocol) . "_" . $vpn['vpn_user']
                                    ]);
                                    $api->disconnect();
                                }
                            }

                            if ($api_connected && $public_port > 0) {
                                // Save to DB
                                $db->query("INSERT INTO vpn_port_forwards (vpn_id, public_port, private_port, protocol, comment, is_extra) VALUES (?, ?, ?, ?, ?, 1)", [$vpn_id, $public_port, $private_port, $protocol, $comment]);

                                // Save payment record & transaction log
                                $db->query("INSERT INTO vpn_payments (customer_id, amount, package_name, invoice_id, status) VALUES (?, ?, ?, ?, 'COMPLETED')", [$real_cid, $extra_port_price, "Extra Port (" . $comment . ")", 'PORT-' . uniqid()]);
                                $db->query("INSERT INTO vpn_wallet_transactions (customer_id, type, amount, description) VALUES (?, 'purchase', ?, ?)", [$real_cid, $extra_port_price, 'Extra Port Order: ' . $comment . ' (Public: ' . $public_port . ' -> Private: ' . $private_port . ') for VPN ' . $vpn['vpn_user']]);

                                $dash_url = function_exists('base_url') ? base_url('company/vpn_dashboard') : 'company/vpn_dashboard';
                                return redirect()->to($dash_url)->with('msg', "Port ordered successfully! Public port: " . $public_port);
                            } else {
                                // Refund balance on router failure
                                $db->query("UPDATE vpn_customers SET balance = balance + ? WHERE id = ?", [$extra_port_price, $real_cid]);
                                $reason = !$api_connected ? "Unable to connect to MikroTik router at {$r_ip}:{$r_port}." : "Failed to generate public port.";
                                return redirect()->to($redirect_back)->with('error', "Port activation failed: " . $reason);
                            }
                        } else {
                            return redirect()->to($redirect_back)->with('error', "An error occurred while processing your balance. Please try again.");
                        }
                    }
                }
            }
        }

        $site_name = 'NUR LAB ISP';
        try {
            $site_row = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")->getRowArray();
            if ($site_row && !empty($site_row['setting_value'])) {
                $site_name = $site_row['setting_value'];
            }
        } catch (\Throwable $e) {}

        $data = [
            'company'   => $company,
            'customer'  => $customer,
            'real_cid'  => $real_cid,
            'balance'   => $balance,
            'vpns'      => $vpns,
            'site_name' => $site_name,
            'error'     => session()->getFlashdata('error'),
            'msg'       => session()->getFlashdata('msg'),
        ];

        return view('company/vpn_order_port', $data);
    }
}
