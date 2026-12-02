<?php
if (!class_exists('Database')) {
    $db_file = defined('ROOTPATH') ? ROOTPATH . 'includes/db.php' : __DIR__ . '/../../../includes/db.php';
    if (file_exists($db_file)) {
        require_once $db_file;
    }
}

if (!function_exists('has_role_permission')) {
function has_role_permission($role, $permission_key) {
        if (empty($role) || $role === 'company_admin') {
            return true;
        }
        
        try {
            $db = Database::getInstance();
            $company_id = $_SESSION['company_id'] ?? null;
            if (!$company_id) {
                return false;
            }
            
            $row = $db->fetchOne(
                "SELECT allowed FROM role_permissions WHERE company_id = ? AND role = ? AND permission_key = ?",
                [$company_id, $role, $permission_key]
            );
            
            if ($row !== null && $row !== false) {
                return (bool)$row['allowed'];
            }
        } catch (Exception $e) {
            // Fallback to default if table/query fails
        }
        
        // Fallback defaults
        $defaults = [
            'branch_admin' => [
                'dashboard' => true, 'branch_switch' => false, 'settings' => false, 'appearance' => false,
                'users_manage' => false, 'payment_gateways' => false, 'pwa_settings' => false, 'subscription' => false,
                'routers' => true, 'mikrotik' => true, 'mikrotik_terminal' => false, 'hotspot' => true, 'pppoe' => true,
                'olt' => true, 'network_diagram' => true, 'vpn' => false, 'buy_services' => false,
                'customers' => true, 'customer_add_edit' => true, 'customer_recharge' => true, 'customer_delete' => false,
                'resellers' => true, 'vouchers' => true, 'admin_recharge' => true, 'recharge_history' => true,
                'sms' => true, 'billing' => true, 'reports' => true, 'ip_logs' => true,
                'staff' => true, 'inventory' => true, 'tools' => true, 'support' => true,
                'announcement' => true, 'portal_links' => true
            ],
            'manager' => [
                'dashboard' => true, 'branch_switch' => true, 'settings' => false, 'appearance' => false,
                'users_manage' => false, 'payment_gateways' => false, 'pwa_settings' => false, 'subscription' => false,
                'routers' => true, 'mikrotik' => true, 'mikrotik_terminal' => false, 'hotspot' => true, 'pppoe' => true,
                'olt' => true, 'network_diagram' => true, 'vpn' => true, 'buy_services' => true,
                'customers' => true, 'customer_add_edit' => true, 'customer_recharge' => true, 'customer_delete' => false,
                'resellers' => true, 'vouchers' => true, 'admin_recharge' => true, 'recharge_history' => true,
                'sms' => true, 'billing' => false, 'reports' => true, 'ip_logs' => true,
                'staff' => false, 'inventory' => true, 'tools' => true, 'support' => true,
                'announcement' => true, 'portal_links' => true
            ],
            'staff' => [
                'dashboard' => true, 'branch_switch' => false, 'settings' => false, 'appearance' => false,
                'users_manage' => false, 'payment_gateways' => false, 'pwa_settings' => false, 'subscription' => false,
                'routers' => false, 'mikrotik' => false, 'mikrotik_terminal' => false, 'hotspot' => true, 'pppoe' => true,
                'olt' => false, 'network_diagram' => true, 'vpn' => false, 'buy_services' => false,
                'customers' => true, 'customer_add_edit' => false, 'customer_recharge' => true, 'customer_delete' => false,
                'resellers' => false, 'vouchers' => true, 'admin_recharge' => true, 'recharge_history' => true,
                'sms' => true, 'billing' => false, 'reports' => false, 'ip_logs' => false,
                'staff' => false, 'inventory' => true, 'tools' => true, 'support' => true,
                'announcement' => true, 'portal_links' => true
            ]
        ];
        
        return $defaults[$role][$permission_key] ?? false;
    }
}

// CodeIgniter 4 URL parsing for active menu and submenu highlighting
$request_uri = $_SERVER['REQUEST_URI'] ?? '';
$req_path = parse_url($request_uri, PHP_URL_PATH) ?? '';

if (strpos($req_path, '/company/') !== false) {
    $norm_path = substr($req_path, strpos($req_path, '/company/') + 9);
} else {
    $norm_path = trim($req_path, '/');
}

$uri_segments = array_values(array_filter(explode('/', $norm_path)));
$current_dir  = $uri_segments[0] ?? '';
$current_sub  = $uri_segments[1] ?? '';
$current_act  = $uri_segments[2] ?? '';

$last_segment = end($uri_segments) ?: 'dashboard';
$last_segment_clean = str_replace('.php', '', strtolower($last_segment));
$current_page = $last_segment_clean . '.php';

$script_path = '/company/' . implode('/', $uri_segments);

if (!function_exists('cb_url')) {
    function cb_url($path = '') {
        $path = ltrim($path, '/');
        $clean = preg_replace('/\.php$/i', '', $path);
        $clean = preg_replace('/\/index$/i', '', $clean);
        if (function_exists('base_url')) {
            if (strpos($clean, 'company/') === 0) {
                return base_url($clean);
            }
            return base_url('company/' . $clean);
        }
        return '../' . $path;
    }
}

// Robust relative path calculation
$pos = strpos($request_uri, '/company/');
if ($pos !== false) {
    $sub_path = substr($request_uri, $pos + 9);
    $depth = substr_count(trim($sub_path, '/'), '/');
    $rel_base = str_repeat('../', $depth);
} else {
    $rel_base = '';
}

// Determine active state for parent menus
$hotspot_active = ($current_dir === 'hotspot');
$pppoe_active   = ($current_dir === 'pppoe');
$network_active = ($current_dir === 'network' || $current_dir === 'routers');
$billing_active = ($current_dir === 'billing');

// Sub-active states
$hotspot_users_active    = ($hotspot_active && $current_sub === 'users');
$hotspot_profiles_active = ($hotspot_active && $current_sub === 'profiles');

$pppoe_secrets_active         = ($pppoe_active && ($current_sub === 'secrets' || $current_sub === 'users'));
$pppoe_profiles_active        = ($pppoe_active && $current_sub === 'profiles');
$pppoe_active_sessions_active = ($pppoe_active && $current_sub === 'active');

$billing_invoices_active = ($billing_active && $current_sub === 'invoices');
$billing_payments_active = ($billing_active && $current_sub === 'payments');
$billing_expenses_active = ($billing_active && ($current_sub === 'expenses' || $last_segment_clean === 'expenses'));
$billing_earnings_active = ($billing_active && ($current_sub === 'custom_earnings' || $last_segment_clean === 'custom_earnings'));
$billing_settings_active = ($billing_active && $current_sub === 'settings');

$vouchers_active        = ($current_dir === 'vouchers');
$recharge_active        = ($current_dir === 'recharge' || ($current_dir !== 'sms' && ($last_segment_clean === 'recharge' || $last_segment_clean === 'recharge_history')));
$sms_active             = ($current_dir === 'sms');
$settings_module_active = ($current_dir === 'settings' && $last_segment_clean !== 'portal_links');

// --- Dynamic Theme Injection ---
$theme_style = "";
$company = $company ?? [];
$p_color = $company['panel_primary_color'] ?? '#6366f1';
$t_color = $company['panel_text_color'] ?? '#f8fafc';
$s_bg = $company['panel_sidebar_bg'] ?? '#0f172a';
$s_txt = $company['panel_sidebar_text_color'] ?? '#94a3b8';
$bg_dark = $company['panel_bg_color'] ?? '#0f172a';
$card_bg = $company['panel_card_bg'] ?? 'rgba(15, 23, 42, 0.75)';
$text_muted = $company['panel_text_muted'] ?? '#cbd5e1';
$accent = $company['panel_accent_color'] ?? '#10b981';

$is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
$calendar_filter = $is_light_mode ? 'none' : 'invert(1)';

// Theme calculations for light/dark sidebar
$is_light_sidebar = in_array($s_bg, ['#f8fafc', '#fafafa', '#ffffff', '#f1f5f9', '#e2e8f0', '#f3f4f6']);
$sidebar_text = $is_light_sidebar ? '#374151' : '#a1a1aa';
$sidebar_text_muted = $is_light_sidebar ? '#6b7280' : '#71717a';
$sidebar_text_active = $is_light_sidebar ? '#111827' : '#ffffff';
$sidebar_border = $is_light_sidebar ? 'rgba(0, 0, 0, 0.08)' : 'rgba(255, 255, 255, 0.05)';
$sidebar_item_active_bg = $is_light_sidebar ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.07)';
$sidebar_item_hover_bg = $is_light_sidebar ? 'rgba(0, 0, 0, 0.03)' : 'rgba(255, 255, 255, 0.04)';
$sidebar_dropdown_bg = $is_light_sidebar ? '#ffffff' : '#1c1c1e';
$sidebar_dropdown_border = $is_light_sidebar ? 'rgba(0, 0, 0, 0.1)' : 'rgba(255, 255, 255, 0.08)';

$color_scheme = $is_light_mode ? 'light' : 'dark';

ob_start();
?>
    <style>
        :root {
            --primary: <?= $p_color ?> !important;
            --text-main: <?= $t_color ?> !important;
            --sidebar-bg: <?= $s_bg ?> !important;
            --bg-dark: <?= $bg_dark ?> !important;
            --card-bg: <?= $card_bg ?> !important;
            --text-muted: <?= $text_muted ?> !important;
            --accent: <?= $accent ?> !important;
            color-scheme: <?= $color_scheme ?> !important;
        }

        body::before {
            background: color-mix(in srgb, var(--bg-dark) 60%, transparent) !important;
        }

        body {
            background-color: var(--bg-dark) !important;
        }
        .text-primary { color: <?= $p_color ?> !important; }
        .bg-primary { background-color: <?= $p_color ?> !important; }
        
        /* Modern Matte Sidebar Styles from Reference Image */
        @media (min-width: 1025px) {
            .sidebar, .sidebar a, .sidebar span, .sidebar p, .sidebar input, .sidebar button {
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
                letter-spacing: -0.1px !important;
            }

            .sidebar span,
            .sidebar p,
            .sidebar a,
            .sidebar div,
            .sidebar i {
                color: inherit;
            }

            .sidebar {
                width: 260px !important;
                background: var(--sidebar-bg) !important;
                backdrop-filter: blur(20px) !important;
                -webkit-backdrop-filter: blur(20px) !important;
                border: 1px solid <?= $sidebar_border ?> !important;
                border-right: 1px solid <?= $sidebar_border ?> !important;
                border-radius: 16px !important;
                height: calc(100vh - 30px) !important;
                top: 15px !important;
                left: 15px !important;
                position: fixed !important;
                padding: 20px 14px 14px 14px !important;
                box-shadow: 0 10px 40px rgba(0, 0, 0, <?= $is_light_sidebar ? '0.08' : '0.5' ?>) !important;
                display: flex !important;
                flex-direction: column !important;
                z-index: 1000 !important;
                box-sizing: border-box !important;
                color: <?= $sidebar_text ?> !important;
            }
            .main-content {
                margin-left: 290px !important;
                width: calc(100% - 305px) !important;
                box-sizing: border-box !important;
                transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1), width 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
            }

            /* Scrollbar styling - Hide completely */
            .sidebar-content {
                padding: 0 !important;
                overflow-y: auto !important;
                overflow-x: hidden !important;
                scrollbar-width: none !important; /* Firefox */
                -ms-overflow-style: none !important; /* IE/Edge */
            }
            .sidebar-content::-webkit-scrollbar {
                display: none !important; /* Chrome, Safari, Opera */
            }

            /* Main Nav Link & Nested Items */
            .sidebar .nav-link,
            .sidebar .nav-nested,
            .nav-link,
            .nav-nested {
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
                color: <?= $sidebar_text ?> !important;
                transform: none !important;
                box-shadow: none !important;
            }
            .sidebar .nav-link i,
            .sidebar .nav-nested i,
            .nav-link i,
            .nav-nested i {
                font-size: 14px !important;
                color: <?= $sidebar_text_muted ?> !important;
                opacity: 0.75 !important;
                transition: color 0.15s ease !important;
                width: 18px !important;
                text-align: center !important;
                transform: none !important;
            }

            /* Hover States */
            .sidebar .nav-link:hover,
            .sidebar .nav-nested:hover,
            .nav-link:hover,
            .nav-nested:hover {
                background: <?= $sidebar_item_hover_bg ?> !important;
                border-color: transparent !important;
                color: <?= $sidebar_text_active ?> !important;
                transform: none !important;
                box-shadow: none !important;
            }
            .sidebar .nav-link:hover i,
            .sidebar .nav-nested:hover i,
            .nav-link:hover i,
            .nav-nested:hover i {
                color: <?= $sidebar_text_active ?> !important;
                opacity: 1 !important;
                transform: none !important;
            }

            /* High Specificity Active States Override */
            aside#companySidebar.sidebar .nav-link.active,
            aside#companySidebar.sidebar .nav-nested.active,
            aside#companySidebar.sidebar .sidebar-content nav a.active,
            .nav-link.active,
            .nav-nested.active {
                background: <?= $sidebar_item_active_bg ?> !important;
                border: 1px solid <?= $is_light_sidebar ? 'rgba(0, 0, 0, 0.04)' : 'rgba(255, 255, 255, 0.04)' ?> !important;
                border-left: none !important;
                color: <?= $sidebar_text_active ?> !important;
                font-weight: 600 !important;
                transform: none !important;
                box-shadow: none !important;
            }
            aside#companySidebar.sidebar .nav-link.active i,
            aside#companySidebar.sidebar .nav-nested.active i,
            aside#companySidebar.sidebar .sidebar-content nav a.active i,
            .nav-link.active i,
            .nav-nested.active i {
                color: <?= $sidebar_text_active ?> !important;
                opacity: 1 !important;
                transform: none !important;
            }

            /* Sub-menu styling with left border vertical indicator line */
            .sidebar .nav-submenu {
                background: transparent !important;
                border: none !important;
                padding: 0 !important;
                margin: 2px 0 6px 0 !important;
                display: none;
                border-left: 1px solid <?= $sidebar_border ?> !important;
                margin-left: 22px !important;
                padding-left: 12px !important;
            }
            .sidebar .nav-submenu.show {
                display: block !important;
            }
            
            /* Section Headers */
            .sidebar .section-header-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin: 20px 8px 8px 8px !important;
                font-size: 11px !important;
                color: <?= $sidebar_text_muted ?> !important;
                font-weight: 700 !important;
                letter-spacing: 0.5px !important;
                text-transform: uppercase !important;
            }
            .sidebar .section-header-row i {
                font-size: 10px;
                color: <?= $sidebar_text_muted ?> !important;
                cursor: pointer;
                transition: color 0.2s;
            }
            .sidebar .section-header-row i:hover {
                color: <?= $sidebar_text_active ?> !important;
            }

            /* Header Specific Styling */
            .sidebar .sidebar-header {
                color: <?= $sidebar_text_active ?> !important;
            }
            .sidebar .sidebar-header span {
                color: <?= $sidebar_text_active ?> !important;
            }
            .sidebar .sidebar-header span:last-child {
                color: <?= $sidebar_text_muted ?> !important;
            }

            /* Footer Profile Styling */
            .sidebar .sidebar-footer {
                color: <?= $sidebar_text_active ?> !important;
                padding: 10px 0 0 0 !important;
                margin-left: -14px !important;
                margin-right: -14px !important;
                margin-top: 15px !important;
                border-top: none !important;
            }
            .sidebar .sidebar-footer span:first-child {
                color: <?= $sidebar_text_active ?> !important;
            }
            .sidebar .sidebar-footer span:last-child {
                color: <?= $sidebar_text_muted ?> !important;
            }
            
            /* Profile Dropdown Styling */
            .sidebar #profileDropdown {
                background: <?= $sidebar_dropdown_bg ?> !important;
                border: 1px solid <?= $sidebar_dropdown_border ?> !important;
            }
            .sidebar #profileDropdown a {
                color: <?= $sidebar_text ?> !important;
            }
            .sidebar #profileDropdown a:hover {
                background: <?= $sidebar_item_hover_bg ?> !important;
                color: <?= $sidebar_text_active ?> !important;
            }
            .sidebar #profileDropdown a.logout-btn:hover {
                color: #ef4444 !important;


            /* Custom badges matching screenshot */
            .sidebar-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 10px;
                font-weight: 700;
                border-radius: 6px;
                padding: 2px 6px;
                line-height: 1;
                margin-left: auto;
            }
            .sidebar-badge.blue {
                background: #2563eb !important;
                color: #ffffff !important;
            }
            .sidebar-badge.red {
                background: #dc2626 !important;
                color: #ffffff !important;
            }
        }

        /* Mini Sidebar collapsed states */
        body.sidebar-mini .sidebar {
            width: 76px !important;
            padding: 16px 8px !important;
        }

        body.sidebar-mini .main-content {
            margin-left: 105px !important;
            width: calc(100% - 120px) !important;
            box-sizing: border-box !important;
        }

        body.sidebar-mini .sidebar .sidebar-header {
            padding: 6px 0 12px !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06) !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 10px !important;
            margin-bottom: 12px !important;
        }

        body.sidebar-mini .sidebar .sidebar-header > div:first-child {
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            width: 100% !important;
            gap: 10px !important;
        }

        body.sidebar-mini .sidebar .sidebar-header > div:first-child > div {
            justify-content: center !important;
            width: 100% !important;
        }

        body.sidebar-mini .sidebar .sidebar-header-circle {
            width: 38px !important;
            height: 38px !important;
            margin: 0 auto !important;
            flex-shrink: 0 !important;
        }

        body.sidebar-mini .sidebar #sidebarCollapseBtn {
            margin: 0 auto !important;
            width: 32px !important;
            height: 32px !important;
            flex-shrink: 0 !important;
            position: relative !important;
        }

        body.sidebar-mini .sidebar .sidebar-header > div:nth-child(2) {
            display: none !important;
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
        body.sidebar-mini .sidebar .version-banner,
        body.sidebar-mini .sidebar .pwa-install-btn,
        body.sidebar-mini .sidebar .logout-btn,
        body.sidebar-mini .sidebar .section-header-row,
        body.sidebar-mini .sidebar .sidebar-company-info,
        body.sidebar-mini .sidebar #sidebarSearchInput,
        body.sidebar-mini .sidebar #sidebarSearchInput + span,
        body.sidebar-mini .sidebar div:has(#sidebarSearchInput),
        body.sidebar-mini .sidebar .sidebar-footer div:has(> span),
        body.sidebar-mini .sidebar .sidebar-footer a[title="Menu"],
        body.sidebar-mini .sidebar .sidebar-footer + div {
            display: none !important;
        }

        body.sidebar-mini .sidebar .sidebar-admin-revert a {
            font-size: 0 !important;
            justify-content: center !important;
            padding: 10px 0 !important;
            width: 44px !important;
            height: 44px !important;
            margin: 0 auto !important;
            box-sizing: border-box !important;
        }

        body.sidebar-mini .sidebar .sidebar-admin-revert a i {
            font-size: 16px !important;
            margin: 0 !important;
        }
        
        body.sidebar-mini .sidebar .sidebar-footer {
            justify-content: center !important;
            padding: 10px 0 !important;
        }
        body.sidebar-mini .sidebar .sidebar-footer > div {
            justify-content: center !important;
        }
        
        @media (max-width: 1024px) {
            .sidebar .section-header-row {
                display: none !important;
            }
        }
        
        /* PWA Button Fix */
        .pwa-install-btn, .pwa-install-btn i { color: #ffffff !important; opacity: 1; }

        /* Calendar picker icon filter based on theme */
        .input-field::-webkit-calendar-picker-indicator {
            filter: <?= $calendar_filter ?> !important;
        }

        /* Autofill style overrides to match active theme */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active,
        input:-internal-autofill-previewed,
        input:-internal-autofill-selected {
            -webkit-box-shadow: 0 0 0 1000px <?= $bg_dark ?> inset !important;
            -webkit-text-fill-color: <?= $t_color ?> !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        /* Global input-field theme override */
        .input-field {
            background: <?= $bg_dark ?> !important;
            color: <?= $t_color ?> !important;
            border-color: rgba(128,128,128,0.25) !important;
        }
        .input-field:focus {
            border-color: <?= $p_color ?> !important;
            box-shadow: 0 0 0 3px color-mix(in srgb, <?= $p_color ?> 15%, transparent) !important;
        }
        select.input-field option {
            background-color: <?= $bg_dark ?> !important;
            color: <?= $t_color ?> !important;
        }
        .input-field::placeholder {
            color: color-mix(in srgb, <?= $t_color ?> 45%, transparent) !important;
        }
    </style>
    <?php
    $theme_style = ob_get_clean();


// Fetch counts for sidebar display
$sidebar_db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;
$sb_router_id = $_SESSION['router_id'] ?? null;
$sb_hotspot_count = 0;
$sb_pppoe_count = 0;
$sb_product_count = 0;

if ($sb_router_id) {
    $sb_hotspot_count = $sidebar_db->fetchOne("SELECT COUNT(*) as count FROM sync_hotspot_users WHERE router_id = ?", [$sb_router_id])['count'] ?? 0;
    $sb_pppoe_count = $sidebar_db->fetchOne("SELECT COUNT(*) as count FROM sync_pppoe_secrets WHERE router_id = ?", [$sb_router_id])['count'] ?? 0;
}
try {
    $sb_product_count = $sidebar_db->fetchOne("SELECT COUNT(*) as count FROM products WHERE company_id = ?", [$company_id])['count'] ?? 0;
} catch (Exception $e) {}

$sb_system_users_count = 0;
try {
    $sb_system_users_count = $sidebar_db->fetchOne("SELECT COUNT(*) as count FROM users WHERE company_id = ? AND role IN ('company_admin', 'admin', 'manager', 'staff', 'branch_admin')", [$company_id])['count'] ?? 0;
} catch (Exception $e) {}

$sb_branches = [];
$sb_selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$sb_user_actual_role = $_SESSION['actual_role'] ?? $_SESSION['role'] ?? '';
$sb_can_switch_branch = has_role_permission($sb_user_actual_role, 'branch_switch');

if (!empty($_SESSION['user_id'])) {
    try {
        $sb_u_row = $sidebar_db->fetchOne("SELECT branch_id FROM users WHERE id = ?", [$_SESSION['user_id']]);
        if ($sb_u_row && !empty($sb_u_row['branch_id'])) {
            $sb_user_assigned_branch_id = (int)$sb_u_row['branch_id'];
            $_SESSION['branch_id'] = $sb_user_assigned_branch_id;
        } else {
            $sb_user_assigned_branch_id = $_SESSION['branch_id'] ?? null;
        }
    } catch (Exception $e) {}
}

if (!$sb_can_switch_branch && $sb_user_assigned_branch_id) {
    $_SESSION['selected_branch_id'] = $sb_user_assigned_branch_id;
    $sb_selected_branch_id = $sb_user_assigned_branch_id;
}

try {
    $sb_branches = $sidebar_db->fetchAll("SELECT id, name, code FROM branches WHERE company_id = ? AND status = 'active' ORDER BY name ASC", [$company_id]);
} catch (Exception $e) {}

?>
<?= $theme_style ?>
<style>
/* Adjust spacing for deeply nested submenus inside the MikroTik Manager */
#mikrotikSub {
    margin-left: 12px !important;
    padding-left: 4px !important;
}
#mikrotikSub .nav-nested {
    padding-left: 6px !important;
}
#mikrotikSub .nav-submenu {
    margin-left: 8px !important;
    padding-left: 4px !important;
}
#mikrotikSub .nav-submenu .nav-nested {
    padding-left: 6px !important;
}
</style>
<button class="mobile-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="companySidebar">
    <?php 
    $current_uri_rel = $_SERVER['REQUEST_URI'] ?? '';
    $sb_base_path = trim(parse_url(function_exists('base_url') ? base_url() : '', PHP_URL_PATH) ?? '', '/');
    if (!empty($sb_base_path)) {
        $current_uri_rel = preg_replace('/^\/?' . preg_quote($sb_base_path, '/') . '\//i', '', $current_uri_rel);
        $current_uri_rel = preg_replace('/^' . preg_quote($sb_base_path, '/') . '$/i', '', $current_uri_rel);
    }
    $redirect_param = urlencode(ltrim($current_uri_rel, '/'));
    ?>

    <!-- Redesigned Ultra-Modern Sidebar Header -->
    <div class="sidebar-header" style="display: flex; flex-direction: column; gap: 12px; padding: 6px 0 16px 0; border-bottom: 1px solid rgba(255, 255, 255, 0.06); margin-bottom: 14px;">
        
        <!-- Top Row: Logo, Brand Name & Collapse Toggle -->
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; width: 100%;">
            <div style="display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1;">
                <div class="sidebar-header-circle" style="width: 42px; height: 42px; border-radius: 12px; background: linear-gradient(135deg, rgba(255, 255, 255, 0.12) 0%, rgba(255, 255, 255, 0.03) 100%); border: 1px solid rgba(255, 255, 255, 0.15); display: flex; align-items: center; justify-content: center; flex-shrink: 0; overflow: hidden; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);">
                    <?php 
                    $sb_has_logo = false;
                    $sb_logo_src = '';
                    if (!empty($company['logo'])) {
                        if (preg_match('/^https?:\/\//i', $company['logo'])) {
                            $sb_has_logo = true;
                            $sb_logo_src = $company['logo'];
                        } else {
                            $sb_file1 = (defined('ROOTPATH') ? ROOTPATH : $project_root) . $company['logo'];
                            $sb_file2 = (defined('ROOTPATH') ? ROOTPATH . 'public/' : $project_root . 'public/') . $company['logo'];
                            if (file_exists($sb_file1) || file_exists($sb_file2)) {
                                $sb_has_logo = true;
                                $sb_logo_src = function_exists('base_url') ? base_url($company['logo']) : ('../' . $rel_base . ($company['logo'] ?? ''));
                            }
                        }
                    }
                    ?>
                    <?php if ($sb_has_logo): ?>
                        <img src="<?= htmlspecialchars($sb_logo_src) ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 12px;">
                    <?php else: ?>
                        <i class="fas fa-wifi" style="color: #6366f1; font-size: 18px;"></i>
                    <?php endif; ?>
                </div>
                <div class="sidebar-company-info" style="display: flex; flex-direction: column; text-align: left; min-width: 0; flex: 1;">
                    <span style="font-weight: 800; font-size: 14px; color: #ffffff; line-height: 1.25; letter-spacing: -0.3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($company['company_name'] ?? 'NUR LAB ISP') ?>">
                        <?= htmlspecialchars($company['company_name'] ?? 'NUR LAB ISP') ?>
                    </span>
                    <span style="font-size: 10px; font-weight: 700; color: #818cf8; letter-spacing: 0.8px; text-transform: uppercase; margin-top: 2px; display: flex; align-items: center; gap: 5px;">
                        <span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981; box-shadow: 0 0 6px rgba(16, 185, 129, 0.8); display: inline-block;"></span>
                        ISP MANAGER
                    </span>
                </div>
            </div>

            <!-- Sidebar Collapse Toggle Button -->
            <button type="button" id="sidebarCollapseBtn" onclick="toggleCompanyMiniSidebar()" title="Toggle Sidebar (Expand/Collapse)" style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); color: #94a3b8; width: 32px; height: 32px; border-radius: 10px; display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);" onmouseover="this.style.background='rgba(255,255,255,0.12)'; this.style.color='#ffffff'; this.style.borderColor='rgba(255,255,255,0.2)';" onmouseout="this.style.background='rgba(255,255,255,0.05)'; this.style.color='#94a3b8'; this.style.borderColor='rgba(255,255,255,0.1)';">
                <i class="fas fa-angles-left" id="sidebarCollapseIcon" style="font-size: 12px;"></i>
            </button>
        </div>

        <!-- Branch / Location Switcher Dropdown Box -->
        <div style="width: 100%; position: relative;">
            <?php if ($sb_can_switch_branch): ?>
                <div style="position: relative; width: 100%; display: flex; align-items: center; background: linear-gradient(135deg, rgba(99, 102, 241, 0.14) 0%, rgba(139, 92, 246, 0.08) 100%); border: 1px solid rgba(99, 102, 241, 0.3); border-radius: 10px; padding: 6px 12px; transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1); box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);" onmouseover="this.style.background='linear-gradient(135deg, rgba(99, 102, 241, 0.25) 0%, rgba(139, 92, 246, 0.15) 100%)'; this.style.borderColor='rgba(129, 140, 248, 0.5)';" onmouseout="this.style.background='linear-gradient(135deg, rgba(99, 102, 241, 0.14) 0%, rgba(139, 92, 246, 0.08) 100%)'; this.style.borderColor='rgba(99, 102, 241, 0.3)';">
                    <i class="fas fa-location-dot" style="font-size: 11px; color: #818cf8; margin-right: 8px; flex-shrink: 0;"></i>
                    <select onchange="window.location.href=this.value" 
                            style="width: 100%; background: transparent; border: none; color: #f1f5f9; font-size: 12px; font-weight: 700; cursor: pointer; outline: none; padding-right: 20px; appearance: none; -webkit-appearance: none; -moz-appearance: none; text-overflow: ellipsis; white-space: nowrap; overflow: hidden;"
                            title="Click to switch Branch">
                        <option value="<?= function_exists('base_url') ? base_url('company/branches?action=select_branch&branch_id=all&redirect=' . $redirect_param) : 'branches.php?action=select_branch&branch_id=all&redirect=' . $redirect_param ?>" <?= empty($sb_selected_branch_id) ? 'selected' : '' ?> style="background-color: #0f172a; color: #ffffff; padding: 8px;">
                            🌐 All Branches
                        </option>
                        <?php foreach ($sb_branches as $sb_b): ?>
                            <option value="<?= function_exists('base_url') ? base_url('company/branches?action=select_branch&branch_id=' . $sb_b['id'] . '&redirect=' . $redirect_param) : 'branches.php?action=select_branch&branch_id=' . $sb_b['id'] . '&redirect=' . $redirect_param ?>" <?= $sb_selected_branch_id == $sb_b['id'] ? 'selected' : '' ?> style="background-color: #0f172a; color: #ffffff; padding: 8px;">
                                📍 <?= htmlspecialchars($sb_b['name']) ?> (<?= htmlspecialchars($sb_b['code'] ?? 'BR') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fas fa-chevron-down" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); font-size: 10px; color: #a5b4fc; pointer-events: none;"></i>
                </div>
            <?php else: ?>
                <?php 
                $sb_curr_branch_label = 'Assigned Branch';
                foreach ($sb_branches as $sb_b) {
                    if ($sb_b['id'] == $sb_selected_branch_id) {
                        $sb_curr_branch_label = $sb_b['name'];
                        break;
                    }
                }
                ?>
                <div style="display: flex; align-items: center; gap: 8px; background: linear-gradient(135deg, rgba(99, 102, 241, 0.12) 0%, rgba(99, 102, 241, 0.05) 100%); border: 1px solid rgba(99, 102, 241, 0.25); border-radius: 10px; padding: 6px 12px; width: 100%; box-sizing: border-box;" title="Branch switching restricted by role permissions">
                    <i class="fas fa-location-dot" style="font-size: 11px; color: #818cf8; flex-shrink: 0;"></i>
                    <span style="font-size: 12px; font-weight: 700; color: #f1f5f9; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1;">
                        <?= htmlspecialchars($sb_curr_branch_label) ?>
                    </span>
                    <i class="fas fa-lock" style="font-size: 10px; color: #818cf8; opacity: 0.8; flex-shrink: 0;"></i>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Search Input -->
    <div style="position: relative; margin-bottom: 20px;">
        <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 12px; color: #71717a;"></i>
        <input type="text" id="sidebarSearchInput" placeholder="Search" style="width: 100%; padding: 8px 12px 8px 32px; background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 8px; font-size: 13px; color: #ffffff; box-sizing: border-box; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='rgba(255,255,255,0.2)'" onblur="this.style.borderColor='rgba(255,255,255,0.08)'">
        <span style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); font-size: 9px; color: #52525b; font-family: monospace; border: 1px solid rgba(255,255,255,0.08); padding: 1px 4px; border-radius: 4px;">⌘K</span>
    </div>

    <div class="sidebar-content">
        <?php if (isset($_SESSION['original_admin_id']) && !isset($_SESSION['original_company_user_id'])): 
            $db_inst = Database::getInstance();
            // Self-healing tokens table
            $db_inst->exec("CREATE TABLE IF NOT EXISTS admin_revert_tokens (
                token VARCHAR(100) PRIMARY KEY,
                admin_id INT NOT NULL,
                created_at DATETIME NOT NULL
            )");
            
            // Generate secure token
            $token = bin2hex(random_bytes(16));
            $db_inst->exec("INSERT INTO admin_revert_tokens (token, admin_id, created_at) VALUES (?, ?, NOW())", [$token, $_SESSION['original_admin_id']]);
            
            $main_domain_row = $db_inst->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'main_domain'");
            $main_domain = $main_domain_row['setting_value'] ?? $_SERVER['HTTP_HOST'];
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
            
            $script_name = $_SERVER['SCRIPT_NAME'];
$pos = strpos($script_name, '/company/');
            $sub_dir = '';
            if ($pos !== false) {
                $sub_dir = substr($script_name, 0, $pos);
            }
            $token = $_SESSION['admin_revert_token'] ?? session()->get('admin_revert_token') ?? '';
            $revert_url = function_exists('base_url') ? base_url("admin/revert_to_admin?token={$token}") : "{$protocol}://{$main_domain}{$sub_dir}/admin/revert_to_admin.php?token={$token}";
        ?>
            <div class="sidebar-admin-revert" style="margin-bottom: 20px;">
                <a href="<?= htmlspecialchars($revert_url) ?>"
                    style="display: flex; align-items: center; gap: 10px; padding: 10px 16px; background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.2); border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 600;">
                    <i class="fas fa-arrow-left"></i> Back to Super Admin
                </a>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['original_company_user_id'])): ?>
            <div class="sidebar-admin-revert" style="margin-bottom: 20px;">
                <a href="<?= cb_url('staff/revert_to_admin.php') ?>"
                    style="display: flex; align-items: center; gap: 10px; padding: 10px 16px; background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.2); border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 600;">
                    <i class="fas fa-arrow-left"></i> Revert to Admin
                </a>
            </div>
        <?php endif; ?>
        <nav>
            <a href="<?= cb_url('dashboard.php') ?>"
                class="nav-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>

            <!-- Buy VPN Tunnels Parent -->
            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'vpn')): ?>
            <?php
            $is_vpn_page = in_array($current_page, ['vpn_dashboard.php', 'vpn_my_vpns.php', 'vpn_order_port.php', 'vpn_wallet.php', 'vpn_payments.php']);
            ?>
            <a href="javascript:void(0)"
                class="nav-link <?= $is_vpn_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'buyVpnSub')">
                <i class="fas fa-shield-alt"></i> VPN Tunnel <i class="fas fa-chevron-right"></i>
            </a>
            <div id="buyVpnSub" class="nav-submenu <?= $is_vpn_page ? 'show' : '' ?>">
                <a href="<?= cb_url('vpn_dashboard.php') ?>"
                    class="nav-nested <?= $current_page === 'vpn_dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-th-large"></i> Dashboard
                </a>
                <a href="<?= cb_url('vpn_my_vpns.php') ?>"
                    class="nav-nested <?= $current_page === 'vpn_my_vpns.php' ? 'active' : '' ?>">
                    <i class="fas fa-network-wired"></i> My VPNs
                </a>
                <a href="<?= cb_url('vpn_order_port.php') ?>"
                    class="nav-nested <?= $current_page === 'vpn_order_port.php' ? 'active' : '' ?>">
                    <i class="fas fa-plus-circle"></i> Order Extra Port
                </a>
                <a href="<?= cb_url('vpn_wallet.php') ?>"
                    class="nav-nested <?= $current_page === 'vpn_wallet.php' ? 'active' : '' ?>">
                    <i class="fas fa-wallet"></i> Wallet
                </a>
                <a href="<?= cb_url('vpn_payments.php') ?>"
                    class="nav-nested <?= $current_page === 'vpn_payments.php' ? 'active' : '' ?>">
                    <i class="fas fa-history"></i> Payments
                </a>
            </div>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'routers')): ?>
            <a href="<?= cb_url('routers/index.php') ?>"
                class="nav-link <?= $current_dir === 'routers' ? 'active' : '' ?>">
                <i class="fas fa-network-wired"></i> Routers & Branches
            </a>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'mikrotik')): ?>
            <?php
            $is_mikrotik_page = $current_dir === 'mikrotik' || 
                               strpos($script_path, '/mikrotik/') !== false ||
                               $hotspot_active || 
                               $pppoe_active;
            ?>
            <a href="javascript:void(0)" class="nav-link <?= $is_mikrotik_page ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'mikrotikSub')">
                <i class="fas fa-home"></i> MikroTik Manager <i class="fas fa-chevron-right"></i>
            </a>
            <div id="mikrotikSub" class="nav-submenu <?= $is_mikrotik_page ? 'show' : '' ?>">
                <a href="<?= cb_url('mikrotik/interfaces.php') ?>"
                    class="nav-nested <?= ($current_dir === 'mikrotik' && ($current_sub === 'interfaces' || $last_segment_clean === 'interfaces')) ? 'active' : '' ?>">
                    <i class="fas fa-network-wired"></i> Interfaces
                </a>
                <a href="<?= cb_url('mikrotik/routes.php') ?>"
                    class="nav-nested <?= ($current_dir === 'mikrotik' && ($current_sub === 'routes' || $last_segment_clean === 'routes')) ? 'active' : '' ?>">
                    <i class="fas fa-route"></i> Routes
                </a>
                <a href="<?= cb_url('mikrotik/dns.php') ?>"
                    class="nav-nested <?= ($current_dir === 'mikrotik' && ($current_sub === 'dns' || $last_segment_clean === 'dns')) ? 'active' : '' ?>">
                    <i class="fas fa-server"></i> DNS
                </a>
                <a href="<?= cb_url('mikrotik/pools.php') ?>"
                    class="nav-nested <?= ($current_dir === 'mikrotik' && ($current_sub === 'pools' || $last_segment_clean === 'pools')) ? 'active' : '' ?>">
                    <i class="fas fa-water"></i> IP Pools
                </a>
                <a href="<?= cb_url('mikrotik/terminal.php') ?>"
                    class="nav-nested <?= ($current_dir === 'mikrotik' && ($current_sub === 'terminal' || $last_segment_clean === 'terminal')) ? 'active' : '' ?>">
                    <i class="fas fa-terminal"></i> Terminal
                </a>

                <!-- Hotspot nested under MikroTik -->
                <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'hotspot')): ?>
                <a href="javascript:void(0)" class="nav-nested <?= $hotspot_active ? 'active open' : '' ?>"
                    onclick="toggleSubmenu(event, 'hotspotSub')"
                    style="display: flex; justify-content: space-between; align-items: center; font-weight: 600;">
                    <span><i class="fas fa-wifi"></i> Hotspot</span>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span class="badge"
                            style="background: rgba(255,255,255,0.1); font-size: 10px; padding: 2px 6px; border-radius: 4px;"><?= $sb_hotspot_count ?></span>
                        <i class="fas fa-chevron-right" style="font-size: 10px;"></i>
                    </div>
                </a>
                <div id="hotspotSub" class="nav-submenu <?= $hotspot_active ? 'show' : '' ?>" style="padding-left: 15px;">
                    <a href="<?= cb_url('hotspot/active/index.php') ?>"
                        class="nav-nested <?= ($hotspot_active && $current_sub === 'active') ? 'active' : '' ?>">
                        <i class="fas fa-bolt"></i> Active
                    </a>

                    <a href="<?= cb_url('hotspot/users/index.php') ?>"
                        class="nav-nested <?= $hotspot_users_active ? 'active' : '' ?>">
                        <i class="fas fa-users"></i> Users
                    </a>

                    <a href="javascript:void(0)" class="nav-nested <?= $hotspot_profiles_active ? 'active open' : '' ?>"
                        onclick="toggleSubmenu(event, 'hProfilesSub')" style="font-weight: 600;">
                        <i class="fas fa-id-card"></i> User Profile <i class="fas fa-chevron-right"
                            style="font-size: 8px;"></i>
                    </a>
                    <div id="hProfilesSub" class="nav-submenu <?= $hotspot_profiles_active ? 'show' : '' ?>"
                        style="padding-left: 20px;">
                        <a href="<?= cb_url('hotspot/profiles/index.php') ?>"
                            class="nav-nested <?= ($hotspot_profiles_active && ($current_act === '' || $current_act === 'index')) ? 'active' : '' ?>">
                            <i class="fas fa-list"></i> Profile List
                        </a>
                        <a href="<?= cb_url('hotspot/profiles/add.php') ?>"
                            class="nav-nested <?= ($hotspot_profiles_active && $current_act === 'add') ? 'active' : '' ?>">
                            <i class="fas fa-plus-circle"></i> Add Profile
                        </a>
                    </div>

                    <a href="<?= cb_url('hotspot/hosts/index.php') ?>"
                        class="nav-nested <?= ($hotspot_active && $current_sub === 'hosts') ? 'active' : '' ?>">
                        <i class="fas fa-laptop"></i> Hosts
                    </a>
                    <a href="<?= cb_url('hotspot/bindings/index.php') ?>"
                        class="nav-nested <?= ($hotspot_active && $current_sub === 'bindings') ? 'active' : '' ?>">
                        <i class="fas fa-link"></i> IP Bindings
                    </a>
                    <a href="<?= cb_url('hotspot/cookies/index.php') ?>"
                        class="nav-nested <?= ($hotspot_active && $current_sub === 'cookies') ? 'active' : '' ?>">
                        <i class="fas fa-cookie"></i> Cookies
                    </a>
                    <a href="<?= cb_url('hotspot/download_template.php') ?>"
                        class="nav-nested <?= ($hotspot_active && ($current_sub === 'download_template' || $last_segment_clean === 'download_template')) ? 'active' : '' ?>" style="color: #fbbf24;">
                        <i class="fas fa-file-archive"></i> Hotspot Template
                    </a>
                </div>
                <?php endif; ?>

                <!-- PPPoE nested under MikroTik -->
                <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'pppoe')): ?>
                <a href="javascript:void(0)" class="nav-nested <?= $pppoe_active ? 'active open' : '' ?>"
                    onclick="toggleSubmenu(event, 'pppoeSub')"
                    style="display: flex; justify-content: space-between; align-items: center; font-weight: 600;">
                    <span><i class="fas fa-globe"></i> PPPoE</span>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span class="badge"
                            style="background: rgba(255,255,255,0.1); font-size: 10px; padding: 2px 6px; border-radius: 4px;"><?= $sb_pppoe_count ?></span>
                        <i class="fas fa-chevron-right" style="font-size: 10px;"></i>
                    </div>
                </a>
                <div id="pppoeSub" class="nav-submenu <?= $pppoe_active ? 'show' : '' ?>" style="padding-left: 15px;">
                    <a href="<?= cb_url('pppoe/active/index.php') ?>"
                        class="nav-nested <?= $pppoe_active_sessions_active ? 'active' : '' ?>">
                        <i class="fas fa-bolt"></i> Active
                    </a>

                    <a href="<?= cb_url('pppoe/secrets/index.php') ?>"
                        class="nav-nested <?= $pppoe_secrets_active ? 'active' : '' ?>">
                        <i class="fas fa-user-shield"></i> Secrets
                    </a>

                    <a href="javascript:void(0)" class="nav-nested <?= $pppoe_profiles_active ? 'active open' : '' ?>"
                        onclick="toggleSubmenu(event, 'pProfilesSub')" style="font-weight: 600;">
                        <i class="fas fa-id-card"></i> User Profile <i class="fas fa-chevron-right"
                            style="font-size: 8px;"></i>
                    </a>
                    <div id="pProfilesSub" class="nav-submenu <?= $pppoe_profiles_active ? 'show' : '' ?>"
                        style="padding-left: 20px;">
                        <a href="<?= cb_url('pppoe/profiles/index.php') ?>"
                            class="nav-nested <?= ($pppoe_profiles_active && $current_page === 'index.php') ? 'active' : '' ?>">
                            <i class="fas fa-list"></i> Profile List
                        </a>
                        <a href="<?= cb_url('pppoe/profiles/add.php') ?>"
                            class="nav-nested <?= ($pppoe_profiles_active && $current_page === 'add.php') ? 'active' : '' ?>">
                            <i class="fas fa-plus-circle"></i> Add Profile
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'olt')): ?>
            <a href="<?= cb_url('olt/index.php') ?>"
                class="nav-link <?= $current_dir === 'olt' ? 'active' : '' ?>">
                <i class="fas fa-server"></i> OLT Manager
            </a>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'customers')): ?>
            <?php 
            $is_customers_details = ($current_dir === 'customers' && (($_GET['action'] ?? '') === 'details' || isset($_GET['id'])));
            $sb_customers_active = ($current_dir === 'customers');
            ?>
            <a href="<?= cb_url('customers/index.php') ?>"
                class="nav-link <?= $sb_customers_active ? 'active' : '' ?> <?= $is_customers_details ? 'open' : '' ?>"
                <?php if ($is_customers_details): ?>onclick="toggleSubmenu(event, 'customersSub')"<?php endif; ?>>
                <i class="fas fa-users"></i> Customers
                <?php if ($is_customers_details): ?><i class="fas fa-chevron-right" style="margin-left: auto; font-size: 10px;"></i><?php endif; ?>
            </a>
            <?php if ($is_customers_details): ?>
                <?php
                $sb_cid = $_SESSION['company_id'] ?? null;
                $sb_current_det_id = (int)($_GET['id'] ?? 0);
                $sb_sidebar_customers = [];
                if ($sb_cid) {
                    try {
                        $sb_db = Database::getInstance();
                        $sb_sidebar_customers = $sb_db->fetchAll("
                            SELECT u.id, u.username, u.fullname, u.connection_type, u.status,
                                   (CASE 
                                       WHEN LOWER(u.connection_type) = 'pppoe' THEN (SELECT COUNT(*) FROM sync_pppoe_active WHERE company_id = u.company_id AND (LOWER(TRIM(name)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(name)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username)))
                                       ELSE (SELECT COUNT(*) FROM sync_hotspot_active WHERE company_id = u.company_id AND (LOWER(TRIM(user)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(user)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username)))
                                    END) as is_online
                            FROM users u 
                            WHERE u.company_id = ? AND u.role = 'customer' 
                            ORDER BY u.id DESC LIMIT 200", [$sb_cid]);
                    } catch (Exception $e) {}
                }
                ?>
                <style>
                    .sb-live-dot-on {
                        width: 8px;
                        height: 8px;
                        background-color: #10b981;
                        border-radius: 50%;
                        display: inline-block;
                        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
                        animation: sb-pulse-green 1.5s infinite;
                        flex-shrink: 0;
                    }
                    .sb-live-dot-off {
                        width: 8px;
                        height: 8px;
                        background-color: #64748b;
                        border-radius: 50%;
                        display: inline-block;
                        flex-shrink: 0;
                        opacity: 0.4;
                    }
                    @keyframes sb-pulse-green {
                        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
                        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
                        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
                    }
                </style>
                <div id="customersSub" class="nav-submenu show" style="display: block; padding-left: 0 !important; margin-left: 10px !important;">
                    <div style="padding: 6px 8px 8px 8px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid rgba(255,255,255,0.08);">
                            <a href="<?= cb_url('customers/index.php') ?>" onclick="if(typeof handleBackToCustomers==='function'){handleBackToCustomers(event);}" style="display: inline-flex; align-items: center; gap: 4px; text-decoration: none; font-size: 11px; font-weight: 700; color: #818cf8;">
                                <i class="fas fa-arrow-left"></i> All Customers
                            </a>
                            <span style="font-size: 9px; font-weight: 800; background: rgba(99, 102, 241, 0.15); color: #818cf8; padding: 2px 6px; border-radius: 4px; text-transform: uppercase;">
                                <?= count($sb_sidebar_customers) ?> TOTAL
                            </span>
                        </div>

                        <!-- Sub-Sidebar Search & Filters -->
                        <div style="display: flex; flex-direction: column; gap: 6px; margin-bottom: 8px;">
                            <div style="position: relative;">
                                <i class="fas fa-search" style="position: absolute; left: 8px; top: 50%; transform: translateY(-50%); font-size: 10px; color: #71717a;"></i>
                                <input type="text" id="custNavSearch" placeholder="Quick find..." style="width: 100%; padding: 5px 8px 5px 24px; background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 6px; font-size: 11px; color: #ffffff; outline: none; box-sizing: border-box;" oninput="filterCustNav()">
                            </div>
                            <div style="display: flex; gap: 4px;">
                                <select id="custNavType" onchange="filterCustNav()" style="flex: 1; padding: 4px 6px; font-size: 10px; background: #1f2937; color: #cbd5e1; border: 1px solid rgba(255,255,255,0.08); border-radius: 6px; outline: none;">
                                    <option value="all">All Types</option>
                                    <option value="hotspot">Hotspot</option>
                                    <option value="pppoe">PPPoE</option>
                                </select>
                                <select id="custNavStatus" onchange="filterCustNav()" style="flex: 1; padding: 4px 6px; font-size: 10px; background: #1f2937; color: #cbd5e1; border: 1px solid rgba(255,255,255,0.08); border-radius: 6px; outline: none;">
                                    <option value="all">All Status</option>
                                    <option value="online">🟢 Online</option>
                                    <option value="offline">⚪ Offline</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>

                        <!-- Customer List -->
                        <div id="custNavList" style="max-height: 400px; overflow-y: auto; display: flex; flex-direction: column; gap: 3px; padding-right: 2px; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,0.1) transparent;">
                            <?php foreach ($sb_sidebar_customers as $sc): 
                                $is_selected = ($sc['id'] == $sb_current_det_id);
                                $initial_letter = strtoupper(substr($sc['fullname'] ?: $sc['username'], 0, 1));
                            ?>
                                <a href="<?= cb_url('customers/index.php') ?>?action=details&id=<?= $sc['id'] ?>" 
                                   class="cust-nav-item <?= $is_selected ? 'active' : '' ?>"
                                   data-id="<?= $sc['id'] ?>"
                                   data-initial="<?= htmlspecialchars($initial_letter) ?>"
                                   data-type="<?= strtolower($sc['connection_type'] ?? '') ?>"
                                   data-online="<?= !empty($sc['is_online']) ? 'online' : 'offline' ?>"
                                   data-status="<?= strtolower($sc['status'] ?? 'active') ?>"
                                   data-search="<?= htmlspecialchars(strtolower($sc['username'] . ' ' . ($sc['fullname'] ?? ''))) ?>"
                                   onclick="switchCustomerDetails(event, <?= $sc['id'] ?>)"
                                   style="display: flex; align-items: center; justify-content: space-between; padding: 6px 8px; border-radius: 6px; text-decoration: none; transition: all 0.2s; background: <?= $is_selected ? 'linear-gradient(135deg, rgba(99, 102, 241, 0.25) 0%, rgba(79, 70, 229, 0.2) 100%)' : 'transparent' ?>; border: 1px solid <?= $is_selected ? 'rgba(99, 102, 241, 0.4)' : 'transparent' ?>;">
                                    <div style="display: flex; align-items: center; gap: 7px; min-width: 0; flex: 1;">
                                        <?php if (!empty($sc['is_online'])): ?>
                                            <span class="sb-live-dot-on" title="Online (Live)"></span>
                                        <?php else: ?>
                                            <span class="sb-live-dot-off" title="Offline"></span>
                                        <?php endif; ?>

                                        <div style="display: flex; flex-direction: column; min-width: 0;">
                                            <span style="font-size: 12px; font-weight: <?= $is_selected ? '700' : '600' ?>; color: <?= $is_selected ? '#ffffff' : 'var(--text-main)' ?>; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                <?= htmlspecialchars($sc['username']) ?>
                                            </span>
                                            <span style="font-size: 9px; color: var(--text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                <?= htmlspecialchars($sc['fullname'] ?: 'Customer') ?>
                                            </span>
                                        </div>
                                    </div>

                                    <span style="font-size: 8px; font-weight: 700; padding: 1px 5px; border-radius: 4px; text-transform: uppercase; background: <?= ($sc['connection_type'] === 'pppoe') ? 'rgba(99, 102, 241, 0.15)' : 'rgba(16, 185, 129, 0.15)' ?>; color: <?= ($sc['connection_type'] === 'pppoe') ? '#818cf8' : '#34d399' ?>; margin-left: 4px;">
                                        <?= strtoupper($sc['connection_type'] ?? 'HOTSPOT') ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'buy_services')): ?>
            <a href="<?= cb_url('buy_services.php') ?>"
                class="nav-link <?= $current_page === 'buy_services.php' ? 'active' : '' ?>" style="color: #fbbf24;">
                <i class="fas fa-shopping-bag" style="color: #fbbf24 !important;"></i> Buy Services
            </a>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'resellers')): ?>
            <?php $resellers_active = ($current_dir === 'resellers'); ?>
            <a href="javascript:void(0)" class="nav-link <?= $resellers_active ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'resellersSub')">
                <i class="fas fa-user-friends"></i> Resellers <i class="fas fa-chevron-right"></i>
            </a>
            <div id="resellersSub" class="nav-submenu <?= $resellers_active ? 'show' : '' ?>">
                <a href="<?= cb_url('resellers/index.php') ?>"
                    class="nav-nested <?= ($resellers_active && ($current_sub === '' || $current_sub === 'index' || $current_page === 'index.php')) ? 'active' : '' ?>">
                    <i class="fas fa-list"></i> Reseller List
                </a>
                <a href="<?= cb_url('resellers/billing.php') ?>"
                    class="nav-nested <?= ($resellers_active && ($current_sub === 'billing' || $current_page === 'billing.php')) ? 'active' : '' ?>">
                    <i class="fas fa-file-invoice-dollar"></i> Reseller Billing
                </a>
            </div>
            <?php endif; ?>

            <!-- Recharge Parent -->
            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'vouchers')): ?>
            <?php $recharge_menu_active = $recharge_active && ($current_dir !== 'sms'); ?>
            <a href="javascript:void(0)" class="nav-link <?= $recharge_menu_active ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'rechargeSub')">
                <i class="fas fa-bolt"></i> Recharge <i class="fas fa-chevron-right"></i>
            </a>
            <div id="rechargeSub" class="nav-submenu <?= $recharge_menu_active ? 'show' : '' ?>">
                <a href="<?= cb_url('vouchers/profiles.php') ?>"
                    class="nav-nested <?= ($vouchers_active && $current_page === 'profiles.php') ? 'active' : '' ?>">
                    <i class="fas fa-tags"></i> Recharge Profile
                </a>
                <a href="<?= cb_url('recharge.php') ?>"
                    class="nav-nested <?= ($recharge_active && $current_dir !== 'sms' && $current_page === 'recharge.php') ? 'active' : '' ?>"
                    style="color: #10b981;">
                    <i class="fas fa-battery-full"></i> Admin Recharge
                </a>
                <a href="<?= cb_url('recharge_history.php') ?>"
                    class="nav-nested <?= ($current_page === 'recharge_history.php') ? 'active' : '' ?>"
                    style="color: #f59e0b;">
                    <i class="fas fa-history"></i> Recharge History
                </a>
            </div>
            <?php endif; ?>

            <!-- Vouchers Parent -->
            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'vouchers')): ?>
            <a href="javascript:void(0)" class="nav-link <?= $vouchers_active && $current_page !== 'profiles.php' ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'vouchersSub')">
                <i class="fas fa-ticket-alt"></i> Vouchers <i class="fas fa-chevron-right"></i>
            </a>
            <div id="vouchersSub" class="nav-submenu <?= $vouchers_active && $current_page !== 'profiles.php' ? 'show' : '' ?>">
                <a href="<?= cb_url('vouchers/index.php') ?>"
                    class="nav-nested <?= ($vouchers_active && $current_page === 'index.php') ? 'active' : '' ?>">
                    <i class="fas fa-magic"></i> Generator
                </a>
                <a href="<?= cb_url('vouchers/templates.php') ?>"
                    class="nav-nested <?= ($vouchers_active && $current_page === 'templates.php') ? 'active' : '' ?>">
                    <i class="fas fa-edit"></i> Template Editor
                </a>
                <a href="<?= cb_url('vouchers/stock.php') ?>"
                    class="nav-nested <?= ($vouchers_active && $current_page === 'stock.php') ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i> Inventory Report
                </a>
                <a href="<?= cb_url('vouchers/history.php') ?>"
                    class="nav-nested <?= ($vouchers_active && $current_page === 'history.php') ? 'active' : '' ?>"
                    style="color: #fca5a5;">
                    <i class="fas fa-history"></i> Dispatched Vouchers
                </a>
                <a href="<?= cb_url('vouchers/unassigned.php') ?>"
                    class="nav-nested <?= ($vouchers_active && $current_page === 'unassigned.php') ? 'active' : '' ?>"
                    style="color: #10b981;">
                    <i class="fas fa-print"></i> Print Voucher
                </a>
            </div>
            <?php endif; ?>

            <!-- SMS Parent -->
            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'sms')): ?>
            <a href="javascript:void(0)" class="nav-link <?= $sms_active ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'smsSub')">
                <i class="fas fa-sms"></i> SMS Manager <i class="fas fa-chevron-right"></i>
            </a>
            <div id="smsSub" class="nav-submenu <?= $sms_active ? 'show' : '' ?>">
                <a href="<?= cb_url('sms/recharge.php') ?>"
                    class="nav-nested <?= ($sms_active && $current_page === 'recharge.php') ? 'active' : '' ?>">
                    <i class="fas fa-coins"></i> SMS Credits
                </a>
                <a href="<?= cb_url('sms/send.php') ?>"
                    class="nav-nested <?= ($sms_active && $current_page === 'send.php') ? 'active' : '' ?>">
                    <i class="fas fa-paper-plane"></i> Send SMS
                </a>
                <a href="<?= cb_url('sms/logs.php') ?>"
                    class="nav-nested <?= ($sms_active && $current_page === 'logs.php') ? 'active' : '' ?>">
                    <i class="fas fa-history"></i> Sent History
                </a>
                <a href="<?= cb_url('sms/automation.php') ?>"
                    class="nav-nested <?= ($sms_active && $current_page === 'automation.php') ? 'active' : '' ?>">
                    <i class="fas fa-robot"></i> Automation
                </a>
            </div>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'staff')): ?>
            <a href="<?= cb_url('staff/index.php') ?>"
                class="nav-link <?= $current_dir === 'staff' ? 'active' : '' ?>" style="color: #60a5fa;">
                <i class="fas fa-user-tie"></i> Staff & Payroll
            </a>
            <?php endif; ?>



            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'inventory')): ?>
            <?php 
            $inventory_active = ($current_dir === 'inventory');
            $view_param = $_GET['view'] ?? '';
            $sub_products_active = ($inventory_active && ($current_sub === 'products' || $current_sub === 'products.php' || $current_sub === '' || $current_sub === 'index' || ($current_sub === 'inventory' && ($view_param === '' || $view_param === 'products'))));
            $sub_categories_active = ($inventory_active && ($current_sub === 'categories' || $current_sub === 'categories.php' || ($current_sub === 'inventory' && $view_param === 'categories')));
            $sub_sells_active = ($inventory_active && ($current_sub === 'sells' || $current_sub === 'sells.php' || ($current_sub === 'inventory' && ($view_param === 'sells' || $view_param === 'add_sale' || $view_param === 'edit_sale'))));
            $sub_reports_active = ($inventory_active && ($current_sub === 'reports' || $current_sub === 'reports.php' || ($current_sub === 'inventory' && $view_param === 'reports')));
            ?>
            <a href="javascript:void(0)" class="nav-link <?= $inventory_active ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'inventorySub')">
                <i class="fas fa-server"></i> Inventory <i class="fas fa-chevron-right"></i>
            </a>
            <div id="inventorySub" class="nav-submenu <?= $inventory_active ? 'show' : '' ?>">
                <a href="<?= cb_url('inventory/products.php') ?>"
                    class="nav-nested <?= $sub_products_active ? 'active' : '' ?>" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                    <span><i class="fas fa-list"></i> Product List</span>
                    <?php if ($sb_product_count > 0): ?>
                        <span class="sidebar-badge blue"><?= $sb_product_count ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= cb_url('inventory/categories.php') ?>"
                    class="nav-nested <?= $sub_categories_active ? 'active' : '' ?>">
                    <i class="fas fa-tags"></i> Category
                </a>
                <a href="<?= cb_url('inventory/sells.php') ?>"
                    class="nav-nested <?= $sub_sells_active ? 'active' : '' ?>">
                    <i class="fas fa-shopping-cart"></i> Sells
                </a>
                <a href="<?= cb_url('inventory/reports.php') ?>"
                    class="nav-nested <?= $sub_reports_active ? 'active' : '' ?>">
                    <i class="fas fa-chart-bar"></i> Stock Report
                </a>
            </div>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'reports')): 
                $reports_active = ($current_dir === 'reports' && $current_sub !== 'ip_logs' && $current_page !== 'ip_logs.php' && $last_segment_clean !== 'ip_logs');
                $is_rep = function($slug) use ($current_page, $current_sub, $last_segment_clean) {
                    return ($current_page === $slug . '.php' || $current_sub === $slug || $last_segment_clean === $slug);
                };
            ?>
            <a href="javascript:void(0)" class="nav-link <?= $reports_active ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'reportsSub')">
                <i class="fas fa-chart-line"></i> Reports <i class="fas fa-chevron-right"></i>
            </a>
            <div id="reportsSub" class="nav-submenu <?= $reports_active ? 'show' : '' ?>">
                <a href="<?= cb_url('reports/sales_report.php') ?>" class="nav-nested <?= $is_rep('sales_report') ? 'active' : '' ?>">
                    <i class="fas fa-chart-area"></i> Voucher Sales
                </a>
                <a href="<?= cb_url('reports/income_report.php') ?>" class="nav-nested <?= $is_rep('income_report') ? 'active' : '' ?>">
                    <i class="fas fa-wallet"></i> Income Statement
                </a>
                <a href="<?= cb_url('reports/due_report.php') ?>" class="nav-nested <?= $is_rep('due_report') ? 'active' : '' ?>">
                    <i class="fas fa-file-invoice-dollar"></i> Due & Unpaid Report
                </a>
                <a href="<?= cb_url('reports/reseller_purchases.php') ?>" class="nav-nested <?= $is_rep('reseller_purchases') ? 'active' : '' ?>">
                    <i class="fas fa-shopping-basket"></i> Reseller Purchases
                </a>
                <a href="<?= cb_url('reports/sms_report.php') ?>" class="nav-nested <?= $is_rep('sms_report') ? 'active' : '' ?>">
                    <i class="fas fa-comment-sms"></i> SMS Delivery Report
                </a>
                <a href="<?= cb_url('reports/activity_report.php') ?>" class="nav-nested <?= $is_rep('activity_report') ? 'active' : '' ?>">
                    <i class="fas fa-history"></i> Activity Audit Logs
                </a>
                <a href="<?= cb_url('reports/login_report.php') ?>" class="nav-nested <?= $is_rep('login_report') ? 'active' : '' ?>">
                    <i class="fas fa-user-clock"></i> Login & Session Logs
                </a>
                <a href="<?= cb_url('reports/router_offline_report.php') ?>" class="nav-nested <?= $is_rep('router_offline_report') ? 'active' : '' ?>">
                    <i class="fas fa-wifi"></i> Offline Diagnostic Logs
                </a>
            </div>
            <?php endif; ?>
            
            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'billing')): ?>
            <a href="javascript:void(0)" class="nav-link <?= $billing_active ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'billingSub')">
                <i class="fas fa-file-invoice-dollar"></i> Billing & Accounts <i class="fas fa-chevron-right"></i>
            </a>
            <div id="billingSub" class="nav-submenu <?= $billing_active ? 'show' : '' ?>">
                <a href="<?= cb_url('billing/custom_earnings.php') ?>"
                    class="nav-nested <?= $billing_earnings_active ? 'active' : '' ?>" style="color: #34d399;">
                    <i class="fas fa-plus-circle"></i> Custom Earning
                </a>
                <a href="<?= cb_url('billing/expenses.php') ?>"
                    class="nav-nested <?= $billing_expenses_active ? 'active' : '' ?>" style="color: #fca5a5;">
                    <i class="fas fa-minus-circle"></i> Expenses
                </a>
                <a href="<?= cb_url('billing/payments/index.php') ?>"
                    class="nav-nested <?= $billing_payments_active ? 'active' : '' ?>">
                    <i class="fas fa-history"></i> Payment History
                </a>
                <a href="<?= cb_url('billing/settings/index.php') ?>"
                    class="nav-nested <?= $billing_settings_active ? 'active' : '' ?>">
                    <i class="fas fa-cog"></i> Billing Settings
                </a>
            </div>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'ip_logs')): ?>
            <a href="<?= cb_url('reports/ip_logs.php') ?>"
                class="nav-link <?= ($current_sub === 'ip_logs' || $current_page === 'ip_logs.php' || $last_segment_clean === 'ip_logs') ? 'active' : '' ?>">
                <i class="fas fa-history"></i> IP History (Legal)
            </a>
            <?php endif; ?>

            <!-- Tools & Subnets -->
            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'tools')): ?>
            <?php
            $tools_active = ($current_page === 'ipv4_subnet.php' || $current_page === 'ipv6_subnet.php' || $current_page === 'mac_lookup.php' || $current_page === 'ip_generator.php' || $current_page === 'dns_lookup.php' || $current_page === 'dns_propagation.php' || $current_page === 'whois_lookup.php' || $current_page === 'reverse_dns.php' || $current_page === 'whats_my_ip.php' || $current_page === 'ping_test.php' || $current_page === 'traceroute.php' || $current_page === 'ssl_checker.php' || $current_page === 'fiber_loss.php' || $current_page === 'splitter_calc.php' || $current_page === 'pon_planner.php' || $current_page === 'unit_converter.php' || $current_page === 'bandwidth_calc.php' || $current_page === 'port_lookup.php' || $current_page === 'protocol_numbers.php' || $current_page === 'http_status.php' || $current_page === 'dns_records.php' || $current_page === 'subnet_cheat_sheet.php' || $current_page === 'linux_commands.php' || $current_page === 'mikrotik_commands.php' || $current_page === 'mikrotik_queue.php' || $current_page === 'mikrotik_pcq.php' || $current_page === 'mikrotik_firewall.php' || $current_page === 'mikrotik_nat.php' || $current_page === 'mikrotik_hotspot.php' || $current_page === 'mikrotik_pppoe.php' || $current_page === 'mikrotik_dhcp.php' || $current_page === 'mikrotik_wireguard.php' || $current_page === 'mikrotik_address_list.php' || $current_page === 'http_tester.php' || $current_page === 'website_checker.php' || $current_page === 'smtp_tester.php' || $current_page === 'onu_rx_power_estimator.php' || $current_page === 'asn_lookup.php' || $current_page === 'mikrotik_script_scheduler.php' || $current_page === 'mangle_rule_generator.php' || $current_dir === 'tools');

            $sub_calc_active = in_array($current_page, ['ipv4_subnet.php', 'ipv6_subnet.php', 'splitter_calc.php', 'fiber_loss.php', 'pon_planner.php', 'unit_converter.php', 'bandwidth_calc.php', 'onu_rx_power_estimator.php']);
            $sub_diag_active = in_array($current_page, ['mac_lookup.php', 'ip_generator.php', 'dns_lookup.php', 'dns_propagation.php', 'whois_lookup.php', 'reverse_dns.php', 'whats_my_ip.php', 'ping_test.php', 'traceroute.php', 'ssl_checker.php', 'website_checker.php', 'http_tester.php', 'smtp_tester.php', 'asn_lookup.php']);
            $sub_mt_active = in_array($current_page, ['mikrotik_queue.php', 'mikrotik_pcq.php', 'mikrotik_firewall.php', 'mikrotik_nat.php', 'mikrotik_hotspot.php', 'mikrotik_pppoe.php', 'mikrotik_dhcp.php', 'mikrotik_wireguard.php', 'mikrotik_address_list.php', 'mikrotik_script_scheduler.php', 'mangle_rule_generator.php']);
            $sub_ref_active = in_array($current_page, ['port_lookup.php', 'protocol_numbers.php', 'http_status.php', 'dns_records.php', 'subnet_cheat_sheet.php', 'linux_commands.php', 'mikrotik_commands.php']);
            ?>
            <a href="javascript:void(0)" class="nav-link <?= $tools_active ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'toolsSub')">
                <i class="fas fa-network-wired"></i> Tools <i class="fas fa-chevron-right"></i>
            </a>
            <div id="toolsSub" class="nav-submenu <?= $tools_active ? 'show' : '' ?>">
                
                <!-- Category 1: Calculators -->
                <a href="javascript:void(0)" class="nav-nested <?= $sub_calc_active ? 'active open' : '' ?>" style="font-weight: 600;"
                    onclick="toggleSubmenu(event, 'toolsCalcSub')">
                    <i class="fas fa-calculator"></i> Calculators <i class="fas fa-chevron-right" style="font-size: 10px; margin-left: auto;"></i>
                </a>
                <div id="toolsCalcSub" class="nav-submenu <?= $sub_calc_active ? 'show' : '' ?>" style="margin-left: 15px; padding-left: 5px;">
                    <a href="<?= cb_url('tools/ipv4_subnet.php') ?>" class="nav-nested <?= ($current_page === 'ipv4_subnet.php') ? 'active' : '' ?>">
                        <i class="fas fa-calculator"></i> IPv4 Subnet
                    </a>
                    <a href="<?= cb_url('tools/ipv6_subnet.php') ?>" class="nav-nested <?= ($current_page === 'ipv6_subnet.php') ? 'active' : '' ?>">
                        <i class="fas fa-calculator"></i> IPv6 Subnet
                    </a>
                    <a href="<?= cb_url('tools/fiber_loss.php') ?>" class="nav-nested <?= ($current_page === 'fiber_loss.php') ? 'active' : '' ?>">
                        <i class="fas fa-project-diagram"></i> Fiber Loss Calc
                    </a>
                    <a href="<?= cb_url('tools/splitter_calc.php') ?>" class="nav-nested <?= ($current_page === 'splitter_calc.php') ? 'active' : '' ?>">
                        <i class="fas fa-sitemap"></i> Splitter Calc
                    </a>
                    <a href="<?= cb_url('tools/pon_planner.php') ?>" class="nav-nested <?= ($current_page === 'pon_planner.php') ? 'active' : '' ?>">
                        <i class="fas fa-server"></i> PON Planner
                    </a>
                    <a href="<?= cb_url('tools/onu_rx_power_estimator.php') ?>" class="nav-nested <?= ($current_page === 'onu_rx_power_estimator.php') ? 'active' : '' ?>">
                        <i class="fas fa-bolt"></i> ONU RX Power Estimator
                    </a>
                    <a href="<?= cb_url('tools/unit_converter.php') ?>" class="nav-nested <?= ($current_page === 'unit_converter.php') ? 'active' : '' ?>">
                        <i class="fas fa-exchange-alt"></i> Unit Converter
                    </a>
                    <a href="<?= cb_url('tools/bandwidth_calc.php') ?>" class="nav-nested <?= ($current_page === 'bandwidth_calc.php') ? 'active' : '' ?>">
                        <i class="fas fa-network-wired"></i> Bandwidth Calc
                    </a>
                </div>

                <!-- Category 2: Diagnostics & Lookups -->
                <a href="javascript:void(0)" class="nav-nested <?= $sub_diag_active ? 'active open' : '' ?>" style="font-weight: 600;"
                    onclick="toggleSubmenu(event, 'toolsDiagSub')">
                    <i class="fas fa-search"></i> Diagnostics <i class="fas fa-chevron-right" style="font-size: 10px; margin-left: auto;"></i>
                </a>
                <div id="toolsDiagSub" class="nav-submenu <?= $sub_diag_active ? 'show' : '' ?>" style="margin-left: 15px; padding-left: 5px;">
                    <a href="<?= cb_url('tools/mac_lookup.php') ?>" class="nav-nested <?= ($current_page === 'mac_lookup.php') ? 'active' : '' ?>">
                        <i class="fas fa-search"></i> MAC Lookup
                    </a>
                    <a href="<?= cb_url('tools/ip_generator.php') ?>" class="nav-nested <?= ($current_page === 'ip_generator.php') ? 'active' : '' ?>">
                        <i class="fas fa-random"></i> IP Generator
                    </a>
                    <a href="<?= cb_url('tools/dns_lookup.php') ?>" class="nav-nested <?= ($current_page === 'dns_lookup.php') ? 'active' : '' ?>">
                        <i class="fas fa-search-plus"></i> DNS Lookup
                    </a>
                    <a href="<?= cb_url('tools/dns_propagation.php') ?>" class="nav-nested <?= ($current_page === 'dns_propagation.php') ? 'active' : '' ?>">
                        <i class="fas fa-globe"></i> DNS Propagation
                    </a>
                    <a href="<?= cb_url('tools/whois_lookup.php') ?>" class="nav-nested <?= ($current_page === 'whois_lookup.php') ? 'active' : '' ?>">
                        <i class="fas fa-info-circle"></i> WHOIS Lookup
                    </a>
                    <a href="<?= cb_url('tools/reverse_dns.php') ?>" class="nav-nested <?= ($current_page === 'reverse_dns.php') ? 'active' : '' ?>">
                        <i class="fas fa-history"></i> Reverse DNS
                    </a>
                    <a href="<?= cb_url('tools/asn_lookup.php') ?>" class="nav-nested <?= ($current_page === 'asn_lookup.php') ? 'active' : '' ?>">
                        <i class="fas fa-map-marker-alt"></i> ASN Lookup
                    </a>
                    <a href="<?= cb_url('tools/whats_my_ip.php') ?>" class="nav-nested <?= ($current_page === 'whats_my_ip.php') ? 'active' : '' ?>">
                        <i class="fas fa-laptop-code"></i> What's My IP
                    </a>
                    <a href="<?= cb_url('tools/ping_test.php') ?>" class="nav-nested <?= ($current_page === 'ping_test.php') ? 'active' : '' ?>">
                        <i class="fas fa-terminal"></i> Ping Test
                    </a>
                    <a href="<?= cb_url('tools/traceroute.php') ?>" class="nav-nested <?= ($current_page === 'traceroute.php') ? 'active' : '' ?>">
                        <i class="fas fa-route"></i> Traceroute
                    </a>
                    <a href="<?= cb_url('tools/ssl_checker.php') ?>" class="nav-nested <?= ($current_page === 'ssl_checker.php') ? 'active' : '' ?>">
                        <i class="fas fa-shield-halved"></i> SSL Checker
                    </a>
                    <a href="<?= cb_url('tools/website_checker.php') ?>" class="nav-nested <?= ($current_page === 'website_checker.php') ? 'active' : '' ?>">
                        <i class="fas fa-check-circle"></i> Website Status
                    </a>
                    <a href="<?= cb_url('tools/http_tester.php') ?>" class="nav-nested <?= ($current_page === 'http_tester.php') ? 'active' : '' ?>">
                        <i class="fas fa-globe"></i> HTTP Request Tester
                    </a>
                    <a href="<?= cb_url('tools/smtp_tester.php') ?>" class="nav-nested <?= ($current_page === 'smtp_tester.php') ? 'active' : '' ?>">
                        <i class="fas fa-envelope"></i> SMTP Tester
                    </a>
                </div>

                <!-- Category 3: MikroTik Config Generators -->
                <a href="javascript:void(0)" class="nav-nested <?= $sub_mt_active ? 'active open' : '' ?>" style="font-weight: 600;"
                    onclick="toggleSubmenu(event, 'toolsMtSub')">
                    <i class="fas fa-network-wired"></i> MikroTik Gen <i class="fas fa-chevron-right" style="font-size: 10px; margin-left: auto;"></i>
                </a>
                <div id="toolsMtSub" class="nav-submenu <?= $sub_mt_active ? 'show' : '' ?>" style="margin-left: 15px; padding-left: 5px;">
                    <a href="<?= cb_url('tools/mikrotik_queue.php') ?>" class="nav-nested <?= ($current_page === 'mikrotik_queue.php') ? 'active' : '' ?>">
                        <i class="fas fa-exchange-alt"></i> Queue Generator
                    </a>
                    <a href="<?= cb_url('tools/mikrotik_pcq.php') ?>" class="nav-nested <?= ($current_page === 'mikrotik_pcq.php') ? 'active' : '' ?>">
                        <i class="fas fa-exchange-alt"></i> PCQ Generator
                    </a>
                    <a href="<?= cb_url('tools/mikrotik_firewall.php') ?>" class="nav-nested <?= ($current_page === 'mikrotik_firewall.php') ? 'active' : '' ?>">
                        <i class="fas fa-shield-alt"></i> Firewall Gen
                    </a>
                    <a href="<?= cb_url('tools/mikrotik_nat.php') ?>" class="nav-nested <?= ($current_page === 'mikrotik_nat.php') ? 'active' : '' ?>">
                        <i class="fas fa-exchange-alt"></i> NAT / Port Forward
                    </a>
                    <a href="<?= cb_url('tools/mangle_rule_generator.php') ?>" class="nav-nested <?= ($current_page === 'mangle_rule_generator.php') ? 'active' : '' ?>">
                        <i class="fas fa-project-diagram"></i> Mangle Rule Generator
                    </a>
                    <a href="<?= cb_url('tools/mikrotik_script_scheduler.php') ?>" class="nav-nested <?= ($current_page === 'mikrotik_script_scheduler.php') ? 'active' : '' ?>">
                        <i class="fas fa-clock"></i> Script & Scheduler Gen
                    </a>
                    <a href="<?= cb_url('tools/mikrotik_hotspot.php') ?>" class="nav-nested <?= ($current_page === 'mikrotik_hotspot.php') ? 'active' : '' ?>">
                        <i class="fas fa-wifi"></i> Hotspot Gen
                    </a>
                    <a href="<?= cb_url('tools/mikrotik_pppoe.php') ?>" class="nav-nested <?= ($current_page === 'mikrotik_pppoe.php') ? 'active' : '' ?>">
                        <i class="fas fa-exchange-alt"></i> PPPoE Gen
                    </a>
                    <a href="<?= cb_url('tools/mikrotik_dhcp.php') ?>" class="nav-nested <?= ($current_page === 'mikrotik_dhcp.php') ? 'active' : '' ?>">
                        <i class="fas fa-exchange-alt"></i> DHCP Gen
                    </a>
                    <a href="<?= cb_url('tools/mikrotik_wireguard.php') ?>" class="nav-nested <?= ($current_page === 'mikrotik_wireguard.php') ? 'active' : '' ?>">
                        <i class="fas fa-exchange-alt"></i> WireGuard Gen
                    </a>
                    <a href="<?= cb_url('tools/mikrotik_address_list.php') ?>" class="nav-nested <?= ($current_page === 'mikrotik_address_list.php') ? 'active' : '' ?>">
                        <i class="fas fa-list-ul"></i> Address List Gen
                    </a>
                </div>

                <!-- Category 4: Reference Sheets -->
                <a href="javascript:void(0)" class="nav-nested <?= $sub_ref_active ? 'active open' : '' ?>" style="font-weight: 600;"
                    onclick="toggleSubmenu(event, 'toolsRefSub')">
                    <i class="fas fa-book"></i> References <i class="fas fa-chevron-right" style="font-size: 10px; margin-left: auto;"></i>
                </a>
                <div id="toolsRefSub" class="nav-submenu <?= $sub_ref_active ? 'show' : '' ?>" style="margin-left: 15px; padding-left: 5px;">
                    <a href="<?= cb_url('tools/port_lookup.php') ?>" class="nav-nested <?= ($current_page === 'port_lookup.php') ? 'active' : '' ?>">
                        <i class="fas fa-search-location"></i> Port Lookup
                    </a>
                    <a href="<?= cb_url('tools/protocol_numbers.php') ?>" class="nav-nested <?= ($current_page === 'protocol_numbers.php') ? 'active' : '' ?>">
                        <i class="fas fa-list-ol"></i> Protocol Numbers
                    </a>
                    <a href="<?= cb_url('tools/http_status.php') ?>" class="nav-nested <?= ($current_page === 'http_status.php') ? 'active' : '' ?>">
                        <i class="fas fa-info"></i> HTTP Status Codes
                    </a>
                    <a href="<?= cb_url('tools/dns_records.php') ?>" class="nav-nested <?= ($current_page === 'dns_records.php') ? 'active' : '' ?>">
                        <i class="fas fa-indent"></i> DNS Record Types
                    </a>
                    <a href="<?= cb_url('tools/subnet_cheat_sheet.php') ?>" class="nav-nested <?= ($current_page === 'subnet_cheat_sheet.php') ? 'active' : '' ?>">
                        <i class="fas fa-border-all"></i> Subnet Cheat Sheet
                    </a>
                    <a href="<?= cb_url('tools/linux_commands.php') ?>" class="nav-nested <?= ($current_page === 'linux_commands.php') ? 'active' : '' ?>">
                        <i class="fas fa-terminal"></i> Linux Commands
                    </a>
                    <a href="<?= cb_url('tools/mikrotik_commands.php') ?>" class="nav-nested <?= ($current_page === 'mikrotik_commands.php') ? 'active' : '' ?>">
                        <i class="fas fa-terminal"></i> MikroTik Commands
                    </a>
                </div>

            </div>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'support')): ?>
            <a href="<?= cb_url('support/index.php') ?>"
                class="nav-link <?= ($current_dir === 'support' && ($current_sub === '' || $current_sub === 'index' || $current_sub === 'index.php' || $current_page === 'index.php' || $last_segment_clean === 'support')) ? 'active' : '' ?>">
                <i class="fas fa-headset"></i> Support Tickets
            </a>
            <a href="<?= cb_url('support/customer_tickets.php') ?>"
                class="nav-link <?= ($current_dir === 'support' && ($current_sub === 'customer_tickets' || $current_sub === 'customer_tickets.php' || $last_segment_clean === 'customer_tickets')) ? 'active' : '' ?>">
                <i class="fas fa-ticket-alt"></i> Client Complaints
            </a>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'announcement')): ?>
            <a href="<?= cb_url('announcement.php') ?>"
                class="nav-link <?= $current_page === 'announcement.php' ? 'active' : '' ?>">
                <i class="fas fa-bullhorn"></i> Announcement
            </a>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'portal_links')): ?>
            <a href="<?= cb_url('settings/portal_links.php') ?>"
                class="nav-link <?= $current_page === 'portal_links.php' ? 'active' : '' ?>">
                <i class="fas fa-link"></i> Portal Links
            </a>
            <?php endif; ?>

            <?php if (has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'settings')): ?>
            <!-- Settings Parent -->
            <a href="javascript:void(0)" class="nav-link <?= $settings_module_active ? 'active open' : '' ?>"
                onclick="toggleSubmenu(event, 'settingsSub')">
                <i class="fas fa-cogs"></i> Settings <i class="fas fa-chevron-right"></i>
            </a>
            <div id="settingsSub" class="nav-submenu <?= $settings_module_active ? 'show' : '' ?>">
                <a href="<?= cb_url('settings/general.php') ?>"
                    class="nav-nested <?= ($settings_module_active && $current_page === 'general.php') ? 'active' : '' ?>">
                    <i class="fas fa-sliders-h"></i> General Info
                </a>
                <a href="<?= cb_url('settings/roles.php') ?>"
                    class="nav-nested <?= ($settings_module_active && $current_page === 'roles.php') ? 'active' : '' ?>">
                    <i class="fas fa-user-shield"></i> Role Permissions
                </a>
                <a href="<?= cb_url('settings/payment_gateways.php') ?>"
                    class="nav-nested <?= ($settings_module_active && $current_page === 'payment_gateways.php') ? 'active' : '' ?>">
                    <i class="fas fa-credit-card"></i> Payment Gateways
                </a>
                <a href="<?= cb_url('settings/pwa.php') ?>"
                    class="nav-nested <?= ($settings_module_active && $current_page === 'pwa.php') ? 'active' : '' ?>">
                    <i class="fas fa-mobile-alt"></i> PWA Settings
                </a>

                <a href="<?= cb_url('settings/subscription.php') ?>"
                    class="nav-nested <?= ($settings_module_active && $current_page === 'subscription.php') ? 'active' : '' ?>">
                    <i class="fas fa-credit-card"></i> Subscription
                </a>
                <a href="<?= cb_url('settings/settlements.php') ?>"
                    class="nav-nested <?= ($settings_module_active && $current_page === 'settlements.php') ? 'active' : '' ?>">
                    <i class="fas fa-handshake"></i> Settlement History
                </a>
                <a href="<?= cb_url('settings/users.php') ?>"
                    class="nav-nested <?= ($settings_module_active && $current_page === 'users.php') ? 'active' : '' ?>">
                    <i class="fas fa-users-cog"></i> System Users
                </a>
            </div>
            <?php endif; ?>

            </nav>
        </div>
    </div>
    <div class="sidebar-footer">        <!-- Profile Info Bar with Dropdown (Stretched to Full Width) -->
        <div style="position: relative; display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; background: transparent; border-top: 1px solid <?= $sidebar_border ?>; margin-top: 5px;">
            <!-- Dropdown Menu positioned above the profile bar -->
            <div id="profileDropdown" style="display: none; position: absolute; bottom: 55px; right: 14px; background: <?= $sidebar_dropdown_bg ?>; border: 1px solid <?= $sidebar_dropdown_border ?>; border-radius: 8px; padding: 6px 0; width: 130px; box-shadow: 0 10px 25px rgba(0,0,0,0.5); z-index: 1000;">
                <a href="<?= cb_url('settings/users.php') ?>" style="display: flex; align-items: center; gap: 8px; padding: 8px 12px; color: <?= $sidebar_text ?>; text-decoration: none; font-size: 12.5px; transition: background 0.2s;" onmouseover="this.style.background='<?= $sidebar_item_hover_bg ?>'; this.style.color='<?= $sidebar_text_active ?>';" onmouseout="this.style.background='transparent'; this.style.color='<?= $sidebar_text ?>';">
                    <i class="far fa-user" style="font-size: 12px; opacity: 0.7;"></i> Profile
                </a>
                <a href="<?= function_exists('base_url') ? base_url('logout') : '../logout.php' ?>" class="logout-btn" style="display: flex; align-items: center; gap: 8px; padding: 8px 12px; color: #ef4444; text-decoration: none; font-size: 12.5px; transition: background 0.2s;" onmouseover="this.style.background='<?= $sidebar_item_hover_bg ?>';" onmouseout="this.style.background='transparent'">
                    <i class="fas fa-sign-out-alt" style="font-size: 12px;"></i> Log out
                </a>
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 32px; height: 32px; border-radius: 50%; background: <?= $is_light_sidebar ? 'rgba(0,0,0,0.06)' : '#27272a' ?>; display: flex; align-items: center; justify-content: center; color: <?= $sidebar_text_active ?>; font-weight: 600; font-size: 12px;">
                    <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
                </div>
                <div style="display: flex; flex-direction: column; text-align: left;">
                    <span style="font-size: 12.5px; font-weight: 600; color: <?= $sidebar_text_active ?>; line-height: 1.2;">
                        <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>
                    </span>
                    <span style="font-size: 10.5px; color: <?= $sidebar_text_muted ?>; line-height: 1.2; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        <?= htmlspecialchars($company['email'] ?? 'admin@example.com') ?>
                    </span>
                </div>
            </div>
            
            <a href="javascript:void(0)" onclick="toggleProfileDropdown(event)" style="color: <?= $sidebar_text_muted ?>; transition: color 0.2s; cursor: pointer;" onmouseover="this.style.color='<?= $sidebar_text_active ?>'" onmouseout="this.style.color='<?= $sidebar_text_muted ?>'" title="Menu">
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
                // Fetch global copyright
                $db_copy = Database::getInstance();
                $copy_row = $db_copy->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'copyright_text'");
                $copy_text = $copy_row['setting_value'] ?? '';
                echo htmlspecialchars($copy_text);
                ?>
            </div>
        </div>
    </div>
</aside>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('companySidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (sidebar && overlay) {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }
    }
</script>

<script>
    function toggleSubmenu(e, id) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const sub = document.getElementById(id);
        if (sub) {
            const isShown = sub.classList.contains('show') || sub.style.display === 'block';
            if (isShown) {
                sub.classList.remove('show');
                sub.style.display = 'none';
            } else {
                sub.classList.add('show');
                sub.style.display = 'block';
            }
            let link = (e && e.currentTarget) ? e.currentTarget : sub.previousElementSibling;
            if (link) {
                link.classList.toggle('open');
            }
        }
    }
</script>

<script>
function initSidebarSearch() {
    const searchInput = document.getElementById('sidebarSearchInput');
    if (!searchInput) return;

    // Cache default show states for all submenus
    const submenus = document.querySelectorAll('#companySidebar .nav-submenu');
    submenus.forEach(sub => {
        sub.setAttribute('data-default-show', sub.classList.contains('show') ? 'true' : 'false');
    });

    // 1. Focus input on Cmd+K or Ctrl+K
    window.addEventListener('keydown', (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            searchInput.focus();
        }
    });

    // Helper to show a submenu and all its descendants recursively
    const matchedNestedParents = new Set();
    const showSubmenuDescendants = (sub) => {
        matchedNestedParents.add(sub);
        sub.querySelectorAll('.nav-nested').forEach(nested => {
            nested.style.display = '';
            const childSub = nested.nextElementSibling;
            if (childSub && childSub.classList.contains('nav-submenu')) {
                showSubmenuDescendants(childSub);
            }
        });
    };

    // 2. Real-time filtering
    searchInput.addEventListener('input', (e) => {
        const query = e.target.value.toLowerCase().trim();
        const navLinks = document.querySelectorAll('#companySidebar .nav-link, #companySidebar .nav-nested');
        const sectionHeaders = document.querySelectorAll('#companySidebar .section-header-row');
        const revertBlocks = document.querySelectorAll('#companySidebar .sidebar-admin-revert');

        if (query === '') {
            // Restore default visibility
            navLinks.forEach(link => link.style.display = '');
            sectionHeaders.forEach(header => header.style.display = '');
            revertBlocks.forEach(block => block.style.display = '');
            submenus.forEach(sub => {
                if (sub.getAttribute('data-default-show') === 'true') {
                    sub.classList.add('show');
                    const toggler = sub.previousElementSibling;
                    if (toggler) toggler.classList.add('open');
                } else {
                    sub.classList.remove('show');
                    const toggler = sub.previousElementSibling;
                    if (toggler) toggler.classList.remove('open');
                }
            });
            return;
        }

        // Hide all section headers, submenus, and revert blocks initially during search
        sectionHeaders.forEach(header => header.style.display = 'none');
        revertBlocks.forEach(block => block.style.display = 'none');
        submenus.forEach(sub => sub.classList.remove('show'));
        matchedNestedParents.clear();

        // Check links
        navLinks.forEach(link => {
            const text = link.innerText.toLowerCase();
            const isMatch = text.includes(query);

            if (isMatch) {
                link.style.display = '';
                
                // 1. If it has a submenu next to it (it is a toggler), show all its descendants
                const nextSub = link.nextElementSibling;
                if (nextSub && nextSub.classList.contains('nav-submenu')) {
                    showSubmenuDescendants(nextSub);
                }

                // 2. Traverse up to show all parent submenus recursively
                let parentSub = link.closest('.nav-submenu');
                while (parentSub) {
                    matchedNestedParents.add(parentSub);
                    const ancestor = parentSub.parentElement;
                    parentSub = ancestor ? ancestor.closest('.nav-submenu') : null;
                }
            } else {
                link.style.display = 'none';
            }
        });

        // Show parent submenus of matched nested links, and also make the submenu toggler visible
        matchedNestedParents.forEach(sub => {
            sub.classList.add('show');
            sub.querySelectorAll('.nav-nested').forEach(nested => {
                const text = nested.innerText.toLowerCase();
                // Ensure matching child is visible
                if (text.includes(query)) {
                    nested.style.display = '';
                }
            });
            const toggler = sub.previousElementSibling;
            if (toggler) {
                toggler.style.display = '';
                toggler.classList.add('open');
            }
        });
    });
}

// Bulletproof DOM initialization
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSidebarSearch);
} else {
    initSidebarSearch();
}
</script>

<script>
    function toggleProfileDropdown(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const dropdown = document.getElementById('profileDropdown');
        if (dropdown) {
            const isHidden = dropdown.style.display === 'none' || dropdown.style.display === '';
            dropdown.style.display = isHidden ? 'block' : 'none';
        }
    }
    
    // Close profile dropdown on click outside
    document.addEventListener('click', () => {
        const dropdown = document.getElementById('profileDropdown');
        if (dropdown) {
            dropdown.style.display = 'none';
        }
    });
</script>



<?php
$curr_company_id = $_SESSION['company_id'] ?? (isset($_GET['super_admin_view_company_id']) ? (int)$_GET['super_admin_view_company_id'] : null);
$is_super_admin_in_admin_panel = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] && empty($curr_company_id) && empty($_SESSION['user_logged_in']);

if ($is_super_admin_in_admin_panel) {
    $_SESSION['subscription_expired'] = false;
    unset($_SESSION['subscription_expired_company_id']);
} elseif ($curr_company_id) {
    if (file_exists(ROOTPATH . 'includes/subscription_helper.php')) {
        require_once ROOTPATH . 'includes/subscription_helper.php';
    } elseif (file_exists(APPPATH . '../includes/subscription_helper.php')) {
        require_once APPPATH . '../includes/subscription_helper.php';
    } elseif (file_exists(__DIR__ . '/../../../../includes/subscription_helper.php')) {
        require_once __DIR__ . '/../../../../includes/subscription_helper.php';
    }

    $sub_banner_msg = "Subscription Expired. You have Read-Only access.";
    if (class_exists('SubscriptionHelper')) {
        $sub_valid = SubscriptionHelper::validateLimits($curr_company_id);
        $_SESSION['subscription_expired'] = ($sub_valid !== true);
        $_SESSION['subscription_expired_company_id'] = $curr_company_id;
        if (is_array($sub_valid)) {
            $sub_banner_msg = "Subscription Limit Exceeded (" . htmlspecialchars(implode(", ", $sub_valid)) . "). Read-Only mode.";
        }
    }
} else {
    $_SESSION['subscription_expired'] = false;
}
?>
<?php if (isset($_SESSION['subscription_expired']) && $_SESSION['subscription_expired']): ?>
    <div id="expiry-banner"
        style="position: fixed; top: 0; left: 0; right: 0; height: 50px; background: #ef4444; color: white; display: flex; align-items: center; justify-content: center; z-index: 10000; font-weight: 600; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
        <span>
            <i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i>
            <?= $sub_banner_msg ?? 'Subscription Expired. You have Read-Only access.' ?>
            <a href="<?= cb_url('settings/subscription.php') ?>"
                style="color: white; text-decoration: underline; margin-left: 10px; background: rgba(0,0,0,0.2); padding: 4px 12px; border-radius: 4px;">Renew / Upgrade Now</a>
        </span>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.body.style.marginTop = '50px';
            document.body.style.transition = 'margin-top 0.3s ease';

            const sidebar = document.querySelector('.sidebar');
            if (sidebar) {
                sidebar.style.top = '50px';
                sidebar.style.height = 'calc(100vh - 50px)';
            }

            const header = document.querySelector('header');
            if (header && window.getComputedStyle(header).position === 'fixed') {
                header.style.top = '50px';
            }
        });
    </script>
<?php endif; ?>

<?php
// Retrieve global Support settings and display premium floating support icon
try {
    $db_tg = Database::getInstance();
    $tg_status_row = $db_tg->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'telegram_status'");
    $tg_status = $tg_status_row ? trim($tg_status_row['setting_value']) : 'off';
    $tg_username_row = $db_tg->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'telegram_username'");
    $telegram_username = $tg_username_row ? trim($tg_username_row['setting_value']) : '';

    $wa_status_row = $db_tg->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'whatsapp_status'");
    $wa_status = $wa_status_row ? trim($wa_status_row['setting_value']) : 'off';
    $wa_num_row = $db_tg->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'whatsapp_number'");
    $whatsapp_number = $wa_num_row ? trim($wa_num_row['setting_value']) : '';
    $wa_msg_row = $db_tg->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'whatsapp_message'");
    $whatsapp_message = $wa_msg_row ? trim($wa_msg_row['setting_value']) : '';

    $tawk_status_row = $db_tg->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'tawkto_status'");
    $tawk_status = $tawk_status_row ? trim($tawk_status_row['setting_value']) : 'off';
    $tawk_code_row = $db_tg->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'tawkto_embed_code'");
    $tawk_embed_code = $tawk_code_row ? trim($tawk_code_row['setting_value']) : '';
} catch (Exception $e) {
    $tg_status = 'off';
    $telegram_username = '';
    $wa_status = 'off';
    $whatsapp_number = '';
    $whatsapp_message = '';
    $tawk_status = 'off';
    $tawk_embed_code = '';
}

$wa_url = "https://wa.me/" . preg_replace('/[^0-9]/', '', $whatsapp_number);
if (!empty($whatsapp_message)) {
    $wa_url .= "?text=" . urlencode($whatsapp_message);
}

if (true):
?>
<!-- Floating Support Buttons Container -->
<div class="floating-support-container">

    <?php if ($wa_status === 'on' && !empty($whatsapp_number)): ?>
    <!-- Floating WhatsApp Support Button -->
    <a href="<?= $wa_url ?>" target="_blank" class="floating-btn whatsapp" title="Contact Support via WhatsApp">
        <div class="pulse-effect wa-bg"></div>
        <i class="fab fa-whatsapp"></i>
        <span class="support-tooltip">WhatsApp Support</span>
    </a>
    <?php endif; ?>

    <?php if ($tg_status === 'on' && !empty($telegram_username)): ?>
    <!-- Floating Telegram Support Button -->
    <a href="https://t.me/<?= htmlspecialchars($telegram_username) ?>" target="_blank" class="floating-btn telegram" title="Contact Support via Telegram">
        <div class="pulse-effect tg-bg"></div>
        <i class="fab fa-telegram-plane"></i>
        <span class="support-tooltip">Telegram Support</span>
    </a>
    <?php endif; ?>
</div>

<style>
.floating-support-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    display: flex;
    flex-direction: column;
    gap: 15px;
    z-index: 99999;
}

.floating-btn {
    position: relative;
    width: 60px;
    height: 60px;
    color: white !important;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3), 0 0 0 1px rgba(255,255,255,0.1);
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.floating-btn.telegram {
    background: #0088cc;
}
.floating-btn.telegram:hover {
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 8px 25px rgba(0, 136, 204, 0.6), 0 0 0 2px rgba(255,255,255,0.2);
}

.floating-btn.whatsapp {
    background: #25d366;
}
.floating-btn.whatsapp:hover {
    transform: scale(1.1) rotate(-5deg);
    box-shadow: 0 8px 25px rgba(37, 211, 102, 0.6), 0 0 0 2px rgba(255,255,255,0.2);
}

.floating-btn.local-chat {
    background: #3b82f6;
}
.floating-btn.local-chat:hover {
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 8px 25px rgba(59, 130, 246, 0.6), 0 0 0 2px rgba(255,255,255,0.2);
}

.floating-btn i {
    color: white !important;
    line-height: 1;
}

/* Pulsing effect */
.pulse-effect {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    z-index: -1;
    animation: btn-pulse 2s infinite;
    opacity: 0.4;
}
.pulse-effect.tg-bg {
    background: #0088cc;
}
.pulse-effect.wa-bg {
    background: #25d366;
}
.pulse-effect.lc-bg {
    background: #3b82f6;
}

@keyframes btn-pulse {
    0% {
        transform: scale(1);
        opacity: 0.4;
    }
    50% {
        opacity: 0.2;
    }
    100% {
        transform: scale(1.4);
        opacity: 0;
    }
}

/* Premium Tooltip */
.support-tooltip {
    position: absolute;
    right: 75px;
    background: rgba(15, 23, 42, 0.9);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.1);
    color: white;
    padding: 8px 14px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    transform: translateX(15px);
    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.5);
}

.floating-btn:hover .support-tooltip {
    opacity: 1;
    visibility: visible;
    transform: translateX(0);
}

/* Responsive adjustment for small screens */
@media (max-width: 768px) {
    .floating-support-container {
        bottom: 20px;
        right: 20px;
        gap: 10px;
    }
    .floating-btn {
        width: 50px;
        height: 50px;
        font-size: 24px;
    }
    .support-tooltip {
        display: none;
    }
}
</style>
<?php endif; ?>

<?php
// Background Router Online Detector:
// If the selected router is marked as offline in the session cache,
// this script polls the check_router API in the background.
// Once it is back online, it clears the cache and refreshes the page.
if (!empty($sb_router_id)) {
    $sb_router_ip = $sidebar_db->fetchOne("SELECT ip_address FROM routers WHERE id = ?", [$sb_router_id])['ip_address'] ?? '';
    if ($sb_router_ip && isset($_SESSION['router_offline_' . md5($sb_router_ip)]) && time() < $_SESSION['router_offline_' . md5($sb_router_ip)]) {
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const checkUrl = '<?= $rel_base ?>api/check_router.php?id=<?= $sb_router_id ?>';
            let checkAttempts = 0;
            
            function pollRouterStatus() {
                // Limit background checks to prevent infinite spamming if user leaves tab open indefinitely
                if (checkAttempts++ > 150) return; 
                
                fetch(checkUrl)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success && data.is_online) {
                            // Router is back online, reload page to load live data
                            window.location.reload();
                        } else {
                            setTimeout(pollRouterStatus, 8000);
                        }
                    })
                    .catch(() => {
                        setTimeout(pollRouterStatus, 8000);
                    });
            }
            
            // Start polling after 5 seconds
            setTimeout(pollRouterStatus, 5000);
        });
        </script>
        <?php
    }
}
?>

<!-- Sidebar active menu auto-expand and scroll logic -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Clear panel language preference to default back to English
        localStorage.removeItem('panel_language');

        // Auto expand submenus and scroll active item into view
        const activeItem = document.querySelector('.sidebar .active');
        if (activeItem) {
            let parent = activeItem.parentElement;
            while (parent && !parent.classList.contains('sidebar')) {
                if (parent.classList.contains('nav-submenu')) {
                    parent.classList.add('show');
                    let toggleLink = parent.previousElementSibling;
                    if (toggleLink && (toggleLink.classList.contains('nav-link') || toggleLink.classList.contains('nav-nested'))) {
                        toggleLink.classList.add('active', 'open');
                    }
                }
                parent = parent.parentElement;
            }
            const sidebarContent = document.querySelector('.sidebar-content');
            if (sidebarContent) {
                setTimeout(() => {
                    activeItem.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 150);
            }
        }

        // Instant Navigation Switch for Sidebar Links & Subscription Guard
        const isSubExpired = <?= (isset($_SESSION['subscription_expired']) && $_SESSION['subscription_expired']) ? 'true' : 'false' ?>;
        
        document.querySelectorAll('.sidebar a[href]').forEach(function(link) {
            const url = link.getAttribute('href');
            if (url && !url.startsWith('javascript:') && !url.startsWith('#')) {
                link.addEventListener('click', function(e) {
                    if (isSubExpired) {
                        const isAllowed = url.includes('subscription') || url.includes('logout') || url.includes('profile') || url.includes('revert_to_admin');
                        if (!isAllowed) {
                            e.preventDefault();
                            e.stopPropagation();
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Subscription Expired',
                                    text: 'Access to this feature is restricted due to expired subscription. Please renew your plan to continue.',
                                    confirmButtonText: 'Renew Now',
                                    confirmButtonColor: '#ef4444',
                                    showCancelButton: true,
                                    cancelButtonText: 'Close'
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        window.location.href = '<?= cb_url('settings/subscription.php') ?>';
                                    }
                                });
                            } else {
                                alert('Subscription Expired! Access to this feature is restricted. Please renew your plan to continue.');
                                window.location.href = '<?= cb_url('settings/subscription.php') ?>';
                            }
                            return false;
                        }
                    }

                    if (!e.ctrlKey && !e.metaKey && !e.shiftKey) {
                        e.preventDefault();
                        window.location.replace(url);
                    }
                });
            }
        });

        // Restore sidebar mini/collapsed state from localStorage
        if (localStorage.getItem('company_sidebar_collapsed') === 'true') {
            document.body.classList.add('sidebar-mini');
            const icon = document.getElementById('sidebarCollapseIcon');
            if (icon) {
                icon.className = 'fas fa-angles-right';
            }
        }
    });

    function toggleCompanyMiniSidebar() {
        const body = document.body;
        const isCollapsed = body.classList.toggle('sidebar-mini');
        localStorage.setItem('company_sidebar_collapsed', isCollapsed ? 'true' : 'false');
        
        const icon = document.getElementById('sidebarCollapseIcon');
        if (icon) {
            if (isCollapsed) {
                icon.className = 'fas fa-angles-right';
            } else {
                icon.className = 'fas fa-angles-left';
            }
        }
    }
</script>

<?php if ($tawk_status === 'on' && !empty($tawk_embed_code)): ?>
    <?= $tawk_embed_code ?>
<?php endif; ?>