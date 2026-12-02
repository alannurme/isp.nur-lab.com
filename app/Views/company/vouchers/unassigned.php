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

// Branch Filter
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";
$branch_profiles = $db->fetchAll("SELECT name FROM voucher_profiles WHERE company_id = ? {$branch_sql}", [$company_id]);
$valid_profile_names = array_column($branch_profiles, 'name');

if (!empty($valid_profile_names)) {
    $placeholders = implode(',', array_fill(0, count($valid_profile_names), '?'));
    $base_condition = "company_id = ? AND status = 'unused' AND (assigned_to IS NULL OR assigned_to = '' OR assigned_to = 'Print Voucher') AND profile_name IN ($placeholders)";
    $base_params = array_merge([$company_id], $valid_profile_names);
} else {
    $base_condition = "company_id = ? AND status = 'unused' AND (assigned_to IS NULL OR assigned_to = '' OR assigned_to = 'Print Voucher') AND 1=0";
    $base_params = [$company_id];
}

// Filters
$profile_filter = $_GET['profile'] ?? 'all';

$query = "SELECT * FROM vouchers WHERE $base_condition";
$params = $base_params;

if ($profile_filter !== 'all') {
    $query .= " AND profile_name = ?";
    $params[] = $profile_filter;
}

$query .= " ORDER BY created_at DESC LIMIT 500";
$vouchers = $db->fetchAll($query, $params);

// Stats
$stats = $db->fetchOne("SELECT 
    COUNT(*) as total,
    SUM(selling_price) as total_value
    FROM vouchers WHERE $base_condition", $base_params);

if (!empty($valid_profile_names)) {
    $placeholders = implode(',', array_fill(0, count($valid_profile_names), '?'));
    $profiles = $db->fetchAll("SELECT DISTINCT profile_name FROM vouchers WHERE company_id = ? AND profile_name IN ($placeholders)", array_merge([$company_id], $valid_profile_names));
} else {
    $profiles = [];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    session_write_close(); // Release session lock early for GET page renders
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name']) ?> | Print Voucher</title>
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
            cursor: pointer;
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
        .filter-select {
            background: var(--bg-dark) !important;
            border: 1.5px solid rgba(99, 102, 241, 0.15) !important;
            border-radius: 10px !important;
            color: var(--text-main) !important;
            padding: 10px 14px;
            outline: none;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
        }

        /* ── Empty State ── */
        .hs-empty {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        .hs-empty i { font-size: 52px; opacity: 0.15; margin-bottom: 16px; display: block; }
        .hs-empty p { margin: 4px 0; }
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
                    <i class="fas fa-print"></i> Local Print Stock
                </div>
                <h1>Print Voucher</h1>
                <p>Generate, filter, and print physical vouchers to sell locally.</p>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="hs-stats">
            <div class="hs-stat-card">
                <div class="hs-stat-icon" style="background:rgba(16,185,129,0.12); color:#10b981;">
                    <i class="fas fa-box"></i>
                </div>
                <div>
                    <p class="hs-stat-label">Total Unassigned</p>
                    <h3 class="hs-stat-value"><?= number_format($stats['total'] ?? 0) ?></h3>
                </div>
            </div>
            <div class="hs-stat-card">
                <div class="hs-stat-icon" style="background:rgba(99,102,241,0.12); color:#6366f1;">
                    <i class="fas fa-wallet"></i>
                </div>
                <div>
                    <p class="hs-stat-label">Total Value</p>
                    <h3 class="hs-stat-value"><?= number_format($stats['total_value'] ?? 0, 2) ?> BDT</h3>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-bar">
            <form action="unassigned.php" method="GET" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; width:100%;">
                <select name="profile" class="filter-select">
                    <option value="all">All Profiles</option>
                    <?php foreach ($profiles as $p): ?>
                        <option value="<?= $p['profile_name'] ?>" <?= $profile_filter === $p['profile_name'] ? 'selected' : '' ?>><?= $p['profile_name'] ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-add-hs" style="border-radius:10px;">Filter</button>
                <a href="unassigned.php" class="btn-add-hs" style="background:transparent; border-color:var(--glass-border); color:var(--text-muted);">Reset</a>
            </form>
        </div>

        <!-- Toolbar and Table -->
        <div class="hs-toolbar">
            <div class="hs-count-badge">Available Local Stock</div>
            <?php if (!empty($vouchers)): ?>
                <button onclick="printSelectedVouchers()" class="btn-add-hs" style="border-radius:10px;">
                    <i class="fas fa-print"></i> Print Selected
                </button>
            <?php endif; ?>
        </div>

        <div class="hs-table-wrap">
            <table class="hs-table">
                <thead>
                    <tr>
                        <th style="width: 40px;">
                            <input type="checkbox" id="selectAll" onclick="toggleSelectAll(this)" style="cursor:pointer;">
                        </th>
                        <th>Code</th>
                        <th>Profile</th>
                        <th>Validity</th>
                        <th>Price</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vouchers)): ?>
                        <tr><td colspan="6">
                            <div class="hs-empty">
                                <i class="fas fa-ghost"></i>
                                <p style="font-weight:600; font-size:15px;">No local vouchers in stock</p>
                                <p style="font-size:13px;">Generate some vouchers first or check another profile filter.</p>
                            </div>
                        </td></tr>
                    <?php else: foreach ($vouchers as $v): ?>
                        <tr>
                            <td>
                                <input type="checkbox" class="voucher-checkbox" value="<?= $v['code'] ?>" style="cursor:pointer;">
                            </td>
                            <td style="font-family:monospace; font-weight:700; letter-spacing:1px; color:#fff;"><?= $v['code'] ?></td>
                            <td>
                                <span class="hs-profile-badge">
                                    <i class="fas fa-tag" style="font-size:9px;"></i>
                                    <?= htmlspecialchars($v['profile_name']) ?>
                                </span>
                            </td>
                            <td style="color:var(--text-muted); font-size:13px;"><?= htmlspecialchars($v['validity']) ?></td>
                            <td><strong><?= number_format($v['selling_price'] ?? 0, 2) ?> BDT</strong></td>
                            <td>
                                <div style="font-weight:700; font-size:13px;"><?= date("d M, Y", strtotime($v['created_at'])) ?></div>
                                <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"><?= date("H:i", strtotime($v['created_at'])) ?></div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script>
        function toggleSelectAll(source) {
            const checkboxes = document.getElementsByClassName('voucher-checkbox');
            for (let i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = source.checked;
            }
        }

        function printSelectedVouchers() {
            const checkboxes = document.getElementsByClassName('voucher-checkbox');
            const selectedCodes = [];

            for (let i = 0; i < checkboxes.length; i++) {
                if (checkboxes[i].checked) {
                    selectedCodes.push(checkboxes[i].value);
                }
            }

            if (selectedCodes.length === 0) {
                alert('Please select at least one voucher to print.');
                return;
            }

            // Open print page with selected codes
            const codesParam = selectedCodes.join(',');
            window.open('print.php?codes=' + encodeURIComponent(codesParam), '_blank');
        }
    </script>
</body>
</html>
