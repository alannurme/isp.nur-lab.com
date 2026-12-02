<?php
// customer/header.php — 1:1 Migrated to CodeIgniter 4
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (function_exists('session') && session('user_id')) {
    $_SESSION['user_logged_in'] = session('user_logged_in');
    $_SESSION['role']           = session('role');
    $_SESSION['user_id']        = session('user_id');
    $_SESSION['username']       = session('username');
    $_SESSION['company_id']     = session('company_id');
}

if (!isset($_SESSION["user_logged_in"]) || $_SESSION["role"] != "customer") {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
    }
    exit;
}

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'includes/maintenance_check.php')) {
    require_once $project_root . 'includes/maintenance_check.php';
} elseif (file_exists($project_root . 'backup/includes/maintenance_check.php')) {
    require_once $project_root . 'backup/includes/maintenance_check.php';
}

$user_id = $_SESSION["user_id"];
$user = $_SESSION["username"];
$user_role = $_SESSION["role"];
$company_id = $_SESSION["company_id"];

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}
if (file_exists($project_root . 'includes/schema.php')) require_once $project_root . 'includes/schema.php';
elseif (file_exists($project_root . 'backup/includes/schema.php')) require_once $project_root . 'backup/includes/schema.php';

if (file_exists($project_root . 'includes/routeros_api.class.php')) require_once $project_root . 'includes/routeros_api.class.php';
elseif (file_exists($project_root . 'backup/includes/routeros_api.class.php')) require_once $project_root . 'backup/includes/routeros_api.class.php';

if (file_exists($project_root . 'includes/notification_helper.php')) require_once $project_root . 'includes/notification_helper.php';
elseif (file_exists($project_root . 'backup/includes/notification_helper.php')) require_once $project_root . 'backup/includes/notification_helper.php';

if (file_exists($project_root . 'includes/csrf.php')) require_once $project_root . 'includes/csrf.php';
elseif (file_exists($project_root . 'backup/includes/csrf.php')) require_once $project_root . 'backup/includes/csrf.php';

$db_sq = Database::getInstance();

// Fetch full user data from Local DB
$customer_data = $db_sq->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ?", [$user_id, $company_id]);

// Ensure correct timezone context
$comp_tz = $db_sq->fetchOne("SELECT timezone FROM companies WHERE id = ?", [$company_id]);
$tz = !empty($comp_tz['timezone']) ? $comp_tz['timezone'] : (!empty($_SESSION['timezone']) ? $_SESSION['timezone'] : 'Asia/Dhaka');
date_default_timezone_set($tz);
if (method_exists($db_sq, 'setTimezone')) {
    $db_sq->setTimezone($tz);
}

if (function_exists('initializeSchema')) {
    initializeSchema();
}
$API = class_exists('RouterosAPI') ? new RouterosAPI() : null;

// Fetch router
$router_id_to_use = !empty($customer_data['router_id']) ? $customer_data['router_id'] : null;
if ($router_id_to_use) {
    $router = $db_sq->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ? AND status = 'enabled'", [$router_id_to_use, $company_id]);
} else {
    $router = $db_sq->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
    if ($router && $customer_data) {
        $db_sq->exec("UPDATE users SET router_id = ? WHERE id = ?", [$router['id'], $customer_data['id']]);
    }
}
$_SESSION['router_id'] = isset($router['id']) ? $router['id'] : null;

$mikrotik_connected = false;
$type = $customer_data['connection_type'] ?? "hotspot";
$status_text = "N/A";
$userdata = [
    'name' => $user,
    'profile' => 'N/A',
    'uptime' => '0s',
    'bytes-in' => '0',
    'bytes-out' => '0',
    'comment' => $customer_data['notes'] ?? ''
];

$active_db = null;
if ($type === 'pppoe') {
    $active_db = $db_sq->fetchOne("SELECT * FROM sync_pppoe_active WHERE company_id = ? AND name = ? LIMIT 1", [$company_id, $user]);
} else {
    $active_db = $db_sq->fetchOne("SELECT * FROM sync_hotspot_active WHERE company_id = ? AND user = ? LIMIT 1", [$company_id, $user]);
}

$_vp = $db_sq->fetchOne(
    "SELECT profile_name FROM vouchers
     WHERE company_id = ? AND assigned_to = ?
     AND profile_name IS NOT NULL AND profile_name != ''
     ORDER BY id DESC LIMIT 1",
    [$company_id, $user]
);
$_pkg_name = '';
if (!empty($_vp['profile_name']) && strtolower(trim($_vp['profile_name'])) !== 'pppoe') {
    $_pkg_name = trim($_vp['profile_name']);
}

if ($active_db) {
    $status_text = "Connected";
    $userdata['uptime']     = $active_db['uptime'];
    $userdata['bytes-in']   = $active_db['bytes_in'];
    $userdata['bytes-out']  = $active_db['bytes_out'];
    $userdata['profile']    = $_pkg_name ?: 'N/A';
} else {
    $status_text         = "Disconnected";
    $userdata['profile'] = $_pkg_name ?: 'N/A';
}

$mikrotik_connected = ($status_text === "Connected"); 

if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

$company_info = $db_sq->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$is_demo = $company_info['is_demo'] ?? 0;
$site_name = $company_info['company_name'] ?? 'NUR LAB ISP';
$logo_path = !empty($company_info['logo']) ? $company_info['logo'] : 'assets/img/logo.png';

$brand = [
    'site_name' => $site_name,
    'logo_path' => $logo_path,
    'copyright_text' => '© ' . date('Y') . ' ' . $site_name,
    'is_demo' => $is_demo
];

if (!isset($mpage) || empty($mpage)) {
    $c_uri = $_SERVER['REQUEST_URI'] ?? '';
    if (strpos($c_uri, 'buy_voucher') !== false) {
        $mpage = "Buy Recharge";
    } elseif (strpos($c_uri, 'recharge_history') !== false) {
        $mpage = "Recharge History";
    } elseif (strpos($c_uri, 'network_tools') !== false) {
        $mpage = "Network Tools";
    } elseif (strpos($c_uri, 'speed_test') !== false) {
        $mpage = "Speed Test";
    } elseif (strpos($c_uri, 'device_details') !== false) {
        $mpage = "My Device Details";
    } elseif (strpos($c_uri, 'useful_websites') !== false) {
        $mpage = "Useful Websites";
    } elseif (strpos($c_uri, 'settings') !== false) {
        $mpage = "Settings";
    } else {
        $mpage = "Dashboard";
    }
}

if ($API) {
    $API->is_demo = (bool) $is_demo;
}

?>
<!DOCTYPE html>
<html data-theme="light">

<head>
    <title><?= htmlspecialchars($site_name); ?> - <?= htmlspecialchars($mpage); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/customer_style.css?v=2.5') : '../assets/css/customer_style.css?v=2.5' ?>">
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    setTimeout(() => {
        fetch('<?= function_exists('base_url') ? base_url('company/api/sync_data.php?silent=1') : '../company/api/sync_data.php?silent=1' ?>').catch(e => {});
    }, 1500);
    </script>
    <?php 
    if (file_exists($project_root . 'includes/pwa_tags.php')) include $project_root . 'includes/pwa_tags.php';
    elseif (file_exists($project_root . 'backup/includes/pwa_tags.php')) include $project_root . 'backup/includes/pwa_tags.php';
    ?>
</head>

<body>

    <!-- Modern Navbar -->
    <nav class="modern-navbar">
        <div style="display: flex; align-items: center; gap: 16px;">
            <button class="nav-icon-btn menu-toggle" id="menuToggle">
                <i class="fa fa-bars"></i>
            </button>
            <a href="<?= function_exists('base_url') ? base_url('customer/dashboard') : 'dashboard.php' ?>" class="navbar-brand">
                <img src="<?= function_exists('base_url') ? base_url($logo_path) : '../' . $logo_path ?>" alt="Logo">
                <span class="brand-name"><?= htmlspecialchars($site_name) ?></span>
            </a>
        </div>

        <div class="navbar-actions">
            <?php if (isset($_SESSION['impersonator_id'])): ?>
                <a href="<?= function_exists('base_url') ? base_url('customer/switch_back') : 'switch_back.php' ?>" class="nav-btn" style="background: #ef4444; border: 1px solid #dc2626; color: white; display: inline-flex; align-items: center; gap: 6px; font-weight: 700; padding: 8px 14px; border-radius: 10px; font-size: 11px; text-decoration: none; box-shadow: 0 4px 10px rgba(239, 68, 68, 0.25); text-transform: uppercase; letter-spacing: 0.5px;">
                    <i class="fas fa-arrow-left"></i> Back to Admin
                </a>
            <?php endif; ?>

            <div class="router-status">
                <div class="status-dot" style="background: <?= $mikrotik_connected ? '#10b981' : '#ef4444' ?>;">
                </div>
                <span><?= htmlspecialchars($status_text) ?></span>
            </div>
            <button class="nav-icon-btn" id="themeToggle" title="Toggle Theme">
                <i class="fa fa-sun-o"></i>
            </button>
            <a href="<?= function_exists('base_url') ? base_url('logout') : '../logout.php' ?>" class="nav-icon-btn" title="Logout">
                <i class="fa fa-power-off"></i>
            </a>
        </div>
    </nav>

    <!-- Router Offline Warning Banner -->
    <?php if (!$mikrotik_connected): ?>
        <div class="banner-wrapper">
            <div class="router-alert">
                <i class="fas fa-exclamation-triangle"></i>
                <span><strong>Router Offline:</strong> Real-time traffic data is currently unavailable. You can still recharge your account.</span>
                <button onclick="this.parentElement.parentElement.style.display='none'" class="banner-close"><i class="fas fa-times"></i></button>
            </div>
        </div>
        <style>
            .banner-wrapper { margin-left: 280px; padding: 80px 32px 0 32px; transition: margin-left 0.3s ease; }
            .router-alert { background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #fca5a5; padding: 12px 20px; border-radius: 12px; display: flex; align-items: center; gap: 12px; font-size: 14px; }
            .banner-close { margin-left: auto; background: none; border: none; color: inherit; cursor: pointer; opacity: 0.6; transition: opacity 0.2s; }
            .banner-close:hover { opacity: 1; }
            @media (max-width: 991px) { .banner-wrapper { margin-left: 0; padding: 80px 16px 0 16px; } }
        </style>
    <?php endif; ?>

    <!-- Modern Sidebar -->
    <aside class="modern-sidebar" id="sidebar">
        <div class="sidebar-profile">
            <div class="profile-avatar"><?= strtoupper(substr($user, 0, 2)) ?></div>
            <div class="profile-name"><?= ucfirst(htmlspecialchars($user)) ?></div>
            <div class="profile-role" style="margin-bottom: 4px;"><?= strtoupper(htmlspecialchars($type)) ?> CLIENT</div>
            <?php
            $h_kyc = $customer_data['kyc_status'] ?? 'none';
            if ($h_kyc === 'verified' || $h_kyc === 'approved'):
            ?>
                <span style="margin-top: 2px; padding: 3px 10px; border-radius: 50px; font-size: 10px; font-weight: 800; background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 4px;">
                    <i class="fas fa-check-circle"></i> Verified
                </span>
            <?php elseif ($h_kyc === 'pending'): ?>
                <span style="margin-top: 2px; padding: 3px 10px; border-radius: 50px; font-size: 10px; font-weight: 800; background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3); text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 4px;">
                    <i class="fas fa-clock"></i> Pending
                </span>
            <?php elseif ($h_kyc === 'rejected' || $h_kyc === 'failed'): ?>
                <span style="margin-top: 2px; padding: 3px 10px; border-radius: 50px; font-size: 10px; font-weight: 800; background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 4px;">
                    <i class="fas fa-times-circle"></i> Rejected
                </span>
            <?php else: ?>
                <span style="margin-top: 2px; padding: 3px 10px; border-radius: 50px; font-size: 10px; font-weight: 800; background: rgba(107, 114, 128, 0.15); color: #9ca3af; border: 1px solid rgba(107, 114, 128, 0.3); text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 4px;">
                    <i class="fas fa-exclamation-circle"></i> Unverified
                </span>
            <?php endif; ?>
        </div>

        <nav class="sidebar-menu">
            <a href="<?= function_exists('base_url') ? base_url('customer/dashboard') : 'dashboard.php' ?>" class="menu-item <?= $mpage == 'Dashboard' ? 'active' : '' ?>">
                <i class="fa fa-th-large"></i>
                <span>My Dashboard</span>
            </a>
            <a href="<?= function_exists('base_url') ? base_url('customer/buy_voucher') : 'buy_voucher.php' ?>" class="menu-item <?= $mpage == 'Buy Recharge' ? 'active' : '' ?>">
                <i class="fas fa-shopping-cart"></i>
                <span>Buy Recharge</span>
            </a>
            <a href="<?= function_exists('base_url') ? base_url('customer/recharge_history') : 'recharge_history.php' ?>" class="menu-item <?= $mpage == 'Recharge History' ? 'active' : '' ?>">
                <i class="fas fa-history"></i>
                <span>Recharge History</span>
            </a>

            <!-- Collapsible Tools Menu -->
            <div class="menu-dropdown <?= in_array($mpage, ['Network Tools', 'Speed Test', 'My Device Details', 'Useful Websites']) ? 'open' : '' ?>">
                <a href="javascript:void(0)" class="menu-item dropdown-toggle" onclick="toggleDropdown(this)" style="display: flex; align-items: center; justify-content: flex-start; gap: 12px; width: 100%;">
                    <i class="fa fa-wrench"></i>
                    <span>Tools & Utilities</span>
                    <i class="fa fa-chevron-down dropdown-arrow" style="margin-left: auto; font-size: 10px; transition: transform 0.2s; <?= in_array($mpage, ['Network Tools', 'Speed Test', 'My Device Details', 'Useful Websites']) ? 'transform: rotate(180deg);' : '' ?>"></i>
                </a>
                <div class="dropdown-container" style="display: <?= in_array($mpage, ['Network Tools', 'Speed Test', 'My Device Details', 'Useful Websites']) ? 'block' : 'none' ?>; background: rgba(0, 0, 0, 0.15); border-radius: 8px; margin: 4px 0;">
                    <a href="<?= function_exists('base_url') ? base_url('customer/network_tools') : 'network_tools.php' ?>" class="menu-item sub-menu-item <?= $mpage == 'Network Tools' ? 'active' : '' ?>" style="padding: 10px 16px 10px 42px; font-size: 13px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-network-wired" style="font-size: 12px;"></i>
                        <span>Network Tools</span>
                    </a>
                    <a href="<?= function_exists('base_url') ? base_url('customer/speed_test') : 'speed_test.php' ?>" class="menu-item sub-menu-item <?= $mpage == 'Speed Test' ? 'active' : '' ?>" style="padding: 10px 16px 10px 42px; font-size: 13px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-tachometer-alt" style="font-size: 12px;"></i>
                        <span>Speed Test</span>
                    </a>
                    <a href="<?= function_exists('base_url') ? base_url('customer/device_details') : 'device_details.php' ?>" class="menu-item sub-menu-item <?= $mpage == 'My Device Details' ? 'active' : '' ?>" style="padding: 10px 16px 10px 42px; font-size: 13px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-laptop" style="font-size: 12px;"></i>
                        <span>Device & IP Info</span>
                    </a>
                    <a href="<?= function_exists('base_url') ? base_url('customer/useful_links') : 'useful_links.php' ?>" class="menu-item sub-menu-item <?= $mpage == 'Useful Websites' ? 'active' : '' ?>" style="padding: 10px 16px 10px 42px; font-size: 13px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-link" style="font-size: 12px;"></i>
                        <span>Useful Websites</span>
                    </a>
                </div>
            </div>

            <a href="<?= function_exists('base_url') ? base_url('customer/settings') : 'settings.php' ?>" class="menu-item <?= $mpage == 'Settings' ? 'active' : '' ?>">
                <i class="fa fa-cog"></i>
                <span>Account Settings</span>
            </a>
            <a href="javascript:void(0)" onclick="installPWA()" class="menu-item pwa-install-btn" style="background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(37, 99, 235, 0.15) 100%); border: 1px solid rgba(59, 130, 246, 0.3); color: #60a5fa; margin-top: 10px;">
                <i class="fas fa-download" style="color: #3b82f6;"></i>
                <span>Install App (PWA)</span>
            </a>
        </nav>
    </aside>

    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', () => {
                sidebar.classList.toggle('open');
            });
        }

        function toggleDropdown(el) {
            const parent = el.parentElement;
            const container = parent.querySelector('.dropdown-container');
            const arrow = el.querySelector('.dropdown-arrow');
            
            parent.classList.toggle('open');
            if (parent.classList.contains('open')) {
                container.style.display = 'block';
                arrow.style.transform = 'rotate(180deg)';
            } else {
                container.style.display = 'none';
                arrow.style.transform = 'rotate(0deg)';
            }
        }
    </script>

    <?php if (isset($company_info['facebook_messenger_status']) && $company_info['facebook_messenger_status'] === 'enabled' && !empty($company_info['facebook_page_url'])): ?>
        <a href="<?= htmlspecialchars($company_info['facebook_page_url']) ?>" target="_blank" class="messenger-fab" title="Message us on Facebook">
            <i class="fab fa-facebook-messenger"></i>
        </a>
        <style>
            .messenger-fab {
                position: fixed;
                bottom: 30px;
                right: 30px;
                width: 60px;
                height: 60px;
                background: #0668E1;
                color: white;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 30px;
                box-shadow: 0 4px 15px rgba(6, 104, 225, 0.4);
                z-index: 1000;
                transition: transform 0.3s ease, box-shadow 0.3s ease;
                text-decoration: none;
            }
            .messenger-fab:hover {
                transform: scale(1.1);
                box-shadow: 0 6px 20px rgba(6, 104, 225, 0.6);
                color: white;
            }
            @media (max-width: 768px) {
                .messenger-fab {
                    bottom: 20px;
                    right: 20px;
                    width: 50px;
                    height: 50px;
                    font-size: 24px;
                }
            }
        </style>
    <?php endif; ?>
