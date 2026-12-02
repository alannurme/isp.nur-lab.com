<?php
// reseller/reports.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Financial Reports";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/header.php')) {
    require_once(APPPATH . 'Views/reseller/header.php');
}

$active_page = 'reports';

$current_year = date('Y');
$current_month = date('m');

$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : $current_year;
$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : $current_month;

// Fetch Monthly Stats
$monthly_stats = $db_sq->fetchOne("
    SELECT 
        COUNT(*) as total_sales,
        SUM(price) as total_revenue,
        SUM(price - cost_price) as total_profit
    FROM sales 
    WHERE reseller = ? AND company_id = ? 
    AND YEAR(date) = ? AND MONTH(date) = ? AND reversed = 0
", [$user, $company_id, $selected_year, $selected_month]);

$total_sales = $monthly_stats['total_sales'] ?? 0;
$total_revenue = (float)($monthly_stats['total_revenue'] ?? 0);
$total_profit = (float)($monthly_stats['total_profit'] ?? 0);

// Fetch Daily Breakdown for the selected month
$daily_breakdown = $db_sq->fetchAll("
    SELECT 
        DATE(date) as sale_date,
        COUNT(*) as sales_count,
        SUM(price - cost_price) as daily_profit
    FROM sales 
    WHERE reseller = ? AND company_id = ? 
    AND YEAR(date) = ? AND MONTH(date) = ? AND reversed = 0
    GROUP BY DATE(date)
    ORDER BY sale_date ASC
", [$user, $company_id, $selected_year, $selected_month]);

if (file_exists(__DIR__ . '/layout-header.php')) {
    include('layout-header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-header.php')) {
    include(APPPATH . 'Views/reseller/layout-header.php');
}
?>

<div class="page-header">
    <h1 class="page-title">Financial Reports 📈</h1>
    <p class="page-subtitle">Analyze your performance across months and years</p>
</div>

<!-- Filters -->
<div class="data-card" style="margin-bottom: 24px;">
    <div class="card-body">
        <form method="GET" action="<?= function_exists('base_url') ? base_url('reseller/reports') : '' ?>" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">Year</label>
                <select name="year" class="form-control" style="width: 100%; padding: 10px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                    <?php for($y = $current_year; $y >= 2024; $y--): ?>
                        <option value="<?= $y ?>" <?= $selected_year == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">Month</label>
                <select name="month" class="form-control" style="width: 100%; padding: 10px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                    <?php 
                    for($m = 1; $m <= 12; $m++): 
                        $month_name = date('F', mktime(0, 0, 0, $m, 1));
                    ?>
                        <option value="<?= $m ?>" <?= $selected_month == $m ? 'selected' : '' ?>><?= $month_name ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <button type="submit" class="btn-primary" style="padding: 10px 24px; border-radius: 8px; background: var(--accent-primary); color: white; border: none; font-weight: 600; cursor: pointer;">
                Generate Report
            </button>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 32px;">
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon info">
                <i class="fa fa-shopping-cart"></i>
            </div>
        </div>
        <div class="stat-label">Total Sales</div>
        <div class="stat-value"><?= number_format($total_sales) ?></div>
        <div class="stat-change">
            <span>Units Sold</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon primary">
                <i class="fa fa-money-bill-wave"></i>
            </div>
        </div>
        <div class="stat-label">Total Revenue</div>
        <div class="stat-value">৳<?= number_format($total_revenue, 2) ?></div>
        <div class="stat-change">
            <span>Gross Earnings</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon success">
                <i class="fa fa-chart-line"></i>
            </div>
        </div>
        <div class="stat-label">Net Profit</div>
        <div class="stat-value" style="color: var(--accent-success);">৳<?= number_format($total_profit, 2) ?></div>
        <div class="stat-change positive">
            <i class="fa fa-arrow-up"></i>
            <span>Net Earnings</span>
        </div>
    </div>
</div>

<!-- Breakdown Table -->
<div class="data-card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa fa-list" style="margin-right: 8px; color: var(--accent-primary);"></i>Daily Breakdown</h3>
    </div>
    <div class="card-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>DATE</th>
                        <th>SALES COUNT</th>
                        <th style="text-align: right;">PROFIT</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daily_breakdown)): ?>
                        <tr>
                            <td colspan="3" style="text-align: center; padding: 40px;">
                                <p style="color: var(--text-muted); margin: 0;">No data found for this period</p>
                            </td>
                        </tr>
                    <?php else: foreach ($daily_breakdown as $row): ?>
                        <tr>
                            <td style="font-weight: 600;"><?= date('d M Y', strtotime($row['sale_date'])) ?></td>
                            <td><span class="badge badge-primary"><?= $row['sales_count'] ?></span></td>
                            <td style="text-align: right; font-weight: 700; color: var(--accent-success);">৳<?= number_format($row['daily_profit'] ?? 0, 2) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php 
if (file_exists(__DIR__ . '/layout-footer.php')) {
    include('layout-footer.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-footer.php')) {
    include(APPPATH . 'Views/reseller/layout-footer.php');
}
?>
