<?php
// admin/vpn_tunnels.php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}

if (!isset($_SESSION['admin_logged_in'])) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
    }
    exit;
}

if (!class_exists('Database')) {
    if (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(ROOTPATH . 'includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

$db = Database::getInstance()->getPdo();

$active_page = 'vpns';
$header_title = 'VPN Accounts';
$header_subtitle = 'Manage customer VPN connections';

// Handle Assign Customer POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign_customer') {
    $vpn_id = (int)($_POST['vpn_id'] ?? 0);
    $cust_id = (int)($_POST['customer_id'] ?? 0);
    if ($vpn_id > 0 && $cust_id > 0) {
        $upd = $db->prepare("UPDATE vpn_accounts SET customer_id = ? WHERE id = ?");
        if ($upd->execute([$cust_id, $vpn_id])) {
            header("Location: " . (function_exists('base_url') ? base_url("admin/vpn/tunnels?msg=" . urlencode("কাস্টমার সফলভাবে অ্যাসাইন করা হয়েছে।")) : "vpn_tunnels.php?msg=" . urlencode("কাস্টমার সফলভাবে অ্যাসাইন করা হয়েছে।")));
            exit;
        } else {
            header("Location: " . (function_exists('base_url') ? base_url("admin/vpn/tunnels?error=" . urlencode("কাস্টমার অ্যাসাইন করতে ব্যর্থ হয়েছে।")) : "vpn_tunnels.php?error=" . urlencode("কাস্টমার অ্যাসাইন করতে ব্যর্থ হয়েছে।")));
            exit;
        }
    }
}

// Handle Create VPN POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_vpn') {
    $cust_id = (int)($_POST['customer_id'] ?? 0);
    $router_id = (int)($_POST['router_id'] ?? 0);
    $expiry_days = (int)($_POST['expiry_days'] ?? 30);
    if ($expiry_days <= 0) $expiry_days = 30;

    $stmt_c = $db->prepare("SELECT * FROM vpn_customers WHERE id = ?");
    $stmt_c->execute([$cust_id]);
    $customer = $stmt_c->fetch(PDO::FETCH_ASSOC);

    $stmt_r = $db->prepare("SELECT * FROM vpn_routers WHERE id = ?");
    $stmt_r->execute([$router_id]);
    $router = $stmt_r->fetch(PDO::FETCH_ASSOC);

    if ($customer && $router) {
        $slug = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $customer['name']));
        $user = $slug . rand(1000, 9999);
        $pass = substr(str_shuffle("abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789"), 0, 10);

        if (file_exists($project_root . 'includes/RouterosAPI.php')) {
            require_once $project_root . 'includes/RouterosAPI.php';
        } elseif (file_exists($project_root . 'backup/includes/RouterosAPI.php')) {
            require_once $project_root . 'backup/includes/RouterosAPI.php';
        } elseif (file_exists(__DIR__ . '/../../includes/RouterosAPI.php')) {
            require_once __DIR__ . '/../../includes/RouterosAPI.php';
        }

        $api = new RouterosAPI();
        $api->port = $router['api_port'];
        $api->timeout = 5;

        if ($api->connect($router['ip_address'], $router['username'], $router['password'])) {
            $r_type = strtolower($router['vpn_type'] ?? $req_vpn_type ?? 'ovpn');
            $def_pool = (strpos($r_type, 'wireguard') !== false || strpos($r_type, 'wg') !== false) ? '172.16.12.10-172.16.12.254' : ((strpos($r_type, 'l2tp') !== false) ? '172.16.11.10-172.16.11.254' : ((strpos($r_type, 'pptp') !== false) ? '172.16.13.10-172.16.13.254' : '172.16.10.10-172.16.10.254'));
            $pool = (!empty($router['pool_range']) && $router['pool_range'] !== '172.16.10.10-172.16.10.100' && $router['pool_range'] !== '172.16.10.10-172.16.10.254') ? $router['pool_range'] : $def_pool;

            if (!function_exists('findFreeIP')) {
                function findFreeIP($db, $api, $pool_range) {
                    $parts = explode('-', $pool_range);
                    $start_ip = trim($parts[0] ?? '172.16.10.10');
                    $end_ip = trim($parts[1] ?? '172.16.10.254');
                    $ip_long_start = ip2long($start_ip);
                    $ip_long_end = ip2long($end_ip);

                    $used_db = $db->query("SELECT vpn_ip FROM vpn_accounts")->fetchAll(PDO::FETCH_COLUMN);
                    $used_mikrotik = [];
                    $secrets = $api->comm("/ppp/secret/print");
                    if (is_array($secrets)) {
                        foreach ($secrets as $s) {
                            if (!empty($s['remote-address'])) {
                                $used_mikrotik[] = $s['remote-address'];
                            }
                        }
                    }

                    for ($i = $ip_long_start; $i <= $ip_long_end; $i++) {
                        $candidate = long2ip($i);
                        if (!in_array($candidate, $used_db) && !in_array($candidate, $used_mikrotik)) {
                            return $candidate;
                        }
                    }
                    return '172.16.10.' . rand(10, 250);
                }
            }

            if (!function_exists('findFreePorts')) {
                function findFreePorts($db, $api, $count = 2) {
                    $used_db = $db->query("SELECT public_port FROM vpn_port_forwards")->fetchAll(PDO::FETCH_COLUMN);
                    $used_mikrotik = [];
                    $rules = $api->comm("/ip/firewall/nat/print");
                    if (is_array($rules)) {
                        foreach ($rules as $r) {
                            if (isset($r['dst-port'])) {
                                $used_mikrotik[] = intval($r['dst-port']);
                            }
                        }
                    }
                    $allocated = [];
                    $port = 10000;
                    while (count($allocated) < $count && $port <= 65500) {
                        if (!in_array($port, $used_db) && !in_array($port, $used_mikrotik)) {
                            $allocated[] = $port;
                        }
                        $port++;
                    }
                    return $allocated;
                }
            }

            $ip = findFreeIP($db, $api, $pool);
            $allocated_ports = findFreePorts($db, $api, 2);
            $vpn_service = strtolower($router['vpn_type'] ?: 'ovpn');

            if ($vpn_service === 'wireguard') {
                $api->comm("/interface/wireguard/peers/add", [
                    "interface"       => "wg_vpn",
                    "allowed-address" => $ip . "/32",
                    "comment"         => "VPN_" . $user
                ]);
            } else {
                $add_res = $api->comm("/ppp/secret/add", [
                    "name" => $user,
                    "password" => $pass,
                    "remote-address" => $ip,
                    "service" => $vpn_service,
                    "profile" => "vpn_profile"
                ]);

                if (isset($add_res[0]['type']) && $add_res[0]['type'] === '!trap') {
                    $error_msg = $add_res[0]['message'] ?? 'Unknown RouterOS Error';
                    $api->disconnect();
                    $redirect_url = function_exists('base_url') ? base_url('admin/vpn/tunnels?error=' . urlencode("Mikrotik Error: " . $error_msg)) : "vpn_tunnels.php?error=" . urlencode("Mikrotik Error: " . $error_msg);
                    header("Location: " . $redirect_url);
                    exit;
                }
            }

            $forward_ports = [
                ['name' => 'Winbox', 'internal' => 8291, 'public' => $allocated_ports[0] ?? rand(10000, 20000)],
                ['name' => 'API', 'internal' => 8728, 'public' => $allocated_ports[1] ?? rand(20001, 30000)]
            ];

            foreach ($forward_ports as $fp) {
                $api->comm("/ip/firewall/nat/add", [
                    "chain" => "dstnat",
                    "protocol" => "tcp",
                    "dst-port" => (string)$fp['public'],
                    "action" => "dst-nat",
                    "to-addresses" => $ip,
                    "to-ports" => (string)$fp['internal'],
                    "comment" => "AUTO_" . $fp['name'] . "_" . $user
                ]);
            }
            $api->disconnect();

            $expiry_date = date('Y-m-d H:i:s', strtotime("+$expiry_days days"));
            $ins_acc = $db->prepare("INSERT INTO vpn_accounts (customer_id, router_id, vpn_user, vpn_pass, vpn_ip, created_at, expiry_date, vpn_type) VALUES (?, ?, ?, ?, ?, NOW(), ?, ?)");
            $ins_acc->execute([$cust_id, $router_id, $user, $pass, $ip, $expiry_date, $vpn_service]);
            $vpn_id = $db->lastInsertId();

            if (file_exists(APPPATH . 'Helpers/vpn_helper.php')) {
                require_once APPPATH . 'Helpers/vpn_helper.php';
            }
            $port_stmt = $db->prepare("INSERT INTO vpn_port_forwards (vpn_id, public_port, private_port, protocol, comment) VALUES (?, ?, ?, 'tcp', ?)");
            foreach ($forward_ports as $fp) {
                $port_stmt->execute([$vpn_id, $fp['public'], $fp['internal'], $fp['name']]);
                if (function_exists('addNatRuleToMikrotik')) {
                    addNatRuleToMikrotik($router, $ip, $fp['public'], $fp['internal'], 'tcp', $fp['name'], $user);
                }
            }

            $redirect_url = function_exists('base_url') ? base_url('admin/vpn/tunnels?msg=' . urlencode("নতুন VPN অ্যাকাউন্ট ($user) সফলভাবে তৈরি করা হয়েছে!")) : "vpn_tunnels.php?msg=" . urlencode("নতুন VPN অ্যাকাউন্ট ($user) সফলভাবে তৈরি করা হয়েছে!");
            header("Location: " . $redirect_url);
            exit;
        } else {
            $redirect_url = function_exists('base_url') ? base_url('admin/vpn/tunnels?error=' . urlencode("Mikrotik সার্ভারের সাথে সংযোগ স্থাপন করা সম্ভব হয়নি।")) : "vpn_tunnels.php?error=" . urlencode("Mikrotik সার্ভারের সাথে সংযোগ স্থাপন করা সম্ভব হয়নি।");
            header("Location: " . $redirect_url);
            exit;
        }
    }
}

// Fetch VPNs with customer (LEFT JOIN for unassigned) and router names
$stmt = $db->query("SELECT v.*, c.name as customer_name, r.name as router_name, r.ip_address, r.api_port,
                    (SELECT GROUP_CONCAT(CONCAT(comment, ':', public_port)) FROM vpn_port_forwards WHERE vpn_id = v.id) as public_ports
                    FROM vpn_accounts v 
                    LEFT JOIN vpn_customers c ON v.customer_id = c.id 
                    JOIN vpn_routers r ON v.router_id = r.id 
                    ORDER BY v.expiry_date ASC, v.id DESC");
$vpns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch customers and routers for the form
$customers = $db->query("SELECT * FROM vpn_customers")->fetchAll(PDO::FETCH_ASSOC);
$routers = $db->query("SELECT * FROM vpn_routers")->fetchAll(PDO::FETCH_ASSOC);

// Handle Import from Router POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_from_router') {
    if (file_exists($project_root . 'includes/RouterosAPI.php')) {
        require_once $project_root . 'includes/RouterosAPI.php';
    } elseif (file_exists($project_root . 'backup/includes/RouterosAPI.php')) {
        require_once $project_root . 'backup/includes/RouterosAPI.php';
    } elseif (file_exists(__DIR__ . '/../../includes/RouterosAPI.php')) {
        require_once __DIR__ . '/../../includes/RouterosAPI.php';
    }
    $import_count = 0;
    
    foreach ($routers as $r) {
        $api = new RouterosAPI();
        $api->port = $r['api_port'];
        $api->timeout = 5;
        if ($api->connect($r['ip_address'], $r['username'], $r['password'])) {
            $secrets = $api->comm("/ppp/secret/print");
            $nat_rules = $api->comm("/ip/firewall/nat/print");
            
            if (is_array($secrets)) {
                $stmt_existing = $db->prepare("SELECT vpn_user FROM vpn_accounts WHERE router_id = ?");
                $stmt_existing->execute([$r['id']]);
                $existing_vpns = $stmt_existing->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($secrets as $sec) {
                    if (!isset($sec['name'])) continue;
                    
                    $user = $sec['name'];
                    $pass = $sec['password'] ?? '';
                    $ip = $sec['remote-address'] ?? '';
                    $type = $sec['service'] ?? 'any';
                    
                    if (!in_array($user, $existing_vpns)) {
                        $expiry_date = date('Y-m-d H:i:s', strtotime("+30 days"));
                        $ins = $db->prepare("INSERT INTO vpn_accounts (customer_id, router_id, vpn_user, vpn_pass, vpn_ip, vpn_type, expiry_date, created_at) VALUES (NULL, ?, ?, ?, ?, ?, ?, NOW())");
                        $ins->execute([$r['id'], $user, $pass, $ip, $type, $expiry_date]);
                        $vpn_id = $db->lastInsertId();
                        $import_count++;
                        
                        if (is_array($nat_rules)) {
                            foreach ($nat_rules as $rule) {
                                if (isset($rule['comment']) && strpos($rule['comment'], $user) !== false) {
                                    $comment_parts = explode('_', $rule['comment']);
                                    $port_name = $comment_parts[1] ?? 'Port';
                                    
                                    $public_port = isset($rule['dst-port']) ? intval($rule['dst-port']) : 0;
                                    $private_port = isset($rule['to-ports']) ? intval($rule['to-ports']) : 0;
                                    $protocol = $rule['protocol'] ?? 'tcp';
                                    
                                    if ($public_port > 0 && $private_port > 0) {
                                        $ins_port = $db->prepare("INSERT INTO vpn_port_forwards (vpn_id, public_port, private_port, protocol, comment) VALUES (?, ?, ?, ?, ?)");
                                        $ins_port->execute([$vpn_id, $public_port, $private_port, $protocol, $port_name]);
                                    }
                                }
                            }
                        }
                    }
                }
            }
            $api->disconnect();
        }
    }
    header("Location: " . (function_exists('base_url') ? base_url("admin/vpn/tunnels?msg=" . urlencode("Successfully imported {$import_count} VPN(s) from router.")) : "vpn_tunnels.php?msg=" . urlencode("Successfully imported {$import_count} VPN(s) from router.")));
    exit;
}

$mikrotik_total = count($vpns);

$mikrotik_total = count($vpns);
$settings_rows = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($header_title) ? htmlspecialchars($header_title) : "VPN Management" ?> | <?= htmlspecialchars($settings['site_name'] ?? 'NUR LAB ISP') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (!empty($settings['favicon_path'])): ?>
        <link rel="icon" type="image/png" href="../<?= htmlspecialchars($settings['favicon_path']) ?>?v=<?= time() ?>">
    <?php endif; ?>
    <style>
        .table-scroll {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            width: 100%;
        }
        @media (max-width: 768px) {
            .vpn-section-header { flex-direction: column; align-items: stretch !important; gap: 10px !important; }
            .vpn-actions { width: 100%; display: flex; gap: 8px; }
            .vpn-actions form, .vpn-actions button { flex: 1; }
            .vpn-actions button, .vpn-actions form button { width: 100% !important; }
        }
    </style>
</head>
<body>
    <?php
    $admin_sidebar_file = APPPATH . 'Views/admin/includes/sidebar.php';
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = $project_root . 'backup/admin/includes/sidebar.php';
    }
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = __DIR__ . '/includes/sidebar.php';
    }
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    }
    ?>
    <main class="main-content">
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?= $header_title ?? 'VPN Management' ?></h2>
                <p style="color: var(--text-muted); font-size: 14px;"><?= $header_subtitle ?? '' ?></p>
            </div>
            
            <a href="settings.php?tab=profile" style="margin-left: auto; display: flex; gap: 16px; align-items: center; text-decoration: none; color: inherit; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                <div style="text-align: right;">
                    <p style="font-weight: 600; font-size: 14px;">
                        <?= $_SESSION['admin_username'] ?? 'Super Admin' ?>
                    </p>
                    <p style="color: var(--text-muted); font-size: 12px;">
                        <?= $_SESSION['admin_email'] ?? 'admin@nurlab.isp' ?>
                    </p>
                </div>
                <div
                    style="width: 44px; height: 44px; border-radius: 12px; background: rgba(99, 102, 241, 0.1); display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">
                    <i class="fas fa-user-shield" style="color: var(--primary);"></i>
                </div>
            </a>
        </header>
        
        <div style="margin-top: 20px;"><?php if (isset($_GET['msg'])): ?>
    <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid var(--accent); color: var(--accent); padding: 1rem; border-radius: 0.8rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-check-circle"></i>
        <span><?= htmlspecialchars($_GET['msg']) ?></span>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); padding: 1rem; border-radius: 0.8rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-exclamation-circle"></i>
        <span><?= htmlspecialchars($_GET['error']) ?></span>
    </div>
<?php endif; ?>

<!-- Redesigned VPN Tunnels Page Content -->
<div class="vpn-table-wrap">
    <div class="vpn-section-header">
        <div class="vpn-section-title">
            <i class="fas fa-network-wired"></i> Active VPN Accounts 
            <span class="vpn-badge-count">Mikrotik: <?= $mikrotik_total ?></span>
        </div>
        <div class="vpn-actions">
            <form action="" method="POST" style="margin: 0;">
                <button type="submit" name="action" value="import_from_router" class="vpn-btn vpn-btn-green">
                    <i class="fas fa-sync"></i> Import from Router
                </button>
            </form>
            <button class="vpn-btn vpn-btn-primary" onclick="openModal('addVpnModal')">
                <i class="fas fa-plus"></i> Create New VPN
            </button>
        </div>
    </div>
    
    <div class="table-scroll">
        <table class="vpn-table" style="width: 100%; min-width: 850px;">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>VPN IP Address</th>
                    <th>VPN User / Pass</th>
                    <th>Expiry Date</th>
                    <th>Active Ports</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($vpns as $vpn): ?>
                <tr>
                    <td>
                        <div class="vpn-user-cell">
                            <div class="vpn-avatar" style="background:rgba(99,102,241,0.15);color:#818cf8;">
                                <?= strtoupper(mb_substr($vpn['customer_name'] ?? 'U', 0, 1)) ?>
                            </div>
                            <div>
                                <div class="vpn-user-name"><?= htmlspecialchars($vpn['customer_name'] ?? 'Unassigned') ?></div>
                                <div class="vpn-user-phone" style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($vpn['router_name']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><span class="vpn-code"><?= $vpn['vpn_ip'] ?></span></td>
                    <td>
                        <div style="font-weight: 600; color: #fff;"><?= htmlspecialchars($vpn['vpn_user']) ?></div>
                        <div style="font-family: monospace; font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($vpn['vpn_pass']) ?></div>
                    </td>
                    <td style="color: var(--text-muted); font-size: 13px;"><?= date('M d, Y', strtotime($vpn['expiry_date'])) ?></td>
                    <td>
                        <div style="display: flex; gap: 4px; flex-wrap: wrap; max-width: 200px;">
                            <?php if(!empty($vpn['public_ports'])): ?>
                                <?php 
                                 $ports = explode(',', $vpn['public_ports']);
                                foreach($ports as $p) {
                                    list($name, $num) = explode(':', $p);
                                    $copyVal = htmlspecialchars($vpn['ip_address'] . ':' . $num);
                                    echo '<span class="vpn-pill" style="cursor: pointer; transition: all 0.2s; white-space: nowrap; font-size:11px;" title="Click to copy" onclick="copyIpPort(\''.$copyVal.'\')">'.$name.': '.$copyVal.' <i class="fas fa-copy" style="font-size: 10px; margin-left: 2px; opacity: 0.6;"></i></span>';
                                }
                                ?>
                            <?php else: ?>
                                <span style="color: var(--text-muted); font-size: 12px;">No active forwards</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <div style="display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap;">
                            <?php if(empty($vpn['customer_name'])): ?>
                                <button class="vpn-btn vpn-btn-outline" style="padding: 4px 10px; font-size: 12px;" onclick="openAssignModal(<?= $vpn['id'] ?>)"><i class="fas fa-user-plus"></i> Assign</button>
                            <?php else: ?>
                                <a href="vpn_edit_customer.php?id=<?= $vpn['customer_id'] ?>" class="vpn-btn vpn-btn-outline" style="padding: 4px 10px; font-size: 12px; color: #3b82f6; border-color: rgba(59, 130, 246, 0.3); text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            <?php endif; ?>
                            <button class="vpn-btn vpn-btn-outline" style="padding: 4px 10px; font-size: 12px; color: #10b981; border-color: rgba(16, 185, 129, 0.3);" onclick="copyMikrotikScript('<?= htmlspecialchars($vpn['ip_address']) ?>', '<?= htmlspecialchars($vpn['vpn_user']) ?>', '<?= htmlspecialchars($vpn['vpn_pass']) ?>', '<?= htmlspecialchars($vpn['vpn_type']) ?>')">
                                <i class="fas fa-copy"></i> Script
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($vpns)): ?>
                <tr><td colspan="6"><div class="vpn-empty"><i class="fas fa-network-wired"></i><p>No VPN accounts found.</p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
</main>

<!-- Create New VPN Modal -->
<div id="addVpnModal" class="vpn-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(5,12,30,0.85); backdrop-filter: blur(10px); align-items: center; justify-content: center;">
    <div class="vpn-modal-content" style="background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); border: 1px solid rgba(99,102,241,0.2); width:95%; max-width: 480px; border-radius: 16px; padding:24px; position:relative; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
        <span onclick="closeModal('addVpnModal')" style="position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</span>
        <h3 style="color:#fff; margin:0 0 20px 0; font-size:18px;"><i class="fas fa-plus-circle" style="color:#6366f1; margin-right:8px;"></i>Create New VPN Account</h3>
        
        <form action="" method="POST">
            <input type="hidden" name="action" value="create_vpn">
            
            <div class="vpn-input-group" style="margin-bottom:16px;">
                <label class="vpn-label" style="display:block; margin-bottom:6px; color:#94a3b8; font-size:12px;">Select Customer</label>
                <select name="customer_id" class="vpn-input" required style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
                    <option value="">-- Choose Customer --</option>
                    <?php foreach($customers as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone'] ?? $c['email'] ?? '') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="vpn-input-group" style="margin-bottom:16px;">
                <label class="vpn-label" style="display:block; margin-bottom:6px; color:#94a3b8; font-size:12px;">Select VPN Router</label>
                <select name="router_id" class="vpn-input" required style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
                    <option value="">-- Choose Router --</option>
                    <?php foreach($routers as $r): ?>
                        <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?> (<?= htmlspecialchars($r['ip_address']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="vpn-input-group" style="margin-bottom:24px;">
                <label class="vpn-label" style="display:block; margin-bottom:6px; color:#94a3b8; font-size:12px;">Validity (Days)</label>
                <input type="number" name="expiry_days" value="30" min="1" max="365" class="vpn-input" required style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
            </div>
            
            <button type="submit" class="vpn-btn vpn-btn-primary" style="width:100%; height:40px; justify-content:center; font-weight:700;"><i class="fas fa-magic"></i> Generate & Provision VPN</button>
        </form>
    </div>
</div>

<!-- Assign Customer Modal -->
<div id="assignCustomerModal" class="vpn-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(5,12,30,0.85); backdrop-filter: blur(10px); align-items: center; justify-content: center;">
    <div class="vpn-modal-content" style="background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); border: 1px solid rgba(99,102,241,0.2); width:95%; max-width: 420px; border-radius: 16px; padding:24px; position:relative; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
        <span onclick="closeModal('assignCustomerModal')" style="position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</span>
        <h3 style="color:#fff; margin:0 0 20px 0; font-size:18px;"><i class="fas fa-user-plus" style="color:#6366f1; margin-right:8px;"></i>Assign Customer</h3>
        
        <form action="" method="POST">
            <input type="hidden" name="action" value="assign_customer">
            <input type="hidden" name="vpn_id" id="assign_vpn_id">
            
            <div class="vpn-input-group" style="margin-bottom:16px;">
                <label class="vpn-label" style="display:block; margin-bottom:6px; color:#94a3b8; font-size:12px;">Select Customer</label>
                <select name="customer_id" class="vpn-input" required style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
                    <option value="">-- Choose Customer --</option>
                    <?php foreach($customers as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="vpn-btn vpn-btn-primary" style="width:100%; height:40px; justify-content:center; font-weight:700;"><i class="fas fa-save"></i> Save Assignment</button>
        </form>
    </div>
</div>

<!-- Setup Script Modal -->
<div id="scriptModal" class="vpn-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(5,12,30,0.85); backdrop-filter: blur(10px); align-items: center; justify-content: center;">
    <div class="vpn-modal-content" style="background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); border: 1px solid rgba(99,102,241,0.2); width:95%; max-width: 650px; border-radius: 16px; padding:24px; position:relative; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
        <span onclick="closeModal('scriptModal')" style="position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</span>
        
        <h3 style="color:#fff; margin:0 0 16px 0; font-size:18px; display:flex; align-items:center; gap:8px;">
            <i class="fas fa-file-code" style="color:#6366f1;"></i> 
            Mikrotik Setup Script <span id="script_user_label" style="font-size:13px; color:var(--text-muted); font-weight:normal;"></span>
        </h3>
        
        <div style="background: rgba(0,0,0,0.4); border: 1px solid rgba(255,255,255,0.05); padding: 15px; border-radius: 10px; margin-bottom: 20px;">
            <textarea id="mikrotik_script_box" readonly style="width: 100%; height: 180px; background: transparent; border: none; color: #34d399; font-family: monospace; font-size: 13px; resize: none; outline: none; line-height: 1.5;"></textarea>
        </div>
        
        <div style="display: flex; justify-content: flex-end; gap: 10px;">
            <button onclick="copyToClipboardFromBox()" class="vpn-btn vpn-btn-primary" style="height:40px; font-weight:700; display:inline-flex; align-items:center; gap:6px;">
                <i class="fas fa-copy"></i> Copy to Clipboard
            </button>
            <button onclick="closeModal('scriptModal')" class="vpn-btn vpn-btn-outline" style="height:40px; padding:0 20px;">Close</button>
        </div>
    </div>
</div>

<script>
    function openModal(id) {
        document.getElementById(id).style.display = 'flex';
    }
    function closeModal(id) {
        document.getElementById(id).style.display = 'none';
    }
    function openAssignModal(vpnId) {
        document.getElementById('assign_vpn_id').value = vpnId;
        openModal('assignCustomerModal');
    }

    function copyMikrotikScript(routerIp, vpnUser, vpnPass, vpnType) {
        let vpnName = "MikroVPN_" + vpnUser;
        let script = "";
        let normalizedType = (vpnType || 'ovpn').toLowerCase();
        let typeCmd = "ovpn-client";
        let addCmd = "";

        let userStr = `"${vpnUser || ''}"`;
        let passStr = `"${vpnPass || ''}"`;

        if (normalizedType.includes("wireguard") || normalizedType.includes("wg")) {
            typeCmd = "wireguard";
            addCmd = `/interface wireguard add name=${vpnName} listen-port=51820\n/interface wireguard peers add interface=${vpnName} endpoint-address=${routerIp} endpoint-port=51820 public-key="<SERVER_PUBLIC_KEY>" allowed-address=0.0.0.0/0 persistent-keepalive=25s`;
        } else if (normalizedType.includes("sstp")) {
            typeCmd = "sstp-client";
            addCmd = `/interface sstp-client add connect-to=${routerIp} user=${userStr} password=${passStr} name=${vpnName} disabled=no add-default-route=no`;
        } else if (normalizedType.includes("pptp")) {
            typeCmd = "pptp-client";
            addCmd = `/interface pptp-client add connect-to=${routerIp} user=${userStr} password=${passStr} name=${vpnName} disabled=no add-default-route=no`;
        } else if (normalizedType.includes("l2tp")) {
            typeCmd = "l2tp-client";
            addCmd = `/interface l2tp-client add connect-to=${routerIp} user=${userStr} password=${passStr} name=${vpnName} use-ipsec=no disabled=no add-default-route=no`;
        } else {
            typeCmd = "ovpn-client";
            addCmd = `/interface ovpn-client add connect-to=${routerIp} port=1194 mode=ip user=${userStr} password=${passStr} name=${vpnName} disabled=no add-default-route=no`;
        }

        script = `/interface ${typeCmd} remove [find name=${vpnName}]
${addCmd}
{ :local r [/ip route find dst-address=0.0.0.0/0 active=yes]; :if ([:len $r] > 0) do={ :local gw [/ip route get [:pick $r 0] gateway]; /ip route remove [find comment="VPN Route ${vpnName}"]; /ip route add dst-address=${routerIp} gateway=$gw comment="VPN Route ${vpnName}" } }`;

        document.getElementById('script_user_label').innerText = `(${vpnUser})`;
        document.getElementById('mikrotik_script_box').value = script;
        openModal('scriptModal');
    }

    function copyToClipboardFromBox() {
        let box = document.getElementById('mikrotik_script_box');
        let text = box.value;
        if (!text) return;

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(() => {
                alert("Script copied successfully!");
            }).catch(err => {
                fallbackCopyVal(text);
                alert("Script copied successfully!");
            });
        } else {
            fallbackCopyVal(text);
            alert("Script copied successfully!");
        }
    }

    function copyIpPort(val) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(val).catch(err => {
                fallbackCopyVal(val);
            });
        } else {
            fallbackCopyVal(val);
        }
    }

    function fallbackCopyVal(val) {
        let tempInput = document.createElement("textarea");
        tempInput.value = val;
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand("copy");
        document.body.removeChild(tempInput);
    }
    // Instant Navigation Switch for VPN Tunnels Page Links
    document.addEventListener('click', function(e) {
        const link = e.target.closest('a[href]');
        if (link) {
            const url = link.getAttribute('href');
            if (url && !url.startsWith('javascript:') && !url.startsWith('#') && !link.hasAttribute('onclick')) {
                if (!e.ctrlKey && !e.metaKey && !e.shiftKey) {
                    e.preventDefault();
                    window.location.replace(link.href);
                }
            }
        }
    });
</script>
</body>
</html>
