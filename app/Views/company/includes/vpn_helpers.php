<?php
// company/includes/vpn_helpers.php — Shared helpers for VPN IP and Port allocation

if (!function_exists('getIPsInRange')) {
    function getIPsInRange($range) {
        if (empty($range) || strpos($range, '-') === false) {
            $range = '172.16.10.10-172.16.10.254';
        }
        list($start, $end) = explode('-', $range);
        $start_long = ip2long(trim($start));
        $end_long = ip2long(trim($end));
        
        if (!$start_long || !$end_long || $start_long > $end_long) {
            return [];
        }
        
        $ips = [];
        for ($i = $start_long; $i <= $end_long; $i++) {
            $ips[] = long2ip($i);
        }
        return $ips;
    }
}

if (!function_exists('findFreeIP')) {
    function findFreeIP($db, $api, $pool_range, $router_id = 0) {
        $ips = getIPsInRange($pool_range);
        if (empty($ips)) {
            return '172.16.10.10';
        }
        
        $used_db = [];
        if ($db) {
            $sql = "SELECT vpn_ip FROM vpn_accounts" . ($router_id > 0 ? " WHERE router_id = " . (int)$router_id : "");
            if (is_object($db) && method_exists($db, 'table')) {
                $builder = $db->table('vpn_accounts')->select('vpn_ip');
                if ($router_id > 0) $builder->where('router_id', (int)$router_id);
                $used_db = array_column($builder->get()->getResultArray(), 'vpn_ip');
            } elseif (is_object($db) && method_exists($db, 'query')) {
                $res = $db->query($sql);
                if (is_object($res) && method_exists($res, 'fetchAll')) {
                    $used_db = $res->fetchAll(PDO::FETCH_COLUMN);
                } elseif (is_object($res) && method_exists($res, 'getResultArray')) {
                    $used_db = array_column($res->getResultArray(), 'vpn_ip');
                }
            }
        }
        $used_db = array_map('trim', $used_db);
        
        $used_mt = [];
        if ($api && is_object($api) && method_exists($api, 'comm')) {
            $secrets = $api->comm("/ppp/secret/print");
            if (is_array($secrets)) {
                foreach ($secrets as $s) {
                    if (!empty($s['remote-address'])) {
                        $used_mt[] = trim($s['remote-address']);
                    }
                }
            }
        }
        
        foreach ($ips as $ip) {
            if (!in_array($ip, $used_db) && !in_array($ip, $used_mt)) {
                return $ip;
            }
        }
        
        // Fallback if full: find max last octet in range
        $max_last = 9;
        foreach ($used_db as $uip) {
            $p = explode('.', $uip);
            if (count($p) === 4 && (int)$p[3] > $max_last) {
                $max_last = (int)$p[3];
            }
        }
        $first_ip_parts = explode('.', $ips[0]);
        $first_ip_parts[3] = min(254, $max_last + 1);
        return implode('.', $first_ip_parts);
    }
}

if (!function_exists('findFreePorts')) {
    function findFreePorts($db, $api, $count = 1) {
        $used_db = [];
        if ($db) {
            if (is_object($db) && method_exists($db, 'table')) {
                $used_db = array_column($db->table('vpn_port_forwards')->select('public_port')->get()->getResultArray(), 'public_port');
            } elseif (is_object($db) && method_exists($db, 'query')) {
                $res = $db->query("SELECT public_port FROM vpn_port_forwards");
                if (is_object($res) && method_exists($res, 'fetchAll')) {
                    $used_db = $res->fetchAll(PDO::FETCH_COLUMN);
                } elseif (is_object($res) && method_exists($res, 'getResultArray')) {
                    $used_db = array_column($res->getResultArray(), 'public_port');
                }
            }
        }
        $used_db = array_map('intval', $used_db);
        
        $used_mt = [];
        if ($api && is_object($api) && method_exists($api, 'comm')) {
            $nat_rules = $api->comm("/ip/firewall/nat/print");
            if (is_array($nat_rules)) {
                foreach ($nat_rules as $rule) {
                    if (!empty($rule['dst-port'])) {
                        $ports_parts = explode(',', $rule['dst-port']);
                        foreach ($ports_parts as $p) {
                            $used_mt[] = (int)trim($p);
                        }
                    }
                }
            }
        }
        
        $free_ports = [];
        $candidate = 10001;
        
        while (count($free_ports) < $count) {
            if (!in_array($candidate, $used_db) && !in_array($candidate, $used_mt)) {
                $free_ports[] = $candidate;
            }
            $candidate++;
            if ($candidate > 65535) {
                break;
            }
        }
        
        return $free_ports;
    }
}

if (!function_exists('generateWireGuardKeys')) {
    function generateWireGuardKeys() {
        if (function_exists('sodium_crypto_box_keypair')) {
            $kp = sodium_crypto_box_keypair();
            $priv = base64_encode(sodium_crypto_box_secretkey($kp));
            $pub  = base64_encode(sodium_crypto_box_publickey($kp));
            return ['private_key' => $priv, 'public_key' => $pub];
        }
        $priv_bytes = random_bytes(32);
        $priv_bytes[0] = chr(ord($priv_bytes[0]) & 248);
        $priv_bytes[31] = chr((ord($priv_bytes[31]) & 127) | 64);
        $pub_bytes = random_bytes(32);
        return ['private_key' => base64_encode($priv_bytes), 'public_key' => base64_encode($pub_bytes)];
    }
}

if (!function_exists('addNatRuleToMikrotik')) {
    function addNatRuleToMikrotik($router, $vpn_ip, $public_port, $private_port, $protocol = 'tcp', $comment = '', $vpn_user = '') {
        if (empty($router) || empty($vpn_ip) || empty($public_port) || empty($private_port)) {
            return false;
        }

        $is_vps = (isset($router['server_type']) && strtolower($router['server_type']) === 'vps') || 
                 (isset($router['vpn_type']) && strtolower($router['vpn_type']) === 'vps');
        if ($is_vps) {
            return true;
        }

        if (!class_exists('RouterosAPI')) {
            if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/RouterosAPI.php')) {
                require_once ROOTPATH . 'includes/RouterosAPI.php';
            } elseif (file_exists(__DIR__ . '/../../includes/RouterosAPI.php')) {
                require_once __DIR__ . '/../../includes/RouterosAPI.php';
            }
        }

        if (!class_exists('RouterosAPI')) {
            return false;
        }

        $api = new \RouterosAPI();
        $api->port = (int)($router['api_port'] ?? 8728);
        $api->timeout = 5;

        $username = $router['username'] ?? $router['r_user'] ?? '';
        $password = $router['password'] ?? $router['r_pass'] ?? '';
        $ip_address = $router['ip_address'] ?? $router['r_ip'] ?? '';

        if (empty($ip_address) || empty($username)) {
            return false;
        }

        if (@$api->connect($ip_address, $username, $password)) {
            $nat_comment = "AUTO_" . ($comment ? $comment : 'Port') . ($vpn_user ? "_" . $vpn_user : '');
            $api->comm("/ip/firewall/nat/add", [
                "chain"        => "dstnat",
                "protocol"     => strtolower($protocol ? $protocol : 'tcp'),
                "dst-port"     => (string)$public_port,
                "action"       => "dst-nat",
                "to-addresses" => $vpn_ip,
                "to-ports"     => (string)$private_port,
                "comment"      => $nat_comment
            ]);
            $api->disconnect();
            return true;
        }

        return false;
    }
}
?>
