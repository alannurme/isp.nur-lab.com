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

if (file_exists($project_root . 'backup/includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
} elseif (file_exists(ROOTPATH . 'includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
}

$db = Database::getInstance();

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

// Handling Filters
$view = $_GET['view'] ?? 'folders';
$selected_date = $_GET['date'] ?? null;
$status_filter = $_GET['status'] ?? 'all';
$profile_filter = $_GET['profile'] ?? 'all';
$search_query = $_GET['search'] ?? '';

// Branch Filter
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";
$branch_profiles = $db->fetchAll("SELECT name FROM voucher_profiles WHERE company_id = ? {$branch_sql}", [$company_id]);
$valid_profile_names = array_column($branch_profiles, 'name');

if (!empty($valid_profile_names)) {
    $placeholders = implode(',', array_fill(0, count($valid_profile_names), '?'));
    $history_condition = "company_id = ? AND status = 'used' AND profile_name IN ($placeholders)";
    $base_params = array_merge([$company_id], $valid_profile_names);
} else {
    $history_condition = "company_id = ? AND status = 'used' AND 1=0";
    $base_params = [$company_id];
}

// Get distinct dates for history
$date_groups = $db->fetchAll("
    SELECT DATE(created_at) as create_date, 
           COUNT(*) as total_count,
           SUM(CASE WHEN status = 'used' THEN 1 ELSE 0 END) as used,
           SUM(CASE WHEN status = 'unused' AND assigned_to != 'Print Voucher' THEN 1 ELSE 0 END) as assigned
    FROM vouchers 
    WHERE $history_condition
    GROUP BY DATE(created_at)
    ORDER BY create_date DESC
", $base_params);

// Get detailed vouchers
$query = "SELECT * FROM vouchers WHERE $history_condition";
$params = $base_params;

if ($view === 'details' && $selected_date) {
    $query .= " AND DATE(created_at) = ?";
    $params[] = $selected_date;
}

if ($status_filter === 'used') {
    $query .= " AND status = 'used'";
} elseif ($status_filter === 'assigned') {
    $query .= " AND status = 'unused' AND (assigned_to IS NOT NULL AND assigned_to != '' AND assigned_to != 'Print Voucher')";
}

if ($profile_filter !== 'all') {
    $query .= " AND profile_name = ?";
    $params[] = $profile_filter;
}

if ($search_query) {
    $query .= " AND (code LIKE ? OR assigned_to LIKE ? OR used_by LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$query .= " ORDER BY created_at DESC LIMIT 500";
$vouchers = $db->fetchAll($query, $params);

$profiles = $db->fetchAll("SELECT DISTINCT profile_name FROM vouchers WHERE $history_condition", $base_params);

session_write_close(); // Release session lock early for instant page load
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name']) ?> | Dispatched Vouchers</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css?v=1.6') : '../../assets/css/dashboard.css?v=1.6' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css?v=1.6') : '../../assets/css/style.css?v=1.6' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        /* ── Page Hero ── */
        .hs-hero {
            background: #0f172a;
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 28px 32px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .hs-hero::before {
            content: '';
            position: absolute;
            top: -60px; right: -60px;
            width: 220px; height: 220px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .hs-hero-left h1 {
            font-size: 22px;
            font-weight: 800;
            color: #fff;
            margin: 0 0 4px 0;
        }
        .hs-hero-left p {
            font-size: 13px;
            color: rgba(255,255,255,0.75);
            margin: 0;
        }
        .hs-hero-badge {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 10px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-add-hs {
            background: var(--primary);
            border: 1.5px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            color: #fff;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            white-space: nowrap;
            position: relative;
            z-index: 1;
        }
        .btn-add-hs:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(99,102,241,0.25);
        }

        /* ── Stats ── */
        .hs-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .hs-stat-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .hs-stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
        }
        .hs-stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .hs-stat-label {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin: 0 0 4px 0;
        }
        .hs-stat-value {
            font-size: 26px;
            font-weight: 800;
            margin: 0;
            line-height: 1;
        }

        /* ── Date Folder Grid ── */
        .folder-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 18px;
            margin-top: 15px;
        }
        .folder-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 20px;
            transition: all 0.25s;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .folder-card:hover {
            transform: translateY(-3px);
            border-color: var(--primary);
            box-shadow: 0 8px 25px rgba(99,102,241,0.15);
        }
        .folder-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }
        .folder-title {
            font-size: 16px;
            font-weight: 700;
            color: #fff;
        }
        .folder-icon {
            font-size: 24px;
            color: var(--primary);
        }

        /* ── Table Toolbar ── */
        .hs-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .hs-count-badge {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            padding: 6px 12px;
        }

        /* ── Table ── */
        .hs-table-wrap {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            overflow: hidden;
            margin-top: 15px;
        }
        .hs-table {
            width: 100%;
            border-collapse: collapse;
        }
        .hs-table thead th {
            padding: 13px 16px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: var(--text-muted);
            background: var(--bg-dark);
            border-bottom: 1px solid var(--glass-border);
            white-space: nowrap;
            text-align: left;
        }
        .hs-table tbody tr {
            border-bottom: 1px solid rgba(255,255,255,0.04);
            transition: background 0.15s;
        }
        .hs-table tbody tr:last-child { border-bottom: none; }
        .hs-table tbody tr:hover {
            background: rgba(99,102,241,0.05);
        }
        .hs-table td {
            padding: 13px 16px;
            font-size: 13.5px;
            vertical-align: middle;
        }

        /* ── Filter Bar ── */
        .filter-bar {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 16px 20px;
            margin-bottom: 16px;
            display: flex;
            gap: 12px;
            align-items: center;
        }
        .filter-select,
        .filter-input {
            background: var(--bg-dark) !important;
            border: 1.5px solid rgba(99, 102, 241, 0.15) !important;
            border-radius: 10px !important;
            color: var(--text-main) !important;
            padding: 10px 14px;
            outline: none;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
        }
        .filter-select { cursor: pointer; }
    </style>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <!-- Hero Header -->
        <div class="hs-hero">
            <div class="hs-hero-left">
                <div class="hs-hero-badge" style="margin-bottom:10px; display:inline-flex;">
                    <i class="fas fa-history"></i> Voucher History
                </div>
                <h1>Dispatched Vouchers</h1>
                <p>Archive of sold, assigned, and used vouchers.</p>
            </div>
            <div style="z-index:1; position:relative;">
                <a href="stock.php" class="btn-add-hs" style="background:rgba(16,185,129,0.18); border-color:rgba(16,185,129,0.35); color:#10b981;">
                    <i class="fas fa-boxes"></i> Active Stock
                </a>
                <?php if ($view === 'details' && $selected_date): ?>
                    <a href="history.php" class="btn-add-hs" style="margin-left:10px;">
                        <i class="fas fa-folder"></i> Back
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="hs-stats">
            <div class="hs-stat-card" style="max-width:320px;">
                <div class="hs-stat-icon" style="background:rgba(99,102,241,0.12); color:#6366f1;">
                    <i class="fas fa-truck-ramp-box"></i>
                </div>
                <div>
                    <p class="hs-stat-label">Total Dispatched</p>
                    <h3 class="hs-stat-value"><?= count($vouchers) ?></h3>
                </div>
            </div>
        </div>

        <?php if ($view === 'folders'): ?>
            <!-- History Folders -->
            <h3 style="font-size:16px; font-weight:700; margin-bottom:12px;"><i class="fas fa-calendar-alt"></i> History by Date</h3>
            <div class="folder-grid">
                <?php if (empty($date_groups)): ?>
                    <p style="color:var(--text-muted); grid-column: 1 / -1;">No dispatched voucher history found.</p>
                <?php else: foreach ($date_groups as $date): ?>
                    <a href="history.php?view=details&date=<?= $date['create_date'] ?>" class="folder-card">
                        <div class="folder-header">
                            <span class="folder-title"><?= date("d M, Y", strtotime($date['create_date'])) ?></span>
                            <i class="fas fa-folder folder-icon"></i>
                        </div>
                        <div style="display:flex; gap:16px; font-size:12.5px; border-top:1px solid rgba(255,255,255,0.06); padding-top:12px;">
                            <span style="color:var(--text-muted); display:flex; align-items:center; gap:5px;">
                                <i class="fas fa-check-circle" style="font-size:10px;"></i> Used: <?= $date['used'] ?>
                            </span>
                        </div>
                    </a>
                <?php endforeach; endif; ?>
            </div>

        <?php else: ?>
            <!-- Filters -->
            <div class="filter-bar">
                <form action="history.php" method="GET" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; width:100%;">
                    <input type="hidden" name="view" value="details">
                    <input type="hidden" name="date" value="<?= $selected_date ?>">
                    
                    <select name="profile" class="filter-select">
                        <option value="all">All Profiles</option>
                        <?php foreach ($profiles as $p): ?>
                            <option value="<?= $p['profile_name'] ?>" <?= $profile_filter === $p['profile_name'] ? 'selected' : '' ?>><?= $p['profile_name'] ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select name="status" class="filter-select">
                        <option value="all">All Status</option>
                        <option value="assigned" <?= $status_filter === 'assigned' ? 'selected' : '' ?>>Assigned (Reseller)</option>
                        <option value="used" <?= $status_filter === 'used' ? 'selected' : '' ?>>Used (Active User)</option>
                    </select>

                    <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>" class="filter-input" style="flex-grow:1;" placeholder="Search by code, reseller, or user...">

                    <button type="submit" class="btn-add-hs" style="border-radius:10px;">Filter</button>
                    <a href="history.php?view=details&date=<?= $selected_date ?>" class="btn-add-hs" style="background:transparent; border-color:var(--glass-border); color:var(--text-muted);">Reset</a>
                </form>
            </div>

            <!-- Detailed Table -->
            <div class="hs-table-wrap">
                <table class="hs-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Code</th>
                            <th>Profile</th>
                            <th>Status</th>
                            <th>Dispatched To</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($vouchers)): ?>
                            <tr><td colspan="6">
                                <div class="hs-empty">
                                    <i class="fas fa-ghost"></i>
                                    <p style="font-weight:600; font-size:15px;">No dispatched vouchers</p>
                                    <p style="font-size:13px;">No history records match the current filters.</p>
                                </div>
                            </td></tr>
                        <?php else: foreach ($vouchers as $idx => $v): ?>
                            <tr>
                                <td style="color:var(--text-muted); font-size:12px;"><?= $idx + 1 ?></td>
                                <td style="font-family:monospace; font-weight:700; letter-spacing:1px; color:#fff;"><?= $v['code'] ?></td>
                                <td>
                                    <span class="hs-profile-badge">
                                        <i class="fas fa-tag" style="font-size:9px;"></i>
                                        <?= htmlspecialchars($v['profile_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($v['status'] === 'used'): ?>
                                        <span class="hs-profile-badge" style="background:rgba(156,163,175,0.1); color:#9ca3af; border-color:rgba(156,163,175,0.15);">Used</span>
                                    <?php else: ?>
                                        <span class="hs-profile-badge" style="background:rgba(251,191,36,0.1); color:#fbbf24; border-color:rgba(251,191,36,0.15);">Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($v['status'] === 'used'): ?>
                                        <div style="font-size:13px; font-weight:700; color:#10b981;"><?= htmlspecialchars($v['used_by']) ?></div>
                                        <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"><i class="fas fa-clock" style="font-size:10px;"></i> <?= htmlspecialchars($v['used_at']) ?></div>
                                    <?php else: ?>
                                        <div style="font-size:13px; font-weight:700; color:#fbbf24;"><i class="fas fa-user-tag" style="font-size:10px; margin-right:4px;"></i><?= htmlspecialchars($v['assigned_to']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:12px; color:var(--text-muted);"><?= date("d M Y, H:i", strtotime($v['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
