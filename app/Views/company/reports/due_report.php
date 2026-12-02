<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
}
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    header("Location: " . (function_exists('base_url') ? base_url('login') : "../../index.php"));
    exit;
}

if (!class_exists('Database')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$search = trim($_GET['search'] ?? '');

$params = [$company_id];
$search_sql = '';
if ($search !== '') {
    $search_sql = " AND (u.username LIKE ? OR u.fullname LIKE ? OR u.phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$due_customers = $db->fetchAll(
    "SELECT u.id, u.username, u.fullname, u.phone, u.connection_type, u.status, u.due_disabled_at,
            COUNT(s.id) as unpaid_bills,
            COALESCE(SUM(s.price), 0) as total_due,
            MIN(s.date) as oldest_due_date,
            MAX(s.date) as latest_due_date
     FROM users u
     JOIN sales s ON s.customer = u.username AND s.company_id = u.company_id
     WHERE u.company_id = ? AND u.role = 'customer' AND s.payment_status = 'unpaid' AND s.reversed = 0 $search_sql
     GROUP BY u.id
     ORDER BY total_due DESC",
    $params
);

$grand_total_due = 0;
$disabled_due_count = 0;
foreach ($due_customers as $dc) {
    $grand_total_due += (float)$dc['total_due'];
    if (!empty($dc['due_disabled_at']) || $dc['status'] === 'inactive') {
        $disabled_due_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'ISP') ?> | Due & Unpaid Report</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'includes/favicon.php' : __DIR__ . '/../../../includes/favicon.php';
    if (file_exists($fav_file)) include $fav_file;
    ?>
    <style>
        .main-content { padding: 24px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 24px; }
        .stat-card { background: rgba(30, 41, 59, 0.55); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 20px; }
        .stat-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.6px; color: #94a3b8; font-weight: 700; }
        .stat-value { font-size: 24px; font-weight: 800; color: #fff; margin-top: 6px; }
        .report-table-wrap { background: rgba(15, 23, 42, 0.65); border: 1px solid rgba(255,255,255,0.08); border-radius: 18px; overflow-x: auto; }
        .report-table { width: 100%; border-collapse: collapse; text-align: left; }
        .report-table th { padding: 14px 16px; font-size: 11px; text-transform: uppercase; color: #94a3b8; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .report-table td { padding: 14px 16px; font-size: 13.5px; color: #e2e8f0; border-bottom: 1px solid rgba(255,255,255,0.04); }
        .badge { padding: 4px 10px; border-radius: 99px; font-size: 11px; font-weight: 700; }
        .badge-danger { background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.3); }
        .badge-success { background: rgba(16,185,129,0.15); color: #34d399; border: 1px solid rgba(16,185,129,0.3); }
    </style>
</head>
<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) include $side_file;
    ?>
    <main class="main-content">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; margin-bottom:24px;">
            <div>
                <h2 style="margin:0; font-size:24px; font-weight:800; color:#fff;"><i class="fas fa-file-invoice-dollar" style="color:#f43f5e; margin-right:8px;"></i>Customer Due & Unpaid Report</h2>
                <p style="margin:4px 0 0; color:#94a3b8; font-size:13px;">বকেয়া বিল থাকা কাস্টমারদের তালিকা ও মোট পাওনা হিসাব</p>
            </div>
            <form method="GET" style="display:flex; gap:8px;">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search name, username, phone..." class="input-field" style="padding:9px 14px; border-radius:10px; min-width:240px;">
                <button type="submit" class="filter-btn active" style="border:none; cursor:pointer; padding:0 18px;"><i class="fas fa-search"></i></button>
            </form>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Unpaid / Due Amount</div>
                <div class="stat-value" style="color:#f87171;">৳<?= number_format($grand_total_due, 2) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Customers With Due</div>
                <div class="stat-value"><?= count($due_customers) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Inactive / Due-Disabled</div>
                <div class="stat-value" style="color:#fbbf24;"><?= $disabled_due_count ?></div>
            </div>
        </div>

        <div class="report-table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Type</th>
                        <th>Unpaid Bills</th>
                        <th>Total Due</th>
                        <th>Oldest Due Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($due_customers)): ?>
                        <tr><td colspan="7" style="text-align:center; padding:40px; color:#64748b;">No unpaid/due customers found.</td></tr>
                    <?php else: foreach ($due_customers as $c): ?>
                        <tr>
                            <td>
                                <div style="font-weight:700; color:#fff;"><?= htmlspecialchars(!empty($c['fullname']) ? $c['fullname'] : $c['username']) ?></div>
                                <div style="font-size:11.5px; color:#818cf8;">@<?= htmlspecialchars($c['username']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($c['phone'] ?: '-') ?></td>
                            <td style="text-transform:uppercase; font-size:12px;"><?= htmlspecialchars($c['connection_type'] ?? 'pppoe') ?></td>
                            <td><?= (int)$c['unpaid_bills'] ?></td>
                            <td style="font-weight:800; color:#f87171;">৳<?= number_format((float)$c['total_due'], 2) ?></td>
                            <td><?= date('d M, Y', strtotime($c['oldest_due_date'])) ?></td>
                            <td>
                                <?php if (($c['status'] ?? 'active') === 'inactive'): ?>
                                    <span class="badge badge-danger">Inactive</span>
                                <?php else: ?>
                                    <span class="badge badge-success">Active</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
