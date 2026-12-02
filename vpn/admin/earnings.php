<?php
// admin/earnings.php
require_once '../includes/db.php';

// ── DELETION HANDLER ──────────────────────────────────────────────────────
if (isset($_GET['delete_tx']) && isset($_GET['type'])) {
    $delete_id = (int)$_GET['delete_tx'];
    $delete_type = $_GET['type'];
    $redirect_tab = $_GET['tab'] ?? 'inflow';
    
    if ($delete_type === 'deposit') {
        $stmt = $db->prepare("DELETE FROM vpn_wallet_transactions WHERE id = ? AND type = 'topup'");
        $stmt->execute([$delete_id]);
    } elseif ($delete_type === 'direct_sale' || $delete_type === 'package_sale') {
        $stmt = $db->prepare("DELETE FROM vpn_payments WHERE id = ?");
        $stmt->execute([$delete_id]);
    }
    
    // Redirect back to clean URL
    header("Location: earnings.php?tab=" . urlencode($redirect_tab) . "&status=deleted");
    exit;
}

$active_page = 'earnings';
$header_title = 'My Earnings & Income';
$header_subtitle = 'Track your actual net income, cash inflows, and subscription volumes';

// ── HELPER FUNCTION FOR FILTER LABELS ──────────────────────────────
function getPeriodLabel($period, $month = '') {
    if (!empty($month) && is_numeric($month) && $month >= 1 && $month <= 12) {
        $months = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
        ];
        return $months[(int)$month] . ' ' . date('Y');
    }
    switch ($period) {
        case 'today': return 'Today';
        case 'yesterday': return 'Yesterday';
        case 'this_month': return 'This Month';
        case 'last_month': return 'Last Month';
        case 'this_year': return 'This Year';
        case 'last_year': return 'Last Year';
        case 'custom': return 'Custom Range';
        default: return 'All Time';
    }
}

// ── 1. REQUEST FILTERS & SEARCH ──────────────────────────────────────────
$period = $_GET['period'] ?? '';
$month = $_GET['month'] ?? '';
$search = $_GET['search'] ?? '';
$date_start = $_GET['date_start'] ?? '';
$date_end = $_GET['date_end'] ?? '';
$active_tab = $_GET['tab'] ?? 'inflow'; // inflow or sales

// If month is provided, override manual date bounds and clear period selection
if (!empty($month) && is_numeric($month) && $month >= 1 && $month <= 12) {
    $month_val = (int)$month;
    $year_val = date('Y');
    $date_start = date("$year_val-" . sprintf('%02d', $month_val) . "-01");
    $date_end = date("$year_val-" . sprintf('%02d', $month_val) . "-t", strtotime($date_start));
    $period = ''; // clear preset period if a specific month is selected
} elseif (!empty($period) && $period !== 'all' && $period !== 'custom') {
    $month = ''; // clear month selection if preset period is active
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

// ── 2. QUERY CASH INFLOWS (Union of Deposits & Direct Gateway Sales) ──
$where_wt = ["wt.type = 'topup'"];
$where_p = ["p.status = 'COMPLETED'", "p.invoice_id NOT LIKE 'WALLET-%'"];
$params_wt = [];
$params_p = [];

if (!empty($search)) {
    $where_wt[] = "(c.name LIKE ? OR wt.invoice_id LIKE ? OR wt.description LIKE ?)";
    $params_wt[] = "%$search%";
    $params_wt[] = "%$search%";
    $params_wt[] = "%$search%";

    $where_p[] = "(c.name LIKE ? OR p.invoice_id LIKE ? OR p.package_name LIKE ?)";
    $params_p[] = "%$search%";
    $params_p[] = "%$search%";
    $params_p[] = "%$search%";
}

if (!empty($date_start)) {
    $where_wt[] = "wt.created_at >= ?";
    $params_wt[] = $date_start . " 00:00:00";

    $where_p[] = "p.created_at >= ?";
    $params_p[] = $date_start . " 00:00:00";
}

if (!empty($date_end)) {
    $where_wt[] = "wt.created_at <= ?";
    $params_wt[] = $date_end . " 23:59:59";

    $where_p[] = "p.created_at <= ?";
    $params_p[] = $date_end . " 23:59:59";
}

$sql_wt = "SELECT 
    'deposit' AS tx_type,
    wt.id AS tx_id,
    wt.amount,
    wt.description,
    wt.invoice_id,
    wt.created_at,
    c.name AS customer_name,
    c.phone AS customer_phone
FROM vpn_wallet_transactions wt
JOIN vpn_customers c ON wt.customer_id = c.id
WHERE " . implode(' AND ', $where_wt);

$sql_p = "SELECT 
    'direct_sale' AS tx_type,
    p.id AS tx_id,
    p.amount,
    CONCAT('Direct Purchase: ', p.package_name) AS description,
    p.invoice_id,
    p.created_at,
    c.name AS customer_name,
    c.phone AS customer_phone
FROM vpn_payments p
JOIN vpn_customers c ON p.customer_id = c.id
WHERE " . implode(' AND ', $where_p);

$sql_inflow = "($sql_wt) UNION ALL ($sql_p) ORDER BY created_at DESC";
$params_inflow = array_merge($params_wt, $params_p);

$stmt_inflow = $db->prepare($sql_inflow);
$stmt_inflow->execute($params_inflow);
$inflows = $stmt_inflow->fetchAll(PDO::FETCH_ASSOC);


// ── 3. QUERY ALL PACKAGE SALES (Wallet Purchases & Direct Purchases) ──
$where_sales = ["p.status = 'COMPLETED'"];
$params_sales = [];

if (!empty($search)) {
    $where_sales[] = "(c.name LIKE ? OR p.invoice_id LIKE ? OR p.package_name LIKE ?)";
    $params_sales[] = "%$search%";
    $params_sales[] = "%$search%";
    $params_sales[] = "%$search%";
}

if (!empty($date_start)) {
    $where_sales[] = "p.created_at >= ?";
    $params_sales[] = $date_start . " 00:00:00";
}

if (!empty($date_end)) {
    $where_sales[] = "p.created_at <= ?";
    $params_sales[] = $date_end . " 23:59:59";
}

$sql_sales = "SELECT 
    p.id AS sale_id,
    p.amount,
    p.package_name,
    p.invoice_id,
    p.created_at,
    c.name AS customer_name,
    c.phone AS customer_phone
FROM vpn_payments p
JOIN vpn_customers c ON p.customer_id = c.id
WHERE " . implode(' AND ', $where_sales) . "
ORDER BY p.created_at DESC";

$stmt_sales = $db->prepare($sql_sales);
$stmt_sales->execute($params_sales);
$sales = $stmt_sales->fetchAll(PDO::FETCH_ASSOC);


// ── 4. CSV EXPORT DISPATCHER ──────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=earnings_report_' . $active_tab . '_' . date('Ymd_His') . '.csv');
    
    $output = fopen('php://output', 'w');
    // Output UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    if ($active_tab === 'inflow') {
        fputcsv($output, ['Date & Time', 'Type', 'Invoice/TX ID', 'Customer Name', 'Phone', 'Description', 'Amount']);
        foreach ($inflows as $row) {
            fputcsv($output, [
                $row['created_at'],
                $row['tx_type'] === 'deposit' ? 'Wallet Deposit' : 'Direct Purchase',
                $row['invoice_id'],
                $row['customer_name'],
                $row['customer_phone'],
                $row['description'],
                '৳' . number_format($row['amount'], 2)
            ]);
        }
    } else {
        fputcsv($output, ['Date & Time', 'Sale ID', 'Invoice ID', 'Customer Name', 'Phone', 'Package Name', 'Amount']);
        foreach ($sales as $row) {
            fputcsv($output, [
                $row['created_at'],
                $row['sale_id'],
                $row['invoice_id'],
                $row['customer_name'],
                $row['customer_phone'],
                $row['package_name'],
                '৳' . number_format($row['amount'], 2)
            ]);
        }
    }
    fclose($output);
    exit;
}


// ── 5. STATS CALCULATIONS (REAL-TIME REVENUE SUMMARY) ───────────────────────
// Calculate statistics filtered by period if selected, otherwise lifetime
$stats_where_wt = ["type = 'topup'"];
$stats_where_p = ["status = 'COMPLETED'", "invoice_id NOT LIKE 'WALLET-%'"];
$stats_where_sales = ["status = 'COMPLETED'"];

$stats_params_wt = [];
$stats_params_p = [];
$stats_params_sales = [];

if (!empty($date_start)) {
    $stats_where_wt[] = "created_at >= ?";
    $stats_params_wt[] = $date_start . " 00:00:00";
    
    $stats_where_p[] = "created_at >= ?";
    $stats_params_p[] = $date_start . " 00:00:00";
    
    $stats_where_sales[] = "created_at >= ?";
    $stats_params_sales[] = $date_start . " 00:00:00";
}
if (!empty($date_end)) {
    $stats_where_wt[] = "created_at <= ?";
    $stats_params_wt[] = $date_end . " 23:59:59";
    
    $stats_where_p[] = "created_at <= ?";
    $stats_params_p[] = $date_end . " 23:59:59";
    
    $stats_where_sales[] = "created_at <= ?";
    $stats_params_sales[] = $date_end . " 23:59:59";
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

// Monthly Cash Revenue (Real-time current month)
$mon_dep = $db->query("SELECT SUM(amount) FROM vpn_wallet_transactions WHERE type = 'topup' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn() ?: 0;
$mon_dir = $db->query("SELECT SUM(amount) FROM vpn_payments WHERE status = 'COMPLETED' AND invoice_id NOT LIKE 'WALLET-%' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn() ?: 0;
$monthly_cash_revenue = (float)$mon_dep + (float)$mon_dir;

// Daily Cash Revenue (Real-time current day)
$day_dep = $db->query("SELECT SUM(amount) FROM vpn_wallet_transactions WHERE type = 'topup' AND DATE(created_at) = CURRENT_DATE()")->fetchColumn() ?: 0;
$day_dir = $db->query("SELECT SUM(amount) FROM vpn_payments WHERE status = 'COMPLETED' AND invoice_id NOT LIKE 'WALLET-%' AND DATE(created_at) = CURRENT_DATE()")->fetchColumn() ?: 0;
$daily_cash_revenue = (float)$day_dep + (float)$day_dir;

include 'layout/header.php';
?>

<?php if (isset($_GET['status']) && $_GET['status'] === 'deleted'): ?>
<div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; padding: 1rem 1.5rem; border-radius: 0.75rem; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; font-weight: 500; backdrop-filter: blur(8px);">
    <div>
        <i class="fas fa-trash-alt" style="margin-right: 8px;"></i>
        Transaction record permanently deleted from the database ledger successfully.
    </div>
    <button type="button" onclick="this.parentElement.remove();" style="background: transparent; border: none; color: #ef4444; cursor: pointer; font-size: 1.2rem; display: flex; align-items: center; justify-content: center; outline: none; padding: 0;">
        <i class="fas fa-times"></i>
    </button>
</div>
<?php endif; ?>

<style>
/* Dashboard Styles & Premium Aesthetics */
.tab-switcher {
    display: flex;
    gap: 10px;
    margin-bottom: 1.5rem;
    border-bottom: 1px solid var(--border);
    padding-bottom: 10px;
}
.tab-btn {
    background: transparent;
    border: none;
    color: var(--text-muted);
    font-size: 1rem;
    font-weight: 600;
    padding: 0.5rem 1.5rem;
    cursor: pointer;
    border-radius: 0.75rem;
    transition: all 0.3s ease;
}
.tab-btn.active {
    background: rgba(99, 102, 241, 0.12);
    color: #6366f1;
    border: 1px solid rgba(99, 102, 241, 0.25);
}
.tab-btn:hover:not(.active) {
    color: white;
    background: rgba(255,255,255,0.03);
}
.trend-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid rgba(255,255,255,0.03);
}
.trend-item:last-child {
    border-bottom: none;
}
.trend-bar-bg {
    background: rgba(255,255,255,0.03);
    border-radius: 10px;
    height: 6px;
    width: 100%;
    margin-top: 4px;
    overflow: hidden;
}
.trend-bar {
    background: linear-gradient(to right, #6366f1, #10b981);
    height: 100%;
    border-radius: 10px;
}
.filter-form {
    display: grid;
    grid-template-columns: 2fr 1.2fr 1.2fr 1fr 1fr auto;
    gap: 1rem;
    align-items: end;
    margin-bottom: 1.5rem;
    background: rgba(255, 255, 255, 0.01);
    padding: 1.25rem;
    border-radius: 1.25rem;
    border: 1px solid var(--border);
}
@media (max-width: 768px) {
    .filter-form {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- Top Statistics Grid -->
<div class="stats-grid" style="margin-bottom: 2rem;">
    <div class="stat-card" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.12), rgba(99, 102, 241, 0.08)); border: 1px solid rgba(16, 185, 129, 0.2);">
        <div class="stat-label">My Earnings / Income (<?= getPeriodLabel($period, $month) ?>)</div>
        <div class="stat-value" style="color: #10b981;">৳<?= number_format($total_cash_revenue, 2) ?></div>
        <div class="stat-trend" style="color: var(--text-muted);"><i class="fas fa-wallet" style="margin-right: 5px;"></i> Actual Net Income (My Profit)</div>
    </div>
    <div class="stat-card" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.12), rgba(168, 85, 247, 0.08)); border: 1px solid rgba(99, 102, 241, 0.2);">
        <div class="stat-label">Subscription Sales (<?= getPeriodLabel($period, $month) ?>)</div>
        <div class="stat-value" style="color: #6366f1;">৳<?= number_format($total_package_sales, 2) ?></div>
        <div class="stat-trend" style="color: var(--text-muted);"><i class="fas fa-box-open" style="margin-right: 5px;"></i> Total Plan Purchases</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Income This Month</div>
        <div class="stat-value">৳<?= number_format($monthly_cash_revenue, 2) ?></div>
        <div class="stat-trend" style="color: #10b981;"><i class="fas fa-arrow-trend-up"></i> Active Billing Month</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Today's Income</div>
        <div class="stat-value">৳<?= number_format($daily_cash_revenue, 2) ?></div>
        <div class="stat-trend" style="color: #a855f7;"><i class="fas fa-circle-notch fa-spin"></i> Live Daily Tracking</div>
    </div>
</div>

    <!-- Ledger Tables Card -->
    <div class="card">
        <div class="tab-switcher">
            <button class="tab-btn <?= $active_tab === 'inflow' ? 'active' : '' ?>" onclick="switchTab('inflow')">
                <i class="fas fa-arrow-trend-up" style="margin-right: 8px;"></i> Cash Inflows (Deposits & Direct)
            </button>
            <button class="tab-btn <?= $active_tab === 'sales' ? 'active' : '' ?>" onclick="switchTab('sales')">
                <i class="fas fa-shopping-bag" style="margin-right: 8px;"></i> Package Sales Volume
            </button>
        </div>

        <!-- Advanced Filter & Search bar -->
        <form class="filter-form" method="GET">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($active_tab) ?>">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Search Transaction</label>
                <div style="position: relative;">
                    <input type="text" name="search" class="form-control" placeholder="Customer Name, Invoice ID, Package..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Period Preset</label>
                <select name="period" class="form-control" onchange="clearMonthAndSubmit(this)" style="background: rgba(0,0,0,0.2); border: 1px solid var(--border); color: white; border-radius: 0.75rem; padding: 0.6rem 1rem; outline: none; cursor: pointer; width: 100%;">
                    <option value="all" <?= $period == 'all' ? 'selected' : '' ?> style="background: #0f172a; color: white;">All Time</option>
                    <option value="today" <?= $period == 'today' ? 'selected' : '' ?> style="background: #0f172a; color: white;">Today</option>
                    <option value="yesterday" <?= $period == 'yesterday' ? 'selected' : '' ?> style="background: #0f172a; color: white;">Yesterday</option>
                    <option value="this_month" <?= $period == 'this_month' ? 'selected' : '' ?> style="background: #0f172a; color: white;">This Month</option>
                    <option value="last_month" <?= $period == 'last_month' ? 'selected' : '' ?> style="background: #0f172a; color: white;">Last Month</option>
                    <option value="this_year" <?= $period == 'this_year' ? 'selected' : '' ?> style="background: #0f172a; color: white;">This Year</option>
                    <option value="last_year" <?= $period == 'last_year' ? 'selected' : '' ?> style="background: #0f172a; color: white;">Last Year</option>
                    <?php if ($period == 'custom'): ?>
                        <option value="custom" selected style="background: #0f172a; color: white;">Custom Range</option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Select Month (<?= date('Y') ?>)</label>
                <select name="month" class="form-control" onchange="clearPeriodAndSubmit(this)" style="background: rgba(0,0,0,0.2); border: 1px solid var(--border); color: white; border-radius: 0.75rem; padding: 0.6rem 1rem; outline: none; cursor: pointer; width: 100%;">
                    <option value="" <?= empty($month) ? 'selected' : '' ?> style="background: #0f172a; color: #94a3b8;">-- Choose Month --</option>
                    <option value="1" <?= $month == '1' ? 'selected' : '' ?> style="background: #0f172a; color: white;">January</option>
                    <option value="2" <?= $month == '2' ? 'selected' : '' ?> style="background: #0f172a; color: white;">February</option>
                    <option value="3" <?= $month == '3' ? 'selected' : '' ?> style="background: #0f172a; color: white;">March</option>
                    <option value="4" <?= $month == '4' ? 'selected' : '' ?> style="background: #0f172a; color: white;">April</option>
                    <option value="5" <?= $month == '5' ? 'selected' : '' ?> style="background: #0f172a; color: white;">May</option>
                    <option value="6" <?= $month == '6' ? 'selected' : '' ?> style="background: #0f172a; color: white;">June</option>
                    <option value="7" <?= $month == '7' ? 'selected' : '' ?> style="background: #0f172a; color: white;">July</option>
                    <option value="8" <?= $month == '8' ? 'selected' : '' ?> style="background: #0f172a; color: white;">August</option>
                    <option value="9" <?= $month == '9' ? 'selected' : '' ?> style="background: #0f172a; color: white;">September</option>
                    <option value="10" <?= $month == '10' ? 'selected' : '' ?> style="background: #0f172a; color: white;">October</option>
                    <option value="11" <?= $month == '11' ? 'selected' : '' ?> style="background: #0f172a; color: white;">November</option>
                    <option value="12" <?= $month == '12' ? 'selected' : '' ?> style="background: #0f172a; color: white;">December</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Start Date</label>
                <input type="date" name="date_start" class="form-control" value="<?= htmlspecialchars($date_start) ?>">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">End Date</label>
                <input type="date" name="date_end" class="form-control" value="<?= htmlspecialchars($date_end) ?>">
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary" style="padding: 0.9rem 1.5rem;" title="Apply Filters"><i class="fas fa-filter"></i></button>
                <a href="?tab=<?= htmlspecialchars($active_tab) ?>" class="btn btn-outline" style="padding: 0.9rem 1.5rem;" title="Reset Filters"><i class="fas fa-rotate"></i></a>
            </div>
        </form>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h3 style="color: white; margin: 0; font-size: 1.25rem;">
                <?= $active_tab === 'inflow' ? 'Cash Inflow Ledger' : 'VPN Plan Purchase Log' ?>
                <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: normal; margin-left: 8px;">
                    (Showing <?= count($active_tab === 'inflow' ? $inflows : $sales) ?> entries)
                </span>
            </h3>
            
            <a href="?tab=<?= htmlspecialchars($active_tab) ?>&search=<?= urlencode($search) ?>&date_start=<?= urlencode($date_start) ?>&date_end=<?= urlencode($date_end) ?>&period=<?= urlencode($period) ?>&month=<?= urlencode($month) ?>&export=csv" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.85rem; border-color: rgba(16, 185, 129, 0.3); color: #10b981;">
                <i class="fas fa-file-csv" style="margin-right: 6px;"></i> Export to CSV
            </a>
        </div>

        <div class="table-container" style="box-shadow: none; border: none; background: transparent; padding: 0; margin: 0;">
            <table>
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
                                <td data-label="Date & Time"><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                                <td data-label="Type">
                                    <?php if ($row['tx_type'] === 'deposit'): ?>
                                        <span class="badge" style="background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.2);">Wallet Deposit</span>
                                    <?php else: ?>
                                        <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: #6366f1; border: 1px solid rgba(99,102,241,0.2);">Direct Gateway</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Invoice / TX ID"><code style="background: rgba(255,255,255,0.05); padding: 0.2rem 0.5rem; border-radius: 0.25rem; font-size: 0.85rem;"><?= htmlspecialchars($row['invoice_id']) ?></code></td>
                                <td data-label="Customer" style="font-weight: 600;">
                                    <?= htmlspecialchars($row['customer_name']) ?>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: normal;"><?= htmlspecialchars($row['customer_phone']) ?></div>
                                </td>
                                <td data-label="Description" style="color: #94a3b8;"><?= htmlspecialchars($row['description']) ?></td>
                                <td data-label="Amount" style="text-align: right; font-weight: 700; color: #10b981;">৳<?= number_format($row['amount'], 2) ?></td>
                                <td data-label="Actions" style="text-align: center;">
                                    <button class="btn btn-outline" onclick="confirmDelete(<?= $row['tx_id'] ?>, '<?= $row['tx_type'] ?>', 'inflow')" style="padding: 0.35rem 0.75rem; font-size: 0.85rem; border-color: rgba(239, 68, 68, 0.3); color: #ef4444; background: transparent; border-radius: 0.5rem; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(239, 68, 68, 0.1)';" onmouseout="this.style.background='transparent';" title="Delete Transaction">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($inflows)): ?>
                            <tr><td colspan="7" style="text-align: center; color: var(--text-muted); padding: 4rem;">No matching cash inflow transactions found.</td></tr>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php foreach ($sales as $row): ?>
                            <tr>
                                <td data-label="Date & Time"><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                                <td data-label="Sale ID"><code>#<?= $row['sale_id'] ?></code></td>
                                <td data-label="Invoice ID"><code style="background: rgba(255,255,255,0.05); padding: 0.2rem 0.5rem; border-radius: 0.25rem; font-size: 0.85rem;"><?= htmlspecialchars($row['invoice_id']) ?></code></td>
                                <td data-label="Customer" style="font-weight: 600;">
                                    <?= htmlspecialchars($row['customer_name']) ?>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: normal;"><?= htmlspecialchars($row['customer_phone']) ?></div>
                                </td>
                                <td data-label="Package Name"><span class="badge badge-primary"><?= htmlspecialchars($row['package_name']) ?></span></td>
                                <td data-label="Amount" style="text-align: right; font-weight: 700; color: #6366f1;">৳<?= number_format($row['amount'], 2) ?></td>
                                <td data-label="Actions" style="text-align: center;">
                                    <button class="btn btn-outline" onclick="confirmDelete(<?= $row['sale_id'] ?>, 'package_sale', 'sales')" style="padding: 0.35rem 0.75rem; font-size: 0.85rem; border-color: rgba(239, 68, 68, 0.3); color: #ef4444; background: transparent; border-radius: 0.5rem; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(239, 68, 68, 0.1)';" onmouseout="this.style.background='transparent';" title="Delete Record">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($sales)): ?>
                            <tr><td colspan="7" style="text-align: center; color: var(--text-muted); padding: 4rem;">No matching package sales records found.</td></tr>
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
        periodSelect.value = ''; // clear period preset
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
        window.location.href = `earnings.php?delete_tx=${id}&type=${type}&tab=${tab}`;
    }
}
</script>

<?php include 'layout/footer.php'; ?>
