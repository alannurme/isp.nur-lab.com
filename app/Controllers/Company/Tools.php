<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Tools extends BaseController
{
    public function ipv4_subnet()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/ipv4_subnet', $data);
    }

    public function ipv6_subnet()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/ipv6_subnet', $data);
    }

    public function fiber_loss()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/fiber_loss', $data);
    }

    public function splitter_calc()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/splitter_calc', $data);
    }

    public function pon_planner()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/pon_planner', $data);
    }

    public function onu_rx_power_estimator()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/onu_rx_power_estimator', $data);
    }

    public function unit_converter()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/unit_converter', $data);
    }

    public function bandwidth_calc()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/bandwidth_calc', $data);
    }

    public function mac_lookup()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mac_lookup', $data);
    }

    public function ip_generator()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/ip_generator', $data);
    }

    public function dns_lookup()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/dns_lookup', $data);
    }

    public function dns_propagation()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/dns_propagation', $data);
    }

    public function whois_lookup()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/whois_lookup', $data);
    }

    public function reverse_dns()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/reverse_dns', $data);
    }

    public function asn_lookup()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/asn_lookup', $data);
    }

    public function whats_my_ip()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request ?? \Config\Services::request();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $client_ip = $request->getIPAddress();

        $data = [
            'company'   => $company,
            'client_ip' => $client_ip,
        ];

        return view('company/tools/whats_my_ip', $data);
    }

    public function ping_test()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/ping_test', $data);
    }

    public function traceroute()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/traceroute', $data);
    }

    public function ssl_checker()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/ssl_checker', $data);
    }

    public function website_checker()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/website_checker', $data);
    }

    public function http_tester()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/http_tester', $data);
    }

    public function smtp_tester()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/smtp_tester', $data);
    }

    public function mikrotik_queue()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mikrotik_queue', $data);
    }

    public function mikrotik_pcq()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mikrotik_pcq', $data);
    }

    public function mikrotik_firewall()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mikrotik_firewall', $data);
    }

    public function mikrotik_nat()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mikrotik_nat', $data);
    }

    public function mangle_rule_generator()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mangle_rule_generator', $data);
    }

    public function mikrotik_script_scheduler()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mikrotik_script_scheduler', $data);
    }

    public function mikrotik_hotspot()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mikrotik_hotspot', $data);
    }

    public function mikrotik_pppoe()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mikrotik_pppoe', $data);
    }

    public function mikrotik_dhcp()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mikrotik_dhcp', $data);
    }

    public function mikrotik_wireguard()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mikrotik_wireguard', $data);
    }

    public function mikrotik_address_list()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mikrotik_address_list', $data);
    }

    public function port_lookup()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/port_lookup', $data);
    }

    public function protocol_numbers()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/protocol_numbers', $data);
    }

    public function http_status()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/http_status', $data);
    }

    public function dns_records()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/dns_records', $data);
    }

    public function subnet_cheat_sheet()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/subnet_cheat_sheet', $data);
    }

    public function linux_commands()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/linux_commands', $data);
    }

    public function mikrotik_commands()
    {
        $db = \Config\Database::connect();
        $session = session();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/tools/mikrotik_commands', $data);
    }
}
