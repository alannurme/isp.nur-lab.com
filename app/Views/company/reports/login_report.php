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

// Filters
$status_filter = $_GET['status'] ?? 'all';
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

// Build Query
$limit = 50;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$count_sql = "SELECT COUNT(*) as total 
              FROM login_logs ll 
              WHERE ll.company_id = ? AND date(ll.login_time) >= ? AND date(ll.login_time) <= ?";
$count_params = [$company_id, $start_date, $end_date];

if ($status_filter !== 'all') {
    $count_sql .= " AND ll.status = ?";
    $count_params[] = $status_filter;
}
$total_records = $db->fetchOne($count_sql, $count_params)['total'] ?? 0;
$total_pages = ceil($total_records / $limit);

$sql = "SELECT ll.*, u.fullname 
        FROM login_logs ll 
        LEFT JOIN users u ON ll.user_id = u.id 
        WHERE ll.company_id = ? AND date(ll.login_time) >= ? AND date(ll.login_time) <= ?";
$params = [$company_id, $start_date, $end_date];

if ($status_filter !== 'all') {
    $sql .= " AND ll.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY ll.login_time DESC LIMIT $limit OFFSET $offset";
$logs = $db->fetchAll($sql, $params);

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
    <title><?= htmlspecialchars($company['company_name']) ?> | Login History</title>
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
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Login History Logs</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Audit system security sessions, trace client access times, IP locations, and device types.</p>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
                <a href="login_report.php?filter=today&status=<?= $status_filter ?>" class="filter-btn <?= $filter === 'today' ? 'active' : '' ?>">Today</a>
                <a href="login_report.php?filter=month&status=<?= $status_filter ?>" class="filter-btn <?= $filter === 'month' ? 'active' : '' ?>">This Month</a>
                <a href="login_report.php?filter=prev_month&status=<?= $status_filter ?>" class="filter-btn <?= $filter === 'prev_month' ? 'active' : '' ?>">Last Month</a>
                <a href="login_report.php?filter=year&status=<?= $status_filter ?>" class="filter-btn <?= $filter === 'year' ? 'active' : '' ?>">This Year</a>
                <a href="login_report.php?filter=prev_year&status=<?= $status_filter ?>" class="filter-btn <?= $filter === 'prev_year' ? 'active' : '' ?>">Last Year</a>
                <a href="login_report.php?filter=all&status=<?= $status_filter ?>" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">All Time</a>
            </div>
        </header>

        <div class="glass-panel-wrapper">
            <div class="glass-panel-header" style="border-bottom:none;">
                <!-- Filter Form -->
                <form method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap; background: rgba(99, 102, 241, 0.04); padding: 20px; border-radius: 16px; border: 1px solid var(--glass-border);">
                    <input type="hidden" name="filter" value="custom">
                    
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label style="font-size: 11px; color: var(--text-muted); font-weight: 700; letter-spacing:0.5px;">STATUS</label>
                        <select name="status" class="input-field" style="width: auto; height: 38px; border-radius:8px; padding:0 12px;">
                            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Status</option>
                            <option value="success" <?= $status_filter === 'success' ? 'selected' : '' ?>>Success</option>
                            <option value="failed" <?= $status_filter === 'failed' ? 'selected' : '' ?>>Failed</option>
                        </select>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label style="font-size: 11px; color: var(--text-muted); font-weight: 700; letter-spacing:0.5px;">DATE RANGE</label>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <input type="date" name="start_date" value="<?= $start_date ?>" class="input-field" style="width: auto; height: 38px; border-radius:8px; padding:0 10px;">
                            <span style="color: var(--text-muted); font-size:12px;">to</span>
                            <input type="date" name="end_date" value="<?= $end_date ?>" class="input-field" style="width: auto; height: 38px; border-radius:8px; padding:0 10px;">
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 6px; align-self: flex-end;">
                        <button type="submit" class="filter-btn active" style="height: 38px; border: none; cursor: pointer; padding: 0 20px; border-radius:8px;">Apply Filters</button>
                    </div>
                </form>
            </div>

            <div style="overflow-x:auto;">
                <table class="log-table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>User Profile</th>
                            <th>Role</th>
                            <th>IP Address</th>
                            <th>Device Information</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th style="text-align: center; width: 90px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fas fa-user-clock" style="font-size:26px; display:block; margin-bottom:10px; opacity:0.3;"></i>
                                    No login logs found for this period.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td style="font-weight:600; font-size: 13px; color: var(--text-muted);">
                                        <?= date('d M Y, h:i A', strtotime($log['login_time'])) ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 2px;">
                                            <strong style="font-size: 14px;">
                                                <?= htmlspecialchars($log['fullname'] ?: ($log['username'] ?: 'Unknown')) ?>
                                            </strong>
                                            <?php if ($log['fullname']): ?>
                                                <span style="font-size: 11px; color: var(--text-muted);">@<?= htmlspecialchars($log['username']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: #6366f1; width: fit-content; font-size: 10px; padding: 2px 6px; border-radius:6px; font-weight:700;">
                                            <?= ucfirst(str_replace('_', ' ', $log['user_role'])) ?>
                                        </span>
                                    </td>
                                    <td style="font-family: monospace; font-size: 13px; font-weight: 600;">
                                        <i class="fas fa-network-wired" style="margin-right:6px; opacity:0.5;"></i><?= htmlspecialchars($log['ip_address']) ?>
                                    </td>
                                    <td style="font-size: 12px; color: var(--text-muted); max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= htmlspecialchars($log['device_info']) ?>">
                                        <i class="fas fa-desktop" style="margin-right:6px; opacity:0.5;"></i><?= htmlspecialchars($log['device_info']) ?>
                                    </td>
                                    <td>
                                        <?php 
                                        if ($log['status'] === 'failed') {
                                            echo '<span style="color: var(--text-muted);">-</span>';
                                        } elseif (empty($log['logout_time']) || $log['logout_time'] == $log['login_time']) {
                                            // Less than a minute or still active
                                            $login_ts = strtotime($log['login_time']);
                                            $now_ts = time();
                                            // If last active was within 5 minutes, consider it active
                                            if (($now_ts - $login_ts) < 300) {
                                                echo '<span style="color: #10b981; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;"><div style="width: 6px; height: 6px; background: #10b981; border-radius: 50%;"></div> Active</span>';
                                            } else {
                                                echo '<span style="color: var(--text-muted);">Less than a min</span>';
                                            }
                                        } else {
                                            $diff = strtotime($log['logout_time']) - strtotime($log['login_time']);
                                            if ($diff < 60) {
                                                echo $diff . ' sec';
                                            } elseif ($diff < 3600) {
                                                echo round($diff / 60) . ' min';
                                            } else {
                                                $hours = floor($diff / 3600);
                                                $mins = round(($diff % 3600) / 60);
                                                echo $hours . ' hr ' . $mins . ' min';
                                            }
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($log['status'] === 'success'): ?>
                                            <span style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 4px 10px; border-radius: 8px; font-weight: 700; font-size: 11px; letter-spacing:0.5px; border: 1px solid rgba(16,185,129,0.2);">
                                                Success
                                            </span>
                                        <?php else: ?>
                                            <span style="background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 4px 10px; border-radius: 8px; font-weight: 700; font-size: 11px; letter-spacing:0.5px; border: 1px solid rgba(239,68,68,0.2);">
                                                Failed
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php if ($log['status'] === 'success'): ?>
                                            <button onclick="viewActivities(<?= $log['id'] ?>, '<?= htmlspecialchars($log['fullname'] ?: $log['username']) ?>')" class="filter-btn active" style="padding: 4px 10px; font-size: 11px; height: auto; border: none; cursor: pointer; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-size: 11px;">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($total_pages > 1): ?>
                <div style="display: flex; justify-content: center; gap: 8px; margin-top: 25px; padding: 20px 0;">
                    <?php if ($page > 1): ?>
                        <a href="login_report.php?page=<?= $page - 1 ?>&filter=<?= $filter ?>&status=<?= $status_filter ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="filter-btn" style="min-width: 38px; text-align: center;"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <a href="login_report.php?page=<?= $i ?>&filter=<?= $filter ?>&status=<?= $status_filter ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="filter-btn <?= $page === $i ? 'active' : '' ?>" style="min-width: 38px; text-align: center;"><?= $i ?></a>
                        <?php elseif ($i == 2 || $i == $total_pages - 1): ?>
                            <span style="color: var(--text-muted); align-self: center; padding: 0 4px;">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="login_report.php?page=<?= $page + 1 ?>&filter=<?= $filter ?>&status=<?= $status_filter ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="filter-btn" style="min-width: 38px; text-align: center;"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- User Activity Modal -->
    <div id="activityModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 2000; background: rgba(0,0,0,0.8); align-items: center; justify-content: center;">
        <div class="glass-panel-wrapper" style="max-width: 600px; width: 90%; margin: 0; padding: 25px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); background: var(--card-bg);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--glass-border); padding-bottom: 15px;">
                <h3 style="margin: 0; color: #fff; font-size: 18px; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-user-shield" style="color: var(--primary);"></i> Actions of <span id="modalUserName" style="color: var(--primary);">User</span>
                </h3>
                <button type="button" onclick="closeActivityModal()" style="background: none; border: none; color: #94a3b8; font-size: 24px; cursor: pointer; line-height: 1;">&times;</button>
            </div>
            
            <div id="modalContent" style="max-height: 350px; overflow-y: auto; padding-right: 5px;">
                <!-- Activity timeline list -->
            </div>
            
            <div style="display: flex; justify-content: flex-end; margin-top: 20px; border-top: 1px solid var(--glass-border); padding-top: 15px;">
                <button onclick="closeActivityModal()" class="filter-btn active" style="padding: 8px 20px; border: none; border-radius: 8px; cursor: pointer;">Close</button>
            </div>
        </div>
    </div>

    <script>
        function viewActivities(loginId, userName) {
            document.getElementById('modalUserName').textContent = userName;
            const contentDiv = document.getElementById('modalContent');
            contentDiv.innerHTML = '<div style="text-align: center; color: var(--text-muted); padding: 30px;"><i class="fas fa-spinner fa-spin" style="font-size: 24px; margin-bottom: 10px; display: block;"></i> Loading activities...</div>';
            document.getElementById('activityModal').style.display = 'flex';
            
            const apiUrl = "<?= function_exists('base_url') ? base_url('company/reports/get_activities') : 'get_activities.php' ?>";
            fetch(`${apiUrl}?login_id=${loginId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.activities && data.activities.length > 0) {
                        let html = '<div style="display: flex; flex-direction: column; gap: 12px;">';
                        data.activities.forEach(act => {
                            const formattedTime = new Date(act.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                            html += `
                                <div style="display: flex; gap: 12px; background: rgba(255,255,255,0.02); padding: 10px 14px; border-radius: 10px; border: 1px solid var(--glass-border);">
                                    <div style="background: rgba(99, 102, 241, 0.1); width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary); flex-shrink: 0; font-size: 11px;">
                                        <i class="fas fa-bolt"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 2px;">
                                            <strong style="color: #fff; font-size: 13px;">${act.action.toUpperCase()}</strong>
                                            <span style="font-size: 10.5px; color: var(--text-muted); font-family: monospace;">${formattedTime}</span>
                                        </div>
                                        <p style="margin: 0; font-size: 12px; color: var(--text-muted);">${act.description}</p>
                                        ${act.target_type ? `<div style="margin-top: 4px; font-size: 10px; color: var(--primary); font-weight: 600;"><span style="text-transform: uppercase;">${act.target_type}</span>: ${act.target_id || ''}</div>` : ''}
                                    </div>
                                </div>
                            `;
                        });
                        html += '</div>';
                        contentDiv.innerHTML = html;
                    } else {
                        contentDiv.innerHTML = '<div style="text-align: center; color: var(--text-muted); padding: 30px;"><i class="fas fa-info-circle" style="font-size: 20px; margin-bottom: 8px; display: block;"></i> No activities recorded during this login session.</div>';
                    }
                })
                .catch(err => {
                    contentDiv.innerHTML = '<div style="text-align: center; color: #ef4444; padding: 20px;"><i class="fas fa-exclamation-triangle" style="font-size: 20px; margin-bottom: 8px; display: block;"></i> Failed to load activities.</div>';
                });
        }
        
        function closeActivityModal() {
            document.getElementById('activityModal').style.display = 'none';
        }
    </script>
</body>
</html>
