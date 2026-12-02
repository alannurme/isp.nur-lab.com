<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
} elseif (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
}

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../../index.php");
    }
    exit;
}

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (!class_exists('CSRF')) {
    if (file_exists($project_root . 'includes/csrf.php')) {
        require_once $project_root . 'includes/csrf.php';
    } elseif (file_exists($project_root . 'backup/includes/csrf.php')) {
        require_once $project_root . 'backup/includes/csrf.php';
    }
}

if (file_exists($project_root . 'backup/company/includes/subscription_check.php')) {
    require_once $project_root . 'backup/company/includes/subscription_check.php';
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

$success_msg = $_SESSION['success'] ?? "";
unset($_SESSION['success']);
$error_msg = $_SESSION['error'] ?? "";
unset($_SESSION['error']);

// Handle POST actions (Add, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (class_exists('CSRF')) {
        CSRF::verifyPost();
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'reseller';
        $fullname = $_POST['fullname'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $branch_id = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;

        if ($username && $password) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            try {
                $exists = $db->fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
                if ($exists) {
                    $error_msg = "Username already exists.";
                } else {
                    // Enforcement logic for Resellers
                    if ($role === 'reseller') {
                        $active_sub = $db->fetchOne("SELECT * FROM subscriptions WHERE company_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1", [$company_id]);
                        if (!$active_sub) {
                            $error_msg = "No active subscription found. Cannot add resellers.";
                        } else {
                            $reseller_limit = $active_sub['max_resellers'];
                            $current_resellers_row = $db->fetchOne("SELECT count(*) as count FROM users WHERE company_id = ? AND role = 'reseller'", [$company_id]);
                            $current_resellers = $current_resellers_row['count'] ?? 0;

                            if ($reseller_limit > 0 && $current_resellers >= $reseller_limit) {
                                $error_msg = "Reseller limit reached! Your current plan allows only $reseller_limit resellers.";
                            }
                        }
                    }

                    if (empty($error_msg)) {
                        $db->exec(
                            "INSERT INTO users (company_id, username, password, password_raw, role, fullname, email, phone, branch_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')",
                            [$company_id, $username, $hashed_password, $password, $role, $fullname, $email, $phone, $branch_id]
                        );
                        $_SESSION['success'] = "User added successfully!";
                        header("Location: " . (function_exists('base_url') ? base_url('company/settings/users') : "users.php"));
                        exit;
                    }
                }
            } catch (Exception $e) {
                $error_msg = "Error adding user: " . $e->getMessage();
            }
        }
    } elseif ($action === 'update') {
        $user_id = $_POST['user_id'] ?? 0;
        $username = $_POST['username'] ?? '';
        $fullname = $_POST['fullname'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $role = $_POST['role'] ?? 'reseller';
        $status = $_POST['status'] ?? 'active';
        $branch_id = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;

        try {
            $exists = $db->fetchOne("SELECT id FROM users WHERE username = ? AND id != ?", [$username, $user_id]);
            if ($exists) {
                $error_msg = "Username already taken by another user.";
            } else {
                $db->exec(
                    "UPDATE users SET username = ?, fullname = ?, email = ?, phone = ?, role = ?, branch_id = ?, status = ? WHERE id = ? AND company_id = ?",
                    [$username, $fullname, $email, $phone, $role, $branch_id, $status, $user_id, $company_id]
                );
                $_SESSION['success'] = "User updated successfully!";
                header("Location: " . (function_exists('base_url') ? base_url('company/settings/users') : "users.php"));
                exit;
            }
        } catch (Exception $e) {
            $error_msg = "Error updating user: " . $e->getMessage();
        }
    } elseif ($action === 'change_password') {
        $user_id = $_POST['user_id'] ?? 0;
        $new_password = $_POST['password'] ?? '';

        if ($new_password) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            try {
                $db->exec("UPDATE users SET password = ?, password_raw = ? WHERE id = ? AND company_id = ?", [$hashed_password, $new_password, $user_id, $company_id]);
                $_SESSION['success'] = "Password updated successfully!";
                header("Location: " . (function_exists('base_url') ? base_url('company/settings/users') : "users.php"));
                exit;
            } catch (Exception $e) {
                $error_msg = "Error updating password: " . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $user_id = $_POST['user_id'] ?? 0;
        try {
            if ($user_id == ($_SESSION['user_id'] ?? 0)) {
                $error_msg = "You cannot delete your own account.";
            } else {
                $db->exec("DELETE FROM users WHERE id = ? AND company_id = ?", [$user_id, $company_id]);
                $_SESSION['success'] = "User deleted successfully!";
                header("Location: " . (function_exists('base_url') ? base_url('company/settings/users') : "users.php"));
                exit;
            }
        } catch (Exception $e) {
            $error_msg = "Error deleting user: " . $e->getMessage();
        }
    }
}

// Fetch all custom roles
$custom_roles_list = [];
try {
    $custom_roles_list = $db->fetchAll("SELECT role_key, role_name FROM custom_roles WHERE company_id = ? ORDER BY id ASC", [$company_id]);
} catch (Exception $e) {}

if (empty($custom_roles_list)) {
    $custom_roles_list = [
        ['role_key' => 'manager', 'role_name' => 'Manager'],
        ['role_key' => 'staff', 'role_name' => 'Staff / Technician']
    ];
}

// Ensure branch_id column exists in users table
try {
    $db->exec("ALTER TABLE users ADD COLUMN branch_id INT DEFAULT NULL");
} catch (Exception $e) {}

// Fetch all active branches
$all_branches = [];
try {
    $all_branches = $db->fetchAll("SELECT id, name, code FROM branches WHERE company_id = ? AND status = 'active' ORDER BY name ASC", [$company_id]);
} catch (Exception $e) {}

// Fetch users for list (all except customers)
$users = $db->fetchAll("SELECT u.*, b.name as branch_name, b.code as branch_code FROM users u LEFT JOIN branches b ON u.branch_id = b.id WHERE u.company_id = ? AND u.role != 'customer' ORDER BY u.id DESC", [$company_id]);

// Calculate statistics
$total_count = count($users);
$admin_count = 0;
$branch_admin_count = 0;
$manager_count = 0;
$reseller_count = 0;
$staff_count = 0;
$active_count = 0;
$inactive_count = 0;

foreach ($users as $u) {
    if ($u['role'] === 'company_admin') $admin_count++;
    elseif ($u['role'] === 'branch_admin') $branch_admin_count++;
    elseif ($u['role'] === 'manager') $manager_count++;
    elseif ($u['role'] === 'reseller') $reseller_count++;
    else $staff_count++;
    
    if (($u['status'] ?? 'active') === 'active') {
        $active_count++;
    } else {
        $inactive_count++;
    }
}

$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings_site = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings_site ? $settings_site['setting_value'] : 'NUR LAB ISP';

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
    <title>User Management | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/favicon.php')) {
        include __DIR__ . '/../../../includes/favicon.php';
    }
    ?>
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: rgba(30, 41, 59, 0.45);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(99, 102, 241, 0.3);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-card::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 80px;
            height: 80px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .card {
            background: rgba(30, 41, 59, 0.45) !important;
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .filter-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-wrapper {
            position: relative;
            flex: 1;
            min-width: 250px;
        }

        .search-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 14px;
        }

        .search-wrapper input {
            padding-left: 40px !important;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            text-align: left;
            padding: 14px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            vertical-align: middle;
        }

        th {
            font-size: 11px;
            color: var(--text-muted);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            background: rgba(255, 255, 255, 0.02);
        }

        tr {
            transition: background 0.2s ease;
        }

        tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .user-meta-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            color: white;
            text-transform: uppercase;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }

        .avatar-admin { background: linear-gradient(135deg, #ef4444, #b91c1c); }
        .avatar-manager { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
        .avatar-reseller { background: linear-gradient(135deg, #10b981, #047857); }
        .avatar-staff { background: linear-gradient(135deg, #f59e0b, #b45309); }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge-company_admin {
            background: rgba(239, 68, 68, 0.12);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.25);
        }

        .badge-manager {
            background: rgba(59, 130, 246, 0.12);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, 0.25);
        }

        .badge-reseller {
            background: rgba(16, 185, 129, 0.12);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.25);
        }
        
        .badge-staff {
            background: rgba(245, 158, 11, 0.12);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.25);
        }

        .badge-active {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.25);
        }

        .badge-inactive {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.25);
        }

        .btn-add {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
        }

        .btn-add:hover {
            background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.35);
        }

        .action-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            color: white;
            cursor: pointer;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            transition: all 0.2s ease;
            margin-left: 4px;
        }

        .action-btn.btn-password:hover {
            background: rgba(245, 158, 11, 0.15);
            color: #f59e0b;
            border-color: rgba(245, 158, 11, 0.3);
        }

        .action-btn.btn-edit:hover {
            background: rgba(99, 102, 241, 0.15);
            color: #6366f1;
            border-color: rgba(99, 102, 241, 0.3);
        }

        .action-btn.btn-delete:hover {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border-color: rgba(239, 68, 68, 0.3);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(8px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5);
            animation: modalSlide 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes modalSlide {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
        }

        .form-control {
            width: 100%;
            background: rgba(15, 23, 42, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 10px 14px;
            color: white;
            outline: none;
            font-size: 14px;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        .form-control:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.25);
            background: rgba(15, 23, 42, 0.6);
        }

        .form-control option {
            background: #1e293b;
            color: white;
        }

        .alert-toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            padding: 16px 24px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 11000;
            animation: slideInToast 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            border: 1px solid rgba(255,255,255,0.08);
            backdrop-filter: blur(10px);
        }

        @keyframes slideInToast {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .toast-success {
            background: rgba(16, 185, 129, 0.95);
            color: white;
        }

        .toast-error {
            background: rgba(239, 68, 68, 0.95);
            color: white;
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .stat-card {
            background: #ffffff;
            border: 1px solid rgba(0, 0, 0, 0.08);
        }
        .card {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .modal-content {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            color: #0f172a !important;
        }
        .form-control {
            background: #f8fafc !important;
            border: 1px solid rgba(0, 0, 0, 0.12) !important;
            color: #0f172a !important;
        }
        .form-control option {
            background: #ffffff !important;
            color: #0f172a !important;
        }
        th {
            background: rgba(0, 0, 0, 0.01) !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
        }
        td {
            border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
            color: #334155;
        }
        tr:hover {
            background: rgba(0, 0, 0, 0.01) !important;
        }
        .action-btn {
            background: rgba(0, 0, 0, 0.03) !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            color: #475569 !important;
        }
        .action-btn.btn-password:hover {
            background: rgba(245, 158, 11, 0.1) !important;
            color: #d97706 !important;
        }
        .action-btn.btn-edit:hover {
            background: rgba(99, 102, 241, 0.1) !important;
            color: #4f46e5 !important;
        }
        .action-btn.btn-delete:hover {
            background: rgba(239, 68, 68, 0.1) !important;
            color: #dc2626 !important;
        }
        <?php endif; ?>
    </style>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (!file_exists($side_file)) {
        $side_file = $project_root . 'backup/company/includes/sidebar.php';
    }
    if (!file_exists($side_file)) {
        $side_file = __DIR__ . '/../../includes/sidebar.php';
    }
    if (file_exists($side_file)) {
        include $side_file;
    }
    ?>

    <main class="main-content">
        <!-- Header -->
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
            <div>
                <h2 style="font-size: 26px; font-weight: 800; margin: 0; letter-spacing: -0.5px;">User Management</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin: 5px 0 0 0;">Manage your staff, managers, and reseller accounts.</p>
            </div>
            <button class="btn-add" onclick="showModal('addUserModal')">
                <i class="fas fa-user-plus"></i> Add New User
            </button>
        </header>

        <!-- Stats Section -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(99, 102, 241, 0.15); color: #6366f1;">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <div style="font-size: 13px; color: var(--text-muted); font-weight: 500;">Total Users</div>
                    <div style="font-size: 20px; font-weight: 800;"><?= $total_count ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: #10b981;">
                    <i class="fas fa-store"></i>
                </div>
                <div>
                    <div style="font-size: 13px; color: var(--text-muted); font-weight: 500;">Resellers</div>
                    <div style="font-size: 20px; font-weight: 800;"><?= $reseller_count ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b;">
                    <i class="fas fa-tools"></i>
                </div>
                <div>
                    <div style="font-size: 13px; color: var(--text-muted); font-weight: 500;">Staff / Technicians</div>
                    <div style="font-size: 20px; font-weight: 800;"><?= $staff_count ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(59, 130, 246, 0.15); color: #3b82f6;">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div>
                    <div style="font-size: 13px; color: var(--text-muted); font-weight: 500;">Admins & Managers</div>
                    <div style="font-size: 20px; font-weight: 800;"><?= ($admin_count + $manager_count + $branch_admin_count) ?></div>
                </div>
            </div>
        </div>

        <!-- Main Card -->
        <div class="card">
            <!-- Filter Bar -->
            <div class="filter-bar">
                <div class="search-wrapper">
                    <i class="fas fa-search"></i>
                    <input type="text" id="search-input" class="form-control" placeholder="Search by username, name, contact...">
                </div>
                <div style="display: flex; gap: 8px;">
                    <select id="branch-filter" class="form-control" style="width: 150px;">
                        <option value="">All Branches</option>
                        <option value="global">All Branches (Global)</option>
                        <?php foreach ($all_branches as $br): ?>
                            <option value="<?= $br['id'] ?>"><?= htmlspecialchars($br['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="role-filter" class="form-control" style="width: 150px;">
                        <option value="">All Roles</option>
                        <option value="company_admin">Admin</option>
                        <option value="reseller">Reseller</option>
                        <?php foreach ($custom_roles_list as $cr): ?>
                            <option value="<?= htmlspecialchars($cr['role_key']) ?>"><?= htmlspecialchars($cr['role_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="status-filter" class="form-control" style="width: 130px;">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <!-- Table -->
            <div class="table-container">
                <table id="users-table">
                    <thead>
                        <tr>
                            <th>User Details</th>
                            <th>Role</th>
                            <th>Branch</th>
                            <th>Status</th>
                            <th>Contact Info</th>
                            <th style="text-align: right; width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): 
                            $avatar_class = 'avatar-' . ($u['role'] === 'company_admin' ? 'admin' : ($u['role'] === 'manager' ? 'manager' : ($u['role'] === 'reseller' ? 'reseller' : 'staff')));
                            $initial = strtoupper(substr($u['username'], 0, 1));
                        ?>
                            <tr class="user-row" 
                                data-username="<?= htmlspecialchars(strtolower($u['username'])) ?>"
                                data-fullname="<?= htmlspecialchars(strtolower($u['fullname'] ?? '')) ?>"
                                data-email="<?= htmlspecialchars(strtolower($u['email'] ?? '')) ?>"
                                data-phone="<?= htmlspecialchars(strtolower($u['phone'] ?? '')) ?>"
                                data-branch="<?= $u['branch_id'] ?? 'global' ?>"
                                data-role="<?= $u['role'] ?>"
                                data-status="<?= $u['status'] ?>">
                                <td>
                                    <div class="user-meta-info">
                                        <div class="user-avatar <?= $avatar_class ?>"><?= $initial ?></div>
                                        <div>
                                            <div style="font-weight: 700; font-size: 15px; margin-bottom: 2px;"><b><?= htmlspecialchars($u['username']) ?></b></div>
                                            <div style="font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($u['fullname'] ?? 'No Name') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    $role_label = ucfirst($u['role']);
                                    foreach ($custom_roles_list as $cr) {
                                        if ($cr['role_key'] === $u['role']) {
                                            $role_label = $cr['role_name'];
                                            break;
                                        }
                                    }
                                    if ($u['role'] === 'company_admin') $role_label = 'Admin';
                                    elseif ($u['role'] === 'reseller') $role_label = 'Reseller';
                                    
                                    $badge_class = in_array($u['role'], ['company_admin', 'reseller', 'manager', 'staff']) ? $u['role'] : 'staff';
                                    $role_icon = $u['role'] === 'company_admin' ? 'fa-user-tie' : ($u['role'] === 'reseller' ? 'fa-store' : ($u['role'] === 'manager' ? 'fa-user-shield' : 'fa-tools'));
                                    ?>
                                    <span class="badge badge-<?= $badge_class ?>">
                                        <i class="fas <?= $role_icon ?>"></i>
                                        <?= htmlspecialchars($role_label) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($u['branch_name'])): ?>
                                        <span class="badge" style="background: rgba(14, 165, 233, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);">
                                            <i class="fas fa-code-branch"></i> <?= htmlspecialchars($u['branch_name']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge" style="background: rgba(148, 163, 184, 0.15); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.3);">
                                            <i class="fas fa-globe"></i> All Branches
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $u['status'] ?>">
                                        <i class="fas <?= $u['status'] === 'active' ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
                                        <?= ucfirst($u['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-size: 13px; font-weight: 500;"><?= htmlspecialchars($u['phone'] ?? '-') ?></div>
                                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;"><?= htmlspecialchars($u['email'] ?? '-') ?></div>
                                </td>
                                <td style="text-align: right;">
                                    <button class="action-btn btn-password" title="Change Password"
                                        onclick="showPasswordModal(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username']) ?>')">
                                        <i class="fas fa-key"></i>
                                    </button>
                                    <button class="action-btn btn-edit" title="Edit User Details"
                                        onclick='showEditModal(<?= json_encode($u) ?>)'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn btn-delete" title="Delete User"
                                        onclick="confirmDelete(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username']) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="no-results-row" style="display: none;">
                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 40px;">
                                <i class="fas fa-search" style="font-size: 24px; margin-bottom: 10px; display: block; color: var(--text-muted);"></i>
                                No matching users found.
                            </td>
                        </tr>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 40px;">No users found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-top: 0; margin-bottom: 20px; font-weight: 800; font-size: 18px; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-user-plus" style="color: #6366f1;"></i> Add New User
            </h3>
            <form action="<?= base_url('company/settings/users') ?>" method="POST">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" placeholder="e.g. shanta_isp" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" class="form-control">
                        <option value="company_admin">Company Admin</option>
                        <option value="reseller">Reseller</option>
                        <?php foreach ($custom_roles_list as $cr): ?>
                            <option value="<?= htmlspecialchars($cr['role_key']) ?>"><?= htmlspecialchars($cr['role_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assigned Branch</label>
                    <select name="branch_id" class="form-control">
                        <option value="">All Branches (Global Access)</option>
                        <?php foreach ($all_branches as $br): ?>
                            <option value="<?= $br['id'] ?>"><?= htmlspecialchars($br['name']) ?> (<?= htmlspecialchars($br['code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" class="form-control" placeholder="e.g. Shanta Islam">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="shanta@example.com">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control" placeholder="01700000000">
                </div>
                <div style="display: flex; gap: 10px; margin-top: 25px;">
                    <button type="submit" class="btn-add" style="flex: 1; justify-content: center; margin: 0;">Add User</button>
                    <button type="button" class="btn-add" onclick="hideModal('addUserModal')"
                        style="flex: 1; justify-content: center; margin: 0; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-top: 0; margin-bottom: 20px; font-weight: 800; font-size: 18px; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-user-edit" style="color: #6366f1;"></i> Edit User: <span id="editUsername" style="color: #818cf8;"></span>
            </h3>
            <form action="<?= base_url('company/settings/users') ?>" method="POST">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="user_id" id="editUserId">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" id="editUsernameInput" class="form-control" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" id="editRole" class="form-control">
                        <option value="company_admin">Company Admin</option>
                        <option value="reseller">Reseller</option>
                        <?php foreach ($custom_roles_list as $cr): ?>
                            <option value="<?= htmlspecialchars($cr['role_key']) ?>"><?= htmlspecialchars($cr['role_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assigned Branch</label>
                    <select name="branch_id" id="editBranchId" class="form-control">
                        <option value="">All Branches (Global Access)</option>
                        <?php foreach ($all_branches as $br): ?>
                            <option value="<?= $br['id'] ?>"><?= htmlspecialchars($br['name']) ?> (<?= htmlspecialchars($br['code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" id="editFullname" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" id="editEmail" class="form-control">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" id="editPhone" class="form-control">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="editStatus" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 25px;">
                    <button type="submit" class="btn-add" style="flex: 1; justify-content: center; margin: 0;">Update Details</button>
                    <button type="button" class="btn-add" onclick="hideModal('editUserModal')"
                        style="flex: 1; justify-content: center; margin: 0; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Password Modal -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-top: 0; margin-bottom: 20px; font-weight: 800; font-size: 18px; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-key" style="color: #f59e0b;"></i> Change Password: <span id="passUsername" style="color: #fbbf24;"></span>
            </h3>
            <form action="<?= base_url('company/settings/users') ?>" method="POST">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <input type="hidden" name="action" value="change_password">
                <input type="hidden" name="user_id" id="passUserId">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 25px;">
                    <button type="submit" class="btn-add" style="flex: 1; justify-content: center; margin: 0; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">Update Password</button>
                    <button type="button" class="btn-add" onclick="hideModal('passwordModal')"
                        style="flex: 1; justify-content: center; margin: 0; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notifications -->
    <?php if ($success_msg): ?>
        <div class="alert-toast toast-success" id="success-toast">
            <i class="fas fa-check-circle" style="font-size: 18px;"></i>
            <span><?= htmlspecialchars($success_msg) ?></span>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert-toast toast-error" id="error-toast">
            <i class="fas fa-exclamation-circle" style="font-size: 18px;"></i>
            <span><?= htmlspecialchars($error_msg) ?></span>
        </div>
    <?php endif; ?>

    <script>
        function showModal(id) {
            document.getElementById(id).style.display = 'flex';
        }
        function hideModal(id) {
            document.getElementById(id).style.display = 'none';
        }
        function showEditModal(user) {
            document.getElementById('editUserId').value = user.id;
            document.getElementById('editUsername').textContent = user.username;
            document.getElementById('editUsernameInput').value = user.username;
            document.getElementById('editFullname').value = user.fullname;
            document.getElementById('editEmail').value = user.email;
            document.getElementById('editPhone').value = user.phone;
            document.getElementById('editRole').value = user.role;
            document.getElementById('editBranchId').value = user.branch_id || "";
            document.getElementById('editStatus').value = user.status;
            showModal('editUserModal');
        }
        function showPasswordModal(id, username) {
            document.getElementById('passUserId').value = id;
            document.getElementById('passUsername').textContent = username;
            showModal('passwordModal');
        }
        function confirmDelete(id, username) {
            if (confirm(`Are you sure you want to delete user ${username}?`)) {
                const form = document.createElement('form');
                form.action = '<?= base_url('company/settings/users') ?>';
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="user_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        window.onclick = function (event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }

        // Auto hide toast notifications after 4 seconds
        setTimeout(() => {
            const sToast = document.getElementById('success-toast');
            const eToast = document.getElementById('error-toast');
            if (sToast) sToast.style.display = 'none';
            if (eToast) eToast.style.display = 'none';
        }, 4000);

        // Real-time live filtering
        const searchInput = document.getElementById('search-input');
        const branchFilter = document.getElementById('branch-filter');
        const roleFilter = document.getElementById('role-filter');
        const statusFilter = document.getElementById('status-filter');
        const userRows = document.querySelectorAll('.user-row');
        const noResultsRow = document.getElementById('no-results-row');

        function filterUsers() {
            const searchValue = searchInput.value.toLowerCase().trim();
            const selectedBranch = branchFilter.value;
            const selectedRole = roleFilter.value;
            const selectedStatus = statusFilter.value;
            let visibleCount = 0;

            userRows.forEach(row => {
                const username = row.getAttribute('data-username');
                const fullname = row.getAttribute('data-fullname');
                const email = row.getAttribute('data-email');
                const phone = row.getAttribute('data-phone');
                const branch = row.getAttribute('data-branch');
                const role = row.getAttribute('data-role');
                const status = row.getAttribute('data-status');

                const matchesSearch = username.includes(searchValue) || 
                                      fullname.includes(searchValue) || 
                                      email.includes(searchValue) || 
                                      phone.includes(searchValue);
                const matchesBranch = !selectedBranch || branch === selectedBranch;
                const matchesRole = !selectedRole || role === selectedRole;
                const matchesStatus = !selectedStatus || status === selectedStatus;

                if (matchesSearch && matchesBranch && matchesRole && matchesStatus) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            if (visibleCount === 0) {
                noResultsRow.style.display = '';
            } else {
                noResultsRow.style.display = 'none';
            }
        }

        searchInput.addEventListener('input', filterUsers);
        if (branchFilter) branchFilter.addEventListener('change', filterUsers);
        roleFilter.addEventListener('change', filterUsers);
        statusFilter.addEventListener('change', filterUsers);
    </script>
</body>
</html>