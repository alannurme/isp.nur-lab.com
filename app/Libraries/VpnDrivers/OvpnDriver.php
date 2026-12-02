<?php

namespace App\Libraries\VpnDrivers;

class OvpnDriver implements VpnDriverInterface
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
            return ['success' => false, 'message' => 'Failed to connect to MikroTik OpenVPN Server API'];
        }

        $vpnUser = $accountData['vpn_user'];
        $vpnPass = $accountData['vpn_pass'];
        $vpnIp   = $accountData['vpn_ip'];

        $targetProfile = 'vpn_profile';
        $ovpnServer = $api->comm('/interface/ovpn-server/server/print');
        if (!empty($ovpnServer[0]['default-profile'])) {
            $targetProfile = $ovpnServer[0]['default-profile'];
        } elseif (!empty($router['profile'])) {
            $targetProfile = $router['profile'];
        }

        // Check/remove duplicate secret if already existing
        $existingSecret = $api->comm('/ppp/secret/print', ['?name' => $vpnUser]);
        if (!empty($existingSecret[0]['.id'])) {
            $api->comm('/ppp/secret/remove', ['.id' => $existingSecret[0]['.id']]);
        }

        // Limit to 1 session (one-session-per-host)
        $res = $api->comm('/ppp/secret/add', [
            'name'           => $vpnUser,
            'password'       => $vpnPass,
            'service'        => 'ovpn',
            'profile'        => $targetProfile,
            'local-address'  => '172.16.10.1',
            'remote-address' => $vpnIp,
            'limit-bytes-in' => 0
        ]);

        if (isset($res[0]['type']) && $res[0]['type'] === '!trap') {
            $api->comm('/ppp/secret/add', [
                'name'           => $vpnUser,
                'password'       => $vpnPass,
                'service'        => 'ovpn',
                'local-address'  => '172.16.10.1',
                'remote-address' => $vpnIp
            ]);
        }

        $api->disconnect();
        return ['success' => true, 'message' => 'OpenVPN Account created on MikroTik'];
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

        $script = "/interface ovpn-client remove [find name={$vpnName}]\n";
        $script .= "/interface ovpn-client add connect-to={$routerIp} port=1194 mode=ip user={$vpnUser} password={$vpnPass} name={$vpnName} disabled=no add-default-route=no\n";
        $script .= "{\n    :local r [/ip route find dst-address=0.0.0.0/0 active=yes];\n    :if ([:len \$r] > 0) do={\n        :local gw [/ip route get [:pick \$r 0] gateway];\n        :do { /ip route remove [find comment=\"VPN Route {$vpnName}\"] } on-error={};\n        /ip route add dst-address={$routerIp} gateway=\$gw comment=\"VPN Route {$vpnName}\";\n    }\n}";

        return $script;
    }

    public function setupServer(array $router): array
    {
        $api = $this->connectApi($router);
        if (!$api) {
            return ['success' => false, 'message' => 'Failed to connect to MikroTik via API'];
        }

        $poolName  = !empty($router['pool_name']) ? $router['pool_name'] : 'vpn_pool_ovpn';
        $poolRange = !empty($router['pool_range']) ? $router['pool_range'] : '172.16.10.10-172.16.10.254';
        
        $startIp = explode('-', $poolRange)[0] ?? '172.16.10.10';
        $parts   = explode('.', trim($startIp));
        if (count($parts) === 4) {
            $subnet    = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0/24';
            $gatewayIp = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.1';
        } else {
            $subnet    = '172.16.10.0/24';
            $gatewayIp = '172.16.10.1';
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

        // 2. Ensure PPP Profile with local-address and remote-address pool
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

        // 3. Enable OVPN Server
        $ovpnParams = [
            'enabled'         => 'yes',
            'port'            => '1194',
            'mode'            => 'ip',
            'default-profile' => 'vpn_profile'
        ];
        $res = $api->comm('/interface/ovpn-server/server/set', $ovpnParams);
        if (isset($res[0]['type']) && $res[0]['type'] === '!trap') {
            // Attempt with require-client-certificate=no if ROS 7 requires it
            $ovpnParams['require-client-certificate'] = 'no';
            $api->comm('/interface/ovpn-server/server/set', $ovpnParams);
        }

        // 4. Ensure NAT Masquerade rule exists for OVPN Subnet
        $natRules = $api->comm('/ip/firewall/nat/print', ['?comment' => 'OpenVPN Subnet NAT']);
        if (empty($natRules)) {
            $api->comm('/ip/firewall/nat/add', [
                'chain'       => 'srcnat',
                'src-address' => $subnet,
                'action'      => 'masquerade',
                'comment'     => 'OpenVPN Subnet NAT'
            ]);
        }

        // 5. Ensure Firewall Filter rule allows OVPN Port 1194
        $filterRules = $api->comm('/ip/firewall/filter/print', ['?comment' => 'Allow OpenVPN Port 1194']);
        if (empty($filterRules)) {
            $api->comm('/ip/firewall/filter/add', [
                'chain'    => 'input',
                'protocol' => 'tcp',
                'dst-port' => '1194',
                'action'   => 'accept',
                'comment'  => 'Allow OpenVPN Port 1194'
            ]);
        }

        $api->disconnect();
        return ['success' => true, 'message' => 'OpenVPN Server configured successfully with IP Pool & NAT Masquerade!'];
    }

    public function testConnection(array $router): array
    {
        $api = $this->connectApi($router);
        if (!$api) {
            return ['success' => false, 'message' => 'Failed to connect to MikroTik OVPN API'];
        }
        $api->disconnect();
        return ['success' => true, 'message' => 'OpenVPN Server MikroTik API Connected Successfully!'];
    }
}
