<?php
// admin/vpn_edit_customer.php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';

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
$active_page = 'vpn_customers';
$header_title = 'Edit Customer';
$header_subtitle = 'Update customer profile & manage balance';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if (!isset($_SESSION['admin_logged_in'])) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
    }
    exit;
}

$settings_rows = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$id = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM vpn_customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    die("Customer not found.");
}

$balance = (float)($customer['balance'] ?? 0);

// Fetch recent transactions
$tx_stmt = $db->prepare("SELECT * FROM vpn_wallet_transactions WHERE customer_id = ? ORDER BY id DESC LIMIT 15");
$tx_stmt->execute([$id]);
$transactions = $tx_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch active VPNs owned by this customer
$vpn_stmt = $db->prepare("SELECT v.*, r.name as router_name, r.ip_address as router_ip, r.username as r_user, r.password as r_pass, r.api_port, p.name as package_name 
                          FROM vpn_accounts v 
                          JOIN vpn_routers r ON v.router_id = r.id 
                          LEFT JOIN vpn_packages p ON v.package_id = p.id 
                          WHERE v.customer_id = ? 
                          ORDER BY v.id DESC");
$vpn_stmt->execute([$id]);
$vpns = $vpn_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch active sessions from the routers
$active_sessions = [];
if (file_exists($project_root . 'includes/RouterosAPI.php')) {
    require_once $project_root . 'includes/RouterosAPI.php';
} elseif (file_exists($project_root . 'backup/includes/RouterosAPI.php')) {
    require_once $project_root . 'backup/includes/RouterosAPI.php';
} elseif (file_exists(__DIR__ . '/../../includes/RouterosAPI.php')) {
    require_once __DIR__ . '/../../includes/RouterosAPI.php';
}

foreach ($vpns as $v) {
    $router_id = $v['router_id'];
    if (!isset($active_sessions[$router_id])) {
        $active_sessions[$router_id] = [];
        if (class_exists('RouterosAPI')) {
            $api = new RouterosAPI();
            $api->port = $v['api_port'];
            $api->timeout = 2; // quick timeout for live checks
            if ($api->connect($v['router_ip'], $v['r_user'], $v['r_pass'])) {
                $print = $api->comm("/ppp/active/print");
                if (is_array($print)) {
                    foreach ($print as $sess) {
                        if (isset($sess['name'])) {
                            $active_sessions[$router_id][$sess['name']] = [
                                'caller' => $sess['caller-id'] ?? '',
                                'uptime' => $sess['uptime'] ?? ''
                            ];
                        }
                    }
                }
                $api->disconnect();
            }
        }
    }
}

// Fetch port forwards mapped for this customer's VPNs
$ports_stmt = $db->prepare("SELECT pf.*, v.vpn_user, v.vpn_ip, r.name as router_name 
                            FROM vpn_port_forwards pf 
                            JOIN vpn_accounts v ON pf.vpn_id = v.id 
                            JOIN vpn_routers r ON v.router_id = r.id 
                            WHERE v.customer_id = ? 
                            ORDER BY pf.id DESC");
$ports_stmt->execute([$id]);
$ports = $ports_stmt->fetchAll(PDO::FETCH_ASSOC);

$msg   = $_GET['msg']   ?? '';
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($header_title) ? htmlspecialchars($header_title) : "VPN Management" ?> | <?= htmlspecialchars($settings['site_name'] ?? 'NUR LAB ISP') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css?v=2.0') : '../assets/css/dashboard.css?v=2.0' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (!empty($settings['favicon_path'])): ?>
        <link rel="icon" type="image/png" href="<?= function_exists('base_url') ? base_url($settings['favicon_path']) : '../' . htmlspecialchars($settings['favicon_path']) ?>?v=<?= time() ?>">
    <?php endif; ?>
    <style>
        .customer-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 24px;
            max-width: 100%;
            margin: 0 auto;
            align-items: start;
        }
        .customer-grid > div {
            min-width: 0;
            width: 100%;
        }
        .table-scroll {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
            width: 100% !important;
        }
        @media (min-width: 992px) {
            .customer-grid {
                grid-template-columns: 380px 1fr;
            }
        }
        .profile-summary-card {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.7), rgba(15, 23, 42, 0.7));
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
            text-align: center;
            backdrop-filter: blur(12px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
        }
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px auto;
            font-size: 32px;
            color: white;
            box-shadow: 0 8px 24px rgba(99, 102, 241, 0.3);
            transform: rotate(-5deg);
            transition: transform 0.3s;
        }
        .profile-summary-card:hover .profile-avatar {
            transform: rotate(0deg) scale(1.05);
        }
        .profile-title {
            color: #fff;
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 4px 0;
        }
        .profile-subtitle {
            color: #94a3b8;
            font-size: 13px;
            margin: 0 0 16px 0;
        }
        .stat-badges-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-bottom: 16px;
        }
        .stat-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 99px;
            font-size: 12px;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: #cbd5e1;
        }
        .vpn-form-card {
            margin: 0 0 24px 0 !important;
            max-width: 100% !important;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25) !important;
        }
        @media (max-width: 768px) {
            .btn-text {
                display: none !important;
            }
            .vpn-btn {
                padding: 6px 10px !important;
                min-height: auto !important;
            }
            .vpn-table-wrap {
                padding: 12px !important;
            }
            .vpn-table tbody td {
                padding: 12px 8px !important;
                font-size: 12px !important;
            }
            .vpn-table thead th {
                padding: 0 8px 4px !important;
                font-size: 10px !important;
            }
        }
    </style>
</head>
<body>
    <?php 
    $admin_sidebar_file = APPPATH . 'Views/admin/includes/sidebar.php';
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    } elseif (file_exists(__DIR__ . '/includes/sidebar.php')) {
        include __DIR__ . '/includes/sidebar.php';
    }
    ?>
    <main class="main-content">
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?= $header_title ?? 'VPN Management' ?></h2>
                <p style="color: var(--text-muted); font-size: 14px;"><?= $header_subtitle ?? '' ?></p>
            </div>
            
            <a href="<?= function_exists('base_url') ? base_url('admin/settings') : 'settings.php?tab=profile' ?>" style="margin-left: auto; display: flex; gap: 16px; align-items: center; text-decoration: none; color: inherit; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                <div style="text-align: right;">
                    <p style="font-weight: 600; font-size: 14px;">
                        <?= $_SESSION['admin_username'] ?? 'Super Admin' ?>
                    </p>
                    <p style="color: var(--text-muted); font-size: 12px;">
                        <?= $_SESSION['admin_email'] ?? 'admin@nurlab.isp' ?>
                    </p>
                </div>
                <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(99, 102, 241, 0.1); display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">
                    <i class="fas fa-user-shield" style="color: var(--primary);"></i>
                </div>
            </a>
        </header>
        
        <div style="margin-top: 20px;">

<?php if ($msg): ?>
<div class="vpn-alert vpn-alert-success">
    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="vpn-alert vpn-alert-danger">
    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div class="customer-grid">
    <!-- Left Column: Summary Card and Profile Form -->
    <div>
        <div class="profile-summary-card">
            <div class="profile-avatar">
                <i class="fas fa-user"></i>
            </div>
            <h3 class="profile-title"><?= htmlspecialchars($customer['name'] ?? '') ?></h3>
            <p class="profile-subtitle"><?= htmlspecialchars($customer['email'] ?? 'No email set') ?></p>
            
            <div class="stat-badges-container">
                <span class="stat-badge" style="border-color: rgba(52, 211, 153, 0.2); color: #34d399; background: rgba(52, 211, 153, 0.03);">
                    <i class="fas fa-wallet"></i> ৳<?= number_format($balance, 2) ?>
                </span>
                <span class="stat-badge" style="border-color: rgba(129, 140, 248, 0.2); color: #818cf8; background: rgba(129, 140, 248, 0.03);">
                    <i class="fas fa-network-wired"></i> <?= count($vpns) ?> VPNs
                </span>
                <span class="stat-badge" style="border-color: rgba(245, 158, 11, 0.2); color: #fbbf24; background: rgba(245, 158, 11, 0.03);">
                    <i class="fas fa-exchange-alt"></i> <?= count($ports) ?> Ports
                </span>
            </div>
        </div>

        <!-- Profile Edit Form inside Premium Card -->
        <div class="vpn-form-card">
            <div class="vpn-form-title">
                <i class="fas fa-user-edit"></i> Edit Profile Details
            </div>
            <form action="<?= function_exists('base_url') ? base_url('vpn/api/manage_customer.php?action=edit') : '../vpn/api/manage_customer.php?action=edit' ?>" method="POST">
                <input type="hidden" name="id" value="<?= $customer['id'] ?>">
                <input type="hidden" name="redirect" value="<?= function_exists('base_url') ? base_url('admin/vpn/vpn_edit_customer.php?id=' . $customer['id']) : '../../admin/vpn_edit_customer.php?id=' . $customer['id'] ?>">
                
                <div class="vpn-input-group" style="margin-bottom: 16px;">
                    <label class="vpn-label">Full Name</label>
                    <input type="text" name="name" class="vpn-input" value="<?= htmlspecialchars($customer['name'] ?? '') ?>" required>
                </div>
                
                <div class="vpn-input-group" style="margin-bottom: 16px;">
                    <label class="vpn-label">Phone Number</label>
                    <input type="text" name="phone" class="vpn-input" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>" required>
                </div>
                
                <div class="vpn-input-group" style="margin-bottom: 16px;">
                    <label class="vpn-label">Email (Username)</label>
                    <input type="email" name="email" class="vpn-input" value="<?= htmlspecialchars($customer['email'] ?? '') ?>">
                </div>
                
                <div class="vpn-input-group" style="margin-bottom: 16px;">
                    <label class="vpn-label">Password</label>
                    <?php
                        $is_hashed = (strpos($customer['password'] ?? '', '$2y$') === 0);
                        $display_password = $is_hashed ? '' : ($customer['password'] ?? '');
                    ?>
                    <div style="display: flex; gap: 8px;">
                        <input type="text" name="password" id="customer_password" class="vpn-input"
                               value="<?= htmlspecialchars($display_password) ?>"
                               placeholder="<?= $is_hashed ? 'Hidden. Type new to change.' : 'Leave blank to keep' ?>" style="flex:1;">
                        <button type="button" class="vpn-btn vpn-btn-outline" onclick="generateRandomPassword()" style="height: 40px; white-space: nowrap; color: #10b981; border-color: rgba(16,185,129,0.3); padding: 0 12px;" title="Generate Random Password">
                            <i class="fas fa-key"></i> Gen
                        </button>
                    </div>
                </div>
                
                <div class="vpn-input-group" style="margin-bottom: 24px;">
                    <label class="vpn-label">Address</label>
                    <textarea name="address" class="vpn-input" style="height:80px; resize:vertical;"><?= htmlspecialchars($customer['address'] ?? '') ?></textarea>
                </div>
                
                <div style="display:flex; gap:12px; margin-top:2rem;">
                    <button type="submit" class="vpn-btn vpn-btn-primary" style="flex:1; justify-content:center; height: 44px;">
                        <i class="fas fa-save"></i> Save
                    </button>
                    <a href="<?= function_exists('base_url') ? base_url('admin/vpn/customers') : 'vpn_customers.php' ?>" class="vpn-btn vpn-btn-outline" style="flex:1; justify-content:center; align-items:center; display:inline-flex; height: 44px;">Back</a>
                </div>
            </form>
        </div>

        <!-- Quick Balance Adjust Form -->
        <div class="vpn-form-card" style="margin-top: 24px !important;">
            <div class="vpn-form-title">
                <i class="fas fa-money-bill-wave"></i> Quick Balance Adjust
            </div>
            <form action="<?= function_exists('base_url') ? base_url('vpn/admin/api/adjust_balance') : '../vpn/admin/api/adjust_balance' ?>" method="POST">
                <input type="hidden" name="customer_id" value="<?= $customer['id'] ?>">
                <input type="hidden" name="redirect" value="<?= function_exists('base_url') ? base_url('admin/vpn/vpn_edit_customer.php?id=' . $id) : '../../../admin/vpn_edit_customer.php?id=' . $id ?>">
                
                <div class="vpn-input-group" style="margin-bottom: 16px;">
                    <label class="vpn-label">Action</label>
                    <select name="action" class="vpn-input" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
                        <option value="add">➕ Add Balance</option>
                        <option value="deduct">➖ Deduct Balance</option>
                    </select>
                </div>
                
                <div class="vpn-input-group" style="margin-bottom: 16px;">
                    <label class="vpn-label">Amount (৳)</label>
                    <input type="number" name="amount" step="0.01" min="0.01" class="vpn-input" placeholder="0.00" required style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
                </div>
                
                <div class="vpn-input-group" style="margin-bottom: 20px;">
                    <label class="vpn-label">Note (optional)</label>
                    <input type="text" name="note" class="vpn-input" placeholder="e.g. Cash payment" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
                </div>
                
                <button type="submit" class="vpn-btn vpn-btn-primary" style="width:100%; justify-content:center; height:40px;">
                    <i class="fas fa-coins"></i> Submit Adjustment
                </button>
            </form>
        </div>
    </div>

    <!-- Right Column: VPN Accounts & Port Forwards -->
    <div>

<!-- Customer VPN Accounts Card -->
<div class="vpn-table-wrap">
    <div class="vpn-section-header">
        <div class="vpn-section-title">
            <i class="fas fa-network-wired"></i> VPN Accounts <span class="vpn-badge-count"><?= count($vpns) ?></span>
        </div>
    </div>
    <div class="table-scroll">
        <table class="vpn-table">
            <thead>
                <tr>
                    <th>VPN User</th>
                    <th>Server / Router</th>
                    <th>VPN IP</th>
                    <th>Type</th>
                    <th>Expiry</th>
                    <th style="text-align:right; padding-right:16px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vpns as $v): ?>
                    <?php 
                        $sess = $active_sessions[$v['router_id']][$v['vpn_user']] ?? null;
                        $online = !empty($sess);
                    ?>
                    <tr>
                        <td style="font-weight:600; color:#fff;">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <?= htmlspecialchars($v['vpn_user']) ?>
                                <?php if ($online): ?>
                                    <span class="vpn-pill" style="background:rgba(16,185,129,0.15); color:#34d399; font-size:10px; padding:2px 6px;" title="Uptime: <?= htmlspecialchars($sess['uptime']) ?>"><i class="fas fa-circle" style="font-size:7px; color:#10b981; margin-right:4px;"></i> Online</span>
                                <?php else: ?>
                                    <span class="vpn-pill" style="background:rgba(255,255,255,0.05); color:#64748b; font-size:10px; padding:2px 6px;"><i class="fas fa-circle" style="font-size:7px; color:#64748b; margin-right:4px;"></i> Offline</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($v['router_name']) ?> <span style="color:#64748b; font-size:11px;">(<?= htmlspecialchars($v['router_ip']) ?>)</span></td>
                        <td style="font-family:monospace; color:#34d399;"><?= htmlspecialchars($v['vpn_ip']) ?></td>
                        <td><span class="vpn-pill"><?= strtoupper($v['vpn_type']) ?></span></td>
                        <td>
                            <form action="<?= function_exists('base_url') ? base_url('vpn/api/manage_vpn.php?action=update_expiry') : '../vpn/api/manage_vpn.php?action=update_expiry' ?>" method="POST" style="margin:0; display:inline-block;">
                                <input type="hidden" name="id" value="<?= $v['id'] ?>">
                                <input type="hidden" name="redirect" value="<?= function_exists('base_url') ? base_url('admin/vpn/vpn_edit_customer.php?id=' . $id) : '../../admin/vpn_edit_customer.php?id=' . $id ?>">
                                <?php 
                                    $is_expired = strtotime($v['expiry_date']) < time();
                                    $color = $is_expired ? '#ef4444' : '#10b981';
                                ?>
                                <input type="date" name="expiry_date" value="<?= date('Y-m-d', strtotime($v['expiry_date'])) ?>" onchange="this.form.submit()" style="background: rgba(255, 255, 255, 0.04); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 8px; color: <?= $color ?>; padding: 6px 10px; font-size: 13px; font-weight: 600; font-family: inherit; cursor: pointer; outline: none;">
                            </form>
                        </td>
                        <td style="text-align:right; padding-right:16px;">
                            <div style="display:flex; gap:6px; justify-content:flex-end;">
                                <button class="vpn-btn vpn-btn-outline" style="padding:6px 10px; font-size:12px; color:#fbbf24; border-color:rgba(245,158,11,0.3);" onclick="openAddPortModal(<?= $v['id'] ?>, '<?= htmlspecialchars($v['vpn_user']) ?>')" title="Add Port Forward">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <a href="<?= function_exists('base_url') ? base_url('vpn/api/manage_vpn.php?action=sync&id=' . $v['id'] . '&redirect=' . urlencode(base_url('admin/vpn/vpn_edit_customer.php?id=' . $id))) : '../vpn/api/manage_vpn.php?action=sync&id=' . $v['id'] . '&redirect=../../admin/vpn_edit_customer.php?id=' . $id ?>" class="vpn-btn vpn-btn-outline" style="padding:6px 10px; font-size:12px; color:#6366f1; border-color:rgba(99,102,241,0.3); text-decoration:none; display:inline-flex; align-items:center;" title="Sync to MikroTik Router">
                                    <i class="fas fa-sync-alt"></i>
                                </a>
                                <button class="vpn-btn vpn-btn-outline" style="padding:6px 10px; font-size:12px; color:#10b981; border-color:rgba(16,185,129,0.3);" onclick="copyMikrotikScript('<?= htmlspecialchars($v['router_ip']) ?>', '<?= htmlspecialchars($v['vpn_user']) ?>', '<?= htmlspecialchars($v['vpn_pass']) ?>', '<?= htmlspecialchars($v['vpn_type']) ?>')" title="Copy Mikrotik Script">
                                    <i class="fas fa-copy"></i>
                                </button>
                                <a href="<?= function_exists('base_url') ? base_url('vpn/api/manage_vpn.php?action=delete&id=' . $v['id'] . '&redirect=' . urlencode(base_url('admin/vpn/vpn_edit_customer.php?id=' . $id))) : '../vpn/api/manage_vpn.php?action=delete&id=' . $v['id'] . '&redirect=../../admin/vpn_edit_customer.php?id=' . $id ?>" class="vpn-btn vpn-btn-red" style="padding:6px 10px; font-size:12px; display:inline-flex; align-items:center;" onclick="return confirm('Are you sure you want to delete this VPN account? This will remove all ports and secrets from Mikrotik.')" title="Delete VPN Account">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($vpns)): ?>
                    <tr><td colspan="6"><div class="vpn-empty"><i class="fas fa-folder-open"></i><p>No active VPN accounts found.</p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Customer Port Forwards Card -->
<div class="vpn-table-wrap">
    <div class="vpn-section-header">
        <div class="vpn-section-title">
            <i class="fas fa-exchange-alt"></i> Port Forwards <span class="vpn-badge-count"><?= count($ports) ?></span>
        </div>
    </div>
    <div class="table-scroll">
        <table class="vpn-table">
            <thead>
                <tr>
                    <th>VPN Account</th>
                    <th>Protocol</th>
                    <th>Public Port</th>
                    <th>Private Port</th>
                    <th>Comment</th>
                    <th style="text-align:right; padding-right:16px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ports as $p): ?>
                    <tr>
                        <td style="font-weight:600; color:#fff;"><?= htmlspecialchars($p['vpn_user']) ?> <span style="color:#64748b; font-size:11px;">(<?= htmlspecialchars($p['vpn_ip']) ?>)</span></td>
                        <td><span class="vpn-pill" style="background:rgba(59,130,246,0.1); color:#60a5fa;"><?= strtoupper($p['protocol']) ?></span></td>
                        <td style="font-family:monospace; color:#f59e0b;"><?= htmlspecialchars($p['public_port']) ?></td>
                        <td style="font-family:monospace; color:#38bdf8;"><?= htmlspecialchars($p['private_port']) ?></td>
                        <td style="color:#94a3b8;"><?= htmlspecialchars($p['comment']) ?></td>
                        <td style="text-align:right; padding-right:16px;">
                            <div style="display:flex; gap:6px; justify-content:flex-end;">
                                <button class="vpn-btn vpn-btn-outline" style="padding:4px 8px; font-size:11px; color:#f59e0b; border-color:rgba(245,158,11,0.3);" onclick="openEditPortModal(<?= $p['id'] ?>, '<?= htmlspecialchars($p['protocol']) ?>', <?= $p['private_port'] ?>, '<?= htmlspecialchars($p['comment']) ?>')">
                                    <i class="fas fa-edit"></i> <span class="btn-text">Edit</span>
                                </button>
                                <a href="<?= function_exists('base_url') ? base_url('vpn/admin/api/delete_port.php?id=' . $p['id'] . '&redirect=' . urlencode(base_url('admin/vpn/vpn_edit_customer.php?id=' . $id))) : '../vpn/admin/api/delete_port.php?id=' . $p['id'] . '&redirect=../../../admin/vpn_edit_customer.php?id=' . $id ?>" class="vpn-btn vpn-btn-red" style="padding:4px 8px; font-size:11px;" onclick="return confirm('Are you sure you want to delete this port forward? This will remove the NAT rule from Mikrotik.')">
                                    <i class="fas fa-trash"></i> <span class="btn-text">Delete</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($ports)): ?>
                    <tr><td colspan="6"><div class="vpn-empty"><i class="fas fa-folder-open"></i><p>No mapped port forwards found.</p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div> <!-- End of Port Forwards Card -->

<!-- Wallet Transaction History Card -->
<div class="vpn-table-wrap">
    <div class="vpn-section-header">
        <div class="vpn-section-title">
            <i class="fas fa-history"></i> Recent Wallet Transactions
        </div>
    </div>
    <div class="table-scroll">
        <table class="vpn-table">
            <thead>
                <tr>
                    <th>TX ID</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $tx): ?>
                    <tr>
                        <td style="font-family:monospace; color:#64748b;">#<?= htmlspecialchars($tx['id']) ?></td>
                        <td style="font-size:12px;"><?= date('d M Y H:i', strtotime($tx['created_at'])) ?></td>
                        <td>
                            <?php 
                                $type = strtolower($tx['type'] ?? '');
                                if (strpos($type, 'add') !== false || strpos($type, 'deposit') !== false || strpos($type, 'credit') !== false) {
                                    echo '<span class="vpn-pill" style="background:rgba(16,185,129,0.1); color:#34d399;">CREDIT</span>';
                                } else {
                                    echo '<span class="vpn-pill" style="background:rgba(239,68,68,0.1); color:#f87171;">DEBIT</span>';
                                }
                            ?>
                        </td>
                        <td style="font-weight:600; font-family:monospace; <?= (strpos($type, 'add') !== false || strpos($type, 'deposit') !== false || strpos($type, 'credit') !== false) ? 'color:#34d399;' : 'color:#f87171;' ?>">
                            <?= (strpos($type, 'add') !== false || strpos($type, 'deposit') !== false || strpos($type, 'credit') !== false) ? '+' : '-' ?>৳<?= number_format((float)$tx['amount'], 2) ?>
                        </td>
                        <td style="color:#cbd5e1; font-size:12px;"><?= htmlspecialchars($tx['description'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($transactions)): ?>
                    <tr><td colspan="5"><div class="vpn-empty"><i class="fas fa-history"></i><p>No transactions found.</p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</div> <!-- End of Right Column -->
</div> <!-- End of Customer Grid -->

<!-- Script Modal -->
<div id="scriptModal" class="vpn-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(5,12,30,0.85); backdrop-filter: blur(10px); align-items: center; justify-content: center;">
    <div class="vpn-modal-box" style="background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); border: 1px solid rgba(16,185,129,0.2); width:95%; max-width:680px; border-radius: 16px; padding:24px; position:relative; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
        <span class="vpn-modal-close" onclick="closeModal('scriptModal')" style="position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</span>
        <div class="vpn-modal-title" style="color:#fff; margin:0 0 8px 0; font-size:18px;"><i class="fas fa-code" style="color:#10b981; margin-right:8px;"></i> Mikrotik Router Config Script <span id="script_user_label" style="color:#10b981;font-size:14px;"></span></div>
        <p style="color:#94a3b8; font-size:12px; margin-bottom:16px;">Copy the script below and paste it into your MikroTik New Terminal.</p>
        <textarea id="mikrotik_script_box" readonly style="width:100%; height:260px; background:rgba(0,0,0,0.3); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#34d399; font-family:monospace; font-size:12px; padding:12px; box-sizing:border-box; resize:none; outline:none; line-height:1.5;"></textarea>
        <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:16px;">
            <button class="vpn-btn vpn-btn-primary" onclick="copyToClipboardFromBox()"><i class="fas fa-copy"></i> Copy Script</button>
            <button class="vpn-btn vpn-btn-outline" onclick="closeModal('scriptModal')">Close</button>
        </div>
    </div>
</div>

</div>

<!-- Edit Port Modal -->
<div id="editPortModal" class="vpn-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(5,12,30,0.85); backdrop-filter: blur(10px); align-items: center; justify-content: center;">
    <div class="vpn-modal-box" style="background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); border: 1px solid rgba(245,158,11,0.2); width:95%; max-width:440px; border-radius: 16px; padding:24px; position:relative; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
        <span class="vpn-modal-close" onclick="closeModal('editPortModal')" style="position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</span>
        <div class="vpn-modal-title" style="color:#fff; margin:0 0 16px 0; font-size:18px;"><i class="fas fa-edit" style="color:#f59e0b; margin-right:8px;"></i> Edit Port Forward</div>
        <form action="<?= function_exists('base_url') ? base_url('vpn/admin/api/edit_port.php') : '../vpn/admin/api/edit_port.php' ?>" method="POST">
            <input type="hidden" name="id" id="edit_port_id">
            <input type="hidden" name="redirect" value="<?= function_exists('base_url') ? base_url('admin/vpn/vpn_edit_customer.php?id=' . $id) : '../../../admin/vpn_edit_customer.php?id=' . $id ?>">
            
            <div class="vpn-input-group" style="margin-bottom: 16px;">
                <label class="vpn-label">Protocol</label>
                <select name="protocol" id="edit_port_protocol" class="vpn-input" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
                    <option value="tcp">TCP</option>
                    <option value="udp">UDP</option>
                </select>
            </div>
            
            <div class="vpn-input-group" style="margin-bottom: 16px;">
                <label class="vpn-label">Private Port</label>
                <input type="number" name="private_port" id="edit_port_private" class="vpn-input" min="1" max="65535" required style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
            </div>
            
            <div class="vpn-input-group" style="margin-bottom: 20px;">
                <label class="vpn-label">Comment (Label)</label>
                <input type="text" name="comment" id="edit_port_comment" class="vpn-input" required style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
            </div>
            
            <div class="vpn-modal-footer" style="display: flex; gap:10px;">
                <button type="submit" class="vpn-btn vpn-btn-primary" style="flex:1; justify-content:center; height:40px;"><i class="fas fa-save"></i> Save Changes</button>
                <button type="button" class="vpn-btn vpn-btn-outline" style="height:40px;" onclick="closeModal('editPortModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Port Modal -->
<div id="addPortModal" class="vpn-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(5,12,30,0.85); backdrop-filter: blur(10px); align-items: center; justify-content: center;">
    <div class="vpn-modal-box" style="background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); border: 1px solid rgba(16,185,129,0.2); width:95%; max-width:440px; border-radius: 16px; padding:24px; position:relative; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
        <span class="vpn-modal-close" onclick="closeModal('addPortModal')" style="position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</span>
        <div class="vpn-modal-title" style="color:#fff; margin:0 0 16px 0; font-size:18px;"><i class="fas fa-plus-circle" style="color:#10b981; margin-right:8px;"></i> Add Port Forward</div>
        <form action="<?= function_exists('base_url') ? base_url('vpn/admin/api/add_port.php') : '../vpn/admin/api/add_port.php' ?>" method="POST">
            <input type="hidden" name="vpn_id" id="add_port_vpn_id">
            <input type="hidden" name="redirect" value="<?= function_exists('base_url') ? base_url('admin/vpn/vpn_edit_customer.php?id=' . $id) : '../../../admin/vpn_edit_customer.php?id=' . $id ?>">
            
            <div style="background: rgba(16,185,129,0.05); border: 1px solid rgba(16,185,129,0.15); padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 13px; color: #94a3b8;">
                Adding port forward for user: <strong id="add_port_user_label" style="color: #fff;"></strong>. 
                <span style="display:block; font-size:11px; margin-top:4px; color: #10b981;"><i class="fas fa-magic"></i> Public port will be automatically allocated from the free pool.</span>
            </div>

            <div class="vpn-input-group" style="margin-bottom: 16px;">
                <label class="vpn-label">Protocol</label>
                <select name="protocol" class="vpn-input" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
                    <option value="tcp">TCP</option>
                    <option value="udp">UDP</option>
                </select>
            </div>
            
            <div class="vpn-input-group" style="margin-bottom: 16px;">
                <label class="vpn-label">Private Port (Target Port)</label>
                <input type="number" name="private_port" class="vpn-input" min="1" max="65535" placeholder="e.g. 80" required style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
            </div>
            
            <div class="vpn-input-group" style="margin-bottom: 20px;">
                <label class="vpn-label">Comment (Label)</label>
                <input type="text" name="comment" class="vpn-input" placeholder="e.g. Web Server" required style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
            </div>
            
            <div class="vpn-modal-footer" style="display: flex; gap:10px;">
                <button type="submit" class="vpn-btn vpn-btn-primary" style="flex:1; justify-content:center; height:40px;"><i class="fas fa-plus"></i> Add Port</button>
                <button type="button" class="vpn-btn vpn-btn-outline" style="height:40px;" onclick="closeModal('addPortModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

</div>
</main>

<script>
    function openModal(id) {
        document.getElementById(id).style.display = 'flex';
    }
    function closeModal(id) {
        document.getElementById(id).style.display = 'none';
    }

    function generateRandomPassword() {
        const chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*";
        let pass = "";
        for (let i = 0; i < 12; i++) {
            pass += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('customer_password').value = pass;
    }

    function openAddPortModal(vpnId, vpnUser) {
        document.getElementById('add_port_vpn_id').value = vpnId;
        document.getElementById('add_port_user_label').innerText = vpnUser;
        openModal('addPortModal');
    }

    function openEditPortModal(id, protocol, privatePort, comment) {
        document.getElementById('edit_port_id').value = id;
        document.getElementById('edit_port_protocol').value = protocol;
        document.getElementById('edit_port_private').value = privatePort;
        document.getElementById('edit_port_comment').value = comment;
        openModal('editPortModal');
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
        box.select();
        box.setSelectionRange(0, 99999);
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(box.value).then(() => {
                alert("Script copied successfully!");
            }).catch(err => {
                document.execCommand("copy");
                alert("Script copied successfully (fallback)!");
            });
        } else {
            document.execCommand("copy");
            alert("Script copied successfully!");
        }
    }
</script>
</body>
</html>
