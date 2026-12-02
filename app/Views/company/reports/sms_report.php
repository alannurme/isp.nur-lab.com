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
$status_filter = $_GET['status'] ?? 'all';

$params = [$company_id];
$status_sql = '';
if ($status_filter === 'sent' || $status_filter === 'success') {
    $status_sql = " AND status IN ('sent', 'success')";
} elseif ($status_filter === 'failed') {
    $status_sql = " AND status = 'failed'";
}

$logs = [];
$total_sent = 0;
$total_failed = 0;
try {
    $logs = $db->fetchAll(
        "SELECT * FROM sms_logs WHERE company_id = ? $status_sql ORDER BY created_at DESC LIMIT 200",
        $params
    );
    $stats = $db->fetchOne(
        "SELECT 
            SUM(CASE WHEN status IN ('sent', 'success') THEN 1 ELSE 0 END) as sent_cnt,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as fail_cnt
         FROM sms_logs WHERE company_id = ?",
        [$company_id]
    );
    $total_sent = (int)($stats['sent_cnt'] ?? 0);
    $total_failed = (int)($stats['fail_cnt'] ?? 0);
} catch (\Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'ISP') ?> | SMS Delivery Report</title>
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
        .report-table td { padding: 14px 16px; font-size: 13px; color: #e2e8f0; border-bottom: 1px solid rgba(255,255,255,0.04); }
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
                <h2 style="margin:0; font-size:24px; font-weight:800; color:#fff;"><i class="fas fa-comment-sms" style="color:#38bdf8; margin-right:8px;"></i>SMS Delivery Report</h2>
                <p style="margin:4px 0 0; color:#94a3b8; font-size:13px;">অটোমেশন ও ম্যানুয়াল এসএমএস ডেলিভারি রিপোর্ট</p>
            </div>
            <div style="display:flex; gap:8px;">
                <a href="?status=all" class="filter-btn <?= $status_filter === 'all' ? 'active' : '' ?>">All</a>
                <a href="?status=sent" class="filter-btn <?= $status_filter === 'sent' ? 'active' : '' ?>">Sent</a>
                <a href="?status=failed" class="filter-btn <?= $status_filter === 'failed' ? 'active' : '' ?>">Failed</a>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Sent SMS</div>
                <div class="stat-value" style="color:#34d399;"><?= number_format($total_sent) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Failed SMS</div>
                <div class="stat-value" style="color:#f87171;"><?= number_format($total_failed) ?></div>
            </div>
        </div>

        <div class="report-table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Phone</th>
                        <th>Type</th>
                        <th>Message</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="5" style="text-align:center; padding:40px; color:#64748b;">No SMS logs found.</td></tr>
                    <?php else: foreach ($logs as $l): ?>
                        <tr>
                            <td style="white-space:nowrap;"><?= date('d M, Y h:i A', strtotime($l['created_at'])) ?></td>
                            <td style="font-weight:700;"><?= htmlspecialchars($l['phone'] ?? '-') ?></td>
                            <td style="font-size:12px; color:#a5b4fc;"><?= htmlspecialchars($l['sms_type'] ?? 'general') ?></td>
                            <td style="max-width:420px;"><?= htmlspecialchars($l['message'] ?? '') ?></td>
                            <td>
                                <?php if (in_array(strtolower($l['status'] ?? ''), ['sent', 'success'])): ?>
                                    <span class="badge badge-success">Sent</span>
                                <?php else: ?>
                                    <span class="badge badge-danger"><?= htmlspecialchars(ucfirst($l['status'] ?? 'Failed')) ?></span>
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
