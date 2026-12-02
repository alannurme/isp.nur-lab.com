<?php
// admin/vpn_dashboard.php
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
// Fetch settings for Site Name / Logo / Favicon
$settings_rows = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$current_page = 'vpn_dashboard.php';

// Fetch stats from DB
$total_customers = $db->query("SELECT COUNT(*) FROM vpn_customers")->fetchColumn();
$total_vpns = $db->query("SELECT COUNT(*) FROM vpn_accounts")->fetchColumn();
$total_forwards = $db->query("SELECT COUNT(*) FROM vpn_port_forwards")->fetchColumn();

// Fetch recent VPNs
$stmt = $db->query("SELECT v.*, c.name as customer_name FROM vpn_accounts v 
                    LEFT JOIN vpn_customers c ON v.customer_id = c.id 
                    ORDER BY v.id DESC LIMIT 5");
$recent_vpns = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VPN Dashboard | <?= htmlspecialchars($settings['site_name'] ?? 'NUR LAB ISP') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <style>
        @media (max-width: 768px) {
            .vpn-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 12px !important; }
            .vpn-stat-card { padding: 14px !important; gap: 10px !important; }
            .vpn-stat-value { font-size: 20px !important; }
            .vpn-stat-icon { width: 42px !important; height: 42px !important; font-size: 16px !important; }
        }
        @media (max-width: 480px) {
            .vpn-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; }
            .vpn-stat-card { padding: 10px !important; }
            .vpn-stat-value { font-size: 16px !important; }
            .vpn-stat-label { font-size: 10px !important; }
            .vpn-stat-sub { display: none !important; }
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
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">VPN Dashboard</h2>
                <p style="color: var(--text-muted); font-size: 14px;">System Overview & Monitor</p>
            </div>
            <a href="settings.php?tab=profile" style="margin-left: auto; display: flex; gap: 16px; align-items: center; text-decoration: none; color: inherit; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                <div style="text-align: right;">
                    <p style="font-weight: 600; font-size: 14px;"><?= $_SESSION['admin_username'] ?? 'Super Admin' ?></p>
                    <p style="color: var(--text-muted); font-size: 12px;"><?= $_SESSION['admin_email'] ?? 'admin@nurlab.isp' ?></p>
                </div>
                <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(99, 102, 241, 0.1); display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">
                    <i class="fas fa-user-shield" style="color: var(--primary);"></i>
                </div>
            </a>
        </header>

        <div style="margin-top: 20px;">
            <!-- Stats Grid -->
            <div class="vpn-stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); margin-bottom: 32px;">
                <div class="vpn-stat-card">
                    <div class="vpn-stat-icon purple"><i class="fas fa-users"></i></div>
                    <div class="vpn-stat-info">
                        <div class="vpn-stat-label">Total Customers</div>
                        <div class="vpn-stat-value"><?= $total_customers ?></div>
                        <div class="vpn-stat-sub">Active client accounts</div>
                    </div>
                </div>
                <div class="vpn-stat-card">
                    <div class="vpn-stat-icon green"><i class="fas fa-check-circle"></i></div>
                    <div class="vpn-stat-info">
                        <div class="vpn-stat-label">Active VPNs</div>
                        <div class="vpn-stat-value"><?= $total_vpns ?></div>
                        <div class="vpn-stat-sub">Running tunnels</div>
                    </div>
                </div>
                <div class="vpn-stat-card">
                    <div class="vpn-stat-icon orange"><i class="fas fa-random"></i></div>
                    <div class="vpn-stat-info">
                        <div class="vpn-stat-label">Port Forwards</div>
                        <div class="vpn-stat-value"><?= $total_forwards ?></div>
                        <div class="vpn-stat-sub">Active NAT rules</div>
                    </div>
                </div>
                <div class="vpn-stat-card" style="background: linear-gradient(135deg, rgba(99,102,241,0.2) 0%, rgba(168,85,247,0.2) 100%); border-color: rgba(99,102,241,0.3);">
                    <div class="vpn-stat-icon blue"><i class="fas fa-server"></i></div>
                    <div class="vpn-stat-info">
                        <div class="vpn-stat-label">Server Status</div>
                        <div class="vpn-stat-value" style="color: #60a5fa;">Online</div>
                        <div class="vpn-stat-sub">VPN Core active</div>
                    </div>
                </div>
            </div>

            <!-- Recent Connections Table -->
            <div class="vpn-table-wrap">
                <div class="vpn-section-header">
                    <div class="vpn-section-title">
                        <i class="fas fa-network-wired"></i> Recent Connections
                    </div>
                    <div class="vpn-actions">
                        <a href="vpn_tunnels.php" class="vpn-btn vpn-btn-primary">
                            <i class="fas fa-external-link-alt"></i> View All
                        </a>
                    </div>
                </div>
                <div class="table-scroll" style="overflow-x: auto; -webkit-overflow-scrolling: touch; width: 100%;">
                    <table class="vpn-table" style="width: 100%; min-width: 650px;">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>VPN IP Address</th>
                            <th>Type</th>
                            <th>Created Date</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_vpns as $vpn): ?>
                        <tr>
                            <td>
                                <div class="vpn-user-cell">
                                    <div class="vpn-avatar" style="background:rgba(99,102,241,0.15);color:#818cf8;">
                                        <?= strtoupper(mb_substr($vpn['customer_name'] ?? 'U', 0, 1)) ?>
                                    </div>
                                    <div class="vpn-user-name"><?= htmlspecialchars($vpn['customer_name'] ?? 'Unassigned') ?></div>
                                </div>
                            </td>
                            <td><span class="vpn-code"><?= $vpn['vpn_ip'] ?></span></td>
                            <td><span class="vpn-pill"><?= strtoupper($vpn['vpn_type']) ?></span></td>
                            <td style="color: var(--text-muted); font-size: 13px;"><?= date('M d, Y', strtotime($vpn['created_at'])) ?></td>
                            <td><span class="vpn-status active">Connected</span></td>
                            <td>
                                <div style="display: flex; gap: 6px; justify-content: flex-end;">
                                    <a href="vpn_tunnels.php" class="vpn-btn vpn-btn-outline" style="padding: 4px 10px; font-size: 12px;">Manage</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($recent_vpns)): ?>
                        <tr><td colspan="6"><div class="vpn-empty"><i class="fas fa-network-wired"></i><p>No recent connections found.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
