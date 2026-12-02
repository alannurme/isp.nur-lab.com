<?php
// admin/vpn_routers.php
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
$active_page = 'vpn_routers';
$header_title = 'All Routers';
$header_subtitle = 'Manage your main Mikrotik servers';

$stmt = $db->query("SELECT * FROM vpn_routers ORDER BY id DESC");
$routers = $stmt->fetchAll(PDO::FETCH_ASSOC);
session_write_close();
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"></noscript>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (!empty($settings['favicon_path'])): ?>
        <link class="favicon" rel="icon" type="image/png" href="../<?= htmlspecialchars($settings['favicon_path']) ?>?v=<?= time() ?>">
    <?php endif; ?>
    <style>
        .table-scroll {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
            width: 100% !important;
        }
        .vpn-table-wrap {
            overflow: visible !important;
        }
        @media (max-width: 768px) {
            .vpn-section-header { flex-direction: column; align-items: stretch !important; gap: 10px !important; }
            .vpn-btn-primary { width: 100% !important; justify-content: center !important; }
            .vpn-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 12px !important; }
            .vpn-stat-card { padding: 14px !important; }
            .vpn-stat-value { font-size: 20px !important; }
        }
        @media (max-width: 480px) {
            .vpn-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; }
            .vpn-stat-card { padding: 10px !important; }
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
                    <p style="font-weight: 600; font-size: 14px;"><?= $_SESSION['admin_username'] ?? 'Super Admin' ?></p>
                    <p style="color: var(--text-muted); font-size: 12px;"><?= $_SESSION['admin_email'] ?? 'admin@nurlab.isp' ?></p>
                </div>
                <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(99, 102, 241, 0.1); display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">
                    <i class="fas fa-user-shield" style="color: var(--primary);"></i>
                </div>
            </a>
        </header>
        
        <div style="margin-top: 20px;">
            <?php if (!empty($_GET['msg'])): ?>
                <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.3); color: #34d399; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-weight: 500; font-size: 14px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_GET['msg']) ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($_GET['error'])): ?>
                <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3); color: #f87171; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-weight: 500; font-size: 14px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($_GET['error']) ?>
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="vpn-stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:24px;">
                <div class="vpn-stat-card">
                    <div class="vpn-stat-icon purple"><i class="fas fa-server"></i></div>
                    <div class="vpn-stat-info">
                        <div class="vpn-stat-label">Total Routers</div>
                        <div class="vpn-stat-value"><?= count($routers) ?></div>
                    </div>
                </div>
                <div class="vpn-stat-card">
                    <div class="vpn-stat-icon green"><i class="fas fa-check-circle"></i></div>
                    <div class="vpn-stat-info">
                        <div class="vpn-stat-label">Active</div>
                        <div class="vpn-stat-value"><?= count($routers) ?></div>
                    </div>
                </div>
            </div>

            <!-- Router Table -->
            <div class="vpn-table-wrap">
                <div class="vpn-section-header">
                    <div class="vpn-section-title">
                        <i class="fas fa-server"></i> Router List
                        <span class="vpn-badge-count"><?= count($routers) ?></span>
                    </div>
                    <div class="vpn-actions" style="display: flex; gap: 10px; align-items: center;">
                        <a href="<?= function_exists('base_url') ? base_url('admin/vpn/routers/add?server_type=mikrotik') : 'vpn_add_router.php?server_type=mikrotik' ?>" class="vpn-btn vpn-btn-primary" style="background: linear-gradient(135deg, #6366f1, #4f46e5); display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas fa-network-wired"></i> Add Router (MikroTik)
                        </a>
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="vpn-table" style="width: 100%; min-width: 950px;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Router</th>
                                <th>VPN Config & Pool</th>
                                <th>IP Address</th>
                                <th>Public Key</th>
                                <th>Status</th>
                                <th style="text-align: right; width: 280px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($routers as $r): ?>
                            <tr>
                                <td><span style="color:var(--text-muted);font-size:12px;">#<?= $r['id'] ?></span></td>
                                <td>
                                    <div class="vpn-user-cell">
                                        <div class="vpn-avatar" style="background:rgba(139,92,246,0.15);color:#a78bfa;">
                                            <i class="fas fa-server" style="font-size:14px;"></i>
                                        </div>
                                        <div>
                                            <div class="vpn-user-name" style="font-weight:600; color:#fff;"><?= htmlspecialchars($r['name']) ?></div>
                                            <div class="vpn-user-phone" style="font-size:12px; color:#94a3b8;"><?= htmlspecialchars($r['username']) ?>@mikrotik</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <?php 
                                            $vType = strtoupper($r['vpn_type'] ?? 'NOT CONFIG');
                                            $badgeBg = 'rgba(99,102,241,0.15)'; $badgeColor = '#818cf8';
                                            if ($vType === 'WIREGUARD' || $vType === 'WG') { $badgeBg = 'rgba(16,185,129,0.15)'; $badgeColor = '#34d399'; }
                                            elseif ($vType === 'VPS') { $badgeBg = 'rgba(14,165,233,0.15)'; $badgeColor = '#38bdf8'; }
                                            elseif ($vType === 'L2TP') { $badgeBg = 'rgba(234,179,8,0.15)'; $badgeColor = '#facc15'; }
                                            elseif ($vType === 'PPTP') { $badgeBg = 'rgba(236,72,153,0.15)'; $badgeColor = '#f472b6'; }
                                        ?>
                                        <div style="margin-bottom: 4px;">
                                            <span style="background:<?= $badgeBg ?>; color:<?= $badgeColor ?>; font-weight:700; font-size:11px; padding:2px 8px; border-radius:6px; letter-spacing:0.5px; border:1px solid <?= $badgeColor ?>33;"><?= $vType === 'VPS' ? 'VPS (LINUX)' : $vType ?></span>
                                        </div>
                                        <div style="font-size:12px; color:#cbd5e1; font-family:monospace;">
                                            <i class="fas fa-network-wired" style="color:#64748b; margin-right:4px;"></i>
                                            <?= htmlspecialchars($r['pool_range'] ?? 'No pool range') ?>
                                            <?php if (!empty($r['pool_name'])): ?>
                                                <span style="color:#64748b; font-size:11px;">(<?= htmlspecialchars($r['pool_name']) ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size:13px; color:#e2e8f0; font-family:monospace;">
                                        <?= htmlspecialchars($r['ip_address']) ?>
                                    </div>
                                    <div style="font-size:11px; color:#64748b;">
                                        API Port: <?= (int)$r['api_port'] ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($r['wireguard_public_key'])): ?>
                                        <span style="font-family:monospace; font-size:11px; color:#a78bfa; background:rgba(139,92,246,0.1); padding:3px 6px; border-radius:4px; border:1px solid rgba(139,92,246,0.2);" title="<?= htmlspecialchars($r['wireguard_public_key']) ?>">
                                            <?= htmlspecialchars(substr($r['wireguard_public_key'], 0, 14)) ?>...
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#64748b; font-size:12px;">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="vpn-status online">Online</span></td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">
                                        <button class="vpn-btn vpn-btn-purple" style="padding: 4px 8px; font-size:11px;" onclick="openSyncModal(<?= $r['id'] ?>)"><i class="fas fa-sync"></i> Sync</button>
                                        <button class="vpn-btn vpn-btn-green" style="padding: 4px 8px; font-size:11px;" onclick="testRouter(<?= $r['id'] ?>)"><i class="fas fa-plug"></i> Test</button>
                                        <button class="vpn-btn vpn-btn-yellow" style="padding: 4px 8px; font-size:11px;" onclick="openSetupWizard(<?= $r['id'] ?>, '<?= htmlspecialchars($r['vpn_type'] ?? '') ?>', '<?= htmlspecialchars($r['pool_name'] ?? '') ?>', '<?= htmlspecialchars($r['pool_range'] ?? '') ?>', '<?= htmlspecialchars($r['server_type'] ?? '') ?>')"><i class="fas fa-magic"></i> Setup</button>
                                        <a href="<?= function_exists('base_url') ? base_url('admin/vpn/vpn_edit_router.php?id=' . $r['id']) : 'vpn_edit_router.php?id=' . $r['id'] ?>" class="vpn-btn vpn-btn-blue" style="padding: 4px 8px; font-size:11px;"><i class="fas fa-edit"></i> Edit</a>
                                        <a href="<?= function_exists('base_url') ? base_url('admin/vpn/api/manage_router.php?action=delete&id=' . $r['id']) : '../vpn/api/manage_router.php?action=delete&id=' . $r['id'] ?>" class="vpn-btn vpn-btn-red" style="padding: 4px 8px; font-size:11px;" onclick="return confirm('Delete this router?')"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($routers)): ?>
                            <tr><td colspan="7">
                                <div class="vpn-empty">
                                    <i class="fas fa-server"></i>
                                    <p>No routers configured yet. <a href="vpn_add_router.php" style="color:var(--primary);">Add one now</a></p>
                                </div>
                            </td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Test Modal -->
    <div id="testModal" class="vpn-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(5,12,30,0.85); backdrop-filter: blur(10px); align-items: center; justify-content: center;">
        <div class="vpn-modal-box" style="background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); border: 1px solid rgba(99,102,241,0.2); width:95%; max-width:640px; border-radius: 16px; padding:24px; position:relative; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
            <span class="vpn-modal-close" onclick="closeModal('testModal')" style="position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</span>
            <div class="vpn-modal-title" style="color:#fff; margin:0 0 16px 0; font-size:18px;"><i class="fas fa-plug" style="color:#10b981; margin-right:8px;"></i> Router Connectivity Test</div>
            <div id="test-results" style="background:#000;padding:1.25rem;border-radius:10px;font-family:monospace;font-size:13px;max-height:280px;overflow-y:auto;white-space:pre-wrap;color:#34d399;border:1px solid rgba(255,255,255,0.08); margin-bottom: 20px;">Initializing…</div>
            <div class="vpn-modal-footer" style="display: flex; justify-content: flex-end;">
                <button class="vpn-btn vpn-btn-primary" onclick="closeModal('testModal')">Close</button>
            </div>
        </div>
    </div>

    <!-- Setup Modal -->
    <div id="setupServerModal" class="vpn-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(5,12,30,0.85); backdrop-filter: blur(10px); align-items: center; justify-content: center;">
        <div class="vpn-modal-box" style="background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); border: 1px solid rgba(99,102,241,0.2); width:95%; max-width:440px; border-radius: 16px; padding:24px; position:relative; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
            <span class="vpn-modal-close" onclick="closeModal('setupServerModal')" style="position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</span>
            <div class="vpn-modal-title" style="color:#fff; margin:0 0 16px 0; font-size:18px;"><i class="fas fa-magic" style="color:#eab308; margin-right:8px;"></i> VPN Server Setup Wizard</div>
            <form action="<?= function_exists('base_url') ? base_url('admin/vpn/api/setup_server.php') : 'api/setup_server.php' ?>" method="POST">
                <input type="hidden" name="router_id" id="setup_router_id">
                <div class="vpn-input-group" style="margin-bottom:16px;">
                    <label class="vpn-label" style="display:block; margin-bottom:6px; color:#94a3b8; font-size:12px;">Pool Name</label>
                    <input type="text" name="pool_name" id="setup_pool_name" value="vpn_pool_ovpn" class="vpn-input" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;" required>
                </div>
                <div class="vpn-input-group" style="margin-bottom:16px;">
                    <label class="vpn-label" style="display:block; margin-bottom:6px; color:#94a3b8; font-size:12px;">IP Range</label>
                    <input type="text" name="pool_range" id="setup_pool_range" value="172.16.10.10-172.16.10.254" class="vpn-input" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;" required>
                </div>
                <div class="vpn-input-group" style="margin-bottom:20px;">
                    <label class="vpn-label" style="display:block; margin-bottom:6px; color:#94a3b8; font-size:12px;">VPN Type</label>
                    <select name="vpn_type" id="setup_vpn_type" onchange="updatePoolAndRange(this)" class="vpn-input" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
                        <option value="ovpn" selected>OpenVPN Server</option>
                        <option value="wireguard">WireGuard Server</option>
                        <option value="l2tp">L2TP Server</option>
                        <option value="pptp">PPTP Server</option>
                    </select>
                </div>
                <div class="vpn-modal-footer" style="display: flex; gap:10px;">
                    <button type="submit" class="vpn-btn vpn-btn-primary" style="flex:1;justify-content:center;height:40px;"><i class="fas fa-rocket"></i> Start Setup</button>
                    <button type="button" class="vpn-btn vpn-btn-outline" style="height:40px;" onclick="closeModal('setupServerModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- VPS WireGuard Setup Modal -->
    <div id="vpsSetupModal" class="vpn-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(5,12,30,0.85); backdrop-filter: blur(10px); align-items: center; justify-content: center;">
        <div class="vpn-modal-box" style="background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); border: 1px solid rgba(14,165,233,0.3); width:95%; max-width:680px; border-radius: 16px; padding:24px; position:relative; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
            <span class="vpn-modal-close" onclick="closeModal('vpsSetupModal')" style="position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</span>
            <div class="vpn-modal-title" style="color:#fff; margin:0 0 12px 0; font-size:18px; display:flex; align-items:center; gap:10px;">
                <i class="fas fa-server" style="color:#0ea5e9;"></i> 
                Linux VPS WireGuard Server Installer Script
            </div>
            <p style="color:#94a3b8; font-size:13px; margin-bottom:16px; line-height:1.5;">
                Run this automated 1-click script via SSH on your Linux VPS (Ubuntu/Debian/CentOS). It installs WireGuard, configures IP forwarding (`172.16.12.0/24`), enables NAT, and sets up firewall rules automatically.
            </p>

            <div style="position:relative; margin-bottom:18px;">
                <div id="vps-auto-setup-output" style="background:#0a0f1d; color:#38bdf8; padding:16px; border-radius:10px; font-family:monospace; font-size:12px; max-height:220px; overflow-y:auto; border:1px solid rgba(255,255,255,0.08); white-space:pre-wrap; word-break:break-all;">Click "Auto Install via SSH" below to automatically install and configure WireGuard on your VPS via SSH!</div>
            </div>

            <div style="background:rgba(14,165,233,0.1); border:1px solid rgba(14,165,233,0.2); border-radius:10px; padding:12px; margin-bottom:16px;">
                <div style="color:#38bdf8; font-weight:700; font-size:12px; margin-bottom:4px;"><i class="fas fa-info-circle"></i> Automatic SSH Execution:</div>
                <div style="color:#cbd5e1; font-size:12px; line-height:1.5;">
                    System will connect to VPS via SSH (Port 22/custom), install WireGuard, enable IP Forwarding (`172.16.12.0/24`), and setup Firewall NAT automatically without manual command typing.
                </div>
            </div>

            <div class="vpn-modal-footer" style="display: flex; gap:10px; justify- flex-end;">
                <button id="vpsAutoInstallBtn" class="vpn-btn vpn-btn-primary" onclick="runVpsAutoSetup()" style="background:linear-gradient(135deg, #0ea5e9, #0284c7); height:40px; font-weight:700; flex:1; justify-content:center;">
                    <i class="fas fa-magic"></i> Auto Install via SSH Now
                </button>
                <button class="vpn-btn vpn-btn-outline" onclick="closeModal('vpsSetupModal')" style="height:40px;">Close</button>
            </div>
        </div>
    </div>
    <div id="syncVpnModal" class="vpn-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(5,12,30,0.85); backdrop-filter: blur(10px); align-items: center; justify-content: center;">
        <div class="vpn-modal-box" style="background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); border: 1px solid rgba(99,102,241,0.2); width:95%; max-width:440px; border-radius: 16px; padding:24px; position:relative; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
            <span class="vpn-modal-close" onclick="closeModal('syncVpnModal')" style="position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</span>
            <div class="vpn-modal-title" style="color:#fff; margin:0 0 16px 0; font-size:18px;"><i class="fas fa-sync" style="color:#818cf8; margin-right:8px;"></i> Sync VPNs to Router</div>
            <form id="syncVpnForm" action="../vpn/api/sync_vpns.php" method="POST">
                <input type="hidden" name="router_id" id="sync_router_id">
                <p style="color:var(--text-muted);margin-bottom:20px;font-size:14px; line-height:1.5;">This will push all VPN accounts from the database to the selected Mikrotik router. Existing accounts will be skipped.</p>
                <div class="vpn-modal-footer" style="display: flex; gap: 10px;">
                    <button type="submit" class="vpn-btn vpn-btn-primary" style="flex:1;justify-content:center;height:40px;"><i class="fas fa-sync"></i> Sync Now</button>
                    <button type="button" class="vpn-btn vpn-btn-outline" style="height:40px;" onclick="closeModal('syncVpnModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
        }
        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        function testRouter(id) {
            openModal('testModal');
            const resBox = document.getElementById('test-results');
            resBox.textContent = '⚡ Testing connection to router #' + id + '...\nConnecting to MikroTik API...\n';
            fetch('<?= function_exists('base_url') ? base_url('admin/vpn/vpn_test_router.php') : 'vpn_test_router.php' ?>?id=' + id + '&_t=' + Date.now())
                .then(r => {
                    if (!r.ok) {
                        throw new Error('HTTP Status ' + r.status + ' (' + r.statusText + ')');
                    }
                    return r.text();
                })
                .then(t => { resBox.textContent = t; })
                .catch(e => { resBox.textContent = '⚠️ Network Error: ' + e.message; });
        }

        function updatePoolAndRange(selectElem) {
            var form = selectElem.form || selectElem.closest('form');
            var type = selectElem.value;
            var poolInput = form.querySelector('input[name="pool_name"]');
            var rangeInput = form.querySelector('input[name="pool_range"]');
            
            if (!poolInput || !rangeInput) return;
            
            if (type === 'wireguard') {
                poolInput.value = 'vpn_pool_wireguard';
                rangeInput.value = '172.16.12.10-172.16.12.254';
            } else if (type === 'l2tp') {
                poolInput.value = 'vpn_pool_l2tp';
                rangeInput.value = '172.16.11.10-172.16.11.254';
            } else if (type === 'pptp') {
                poolInput.value = 'vpn_pool_pptp';
                rangeInput.value = '172.16.13.10-172.16.13.254';
            } else { // ovpn
                poolInput.value = 'vpn_pool_ovpn';
                rangeInput.value = '172.16.10.10-172.16.10.254';
            }
        }

        let activeVpsId = null;

        function openSetupWizard(id, currentType, currentPoolName, currentPoolRange, vType) {
            activeVpsId = id;
            if (currentType === 'vps' || vType === 'vps') {
                openModal('vpsSetupModal');
                const outBox = document.getElementById('vps-auto-setup-output');
                if (outBox) outBox.textContent = 'Ready to setup VPS #' + id + '. Click "Auto Install via SSH Now" below.';
                return;
            }
            document.getElementById('setup_router_id').value = id;
            var select = document.getElementById('setup_vpn_type');
            if (select) {
                if (currentType) {
                    select.value = currentType.toLowerCase();
                }
                updatePoolAndRange(select);
            }
            if (currentPoolName) {
                document.getElementById('setup_pool_name').value = currentPoolName;
            }
            if (currentPoolRange) {
                document.getElementById('setup_pool_range').value = currentPoolRange;
            }
            openModal('setupServerModal');
        }

        function runVpsAutoSetup() {
            if (!activeVpsId) {
                alert('No VPS selected!');
                return;
            }
            const outBox = document.getElementById('vps-auto-setup-output');
            const btn = document.getElementById('vpsAutoInstallBtn');
            outBox.textContent = '🚀 Connecting to VPS via SSH...\nExecuting automated WireGuard setup commands...\nPlease wait...\n';
            if (btn) btn.disabled = true;

            fetch('<?= function_exists('base_url') ? base_url('admin/vpn/setup-vps') : 'setup-vps' ?>?id=' + activeVpsId + '&_t=' + Date.now())
                .then(r => {
                    if (!r.ok) throw new Error('HTTP Status ' + r.status);
                    return r.text();
                })
                .then(t => {
                    outBox.textContent = t;
                    if (btn) btn.disabled = false;
                })
                .catch(e => {
                    outBox.textContent = '⚠️ SSH Execution Failed: ' + e.message;
                    if (btn) btn.disabled = false;
                });
        }

        function openSyncModal(id) {
            document.getElementById('sync_router_id').value = id;
            openModal('syncVpnModal');
        }

        // Instant Navigation Switch for VPN Routers Page Links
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
