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

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$search_ip = $_GET['search_ip'] ?? '';
$search_user = $_GET['search_user'] ?? '';
$search_mac = $_GET['search_mac'] ?? '';

// Pagination
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;

// Build Query
$sql = "SELECT l.*, r.name as router_name
FROM ip_logs l
LEFT JOIN routers r ON l.router_id = r.id
WHERE l.company_id = ?";
$params = [$company_id];

if ($selected_branch_id !== null && $selected_branch_id !== '') {
    $sql .= " AND r.branch_id = ?";
    $params[] = $selected_branch_id;
}

if (!empty($search_ip)) {
    $sql .= " AND l.framed_ip_address LIKE ?";
    $params[] = "%$search_ip%";
}
if (!empty($search_user)) {
    $sql .= " AND l.username LIKE ?";
    $params[] = "%$search_user%";
}
if (!empty($search_mac)) {
    $sql .= " AND l.mac_address LIKE ?";
    $params[] = "%$search_mac%";
}
if (!empty($start_date)) {
    $sql .= " AND l.start_time >= ?";
    $params[] = "$start_date 00:00:00";
}
if (!empty($end_date)) {
    $sql .= " AND l.start_time <= ?";
    $params[] = "$end_date 23:59:59";
}
$count_sql = "SELECT COUNT(*) as total " . substr($sql, strpos($sql, "FROM"));
$total_rows = $db->fetchOne($count_sql, $params)['total'];
$total_pages = ceil($total_rows / $limit);

$sql .= " ORDER BY l.start_time DESC LIMIT $limit OFFSET $offset";
$logs = $db->fetchAll($sql, $params);

// Export Logic
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="ip_logs_export.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Router', 'Username', 'IP Address', 'MAC', 'Service', 'Start Time', 'End Time', 'Cause']);

    // Fetch ALL for export (limit 2000 for safety)
    $export_sql = str_replace("LIMIT $limit OFFSET $offset", "LIMIT 2000", $sql);
    $export_logs = $db->fetchAll($export_sql, $params); // Re-run query without limit

    foreach ($export_logs as $row) {
        fputcsv($output, [
            $row['id'],
            $row['router_name'],
            $row['username'],
            $row['framed_ip_address'],
            $row['mac_address'],
            $row['service_type'],
            $row['start_time'],
            $row['end_time'] ?? 'Active',
            $row['termination_cause']
        ]);
    }
    exit;
}

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}
if (!isset($_GET['export'])) {
    session_write_close(); // Release session lock early for GET page renders
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name']) ?> | IP History Logs</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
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
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">IP Assignment Compliance Logs</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Legal compliance trace of IP assignments, MAC addresses, and connection sessions.</p>
            </div>
        </header>

        <div class="glass-panel-wrapper">
            <div class="glass-panel-header">
                <h3><i class="fas fa-history" style="color:#818cf8; margin-right:6px;"></i>Audit & Search Logs</h3>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" class="filter-btn active" style="font-size:12px; display:inline-flex; align-items:center; gap:6px;">
                    <i class="fas fa-download"></i> Export CSV
                </a>
            </div>
            
            <div style="padding:24px 30px; border-bottom:1px solid var(--glass-border);">
                <!-- Search Filters -->
                <form method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap; background: rgba(99, 102, 241, 0.04); padding: 20px; border-radius: 16px; border: 1px solid var(--glass-border);">
                    <div style="flex:1; min-width:180px; display: flex; flex-direction: column; gap: 6px;">
                        <label style="font-size: 11px; color: var(--text-muted); font-weight: 700; letter-spacing:0.5px;">SEARCH IP</label>
                        <input type="text" name="search_ip" class="input-field" value="<?= htmlspecialchars($search_ip) ?>" placeholder="192.168..." style="height: 38px; border-radius:8px; padding:0 12px;">
                    </div>
                    <div style="flex:1; min-width:180px; display: flex; flex-direction: column; gap: 6px;">
                        <label style="font-size: 11px; color: var(--text-muted); font-weight: 700; letter-spacing:0.5px;">SEARCH USERNAME</label>
                        <input type="text" name="search_user" class="input-field" value="<?= htmlspecialchars($search_user) ?>" placeholder="username" style="height: 38px; border-radius:8px; padding:0 12px;">
                    </div>
                    <div style="flex:1; min-width:180px; display: flex; flex-direction: column; gap: 6px;">
                        <label style="font-size: 11px; color: var(--text-muted); font-weight: 700; letter-spacing:0.5px;">SEARCH MAC</label>
                        <input type="text" name="search_mac" class="input-field" value="<?= htmlspecialchars($search_mac) ?>" placeholder="AA:BB:CC..." style="height: 38px; border-radius:8px; padding:0 12px;">
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label style="font-size: 11px; color: var(--text-muted); font-weight: 700; letter-spacing:0.5px;">DATE RANGE</label>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" class="input-field" style="width: auto; height: 38px; border-radius:8px; padding:0 10px;">
                            <span style="color: var(--text-muted); font-size:12px;">to</span>
                            <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" class="input-field" style="width: auto; height: 38px; border-radius:8px; padding:0 10px;">
                        </div>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px; align-self: flex-end;">
                        <button type="submit" class="filter-btn active" style="height: 38px; border: none; cursor: pointer; padding: 0 20px; border-radius:8px;"><i class="fas fa-search"></i></button>
                    </div>
                </form>
            </div>

            <div style="overflow-x:auto;">
                <table class="log-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Username / Service</th>
                            <th>Assigned IP</th>
                            <th>MAC Address</th>
                            <th>Router Server</th>
                            <th>Session Duration</th>
                            <th style="text-align: right;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fas fa-search-minus" style="font-size:26px; display:block; margin-bottom:10px; opacity:0.3;"></i>
                                    No IP logs found matching criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td style="font-weight:600; font-size: 13px; color: var(--text-muted);">
                                        <?= date('d M Y, h:i A', strtotime($log['start_time'])) ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 2px;">
                                            <strong><?= htmlspecialchars($log['username']) ?></strong>
                                            <span style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($log['service_type']) ?></span>
                                        </div>
                                    </td>
                                    <td style="font-family: monospace; font-size: 13.5px; font-weight: 600;">
                                        <i class="fas fa-network-wired" style="margin-right:6px; opacity:0.5; color:var(--primary);"></i><?= htmlspecialchars($log['framed_ip_address']) ?>
                                    </td>
                                    <td style="font-family: monospace; font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($log['mac_address']) ?></td>
                                    <td>
                                        <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: #6366f1; width: fit-content; font-size: 11px; padding: 4px 8px; border-radius:6px; font-weight:700;">
                                            <?= htmlspecialchars($log['router_name']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        if ($log['end_time']) {
                                            $start = new DateTime($log['start_time']);
                                            $end = new DateTime($log['end_time']);
                                            $diff = $start->diff($end);
                                            echo '<strong>' . $diff->format('%h h %i m') . '</strong>';
                                        } else {
                                            echo '<strong style="color: #10b981;">Online Now</strong>';
                                        }
                                        ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <?php if ($log['end_time']): ?>
                                            <span style="background: rgba(148, 163, 184, 0.1); color: #94a3b8; padding: 4px 10px; border-radius: 8px; font-weight: 700; font-size: 11px; letter-spacing:0.5px; border: 1px solid rgba(148,163,184,0.2);">
                                                Closed
                                            </span>
                                        <?php else: ?>
                                            <span style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 4px 10px; border-radius: 8px; font-weight: 700; font-size: 11px; letter-spacing:0.5px; border: 1px solid rgba(16,185,129,0.2);">
                                                Active
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Smart Pagination -->
            <?php if ($total_pages > 1): ?>
                <div style="margin: 30px 0; display: flex; justify-content: center; gap: 5px; flex-wrap: wrap; padding: 0 30px;">
                    <!-- Prev Button -->
                    <?php if ($page > 1): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="filter-btn" style="padding: 6px 12px; display:inline-flex; align-items:center; justify-content:center;">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>

                    <!-- First Page -->
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" class="filter-btn <?= $page == 1 ? 'active' : '' ?>">1</a>

                    <!-- Start Ellipsis -->
                    <?php if ($page > 4): ?>
                        <span style="padding: 8px 12px; color: var(--text-muted);">...</span>
                    <?php endif; ?>

                    <!-- Page Range -->
                    <?php
                    $start = max(2, $page - 2);
                    $end = min($total_pages - 1, $page + 2);

                    for ($i = $start; $i <= $end; $i++):
                        ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="filter-btn <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>

                    <!-- End Ellipsis -->
                    <?php if ($page < $total_pages - 3): ?>
                        <span style="padding: 8px 12px; color: var(--text-muted);">...</span>
                    <?php endif; ?>

                    <!-- Last Page -->
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" class="filter-btn <?= $page == $total_pages ? 'active' : '' ?>"><?= $total_pages ?></a>

                    <!-- Next Button -->
                    <?php if ($page < $total_pages): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="filter-btn" style="padding: 6px 12px; display:inline-flex; align-items:center; justify-content:center;">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
