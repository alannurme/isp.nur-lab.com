<?php

namespace App\Libraries\VpnDrivers;

use phpseclib3\Net\SSH2;

class WireguardVpsDriver implements VpnDriverInterface
{
    private function connectSsh(array $router)
    {
        $seclib_dir = ROOTPATH . 'includes/phpseclib';
        $ssh_lib    = $seclib_dir . '/Net/SSH2.php';
        
        if (file_exists($ssh_lib)) {
            set_include_path(get_include_path() . PATH_SEPARATOR . $seclib_dir);
            require_once $ssh_lib;
        }

        $port = (int)($router['api_port'] ?? $router['router_api_port'] ?? 22);
        if ($port === 8728 || $port === 15301) {
            $port = 22; // default SSH port for Linux VPS if API port was misconfigured
        }

        $ip = $router['ip_address'] ?? $router['server_ip'] ?? $router['r_ip'] ?? '';
        $user = $router['username'] ?? $router['router_username'] ?? $router['r_user'] ?? '';
        $pass = $router['password'] ?? $router['router_password'] ?? $router['r_pass'] ?? '';

        if (empty($ip) || empty($user)) {
            return null;
        }

        $ssh = new \Net_SSH2($ip, $port, 10);
        if ($ssh->login($user, $pass)) {
            return $ssh;
        }
        return null;
    }

    public function addAccount(array $router, array $accountData): array
    {
        $ssh = $this->connectSsh($router);
        if (!$ssh) {
            return ['success' => false, 'message' => 'Failed SSH Connection to Linux VPS'];
        }

        $pass      = escapeshellarg($router['password']);
        $clientPub = escapeshellarg($accountData['client_public_key'] ?? '');
        $clientIp  = escapeshellarg(($accountData['vpn_ip'] ?? '172.16.12.10') . '/32');

        if (!empty($accountData['client_public_key'])) {
            $ssh->exec("echo {$pass} | sudo -S wg set wg0 peer {$clientPub} allowed-ips {$clientIp}");
        }

        return ['success' => true, 'message' => 'WireGuard Peer added to Linux VPS'];
    }

    public function deleteAccount(array $router, array $accountData): bool
    {
        $ssh = $this->connectSsh($router);
        if (!$ssh) return false;

        $pass      = escapeshellarg($router['password']);
        $clientPub = escapeshellarg($accountData['client_public_key'] ?? '');

        if (!empty($accountData['client_public_key'])) {
            $ssh->exec("echo {$pass} | sudo -S wg set wg0 peer {$clientPub} remove");
        }

        return true;
    }

    public function generateClientScript(array $router, array $accountData): string
    {
        $routerIp     = $router['ip_address'] ?? $router['server_ip'] ?? '';
        $vpnUser      = $accountData['vpn_user'];
        $vpnIp        = $accountData['vpn_ip'];
        $clientPriv   = $accountData['client_private_key'] ?? '';
        $vpnName      = 'MikroVPN_' . $vpnUser;
        $serverPubKey = !empty($router['wireguard_public_key']) ? trim($router['wireguard_public_key']) : 'e2E73LrcAFlJfLrcoc3bUeSTk2uofkkDhFeWyt4j7E8=';
        $wgPort       = 51820;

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
        $script .= "{\n    :local r [/ip route find dst-address=0.0.0.0/0 active=yes];\n    :if ([:len \$r] > 0) do={\n        :local gw [/ip route get [:pick \$r 0] gateway];\n        :do { /ip route remove [find comment=\"VPN Route {$vpnName}\"] } on-error={};\n        /ip route add dst-address={$routerIp} gateway=\$gw comment=\"VPN Route {$vpnName}\";\n    }\n}";

        return $script;
    }

    public function setupServer(array $router): array
    {
        $ssh = $this->connectSsh($router);
        if (!$ssh) {
            return ['success' => false, 'message' => 'Failed SSH Connection to Linux VPS'];
        }

        $password = escapeshellarg($router['password']);
        $setupScript = "echo {$password} | sudo -S bash -c '
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y wireguard iptables wireguard-tools
sysctl -w net.ipv4.ip_forward=1
grep -qF \"net.ipv4.ip_forward=1\" /etc/sysctl.conf || echo \"net.ipv4.ip_forward=1\" >> /etc/sysctl.conf
mkdir -p /etc/wireguard
cd /etc/wireguard
if [ ! -f privatekey ]; then
    wg genkey | tee privatekey | wg pubkey > publickey
fi
PRIVKEY=\$(cat privatekey)
PUBKEY=\$(cat publickey)

DEF_IFACE=\$(ip route show default | awk \"{print \\\$5}\")

cat <<EOF > /etc/wireguard/wg0.conf
[Interface]
PrivateKey = \$PRIVKEY
Address = 172.16.12.1/24
ListenPort = 51820
PostUp = iptables -A FORWARD -i wg0 -j ACCEPT; iptables -t nat -A POSTROUTING -o \$DEF_IFACE -j MASQUERADE
PostDown = iptables -D FORWARD -i wg0 -j ACCEPT; iptables -t nat -D POSTROUTING -o \$DEF_IFACE -j MASQUERADE
EOF

ufw allow 51820/udp || true
iptables -A INPUT -p udp --dport 51820 -j ACCEPT || true

systemctl enable wg-quick@wg0
systemctl restart wg-quick@wg0
echo \"SERVER_PUBKEY_OUTPUT:\$PUBKEY\"
'";

        $out = $ssh->exec($setupScript);
        $serverPubKey = '';
        if (preg_match('/SERVER_PUBKEY_OUTPUT:([A-Za-z0-9+\/=]+)/', $out, $matches)) {
            $serverPubKey = trim($matches[1]);
        }

        return [
            'success' => true,
            'message' => 'Linux VPS WireGuard Server Installed & Configured Successfully!',
            'wireguard_public_key' => $serverPubKey
        ];
    }

    public function testConnection(array $router): array
    {
        $ssh = $this->connectSsh($router);
        if (!$ssh) {
            return ['success' => false, 'message' => 'SSH Connection to Linux VPS Failed! Check IP, SSH Port, and Password.'];
        }
        return ['success' => true, 'message' => 'Linux VPS SSH Connection Successful!'];
    }
}
