<?php

namespace App\Libraries\VpnDrivers;

class WireguardDriver implements VpnDriverInterface
{
    private function connectApi(array $router)
    {
        if (!class_exists('RouterosAPI')) {
            require_once ROOTPATH . 'includes/RouterosAPI.php';
        }
        $api = new \RouterosAPI();
        $api->port = (int)($router['api_port'] ?? $router['router_api_port'] ?? 8728);
        $api->timeout = 5;

        $ip = $router['ip_address'] ?? $router['server_ip'] ?? $router['r_ip'] ?? '';
        $user = $router['username'] ?? $router['router_username'] ?? $router['r_user'] ?? '';
        $pass = $router['password'] ?? $router['router_password'] ?? $router['r_pass'] ?? '';

        if (!empty($ip) && !empty($user) && @$api->connect($ip, $user, $pass)) {
            return $api;
        }
        return null;
    }

    public function addAccount(array $router, array $accountData): array
    {
        $api = $this->connectApi($router);
        if (!$api) {
            return ['success' => false, 'message' => 'Failed to connect to MikroTik WireGuard Server API'];
        }

        $vpnUser   = $accountData['vpn_user'];
        $vpnIp     = $accountData['vpn_ip'];
        $clientPub = $accountData['client_public_key'] ?? '';

        $wgIfaces = $api->comm("/interface/wireguard/print");
        $wgIfaceName = "wg-vpn";
        if (!empty($wgIfaces)) {
            $wgIfaceName = $wgIfaces[0]['name'] ?? "wg-vpn";
        } else {
            // Auto-create WireGuard interface if none exists
            $api->comm("/interface/wireguard/add", [
                "name"        => "wg-vpn",
                "listen-port" => "51820"
            ]);
            $wgIfaces = $api->comm("/interface/wireguard/print");
            if (!empty($wgIfaces)) {
                $wgIfaceName = $wgIfaces[0]['name'] ?? "wg-vpn";
            }
        }

        // Check and remove any duplicate peer with same comment or allowed-address
        $existingPeers = $api->comm("/interface/wireguard/peers/print");
        if (is_array($existingPeers)) {
            foreach ($existingPeers as $p) {
                if ((isset($p['comment']) && strpos($p['comment'], $vpnUser) !== false) ||
                    (isset($p['allowed-address']) && strpos($p['allowed-address'], $vpnIp) !== false)) {
                    $api->comm("/interface/wireguard/peers/remove", [".id" => $p['.id']]);
                }
            }
        }

        if (empty($clientPub) && !empty($accountData['client_private_key'])) {
            if (function_exists('sodium_crypto_box_keypair')) {
                // If private key exists, derive public key
                $privBytes = base64_decode($accountData['client_private_key']);
                if (strlen($privBytes) === 32) {
                    $kp = sodium_crypto_box_seed_keypair($privBytes);
                    $clientPub = base64_encode(sodium_crypto_box_publickey($kp));
                }
            }
        }

        if (!empty($clientPub)) {
            $api->comm("/interface/wireguard/peers/add", [
                "interface"       => $wgIfaceName,
                "allowed-address" => $vpnIp . "/32",
                "public-key"      => $clientPub,
                "comment"         => "VPN_" . $vpnUser
            ]);
        }

        $api->disconnect();
        return ['success' => true, 'message' => 'WireGuard Peer created on MikroTik'];
    }

    public function deleteAccount(array $router, array $accountData): bool
    {
        $api = $this->connectApi($router);
        if (!$api) return false;

        $vpnUser = $accountData['vpn_user'];
        $vpnIp   = $accountData['vpn_ip'] ?? '';

        $wgPeers = $api->comm("/interface/wireguard/peers/print");
        if (is_array($wgPeers)) {
            foreach ($wgPeers as $peer) {
                if ((isset($peer['comment']) && strpos($peer['comment'], $vpnUser) !== false) ||
                    (!empty($vpnIp) && isset($peer['allowed-address']) && strpos($peer['allowed-address'], $vpnIp) !== false)) {
                    $api->comm("/interface/wireguard/peers/remove", [".id" => $peer['.id']]);
                }
            }
        }

        $api->disconnect();
        return true;
    }

    public function generateClientScript(array $router, array $accountData): string
    {
        $routerIp     = $router['ip_address'] ?? $router['server_ip'] ?? '';
        $vpnUser      = $accountData['vpn_user'];
        $vpnIp        = $accountData['vpn_ip'];
        $clientPriv   = $accountData['client_private_key'] ?? '';
        $vpnName      = 'MikroVPN_' . $vpnUser;
        $serverPubKey = !empty($router['wireguard_public_key']) ? trim($router['wireguard_public_key']) : (!empty($router['server_pubkey']) ? trim($router['server_pubkey']) : '');
        $wgPort       = !empty($router['wireguard_port']) ? (int)$router['wireguard_port'] : 51820;

        if (empty($serverPubKey)) {
            $api = $this->connectApi($router);
            if ($api) {
                $ifaces = $api->comm('/interface/wireguard/print');
                if (!empty($ifaces[0]['public-key'])) {
                    $serverPubKey = trim($ifaces[0]['public-key']);
                    if (!empty($router['id'])) {
                        try {
                            $db = \Config\Database::connect();
                            $db->table('vpn_routers')->where('id', (int)$router['id'])->update(['wireguard_public_key' => $serverPubKey]);
                        } catch (\Throwable $e) {}
                    }
                }
                $api->disconnect();
            }
        }
        if (empty($serverPubKey)) {
            $serverPubKey = 'e4MnOpB/U+UwVP7u+EX1/x40pMv3r3wV+M4Jg8m5cEE=';
        }

        $script = ":do { /interface wireguard remove [find name={$vpnName}] } on-error={};\n";
        if (!empty($clientPriv)) {
            $script .= "/interface wireguard add name={$vpnName} listen-port={$wgPort} private-key=\"{$clientPriv}\";\n";
        } else {
            $script .= "/interface wireguard add name={$vpnName} listen-port={$wgPort};\n";
        }
        $script .= ":do { /ip address remove [find interface={$vpnName}] } on-error={};\n";
        $script .= "/ip address add address={$vpnIp}/32 interface={$vpnName};\n";
        $script .= ":do { /interface wireguard peers remove [find interface={$vpnName}] } on-error={};\n";
        $script .= "/interface wireguard peers add interface={$vpnName} endpoint-address={$routerIp} endpoint-port={$wgPort} public-key=\"{$serverPubKey}\" allowed-address=0.0.0.0/0 persistent-keepalive=25s;\n";
        $script .= ":do { /ip firewall filter remove [find comment=\"Allow Remote Winbox {$vpnName}\"] } on-error={};\n";
        $script .= "/ip firewall filter add chain=input interface={$vpnName} action=accept comment=\"Allow Remote Winbox {$vpnName}\" place-before=0;\n";
        $script .= "{\n    :local r [/ip route find dst-address=0.0.0.0/0 active=yes];\n    :if ([:len \$r] > 0) do={\n        :local gw [/ip route get [:pick \$r 0] gateway];\n        :do { /ip route remove [find comment=\"VPN Route {$vpnName}\"] } on-error={};\n        /ip route add dst-address={$routerIp} gateway=\$gw comment=\"VPN Route {$vpnName}\";\n    }\n}";

        return $script;
    }

    public function setupServer(array $router): array
    {
        $api = $this->connectApi($router);
        if (!$api) {
            return ['success' => false, 'message' => 'Failed to connect to MikroTik via API'];
        }

        $poolName  = !empty($router['pool_name']) ? $router['pool_name'] : 'vpn_pool_wireguard';
        $poolRange = !empty($router['pool_range']) ? $router['pool_range'] : '172.16.12.10-172.16.12.254';

        // 1. Ensure IP Pool exists for WireGuard
        $pools = $api->comm('/ip/pool/print', ['?name' => $poolName]);
        if (!empty($pools[0]['.id'])) {
            $api->comm('/ip/pool/set', [
                '.id'    => $pools[0]['.id'],
                'ranges' => $poolRange
            ]);
        } else {
            $api->comm('/ip/pool/add', [
                'name'   => $poolName,
                'ranges' => $poolRange
            ]);
        }

        // 2. Add wg-vpn interface if not present
        $ifaces = $api->comm('/interface/wireguard/print');
        $foundKey = '';
        $wgName = 'wg-vpn';

        $hasWgVpn = false;
        if (is_array($ifaces)) {
            foreach ($ifaces as $if) {
                if (($if['name'] ?? '') === 'wg-vpn') {
                    $hasWgVpn = true;
                    break;
                }
            }
        }

        if (!$hasWgVpn) {
            $api->comm('/interface/wireguard/add', [
                'name'        => 'wg-vpn',
                'listen-port' => '51820'
            ]);
            $ifaces = $api->comm('/interface/wireguard/print');
        }

        if (!empty($ifaces)) {
            foreach ($ifaces as $iface) {
                if (isset($iface['public-key']) && !empty($iface['public-key'])) {
                    $wgName = $iface['name'] ?? 'wg-vpn';
                    $foundKey = $iface['public-key'];
                    break;
                }
            }
            if (empty($foundKey) && isset($ifaces[0]['name'])) {
                $wgName = $ifaces[0]['name'];
            }
        }

        // If public key is still empty, query specific interface detail
        if (empty($foundKey)) {
            $getDetail = $api->comm('/interface/wireguard/print', ['?name' => $wgName]);
            if (!empty($getDetail[0]['public-key'])) {
                $foundKey = $getDetail[0]['public-key'];
            }
        }

        $startIp = explode('-', $poolRange)[0] ?? '172.16.12.10';
        $parts   = explode('.', trim($startIp));
        if (count($parts) === 4) {
            $subnet    = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0/24';
            $gatewayIp = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.1/24';
        } else {
            $subnet    = '172.16.12.0/24';
            $gatewayIp = '172.16.12.1/24';
        }

        // 3. Ensure IP address assigned to wg-vpn interface
        $addresses = $api->comm('/ip/address/print', ['?interface' => $wgName]);
        if (empty($addresses)) {
            $api->comm('/ip/address/add', [
                'address'   => $gatewayIp,
                'interface' => $wgName
            ]);
        }

        // 4. Ensure Firewall NAT rule for WireGuard subnet
        $natRules = $api->comm('/ip/firewall/nat/print', ['?comment' => 'WireGuard VPN Subnet NAT']);
        if (empty($natRules)) {
            $api->comm('/ip/firewall/nat/add', [
                'chain'       => 'srcnat',
                'src-address' => $subnet,
                'action'      => 'masquerade',
                'comment'     => 'WireGuard VPN Subnet NAT'
            ]);
        }

        // 5. Ensure Firewall Filter rule allows WireGuard UDP Port 51820
        $filterRules = $api->comm('/ip/firewall/filter/print', ['?comment' => 'Allow WireGuard VPN Port 51820']);
        if (empty($filterRules)) {
            $api->comm('/ip/firewall/filter/add', [
                'chain'    => 'input',
                'protocol' => 'udp',
                'dst-port' => '51820',
                'action'   => 'accept',
                'comment'  => 'Allow WireGuard VPN Port 51820'
            ]);
        }

        $api->disconnect();

        // Update database with the public key fetched from MikroTik
        if (!empty($foundKey) && !empty($router['id'])) {
            $db = \Config\Database::connect();
            $db->table('vpn_routers')->where('id', (int)$router['id'])->update([
                'wireguard_public_key' => trim($foundKey),
                'wireguard_port'       => 51820
            ]);
        }

        return [
            'success'              => true,
            'message'              => 'MikroTik WireGuard Server Ready! Public Key Synced.',
            'wireguard_public_key' => $foundKey
        ];
    }

    public function testConnection(array $router): array
    {
        $api = $this->connectApi($router);
        if (!$api) {
            return ['success' => false, 'message' => 'Failed to connect to MikroTik WireGuard API'];
        }
        $api->disconnect();
        return ['success' => true, 'message' => 'MikroTik WireGuard API Connected Successfully!'];
    }
}
