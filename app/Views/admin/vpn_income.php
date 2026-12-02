<?php
// admin/vpn_income.php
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
$active_page = 'vpn_income';
$header_title = 'VPN Earnings & Ledger';
$header_subtitle = 'Track cash inflows and plan sales';

// Handle transaction deletion
if (isset($_GET['delete_tx']) && isset($_GET['type'])) {
    $del_id = (int)$_GET['delete_tx'];
    $del_type = $_GET['type'];
    $tab = $_GET['tab'] ?? 'inflow';
    
    if ($del_type === 'deposit') {
        $stmt = $db->prepare("DELETE FROM vpn_wallet_transactions WHERE id = ?");
        $stmt->execute([$del_id]);
    } elseif ($del_type === 'direct_sale' || $del_type === 'package_sale') {
        $stmt = $db->prepare("DELETE FROM vpn_payments WHERE id = ?");
        $stmt->execute([$del_id]);
    }
    
    header("Location: " . (function_exists('base_url') ? base_url("admin/vpn/income?tab=" . urlencode($tab) . "&msg=" . urlencode("Transaction deleted successfully.")) : "vpn_income.php?tab=" . urlencode($tab) . "&msg=" . urlencode("Transaction deleted successfully.")));
    exit;
}

$settings_rows = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Helpers
function getPeriodLabel($period, $month) {
    if (!empty($month)) {
        return date('F', mktime(0, 0, 0, $month, 10));
    }
    switch ($period) {
        case 'today': return 'Today';
        case 'yesterday': return 'Yesterday';
        case 'this_month': return 'This Month';
        case 'last_month': return 'Last Month';
        case 'this_year': return 'This Year';
        case 'last_year': return 'Last Year';
        case 'custom': return 'Custom Range';
        default: return 'Lifetime';
    }
}

// Dispatch actions
$active_tab = $_GET['tab'] ?? 'inflow';
$search = $_GET['search'] ?? '';
$period = $_GET['period'] ?? '';
$month = $_GET['month'] ?? '';
$date_start = $_GET['date_start'] ?? '';
$date_end = $_GET['date_end'] ?? '';

if (!empty($month)) {
    $month_val = (int)$month;
    $year_val = date('Y');
    $date_start = date("$year_val-" . sprintf('%02d', $month_val) . "-01");
    $date_end = date("$year_val-" . sprintf('%02d', $month_val) . "-t", strtotime($date_start));
    $period = '';
} elseif (!empty($period) && $period !== 'all' && $period !== 'custom') {
    $month = '';
    switch ($period) {
        case 'today':
            $date_start = date('Y-m-d');
            $date_end = date('Y-m-d');
            break;
        case 'yesterday':
            $date_start = date('Y-m-d', strtotime('-1 day'));
            $date_end = date('Y-m-d', strtotime('-1 day'));
            break;
        case 'this_month':
            $date_start = date('Y-m-01');
            $date_end = date('Y-m-t');
            break;
        case 'last_month':
            $date_start = date('Y-m-01', strtotime('last month'));
            $date_end = date('Y-m-t', strtotime('last month'));
            break;
        case 'this_year':
            $date_start = date('Y-01-01');
            $date_end = date('Y-12-31');
            break;
        case 'last_year':
            $date_start = date('Y-01-01', strtotime('-1 year'));
            $date_end = date('Y-12-31', strtotime('-1 year'));
            break;
        default:
            $period = 'all';
            break;
    }
} elseif (empty($period) && empty($month)) {
    if (!empty($date_start) || !empty($date_end)) {
        $period = 'custom';
    } else {
        $period = 'all';
    }
}

// 1. Inflows
$where_wt = ["wt.type = 'topup'"];
$where_p = ["p.status = 'COMPLETED'", "p.invoice_id NOT LIKE 'WALLET-%'"];
$params_wt = [];
$params_p = [];

if (!empty($search)) {
    $where_wt[] = "(c.name LIKE ? OR wt.invoice_id LIKE ? OR wt.description LIKE ?)";
    $params_wt[] = "%$search%"; $params_wt[] = "%$search%"; $params_wt[] = "%$search%";

    $where_p[] = "(c.name LIKE ? OR p.invoice_id LIKE ? OR p.package_name LIKE ?)";
    $params_p[] = "%$search%"; $params_p[] = "%$search%"; $params_p[] = "%$search%";
}
if (!empty($date_start)) {
    $where_wt[] = "wt.created_at >= ?"; $params_wt[] = $date_start . " 00:00:00";
    $where_p[] = "p.created_at >= ?"; $params_p[] = $date_start . " 00:00:00";
}
if (!empty($date_end)) {
    $where_wt[] = "wt.created_at <= ?"; $params_wt[] = $date_end . " 23:59:59";
    $where_p[] = "p.created_at <= ?"; $params_p[] = $date_end . " 23:59:59";
}

$sql_wt = "SELECT 'deposit' AS tx_type, wt.id AS tx_id, wt.amount, wt.description, wt.invoice_id, wt.created_at, c.name AS customer_name, c.phone AS customer_phone FROM vpn_wallet_transactions wt JOIN vpn_customers c ON wt.customer_id = c.id WHERE " . implode(' AND ', $where_wt);
$sql_p = "SELECT 'direct_sale' AS tx_type, p.id AS tx_id, p.amount, CONCAT('Direct Purchase: ', p.package_name) AS description, p.invoice_id, p.created_at, c.name AS customer_name, c.phone AS customer_phone FROM vpn_payments p JOIN vpn_customers c ON p.customer_id = c.id WHERE " . implode(' AND ', $where_p);
$sql_inflow = "($sql_wt) UNION ALL ($sql_p) ORDER BY created_at DESC";
$params_inflow = array_merge($params_wt, $params_p);

$stmt_inflow = $db->prepare($sql_inflow);
$stmt_inflow->execute($params_inflow);
$inflows = $stmt_inflow->fetchAll(PDO::FETCH_ASSOC);

// 2. Sales
$where_sales = ["p.status = 'COMPLETED'"];
$params_sales = [];
if (!empty($search)) {
    $where_sales[] = "(c.name LIKE ? OR p.invoice_id LIKE ? OR p.package_name LIKE ?)";
    $params_sales[] = "%$search%"; $params_sales[] = "%$search%"; $params_sales[] = "%$search%";
}
if (!empty($date_start)) {
    $where_sales[] = "p.created_at >= ?"; $params_sales[] = $date_start . " 00:00:00";
}
if (!empty($date_end)) {
    $where_sales[] = "p.created_at <= ?"; $params_sales[] = $date_end . " 23:59:59";
}
$sql_sales = "SELECT p.id AS sale_id, p.amount, p.invoice_id, p.package_name, p.created_at, c.name AS customer_name, c.phone AS customer_phone FROM vpn_payments p JOIN vpn_customers c ON p.customer_id = c.id WHERE " . implode(' AND ', $where_sales) . " ORDER BY p.created_at DESC";
$stmt_sales = $db->prepare($sql_sales);
$stmt_sales->execute($params_sales);
$sales = $stmt_sales->fetchAll(PDO::FETCH_ASSOC);

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=earnings_report_' . $active_tab . '_' . date('Ymd_His') . '.csv');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    if ($active_tab === 'inflow') {
        fputcsv($output, ['Date & Time', 'Type', 'Invoice/TX ID', 'Customer Name', 'Phone', 'Description', 'Amount']);
        foreach ($inflows as $row) {
            fputcsv($output, [$row['created_at'], $row['tx_type'] === 'deposit' ? 'Wallet Deposit' : 'Direct Purchase', $row['invoice_id'], $row['customer_name'], $row['customer_phone'], $row['description'], '৳' . number_format($row['amount'], 2)]);
        }
    } else {
        fputcsv($output, ['Date & Time', 'Sale ID', 'Invoice ID', 'Customer Name', 'Phone', 'Package Name', 'Amount']);
        foreach ($sales as $row) {
            fputcsv($output, [$row['created_at'], $row['sale_id'], $row['invoice_id'], $row['customer_name'], $row['customer_phone'], $row['package_name'], '৳' . number_format($row['amount'], 2)]);
        }
    }
    fclose($output);
    exit;
}

// Stats
$stats_where_wt = ["type = 'topup'"];
$stats_where_p = ["status = 'COMPLETED'", "invoice_id NOT LIKE 'WALLET-%'"];
$stats_where_sales = ["status = 'COMPLETED'"];
$stats_params_wt = []; $stats_params_p = []; $stats_params_sales = [];

if (!empty($date_start)) {
    $stats_where_wt[] = "created_at >= ?"; $stats_params_wt[] = $date_start . " 00:00:00";
    $stats_where_p[] = "created_at >= ?"; $stats_params_p[] = $date_start . " 00:00:00";
    $stats_where_sales[] = "created_at >= ?"; $stats_params_sales[] = $date_start . " 00:00:00";
}
if (!empty($date_end)) {
    $stats_where_wt[] = "created_at <= ?"; $stats_params_wt[] = $date_end . " 23:59:59";
    $stats_where_p[] = "created_at <= ?"; $stats_params_p[] = $date_end . " 23:59:59";
    $stats_where_sales[] = "created_at <= ?"; $stats_params_sales[] = $date_end . " 23:59:59";
}

$tot_dep_stmt = $db->prepare("SELECT SUM(amount) FROM vpn_wallet_transactions WHERE " . implode(' AND ', $stats_where_wt));
$tot_dep_stmt->execute($stats_params_wt);
$tot_dep = $tot_dep_stmt->fetchColumn() ?: 0;

$tot_dir_stmt = $db->prepare("SELECT SUM(amount) FROM vpn_payments WHERE " . implode(' AND ', $stats_where_p));
$tot_dir_stmt->execute($stats_params_p);
$tot_dir = $tot_dir_stmt->fetchColumn() ?: 0;
$total_cash_revenue = (float)$tot_dep + (float)$tot_dir;

$tot_sales_stmt = $db->prepare("SELECT SUM(amount) FROM vpn_payments WHERE " . implode(' AND ', $stats_where_sales));
$tot_sales_stmt->execute($stats_params_sales);
$total_package_sales = (float)($tot_sales_stmt->fetchColumn() ?: 0);

$mon_dep = $db->query("SELECT SUM(amount) FROM vpn_wallet_transactions WHERE type = 'topup' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn() ?: 0;
$mon_dir = $db->query("SELECT SUM(amount) FROM vpn_payments WHERE status = 'COMPLETED' AND invoice_id NOT LIKE 'WALLET-%' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn() ?: 0;
$monthly_cash_revenue = (float)$mon_dep + (float)$mon_dir;

$day_dep = $db->query("SELECT SUM(amount) FROM vpn_wallet_transactions WHERE type = 'topup' AND DATE(created_at) = CURRENT_DATE()")->fetchColumn() ?: 0;
$day_dir = $db->query("SELECT SUM(amount) FROM vpn_payments WHERE status = 'COMPLETED' AND invoice_id NOT LIKE 'WALLET-%' AND DATE(created_at) = CURRENT_DATE()")->fetchColumn() ?: 0;
$daily_cash_revenue = (float)$day_dep + (float)$day_dir;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($header_title) ?> | <?= htmlspecialchars($settings['site_name'] ?? 'NUR LAB ISP') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    <style>
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            width: 100%;
        }
        @media (max-width: 768px) {
            .vpn-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 12px !important; }
            .vpn-stat-card { padding: 14px !important; gap: 10px !important; }
            .vpn-stat-value { font-size: 18px !important; }
            .vpn-stat-icon { width: 42px !important; height: 42px !important; font-size: 16px !important; }
            .tab-btn { padding: 8px 10px !important; font-size: 12px !important; }
        }
        @media (max-width: 480px) {
            .vpn-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; }
            .vpn-stat-card { padding: 10px !important; }
            .vpn-stat-value { font-size: 15px !important; }
            .vpn-stat-label { font-size: 10px !important; }
            .vpn-stat-sub { display: none !important; }
            .tab-btn { width: 100% !important; text-align: center !important; }
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (!empty($settings['favicon_path'])): ?>
        <link rel="icon" type="image/png" href="../<?= htmlspecialchars($settings['favicon_path']) ?>?v=<?= time() ?>">
    <?php endif; ?>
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
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?= $header_title ?></h2>
                <p style="color: var(--text-muted); font-size: 14px;"><?= $header_subtitle ?></p>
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
            <?php if (isset($_GET['msg'])): ?>
                <div class="vpn-alert vpn-alert-success" style="margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($_GET['msg']) ?></span>
                </div>
            <?php endif; ?>

        <!-- Top Statistics Grid -->
        <div class="vpn-stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); margin-bottom: 24px;">
            <div class="vpn-stat-card">
                <div class="vpn-stat-icon indigo"><i class="fas fa-box-open"></i></div>
                <div class="vpn-stat-info">
                    <div class="vpn-stat-label">Subscription Sales (<?= getPeriodLabel($period, $month) ?>)</div>
                    <div class="vpn-stat-value" style="color: #818cf8;">৳<?= number_format($total_package_sales, 2) ?></div>
                    <div class="vpn-stat-sub">Total Plan Purchases</div>
                </div>
            </div>
            <div class="vpn-stat-card">
                <div class="vpn-stat-icon green"><i class="fas fa-arrow-trend-up"></i></div>
                <div class="vpn-stat-info">
                    <div class="vpn-stat-label">Income This Month</div>
                    <div class="vpn-stat-value" style="color: #34d399;">৳<?= number_format($monthly_cash_revenue, 2) ?></div>
                    <div class="vpn-stat-sub">Active Billing Month</div>
                </div>
            </div>
            <div class="vpn-stat-card">
                <div class="vpn-stat-icon purple"><i class="fas fa-circle-notch fa-spin"></i></div>
                <div class="vpn-stat-info">
                    <div class="vpn-stat-label">Today's Income</div>
                    <div class="vpn-stat-value" style="color: #a78bfa;">৳<?= number_format($daily_cash_revenue, 2) ?></div>
                    <div class="vpn-stat-sub">Live Daily Tracking</div>
                </div>
            </div>
        </div>

        <!-- Ledger Tables Card -->
        <div class="vpn-table-wrap">
            <div class="tab-switcher" style="display: flex; gap: 10px; margin-bottom: 24px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 12px;">
                <button class="tab-btn" onclick="switchTab('inflow')" style="background: <?= $active_tab === 'inflow' ? 'rgba(99,102,241,0.15)' : 'transparent' ?>; color: <?= $active_tab === 'inflow' ? '#818cf8' : 'var(--text-muted)' ?>; border: 1px solid <?= $active_tab === 'inflow' ? 'rgba(99,102,241,0.25)' : 'transparent' ?>; padding: 8px 16px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.2s;">
                    <i class="fas fa-arrow-trend-up" style="margin-right: 6px;"></i> Cash Inflows (Deposits & Direct)
                </button>
                <button class="tab-btn" onclick="switchTab('sales')" style="background: <?= $active_tab === 'sales' ? 'rgba(99,102,241,0.15)' : 'transparent' ?>; color: <?= $active_tab === 'sales' ? '#818cf8' : 'var(--text-muted)' ?>; border: 1px solid <?= $active_tab === 'sales' ? 'rgba(99,102,241,0.25)' : 'transparent' ?>; padding: 8px 16px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.2s;">
                    <i class="fas fa-shopping-bag" style="margin-right: 6px;"></i> Package Sales Volume
                </button>
            </div>

            <!-- Advanced Filter & Search bar -->
            <div style="background: rgba(15, 23, 42, 0.3); border: 1px solid rgba(255,255,255,0.05); border-radius: 14px; padding: 20px; margin-bottom: 24px;">
                <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; align-items: flex-end;">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($active_tab) ?>">
                    
                    <div class="vpn-input-group">
                        <label class="vpn-label">Search Transaction</label>
                        <input type="text" name="search" class="vpn-input" placeholder="Name, invoice, package..." value="<?= htmlspecialchars($search) ?>" style="height: 40px;">
                    </div>

                    <div class="vpn-input-group">
                        <label class="vpn-label">Period Preset</label>
                        <select name="period" class="vpn-input" onchange="clearMonthAndSubmit(this)" style="height: 40px;">
                            <option value="all" <?= $period == 'all' ? 'selected' : '' ?>>All Time</option>
                            <option value="today" <?= $period == 'today' ? 'selected' : '' ?>>Today</option>
                            <option value="yesterday" <?= $period == 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                            <option value="this_month" <?= $period == 'this_month' ? 'selected' : '' ?>>This Month</option>
                            <option value="last_month" <?= $period == 'last_month' ? 'selected' : '' ?>>Last Month</option>
                            <option value="this_year" <?= $period == 'this_year' ? 'selected' : '' ?>>This Year</option>
                            <option value="last_year" <?= $period == 'last_year' ? 'selected' : '' ?>>Last Year</option>
                            <?php if ($period == 'custom'): ?>
                                <option value="custom" selected>Custom Range</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="vpn-input-group">
                        <label class="vpn-label">Select Month (<?= date('Y') ?>)</label>
                        <select name="month" class="vpn-input" onchange="clearPeriodAndSubmit(this)" style="height: 40px;">
                            <option value="" <?= empty($month) ? 'selected' : '' ?>>-- Choose Month --</option>
                            <option value="1" <?= $month == '1' ? 'selected' : '' ?>>January</option>
                            <option value="2" <?= $month == '2' ? 'selected' : '' ?>>February</option>
                            <option value="3" <?= $month == '3' ? 'selected' : '' ?>>March</option>
                            <option value="4" <?= $month == '4' ? 'selected' : '' ?>>April</option>
                            <option value="5" <?= $month == '5' ? 'selected' : '' ?>>May</option>
                            <option value="6" <?= $month == '6' ? 'selected' : '' ?>>June</option>
                            <option value="7" <?= $month == '7' ? 'selected' : '' ?>>July</option>
                            <option value="8" <?= $month == '8' ? 'selected' : '' ?>>August</option>
                            <option value="9" <?= $month == '9' ? 'selected' : '' ?>>September</option>
                            <option value="10" <?= $month == '10' ? 'selected' : '' ?>>October</option>
                            <option value="11" <?= $month == '11' ? 'selected' : '' ?>>November</option>
                            <option value="12" <?= $month == '12' ? 'selected' : '' ?>>December</option>
                        </select>
                    </div>

                    <div class="vpn-input-group">
                        <label class="vpn-label">Start Date</label>
                        <input type="date" name="date_start" class="vpn-input" value="<?= htmlspecialchars($date_start) ?>" style="height: 40px;">
                    </div>

                    <div class="vpn-input-group">
                        <label class="vpn-label">End Date</label>
                        <input type="date" name="date_end" class="vpn-input" value="<?= htmlspecialchars($date_end) ?>" style="height: 40px;">
                    </div>

                    <div style="display: flex; gap: 8px;">
                        <button type="submit" class="vpn-btn vpn-btn-primary" style="height: 40px; min-width: 44px; justify-content: center;" title="Apply Filters"><i class="fas fa-filter"></i></button>
                        <a href="?tab=<?= htmlspecialchars($active_tab) ?>" class="vpn-btn vpn-btn-outline" style="height: 40px; min-width: 44px; justify-content: center;" title="Reset Filters"><i class="fas fa-rotate"></i></a>
                    </div>
                </form>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                <h3 style="color: white; margin: 0; font-size: 1.1rem; font-weight: 700;">
                    <?= $active_tab === 'inflow' ? 'Cash Inflow Ledger' : 'VPN Plan Purchase Log' ?>
                    <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: normal; margin-left: 8px;">
                        (Showing <?= count($active_tab === 'inflow' ? $inflows : $sales) ?> entries)
                    </span>
                </h3>
                
                <a href="?tab=<?= htmlspecialchars($active_tab) ?>&search=<?= urlencode($search) ?>&date_start=<?= urlencode($date_start) ?>&date_end=<?= urlencode($date_end) ?>&period=<?= urlencode($period) ?>&month=<?= urlencode($month) ?>&export=csv" class="vpn-btn vpn-btn-outline" style="color: #34d399; border-color: rgba(16, 185, 129, 0.2); background: rgba(16, 185, 129, 0.05); font-size: 12px; padding: 6px 12px;">
                    <i class="fas fa-file-csv"></i> Export to CSV
                </a>
            </div>

            <div class="table-responsive">
                <table class="vpn-table">
                    <thead>
                        <?php if ($active_tab === 'inflow'): ?>
                            <tr>
                                <th>Date & Time</th>
                                <th>Type</th>
                                <th>Invoice / TX ID</th>
                                <th>Customer</th>
                                <th>Description</th>
                                <th style="text-align: right;">Amount</th>
                                <th style="text-align: center; width: 80px;">Actions</th>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <th>Date & Time</th>
                                <th>Sale ID</th>
                                <th>Invoice ID</th>
                                <th>Customer</th>
                                <th>Package Name</th>
                                <th style="text-align: right;">Amount</th>
                                <th style="text-align: center; width: 80px;">Actions</th>
                            </tr>
                        <?php endif; ?>
                    </thead>
                    <tbody>
                        <?php if ($active_tab === 'inflow'): ?>
                            <?php foreach ($inflows as $row): ?>
                                <tr>
                                    <td data-label="Date & Time" style="font-size: 13px; color: var(--text-muted);"><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                                    <td data-label="Type">
                                        <?php if ($row['tx_type'] === 'deposit'): ?>
                                            <span class="vpn-status active" style="font-size: 11px;">Wallet Deposit</span>
                                        <?php else: ?>
                                            <span class="vpn-status pending" style="font-size: 11px;">Direct Gateway</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Invoice / TX ID"><span class="vpn-code"><?= htmlspecialchars($row['invoice_id']) ?></span></td>
                                    <td data-label="Customer">
                                        <div class="vpn-user-cell">
                                            <div class="vpn-avatar" style="width:32px; height:32px; font-size:12px;"><?= strtoupper(mb_substr($row['customer_name'] ?? '?', 0, 1)) ?></div>
                                            <div>
                                                <div class="vpn-user-name" style="font-size:14px;"><?= htmlspecialchars($row['customer_name']) ?></div>
                                                <div class="vpn-user-phone" style="font-size:11px;"><?= htmlspecialchars($row['customer_phone']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Description" style="color: #94a3b8; font-size: 13px;"><?= htmlspecialchars($row['description']) ?></td>
                                    <td data-label="Amount" style="text-align: right; font-weight: 700; color: #34d399; font-size: 15px;">৳<?= number_format($row['amount'], 2) ?></td>
                                    <td data-label="Actions" style="text-align: center;">
                                        <button class="vpn-btn-icon vpn-btn-red" onclick="confirmDelete(<?= $row['tx_id'] ?>, '<?= $row['tx_type'] ?>', 'inflow')" title="Delete Transaction">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($inflows)): ?>
                                <tr><td colspan="7"><div class="vpn-empty"><i class="fas fa-receipt"></i><p>No matching cash inflow transactions found.</p></div></td></tr>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php foreach ($sales as $row): ?>
                                <tr>
                                    <td data-label="Date & Time" style="font-size: 13px; color: var(--text-muted);"><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                                    <td data-label="Sale ID"><span class="vpn-code">#<?= $row['sale_id'] ?></span></td>
                                    <td data-label="Invoice ID"><span class="vpn-code"><?= htmlspecialchars($row['invoice_id']) ?></span></td>
                                    <td data-label="Customer">
                                        <div class="vpn-user-cell">
                                            <div class="vpn-avatar" style="width:32px; height:32px; font-size:12px;"><?= strtoupper(mb_substr($row['customer_name'] ?? '?', 0, 1)) ?></div>
                                            <div>
                                                <div class="vpn-user-name" style="font-size:14px;"><?= htmlspecialchars($row['customer_name']) ?></div>
                                                <div class="vpn-user-phone" style="font-size:11px;"><?= htmlspecialchars($row['customer_phone']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Package Name"><span class="vpn-pill"><?= htmlspecialchars($row['package_name']) ?></span></td>
                                    <td data-label="Amount" style="text-align: right; font-weight: 700; color: #818cf8; font-size: 15px;">৳<?= number_format($row['amount'], 2) ?></td>
                                    <td data-label="Actions" style="text-align: center;">
                                        <button class="vpn-btn-icon vpn-btn-red" onclick="confirmDelete(<?= $row['sale_id'] ?>, 'package_sale', 'sales')" title="Delete Record">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($sales)): ?>
                                <tr><td colspan="7"><div class="vpn-empty"><i class="fas fa-shopping-bag"></i><p>No matching package sales records found.</p></div></td></tr>
                            <?php endif; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

<script>
function switchTab(tabName) {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tabName);
    window.location.href = url.toString();
}

function clearMonthAndSubmit(periodSelect) {
    const form = periodSelect.form;
    const monthSelect = form.querySelector('select[name="month"]');
    if (monthSelect) {
        monthSelect.value = '';
    }
    form.submit();
}

function clearPeriodAndSubmit(monthSelect) {
    const form = monthSelect.form;
    const periodSelect = form.querySelector('select[name="period"]');
    if (periodSelect) {
        periodSelect.value = '';
    }
    form.submit();
}

function confirmDelete(id, type, tab) {
    let confirmMsg = 'Are you sure you want to permanently delete this transaction from the database? This action cannot be undone.';
    if (type === 'deposit') {
        confirmMsg = 'Are you sure you want to permanently delete this wallet deposit transaction? This will remove the transaction record from the ledger.';
    } else if (type === 'direct_sale') {
        confirmMsg = 'Are you sure you want to permanently delete this direct gateway purchase record? This will remove the transaction record from the ledger.';
    } else if (type === 'package_sale') {
        confirmMsg = 'Are you sure you want to permanently delete this package sale purchase log? This will remove the sale record from the log.';
    }
    
    if (confirm(confirmMsg)) {
        window.location.href = `vpn_income.php?delete_tx=${id}&type=${type}&tab=${tab}`;
    }
}
        // Instant Navigation Switch for VPN Income Page Links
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

        </div>
    </main>
</body>
</html>
