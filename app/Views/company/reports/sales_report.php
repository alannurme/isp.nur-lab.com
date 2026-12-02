<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../index.php");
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

if (function_exists('initializeSchema')) {
    initializeSchema();
} elseif (file_exists($project_root . 'backup/includes/schema.php')) {
    require_once $project_root . 'backup/includes/schema.php';
    if (function_exists('initializeSchema')) {
        initializeSchema();
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

$filter = $_GET['filter'] ?? 'month';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

if ($filter === 'today') {
    $start_date = $end_date = date('Y-m-d');
} elseif ($filter === 'month') {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-t');
} elseif ($filter === 'prev_month') {
    $start_date = date('Y-m-01', strtotime('first day of last month'));
    $end_date = date('Y-m-t', strtotime('last day of last month'));
} elseif ($filter === 'year') {
    $start_date = date('Y-01-01');
    $end_date = date('Y-12-31');
} elseif ($filter === 'prev_year') {
    $last_year = date('Y') - 1;
    $start_date = "$last_year-01-01";
    $end_date = "$last_year-12-31";
} elseif ($filter === 'all') {
    $start_date = '2000-01-01';
    $end_date = '2099-12-31';
}

$voucher_date_condition = "AND date(used_at) >= ? AND date(used_at) <= ?";
$sales_params = [$company_id, $start_date, $end_date];

// 1. Total Revenue Collected (Actual money earned by company)
$sales_sql = "SELECT 
                SUM(CASE WHEN assigned_to IS NULL OR assigned_to = '' OR assigned_to IN ('Admin', 'SELF', 'Print Voucher') THEN selling_price ELSE price END) as total_sales, 
                count(*) as total_volume 
              FROM vouchers 
              WHERE company_id = ? AND status = 'used' $voucher_date_condition";
$sales_data = $db->fetchOne($sales_sql, $sales_params);
$total_sales = $sales_data['total_sales'] ?? 0;
$total_sold_count = $sales_data['total_volume'] ?? 0;

// 2. Total Printed/Generated Value (From vouchers table)
$printed_sql = "SELECT sum(selling_price) as total_value, count(*) as total_count FROM vouchers WHERE company_id = ?";
$printed_data = $db->fetchOne($printed_sql, [$company_id]);
$total_printed_value = $printed_data['total_value'] ?? 0;
$total_printed_count = $printed_data['total_count'] ?? 0;

// 3. Reseller Breakdown (Based on Usage)
$reseller_sql = "SELECT COALESCE(assigned_to, 'System/Admin') as reseller_name, count(*) as count, 
                 SUM(CASE WHEN assigned_to IS NULL OR assigned_to = '' OR assigned_to IN ('Admin', 'SELF', 'Print Voucher') THEN selling_price ELSE price END) as value 
                 FROM vouchers 
                 WHERE company_id = ? AND status = 'used' $voucher_date_condition 
                 GROUP BY assigned_to 
                 ORDER BY value DESC";
$reseller_stats = $db->fetchAll($reseller_sql, $sales_params);

// 4. Profile Breakdown (Based on Usage)
$profile_sql = "SELECT profile_name, count(*) as count, sum(selling_price) as value 
                FROM vouchers 
                WHERE company_id = ? AND status = 'used' $voucher_date_condition 
                GROUP BY profile_name 
                ORDER BY value DESC";
$profile_stats = $db->fetchAll($profile_sql, $sales_params);

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name']) ?> | Sales Report</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        /* ── Page Hero ── */
        .hs-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 32px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        .hs-hero::before {
            content: '';
            position: absolute;
            top: -50px; right: -50px;
            width: 250px; height: 250px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.15) 0%, transparent 70%);
            border-radius: 50%;
        }
        .hs-hero-left h1 {
            font-size: 26px;
            font-weight: 800;
            color: #ffffff !important;
            margin: 0 0 6px 0;
            letter-spacing: -0.5px;
        }
        .hs-hero-left p {
            font-size: 14px;
            color: #cbd5e1 !important;
            margin: 0;
        }
        .hs-hero-badge {
            background: rgba(99, 102, 241, 0.15);
            border: 1px solid rgba(99, 102, 241, 0.3);
            border-radius: 12px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            color: #a5b4fc !important;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .hs-hero-badge i {
            color: #a5b4fc !important;
        }

        /* ── Stats Grid ── */
        .premium-stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 24px;
            margin-bottom: 30px;
        }
        .premium-stat-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            transition: transform 0.25s;
        }
        .premium-stat-card:hover {
            transform: translateY(-2px);
        }
        .premium-stat-card .stat-title {
            font-size: 12px;
            font-weight: 700;
            color: #a5b4fc;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .premium-stat-card .stat-value {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .premium-stat-card .stat-meta {
            font-size: 12.5px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* ── Filter Buttons ── */
        .filter-btn {
            padding: 8px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            background: rgba(15, 23, 42, 0.3);
            border: 1px solid var(--glass-border);
            transition: all 0.2s;
        }
        .filter-btn.active,
        .filter-btn:hover {
            background: var(--primary);
            color: white !important;
            border-color: var(--primary);
        }

        /* ── Tables ── */
        .glass-panel-wrapper {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            margin-bottom: 24px;
        }
        .glass-panel-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--glass-border);
        }
        .glass-panel-header h3 {
            font-size: 16px;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .log-table {
            width: 100%;
            border-collapse: collapse;
        }
        .log-table thead th {
            padding: 14px 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #a5b4fc;
            background: rgba(15, 23, 42, 0.4);
            border-bottom: 1px solid var(--glass-border);
            text-align: left;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            transition: background 0.2s;
        }
        .log-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.04);
        }
        .log-table td {
            padding: 14px 20px;
            font-size: 13.5px;
            color: #cbd5e1;
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .premium-stat-card {
            background: #ffffff !important;
            border: 1px solid rgba(99, 102, 241, 0.15) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03) !important;
        }
        .premium-stat-card .stat-title {
            color: #4f46e5 !important;
        }
        .premium-stat-card .stat-meta {
            color: #64748b !important;
        }
        .filter-btn {
            background: #ffffff !important;
            border: 1px solid rgba(99, 102, 241, 0.2) !important;
            color: #64748b !important;
        }
        .filter-btn.active, .filter-btn:hover {
            background: var(--primary) !important;
            color: white !important;
        }
        .glass-panel-wrapper {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .glass-panel-header {
            background: #fafafa !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
            color: #0f172a !important;
        }
        .log-table thead th {
            background: rgba(99, 102, 241, 0.06) !important;
            color: #4f46e5 !important;
            border-bottom: 1px solid rgba(99, 102, 241, 0.12) !important;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(0, 0, 0, 0.05) !important;
        }
        .log-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.03) !important;
        }
        .log-table td {
            color: #334155 !important;
        }
        .log-table td strong {
            color: #0f172a !important;
        }
        .input-field {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        <?php else: ?>
        .premium-stat-card {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .premium-stat-card .stat-title {
            color: #a5b4fc !important;
        }
        .premium-stat-card .stat-meta {
            color: var(--text-muted) !important;
        }
        .glass-panel-wrapper {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .glass-panel-header {
            background: #0f172a !important;
            border-bottom: 1px solid var(--glass-border) !important;
            color: #ffffff !important;
        }
        .log-table thead th {
            background: rgba(15, 23, 42, 0.4) !important;
            color: #a5b4fc !important;
            border-bottom: 1px solid var(--glass-border) !important;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.03) !important;
        }
        .log-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.04) !important;
        }
        .log-table td {
            color: #cbd5e1 !important;
        }
        <?php endif; ?>
    </style>
</head>
<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <!-- Header -->
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; gap: 20px; flex-wrap: wrap;">
            <div>
                <div class="hs-hero-badge" style="width:fit-content; margin-bottom:10px;">
                    <i class="fas fa-chart-line"></i> Sales Center
                </div>
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Voucher Sales Report</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Overview of voucher generation and sales performance.</p>
            </div>
            <div style="display: flex; flex-direction: column; gap: 10px; align-items: flex-end;">
                <div style="display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
                    <a href="sales_report.php?filter=today" class="filter-btn <?= $filter === 'today' ? 'active' : '' ?>">Today</a>
                    <a href="sales_report.php?filter=month" class="filter-btn <?= $filter === 'month' ? 'active' : '' ?>">This Month</a>
                    <a href="sales_report.php?filter=prev_month" class="filter-btn <?= $filter === 'prev_month' ? 'active' : '' ?>">Last Month</a>
                    <a href="sales_report.php?filter=year" class="filter-btn <?= $filter === 'year' ? 'active' : '' ?>">This Year</a>
                    <a href="sales_report.php?filter=prev_year" class="filter-btn <?= $filter === 'prev_year' ? 'active' : '' ?>">Last Year</a>
                    <a href="sales_report.php?filter=all" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">All Time</a>
                </div>
                <form action="sales_report.php" method="GET" style="display: flex; gap: 8px; align-items: center; background: rgba(15, 23, 42, 0.2); padding: 8px; border-radius: 12px; border: 1px solid var(--glass-border);">
                    <input type="hidden" name="filter" value="custom">
                    <input type="date" name="start_date" value="<?= $start_date ?>" class="input-field" style="width: 135px; padding: 4px 10px; font-size: 12px; height: 32px; border-radius:8px;">
                    <span style="color: var(--text-muted); font-size: 12px;">to</span>
                    <input type="date" name="end_date" value="<?= $end_date ?>" class="input-field" style="width: 135px; padding: 4px 10px; font-size: 12px; height: 32px; border-radius:8px;">
                    <button type="submit" class="filter-btn active" style="padding: 4px 14px; height: 32px; border: none; cursor: pointer; border-radius:8px;">Filter</button>
                </form>
            </div>
        </header>

        <!-- Stats Grid -->
        <div class="premium-stat-grid">
            <!-- Total Sales -->
            <div class="premium-stat-card">
                <div class="stat-title">Total Revenue Collected</div>
                <div class="stat-value" style="color: #10b981;">৳ <?= number_format($total_sales, 2) ?></div>
                <div class="stat-meta">
                    <i class="fas fa-shopping-cart" style="color: #10b981;"></i> <?= number_format($total_sold_count) ?> vouchers sold
                </div>
            </div>

            <!-- Printed Value -->
            <div class="premium-stat-card">
                <div class="stat-title">Total Generated Value</div>
                <div class="stat-value" style="color: #6366f1;">৳ <?= number_format($total_printed_value, 2) ?></div>
                <div class="stat-meta">
                    <i class="fas fa-print" style="color: #6366f1;"></i> <?= number_format($total_printed_count) ?> vouchers generated
                </div>
            </div>

            <!-- Unsold Value (Calculated) -->
            <div class="premium-stat-card">
                <div class="stat-title">Unsold Inventory Value</div>
                <?php $unsold_value = $total_printed_value - $total_sales; ?>
                <div class="stat-value" style="color: #f59e0b;">৳ <?= number_format($unsold_value > 0 ? $unsold_value : 0, 2) ?></div>
                <div class="stat-meta">
                    <i class="fas fa-boxes" style="color: #f59e0b;"></i> Estimated remaining stock
                </div>
            </div>
        </div>

        <div class="admin-grid-2-1" style="gap:24px;">
            <!-- Reseller Performance -->
            <div class="glass-panel-wrapper">
                <div class="glass-panel-header">
                    <h3><i class="fas fa-users" style="color:#818cf8;"></i> Top Resellers by Purchase</h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="log-table">
                        <thead>
                            <tr>
                                <th>Reseller Name</th>
                                <th>Vouchers Bought</th>
                                <th>Total Spent (BDT)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reseller_stats)): ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 30px; color: var(--text-muted);">No sales data found for this period.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reseller_stats as $r): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($r['reseller_name']) ?></strong></td>
                                        <td>
                                            <span class="badge badge-primary" style="padding: 4px 8px; border-radius:6px; font-weight:700;"><?= number_format($r['count']) ?></span>
                                        </td>
                                        <td><strong style="color: #10b981;">৳ <?= number_format($r['value'], 2) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Profile Performance -->
            <div class="glass-panel-wrapper">
                <div class="glass-panel-header">
                    <h3><i class="fas fa-sliders" style="color:#6366f1;"></i> Sales by Profile</h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="log-table">
                        <thead>
                            <tr>
                                <th>Profile</th>
                                <th>Count</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($profile_stats)): ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 30px; color: var(--text-muted);">No data.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($profile_stats as $p): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($p['profile_name']) ?></strong></td>
                                        <td><?= number_format($p['count']) ?></td>
                                        <td><strong>৳ <?= number_format($p['value'], 2) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
