<?php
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

if (empty($_SESSION['schema_up_to_date'])) {
    if (!function_exists('initializeSchema')) {
        if (file_exists($project_root . 'includes/schema.php')) {
            require_once $project_root . 'includes/schema.php';
        } elseif (file_exists($project_root . 'backup/includes/schema.php')) {
            require_once $project_root . 'backup/includes/schema.php';
        } elseif (file_exists(__DIR__ . '/../../includes/schema.php')) {
            require_once __DIR__ . '/../../includes/schema.php';
        }
    }
    if (function_exists('initializeSchema')) {
        initializeSchema();
    }
}

$db = Database::getInstance();
session_write_close(); // Release session lock early to prevent blocking concurrent navigation

// AJAX API endpoint for company details
if (isset($_GET['action']) && $_GET['action'] === 'get_company_details') {
    header('Content-Type: application/json');
    $comp_id = (int)($_GET['company_id'] ?? 0);
    
    // Fetch routers
    $routers = $db->fetchAll("SELECT id, name, ip_address, port, status FROM routers WHERE company_id = ?", [$comp_id]);
    
    // Fetch OLTs
    $olts = $db->fetchAll("SELECT id, name, ip_address, status, olt_brand FROM olts WHERE company_id = ?", [$comp_id]);
    
    // Fetch package distribution
    $packages = $db->fetchAll("
        SELECT profile_name as name, COUNT(*) as count 
        FROM vouchers 
        WHERE company_id = ? AND status = 'used' AND profile_name IS NOT NULL AND profile_name != ''
        GROUP BY profile_name 
        LIMIT 5
    ", [$comp_id]);
    
    // Fetch support ticket counts
    $tickets_open = $db->fetchOne("SELECT COUNT(*) as count FROM support_tickets WHERE company_id = ? AND status = 'open'", [$comp_id])['count'] ?? 0;
    
    echo json_encode([
        'success' => true,
        'routers' => $routers,
        'olts' => $olts,
        'packages' => $packages,
        'open_tickets' => $tickets_open
    ]);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'get_noc_stats') {
    header('Content-Type: application/json');
    $comp_id = (int)($_GET['company_id'] ?? 0);
    
    // Fetch first enabled router stats
    $router = $db->fetchOne("SELECT id, name, status, health_status, ip_address, port FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$comp_id]);
    $stats = [
        'uptime' => '---',
        'cpu_load' => '0',
        'free_memory' => '0',
        'free_hdd' => '0',
        'board_name' => '---',
        'model' => '---',
        'version' => '---',
        'online' => false
    ];
    if ($router) {
        $stats['online'] = ($router['health_status'] === 'online');
        $cached = $db->fetchOne("SELECT cache_value FROM router_cache WHERE router_id = ? AND cache_key = 'system_status'", [$router['id']]);
        if ($cached) {
            $data = json_decode($cached['cache_value'], true);
            if ($data) {
                $stats['uptime'] = $data['uptime'] ?? '---';
                $stats['cpu_load'] = $data['cpu_load'] ?? '0';
                $stats['free_memory'] = $data['free_memory'] ?? '0';
                $stats['free_hdd'] = $data['free_hdd'] ?? '0';
                $stats['board_name'] = $data['board_name'] ?? '---';
                $stats['model'] = $data['model'] ?? '---';
                $stats['version'] = $data['version'] ?? '---';
            }
        }
    }
    
    // Fetch OLT stats
    $olts = $db->fetchAll("SELECT id, name, status, olt_brand FROM olts WHERE company_id = ?", [$comp_id]);
    
    echo json_encode([
        'success' => true,
        'router' => $router,
        'stats' => $stats,
        'olts' => $olts
    ]);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'troubleshoot') {
    header('Content-Type: application/json');
    $comp_id = (int)($_GET['company_id'] ?? 0);
    
    $issues = [];
    $health_score = 100;
    
    // 1. Check Company Status
    $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$comp_id]);
    if ($company) {
        if ($company['status'] !== 'active') {
            $issues[] = [
                'type' => 'critical',
                'title' => 'Tenant Inactive',
                'desc' => 'The company account is marked as inactive or suspended.'
            ];
            $health_score -= 50;
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Company not found']);
        exit;
    }
    
    // 2. Check Subscription
    $active_sub = $db->fetchOne("
        SELECT * FROM subscriptions 
        WHERE company_id = ? AND status = 'active' 
        AND DATE(end_date) >= CURDATE()
    ", [$comp_id]);
    if (!$active_sub) {
        $issues[] = [
            'type' => 'critical',
            'title' => 'Subscription Expired',
            'desc' => 'The company\'s license subscription has expired. Read-only mode is active.'
        ];
        $health_score -= 40;
    } else {
        $days_left = (int)ceil((strtotime($active_sub['end_date']) - time()) / 86400);
        if ($days_left <= 3) {
            $issues[] = [
                'type' => 'warning',
                'title' => 'Subscription Expiring Soon',
                'desc' => "License expires in $days_left day(s). Please renew."
            ];
            $health_score -= 10;
        }
    }
    
    // 3. Check Routers
    $routers = $db->fetchAll("SELECT * FROM routers WHERE company_id = ?", [$comp_id]);
    if (empty($routers)) {
        $issues[] = [
            'type' => 'warning',
            'title' => 'No Routers Configured',
            'desc' => 'No MikroTik routers are linked to this company.'
        ];
        $health_score -= 20;
    } else {
        foreach ($routers as $router) {
            if ($router['status'] !== 'enabled') {
                $issues[] = [
                    'type' => 'warning',
                    'title' => 'Router Disabled',
                    'desc' => "Router '{$router['name']}' is disabled in settings."
                ];
                $health_score -= 10;
                continue;
            }
            
            // Check connectivity from DB health_status
            if (($router['health_status'] ?? 'unknown') !== 'online') {
                $issues[] = [
                    'type' => 'critical',
                    'title' => 'Router Offline',
                    'desc' => "MikroTik router '{$router['name']}' ({$router['ip_address']}) is offline or API is unreachable."
                ];
                $health_score -= 30;
            } else {
                // Fetch stats from cache to analyze CPU, RAM, Disk, Uptime
                $cached = $db->fetchOne("SELECT * FROM router_cache WHERE router_id = ? AND cache_key = 'system_status'", [$router['id']]);
                if ($cached) {
                    $cache_data = json_decode($cached['cache_value'], true);
                    if ($cache_data) {
                        $cpu = (int)($cache_data['cpu_load'] ?? 0);
                        if ($cpu > 85) {
                            $issues[] = [
                                'type' => 'warning',
                                'title' => 'High CPU Usage',
                                'desc' => "Router '{$router['name']}' CPU is at {$cpu}%. Potential packet loop, scripts issue, or overloaded."
                            ];
                            $health_score -= 15;
                        }
                        
                        $free_mem = (float)($cache_data['free_memory'] ?? 999);
                        if ($free_mem < 20) {
                            $issues[] = [
                                'type' => 'warning',
                                'title' => 'Low Memory',
                                'desc' => "Router '{$router['name']}' has only {$free_mem} MiB free memory remaining."
                            ];
                            $health_score -= 10;
                        }
                        
                        $free_hdd = (float)($cache_data['free_hdd'] ?? 999);
                        if ($free_hdd < 10) {
                            $issues[] = [
                                'type' => 'warning',
                                'title' => 'Low Disk Space',
                                'desc' => "Router '{$router['name']}' has only {$free_hdd} MiB free disk space."
                            ];
                            $health_score -= 10;
                        }
                        
                        // Check Uptime (rebooted recently)
                        $uptime = $cache_data['uptime'] ?? '';
                        if (!empty($uptime) && (strpos($uptime, 'd') === false && strpos($uptime, 'w') === false)) {
                            // no days or weeks, check hours/minutes
                            if (strpos($uptime, 'h') === false) {
                                // less than 1 hour uptime
                                $issues[] = [
                                    'type' => 'info',
                                    'title' => 'Recent Router Reboot',
                                    'desc' => "Router '{$router['name']}' uptime is only {$uptime}. It rebooted recently."
                                ];
                            }
                        }
                        // Check stats cache timestamp freshness
                        $cache_updated = strtotime($cached['updated_at'] ?? $cached['created_at'] ?? 'now');
                        $time_diff = time() - $cache_updated;
                        if ($time_diff > 900) { // More than 15 minutes old
                            $issues[] = [
                                'type' => 'warning',
                                'title' => 'Router Stats Sync Delayed',
                                'desc' => "Router '{$router['name']}' cache has not updated for " . round($time_diff / 60) . " minutes. Verify the cron jobs or scripts."
                            ];
                            $health_score -= 10;
                        }
                    }
                }
            }
        }
    }
    
    // 4. Check OLTs
    $olts = $db->fetchAll("SELECT * FROM olts WHERE company_id = ?", [$comp_id]);
    foreach ($olts as $olt) {
        if ($olt['status'] !== 'active' && $olt['status'] !== 'enabled') {
            $issues[] = [
                'type' => 'warning',
                'title' => 'OLT Suspended/Offline',
                'desc' => "OLT '{$olt['name']}' is currently disabled or offline."
            ];
            $health_score -= 15;
        }
    }
    
    // 5. Open Support Tickets
    $open_tickets = (int)$db->fetchOne("SELECT COUNT(*) as count FROM support_tickets WHERE company_id = ? AND status = 'open'", [$comp_id])['count'];
    if ($open_tickets > 0) {
        $issues[] = [
            'type' => 'info',
            'title' => 'Unresolved Support Tickets',
            'desc' => "This tenant has {$open_tickets} open support tickets requiring admin attention."
        ];
    }

    // 6. Check Resellers with Low Credit
    try {
        $low_credit_resellers = $db->fetchAll("SELECT username, credit FROM users WHERE company_id = ? AND role = 'reseller' AND status = 'active' AND credit <= 100", [$comp_id]);
        foreach ($low_credit_resellers as $reseller) {
            $issues[] = [
                'type' => 'warning',
                'title' => 'Reseller Low Credit Alert',
                'desc' => "Reseller '{$reseller['username']}' balance is very low (৳{$reseller['credit']}). Recharges may fail."
            ];
            $health_score -= 5;
        }
    } catch (Exception $e) {}

    // 7. Check SMS Gateway status
    try {
        $sms_gateway_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", ["company_sms_gateway_" . $comp_id]);
        $sms_gw = $sms_gateway_row['setting_value'] ?? 'none';
        if ($sms_gw === 'none' || empty($sms_gw)) {
            $issues[] = [
                'type' => 'info',
                'title' => 'SMS Alerts Disabled',
                'desc' => "This tenant hasn't configured an SMS gateway. Invoice/alert SMS will not be sent."
            ];
        }
    } catch (Exception $e) {}
    
    $health_score = max(0, $health_score);
    
    echo json_encode([
        'success' => true,
        'health_score' => $health_score,
        'issues' => $issues
    ]);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'get_live_traffic_speeds') {
    header('Content-Type: application/json');
    
    // Fetch all enabled routers of active companies
    $routers = $db->fetchAll("SELECT r.id, r.name, r.ip_address, r.port, r.username, r.password, r.company_id FROM routers r JOIN companies c ON r.company_id = c.id WHERE r.status = 'enabled' AND c.status = 'active'");
    
    $results = [];
    if (file_exists($project_root . 'includes/routeros_api.class.php')) {
        require_once $project_root . 'includes/routeros_api.class.php';
    } elseif (file_exists($project_root . 'backup/includes/routeros_api.class.php')) {
        require_once $project_root . 'backup/includes/routeros_api.class.php';
    } elseif (file_exists(__DIR__ . '/../../includes/routeros_api.class.php')) {
        require_once __DIR__ . '/../../includes/routeros_api.class.php';
    }
    
    foreach ($routers as $router) {
        [$api_ip, $api_port] = function_exists('parseRouterHostPort')
            ? parseRouterHostPort($router['ip_address'], $router['port'] ?? 8728)
            : [trim($router['ip_address']), (int)($router['port'] ?? 8728)];
        
        $API = new RouterosAPI();
        $API->timeout = 0.5; // very fast timeout
        $API->attempts = 1;
        $API->port = $api_port;
        
        $tx = 0; $rx = 0; $online = false;
        
        if (@$API->connect($api_ip, $router['username'], $router['password'])) {
            $online = true;
            $stats = $API->comm('/interface/monitor-traffic', ['interface' => 'all', 'once' => '']);
            if (is_array($stats)) {
                foreach ($stats as $iface) {
                    $rx += (float)($iface['rx-bits-per-second'] ?? 0);
                    $tx += (float)($iface['tx-bits-per-second'] ?? 0);
                }
            }
            $API->disconnect();
        }
        
        $results[] = [
            'router_id' => $router['id'],
            'company_id' => $router['company_id'],
            'online' => $online,
            'rx_bps' => $rx,
            'tx_bps' => $tx
        ];
    }
    
    echo json_encode([
        'success' => true,
        'speeds' => $results
    ]);
    exit;
}

// Fetch Stats
$total_companies = $db->fetchOne("SELECT COUNT(*) as count FROM companies")['count'] ?? 0;
$active_subs = $db->fetchOne("SELECT COUNT(*) as count FROM subscriptions WHERE status = 'active'")['count'] ?? 0;

// Monthly Revenue (Subscriptions + SMS recharges for current month)
$monthly_rev = $db->fetchOne("
    SELECT SUM(amount) as total 
    FROM automated_payments 
    WHERE status = 'completed' 
    AND payment_type IN ('subscription', 'sms_recharge')
    AND MONTH(created_at) = MONTH(CURRENT_DATE())
    AND YEAR(created_at) = YEAR(CURRENT_DATE())
")['total'] ?? 0;

// Platform Earnings (All Subscriptions + SMS + Commissions from Settlements)
$platform_earnings = $monthly_rev; // Base from direct payments
$commissions = $db->fetchOne("SELECT SUM(commission_amount) as total FROM company_settlements")['total'] ?? 0;
$platform_earnings += $commissions;

// Total End Users
$total_users = $db->fetchOne("SELECT COUNT(*) as count FROM users")['count'] ?? 0;

// Total Unpaid/Due Balance from Customers across all companies
$total_unpaid_customer = $db->fetchOne("SELECT SUM(price) as total FROM sales WHERE payment_status = 'unpaid' AND reversed = 0")['total'] ?? 0;

// Data Lists
$companies = $db->fetchAll("SELECT * FROM companies ORDER BY id DESC LIMIT 5");

$recent_payments = $db->fetchAll("
    SELECT ap.transaction_id, ap.amount, ap.payment_type, ap.status, ap.created_at, c.company_name, ap.gateway_name
    FROM automated_payments ap
    LEFT JOIN companies c ON ap.company_id = c.id
    ORDER BY ap.id DESC LIMIT 5
");

$active_subscriptions = $db->fetchAll("
    SELECT s.end_date, s.plan_name, c.company_name, s.price
    FROM subscriptions s
    JOIN companies c ON s.company_id = c.id
    WHERE s.status = 'active'
    ORDER BY s.end_date ASC LIMIT 5
");

$pending_domains = $db->fetchAll("
    SELECT dr.id, dr.requested_domain, dr.status, dr.created_at, c.company_name
    FROM domain_requests dr
    JOIN companies c ON dr.company_id = c.id
    WHERE dr.status = 'pending'
    ORDER BY dr.id DESC LIMIT 5
");

$recent_tickets = $db->fetchAll("
    SELECT st.id, st.subject, st.status, st.priority, st.created_at, c.company_name
    FROM support_tickets st
    JOIN companies c ON st.company_id = c.id
    ORDER BY st.id DESC LIMIT 5
");

// Fetch Settings
$settings_rows = $db->fetchAll("SELECT * FROM settings");
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$ntp_offset = (int)($settings['ntp_offset'] ?? 0);

// Cron Status Check
$last_cron = $db->fetchOne("SELECT run_at FROM cron_job_logs WHERE job_name = 'check_expiry' ORDER BY run_at DESC LIMIT 1");
$cron_status = "Inactive";
$cron_color = "#ef4444";
if ($last_cron) {
    $cron_ts = strtotime($last_cron['run_at']);
    $diff = time() + $ntp_offset - $cron_ts;
    if ($diff < 600) {
        $cron_status = "Active & Healthy";
        $cron_color = "#10b981";
    } else {
        $cron_status = "Delayed / Stopped";
        $cron_color = "#f59e0b";
    }
    $last_cron_run = date('h:i A', $cron_ts);
} else {
    $last_cron_run = 'Never';
}

// System Stats (Optimized cached query)
$db_size = $_SESSION['admin_cached_db_size'] ?? null;
if (!$db_size || ($_SESSION['admin_cached_db_size_time'] ?? 0) < time() - 3600) {
    try {
        $db_size_query = $db->fetchOne("SELECT SUM(data_length + index_length) / 1024 / 1024 AS size FROM information_schema.TABLES WHERE table_schema = DATABASE()");
        $db_size = isset($db_size_query['size']) ? round($db_size_query['size'], 2) . ' MB' : 'N/A';
    } catch (\Throwable $e) {
        $db_size = 'N/A';
    }
    $_SESSION['admin_cached_db_size'] = $db_size;
    $_SESSION['admin_cached_db_size_time'] = time();
}
$memory_usage = round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB';

// Revenue Chart — last 6 months (Optimized single SQL query)
$chart_labels = [];
$chart_data = [];
$months_map = [];
for ($i = 5; $i >= 0; $i--) {
    $month_ts = strtotime("-$i months");
    $label = date('M Y', $month_ts);
    $chart_labels[] = $label;
    $ym_key = date('Y-m', $month_ts);
    $months_map[$ym_key] = 0.0;
}
$start_month_date = date('Y-m-01 00:00:00', strtotime("-5 months"));
$chart_rows = $db->fetchAll("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as ym, SUM(amount) as total 
    FROM automated_payments
    WHERE status='completed' AND created_at >= '$start_month_date'
    GROUP BY ym
");
foreach ($chart_rows as $cr) {
    if (isset($months_map[$cr['ym']])) {
        $months_map[$cr['ym']] = (float)$cr['total'];
    }
}
$chart_data = array_values($months_map);

// Expiring subscriptions (next 7 days)
$expiring_subs = $db->fetchAll("
    SELECT s.end_date, s.plan_name, c.company_name, c.email
    FROM subscriptions s
    JOIN companies c ON s.company_id = c.id
    WHERE s.status = 'active' AND s.end_date <= DATE_ADD(NOW(), INTERVAL 7 DAY)
    ORDER BY s.end_date ASC LIMIT 5
");

// Top companies by revenue
$top_companies = $db->fetchAll("
    SELECT c.company_name, SUM(ap.amount) as total_rev, COUNT(ap.id) as txn_count
    FROM automated_payments ap
    JOIN companies c ON ap.company_id = c.id
    WHERE ap.status = 'completed'
    GROUP BY ap.company_id
    ORDER BY total_rev DESC LIMIT 5
");

// Package plan overview
$package_overview = $db->fetchAll("
    SELECT p.name as pkg_name, p.price, COUNT(s.id) as active_count
    FROM packages p
    LEFT JOIN subscriptions s ON s.plan_name = p.name AND s.status = 'active'
    GROUP BY p.id
    ORDER BY active_count DESC LIMIT 6
");

// Gateway transaction summary
$gateway_summary = $db->fetchAll("
    SELECT gateway_name, COUNT(*) as txn_count, SUM(amount) as total_amount
    FROM automated_payments
    WHERE status = 'completed'
    GROUP BY gateway_name
    ORDER BY total_amount DESC
");$is_noc = isset($_GET['view']) && $_GET['view'] === 'noc';
$all_companies = $db->fetchAll("SELECT id, company_name FROM companies WHERE status = 'active' ORDER BY company_name ASC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard | <?= htmlspecialchars($settings['site_name'] ?? 'NUR LAB ISP') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <?php if (!empty($settings['favicon_path'])): ?>
        <link rel="icon" type="image/png" href="<?= function_exists('base_url') ? base_url($settings['favicon_path']) : '../' . htmlspecialchars($settings['favicon_path']) ?>?v=<?= time() ?>">
    <?php endif; ?>
    <?php
    if (file_exists($project_root . 'includes/pwa_tags.php')) {
        include $project_root . 'includes/pwa_tags.php';
    } elseif (file_exists($project_root . 'backup/includes/pwa_tags.php')) {
        include $project_root . 'backup/includes/pwa_tags.php';
    } elseif (file_exists(__DIR__ . '/../../includes/pwa_tags.php')) {
        include __DIR__ . '/../../includes/pwa_tags.php';
    }
    ?>
    <style>
        body { font-family: 'Inter', sans-serif; }
        h2, h3, h4, .stat-val { font-family: 'Outfit', sans-serif; }

        /* ── Header ── */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            gap: 16px;
            flex-wrap: wrap;
        }
        .dash-header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .glowing-greeting {
            background: linear-gradient(135deg, #ffffff 0%, #a5b4fc 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
        }
        .live-clock-card {
            background: linear-gradient(135deg, rgba(99,102,241,0.1) 0%, rgba(168,85,247,0.05) 100%);
            border: 1px solid rgba(99,102,241,0.25);
            padding: 10px 16px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 4px 15px rgba(99,102,241,0.05);
            white-space: nowrap;
        }


        /* ── Stat Cards ── */
        .dash-stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 16px;
            margin-top: 20px;
        }

        .stat-card-premium {
            background: linear-gradient(135deg, rgba(255,255,255,0.03), rgba(255,255,255,0.01)) padding-box,
                        linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.02)) border-box;
            border: 1px solid transparent;
            padding: 20px;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            transition: all 0.35s cubic-bezier(0.4,0,0.2,1);
            box-shadow: 0 10px 30px -10px rgba(0,0,0,0.5);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
        }
        .stat-card-premium::before {
            content: '';
            position: absolute;
            top: -30px; right: -30px;
            width: 120px; height: 120px;
            background: radial-gradient(circle, var(--accent-color, #6366f1) 0%, transparent 70%);
            opacity: 0.15;
            filter: blur(10px);
            pointer-events: none;
            transition: all 0.35s ease;
        }
        .stat-card-premium:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px -10px rgba(0,0,0,0.6), 0 0 15px rgba(99,102,241,0.08);
            background: linear-gradient(135deg, rgba(255,255,255,0.04), rgba(255,255,255,0.01)) padding-box,
                        linear-gradient(135deg, var(--accent-color, #6366f1), rgba(255,255,255,0.05)) border-box;
        }
        .stat-card-premium:hover::before { transform: scale(1.4); opacity: 0.25; }
        .icon-box {
            width: 44px; height: 44px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 17px;
            background: rgba(255,255,255,0.02);
            border: 1px solid rgba(255,255,255,0.05);
            color: var(--accent-color, #6366f1);
            transition: all 0.3s ease;
            flex-shrink: 0;
        }
        .stat-card-premium:hover .icon-box {
            background: var(--accent-color, #6366f1);
            color: #fff;
            box-shadow: 0 0 15px var(--accent-color, #6366f1);
            border-color: transparent;
        }

        /* ── Main 2-col Layout ── */
        .dash-main-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-top: 28px;
        }

        /* ── Tables ── */
        .glass-table-container {
            background: rgba(15,23,42,0.5);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 22px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.2);
            margin-bottom: 22px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            max-width: 100%;
        }
        .table-scroll-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            max-width: 100%;
        }
        table {
            border-collapse: separate;
            border-spacing: 0 7px;
            width: 100%;
            min-width: 460px;
        }
        tr { background: rgba(255,255,255,0.02); transition: all 0.2s ease; }
        tr:hover { background: rgba(255,255,255,0.04); }
        th {
            background: transparent !important;
            border-bottom: 1px solid rgba(255,255,255,0.05) !important;
            padding: 10px 16px !important;
            color: #94a3b8;
            font-size: 12px;
            font-weight: 600;
            text-align: left;
            white-space: nowrap;
        }
        td {
            padding: 14px 16px !important;
            border: none !important;
        }
        td:first-child { border-top-left-radius: 10px; border-bottom-left-radius: 10px; }
        td:last-child { border-top-right-radius: 10px; border-bottom-right-radius: 10px; }

        .action-edit-btn {
            width: 34px; height: 34px;
            border-radius: 9px;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.05);
            display: inline-flex; align-items: center; justify-content: center;
            color: var(--text-muted);
            transition: all 0.2s;
            text-decoration: none;
        }
        .action-edit-btn:hover {
            background: rgba(99,102,241,0.2);
            border-color: rgba(99,102,241,0.4);
            color: white; transform: scale(1.05);
        }

        /* ── Widgets ── */
        .widget-box {
            background: rgba(15,23,42,0.4);
            border: 1px solid rgba(255,255,255,0.05);
            border-radius: 18px;
            padding: 18px;
            margin-bottom: 18px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .widget-title {
            font-size: 14px; font-weight: 700;
            margin: 0 0 14px 0; color: #fff;
            display: flex; align-items: center; gap: 8px;
            border-bottom: 1px solid rgba(255,255,255,0.03);
            padding-bottom: 10px;
        }
        .info-row {
            display: flex; justify-content: space-between; align-items: center;
            padding: 8px 0; font-size: 13px;
            border-bottom: 1px dashed rgba(255,255,255,0.03);
        }
        .info-row:last-child { border-bottom: none; }

        /* ── Sub grids ── */
        .dash-domain-tickets {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }
        .dash-three-col {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 18px;
        }
        .dash-pkg-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 14px;
        }

        /* ════════════════════════════
           RESPONSIVE BREAKPOINTS
        ════════════════════════════ */

        /* Tablet ≤1100px */
        @media (max-width: 1100px) {
            .dash-stats-grid { grid-template-columns: repeat(3, 1fr); gap: 12px; }
            .dash-main-layout { grid-template-columns: 1fr; }
            .dash-three-col { grid-template-columns: 1fr 1fr; }
        }

        /* Mobile ≤768px */
        @media (max-width: 768px) {
            .dashboard-header { flex-direction: column; align-items: stretch; gap: 12px; }
            .dash-header-actions { flex-wrap: wrap; width: 100%; }

            /* Clock card — keep text on one line */
            .live-clock-card {
                white-space: nowrap !important;
            }
            #liveClock { font-size: 13px !important; }

            /* Stats — 2 columns, min-width:0 to prevent grid blowout */
            .dash-stats-grid {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 10px !important;
            }
            .dash-stats-grid > * { min-width: 0; }
            .stat-card-premium { padding: 14px !important; }
            .stat-val { font-size: 22px !important; }

            /* Main layouts stack */
            .dash-main-layout { grid-template-columns: 1fr !important; gap: 14px !important; }
            .dash-main-layout > * { min-width: 0; }
            .dash-domain-tickets { grid-template-columns: 1fr !important; gap: 14px !important; }
            .dash-three-col { grid-template-columns: 1fr !important; gap: 14px !important; }

            /* Section header rows — must wrap on small screens */
            .glass-table-container > div:first-child,
            .glass-table-container > div[style*="flex"] {
                flex-wrap: wrap !important;
                gap: 8px !important;
                min-width: 0 !important;
            }
            .glass-table-container h3 {
                font-size: 14px !important;
                min-width: 0;
                flex: 1;
            }

            /* Tables scroll inside container */
            .glass-table-container {
                padding: 12px !important;
                border-radius: 14px !important;
            }
            .table-scroll-wrap { overflow-x: auto; }
            table { min-width: 340px !important; font-size: 12px; }
            td { padding: 10px 10px !important; font-size: 12px !important; }
            th { padding: 8px 10px !important; font-size: 11px !important; white-space: nowrap; }

            .widget-box { padding: 14px !important; border-radius: 14px !important; }
            h2.glowing-greeting { font-size: 20px !important; }

            canvas#revenueChart { max-height: 200px !important; width: 100% !important; }
            .profile-email { display: none !important; }
        }

        /* Small mobile ≤480px */
        @media (max-width: 480px) {
            .dash-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; }
            .stat-card-premium { padding: 11px !important; }
            .stat-val { font-size: 18px !important; }
            .icon-box { width: 32px !important; height: 32px !important; font-size: 13px !important; }

            .glass-table-container { padding: 10px !important; }
            table { min-width: 280px !important; font-size: 11px; }
            td { padding: 8px 8px !important; font-size: 11px !important; }
            th { padding: 6px 8px !important; font-size: 10px !important; }

            .dash-pkg-grid { grid-template-columns: repeat(2, 1fr) !important; }
            .live-clock-card { padding: 8px 10px !important; }
            #liveClock { font-size: 10px !important; }
            h2.glowing-greeting { font-size: 17px !important; }

            canvas#revenueChart { max-height: 150px !important; }
        }

        /* NOC Widescreen Fullscreen Overlay */
        .noc-fullscreen-card {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            z-index: 99999 !important;
            background: #0b0f19 !important;
            margin: 0 !important;
            border-radius: 0 !important;
            padding: 20px !important;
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
        <!-- Dashboard Header -->
        <header class="dashboard-header">
            <div>
                <h2 style="font-size: 28px; margin: 0;" class="glowing-greeting">Dashboard Overview</h2>
            </div>
            <div class="dash-header-actions">
                <!-- Live NTP Synced Clock -->
                <div class="live-clock-card" style="display: inline-flex; align-items: center; gap: 10px; background: rgba(15, 23, 42, 0.6); padding: 8px 16px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.08);">
                    <div style="background: #10b981; border-radius: 50%; width: 8px; height: 8px; min-width: 8px; box-shadow: 0 0 10px #10b981; animation: pulse 2s infinite; flex-shrink: 0;"></div>
                    <div>
                        <div id="liveClock" style="font-weight: 700; font-size: 15px; color: #fff; font-family: monospace; line-height: 1.2;"><?= date('d M Y, h:i:s A', time() + $ntp_offset) ?></div>
                        <div style="font-size: 10px; color: #10b981; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; line-height: 1.2; margin-top: 2px;">ISP Software Time</div>
                    </div>
                </div>

                <a href="../index.php" target="_blank" title="Visit Site" style="display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; background: rgba(99, 102, 241, 0.15); border: 1px solid rgba(99, 102, 241, 0.3); color: #a5b4fc; border-radius: 12px; font-size: 16px; text-decoration: none; transition: 0.3s;" onmouseover="this.style.background='#6366f1'; this.style.color='white'; this.style.transform='scale(1.05)';" onmouseout="this.style.background='rgba(99, 102, 241, 0.15)'; this.style.color='#a5b4fc'; this.style.transform='scale(1)';">
                    <i class="fas fa-external-link-alt"></i>
                </a>

                <a href="settings.php?tab=profile" style="display: flex; gap: 12px; align-items: center; text-decoration: none; color: inherit; background: rgba(255,255,255,0.02); padding: 8px 16px; border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='rgba(255,255,255,0.02)'">
                    <div style="text-align: right;">
                        <p style="font-weight: 600; font-size: 13px; margin: 0; color: #fff;">
                            <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Super Admin') ?>
                        </p>
                        <p class="profile-email" style="color: var(--text-muted); font-size: 11px; margin: 2px 0 0 0;">
                            <?= htmlspecialchars($_SESSION['admin_email'] ?? 'admin@nurlab.isp') ?>
                        </p>
                    </div>
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(99, 102, 241, 0.15); display: flex; align-items: center; justify-content: center; border: 1px solid rgba(99, 102, 241, 0.3);">
                        <i class="fas fa-user-shield" style="color: #a5b4fc; font-size: 15px;"></i>
                    </div>
                </a>
            </div>
        </header>
        <!-- Stats Grid -->
        <section class="dash-stats-grid">
            <!-- Card 1 -->
            <div class="stat-card-premium" style="--accent-color: #3b82f6;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                    <p style="color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase; margin: 0; letter-spacing: 0.5px;">Total Companies</p>
                    <div class="icon-box" style="background: rgba(59, 130, 246, 0.1); border-color: rgba(59, 130, 246, 0.2); color: #3b82f6;"><i class="fas fa-building"></i></div>
                </div>
                <h2 class="stat-val" style="font-size: 34px; font-weight: 800; margin: 0 0 5px 0; color: #fff;"><?= $total_companies ?></h2>
                <span style="color: #3b82f6; font-size: 12px; font-weight: 600;"><i class="fas fa-network-wired"></i> Registered tenants</span>
            </div>

            <!-- Card 2 -->
            <div class="stat-card-premium" style="--accent-color: #10b981;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                    <p style="color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase; margin: 0; letter-spacing: 0.5px;">Active Subscriptions</p>
                    <div class="icon-box" style="background: rgba(16, 185, 129, 0.1); border-color: rgba(16, 185, 129, 0.2); color: #10b981;"><i class="fas fa-toggle-on"></i></div>
                </div>
                <h2 class="stat-val" style="font-size: 34px; font-weight: 800; margin: 0 0 5px 0; color: #fff;"><?= $active_subs ?></h2>
                <span style="color: #10b981; font-size: 12px; font-weight: 600;"><i class="fas fa-check-circle"></i> Active licenses</span>
            </div>

            <!-- Card 3 -->
            <div class="stat-card-premium" style="--accent-color: #f59e0b;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                    <p style="color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase; margin: 0; letter-spacing: 0.5px;">Monthly Revenue</p>
                    <div class="icon-box" style="background: rgba(245, 158, 11, 0.1); border-color: rgba(245, 158, 11, 0.2); color: #f59e0b;"><i class="fas fa-chart-line"></i></div>
                </div>
                <h2 class="stat-val" style="font-size: 34px; font-weight: 800; margin: 0 0 5px 0; color: #fff;">৳ <?= number_format($monthly_rev, 0) ?></h2>
                <span style="color: #f59e0b; font-size: 12px; font-weight: 600;"><i class="fas fa-calendar-alt"></i> Current month</span>
            </div>

            <!-- Card 4 -->
            <div class="stat-card-premium" style="--accent-color: #8b5cf6;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                    <p style="color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase; margin: 0; letter-spacing: 0.5px;">Platform Earnings</p>
                    <div class="icon-box" style="background: rgba(139, 92, 246, 0.1); border-color: rgba(139, 92, 246, 0.2); color: #8b5cf6;"><i class="fas fa-wallet"></i></div>
                </div>
                <h2 class="stat-val" style="font-size: 34px; font-weight: 800; margin: 0 0 5px 0; color: #8b5cf6;">৳ <?= number_format($platform_earnings, 0) ?></h2>
                <span style="color: #a78bfa; font-size: 12px; font-weight: 600;"><i class="fas fa-calculator"></i> Total platform net profit</span>
            </div>

            <!-- Card 5 -->
            <div class="stat-card-premium" style="--accent-color: #ec4899;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                    <p style="color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase; margin: 0; letter-spacing: 0.5px;">Total End Users</p>
                    <div class="icon-box" style="background: rgba(236, 72, 153, 0.1); border-color: rgba(236, 72, 153, 0.2); color: #ec4899;"><i class="fas fa-users-cog"></i></div>
                </div>
                <h2 class="stat-val" style="font-size: 34px; font-weight: 800; margin: 0 0 5px 0; color: #fff;"><?= $total_users ?></h2>
                <span style="color: #ec4899; font-size: 12px; font-weight: 600;"><i class="fas fa-users"></i> Active consumers</span>
            </div>
        </section>

        <!-- Main Layout Split -->
        <div class="dash-main-layout">
            <!-- Left Side: Lists -->
            <div>
                <!-- Recent Companies Table -->
                <section class="glass-table-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 style="font-size: 18px; font-weight: 700; margin: 0; color: #fff;"><i class="fas fa-building" style="color: #3b82f6; margin-right: 8px;"></i>Recently Registered Tenants</h3>
                        <a href="<?= function_exists('base_url') ? base_url('admin/companies.php?action=add') : 'companies.php?action=add' ?>" style="padding: 8px 16px; background: #3b82f6; border: none; border-radius: 10px; color: white; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; transition: 0.2s;" onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#3b82f6'">
                            <i class="fas fa-plus"></i> Add Tenant
                        </a>
                    </div>
                    <div class="table-scroll-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th style="text-align: left; padding: 12px 20px; color: #94a3b8; font-weight: 600; font-size: 12px;">Company Name</th>
                                    <th style="text-align: left; padding: 12px 20px; color: #94a3b8; font-weight: 600; font-size: 12px;">Contact Email</th>
                                    <th style="text-align: left; padding: 12px 20px; color: #94a3b8; font-weight: 600; font-size: 12px;">Status</th>
                                    <th style="text-align: center; padding: 12px 20px; color: #94a3b8; font-weight: 600; font-size: 12px; width: 80px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($companies) > 0): ?>
                                    <?php foreach ($companies as $comp): ?>
                                        <tr>
                                            <td style="font-weight: 600; color: #fff;">
                                                <?= htmlspecialchars($comp['company_name']) ?>
                                            </td>
                                            <td style="color: var(--text-muted); font-size: 13px;">
                                                <?= htmlspecialchars($comp['email']) ?>
                                            </td>
                                            <td>
                                                <span class="status-badge <?= $comp['status'] == 'active' ? 'status-online' : 'status-offline' ?>" style="font-size: 10px; padding: 4px 10px; border-radius: 6px; font-weight: 700; text-transform: uppercase;">
                                                    <?= ucfirst($comp['status']) ?>
                                                </span>
                                            </td>
                                            <td style="text-align: center;">
                                                <a href="<?= function_exists('base_url') ? base_url('admin/companies.php?edit=' . $comp['id']) : 'companies.php?edit=' . $comp['id'] ?>" class="action-edit-btn" title="Edit Company">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 30px !important;">
                                            No companies found. Create a tenant to get started.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Recent Payments Log -->
                <section class="glass-table-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 style="font-size: 18px; font-weight: 700; margin: 0; color: #fff;"><i class="fas fa-history" style="color: #f59e0b; margin-right: 8px;"></i>Recent Transactions</h3>
                        <a href="earnings.php" style="color: #6366f1; font-size: 12px; font-weight: 600; text-decoration: none;">View All Log</a>
                    </div>
                    <div class="table-scroll-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th style="text-align: left; padding: 12px 20px; color: #94a3b8; font-weight: 600; font-size: 12px;">Company / Tenant</th>
                                    <th style="text-align: left; padding: 12px 20px; color: #94a3b8; font-weight: 600; font-size: 12px;">Type</th>
                                    <th style="text-align: left; padding: 12px 20px; color: #94a3b8; font-weight: 600; font-size: 12px;">Amount</th>
                                    <th style="text-align: left; padding: 12px 20px; color: #94a3b8; font-weight: 600; font-size: 12px;">Gateway</th>
                                    <th style="text-align: left; padding: 12px 20px; color: #94a3b8; font-weight: 600; font-size: 12px;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($recent_payments) > 0): ?>
                                    <?php foreach ($recent_payments as $payment): ?>
                                        <tr>
                                            <td style="font-weight: 600; color: #fff;">
                                                <?= htmlspecialchars($payment['company_name'] ?? 'System / Anonymous') ?>
                                            </td>
                                            <td style="color: var(--text-muted); font-size: 13px; text-transform: capitalize;">
                                                <?= str_replace('_', ' ', htmlspecialchars($payment['payment_type'])) ?>
                                            </td>
                                            <td style="font-weight: 700; color: #fff;">
                                                ৳<?= number_format($payment['amount'], 2) ?>
                                            </td>
                                            <td style="color: var(--text-muted); font-size: 13px; text-transform: uppercase;">
                                                <?= htmlspecialchars($payment['gateway_name'] ?? 'N/A') ?>
                                            </td>
                                            <td>
                                                <span class="status-badge <?= $payment['status'] == 'completed' ? 'status-online' : 'status-offline' ?>" style="font-size: 10px; padding: 4px 10px; border-radius: 6px; font-weight: 700; text-transform: uppercase;">
                                                    <?= ucfirst($payment['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 30px !important;">
                                            No automated payment history found.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Pending Domain Requests & Recent Support Tickets Split -->
                <div class="dash-domain-tickets">
                    <!-- Pending Domain Requests -->
                    <section class="glass-table-container" style="margin-bottom: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h3 style="font-size: 16px; font-weight: 700; margin: 0; color: #fff;"><i class="fas fa-globe" style="color: #3b82f6; margin-right: 8px;"></i>Domain Requests</h3>
                            <a href="domain_requests.php" style="color: #6366f1; font-size: 11px; font-weight: 600; text-decoration: none;">View All</a>
                        </div>
                        <div class="table-scroll-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="text-align: left; padding: 10px 12px; color: #94a3b8; font-weight: 600; font-size: 11px;">Domain / Company</th>
                                        <th style="text-align: center; padding: 10px 12px; color: #94a3b8; font-weight: 600; font-size: 11px; width: 60px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($pending_domains) > 0): ?>
                                        <?php foreach ($pending_domains as $req): ?>
                                            <tr>
                                                <td style="padding: 10px 12px !important;">
                                                    <div style="font-weight: 600; color: #fff; font-size: 13px;"><?= htmlspecialchars($req['requested_domain']) ?></div>
                                                    <div style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($req['company_name']) ?></div>
                                                </td>
                                                <td style="text-align: center; padding: 10px 12px !important;">
                                                    <a href="domain_requests.php" class="action-edit-btn" style="width: 30px; height: 30px; border-radius: 8px;" title="Review Request">
                                                        <i class="fas fa-eye" style="font-size: 11px;"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="2" style="text-align: center; color: var(--text-muted); padding: 20px !important; font-size: 12px;">
                                                No pending domain requests.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <!-- Recent Support Tickets -->
                    <section class="glass-table-container" style="margin-bottom: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h3 style="font-size: 16px; font-weight: 700; margin: 0; color: #fff;"><i class="fas fa-ticket-alt" style="color: #ec4899; margin-right: 8px;"></i>Support Tickets</h3>
                            <a href="support_tickets.php" style="color: #6366f1; font-size: 11px; font-weight: 600; text-decoration: none;">View All</a>
                        </div>
                        <div class="table-scroll-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="text-align: left; padding: 10px 12px; color: #94a3b8; font-weight: 600; font-size: 11px;">Subject / Company</th>
                                        <th style="text-align: center; padding: 10px 12px; color: #94a3b8; font-weight: 600; font-size: 11px; width: 60px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($recent_tickets) > 0): ?>
                                        <?php foreach ($recent_tickets as $ticket): ?>
                                            <tr>
                                                <td style="padding: 10px 12px !important;">
                                                    <div style="font-weight: 600; color: #fff; font-size: 13px; max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars($ticket['subject']) ?></div>
                                                    <div style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($ticket['company_name']) ?></div>
                                                </td>
                                                <td style="text-align: center; padding: 10px 12px !important;">
                                                    <a href="support_view.php?id=<?= $ticket['id'] ?>" class="action-edit-btn" style="width: 30px; height: 30px; border-radius: 8px;" title="View Ticket">
                                                        <i class="fas fa-reply" style="font-size: 11px;"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="2" style="text-align: center; color: var(--text-muted); padding: 20px !important; font-size: 12px;">
                                                No support tickets found.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </div>

            <!-- Right Side: Widgets -->
            <div>
                <!-- System & Cron Health -->
                <div class="widget-box">
                    <h4 class="widget-title"><i class="fas fa-heartbeat" style="color: #ec4899;"></i>System Health Status</h4>
                    
                    <div class="info-row">
                        <span style="color: var(--text-muted);">Background Cron Status</span>
                        <span style="font-weight: 700; color: <?= $cron_color ?>;"><i class="fas fa-circle" style="font-size: 10px; margin-right: 5px;"></i><?= $cron_status ?></span>
                    </div>
                    <div class="info-row">
                        <span style="color: var(--text-muted);">Last Cron Pulse</span>
                        <span style="font-weight: 600; color: #fff;"><?= $last_cron_run ?></span>
                    </div>
                    <div class="info-row">
                        <span style="color: var(--text-muted);">NTP Sync Server</span>
                        <span style="font-weight: 600; color: #fff;"><?= htmlspecialchars($settings['ntp_server'] ?? 'Default') ?></span>
                    </div>
                    <div class="info-row">
                        <span style="color: var(--text-muted);">NTP Time Offset</span>
                        <span style="font-weight: 600; color: #10b981;"><?= $ntp_offset ?>s</span>
                    </div>
                </div>

                <!-- Active License Subscriptions -->
                <div class="widget-box">
                    <h4 class="widget-title"><i class="fas fa-key" style="color: #10b981;"></i>Active Subscriptions</h4>
                    <?php if (count($active_subscriptions) > 0): ?>
                        <?php foreach ($active_subscriptions as $sub): ?>
                            <div style="padding: 10px 0; border-bottom: 1px solid rgba(255, 255, 255, 0.03);">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                    <strong style="color: #fff; font-size: 13px;"><?= htmlspecialchars($sub['company_name']) ?></strong>
                                    <span style="font-size: 11px; background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 2px 6px; border-radius: 4px;"><?= htmlspecialchars($sub['plan_name']) ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--text-muted);">
                                    <span>Expiry: <?= date('M d, Y', strtotime($sub['end_date'])) ?></span>
                                    <span>৳<?= number_format($sub['price'], 0) ?>/mo</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="font-size: 12px; color: var(--text-muted); text-align: center; padding: 15px 0;">No active subscriptions.</div>
                    <?php endif; ?>
                </div>

                <!-- Quick Server Info -->
                <div class="widget-box">
                    <h4 class="widget-title"><i class="fas fa-server" style="color: #8b5cf6;"></i>Quick Server Info</h4>
                    <div class="info-row">
                        <span style="color: var(--text-muted);">PHP Version</span>
                        <span style="font-weight: 600; color: #fff;"><?= PHP_VERSION ?></span>
                    </div>
                    <div class="info-row">
                        <span style="color: var(--text-muted);">Database Size</span>
                        <span style="font-weight: 600; color: #fff;"><?= $db_size ?></span>
                    </div>
                    <div class="info-row">
                        <span style="color: var(--text-muted);">PHP Memory Allocated</span>
                        <span style="font-weight: 600; color: #fff;"><?= $memory_usage ?></span>
                    </div>
                    <div class="info-row">
                        <span style="color: var(--text-muted);">Server OS</span>
                        <span style="font-weight: 600; color: #fff; text-transform: uppercase;"><?= PHP_OS ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ====== NEW SECTION: Revenue Chart + Expiring Subs + Top Companies + Packages + Gateways ====== -->

        <!-- Revenue Chart (full width) -->
        <section class="glass-table-container" style="margin-top: 25px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="font-size: 18px; font-weight: 700; margin: 0; color: #fff;"><i class="fas fa-chart-bar" style="color: #6366f1; margin-right: 8px;"></i>Monthly Revenue — Last 6 Months</h3>
                <span style="font-size: 12px; color: var(--text-muted); background: rgba(99,102,241,0.08); padding: 4px 12px; border-radius: 8px; border: 1px solid rgba(99,102,241,0.15);">Completed Payments Only</span>
            </div>
            <canvas id="revenueChart" height="90"></canvas>
        </section>

        <!-- Three column row -->
        <div class="dash-three-col">

            <!-- Expiring Subscriptions Alert -->
            <div class="widget-box">
                <h4 class="widget-title"><i class="fas fa-exclamation-triangle" style="color: #f59e0b;"></i>⚠ Expiring in 7 Days</h4>
                <?php if (count($expiring_subs) > 0): ?>
                    <?php foreach ($expiring_subs as $sub): ?>
                        <?php
                            $days_left = (int)ceil((strtotime($sub['end_date']) - time()) / 86400);
                            $badge_color = $days_left <= 2 ? '#ef4444' : '#f59e0b';
                        ?>
                        <div style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.03);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 3px;">
                                <strong style="color: #fff; font-size: 13px;"><?= htmlspecialchars($sub['company_name']) ?></strong>
                                <span style="font-size: 10px; background: <?= $badge_color ?>22; color: <?= $badge_color ?>; padding: 2px 7px; border-radius: 5px; font-weight: 700;"><?= $days_left ?>d left</span>
                            </div>
                            <div style="font-size: 11px; color: var(--text-muted);">
                                <?= htmlspecialchars($sub['plan_name']) ?> &bull; Expires <?= date('M d, Y', strtotime($sub['end_date'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 25px 0; color: var(--text-muted); font-size: 13px;">
                        <i class="fas fa-check-circle" style="font-size: 28px; color: #10b981; margin-bottom: 10px; display: block;"></i>
                        All subscriptions are healthy!
                    </div>
                <?php endif; ?>
            </div>

            <!-- Top Companies by Revenue -->
            <div class="widget-box">
                <h4 class="widget-title"><i class="fas fa-trophy" style="color: #f59e0b;"></i>Top Tenants by Revenue</h4>
                <?php
                    $max_rev = count($top_companies) > 0 ? max(array_column($top_companies, 'total_rev')) : 1;
                    $rank_colors = ['#f59e0b', '#94a3b8', '#cd7f32', '#6366f1', '#10b981'];
                    foreach ($top_companies as $i => $tc):
                        $bar_pct = $max_rev > 0 ? round(($tc['total_rev'] / $max_rev) * 100) : 0;
                ?>
                    <div style="padding: 8px 0;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span style="font-size: 11px; font-weight: 800; color: <?= $rank_colors[$i] ?>;">#<?= $i + 1 ?></span>
                                <span style="color: #fff; font-size: 13px; font-weight: 600;"><?= htmlspecialchars($tc['company_name']) ?></span>
                            </div>
                            <span style="color: #fff; font-weight: 700; font-size: 13px;">৳<?= number_format($tc['total_rev'], 0) ?></span>
                        </div>
                        <div style="height: 4px; background: rgba(255,255,255,0.05); border-radius: 3px; overflow: hidden;">
                            <div style="height: 100%; width: <?= $bar_pct ?>%; background: linear-gradient(90deg, <?= $rank_colors[$i] ?>, <?= $rank_colors[$i] ?>88); border-radius: 3px; transition: width 1s ease;"></div>
                        </div>
                        <div style="font-size: 10px; color: var(--text-muted); margin-top: 2px;"><?= $tc['txn_count'] ?> transactions</div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($top_companies)): ?>
                    <div style="text-align: center; color: var(--text-muted); font-size: 12px; padding: 15px 0;">No revenue data yet.</div>
                <?php endif; ?>
            </div>

            <!-- Gateway Transaction Summary -->
            <div class="widget-box">
                <h4 class="widget-title"><i class="fas fa-credit-card" style="color: #3b82f6;"></i>Gateway Summary</h4>
                <?php
                    $gw_colors = ['#10b981', '#6366f1', '#f59e0b', '#ec4899', '#3b82f6'];
                    $gw_icons = [
                        'bkash' => 'fa-mobile-alt', 'nagad' => 'fa-wallet', 'nurlabpay' => 'fa-code',
                        'uddoktapay' => 'fa-link', 'piprapay' => 'fa-paper-plane', 'sslcommerz' => 'fa-shield-alt',
                        'aamarpay' => 'fa-star'
                    ];
                    foreach ($gateway_summary as $gi => $gw):
                        $color = $gw_colors[$gi % count($gw_colors)];
                        $icon = $gw_icons[strtolower($gw['gateway_name'])] ?? 'fa-exchange-alt';
                ?>
                    <div class="info-row">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div style="width: 28px; height: 28px; border-radius: 8px; background: <?= $color ?>22; display: flex; align-items: center; justify-content: center;">
                                <i class="fas <?= $icon ?>" style="color: <?= $color ?>; font-size: 11px;"></i>
                            </div>
                            <span style="color: #fff; font-weight: 600; font-size: 13px; text-transform: capitalize;"><?= htmlspecialchars($gw['gateway_name']) ?></span>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 13px; font-weight: 700; color: <?= $color ?>;">৳<?= number_format($gw['total_amount'], 0) ?></div>
                            <div style="font-size: 10px; color: var(--text-muted);"><?= $gw['txn_count'] ?> txns</div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($gateway_summary)): ?>
                    <div style="text-align: center; color: var(--text-muted); font-size: 12px; padding: 15px 0;">No gateway data yet.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Package Overview (full width) -->
        <section class="glass-table-container" style="margin-top: 20px; margin-bottom: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="font-size: 18px; font-weight: 700; margin: 0; color: #fff;"><i class="fas fa-box-open" style="color: #10b981; margin-right: 8px;"></i>Package / Plan Overview</h3>
                <a href="packages.php" style="color: #6366f1; font-size: 12px; font-weight: 600; text-decoration: none;">Manage Plans</a>
            </div>
            <div class="dash-pkg-grid">
                <?php if (count($package_overview) > 0): ?>
                    <?php
                        $pkg_colors = ['#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#14b8a6'];
                        foreach ($package_overview as $pi => $pkg):
                            $pc = $pkg_colors[$pi % count($pkg_colors)];
                    ?>
                    <div style="background: linear-gradient(135deg, rgba(255,255,255,0.03) 0%, rgba(255,255,255,0.01) 100%) padding-box, linear-gradient(135deg, <?= $pc ?>44 0%, rgba(255,255,255,0.02) 100%) border-box; border: 1px solid transparent; border-radius: 14px; padding: 16px; text-align: center; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'">
                        <div style="font-size: 26px; font-weight: 800; color: <?= $pc ?>; margin-bottom: 4px;"><?= $pkg['active_count'] ?></div>
                        <div style="font-size: 13px; font-weight: 600; color: #fff; margin-bottom: 3px;"><?= htmlspecialchars($pkg['pkg_name']) ?></div>
                        <div style="font-size: 11px; color: var(--text-muted);">৳<?= number_format($pkg['price'], 0) ?>/mo</div>
                        <div style="font-size: 10px; margin-top: 6px; color: <?= $pc ?>; font-weight: 700;"><?= $pkg['active_count'] > 0 ? 'Active Tenants' : 'No Active Tenant' ?></div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; color: var(--text-muted); padding: 30px;">No packages created yet. <a href="packages.php" style="color: #6366f1;">Create your first plan</a></div>
                <?php endif; ?>
        </section>

    </main>



    <!-- JS NTP-Synced Clock Handler -->
    <script>
        const ntpOffsetSeconds = <?= $ntp_offset ?>;
        
        function updateNTPClock() {
            // Get current local system time + offset
            const targetTimeMs = Date.now() + (ntpOffsetSeconds * 1000);
            const targetDate = new Date(targetTimeMs);
            
            // Format options
            const options = {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            };
            
            // Render
            document.getElementById('liveClock').textContent = targetDate.toLocaleString('en-US', options);
        }

        // Initialize live clock
        updateNTPClock();
        setInterval(updateNTPClock, 1000);

        // Revenue Bar Chart
        const ctx = document.getElementById('revenueChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($chart_labels) ?>,
                    datasets: [{
                        label: 'Revenue (৳)',
                        data: <?= json_encode($chart_data) ?>,
                        backgroundColor: [
                            'rgba(99,102,241,0.7)', 'rgba(99,102,241,0.7)',
                            'rgba(99,102,241,0.7)', 'rgba(99,102,241,0.7)',
                            'rgba(99,102,241,0.7)', 'rgba(139,92,246,0.9)'
                        ],
                        borderColor: [
                            '#6366f1','#6366f1','#6366f1','#6366f1','#6366f1','#8b5cf6'
                        ],
                        borderWidth: 2,
                        borderRadius: 10,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(15,23,42,0.95)',
                            titleColor: '#a5b4fc',
                            bodyColor: '#fff',
                            borderColor: 'rgba(99,102,241,0.3)',
                            borderWidth: 1,
                            padding: 12,
                            callbacks: {
                                label: function(ctx) {
                                    return ' ৳' + ctx.parsed.y.toLocaleString();
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { color: 'rgba(255,255,255,0.04)' },
                            ticks: { color: '#94a3b8', font: { family: 'Inter', size: 12 } },
                            border: { color: 'rgba(255,255,255,0.04)' }
                        },
                        y: {
                            grid: { color: 'rgba(255,255,255,0.04)' },
                            ticks: {
                                color: '#94a3b8',
                                font: { family: 'Inter', size: 12 },
                                callback: val => '৳' + val.toLocaleString()
                            },
                            border: { color: 'rgba(255,255,255,0.04)' }
                        }
                    }
                }
            });
        // Instant Navigation Switch for Dashboard Links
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