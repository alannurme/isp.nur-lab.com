<?php
// admin/packages.php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}

if (!isset($_SESSION['admin_logged_in'])) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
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

if (!function_exists('initializeSchema')) {
    if (file_exists($project_root . 'includes/schema.php')) {
        require_once $project_root . 'includes/schema.php';
    } elseif (file_exists($project_root . 'backup/includes/schema.php')) {
        require_once $project_root . 'backup/includes/schema.php';
    } elseif (file_exists(__DIR__ . '/../../includes/schema.php')) {
        require_once __DIR__ . '/../../includes/schema.php';
    }
}
if (function_exists('initializeSchema')) {
    initializeSchema();
}

$db = Database::getInstance();
try {
    $db->exec("ALTER TABLE packages ADD COLUMN sms_credit INT DEFAULT 0");
} catch (\Throwable $e) {}

$vpn_packages = $db->fetchAll("SELECT * FROM vpn_packages ORDER BY id DESC");

$action = $_GET['action'] ?? 'list';
$edit_id = $_GET['edit'] ?? null;
$error = '';
$success = '';

// Handle Feature Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_feature'])) {
    $feature_name = trim($_POST['feature_name'] ?? '');
    if (!empty($feature_name)) {
        try {
            $db->exec("INSERT INTO package_features (name) VALUES (?)", [$feature_name]);
            $success = "Feature added successfully!";
        } catch (Exception $e) {
            $error = "Error adding feature: " . $e->getMessage();
        }
    }
}

// Handle Feature Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_feature'])) {
    $feature_id = (int)($_POST['edit_feature_id'] ?? 0);
    $feature_name = trim($_POST['feature_name'] ?? '');
    if ($feature_id > 0 && !empty($feature_name)) {
        try {
            $db->exec("UPDATE package_features SET name = ? WHERE id = ?", [$feature_name, $feature_id]);
            $success = "Feature updated successfully!";
        } catch (Exception $e) {
            $error = "Error updating feature: " . $e->getMessage();
        }
    }
}

// Handle Feature Deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete_feature' && isset($_GET['feature_id'])) {
    $feat_id = $_GET['feature_id'];
    try {
        $db->exec("DELETE FROM package_features WHERE id = ?", [$feat_id]);
        $db->exec("DELETE FROM package_feature_mappings WHERE feature_id = ?", [$feat_id]);
        $success = "Feature deleted successfully!";
        $action = 'list';
    } catch (Exception $e) {
        $error = "Error deleting feature: " . $e->getMessage();
    }
}

// Handle Deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $del_id = $_GET['id'];
    try {
        // Check if package is in use
        $in_use = $db->fetchOne("SELECT count(*) as count FROM subscriptions WHERE package_id = ?", [$del_id]);
        if ($in_use['count'] > 0) {
            $error = "Cannot delete package. It is currently assigned to one or more companies.";
        } else {
            $db->exec("DELETE FROM packages WHERE id = ?", [$del_id]);
            $db->exec("DELETE FROM package_feature_mappings WHERE package_id = ?", [$del_id]);
            $success = "Package deleted successfully!";
            $action = 'list';
        }
    } catch (Exception $e) {
        $error = "Error deleting package: " . $e->getMessage();
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['add_feature']) && !isset($_POST['edit_feature'])) {
    $name = $_POST['name'] ?? '';
    $price = $_POST['price'] ?? 0;

    // Duration Logic
    $duration_val = intval($_POST['duration_val'] ?? 0);
    $duration_unit = $_POST['duration_unit'] ?? 'day'; // day, month, year

    // Calculate approximate days for display purposes
    $duration_days = $duration_val;
    if ($duration_unit === 'month') {
        $duration_days = $duration_val * 30; // Approximate
    } elseif ($duration_unit === 'year') {
        $duration_days = $duration_val * 365; // Approximate
    }

    // Max Users
    $max_users = $_POST['max_users'] ?? 0;

    $max_pppoe = $_POST['max_pppoe_users'] ?? 0;
    $max_hotspot = $_POST['max_hotspot_users'] ?? 0;
    $max_resellers = $_POST['max_resellers'] ?? 0;
    $max_routers = $_POST['max_routers'] ?? 0;
    $setup_fee = $_POST['setup_fee'] ?? 0;
    $discount = $_POST['discount'] ?? 0;
    $yearly_price = $_POST['yearly_price'] ?? 0;
    $description = $_POST['description'] ?? '';
    $sms_credit = isset($_POST['sms_credit']) ? (int)$_POST['sms_credit'] : 0;

    $pkg_id = $_POST['id'] ?? '';

    if (!empty($pkg_id)) {
        // Edit Package
        try {
            $db->exec("UPDATE packages SET 
                name = ?, price = ?, duration_days = ?, duration_value = ?, duration_unit = ?, 
                max_users = ?, max_pppoe_users = ?, max_hotspot_users = ?, max_resellers = ?, max_routers = ?,
                setup_fee = ?, discount = ?, yearly_price = ?, description = ?, sms_credit = ?
                WHERE id = ?", 
                [$name, $price, $duration_days, $duration_val, $duration_unit, 
                 $max_users, $max_pppoe, $max_hotspot, $max_resellers, $max_routers,
                 $setup_fee, $discount, $yearly_price, $description, $sms_credit, $pkg_id]
            );

            // Handle features mapping
            $db->exec("DELETE FROM package_feature_mappings WHERE package_id = ?", [$pkg_id]);
            if (isset($_POST['features']) && is_array($_POST['features'])) {
                foreach ($_POST['features'] as $feat_id => $status) {
                    if ($status !== 'hide') {
                        $db->exec("INSERT INTO package_feature_mappings (package_id, feature_id, status) VALUES (?, ?, ?)", [$pkg_id, $feat_id, $status]);
                    }
                }
            }

            $success = "Package updated successfully!";
            $action = 'list';
        } catch (Exception $e) {
            $error = "Error updating package: " . $e->getMessage();
        }
    } else {
        // Create Package
        try {
            $db->exec("INSERT INTO packages 
                (name, price, duration_days, duration_value, duration_unit, max_users, max_pppoe_users, max_hotspot_users, max_resellers, max_routers, setup_fee, discount, yearly_price, description, sms_credit) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                [$name, $price, $duration_days, $duration_val, $duration_unit, $max_users, $max_pppoe, $max_hotspot, $max_resellers, $max_routers, $setup_fee, $discount, $yearly_price, $description, $sms_credit]
            );
            $new_pkg_id = $db->lastInsertId();

            // Handle features mapping
            if (isset($_POST['features']) && is_array($_POST['features'])) {
                foreach ($_POST['features'] as $feat_id => $status) {
                    if ($status !== 'hide') {
                        $db->exec("INSERT INTO package_feature_mappings (package_id, feature_id, status) VALUES (?, ?, ?)", [$new_pkg_id, $feat_id, $status]);
                    }
                }
            }
            
            $success = "Package created successfully!";
            $action = 'list';
        } catch (Exception $e) {
            $error = "Error creating package: " . $e->getMessage();
        }
    }
}

// Fetch Data for Edit
$edit_data = null;
$duration_edit_val = 30;
$duration_edit_unit = 'day';

if ($edit_id) {
    $edit_data = $db->fetchOne("SELECT * FROM packages WHERE id = ?", [$edit_id]);
    $action = 'form';

    // Smart Duration Check
    if ($edit_data) {
        $duration_edit_val = $edit_data['duration_value'] ?: $edit_data['duration_days'];
        $duration_edit_unit = $edit_data['duration_unit'] ?: 'day';
    }
}

// Fetch All Packages
$packages = $db->fetchAll("SELECT * FROM packages ORDER BY price ASC");

// Fetch All Global Features
$global_features = $db->fetchAll("SELECT * FROM package_features ORDER BY id ASC");

// Fetch active features for edit mode
$package_features_map = [];
if ($edit_id) {
    $maps = $db->fetchAll("SELECT * FROM package_feature_mappings WHERE package_id = ?", [$edit_id]);
    foreach ($maps as $m) {
        $package_features_map[$m['feature_id']] = $m['status'];
    }
}

// Fetch all package feature mappings for JS popup usage
$mappings_raw = $db->fetchAll("SELECT * FROM package_feature_mappings");
$pkg_features_json = [];
foreach ($mappings_raw as $m) {
    $pkg_features_json[$m['package_id']][$m['feature_id']] = $m['status'];
}

if (!function_exists('formatDuration')) {
    function formatDuration($val, $unit, $days)
    {
        if ($unit && $val) {
            return $val . " " . ucfirst($unit) . ($val > 1 ? 's' : '');
        }
        // Fallback to old logic
        if ($days % 365 == 0) {
            return ($days / 365) . " Year" . ($days > 365 ? 's' : '');
        } elseif ($days % 30 == 0) {
            return ($days / 30) . " Month" . ($days > 30 ? 's' : '');
        } else {
            return $days . " Day" . ($days > 1 ? 's' : '');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Package Management | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    } elseif (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../includes/favicon.php')) {
        include __DIR__ . '/../../includes/favicon.php';
    }
    ?>
    <style>
        body { font-family: 'Inter', sans-serif; }
        h2, h3, h4 { font-family: 'Outfit', sans-serif; }

        /* ── Page Header ── */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 14px;
        }
        .page-title-glow {
            background: linear-gradient(135deg, #ffffff 0%, #a5b4fc 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
            font-size: 26px;
            margin: 0;
        }

        /* ── Alert Banners ── */
        .alert-success {
            padding: 12px 18px;
            background: rgba(16,185,129,0.1);
            color: #34d399;
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid rgba(16,185,129,0.25);
            display: flex; align-items: center; gap: 10px;
            font-size: 14px; font-weight: 500;
        }
        .alert-error {
            padding: 12px 18px;
            background: rgba(239,68,68,0.1);
            color: #fca5a5;
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid rgba(239,68,68,0.25);
            display: flex; align-items: center; gap: 10px;
            font-size: 14px; font-weight: 500;
        }

        /* ── Glass Card (table container) ── */
        .glass-card {
            background: rgba(15, 23, 42, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            margin-bottom: 24px;
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
            min-width: 0;
        }
        .section-title {
            font-size: 17px;
            font-weight: 700;
            color: #fff;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* ── Premium Custom Table ── */
        .table-responsive-wrapper {
            overflow-x: auto;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(15, 23, 42, 0.4);
            -webkit-overflow-scrolling: touch;
        }
        .custom-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            min-width: 780px;
        }
        .custom-table thead th {
            background: rgba(30, 41, 59, 0.75) !important;
            color: #94a3b8;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 14px 16px !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
            white-space: nowrap;
        }
        .custom-table tbody tr {
            transition: all 0.2s ease-in-out;
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
        }
        .custom-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.08) !important;
        }
        .custom-table tbody td {
            padding: 14px 16px !important;
            color: #e2e8f0;
            font-size: 13px;
            vertical-align: middle;
        }
        .pkg-name { font-weight: 700; color: #ffffff; font-size: 14px; }

        /* Badges */
        .badge-cell {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge-price { background: rgba(16, 185, 129, 0.14); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.25); }
        .badge-sms { background: rgba(59, 130, 246, 0.14); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.25); }
        .badge-duration { background: rgba(99, 102, 241, 0.14); color: #a5b4fc; border: 1px solid rgba(99, 102, 241, 0.25); }
        .badge-discount { background: rgba(245, 158, 11, 0.14); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.25); }
        .badge-limit { background: rgba(255, 255, 255, 0.06); color: #cbd5e1; border: 1px solid rgba(255, 255, 255, 0.08); font-weight: 700; min-width: 28px; justify-content: center; }

        /* ── Buttons ── */
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 18px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6) !important;
            border: none;
            border-radius: 10px;
            color: white !important;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
            box-shadow: 0 4px 15px rgba(99,102,241,0.3);
        }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(99,102,241,0.4); color: white !important; }
        .btn-icon {
            width: 32px; height: 32px;
            border-radius: 8px;
            display: inline-flex; align-items: center; justify-content: center;
            border: none; cursor: pointer;
            transition: all 0.2s; text-decoration: none;
            font-size: 13px;
        }
        .btn-edit {
            background: rgba(99,102,241,0.12) !important;
            color: #a5b4fc !important;
            border: 1px solid rgba(99,102,241,0.25) !important;
        }
        .btn-edit:hover { background: #6366f1 !important; color: #fff !important; transform: scale(1.05); }
        .btn-delete {
            background: rgba(239,68,68,0.12) !important;
            color: #fca5a5 !important;
            border: 1px solid rgba(239,68,68,0.25) !important;
        }
        .btn-delete:hover { background: #ef4444 !important; color: #fff !important; transform: scale(1.05); }
        .btn-save {
            display: block;
            width: 100%;
            padding: 11px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6) !important;
            border: none !important;
            border-radius: 10px !important;
            color: white !important;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 14px rgba(99,102,241,0.35);
            text-align: center;
        }
        .btn-save:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(99,102,241,0.45); }
        .btn-cancel {
            padding: 11px 20px;
            background: transparent !important;
            border: 1px solid rgba(255,255,255,0.1) !important;
            border-radius: 10px !important;
            color: #94a3b8 !important;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-cancel:hover { background: rgba(255,255,255,0.06) !important; color: #fff !important; }

        /* ── Features Section ── */
        .features-grid {
            display: grid;
            grid-template-columns: 1fr 1.6fr;
            gap: 20px;
            align-items: start;
        }
        .feature-panel {
            background: rgba(255,255,255,0.02);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 16px;
            padding: 20px;
            min-width: 0;
        }
        .feature-panel h4 {
            font-size: 14px; font-weight: 700; color: #fff;
            margin: 0 0 16px 0;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            display: flex; align-items: center; gap: 8px;
        }
        .feature-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 14px;
            background: rgba(255,255,255,0.02);
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.04);
            margin-bottom: 8px;
            transition: all 0.2s;
            min-width: 0;
        }
        .feature-item:hover { background: rgba(99,102,241,0.06); border-color: rgba(99,102,241,0.2); }
        .feature-item span { font-size: 13px; font-weight: 500; color: #e2e8f0; min-width: 0; overflow: hidden; text-overflow: ellipsis; }

        /* ── Form Inputs ── */
        .form-group { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
        .form-label {
            font-size: 11px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-input {
            background: rgba(15, 23, 42, 0.7) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            border-radius: 10px !important;
            color: #fff !important;
            padding: 9px 13px !important;
            font-size: 13px !important;
            height: 40px;
            transition: all 0.2s !important;
            outline: none !important;
            width: 100%;
            box-sizing: border-box;
        }
        .form-input:focus {
            border-color: rgba(99,102,241,0.7) !important;
            background: rgba(99,102,241,0.08) !important;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.18) !important;
        }
        textarea.form-input { height: auto; resize: vertical; }
        select.form-input option { background: #0f172a; color: #fff; }
        .duration-inline { display: grid; grid-template-columns: 1.2fr 1fr; gap: 8px; }

        /* ── Modal Overlay & Card ── */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background: rgba(5, 12, 30, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            align-items: center;
            justify-content: center;
            padding: 20px;
            box-sizing: border-box;
        }
        .modal-content {
            background: linear-gradient(145deg, #1e293b 0%, #0f172a 100%);
            border: 1px solid rgba(99, 102, 241, 0.4);
            max-width: 1100px;
            width: 98%;
            max-height: 92vh;
            overflow-y: auto;
            padding: 30px;
            border-radius: 24px;
            position: relative;
            box-shadow: 0 25px 60px -10px rgba(0, 0, 0, 0.8), 0 0 50px rgba(99, 102, 241, 0.25);
            box-sizing: border-box;
        }
        .modal-title {
            font-size: 20px; font-weight: 800; color: #ffffff;
            margin: 0 0 22px 0;
            display: flex; align-items: center; gap: 12px;
            padding-bottom: 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            letter-spacing: -0.3px;
        }
        .modal-title i {
            background: rgba(99, 102, 241, 0.2);
            border: 1px solid rgba(99, 102, 241, 0.5);
            color: #818cf8;
            width: 36px; height: 36px;
            border-radius: 10px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 17px;
        }
        .close-btn {
            position: absolute; top: 22px; right: 22px;
            background: rgba(255,255,255,0.06) !important;
            border: 1px solid rgba(255,255,255,0.12) !important;
            color: #cbd5e1 !important;
            cursor: pointer;
            width: 36px; height: 36px;
            border-radius: 12px;
            font-size: 20px;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.25s ease;
            padding: 0;
        }
        .close-btn:hover { background: rgba(239,68,68,0.2) !important; color: #f87171 !important; border-color: rgba(239,68,68,0.4) !important; transform: rotate(90deg); }

        /* ── Modal Grid Layout ── */
        .modal-grid-cols {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
            gap: 26px;
            align-items: start;
        }
        .form-row { display: grid; gap: 12px; margin-bottom: 14px; }
        .form-row-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .form-row-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }

        .modal-features-wrap {
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 18px;
            padding: 20px;
            min-width: 0;
            box-shadow: inset 0 2px 8px rgba(0,0,0,0.3);
        }
        .modal-features-list {
            display: flex; flex-direction: column; gap: 8px;
            max-height: 380px; overflow-y: auto;
            padding-right: 4px;
        }
        .modal-feature-row {
            display: flex; justify-content: space-between; align-items: center;
            padding: 8px 12px;
            background: rgba(255,255,255,0.02);
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.05);
            min-width: 0;
            transition: all 0.2s ease;
        }
        .modal-feature-row:hover { background: rgba(99, 102, 241, 0.08); border-color: rgba(99, 102, 241, 0.25); }
        .modal-feature-row span { font-size: 12px; color: #f1f5f9; font-weight: 500; min-width: 0; flex: 1; margin-right: 8px; }

        /* Feature Radio Pills */
        .radio-group-pills {
            display: flex;
            gap: 3px;
            background: rgba(15, 23, 42, 0.9);
            padding: 3px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            flex-shrink: 0;
        }
        .radio-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            user-select: none;
            color: #64748b;
        }
        .radio-pill input[type="radio"] { display: none; }
        .radio-pill.tick:has(input:checked) { background: #10b981; color: #ffffff; box-shadow: 0 2px 8px rgba(16,185,129,0.35); }
        .radio-pill.cross:has(input:checked) { background: #ef4444; color: #ffffff; box-shadow: 0 2px 8px rgba(239,68,68,0.35); }
        .radio-pill.hide:has(input:checked) { background: #475569; color: #ffffff; }

        .modal-actions {
            display: flex; gap: 12px; margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid rgba(255,255,255,0.08);
        }

        /* ══════════════════════════════
           RESPONSIVE
        ══════════════════════════════ */
        @media (max-width: 980px) {
            .modal-grid-cols { grid-template-columns: 1fr !important; }
            .form-row-3 { grid-template-columns: 1fr 1fr !important; }
            .form-row-4 { grid-template-columns: 1fr 1fr !important; }
            .features-grid { grid-template-columns: 1fr !important; }
        }
        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: stretch; }
            .page-title-glow { font-size: 22px !important; }
            .glass-card { padding: 16px !important; border-radius: 16px !important; }
            .features-grid { grid-template-columns: 1fr !important; gap: 14px !important; }
            .feature-panel { padding: 14px !important; }
            .modal-content { padding: 20px; border-radius: 18px; }
            .form-row-3, .form-row-4 { grid-template-columns: 1fr 1fr !important; }
        }
        @media (max-width: 480px) {
            .glass-card { padding: 12px !important; }
            .form-row-3, .form-row-4 { grid-template-columns: 1fr !important; }
            .duration-inline { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>

<body>
    <?php
    $admin_sidebar_file = APPPATH . 'Views/admin/includes/sidebar.php';
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = $project_root . 'backup/admin/includes/sidebar.php';
    }
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = __DIR__ . '/includes/sidebar.php';
    }
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    }
    ?>

    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h2 class="page-title-glow"><i class="fas fa-box-open" style="color:#6366f1;-webkit-text-fill-color:#6366f1;margin-right:10px;"></i>Package Management</h2>
                <p style="color:#64748b;font-size:14px;margin:4px 0 0 0;">Define subscription plans available for tenant companies.</p>
            </div>
            <a href="javascript:void(0)" onclick="openAddModal()" class="btn-primary">
                <i class="fas fa-plus"></i> Create Package
            </a>
        </div>

        <!-- Alerts -->
        <?php if ($success): ?>
            <div class="alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-error"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Package Table -->
        <div class="glass-card">
            <div class="section-header">
                <h3 class="section-title">
                    <i class="fas fa-layer-group" style="color:#6366f1;"></i>
                    Available Packages
                    <span style="background:rgba(99,102,241,0.15);color:#a5b4fc;font-size:11px;padding:2px 10px;border-radius:20px;font-weight:700;"><?= count($packages) ?></span>
                </h3>
            </div>
            <div class="table-responsive-wrapper">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-box" style="margin-right:5px;opacity:0.6;"></i>Package Name</th>
                            <th><i class="fas fa-tag" style="margin-right:5px;opacity:0.6;"></i>Price</th>
                            <th><i class="fas fa-clock" style="margin-right:5px;opacity:0.6;"></i>Duration</th>
                            <th><i class="fas fa-network-wired" style="margin-right:5px;opacity:0.6;"></i>PPPoE</th>
                            <th><i class="fas fa-wifi" style="margin-right:5px;opacity:0.6;"></i>Hotspot</th>
                            <th><i class="fas fa-users-cog" style="margin-right:5px;opacity:0.6;"></i>Resellers</th>
                            <th><i class="fas fa-comment-alt" style="margin-right:5px;opacity:0.6;"></i>SMS Credit</th>
                            <th><i class="fas fa-receipt" style="margin-right:5px;opacity:0.6;"></i>Setup Fee</th>
                            <th><i class="fas fa-percent" style="margin-right:5px;opacity:0.6;"></i>Discount</th>
                            <th style="text-align:center;width:90px;"><i class="fas fa-tools" style="margin-right:5px;opacity:0.6;"></i>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($packages) > 0): ?>
                            <?php foreach ($packages as $pkg): ?>
                                <tr>
                                    <td><span class="pkg-name"><?= htmlspecialchars($pkg['name']) ?></span></td>
                                    <td><span class="badge-cell badge-price">৳<?= number_format($pkg['price']) ?></span></td>
                                    <td><span class="badge-cell badge-duration"><?= formatDuration($pkg['duration_value'], $pkg['duration_unit'], $pkg['duration_days']) ?></span></td>
                                    <td><span class="badge-cell badge-limit"><?= $pkg['max_pppoe_users'] == 0 ? '∞' : $pkg['max_pppoe_users'] ?></span></td>
                                    <td><span class="badge-cell badge-limit"><?= $pkg['max_hotspot_users'] == 0 ? '∞' : $pkg['max_hotspot_users'] ?></span></td>
                                    <td><span class="badge-cell badge-limit"><?= $pkg['max_resellers'] ?? 0 ?></span></td>
                                    <td><span class="badge-cell badge-sms"><i class="fas fa-comment-alt" style="font-size:10px;"></i><?= number_format($pkg['sms_credit'] ?? 0) ?> SMS</span></td>
                                    <td>৳<?= number_format($pkg['setup_fee'] ?? 0) ?></td>
                                    <td><?= ($pkg['discount'] ?? 0) > 0 ? '<span class="badge-cell badge-discount">৳'.number_format($pkg['discount']).'</span>' : '<span style="color:#475569;">—</span>' ?></td>
                                    <td style="text-align:center;">
                                        <div style="display:flex;gap:6px;justify-content:center;">
                                            <a href="javascript:void(0)" onclick="openEditModal(<?= htmlspecialchars(json_encode($pkg), ENT_QUOTES, 'UTF-8') ?>)" class="btn-icon btn-edit" title="Edit Package"><i class="fas fa-edit"></i></a>
                                            <a href="javascript:void(0)" onclick="confirmDelete(<?= $pkg['id'] ?>, '<?= htmlspecialchars($pkg['name']) ?>')" class="btn-icon btn-delete" title="Delete Package"><i class="fas fa-trash"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" style="text-align:center;padding:40px 0 !important;color:#475569;">
                                    <i class="fas fa-box-open" style="font-size:32px;opacity:0.25;display:block;margin-bottom:10px;"></i>
                                    No packages yet. <a href="javascript:void(0)" onclick="openAddModal()" style="color:#6366f1;font-weight:600;">Create first package</a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Global Features Section -->
        <div class="glass-card" style="margin-bottom:40px;">
            <div class="section-header">
                <h3 class="section-title"><i class="fas fa-tags" style="color:#10b981;"></i>Global Package Features</h3>
            </div>
            <div class="features-grid">
                <!-- Add/Edit Feature -->
                <div class="feature-panel" id="featureActionPanel">
                    <h4 id="featurePanelTitle"><i class="fas fa-plus-circle" style="color:#6366f1;"></i>Add New Feature</h4>
                    <form action="packages" method="POST" id="featureForm">
                        <input type="hidden" name="edit_feature_id" id="editFeatureId" value="">
                        <div class="form-group" style="margin-bottom:14px;">
                            <label class="form-label" id="featureLabel">Feature Name</label>
                            <input type="text" name="feature_name" id="featureNameInput" class="form-input" placeholder="e.g. 24/7 Software Support" required>
                        </div>
                        <div style="display:flex;gap:10px;">
                            <button type="submit" name="add_feature" id="featureSubmitBtn" class="btn-save">
                                <i class="fas fa-plus" style="margin-right:6px;" id="featureBtnIcon"></i><span id="featureBtnText">Add Feature</span>
                            </button>
                            <button type="button" id="cancelFeatureEditBtn" onclick="cancelFeatureEdit()" class="btn-save" style="display:none;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);color:#fff;">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Features List -->
                <div class="feature-panel">
                    <h4>
                        <i class="fas fa-list" style="color:#10b981;"></i>Existing Features
                        <span style="background:rgba(16,185,129,0.14);color:#10b981;font-size:11px;padding:2px 8px;border-radius:20px;font-weight:700;"><?= count($global_features) ?></span>
                    </h4>
                    <?php if (count($global_features) > 0): ?>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <?php foreach ($global_features as $feat): ?>
                                <div class="feature-item">
                                    <div style="display:flex;align-items:center;gap:8px;min-width:0;flex:1;">
                                        <div style="width:7px;height:7px;border-radius:50%;background:#6366f1;flex-shrink:0;"></div>
                                        <span><?= htmlspecialchars($feat['name']) ?></span>
                                    </div>
                                    <div style="display:flex;gap:4px;">
                                        <a href="javascript:void(0)" onclick="openEditFeature(<?= $feat['id'] ?>, '<?= htmlspecialchars(addslashes($feat['name'])) ?>')" class="btn-icon btn-edit" style="width:28px;height:28px;border-radius:7px;flex-shrink:0;display:flex;align-items:center;justify-content:center;color:#f59e0b;" title="Edit">
                                            <i class="fas fa-pencil-alt" style="font-size:11px;"></i>
                                        </a>
                                        <a href="javascript:void(0)" onclick="confirmDeleteFeature(<?= $feat['id'] ?>, '<?= htmlspecialchars(addslashes($feat['name'])) ?>')" class="btn-icon btn-delete" style="width:28px;height:28px;border-radius:7px;flex-shrink:0;display:flex;align-items:center;justify-content:center;" title="Delete">
                                            <i class="fas fa-trash" style="font-size:11px;"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align:center;padding:20px 0;color:#475569;">
                            <i class="fas fa-tags" style="font-size:26px;opacity:0.25;display:block;margin-bottom:8px;"></i>
                            No features yet.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- ════ Modal: Create / Edit Package ════ -->
    <div id="packageModal" class="modal">
        <div class="modal-content">
            <button onclick="closePackageModal()" class="close-btn" title="Close">&times;</button>
            <h3 class="modal-title" id="modalTitle"><i class="fas fa-box"></i>Create New Package</h3>

            <form action="packages" method="POST" id="packageForm">
                <input type="hidden" name="id" id="form_pkg_id" value="">
                <div class="modal-grid-cols">
                    <!-- Left: Form Fields -->
                    <div>
                        <div class="form-row form-row-3">
                            <div class="form-group">
                                <label class="form-label">Package Name</label>
                                <input type="text" name="name" id="form_pkg_name" class="form-input" placeholder="e.g. Standard Plan" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Price (BDT)</label>
                                <input type="number" name="price" id="form_pkg_price" class="form-input" placeholder="0" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Setup Fee (BDT)</label>
                                <input type="number" name="setup_fee" id="form_pkg_setup_fee" class="form-input" placeholder="0">
                            </div>
                        </div>

                        <div class="form-row form-row-4">
                            <div class="form-group">
                                <label class="form-label">Discount (BDT)</label>
                                <input type="number" name="discount" id="form_pkg_discount" class="form-input" placeholder="0">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Yearly Price</label>
                                <input type="number" name="yearly_price" id="form_pkg_yearly_price" class="form-input" placeholder="0">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Duration</label>
                                <div class="duration-inline">
                                    <input type="number" name="duration_val" id="form_pkg_duration_val" class="form-input" value="30" required>
                                    <select name="duration_unit" id="form_pkg_duration_unit" class="form-input" style="padding:0 6px !important;">
                                        <option value="day">Day</option>
                                        <option value="month">Month</option>
                                        <option value="year">Year</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Total Users</label>
                                <input type="number" name="max_users" id="form_pkg_max_users" class="form-input" value="100" required>
                            </div>
                        </div>

                        <div class="form-row form-row-4">
                            <div class="form-group">
                                <label class="form-label">Max PPPoE</label>
                                <input type="number" name="max_pppoe_users" id="form_pkg_max_pppoe_users" class="form-input" value="0">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Max Hotspot</label>
                                <input type="number" name="max_hotspot_users" id="form_pkg_max_hotspot_users" class="form-input" value="0">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Max Resellers</label>
                                <input type="number" name="max_resellers" id="form_pkg_max_resellers" class="form-input" value="0">
                            </div>
                            <div class="form-group">
                                <label class="form-label" title="Limit for connected Routers and Branches">Max Routers / Branches</label>
                                <input type="number" name="max_routers" id="form_pkg_max_routers" class="form-input" value="0">
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 12px;">
                            <label class="form-label">Description (Optional)</label>
                            <textarea name="description" id="form_pkg_description" class="form-input" rows="2" placeholder="Brief package description..."></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label" style="color: #60a5fa;"><i class="fas fa-comment-alt" style="margin-right: 4px;"></i> Included SMS Credit (Auto Added on Purchase)</label>
                            <input type="number" name="sms_credit" id="form_pkg_sms_credit" class="form-input" value="0" min="0" placeholder="e.g. 500" style="border-color: rgba(96,165,250,0.35) !important; background: rgba(59,130,246,0.06) !important;">
                        </div>
                    </div>

                    <!-- Right: Features -->
                    <div class="modal-features-wrap">
                        <h4 style="font-size:13px;font-weight:700;color:#fff;margin:0 0 12px 0;display:flex;align-items:center;gap:7px;padding-bottom:10px;border-bottom:1px solid rgba(255,255,255,0.08);">
                            <i class="fas fa-sliders-h" style="color:#6366f1;"></i>Package Features
                        </h4>
                        <?php if (count($global_features) > 0): ?>
                            <div class="modal-features-list">
                                <?php foreach ($global_features as $feat): ?>
                                    <div class="modal-feature-row">
                                        <span><?= htmlspecialchars($feat['name']) ?></span>
                                        <div class="radio-group-pills">
                                            <label class="radio-pill tick" title="Include Feature"><input type="radio" name="features[<?= $feat['id'] ?>]" value="tick" class="feature-radio-tick-<?= $feat['id'] ?>"> ✓</label>
                                            <label class="radio-pill cross" title="Exclude Feature"><input type="radio" name="features[<?= $feat['id'] ?>]" value="cross" class="feature-radio-cross-<?= $feat['id'] ?>"> ✕</label>
                                            <label class="radio-pill hide" title="Hide Feature"><input type="radio" name="features[<?= $feat['id'] ?>]" value="hide" class="feature-radio-hide-<?= $feat['id'] ?>" checked> –</label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="font-size:13px;color:#475569;margin:0;text-align:center;padding:16px 0;">
                                <i class="fas fa-info-circle" style="display:block;font-size:22px;opacity:0.3;margin-bottom:6px;"></i>
                                Add global features first.
                            </p>
                        <?php endif; ?>
                        <div class="modal-actions">
                            <button type="submit" class="btn-save"><i class="fas fa-save" style="margin-right:6px;"></i>Save Package</button>
                            <button type="button" onclick="closePackageModal()" class="btn-cancel">Cancel</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        const globalFeatures = <?= json_encode($global_features) ?>;
        const packageFeaturesMap = <?= json_encode($pkg_features_json) ?>;

        function openAddModal() {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus-circle"></i>Create New Package';
            ['form_pkg_id','form_pkg_name','form_pkg_price','form_pkg_description'].forEach(id => document.getElementById(id).value = '');
            document.getElementById('form_pkg_setup_fee').value = '0';
            document.getElementById('form_pkg_discount').value = '0';
            document.getElementById('form_pkg_yearly_price').value = '0';
            document.getElementById('form_pkg_duration_val').value = '30';
            document.getElementById('form_pkg_duration_unit').value = 'day';
            document.getElementById('form_pkg_max_users').value = '100';
            document.getElementById('form_pkg_max_pppoe_users').value = '0';
            document.getElementById('form_pkg_max_hotspot_users').value = '0';
            document.getElementById('form_pkg_max_resellers').value = '0';
            document.getElementById('form_pkg_max_routers').value = '0';
            document.getElementById('form_pkg_sms_credit').value = '0';
            globalFeatures.forEach(f => { const r = document.querySelector(`.feature-radio-hide-${f.id}`); if(r) r.checked = true; });
            document.getElementById('packageModal').style.display = 'flex';
        }

        function openEditModal(pkg) {
            try {
                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i>Edit Package';
                document.getElementById('form_pkg_id').value = pkg.id || '';
                document.getElementById('form_pkg_name').value = pkg.name || '';
                document.getElementById('form_pkg_price').value = pkg.price ? Math.round(pkg.price) : 0;
                document.getElementById('form_pkg_setup_fee').value = pkg.setup_fee ? Math.round(pkg.setup_fee) : 0;
                document.getElementById('form_pkg_discount').value = pkg.discount ? Math.round(pkg.discount) : 0;
                document.getElementById('form_pkg_yearly_price').value = pkg.yearly_price ? Math.round(pkg.yearly_price) : 0;
                document.getElementById('form_pkg_duration_val').value = pkg.duration_value || pkg.duration_days || 30;
                document.getElementById('form_pkg_duration_unit').value = pkg.duration_unit || 'day';
                document.getElementById('form_pkg_max_users').value = pkg.max_users || 0;
                document.getElementById('form_pkg_max_pppoe_users').value = pkg.max_pppoe_users || 0;
                document.getElementById('form_pkg_max_hotspot_users').value = pkg.max_hotspot_users || 0;
                document.getElementById('form_pkg_max_resellers').value = pkg.max_resellers || 0;
                document.getElementById('form_pkg_max_routers').value = pkg.max_routers || 0;
                document.getElementById('form_pkg_description').value = pkg.description || '';
                document.getElementById('form_pkg_sms_credit').value = pkg.sms_credit || 0;
                globalFeatures.forEach(f => { const r = document.querySelector(`.feature-radio-hide-${f.id}`); if(r) r.checked = true; });
                const maps = (packageFeaturesMap && packageFeaturesMap[pkg.id]) ? packageFeaturesMap[pkg.id] : {};
                globalFeatures.forEach(f => { const s = maps[f.id] || 'hide'; const r = document.querySelector(`.feature-radio-${s}-${f.id}`); if(r) r.checked = true; });
                document.getElementById('packageModal').style.display = 'flex';
            } catch(e) { alert("Error: " + e.message); }
        }

        function closePackageModal() { document.getElementById('packageModal').style.display = 'none'; }

        function confirmDelete(id, name) {
            if (confirm(`Delete package "${name}"?`)) window.location.href = `packages?action=delete&id=${id}`;
        }
        function confirmDeleteFeature(id, name) {
            if (confirm(`Delete feature "${name}"?`)) window.location.href = `packages?action=delete_feature&feature_id=${id}`;
        }

        function openEditFeature(id, name) {
            document.getElementById('featurePanelTitle').innerHTML = `<i class="fas fa-edit" style="color:#f59e0b;"></i>Edit Feature`;
            document.getElementById('editFeatureId').value = id;
            document.getElementById('featureNameInput').value = name;
            document.getElementById('featureSubmitBtn').name = 'edit_feature';
            document.getElementById('featureBtnText').textContent = 'Update Feature';
            document.getElementById('featureBtnIcon').className = 'fas fa-save';
            document.getElementById('cancelFeatureEditBtn').style.display = 'inline-block';
            
            // Scroll to form smoothly
            document.getElementById('featureActionPanel').scrollIntoView({ behavior: 'smooth' });
        }

        function cancelFeatureEdit() {
            document.getElementById('featurePanelTitle').innerHTML = `<i class="fas fa-plus-circle" style="color:#6366f1;"></i>Add New Feature`;
            document.getElementById('editFeatureId').value = '';
            document.getElementById('featureNameInput').value = '';
            document.getElementById('featureSubmitBtn').name = 'add_feature';
            document.getElementById('featureBtnText').textContent = 'Add Feature';
            document.getElementById('featureBtnIcon').className = 'fas fa-plus';
            document.getElementById('cancelFeatureEditBtn').style.display = 'none';
        }

        window.onclick = e => { if(e.target == document.getElementById('packageModal')) closePackageModal(); };

        document.addEventListener("DOMContentLoaded", () => {
            <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?> openAddModal();
            <?php elseif ($edit_data): ?> openEditModal(<?= json_encode($edit_data) ?>);
            <?php endif; ?>
        });

        // Instant Navigation Switch for Packages Page Links
        document.addEventListener('click', function(e) {
            const link = e.target.closest('a[href]');
            if (link) {
                const url = link.getAttribute('href');
                if (url && !url.startsWith('javascript:') && !url.startsWith('#') && !link.hasAttribute('onclick')) {
                    if (!e.ctrlKey && !e.metaKey && !e.shiftKey) {
                        e.preventDefault();
                        window.location.replace(link.href);
                    }
                }
            }
        });
    </script>
</body>
</html>