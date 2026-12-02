<?php
// reseller/history.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Sales History";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/header.php')) {
    require_once(APPPATH . 'Views/reseller/header.php');
}

$active_page = 'history';

// Date Filtering Logic
$filter = $_GET['filter'] ?? 'all';
$from_date = $_GET['from_date'] ?? '';
$to_date = $_GET['to_date'] ?? '';

$where_clause = "reseller = ? AND company_id = ? AND reversed = 0";
$params = [$user, $company_id];

if ($filter === 'today') {
    $where_clause .= " AND date >= CURDATE()";
} elseif ($filter === 'this_month') {
    $where_clause .= " AND date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";
} elseif ($filter === 'last_month') {
    $where_clause .= " AND date >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-01') AND date < DATE_FORMAT(CURDATE(), '%Y-%m-01')";
} elseif ($filter === 'this_year') {
    $where_clause .= " AND date >= DATE_FORMAT(CURDATE(), '%Y-01-01')";
} elseif ($filter === 'last_year') {
    $where_clause .= " AND date >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 YEAR), '%Y-01-01') AND date < DATE_FORMAT(CURDATE(), '%Y-01-01')";
} elseif ($filter === 'custom' && !empty($from_date) && !empty($to_date)) {
    $where_clause .= " AND date >= ? AND date <= ?";
    $params[] = $from_date . " 00:00:00";
    $params[] = $to_date . " 23:59:59";
}

// Pagination Logic
$limit = 50;
$p_num = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($p_num - 1) * $limit;

$total_res = $db_sq->fetchOne("SELECT count(*) as total FROM sales WHERE $where_clause", $params);
$total_rows = $total_res['total'] ?? 0;
$total_pages = ceil($total_rows / $limit);

$sales_history_sq = $db_sq->fetchAll("SELECT * FROM sales WHERE $where_clause ORDER BY date DESC LIMIT $limit OFFSET $offset", $params);
$sales_history = array();
foreach ($sales_history_sq as $s) {
    $sales_history[] = [
        'date' => date('M/d/Y', strtotime($s['date'])),
        'time' => date('h:i:s A', strtotime($s['date'])),
        'customer' => $s['customer'],
        'profile' => $s['profile'],
        'price' => $s['price'],
        'code' => $s['voucher_code'],
        'comment' => $s['comment']
    ];
}

// Keep track of filter params for pagination links
$extra_params = "&filter=$filter&from_date=$from_date&to_date=$to_date";

if (file_exists(__DIR__ . '/layout-header.php')) {
    include('layout-header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-header.php')) {
    include(APPPATH . 'Views/reseller/layout-header.php');
}
?>

<div class="page-header" style="flex-direction: column; align-items: flex-start; gap: 15px;">
    <div>
        <h1 class="page-title">Sales History 📊</h1>
        <p class="page-subtitle">Track your voucher distribution and revenue metrics</p>
    </div>

    <!-- Filter UI -->
    <div style="background: var(--bg-elevated); padding: 15px; border-radius: var(--radius-md); border: 1px solid var(--border-color); width: 100%;">
        <form method="GET" action="<?= function_exists('base_url') ? base_url('reseller/history') : '' ?>" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 6px;">Quick Range</label>
                <div style="display: flex; gap: 5px;">
                    <a href="<?= function_exists('base_url') ? base_url('reseller/history?filter=today') : '?filter=today' ?>" class="btn-filter <?= $filter == 'today' ? 'active' : '' ?>">Today</a>
                    <a href="<?= function_exists('base_url') ? base_url('reseller/history?filter=this_month') : '?filter=this_month' ?>" class="btn-filter <?= $filter == 'this_month' ? 'active' : '' ?>">This Month</a>
                    <a href="<?= function_exists('base_url') ? base_url('reseller/history?filter=last_month') : '?filter=last_month' ?>" class="btn-filter <?= $filter == 'last_month' ? 'active' : '' ?>">Last Month</a>
                    <a href="<?= function_exists('base_url') ? base_url('reseller/history?filter=this_year') : '?filter=this_year' ?>" class="btn-filter <?= $filter == 'this_year' ? 'active' : '' ?>">This Year</a>
                    <a href="<?= function_exists('base_url') ? base_url('reseller/history?filter=last_year') : '?filter=last_year' ?>" class="btn-filter <?= $filter == 'last_year' ? 'active' : '' ?>">Last Year</a>
                </div>
            </div>
            
            <div style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap;">
                <input type="hidden" name="filter" value="custom">
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 6px;">From</label>
                    <input type="date" name="from_date" value="<?= htmlspecialchars($from_date) ?>" class="input-field-sm">
                </div>
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 6px;">To</label>
                    <input type="date" name="to_date" value="<?= htmlspecialchars($to_date) ?>" class="input-field-sm">
                </div>
                <button type="submit" class="btn-primary-sm" style="padding: 10px 20px;"><i class="fa fa-search"></i> FILTER</button>
                <a href="<?= function_exists('base_url') ? base_url('reseller/history') : 'history.php' ?>" class="btn-secondary-sm" style="padding: 10px 20px; text-decoration: none;">RESET</a>
            </div>
        </form>
    </div>
</div>

<style>
    .btn-filter {
        padding: 6px 12px;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid var(--border-color);
        color: var(--text-muted);
        text-decoration: none;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.2s;
    }
    .btn-filter:hover {
        background: rgba(99, 102, 241, 0.1);
        color: var(--accent-primary);
        border-color: var(--accent-primary);
    }
    .btn-filter.active {
        background: var(--accent-primary);
        color: white;
        border-color: var(--accent-primary);
    }
    .input-field-sm {
        padding: 8px 12px;
        background: var(--bg-main);
        border: 1px solid var(--border-color);
        border-radius: 6px;
        color: var(--text-primary);
        font-size: 13px;
    }
    .btn-primary-sm {
        background: var(--accent-primary);
        color: white;
        border: none;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }
    .btn-secondary-sm {
        background: var(--bg-elevated);
        color: var(--text-primary);
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }
</style>

<div class="data-card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa fa-line-chart" style="margin-right: 8px; color: var(--accent-success);"></i>Transaction Records (<?= count($sales_history) ?>)</h3>
    </div>

    <div class="card-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table class="modern-table">
                <thead>
                    <tr><th>DATE / TIME</th><th>VOUCHER</th><th>CUSTOMER</th><th>PROFILE</th><th>PRICE</th><th>STATUS</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($sales_history)): ?>
                        <tr><td colspan="6" style="text-align: center; padding: 60px 20px;">
                            <i class="fa fa-line-chart" style="font-size: 48px; display: block; margin-bottom: 16px; opacity: 0.3; color: var(--text-muted);"></i>
                            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">No sales recorded yet</p>
                        </td></tr>
                    <?php else: foreach ($sales_history as $sale): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 700; font-size: 14px; color: var(--text-primary); margin-bottom: 2px;"><?= htmlspecialchars($sale['date']) ?></div>
                                <div style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($sale['time']) ?></div>
                            </td>
                            <td><div style="font-family: 'Poppins', sans-serif; font-weight: 700; color: var(--accent-primary); letter-spacing: 0.5px;"><?= htmlspecialchars($sale['code']) ?></div></td>
                            <td style="font-weight: 600; color: var(--text-primary);"><?= htmlspecialchars($sale['customer']) ?></td>
                            <td><span class="badge badge-success"><?= strtoupper(htmlspecialchars($sale['profile'])) ?></span></td>
                            <td style="font-weight: 700; color: var(--accent-success);">৳<?= number_format($sale['price'], 2) ?></td>
                            <td><span style="font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;"><?= htmlspecialchars($sale['comment']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <?php if ($total_pages > 1): ?>
        <div style="display: flex; justify-content: center; gap: 8px; padding: 20px; border-top: 1px solid var(--border-color);">
            <?php if ($p_num > 1): ?>
                <a href="<?= function_exists('base_url') ? base_url('reseller/history?page=' . ($p_num - 1) . $extra_params) : '?page=' . ($p_num - 1) . $extra_params ?>" style="padding: 8px 16px; background: var(--bg-elevated); color: var(--text-primary); text-decoration: none; border-radius: 8px; border: 1px solid var(--border-color); font-size: 13px;">Previous</a>
            <?php endif; ?>
            
            <span style="padding: 8px 16px; color: var(--text-primary); font-size: 13px; font-weight: 600;">Page <?= $p_num ?> of <?= $total_pages ?></span>
            
            <?php if ($p_num < $total_pages): ?>
                <a href="<?= function_exists('base_url') ? base_url('reseller/history?page=' . ($p_num + 1) . $extra_params) : '?page=' . ($p_num + 1) . $extra_params ?>" style="padding: 8px 16px; background: var(--bg-elevated); color: var(--text-primary); text-decoration: none; border-radius: 8px; border: 1px solid var(--border-color); font-size: 13px;">Next</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php 
if (file_exists(__DIR__ . '/layout-footer.php')) {
    include('layout-footer.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-footer.php')) {
    include(APPPATH . 'Views/reseller/layout-footer.php');
}
?>
