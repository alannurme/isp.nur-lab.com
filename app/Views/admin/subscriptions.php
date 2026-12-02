<?php
// admin/subscriptions.php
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

if (file_exists($project_root . 'includes/subscription_helper.php')) {
    require_once $project_root . 'includes/subscription_helper.php';
} elseif (file_exists($project_root . 'backup/includes/subscription_helper.php')) {
    require_once $project_root . 'backup/includes/subscription_helper.php';
} elseif (file_exists(__DIR__ . '/../../includes/subscription_helper.php')) {
    require_once __DIR__ . '/../../includes/subscription_helper.php';
}

$db = Database::getInstance();

$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Handle Approval/Rejection/Edit/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_id'])) {
        $id = $_POST['approve_id'];
        $include_sms = !empty($_POST['include_sms']);
        $res = SubscriptionHelper::activateSubscription($id, $include_sms);

        if ($res['success']) {
            $success = $res['message'];
        } else {
            $error = $res['message'];
        }
    } elseif (isset($_POST['reject_id'])) {
        $id = $_POST['reject_id'];
        $db->exec("UPDATE subscriptions SET status = 'cancelled' WHERE id = ?", [$id]);
        $success = "Subscription request rejected.";
    } elseif (isset($_POST['delete_id'])) {
        $id = $_POST['delete_id'];
        try {
            $db->exec("DELETE FROM subscriptions WHERE id = ?", [$id]);
            $success = "Subscription deleted successfully!";
        } catch (Exception $e) {
            $error = "Error deleting subscription: " . $e->getMessage();
        }
    } elseif (isset($_POST['update_sub'])) {
        $id = (int)$_POST['subscription_id'];
        $company_id = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : 0;
        $package_id = !empty($_POST['package_id']) ? (int)$_POST['package_id'] : null;
        $start_date = $_POST['start_date'] ?? date('Y-m-d');
        $end_date = $_POST['end_date'] ?? date('Y-m-d', strtotime('+1 month'));
        $max_users = (int)($_POST['max_users'] ?? 0);
        $max_pppoe = (int)($_POST['max_pppoe_users'] ?? 0);
        $max_hotspot = (int)($_POST['max_hotspot_users'] ?? 0);
        $max_resellers = (int)($_POST['max_resellers'] ?? 0);
        $max_routers = (int)($_POST['max_routers'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        $plan_name = trim($_POST['plan_name'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $setup_fee = floatval($_POST['setup_fee'] ?? 0);
        $discount = floatval($_POST['discount'] ?? 0);

        if ($company_id <= 0) {
            $error = "Please select a valid company.";
            $action = 'edit';
        } elseif (empty($plan_name)) {
            $error = "Please enter a plan name.";
            $action = 'edit';
        } else {
            if ($status === 'active') {
                $db->exec("UPDATE subscriptions SET status = 'expired' WHERE company_id = ? AND status = 'active' AND id != ?", [$company_id, $id]);
            }
            $sql = "UPDATE subscriptions SET company_id = ?, package_id = ?, plan_name = ?, price = ?, start_date = ?, end_date = ?, max_users = ?, max_pppoe_users = ?, max_hotspot_users = ?, max_resellers = ?, max_routers = ?, status = ?, setup_fee = ?, discount = ? WHERE id = ?";
            try {
                $db->exec($sql, [$company_id, $package_id, $plan_name, $price, $start_date, $end_date, $max_users, $max_pppoe, $max_hotspot, $max_resellers, $max_routers, $status, $setup_fee, $discount, $id]);
                $success = "Subscription updated successfully!";
                $action = 'list';
            } catch (Throwable $e) {
                $error = "Error updating subscription: " . $e->getMessage();
                $action = 'edit';
            }
        }
    } elseif (isset($_POST['assign_sub'])) {
        $company_id = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : 0;
        $package_id = !empty($_POST['package_id']) ? (int)$_POST['package_id'] : null;
        $start_date = $_POST['start_date'] ?? date('Y-m-d');
        $end_date = $_POST['end_date'] ?? date('Y-m-d', strtotime('+1 month'));
        $max_users = (int)($_POST['max_users'] ?? 0);
        $max_pppoe = (int)($_POST['max_pppoe_users'] ?? 0);
        $max_hotspot = (int)($_POST['max_hotspot_users'] ?? 0);
        $max_resellers = (int)($_POST['max_resellers'] ?? 0);
        $max_routers = (int)($_POST['max_routers'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        $plan_name = trim($_POST['plan_name'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $setup_fee = floatval($_POST['setup_fee'] ?? 0);
        $discount = floatval($_POST['discount'] ?? 0);

        if ($company_id <= 0) {
            $error = "Please select a company.";
            $action = 'assign';
        } elseif (empty($plan_name)) {
            $error = "Please enter a plan display name.";
            $action = 'assign';
        } else {
            try {
                if ($status === 'active') {
                    // Expire any existing active subscriptions for this company so only 1 remains ACTIVE
                    $db->exec("UPDATE subscriptions SET status = 'expired' WHERE company_id = ? AND status = 'active'", [$company_id]);
                }

                $db->exec("INSERT INTO subscriptions (company_id, package_id, plan_name, price, start_date, end_date, max_users, max_pppoe_users, max_hotspot_users, max_resellers, max_routers, status, setup_fee, discount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [$company_id, $package_id, $plan_name, $price, $start_date, $end_date, $max_users, $max_pppoe, $max_hotspot, $max_resellers, $max_routers, $status, $setup_fee, $discount]);
                if ($status === 'active' && $package_id && class_exists('SubscriptionHelper')) {
                    $include_sms = !empty($_POST['include_sms']);
                    SubscriptionHelper::grantPackageFeatures($company_id, $package_id, $include_sms, 'manual_admin');
                }
                $success = "Subscription manually assigned successfully!";
                $action = 'list';
            } catch (Throwable $e) {
                $error = "Error assigning subscription: " . $e->getMessage();
                $action = 'assign';
            }
        }
    } elseif (isset($_POST['quick_extend_id'])) {
        $id = (int)$_POST['quick_extend_id'];
        $duration = $_POST['duration'] ?? '1_month';
        $sub = $db->fetchOne("SELECT * FROM subscriptions WHERE id = ?", [$id]);
        if ($sub) {
            $current_end = strtotime($sub['end_date']);
            $base_time = ($current_end > time()) ? $current_end : time();
            $new_end_str = ($duration === '1_year') ? '+1 year' : '+1 month';
            $new_end = date('Y-m-d', strtotime($new_end_str, $base_time));
            try {
                $db->exec("UPDATE subscriptions SET end_date = ?, status = 'active' WHERE id = ?", [$new_end, $id]);
                $success = "Subscription extended until " . $new_end . " successfully!";
            } catch (Throwable $e) {
                $error = "Error extending subscription: " . $e->getMessage();
            }
        } else {
            $error = "Subscription record not found.";
        }
    }
}

// KPI Calculations
$total_active_res = $db->fetchOne("SELECT COUNT(*) as count, SUM(price) as mrr FROM subscriptions WHERE status = 'active'");
$total_active_count = (int)($total_active_res['count'] ?? 0);
$mrr_amount = (float)($total_active_res['mrr'] ?? 0);

$pending_res = $db->fetchOne("SELECT COUNT(*) as count FROM subscriptions WHERE status = 'pending'");
$pending_count = (int)($pending_res['count'] ?? 0);

$expiring_soon_res = $db->fetchOne("SELECT COUNT(*) as count FROM subscriptions WHERE status = 'active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
$expiring_soon_count = (int)($expiring_soon_res['count'] ?? 0);

// Fetch Pending
$pending_subscriptions = $db->fetchAll("
    SELECT s.*, c.company_name 
    FROM subscriptions s
    JOIN companies c ON s.company_id = c.id
    WHERE s.status = 'pending'
    ORDER BY s.id DESC
");

// Fetch All History Grouped by Company
$raw_subscriptions = $db->fetchAll("
    SELECT s.*, c.company_name 
    FROM subscriptions s
    JOIN companies c ON s.company_id = c.id
    WHERE s.status != 'pending'
    ORDER BY c.company_name ASC, s.status = 'active' DESC, s.end_date DESC
");

$grouped_subscriptions = [];
foreach ($raw_subscriptions as $sub) {
    $c_id = $sub['company_id'];
    if (!isset($grouped_subscriptions[$c_id])) {
        $grouped_subscriptions[$c_id] = [
            'company_name' => $sub['company_name'],
            'latest' => $sub,
            'history' => []
        ];
    } else {
        $grouped_subscriptions[$c_id]['history'][] = $sub;
    }
}

// Fetch for dropdowns
$packages_list = $db->fetchAll("SELECT * FROM packages ORDER BY price ASC");
$companies_list = $db->fetchAll("SELECT * FROM companies ORDER BY company_name ASC");

// Fetch data for Edit Action
$edit_subscription = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $edit_subscription = $db->fetchOne("SELECT * FROM subscriptions WHERE id = ?", [$_GET['id']]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Management | NUR LAB ISP</title>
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

        /* ── Adjust Top Spacing ── */
        .main-content {
            padding-top: 20px !important;
        }

        /* ── Page Header ── */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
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

        /* ── Banners ── */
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

        /* ── Approval Requests Banner ── */
        .approval-card {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.08) 0%, rgba(245, 158, 11, 0.02) 100%);
            border: 1px solid rgba(245, 158, 11, 0.25);
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 25px;
        }

        /* ── Glass Containers ── */
        .glass-card {
            background: rgba(15,23,42,0.5);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.2);
            margin-bottom: 24px;
        }
        .table-scroll {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            max-width: 100%;
        }

        /* ── Premium Tables ── */
        table {
            border-collapse: separate;
            border-spacing: 0 7px;
            width: 100%;
            min-width: 700px;
        }
        thead th {
            background: transparent !important;
            border-bottom: 1px solid rgba(255,255,255,0.06) !important;
            padding: 10px 16px !important;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        tbody tr {
            background: rgba(255,255,255,0.02);
            transition: all 0.2s ease;
        }
        tbody tr:hover { background: rgba(99,102,241,0.06); }
        td {
            padding: 13px 16px !important;
            border: none !important;
            font-size: 13px;
            color: #cbd5e1;
            vertical-align: middle;
        }
        td:first-child { border-top-left-radius: 10px; border-bottom-left-radius: 10px; }
        td:last-child { border-top-right-radius: 10px; border-bottom-right-radius: 10px; }

        /* ── Badges ── */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-active { background: rgba(16, 185, 129, 0.12); color: #10b981; }
        .status-expired { background: rgba(239, 68, 68, 0.12); color: #fca5a5; }
        .status-pending { background: rgba(245, 158, 11, 0.12); color: #f59e0b; }
        .status-cancelled { background: rgba(100, 116, 139, 0.12); color: #94a3b8; }

        /* ── Action Buttons ── */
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
        
        .btn-action-sm {
            padding: 6px 12px;
            border-radius: 8px;
            border: none;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }
        .btn-approve { background: #10b981; color: white; }
        .btn-approve:hover { background: #059669; transform: scale(1.03); }
        .btn-reject { background: #ef4444; color: white; }
        .btn-reject:hover { background: #dc2626; transform: scale(1.03); }

        .btn-icon {
            width: 32px; height: 32px;
            border-radius: 8px;
            display: inline-flex; align-items: center; justify-content: center;
            border: none; cursor: pointer;
            transition: all 0.2s; text-decoration: none;
            font-size: 13px;
        }
        .btn-edit { background: rgba(99,102,241,0.1) !important; color: #a5b4fc !important; border: 1px solid rgba(99,102,241,0.2) !important; }
        .btn-edit:hover { background: #6366f1 !important; color: #fff !important; transform: scale(1.05); }
        .btn-delete { background: rgba(239,68,68,0.1) !important; color: #fca5a5 !important; border: 1px solid rgba(239,68,68,0.2) !important; }
        .btn-delete:hover { background: #ef4444 !important; color: #fff !important; transform: scale(1.05); }

        /* ── Forms ── */
        .premium-form-container {
            max-width: 800px;
            background: rgba(15,23,42,0.5);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 28px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .form-group { display: flex; flex-direction: column; gap: 5px; margin-bottom: 16px; }
        .form-label {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .form-input {
            background: rgba(255,255,255,0.04) !important;
            border: 1px solid rgba(255,255,255,0.08) !important;
            border-radius: 9px !important;
            color: #fff !important;
            padding: 8px 12px !important;
            font-size: 13px !important;
            height: 38px;
            transition: all 0.2s !important;
            outline: none !important;
            width: 100%;
        }
        .form-input:focus {
            border-color: rgba(99,102,241,0.5) !important;
            background: rgba(99,102,241,0.05) !important;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1) !important;
        }
        select.form-input option { background: #0f172a; color: #fff; }

        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-grid-5 { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }

        .btn-submit {
            padding: 10px 20px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6) !important;
            border: none !important;
            border-radius: 10px !important;
            color: white !important;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(99,102,241,0.4); }
        .btn-cancel {
            padding: 10px 20px;
            background: transparent !important;
            border: 1px solid rgba(255,255,255,0.08) !important;
            border-radius: 10px !important;
            color: #94a3b8 !important;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            text-align: center;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .btn-cancel:hover { background: rgba(255,255,255,0.05) !important; color: #fff !important; }

        /* ── Responsive ── */
        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: stretch; }
            .page-title-glow { font-size: 22px !important; }
            .glass-card, .approval-card, .premium-form-container { padding: 14px !important; border-radius: 14px !important; }
            .form-grid-2 { grid-template-columns: 1fr !important; gap: 0; }
            .form-grid-5 { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; }
            table { min-width: 500px; }
            td, th { padding: 10px 12px !important; font-size: 12px !important; }
        }
        @media (max-width: 480px) {
            table { min-width: 400px; }
            td { padding: 8px 10px !important; font-size: 11px !important; }
            th { padding: 7px 10px !important; font-size: 10px !important; }
            .form-grid-5 { grid-template-columns: 1fr !important; }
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
                <h2 class="page-title-glow"><i class="fas fa-file-invoice-dollar" style="color:#6366f1;-webkit-text-fill-color:#6366f1;margin-right:10px;"></i>Subscription Management</h2>
                <p style="color:#64748b;font-size:14px;margin:4px 0 0 0;">Manage tenant software licenses and check active limits.</p>
            </div>
            <?php if ($action === 'list'): ?>
                <a href="<?= function_exists('base_url') ? base_url('admin/subscriptions?action=assign') : 'subscriptions?action=assign' ?>" class="btn-primary">
                    <i class="fas fa-plus-circle"></i> Assign Subscription
                </a>
            <?php else: ?>
                <a href="<?= function_exists('base_url') ? base_url('admin/subscriptions') : 'subscriptions' ?>" class="btn-primary" style="background:rgba(255,255,255,0.04) !important; border:1px solid rgba(255,255,255,0.08) !important; box-shadow:none;">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            <?php endif; ?>
        </div>

        <!-- Banners -->
        <?php if ($success): ?>
            <div class="alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-error"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
            <!-- ── KPI Summary Grid ── -->
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:18px; margin-bottom:24px;">
                <div class="glass-card" style="margin-bottom:0; padding:20px; border-left:4px solid #6366f1;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <span style="font-size:12px; font-weight:600; color:#94a3b8; text-transform:uppercase;">Active Subscriptions</span>
                        <div style="width:36px; height:36px; border-radius:10px; background:rgba(99,102,241,0.15); color:#a5b4fc; display:flex; align-items:center; justify-content:center;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div style="font-size:24px; font-weight:800; color:#fff; font-family:'Outfit', sans-serif;"><?= number_format($total_active_count) ?></div>
                    <div style="font-size:11px; color:#64748b; margin-top:4px;">Currently running tenants</div>
                </div>

                <div class="glass-card" style="margin-bottom:0; padding:20px; border-left:4px solid #10b981;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <span style="font-size:12px; font-weight:600; color:#94a3b8; text-transform:uppercase;">Monthly Recurring Revenue</span>
                        <div style="width:36px; height:36px; border-radius:10px; background:rgba(16,185,129,0.15); color:#34d399; display:flex; align-items:center; justify-content:center;">
                            <i class="fas fa-coins"></i>
                        </div>
                    </div>
                    <div style="font-size:24px; font-weight:800; color:#34d399; font-family:'Outfit', sans-serif;">৳<?= number_format($mrr_amount) ?></div>
                    <div style="font-size:11px; color:#64748b; margin-top:4px;">Total active monthly revenue</div>
                </div>

                <div class="glass-card" style="margin-bottom:0; padding:20px; border-left:4px solid #f59e0b;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <span style="font-size:12px; font-weight:600; color:#94a3b8; text-transform:uppercase;">Pending Approvals</span>
                        <div style="width:36px; height:36px; border-radius:10px; background:rgba(245,158,11,0.15); color:#fbbf24; display:flex; align-items:center; justify-content:center;">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div style="font-size:24px; font-weight:800; color:#fbbf24; font-family:'Outfit', sans-serif;"><?= number_format($pending_count) ?></div>
                    <div style="font-size:11px; color:#64748b; margin-top:4px;">Action required by admin</div>
                </div>

                <div class="glass-card" style="margin-bottom:0; padding:20px; border-left:4px solid #ef4444;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <span style="font-size:12px; font-weight:600; color:#94a3b8; text-transform:uppercase;">Expiring in 7 Days</span>
                        <div style="width:36px; height:36px; border-radius:10px; background:rgba(239,68,68,0.15); color:#fca5a5; display:flex; align-items:center; justify-content:center;">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                    </div>
                    <div style="font-size:24px; font-weight:800; color:#fca5a5; font-family:'Outfit', sans-serif;"><?= number_format($expiring_soon_count) ?></div>
                    <div style="font-size:11px; color:#64748b; margin-top:4px;">Requires renewal prompt</div>
                </div>
            </div>

            <!-- ── Pending Requests Banner ── -->
            <?php if (count($pending_subscriptions) > 0): ?>
                <div class="approval-card">
                    <h3 style="font-size:16px; font-weight:700; color:#f59e0b; margin:0 0 16px 0; display:flex; align-items:center; gap:8px;">
                        <i class="fas fa-exclamation-triangle"></i> Pending Approval Requests
                        <span style="background:rgba(245,158,11,0.15); font-size:11px; padding:2px 8px; border-radius:20px;"><?= count($pending_subscriptions) ?></span>
                    </h3>
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>Company</th>
                                    <th>Package</th>
                                    <th>Price</th>
                                    <th>Paid Via</th>
                                    <th>Transaction ID</th>
                                    <th>Requested At</th>
                                    <th style="text-align:center; width:150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_subscriptions as $ps): ?>
                                    <tr>
                                        <td><strong style="color:#fff;"><?= htmlspecialchars($ps['company_name']) ?></strong></td>
                                        <td><span class="duration-badge"><?= htmlspecialchars($ps['plan_name']) ?></span></td>
                                        <td><strong style="color:#10b981;">৳<?= number_format(floatval($ps['price'])) ?></strong></td>
                                        <td><?= htmlspecialchars($ps['gateway_name'] ?? 'Manual') ?></td>
                                        <td><span style="font-family:monospace; color:#f59e0b;"><?= htmlspecialchars($ps['transaction_id'] ?? '—') ?></span></td>
                                        <td><?= date('M d, Y H:i', strtotime($ps['created_at'])) ?></td>
                                        <td style="text-align:center;">
                                            <div style="display:inline-flex; gap:6px;">
                                                <form method="POST" style="margin:0;">
                                                    <input type="hidden" name="approve_id" value="<?= $ps['id'] ?>">
                                                    <button type="submit" class="btn-action-sm btn-approve"><i class="fas fa-check"></i> Approve</button>
                                                </form>
                                                <form method="POST" style="margin:0;">
                                                    <input type="hidden" name="reject_id" value="<?= $ps['id'] ?>">
                                                    <button type="submit" class="btn-action-sm btn-reject"><i class="fas fa-times"></i> Reject</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ── Active / History Subscriptions ── -->
            <div class="glass-card">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
                    <h3 style="font-size:17px; font-weight:700; color:#fff; margin:0; display:flex; align-items:center; gap:8px;">
                        <i class="fas fa-history" style="color:#6366f1;"></i> Subscription Logs
                    </h3>
                    <!-- Filter Controls -->
                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        <div style="position:relative;">
                            <i class="fas fa-search" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#64748b; font-size:12px;"></i>
                            <input type="text" id="subSearchInput" placeholder="Search company or plan..." class="form-input" style="padding-left:34px !important; width:220px; height:36px; font-size:12px !important;">
                        </div>
                        <select id="subStatusFilter" class="form-input" style="width:140px; height:36px; font-size:12px !important;">
                            <option value="all">All Statuses</option>
                            <option value="active">Active Only</option>
                            <option value="expired">Expired Only</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>

                <div class="table-scroll">
                    <table id="subLogTable">
                        <thead>
                            <tr>
                                <th>Company</th>
                                <th>Package Plan</th>
                                <th>Price</th>
                                <th>Setup Fee</th>
                                <th>Discount</th>
                                <th>Status</th>
                                <th>Limits (P | H | R | Rt)</th>
                                <th>Ends On</th>
                                <th style="text-align:center; width:120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($grouped_subscriptions) > 0): ?>
                                <?php foreach ($grouped_subscriptions as $comp_id => $group): 
                                    $sub = $group['latest'];
                                    $history_count = count($group['history']);
                                    $stClass = 'status-cancelled';
                                    if($sub['status'] === 'active') $stClass = 'status-active';
                                    elseif($sub['status'] === 'expired') $stClass = 'status-expired';
                                    elseif($sub['status'] === 'pending') $stClass = 'status-pending';
                                ?>
                                    <!-- Main Company Row -->
                                    <tr data-company="<?= strtolower(htmlspecialchars($sub['company_name'])) ?>" data-plan="<?= strtolower(htmlspecialchars($sub['plan_name'])) ?>" data-status="<?= $sub['status'] ?>">
                                        <td>
                                            <div style="display:flex; align-items:center; gap:8px;">
                                                <?php if ($history_count > 0): ?>
                                                    <button type="button" class="btn-icon" onclick="toggleHistory(<?= $comp_id ?>)" style="width:24px; height:24px; font-size:11px; background:rgba(255,255,255,0.06); color:#a5b4fc; border:1px solid rgba(255,255,255,0.1);" id="expand-btn-<?= $comp_id ?>" title="View previous history logs">
                                                        <i class="fas fa-chevron-right" id="expand-icon-<?= $comp_id ?>"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <span style="width:24px; display:inline-block;"></span>
                                                <?php endif; ?>
                                                <strong style="color:#fff; font-size:14px;"><?= htmlspecialchars($sub['company_name']) ?></strong>
                                                <?php if ($history_count > 0): ?>
                                                    <span style="font-size:10px; background:rgba(99,102,241,0.15); color:#a5b4fc; padding:2px 7px; border-radius:10px; font-weight:600; cursor:pointer;" onclick="toggleHistory(<?= $comp_id ?>)">+<?= $history_count ?> history</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><span class="duration-badge" style="background:rgba(99,102,241,0.12); color:#a5b4fc; padding:4px 10px; border-radius:15px; font-size:11px; font-weight:600;"><?= htmlspecialchars($sub['plan_name']) ?></span></td>
                                        <td>৳<?= number_format(floatval($sub['price'])) ?></td>
                                        <td>৳<?= number_format(floatval($sub['setup_fee'])) ?></td>
                                        <td>
                                            <?= $sub['discount'] > 0 ? '<span style="color:#f59e0b;">৳'.number_format($sub['discount']).'</span>' : '—' ?>
                                        </td>
                                        <td><span class="status-badge <?= $stClass ?>"><?= $sub['status'] ?></span></td>
                                        <td style="font-family:monospace; font-size:12px;">
                                            <?= $sub['max_pppoe_users'] == 0 ? '∞' : $sub['max_pppoe_users'] ?> |
                                            <?= $sub['max_hotspot_users'] == 0 ? '∞' : $sub['max_hotspot_users'] ?> |
                                            <?= $sub['max_resellers'] == 0 ? '∞' : $sub['max_resellers'] ?> |
                                            <?= $sub['max_routers'] == 0 ? '∞' : $sub['max_routers'] ?>
                                        </td>
                                        <td><?= $sub['end_date'] ? date('M d, Y', strtotime($sub['end_date'])) : '—' ?></td>
                                        <td style="text-align:center;">
                                            <div style="display:inline-flex; gap:6px; align-items:center;">
                                                <form method="POST" style="margin:0;" title="Quick Extend (+1 Month)">
                                                    <input type="hidden" name="quick_extend_id" value="<?= $sub['id'] ?>">
                                                    <input type="hidden" name="duration" value="1_month">
                                                    <button type="submit" class="btn-icon" style="background:rgba(16,185,129,0.1) !important; color:#34d399 !important; border:1px solid rgba(16,185,129,0.2) !important;" onclick="return confirm('Extend subscription for <?= htmlspecialchars($sub['company_name']) ?> by 1 month?')">
                                                        <i class="fas fa-calendar-plus"></i>
                                                    </button>
                                                </form>

                                                <a href="<?= function_exists('base_url') ? base_url('admin/subscriptions?action=edit&id=' . $sub['id']) : 'subscriptions?action=edit&id=' . $sub['id'] ?>" class="btn-icon btn-edit" title="Edit"><i class="fas fa-edit"></i></a>
                                                <form method="POST" style="margin:0;" onsubmit="return confirm('Delete this subscription entry?')">
                                                    <input type="hidden" name="delete_id" value="<?= $sub['id'] ?>">
                                                    <button type="submit" class="btn-icon btn-delete" title="Delete"><i class="fas fa-trash-alt"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Collapsible History Rows -->
                                    <?php foreach ($group['history'] as $hSub): 
                                        $hStClass = 'status-cancelled';
                                        if($hSub['status'] === 'active') $hStClass = 'status-active';
                                        elseif($hSub['status'] === 'expired') $hStClass = 'status-expired';
                                        elseif($hSub['status'] === 'pending') $hStClass = 'status-pending';
                                    ?>
                                        <tr class="history-row-<?= $comp_id ?>" style="display:none; background:rgba(255,255,255,0.015); border-left:2px solid rgba(99,102,241,0.3);" data-company="<?= strtolower(htmlspecialchars($hSub['company_name'])) ?>" data-plan="<?= strtolower(htmlspecialchars($hSub['plan_name'])) ?>" data-status="<?= $hSub['status'] ?>">
                                            <td style="padding-left:45px !important;">
                                                <span style="color:#64748b; font-size:12px;"><i class="fas fa-level-up-alt fa-rotate-90" style="margin-right:6px; color:#475569;"></i> History Log #<?= $hSub['id'] ?></span>
                                            </td>
                                            <td><span class="duration-badge" style="background:rgba(255,255,255,0.05); color:#94a3b8; padding:3px 8px; border-radius:12px; font-size:11px;"><?= htmlspecialchars($hSub['plan_name']) ?></span></td>
                                            <td>৳<?= number_format(floatval($hSub['price'])) ?></td>
                                            <td>৳<?= number_format(floatval($hSub['setup_fee'])) ?></td>
                                            <td><?= $hSub['discount'] > 0 ? '<span style="color:#f59e0b;">৳'.number_format($hSub['discount']).'</span>' : '—' ?></td>
                                            <td><span class="status-badge <?= $hStClass ?>"><?= $hSub['status'] ?></span></td>
                                            <td style="font-family:monospace; font-size:11px; color:#64748b;">
                                                <?= $hSub['max_pppoe_users'] == 0 ? '∞' : $hSub['max_pppoe_users'] ?> |
                                                <?= $hSub['max_hotspot_users'] == 0 ? '∞' : $hSub['max_hotspot_users'] ?> |
                                                <?= $hSub['max_resellers'] == 0 ? '∞' : $hSub['max_resellers'] ?> |
                                                <?= $hSub['max_routers'] == 0 ? '∞' : $hSub['max_routers'] ?>
                                            </td>
                                            <td style="font-size:12px; color:#94a3b8;"><?= $hSub['end_date'] ? date('M d, Y', strtotime($hSub['end_date'])) : '—' ?></td>
                                            <td style="text-align:center;">
                                                <div style="display:inline-flex; gap:6px;">
                                                    <a href="<?= function_exists('base_url') ? base_url('admin/subscriptions?action=edit&id=' . $hSub['id']) : 'subscriptions?action=edit&id=' . $hSub['id'] ?>" class="btn-icon btn-edit" title="Edit"><i class="fas fa-edit"></i></a>
                                                    <form method="POST" style="margin:0;" onsubmit="return confirm('Delete this history entry?')">
                                                        <input type="hidden" name="delete_id" value="<?= $hSub['id'] ?>">
                                                        <button type="submit" class="btn-icon btn-delete" title="Delete"><i class="fas fa-trash-alt"></i></button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align:center; padding:40px 0 !important; color:#475569;">
                                        <i class="fas fa-box-open" style="font-size:32px; opacity:0.25; display:block; margin-bottom:10px;"></i>
                                        No subscription history.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($action === 'edit' && $edit_subscription): ?>
            <!-- ── Edit Form ── -->
            <div class="premium-form-container">
                <h3 style="font-size:18px; font-weight:700; color:#fff; margin:0 0 20px 0;"><i class="fas fa-edit" style="color:#6366f1; margin-right:8px;"></i>Edit Subscription</h3>
                <form action="<?= function_exists('base_url') ? base_url('admin/subscriptions') : 'subscriptions' ?>" method="POST">
                    <input type="hidden" name="update_sub" value="1">
                    <input type="hidden" name="subscription_id" value="<?= $edit_subscription['id'] ?>">

                    <div class="form-group">
                        <label class="form-label">Plan Template (Optional)</label>
                        <select id="packageSelect" name="package_id" class="form-input" onchange="applyPackage()">
                            <option value="">-- Custom Package (Keep Limits) --</option>
                            <?php foreach ($packages_list as $pkg): ?>
                                <option value="<?= $pkg['id'] ?>" <?= $edit_subscription['package_id'] == $pkg['id'] ? 'selected' : '' ?> data-name="<?= htmlspecialchars($pkg['name']) ?>" data-price="<?= $pkg['price'] ?>" data-unit="<?= $pkg['duration_unit'] ?>" data-value="<?= $pkg['duration_value'] ?>" data-total="<?= $pkg['max_users'] ?>" data-pppoe="<?= $pkg['max_pppoe_users'] ?>" data-hotspot="<?= $pkg['max_hotspot_users'] ?>" data-reseller="<?= $pkg['max_resellers'] ?>" data-router="<?= $pkg['max_routers'] ?>" data-setup="<?= $pkg['setup_fee'] ?>" data-discount="<?= $pkg['discount'] ?>">
                                    <?= htmlspecialchars($pkg['name']) ?> (৳<?= number_format($pkg['price']) ?> / <?= $pkg['duration_value'] ?> <?= ucfirst($pkg['duration_unit']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Assign To Company</label>
                        <select name="company_id" class="form-input" required>
                            <?php foreach ($companies_list as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $edit_subscription['company_id'] == $c['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['company_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Plan Name</label>
                            <input type="text" id="planName" name="plan_name" class="form-input" value="<?= htmlspecialchars($edit_subscription['plan_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Price (BDT)</label>
                            <input type="number" id="price" name="price" class="form-input" value="<?= $edit_subscription['price'] ?>" required>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Setup Fee (BDT)</label>
                            <input type="number" id="setupFee" name="setup_fee" class="form-input" value="<?= $edit_subscription['setup_fee'] ?? '0' ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Discount (BDT)</label>
                            <input type="number" id="discount" name="discount" class="form-input" value="<?= $edit_subscription['discount'] ?? '0' ?>">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Start Date</label>
                            <input type="date" id="startDate" name="start_date" class="form-input" value="<?= $edit_subscription['start_date'] ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">End Date</label>
                            <input type="date" id="endDate" name="end_date" class="form-input" value="<?= $edit_subscription['end_date'] ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Package Features Limits (0 = Unlimited)</label>
                        <div class="form-grid-5">
                            <div class="form-group">
                                <label class="form-label" style="font-size:10px; color:#475569;">Total Users</label>
                                <input type="number" id="maxTotal" name="max_users" class="form-input" value="<?= $edit_subscription['max_users'] ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="font-size:10px; color:#475569;">PPPoE</label>
                                <input type="number" id="maxPPPoE" name="max_pppoe_users" class="form-input" value="<?= $edit_subscription['max_pppoe_users'] ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="font-size:10px; color:#475569;">Hotspot</label>
                                <input type="number" id="maxHotspot" name="max_hotspot_users" class="form-input" value="<?= $edit_subscription['max_hotspot_users'] ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="font-size:10px; color:#475569;">Reseller</label>
                                <input type="number" id="maxReseller" name="max_resellers" class="form-input" value="<?= $edit_subscription['max_resellers'] ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="font-size:10px; color:#475569;">Routers</label>
                                <input type="number" id="maxRouters" name="max_routers" class="form-input" value="<?= $edit_subscription['max_routers'] ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-input">
                            <option value="active" <?= $edit_subscription['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="pending" <?= $edit_subscription['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="expired" <?= $edit_subscription['status'] == 'expired' ? 'selected' : '' ?>>Expired</option>
                            <option value="cancelled" <?= $edit_subscription['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>

                    <div style="display:flex; gap:10px; margin-top:20px;">
                        <button type="submit" class="btn-submit">Update Subscription</button>
                        <a href="<?= function_exists('base_url') ? base_url('admin/subscriptions') : 'subscriptions' ?>" class="btn-cancel">Cancel</a>
                    </div>
                </form>
            </div>

        <?php elseif ($action === 'assign'): ?>
            <!-- ── Manual Assign Form ── -->
            <div class="premium-form-container">
                <h3 style="font-size:18px; font-weight:700; color:#fff; margin:0 0 20px 0;"><i class="fas fa-plus-circle" style="color:#6366f1; margin-right:8px;"></i>Manually Assign Subscription</h3>
                <form action="<?= function_exists('base_url') ? base_url('admin/subscriptions') : 'subscriptions' ?>" method="POST">
                    <input type="hidden" name="assign_sub" value="1">

                    <div class="form-group">
                        <label class="form-label">Select Package Plan</label>
                        <select id="packageSelect" name="package_id" class="form-input" onchange="applyPackage()">
                            <option value="">-- Choose Package --</option>
                            <?php foreach ($packages_list as $pkg): ?>
                                <option value="<?= $pkg['id'] ?>" data-name="<?= htmlspecialchars($pkg['name']) ?>" data-price="<?= $pkg['price'] ?>" data-unit="<?= $pkg['duration_unit'] ?>" data-value="<?= $pkg['duration_value'] ?>" data-total="<?= $pkg['max_users'] ?>" data-pppoe="<?= $pkg['max_pppoe_users'] ?>" data-hotspot="<?= $pkg['max_hotspot_users'] ?>" data-reseller="<?= $pkg['max_resellers'] ?>" data-router="<?= $pkg['max_routers'] ?>" data-setup="<?= $pkg['setup_fee'] ?? 0 ?>" data-discount="<?= $pkg['discount'] ?? 0 ?>">
                                    <?= htmlspecialchars($pkg['name']) ?> (৳<?= number_format($pkg['price'] ?? 0) ?> / <?= $pkg['duration_value'] ?> <?= ucfirst($pkg['duration_unit']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Assign To Company</label>
                        <select name="company_id" class="form-input" required>
                            <option value="">-- Choose Company --</option>
                            <?php foreach ($companies_list as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['company_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Plan Display Name</label>
                            <input type="text" id="planName" name="plan_name" class="form-input" placeholder="e.g. Standard Plan" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Price (BDT)</label>
                            <input type="number" id="price" name="price" class="form-input" placeholder="0" required>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Setup Fee (BDT)</label>
                            <input type="number" id="setupFee" name="setup_fee" class="form-input" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Discount (BDT)</label>
                            <input type="number" id="discount" name="discount" class="form-input" placeholder="0">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Start Date</label>
                            <input type="date" id="startDate" name="start_date" class="form-input" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">End Date</label>
                            <input type="date" id="endDate" name="end_date" class="form-input" value="<?= date('Y-m-d', strtotime('+1 month')) ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Package Features Limits (0 = Unlimited)</label>
                        <div class="form-grid-5">
                            <div class="form-group">
                                <label class="form-label" style="font-size:10px; color:#475569;">Total Users</label>
                                <input type="number" id="maxTotal" name="max_users" class="form-input" placeholder="0">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="font-size:10px; color:#475569;">PPPoE</label>
                                <input type="number" id="maxPPPoE" name="max_pppoe_users" class="form-input" placeholder="0">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="font-size:10px; color:#475569;">Hotspot</label>
                                <input type="number" id="maxHotspot" name="max_hotspot_users" class="form-input" placeholder="0">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="font-size:10px; color:#475569;">Reseller</label>
                                <input type="number" id="maxReseller" name="max_resellers" class="form-input" placeholder="0">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="font-size:10px; color:#475569;">Routers</label>
                                <input type="number" id="maxRouters" name="max_routers" class="form-input" placeholder="0">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-input">
                            <option value="active" selected>Active</option>
                            <option value="pending">Pending</option>
                            <option value="expired">Expired</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-top:14px; padding:12px 14px; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.08); border-radius:10px;">
                        <label style="display:flex; align-items:center; gap:10px; cursor:pointer; color:#cbd5e1; font-size:13px; font-weight:500; margin:0;">
                            <input type="checkbox" name="include_sms" value="1" style="accent-color:#6366f1; width:16px; height:16px; cursor:pointer;">
                            <span>Include Package SMS Credits (Optional — Unchecked by default. Included SMS is only granted automatically via Auto Payment)</span>
                        </label>
                    </div>

                    <div style="display:flex; gap:10px; margin-top:20px;">
                        <button type="submit" class="btn-submit">Assign Subscription</button>
                        <a href="<?= function_exists('base_url') ? base_url('admin/subscriptions') : 'subscriptions' ?>" class="btn-cancel">Cancel</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function toggleHistory(companyId) {
            const rows = document.querySelectorAll('.history-row-' + companyId);
            const icon = document.getElementById('expand-icon-' + companyId);
            if (!rows || rows.length === 0) return;

            let firstRowDisplay = window.getComputedStyle(rows[0]).display;
            let show = (firstRowDisplay === 'none');

            rows.forEach(row => {
                row.style.setProperty('display', show ? 'table-row' : 'none', 'important');
            });

            if (icon) {
                if (show) {
                    icon.className = 'fas fa-chevron-down';
                } else {
                    icon.className = 'fas fa-chevron-right';
                }
            }
        }

        function applyPackage() {
            const select = document.getElementById('packageSelect');
            const selectedOption = select.options[select.selectedIndex];
            if (selectedOption.value) {
                document.getElementById('planName').value = selectedOption.getAttribute('data-name');
                document.getElementById('price').value = selectedOption.getAttribute('data-price');
                document.getElementById('setupFee').value = selectedOption.getAttribute('data-setup') || 0;
                document.getElementById('discount').value = selectedOption.getAttribute('data-discount') || 0;
                document.getElementById('maxTotal').value = selectedOption.getAttribute('data-total');
                document.getElementById('maxPPPoE').value = selectedOption.getAttribute('data-pppoe');
                document.getElementById('maxHotspot').value = selectedOption.getAttribute('data-hotspot');
                document.getElementById('maxReseller').value = selectedOption.getAttribute('data-reseller');
                document.getElementById('maxRouters').value = selectedOption.getAttribute('data-router');

                const unit = selectedOption.getAttribute('data-unit');
                const value = parseInt(selectedOption.getAttribute('data-value')) || 1;
                
                const startDateInput = document.getElementById('startDate');
                let startDate = new Date();
                if(startDateInput && startDateInput.value) {
                    startDate = new Date(startDateInput.value);
                } else if(startDateInput) {
                    startDateInput.value = startDate.toISOString().split('T')[0];
                }

                let endDate = new Date(startDate);
                if (unit === 'year' || unit === 'years') {
                    endDate.setFullYear(endDate.getFullYear() + value);
                } else if (unit === 'day' || unit === 'days') {
                    endDate.setDate(endDate.getDate() + value);
                } else {
                    endDate.setMonth(endDate.getMonth() + value);
                }
                
                if(document.getElementById('endDate')) {
                    document.getElementById('endDate').value = endDate.toISOString().split('T')[0];
                }
            }
        }

        // Live Search & Filter Script for Subscription Log Table
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('subSearchInput');
            const statusFilter = document.getElementById('subStatusFilter');
            const table = document.getElementById('subLogTable');

            if (!searchInput || !statusFilter || !table) return;

            function filterRows() {
                const query = searchInput.value.toLowerCase().trim();
                const selectedStatus = statusFilter.value;
                const rows = table.querySelectorAll('tbody tr[data-company]');

                rows.forEach(row => {
                    const company = row.getAttribute('data-company') || '';
                    const plan = row.getAttribute('data-plan') || '';
                    const status = row.getAttribute('data-status') || '';

                    const matchesSearch = company.includes(query) || plan.includes(query);
                    const matchesStatus = selectedStatus === 'all' || status === selectedStatus;

                    if (matchesSearch && matchesStatus) {
                        if (row.className && row.className.indexOf('history-row-') !== -1) {
                            if (query !== '' || selectedStatus !== 'all') {
                                row.style.setProperty('display', 'table-row', 'important');
                            }
                        } else {
                            row.style.setProperty('display', 'table-row', 'important');
                        }
                    } else {
                        row.style.setProperty('display', 'none', 'important');
                    }
                });
            }

            searchInput.addEventListener('input', filterRows);
            statusFilter.addEventListener('change', filterRows);
        });
    </script>
</body>
</html>
