<?php
// company/vpn_buy_package.php — Buy VPN using Wallet Balance (Native company panel redirect)
if (session_status() === PHP_SESSION_NONE) session_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';

if (!isset($_SESSION['real_customer_id'])) { 
    if (isset($_SESSION['company_user_id'])) {
        $_SESSION['real_customer_id'] = $_SESSION['company_user_id'];
    } else {
        if (function_exists('base_url')) {
            header("Location: " . base_url('company/login'));
        } else {
            header("Location: ../index.php"); 
        }
        exit; 
    }
}

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(ROOTPATH . 'includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

$db = Database::getInstance()->getPdo();

if (file_exists($project_root . 'includes/RouterosAPI.php')) {
    require_once $project_root . 'includes/RouterosAPI.php';
} elseif (file_exists($project_root . 'backup/includes/RouterosAPI.php')) {
    require_once $project_root . 'backup/includes/RouterosAPI.php';
}

if (file_exists($project_root . 'company/includes/vpn_helpers.php')) {
    require_once $project_root . 'company/includes/vpn_helpers.php';
} elseif (file_exists($project_root . 'backup/company/includes/vpn_helpers.php')) {
    require_once $project_root . 'backup/company/includes/vpn_helpers.php';
} elseif (file_exists(APPPATH . 'Helpers/vpn_helper.php')) {
    require_once APPPATH . 'Helpers/vpn_helper.php';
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

$real_cid   = (int)$_SESSION['real_customer_id'];
$vpn_id     = (int)($_GET['vpn_id'] ?? 0);
$package_id = (int)($_GET['id'] ?? 0);

if (!$package_id) {
    $redirect_url = function_exists('base_url') ? base_url('company/vpn/dashboard?error=' . urlencode("Invalid package.")) : "vpn_dashboard.php?error=" . urlencode("Invalid package.");
    header("Location: " . $redirect_url); 
    exit;
}

// Fetch Package
$stmt = $db->prepare("SELECT * FROM vpn_packages WHERE id = ?");
$stmt->execute([$package_id]);
$package = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$package) { 
    $redirect_url = function_exists('base_url') ? base_url('company/vpn/dashboard?error=' . urlencode("Package not found.")) : "vpn_dashboard.php?error=" . urlencode("Package not found.");
    header("Location: " . $redirect_url); 
    exit; 
}

// Fetch Customer + Balance
$stmt = $db->prepare("SELECT * FROM vpn_customers WHERE id = ?");
$stmt->execute([$real_cid]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$customer) { 
    $redirect_url = function_exists('base_url') ? base_url('company/login') : "../index.php";
    header("Location: " . $redirect_url); 
    exit; 
}

$balance = (float)($customer['balance'] ?? 0);
$price   = (float)$package['price'];
if (!empty($package['offer_price']) && (float)$package['offer_price'] > 0) {
    $price = (float)$package['offer_price'];
}
$days    = (int)($package['duration_days'] ?? 30);

// Add extra ports cost if renewing
if ($vpn_id > 0) {
    $stmt_extra = $db->prepare("SELECT COUNT(*) FROM vpn_port_forwards WHERE vpn_id = ? AND is_extra = 1");
    $stmt_extra->execute([$vpn_id]);
    $extra_ports = (int)$stmt_extra->fetchColumn();

    $stmt_all = $db->prepare("SELECT COUNT(*) FROM vpn_port_forwards WHERE vpn_id = ?");
    $stmt_all->execute([$vpn_id]);
    $total_ports = (int)$stmt_all->fetchColumn();

    if ($extra_ports === 0 && $total_ports > 2) {
        $extra_ports = $total_ports - 2;
    }

    $price += ($extra_ports * 50);
}

// Balance check
if ($balance < $price) {
    $needed = $price - $balance;
    $err_msg = "Insufficient Balance! Your balance is ৳" . number_format($balance, 2) .
               ", but ৳" . number_format($price, 2) . " is required. " .
               "Please add ৳" . number_format($needed, 2) . " to your wallet.";
    $redirect_url = function_exists('base_url') ? base_url('company/vpn/wallet?error=' . urlencode($err_msg)) : "vpn_wallet.php?error=" . urlencode($err_msg);
    header("Location: " . $redirect_url);
    exit;
}

// Deduct balance immediately
$db->prepare("UPDATE vpn_customers SET balance = balance - ? WHERE id = ? AND balance >= ?")
   ->execute([$price, $real_cid, $price]);

// Verify deduction was successful
$check = $db->prepare("SELECT balance FROM vpn_customers WHERE id = ?");
$check->execute([$real_cid]);
$new_balance = (float)$check->fetchColumn();

if ($new_balance > $balance - $price + 0.01) {
    $redirect_url = function_exists('base_url') ? base_url('company/vpn/wallet?error=' . urlencode("Balance deduction failed. Please try again.")) : "vpn_wallet.php?error=" . urlencode("Balance deduction failed. Please try again.");
    header("Location: " . $redirect_url);
    exit;
}

// RENEWAL
if ($vpn_id > 0) {
    $stmt_vpn = $db->prepare("SELECT v.*, r.ip_address, r.username as r_user, r.password as r_pass, r.api_port
                               FROM vpn_accounts v JOIN vpn_routers r ON v.router_id = r.id WHERE v.id = ?");
    $stmt_vpn->execute([$vpn_id]);
    $vpn = $stmt_vpn->fetch(PDO::FETCH_ASSOC);

    if (!$vpn) {
        $db->prepare("UPDATE vpn_customers SET balance = balance + ? WHERE id = ?")->execute([$price, $real_cid]);
        $redirect_url = function_exists('base_url') ? base_url('company/vpn/dashboard?error=' . urlencode("VPN account not found.")) : "vpn_dashboard.php?error=" . urlencode("VPN account not found.");
        header("Location: " . $redirect_url); 
        exit;
    }

    $base       = strtotime($vpn['expiry_date']) > time() ? strtotime($vpn['expiry_date']) : time();
    $new_expiry = date('Y-m-d H:i:s', strtotime("+$days days", $base));

    $db->prepare("UPDATE vpn_accounts SET expiry_date = ?, package_id = ? WHERE id = ?")
       ->execute([$new_expiry, $package_id, $vpn_id]);

    // MikroTik update
    if (class_exists('RouterosAPI')) {
        $api = new RouterosAPI();
        $api->port = $vpn['api_port'];
        if ($api->connect($vpn['ip_address'], $vpn['r_user'], $vpn['r_pass'])) {
            $find = $api->comm("/ppp/secret/print", ["?name" => $vpn['vpn_user']]);
            if (isset($find[0]['.id'])) {
                $api->comm("/ppp/secret/set", [".id" => $find[0]['.id'], "disabled" => "no", "profile" => "vpn_profile"]);
            }
            $api->disconnect();
        }
    }

    // Save payment record
    $db->prepare("INSERT INTO vpn_payments (customer_id, amount, package_name, invoice_id, status) VALUES (?, ?, ?, ?, 'COMPLETED')")
       ->execute([$real_cid, $price, $package['name'], 'WALLET-' . uniqid()]);

    if (function_exists('awardReferralCommission')) {
        awardReferralCommission($db, $real_cid, $price, "VPN Renewal: " . $package['name']);
    }

    // Wallet transaction log
    $db->prepare("INSERT INTO vpn_wallet_transactions (customer_id, type, amount, description) VALUES (?, 'renewal', ?, ?)")
       ->execute([$real_cid, $price, 'VPN Renewal: ' . $package['name'] . ' (' . $days . ' days)']);

    if (isset($_SESSION['real_customer_id']) && $_SESSION['real_customer_id'] == $real_cid) {
        $_SESSION['active_vpn_id_' . $real_cid] = $vpn_id;
    }

    $succ_msg = "✅ Renewal successful! New Expiry: " . date('M d, Y', strtotime($new_expiry));
    $redirect_url = function_exists('base_url') ? base_url('company/vpn/dashboard?msg=' . urlencode($succ_msg)) : "vpn_dashboard.php?msg=" . urlencode($succ_msg);
    header("Location: " . $redirect_url);
    exit;
}

// NEW VPN PROVISION
$router = null;
$req_router_id = intval($_POST['router_id'] ?? $_GET['router_id'] ?? 0);

if (!empty($package['router_id'])) {
    $stmt_r = $db->prepare("SELECT * FROM vpn_routers WHERE id = ?");
    $stmt_r->execute([$package['router_id']]);
    $router = $stmt_r->fetch(PDO::FETCH_ASSOC);
}
if (empty($router) && $req_router_id > 0) {
    $stmt_r = $db->prepare("SELECT * FROM vpn_routers WHERE id = ?");
    $stmt_r->execute([$req_router_id]);
    $router = $stmt_r->fetch(PDO::FETCH_ASSOC);
}
if (empty($router)) {
    $router = $db->query("SELECT r.* FROM vpn_routers r LEFT JOIN vpn_accounts a ON r.id = a.router_id GROUP BY r.id ORDER BY COUNT(a.id) ASC, r.id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
}

if (!$router) {
    $db->prepare("UPDATE vpn_customers SET balance = balance + ? WHERE id = ?")->execute([$price, $real_cid]);
    $err_msg = "No active VPN routers found. Please contact support.";
    $redirect_url = function_exists('base_url') ? base_url('company/vpn/dashboard?error=' . urlencode($err_msg)) : "vpn_dashboard.php?error=" . urlencode($err_msg);
    header("Location: " . $redirect_url); 
    exit;
}
$router_id = $router['id'];

// VPN Credentials
$slug     = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $customer['name'] ?? 'vpn'));
$vpn_user = $slug . rand(1000, 9999);
$vpn_pass = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 10);
$new_expiry = date('Y-m-d H:i:s', strtotime("+$days days"));

$vpn_service = !empty($router['vpn_type']) ? $router['vpn_type'] : 'any';

// Check if router is Linux VPS or WireGuard type
$is_vps = (isset($router['server_type']) && strtolower($router['server_type']) === 'vps') || (isset($router['vpn_type']) && strtolower($router['vpn_type']) === 'vps');

// Credentials / WireGuard Keys setup
$wg_keys = generateWireGuardKeys();

// Determine IP Pool range
$r_type = strtolower($router['vpn_type'] ?? $vpn_service ?? 'ovpn');
$def_pool = (strpos($r_type, 'wireguard') !== false || strpos($r_type, 'wg') !== false || strpos($r_type, 'vps') !== false) ? '172.16.12.10-172.16.12.254' : ((strpos($r_type, 'l2tp') !== false) ? '172.16.11.10-172.16.11.254' : ((strpos($r_type, 'pptp') !== false) ? '172.16.13.10-172.16.13.254' : '172.16.10.10-172.16.10.254'));
$pool = !empty($router['pool_range']) ? $router['pool_range'] : $def_pool;
$vpn_ip = function_exists('findFreeIP') ? findFreeIP($db, null, $pool, $router_id) : '172.16.10.10';

// Provision account via Driver
$driver = \App\Libraries\VpnDrivers\VpnDriverFactory::getDriver($router);
$provResult = $driver->addAccount($router, [
    'vpn_user'           => $vpn_user,
    'vpn_pass'           => $vpn_pass,
    'vpn_ip'             => $vpn_ip,
    'client_public_key'  => $wg_keys['public_key'] ?? '',
    'client_private_key' => $wg_keys['private_key'] ?? ''
]);
$mt_ok = !empty($provResult['success']);

if (!$mt_ok) {
    // Refund balance if MikroTik provisioning fails
    $db->prepare("UPDATE vpn_customers SET balance = balance + ? WHERE id = ?")->execute([$price, $real_cid]);
    $err_msg = "VPN Setup Failed: " . ($provResult['message'] ?? 'MikroTik router unreachable.') . " Your balance has been refunded.";
    $redirect_url = function_exists('base_url') ? base_url('company/vpn/dashboard?error=' . urlencode($err_msg)) : "vpn_dashboard.php?error=" . urlencode($err_msg);
    header("Location: " . $redirect_url);
    exit;
}
$api_conn = (isset($api) && is_object($api)) ? $api : null;
$allocated_ports = function_exists('findFreePorts') ? findFreePorts($db, $api_conn, 2) : [10001, 10002];

$auto_ports = [
    ['name' => 'Winbox', 'internal' => 8291, 'public' => $allocated_ports[0]],
    ['name' => 'API',    'internal' => 8728, 'public' => $allocated_ports[1]],
];

$client_priv = $wg_keys['private_key'] ?? '';
$client_pub  = $wg_keys['public_key'] ?? '';

// Save VPN account
$db->prepare("INSERT INTO vpn_accounts (customer_id, router_id, package_id, vpn_user, vpn_pass, vpn_ip, vpn_type, client_private_key, client_public_key, expiry_date, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())")
   ->execute([$real_cid, $router['id'], $package_id, $vpn_user, $vpn_pass, $vpn_ip, $vpn_service, $client_priv, $client_pub, $new_expiry]);
$new_vpn_id = $db->lastInsertId();

// Save Auto NAT Ports to DB & Push NAT Rules to Router
if (!empty($auto_ports)) {
    $port_stmt = $db->prepare("INSERT INTO vpn_port_forwards (vpn_id, public_port, private_port, protocol, comment) VALUES (?, ?, ?, 'tcp', ?)");
    foreach ($auto_ports as $fp) {
        $port_stmt->execute([$new_vpn_id, $fp['public'], $fp['internal'], $fp['name']]);
        if (function_exists('addNatRuleToMikrotik')) {
            addNatRuleToMikrotik($router, $vpn_ip, $fp['public'], $fp['internal'], 'tcp', $fp['name'], $vpn_user);
        }
    }
}

// Save payment record
$db->prepare("INSERT INTO vpn_payments (customer_id, amount, package_name, invoice_id, status) VALUES (?, ?, ?, ?, 'COMPLETED')")
   ->execute([$real_cid, $price, $package['name'], 'WALLET-' . uniqid()]);

if (function_exists('awardReferralCommission')) {
    awardReferralCommission($db, $real_cid, $price, "VPN Purchase: " . $package['name']);
}

// Wallet transaction log
$db->prepare("INSERT INTO vpn_wallet_transactions (customer_id, type, amount, description) VALUES (?, 'purchase', ?, ?)")
   ->execute([$real_cid, $price, 'VPN Purchase: ' . $package['name'] . ' (' . $days . ' days)']);

if (isset($_SESSION['real_customer_id']) && $_SESSION['real_customer_id'] == $real_cid) {
    $_SESSION['active_vpn_id_' . $real_cid] = $new_vpn_id;
}

if (!$mt_ok) {
    $msg = "⚠️ VPN saved in DB but connection to {$router['name']} ({$router['ip_address']}) failed! Check server IP/Port. Username: $vpn_user | Password: $vpn_pass";
} else {
    $nat_info = !empty($auto_ports) ? " | Ports: " . implode(', ', array_column($auto_ports, 'public')) : '';
    $vps_tag = $is_vps ? " (Linux VPS WireGuard)" : "";
    $msg = "✅ VPN account created{$vps_tag}! Username: $vpn_user | Password: $vpn_pass$nat_info";
}

$redirect_url = function_exists('base_url') ? base_url('company/vpn/dashboard?msg=' . urlencode($msg)) : "vpn_dashboard.php?msg=" . urlencode($msg);
header("Location: " . $redirect_url);
exit;