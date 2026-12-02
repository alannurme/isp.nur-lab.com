<?php
$is_super_admin_viewing = $is_super_admin_viewing ?? false;
$company_id = $company_id ?? 1;
$company = $company ?? [];
$site_name = $site_name ?? 'NUR LAB ISP';
$settings = $settings ?? [];
$router_id = $router_id ?? null;
$router_data = $router_data ?? null;
$router_connected = $router_connected ?? false;
$cpu_load = $cpu_load ?? "0%";
$free_memory = $free_memory ?? "0 MiB";
$free_hdd = $free_hdd ?? "0 MiB";
$uptime = $uptime ?? "---";
$board_name = $board_name ?? "---";
$model = $model ?? "---";
$version = $version ?? "---";
$datetime = $datetime ?? date('Y-m-d H:i:s');
$active_hotspot = $active_hotspot ?? 0;
$active_pppoe = $active_pppoe ?? 0;
$total_hotspot = $total_hotspot ?? 0;
$total_pppoe = $total_pppoe ?? 0;
$total_today = $total_today ?? 0;
$total_month = $total_month ?? 0;
$total_year = $total_year ?? 0;
$reseller_today = $reseller_today ?? 0;
$reseller_month = $reseller_month ?? 0;
$reseller_year = $reseller_year ?? 0;
$admin_direct_today = $admin_direct_today ?? 0;
$admin_direct_month = $admin_direct_month ?? 0;
$admin_direct_year = $admin_direct_year ?? 0;
$gateway_today = $gateway_today ?? 0;
$gateway_month = $gateway_month ?? 0;
$gateway_year = $gateway_year ?? 0;
$unpaid_today = $unpaid_today ?? 0;
$unpaid_month = $unpaid_month ?? 0;
$unpaid_year = $unpaid_year ?? 0;
$custom_today = $custom_today ?? 0;
$custom_month = $custom_month ?? 0;
$custom_year = $custom_year ?? 0;
$expense_today = $expense_today ?? 0;
$expense_month = $expense_month ?? 0;
$expense_year = $expense_year ?? 0;
$profit_today = $profit_today ?? 0;
$profit_month = $profit_month ?? 0;
$profit_year = $profit_year ?? 0;
$reseller_due_today = $reseller_due_today ?? 0;
$reseller_due_month = $reseller_due_month ?? 0;
$active_sub = $active_sub ?? null;
$count_pppoe = $count_pppoe ?? 0;
$count_hotspot = $count_hotspot ?? 0;
$count_resellers = $count_resellers ?? 0;
$count_total = $count_total ?? 0;
$expiring_soon = $expiring_soon ?? [];
$recent_recharges = $recent_recharges ?? [];
$popups = $popups ?? [];
$is_custom_role = $is_custom_role ?? false;
$staff_info = $staff_info ?? null;
$self_attendance = $self_attendance ?? null;
$is_light_mode = $is_light_mode ?? false;
$chart_grid_color = $chart_grid_color ?? 'rgba(255, 255, 255, 0.05)';
$chart_label_color = $chart_label_color ?? '#94a3b8';

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}
$db = class_exists('Database') ? Database::getInstance() : null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? $site_name ?? 'NUR LAB ISP') ?> | Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"></noscript>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) { include ROOTPATH . 'includes/favicon.php'; } ?>
    <?php if (file_exists(ROOTPATH . 'includes/pwa_tags.php')) { include ROOTPATH . 'includes/pwa_tags.php'; } ?>
    <style>
        .info-box {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 15px 45px -15px rgba(0, 0, 0, 0.6);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .info-box:hover {
            background: var(--card-bg);
            border-color: var(--primary);
            box-shadow: 0 25px 60px -20px rgba(0, 0, 0, 0.7);
            transform: translateY(-8px);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
            color: var(--text-main);
        }

        .info-label {
            color: var(--text-muted);
        }

        .income-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 12px;
            color: var(--primary);
            border-bottom: 1px solid var(--glass-border);
            padding-bottom: 8px;
        }

        /* Standard Dark Background (Matching Router Page) */
        body {
            background-color: var(--bg-dark) !important;
            position: relative;
            overflow-x: hidden;
        }

        /* Removed extra glow effects to match the clean router page look */
        body::before, body::after {
            display: none !important;
        }

        /* Active User Cards Styles */
        .active-user-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .active-card {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 15px 40px -10px rgba(0, 0, 0, 0.6);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .active-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 60px -20px rgba(0, 0, 0, 0.8);
            border-color: var(--primary);
        }

        .active-card-header {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid var(--glass-border);
        }

        .active-card-header i {
            font-size: 18px;
            color: var(--text-main);
        }

        .active-card-header span {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-main);
        }

        .active-card-body {
            padding: 20px;
            flex-grow: 1;
        }

        .active-inner-box {
            background: #22a1d2;
            /* Matches the blue in the screenshot */
            border-radius: 8px;
            padding: 25px 20px;
            display: flex;
            flex-direction: column;
            gap: 5px;
            box-shadow: 0 4px 15px rgba(34, 161, 210, 0.2);
        }

        .active-count-wrapper {
            display: flex;
            align-items: baseline;
            gap: 10px;
        }

        .active-count {
            font-size: 42px;
            font-weight: 800;
            color: white;
            line-height: 1;
        }

        .active-unit {
            font-size: 18px;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.9);
        }

        .active-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
            color: white;
            margin-top: 5px;
        }

        .active-label i {
            font-size: 14px;
        }

        /* Dashboard Split Layout */
        .dashboard-split-layout {
            display: flex;
            gap: 24px;
            margin-bottom: 30px;
            align-items: stretch;
        }

        .active-user-stack {
            width: 350px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .traffic-usage-section {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 28px;
            box-shadow: 0 20px 50px -15px rgba(0, 0, 0, 0.6);
            display: flex;
            flex-direction: column;
            flex-grow: 1;
            min-width: 0;
            min-height: 0;
            transition: all 0.4s ease;
        }

        .traffic-usage-section:hover {
            box-shadow: 0 35px 70px -25px rgba(0, 0, 0, 0.8);
            border-color: var(--primary);
        }

        .traffic-usage-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--glass-border);
        }

        .traffic-usage-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }

        .traffic-stat-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        }

        .traffic-stat-card:hover {
            transform: translateY(-5px) scale(1.02);
            border-color: var(--primary);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
        }

        .traffic-stat-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .traffic-stat-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--text-main);
            line-height: 1;
        }

        .traffic-stat-unit {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            margin-left: 6px;
            text-transform: uppercase;
        }

        /* Removed hardcoded 2 columns in favor of auto-fit */

        .live-traffic-section {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .live-traffic-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 15px;
            flex-wrap: wrap; /* Added for mobile wrapping */
        }

        @media (max-width: 1450px) {
            .dashboard-split-layout {
                flex-direction: column;
            }
            .active-user-stack {
                width: 100%;
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .traffic-usage-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            .traffic-usage-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Quick Actions Styling */
        .quick-actions-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .action-btn {
            background: var(--card-bg);
            border: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 12px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .action-btn:hover {
            background: var(--card-bg);
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -10px rgba(0, 0, 0, 0.1);
        }

        .action-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .action-info .title {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-main);
        }

        .action-info .subtitle {
            display: block;
            font-size: 10px;
            color: var(--text-muted);
            margin-top: 1px;
        }

        /* Mobile Responsive Enhancements */
        @media (max-width: 768px) {
            .main-content {
                padding: 20px 15px !important;
            }

            .quick-actions-bar {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .action-btn {
                padding: 15px;
                gap: 10px;
            }

            .action-icon {
                width: 32px;
                height: 32px;
                font-size: 14px;
            }

            .action-info .title {
                font-size: 12px;
            }

            .active-user-stack {
                width: 100% !important;
            }

            .traffic-usage-grid {
                grid-template-columns: 1fr !important;
            }

            .traffic-stat-value {
                font-size: 24px;
            }

            .expiring-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .expiring-item div:last-child {
                text-align: left !important;
                width: 100%;
                border-top: 1px solid rgba(255,255,255,0.05);
                padding-top: 8px;
            }

            header h2 {
                font-size: 20px !important;
            }
            
            .dashboard-split-layout {
                gap: 15px;
            }

            .live-traffic-header {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 10px !important;
            }

            #interfaceSelector {
                width: 100% !important;
            }

            .traffic-stats-labels {
                width: 100% !important;
                justify-content: flex-start !important;
                margin-top: 5px;
            }
        }

        /* Desktop First Grids (Overridden by media queries below) */
        .income-stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 16px;
        }

        .income-detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .bottom-split-layout {
            display: grid;
            grid-template-columns: 1fr 1fr 350px;
            gap: 24px;
            margin-bottom: 40px;
            margin-top: 10px;
        }

        .analytics-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }

        .analytics-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 24px;
            backdrop-filter: blur(20px);
            box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.3);
        }

        .analytics-card h3 {
            font-size: 16px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .package-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .package-item:hover {
            background: rgba(99, 102, 241, 0.05);
            transform: scale(1.02);
        }

        .activity-log {
            margin-top: 10px;
        }

        .activity-item {
            padding: 12px;
            border-left: 3px solid #6366f1;
            background: rgba(255, 255, 255, 0.02);
            margin-bottom: 10px;
            border-radius: 0 10px 10px 0;
            font-size: 12px;
        }

        .activity-item .time {
            font-size: 10px;
            color: #94a3b8;
            margin-bottom: 4px;
            display: block;
        }

        .activity-item .msg {
            color: #e2e8f0;
            line-height: 1.4;
        }

        /* --- MEDIA QUERIES --- */
        @media (max-width: 1200px) {
            .dashboard-split-layout { flex-direction: column !important; }
            .active-user-stack { width: 100% !important; flex-direction: row !important; flex-wrap: wrap !important; gap: 15px !important; }
            .active-card { flex: 1 1 300px !important; }
            .bottom-split-layout { grid-template-columns: 1fr !important; }
            .analytics-grid { grid-template-columns: 1fr !important; }
            .traffic-usage-grid { grid-template-columns: repeat(2, 1fr) !important; }
        }

        @media (max-width: 768px) {
            .analytics-card {
                padding: 15px !important;
                border-radius: 12px !important;
            }
            .analytics-card canvas {
                width: 100% !important;
            }
        }

        @media (max-width: 768px) {
            .main-content { padding: 20px 15px !important; }
            .quick-actions-bar { 
                grid-template-columns: repeat(2, 1fr) !important; 
                gap: 12px !important; 
                margin-bottom: 25px !important;
            }
            .active-user-stack { flex-direction: column !important; gap: 15px !important; }
            .active-card { width: 100% !important; flex: none !important; }
            
            .income-stats-grid { grid-template-columns: 1fr !important; }
            .income-detail-grid { grid-template-columns: 1fr !important; }
            .bottom-split-layout { grid-template-columns: 1fr !important; }
            .analytics-grid { grid-template-columns: 1fr !important; }
            
            .live-traffic-header { flex-direction: column !important; align-items: flex-start !important; gap: 10px !important; }
            #interfaceSelector { width: 100% !important; }
            
            .expiring-item {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 10px !important;
            }
            .table-responsive {
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch !important;
                width: 100% !important;
            }
            .table-responsive table {
                min-width: 600px !important;
            }
        }

        @media (max-width: 480px) {
            .quick-actions-bar { grid-template-columns: repeat(2, 1fr) !important; gap: 10px !important; }
            header h2 { font-size: 18px !important; }
            .traffic-usage-header { flex-direction: column !important; align-items: flex-start !important; gap: 15px !important; }
            
            .action-info .title { font-size: 12px !important; }
            .action-info .subtitle { font-size: 9px !important; }
            .action-icon { width: 32px !important; height: 32px !important; font-size: 14px !important; }
            
            .traffic-filter-wrap {
                width: 100% !important;
            }
            .traffic-filter-date {
                flex: 1 1 calc(50% - 5px) !important;
                width: calc(50% - 5px) !important;
            }
            .traffic-filter-btn {
                width: 100% !important;
            }
        }

        /* Traffic filter wrapper rules */
        .traffic-filter-wrap {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .traffic-filter-date {
            padding: 6px 12px;
            background: var(--bg-dark);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 8px;
            color: var(--text-main);
            font-size: 13px;
            outline: none;
            transition: all 0.2s;
        }
        .traffic-filter-btn {
            padding: 8px 16px;
            background: #6366f1;
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Fix for Select dropdowns in Dark Mode */
        select, select option {
            background-color: var(--card-bg) !important;
            color: var(--text-main) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
        }

        select:focus {
            outline: none;
            border-color: var(--primary);
        }

        /* Expiring Soon Styling */
        .expiring-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .expiring-item {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--glass-border);
            border-radius: 10px;
            padding: 12px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .expiring-user {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .expiring-badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        body {
            background-color: var(--bg-dark) !important;
        }
        .info-box, .active-card, .traffic-usage-section, .analytics-card, .expiring-item {
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04) !important;
        }
        .info-box:hover, .active-card:hover, .traffic-usage-section:hover {
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.08) !important;
        }
        .traffic-stat-card {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.06) !important;
        }
        .analytics-card h3 {
            color: var(--text-main) !important;
        }
        .package-item {
            background: rgba(0, 0, 0, 0.02) !important;
            border: 1px solid rgba(0, 0, 0, 0.05) !important;
            color: var(--text-main) !important;
        }
        .activity-item {
            background: rgba(0, 0, 0, 0.02) !important;
        }
        .activity-item .msg {
            color: var(--text-main) !important;
        }
        .activity-item .time {
            color: var(--text-muted) !important;
        }
        .expiring-item {
            background: rgba(0, 0, 0, 0.02) !important;
        }
        .expiring-item div:last-child {
            border-top: 1px solid rgba(0, 0, 0, 0.06) !important;
        }
        select, select option {
            border: 1px solid rgba(0, 0, 0, 0.12) !important;
        }
        
        /* Fix for hardcoded inline white colors in light mode */
        .expiring-user div div[style*="color: white"],
        .expiring-user div div[style*="color:white"],
        .expiring-user div div[style*="color: #fff"],
        .expiring-user div div[style*="color:#fff"] {
            color: var(--text-main) !important;
        }
        .info-box div div[style*="color: white"],
        .info-box div div[style*="color:white"],
        .info-box span[style*="color: white"],
        .info-box span[style*="color:white"],
        .info-box h4[style*="color: white"],
        .info-box h4[style*="color:white"] {
            color: var(--text-main) !important;
        }
        .info-box div[style*="justify-content: space-between;"] > span:last-child {
            color: var(--text-main) !important;
        }
        .income-stats-grid .info-box div[style*="color: white"],
        .income-stats-grid .info-box div[style*="color:white"],
        .income-stats-grid .info-box div[style*="color: #fff"],
        .income-stats-grid .info-box div[style*="color:#fff"] {
            color: var(--text-main) !important;
        }
        .info-box div[style*="color: #10b981"] b,
        .info-box div[style*="color:#10b981"] b {
            color: #10b981 !important;
        }
        .info-box div[style*="color: #ef4444"] b,
        .info-box div[style*="color:#ef4444"] b {
            color: #ef4444 !important;
        }
        
        .package-item div div[style*="color: #fff"],
        .package-item div div[style*="color:#fff"] {
            color: var(--text-main) !important;
        }
        .stats-grid table thead tr {
            background: rgba(0, 0, 0, 0.02) !important;
        }
        .stats-grid table th, .stats-grid table td {
            border-bottom: 1px solid rgba(0, 0, 0, 0.05) !important;
            color: var(--text-main) !important;
        }
        .stats-grid tbody tr:hover {
            background: rgba(0, 0, 0, 0.01) !important;
        }

        /* Dynamic overrides for inline transparent white backgrounds and borders in light mode */
        div[style*="border: 1px solid rgba(255, 255, 255"],
        div[style*="border:1px solid rgba(255,255,255"],
        div[style*="border: 1px solid rgba(255,255,255"],
        div[style*="border:1px solid rgba(255, 255, 255"],
        div[style*="border: 2px solid rgba(255, 255, 255"],
        div[style*="border:2px solid rgba(255,255,255"],
        div[style*="border: 2px solid rgba(255,255,255"],
        div[style*="border:2px solid rgba(255, 255, 255"],
        div[style*="border: 1px solid rgba(255,255,255,0.08)"],
        div[style*="border: 1px solid rgba(255,255,255,0.05)"],
        div[style*="border-top: 1px solid rgba(255,255,255"],
        div[style*="border-top: 1px dashed rgba(255,255,255"],
        div[style*="border-bottom: 1px solid rgba(255,255,255"] {
            border-color: rgba(15, 23, 42, 0.08) !important;
        }

        div[style*="background: rgba(255, 255, 255, 0.01)"],
        div[style*="background:rgba(255,255,255,0.01)"],
        div[style*="background: rgba(255, 255, 255, 0.02)"],
        div[style*="background:rgba(255,255,255,0.02)"],
        div[style*="background: rgba(255, 255, 255, 0.03)"],
        div[style*="background:rgba(255,255,255,0.03)"],
        div[style*="background: rgba(255, 255, 255, 0.05)"],
        div[style*="background:rgba(255,255,255,0.05)"],
        div[style*="background: linear-gradient(135deg, rgba(255, 255, 255"] {
            background: rgba(15, 23, 42, 0.02) !important;
        }

        /* Target active and top packages container items border */
        .package-item {
            border-bottom-color: rgba(15, 23, 42, 0.08) !important;
        }

        /* Fix text elements with hardcoded inline white colors in light mode */
        td[style*="color: #fff"],
        td[style*="color:#fff"],
        td[style*="color: white"],
        div[style*="color: #fff"],
        div[style*="color:#fff"],
        div[style*="color: white"],
        span[style*="color: #fff"],
        span[style*="color:#fff"],
        span[style*="color: white"],
        b[style*="color: #fff"],
        b[style*="color: white"] {
            color: var(--text-main) !important;
        }
        <?php endif; ?>

        /* MikroTik Chassis Styling inside Extra Border Box */
        .mikrotik-chassis {
            background: #f8fafc;
            border-radius: 14px;
            border: 1px solid rgba(99, 102, 241, 0.25);
            box-shadow: inset 0 2px 4px rgba(255,255,255,0.9);
            padding: 12px 16px !important;
            display: flex;
            align-items: center;
            min-width: 960px;
            min-height: 150px !important;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
            position: relative;
        }
        .chassis-bracket {
            width: 22px;
            height: 100%;
            min-height: 130px !important;
            background: linear-gradient(135deg, #cbd5e1, #94a3b8);
            border-radius: 4px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            box-sizing: border-box;
        }
        .chassis-screw {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, #e2e8f0, #475569);
            border: 1px solid #334155;
            box-shadow: inset 0 1px 2px rgba(0,0,0,0.4);
        }
        .chassis-inner {
            flex: 1;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            box-shadow: inset 0 2px 6px rgba(0,0,0,0.06);
            margin: 0 8px;
            padding: 18px 22px !important;
            display: flex;
            justify-content: space-between;
            align-items: center;
            min-height: 120px !important;
        }
        .chassis-ports-section {
            display: flex;
            align-items: center;
            gap: 18px;
        }
        .port-group {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .port-group-row {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .group-title {
            font-size: 10px;
            font-weight: 800;
            color: #64748b;
            letter-spacing: 1.5px;
            margin-top: 8px;
        }
        .m-port-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        .m-port-wrap:hover {
            transform: translateY(-2px);
        }
        .m-port-wrap.selected-port .m-port-jack {
            border: 2px solid #38bdf8 !important;
            box-shadow: 0 0 12px #38bdf8, inset 0 2px 4px rgba(0,0,0,0.8) !important;
        }
        .m-port-wrap.selected-port .m-port-label {
            color: #38bdf8 !important;
            font-weight: 900 !important;
        }
        .m-led {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            margin-bottom: 5px;
        }
        .led-on {
            background: #10b981;
            box-shadow: 0 0 6px #10b981, 0 0 2px #34d399;
        }
        .led-off {
            background: #cbd5e1;
        }
        .m-port-jack {
            width: 32px;
            height: 28px;
            background: #1e293b;
            border-radius: 4px;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.8), 0 1px 0 rgba(255,255,255,0.8);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sfp-jack {
            width: 44px;
            height: 28px;
        }
        .sfp-inner {
            width: 32px;
            height: 14px;
            border-radius: 2px;
            background: #0f172a;
            border: 1px solid #334155;
        }
        .eth-clip {
            width: 16px;
            height: 12px;
            background: #0f172a;
            border-radius: 2px 2px 0 0;
            border-top: 1px solid #334155;
        }
        .active-jack {
            border: 2px solid #0284c7;
            box-shadow: 0 0 8px rgba(2, 132, 199, 0.6), inset 0 2px 4px rgba(0,0,0,0.8);
        }
        .m-port-label {
            font-size: 10px;
            font-weight: 700;
            color: #64748b;
            margin-top: 5px;
        }
        .active-lbl {
            color: #0284c7;
            font-weight: 800;
        }
        .chassis-right-panel {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .sys-leds {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 9px;
            font-weight: 700;
            color: #64748b;
        }
        .sys-led-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .led-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }
        .live-screen-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .live-screen {
            width: 205px !important;
            height: 105px !important;
            background: #020617;
            border: 2px solid #1e293b;
            border-radius: 8px;
            box-shadow: inset 0 2px 8px rgba(0,0,0,0.9), 0 0 15px rgba(56, 189, 248, 0.15);
            padding: 8px 12px !important;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
            color: #38bdf8;
            font-family: 'SF Mono', 'Courier New', monospace;
        }
        .screen-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10px !important;
        }
        .stx { color: #38bdf8; font-weight: 800; text-shadow: 0 0 5px rgba(56, 189, 248, 0.5); }
        .srx { color: #34d399; font-weight: 800; text-shadow: 0 0 5px rgba(52, 211, 153, 0.5); }
        .screen-iface { color: #38bdf8; font-size: 10px !important; font-weight: 800; }
        .screen-chart-placeholder {
            height: 48px !important;
            position: relative;
            background: rgba(15, 23, 42, 0.9);
            border-radius: 4px;
            overflow: hidden;
            margin: 4px 0;
            border: 1px solid rgba(56, 189, 248, 0.2);
            background-image: linear-gradient(rgba(56, 189, 248, 0.05) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(56, 189, 248, 0.05) 1px, transparent 1px);
            background-size: 8px 8px;
        }
        .screen-line {
            position: absolute;
            width: 100%;
            height: 2px;
            border-radius: 1px;
        }
        .line-tx { top: 12px; background: #38bdf8; box-shadow: 0 0 6px #38bdf8; }
        .line-rx { top: 26px; background: #34d399; box-shadow: 0 0 6px #34d399; }
        .screen-footer {
            font-size: 10px !important;
            text-align: center;
            color: #38bdf8;
            white-space: nowrap;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-shadow: 0 0 4px rgba(56, 189, 248, 0.4);
        }
        .screen-caption {
            font-size: 9px;
            font-weight: 800;
            color: #64748b;
            margin-top: 4px;
            letter-spacing: 1.2px;
        }
        .brand-block {
            text-align: right;
            color: #0f172a;
            margin-left: 10px;
        }
        .brand-title {
            font-size: 17px;
            font-weight: 900;
            letter-spacing: -0.5px;
            line-height: 1;
            color: #0f172a;
        }
        .brand-sub {
            font-size: 7px;
            font-weight: 800;
            color: #64748b;
            letter-spacing: 1px;
            margin-top: 3px;
            max-width: 120px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .brand-model {
            font-size: 10px;
            font-weight: 900;
            color: #0f172a;
            margin-top: 2px;
            max-width: 120px;
            text-overflow: ellipsis;
        }
        .chassis-router-select {
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 6px !important;
            padding: 4px 8px !important;
            font-size: 11px !important;
            font-weight: 800 !important;
            color: #0f172a !important;
            outline: none !important;
            cursor: pointer !important;
            max-width: 140px !important;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1) !important;
        }
        .chassis-router-select option {
            background: #ffffff !important;
            color: #0f172a !important;
            font-weight: 700 !important;
        }

        <?php if ($is_super_admin_viewing): ?>
        /* Hide sidebar and stretch content for super admin iframe view */
        .sidebar {
            display: none !important;
        }
        .main-content {
            margin-left: 0 !important;
            width: 100% !important;
            padding: 15px !important;
        }
        /* Hide header, quick actions, and announcement bar in iframe view */
        .main-content > header,
        .quick-actions-bar,
        .announcement-marquee-wrapper {
            display: none !important;
        }
        <?php endif; ?>
    </style>
</head>

<body>
    <?php
    // Fetch active popups for company panel
    $popups = $db->fetchAll("SELECT * FROM system_popups WHERE target_company = 1 AND status = 'active' ORDER BY id DESC");
    if (!empty($popups)):
        shuffle($popups);
    ?>
        <!-- The Notification Container on the right -->
        <div class="popup-notifications-container">
            <?php foreach ($popups as $index => $p): 
                $toast_id = "popupToast_" . $p['id'];
                $escaped_title = htmlspecialchars($p['title']);
                $escaped_image = htmlspecialchars($p['image_path']);
                $escaped_link = htmlspecialchars($p['link_url'] ?? '');
                $display_style = ($index === 0) ? '' : 'style="display: none;"';
            ?>
                <div id="<?= $toast_id ?>" class="popup-notification-toast" <?= $display_style ?> onclick="openDashboardPopupFromToast('<?= addslashes($escaped_image) ?>', '<?= addslashes($escaped_link) ?>', '<?= $toast_id ?>')">
                    <div class="popup-toast-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="popup-toast-body">
                        <div class="popup-toast-title">Important Notice</div>
                        <div class="popup-toast-desc"><?= $escaped_title ?></div>
                    </div>
                    <button class="popup-toast-close" onclick="closePopupToast(event, '<?= $toast_id ?>')">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- The Modal (Hidden by default) -->
        <div id="dashboardPopupModal" class="dashboard-popup-overlay" style="display: none;">
            <div class="dashboard-popup-content">
                <button class="dashboard-popup-close" onclick="closeDashboardPopup()">&times;</button>
                <a id="modalPopupLink" href="" target="_blank">
                    <img id="modalPopupImg" src="" alt="Popup Notice" class="dashboard-popup-img">
                </a>
            </div>
        </div>
        <style>
            /* Notification Container */
            .popup-notifications-container {
                position: fixed;
                bottom: 80px;
                right: 25px;
                display: flex;
                flex-direction: column;
                gap: 12px;
                z-index: 99990;
                max-width: 320px;
                width: 100%;
            }
            /* Notification Toast Styling */
            .popup-notification-toast {
                background: #1e293b;
                border: 1px solid rgba(245, 158, 11, 0.3);
                border-radius: 12px;
                padding: 16px 20px;
                display: flex;
                align-items: center;
                gap: 15px;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4), 0 0 15px rgba(245, 158, 11, 0.1);
                cursor: pointer;
                animation: toastSlideIn 0.5s cubic-bezier(0.68, -0.55, 0.27, 1.55);
                transition: all 0.3s ease;
            }
            .popup-notification-toast:hover {
                transform: translateY(-3px);
                border-color: rgba(245, 158, 11, 0.6);
                box-shadow: 0 15px 30px -5px rgba(0, 0, 0, 0.5), 0 0 20px rgba(245, 158, 11, 0.2);
            }
            .popup-toast-icon {
                background: rgba(245, 158, 11, 0.15);
                color: #f59e0b;
                width: 36px;
                height: 36px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 16px;
                flex-shrink: 0;
                animation: toastPulse 2s infinite;
            }
            .popup-toast-body {
                flex-grow: 1;
                overflow: hidden;
            }
            .popup-toast-title {
                font-weight: 700;
                font-size: 14px;
                color: #f59e0b;
                margin-bottom: 2px;
                font-family: 'Inter', sans-serif;
            }
            .popup-toast-desc {
                font-size: 12px;
                color: #94a3b8;
                display: -webkit-box;
                -webkit-line-clamp: 3;
                -webkit-box-orient: vertical;
                overflow: hidden;
                text-overflow: ellipsis;
                font-family: 'Inter', sans-serif;
                line-height: 1.4;
            }
            .popup-toast-close {
                background: none;
                border: none;
                color: #64748b;
                font-size: 18px;
                cursor: pointer;
                padding: 0;
                line-height: 1;
                margin-left: 5px;
                flex-shrink: 0;
                transition: color 0.2s;
            }
            .popup-toast-close:hover {
                color: #f87171;
            }

            /* Overlay & Modal Styling */
            .dashboard-popup-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.7);
                z-index: 99999;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .dashboard-popup-content {
                position: relative;
                width: 90%;
                max-width: 650px;
                aspect-ratio: 1/1;
                background: #000;
                border-radius: 16px;
                overflow: hidden;
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
                border: 2px solid rgba(255, 255, 255, 0.1);
                animation: popupZoomIn 0.3s ease-out;
            }
            .dashboard-popup-img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
            }
            .dashboard-popup-close {
                position: absolute;
                top: 15px;
                right: 15px;
                background: rgba(0, 0, 0, 0.6);
                border: 1px solid rgba(255, 255, 255, 0.3);
                color: #fff;
                font-size: 24px;
                width: 36px;
                height: 36px;
                border-radius: 50%;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                line-height: 1;
                z-index: 10;
                transition: all 0.2s;
            }
            .dashboard-popup-close:hover {
                background: rgba(239, 68, 68, 0.9);
                border-color: transparent;
            }

            @keyframes toastSlideIn {
                from { transform: translateX(120%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes toastPulse {
                0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.4); }
                70% { box-shadow: 0 0 0 8px rgba(245, 158, 11, 0); }
                100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
            }
            @keyframes popupZoomIn {
                from { transform: scale(0.8); opacity: 0; }
                to { transform: scale(1); opacity: 1; }
            }
        </style>
        <script>
            function openDashboardPopupFromToast(imagePath, linkUrl, toastId) {
                const modal = document.getElementById('dashboardPopupModal');
                const img = document.getElementById('modalPopupImg');
                const link = document.getElementById('modalPopupLink');
                
                img.src = '../' + imagePath;
                if (linkUrl && linkUrl.trim() !== '') {
                    link.href = linkUrl;
                    link.style.cursor = 'pointer';
                    link.onclick = null;
                } else {
                    link.removeAttribute('href');
                    link.style.cursor = 'default';
                    link.onclick = function(e) { e.preventDefault(); };
                }
                
                modal.style.display = 'flex';
                closePopupToast(null, toastId);
            }
            function closeDashboardPopup() {
                document.getElementById('dashboardPopupModal').style.display = 'none';
            }
            function closePopupToast(event, toastId) {
                if (event) event.stopPropagation();
                const toast = document.getElementById(toastId);
                if (toast) {
                    toast.style.display = 'none';
                    toast.classList.add('closed');
                    
                    const container = toast.parentElement;
                    if (container) {
                        const toasts = container.getElementsByClassName('popup-notification-toast');
                        for (let i = 0; i < toasts.length; i++) {
                            if (!toasts[i].classList.contains('closed')) {
                                toasts[i].style.display = 'flex';
                                break;
                            }
                        }
                    }
                }
            }
        </script>
    <?php endif; ?>

    <?php if (!$is_super_admin_viewing): ?>
        <?php include APPPATH . 'Views/company/includes/sidebar.php'; ?>
    <?php endif; ?>

    <main class="main-content" style="padding-top: 15px !important;">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-top: 0; margin-bottom: 15px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700;">System Dashboard</h2>
                <?php if (isset($datetime)): ?>
                    <p style="color: var(--text-muted); font-size: 14px;">System Date & Time: <span
                            style="color: var(--text-main); font-weight: 500;" id="stat-datetime"><?= $datetime ?></span></p>
                <?php else: ?>
                    <p style="color: var(--text-muted); font-size: 14px;">Connect a router to view stats.</p>
                <?php endif; ?>
            </div>
            <?php
            $rel_base = ''; // Defining here since it's dashboard
            include APPPATH . 'Views/company/includes/header_actions.php';
            ?>
        </header>

        <?php if ($is_custom_role && $staff_info): ?>
            <!-- Daily Attendance Widget -->
            <div style="background: rgba(99, 102, 241, 0.05); border: 1px solid rgba(99, 102, 241, 0.2); border-radius: 15px; padding: 20px; margin-top: 25px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(99, 102, 241, 0.15); display: flex; align-items: center; justify-content: center; color: #818cf8; font-size: 20px;">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div>
                        <h4 style="font-weight: 700; color: var(--text-main); margin: 0; font-size: 16px;">Daily Attendance (<?= htmlspecialchars($staff_info['name']) ?>)</h4>
                        <p style="color: var(--text-muted); font-size: 12px; margin: 3px 0 0 0;" id="attendance-status-txt">
                            <?php if ($self_attendance): ?>
                                Status for today: <b style="color: <?= $self_attendance['status'] === 'present' ? '#34d399' : '#fba707' ?>; text-transform: capitalize;"><?= htmlspecialchars($self_attendance['status']) ?></b> 
                                <?php if ($self_attendance['latitude'] && $self_attendance['longitude']): ?>
                                    (GPS: <?= htmlspecialchars(round($self_attendance['latitude'], 4)) ?>, <?= htmlspecialchars(round($self_attendance['longitude'], 4)) ?>)
                                <?php endif; ?>
                            <?php else: ?>
                                You haven't marked your attendance for today yet.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div>
                    <?php if (!$self_attendance): ?>
                        <button onclick="submitSelfAttendance('present')" class="login-btn" style="width: auto; background: #10b981;" id="btn-mark-present">
                            <i class="fas fa-check"></i> Mark Present
                        </button>
                        <button onclick="submitSelfAttendance('leave')" class="login-btn" style="width: auto; background: #f59e0b; margin-left: 10px;" id="btn-mark-leave">
                            Mark Leave
                        </button>
                    <?php else: ?>
                        <button class="login-btn" style="width: auto; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); color: var(--text-muted); cursor: not-allowed;" disabled>
                            <i class="fas fa-check-circle"></i> Saved
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <script>
                function submitSelfAttendance(status) {
                    const btnPresent = document.getElementById('btn-mark-present');
                    const btnLeave = document.getElementById('btn-mark-leave');
                    if(btnPresent) btnPresent.disabled = true;
                    if(btnLeave) btnLeave.disabled = true;
                    
                    const statusText = document.getElementById('attendance-status-txt');
                    statusText.innerHTML = "<span style='color: #60a5fa;'><i class='fas fa-spinner fa-spin'></i> Getting location & saving...</span>";
                    
                    if (navigator.geolocation) {
                        navigator.geolocation.getCurrentPosition(
                            function(position) {
                                sendAttendance(status, position.coords.latitude, position.coords.longitude);
                            },
                            function(error) {
                                // Fallback to submit without GPS
                                console.warn("GPS Location access denied or unavailable: ", error.message);
                                sendAttendance(status, null, null);
                            },
                            { enableHighAccuracy: true, timeout: 5000, maximumAge: 0 }
                        );
                    } else {
                        sendAttendance(status, null, null);
                    }
                }
                
                function sendAttendance(status, lat, lng) {
                    const formData = new FormData();
                    formData.append('status', status);
                    if (lat) formData.append('latitude', lat);
                    if (lng) formData.append('longitude', lng);
                    
                    fetch('api/submit_attendance.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert(data.message || 'Error saving attendance');
                            location.reload();
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error connecting to server.');
                        location.reload();
                    });
                }
            </script>
        <?php endif; ?>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'permission_denied'): ?>
            <div style="padding: 15px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 10px; margin-top: 20px; border: 1px solid rgba(239, 68, 68, 0.2); font-weight: 600;">
                <i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i> Access Denied: You do not have permission to access that section.
            </div>
        <?php endif; ?>

        <?php
        $db_dash = isset($db_sq) ? $db_sq : (isset($db) ? $db : Database::getInstance());
        $cached_chassis_json = null;
        $active_r_id = $router_id ?? $_SESSION['router_id'] ?? null;
        if (!$active_r_id && isset($_SESSION['company_id'])) {
            $r_first = $db_dash->fetchOne("SELECT id FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$_SESSION['company_id']]);
            if ($r_first) { $active_r_id = $r_first['id']; }
        }
        if (!empty($active_r_id)) {
            try {
                $c_row = $db_dash->fetchOne("SELECT cache_value FROM router_cache WHERE router_id = ? AND cache_key = 'chassis_monitor_details'", [$active_r_id]);
                if (!empty($c_row['cache_value'])) {
                    $cached_chassis_json = $c_row['cache_value'];
                }
            } catch (\Throwable $e) {}
        }
        ?>
        <script>
            window.initialChassisData = <?= !empty($cached_chassis_json) ? $cached_chassis_json : 'null' ?>;
        </script>
        <!-- MIKROTIK CHASSIS (ABOVE ANNOUNCEMENT) -->
        <div class="traffic-usage-section" id="mikrotikChassisSection" style="padding: 16px 20px; margin-bottom: 25px; display: <?= !empty($active_r_id) ? 'block' : 'none' ?>;">
            <div class="mon-ports-container" id="dashPortsContainer" style="overflow-x: auto; width: 100%;">
                <div style="width: 100%; display: flex; align-items: center; justify-content: center; min-height: 120px;">
                    <div style="display: flex; align-items: center; gap: 14px; padding: 25px 35px; background: rgba(15, 23, 42, 0.5); border: 1px dashed rgba(99, 102, 241, 0.3); border-radius: 14px; backdrop-filter: blur(8px);">
                        <div style="width: 24px; height: 24px; border: 3px solid rgba(99, 102, 241, 0.2); border-top-color: #6366f1; border-radius: 50%; animation: chassisSpin 0.8s linear infinite;"></div>
                        <div style="display: flex; flex-direction: column; gap: 2px;">
                            <span style="color: #6366f1; font-weight: 600; font-size: 14px; letter-spacing: 0.3px;">Loading MikroTik Chassis...</span>
                            <span style="color: var(--text-muted); font-size: 12px;">Connecting to router & synchronizing hardware ports</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php
        // --- Fetch Merged Announcements (Super Admin + Company Admin) ---
        $database_var = isset($db_sq) ? $db_sq : (isset($db) ? $db : Database::getInstance());
        $company_id = $_SESSION['company_id'] ?? null;
        $user_role = $_SESSION['role'] ?? 'company_admin';

        $final_announcements = [];

        // 1. Fetch Super Admin Announcements
        $super_status = $database_var->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'announcement_status'")['setting_value'] ?? 'off';
        $super_text = $database_var->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'announcement_text'")['setting_value'] ?? '';
        if ($super_status === 'on' && !empty($super_text)) {
            $decoded = json_decode($super_text, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                foreach ($decoded as $item) {
                    $text = is_array($item) ? trim($item['text'] ?? '') : trim($item);
                    if (empty($text)) continue;

                    $target_type = is_array($item) ? ($item['target_type'] ?? 'all') : 'all';
                    $target_cids = [];
                    if (is_array($item)) {
                        if (isset($item['target_company_ids']) && is_array($item['target_company_ids'])) {
                            $target_cids = array_map('intval', $item['target_company_ids']);
                        } elseif (isset($item['target_company_id']) && !empty($item['target_company_id'])) {
                            $target_cids = [(int)$item['target_company_id']];
                        }
                    }

                    $matches = false;
                    if ($target_type === 'all') {
                        $matches = true;
                    } elseif ($target_type === 'except') {
                        if (!in_array((int)$company_id, $target_cids)) {
                            $matches = true;
                        }
                    } elseif ($target_type === 'only') {
                        if (in_array((int)$company_id, $target_cids)) {
                            $matches = true;
                        }
                    }
                    if ($matches) {
                        $final_announcements[] = "[SYSTEM] " . $text;
                    }
                }
            }
        }

        // 2. Fetch Company Admin Announcements
        if ($company_id) {
            $comp_status_key = "company_announcement_status_" . $company_id;
            $comp_status = $database_var->fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", [$comp_status_key])['setting_value'] ?? 'off';
            if ($comp_status === 'on') {
                try {
                    $comp_anns = $database_var->fetchAll("SELECT text, target_type FROM company_announcements WHERE company_id = ? AND status = 'on'", [$company_id]);
                    foreach ($comp_anns as $item) {
                        $text = trim($item['text']);
                        if (empty($text)) continue;

                        $target = $item['target_type']; // all, reseller, customer
                        
                        $matches = false;
                        if ($target === 'all') {
                            $matches = true;
                        } elseif ($target === 'reseller' && in_array($user_role, ['reseller', 'company_admin', 'manager', 'staff'])) {
                            $matches = true;
                        } elseif ($target === 'customer' && $user_role === 'customer') {
                            $matches = true;
                        }
                        
                        if ($matches) {
                            $final_announcements[] = $text;
                        }
                    }
                } catch (Exception $e) {
                    // Table might not exist or failed
                }
            }
        }

        if (!empty($final_announcements)):
            $marquee_str = implode(' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <i class="fas fa-star" style="color: var(--accent); font-size: 8px;"></i> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ', array_map('htmlspecialchars', $final_announcements));
        ?>
        <div class="announcement-marquee-wrapper" style="background: linear-gradient(90deg, rgba(99, 102, 241, 0.15) 0%, rgba(168, 85, 247, 0.15) 100%); border: 1px solid rgba(99, 102, 241, 0.25); border-radius: 12px; padding: 10px 20px; margin-bottom: 25px; overflow: hidden; position: relative; display: flex; align-items: center; box-shadow: 0 4px 20px rgba(99, 102, 241, 0.1);">
            <div style="background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); color: white; padding: 4px 12px; border-radius: 6px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; white-space: nowrap; margin-right: 20px; z-index: 10; box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3); display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-bullhorn" style="animation: marquee-bounce 1s infinite alternate;"></i>
                ANNOUNCEMENT
            </div>
            <div style="overflow: hidden; width: 100%; display: flex; align-items: center;">
                <div class="marquee-content" style="display: inline-block; white-space: nowrap; padding-left: 50%; animation: marquee-anim 90s linear infinite; font-size: 14px; font-weight: 600; color: var(--text-main); letter-spacing: 0.5px;">
                    <?= $marquee_str ?>
                </div>
            </div>
        </div>
        <style>
        .announcement-marquee-wrapper:hover .marquee-content {
            animation-play-state: paused !important;
        }
        @keyframes marquee-anim {
            0% { transform: translateX(0); }
            100% { transform: translateX(-100%); }
        }
        @keyframes marquee-bounce {
            0% { transform: scale(1); }
            100% { transform: scale(1.2); }
        }
        </style>
        <?php endif; ?>

        <?php
        if ($is_light_mode) {
            $hotspot_box_style = "background: linear-gradient(135deg, #e0f2fe, #bae6fd); border: 1px solid rgba(2, 132, 199, 0.15); box-shadow: 0 4px 15px rgba(2, 132, 199, 0.1);";
            $hotspot_count_style = "color: #0369a1;";
            $hotspot_unit_style = "color: #0369a1; opacity: 0.9;";
            $hotspot_icon_style = "color: #0369a1;";
            $hotspot_label_style = "color: #0369a1;";
            
            $pppoe_box_style = "background: linear-gradient(135deg, #e0e7ff, #c7d2fe); border: 1px solid rgba(79, 70, 229, 0.15); box-shadow: 0 4px 15px rgba(79, 70, 229, 0.1);";
            $pppoe_count_style = "color: #4f46e5;";
            $pppoe_unit_style = "color: #4f46e5; opacity: 0.9;";
            $pppoe_icon_style = "color: #4f46e5;";
            $pppoe_label_style = "color: #4f46e5;";
        } else {
            $hotspot_box_style = "background: rgba(15, 23, 42, 0.65); border: 1px solid rgba(34, 161, 210, 0.15); box-shadow: 0 8px 32px rgba(0, 0, 0, 0.35);";
            $hotspot_count_style = "color: #22a1d2;";
            $hotspot_unit_style = "color: #22a1d2; opacity: 0.8;";
            $hotspot_icon_style = "color: rgba(34, 161, 210, 0.7);";
            $hotspot_label_style = "color: var(--text-muted);";
            
            $pppoe_box_style = "background: rgba(15, 23, 42, 0.65); border: 1px solid rgba(99, 102, 241, 0.15); box-shadow: 0 8px 32px rgba(0, 0, 0, 0.35);";
            $pppoe_count_style = "color: #6366f1;";
            $pppoe_unit_style = "color: #6366f1; opacity: 0.8;";
            $pppoe_icon_style = "color: rgba(99, 102, 241, 0.7);";
            $pppoe_label_style = "color: var(--text-muted);";
        }
        ?>

        <!-- Top Split Layout: Active Users + Traffic Stats -->
        <div class="dashboard-split-layout">
            <!-- Left: Active Users -->
            <div class="active-user-stack">
                <!-- Hotspot Active Card -->
                <a href="customers/index.php?type_filter=hotspot" class="active-card" style="text-decoration: none; display: block; color: inherit; outline: none; transition: transform 0.2s ease, box-shadow 0.2s ease;">
                    <div class="active-card-header">
                        <i class="fas fa-wifi"></i>
                        <span>Hotspot</span>
                    </div>
                    <div class="active-card-body">
                        <div class="active-inner-box" style="<?= $hotspot_box_style ?>">
                            <div class="active-count-wrapper">
                                <span class="active-count" id="active-hotspot-count" style="<?= $hotspot_count_style ?>"><?= (int)$active_hotspot ?></span>
                                <span class="active-unit" style="<?= $hotspot_unit_style ?>">Active</span>
                            </div>
                            <div class="active-label" style="<?= $hotspot_label_style ?>">
                                <i class="fas fa-users" style="<?= $hotspot_icon_style ?>"></i>
                                <span id="label-hotspot">Total: <strong id="total-hotspot-count" style="color: inherit;"><?= (int)$total_hotspot ?></strong> Users</span>
                            </div>
                        </div>
                    </div>
                </a>
 
                <!-- PPPoE Active Card -->
                <a href="customers/index.php?type_filter=pppoe" class="active-card" style="text-decoration: none; display: block; color: inherit; outline: none; transition: transform 0.2s ease, box-shadow 0.2s ease;">
                    <div class="active-card-header">
                        <i class="fas fa-server"></i>
                        <span>PPPoE</span>
                    </div>
                    <div class="active-card-body">
                        <div class="active-inner-box" style="<?= $pppoe_box_style ?>">
                            <div class="active-count-wrapper">
                                <span class="active-count" id="active-pppoe-count" style="<?= $pppoe_count_style ?>"><?= (int)$active_pppoe ?></span>
                                <span class="active-unit" style="<?= $pppoe_unit_style ?>">Active</span>
                            </div>
                            <div class="active-label" style="<?= $pppoe_label_style ?>">
                                <i class="fas fa-users" style="<?= $pppoe_icon_style ?>"></i>
                                <span id="label-pppoe">Total: <strong id="total-pppoe-count" style="color: inherit;"><?= (int)$total_pppoe ?></strong> Users</span>
                            </div>
                        </div>
                    </div>
                </a>

                <!-- System Stats (Router Info) -->
                <?php if (isset($router_connected) && $router_connected): ?>
                    <div class="router-info-stack" style="display: flex; flex-direction: column; gap: 15px; margin-top: 5px;">
                        <div class="info-box" style="margin-bottom: 0; padding: 15px;">
                            <div class="info-row"><span class="info-label">Uptime:</span> <span id="stat-uptime"><?= $uptime ?></span></div>
                            <div class="info-row"><span class="info-label">Board:</span> <span id="stat-board"><?= $board_name ?></span></div>
                            <div class="info-row"><span class="info-label">Model:</span> <span id="stat-model"><?= $model ?></span></div>
                            <div class="info-row"><span class="info-label">RouterOS:</span> <span id="stat-version"><?= $version ?></span></div>
                        </div>
                        <div class="info-box" style="margin-bottom: 0; padding: 15px;">
                            <div class="info-row"><span class="info-label">CPU Load:</span> <span id="stat-cpu"><?= $cpu_load ?></span></div>
                            <div class="info-row"><span class="info-label">Free Memory:</span> <span id="stat-memory"><?= $free_memory ?></span></div>
                            <div class="info-row"><span class="info-label">Free HDD:</span> <span id="stat-hdd"><?= $free_hdd ?></span></div>
                            <div class="info-row"><span class="info-label">Connected:</span> <span id="stat-connected" style="color: #10b981;">Yes</span></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Traffic Usage Statistics -->
            <div style="display: flex; flex-direction: column; gap: 24px; flex-grow: 1; min-width: 0;">

                <div class="traffic-usage-section">
                    <div class="traffic-usage-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 24px; padding-bottom: 15px; border-bottom: 1px solid var(--glass-border);">
                        <h3 style="font-size: 18px; font-weight: 600; display: flex; align-items: center; gap: 10px; margin: 0; color: var(--text-main);">
                            <i class="fas fa-database" style="color: #10b981;"></i> Traffic Usage Statistics
                        </h3>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 13px; color: var(--text-muted);"><i class="fas fa-calendar-alt"></i> Select Date:</span>
                            <input type="date" id="traffic_ref_date" onchange="fetchTrafficStats()" value="<?= ntp_date('Y-m-d') ?>" style="padding: 6px 12px; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; color: var(--text-main); font-size: 13px; outline: none; cursor: pointer;">
                        </div>
                    </div>

                    <div class="traffic-usage-grid">
                        <div class="traffic-stat-card" style="border-top: 3px solid #3b82f6;">
                            <div class="traffic-stat-label"><i class="fas fa-clock"></i> Today</div>
                            <div class="traffic-stat-value"><span id="stat-traffic-today">0.00</span><span class="traffic-stat-unit" id="unit-traffic-today">GB</span></div>
                            <div class="traffic-sub-stats" style="display: flex; justify-content: space-between; font-size: 11px; margin-top: 15px; color: var(--text-muted); border-top: 1px solid rgba(255,255,255,0.08); padding-top: 10px;">
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-up" style="color: #3b82f6;"></i> Up: <strong id="stat-traffic-today-up" style="color: var(--text-main);">0.00 GB</strong></span>
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-down" style="color: #ef4444;"></i> Down: <strong id="stat-traffic-today-down" style="color: var(--text-main);">0.00 GB</strong></span>
                            </div>
                        </div>
                        <div class="traffic-stat-card" style="border-top: 3px solid #f59e0b;">
                            <div class="traffic-stat-label"><i class="fas fa-history"></i> Yesterday</div>
                            <div class="traffic-stat-value"><span id="stat-traffic-yesterday">0.00</span><span class="traffic-stat-unit" id="unit-traffic-yesterday">GB</span></div>
                            <div class="traffic-sub-stats" style="display: flex; justify-content: space-between; font-size: 11px; margin-top: 15px; color: var(--text-muted); border-top: 1px solid rgba(255,255,255,0.08); padding-top: 10px;">
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-up" style="color: #3b82f6;"></i> Up: <strong id="stat-traffic-yesterday-up" style="color: var(--text-main);">0.00 GB</strong></span>
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-down" style="color: #ef4444;"></i> Down: <strong id="stat-traffic-yesterday-down" style="color: var(--text-main);">0.00 GB</strong></span>
                            </div>
                        </div>
                        <div class="traffic-stat-card" style="border-top: 3px solid #6366f1;">
                            <div class="traffic-stat-label"><i class="fas fa-calendar-day"></i> This Month</div>
                            <div class="traffic-stat-value"><span id="stat-traffic-month">0.00</span><span class="traffic-stat-unit" id="unit-traffic-month">GB</span></div>
                            <div class="traffic-sub-stats" style="display: flex; justify-content: space-between; font-size: 11px; margin-top: 15px; color: var(--text-muted); border-top: 1px solid rgba(255,255,255,0.08); padding-top: 10px;">
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-up" style="color: #3b82f6;"></i> Up: <strong id="stat-traffic-month-up" style="color: var(--text-main);">0.00 GB</strong></span>
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-down" style="color: #ef4444;"></i> Down: <strong id="stat-traffic-month-down" style="color: var(--text-main);">0.00 GB</strong></span>
                            </div>
                        </div>
                        <div class="traffic-stat-card" style="border-top: 3px solid #94a3b8;">
                            <div class="traffic-stat-label"><i class="fas fa-history"></i> Last Month</div>
                            <div class="traffic-stat-value"><span id="stat-traffic-last-month">0.00</span><span class="traffic-stat-unit" id="unit-traffic-last-month">GB</span></div>
                            <div class="traffic-sub-stats" style="display: flex; justify-content: space-between; font-size: 11px; margin-top: 15px; color: var(--text-muted); border-top: 1px solid rgba(255,255,255,0.08); padding-top: 10px;">
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-up" style="color: #3b82f6;"></i> Up: <strong id="stat-traffic-last-month-up" style="color: var(--text-main);">0.00 GB</strong></span>
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-down" style="color: #ef4444;"></i> Down: <strong id="stat-traffic-last-month-down" style="color: var(--text-main);">0.00 GB</strong></span>
                            </div>
                        </div>
                        <div class="traffic-stat-card" style="border-top: 3px solid #8b5cf6;">
                            <div class="traffic-stat-label"><i class="fas fa-calendar-alt"></i> This Year</div>
                            <div class="traffic-stat-value"><span id="stat-traffic-year">0.00</span><span class="traffic-stat-unit" id="unit-traffic-year">GB</span></div>
                            <div class="traffic-sub-stats" style="display: flex; justify-content: space-between; font-size: 11px; margin-top: 15px; color: var(--text-muted); border-top: 1px solid rgba(255,255,255,0.08); padding-top: 10px;">
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-up" style="color: #3b82f6;"></i> Up: <strong id="stat-traffic-year-up" style="color: var(--text-main);">0.00 GB</strong></span>
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-down" style="color: #ef4444;"></i> Down: <strong id="stat-traffic-year-down" style="color: var(--text-main);">0.00 GB</strong></span>
                            </div>
                        </div>
                        <div class="traffic-stat-card" style="border-top: 3px solid #64748b;">
                            <div class="traffic-stat-label"><i class="fas fa-history"></i> Last Year</div>
                            <div class="traffic-stat-value"><span id="stat-traffic-last-year">0.00</span><span class="traffic-stat-unit" id="unit-traffic-last-year">GB</span></div>
                            <div class="traffic-sub-stats" style="display: flex; justify-content: space-between; font-size: 11px; margin-top: 15px; color: var(--text-muted); border-top: 1px solid rgba(255,255,255,0.08); padding-top: 10px;">
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-up" style="color: #3b82f6;"></i> Up: <strong id="stat-traffic-last-year-up" style="color: var(--text-main);">0.00 GB</strong></span>
                                <span style="display: flex; align-items: center; gap: 4px;"><i class="fas fa-arrow-down" style="color: #ef4444;"></i> Down: <strong id="stat-traffic-last-year-down" style="color: var(--text-main);">0.00 GB</strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- Live Traffic Monitoring (Moved here to fill space) -->
                    <?php if (isset($router_connected) && $router_connected): ?>
                        <div class="live-traffic-section" style="margin-top: 30px; border-top: 1px dashed rgba(255,255,255,0.1); padding-top: 25px;">
                            <div class="live-traffic-header">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <h4 style="font-size: 16px; font-weight: 600; margin: 0; color: var(--text-main);">
                                        <i class="fas fa-chart-area" style="color: #6366f1; margin-right: 8px;"></i> Live Traffic Monitoring
                                    </h4>
                                </div>
                                <div class="traffic-stats-wrapper" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                                    <select id="interfaceSelector" onchange="changeInterface(this.value)"
                                        style="padding: 6px 12px; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; color: var(--text-main); font-size: 13px; cursor: pointer; outline: none; min-width: 120px;">
                                        <option value="<?= htmlspecialchars(preg_replace('/\s*\((Default|Running|Disabled)\)/i', '', $router_data['default_interface'] ?? 'ether1')) ?>"><?= htmlspecialchars($router_data['default_interface'] ?? 'ether1') ?> (Default)</option>
                                        <option value="ether1">ether1</option>
                                        <option value="ether2">ether2</option>
                                        <option value="ether3">ether3</option>
                                        <option value="ether4">ether4</option>
                                        <option value="ether5">ether5</option>
                                    </select>
                                    <div class="traffic-stats-labels" style="display: flex; gap: 20px; font-size: 13px; align-items: center; color: var(--text-main);">
                                        <span style="display: flex; align-items: center; gap: 6px;">
                                            <span style="display: inline-block; width: 12px; height: 12px; background: #3b82f6; border-radius: 3px;"></span> Tx
                                        </span>
                                        <span style="display: flex; align-items: center; gap: 6px;">
                                            <span style="display: inline-block; width: 12px; height: 12px; background: #ef4444; border-radius: 3px;"></span> Rx
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="chart-container" style="flex-grow: 1; min-height: 250px; position: relative;">
                                <canvas id="trafficChart"></canvas>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>        
        
        <?php
        $has_billing_reports = has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'billing') || has_role_permission($_SESSION['actual_role'] ?? 'company_admin', 'reports');
        $bottom_grid_style = $has_billing_reports ? "grid-template-columns: 1fr 1fr 350px;" : "grid-template-columns: 1fr 350px;";

        $recent_card_style = $is_light_mode 
            ? "margin: 0; padding: 25px; background: linear-gradient(135deg, rgba(59, 130, 246, 0.04) 0%, rgba(37, 99, 235, 0.01) 100%); border: 1px solid rgba(59, 130, 246, 0.35); box-shadow: 0 6px 20px rgba(0,0,0,0.04);"
            : "margin: 0; padding: 25px; background: linear-gradient(135deg, rgba(59, 130, 246, 0.03) 0%, rgba(37, 99, 235, 0.01) 100%); border: 1px solid rgba(59, 130, 246, 0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.15);";
        $recent_title_color = $is_light_mode ? "#1e40af" : "#93c5fd";

        $expiring_card_style = $is_light_mode
            ? "margin: 0; padding: 25px; background: linear-gradient(135deg, rgba(239, 68, 68, 0.04) 0%, rgba(220, 38, 38, 0.01) 100%); border: 1px solid rgba(239, 68, 68, 0.35); box-shadow: 0 6px 20px rgba(0,0,0,0.04);"
            : "margin: 0; padding: 25px; background: linear-gradient(135deg, rgba(239, 68, 68, 0.03) 0%, rgba(220, 38, 38, 0.01) 100%); border: 1px solid rgba(239, 68, 68, 0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.15);";
        $expiring_title_color = $is_light_mode ? "#991b1b" : "#fca5a5";
        ?>
        <div class="bottom-split-layout" style="<?= $bottom_grid_style ?>">
            <?php if ($has_billing_reports): ?>
            <!-- Recent Recharges Section -->
            <div class="info-box" style="<?= $recent_card_style ?> transition: all 0.3s ease;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-size: 17px; font-weight: 600; margin: 0; color: <?= $recent_title_color ?>; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-history"></i> Recent Recharges (<?= count($recent_recharges ?? []) ?>)
                    </h3>
                    <a href="recharge_history.php" style="font-size: 12px; color: var(--primary); text-decoration: none; font-weight: 600;">View All History</a>
                </div>
                <div class="expiring-list">
                    <?php if (empty($recent_recharges)): ?>
                        <div style="text-align: center; padding: 30px; color: var(--text-muted); font-size: 13px;">
                            <i class="fas fa-info-circle" style="color: #3b82f6; font-size: 28px; margin-bottom: 12px; display: block;"></i>
                            No recent recharges found.
                        </div>
                    <?php else: 
                        $rcount = 1;
                        foreach ($recent_recharges as $r): 
                            $recharge_time = strtotime($r['date']);
                    ?>
                        <div class="expiring-item" style="border-left: 3px solid #3b82f6; background: rgba(255, 255, 255, 0.01); padding: 12px 16px; border-radius: 4px 12px 12px 4px; margin-bottom: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center;">
                            <div class="expiring-user" style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 38px; height: 38px; background: rgba(59, 130, 246, 0.08); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; color: #3b82f6; border: 1px solid rgba(59, 130, 246, 0.2); flex-shrink: 0;">
                                    <?= str_pad($rcount++, 2, '0', STR_PAD_LEFT) ?>
                                </div>
                                <div>
                                    <div style="font-size: 14px; font-weight: 600; color: var(--text-main);"><?= htmlspecialchars($r['fullname'] ?: $r['customer']) ?></div>
                                    <div style="font-size: 11px; color: var(--text-muted); display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-box-open" style="font-size: 9px;"></i> <?= htmlspecialchars($r['profile']) ?>
                                    </div>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 14px; font-weight: 800; color: #10b981;">৳ <?= number_format($r['price'], 0) ?></div>
                                <div style="font-size: 10px; color: var(--text-muted); font-weight: 500; margin-top: 3px;"><i class="far fa-clock"></i> <?= date('h:i A, d M', $recharge_time) ?></div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Expiring Soon Section -->
            <div class="info-box" style="<?= $expiring_card_style ?> transition: all 0.3s ease;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-size: 17px; font-weight: 600; margin: 0; color: <?= $expiring_title_color ?>; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-calendar-times"></i> Expiring Soon (<?= count($expiring_soon ?? []) ?> <?= count($expiring_soon ?? []) === 1 ? 'Customer' : 'Customers' ?>)
                    </h3>
                    <a href="customers/index.php?filter=expiring" style="font-size: 12px; color: var(--primary); text-decoration: none; font-weight: 600;">View All Customers</a>
                </div>
                <div class="expiring-list">
                    <?php if (empty($expiring_soon)): ?>
                        <div style="text-align: center; padding: 30px; color: var(--text-muted); font-size: 13px;">
                            <i class="fas fa-check-circle" style="color: #10b981; font-size: 28px; margin-bottom: 12px; display: block;"></i>
                            Great! No customers are expiring in the next 5 days.
                        </div>
                    <?php else: 
                        $count = 1;
                        foreach ($expiring_soon as $e): 
                            $expiry_time = strtotime($e['expiry_date']);
                            $now = ntp_time();
                            $diff = $expiry_time - $now;
                            $days = floor($diff / 86400);
                            $hours = floor(($diff % 86400) / 3600);
                            $minutes = floor(($diff % 3600) / 60);

                            $badge_color = $diff <= 86400 ? '#ef4444' : ($diff <= 259200 ? '#f59e0b' : '#3b82f6');
                            
                            if ($diff <= 0) {
                                $time_left = "Expired";
                            } elseif ($days > 0) {
                                $time_left = $days . "d " . $hours . "h left";
                            } elseif ($hours > 0) {
                                $time_left = $hours . "h " . $minutes . "m left";
                            } else {
                                $time_left = $minutes . "m left";
                            }
                    ?>
                        <div class="expiring-item" style="border-left: 3px solid <?= $badge_color ?>; background: rgba(255, 255, 255, 0.01); padding: 12px 16px; border-radius: 4px 12px 12px 4px; margin-bottom: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center;">
                            <div class="expiring-user" style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 38px; height: 38px; background: rgba(255,255,255,0.03); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; color: var(--primary); border: 1px solid var(--glass-border); flex-shrink: 0;">
                                    <?= str_pad($count++, 2, '0', STR_PAD_LEFT) ?>
                                </div>
                                <div>
                                    <div style="font-size: 14px; font-weight: 600; color: var(--text-main);"><?= htmlspecialchars($e['fullname'] ?: $e['username']) ?></div>
                                    <div style="font-size: 11px; color: var(--text-muted); display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-plug" style="font-size: 9px;"></i> <?= strtoupper($e['connection_type']) ?>
                                    </div>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 13px; font-weight: 800; color: <?= $badge_color ?>; background: color-mix(in srgb, <?= $badge_color ?> 10%, transparent); padding: 2px 8px; border-radius: 6px; display: inline-block; border: 1px solid color-mix(in srgb, <?= $badge_color ?> 20%, transparent);"><?= date('M d', $expiry_time) ?></div>
                                <div style="font-size: 10px; color: var(--text-muted); font-weight: 500; margin-top: 4px;"><i class="far fa-hourglass"></i> <?= $time_left ?></div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <!-- Network Summary Section -->
            <div class="info-box" style="margin: 0; padding: 25px; background: linear-gradient(135deg, rgba(16, 185, 129, 0.03) 0%, rgba(5, 150, 105, 0.01) 100%); border: 1px solid rgba(16, 185, 129, 0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.15); transition: all 0.3s ease;">
                <h3 style="font-size: 17px; font-weight: 600; margin: 0 0 20px 0; color: #10b981; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid rgba(16, 185, 129, 0.15); padding-bottom: 15px;">
                    <i class="fas fa-network-wired"></i> Network Summary
                </h3>
                <div style="display: flex; flex-direction: column; gap: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255,255,255,0.05); border-radius: 12px;">
                        <span style="font-size: 13px; color: var(--text-muted); font-weight: 500;"><i class="fas fa-users-cog" style="margin-right: 8px; color: var(--primary);"></i>Active Resellers</span>
                        <span style="font-size: 16px; font-weight: 800; color: var(--text-main);"><?= number_format($count_resellers) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255,255,255,0.05); border-radius: 12px;">
                        <span style="font-size: 13px; color: var(--text-muted); font-weight: 500;"><i class="fas fa-users" style="margin-right: 8px; color: #10b981;"></i>Total Customers</span>
                        <span style="font-size: 16px; font-weight: 800; color: var(--text-main);"><?= number_format($count_total) ?></span>
                    </div>
                    <div style="padding-top: 15px; border-top: 1px dashed rgba(16, 185, 129, 0.2); margin-top: 5px;">
                        <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700;">Router Connectivity</div>
                        <div style="display: flex; align-items: center; gap: 15px; background: rgba(255, 255, 255, 0.01); border: 1px solid rgba(255,255,255,0.03); padding: 10px 14px; border-radius: 10px;">
                            <div style="flex: 1; height: 8px; background: rgba(255,255,255,0.05); border-radius: 5px; overflow: hidden; border: 1px solid rgba(255,255,255,0.05);">
                                <div style="width: <?= $router_connected ? '100%' : '0%' ?>; height: 100%; background: linear-gradient(90deg, #10b981, #34d399); box-shadow: 0 0 10px rgba(16, 185, 129, 0.5); border-radius: 5px;"></div>
                            </div>
                            <span style="font-size: 11px; font-weight: 800; padding: 4px 10px; border-radius: 6px; letter-spacing: 0.5px; background: <?= $router_connected ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)' ?>; color: <?= $router_connected ? '#10b981' : '#ef4444' ?>; border: 1px solid <?= $router_connected ? 'rgba(16, 185, 129, 0.2)' : 'rgba(239, 68, 68, 0.2)' ?>;"><?= $router_connected ? 'ONLINE' : 'OFFLINE' ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Subscription Status -->
        <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-crown" style="color: #fbbf24; text-shadow: 0 0 10px rgba(251,191,36,0.3);"></i> Subscription Status
        </h3>

        <?php
        $plan_title_grad = $is_light_mode ? "linear-gradient(135deg, #1e293b 30%, #4f46e5 100%)" : "linear-gradient(135deg, #fff 30%, #c7d2fe 100%)";
        $vip_badge_style = $is_light_mode ? "background: rgba(99, 102, 241, 0.12); color: #4f46e5; border: 1px solid rgba(99, 102, 241, 0.25);" : "background: rgba(99, 102, 241, 0.2); color: #c7d2fe; border: 1px solid rgba(99, 102, 241, 0.3);";
        $track_bg = $is_light_mode ? "rgba(0,0,0,0.06)" : "rgba(255,255,255,0.05)";
        $track_border = $is_light_mode ? "rgba(0,0,0,0.04)" : "rgba(255,255,255,0.03)";
        ?>

        <div class="info-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.06) 0%, rgba(139, 92, 246, 0.02) 100%); border: 1px solid rgba(99, 102, 241, 0.25); padding: 30px; margin-bottom: 40px; box-shadow: 0 15px 35px rgba(99, 102, 241, 0.05);">
            <?php if ($active_sub): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 30px;">
                    <div style="min-width: 200px;">
                        <p style="font-size: 10px; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase; font-weight: 800; letter-spacing: 1px;">Current Plan</p>
                        <h4 style="font-size: 26px; font-weight: 800; color: var(--text-main); margin: 0; letter-spacing: -0.5px; display: flex; align-items: center; gap: 8px;">
                            <span style="background: <?= $plan_title_grad ?>; -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?= htmlspecialchars($active_sub['plan_name']) ?></span>
                            <span style="font-size: 11px; padding: 3px 8px; <?= $vip_badge_style ?> border-radius: 20px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">VIP</span>
                        </h4>
                        <p style="font-size: 13px; color: #34d399; margin-top: 8px; font-weight: 600; display: flex; align-items: center; gap: 6px;"><i class="fas fa-calendar-check" style="font-size: 12px;"></i> Active until <?= date('M d, Y', strtotime($active_sub['end_date'])) ?></p>
                    </div>

                    <div style="display: flex; gap: 30px; flex-grow: 1; justify-content: flex-end; flex-wrap: wrap; align-items: center;">
                        <?php
                        $limits = [
                            ['label' => 'PPPOE', 'count' => $count_pppoe, 'max' => $active_sub['max_pppoe_users'], 'color' => '#10b981'],
                            ['label' => 'HOTSPOT', 'count' => $count_hotspot, 'max' => $active_sub['max_hotspot_users'], 'color' => '#3b82f6'],
                            ['label' => 'RESELLERS', 'count' => $count_resellers, 'max' => $active_sub['max_resellers'], 'color' => '#f59e0b'],
                            ['label' => 'TOTAL', 'count' => $count_total, 'max' => $active_sub['max_users'], 'color' => '#8b5cf6'],
                        ];
                        foreach ($limits as $l):
                            $perc = ($l['max'] > 0) ? min(100, ($l['count'] / $l['max']) * 100) : 0;
                            $max_label = ($l['max'] == 0) ? '∞' : $l['max'];
                            ?>
                            <div style="width: 140px;">
                                <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--text-muted); margin-bottom: 8px; font-weight: 700; letter-spacing: 0.5px;">
                                    <span><?= $l['label'] ?></span>
                                    <span style="color: var(--text-main);"><?= $l['count'] ?> / <?= $max_label ?></span>
                                </div>
                                <div style="height: 8px; background: <?= $track_bg ?>; border-radius: 10px; overflow: hidden; border: 1px solid <?= $track_border ?>;">
                                    <div style="width: <?= $l['max'] == 0 ? ($l['count'] > 0 ? '100%' : '0%') : $perc . '%' ?>; height: 100%; background: <?= $l['color'] ?>; box-shadow: 0 0 10px <?= $l['color'] ?>bb; border-radius: 10px; transition: width 0.8s ease;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 20px;">
                    <p style="color: #ef4444; font-weight: 600; margin: 0; display: flex; align-items: center; justify-content: center; gap: 8px;"><i class="fas fa-exclamation-triangle"></i> No active subscription found.</p>
                </div>
            <?php endif; ?>
        </div>

        </div>

        <?php if ($has_billing_reports): ?>
        <!-- Income Overview -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <h3 style="font-size: 18px; font-weight: 600; display: flex; align-items: center; gap: 10px; margin: 0;">
                <i class="fas fa-wallet" style="color: #f59e0b;"></i> Income Overview
            </h3>
            <a href="<?= function_exists('base_url') ? base_url('company/reports/income_report') : 'reports/income_report' ?>" style="color: var(--primary); font-size: 12px; text-decoration: none; display: flex; align-items: center; gap: 5px;">View Report</a>
        </div>

        <!-- Row 1: Revenue KPI Tiles -->
        <div class="income-stats-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px;">
            <div class="info-box" style="border-top: 3px solid #10b981; padding: 20px; margin: 0; text-align: center; background: linear-gradient(135deg, rgba(16, 185, 129, 0.03) 0%, rgba(5, 150, 105, 0.01) 100%); border: 1px solid rgba(16, 185, 129, 0.15); border-top: 3px solid #10b981;">
                <div style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px;">
                    <i class="fas fa-calendar-day" style="margin-right: 4px; color: #10b981;"></i> Today
                </div>
                <div style="font-size: 24px; font-weight: 800; color: #10b981; text-shadow: 0 0 15px rgba(16, 185, 129, 0.1); font-family: 'Inter', sans-serif;">৳ <?= number_format($total_today, 2) ?></div>
                <?php if ($expense_today > 0): ?>
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 6px; background: rgba(16, 185, 129, 0.06); padding: 3px 8px; border-radius: 20px; display: inline-block;">
                        Profit: <b style="color: <?= $profit_today >= 0 ? '#10b981' : '#ef4444' ?>;">৳ <?= number_format($profit_today, 2) ?></b>
                    </div>
                <?php endif; ?>
            </div>
            <div class="info-box" style="border-top: 3px solid #6366f1; padding: 20px; margin: 0; text-align: center; background: linear-gradient(135deg, rgba(99, 102, 241, 0.03) 0%, rgba(79, 70, 229, 0.01) 100%); border: 1px solid rgba(99, 102, 241, 0.15); border-top: 3px solid #6366f1;">
                <div style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px;">
                    <i class="fas fa-calendar-alt" style="margin-right: 4px; color: #6366f1;"></i> This Month
                </div>
                <div style="font-size: 24px; font-weight: 800; color: var(--text-main); font-family: 'Inter', sans-serif;">৳ <?= number_format($total_month, 2) ?></div>
                <?php if ($expense_month > 0): ?>
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 6px; background: rgba(99, 102, 241, 0.06); padding: 3px 8px; border-radius: 20px; display: inline-block;">
                        Profit: <b style="color: <?= $profit_month >= 0 ? '#10b981' : '#ef4444' ?>;">৳ <?= number_format($profit_month, 2) ?></b>
                    </div>
                <?php else: ?>
                    <div style="font-size: 10px; color: var(--text-muted); margin-top: 6px; opacity: 0.8;">No expenses recorded</div>
                <?php endif; ?>
            </div>
            <div class="info-box" style="border-top: 3px solid #f59e0b; padding: 20px; margin: 0; text-align: center; background: linear-gradient(135deg, rgba(245, 158, 11, 0.03) 0%, rgba(217, 119, 6, 0.01) 100%); border: 1px solid rgba(245, 158, 11, 0.15); border-top: 3px solid #f59e0b;">
                <div style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px;">
                    <i class="fas fa-calendar" style="margin-right: 4px; color: #f59e0b;"></i> This Year
                </div>
                <div style="font-size: 24px; font-weight: 800; color: #f59e0b; text-shadow: 0 0 15px rgba(245, 158, 11, 0.1); font-family: 'Inter', sans-serif;">৳ <?= number_format($total_year, 2) ?></div>
                <?php if ($expense_year > 0): ?>
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 6px; background: rgba(245, 158, 11, 0.06); padding: 3px 8px; border-radius: 20px; display: inline-block;">
                        Profit: <b style="color: <?= $profit_year >= 0 ? '#10b981' : '#ef4444' ?>;">৳ <?= number_format($profit_year, 2) ?></b>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- NEW Business Analytics Section (Dedicated) -->
        <div class="analytics-section" style="margin-bottom: 40px; margin-top: 30px;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                <h3 style="font-size: 18px; font-weight: 600; margin: 0;"><i class="fas fa-microchip" style="color: #6366f1;"></i> Business Intelligence & Activity Logs</h3>
            </div>
            <div class="analytics-grid">
                <div class="analytics-card">
                    <h3><i class="fas fa-chart-line" style="color: #6366f1;"></i> Revenue Trend (Last 7 Days)</h3>
                    <div style="height: 250px; width: 100%; position: relative;"><canvas id="revenueTrendChart"></canvas></div>
                </div>
                <div class="analytics-card">
                    <h3><i class="fas fa-star" style="color: #f59e0b;"></i> Top Selling Packages</h3>
                    <div id="topPackagesList"><div style="text-align: center; color: #94a3b8; padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Loading...</div></div>
                </div>
            </div>
            </div>

        <!-- Row 2: Breakdown + Outstanding -->
        <div class="income-detail-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
            <div class="info-box" style="margin: 0; padding: 25px; background: linear-gradient(135deg, rgba(255, 255, 255, 0.01) 0%, rgba(255, 255, 255, 0.005) 100%); border: 1px solid rgba(255, 255, 255, 0.08); box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                <div class="income-title" style="font-size: 16px; font-weight: 600; color: var(--primary); border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 10px; margin-bottom: 20px;">Income Breakdown — This Month</div>
                <?php
                $breakdown_total = $reseller_month + $admin_direct_month + $gateway_month + $custom_month;
                $reseller_pct      = $breakdown_total > 0 ? round(($reseller_month      / $breakdown_total) * 100) : 0;
                $admin_direct_pct  = $breakdown_total > 0 ? round(($admin_direct_month  / $breakdown_total) * 100) : 0;
                $gateway_pct       = $breakdown_total > 0 ? round(($gateway_month       / $breakdown_total) * 100) : 0;
                $custom_pct        = $breakdown_total > 0 ? round(($custom_month        / $breakdown_total) * 100) : 0;
                ?>
                <!-- From Resellers -->
                <div style="margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                        <span style="color: var(--text-muted); font-weight: 500;"><i class="fas fa-users" style="margin-right: 8px; color: #6366f1;"></i>From Resellers</span>
                        <span style="font-weight: 700; color: var(--text-main);">৳ <?= number_format($reseller_month, 2) ?> <span style="color: #6366f1; font-size: 11px;">(<?= $reseller_pct ?>%)</span></span>
                    </div>
                    <div style="height: 6px; background: rgba(255,255,255,0.05); border-radius: 4px; overflow: hidden; border: 1px solid rgba(255,255,255,0.02);">
                        <div style="width: <?= $reseller_pct ?>%; height: 100%; background: #6366f1; border-radius: 4px; transition: width 0.5s;"></div>
                    </div>
                </div>
                <!-- Admin Direct -->
                <div style="margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                        <span style="color: var(--text-muted); font-weight: 500;"><i class="fas fa-user-shield" style="margin-right: 8px; color: #10b981;"></i>Admin Direct Sales</span>
                        <span style="font-weight: 700; color: var(--text-main);">৳ <?= number_format($admin_direct_month, 2) ?> <span style="color: #10b981; font-size: 11px;">(<?= $admin_direct_pct ?>%)</span></span>
                    </div>
                    <div style="height: 6px; background: rgba(255,255,255,0.05); border-radius: 4px; overflow: hidden; border: 1px solid rgba(255,255,255,0.02);">
                        <div style="width: <?= $admin_direct_pct ?>%; height: 100%; background: #10b981; border-radius: 4px; transition: width 0.5s;"></div>
                    </div>
                </div>
                <!-- Auto Payment Gateway -->
                <div style="margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                        <span style="color: var(--text-muted); font-weight: 500;"><i class="fas fa-bolt" style="margin-right: 8px; color: #f59e0b;"></i>Auto Gateway (Self-Pay)</span>
                        <span style="font-weight: 700; color: var(--text-main);">৳ <?= number_format($gateway_month, 2) ?> <span style="color: #f59e0b; font-size: 11px;">(<?= $gateway_pct ?>%)</span></span>
                    </div>
                    <div style="height: 6px; background: rgba(255,255,255,0.05); border-radius: 4px; overflow: hidden; border: 1px solid rgba(255,255,255,0.02);">
                        <div style="width: <?= $gateway_pct ?>%; height: 100%; background: #f59e0b; border-radius: 4px; transition: width 0.5s;"></div>
                    </div>
                </div>
                <!-- Custom Earnings -->
                <div style="margin-bottom: <?= $expense_month > 0 ? '16' : '0' ?>px;">
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                        <span style="color: var(--text-muted); font-weight: 500;"><i class="fas fa-plus-circle" style="margin-right: 8px; color: #34d399;"></i>Custom Earnings</span>
                        <span style="font-weight: 700; color: var(--text-main);">৳ <?= number_format($custom_month, 2) ?> <span style="color: #34d399; font-size: 11px;">(<?= $custom_pct ?>%)</span></span>
                    </div>
                    <div style="height: 6px; background: rgba(255,255,255,0.05); border-radius: 4px; overflow: hidden; border: 1px solid rgba(255,255,255,0.02);">
                        <div style="width: <?= $custom_pct ?>%; height: 100%; background: #34d399; border-radius: 4px; transition: width 0.5s;"></div>
                    </div>
                </div>
                <?php if ($expense_month > 0): ?>
                <!-- Expenses -->
                <div style="padding-top: 15px; border-top: 1px dashed var(--glass-border); margin-top: 10px;">
                    <div style="display: flex; justify-content: space-between; font-size: 13px;">
                        <span style="color: #fca5a5; font-weight: 500;"><i class="fas fa-minus-circle" style="margin-right: 8px;"></i>Total Expenses</span>
                        <span style="color: #fca5a5; font-weight: 700;">- ৳ <?= number_format($expense_month, 2) ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Outstanding Due -->
            <div class="info-box" style="margin: 0; padding: 25px; background: linear-gradient(135deg, rgba(239, 68, 68, 0.02) 0%, rgba(220, 38, 38, 0.005) 100%); border: 1px solid rgba(239, 68, 68, 0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                <div class="income-title" style="color: #fca5a5; font-size: 16px; font-weight: 600; border-bottom: 1px solid rgba(239,68,68,0.15); padding-bottom: 10px; margin-bottom: 20px;"><i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i>Outstanding Dues</div>
                <!-- Customer Unpaid -->
                <div style="margin-bottom: 20px; background: rgba(255, 255, 255, 0.01); border: 1px solid rgba(255,255,255,0.03); padding: 15px; border-radius: 12px;">
                    <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; font-weight: 700;">Customer Unpaid (Direct)</div>
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 8px;">
                        <span style="color: var(--text-muted);">Today</span>
                        <span style="font-weight: 700; color: <?= $unpaid_today > 0 ? '#ef4444' : 'var(--text-muted)' ?>;">৳ <?= number_format($unpaid_today, 2) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 13px;">
                        <span style="color: var(--text-muted);">This Month</span>
                        <span style="font-weight: 700; color: <?= $unpaid_month > 0 ? '#ef4444' : 'var(--text-muted)' ?>;">৳ <?= number_format($unpaid_month, 2) ?></span>
                    </div>
                </div>
                <!-- Reseller Due -->
                <div style="background: rgba(255, 255, 255, 0.01); border: 1px solid rgba(255,255,255,0.03); padding: 15px; border-radius: 12px;">
                    <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; font-weight: 700;">Reseller Unpaid (Purchase)</div>
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px;">
                        <span style="color: var(--text-muted);">This Month</span>
                        <span style="font-weight: 700; color: <?= $reseller_due_month > 0 ? '#f59e0b' : 'var(--text-muted)' ?>;">৳ <?= number_format($reseller_due_month, 2) ?></span>
                    </div>
                    <?php if (($unpaid_month + $reseller_due_month) == 0): ?>
                        <div style="font-size: 12px; color: #10b981; margin-top: 10px; display: flex; align-items: center; gap: 6px;"><i class="fas fa-check-circle"></i> All payments cleared!</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>


        <!-- Logs Section -->
        <div class="stats-grid" style="margin-top: 30px;">
            <!-- Hotspot Log -->
            <div class="info-box" style="padding: 0; overflow: hidden;">
                <div
                    style="padding: 15px; border-bottom: 1px solid var(--glass-border); display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-wifi" style="color: #10b981;"></i>
                    <h4 style="margin: 0; font-size: 16px;">Hotspot Log</h4>
                </div>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="background: rgba(255,255,255,0.02); color: var(--text-muted);">
                                <th style="padding: 10px 15px; text-align: left; font-weight: 500;">Time</th>
                                <th style="padding: 10px 15px; text-align: left; font-weight: 500;">Users (IP)</th>
                                <th style="padding: 10px 15px; text-align: left; font-weight: 500;">Messages</th>
                            </tr>
                        </thead>
                        <tbody id="hotspotLogsBody">
                            <tr>
                                <td colspan="3" style="padding: 15px; text-align: center; color: var(--text-muted);">
                                    Loading logs...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PPPoE Log -->
            <div class="info-box" style="padding: 0; overflow: hidden;">
                <div
                    style="padding: 15px; border-bottom: 1px solid var(--glass-border); display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-server" style="color: #3b82f6;"></i>
                    <h4 style="margin: 0; font-size: 16px;">PPPoE Log</h4>
                </div>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="background: rgba(255,255,255,0.02); color: var(--text-muted);">
                                <th style="padding: 10px 15px; text-align: left; font-weight: 500;">Time</th>
                                <th style="padding: 10px 15px; text-align: left; font-weight: 500;">Users (IP)</th>
                                <th style="padding: 10px 15px; text-align: left; font-weight: 500;">Messages</th>
                            </tr>
                        </thead>
                        <tbody id="pppoeLogsBody">
                            <tr>
                                <td colspan="3" style="padding: 15px; text-align: center; color: var(--text-muted);">
                                    Loading logs...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Port Information Modal Pop-Up -->
        <div id="dashPortInfoModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); backdrop-filter: blur(8px); z-index: 99999; justify-content: center; align-items: center;">
            <div style="background: #1e293b; border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; width: 380px; max-width: 90%; padding: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.5); color: #fff; animation: modalPop 0.25s ease-out;">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 12px; margin-bottom: 16px;">
                    <h3 style="margin: 0; font-size: 17px; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-network-wired" style="color: #6366f1;"></i> Port Information
                    </h3>
                    <button onclick="closeDashPortInfo()" style="background: transparent; border: none; color: #94a3b8; font-size: 18px; cursor: pointer; padding: 0 4px; line-height: 1;">&times;</button>
                </div>
                <div style="display: flex; flex-direction: column; gap: 10px; font-size: 13px;">
                    <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                        <span style="color: #94a3b8;">Interface Name:</span>
                        <strong id="modalPortName" style="color: #38bdf8;">--</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                        <span style="color: #94a3b8;">Link Status:</span>
                        <span id="modalPortStatus" style="font-weight: 700;">--</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                        <span style="color: #94a3b8;">Port Uptime (Up Duration):</span>
                        <strong id="modalPortUptime" style="color: #38bdf8; font-weight: 700;">--</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                        <span style="color: #94a3b8;">Type:</span>
                        <strong id="modalPortType" style="color: #e2e8f0; text-transform: uppercase;">--</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                        <span style="color: #94a3b8;">MAC Address:</span>
                        <strong id="modalPortMac" style="color: #10b981; font-family: monospace; letter-spacing: 0.5px;">--</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                        <span style="color: #94a3b8;">Actual MTU:</span>
                        <strong id="modalPortMtu" style="color: #e2e8f0;">--</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                        <span style="color: #94a3b8;">Link Downs (Flaps):</span>
                        <strong id="modalPortLinkDowns" style="color: #f59e0b;">--</strong>
                    </div>
                    <div id="modalPortCommentRow" style="display: none; flex-direction: column; gap: 4px; padding: 8px 12px; background: rgba(99, 102, 241, 0.1); border: 1px solid rgba(99, 102, 241, 0.2); border-radius: 8px;">
                        <span style="color: #a5b4fc; font-size: 11px; font-weight: 600;">PORT COMMENT:</span>
                        <span id="modalPortComment" style="color: #fff; font-style: italic;">--</span>
                    </div>
                </div>
                <div style="margin-top: 20px; text-align: right;">
                    <button onclick="closeDashPortInfo()" style="padding: 8px 18px; background: #6366f1; border: none; border-radius: 8px; color: #fff; font-weight: 600; cursor: pointer;">Close</button>
                </div>
            </div>
        </div>

    </main>

    <style>
        @keyframes chassisSpin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        @keyframes modalPop {
            0% { opacity: 0; transform: scale(0.9); }
            100% { opacity: 1; transform: scale(1); }
        }
    </style>

    <?php if (isset($router_connected) && $router_connected): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
        <script>
            let trafficChart = null;
            function initTrafficChart() {
                const ctx = document.getElementById('trafficChart');
                if (!ctx || typeof Chart === 'undefined') return;
                if (trafficChart) return;
                
                trafficChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [
                        {
                            label: 'Tx',
                            data: [],
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 0
                        },
                        {
                            label: 'Rx',
                            data: [],
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 0
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: 'rgba(255, 255, 255, 0.1)',
                            borderWidth: 1,
                            padding: 10,
                            callbacks: {
                                label: function (context) {
                                    return context.dataset.label + ': ' + context.parsed.y + ' Mbps';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            display: true,
                            grid: {
                                color: '<?= $chart_grid_color ?>',
                                drawBorder: false
                            },
                            ticks: {
                                color: '<?= $chart_label_color ?>',
                                font: {
                                    size: 11
                                }
                            }
                        },
                        y: {
                            display: true,
                            beginAtZero: true,
                            grid: {
                                color: '<?= $chart_grid_color ?>',
                                drawBorder: false
                            },
                            ticks: {
                                color: '<?= $chart_label_color ?>',
                                font: {
                                    size: 11
                                },
                                callback: function (value) {
                                    return value + ' Mbps';
                                }
                            }
                        }
                    },
                    interaction: {
                        mode: 'index',
                        intersect: false
                    }
                }
            });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initTrafficChart);
            } else {
                initTrafficChart();
            }

            let currentInterface = '<?= preg_replace('/\s*\((Default|Running|Disabled)\)/i', '', $router_data['default_interface'] ?? 'ether1') ?>';
            let isFetchingTraffic = false;

            // Load available interfaces
            function changeInterface(val) {
                console.log(`🔄 Interface switched to: ${val}`);
                currentInterface = val;

                // Update selector value if called manually
                const selector = document.getElementById('interfaceSelector');
                if (selector && selector.value !== val) selector.value = val;

                // Instantly update stats cards when interface changes
                if (typeof fetchTrafficStats === 'function') {
                    fetchTrafficStats();
                }

                // Clear chart data
                if (trafficChart) {
                    trafficChart.data.labels = [];
                    trafficChart.data.datasets[0].data = [];
                    trafficChart.data.datasets[1].data = [];
                    trafficChart.update();
                }

                // Trigger live traffic update immediately
                if (typeof updateTraffic === 'function') {
                    updateTraffic();
                }

                // Save to database
                fetch('api/save_default_interface.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ interface: val })
                })
                    .then(r => r.json())
                    .then(d => {
                        if (d.success) console.log('✅ Default interface saved');
                        else console.error('❌ Failed to save default interface:', d.error);
                    })
                    .catch(e => console.error('Error saving default interface:', e));
            }

            function loadInterfaces() {
                console.log('📡 Loading interfaces from API...');
                fetch('api/interfaces.php')
                    .then(response => {
                        console.log('✅ API Response status:', response.status);
                        return response.json();
                    })
                    .then(data => {
                        console.log('📊 API Data:', data);

                        if (data.success && data.interfaces && data.interfaces.length > 0) {
                            const selector = document.getElementById('interfaceSelector');
                            if (selector) {
                                selector.innerHTML = '';

                                console.log(`🔍 Found ${data.interfaces.length} interfaces`);

                                data.interfaces.forEach(iface => {
                                    const option = document.createElement('option');
                                    option.value = iface.name;
                                    let label = iface.name;
                                    if (iface.name === '<?= $router_data['default_interface'] ?? '' ?>') label += ' (Default)';
                                    else if (iface.running && iface.name !== 'All Interfaces') label += ' (Running)';
                                    if (iface.disabled) label += ' (Disabled)';
                                    option.textContent = label;
                                    selector.appendChild(option);
                                });

                                const matchedIface = data.interfaces.find(i => i.name.toLowerCase() === currentInterface.toLowerCase());
                                if (matchedIface) {
                                    currentInterface = matchedIface.name;
                                    selector.value = matchedIface.name;
                                } else if (data.interfaces.length > 0) {
                                    selector.value = currentInterface;
                                }
                            }
                            console.log(`🎯 Default interface set to: ${currentInterface}`);
                            if (typeof fetchTrafficStats === 'function') fetchTrafficStats();

                        } else if (data.error) {
                            console.error('❌ API Error:', data.error);
                        }
                    })
                    .catch(error => {
                        console.error('❌ Error loading interfaces:', error);
                    });
            }

            const staticSelector = document.getElementById('interfaceSelector');
            if (staticSelector) {
                staticSelector.addEventListener('change', function () {
                    changeInterface(this.value);
                });
            }

            let isFetchingSystemStats = false;
            // Update system stats
            let systemStatsFailCount = 0;

            // Update system stats
            function updateSystemStats() {
                if (isFetchingSystemStats) return;
                isFetchingSystemStats = true;

                fetch('api/system_stats.php')
                    .then(response => response.json())
                    .then(data => {
                        isFetchingSystemStats = false;
                        if (data.success) {
                            systemStatsFailCount = 0;
                            if (typeof parseUptime === 'function' && data.uptime) {
                                const fetchedSecs = parseUptime(data.uptime);
                                if (fetchedSecs > 0) {
                                    if (liveUptimeSeconds === 0 || Math.abs(fetchedSecs - liveUptimeSeconds) > 10) {
                                        liveUptimeSeconds = fetchedSecs;
                                    } else {
                                        liveUptimeSeconds = Math.max(liveUptimeSeconds, fetchedSecs);
                                    }
                                    if (document.getElementById('stat-uptime')) {
                                        document.getElementById('stat-uptime').textContent = formatUptime(liveUptimeSeconds);
                                    }
                                }
                            }
                            document.getElementById('stat-cpu').textContent = data.cpu_load + '%';
                            document.getElementById('stat-memory').textContent = data.free_memory + ' MiB';
                            document.getElementById('stat-hdd').textContent = data.free_hdd + ' MiB';
                            
                            // Added missing updates
                            if (document.getElementById('stat-board')) document.getElementById('stat-board').textContent = data.board_name || '--';
                            if (document.getElementById('stat-model')) document.getElementById('stat-model').textContent = data.model || '--';
                            if (document.getElementById('stat-version')) document.getElementById('stat-version').textContent = data.version || '--';
                            
                            // Connected status
                            if (data.datetime && document.getElementById('stat-datetime')) {
                                const connEl = document.getElementById('stat-connected');
                                if (connEl) { 
                                    connEl.textContent = 'Yes';
                                    connEl.style.color = '#10b981';
                                }
                            }

                            if (document.getElementById('active-hotspot-count'))
                                document.getElementById('active-hotspot-count').textContent = data.active_hotspot;
                            if (document.getElementById('active-pppoe-count'))
                                document.getElementById('active-pppoe-count').textContent = data.active_pppoe;
                            if (document.getElementById('total-hotspot-count') && data.total_hotspot !== undefined)
                                document.getElementById('total-hotspot-count').textContent = data.total_hotspot;
                            if (document.getElementById('total-pppoe-count') && data.total_pppoe !== undefined)
                                document.getElementById('total-pppoe-count').textContent = data.total_pppoe;

                             if (document.getElementById('label-hotspot')) {
                                 document.getElementById('label-hotspot').innerHTML = `Total: <strong id="total-hotspot-count">${data.total_hotspot || 0}</strong> Users`;
                             }
                             if (document.getElementById('label-pppoe')) {
                                 document.getElementById('label-pppoe').innerHTML = `Total: <strong id="total-pppoe-count">${data.total_pppoe || 0}</strong> Users`;
                             }
                        } else {
                            // Only show Offline after 2 consecutive failures to prevent transient IPv6 flicker
                            systemStatsFailCount++;
                            if (systemStatsFailCount >= 2) {
                                setOfflineState();
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error updating stats:', error);
                        isFetchingSystemStats = false;
                        systemStatsFailCount++;
                        if (systemStatsFailCount >= 2) {
                            setOfflineState();
                        }
                    });
            }
            
            function setOfflineState() {
                liveUptimeSeconds = 0;
                if (document.getElementById('stat-cpu')) document.getElementById('stat-cpu').textContent = '-';
                if (document.getElementById('stat-memory')) document.getElementById('stat-memory').textContent = '-';
                if (document.getElementById('stat-uptime')) document.getElementById('stat-uptime').textContent = 'Offline';
                if (document.getElementById('stat-board')) document.getElementById('stat-board').textContent = '-';
                if (document.getElementById('stat-model')) document.getElementById('stat-model').textContent = '-';
                if (document.getElementById('stat-version')) document.getElementById('stat-version').textContent = '-';
                
                const connEl = document.getElementById('stat-connected');
                if (connEl) { 
                    connEl.textContent = 'No';
                    connEl.style.color = '#ef4444';
                }

                if (document.getElementById('active-hotspot-count'))
                    document.getElementById('active-hotspot-count').textContent = '0';
                if (document.getElementById('active-pppoe-count'))
                    document.getElementById('active-pppoe-count').textContent = '0';

                if (document.getElementById('label-hotspot')) document.getElementById('label-hotspot').textContent = 'Router Offline';
                if (document.getElementById('label-pppoe')) document.getElementById('label-pppoe').textContent = 'Router Offline';
            }

            // Fetch traffic data
            function updateTraffic() {
                if (isFetchingTraffic) return;
                isFetchingTraffic = true;

                const cleanIface = currentInterface.replace(/\s*\((Default|Running|Disabled)\)/gi, '').trim();
                fetch('api/traffic.php?interface=' + encodeURIComponent(cleanIface))
                    .then(response => response.json())
                    .then(data => {
                        isFetchingTraffic = false;
                        if (data.success) {

                            const now = new Date();
                            const timeLabel = now.getHours().toString().padStart(2, '0') + ':' +
                                now.getMinutes().toString().padStart(2, '0') + ':' +
                                now.getSeconds().toString().padStart(2, '0');

                            // Add new data
                            if (!trafficChart) initTrafficChart();
                            if (trafficChart) {
                                trafficChart.data.labels.push(timeLabel);
                                trafficChart.data.datasets[0].data.push(data.tx);
                                trafficChart.data.datasets[1].data.push(data.rx);

                                // Keep only last 50 data points
                                if (trafficChart.data.labels.length > 50) {
                                    trafficChart.data.labels.shift();
                                    trafficChart.data.datasets[0].data.shift();
                                    trafficChart.data.datasets[1].data.shift();
                                }

                                trafficChart.update('none');
                            }

                            // Update LCD screen values on MikroTik Chassis if present
                            const lcdIfaceEl = document.getElementById('dashScreenIfaceText');
                            if (lcdIfaceEl) lcdIfaceEl.textContent = currentInterface;

                            const lcdTrafficEl = document.getElementById('dashScreenTrafficText');
                            if (lcdTrafficEl) {
                                lcdTrafficEl.textContent = `TX ${data.tx} Mbps · RX ${data.rx} Mbps`;
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching traffic:', error);
                        isFetchingTraffic = false;
                    });
            }

            let isFetchingLogs = {}; // Map to track per-type log fetching
            // Fetch Logs
            function updateLogs(type, elementId) {
                if (isFetchingLogs[type]) return;
                isFetchingLogs[type] = true;

                fetch(`api/dashboard_logs.php?type=${type}&limit=8`)
                    .then(response => response.json())
                    .then(data => {
                        isFetchingLogs[type] = false;
                        const tbody = document.getElementById(elementId);
                        if (data.success && data.data.length > 0) {
                            tbody.innerHTML = data.data.map(log => `
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                    <td style="padding: 8px 15px;">${log.time}</td>
                                    <td style="padding: 8px 15px; color: #fff;">${log.user_ip || '-'}</td>
                                    <td style="padding: 8px 15px; color: var(--text-muted);">${log.message}</td>
                                </tr>
                            `).join('');
                        } else {
                            tbody.innerHTML = '<tr><td colspan="3" style="padding: 15px; text-align: center; color: var(--text-muted);">No logs found</td></tr>';
                        }
                    })
                    .catch(error => {
                        console.error(`Error fetching ${type} logs:`, error);
                        isFetchingLogs[type] = false;
                    });
            }


            // Initialize
            loadInterfaces();
            updateSystemStats();
            updateTraffic();
            updateLogs('hotspot', 'hotspotLogsBody');
            updateLogs('pppoe', 'pppoeLogsBody');

            // JS Live Clock
            let serverTimestamp = <?= ntp_time() * 1000 ?>; // Initialize with PHP Server Time
            const dateParams = {
                month: 'short',
                day: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            };

            function parseUptime(u) {
                if (!u || u === '---' || u === 'Offline' || u === 'N/A') return 0;
                let s = 0;
                let w = u.match(/(\d+)w/); if (w) s += parseInt(w[1]) * 604800;
                let d = u.match(/(\d+)d/); if (d) s += parseInt(d[1]) * 86400;
                let hms = u.match(/(?:d|w)?\s*(\d+):(\d+):(\d+)$/);
                if (hms) { s += parseInt(hms[1]) * 3600 + parseInt(hms[2]) * 60 + parseInt(hms[3]); }
                else {
                    let h = u.match(/(\d+)h/); if (h) s += parseInt(h[1]) * 3600;
                    let m = u.match(/(\d+)m/); if (m) s += parseInt(m[1]) * 60;
                    let sec = u.match(/(\d+)s/); if (sec) s += parseInt(sec[1]);
                }
                return s;
            }
            function formatUptime(seconds) {
                if (!seconds || seconds <= 0) return '---';
                let s = seconds;
                let w = Math.floor(s / 604800); s %= 604800;
                let d = Math.floor(s / 86400); s %= 86400;
                let h = Math.floor(s / 3600); s %= 3600;
                let m = Math.floor(s / 60); let sec = s % 60;
                let r = '';
                if (w > 0) r += w + 'w';
                if (d > 0) r += d + 'd';
                if (h > 0 || r !== '') r += h + 'h';
                if (m > 0 || r !== '') r += (m < 10 && r !== '' ? '0' : '') + m + 'm';
                r += (sec < 10 && r !== '' ? '0' : '') + sec + 's';
                return r;
            }
            let liveUptimeSeconds = 0;
            const initUptimeEl = document.getElementById('stat-uptime');
            if (initUptimeEl && initUptimeEl.textContent) {
                liveUptimeSeconds = parseUptime(initUptimeEl.textContent.trim());
            }

            function updateLiveClock() {
                serverTimestamp += 1000;
                if (liveUptimeSeconds > 0) {
                    liveUptimeSeconds++;
                    const uptimeEl = document.getElementById('stat-uptime');
                    if (uptimeEl) uptimeEl.textContent = formatUptime(liveUptimeSeconds);
                }
                const d = new Date(serverTimestamp);
                const formatted = d.toLocaleString('en-US', dateParams);
                const clockEl = document.getElementById('stat-datetime');
                if (clockEl) {
                    clockEl.textContent = formatted;
                }
            }
            // Start clock immediately and update every second
            setInterval(updateLiveClock, 1000);
            setInterval(updateTraffic, 2000);
            setInterval(updateSystemStats, 5000);

            // Load Dashboard Analytics
            async function loadAnalytics() {
                try {
                    const response = await fetch('api/dashboard_analytics.php');
                    const data = await response.json();
                    if (data.success) {
                        // 1. Revenue Chart
                        const canvas = document.getElementById('revenueTrendChart');
                        if (canvas) {
                            const ctx = canvas.getContext('2d');
                            new Chart(ctx, {
                                type: 'line',
                                data: {
                                    labels: data.revenue.labels,
                                    datasets: [{
                                        label: 'Daily Revenue',
                                        data: data.revenue.data,
                                        borderColor: '#6366f1',
                                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                                        borderWidth: 3,
                                        fill: true,
                                        tension: 0.4,
                                        pointRadius: 4,
                                        pointBackgroundColor: '#6366f1'
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: { legend: { display: false } },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            grid: { color: '<?= $chart_grid_color ?>' },
                                            ticks: { color: '<?= $chart_label_color ?>', font: { size: 10 } }
                                        },
                                        x: {
                                            grid: { display: false },
                                            ticks: { color: '<?= $chart_label_color ?>', font: { size: 10 } }
                                        }
                                    }
                                }
                            });
                        }

                        // 2. Top Packages
                        const pkgList = document.getElementById('topPackagesList');
                        if (pkgList) {
                            pkgList.innerHTML = data.top_packages.length > 0 
                                ? data.top_packages.map(p => `
                                    <div class="package-item" style="display:flex; justify-content:space-between; align-items:center; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.05);">
                                        <div>
                                            <div style="color: #fff; font-weight: 600; font-size: 13px;">${p.profile}</div>
                                            <div style="color: #94a3b8; font-size: 10px;">${p.sales_count} Sales</div>
                                        </div>
                                        <div style="color: #10b981; font-weight: 700; font-size: 13px;">৳${p.total_revenue}</div>
                                    </div>
                                `).join('')
                                : '<div style="text-align: center; color: #94a3b8; padding: 20px;">No sales data available</div>';
                        }
                    }
                } catch (e) {
                    console.error('Analytics load error:', e);
                }
            }

            function cleanJsStr(str) {
                return String(str || '')
                    .replace(/\\/g, '\\\\')
                    .replace(/'/g, "\\'")
                    .replace(/"/g, '&quot;')
                    .replace(/[\r\n]+/g, ' ');
            }

            // --- Dashboard Chassis Port Renderer ---
            function renderDashPorts(ports, routerInfo = {}) {
                const container = document.getElementById('dashPortsContainer');
                if (!container) return;
                
                let renderPorts = (ports && ports.length > 0) ? ports : [
                    { name: 'ether1', running: false },
                    { name: 'ether2', running: false },
                    { name: 'ether3', running: false },
                    { name: 'ether4', running: false },
                    { name: 'ether5', running: false }
                ];

                let sfpPorts = [];
                let ethPorts = [];

                renderPorts.forEach(p => {
                    if (p.name && p.name.toLowerCase().includes('sfp')) {
                        sfpPorts.push(p);
                    } else {
                        ethPorts.push(p);
                    }
                });

                const modelText = routerInfo.model || routerInfo.name || 'ROUTER';
                const subText = (routerInfo.board && routerInfo.board !== routerInfo.model) ? routerInfo.board.toUpperCase() : 'CLOUD CORE ROUTER';

                let html = `
                <div class="mikrotik-chassis">
                    <div class="chassis-bracket chassis-bracket-left">
                        <div class="chassis-screw"></div>
                        <div class="chassis-screw"></div>
                    </div>
                    <div class="chassis-inner" style="position: relative;">
                        <div class="chassis-ports-section">
                            ${sfpPorts.length > 0 ? `
                                <div class="port-group">
                                    <div class="port-group-row">
                                        ${sfpPorts.map(p => `
                                            <div class="m-port-wrap ${p.running ? 'port-running' : ''}" onclick="showDashPortInfo('${cleanJsStr(p.name)}', ${p.running ? 'true' : 'false'}, '${cleanJsStr(p.mac)}', '${cleanJsStr(p.type || 'SFP')}', '${cleanJsStr(p.mtu || '1500')}', '${cleanJsStr(p.link_downs || '0')}', '${cleanJsStr(p.comment)}', '${cleanJsStr(p.last_link_up)}')" title="Port Info ${cleanJsStr(p.name)}">
                                                <div class="m-led ${p.running ? 'led-on' : 'led-off'}"></div>
                                                <div class="m-port-jack sfp-jack ${p.running ? 'active-jack' : ''}">
                                                    <div class="sfp-inner"></div>
                                                </div>
                                                <div class="m-port-label">${cleanJsStr(p.name).toUpperCase()}</div>
                                            </div>
                                        `).join('')}
                                    </div>
                                    <div class="group-title">SFP</div>
                                </div>
                            ` : ''}
                            ${ethPorts.length > 0 ? `
                                <div class="port-group">
                                    <div class="port-group-row">
                                        ${ethPorts.map((p, i) => {
                                            let shortName = (p.name || '').replace(/^ether/i, 'E').replace(/^eth/i, 'E');
                                            return `
                                                <div class="m-port-wrap ${p.running ? 'port-running' : ''}" onclick="showDashPortInfo('${cleanJsStr(p.name)}', ${p.running ? 'true' : 'false'}, '${cleanJsStr(p.mac)}', '${cleanJsStr(p.type || 'ethernet')}', '${cleanJsStr(p.mtu || '1500')}', '${cleanJsStr(p.link_downs || '0')}', '${cleanJsStr(p.comment)}', '${cleanJsStr(p.last_link_up)}')" title="Port Info ${cleanJsStr(p.name)}">
                                                    <div class="m-led ${p.running ? 'led-on' : 'led-off'}"></div>
                                                    <div class="m-port-jack eth-jack ${p.running ? 'active-jack' : ''}">
                                                        <div class="eth-clip"></div>
                                                    </div>
                                                    <div class="m-port-label ${p.running ? 'active-lbl' : ''}">${cleanJsStr(shortName).toUpperCase()}</div>
                                                </div>
                                            `;
                                        }).join('')}
                                    </div>
                                    <div class="group-title">ETHERNET</div>
                                </div>
                            ` : ''}
                        </div>
                        <div class="chassis-right-panel">
                            <div class="sys-leds">
                                <div class="sys-led-item"><span class="led-dot led-off"></span> USR</div>
                                <div class="sys-led-item"><span class="led-dot led-off"></span> FAULT</div>
                                <div class="sys-led-item"><span class="led-dot led-on"></span> PWR1</div>
                                <div class="sys-led-item"><span class="led-dot led-on"></span> PWR2</div>
                            </div>
                            <div class="live-screen-wrap">
                                <div class="live-screen">
                                    <div class="screen-header">
                                        <span class="stx">stx</span> <span class="srx">srx</span> <span class="screen-iface" id="dashScreenIfaceText">ether1</span>
                                    </div>
                                    <div class="screen-chart-placeholder">
                                        <div class="screen-line line-tx"></div>
                                        <div class="screen-line line-rx"></div>
                                    </div>
                                    <div class="screen-footer" id="dashScreenTrafficText">
                                        TX 0.00 Mbps · RX 0.00 Mbps
                                    </div>
                                </div>
                            </div>
                            <div class="brand-block">
                                <div class="brand-title">MikroTik</div>
                                <div class="brand-sub">${subText}</div>
                            </div>
                        </div>
                    </div>
                    <div class="chassis-bracket chassis-bracket-right">
                        <div class="chassis-screw"></div>
                        <div class="chassis-screw"></div>
                    </div>
                </div>
                `;
                container.innerHTML = html;
            }

            window.dashRoutersList = <?= json_encode($db->fetchAll("SELECT id, name, health_status FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC", [$company_id])) ?>;

            function selectDashPort(ifaceName, el) {
                if (!ifaceName) return;
                currentInterface = ifaceName;
                
                // Update active selection highlight UI
                document.querySelectorAll('.m-port-wrap').forEach(item => item.classList.remove('selected-port'));
                if (el) el.classList.add('selected-port');

                // Update interface dropdown selector if exists
                const selector = document.getElementById('interfaceSelector');
                if (selector) selector.value = ifaceName;

                // Sync LCD Screen Header text
                const lcdIfaceEl = document.getElementById('dashScreenIfaceText');
                if (lcdIfaceEl) lcdIfaceEl.textContent = ifaceName;

                // Trigger interface change to refresh Live Traffic Chart
                changeInterface(ifaceName);
            }

            function showDashPortInfo(ifaceName, isRunning, mac = '', type = 'ethernet', mtu = '1500', linkDowns = '0', comment = '', lastLinkUp = '') {
                const modal = document.getElementById('dashPortInfoModal');
                if (!modal) return;
                document.getElementById('modalPortName').innerText = ifaceName || '--';
                
                const statusEl = document.getElementById('modalPortStatus');
                if (isRunning) {
                    statusEl.innerText = 'Connected (Link Up)';
                    statusEl.style.color = '#10b981';
                } else {
                    statusEl.innerText = 'Disconnected (Link Down)';
                    statusEl.style.color = '#ef4444';
                }

                const uptimeEl = document.getElementById('modalPortUptime');
                if (uptimeEl) {
                    if (isRunning && lastLinkUp && lastLinkUp !== 'undefined' && lastLinkUp !== '') {
                        uptimeEl.innerText = lastLinkUp;
                        uptimeEl.style.color = '#38bdf8';
                    } else if (isRunning) {
                        uptimeEl.innerText = 'Active (Link Up)';
                        uptimeEl.style.color = '#38bdf8';
                    } else {
                        uptimeEl.innerText = 'Down (Inactive)';
                        uptimeEl.style.color = '#94a3b8';
                    }
                }

                document.getElementById('modalPortType').innerText = type || 'Ethernet';
                document.getElementById('modalPortMac').innerText = (mac && mac !== 'undefined' && mac !== 'N/A') ? mac : 'N/A';
                document.getElementById('modalPortMtu').innerText = mtu || '1500';
                document.getElementById('modalPortLinkDowns').innerText = linkDowns || '0';

                const commentRow = document.getElementById('modalPortCommentRow');
                const commentEl = document.getElementById('modalPortComment');
                if (comment && comment !== 'undefined' && comment.trim() !== '') {
                    commentEl.innerText = comment;
                    commentRow.style.display = 'flex';
                } else {
                    commentRow.style.display = 'none';
                }

                modal.style.display = 'flex';
            }

            function closeDashPortInfo() {
                const modal = document.getElementById('dashPortInfoModal');
                if (modal) modal.style.display = 'none';
            }

            function switchDashRouter(routerId) {
                if (!routerId) return;
                fetch('api/switch_router.php?router_id=' + routerId)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Error switching router: ' + (data.message || 'Unknown error'));
                        }
                    })
                    .catch(err => console.error(err));
            }

            window.lastKnownDashPorts = null;
            window.lastKnownDashRouter = null;

            function fetchDashboardChassis(routerId) {
                const rId = routerId || '<?= $router_id ?>' || (window.dashRoutersList && window.dashRoutersList[0] ? window.dashRoutersList[0].id : null);
                const section = document.getElementById('mikrotikChassisSection');
                if (!rId) {
                    if (section) section.style.display = 'none';
                    return;
                }
                fetch(`api/get_router_monitor_details.php?id=${rId}&_=${Date.now()}`)
                    .then(r => r.json())
                    .then(res => {
                        if (res.success && res.router && res.router.ports && res.router.ports.length > 0) {
                            if (section) section.style.display = 'block';
                            window.lastKnownDashPorts = res.router.ports;
                            window.lastKnownDashRouter = res.router;
                            renderDashPorts(res.router.ports, res.router);
                        } else if (res.router && res.router.ports && res.router.ports.length > 0) {
                            if (section) section.style.display = 'block';
                            window.lastKnownDashPorts = res.router.ports;
                            window.lastKnownDashRouter = res.router;
                            renderDashPorts(res.router.ports, res.router);
                        } else if (window.lastKnownDashPorts) {
                            if (section) section.style.display = 'block';
                            renderDashPorts(window.lastKnownDashPorts, window.lastKnownDashRouter);
                        } else {
                            if (section) section.style.display = 'none';
                        }
                    })
                    .catch(e => {
                        console.error(e);
                        if (window.lastKnownDashPorts) {
                            if (section) section.style.display = 'block';
                            renderDashPorts(window.lastKnownDashPorts, window.lastKnownDashRouter);
                        } else {
                            if (section) section.style.display = 'none';
                        }
                    });
            }

            const chassisSec = document.getElementById('mikrotikChassisSection');
            if (window.initialChassisData && window.initialChassisData.router && window.initialChassisData.router.ports) {
                if (chassisSec) chassisSec.style.display = 'block';
                window.lastKnownDashPorts = window.initialChassisData.router.ports;
                window.lastKnownDashRouter = window.initialChassisData.router;
                renderDashPorts(window.initialChassisData.router.ports, window.initialChassisData.router);
            } else {
                if (chassisSec && (!window.dashRoutersList || window.dashRoutersList.length === 0)) {
                    chassisSec.style.display = 'none';
                }
            }

            fetchDashboardChassis();
            loadAnalytics();

            // Auto refresh analytics every 1 minute
            setInterval(loadAnalytics, 60000);
            setInterval(fetchDashboardChassis, 10000);

            // Update traffic every 1 second for smoother live view
            setInterval(updateTraffic, 1000);

            // Update System Stats & Active Counts every 1.5 seconds for live real-time updates
            setInterval(() => {
                updateSystemStats();
            }, 1500);
            
            // Adjust updateSystemStats to set liveUptimeSeconds and update active counts live
            const originalUpdateSystemStats = updateSystemStats;
            updateSystemStats = function() {
                if (window.isFetchingSystemStats) return;
                window.isFetchingSystemStats = true;
                fetch('api/system_stats.php')
                    .then(r => r.json())
                    .then(data => {
                        window.isFetchingSystemStats = false;
                        if (data.success) {
                            systemStatsFailCount = 0;
                            if (typeof parseUptime === 'function' && data.uptime) {
                                const fetchedSecs = parseUptime(data.uptime);
                                if (fetchedSecs > 0) {
                                    if (liveUptimeSeconds === 0 || Math.abs(fetchedSecs - liveUptimeSeconds) > 10) {
                                        liveUptimeSeconds = fetchedSecs;
                                    } else {
                                        liveUptimeSeconds = Math.max(liveUptimeSeconds, fetchedSecs);
                                    }
                                    if (document.getElementById('stat-uptime')) {
                                        document.getElementById('stat-uptime').textContent = formatUptime(liveUptimeSeconds);
                                    }
                                }
                            }
                            if (document.getElementById('stat-cpu')) document.getElementById('stat-cpu').textContent = data.cpu_load + '%';
                            if (document.getElementById('stat-memory')) document.getElementById('stat-memory').textContent = data.free_memory + ' MiB';
                            if (document.getElementById('stat-hdd')) document.getElementById('stat-hdd').textContent = data.free_hdd + ' MiB';
                            if (document.getElementById('stat-board')) document.getElementById('stat-board').textContent = data.board_name || '--';
                            if (document.getElementById('stat-model')) document.getElementById('stat-model').textContent = data.model || '--';
                            if (document.getElementById('stat-version')) document.getElementById('stat-version').textContent = data.version || '--';

                            if (document.getElementById('active-hotspot-count')) document.getElementById('active-hotspot-count').textContent = data.active_hotspot ?? 0;
                            if (document.getElementById('active-pppoe-count')) document.getElementById('active-pppoe-count').textContent = data.active_pppoe ?? 0;
                            if (document.getElementById('total-hotspot-count') && data.total_hotspot !== undefined) document.getElementById('total-hotspot-count').textContent = data.total_hotspot;
                            if (document.getElementById('total-pppoe-count') && data.total_pppoe !== undefined) document.getElementById('total-pppoe-count').textContent = data.total_pppoe;
                        } else {
                            systemStatsFailCount++;
                            if (systemStatsFailCount >= 2 && typeof setOfflineState === 'function') setOfflineState();
                        }
                    })
                    .catch(err => {
                        window.isFetchingSystemStats = false;
                        systemStatsFailCount++;
                        if (systemStatsFailCount >= 2 && typeof setOfflineState === 'function') setOfflineState();
                    });
            };

            function fetchTrafficStats() {
                const activeIface = (typeof currentInterface !== 'undefined' ? currentInterface : 'ether1').replace(/\s*\((Default|Running|Disabled)\)/gi, '').trim();
                const refDateInput = document.getElementById('traffic_ref_date');
                if (refDateInput && !refDateInput.value) {
                    refDateInput.value = new Date().toISOString().split('T')[0];
                }
                const refDate = refDateInput ? refDateInput.value : '';
                console.log(`Fetching traffic stats for interface ${activeIface}, date: ${refDate}`);
                
                let url = 'api/get_traffic_usage_stats.php?interface=' + encodeURIComponent(activeIface) + '&selected_date=' + encodeURIComponent(refDate) + '&_=' + Date.now();

                fetch(url)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            console.log('Traffic stats data received:', data.stats);
                            
                            const setStat = (id, unitId, upId, downId, stat) => {
                                document.getElementById(id).textContent = stat.total.value;
                                document.getElementById(unitId).textContent = stat.total.unit;
                                if (document.getElementById(upId)) document.getElementById(upId).textContent = stat.upload.value + ' ' + stat.upload.unit;
                                if (document.getElementById(downId)) document.getElementById(downId).textContent = stat.download.value + ' ' + stat.download.unit;
                             };

                             setStat('stat-traffic-today', 'unit-traffic-today', 'stat-traffic-today-up', 'stat-traffic-today-down', data.stats.today);
                             setStat('stat-traffic-yesterday', 'unit-traffic-yesterday', 'stat-traffic-yesterday-up', 'stat-traffic-yesterday-down', data.stats.yesterday);
                             setStat('stat-traffic-month', 'unit-traffic-month', 'stat-traffic-month-up', 'stat-traffic-month-down', data.stats.this_month);
                             setStat('stat-traffic-last-month', 'unit-traffic-last-month', 'stat-traffic-last-month-up', 'stat-traffic-last-month-down', data.stats.last_month);
                             setStat('stat-traffic-year', 'unit-traffic-year', 'stat-traffic-year-up', 'stat-traffic-year-down', data.stats.this_year);
                             setStat('stat-traffic-last-year', 'unit-traffic-last-year', 'stat-traffic-last-year-up', 'stat-traffic-last-year-down', data.stats.last_year);
                        } else {
                            console.error('API Error:', data.error);
                        }
                    })
                    .catch(e => console.error('Error fetching traffic usage stats:', e));
            }

            // Call it on load
            fetchTrafficStats();

            // Update logs every 30 seconds
            setInterval(() => {
                updateLogs('hotspot', 'hotspotLogsBody');
                updateLogs('pppoe', 'pppoeLogsBody');
            }, 30000);
        </script>
    <?php else: ?>
        <script>
            function fetchTrafficStats() {
                const activeIface = typeof currentInterface !== 'undefined' ? currentInterface : 'ether1';
                const refDateInput = document.getElementById('traffic_ref_date');
                if (refDateInput && !refDateInput.value) {
                    refDateInput.value = new Date().toISOString().split('T')[0];
                }
                const refDate = refDateInput ? refDateInput.value : '';
                console.log(`Fetching traffic stats (offline mode) for interface ${activeIface}, date: ${refDate}`);
                
                let url = 'api/get_traffic_usage_stats.php?interface=' + encodeURIComponent(activeIface) + '&selected_date=' + encodeURIComponent(refDate) + '&_=' + Date.now();

                fetch(url)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            console.log('Traffic stats data received:', data.stats);
                            const setStat = (id, unitId, upId, downId, stat) => {
                                if (document.getElementById(id)) document.getElementById(id).textContent = stat.total.value;
                                if (document.getElementById(unitId)) document.getElementById(unitId).textContent = stat.total.unit;
                                if (document.getElementById(upId)) document.getElementById(upId).textContent = stat.upload.value + ' ' + stat.upload.unit;
                                if (document.getElementById(downId)) document.getElementById(downId).textContent = stat.download.value + ' ' + stat.download.unit;
                            };

                            setStat('stat-traffic-today', 'unit-traffic-today', 'stat-traffic-today-up', 'stat-traffic-today-down', data.stats.today);
                            setStat('stat-traffic-yesterday', 'unit-traffic-yesterday', 'stat-traffic-yesterday-up', 'stat-traffic-yesterday-down', data.stats.yesterday);
                            setStat('stat-traffic-month', 'unit-traffic-month', 'stat-traffic-month-up', 'stat-traffic-month-down', data.stats.this_month);
                            setStat('stat-traffic-last-month', 'unit-traffic-last-month', 'stat-traffic-last-month-up', 'stat-traffic-last-month-down', data.stats.last_month);
                            setStat('stat-traffic-year', 'unit-traffic-year', 'stat-traffic-year-up', 'stat-traffic-year-down', data.stats.this_year);
                            setStat('stat-traffic-last-year', 'unit-traffic-last-year', 'stat-traffic-last-year-up', 'stat-traffic-last-year-down', data.stats.last_year);
                        }
                    })
                    .catch(e => console.error('Error fetching traffic usage stats:', e));
            }

            // Call it on load
            fetchTrafficStats();
        </script>
    <?php endif; ?>
</body>

</html>