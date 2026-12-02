<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class VpnRouters extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        if (!$this->db) {
            $this->db = \Config\Database::connect();
        }
    }

    public function index()
    {
        $session = session();
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (!session('admin_logged_in') && empty($_SESSION['admin_logged_in'])) { return redirect()->to('/login')->with('error', 'Please log in as Super Admin first.'); } $_SESSION['admin_logged_in'] = session('admin_logged_in') ?? $_SESSION['admin_logged_in'];
        $_SESSION['admin_role'] = session('admin_role') ?? $_SESSION['admin_role'] ?? 'superadmin';
        $_SESSION['admin_username'] = session('admin_username') ?? $_SESSION['admin_username'] ?? 'admin';
        $_SESSION['admin_id'] = session('admin_id') ?? $_SESSION['admin_id'] ?? 1;

        $file = APPPATH . 'Views/admin/vpn_routers.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['error' => 'VPN Routers view file not found']);
    }

    public function manage()
    {
        if (!$this->db) {
            $this->db = \Config\Database::connect();
        }

        $request = $this->request;
        $action  = $request->getGet('action') ?? '';

        if ($action === 'add' && $request->is('post')) {
            $server_type = $request->getPost('server_type') ?? 'mikrotik';
            $this->db->table('vpn_routers')->insert([
                'name'       => $request->getPost('name'),
                'ip_address' => $request->getPost('ip_address'),
                'username'   => $request->getPost('username'),
                'password'   => $request->getPost('password'),
                'api_port'   => (int)$request->getPost('api_port'),
                'vpn_type'   => $server_type === 'vps' ? 'vps' : 'wireguard',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            $msg = $server_type === 'vps' ? 'VPS Added Successfully' : 'MikroTik Router Added';
            return redirect()->to(base_url('admin/vpn/routers?msg=' . urlencode($msg)));
        }

        if ($action === 'edit' && $request->is('post')) {
            $updateData = [
                'name'       => $request->getPost('name'),
                'ip_address' => $request->getPost('ip_address'),
                'username'   => $request->getPost('username'),
                'password'   => $request->getPost('password'),
                'api_port'   => (int)$request->getPost('api_port')
            ];
            if ($request->getPost('wireguard_public_key') !== null) {
                $updateData['wireguard_public_key'] = trim($request->getPost('wireguard_public_key'));
            }
            $this->db->table('vpn_routers')
                ->where('id', (int)$request->getPost('id'))
                ->update($updateData);
            return redirect()->to(base_url('admin/vpn/routers?msg=' . urlencode('Router Updated')));
        }

        if ($action === 'delete' && $request->getGet('id') !== null) {
            $this->db->table('vpn_routers')
                ->where('id', (int)$request->getGet('id'))
                ->delete();
            return redirect()->to(base_url('admin/vpn/routers?msg=' . urlencode('Router Deleted')));
        }

        return redirect()->to(base_url('admin/vpn/routers'));
    }

    public function setupServer()
    {
        if (!$this->db) {
            $this->db = \Config\Database::connect();
        }

        $request   = $this->request;
        $routerId  = (int)($request->getPost('router_id') ?? $request->getGet('router_id'));
        $poolName  = $request->getPost('pool_name') ?? 'vpn_pool_ovpn';
        $poolRange = $request->getPost('pool_range') ?? '172.16.10.10-172.16.10.254';
        $vpnType   = strtolower($request->getPost('vpn_type') ?? 'ovpn');

        if (!$routerId) {
            return redirect()->to(base_url('admin/vpn/routers?error=' . urlencode('Invalid Router ID')));
        }

        $router = $this->db->table('vpn_routers')->where('id', $routerId)->get()->getRowArray();
        if (!$router) {
            return redirect()->to(base_url('admin/vpn/routers?error=' . urlencode('Router not found')));
        }

        // Ensure vpn_type, pool_name & pool_range columns exist
        try {
            $this->db->query("ALTER TABLE vpn_routers ADD COLUMN IF NOT EXISTS vpn_type VARCHAR(50) NULL");
            $this->db->query("ALTER TABLE vpn_routers ADD COLUMN IF NOT EXISTS pool_name VARCHAR(100) NULL");
            $this->db->query("ALTER TABLE vpn_routers ADD COLUMN IF NOT EXISTS pool_range VARCHAR(100) NULL");
        } catch (\Throwable $e) {}

        // Save vpn_type, pool_name and pool_range to router record
        $this->db->table('vpn_routers')->where('id', $routerId)->update([
            'vpn_type'   => $vpnType,
            'pool_name'  => $poolName,
            'pool_range' => $poolRange
        ]);

        // Delegate server setup to VpnDriverFactory
        $updatedRouter = array_merge($router, [
            'vpn_type'   => $vpnType,
            'pool_name'  => $poolName,
            'pool_range' => $poolRange
        ]);

        $driver = \App\Libraries\VpnDrivers\VpnDriverFactory::getDriver($updatedRouter);
        $result = $driver->setupServer($updatedRouter);

        if (!empty($result['wireguard_public_key'])) {
            $this->db->table('vpn_routers')->where('id', $routerId)->update([
                'wireguard_public_key' => trim($result['wireguard_public_key']),
                'wireguard_port'       => 51820
            ]);
        }

        if (empty($result['success'])) {
            return redirect()->to(base_url('admin/vpn/routers?error=' . urlencode($result['message'] ?? 'Setup failed')));
        }

        return redirect()->to(base_url('admin/vpn/routers?msg=' . urlencode($result['message'] ?? 'VPN Server setup successfully!')));
    }

    public function testRouter($id = null)
    {
        if (!$this->db) {
            $this->db = \Config\Database::connect();
        }

        $id = (int)($id ?? $this->request->getGet('id'));
        if (!$id) {
            return $this->response->setBody("Error: Missing or invalid Router/VPS ID");
        }

        $router = $this->db->table('vpn_routers')->where('id', $id)->get()->getRowArray();
        if (!$router) {
            return $this->response->setBody("Error: Server not found in database");
        }

        $is_vps = (($router['vpn_type'] ?? '') === 'vps');

        if ($is_vps) {
            echo "⚡ Testing VPS Cloud Server (Linux) at {$router['ip_address']}:{$router['api_port']}...\n";
            echo "--------------------------------------------------\n";
            
            // 1. Port Open / Socket Check
            $startTime = microtime(true);
            $connection = @fsockopen($router['ip_address'], (int)$router['api_port'], $errno, $errstr, 4);
            $latency = round((microtime(true) - $startTime) * 1000, 2);

            if (is_resource($connection)) {
                fclose($connection);
                echo "✅ Connection Successful!\n";
                echo "Server Type: VPS (Linux Cloud Server)\n";
                echo "IP Address: {$router['ip_address']}\n";
                echo "SSH Port: {$router['api_port']}\n";
                echo "Management User: {$router['username']}\n";
                echo "Response Latency: {$latency} ms\n";
                echo "SSH Socket Status: OPEN & REACHABLE 🚀\n";
            } else {
                echo "❌ Connection Failed!\n";
                echo "Unable to reach VPS SSH port {$router['api_port']} on {$router['ip_address']}.\n";
                echo "Error: $errstr ($errno)\n";
                echo "Troubleshooting:\n";
                echo "- Verify VPS IP is correct and active\n";
                echo "- Ensure SSH service is running on port {$router['api_port']}\n";
                echo "- Check Firewall / Security Groups (allow TCP port {$router['api_port']})\n";
            }
            exit;
        }

        if (!class_exists('RouterosAPI')) {
            require_once ROOTPATH . 'includes/RouterosAPI.php';
        }

        $api = new \RouterosAPI();
        $api->port = (int)($router['api_port'] ?? 8728);

        echo "Connecting to Mikrotik Router at {$router['ip_address']}:{$api->port}...\n";

        if ($api->connect($router['ip_address'], $router['username'], $router['password'])) {
            echo "✅ Connection Successful!\n";
            $identity = $api->comm("/system/identity/print");
            if (isset($identity[0]['name'])) {
                echo "Router Identity: " . $identity[0]['name'] . "\n";
            }
            $resource = $api->comm("/system/resource/print");
            if (isset($resource[0])) {
                echo "Board Name: " . ($resource[0]['board-name'] ?? 'N/A') . "\n";
                echo "RouterOS Version: " . ($resource[0]['version'] ?? 'N/A') . "\n";
                echo "Uptime: " . ($resource[0]['uptime'] ?? 'N/A') . "\n";
                echo "CPU Load: " . ($resource[0]['cpu-load'] ?? 0) . "%\n";
                echo "Free Memory: " . (round(($resource[0]['free-memory'] ?? 0) / 1024 / 1024, 2)) . " MB\n";
            }
            $api->disconnect();
        } else {
            echo "❌ Connection Failed! Unable to connect to Mikrotik API.\nCheck IP address, API port, and credentials.";
        }
        exit;
    }

    public function setupVps()
    {
        if (!$this->db) {
            $this->db = \Config\Database::connect();
        }

        $id = (int)($this->request->getGet('id') ?? $this->request->getPost('id') ?? 0);
        if (!$id) {
            return $this->response->setBody("Error: Missing VPS Server ID");
        }

        $router = $this->db->table('vpn_routers')->where('id', $id)->get()->getRowArray();
        if (!$router) {
            return $this->response->setBody("Error: VPS Server not found in database");
        }

        echo "🚀 Starting Automated WireGuard Setup on VPS ({$router['ip_address']})...\n";
        echo "--------------------------------------------------\n";

        // Check if phpseclib is available and set include path
        $seclib_dir = ROOTPATH . 'includes/phpseclib';
        $ssh_lib    = $seclib_dir . '/Net/SSH2.php';
        if (!file_exists($ssh_lib)) {
            echo "❌ phpseclib library file not found at includes/phpseclib/Net/SSH2.php";
            exit;
        }

        set_include_path(get_include_path() . PATH_SEPARATOR . $seclib_dir);
        require_once $ssh_lib;

        $ssh = new \Net_SSH2($router['ip_address'], (int)($router['api_port'] ?? 22), 10);
        if (!$ssh->login($router['username'], $router['password'])) {
            echo "❌ SSH Login Failed!\nCheck username/password or SSH port ({$router['api_port']}) for {$router['ip_address']}.";
            exit;
        }

        echo "✅ Connected to VPS via SSH!\nRunning WireGuard auto-configuration commands...\n\n";

        echo "Creating WireGuard configuration file (/etc/wireguard/wg0.conf) and generating server keys...\n";
        
        $password = escapeshellarg($router['password']);
        $setup_script = "echo {$password} | sudo -S bash -c '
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

        $out = $ssh->exec($setup_script);
        echo $out . "\n";

        $server_pubkey = '';
        if (preg_match('/SERVER_PUBKEY_OUTPUT:([A-Za-z0-9+\/=]+)/', $out, $matches)) {
            $server_pubkey = trim($matches[1]);
        }

        // Auto update pool_range and wireguard_public_key for VPS in DB
        $update_data = [
            'pool_range' => '172.16.12.10-172.16.12.254'
        ];
        if (!empty($server_pubkey)) {
            $update_data['wireguard_public_key'] = $server_pubkey;
        }

        $this->db->table('vpn_routers')
            ->where('id', $id)
            ->update($update_data);

        echo "\n🎉 WireGuard Server environment successfully installed and configured on VPS!\n";
        if (!empty($server_pubkey)) {
            echo "Server WireGuard Public Key: {$server_pubkey}\n";
        }
        echo "IP Pool Range set to: 172.16.12.10-172.16.12.254\n";
        echo "Status: READY FOR WIREGUARD VPN CONNECTIONS 🚀";
        exit;
    }
}
