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

// 1. Data Retention Policy: Auto-purge logs older than 90 days
$db->exec("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");

// 2. Pagination Settings
$limit = 20; // items per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > 5) $page = 5; // Capped at 5 pages as requested
$offset = ($page - 1) * $limit;

// Filters
$role_filter = $_GET['role'] ?? 'all';
$action_filter = $_GET['action'] ?? 'all';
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
    $start_date = date('Y-m-d', strtotime('-90 days')); // Only show last 90 days
    $end_date = date('Y-m-d');
}

// Build Query for Data
$sql = "SELECT al.*, u.fullname, u.username 
        FROM activity_logs al 
        LEFT JOIN users u ON al.user_id = u.id 
        WHERE al.company_id = ? AND date(al.created_at) >= ? AND date(al.created_at) <= ?";
$params = [$company_id, $start_date, $end_date];

// Build Count Query for Pagination
$count_sql = "SELECT COUNT(*) as total FROM activity_logs al WHERE al.company_id = ? AND date(al.created_at) >= ? AND date(al.created_at) <= ?";
$count_params = [$company_id, $start_date, $end_date];

if ($role_filter !== 'all') {
    $sql .= " AND al.user_role = ?";
    $count_sql .= " AND al.user_role = ?";
    $params[] = $role_filter;
    $count_params[] = $role_filter;
}

if ($action_filter !== 'all') {
    $sql .= " AND al.action = ?";
    $count_sql .= " AND al.action = ?";
    $params[] = $action_filter;
    $count_params[] = $action_filter;
}

// Get Total Records
$total_records = $db->fetchOne($count_sql, $count_params)['total'];
$total_pages = ceil($total_records / $limit);
if ($total_pages > 5) $total_pages = 5; // Limit to 5 pages

$sql .= " ORDER BY al.created_at DESC LIMIT $limit OFFSET $offset";
$logs = $db->fetchAll($sql, $params);

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    // Fetch all logs matching the filters for Excel export (no pagination limit)
    $export_sql = "SELECT al.*, u.fullname, u.username 
                   FROM activity_logs al 
                   LEFT JOIN users u ON al.user_id = u.id 
                   WHERE al.company_id = ? AND date(al.created_at) >= ? AND date(al.created_at) <= ?";
    $export_params = [$company_id, $start_date, $end_date];
    
    if ($role_filter !== 'all') {
        $export_sql .= " AND al.user_role = ?";
        $export_params[] = $role_filter;
    }
    if ($action_filter !== 'all') {
        $export_sql .= " AND al.action = ?";
        $export_params[] = $action_filter;
    }
    $export_sql .= " ORDER BY al.created_at DESC";
    $export_logs = $db->fetchAll($export_sql, $export_params);

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="activity_report_' . $start_date . '_to_' . $end_date . '.xls"');
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head>
    <meta http-equiv="content-type" content="application/vnd.ms-excel; charset=UTF-8">
    <style>
        .title { font-size: 16px; font-weight: bold; text-align: center; }
        .header { font-weight: bold; background-color: #e6e6e6; }
        td, th { border: 1px solid #ccc; padding: 5px; }
    </style>
    </head>
    <body>
    <table>
        <tr>
            <td colspan="7" class="title">User Activity Report</td>
        </tr>
        <tr>
            <td colspan="7" style="text-align: center;">Company: <?= htmlspecialchars($company['company_name'] ?? '') ?></td>
        </tr>
        <tr>
            <td colspan="7" style="text-align: center;">Period: <?= htmlspecialchars($start_date ?? '') ?> to <?= htmlspecialchars($end_date ?? '') ?></td>
        </tr>
        <tr><td colspan="7"></td></tr>
        <tr class="header">
            <td>Date & Time</td>
            <td>User</td>
            <td>Role</td>
            <td>Action</td>
            <td>Target</td>
            <td>Description</td>
            <td>IP Address</td>
        </tr>
        <?php foreach ($export_logs as $log): ?>
        <tr>
            <td><?= date('d M Y, h:i A', strtotime($log['created_at'] ?? 'now')) ?></td>
            <td><?= htmlspecialchars(($log['fullname'] ?? '') ?: (($log['username'] ?? '') ?: 'Unknown')) ?></td>
            <td><?= htmlspecialchars($log['user_role'] ?? '') ?></td>
            <td><?= htmlspecialchars($log['action'] ?? '') ?></td>
            <td><?= htmlspecialchars($log['target_type'] ?? '') ?> #<?= htmlspecialchars($log['target_id'] ?: '-') ?></td>
            <td><?= htmlspecialchars($log['description'] ?? '') ?></td>
            <td><?= htmlspecialchars($log['ip_address'] ?? '-') ?></td>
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
    <title><?= htmlspecialchars($company['company_name']) ?> | Activity Logs</title>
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
            padding: 24px 30px;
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
            padding: 16px 20px;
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
            padding: 16px 20px;
            font-size: 13.5px;
            color: #cbd5e1;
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
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Activity Audit Logs</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Track changes (add/edit/delete) made by system administrators and managers.</p>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
                <a href="activity_report.php?filter=today&role=<?= $role_filter ?>&action=<?= $action_filter ?>" class="filter-btn <?= $filter === 'today' ? 'active' : '' ?>">Today</a>
                <a href="activity_report.php?filter=month&role=<?= $role_filter ?>&action=<?= $action_filter ?>" class="filter-btn <?= $filter === 'month' ? 'active' : '' ?>">This Month</a>
                <a href="activity_report.php?filter=prev_month&role=<?= $role_filter ?>&action=<?= $action_filter ?>" class="filter-btn <?= $filter === 'prev_month' ? 'active' : '' ?>">Last Month</a>
                <a href="activity_report.php?filter=year&role=<?= $role_filter ?>&action=<?= $action_filter ?>" class="filter-btn <?= $filter === 'year' ? 'active' : '' ?>">This Year</a>
                <a href="activity_report.php?filter=prev_year&role=<?= $role_filter ?>&action=<?= $action_filter ?>" class="filter-btn <?= $filter === 'prev_year' ? 'active' : '' ?>">Last Year</a>
                <a href="activity_report.php?filter=all&role=<?= $role_filter ?>&action=<?= $action_filter ?>" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">All Time</a>
            </div>
        </header>

        <div class="glass-panel-wrapper">
            <div class="glass-panel-header" style="border-bottom:none;">
                <!-- Filter Form -->
                <form method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap; background: rgba(99, 102, 241, 0.04); padding: 20px; border-radius: 16px; border: 1px solid var(--glass-border);">
                    <input type="hidden" name="filter" value="custom">
                    
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label style="font-size: 11px; color: var(--text-muted); font-weight: 700; letter-spacing:0.5px;">ROLE</label>
                        <select name="role" class="input-field" style="width: auto; height: 38px; border-radius:8px; padding:0 12px;">
                            <option value="all" <?= $role_filter === 'all' ? 'selected' : '' ?>>All Roles</option>
                            <option value="company_admin" <?= $role_filter === 'company_admin' ? 'selected' : '' ?>>Company Admin</option>
                            <option value="manager" <?= $role_filter === 'manager' ? 'selected' : '' ?>>Manager</option>
                            <option value="reseller" <?= $role_filter === 'reseller' ? 'selected' : '' ?>>Reseller</option>
                        </select>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label style="font-size: 11px; color: var(--text-muted); font-weight: 700; letter-spacing:0.5px;">ACTION</label>
                        <select name="action" class="input-field" style="width: auto; height: 38px; border-radius:8px; padding:0 12px;">
                            <option value="all" <?= $action_filter === 'all' ? 'selected' : '' ?>>All Actions</option>
                            <option value="add" <?= $action_filter === 'add' ? 'selected' : '' ?>>Add</option>
                            <option value="update" <?= $action_filter === 'update' ? 'selected' : '' ?>>Update</option>
                            <option value="delete" <?= $action_filter === 'delete' ? 'selected' : '' ?>>Delete</option>
                        </select>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label style="font-size: 11px; color: var(--text-muted); font-weight: 700; letter-spacing:0.5px;">DATE RANGE</label>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <input type="date" name="start_date" value="<?= $start_date ?>" class="input-field" style="width: auto; height: 38px; border-radius:8px; padding:0 10px;">
                            <span style="color: var(--text-muted); font-size:12px;">to</span>
                            <input type="date" name="end_date" value="<?= $end_date ?>" class="input-field" style="width: auto; height: 38px; border-radius:8px; padding:0 10px;">
                                       <div style="display: flex; gap: 8px; align-self: flex-end; flex-wrap: wrap;">
                        <button type="submit" class="filter-btn active" style="height: 38px; border: none; cursor: pointer; padding: 0 20px; border-radius:8px;">Apply Filters</button>
                        <a href="activity_report.php?filter=<?= $filter ?>&role=<?= $role_filter ?>&action=<?= $action_filter ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&export=excel" class="filter-btn" style="height: 38px; line-height: 38px; border: none; cursor: pointer; padding: 0 20px; border-radius:8px; background: #10b981 !important; color: white !important; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </a>
                    </div>
                </form>
            </div>

            <!-- Live Search Bar -->
            <div style="padding: 15px 30px; border-bottom: 1px solid var(--glass-border); display: flex; align-items: center; justify-content: space-between; gap: 15px; flex-wrap: wrap;">
                <h4 style="margin: 0; color: #fff; font-size: 14px;"><i class="fas fa-history" style="margin-right: 8px; color: var(--primary);"></i> Activity Log List</h4>
                <div style="position: relative; width: 250px;">
                    <i class="fas fa-search" style="position: absolute; left: 12px; top: 11px; color: var(--text-muted); font-size: 13px;"></i>
                    <input type="text" id="logSearch" placeholder="Search logs..." onkeyup="filterLogs()" style="width: 100%; padding: 8px 12px 8px 32px; background: rgba(15, 23, 42, 0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--text-main); outline: none; font-size: 13px; transition: all 0.3s;" onfocus="this.style.borderColor='var(--primary)'" onblur="this.style.borderColor='var(--glass-border)'">
                </div>
            </div>

            <div style="overflow-x:auto;">
                <table class="log-table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>User Profile</th>
                            <th>Action Type</th>
                            <th>Target Entity</th>
                            <th>Detail Logs</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fas fa-history" style="font-size:26px; display:block; margin-bottom:10px; opacity:0.3;"></i>
                                    No activity found for this period.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr class="log-row">
                                    <td style="font-weight:600; font-size: 13px; color: var(--text-muted);">
                                        <?= date('d M Y, h:i A', strtotime($log['created_at'])) ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 2px;">
                                            <strong style="font-size: 14px;">
                                                <?= htmlspecialchars($log['fullname'] ?: ($log['username'] ?: 'Unknown')) ?>
                                            </strong>
                                            <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: #6366f1; width: fit-content; font-size: 10px; padding: 2px 6px; border-radius:6px; font-weight:700;">
                                                <?= ucfirst(str_replace('_', ' ', $log['user_role'])) ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $color = '#64748b';
                                        $bg = 'rgba(100, 116, 139, 0.1)';
                                        if ($log['action'] === 'add') {
                                            $color = '#10b981';
                                            $bg = 'rgba(16, 185, 129, 0.1)';
                                        }
                                        if ($log['action'] === 'delete') {
                                            $color = '#ef4444';
                                            $bg = 'rgba(239, 68, 68, 0.1)';
                                        }
                                        if ($log['action'] === 'update') {
                                            $color = '#f59e0b';
                                            $bg = 'rgba(245, 158, 11, 0.1)';
                                        }
                                        ?>
                                        <span style="color: <?= $color ?>; background: <?= $bg ?>; padding: 4px 10px; border-radius: 8px; font-weight: 700; text-transform: uppercase; font-size: 11px; letter-spacing:0.5px; border: 1px solid rgba(0,0,0,0.03);">
                                            <?= htmlspecialchars($log['action']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $target = strtolower($log['target_type']);
                                        $badge_bg = 'rgba(255,255,255,0.04)';
                                        $badge_color = 'var(--text-main)';
                                        $icon = 'fa-tag';
                                        
                                        if (strpos($target, 'customer') !== false || strpos($target, 'user') !== false) {
                                            $badge_bg = 'rgba(168, 85, 247, 0.1)';
                                            $badge_color = '#a855f7';
                                            $icon = 'fa-user';
                                        } elseif (strpos($target, 'router') !== false || strpos($target, 'olt') !== false) {
                                            $badge_bg = 'rgba(59, 130, 246, 0.1)';
                                            $badge_color = '#3b82f6';
                                            $icon = 'fa-server';
                                        } elseif (strpos($target, 'reseller') !== false) {
                                            $badge_bg = 'rgba(249, 115, 22, 0.1)';
                                            $badge_color = '#f97316';
                                            $icon = 'fa-briefcase';
                                        } elseif (strpos($target, 'package') !== false || strpos($target, 'profile') !== false || strpos($target, 'template') !== false) {
                                            $badge_bg = 'rgba(234, 179, 8, 0.1)';
                                            $badge_color = '#eab308';
                                            $icon = 'fa-box';
                                        } elseif (strpos($target, 'setting') !== false || strpos($target, 'system') !== false || strpos($target, 'config') !== false) {
                                            $badge_bg = 'rgba(100, 116, 139, 0.1)';
                                            $badge_color = '#cbd5e1';
                                            $icon = 'fa-cog';
                                        }
                                        ?>
                                        <span class="badge" style="background: <?= $badge_bg ?>; color: <?= $badge_color ?>; font-family: monospace; padding: 4px 8px; border-radius: 6px; font-size: 11px; display: inline-flex; align-items: center; gap: 5px;">
                                            <i class="fas <?= $icon ?>"></i> <?= htmlspecialchars($log['target_type']) ?> #<?= htmlspecialchars($log['target_id'] ?: '-') ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($log['description']) ?></td>
                                    <td style="font-family: monospace; font-size: 12px; font-weight: 600; color: var(--text-muted);">
                                        <i class="fas fa-network-wired" style="margin-right: 5px; opacity: 0.5;"></i><?= htmlspecialchars($log['ip_address'] ?: '-') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination UI -->
            <?php if ($total_pages > 1): ?>
                <div style="display: flex; justify-content: center; gap: 8px; margin: 30px 0; padding-bottom: 10px;">
                    <?php 
                    $query_params = $_GET;
                    for ($i = 1; $i <= $total_pages; $i++): 
                        $query_params['page'] = $i;
                        $page_url = "?" . http_build_query($query_params);
                    ?>
                        <a href="<?= $page_url ?>" 
                           style="padding: 8px 14px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; 
                                  background: <?= ($page == $i) ? 'var(--primary)' : 'rgba(15, 23, 42, 0.5)' ?>; 
                                  color: <?= ($page == $i) ? '#fff' : 'var(--text-muted)' ?>;
                                  border: 1px solid <?= ($page == $i) ? 'var(--primary)' : 'var(--glass-border)' ?>;">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function filterLogs() {
            const searchText = document.getElementById('logSearch').value.toLowerCase();
            const rows = document.querySelectorAll('.log-row');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(searchText) ? '' : 'none';
            });
        }
    </script>
</body>
</html>
