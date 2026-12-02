<?php

namespace App\Libraries\VpnDrivers;

class L2tpDriver implements VpnDriverInterface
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
            return ['success' => false, 'message' => 'Failed to connect to MikroTik L2TP Server API'];
        }

        $vpnUser = $accountData['vpn_user'];
        $vpnPass = $accountData['vpn_pass'];
        $vpnIp   = $accountData['vpn_ip'];

        // Check profile or set default 'vpn_profile'
        $targetProfile = 'vpn_profile';
        $profiles = $api->comm('/ppp/profile/print', ['?name' => $targetProfile]);
        if (empty($profiles)) {
            // Ensure vpn_profile exists on server
            $api->comm('/ppp/profile/add', [
                'name'           => $targetProfile,
                'local-address'  => '172.16.11.1',
                'change-tcp-mss' => 'yes'
            ]);
        }

        // Enable L2TP server auto-check
        $api->comm('/interface/l2tp-server/server/set', [
            'enabled'         => 'yes',
            'default-profile' => $targetProfile
        ]);

        // Remove existing secret if re-buying/renewing to prevent duplicate error
        $existingSecret = $api->comm('/ppp/secret/print', ['?name' => $vpnUser]);
        if (!empty($existingSecret[0]['.id'])) {
            $api->comm('/ppp/secret/remove', ['.id' => $existingSecret[0]['.id']]);
        }

        // L2TP PPP secret add with server profile & local-address gateway
        $res = $api->comm('/ppp/secret/add', [
            'name'           => $vpnUser,
            'password'       => $vpnPass,
            'service'        => 'any',
            'profile'        => $targetProfile,
            'local-address'  => '172.16.11.1',
            'remote-address' => $vpnIp
        ]);

        if (isset($res[0]['type']) && $res[0]['type'] === '!trap') {
            $api->comm('/ppp/secret/add', [
                'name'           => $vpnUser,
                'password'       => $vpnPass,
                'service'        => 'any',
                'local-address'  => '172.16.11.1',
                'remote-address' => $vpnIp
            ]);
        }

        $api->disconnect();
        return ['success' => true, 'message' => 'L2TP Account created on MikroTik'];
    }

    public function deleteAccount(array $router, array $accountData): bool
    {
        $api = $this->connectApi($router);
        if (!$api) return false;

        $vpnUser = $accountData['vpn_user'];
        
        $secret = $api->comm('/ppp/secret/print', ['?name' => $vpnUser]);
        if (isset($secret[0]['.id'])) {
            $api->comm('/ppp/secret/remove', ['.id' => $secret[0]['.id']]);
        }

        $active = $api->comm('/ppp/active/print', ['?name' => $vpnUser]);
        if (isset($active[0]['.id'])) {
            $api->comm('/ppp/active/remove', ['.id' => $active[0]['.id']]);
        }

        $api->disconnect();
        return true;
    }

    public function generateClientScript(array $router, array $accountData): string
    {
        $routerIp = $router['ip_address'] ?? $router['server_ip'] ?? '';
        $vpnUser  = $accountData['vpn_user'];
        $vpnPass  = $accountData['vpn_pass'];
        $vpnName  = 'MikroVPN_' . $vpnUser;

        // Fetch IPsec Secret from server config if available
        $useIpsec    = 'yes';
        $ipsecSecret = '12345678';
        $api = $this->connectApi($router);
        if ($api) {
            $l2tpServer = $api->comm('/interface/l2tp-server/server/print');
            if (!empty($l2tpServer[0])) {
                $srvUseIpsec = strtolower($l2tpServer[0]['use-ipsec'] ?? 'yes');
                if ($srvUseIpsec === 'no') {
                    $useIpsec = 'no';
                } else {
                    $useIpsec = 'yes';
                    if (!empty($l2tpServer[0]['ipsec-secret'])) {
                        $ipsecSecret = $l2tpServer[0]['ipsec-secret'];
                    }
                }
            }
            $api->disconnect();
        }

        $script  = "/interface l2tp-client remove [find name={$vpnName}]\n";
        $script .= "# Option 1: Standard L2TP with IPSec (Default)\n";
        $script .= "/interface l2tp-client add connect-to={$routerIp} user={$vpnUser} password={$vpnPass} name={$vpnName} use-ipsec=yes ipsec-secret=\"{$ipsecSecret}\" allow=mschap2,mschap1,pap,chap disabled=no add-default-route=no\n\n";
        $script .= "# Option 2: Run this below ONLY if Option 1 shows 'disconnected' (If ISP blocks UDP 500/4500/IPSec):\n";
        $script .= "# /interface l2tp-client set [find name={$vpnName}] use-ipsec=no\n\n";
        $script .= "{\n    :local r [/ip route find dst-address=0.0.0.0/0 active=yes];\n    :if ([:len \$r] > 0) do={\n        :local gw [/ip route get [:pick \$r 0] gateway];\n        :do { /ip route remove [find comment=\"VPN Route {$vpnName}\"] } on-error={};\n        /ip route add dst-address={$routerIp} gateway=\$gw comment=\"VPN Route {$vpnName}\";\n    }\n}";

        return $script;
    }

    public function setupServer(array $router): array
    {
        $api = $this->connectApi($router);
        if (!$api) {
            return ['success' => false, 'message' => 'Failed to connect to MikroTik via API'];
        }

        $poolName  = !empty($router['pool_name']) ? $router['pool_name'] : 'vpn_pool_l2tp';
        $poolRange = !empty($router['pool_range']) ? $router['pool_range'] : '172.16.11.10-172.16.11.254';
        
        $startIp = explode('-', $poolRange)[0] ?? '172.16.11.10';
        $parts   = explode('.', trim($startIp));
        if (count($parts) === 4) {
            $subnet    = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0/24';
            $gatewayIp = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.1';
        } else {
            $subnet    = '172.16.11.0/24';
            $gatewayIp = '172.16.11.1';
        }

        // 1. Ensure IP Pool exists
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

        // 2. Create or Update vpn_profile PPP profile with local-address & remote-address
        $profiles = $api->comm('/ppp/profile/print', ['?name' => 'vpn_profile']);
        if (empty($profiles)) {
            $api->comm('/ppp/profile/add', [
                'name'           => 'vpn_profile',
                'local-address'  => $gatewayIp,
                'remote-address' => $poolName,
                'only-one'       => 'yes',
                'change-tcp-mss' => 'yes'
            ]);
        } else {
            $api->comm('/ppp/profile/set', [
                '.id'            => $profiles[0]['.id'],
                'local-address'  => $gatewayIp,
                'remote-address' => $poolName,
                'only-one'       => 'yes',
                'change-tcp-mss' => 'yes'
            ]);
        }

        // 3. Enable L2TP Server with IPSec Secret
        $api->comm('/interface/l2tp-server/server/set', [
            'enabled'         => 'yes',
            'use-ipsec'       => 'yes',
            'ipsec-secret'    => '12345678',
            'default-profile' => 'vpn_profile'
        ]);

        // 4. Add Firewall NAT Masquerade rule for L2TP subnet
        $natRules = $api->comm('/ip/firewall/nat/print', ['?comment' => 'L2TP VPN Subnet NAT']);
        if (empty($natRules)) {
            $api->comm('/ip/firewall/nat/add', [
                'chain'       => 'srcnat',
                'src-address' => $subnet,
                'action'      => 'masquerade',
                'comment'     => 'L2TP VPN Subnet NAT'
            ]);
        }

        // 5. Firewall Filter Allow L2TP & IPSec Ports (UDP 500, 4500, 1701)
        $filterRules = $api->comm('/ip/firewall/filter/print', ['?comment' => 'Allow L2TP & IPSec Ports']);
        if (empty($filterRules)) {
            $api->comm('/ip/firewall/filter/add', [
                'chain'    => 'input',
                'protocol' => 'udp',
                'dst-port' => '500,4500,1701',
                'action'   => 'accept',
                'comment'  => 'Allow L2TP & IPSec Ports'
            ]);
        }

        $api->disconnect();
        return ['success' => true, 'message' => 'L2TP Server configured successfully on MikroTik with IPSec enabled!'];
    }

    public function testConnection(array $router): array
    {
        $api = $this->connectApi($router);
        if (!$api) {
            return ['success' => false, 'message' => 'Failed to connect to MikroTik L2TP API'];
        }
        $api->disconnect();
        return ['success' => true, 'message' => 'L2TP Server MikroTik API Connected Successfully!'];
    }
}
