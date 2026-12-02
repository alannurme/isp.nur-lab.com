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

$date_condition_payments = "AND DATE(payment_date) >= ? AND DATE(payment_date) <= ?";
$date_condition_sales = "AND DATE(date) >= ? AND DATE(date) <= ?";
$params = [$company_id, $start_date, $end_date];

// 1. Reseller Payments (Cash Received from Resellers)
$reseller_sql = "SELECT SUM(amount) as total FROM reseller_payments WHERE company_id = ? $date_condition_payments";
$reseller_total = $db->fetchOne($reseller_sql, $params)['total'] ?? 0;

// 2. Direct Sales (Cash Collected from SELF/Admin recharges that are 'paid')
$direct_sql = "SELECT SUM(price) as total FROM sales WHERE company_id = ? AND (reseller LIKE 'Company Admin%' OR reseller = 'SELF') AND reversed = 0 AND payment_status = 'paid' $date_condition_sales";
$direct_total = $db->fetchOne($direct_sql, $params)['total'] ?? 0;

// 3. Gross Sales Volume (Total value of all recharges including unpaid/reseller)
$gross_sql = "SELECT SUM(CASE WHEN reseller LIKE 'Company Admin%' OR reseller = 'SELF' THEN price ELSE cost_price END) as total 
              FROM sales WHERE company_id = ? AND reversed = 0 $date_condition_sales";
$gross_total = $db->fetchOne($gross_sql, $params)['total'] ?? 0;

// 4. Service-wise Cash Collected (Actually Paid recharges)
$pppoe_sql = "SELECT SUM(CASE WHEN reseller LIKE 'Company Admin%' OR reseller = 'SELF' THEN price ELSE cost_price END) as total 
             FROM sales WHERE company_id = ? AND service_type = 'pppoe' AND reversed = 0 AND payment_status = 'paid' $date_condition_sales";
$pppoe_total = $db->fetchOne($pppoe_sql, $params)['total'] ?? 0;

$hotspot_sql = "SELECT SUM(CASE WHEN reseller LIKE 'Company Admin%' OR reseller = 'SELF' THEN price ELSE cost_price END) as total 
               FROM sales WHERE company_id = ? AND service_type = 'hotspot' AND reversed = 0 AND payment_status = 'paid' $date_condition_sales";
$hotspot_total = $db->fetchOne($hotspot_sql, $params)['total'] ?? 0;

// 4b. Custom Earnings
$date_condition_income = "AND DATE(income_date) >= ? AND DATE(income_date) <= ?";
$income_sql = "SELECT SUM(amount) as total FROM custom_earnings WHERE company_id = ? $date_condition_income";
$custom_income_total = $db->fetchOne($income_sql, $params)['total'] ?? 0;

$grand_total = $reseller_total + $direct_total + $custom_income_total;

// 5. Total Due Breakdown
// From Direct Customers (Unpaid recharges in sales table)
$customer_due_sql = "SELECT SUM(price) as total FROM sales WHERE company_id = ? AND payment_status = 'unpaid' AND reversed = 0 $date_condition_sales";
$customer_due = $db->fetchOne($customer_due_sql, $params)['total'] ?? 0;

// From Resellers (Outstanding from purchase_history)
$reseller_due_sql = "SELECT SUM(total_price - paid_amount) as total FROM purchase_history WHERE company_id = ? AND date(date) >= ? AND date(date) <= ?";
$reseller_due = $db->fetchOne($reseller_due_sql, $params)['total'] ?? 0;

$total_net_due = $customer_due + $reseller_due;

// 6. Expenses for selected period
$date_condition_expenses = "AND DATE(expense_date) >= ? AND DATE(expense_date) <= ?";
$expense_sql = "SELECT SUM(amount) as total FROM expenses WHERE company_id = ? $date_condition_expenses";
$expense_total = $db->fetchOne($expense_sql, $params)['total'] ?? 0;

$net_profit = $grand_total - $expense_total;

// Detailed Logs (Payments)
$payments_log_sql = "SELECT reseller_name, amount, payment_method, payment_date, notes FROM reseller_payments WHERE company_id = ? $date_condition_payments ORDER BY payment_date DESC LIMIT 50";
$payments_logs = $db->fetchAll($payments_log_sql, $params);

// Detailed Logs (Direct Sales) - Including reversed sales
$sales_log_sql = "SELECT customer, profile, price, date, comment, payment_status, service_type FROM sales WHERE company_id = ? AND (reseller LIKE 'Company Admin%' OR reseller = 'SELF') AND reversed = 0 $date_condition_sales ORDER BY date DESC LIMIT 50";
$sales_logs = $db->fetchAll($sales_log_sql, $params);

// Expense Detailed Logs
$expense_log_sql = "SELECT e.*, c.name as category_name FROM expenses e LEFT JOIN expense_categories c ON e.category_id = c.id WHERE e.company_id = ? $date_condition_expenses ORDER BY e.expense_date DESC LIMIT 50";
$expense_logs = $db->fetchAll($expense_log_sql, $params);

// Custom Earning Detailed Logs
$income_log_sql = "SELECT e.*, c.name as category_name FROM custom_earnings e LEFT JOIN income_categories c ON e.category_id = c.id WHERE e.company_id = ? $date_condition_income ORDER BY e.income_date DESC LIMIT 50";
$income_logs = $db->fetchAll($income_log_sql, $params);

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="income_report_' . $start_date . '_to_' . $end_date . '.xls"');
    
    // Output HTML table for Excel
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head>
    <meta http-equiv="content-type" content="application/vnd.ms-excel; charset=UTF-8">
    <style>
        .title { font-size: 16px; font-weight: bold; text-align: center; }
        .section-header { font-size: 14px; font-weight: bold; background-color: #f2f2f2; }
        .header { font-weight: bold; background-color: #e6e6e6; }
        .number { mso-number-format:"\#\,\#\#0\.00"; }
        .date { mso-number-format:"yyyy-mm-dd"; }
        td, th { border: 1px solid #ccc; padding: 5px; }
    </style>
    </head>
    <body>
    <table>
        <tr>
            <td colspan="4" class="title">Income Statement Report</td>
        </tr>
        <tr>
            <td colspan="4" style="text-align: center;">Company: <?= htmlspecialchars($company['company_name'] ?? '') ?></td>
        </tr>
        <tr>
            <td colspan="4" style="text-align: center;">Period: <?= htmlspecialchars($start_date ?? '') ?> to <?= htmlspecialchars($end_date ?? '') ?></td>
        </tr>
        <tr><td colspan="4"></td></tr>
        
        <tr class="section-header">
            <td colspan="4">Financial Summary</td>
        </tr>
        <tr class="header">
            <td colspan="2">Category</td>
            <td colspan="2">Amount</td>
        </tr>
        <tr>
            <td colspan="2">Reseller Payments Collected</td>
            <td colspan="2" class="number">৳<?= number_format($reseller_total ?? 0, 2) ?></td>
        </tr>
        <tr>
            <td colspan="2">Direct Sales Collected</td>
            <td colspan="2" class="number">৳<?= number_format($direct_total ?? 0, 2) ?></td>
        </tr>
        <tr>
            <td colspan="2">Custom Earnings</td>
            <td colspan="2" class="number">৳<?= number_format($custom_income_total ?? 0, 2) ?></td>
        </tr>
        <tr style="font-weight: bold; background-color: #d9e1f2;">
            <td colspan="2">Total Income (Gross Cash Collected)</td>
            <td colspan="2" class="number">৳<?= number_format($grand_total ?? 0, 2) ?></td>
        </tr>
        <tr>
            <td colspan="2">Total Expenses</td>
            <td colspan="2" class="number">৳<?= number_format($expense_total ?? 0, 2) ?></td>
        </tr>
        <tr style="font-weight: bold; background-color: #c6efce; color: #006100;">
            <td colspan="2">Net Profit</td>
            <td colspan="2" class="number">৳<?= number_format($net_profit ?? 0, 2) ?></td>
        </tr>
        
        <tr><td colspan="4"></td></tr>
        <tr class="section-header">
            <td colspan="4">Outstanding Dues</td>
        </tr>
        <tr>
            <td colspan="2">Direct Customer Due</td>
            <td colspan="2" class="number">৳<?= number_format($customer_due ?? 0, 2) ?></td>
        </tr>
        <tr>
            <td colspan="2">Reseller Outstanding Due</td>
            <td colspan="2" class="number">৳<?= number_format($reseller_due ?? 0, 2) ?></td>
        </tr>
        <tr style="font-weight: bold; background-color: #ffeb9c; color: #9c6500;">
            <td colspan="2">Total Outstanding Due</td>
            <td colspan="2" class="number">৳<?= number_format($total_net_due ?? 0, 2) ?></td>
        </tr>

        <tr><td colspan="4"></td></tr>
        <tr class="section-header">
            <td colspan="4">Reseller Payments Log (Last 50)</td>
        </tr>
        <tr class="header">
            <td>Reseller</td>
            <td>Payment Method</td>
            <td>Date</td>
            <td>Amount</td>
        </tr>
        <?php foreach ($payments_logs as $log): ?>
        <tr>
            <td><?= htmlspecialchars($log['reseller_name'] ?? '') ?></td>
            <td><?= htmlspecialchars($log['payment_method'] ?? '') ?></td>
            <td class="date"><?= htmlspecialchars($log['payment_date'] ?? '') ?></td>
            <td class="number">৳<?= number_format($log['amount'] ?? 0, 2) ?></td>
        </tr>
        <?php endforeach; ?>

        <tr><td colspan="4"></td></tr>
        <tr class="section-header">
            <td colspan="4">Direct Sales Log (Last 50)</td>
        </tr>
        <tr class="header">
            <td>Customer</td>
            <td>Profile</td>
            <td>Date</td>
            <td>Amount</td>
        </tr>
        <?php foreach ($sales_logs as $log): ?>
        <tr>
            <td><?= htmlspecialchars($log['customer'] ?? '') ?></td>
            <td><?= htmlspecialchars($log['profile'] ?? '') ?></td>
            <td class="date"><?= htmlspecialchars($log['date'] ?? '') ?></td>
            <td class="number">৳<?= number_format($log['price'] ?? 0, 2) ?></td>
        </tr>
        <?php endforeach; ?>

        <tr><td colspan="4"></td></tr>
        <tr class="section-header">
            <td colspan="4">Expenses Log (Last 50)</td>
        </tr>
        <tr class="header">
            <td>Expense Name / Category</td>
            <td>Reference / Voucher</td>
            <td>Date</td>
            <td>Amount</td>
        </tr>
        <?php foreach ($expense_logs as $log): ?>
        <tr>
            <td><?= htmlspecialchars($log['description'] ?? '') ?> (<?= htmlspecialchars($log['category_name'] ?? 'Uncategorized') ?>)</td>
            <td><?= htmlspecialchars($log['voucher_no'] ?? '-') ?></td>
            <td class="date"><?= htmlspecialchars($log['expense_date'] ?? '') ?></td>
            <td class="number">৳<?= number_format($log['amount'] ?? 0, 2) ?></td>
        </tr>
        <?php endforeach; ?>

        <tr><td colspan="4"></td></tr>
        <tr class="section-header">
            <td colspan="4">Custom Income Log (Last 50)</td>
        </tr>
        <tr class="header">
            <td>Source / Category</td>
            <td>Reference / Note</td>
            <td>Date</td>
            <td>Amount</td>
        </tr>
        <?php foreach ($income_logs as $log): ?>
        <tr>
            <td><?= htmlspecialchars($log['description'] ?? '') ?> (<?= htmlspecialchars($log['category_name'] ?? 'Uncategorized') ?>)</td>
            <td><?= htmlspecialchars($log['notes'] ?? '-') ?></td>
            <td class="date"><?= htmlspecialchars($log['income_date'] ?? '') ?></td>
            <td class="number">৳<?= number_format($log['amount'] ?? 0, 2) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    </body>
    </html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name']) ?> | Income Statement</title>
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
            width: fit-content;
        }
        .hs-hero-badge i {
            color: #a5b4fc !important;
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

        /* ── Glass Wrapper ── */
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
        
        /* ── Logs Table ── */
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

        .stat-card {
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
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .stat-title {
            font-size: 12px;
            font-weight: 700;
            color: #a5b4fc;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .stat-value {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #fff;
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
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
        .stat-card {
            background: #ffffff !important;
            border: 1px solid rgba(99, 102, 241, 0.15) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03) !important;
        }
        .stat-title {
            color: #4f46e5 !important;
        }
        .stat-value {
            color: #0f172a !important;
        }
        .input-field {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        <?php else: ?>
        .filter-btn {
            color: var(--text-muted) !important;
            background: rgba(15, 23, 42, 0.3) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .filter-btn.active, .filter-btn:hover {
            background: var(--primary) !important;
            color: white !important;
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
        .stat-card {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .stat-title {
            color: #a5b4fc !important;
        }
        .stat-value {
            color: #ffffff !important;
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
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; gap: 20px; flex-wrap: wrap;">
            <div>
                <a href="<?= base_url('company/reports') ?>" class="filter-btn" style="padding: 6px 14px; font-size:12px; display:inline-flex; align-items:center; gap:6px; margin-bottom:10px; background:rgba(255,255,255,0.05); color:#a5b4fc; border:1px solid rgba(255,255,255,0.1); border-radius:8px; text-decoration:none;">
                    <i class="fas fa-arrow-left"></i> Back to Reports
                </a>
                <h2 style="font-size: 26px; font-weight: 800; margin:0 0 4px 0; background: linear-gradient(135deg, #ffffff, #a5b4fc); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Income Statement & Financial Summary</h2>
                <p style="color: var(--text-muted); font-size: 13.5px; margin:0;">Detailed breakdown of cash collections, operational expenses, retail sales, and net profit.</p>
            </div>
            <div style="display: flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end;">
                <a href="<?= base_url('company/reports/income_report?filter=today') ?>" class="filter-btn <?= $filter === 'today' ? 'active' : '' ?>">Today</a>
                <a href="<?= base_url('company/reports/income_report?filter=month') ?>" class="filter-btn <?= $filter === 'month' ? 'active' : '' ?>">This Month</a>
                <a href="<?= base_url('company/reports/income_report?filter=prev_month') ?>" class="filter-btn <?= $filter === 'prev_month' ? 'active' : '' ?>">Last Month</a>
                <a href="<?= base_url('company/reports/income_report?filter=year') ?>" class="filter-btn <?= $filter === 'year' ? 'active' : '' ?>">This Year</a>
                <a href="<?= base_url('company/reports/income_report?filter=prev_year') ?>" class="filter-btn <?= $filter === 'prev_year' ? 'active' : '' ?>">Last Year</a>
                <a href="<?= base_url('company/reports/income_report?filter=all') ?>" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">All Time</a>
            </div>
        </header>

        <!-- Dynamic Calendar Filter Form -->
        <div style="margin-bottom:24px;">
            <form action="<?= base_url('company/reports/income_report') ?>" method="GET" style="display: flex; gap: 12px; align-items: center; background: rgba(15, 23, 42, 0.4); padding: 14px 20px; border-radius: 16px; border: 1px solid var(--glass-border); width: fit-content; flex-wrap: wrap;">
                <input type="hidden" name="filter" value="custom">
                <div style="display:flex; flex-direction:column; gap:4px;">
                    <label style="font-size: 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">From Date</label>
                    <input type="date" name="start_date" value="<?= $start_date ?>" class="input-field" style="width: 140px; padding: 4px 10px; font-size: 12px; height: 34px; border-radius:8px;">
                </div>
                <div style="display:flex; flex-direction:column; gap:4px; margin: 0 5px; align-self: flex-end; padding-bottom:8px;">
                    <span style="color: var(--text-muted); font-size: 12px;">to</span>
                </div>
                <div style="display:flex; flex-direction:column; gap:4px;">
                    <label style="font-size: 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">To Date</label>
                    <input type="date" name="end_date" value="<?= $end_date ?>" class="input-field" style="width: 140px; padding: 4px 10px; font-size: 12px; height: 34px; border-radius:8px;">
                </div>
                <div style="align-self: flex-end; display: flex; gap: 8px;">
                    <button type="submit" class="filter-btn active" style="padding: 0 16px; height: 34px; border: none; cursor: pointer; border-radius:8px; font-weight:700;">Apply Range</button>
                    <a href="<?= base_url('company/reports/income_report?filter=' . $filter . '&start_date=' . $start_date . '&end_date=' . $end_date . '&export=excel') ?>" class="filter-btn" style="padding: 0 16px; height: 34px; line-height: 34px; border: none; cursor: pointer; border-radius:8px; background: #10b981 !important; color: white !important; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2); text-decoration: none; font-weight:700;">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                </div>
            </form>
        </div>

        <!-- 📊 Primary Summary Cards Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 24px;">
            <div class="stat-card" style="padding:18px; border-left: 4px solid #10b981; background: rgba(16, 185, 129, 0.04);">
                <div class="stat-title" style="font-size:11px; text-transform:uppercase; color:#34d399; font-weight:700;">Net Cash Collected</div>
                <div class="stat-value" style="font-size:24px; font-weight:800; color:#34d399; margin:4px 0; font-family:'Outfit', sans-serif;">৳ <?= number_format($grand_total, 2) ?></div>
                <div style="font-size:11px; color:var(--text-muted);">Total money received</div>
            </div>

            <div class="stat-card" style="padding:18px; border-left: 4px solid #ef4444; background: rgba(239, 68, 68, 0.04);">
                <div class="stat-title" style="font-size:11px; text-transform:uppercase; color:#fca5a5; font-weight:700;">Total Expenses</div>
                <div class="stat-value" style="font-size:24px; font-weight:800; color:#fca5a5; margin:4px 0; font-family:'Outfit', sans-serif;">৳ <?= number_format($expense_total, 2) ?></div>
                <div style="font-size:11px; color:var(--text-muted);">Operational costs</div>
            </div>

            <div class="stat-card" style="padding:18px; border-left: 4px solid #6366f1; background: rgba(99, 102, 241, 0.04);">
                <div class="stat-title" style="font-size:11px; text-transform:uppercase; color:#a5b4fc; font-weight:700;"><?= ($net_profit >= 0) ? 'Net Profit' : 'Net Loss' ?></div>
                <div class="stat-value" style="font-size:24px; font-weight:800; color:<?= ($net_profit >= 0) ? '#818cf8' : '#ef4444' ?>; margin:4px 0; font-family:'Outfit', sans-serif;">৳ <?= number_format($net_profit, 2) ?></div>
                <div style="font-size:11px; color:var(--text-muted);">Cash Collected − Expenses</div>
            </div>

            <div class="stat-card" style="padding:18px; border-left: 4px solid #f59e0b; background: rgba(245, 158, 11, 0.04);">
                <div class="stat-title" style="font-size:11px; text-transform:uppercase; color:#fbbf24; font-weight:700;">Net Outstanding Due</div>
                <div class="stat-value" style="font-size:24px; font-weight:800; color:#fbbf24; margin:4px 0; font-family:'Outfit', sans-serif;">৳ <?= number_format($total_net_due, 2) ?></div>
                <div style="font-size:11px; color:var(--text-muted);">Customer & Reseller Due</div>
            </div>
        </div>

        <!-- 🏷️ Tabbed Audit Logs Panel -->
        <div style="background: rgba(15, 23, 42, 0.5); border: 1px solid var(--glass-border); border-radius: 20px; padding: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
            <!-- Tab Navigation Bar -->
            <div style="display:flex; gap:10px; border-bottom: 1px solid var(--glass-border); padding-bottom: 16px; margin-bottom: 20px; flex-wrap:wrap;">
                <button type="button" class="tab-btn active" onclick="switchReportTab(event, 'reseller_tab')" style="padding: 9px 18px; border-radius: 12px; font-size: 13px; font-weight: 700; border: none; cursor: pointer; background: #6366f1; color: white; transition: all 0.2s;">
                    <i class="fas fa-users" style="margin-right:6px;"></i> Reseller Payments (৳<?= number_format($reseller_total) ?>)
                </button>
                <button type="button" class="tab-btn" onclick="switchReportTab(event, 'expense_tab')" style="padding: 9px 18px; border-radius: 12px; font-size: 13px; font-weight: 700; border: 1px solid var(--glass-border); cursor: pointer; background: transparent; color: #94a3b8; transition: all 0.2s;">
                    <i class="fas fa-hand-holding-dollar" style="margin-right:6px; color:#ef4444;"></i> Expenses (৳<?= number_format($expense_total) ?>)
                </button>
                <button type="button" class="tab-btn" onclick="switchReportTab(event, 'custom_tab')" style="padding: 9px 18px; border-radius: 12px; font-size: 13px; font-weight: 700; border: 1px solid var(--glass-border); cursor: pointer; background: transparent; color: #94a3b8; transition: all 0.2s;">
                    <i class="fas fa-sack-dollar" style="margin-right:6px; color:#10b981;"></i> Custom Earnings (৳<?= number_format($custom_income_total) ?>)
                </button>
                <button type="button" class="tab-btn" onclick="switchReportTab(event, 'retail_tab')" style="padding: 9px 18px; border-radius: 12px; font-size: 13px; font-weight: 700; border: 1px solid var(--glass-border); cursor: pointer; background: transparent; color: #94a3b8; transition: all 0.2s;">
                    <i class="fas fa-shopping-cart" style="margin-right:6px; color:#38bdf8;"></i> Direct Retail Sales (৳<?= number_format($direct_total) ?>)
                </button>
            </div>

            <!-- Tab 1: Reseller Payments -->
            <div id="reseller_tab" class="report-tab-content">
                <div style="overflow-x: auto;">
                    <table class="log-table" style="width:100%;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Reseller Name</th>
                                <th>Payment Method</th>
                                <th style="text-align:right;">Amount Received</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payments_logs)): ?>
                                <tr><td colspan="4" style="text-align: center; padding: 30px; color: var(--text-muted);">No reseller payment records found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($payments_logs as $log): ?>
                                    <tr>
                                        <td><small><?= date("d M Y, H:i", strtotime($log['payment_date'])) ?></small></td>
                                        <td><strong style="color:#fff;"><?= htmlspecialchars($log['reseller_name']) ?></strong></td>
                                        <td><span class="badge badge-primary" style="padding:4px 10px; border-radius:6px; font-weight:700; background:rgba(99,102,241,0.15); color:#a5b4fc;"><?= htmlspecialchars($log['payment_method']) ?></span></td>
                                        <td style="text-align:right;"><strong style="color: #10b981; font-size:14px;">৳ <?= number_format($log['amount'], 2) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 2: Expenses -->
            <div id="expense_tab" class="report-tab-content" style="display:none;">
                <div style="overflow-x: auto;">
                    <table class="log-table" style="width:100%;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Description / Note</th>
                                <th style="text-align:right;">Expense Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($expense_logs)): ?>
                                <tr><td colspan="4" style="text-align: center; padding: 30px; color: var(--text-muted);">No operational expense records found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($expense_logs as $log): ?>
                                    <tr>
                                        <td><small><?= date("d M Y", strtotime($log['expense_date'])) ?></small></td>
                                        <td><strong style="color:#fff;"><?= htmlspecialchars($log['category_name'] ?: 'Uncategorized') ?></strong></td>
                                        <td><span style="color:#94a3b8;"><?= htmlspecialchars($log['description'] ?? $log['note'] ?? '—') ?></span></td>
                                        <td style="text-align:right;"><strong style="color: #ef4444; font-size:14px;">৳ <?= number_format($log['amount'], 2) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 3: Custom Earnings -->
            <div id="custom_tab" class="report-tab-content" style="display:none;">
                <div style="overflow-x: auto;">
                    <table class="log-table" style="width:100%;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category / Description</th>
                                <th style="text-align:right;">Amount Received</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($income_logs)): ?>
                                <tr><td colspan="3" style="text-align: center; padding: 30px; color: var(--text-muted);">No custom earnings records found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($income_logs as $log): ?>
                                    <tr>
                                        <td><small><?= date("d M Y", strtotime($log['income_date'])) ?></small></td>
                                        <td><strong style="color:#fff;"><?= htmlspecialchars($log['description'] ?? $log['category_name'] ?? 'Custom Income') ?></strong></td>
                                        <td style="text-align:right;"><strong style="color: #10b981; font-size:14px;">৳ <?= number_format($log['amount'], 2) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 4: Direct Retail Sales -->
            <div id="retail_tab" class="report-tab-content" style="display:none;">
                <div style="overflow-x: auto;">
                    <table class="log-table" style="width:100%;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Customer Name / Phone</th>
                                <th>Service Type</th>
                                <th style="text-align:right;">Recharge Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($sales_logs)): ?>
                                <tr><td colspan="4" style="text-align: center; padding: 30px; color: var(--text-muted);">No direct retail sales records found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($sales_logs as $log): ?>
                                    <tr>
                                        <td><small><?= date("d M Y, H:i", strtotime($log['date'])) ?></small></td>
                                        <td><strong style="color:#fff;"><?= htmlspecialchars($log['customer'] ?? '—') ?></strong></td>
                                        <td><span class="badge badge-primary" style="padding:3px 8px; font-size:11px; text-transform:uppercase; background:rgba(56,189,248,0.15); color:#38bdf8; font-weight:700;"><?= htmlspecialchars($log['service_type'] ?? 'pppoe') ?></span></td>
                                        <td style="text-align:right;"><strong style="color: #38bdf8; font-size:14px;">৳ <?= number_format($log['price'], 2) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        function switchReportTab(evt, tabId) {
            const tabContents = document.getElementsByClassName("report-tab-content");
            for (let i = 0; i < tabContents.length; i++) {
                tabContents[i].style.display = "none";
            }

            const tabBtns = document.getElementsByClassName("tab-btn");
            for (let i = 0; i < tabBtns.length; i++) {
                tabBtns[i].classList.remove("active");
                tabBtns[i].style.background = "transparent";
                tabBtns[i].style.color = "#94a3b8";
                tabBtns[i].style.border = "1px solid var(--glass-border)";
            }

            document.getElementById(tabId).style.display = "block";
            evt.currentTarget.classList.add("active");
            evt.currentTarget.style.background = "#6366f1";
            evt.currentTarget.style.color = "#ffffff";
            evt.currentTarget.style.border = "none";
        }
    </script>
</body>
</html>
