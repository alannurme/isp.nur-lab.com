<?php

namespace App\Libraries\VpnDrivers;

class PptpDriver implements VpnDriverInterface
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
            return ['success' => false, 'message' => 'Failed to connect to MikroTik PPTP Server API'];
        }

        $vpnUser = $accountData['vpn_user'];
        $vpnPass = $accountData['vpn_pass'];
        $vpnIp   = $accountData['vpn_ip'];

        $targetProfile = 'vpn_profile';
        $pptpServer = $api->comm('/interface/pptp-server/server/print');
        if (!empty($pptpServer[0]['default-profile'])) {
            $targetProfile = $pptpServer[0]['default-profile'];
        } elseif (!empty($router['profile'])) {
            $targetProfile = $router['profile'];
        }

        $res = $api->comm('/ppp/secret/add', [
            'name'           => $vpnUser,
            'password'       => $vpnPass,
            'service'        => 'pptp',
            'profile'        => $targetProfile,
            'local-address'  => '172.16.13.1',
            'remote-address' => $vpnIp
        ]);

        if (isset($res[0]['type']) && $res[0]['type'] === '!trap') {
            $api->comm('/ppp/secret/add', [
                'name'           => $vpnUser,
                'password'       => $vpnPass,
                'service'        => 'pptp',
                'local-address'  => '172.16.13.1',
                'remote-address' => $vpnIp
            ]);
        }

        $api->disconnect();
        return ['success' => true, 'message' => 'PPTP Account created on MikroTik'];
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

        $script = "/interface pptp-client remove [find name={$vpnName}]\n";
        $script .= "/interface pptp-client add connect-to={$routerIp} user={$vpnUser} password={$vpnPass} name={$vpnName} disabled=no add-default-route=no\n";
        $script .= "{\n    :local r [/ip route find dst-address=0.0.0.0/0 active=yes];\n    :if ([:len \$r] > 0) do={\n        :local gw [/ip route get [:pick \$r 0] gateway];\n        :do { /ip route remove [find comment=\"VPN Route {$vpnName}\"] } on-error={};\n        /ip route add dst-address={$routerIp} gateway=\$gw comment=\"VPN Route {$vpnName}\";\n    }\n}";

        return $script;
    }

    public function setupServer(array $router): array
    {
        $api = $this->connectApi($router);
        if (!$api) {
            return ['success' => false, 'message' => 'Failed to connect to MikroTik via API'];
        }

        $poolName  = !empty($router['pool_name']) ? $router['pool_name'] : 'vpn_pool_pptp';
        $poolRange = !empty($router['pool_range']) ? $router['pool_range'] : '172.16.13.10-172.16.13.254';
        
        $startIp = explode('-', $poolRange)[0] ?? '172.16.13.10';
        $parts   = explode('.', trim($startIp));
        if (count($parts) === 4) {
            $subnet    = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0/24';
            $gatewayIp = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.1';
        } else {
            $subnet    = '172.16.13.0/24';
            $gatewayIp = '172.16.13.1';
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

        // 2. Ensure PPP Profile with local-address & remote-address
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

        // 3. Enable PPTP Server
        $api->comm('/interface/pptp-server/server/set', [
            'enabled'         => 'yes',
            'default-profile' => 'vpn_profile'
        ]);

        // 4. Ensure NAT Masquerade rule exists for PPTP Subnet
        $natRules = $api->comm('/ip/firewall/nat/print', ['?comment' => 'PPTP VPN Subnet NAT']);
        if (empty($natRules)) {
            $api->comm('/ip/firewall/nat/add', [
                'chain'       => 'srcnat',
                'src-address' => $subnet,
                'action'      => 'masquerade',
                'comment'     => 'PPTP VPN Subnet NAT'
            ]);
        }

        // 5. Ensure Firewall Filter rule allows PPTP TCP Port 1723
        $filterRules = $api->comm('/ip/firewall/filter/print', ['?comment' => 'Allow PPTP Port 1723']);
        if (empty($filterRules)) {
            $api->comm('/ip/firewall/filter/add', [
                'chain'    => 'input',
                'protocol' => 'tcp',
                'dst-port' => '1723',
                'action'   => 'accept',
                'comment'  => 'Allow PPTP Port 1723'
            ]);
        }

        $api->disconnect();
        return ['success' => true, 'message' => 'PPTP Server configured successfully on MikroTik!'];
    }

    public function testConnection(array $router): array
    {
        $api = $this->connectApi($router);
        if (!$api) {
            return ['success' => false, 'message' => 'Failed to connect to MikroTik PPTP API'];
        }
        $api->disconnect();
        return ['success' => true, 'message' => 'PPTP Server MikroTik API Connected Successfully!'];
    }
}
