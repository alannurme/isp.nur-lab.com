<?php 
require_once __DIR__ . '/../../includes/auth_check.php'; 
require_once __DIR__ . '/../../includes/db.php';

// Fetch settings
$settings_stmt = $db->query("SELECT * FROM vpn_settings");
$config = [];
if ($settings_stmt) {
    while($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
        $config[$row['key']] = $row['value'];
    }
}
$site_name = $config['site_name'] ?? 'MikroVPN Pro';

// Query open support tickets
$open_tickets_stmt = $db->query("SELECT COUNT(*) FROM vpn_support_tickets WHERE status = 'open'");
$open_tickets_count = $open_tickets_stmt ? (int)$open_tickets_stmt->fetchColumn() : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? ($header_title . ' | ' . $site_name) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin.css?v=3.1.3_<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <?php if(!empty($config['site_favicon'])): ?>
        <link rel="icon" type="image/x-icon" href="../<?= $config['site_favicon'] ?>">
    <?php endif; ?>
    <script>
        function toggleSubmenu(id) {
            const submenu = document.getElementById(id);
            const isVisible = submenu.style.display === 'block';
            submenu.style.display = isVisible ? 'none' : 'block';
        }
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }
        if (window.self !== window.top) {
            document.write('<style>body { scrollbar-width: none !important; -ms-overflow-style: none !important; overflow-y: auto !important; } body::-webkit-scrollbar { display: none !important; } .sidebar, .sidebar-overlay, .sidebar-toggle-btn, .whatsapp-btn-container { display: none !important; } .main-content { margin-left: 0 !important; width: 100% !important; padding: 1.25rem !important; } .header { display: none !important; } .welcome-text { display: none !important; } .stats-grid { gap: 1rem !important; margin-bottom: 1.5rem !important; } .stat-card { padding: 1rem 1.25rem !important; border-radius: 16px !important; } .stat-value { font-size: 1.6rem !important; margin: 0.25rem 0 !important; } .table-container { padding: 1.25rem !important; border-radius: 16px !important; } th, td { padding: 0.75rem 1rem !important; font-size: 0.82rem !important; }</style>');
        }
        
        // Auto theme detection from parent panel
        window.addEventListener('DOMContentLoaded', function() {
            if (window.self !== window.top && window.parent && window.parent.document) {
                try {
                    const parentBody = window.parent.document.body;
                    const style = window.getComputedStyle(parentBody);
                    const bgColor = style.backgroundColor;
                    
                    const urlParams = new URLSearchParams(window.location.search);
                    const themeParam = urlParams.get('theme');
                    
                    let isLight = (themeParam === 'light');
                    if (!isLight && bgColor.startsWith('rgb')) {
                        const rgb = bgColor.match(/\d+/g);
                        if (rgb && rgb.length >= 3) {
                            const r = parseInt(rgb[0], 10);
                            const g = parseInt(rgb[1], 10);
                            const b = parseInt(rgb[2], 10);
                            const brightness = ((r * 299) + (g * 587) + (b * 114)) / 1000;
                            isLight = brightness > 150;
                        }
                    }
                    
                    if (isLight) {
                        document.documentElement.style.setProperty('--bg-dark', '#f8fafc');
                        document.documentElement.style.setProperty('--bg-card', '#ffffff');
                        document.documentElement.style.setProperty('--text-main', '#0f172a');
                        document.documentElement.style.setProperty('--text-muted', '#64748b');
                        
                        const css = `
                            body { background-image: none !important; color: #0f172a !important; }
                            .stat-card, .table-container, .card { 
                                background: #ffffff !important; 
                                border: 1px solid rgba(0, 0, 0, 0.08) !important;
                                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04) !important;
                            }
                            .stat-card:hover, .table-container:hover, .card:hover {
                                border-color: rgba(99, 102, 241, 0.25) !important;
                                box-shadow: 0 8px 30px rgba(99, 102, 241, 0.08) !important;
                            }
                            .stat-value { color: #0f172a !important; }
                            .table-header h3 { color: #0f172a !important; }
                            input[type="text"], input[type="password"], input[type="email"], input[type="number"], select, textarea {
                                background: #ffffff !important; 
                                border: 1px solid rgba(0, 0, 0, 0.12) !important; 
                                color: #0f172a !important;
                                box-shadow: none !important;
                            }
                            input:focus, select:focus, textarea:focus {
                                border-color: #6366f1 !important; 
                                box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1) !important;
                            }
                            th { color: #64748b !important; border-bottom: 2px solid rgba(0, 0, 0, 0.05) !important; }
                            td { color: #334155 !important; border-bottom: 1px solid rgba(0, 0, 0, 0.03) !important; }
                            tr:hover td { background-color: rgba(99, 102, 241, 0.02) !important; color: #0f172a !important; }
                        `;
                        const styleSheet = document.createElement("style");
                        styleSheet.innerText = css;
                        document.head.appendChild(styleSheet);
                    }
                } catch (e) {
                    console.error("Theme detection failed", e);
                }
            }
        });
    </script>
</head>
<body>
    <div class="sidebar-overlay" onclick="toggleSidebar()"></div>
    <div class="sidebar">
        <a href="index.php" class="logo" style="font-size: 1.3rem; font-weight: 800; text-decoration: none; display: block; background: linear-gradient(135deg, #6366f1, #8b5cf6, #a78bfa); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; letter-spacing: -0.5px;">
            <?php $site_parts = explode(' ', trim($site_name)); ?>
            <?= htmlspecialchars($site_parts[0]) ?><?php if(count($site_parts) > 1): ?> <span style="-webkit-text-fill-color: #94a3b8; font-weight: 500;"><?= htmlspecialchars(implode(' ', array_slice($site_parts, 1))) ?></span><?php endif; ?>
        </a>
        <ul class="nav-links">
            <li class="nav-item">
                <a href="index.php" class="nav-link <?= $active_page == 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="earnings.php" class="nav-link <?= $active_page == 'earnings' ? 'active' : '' ?>">
                    <i class="fas fa-hand-holding-usd"></i> Income
                </a>
            </li>
            <li class="nav-item">
                <a href="vpns.php" class="nav-link <?= $active_page == 'vpns' ? 'active' : '' ?>">
                    <i class="fas fa-vpn-network"></i> VPN Accounts
                </a>
            </li>
            <li class="nav-item">
                <a href="active_sessions.php" class="nav-link <?= $active_page == 'active_sessions' ? 'active' : '' ?>">
                    <i class="fas fa-network-wired"></i> Active Sessions
                </a>
            </li>
            <li class="nav-item">
                <a href="customers.php" class="nav-link <?= $active_page == 'vpn_customers' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> Customers
                </a>
            </li>
            <li class="nav-item">
                <a href="javascript:void(0)" class="nav-link <?= $active_page == 'vpn_routers' ? 'active' : '' ?>" onclick="toggleSubmenu('routers-submenu')">
                    <i class="fas fa-server"></i> Routers <i class="fas fa-chevron-down" style="margin-left: auto; font-size: 0.75rem;"></i>
                </a>
                <ul id="routers-submenu" class="submenu" style="<?= $active_page == 'vpn_routers' ? 'display: block;' : 'display: none;' ?>">
                    <li><a href="add_router.php" class="submenu-link">Add Router</a></li>
                    <li><a href="routers.php" class="submenu-link">All Routers</a></li>
                </ul>
            </li>
            <li class="nav-item">
                <a href="packages.php" class="nav-link <?= $active_page == 'vpn_packages' ? 'active' : '' ?>">
                    <i class="fas fa-box-open"></i> VPN Packages
                </a>
            </li>
            <li class="nav-item">
                <a href="tickets.php" class="nav-link <?= $active_page == 'tickets' ? 'active' : '' ?>">
                    <i class="fas fa-headset"></i> Support Tickets
                    <?php if ($open_tickets_count > 0): ?>
                        <span style="margin-left: auto; background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); padding: 2px 8px; border-radius: 6px; font-size: 0.7rem; font-weight: 700;"><?= $open_tickets_count ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-item">
                <a href="javascript:void(0)" class="nav-link <?= in_array($active_page, ['vpn_settings', 'payment_gateway', 'system_update', 'cron_settings']) ? 'active' : '' ?>" onclick="toggleSubmenu('settings-submenu')">
                    <i class="fas fa-cog"></i> Settings <i class="fas fa-chevron-down" style="margin-left: auto; font-size: 0.75rem;"></i>
                </a>
                <ul id="settings-submenu" class="submenu" style="<?= in_array($active_page, ['vpn_settings', 'payment_gateway', 'system_update', 'cron_settings']) ? 'display: block;' : 'display: none;' ?>">
                    <li><a href="settings.php" class="submenu-link" style="<?= $active_page == 'vpn_settings' ? 'color: var(--primary); font-weight: 600;' : '' ?>"><i class="fas fa-sliders-h" style="font-size: 0.8rem; margin-right: 0.5rem; width: 14px;"></i> General Settings</a></li>
                    <li><a href="payment_gateway.php" class="submenu-link" style="<?= $active_page == 'payment_gateway' ? 'color: var(--primary); font-weight: 600;' : '' ?>"><i class="fas fa-credit-card" style="font-size: 0.8rem; margin-right: 0.5rem; width: 14px;"></i> Payment Gateway</a></li>
                    <li><a href="cron_settings.php" class="submenu-link" style="<?= $active_page == 'cron_settings' ? 'color: var(--primary); font-weight: 600;' : '' ?>"><i class="fas fa-clock" style="font-size: 0.8rem; margin-right: 0.5rem; width: 14px;"></i> Cron Settings</a></li>
                    <li><a href="system_update.php" class="submenu-link" style="<?= $active_page == 'system_update' ? 'color: var(--primary); font-weight: 600;' : '' ?>"><i class="fas fa-sync" style="font-size: 0.8rem; margin-right: 0.5rem; width: 14px;"></i> System Update</a></li>
                </ul>
            </li>
            <li class="nav-item" style="margin-top: auto;">
                <a href="logout.php" class="nav-link" style="color: #ef4444;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>
    <div class="main-content">
        <div class="header">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <button class="sidebar-toggle-btn" onclick="toggleSidebar()" style="display: none; background: none; border: 1px solid rgba(255,255,255,0.1); color: white; padding: 0.6rem 0.8rem; border-radius: 0.5rem; cursor: pointer; font-size: 1.1rem; width: 42px; height: 42px; align-items: center; justify-content: center;">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="welcome-text">
                    <h1><?= $header_title ?? 'Dashboard' ?></h1>
                    <p><?= $header_subtitle ?? 'Welcome back, ' . ($_SESSION['admin_name'] ?? 'Admin') ?></p>
                </div>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline" style="margin-right: 1rem;"><i class="fas fa-bell"></i></button>
                <a href="logout.php" class="btn btn-outline" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.2);"><i class="fas fa-power-off"></i></a>
            </div>
        </div>
