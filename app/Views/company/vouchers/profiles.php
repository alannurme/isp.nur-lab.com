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

if (file_exists($project_root . 'backup/includes/schema.php')) {
    require_once $project_root . 'backup/includes/schema.php';
} elseif (file_exists(__DIR__ . '/../../includes/schema.php')) {
    require_once __DIR__ . '/../../includes/schema.php';
}

if (!class_exists('RouterosAPI')) {
    if (file_exists($project_root . 'includes/routeros_api.class.php')) {
        require_once $project_root . 'includes/routeros_api.class.php';
    } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/routeros_api.class.php')) {
        require_once ROOTPATH . 'includes/routeros_api.class.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/routeros_api.class.php')) {
        require_once __DIR__ . '/../../../includes/routeros_api.class.php';
    }
}

$db = Database::getInstance();
if (function_exists('initializeSchema')) {
    initializeSchema();
}

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

$action = $_GET['action'] ?? 'list';

// Only fetch router profiles when displaying the form (add/edit mode)
$router_id = $_SESSION['router_id'] ?? null;
$mt_hotspot_profiles = [];
$mt_pppoe_profiles = [];

if (($action === 'add' || $action === 'form' || isset($_GET['edit'])) && $router_id) {
    $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
    if ($router) {
        $API = new RouterosAPI();
        // Set custom port if specified
        if (isset($router['port']) && !empty($router['port'])) {
            $API->port = $router['port'];
        }
        // Reduce timeout and attempts for faster failure
        $API->timeout = 3;  // Reduced from 10 seconds
        $API->attempts = 1; // Reduced from 5 attempts

        if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
            $mt_hotspot_profiles = $API->comm("/ip/hotspot/user/profile/print");
            $mt_pppoe_profiles = $API->comm("/ppp/profile/print");
            $API->disconnect();
        }
    }
}
$success = '';
$error = '';
// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $reseller_price = $_POST['reseller_price'] ?? 0;
    $validity = $_POST['validity'];
    $mt_profile = $_POST['mikrotik_profile'];
    $type = $_POST['type'];

    // Bandwidth & FUP
    $base_speed = !empty($_POST['base_speed']) ? $_POST['base_speed'] : null;
    $burst_limit = !empty($_POST['burst_limit']) ? $_POST['burst_limit'] : null;
    $burst_threshold = !empty($_POST['burst_threshold']) ? $_POST['burst_threshold'] : null;
    $burst_time = !empty($_POST['burst_time']) ? $_POST['burst_time'] : null;
    $fup_limit = !empty($_POST['fup_limit']) ? $_POST['fup_limit'] : 0;
    $fup_profile = !empty($_POST['fup_profile']) ? $_POST['fup_profile'] : null;

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Fetch old name for synchronization
        $old_profile = $db->fetchOne("SELECT name FROM voucher_profiles WHERE id=? AND company_id=?", [$_POST['id'], $company_id]);
        $old_name = $old_profile['name'] ?? '';

        // Update profile
        $db->exec(
            "UPDATE voucher_profiles SET name=?, price=?, reseller_price=?, validity=?, mikrotik_profile=?, type=?, 
                 base_speed=?, burst_limit=?, burst_threshold=?, burst_time=?, fup_limit=?, fup_profile=? WHERE id=? AND company_id=?",
            [$name, $price, $reseller_price, $validity, $mt_profile, $type, $base_speed, $burst_limit, $burst_threshold, $burst_time, $fup_limit, $fup_profile, $_POST['id'], $company_id]
        );

        // Automatically sync all unused vouchers in inventory
        if (!empty($old_name)) {
            $db->exec(
                "UPDATE vouchers SET profile_name = ?, price = ?, selling_price = ? 
                 WHERE company_id = ? AND profile_name = ? AND status = 'unused'",
                [$name, $reseller_price, $price, $company_id, $old_name]
            );
        }

        $success = "Voucher profile updated and inventory synchronized!";
    } else {
        // Create
        $db->exec(
            "INSERT INTO voucher_profiles (company_id, name, price, reseller_price, validity, mikrotik_profile, type, 
                 base_speed, burst_limit, burst_threshold, burst_time, fup_limit, fup_profile) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$company_id, $name, $price, $reseller_price, $validity, $mt_profile, $type, $base_speed, $burst_limit, $burst_threshold, $burst_time, $fup_limit, $fup_profile]
        );
        $success = "Voucher profile created!";
    }
    $action = 'list';
} elseif ($action === 'delete') {
    $id = $_GET['id'] ?? null;
    if ($id) {
        $db->exec("DELETE FROM voucher_profiles WHERE id = ? AND company_id = ?", [$id, $company_id]);
        $success = "Profile deleted!";
    }
    $action = 'list';
}
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";
$profiles = $db->fetchAll("SELECT * FROM voucher_profiles WHERE company_id = ? {$branch_sql} ORDER BY id DESC", [$company_id]);
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = $db->fetchOne("SELECT * FROM voucher_profiles WHERE id = ? AND company_id = ?", [$_GET['edit'], $company_id]);
    $action = 'form';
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
    <title><?= htmlspecialchars($company['company_name']) ?> | Voucher Profiles</title>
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
        .hs-username {
            font-weight: 700;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .hs-username-avatar {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: rgba(99,102,241,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            color: var(--primary);
            flex-shrink: 0;
        }
        .hs-profile-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            background: rgba(99,102,241,0.1);
            color: var(--primary);
            border: 1px solid rgba(99,102,241,0.2);
        }
        .hs-btn-edit {
            width: 32px; height: 32px;
            border-radius: 8px;
            background: rgba(59,130,246,0.1);
            border: 1px solid rgba(59,130,246,0.2);
            color: #3b82f6;
            display: flex; align-items: center; justify-content: center;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.2s;
        }
        .hs-btn-edit:hover {
            background: rgba(59,130,246,0.25);
            transform: scale(1.1);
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

        /* ── Form Wrap ── */
        .reseller-form-wrap {
            max-width: 800px;
            margin: 20px auto;
        }
        .reseller-form-header {
            background: #0f172a;
            border: 1px solid var(--glass-border);
            border-bottom: none;
            border-radius: 20px 20px 0 0;
            padding: 32px 36px 28px;
            position: relative;
            overflow: hidden;
        }
        .reseller-form-header::before {
            content: '';
            position: absolute;
            top: -40px; right: -40px;
            width: 180px; height: 180px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .reseller-form-header h2 {
            font-size: 22px;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 4px 0;
        }
        .reseller-form-header p {
            font-size: 13px;
            color: rgba(255,255,255,0.75);
            margin: 0;
        }
        .reseller-form-body {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-top: none;
            border-radius: 0 0 20px 20px;
            padding: 36px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }
        .rf-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 20px;
        }
        .rf-group label {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .rf-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .rf-input-wrap .rf-icon {
            position: absolute;
            left: 14px;
            color: var(--primary);
            font-size: 14px;
            pointer-events: none;
        }
        .rf-input-wrap input,
        .rf-input-wrap select {
            width: 100%;
            padding: 12px 16px 12px 40px;
            background: var(--bg-dark) !important;
            border: 1.5px solid rgba(99, 102, 241, 0.15) !important;
            border-radius: 12px !important;
            color: var(--text-main) !important;
            font-size: 14.5px;
            outline: none;
            box-sizing: border-box;
            transition: all 0.25s;
        }
        .rf-input-wrap input:focus,
        .rf-input-wrap select:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3.5px rgba(99, 102, 241, 0.12) !important;
        }
        .btn-submit-rf {
            background: linear-gradient(135deg, var(--primary), #818cf8);
            border: none;
            border-radius: 12px;
            color: white;
            padding: 14px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            flex: 1;
            font-family: 'Inter', sans-serif;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-submit-rf:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.3);
        }
        .btn-cancel-rf {
            background: var(--bg-dark);
            border: 1.5px solid var(--glass-border);
            border-radius: 12px;
            color: var(--text-muted);
            padding: 14px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.25s;
            flex: 1;
            font-family: 'Inter', sans-serif;
        }
        .btn-cancel-rf:hover {
            border-color: #ef4444;
            color: #ef4444;
        }

        /* ── Alerts ── */
        .hs-alert {
            border-radius: 12px;
            padding: 13px 18px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .hs-alert-success { background: rgba(16,185,129,0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.25); }
        @media (max-width: 768px) {
            .main-content {
                padding: 16px !important;
            }
            .hs-hero {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 15px !important;
            }
            .hs-hero-left {
                width: 100% !important;
            }
            .btn-add-hs {
                width: 100% !important;
                text-align: center !important;
                justify-content: center !important;
            }
            .hs-table-wrap {
                padding: 10px !important;
                border-radius: 12px !important;
                margin-top: 10px !important;
                background: var(--card-bg) !important;
            }
            .reseller-form-header {
                padding: 20px !important;
            }
            .reseller-form-body {
                padding: 20px !important;
            }
            .rf-actions {
                flex-direction: column !important;
                gap: 12px !important;
            }
            .btn-submit-rf, .btn-cancel-rf {
                width: 100% !important;
                flex: none !important;
            }
        }
        /* Table Scroll styling */
        .table-scroll {
            width: 100% !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
        }
        .table-scroll table {
            min-width: 900px !important;
        }
        .table-scroll th, .table-scroll td {
            white-space: nowrap !important;
        }
    </style>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">

        <?php if ($action === 'list' && !$edit_data): ?>
            <!-- Hero Header -->
            <div class="hs-hero">
                <div class="hs-hero-left">
                    <div class="hs-hero-badge" style="margin-bottom:10px; display:inline-flex;">
                        <i class="fas fa-layer-group"></i> Voucher Profiles
                    </div>
                    <h1>Voucher Profiles</h1>
                    <p>Define voucher products for Hotspot and PPPoE plans.</p>
                </div>
                <a href="profiles.php?action=add" class="btn-add-hs">
                    <i class="fas fa-plus"></i> Add Profile
                </a>
            </div>

            <!-- Alerts -->
            <?php if ($success): ?>
                <div class="hs-alert hs-alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <!-- Table Toolbar -->
            <div class="hs-toolbar" style="justify-content: flex-end;">
                <div class="hs-count-badge">
                    Total: <strong><?= count($profiles) ?></strong> profiles
                </div>
            </div>

            <!-- Data Table -->
            <div class="hs-table-wrap">
                <div class="table-scroll">
                <table class="hs-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Sell Price</th>
                            <th>Reseller Price</th>
                            <th>Validity</th>
                            <th>MT Profile</th>
                            <th>Type</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($profiles as $idx => $p): ?>
                            <tr>
                                <td style="color:var(--text-muted); font-size:12px;"><?= $idx + 1 ?></td>
                                <td>
                                    <div class="hs-username">
                                        <div class="hs-username-avatar" style="background:rgba(99,102,241,0.15); color:var(--primary);"><?= strtoupper(substr($p['name'], 0, 1)) ?></div>
                                        <?= htmlspecialchars($p['name']) ?>
                                    </div>
                                </td>
                                <td><strong><?= number_format($p['price'] ?? 0, 2) ?> BDT</strong></td>
                                <td style="color:var(--text-muted);"><?= number_format($p['reseller_price'] ?? 0, 2) ?> BDT</td>
                                <td><?= htmlspecialchars($p['validity']) ?></td>
                                <td><span style="font-family: monospace; font-size:12.5px;"><?= htmlspecialchars($p['mikrotik_profile']) ?></span></td>
                                <td>
                                    <span class="hs-profile-badge" style="background:<?= $p['type'] === 'hotspot' ? 'rgba(99,102,241,0.1)' : 'rgba(16,185,129,0.1)' ?>; color:<?= $p['type'] === 'hotspot' ? 'var(--primary)' : '#10b981' ?>; border-color:<?= $p['type'] === 'hotspot' ? 'rgba(99,102,241,0.2)' : 'rgba(16,185,129,0.2)' ?>;">
                                        <?= strtoupper($p['type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="hs-actions">
                                        <a href="profiles.php?edit=<?= $p['id'] ?>" class="hs-btn-edit" title="Edit Profile">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <a href="profiles.php?action=delete&id=<?= $p['id'] ?>" class="hs-btn-del" title="Delete Profile" onclick="return confirm('Delete profile <?= addslashes(htmlspecialchars($p['name'])) ?>?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($profiles)): ?>
                            <tr><td colspan="8">
                                <div class="hs-empty">
                                    <i class="fas fa-ghost"></i>
                                    <p style="font-weight:600; font-size:15px;">No profiles defined yet</p>
                                    <p style="font-size:13px;">Create profiles to generate vouchers.</p>
                                </div>
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>

        <?php else: ?>
            <div class="reseller-form-wrap">
                <div class="reseller-form-header">
                    <h2><?= $edit_data ? 'Edit Voucher Profile' : 'Add Voucher Profile' ?></h2>
                    <p>Map MikroTik profiles and customize pricing plans.</p>
                </div>
                <div class="reseller-form-body">
                    <form action="profiles.php" method="POST">
                        <?php if ($edit_data): ?>
                            <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                        <?php endif; ?>

                        <div class="form-grid">
                            <div class="rf-group">
                                <label>Profile Name (Display)</label>
                                <div class="rf-input-wrap">
                                    <span class="rf-icon"><i class="fas fa-tag"></i></span>
                                    <input type="text" name="name" value="<?= htmlspecialchars($edit_data['name'] ?? '') ?>" placeholder="e.g. 1 Month Special" required>
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Sell Price (End User)</label>
                                <div class="rf-input-wrap">
                                    <span class="rf-icon"><i class="fas fa-bangladeshi-taka-sign"></i></span>
                                    <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($edit_data['price'] ?? '0.00') ?>" required>
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Reseller Price (Cost)</label>
                                <div class="rf-input-wrap">
                                    <span class="rf-icon"><i class="fas fa-bangladeshi-taka-sign"></i></span>
                                    <input type="number" step="0.01" name="reseller_price" value="<?= htmlspecialchars($edit_data['reseller_price'] ?? '0.00') ?>" required>
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Validity (e.g. 1d, 30d, 1M)</label>
                                <div class="rf-input-wrap">
                                    <span class="rf-icon"><i class="fas fa-clock"></i></span>
                                    <input type="text" name="validity" value="<?= htmlspecialchars($edit_data['validity'] ?? '') ?>" placeholder="e.g. 30d or 1M" required>
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Service Type</label>
                                <div class="rf-input-wrap">
                                    <span class="rf-icon"><i class="fas fa-server"></i></span>
                                    <select name="type" id="service_type" onchange="updateMtProfiles()">
                                        <option value="hotspot" <?= ($edit_data['type'] ?? '') === 'hotspot' ? 'selected' : '' ?>>Hotspot</option>
                                        <option value="pppoe" <?= ($edit_data['type'] ?? '') === 'pppoe' ? 'selected' : '' ?>>PPPoE</option>
                                    </select>
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>MikroTik Profile Mapping</label>
                                <div class="rf-input-wrap">
                                    <span class="rf-icon"><i class="fas fa-network-wired"></i></span>
                                    <select name="mikrotik_profile" id="mt_profile_select" required>
                                        <option value="">-- Choose Profile --</option>
                                    </select>
                                </div>
                                <?php if (!$router_id): ?>
                                    <small style="color:#f59e0b;"><i class="fas fa-exclamation-triangle"></i> Connect to a router first to list real MT profiles.</small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Speed & Burst -->
                        <div style="margin:25px 0; border-top:1px solid var(--glass-border); padding-top:20px;">
                            <h4 style="color:var(--primary); font-size:14px; font-weight:700; margin-bottom:12px; display:flex; align-items:center; gap:8px;">
                                <i class="fas fa-bolt"></i> Speed & Burst Control (Optional)
                            </h4>
                            <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));">
                                <div class="rf-group">
                                    <label>Base Speed</label>
                                    <div class="rf-input-wrap">
                                        <span class="rf-icon"><i class="fas fa-gauge-simple-high"></i></span>
                                        <input type="text" name="base_speed" value="<?= htmlspecialchars($edit_data['base_speed'] ?? '') ?>" placeholder="e.g. 5M/5M">
                                    </div>
                                </div>
                                <div class="rf-group">
                                    <label>Burst Limit</label>
                                    <div class="rf-input-wrap">
                                        <span class="rf-icon"><i class="fas fa-rocket"></i></span>
                                        <input type="text" name="burst_limit" value="<?= htmlspecialchars($edit_data['burst_limit'] ?? '') ?>" placeholder="e.g. 20M/20M">
                                    </div>
                                </div>
                                <div class="rf-group">
                                    <label>Burst Threshold</label>
                                    <div class="rf-input-wrap">
                                        <span class="rf-icon"><i class="fas fa-arrow-up-right-dots"></i></span>
                                        <input type="text" name="burst_threshold" value="<?= htmlspecialchars($edit_data['burst_threshold'] ?? '') ?>" placeholder="e.g. 10M/10M">
                                    </div>
                                </div>
                                <div class="rf-group">
                                    <label>Burst Time</label>
                                    <div class="rf-input-wrap">
                                        <span class="rf-icon"><i class="fas fa-hourglass-half"></i></span>
                                        <input type="text" name="burst_time" value="<?= htmlspecialchars($edit_data['burst_time'] ?? '') ?>" placeholder="e.g. 10/10">
                                    </div>
                                </div>
                            </div>
                            <p style="font-size:11px; color:var(--text-muted); margin-top:8px;">Format: [Upload]/[Download]. If Base Speed is provided, it overrides MT Profile limits.</p>
                        </div>

                        <!-- FUP -->
                        <div style="margin:25px 0; border-top:1px solid var(--glass-border); padding-top:20px;">
                            <h4 style="color:#3b82f6; font-size:14px; font-weight:700; margin-bottom:12px; display:flex; align-items:center; gap:8px;">
                                <i class="fas fa-chart-pie"></i> FUP - Fair Usage Policy (Optional)
                            </h4>
                            <div class="form-grid">
                                <div class="rf-group">
                                    <label>Data Limit (GB)</label>
                                    <div class="rf-input-wrap">
                                        <span class="rf-icon"><i class="fas fa-database"></i></span>
                                        <input type="number" step="1" name="fup_limit" value="<?= htmlspecialchars($edit_data['fup_limit'] ?? '0') ?>">
                                    </div>
                                    <small style="color:var(--text-muted); margin-top:4px;">0 = Unlimited</small>
                                </div>
                                <div class="rf-group">
                                    <label>Fallback Profile</label>
                                    <div class="rf-input-wrap">
                                        <span class="rf-icon"><i class="fas fa-shield-halved"></i></span>
                                        <select name="fup_profile" id="fup_profile_select">
                                            <option value="">-- No Fallback --</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; gap: 14px; margin-top: 28px;">
                            <button type="submit" class="btn-submit-rf">Save Profile</button>
                            <a href="profiles.php" class="btn-cancel-rf">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>

            <script>
                const hotspotProfiles = <?= json_encode(array_column($mt_hotspot_profiles, 'name')) ?>;
                const pppoeProfiles = <?= json_encode(array_column($mt_pppoe_profiles, 'name')) ?>;
                const currentProfile = "<?= $edit_data['mikrotik_profile'] ?? '' ?>";

                function updateMtProfiles() {
                    const type = document.getElementById('service_type').value;
                    const select = document.getElementById('mt_profile_select');
                    const fupSelect = document.getElementById('fup_profile_select');
                    const options = type === 'hotspot' ? hotspotProfiles : pppoeProfiles;
                    const currentFupProfile = "<?= $edit_data['fup_profile'] ?? '' ?>";

                    [select, fupSelect].forEach((s, idx) => {
                        const defaultText = idx === 0 ? '-- Choose Profile --' : '-- No Fallback --';
                        s.innerHTML = `<option value="">${defaultText}</option>`;
                        options.forEach(p => {
                            const opt = document.createElement('option');
                            opt.value = p;
                            opt.textContent = p;
                            if (idx === 0 && p === currentProfile) opt.selected = true;
                            if (idx === 1 && p === currentFupProfile) opt.selected = true;
                            s.appendChild(opt);
                        });
                    });
                }
                updateMtProfiles();
            </script>
        <?php endif; ?>
    </main>
</body>
</html>