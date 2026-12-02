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

if (file_exists($project_root . 'backup/company/includes/subscription_check.php')) {
    require_once $project_root . 'backup/company/includes/subscription_check.php';
} elseif (file_exists(__DIR__ . '/../includes/subscription_check.php')) {
    require_once __DIR__ . '/../includes/subscription_check.php';
}

$db = Database::getInstance();
if (function_exists('initializeSchema')) {
    initializeSchema();
}

// Check and add user_id column to staff table if it doesn't exist (Guarded)
static $staff_schema_checked = false;
if (!$staff_schema_checked) {
    $staff_schema_checked = true;
    try {
        $staff_cols = $db->getTableColumns('staff');
        if (!in_array('user_id', $staff_cols)) {
            $db->exec("ALTER TABLE staff ADD COLUMN user_id INTEGER DEFAULT NULL");
        }
    } catch (Exception $e) {
        // Ignore
    }
}

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_id = $_POST['id'] ?? null;
    $name = $_POST['name'] ?? '';
    $designation = $_POST['designation'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $salary = $_POST['salary'] ?? 0;
    $joining_date = $_POST['joining_date'] ?? null;
    $status = $_POST['status'] ?? 'active';
    $role = $_POST['role'] ?? 'staff';
    $branch_id = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;
    if (!in_array($role, ['staff', 'manager'])) {
        $role = 'staff';
    }
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($staff_id) {
        // Edit
        $curr_staff = $db->fetchOne("SELECT user_id FROM staff WHERE id = ? AND company_id = ?", [$staff_id, $company_id]);
        
        if ($username) {
            $exists = $db->fetchOne("SELECT id FROM users WHERE username = ? AND id != ?", [$username, $curr_staff['user_id'] ?? 0]);
            if ($exists) {
                $error = "Username already taken.";
            }
        }

        if (empty($error)) {
            $user_id = $curr_staff['user_id'] ?? null;
            if ($username) {
                if ($user_id) {
                    // Update user
                    if ($password) {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $db->exec(
                            "UPDATE users SET username=?, password=?, password_raw=?, role=?, fullname=?, email=?, phone=?, status=?, branch_id=? WHERE id=?",
                            [$username, $hashed_password, $password, $role, $name, $email, $phone, $status, $branch_id, $user_id]
                        );
                    } else {
                        $db->exec(
                            "UPDATE users SET username=?, role=?, fullname=?, email=?, phone=?, status=?, branch_id=? WHERE id=?",
                            [$username, $role, $name, $email, $phone, $status, $branch_id, $user_id]
                        );
                    }
                } else {
                    // Insert new user
                    $hashed_password = password_hash($password ?: '123456', PASSWORD_DEFAULT);
                    $db->exec(
                        "INSERT INTO users (company_id, username, password, password_raw, role, fullname, email, phone, status, branch_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [$company_id, $username, $hashed_password, $password ?: '123456', $role, $name, $email, $phone, $status, $branch_id]
                    );
                    $user_id = $db->lastInsertId();
                }
            } else if ($user_id) {
                // Delete user account if username is cleared
                $db->exec("DELETE FROM users WHERE id = ? AND company_id = ?", [$user_id, $company_id]);
                $user_id = null;
            }

            $db->exec(
                "UPDATE staff SET name=?, designation=?, phone=?, email=?, salary=?, joining_date=?, status=?, user_id=?, branch_id=? WHERE id=? AND company_id=?",
                [$name, $designation, $phone, $email, $salary, $joining_date, $status, $user_id, $branch_id, $staff_id, $company_id]
            );
            $success = "Staff member updated successfully!";
            $action = 'list';
        } else {
            $action = 'edit';
            $edit_data = [
                'id' => $staff_id,
                'name' => $name,
                'designation' => $designation,
                'phone' => $phone,
                'email' => $email,
                'salary' => $salary,
                'joining_date' => $joining_date,
                'status' => $status,
                'role' => $role,
                'branch_id' => $branch_id,
                'username' => $username,
                'password_raw' => $password
            ];
        }
    } else {
        // Add
        if ($username) {
            $exists = $db->fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
            if ($exists) {
                $error = "Username already exists.";
            }
        }

        if (empty($error)) {
            $user_id = null;
            if ($username) {
                $hashed_password = password_hash($password ?: '123456', PASSWORD_DEFAULT);
                $db->exec(
                    "INSERT INTO users (company_id, username, password, password_raw, role, fullname, email, phone, status, branch_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$company_id, $username, $hashed_password, $password ?: '123456', $role, $name, $email, $phone, $status, $branch_id]
                );
                $user_id = $db->lastInsertId();
            }

            $db->exec(
                "INSERT INTO staff (company_id, name, designation, phone, email, salary, joining_date, status, user_id, branch_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$company_id, $name, $designation, $phone, $email, $salary, $joining_date, $status, $user_id, $branch_id]
            );
            $success = "Staff member added successfully!";
            $action = 'list';
        } else {
            $action = 'add';
            $edit_data = [
                'name' => $name,
                'designation' => $designation,
                'phone' => $phone,
                'email' => $email,
                'salary' => $salary,
                'joining_date' => $joining_date,
                'status' => $status,
                'role' => $role,
                'username' => $username,
                'password_raw' => $password
            ];
        }
    }
}

// Delete Action
if ($action === 'delete' && isset($_GET['id'])) {
    $staff = $db->fetchOne("SELECT user_id FROM staff WHERE id = ? AND company_id = ?", [$_GET['id'], $company_id]);
    if ($staff && $staff['user_id']) {
        $db->exec("DELETE FROM users WHERE id = ? AND company_id = ?", [$staff['user_id'], $company_id]);
    }
    $db->exec("DELETE FROM staff WHERE id = ? AND company_id = ?", [$_GET['id'], $company_id]);
    $success = "Staff member removed.";
    $action = 'list';
}

// Login As Action
if ($action === 'login_as' && isset($_GET['id'])) {
    $staff = $db->fetchOne("SELECT * FROM staff WHERE id = ? AND company_id = ?", [$_GET['id'], $company_id]);
    if ($staff && $staff['user_id']) {
        $user = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ? AND status = 'active'", [$staff['user_id'], $company_id]);
        if ($user) {
            // Save current company admin session data
            $_SESSION['original_company_user_id'] = $_SESSION['user_id'];
            $_SESSION['original_company_role'] = $_SESSION['role'];
            $_SESSION['original_company_username'] = $_SESSION['username'];

            // Switch to Staff session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = in_array($user['role'], ['company_admin', 'manager', 'staff']) ? 'company_admin' : $user['role'];
            $_SESSION['actual_role'] = $user['role'];
            $_SESSION['username'] = $user['username'];

            $target_dash = function_exists('base_url') ? base_url('company/dashboard') : '../dashboard.php';
            header("Location: " . $target_dash);
            exit;
        } else {
            $error = "Staff user account is inactive or not found.";
        }
    } else {
        $error = "Staff member does not have a login account setup.";
    }
    $action = 'list';
}

// Fetch Staff List
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_sql = $selected_branch_id ? " AND (s.branch_id = " . (int)$selected_branch_id . " OR s.branch_id IS NULL)" : "";
$staff_list = $db->fetchAll("
    SELECT s.*, u.username, b.name as branch_name, b.code as branch_code 
    FROM staff s 
    LEFT JOIN users u ON s.user_id = u.id 
    LEFT JOIN branches b ON b.id = s.branch_id
    WHERE s.company_id = ? {$branch_sql}
    ORDER BY s.id DESC
", [$company_id]);

$branches = $db->fetchAll("SELECT id, name, code FROM branches WHERE company_id = ? AND status = 'active' ORDER BY name ASC", [$company_id]);

// Edit Data
$edit_data = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $edit_data = $db->fetchOne("
        SELECT s.*, u.username, u.password_raw, u.role 
        FROM staff s 
        LEFT JOIN users u ON s.user_id = u.id 
        WHERE s.id = ? AND s.company_id = ?
    ", [$_GET['id'], $company_id]);
}

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $action !== 'login_as') {
    session_write_close(); // Release session lock early for GET page renders
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name']) ?> | Staff Management</title>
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
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 32px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        .hs-hero::before {
            content: '';
            position: absolute;
            top: -50px; right: -50px;
            width: 250px; height: 250px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.15) 0%, transparent 70%);
            border-radius: 50%;
        }
        .hs-hero-left h1 {
            font-size: 26px;
            font-weight: 800;
            color: #ffffff !important;
            margin: 0 0 6px 0;
            letter-spacing: -0.5px;
        }
        .hs-hero-left p {
            font-size: 14px;
            color: #cbd5e1 !important;
            margin: 0;
        }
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
        }
        .hs-hero-badge i {
            color: #a5b4fc !important;
        }

        /* ── Glass Cards ── */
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
            color: #fff;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .glass-panel-header p {
            font-size: 12.5px;
            color: var(--text-muted);
            margin: 4px 0 0 0;
        }
        .glass-panel-body {
            padding: 30px;
        }

        /* ── Form Inputs ── */
        .premium-form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 20px;
        }
        .premium-form-group label {
            font-size: 12px;
            font-weight: 700;
            color: #a5b4fc;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .premium-input-box {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }
        .premium-input-box .input-icon {
            position: absolute;
            left: 16px;
            color: #818cf8;
            font-size: 15px;
            pointer-events: none;
        }
        .premium-input-box input,
        .premium-input-box select {
            width: 100%;
            padding: 12px 16px 12px 48px;
            background: rgba(15, 23, 42, 0.4) !important;
            border: 1.5px solid rgba(99, 102, 241, 0.2) !important;
            border-radius: 14px !important;
            color: #fff !important;
            font-size: 14px;
            outline: none;
            transition: all 0.25s;
        }
        .premium-input-box input:focus,
        .premium-input-box select:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15) !important;
            background: rgba(15, 23, 42, 0.6) !important;
        }

        /* ── Table Styling ── */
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
            color: #e2e8f0;
            vertical-align: middle;
        }

        /* ── Badges ── */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-pill-approved { background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); }
        .status-pill-rejected { background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); }

        /* ── Buttons ── */
        .btn-premium-action {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border: none;
            border-radius: 14px;
            color: white;
            padding: 12px 24px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            text-decoration:none;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.2);
        }
        .btn-premium-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.35);
            background: linear-gradient(135deg, #4338ca 0%, #4f46e5 100%);
        }

        .btn-action-outline {
            background: transparent;
            border: 1px solid var(--glass-border);
            border-radius: 14px;
            color: var(--text-main);
            padding: 12px 24px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            text-decoration:none;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
        }
        .btn-action-outline:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--text-muted);
        }

        .btn-group-hs {
            display: flex;
            gap: 8px;
        }

        /* ── Light Mode / Dark Mode Theme Adaptation ── */
        <?php if ($is_light_mode): ?>
        .glass-panel-header {
            background: #fafafa !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
        }
        .glass-panel-header h3 {
            color: #0f172a !important;
        }
        .glass-panel-header p {
            color: #64748b !important;
        }
        .premium-form-group label {
            color: #4f46e5 !important;
        }
        .premium-input-box .input-icon {
            color: #4f46e5 !important;
        }
        .premium-input-box input,
        .premium-input-box select {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        .premium-input-box input:focus,
        .premium-input-box select:focus {
            background: #ffffff !important;
            border-color: #4f46e5 !important;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15) !important;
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
        <?php else: ?>
        .glass-panel-header {
            background: #0f172a !important;
            border-bottom: 1px solid var(--glass-border) !important;
        }
        .glass-panel-header h3 {
            color: #ffffff !important;
        }
        .glass-panel-header p {
            color: var(--text-muted) !important;
        }
        .premium-form-group label {
            color: #a5b4fc !important;
        }
        .premium-input-box .input-icon {
            color: #818cf8 !important;
        }
        .premium-input-box input,
        .premium-input-box select {
            background: rgba(15, 23, 42, 0.4) !important;
            border: 1.5px solid rgba(99, 102, 241, 0.2) !important;
            color: #ffffff !important;
        }
        .premium-input-box input:focus,
        .premium-input-box select:focus {
            background: rgba(15, 23, 42, 0.6) !important;
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15) !important;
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
        .log-table td strong {
            color: #ffffff !important;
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
        <!-- Hero Section -->
        <div class="hs-hero">
            <div class="hs-hero-left">
                <div class="hs-hero-badge">
                    <i class="fas fa-users-gear"></i> Administration Core
                </div>
                <h1 style="margin-top:12px;">Staff Management</h1>
                <p>Track employee directory, record payroll lists, and monitor clock-in schedules.</p>
            </div>
            <div class="btn-group-hs">
                <a href="attendance.php" class="btn-premium-action" style="background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);"><i class="fas fa-calendar-check"></i> Attendance</a>
                <a href="attendance_report.php" class="btn-premium-action" style="background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);"><i class="fas fa-chart-line"></i> Reports</a>
                <a href="salary.php" class="btn-premium-action" style="background: linear-gradient(135deg, #10b981 0%, #34d399 100%);"><i class="fas fa-wallet"></i> Payroll</a>
            </div>
        </div>

        <!-- Alert Notifications -->
        <?php if ($success): ?>
            <div class="hs-alert hs-alert-success" style="background:rgba(16, 185, 129, 0.08); border:1px solid rgba(16, 185, 129, 0.25); color:#10b981; padding:16px; border-radius:16px; margin-bottom:24px; display:flex; align-items:center; gap:12px;">
                <i class="fas fa-check-circle" style="font-size:18px;"></i>
                <span style="font-weight:600; font-size:14px;"><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="hs-alert hs-alert-error" style="background:rgba(239, 68, 68, 0.08); border:1px solid rgba(239, 68, 68, 0.25); color:#ef4444; padding:16px; border-radius:16px; margin-bottom:24px; display:flex; align-items:center; gap:12px;">
                <i class="fas fa-exclamation-circle" style="font-size:18px;"></i>
                <span style="font-weight:600; font-size:14px;"><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- List View -->
        <?php if ($action === 'list'): ?>
            <div class="glass-panel-wrapper">
                <div class="glass-panel-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h3><i class="fas fa-address-book" style="color:#818cf8;"></i> Employee Directory</h3>
                        <p>Total logged staff members and authorization status</p>
                    </div>
                    <a href="index.php?action=add" class="btn-premium-action">
                        <i class="fas fa-plus"></i> Add Staff
                    </a>
                </div>
                
                <div class="glass-panel-body" style="padding:0;">
                    <div style="overflow-x:auto;">
                        <table class="log-table" style="font-family: 'Inter', -apple-system, sans-serif;">
                            <thead>
                                <tr>
                                    <th style="padding: 18px 24px; font-size: 12px; font-weight: 700; letter-spacing: 0.5px;">NAME</th>
                                    <th style="padding: 18px 24px; font-size: 12px; font-weight: 700; letter-spacing: 0.5px;">DESIGNATION</th>
                                    <th style="padding: 18px 24px; font-size: 12px; font-weight: 700; letter-spacing: 0.5px;">CONTACT DETAILS</th>
                                    <th style="padding: 18px 24px; font-size: 12px; font-weight: 700; letter-spacing: 0.5px;">MONTHLY SALARY</th>
                                    <th style="padding: 18px 24px; font-size: 12px; font-weight: 700; letter-spacing: 0.5px;">JOINED DATE</th>
                                    <th style="padding: 18px 24px; font-size: 12px; font-weight: 700; letter-spacing: 0.5px;">STATUS</th>
                                    <th style="padding: 18px 24px; font-size: 12px; font-weight: 700; letter-spacing: 0.5px; text-align: right;">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($staff_list)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 50px 20px;">
                                            <i class="fas fa-users-slash" style="font-size:26px; display:block; margin-bottom:12px; opacity:0.4;"></i>
                                            No registered staff members found.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($staff_list as $s): ?>
                                    <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.04);">
                                        <td style="padding: 18px 24px;">
                                            <div style="font-size: 15px; font-weight: 700; color: #ffffff; letter-spacing: -0.2px;"><?= htmlspecialchars($s['name']) ?></div>
                                            <div style="font-size: 12px; color: var(--text-muted); margin-top: 3px; font-weight: 500;">ID: #<?= $s['id'] ?></div>
                                        </td>
                                        <td style="padding: 18px 24px;">
                                            <div style="font-size: 14px; font-weight: 600; color: #e2e8f0;"><?= htmlspecialchars($s['designation']) ?></div>
                                            <?php if (!empty($s['username'])): ?>
                                                <div style="font-size: 12px; color: #818cf8; margin-top: 4px; display: inline-flex; align-items: center; gap: 5px; font-weight: 500;">
                                                    <i class="fas fa-user-shield" style="font-size: 11px;"></i> login: <span style="font-weight: 700; color: #a5b4fc;"><?= htmlspecialchars($s['username']) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding: 18px 24px;">
                                            <?php if (!empty($s['phone'])): ?>
                                                <div style="font-size: 13.5px; color: #e2e8f0; font-weight: 500;"><i class="fas fa-phone" style="margin-right: 8px; color: #6366f1; font-size: 12px;"></i><?= htmlspecialchars($s['phone']) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($s['email'])): ?>
                                                <div style="font-size: 12.5px; color: var(--text-muted); margin-top: 3px;"><i class="fas fa-envelope" style="margin-right: 8px; opacity: 0.6; font-size: 12px;"></i><?= htmlspecialchars($s['email']) ?></div>
                                            <?php endif; ?>
                                            <?php if (empty($s['phone']) && empty($s['email'])): ?>
                                                <span style="color: var(--text-muted); font-size: 13px;">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding: 18px 24px;">
                                            <span style="font-size: 15px; font-weight: 700; color: #ffffff;">৳<?= number_format($s['salary'], 2) ?></span>
                                        </td>
                                        <td style="padding: 18px 24px;">
                                            <span style="font-size: 13.5px; color: #cbd5e1; font-weight: 500;"><?= $s['joining_date'] ? date('d M Y', strtotime($s['joining_date'])) : '-' ?></span>
                                        </td>
                                        <td style="padding: 18px 24px;">
                                            <span class="status-pill <?= $s['status'] === 'active' ? 'status-pill-approved' : 'status-pill-rejected' ?>" style="padding: 6px 12px; font-size: 11px; font-weight: 700; border-radius: 8px;">
                                                <?= ucfirst(htmlspecialchars($s['status'])) ?>
                                            </span>
                                        </td>
                                        <td style="padding: 18px 24px;">
                                            <div style="display: flex; gap: 8px; justify-content: flex-end; align-items: center;">
                                                <?php if (!empty($s['username'])): ?>
                                                    <a href="index.php?action=login_as&id=<?= $s['id'] ?>" class="btn-action-sell" style="padding: 7px 14px; font-size: 12px; font-weight: 600; border-radius: 8px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 3px 10px rgba(16, 185, 129, 0.25);" title="Login As Staff">
                                                        <i class="fas fa-sign-in-alt"></i> Login As
                                                    </a>
                                                <?php endif; ?>
                                                <a href="index.php?action=edit&id=<?= $s['id'] ?>" class="btn-action-edit" style="padding: 7px 11px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; background: rgba(255, 255, 255, 0.07); border: 1px solid rgba(255, 255, 255, 0.12); color: #e2e8f0;" title="Edit Staff">
                                                    <i class="fas fa-pen-to-square"></i>
                                                </a>
                                                <a href="index.php?action=delete&id=<?= $s['id'] ?>" class="btn-action-delete" style="padding: 7px 11px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: #ffffff;" onclick="return confirm('Are you sure you want to remove this staff member?')" title="Remove Staff">
                                                    <i class="fas fa-trash-can"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <!-- Add / Edit View -->
        <?php elseif ($action === 'add' || $action === 'edit'): ?>
            <div class="glass-panel-wrapper" style="max-width: 700px; margin: 0 auto;">
                <div class="glass-panel-header">
                    <div>
                        <h3><i class="fas fa-user-pen" style="color:#818cf8;"></i> <?= $action === 'edit' ? 'Edit Staff Member Info' : 'Add New Staff Profile' ?></h3>
                        <p>Set designation details, payroll scales, and control login authorization parameters</p>
                    </div>
                </div>
                
                <div class="glass-panel-body">
                    <form action="index.php?action=<?= $action ?><?= $action === 'edit' ? '&id='.($edit_data['id'] ?? '') : '' ?>" method="POST">
                        <?php if ($action === 'edit' && !empty($edit_data['id'])): ?>
                            <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                        <?php endif; ?>

                        <div class="premium-form-group">
                            <label>Full Name</label>
                            <div class="premium-input-box">
                                <span class="input-icon"><i class="fas fa-circle-user"></i></span>
                                <input type="text" name="name" required placeholder="Enter employee full name" value="<?= htmlspecialchars($edit_data['name'] ?? '') ?>">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <div class="premium-form-group">
                                <label>Designation</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-briefcase"></i></span>
                                    <input type="text" name="designation" placeholder="e.g. Technician" value="<?= htmlspecialchars($edit_data['designation'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="premium-form-group">
                                <label>Assigned Branch</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-code-branch"></i></span>
                                    <select name="branch_id">
                                        <option value="">All Branches (Global Access)</option>
                                        <?php if (!empty($branches)): ?>
                                            <?php foreach ($branches as $b): ?>
                                                <option value="<?= $b['id'] ?>" <?= ($edit_data['branch_id'] ?? '') == $b['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($b['name']) ?> (<?= htmlspecialchars($b['code']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <div class="premium-form-group">
                                <label>Login Role</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-user-shield"></i></span>
                                    <select name="role">
                                        <option value="staff" <?= ($edit_data['role'] ?? '') === 'staff' ? 'selected' : '' ?>>Staff / Technician</option>
                                        <option value="manager" <?= ($edit_data['role'] ?? '') === 'manager' ? 'selected' : '' ?>>Manager</option>
                                    </select>
                                </div>
                            </div>
                            <div class="premium-form-group">
                                <label>Status</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-toggle-on"></i></span>
                                    <select name="status">
                                        <option value="active" <?= ($edit_data['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="inactive" <?= ($edit_data['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <div class="premium-form-group">
                                <label>Phone Number</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-mobile-screen"></i></span>
                                    <input type="text" name="phone" placeholder="017xxxxxxxx" value="<?= htmlspecialchars($edit_data['phone'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="premium-form-group">
                                <label>Email Address</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="email" placeholder="name@domain.com" value="<?= htmlspecialchars($edit_data['email'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; border-top:1px dashed var(--glass-border); padding-top:20px; margin-top:10px;">
                            <div class="premium-form-group">
                                <label>Username (Login Account)</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-shield"></i></span>
                                    <input type="text" name="username" placeholder="Leave empty to disable login" value="<?= htmlspecialchars($edit_data['username'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="premium-form-group">
                                <label>Password (Login Account)</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="password" placeholder="<?= $action === 'edit' ? 'Leave blank to keep current' : 'Enter login password' ?>" value="<?= htmlspecialchars($edit_data['password_raw'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 10px;">
                            <div class="premium-form-group">
                                <label>Monthly Salary (৳)</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-money-bill-wave"></i></span>
                                    <input type="number" step="0.01" name="salary" required placeholder="0.00" value="<?= htmlspecialchars($edit_data['salary'] ?? '0') ?>">
                                </div>
                            </div>
                            <div class="premium-form-group">
                                <label>Joining Date</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-calendar"></i></span>
                                    <input type="date" name="joining_date" value="<?= htmlspecialchars($edit_data['joining_date'] ?? date('Y-m-d')) ?>">
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; gap: 12px; margin-top: 30px;">
                            <button type="submit" class="btn-premium-action">
                                <i class="fas fa-floppy-disk"></i> <?= $action === 'edit' ? 'Update Staff Member' : 'Register Staff Member' ?>
                            </button>
                            <a href="index.php" class="btn-action-outline">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
