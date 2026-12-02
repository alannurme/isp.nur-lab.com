<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class VpnMyVpns extends BaseController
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
                $customer = $db->query("SELECT id, name FROM vpn_customers WHERE email = ?", [$email])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }
        $customer_id_real = $customer ? $customer['id'] : 0;

        if ($customer_id_real) {
            $session->set('real_customer_id', $customer_id_real);
            $session->set('customer_name', $customer ? $customer['name'] : '');
        }

        if ($request->getGet('switch') !== null && $customer_id_real) {
            $switch_id = (int)$request->getGet('switch');
            try {
                $chk = $db->query("SELECT id FROM vpn_accounts WHERE id = ? AND customer_id = ?", [$switch_id, $customer_id_real])->getRowArray();
                if ($chk) {
                    $session->set('active_vpn_id_' . $customer_id_real, $switch_id);
                    return redirect()->to(function_exists('base_url') ? base_url('company/vpn_dashboard?switched=1') : 'company/vpn_dashboard?switched=1');
                }
            } catch (\Throwable $e) {}
        }

        // Self-healing column check for branch_id
        try {
            $db->query("ALTER TABLE vpn_accounts ADD COLUMN branch_id INT DEFAULT NULL");
        } catch (\Throwable $e) {}

        $vpn_id = $session->get('active_vpn_id_' . $customer_id_real) ?? 0;

        $vpns = [];
        if ($customer_id_real) {
            try {
                $vpns = $db->query("SELECT v.*, r.name as router_name, r.ip_address, b.name as branch_name,
                                             COUNT(pf.id) as total_ports,
                                             SUM(CASE WHEN pf.is_extra = 1 THEN 1 ELSE 0 END) as extra_ports_count
                                      FROM vpn_accounts v 
                                      LEFT JOIN vpn_routers r ON v.router_id = r.id 
                                      LEFT JOIN branches b ON b.id = v.branch_id
                                      LEFT JOIN vpn_port_forwards pf ON v.id = pf.vpn_id
                                      WHERE v.customer_id = ?
                                      GROUP BY v.id
                                      ORDER BY v.id DESC", [$customer_id_real])->getResultArray();
            } catch (\Throwable $e) {}
        }

        $site_name = 'NUR LAB ISP';
        try {
            $site_row = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")->getRowArray();
            if ($site_row && !empty($site_row['setting_value'])) {
                $site_name = $site_row['setting_value'];
            }
        } catch (\Throwable $e) {}

        $pkgs = [];
        try {
            try {
                $db->query("ALTER TABLE vpn_packages ADD COLUMN router_id INT DEFAULT NULL");
            } catch (\Throwable $e) {}
            
            $pkgs = $db->query("SELECT p.*, r.name as router_name, r.vpn_type as router_vpn_type FROM vpn_packages p LEFT JOIN vpn_routers r ON p.router_id = r.id ORDER BY p.price ASC")->getResultArray();
        } catch (\Throwable $e) {}

        $data = [
            'company'          => $company,
            'customer'         => $customer,
            'customer_id_real' => $customer_id_real,
            'vpn_id'           => $vpn_id,
            'vpns'             => $vpns,
            'site_name'        => $site_name,
            'pkgs'             => $pkgs,
        ];

        return view('company/vpn_my_vpns', $data);
    }

    public function script()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $id = (int)($request->getGet('id') ?? 0);
        if (!$id) {
            return $this->response->setBody("VPN Account ID missing.");
        }

        // Safely check and add wireguard columns if missing
        try {
            $db->query("ALTER TABLE vpn_routers ADD COLUMN IF NOT EXISTS wireguard_public_key VARCHAR(255) NULL");
            $db->query("ALTER TABLE vpn_routers ADD COLUMN IF NOT EXISTS wireguard_port INT NULL");
        } catch (\Throwable $e) {
            // Ignore if column already exists or table structure handles it
        }

        // Check columns dynamically or fetch safely
        $fields = $db->getFieldNames('vpn_routers');
        $hasWgPub = in_array('wireguard_public_key', $fields);
        $hasWgPort = in_array('wireguard_port', $fields);

        $hasServerPub = in_array('server_pubkey', $fields);
        $serverPubSelect = $hasServerPub ? "r.server_pubkey as server_pubkey_field" : "'' as server_pubkey_field";

        $wgPubSelect = $hasWgPub ? "r.wireguard_public_key as server_wg_pubkey," : "'' as server_wg_pubkey,";
        $wgPortSelect = $hasWgPort ? "r.wireguard_port as server_wg_port," : "NULL as server_wg_port,";

        $vpn = $db->query("SELECT v.*, r.id as router_id, r.ip_address as server_ip, r.username as router_username, r.password as router_password, r.api_port as router_api_port, r.vpn_type, {$wgPubSelect} {$wgPortSelect} {$serverPubSelect}
                          FROM vpn_accounts v 
                          JOIN vpn_routers r ON v.router_id = r.id 
                          WHERE v.id = ?", [$id])->getRowArray();

        if (!$vpn) {
            return $this->response->setBody("VPN Account not found.");
        }

        $vpn['ip_address'] = $vpn['server_ip'] ?? '';
        $vpn['username']   = $vpn['router_username'] ?? '';
        $vpn['password']   = $vpn['router_password'] ?? '';
        $vpn['api_port']   = $vpn['router_api_port'] ?? 8728;

        $ports = $db->query("SELECT * FROM vpn_port_forwards WHERE vpn_id = ?", [$id])->getResultArray();

        // Delegate client script generation to VpnDriverFactory
        $driver = \App\Libraries\VpnDrivers\VpnDriverFactory::getDriver($vpn);
        $script = $driver->generateClientScript($vpn, $vpn);

        return $this->response->setHeader('Content-Type', 'text/plain')->setBody($script);
    }

    public function delete()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $id = (int)($request->getGet('id') ?? $request->getPost('id') ?? 0);
        if (!$id) {
            return redirect()->to(base_url('company/vpn/my-vpns?error=' . urlencode('Invalid VPN Account ID')));
        }

        $company_id = $session->get('company_id');
        $customer_id_real = $session->get('real_customer_id') ?? 0;

        if (!$customer_id_real && $company_id) {
            $company = $db->query("SELECT email FROM companies WHERE id = ?", [$company_id])->getRowArray();
            if (!empty($company['email'])) {
                $cust = $db->query("SELECT id FROM vpn_customers WHERE email = ?", [$company['email']])->getRowArray();
                $customer_id_real = $cust['id'] ?? 0;
            }
        }

        // Check if server_type column exists
        $fields = $db->getFieldNames('vpn_routers');
        $hasServerType = in_array('server_type', $fields);
        $serverTypeSelect = $hasServerType ? "r.server_type," : "'' as server_type,";

        // Fetch VPN account with optional router details
        $vpn = $db->query("SELECT v.*, r.ip_address, r.username as r_user, r.password as r_pass, r.api_port, r.vpn_type as router_vpn_type, {$serverTypeSelect} '' as fallback 
                          FROM vpn_accounts v 
                          LEFT JOIN vpn_routers r ON v.router_id = r.id 
                          WHERE v.id = ?", [$id])->getRowArray();

        if (!$vpn) {
            return redirect()->to(base_url('company/vpn/my-vpns?error=' . urlencode('VPN Account not found')));
        }

        $is_vps = (!empty($vpn['server_type']) && strtolower($vpn['server_type']) === 'vps') || 
                 (!empty($vpn['router_vpn_type']) && strtolower($vpn['router_vpn_type']) === 'vps') || 
                 (!empty($vpn['vpn_type']) && strtolower($vpn['vpn_type']) === 'vps');

        if (!$is_vps && !empty($vpn['ip_address'])) {
        if (!class_exists('RouterosAPI')) {
            require_once ROOTPATH . 'includes/RouterosAPI.php';
        }

        $api = new \RouterosAPI();
        $api->port = (int)($vpn['api_port'] ?? 8728);

        if ($api->connect($vpn['ip_address'], $vpn['r_user'], $vpn['r_pass'])) {
            // Remove PPP Secret
            $findSecret = $api->comm("/ppp/secret/print", ["?name" => $vpn['vpn_user']]);
            if (isset($findSecret[0]['.id'])) {
                $api->comm("/ppp/secret/remove", [".id" => $findSecret[0]['.id']]);
            }

            // Remove Active Session
            $findActive = $api->comm("/ppp/active/print", ["?name" => $vpn['vpn_user']]);
            if (isset($findActive[0]['.id'])) {
                $api->comm("/ppp/active/remove", [".id" => $findActive[0]['.id']]);
            }

            // Remove NAT rules associated with this VPN user
            $natRules = $api->comm("/ip/firewall/nat/print");
            if (is_array($natRules)) {
                foreach ($natRules as $rule) {
                    if (isset($rule['comment']) && strpos($rule['comment'], $vpn['vpn_user']) !== false) {
                        $api->comm("/ip/firewall/nat/remove", [".id" => $rule['.id']]);
                    }
                }
            }

            // Remove WireGuard Peer if applicable
            $wgPeers = $api->comm("/interface/wireguard/peers/print");
            if (is_array($wgPeers)) {
                foreach ($wgPeers as $peer) {
                    if ((isset($peer['comment']) && strpos($peer['comment'], $vpn['vpn_user']) !== false) ||
                        (isset($peer['allowed-address']) && strpos($peer['allowed-address'], $vpn['vpn_ip']) !== false)) {
                        $api->comm("/interface/wireguard/peers/remove", [".id" => $peer['.id']]);
                    }
                }
            }

            $api->disconnect();
        }
        }

        // Remove from Database (port forwards & vpn_account)
        $db->table('vpn_port_forwards')->where('vpn_id', $id)->delete();
        $db->table('vpn_accounts')->where('id', $id)->delete();

        return redirect()->to(base_url('company/vpn/my-vpns?msg=' . urlencode('VPN Account deleted successfully')));
    }

    public function managePort()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $action = $request->getGet('action') ?? 'edit';
        $port_id = (int)$request->getPost('port_id');

        if (!$port_id) {
            return redirect()->to(base_url('company/vpn_dashboard?error=' . urlencode('Invalid Port ID')));
        }

        $customer_id_real = $session->get('real_customer_id') ?? 0;
        
        // Verify port ownership
        $port = $db->query("SELECT pf.*, v.customer_id, v.vpn_ip, v.vpn_user, r.ip_address as router_ip, r.username as r_user, r.password as r_pass, r.api_port 
                            FROM vpn_port_forwards pf 
                            JOIN vpn_accounts v ON pf.vpn_id = v.id 
                            LEFT JOIN vpn_routers r ON v.router_id = r.id 
                            WHERE pf.id = ?", [$port_id])->getRowArray();

        if (!$port || ($customer_id_real && $port['customer_id'] != $customer_id_real)) {
            return redirect()->to(base_url('company/vpn_dashboard?error=' . urlencode('Port not found or unauthorized')));
        }

        if ($action === 'delete') {
            if ($port['is_extra'] != 1) {
                return redirect()->to(base_url('company/vpn_dashboard?error=' . urlencode('Default system ports cannot be deleted')));
            }

            // Remove from MikroTik router NAT rules if connected
            if (!empty($port['router_ip'])) {
                if (!class_exists('RouterosAPI')) {
                    require_once ROOTPATH . 'includes/RouterosAPI.php';
                }
                $api = new \RouterosAPI();
                $api->port = (int)($port['api_port'] ?? 8728);
                if ($api->connect($port['router_ip'], $port['r_user'], $port['r_pass'])) {
                    $natRules = $api->comm("/ip/firewall/nat/print");
                    if (is_array($natRules)) {
                        foreach ($natRules as $rule) {
                            if (isset($rule['dst-port']) && $rule['dst-port'] == $port['public_port']) {
                                $api->comm("/ip/firewall/nat/remove", [".id" => $rule['.id']]);
                            }
                        }
                    }
                    $api->disconnect();
                }
            }

            $db->table('vpn_port_forwards')->where('id', $port_id)->delete();
            return redirect()->to(base_url('company/vpn_dashboard?msg=' . urlencode('Port deleted successfully')));
        }

        if ($action === 'edit') {
            $private_port = (int)$request->getPost('private_port');
            if ($private_port < 1 || $private_port > 65535) {
                return redirect()->to(base_url('company/vpn_dashboard?error=' . urlencode('Invalid private port number')));
            }

            // Update in database
            $db->table('vpn_port_forwards')->where('id', $port_id)->update(['private_port' => $private_port]);

            // Sync with MikroTik router NAT rule
            if (!empty($port['router_ip'])) {
                if (!class_exists('RouterosAPI')) {
                    require_once ROOTPATH . 'includes/RouterosAPI.php';
                }
                $api = new \RouterosAPI();
                $api->port = (int)($port['api_port'] ?? 8728);
                if ($api->connect($port['router_ip'], $port['r_user'], $port['r_pass'])) {
                    $natRules = $api->comm("/ip/firewall/nat/print");
                    if (is_array($natRules)) {
                        foreach ($natRules as $rule) {
                            if (isset($rule['dst-port']) && $rule['dst-port'] == $port['public_port']) {
                                $api->comm("/ip/firewall/nat/set", [
                                    '.id' => $rule['.id'],
                                    'to-ports' => (string)$private_port
                                ]);
                            }
                        }
                    }
                    $api->disconnect();
                }
            }

            return redirect()->to(base_url('company/vpn_dashboard?msg=' . urlencode('Port updated successfully')));
        }

        return redirect()->to(base_url('company/vpn_dashboard'));
    }
}
