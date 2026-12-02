<?php
// company/vpn_renew_process.php — Renew or buy VPN using Wallet Balance
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Authentication & Customer context check
$is_authenticated = isset($_SESSION['user_logged_in']) 
    || isset($_SESSION['real_customer_id']) 
    || isset($_SESSION['company_id'])
    || (function_exists('session') && (session('company_id') || session('user_logged_in') || session('admin_logged_in')));

if (!$is_authenticated) {
    $target = function_exists('base_url') ? base_url('login') : "login";
    header("Location: " . $target);
    exit;
}

$db = \Config\Database::connect();
$session = session();

// Resolve Company ID & Real Customer ID
$company_id = $_SESSION['company_id'] ?? $session->get('company_id') ?? 1;
$real_cid = $_SESSION['real_customer_id'] ?? $session->get('real_customer_id') ?? 0;

if (!$real_cid) {
    // Try resolving from company email
    try {
        $company_row = $db->query("SELECT email FROM companies WHERE id = ?", [$company_id])->getRowArray();
        if (!empty($company_row['email'])) {
            $cust_row = $db->query("SELECT id FROM vpn_customers WHERE email = ?", [$company_row['email']])->getRowArray();
            if ($cust_row) {
                $real_cid = (int)$cust_row['id'];
                $_SESSION['real_customer_id'] = $real_cid;
                $session->set('real_customer_id', $real_cid);
            }
        }
    } catch (\Throwable $e) {}
}

if (!$real_cid) {
    // Check if customer can be matched or created for company
    try {
        $company_row = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray();
        if ($company_row) {
            $email = $company_row['email'] ?? ('company_' . $company_id . '@system.local');
            $cust_row = $db->query("SELECT id FROM vpn_customers WHERE email = ? OR company_id = ?", [$email, $company_id])->getRowArray();
            if ($cust_row) {
                $real_cid = (int)$cust_row['id'];
            } else {
                // Auto create vpn_customer for company
                $db->query("INSERT INTO vpn_customers (company_id, name, email, balance, status) VALUES (?, ?, ?, 0.00, 'active')", [
                    $company_id,
                    $company_row['company_name'] ?? ('Company #' . $company_id),
                    $email
                ]);
                $real_cid = (int)$db->insertID();
            }
            if ($real_cid) {
                $_SESSION['real_customer_id'] = $real_cid;
                $session->set('real_customer_id', $real_cid);
            }
        }
    } catch (\Throwable $e) {}
}

$vpn_id     = (int)($_GET['vpn_id'] ?? $_POST['vpn_id'] ?? 0);
$package_id = (int)($_GET['package_id'] ?? $_GET['id'] ?? $_POST['package_id'] ?? 0);

$redirect_dash = function_exists('base_url') ? base_url('company/vpn/my_vpns') : 'company/vpn/my_vpns';
$redirect_wallet = function_exists('base_url') ? base_url('company/vpn/wallet') : 'company/vpn/wallet';

if (!$package_id) {
    header("Location: " . $redirect_dash . "?error=" . urlencode("Invalid package selected."));
    exit;
}

// Fetch Package
$package = $db->query("SELECT * FROM vpn_packages WHERE id = ?", [$package_id])->getRowArray();
if (!$package) {
    header("Location: " . $redirect_dash . "?error=" . urlencode("Package not found."));
    exit;
}

// Fetch Customer + Balance
$customer = $db->query("SELECT * FROM vpn_customers WHERE id = ?", [$real_cid])->getRowArray();
if (!$customer) {
    header("Location: " . $redirect_dash . "?error=" . urlencode("Customer account not found."));
    exit;
}

$balance = (float)($customer['balance'] ?? 0);
$price   = (float)$package['price'];
if (!empty($package['offer_price']) && (float)$package['offer_price'] > 0) {
    $price = (float)$package['offer_price'];
}
$days = (int)($package['duration_days'] ?? 30);

// Extra ports calculation if renewing an existing account
if ($vpn_id > 0) {
    $extra_ports_row = $db->query("SELECT COUNT(*) as cnt FROM vpn_port_forwards WHERE vpn_id = ? AND is_extra = 1", [$vpn_id])->getRowArray();
    $extra_ports = (int)($extra_ports_row['cnt'] ?? 0);

    $all_ports_row = $db->query("SELECT COUNT(*) as cnt FROM vpn_port_forwards WHERE vpn_id = ?", [$vpn_id])->getRowArray();
    $total_ports = (int)($all_ports_row['cnt'] ?? 0);

    if ($extra_ports === 0 && $total_ports > 2) {
        $extra_ports = $total_ports - 2;
    }

    $extra_port_price = (float)($package['extra_port_price'] ?? 50.00);
    $price += ($extra_ports * $extra_port_price);
}

// Balance check
if ($balance < $price) {
    $needed = $price - $balance;
    header("Location: " . $redirect_wallet . "?error=" . urlencode(
        "Insufficient Balance! Your balance is ৳" . number_format($balance, 2) .
        ", but ৳" . number_format($price, 2) . " is required. Please add ৳" . number_format($needed, 2) . " to your wallet."
    ));
    exit;
}

// Deduct balance
$db->query("UPDATE vpn_customers SET balance = balance - ? WHERE id = ? AND balance >= ?", [$price, $real_cid, $price]);

// Verify deduction
$check_bal = $db->query("SELECT balance FROM vpn_customers WHERE id = ?", [$real_cid])->getRowArray();
$new_balance = (float)($check_bal['balance'] ?? 0);

if ($new_balance > $balance - $price + 0.01) {
    header("Location: " . $redirect_wallet . "?error=" . urlencode("Balance deduction failed. Please try again."));
    exit;
}

// Helper functions for RouterOS
if (!function_exists('findFreeIP') || !function_exists('findFreePorts')) {
    helper('vpn');
}

// Load RouterosAPI
if (!class_exists('RouterosAPI')) {
    if (file_exists(ROOTPATH . 'includes/RouterosAPI.php')) {
        require_once ROOTPATH . 'includes/RouterosAPI.php';
    } elseif (file_exists(APPPATH . '../vpn/includes/RouterosAPI.php')) {
        require_once APPPATH . '../vpn/includes/RouterosAPI.php';
    }
}

// CASE 1: RENEWAL OF EXISTING VPN ACCOUNT
if ($vpn_id > 0) {
    $vpn = $db->query("SELECT v.*, r.ip_address, r.username as r_user, r.password as r_pass, r.api_port
                       FROM vpn_accounts v 
                       JOIN vpn_routers r ON v.router_id = r.id 
                       WHERE v.id = ? AND v.customer_id = ?", [$vpn_id, $real_cid])->getRowArray();

    if (!$vpn) {
        // Refund balance
        $db->query("UPDATE vpn_customers SET balance = balance + ? WHERE id = ?", [$price, $real_cid]);
        header("Location: " . $redirect_dash . "?error=" . urlencode("VPN account not found."));
        exit;
    }

    $current_exp = strtotime($vpn['expiry_date'] ?? 'now');
    $base_time   = ($current_exp > time()) ? $current_exp : time();
    $new_expiry  = date('Y-m-d H:i:s', strtotime("+$days days", $base_time));

    $db->query("UPDATE vpn_accounts SET expiry_date = ?, package_id = ? WHERE id = ?", [$new_expiry, $package_id, $vpn_id]);

    // Enable secret in MikroTik if connected
    if (class_exists('RouterosAPI') && !empty($vpn['ip_address'])) {
        $api = new \RouterosAPI();
        if (!empty($vpn['api_port'])) {
            $api->port = $vpn['api_port'];
        }
        if (@$api->connect($vpn['ip_address'], $vpn['r_user'], $vpn['r_pass'])) {
            $find = $api->comm("/ppp/secret/print", ["?name" => $vpn['vpn_user']]);
            if (isset($find[0]['.id'])) {
                $api->comm("/ppp/secret/set", [".id" => $find[0]['.id'], "disabled" => "no", "profile" => "vpn_profile"]);
            }
            $api->disconnect();
        }
    }

    // Save payment record
    $invoice_id = 'WALLET-' . strtoupper(substr(uniqid(), -8));
    $db->query("INSERT INTO vpn_payments (customer_id, amount, package_name, invoice_id, status) VALUES (?, ?, ?, ?, 'COMPLETED')",
               [$real_cid, $price, $package['name'], $invoice_id]);

    // Wallet transaction log
    $db->query("INSERT INTO vpn_wallet_transactions (customer_id, type, amount, description) VALUES (?, 'renewal', ?, ?)",
               [$real_cid, $price, 'VPN Renewal: ' . $package['name'] . ' (' . $days . ' days)']);

    $_SESSION['active_vpn_id_' . $real_cid] = $vpn_id;
    $session->set('active_vpn_id_' . $real_cid, $vpn_id);

    header("Location: " . $redirect_dash . "?msg=" . urlencode("✅ Renewal successful! New Expiry: " . date('M d, Y', strtotime($new_expiry))));
    exit;
}

// CASE 2: NEW VPN PROVISIONING
$router_id_req = (int)($package['router_id'] ?? 0);
$router = null;
if ($router_id_req > 0) {
    $router = $db->query("SELECT * FROM vpn_routers WHERE id = ? AND status = 'enabled'", [$router_id_req])->getRowArray();
}
if (empty($router)) {
    $router = $db->query("SELECT * FROM vpn_routers WHERE status = 'enabled' LIMIT 1")->getRowArray();
}

if (!$router) {
    // Refund balance
    $db->query("UPDATE vpn_customers SET balance = balance + ? WHERE id = ?", [$price, $real_cid]);
    header("Location: " . $redirect_dash . "?error=" . urlencode("No active VPN routers found. Please contact support."));
    exit;
}

$slug     = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $customer['name'] ?? 'vpn'));
if (empty($slug)) $slug = 'vpn';
$vpn_user = $slug . rand(1000, 9999);
$vpn_pass = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 10);
$vpn_service = !empty($router['vpn_type']) ? $router['vpn_type'] : 'ovpn';
$new_expiry  = date('Y-m-d H:i:s', strtotime("+$days days"));
$r_type   = strtolower($router['vpn_type'] ?? $vpn_service ?? 'ovpn');
$def_pool = (strpos($r_type, 'wireguard') !== false || strpos($r_type, 'wg') !== false || strpos($r_type, 'vps') !== false) ? '172.16.12.10-172.16.12.254' : ((strpos($r_type, 'l2tp') !== false) ? '172.16.11.10-172.16.11.254' : ((strpos($r_type, 'pptp') !== false) ? '172.16.13.10-172.16.13.254' : '172.16.10.10-172.16.10.254'));
$pool = !empty($router['pool_range']) ? $router['pool_range'] : $def_pool;

if (file_exists(APPPATH . 'Helpers/vpn_helper.php')) {
    helper('vpn');
}

$vpn_ip = function_exists('findFreeIP') ? findFreeIP($db, null, $pool, (int)($router['id'] ?? 0)) : '172.16.10.10';
$allocated_ports = function_exists('findFreePorts') ? findFreePorts($db, null, 2) : [10001, 10002];

$wg_keys = function_exists('generateWireGuardKeys') ? generateWireGuardKeys() : ['private_key' => '', 'public_key' => ''];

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
    $db->query("UPDATE vpn_customers SET balance = balance + ? WHERE id = ?", [$price, $real_cid]);
    $err_msg = "VPN Provisioning Failed: " . ($provResult['message'] ?? 'MikroTik Router unreachable.') . " Your balance has been refunded.";
    header("Location: " . $redirect_dash . "?error=" . urlencode($err_msg));
    exit;
}

$auto_ports = [
    ['name' => 'Winbox', 'internal' => 8291, 'public' => $allocated_ports[0]],
    ['name' => 'API',    'internal' => 8728, 'public' => $allocated_ports[1]],
];

// Save VPN Account
$db->query("INSERT INTO vpn_accounts (customer_id, router_id, package_id, vpn_user, vpn_pass, vpn_ip, vpn_type, client_private_key, client_public_key, expiry_date, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
           [$real_cid, $router['id'], $package_id, $vpn_user, $vpn_pass, $vpn_ip, $vpn_service, $wg_keys['private_key'] ?? '', $wg_keys['public_key'] ?? '', $new_expiry]);
$new_vpn_id = $db->insertID();

// Save NAT ports & Push NAT Rules to Router
if (!empty($auto_ports) && $new_vpn_id) {
    foreach ($auto_ports as $fp) {
        $db->query("INSERT INTO vpn_port_forwards (vpn_id, public_port, private_port, protocol, comment) VALUES (?, ?, ?, 'tcp', ?)",
                   [$new_vpn_id, $fp['public'], $fp['internal'], $fp['name']]);
        if (function_exists('addNatRuleToMikrotik')) {
            addNatRuleToMikrotik($router, $vpn_ip, $fp['public'], $fp['internal'], 'tcp', $fp['name'], $vpn_user);
        }
    }
}

// Payment & Wallet Transaction logs
$invoice_id = 'WALLET-' . strtoupper(substr(uniqid(), -8));
$db->query("INSERT INTO vpn_payments (customer_id, amount, package_name, invoice_id, status) VALUES (?, ?, ?, ?, 'COMPLETED')",
           [$real_cid, $price, $package['name'], $invoice_id]);

$db->query("INSERT INTO vpn_wallet_transactions (customer_id, type, amount, description) VALUES (?, 'purchase', ?, ?)",
           [$real_cid, $price, 'VPN Purchase: ' . $package['name'] . ' (' . $days . ' days)']);

$_SESSION['active_vpn_id_' . $real_cid] = $new_vpn_id;
$session->set('active_vpn_id_' . $real_cid, $new_vpn_id);

if (!$mt_ok) {
    $msg = "⚠️ VPN saved in DB but connection to {$router['name']} ({$router['ip_address']}) failed! Username: $vpn_user | Password: $vpn_pass";
} else {
    $nat_info = !empty($auto_ports) ? " | Ports: " . implode(', ', array_column($auto_ports, 'public')) : '';
    $msg = "✅ VPN account created! Username: $vpn_user | Password: $vpn_pass$nat_info";
}

header("Location: " . $redirect_dash . "?msg=" . urlencode($msg));
exit;