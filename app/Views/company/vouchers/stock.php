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

// Handle Deletion
$error = '';
$success = '';
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $v_id = $_GET['id'];
    // Security check: Verify ownership
    $check = $db->fetchOne("SELECT id FROM vouchers WHERE id = ? AND company_id = ?", [$v_id, $company_id]);
    if ($check) {
        $db->exec("DELETE FROM vouchers WHERE id = ?", [$v_id]);
        $success = "Voucher deleted successfully.";
    } else {
        $error = "Voucher not found or access denied.";
    }
}

// Handle Price Synchronization
if (isset($_GET['action']) && $_GET['action'] === 'sync_prices') {
    $db->exec("
        UPDATE vouchers v 
        JOIN voucher_profiles vp ON v.profile_name = vp.name AND v.company_id = vp.company_id 
        SET v.price = vp.reseller_price, 
            v.selling_price = vp.price 
        WHERE v.company_id = ? AND v.status = 'unused'
    ", [$company_id]);
    $success = "All unused voucher prices have been synchronized with the latest profile rates.";
}

// Handle Profile Repair
if (isset($_POST['action']) && $_POST['action'] === 'repair_profile') {
    $old_name = $_POST['old_name'] ?? '';
    $new_profile_id = $_POST['new_profile_id'] ?? '';
    
    if ($old_name && $new_profile_id) {
        $profile = $db->fetchOne("SELECT name, price, reseller_price FROM voucher_profiles WHERE id = ? AND company_id = ?", [$new_profile_id, $company_id]);
        if ($profile) {
            $db->exec("
                UPDATE vouchers SET 
                profile_name = ?, 
                price = ?, 
                selling_price = ? 
                WHERE company_id = ? AND profile_name = ? AND status = 'unused'
            ", [$profile['name'], $profile['reseller_price'], $profile['price'], $company_id, $old_name]);
            $success = "Successfully re-linked vouchers from '$old_name' to '{$profile['name']}' and updated prices.";
        }
    }
}

// Handle Bulk Deletion
if (isset($_POST['bulk_action']) && $_POST['bulk_action'] === 'delete' && isset($_POST['voucher_ids'])) {
    $ids = $_POST['voucher_ids'];
    $deleted_count = 0;
    foreach ($ids as $id) {
        $check = $db->fetchOne("SELECT id FROM vouchers WHERE id = ? AND company_id = ?", [$id, $company_id]);
        if ($check) {
            $db->exec("DELETE FROM vouchers WHERE id = ?", [$id]);
            $deleted_count++;
        }
    }
    if ($deleted_count > 0) {
        $success = "$deleted_count vouchers deleted successfully.";
    } else {
        $error = "No valid vouchers selected or access denied.";
    }
}

// View mode: 'folders' or 'details'
$view = $_GET['view'] ?? 'folders';
$selected_date = $_GET['date'] ?? null;

// Branch Filter
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";
$branch_profiles = $db->fetchAll("SELECT name FROM voucher_profiles WHERE company_id = ? {$branch_sql}", [$company_id]);
$valid_profile_names = array_column($branch_profiles, 'name');

if (!empty($valid_profile_names)) {
    $placeholders = implode(',', array_fill(0, count($valid_profile_names), '?'));
    $stock_condition = "company_id = ? AND status = 'unused' AND (assigned_to IS NULL OR assigned_to = '' OR assigned_to = 'Print Voucher') AND profile_name IN ($placeholders)";
    $base_params = array_merge([$company_id], $valid_profile_names);
} else {
    $stock_condition = "company_id = ? AND status = 'unused' AND (assigned_to IS NULL OR assigned_to = '' OR assigned_to = 'Print Voucher') AND 1=0";
    $base_params = [$company_id];
}

$date_groups = $db->fetchAll("
    SELECT DATE(created_at) as create_date, 
           COUNT(*) as total_count,
           SUM(CASE WHEN status = 'unused' AND (assigned_to IS NULL OR assigned_to = '' OR assigned_to = 'Print Voucher') THEN 1 ELSE 0 END) as in_stock,
           0 as assigned,
           0 as used,
           SUM(price) as total_value
    FROM vouchers 
    WHERE $stock_condition
    GROUP BY DATE(created_at)
    ORDER BY create_date DESC
", $base_params);

// If a date is selected, get profile breakdown for that date
$profile_breakdown = [];
if ($selected_date && $view === 'details') {
    $profile_breakdown = $db->fetchAll("
        SELECT profile_name, 
               COUNT(*) as count,
               SUM(price) as total_value,
               COUNT(*) as in_stock,
               0 as assigned,
               0 as used
        FROM vouchers 
        WHERE $stock_condition AND DATE(created_at) = ?
        GROUP BY profile_name
        ORDER BY count DESC
    ", array_merge($base_params, [$selected_date]));
}

// Filters for detail view
$status_filter = $_GET['status'] ?? 'all';
$profile_filter = $_GET['profile'] ?? 'all';

$query = "SELECT * FROM vouchers WHERE $stock_condition";
$params = $base_params;

if ($view === 'details' && $selected_date) {
    $query .= " AND DATE(created_at) = ?";
    $params[] = $selected_date;
}

if ($profile_filter !== 'all') {
    $query .= " AND profile_name = ?";
    $params[] = $profile_filter;
}

$query .= " ORDER BY created_at DESC";
$vouchers = $db->fetchAll($query, $params);

// Stats Summary
$stats = $db->fetchOne("SELECT 
    COUNT(*) as total,
    COUNT(*) as in_stock,
    0 as assigned,
    0 as used,
    SUM(price) as total_value
    FROM vouchers WHERE $stock_condition", $base_params);

if (!empty($valid_profile_names)) {
    $placeholders = implode(',', array_fill(0, count($valid_profile_names), '?'));
    $profiles = $db->fetchAll("SELECT DISTINCT profile_name FROM vouchers WHERE company_id = ? AND status = 'unused' AND profile_name IN ($placeholders)", array_merge([$company_id], $valid_profile_names));
} else {
    $profiles = [];
}

// Check for orphaned profiles (vouchers with names that don't exist in voucher_profiles)
$all_active_profiles = $db->fetchAll("SELECT id, name FROM voucher_profiles WHERE company_id = ?", [$company_id]);
$active_names = array_column($all_active_profiles, 'name');
$orphaned_profiles = [];
foreach ($profiles as $p) {
    if (!in_array($p['profile_name'], $active_names)) {
        // Count inclusive of assigned vouchers
        $count = $db->fetchOne("SELECT COUNT(*) as c FROM vouchers WHERE profile_name = ? AND company_id = ? AND status = 'unused'", [$p['profile_name'], $company_id]);
        
        // Also check if any are specifically in stock (for UI info)
        $in_stock = $db->fetchOne("SELECT COUNT(*) as c FROM vouchers WHERE profile_name = ? AND company_id = ? AND $stock_condition", [$p['profile_name'], $company_id, $company_id]);
        
        if ($count['c'] > 0) {
            $orphaned_profiles[] = [
                'name' => $p['profile_name'],
                'count' => $count['c'],
                'in_stock' => $in_stock['c']
            ];
        }
    }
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
    <title><?= htmlspecialchars($company['company_name']) ?> | Voucher Stock</title>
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
        .hs-btn-del {
            width: 32px; height: 32px;
            border-radius: 8px;
            background: rgba(239,68,68,0.1);
            border: 1px solid rgba(239,68,68,0.2);
            color: #ef4444;
            display: flex; align-items: center; justify-content: center;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.2s;
        }
        .hs-btn-del:hover {
            background: rgba(239,68,68,0.25);
            transform: scale(1.1);
        }

        /* ── Empty State ── */
        .hs-empty {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        .hs-empty i { font-size: 52px; opacity: 0.15; margin-bottom: 16px; display: block; }
        .hs-empty p { margin: 4px 0; }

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

        /* ── Repair Widget ── */
        .repair-widget {
            background: rgba(245, 158, 11, 0.08);
            border: 1px solid rgba(245, 158, 11, 0.25);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
        }
    </style>
    <script>
        function toggleSelectAll(source) {
            checkboxes = document.getElementsByName('voucher_ids[]');
            for (var i = 0, n = checkboxes.length; i < n; i++) {
                checkboxes[i].checked = source.checked;
            }
            updateBulkBtn();
        }
        function updateBulkBtn() {
            const anyChecked = Array.from(document.getElementsByName('voucher_ids[]')).some(c => c.checked);
            document.getElementById('bulkDeleteBtn').style.display = anyChecked ? 'inline-block' : 'none';
        }
    </script>
</head>

<body onload="updateBulkBtn()">
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <!-- Hero Header -->
        <div class="hs-hero">
            <div class="hs-hero-left">
                <div class="hs-hero-badge" style="margin-bottom:10px; display:inline-flex;">
                    <i class="fas fa-database"></i> Voucher Inventory
                </div>
                <h1>Voucher Stock Report</h1>
                <p>Overview of all generated and unused vouchers in your database.</p>
            </div>
            <div style="display:flex; gap:10px; z-index:1; position:relative;">
                <a href="stock.php?action=sync_prices" class="btn-add-hs" style="background:rgba(99,102,241,0.18); border-color:rgba(99,102,241,0.35); color:#fff;" onclick="return confirm('Update all unused vouchers to match current profile prices?')">
                    <i class="fas fa-sync"></i> Sync Prices
                </a>
                <a href="history.php" class="btn-add-hs" style="background:rgba(245,158,11,0.18); border-color:rgba(245,158,11,0.35); color:#f59e0b;">
                    <i class="fas fa-history"></i> History
                </a>
                <?php if ($view === 'details' && $selected_date): ?>
                    <a href="stock.php" class="btn-add-hs">
                        <i class="fas fa-folder"></i> Back
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($success): ?>
            <div class="hs-alert hs-alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="hs-alert hs-alert-error"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Repair Widget -->
        <?php if (!empty($orphaned_profiles)): ?>
            <div class="repair-widget">
                <div style="display:flex; gap:16px; align-items:flex-start;">
                    <div style="background:rgba(245,158,11,0.15); color:#f59e0b; width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <i class="fas fa-wrench" style="font-size:18px;"></i>
                    </div>
                    <div style="flex-grow:1;">
                        <h4 style="color:#f59e0b; font-size:15px; font-weight:700; margin:0 0 6px 0;">Voucher Profile Repair Required</h4>
                        <p style="color:var(--text-muted); font-size:13px; margin:0 0 16px 0; line-height:1.5;">
                            Some vouchers are linked to profile names that were renamed or deleted. To sync their pricing, please map them to active profiles below.
                        </p>
                        <div style="display:flex; flex-direction:column; gap:8px; max-width:600px;">
                            <?php foreach ($orphaned_profiles as $orphan): ?>
                                <form method="POST" style="display:flex; gap:10px; align-items:center; background:var(--bg-dark); padding:10px 14px; border-radius:10px; border:1px solid var(--glass-border);">
                                    <input type="hidden" name="action" value="repair_profile">
                                    <input type="hidden" name="old_name" value="<?= htmlspecialchars($orphan['name']) ?>">
                                    <div style="flex-grow:1;">
                                        <div style="font-weight:700; font-size:12.5px;"><?= htmlspecialchars($orphan['name']) ?></div>
                                        <div style="font-size:10.5px; color:var(--text-muted); margin-top:2px;">Stock Vouchers: <?= $orphan['in_stock'] ?></div>
                                    </div>
                                    <select name="new_profile_id" required class="filter-select" style="padding:6px 12px; font-size:12px; border-radius:8px;">
                                        <option value="">Move to...</option>
                                        <?php foreach ($all_active_profiles as $act): ?>
                                            <option value="<?= $act['id'] ?>"><?= htmlspecialchars($act['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn-add-hs" style="padding:6px 12px; font-size:11px; margin:0; border-radius:8px;">Repair</button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Stats Grid -->
        <div class="hs-stats">
            <div class="hs-stat-card">
                <div class="hs-stat-icon" style="background:rgba(99,102,241,0.12); color:#6366f1;">
                    <i class="fas fa-cubes"></i>
                </div>
                <div>
                    <p class="hs-stat-label">Total Generated</p>
                    <h3 class="hs-stat-value"><?= number_format($stats['total']) ?></h3>
                </div>
            </div>
            <div class="hs-stat-card">
                <div class="hs-stat-icon" style="background:rgba(16,185,129,0.12); color:#10b981;">
                    <i class="fas fa-box"></i>
                </div>
                <div>
                    <p class="hs-stat-label">Available Stock</p>
                    <h3 class="hs-stat-value"><?= number_format($stats['in_stock']) ?></h3>
                </div>
            </div>
            <div class="hs-stat-card">
                <div class="hs-stat-icon" style="background:rgba(245,158,11,0.12); color:#f59e0b;">
                    <i class="fas fa-history"></i>
                </div>
                <div>
                    <p class="hs-stat-label">Sold/Assigned</p>
                    <h3 class="hs-stat-value"><?= number_format($stats['assigned']) ?></h3>
                </div>
            </div>
            <div class="hs-stat-card">
                <div class="hs-stat-icon" style="background:rgba(59,130,246,0.12); color:#3b82f6;">
                    <i class="fas fa-wallet"></i>
                </div>
                <div>
                    <p class="hs-stat-label">Stock Value</p>
                    <h3 class="hs-stat-value"><?= number_format($stats['total_value'] ?? 0, 2) ?></h3>
                </div>
            </div>
        </div>

        <?php if ($view === 'folders'): ?>
            <!-- Folders view -->
            <h3 style="font-size:16px; font-weight:700; margin-bottom:12px;"><i class="fas fa-calendar-alt"></i> Vouchers by Date</h3>
            <div class="folder-grid">
                <?php if (empty($date_groups)): ?>
                    <p style="color:var(--text-muted); grid-column: 1 / -1;">No voucher records found in stock.</p>
                <?php else: ?>
                    <?php foreach ($date_groups as $date): ?>
                        <a href="stock.php?view=details&date=<?= $date['create_date'] ?>" class="folder-card">
                            <div class="folder-header">
                                <span class="folder-title"><?= date("d M, Y", strtotime($date['create_date'])) ?></span>
                                <i class="fas fa-folder folder-icon"></i>
                            </div>
                            <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                                <div>
                                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase;">Total</div>
                                    <div style="font-size:18px; font-weight:700; margin-top:2px;"><?= number_format($date['total_count']) ?></div>
                                </div>
                                <div style="text-align:right;">
                                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase;">Value</div>
                                    <div style="font-size:16px; font-weight:700; color:#10b981; margin-top:2px;"><?= number_format($date['total_value'], 0) ?> BDT</div>
                                </div>
                            </div>
                            <div style="font-size:12px; color:#10b981; border-top:1px solid rgba(255,255,255,0.06); padding-top:10px; display:flex; align-items:center; gap:6px;">
                                <i class="fas fa-box" style="font-size:10px;"></i> Available Stock: <?= $date['in_stock'] ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        <?php elseif ($view === 'details' && $selected_date): ?>
            <!-- Profile Breakdown -->
            <h3 style="font-size:16px; font-weight:700; margin-bottom:12px;"><i class="fas fa-tags"></i> Profile Breakdown (<?= date("d M, Y", strtotime($selected_date)) ?>)</h3>
            <div class="folder-grid" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); margin-bottom:24px;">
                <?php foreach ($profile_breakdown as $profile): ?>
                    <div style="background:var(--card-bg); border:1px solid var(--glass-border); border-radius:12px; padding:16px;">
                        <div style="font-weight:700; font-size:14px; color:var(--primary); margin-bottom:8px;"><?= htmlspecialchars($profile['profile_name']) ?></div>
                        <div style="display:flex; justify-content:space-between; font-size:12.5px; margin-bottom:4px;">
                            <span style="color:var(--text-muted);">Count:</span>
                            <span style="font-weight:700;"><?= number_format($profile['count']) ?></span>
                        </div>
                        <div style="display:flex; justify-content:space-between; font-size:12.5px;">
                            <span style="color:var(--text-muted);">Value:</span>
                            <span style="font-weight:700; color:#10b981;"><?= number_format($profile['total_value'], 0) ?> BDT</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <form action="stock.php" method="GET" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; width:100%;">
                    <input type="hidden" name="view" value="details">
                    <input type="hidden" name="date" value="<?= $selected_date ?>">
                    <select name="profile" class="filter-select">
                        <option value="all">All Profiles</option>
                        <?php foreach ($profiles as $p): ?>
                            <option value="<?= $p['profile_name'] ?>" <?= $profile_filter === $p['profile_name'] ? 'selected' : '' ?>><?= $p['profile_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-add-hs" style="border-radius:10px;">Filter</button>
                    <a href="stock.php?view=details&date=<?= $selected_date ?>" class="btn-add-hs" style="background:transparent; border-color:var(--glass-border); color:var(--text-muted);">Reset</a>
                </form>
            </div>

            <!-- Bulk action details table -->
            <form action="stock.php" method="POST" id="bulkForm">
                <div class="hs-toolbar">
                    <div class="hs-count-badge">Stock Vouchers</div>
                    <button type="submit" name="bulk_action" value="delete" id="bulkDeleteBtn" style="display:none; background:#ef4444; color:white; border:none; padding:8px 16px; border-radius:10px; font-size:12.5px; font-weight:700; cursor:pointer;" onclick="return confirm('Delete selected vouchers?');">
                        <i class="fas fa-trash-alt"></i> Delete Selected
                    </button>
                </div>

                <div class="hs-table-wrap">
                    <table class="hs-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" onclick="toggleSelectAll(this)"></th>
                                <th>Created</th>
                                <th>Created By</th>
                                <th>Voucher Code</th>
                                <th>Profile</th>
                                <th>Price</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vouchers as $v): ?>
                                <tr>
                                    <td><input type="checkbox" name="voucher_ids[]" value="<?= $v['id'] ?>" onclick="updateBulkBtn()"></td>
                                    <td>
                                        <div style="font-weight:700; font-size:13px;"><?= date("d M, Y", strtotime($v['created_at'])) ?></div>
                                        <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"><?= date("H:i", strtotime($v['created_at'])) ?></div>
                                    </td>
                                    <td style="font-size:13px; color:var(--primary); font-weight:600;"><?= htmlspecialchars($v['created_by'] ?: 'System') ?></td>
                                    <td style="font-family:monospace; font-weight:700; letter-spacing:1px; color:#fff;"><?= $v['code'] ?></td>
                                    <td>
                                        <span class="hs-profile-badge">
                                            <i class="fas fa-tag" style="font-size:9px;"></i>
                                            <?= htmlspecialchars($v['profile_name']) ?>
                                        </span>
                                    </td>
                                    <td><strong><?= number_format($v['price'], 2) ?> BDT</strong></td>
                                    <td>
                                        <a href="stock.php?action=delete&id=<?= $v['id'] ?>&view=details&date=<?= $selected_date ?>" class="hs-btn-del" title="Delete Voucher" onclick="return confirm('Delete this voucher?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
