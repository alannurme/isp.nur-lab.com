<?php
// Centralized Super Admin Sidebar
if (file_exists(APPPATH . 'includes/pwa_tags.php')) {
    include APPPATH . 'includes/pwa_tags.php';
} elseif (file_exists(ROOTPATH . 'includes/pwa_tags.php')) {
    include ROOTPATH . 'includes/pwa_tags.php';
}

$current_page = basename($_SERVER['PHP_SELF']);
$current_uri  = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');

// Helper to check if link or URI matches active route
$is_route_active = function($legacy_name, $clean_uri_segment = '') use ($current_page, $current_uri) {
    if (!empty($legacy_name) && ($current_page === $legacy_name || $current_page === $legacy_name . '.php')) {
        return true;
    }
    if (!empty($clean_uri_segment)) {
        if ($current_uri === $clean_uri_segment || str_contains($current_uri, '/' . trim($clean_uri_segment, '/'))) {
            return true;
        }
    }
    return false;
};



// Fetch Site Name & Logo for sidebar (Optimized single query)
$db_sidebar = \Config\Database::connect();
$settings_sidebar_rows = $db_sidebar->table('settings')->whereIn('setting_key', ['site_name', 'logo_path'])->get()->getResultArray();
$settings_map = [];
foreach ($settings_sidebar_rows as $sr) {
    $settings_map[$sr['setting_key']] = $sr['setting_value'];
}
$site_name_sidebar = $settings_map['site_name'] ?? 'NUR LAB ISP';
$logo_path_sidebar = $settings_map['logo_path'] ?? '';

// Session Patch logic
if (isset($_SESSION['admin_username']) && $_SESSION['admin_username'] === 'admin' && ($_SESSION['admin_role'] ?? 'manager') === 'manager') {
    $real_role_row = $db_sidebar->table('admins')->where('username', 'admin')->get()->getRowArray();
    $real_role = $real_role_row ? ($real_role_row['role'] ?? null) : null;
    if ($real_role) {
        $_SESSION['admin_role'] = $real_role;
    }
}

// Fetch Admin Photo if logged in
$admin_photo_url = null;
if (isset($_SESSION['admin_id'])) {
    $ap = $db_sidebar->table('admins')->where('id', $_SESSION['admin_id'])->get()->getRowArray();
    if ($ap && !empty($ap['photo'])) {
        $admin_photo_url = $ap['photo'];
    }
}
?>
<style>
    /* ============================================
       Super Admin Sidebar – Premium Matte Design
       Matching Company Panel Reference
    ============================================ */
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800;900&family=Outfit:wght@700;800;900&family=Inter:wght@400;500;600;700&display=swap');

    @media (min-width: 1025px) {
        /* Force Inter font in sidebar */
        .sidebar, .sidebar a, .sidebar span, .sidebar p, .sidebar input, .sidebar button {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
            letter-spacing: -0.1px !important;
        }

        .sidebar {
            width: 260px !important;
            background: linear-gradient(180deg, rgba(10, 15, 30, 0.98) 0%, rgba(15, 23, 42, 0.96) 100%) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            border-radius: 16px !important;
            height: calc(100vh - 30px) !important;
            top: 15px !important;
            left: 15px !important;
            position: fixed !important;
            padding: 20px 14px 0 14px !important;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5) !important;
            display: flex !important;
            flex-direction: column !important;
            z-index: 1000 !important;
            box-sizing: border-box !important;
            animation: none !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
        }

        .main-content {
            margin-left: 290px !important;
            width: calc(100% - 305px) !important;
            box-sizing: border-box !important;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1), width 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
        }

        /* Sidebar Content scrollable area */
        .sidebar .sidebar-content {
            flex: 1 1 auto !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            padding: 0 !important;
            min-height: 0 !important;
            /* Hide scrollbar */
            scrollbar-width: none !important;
            -ms-overflow-style: none !important;
        }
        .sidebar .sidebar-content::-webkit-scrollbar {
            display: none !important;
        }

        /* Nav Links */
        .sidebar .nav-link {
            background: transparent !important;
            border: 1px solid transparent !important;
            border-left: none !important;
            border-right: none !important;
            border-radius: 8px !important;
            margin-bottom: 4px !important;
            padding: 10px 8px !important;
            transition: all 0.15s ease !important;
            font-size: 13.5px !important;
            font-weight: 500 !important;
            display: flex;
            align-items: center !important;
            gap: 10px !important;
            color: #a1a1aa !important;
            transform: none !important;
            box-shadow: none !important;
        }

        .sidebar .nav-link i {
            font-size: 14px !important;
            color: #71717a !important;
            opacity: 0.75 !important;
            transition: color 0.15s ease !important;
            width: 18px !important;
            text-align: center !important;
            transform: none !important;
        }

        /* Hover */
        .sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.04) !important;
            border-color: transparent !important;
            color: #ffffff !important;
            transform: none !important;
            box-shadow: none !important;
        }
        .sidebar .nav-link:hover i {
            color: #ffffff !important;
            opacity: 1 !important;
        }

        /* Active */
        .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.07) !important;
            border: 1px solid rgba(255, 255, 255, 0.04) !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            transform: none !important;
            box-shadow: none !important;
        }
        .sidebar .nav-link.active i {
            color: #ffffff !important;
            opacity: 1 !important;
        }
        .sidebar .nav-link.open .fa-chevron-right {
            transform: rotate(90deg) !important;
        }

        /* Submenu */
        .sidebar .nav-submenu {
            background: transparent !important;
            border: none !important;
            padding: 0 !important;
            margin: 2px 0 6px 0 !important;
            display: none;
            border-left: 1px solid rgba(255, 255, 255, 0.06) !important;
            margin-left: 22px !important;
            padding-left: 12px !important;
        }
        .sidebar .nav-submenu.show {
            display: block !important;
        }

        /* Nested links */
        .sidebar .nav-nested {
            border-radius: 8px !important;
            padding: 9px 8px !important;
            margin-bottom: 2px !important;
            transition: all 0.15s ease !important;
            background: transparent !important;
            border: 1px solid transparent !important;
            font-size: 13px !important;
            color: #71717a !important;
            display: flex;
            align-items: center !important;
            gap: 10px !important;
        }
        .sidebar .nav-nested i {
            font-size: 13px !important;
            color: #52525b !important;
            width: 16px !important;
            text-align: center !important;
            opacity: 0.8 !important;
        }
        .sidebar .nav-nested:hover {
            background: rgba(255, 255, 255, 0.04) !important;
            border-color: transparent !important;
            color: #ffffff !important;
        }
        .sidebar .nav-nested:hover i {
            color: #ffffff !important;
            opacity: 1 !important;
        }
        .sidebar .nav-nested.active {
            background: rgba(255, 255, 255, 0.07) !important;
            border-color: rgba(255, 255, 255, 0.04) !important;
            color: #ffffff !important;
            font-weight: 600 !important;
        }
        .sidebar .nav-nested.active i {
            color: #ffffff !important;
            opacity: 1 !important;
        }

        /* Footer */
        .sidebar .sidebar-footer {
            padding: 10px 0 0 0 !important;
            margin-left: -14px !important;
            margin-right: -14px !important;
            margin-top: 15px !important;
            border-top: none !important;
            flex-shrink: 0 !important;
        }
    }

    /* Mini Sidebar collapsed states */
    body.sidebar-mini .sidebar {
        width: 76px !important;
        padding: 20px 8px !important;
    }
    body.sidebar-mini .main-content {
        margin-left: 105px !important;
        width: calc(100% - 120px) !important;
        box-sizing: border-box !important;
    }
    body.sidebar-mini .sidebar .sidebar-header div div:last-child {
        display: none !important;
    }
    body.sidebar-mini .sidebar .sidebar-header {
        padding: 10px 0 15px !important;
        border: none !important;
    }
    body.sidebar-mini .sidebar .sidebar-header > div {
        justify-content: center !important;
        width: 100% !important;
        gap: 0 !important;
    }
    body.sidebar-mini .sidebar .sidebar-content {
        padding: 0 !important;
    }
    body.sidebar-mini .sidebar .nav-link,
    body.sidebar-mini .sidebar .nav-nested {
        font-size: 0 !important;
        justify-content: center !important;
        align-items: center !important;
        width: 44px !important;
        height: 44px !important;
        padding: 0 !important;
        margin: 0 auto 6px auto !important;
        border-radius: 10px !important;
        border: 1px solid transparent !important;
        background: transparent !important;
        display: flex !important;
    }
    body.sidebar-mini .sidebar .nav-link i,
    body.sidebar-mini .sidebar .nav-nested i {
        font-size: 16px !important;
        margin: 0 !important;
        display: inline-block !important;
        color: #71717a !important;
        width: auto !important;
    }
    body.sidebar-mini .sidebar .nav-link:hover,
    body.sidebar-mini .sidebar .nav-nested:hover {
        background: rgba(255, 255, 255, 0.05) !important;
        border-color: rgba(255, 255, 255, 0.04) !important;
    }
    body.sidebar-mini .sidebar .nav-link:hover i,
    body.sidebar-mini .sidebar .nav-nested:hover i {
        color: #ffffff !important;
    }
    body.sidebar-mini .sidebar .nav-link.active,
    body.sidebar-mini .sidebar .nav-nested.active {
        background: rgba(255, 255, 255, 0.08) !important;
        border: 1px solid rgba(255, 255, 255, 0.05) !important;
    }
    body.sidebar-mini .sidebar .nav-link.active i,
    body.sidebar-mini .sidebar .nav-nested.active i {
        color: #ffffff !important;
    }
    body.sidebar-mini .sidebar .nav-link i.fa-chevron-right,
    body.sidebar-mini .sidebar .nav-submenu,
    body.sidebar-mini .sidebar .sidebar-copyright,
    body.sidebar-mini .sidebar .pwa-install-btn,
    body.sidebar-mini .sidebar #adminSearchWrap,
    body.sidebar-mini .sidebar .sidebar-footer {
        display: none !important;
    }

    /* Admin Search Input */
    #adminSearchWrap {
        position: relative;
        margin-bottom: 16px;
    }
    #adminSearchWrap .search-icon {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 12px;
        color: #52525b;
        pointer-events: none;
    }
    #adminSidebarSearch {
        width: 100%;
        padding: 8px 34px 8px 30px;
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 8px;
        font-size: 13px;
        color: #fff;
        box-sizing: border-box;
        outline: none;
        transition: border-color 0.2s;
        font-family: 'Inter', sans-serif;
    }
    #adminSidebarSearch::placeholder { color: #52525b; }
    #adminSidebarSearch:focus { border-color: rgba(255,255,255,0.2); }
    #adminSearchWrap .search-shortcut {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 9px;
        color: #3f3f46;
        font-family: monospace;
        border: 1px solid rgba(255,255,255,0.06);
        padding: 1px 4px;
    }
    /* Mobile Toggle Button Style */
    .mobile-toggle {
        display: none;
        position: fixed;
        top: 15px;
        left: 15px;
        z-index: 1100;
        background: #6366f1;
        color: white;
        width: 40px;
        height: 40px;
        border-radius: 8px;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        border: none;
    }
    .sidebar-overlay {
        display: none;
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
        z-index: 999;
    }
    @media (max-width: 1024px) {
        .mobile-toggle { display: flex !important; }
        .sidebar { transform: translateX(-100%); transition: transform 0.3s ease; }
        .sidebar.active { transform: translateX(0) !important; }
        .sidebar-overlay.active { display: block !important; }
        .sidebar-section-header { display: none !important; }
    }
</style>

<button class="mobile-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="adminSidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header" style="display: flex; align-items: center; justify-content: space-between; padding: 0 4px 16px 4px; border-bottom: 1px solid rgba(255,255,255,0.06); margin-bottom: 16px; flex-shrink: 0;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <?php if (!empty($logo_path_sidebar)): ?>
                <img src="<?= function_exists('base_url') ? base_url($logo_path_sidebar) : '../' . htmlspecialchars($logo_path_sidebar) ?>?v=<?= time() ?>" alt="Logo" style="max-height: 34px; width: auto; object-fit: contain;">
            <?php endif; ?>
            <div style="display: flex; flex-direction: column; text-align: left; gap: 2px;">
                <span style="font-family: 'Plus Jakarta Sans', 'Outfit', sans-serif !important; font-weight: 900 !important; font-size: 18px !important; letter-spacing: -0.4px !important; text-transform: uppercase !important; background: linear-gradient(135deg, #ffffff 0%, #cbd5e1 60%, #94a3b8 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; filter: drop-shadow(0 2px 8px rgba(255,255,255,0.12)); line-height: 1.25;">
                    <?= htmlspecialchars($site_name_sidebar) ?>
                </span>
                <span style="font-size: 10px !important; color: #71717a !important; font-weight: 600 !important; text-transform: uppercase !important; letter-spacing: 1px !important; opacity: 0.8;">Super Admin</span>
            </div>
        </div>
        <a href="<?= function_exists('base_url') ? base_url('admin/settings') : 'settings.php' ?>" style="color: #52525b; transition: all 0.2s; padding: 4px; border-radius: 6px;" onmouseover="this.style.color='#fff'; this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.color='#52525b'; this.style.background='transparent'" title="Settings">
            <i class="far fa-edit" style="font-size: 14px;"></i>
        </a>
    </div>

    <!-- Search Input -->
    <div id="adminSearchWrap">
        <i class="fas fa-search search-icon"></i>
        <input type="search" id="adminSidebarSearch" placeholder="Search menu..." autocomplete="new-password" spellcheck="false" name="admin_sidebar_menu_search_query" data-lpignore="true" data-form-type="other" readonly onfocus="this.removeAttribute('readonly');">
        <span class="search-shortcut">⌘K</span>
    </div>

    <div class="sidebar-content">
        <nav>
            <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>dashboard" class="nav-link <?= $is_route_active('dashboard', 'admin/dashboard') ? 'active' : '' ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>companies" class="nav-link <?= $is_route_active('companies', 'admin/companies') ? 'active' : '' ?>">
                <i class="fas fa-building"></i> Companies
            </a>
            <!-- VPN Panel Parent -->
            <?php
            $is_vpn_page = str_contains($current_uri, 'vpn') || $is_route_active('', 'admin/vpn') || in_array($current_page, ['vpn_dashboard.php', 'vpn_income.php', 'vpn_tunnels.php', 'vpn_active_sessions.php', 'vpn_customers.php', 'vpn_routers.php', 'vpn_packages.php', 'vpn_edit_router.php', 'vpn_add_router.php']);
            ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_vpn_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'vpnSub')">
                <i class="fas fa-shield-alt"></i> VPN Panel <i class="fas fa-chevron-right"></i>
            </a>
            <div id="vpnSub" class="nav-submenu <?= $is_vpn_page ? 'show' : '' ?>">
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>vpn/dashboard"
                    class="nav-nested <?= $is_route_active('vpn_dashboard', 'admin/vpn/dashboard') ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>vpn/income"
                    class="nav-nested <?= $is_route_active('vpn_income', 'admin/vpn/income') ? 'active' : '' ?>">
                    <i class="fas fa-hand-holding-usd"></i> Income
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>vpn/tunnels"
                    class="nav-nested <?= $is_route_active('vpn_tunnels', 'admin/vpn/tunnels') ? 'active' : '' ?>">
                    <i class="fas fa-network-wired"></i> VPN Tunnels
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>vpn/active-sessions"
                    class="nav-nested <?= $is_route_active('vpn_active_sessions', 'admin/vpn/active-sessions') ? 'active' : '' ?>">
                    <i class="fas fa-users-cog"></i> Active Sessions
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>vpn/customers"
                    class="nav-nested <?= $is_route_active('vpn_customers', 'admin/vpn/customers') ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> VPN Customers
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>vpn/routers"
                    class="nav-nested <?= $is_route_active('vpn_routers', 'admin/vpn/routers') || str_contains($current_uri, 'vpn/routers') ? 'active' : '' ?>">
                    <i class="fas fa-server"></i> VPN Routers
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>vpn/packages"
                    class="nav-nested <?= $is_route_active('vpn_packages', 'admin/vpn/packages') ? 'active' : '' ?>">
                    <i class="fas fa-box-open"></i> VPN Packages
                </a>
            </div>

            <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>domain-requests" class="nav-link <?= $is_route_active('domain_requests', 'admin/domain-requests') ? 'active' : '' ?>">
                <i class="fas fa-globe"></i> Domain Requests
            </a>
            <!-- Packages & Billing Menu Dropdown -->
            <?php $is_billing_page = $is_route_active('packages', 'admin/packages') || $is_route_active('subscriptions', 'admin/subscriptions') || $is_route_active('coupons', 'admin/coupons'); ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_billing_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'billingSub')">
                <i class="fas fa-box"></i> Packages & Billing <i class="fas fa-chevron-right" style="font-size: 10px; margin-left: auto; transition: transform 0.3s ease;"></i>
            </a>
            <div id="billingSub"
                class="nav-submenu <?= $is_billing_page ? 'show' : '' ?>">
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>packages"
                    class="nav-nested <?= $is_route_active('packages', 'admin/packages') ? 'active' : '' ?>">
                    <i class="fas fa-cubes" style="font-size: 12px; margin-right: 6px;"></i> Package List
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>subscriptions"
                    class="nav-nested <?= $is_route_active('subscriptions', 'admin/subscriptions') ? 'active' : '' ?>">
                    <i class="fas fa-file-invoice-dollar" style="font-size: 12px; margin-right: 6px;"></i> Subscriptions
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>coupons"
                    class="nav-nested <?= $is_route_active('coupons', 'admin/coupons') ? 'active' : '' ?>">
                    <i class="fas fa-tags" style="font-size: 12px; margin-right: 6px;"></i> Coupons
                </a>
            </div>
            <!-- Services Menu Dropdown -->
            <?php $is_services_page = $is_route_active('service_list', 'admin/services') || $is_route_active('service_orders', 'admin/service-orders'); ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_services_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'servicesSub')">
                <i class="fas fa-concierge-bell"></i> Services <i class="fas fa-chevron-right" style="font-size: 10px; margin-left: auto; transition: transform 0.3s ease;"></i>
            </a>
            <div id="servicesSub"
                class="nav-submenu <?= $is_services_page ? 'show' : '' ?>">
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>services"
                    class="nav-nested <?= $is_route_active('service_list', 'admin/services') && !str_contains($current_uri, 'services/add') && !isset($_GET['action']) ? 'active' : '' ?>">
                    <i class="fas fa-list" style="font-size: 12px; margin-right: 6px;"></i> Service List
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>services/add"
                    class="nav-nested <?= str_contains($current_uri, 'services/add') || ($current_page === 'service_list.php' && ($_GET['action'] ?? '') === 'add') ? 'active' : '' ?>">
                    <i class="fas fa-plus-circle" style="font-size: 12px; margin-right: 6px;"></i> Add Service
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>service-orders"
                    class="nav-nested <?= $is_route_active('service_orders', 'admin/service-orders') ? 'active' : '' ?>">
                    <i class="fas fa-shopping-cart" style="font-size: 12px; margin-right: 6px;"></i> Service Orders
                </a>
            </div>
            <!-- Financials Menu Dropdown -->
            <?php $is_financials_page = $is_route_active('earnings', 'admin/earnings') || $is_route_active('settlements', 'admin/settlements'); ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_financials_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'financialsSub')">
                <i class="fas fa-wallet"></i> Financials <i class="fas fa-chevron-right" style="font-size: 10px; margin-left: auto; transition: transform 0.3s ease;"></i>
            </a>
            <div id="financialsSub"
                class="nav-submenu <?= $is_financials_page ? 'show' : '' ?>">
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>earnings"
                    class="nav-nested <?= $is_route_active('earnings', 'admin/earnings') ? 'active' : '' ?>">
                    <i class="fas fa-hand-holding-usd" style="font-size: 12px; margin-right: 6px;"></i> Platform Earnings
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>settlements"
                    class="nav-nested <?= $is_route_active('settlements', 'admin/settlements') ? 'active' : '' ?>">
                    <i class="fas fa-handshake" style="font-size: 12px; margin-right: 6px;"></i> Company Settlements
                </a>
            </div>

            <!-- Payment Methods Parent -->
            <?php $is_payment_page = $is_route_active('uddoktapay_settings', 'admin/uddoktapay-settings') || $is_route_active('piprapay_settings', 'admin/piprapay-settings'); ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_payment_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'paymentSub')">
                <i class="fas fa-credit-card"></i> Payment Methods <i class="fas fa-chevron-right"></i>
            </a>
            <div id="paymentSub" class="nav-submenu <?= $is_payment_page ? 'show' : '' ?>">
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>uddoktapay-settings"
                    class="nav-nested <?= $is_route_active('uddoktapay_settings', 'admin/uddoktapay-settings') ? 'active' : '' ?>">
                    <i class="fas fa-robot"></i> UddoktaPay
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>piprapay-settings"
                    class="nav-nested <?= $is_route_active('piprapay_settings', 'admin/piprapay-settings') ? 'active' : '' ?>">
                    <i class="fas fa-credit-card"></i> PipraPay
                </a>
            </div>

            <!-- Staff Management Parent -->
            <?php $is_staff_page = $is_route_active('staff', 'admin/staff'); ?>
            <a href="javascript:void(0)" class="nav-link <?= $is_staff_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'staffSub')">
                <i class="fas fa-user-shield"></i> Staff Management <i class="fas fa-chevron-right"></i>
            </a>
            <div id="staffSub" class="nav-submenu <?= $is_staff_page ? 'show' : '' ?>">
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>staff"
                    class="nav-nested <?= $is_route_active('staff', 'admin/staff') && !str_contains($current_uri, 'staff/add') && (!isset($_GET['action']) || $_GET['action'] !== 'add') ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> List Staff
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>staff/add"
                    class="nav-nested <?= str_contains($current_uri, 'staff/add') || ($current_page === 'staff.php' && isset($_GET['action']) && $_GET['action'] === 'add') ? 'active' : '' ?>">
                    <i class="fas fa-user-plus"></i> Add New Staff
                </a>
            </div>

            <!-- Communication Section -->
            <div
                style="font-size: 10px; font-weight: 700; color: var(--text-muted); padding: 15px 15px 5px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.6;">
                Communication</div>

            <!-- Support Tickets Dropdown -->
            <?php $is_ticket_page = $is_route_active('support_tickets', 'admin/support-tickets') || $is_route_active('announcement', 'admin/announcements'); ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_ticket_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'ticketSub')">
                <i class="fas fa-headset"></i> Support Tickets <i class="fas fa-chevron-right" style="font-size: 10px; margin-left: auto; transition: transform 0.3s ease;"></i>
            </a>
            <div id="ticketSub" class="nav-submenu <?= $is_ticket_page ? 'show' : '' ?>">
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>support-tickets"
                    class="nav-nested <?= $is_route_active('support_tickets', 'admin/support-tickets') ? 'active' : '' ?>">
                    <i class="fas fa-ticket-alt" style="font-size: 12px; margin-right: 6px;"></i> All Tickets
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>announcements"
                    class="nav-nested <?= $is_route_active('announcement', 'admin/announcements') ? 'active' : '' ?>">
                    <i class="fas fa-bullhorn" style="font-size: 12px; margin-right: 6px;"></i> Announcement
                </a>
            </div>

            <!-- SMS Manager Dropdown -->
            <?php $is_sms_page = $is_route_active('sms_settings', 'admin/sms-settings') || $is_route_active('sms_requests', 'admin/sms-requests') || $is_route_active('sms_logs', 'admin/sms-logs') || $is_route_active('sms_automations', 'admin/sms-automations') || $is_route_active('notifications', 'admin/notifications'); ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_sms_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'smsSub')">
                <i class="fas fa-sms"></i> SMS Manager <i class="fas fa-chevron-right" style="font-size: 10px; margin-left: auto; transition: transform 0.3s ease;"></i>
            </a>
            <div id="smsSub"
                class="nav-submenu <?= $is_sms_page ? 'show' : '' ?>">
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>sms-settings"
                    class="nav-nested <?= $is_route_active('sms_settings', 'admin/sms-settings') ? 'active' : '' ?>">
                    <i class="fas fa-tower-cell" style="font-size: 12px; margin-right: 6px;"></i> SMS Gateway
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>sms-requests"
                    class="nav-nested <?= $is_route_active('sms_requests', 'admin/sms-requests') ? 'active' : '' ?>">
                    <i class="fas fa-paper-plane" style="font-size: 12px; margin-right: 6px;"></i> SMS Requests
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>sms-logs"
                    class="nav-nested <?= $is_route_active('sms_logs', 'admin/sms-logs') ? 'active' : '' ?>">
                    <i class="fas fa-history" style="font-size: 12px; margin-right: 6px;"></i> SMS History
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>sms-automations"
                    class="nav-nested <?= $is_route_active('sms_automations', 'admin/sms-automations') ? 'active' : '' ?>">
                    <i class="fas fa-robot" style="font-size: 12px; margin-right: 6px;"></i> SMS Automations
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>notifications"
                    class="nav-nested <?= $is_route_active('notifications', 'admin/notifications') ? 'active' : '' ?>">
                    <i class="fas fa-bell" style="font-size: 12px; margin-right: 6px;"></i> Notifications
                </a>
            </div>

            <!-- Frontend CMS Modular Pages Dropdown -->
            <?php
            $is_cms_page = $is_route_active('cms_popups', 'admin/cms/popups') || $is_route_active('', 'admin/cms') || in_array($current_page, ['cms_landing.php', 'cms_slides.php', 'cms_features.php', 'cms_testimonials.php', 'cms_faqs.php', 'cms_seo.php', 'cms_footer.php', 'cms_popups.php', 'popups.php']);
            ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_cms_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'cmsSub')">
                <i class="fas fa-desktop"></i> Frontend CMS <i class="fas fa-chevron-right" style="font-size: 10px; margin-left: auto; transition: transform 0.3s ease;"></i>
            </a>
            <div id="cmsSub" class="nav-submenu <?= $is_cms_page ? 'show' : '' ?>">
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>cms/landing" class="nav-nested <?= $is_route_active('cms_landing', 'admin/cms/landing') ? 'active' : '' ?>">
                    <i class="fas fa-home" style="font-size: 12px; margin-right: 6px;"></i> Landing Page
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>cms/slides" class="nav-nested <?= $is_route_active('cms_slides', 'admin/cms/slides') ? 'active' : '' ?>">
                    <i class="fas fa-film" style="font-size: 12px; margin-right: 6px;"></i> Hero Slideshow
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>cms/features" class="nav-nested <?= $is_route_active('cms_features', 'admin/cms/features') ? 'active' : '' ?>">
                    <i class="fas fa-cubes" style="font-size: 12px; margin-right: 6px;"></i> Features
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>cms/testimonials" class="nav-nested <?= $is_route_active('cms_testimonials', 'admin/cms/testimonials') ? 'active' : '' ?>">
                    <i class="fas fa-comment-dots" style="font-size: 12px; margin-right: 6px;"></i> Testimonials
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>cms/faqs" class="nav-nested <?= $is_route_active('cms_faqs', 'admin/cms/faqs') ? 'active' : '' ?>">
                    <i class="fas fa-question-circle" style="font-size: 12px; margin-right: 6px;"></i> FAQs
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>cms/seo" class="nav-nested <?= $is_route_active('cms_seo', 'admin/cms/seo') ? 'active' : '' ?>">
                    <i class="fas fa-search-plus" style="font-size: 12px; margin-right: 6px;"></i> SEO Settings
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>cms/footer" class="nav-nested <?= $is_route_active('cms_footer', 'admin/cms/footer') ? 'active' : '' ?>">
                    <i class="fas fa-address-card" style="font-size: 12px; margin-right: 6px;"></i> Footer & Info
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>cms/popups" class="nav-nested <?= $is_route_active('cms_popups', 'admin/cms/popups') ? 'active' : '' ?>">
                    <i class="fas fa-window-restore" style="font-size: 12px; margin-right: 6px;"></i> Popup Banners
                </a>
            </div>

            <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>media-library" class="nav-link <?= $is_route_active('media_library', 'admin/media-library') ? 'active' : '' ?>">
                <i class="fas fa-images"></i> Media Library
            </a>

            <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>tutorials" class="nav-link <?= $is_route_active('tutorials', 'admin/tutorials') ? 'active' : '' ?>">
                <i class="fas fa-video"></i> Tutorial Videos
            </a>

            <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>portal-links" class="nav-link <?= $is_route_active('portal_links', 'admin/portal-links') ? 'active' : '' ?>">
                <i class="fas fa-link"></i> Portal Links
            </a>

            <?php $is_sys_page = $is_route_active('file_manager', 'admin/file-manager') || $is_route_active('system_update', 'admin/system-update') || $is_route_active('server_status', 'admin/server-status'); ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_sys_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'sysSettingSub')">
                <i class="fas fa-tools"></i> System Maintenance <i class="fas fa-chevron-right"></i>
            </a>
            <div id="sysSettingSub"
                class="nav-submenu <?= $is_sys_page ? 'show' : '' ?>">
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>server-status"
                    class="nav-nested <?= $is_route_active('server_status', 'admin/server-status') ? 'active' : '' ?>">
                    <i class="fas fa-server"></i> Server Status & Extensions
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>file-manager"
                    class="nav-nested <?= $is_route_active('file_manager', 'admin/file-manager') ? 'active' : '' ?>">
                    <i class="fas fa-folder-open"></i> File Manager
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/') : 'admin/' ?>system-update"
                    class="nav-nested <?= $is_route_active('system_update', 'admin/system-update') ? 'active' : '' ?>">
                    <i class="fas fa-sync-alt"></i> System Update
                </a>
            </div>



            <!-- Support Chat Dropdown -->
            <?php 
            $is_chat_page = $is_route_active('live_chat', 'admin/live-chat') || $is_route_active('telegram_chat', 'admin/telegram-chat') || $is_route_active('whatsapp', 'admin/whatsapp') || $is_route_active('tawkto', 'admin/tawkto'); 
            
            // Query unread live chat messages
            $unread_chat_count = 0;
            try {
                $db_unread = \Config\Database::connect();
                $unread_query = $db_unread->query("
                    SELECT COUNT(*) as cnt 
                    FROM chat_messages m
                    JOIN chat_sessions s ON m.session_id = s.id
                    WHERE m.sender_type = 'client' AND m.is_read = 0 AND s.status = 'active'
                ");
                $unread_row = $unread_query ? $unread_query->getRowArray() : null;
                $unread_chat_count = $unread_row ? (int)$unread_row['cnt'] : 0;
            } catch (\Throwable $e) {}
            ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_chat_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'chatSupportSub')" style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                <span style="display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-comments"></i> Support Chat
                    <?php if ($unread_chat_count > 0): ?>
                        <span style="width: 8px; height: 8px; background: #ef4444; border-radius: 50%; display: inline-block;" title="New message"></span>
                    <?php endif; ?>
                </span>
                <i class="fas fa-chevron-right" style="font-size: 10px; transition: transform 0.3s ease;"></i>
            </a>
            <div id="chatSupportSub" class="nav-submenu <?= $is_chat_page ? 'show' : '' ?>">
                <a href="<?= function_exists('base_url') ? base_url('admin/live-chat') : 'admin/live-chat' ?>"
                    class="nav-nested <?= $is_route_active('live_chat', 'admin/live-chat') ? 'active' : '' ?>">
                    <i class="fas fa-headset" style="font-size: 12px; margin-right: 6px;"></i> Live Chat System
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/whatsapp') : 'admin/whatsapp' ?>"
                    class="nav-nested <?= $is_route_active('whatsapp', 'admin/whatsapp') ? 'active' : '' ?>">
                    <i class="fab fa-whatsapp" style="font-size: 12px; margin-right: 6px;"></i> WhatsApp Support
                </a>
                <a href="<?= function_exists('base_url') ? base_url('admin/tawkto') : 'admin/tawkto' ?>"
                    class="nav-nested <?= $is_route_active('tawkto', 'admin/tawkto') ? 'active' : '' ?>">
                    <i class="fas fa-comment-dots" style="font-size: 12px; margin-right: 6px;"></i> Tawk.to Widget
                </a>
            </div>

            <!-- System Settings Parent -->
            <?php 
            $is_settings_parent = $is_route_active('settings', 'admin/settings') 
                || $is_route_active('profile', 'admin/profile') 
                || $is_route_active('general_settings', 'admin/general-settings') 
                || $is_route_active('smtp_settings', 'admin/smtp-settings') 
                || $is_route_active('notification_settings', 'admin/notification-settings') 
                || $is_route_active('ntp_settings', 'admin/ntp-settings') 
                || $is_route_active('active_sessions', 'admin/active-sessions') 
                || $is_route_active('cron', 'admin/cron'); 
            ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_settings_parent ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'settingsSub')">
                <i class="fas fa-cogs"></i> System Settings <i class="fas fa-chevron-right" style="font-size: 10px; margin-left: auto; transition: transform 0.3s ease;"></i>
            </a>
            <div id="settingsSub" class="nav-submenu <?= $is_settings_parent ? 'show' : '' ?>">
                <a href="<?= base_url('admin/general-settings') ?>"
                    class="nav-nested <?= $is_route_active('general_settings', 'admin/general-settings') ? 'active' : '' ?>">
                    <i class="fas fa-sliders-h" style="font-size: 12px; margin-right: 6px;"></i> General Settings
                </a>
                <a href="<?= base_url('admin/active-sessions') ?>"
                    class="nav-nested <?= $is_route_active('active_sessions', 'admin/active-sessions') ? 'active' : '' ?>">
                    <i class="fas fa-desktop" style="font-size: 12px; margin-right: 6px;"></i> Active Sessions List
                </a>
                <a href="<?= base_url('admin/profile') ?>"
                    class="nav-nested <?= $is_route_active('profile', 'admin/profile') ? 'active' : '' ?>">
                    <i class="fas fa-user-shield" style="font-size: 12px; margin-right: 6px;"></i> Admin Profile
                </a>
                <a href="<?= base_url('admin/smtp-settings') ?>"
                    class="nav-nested <?= $is_route_active('smtp_settings', 'admin/smtp-settings') ? 'active' : '' ?>">
                    <i class="fas fa-envelope-open-text" style="font-size: 12px; margin-right: 6px;"></i> SMTP Setup
                </a>
                <a href="<?= base_url('admin/notification-settings') ?>"
                    class="nav-nested <?= $is_route_active('notification_settings', 'admin/notification-settings') ? 'active' : '' ?>">
                    <i class="fas fa-bell" style="font-size: 12px; margin-right: 6px;"></i> Notifications
                </a>
                <a href="<?= base_url('admin/cron') ?>"
                    class="nav-nested <?= $is_route_active('cron', 'admin/cron') ? 'active' : '' ?>">
                    <i class="fas fa-clock" style="font-size: 12px; margin-right: 6px;"></i> Cron Jobs Management
                </a>
                <a href="<?= base_url('admin/ntp-settings') ?>"
                    class="nav-nested <?= $is_route_active('ntp_settings', 'admin/ntp-settings') ? 'active' : '' ?>">
                    <i class="fas fa-clock" style="font-size: 12px; margin-right: 6px;"></i> NTP Synchronization
                </a>
                <a href="javascript:void(0)" onclick="clearAdminAppCache(event)" class="nav-nested" style="color: #f59e0b !important;">
                    <i class="fas fa-sync-alt" style="font-size: 12px; margin-right: 6px; color: #f59e0b !important;"></i> Clear App Cache
                </a>
            </div>
        </nav>
    </div>

    </div> <!-- end .sidebar-footer -->

    <!-- Profile Footer Bar -->
    <div class="sidebar-footer">
        <div style="position: relative; display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; background: transparent; border-top: 1px solid rgba(255,255,255,0.05); margin-top: 5px;">
            <!-- Dropdown -->
            <div id="adminProfileDropdown" style="display: none; position: absolute; bottom: 55px; right: 14px; background: #1c1c1e; border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 6px 0; width: 150px; box-shadow: 0 10px 25px rgba(0,0,0,0.6); z-index: 1001;">
                <a href="<?= function_exists('base_url') ? base_url('admin/settings') : 'settings.php' ?>" style="display: flex; align-items: center; gap: 8px; padding: 8px 12px; color: #a1a1aa; text-decoration: none; font-size: 12.5px; transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'; this.style.color='#fff';" onmouseout="this.style.background='transparent'; this.style.color='#a1a1aa';">
                    <i class="far fa-user" style="font-size: 12px; opacity:0.7;"></i> Profile
                </a>
                <a href="javascript:void(0)" onclick="clearAdminAppCache(event)" style="display: flex; align-items: center; gap: 8px; padding: 8px 12px; color: #f59e0b; text-decoration: none; font-size: 12.5px; transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)';" onmouseout="this.style.background='transparent';">
                    <i class="fas fa-sync-alt" style="font-size: 12px;"></i> Clear Cache
                </a>
                <a href="<?= function_exists('base_url') ? base_url('logout') : '../logout' ?>" style="display: flex; align-items: center; gap: 8px; padding: 8px 12px; color: #ef4444; text-decoration: none; font-size: 12.5px; transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)';" onmouseout="this.style.background='transparent';">
                    <i class="fas fa-sign-out-alt" style="font-size: 12px;"></i> Log out
                </a>
            </div>

            <!-- Avatar + Name -->
            <div style="display: flex; align-items: center; gap: 10px;">
                <?php if ($admin_photo_url): ?>
                    <img src="../$admin_photo_url" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;" alt="">
                <?php else: ?>
                    <div style="width: 32px; height: 32px; border-radius: 50%; background: #27272a; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 600; font-size: 12px;">
                        <?= strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)) ?>
                    </div>
                <?php endif; ?>
                <div style="display: flex; flex-direction: column;">
                    <span style="font-size: 12.5px; font-weight: 600; color: #ffffff; line-height: 1.2;"><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></span>
                    <span style="font-size: 10.5px; color: #71717a; line-height: 1.2;">Super Admin</span>
                </div>
            </div>

            <!-- 3-dot menu -->
            <a href="javascript:void(0)" onclick="toggleAdminProfileDropdown(event)" style="color: #71717a; transition: color 0.2s; cursor: pointer;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#71717a'" title="Menu">
                <i class="fas fa-ellipsis-h" style="font-size: 14px;"></i>
            </a>
        </div>

        <!-- PWA Install Button & Copyright -->
        <div style="padding: 0 14px 10px 14px;">
            <button onclick="installPWA()" class="pwa-install-btn"
                style="display: none; width: 100%; text-align: left; background: var(--primary); color: #ffffff !important; margin-top: 5px; border-radius: 8px; border: none; cursor: pointer; padding: 10px 15px; font-weight: 600; font-size: 12px; gap: 8px; align-items: center; justify-content: center;">
                <i class="fas fa-download"></i> Install App
            </button>
            <div style="font-size: 9px; color: var(--text-muted); text-align: center; opacity: 0.5; margin-top: 6px;">
                <?php
                $copy_row_sidebar = $db_sidebar->table('settings')->where('setting_key', 'copyright_text')->get()->getRowArray();
                echo htmlspecialchars($copy_row_sidebar ? ($copy_row_sidebar['setting_value'] ?? '') : '');
                ?>
            </div>
        </div>
    </div>
</aside>

<!-- Sidebar Scripts -->

<script>
    function toggleSubmenu(e, id) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const sub = document.getElementById(id);
        if (sub) {
            sub.classList.toggle('show');
            const link = sub.previousElementSibling;
            if (link) {
                link.classList.toggle('open');
            }
        }
    }

    function toggleSidebar() {
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    }

</script>

<script>
    // Admin Profile Dropdown
    function toggleAdminProfileDropdown(e) {
        if (e) { e.preventDefault(); e.stopPropagation(); }
        const dropdown = document.getElementById('adminProfileDropdown');
        if (!dropdown) return;
        const isVisible = dropdown.style.display === 'block';
        dropdown.style.display = isVisible ? 'none' : 'block';
    }
    document.addEventListener('click', function(e) {
        const dropdown = document.getElementById('adminProfileDropdown');
        if (dropdown && dropdown.style.display === 'block') {
            if (!dropdown.contains(e.target) && !e.target.closest('[onclick*="toggleAdminProfileDropdown"]')) {
                dropdown.style.display = 'none';
            }
        }
    });

    // Clear App & Browser Cache Function
    async function clearAdminAppCache(e) {
        if (e) { e.preventDefault(); e.stopPropagation(); }
        if (!confirm('আপনি কি ব্রাউজারের সমস্ত ক্যাশ ও লোকাল স্টোরেজ ক্লিয়ার করতে চান?')) return;
        
        try {
            if (window.localStorage) localStorage.clear();
            if (window.sessionStorage) sessionStorage.clear();
            
            if ('caches' in window) {
                const cacheNames = await caches.keys();
                await Promise.all(cacheNames.map(name => caches.delete(name)));
            }

            if ('serviceWorker' in navigator) {
                const registrations = await navigator.serviceWorker.getRegistrations();
                for (let registration of registrations) {
                    await registration.unregister();
                }
            }
        } catch (err) {
            console.error("Cache purge error:", err);
        }
        
        alert('ক্যাশ সফলভাবে ক্লিয়ার হয়েছে!');
        window.location.reload(true);
    }

    // Admin Sidebar Search Filter
    (function() {
        function initAdminSearch() {
            const searchInput = document.getElementById('adminSidebarSearch');
            if (!searchInput) return;

            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') { this.value = ''; this.dispatchEvent(new Event('input')); }
            });

            document.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                    e.preventDefault();
                    searchInput.focus();
                }
            });

            searchInput.addEventListener('input', function(e) {
                const query = e.target.value.toLowerCase().trim();
                const sidebar = document.getElementById('adminSidebar');
                if (!sidebar) return;
                const navLinks = sidebar.querySelectorAll('.nav-link, .nav-nested');
                const submenus = sidebar.querySelectorAll('.nav-submenu');

                if (query === '') {
                    navLinks.forEach(l => l.style.display = '');
                    submenus.forEach(s => {
                        if (s.getAttribute('data-default-show') === 'true') s.classList.add('show');
                        else s.classList.remove('show');
                    });
                    return;
                }

                submenus.forEach(s => {
                    if (!s.getAttribute('data-default-show')) {
                        s.setAttribute('data-default-show', s.classList.contains('show') ? 'true' : 'false');
                    }
                    s.classList.remove('show');
                });

                const matchedParents = new Set();

                navLinks.forEach(link => {
                    const text = link.textContent.toLowerCase();
                    const matches = text.includes(query);
                    link.style.display = matches ? '' : 'none';

                    if (matches) {
                        // If nested, show parent submenu
                        const parentSub = link.closest('.nav-submenu');
                        if (parentSub) {
                            parentSub.classList.add('show');
                            const parentLink = parentSub.previousElementSibling;
                            if (parentLink) { parentLink.style.display = ''; matchedParents.add(parentLink); }
                        }
                    }
                });

            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAdminSearch);
        } else {
            initAdminSearch();
        }
    })();

    /* =========================================================
       Instant Hover Pre-fetch Engine (Safe & Fast)
       ========================================================= */
        // Instant Navigation Switch for Admin Sidebar Links
        document.addEventListener('click', function(e) {
            const link = e.target.closest('.sidebar a[href]');
            if (link) {
                const url = link.getAttribute('href');
                if (url && !url.toLowerCase().startsWith('javascript:') && !url.startsWith('#')) {
                    if (!e.ctrlKey && !e.metaKey && !e.shiftKey) {
                        e.preventDefault();
                        window.location.replace(link.href);
                    }
                }
            }
        });
</script>
<?php
ob_end_flush();
?>


