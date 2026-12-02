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

// Date Filters
$filter = $_GET['filter'] ?? 'month';
$reseller_filter = $_GET['reseller'] ?? 'all';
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

// Fetch Resellers for Filter
$all_resellers = $db->fetchAll("SELECT username, fullname FROM users WHERE company_id = ? AND role = 'reseller' ORDER BY username ASC", [$company_id]);

// Build Query for Stats
$stats_sql = "SELECT 
                SUM(total_price) as total_purchased, 
                SUM(paid_amount) as total_paid,
                SUM(total_price - paid_amount) as total_due,
                count(*) as transaction_count
              FROM purchase_history 
              WHERE company_id = ? AND date(date) >= ? AND date(date) <= ?";
$params = [$company_id, $start_date, $end_date];

if ($reseller_filter !== 'all') {
    $stats_sql .= " AND reseller_name = ?";
    $params[] = $reseller_filter;
}
$stats = $db->fetchOne($stats_sql, $params);

// Breakdown by Reseller
$reseller_sql = "SELECT reseller_name, 
                 SUM(total_price) as total_value, 
                 SUM(paid_amount) as paid, 
                 SUM(total_price - paid_amount) as due,
                 count(*) as count
                 FROM purchase_history 
                 WHERE company_id = ? AND date(date) >= ? AND date(date) <= ?";
$res_params = [$company_id, $start_date, $end_date];

if ($reseller_filter !== 'all') {
    $reseller_sql .= " AND reseller_name = ?";
    $res_params[] = $reseller_filter;
}
$reseller_sql .= " GROUP BY reseller_name ORDER BY total_value DESC";
$reseller_breakdown = $db->fetchAll($reseller_sql, $res_params);

// Detailed Logs
$logs_sql = "SELECT * FROM purchase_history 
             WHERE company_id = ? AND date(date) >= ? AND date(date) <= ?";
$log_params = [$company_id, $start_date, $end_date];

if ($reseller_filter !== 'all') {
    $logs_sql .= " AND reseller_name = ?";
    $log_params[] = $reseller_filter;
}
$logs_sql .= " ORDER BY date DESC LIMIT 100";
$logs = $db->fetchAll($logs_sql, $log_params);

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
    <title><?= htmlspecialchars($company['company_name']) ?> | Reseller Purchases</title>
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
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; gap: 20px; flex-wrap: wrap;">
            <div>
                <a href="index.php" class="filter-btn" style="padding: 6px 12px; font-size:12px; display:inline-flex; align-items:center; gap:6px; margin-bottom:12px;">
                    <i class="fas fa-arrow-left"></i> Back to Reports
                </a>
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Reseller Purchases</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Track voucher batches assigned to resellers, total billed, amount paid, and outstanding dues.</p>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
                <a href="reseller_purchases.php?filter=today&reseller=<?= $reseller_filter ?>" class="filter-btn <?= $filter === 'today' ? 'active' : '' ?>">Today</a>
                <a href="reseller_purchases.php?filter=month&reseller=<?= $reseller_filter ?>" class="filter-btn <?= $filter === 'month' ? 'active' : '' ?>">This Month</a>
                <a href="reseller_purchases.php?filter=prev_month&reseller=<?= $reseller_filter ?>" class="filter-btn <?= $filter === 'prev_month' ? 'active' : '' ?>">Last Month</a>
                <a href="reseller_purchases.php?filter=year&reseller=<?= $reseller_filter ?>" class="filter-btn <?= $filter === 'year' ? 'active' : '' ?>">This Year</a>
                <a href="reseller_purchases.php?filter=prev_year&reseller=<?= $reseller_filter ?>" class="filter-btn <?= $filter === 'prev_year' ? 'active' : '' ?>">Last Year</a>
                <a href="reseller_purchases.php?filter=all&reseller=<?= $reseller_filter ?>" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">All Time</a>
            </div>
        </header>

        <!-- Dynamic Filter Form -->
        <div style="margin-bottom:30px;">
            <form action="reseller_purchases.php" method="GET" style="display: flex; gap: 12px; align-items: center; background: rgba(99, 102, 241, 0.04); padding: 16px; border-radius: 16px; border: 1px solid var(--glass-border); width: fit-content; flex-wrap: wrap;">
                <input type="hidden" name="filter" value="custom">
                
                <div style="display:flex; flex-direction:column; gap:4px;">
                    <label style="font-size: 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Reseller</label>
                    <select name="reseller" class="input-field" style="width: auto; padding: 0 12px; font-size: 12px; height: 34px; border-radius:8px;">
                        <option value="all" <?= $reseller_filter === 'all' ? 'selected' : '' ?>>All Resellers</option>
                        <?php foreach ($all_resellers as $res): ?>
                            <option value="<?= htmlspecialchars($res['username']) ?>" <?= $reseller_filter === $res['username'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($res['username']) ?> (<?= htmlspecialchars($res['fullname']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display:flex; flex-direction:column; gap:4px;">
                    <label style="font-size: 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">From</label>
                    <input type="date" name="start_date" value="<?= $start_date ?>" class="input-field" style="width: 135px; padding: 4px 10px; font-size: 12px; height: 34px; border-radius:8px;">
                </div>
                <div style="display:flex; flex-direction:column; gap:4px; margin: 0 2px; align-self: flex-end; padding-bottom:8px;">
                    <span style="color: var(--text-muted); font-size: 12px;">to</span>
                </div>
                <div style="display:flex; flex-direction:column; gap:4px;">
                    <label style="font-size: 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">To</label>
                    <input type="date" name="end_date" value="<?= $end_date ?>" class="input-field" style="width: 135px; padding: 4px 10px; font-size: 12px; height: 34px; border-radius:8px;">
                </div>
                <div style="align-self: flex-end;">
                    <button type="submit" class="filter-btn active" style="padding: 0 16px; height: 34px; border: none; cursor: pointer; border-radius:8px;">Filter</button>
                </div>
            </form>
        </div>

        <!-- Stats Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; margin-bottom: 30px;">
            <div class="stat-card" style="border-left: 4px solid #6366f1;">
                <div class="stat-title">Total Purchase Value</div>
                <div class="stat-value" style="color: #6366f1;">৳ <?= number_format($stats['total_purchased'] ?? 0, 2) ?></div>
                <p style="font-size: 11px; color: var(--text-muted); margin: 0;">(Total value assigned to resellers)</p>
            </div>
            <div class="stat-card" style="border-left: 4px solid #10b981;">
                <div class="stat-title">Total Payments Received</div>
                <div class="stat-value" style="color: #10b981;">৳ <?= number_format($stats['total_paid'] ?? 0, 2) ?></div>
                <p style="font-size: 11px; color: var(--text-muted); margin: 0;">(Sum of collections from resellers)</p>
            </div>
            <div class="stat-card" style="border-left: 4px solid #ef4444; background: rgba(239, 68, 68, 0.03);">
                <div class="stat-title" style="color: #ef4444;">Total Outstanding Due</div>
                <div class="stat-value" style="color: #ef4444;">৳ <?= number_format($stats['total_due'] ?? 0, 2) ?></div>
                <p style="font-size: 11px; color: var(--text-muted); margin: 0;">(Remaining balance for this period)</p>
            </div>
            <div class="stat-card" style="border-left: 4px solid #f59e0b;">
                <div class="stat-title">Transactions</div>
                <div class="stat-value" style="color:#f59e0b;"><?= number_format($stats['transaction_count'] ?? 0) ?></div>
                <p style="font-size: 11px; color: var(--text-muted); margin: 0;">(Buy events recorded)</p>
            </div>
        </div>

        <div class="admin-grid" style="grid-template-columns: repeat(2, 1fr); gap: 24px;">
            <!-- Breakdown by Reseller -->
            <div class="glass-panel-wrapper">
                <div class="glass-panel-header">
                    <h3><i class="fas fa-users" style="color:#818cf8;"></i> Breakdown by Reseller</h3>
                </div>
                <div style="overflow-x: auto;">
                    <table class="log-table">
                        <thead>
                            <tr>
                                <th>Reseller</th>
                                <th>Value</th>
                                <th>Paid</th>
                                <th>Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reseller_breakdown)): ?>
                                <tr><td colspan="4" style="text-align: center; padding: 20px; color: var(--text-muted);">No records found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($reseller_breakdown as $row): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row['reseller_name']) ?></strong></td>
                                        <td>৳ <?= number_format($row['total_value'], 2) ?></td>
                                        <td style="color: #10b981; font-weight:700;">৳ <?= number_format($row['paid'], 2) ?></td>
                                        <td style="color: #ef4444; font-weight: 700;">৳ <?= number_format($row['due'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="glass-panel-wrapper">
                <div class="glass-panel-header">
                    <h3><i class="fas fa-history" style="color:#6366f1;"></i> Recent Transactions</h3>
                </div>
                <div style="overflow-x: auto;">
                    <table class="log-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Reseller / Info</th>
                                <th style="text-align: right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr><td colspan="3" style="text-align: center; padding: 20px; color: var(--text-muted);">No records.</td></tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><small><?= date("d M, H:i", strtotime($log['date'])) ?></small></td>
                                        <td>
                                            <strong><?= htmlspecialchars($log['reseller_name']) ?></strong>
                                            <div style="font-size: 11px; color: var(--text-muted); margin-top:2px;"><?= htmlspecialchars($log['voucher_count']) ?>x <?= htmlspecialchars($log['profile_name']) ?></div>
                                        </td>
                                        <td style="text-align: right;"><strong style="color:var(--text-main);">৳ <?= number_format($log['total_price'], 2) ?></strong></td>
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
