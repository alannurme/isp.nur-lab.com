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
    $db_file = defined('ROOTPATH') ? ROOTPATH . 'includes/db.php' : __DIR__ . '/../../../includes/db.php';
    if (file_exists($db_file)) {
        require_once $db_file;
    }
}

if (file_exists($project_root . 'backup/company/includes/subscription_check.php')) {
    require_once $project_root . 'backup/company/includes/subscription_check.php';
} elseif (file_exists(__DIR__ . '/../includes/subscription_check.php')) {
    require_once __DIR__ . '/../includes/subscription_check.php';
}

$db = Database::getInstance();

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings ? $settings['setting_value'] : 'NUR LAB ISP';

$filter = $_GET['filter'] ?? 'month';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$selected_category = $_GET['category_id'] ?? '';

if ($filter === 'today') {
    $start_date = $end_date = date('Y-m-d');
} elseif ($filter === 'yesterday') {
    $start_date = $end_date = date('Y-m-d', strtotime('yesterday'));
} elseif ($filter === 'month') {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-t');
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

$where_clause = "AND expense_date >= ? AND expense_date <= ?";
$params = [$company_id, $start_date . " 00:00:00", $end_date . " 23:59:59"];

if ($selected_category !== '') {
    $where_clause .= " AND category_id = ?";
    $params[] = $selected_category;
}

$success = '';
$error = '';

// Handle Category Addition
if (isset($_POST['action']) && $_POST['action'] === 'add_category') {
    $cat_name = $_POST['cat_name'] ?? '';
    if (!empty($cat_name)) {
        try {
            $db->exec("INSERT INTO expense_categories (company_id, name) VALUES (?, ?)", [$company_id, $cat_name]);
            $success = "Category added successfully!";
        } catch (Exception $e) {
            $error = "Error adding category: " . $e->getMessage();
        }
    }
}

// Handle Expense Addition
if (isset($_POST['action']) && $_POST['action'] === 'add_expense') {
    $amount = $_POST['amount'] ?? 0;
    $cat_id = (isset($_POST['category_id']) && $_POST['category_id'] !== '') ? $_POST['category_id'] : null;
    $desc = $_POST['description'] ?? '';
    $date = $_POST['expense_date'] ?? date('Y-m-d');

    if ($amount > 0) {
        try {
            $db->exec("INSERT INTO expenses (company_id, category_id, amount, description, expense_date) VALUES (?, ?, ?, ?, ?)", 
                [$company_id, $cat_id, $amount, $desc, $date]);
            $success = "Expense recorded successfully!";
        } catch (Exception $e) {
            $error = "Error recording expense: " . $e->getMessage();
        }
    } else {
        $error = "Amount must be greater than zero.";
    }
}

// Handle Expense Update
if (isset($_POST['action']) && $_POST['action'] === 'edit_expense') {
    $exp_id = $_POST['expense_id'] ?? null;
    $amount = (float)($_POST['amount'] ?? 0);
    $cat_id = (isset($_POST['category_id']) && $_POST['category_id'] !== '') ? $_POST['category_id'] : null;
    $desc = $_POST['description'] ?? '';
    $date = $_POST['expense_date'] ?? date('Y-m-d');

    if ($exp_id && $amount > 0) {
        try {
            $old_record = $db->fetchOne("SELECT amount FROM expenses WHERE id = ? AND company_id = ?", [$exp_id, $company_id]);
            if ($old_record) {
                $old_amount = (float)$old_record['amount'];
                
                $db->beginTransaction();
                
                $db->exec("UPDATE expenses SET category_id = ?, amount = ?, description = ?, expense_date = ? WHERE id = ? AND company_id = ?", 
                    [$cat_id, $amount, $desc, $date, $exp_id, $company_id]);
                
                if ($old_amount !== $amount) {
                    $changed_by = $_SESSION['username'] ?? 'unknown';
                    $role = $_SESSION['actual_role'] ?? 'staff';
                    $db->exec("INSERT INTO amount_change_history (company_id, type, record_id, old_amount, new_amount, changed_by_username, changed_by_role) VALUES (?, 'expense', ?, ?, ?, ?, ?)",
                        [$company_id, $exp_id, $old_amount, $amount, $changed_by, $role]);
                }
                
                $db->commit();
                $success = "Expense updated successfully!";
            } else {
                $error = "Expense record not found.";
            }
        } catch (Exception $e) {
            if ($db->getPdo()->inTransaction()) {
                $db->rollBack();
            }
            $error = "Error updating expense: " . $e->getMessage();
        }
    } else {
        $error = "Invalid expense ID or amount.";
    }
}

// Handle Delete
if (isset($_GET['delete_expense'])) {
    $id = $_GET['delete_expense'];
    $db->exec("DELETE FROM expenses WHERE id = ? AND company_id = ?", [$id, $company_id]);
    header("Location: " . (function_exists('base_url') ? base_url('company/billing/expenses') : 'expenses.php'));
    exit;
}

// Fetch Data
$categories = $db->fetchAll("SELECT * FROM expense_categories WHERE company_id = ? ORDER BY name ASC", [$company_id]);
$expenses = $db->fetchAll("
    SELECT e.*, c.name as category_name 
    FROM expenses e 
    LEFT JOIN expense_categories c ON e.category_id = c.id 
    WHERE e.company_id = ? $where_clause 
    ORDER BY e.expense_date DESC, e.id DESC 
", $params);

// Fetch change history
$history_records = $db->fetchAll("
    SELECT * 
    FROM amount_change_history 
    WHERE company_id = ? AND type = 'expense' 
    ORDER BY changed_at DESC
", [$company_id]);
$expenses_history = [];
foreach ($history_records as $hr) {
    $expenses_history[$hr['record_id']][] = $hr;
}

// Summary Stats for selected range
$range_expense = $db->fetchOne("SELECT SUM(amount) as total FROM expenses WHERE company_id = ? $where_clause", $params)['total'] ?? 0;

// Stats for overview (these will also respect category if selected)
$today_params = [$company_id];
$month_params = [$company_id];
$cat_condition = "";
if ($selected_category !== '') {
    $cat_condition = " AND category_id = ?";
    $today_params[] = $selected_category;
    $month_params[] = $selected_category;
}

$today_expense = $db->fetchOne("SELECT SUM(amount) as total FROM expenses WHERE company_id = ? AND expense_date >= CURDATE() $cat_condition", $today_params)['total'] ?? 0;
$month_expense = $db->fetchOne("SELECT SUM(amount) as total FROM expenses WHERE company_id = ? AND expense_date >= DATE_FORMAT(NOW(), '%Y-%m-01 00:00:00') $cat_condition", $month_params)['total'] ?? 0;

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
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
    <title>Expense Management | <?= htmlspecialchars($site_name) ?></title>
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
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 12px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            color: #fca5a5 !important;
            display: flex;
            align-items: center;
            gap: 8px;
            width: fit-content;
        }
        .hs-hero-badge i {
            color: #fca5a5 !important;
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
            padding: 20px 24px;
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
            padding: 14px 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #fca5a5;
            background: rgba(15, 23, 42, 0.4);
            border-bottom: 1px solid var(--glass-border);
            text-align: left;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            transition: background 0.2s;
        }
        .log-table tbody tr:hover {
            background: rgba(239, 68, 68, 0.04);
        }
        .log-table td {
            padding: 14px 20px;
            font-size: 13.5px;
            color: #cbd5e1;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            transition: transform 0.25s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .stat-title {
            font-size: 12px;
            font-weight: 700;
            color: #fca5a5;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .stat-value {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #fff;
        }

        .flex-container {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 24px;
            align-items: start;
        }
        @media(max-width: 991px) {
            .flex-container {
                grid-template-columns: 1fr;
            }
        }
        
        .form-section {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            padding: 24px;
            border-radius: 24px;
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }
        .modal-body {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            padding: 30px;
            border-radius: 24px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .filter-btn {
            background: #ffffff !important;
            border: 1px solid rgba(239, 68, 68, 0.2) !important;
            color: #64748b !important;
        }
        .filter-btn.active, .filter-btn:hover {
            background: #ef4444 !important;
            color: white !important;
            border-color: #ef4444 !important;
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
            background: rgba(239, 68, 68, 0.06) !important;
            color: #ef4444 !important;
            border-bottom: 1px solid rgba(239, 68, 68, 0.12) !important;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(0, 0, 0, 0.05) !important;
        }
        .log-table tbody tr:hover {
            background: rgba(239, 68, 68, 0.03) !important;
        }
        .log-table td {
            color: #334155 !important;
        }
        .log-table td strong {
            color: #0f172a !important;
        }
        .stat-card {
            background: #ffffff !important;
            border: 1px solid rgba(239, 68, 68, 0.15) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03) !important;
        }
        .stat-title {
            color: #ef4444 !important;
        }
        .stat-value {
            color: #0f172a !important;
        }
        .form-section {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .modal-body {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
            color: #0f172a !important;
        }
        .input-field {
            background: #ffffff !important;
            border: 1.5px solid rgba(239, 68, 68, 0.3) !important;
            color: #0f172a !important;
        }
        <?php else: ?>
        .filter-btn {
            color: var(--text-muted) !important;
            background: rgba(15, 23, 42, 0.3) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .filter-btn.active, .filter-btn:hover {
            background: #ef4444 !important;
            color: white !important;
            border-color: #ef4444 !important;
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
            color: #fca5a5 !important;
            border-bottom: 1px solid var(--glass-border) !important;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.03) !important;
        }
        .log-table tbody tr:hover {
            background: rgba(239, 68, 68, 0.04) !important;
        }
        .log-table td {
            color: #cbd5e1 !important;
        }
        .stat-card {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .stat-title {
            color: #fca5a5 !important;
        }
        .stat-value {
            color: #ffffff !important;
        }
        .form-section {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .modal-body {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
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
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Expense Management <span style="font-size:12px; color:var(--text-muted); font-weight:normal;">(PHP Time: <?= date('Y-m-d H:i:s') ?> | DB Time: <?= $db->fetchOne("SELECT NOW() as now")['now'] ?>)</span></h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Track and categorize your operational costs, bandwidth billing, server costs, and office rent.</p>
            </div>
            <div style="display: flex; flex-direction: column; gap: 10px; align-items: flex-end;">
                <div style="display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
                    <a href="?filter=today&category_id=<?= $selected_category ?>" class="filter-btn <?= $filter === 'today' ? 'active' : '' ?>">Today</a>
                    <a href="?filter=yesterday&category_id=<?= $selected_category ?>" class="filter-btn <?= $filter === 'yesterday' ? 'active' : '' ?>">Yesterday</a>
                    <a href="?filter=month&category_id=<?= $selected_category ?>" class="filter-btn <?= $filter === 'month' ? 'active' : '' ?>">This Month</a>
                    <a href="?filter=year&category_id=<?= $selected_category ?>" class="filter-btn <?= $filter === 'year' ? 'active' : '' ?>">This Year</a>
                    <a href="?filter=prev_year&category_id=<?= $selected_category ?>" class="filter-btn <?= $filter === 'prev_year' ? 'active' : '' ?>">Last Year</a>
                    <a href="?filter=all&category_id=<?= $selected_category ?>" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">All Time</a>
                </div>
                <form action="" method="GET" style="display: flex; gap: 8px; align-items: center; background: rgba(239, 68, 68, 0.04); padding: 8px; border-radius: 12px; border: 1px solid var(--glass-border); flex-wrap: wrap;">
                    <input type="hidden" name="filter" value="custom">
                    <select name="category_id" class="input-field" style="width: 140px; padding: 4px 8px; font-size: 12px; height: 32px; border-radius:8px;">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $selected_category == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" name="start_date" value="<?= $start_date ?>" class="input-field" style="width: 130px; padding: 4px 8px; font-size: 12px; height: 32px; border-radius:8px;">
                    <span style="color: var(--text-muted); font-size: 12px;">to</span>
                    <input type="date" name="end_date" value="<?= $end_date ?>" class="input-field" style="width: 130px; padding: 4px 8px; font-size: 12px; height: 32px; border-radius:8px;">
                    <button type="submit" class="filter-btn active" style="padding: 4px 12px; height: 32px; border: none; cursor: pointer; border-radius:8px;">Apply Filter</button>
                </form>
            </div>
        </header>

        <?php if ($success): ?>
            <div style="padding: 12px 20px; background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2); font-weight:600; font-size:13.5px;">
                <i class="fas fa-check-circle" style="margin-right:6px;"></i><?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="padding: 12px 20px; background: rgba(239, 68, 68, 0.1); color: #ef4444; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2); font-weight:600; font-size:13.5px;">
                <i class="fas fa-times-circle" style="margin-right:6px;"></i><?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Stats Overview -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; margin-bottom: 30px;">
            <div class="stat-card" style="border-top: 4px solid #ef4444; background: rgba(239, 68, 68, 0.03);">
                <div class="stat-title">Expenses in Selected Range</div>
                <div class="stat-value" style="color: #ef4444;">৳ <?= number_format($range_expense, 2) ?></div>
            </div>
            <div class="stat-card" style="border-top: 4px solid #f59e0b; background: rgba(245, 158, 11, 0.03);">
                <div class="stat-title">Expenses Today</div>
                <div class="stat-value" style="color: #f59e0b;">৳ <?= number_format($today_expense, 2) ?></div>
            </div>
            <div class="stat-card" style="border-top: 4px solid #3b82f6; background: rgba(59, 130, 246, 0.03);">
                <div class="stat-title">Expenses This Month</div>
                <div class="stat-value" style="color: #3b82f6;">৳ <?= number_format($month_expense, 2) ?></div>
            </div>
        </div>

        <div class="flex-container">
            <!-- Record Form Panel -->
            <div class="form-section">
                <h3 style="margin: 0 0 20px 0; font-size: 18px; font-weight:700;"><i class="fas fa-minus-circle" style="color:#ef4444; margin-right:8px;"></i>Record New Expense</h3>
                <form action="" method="POST" style="display:flex; flex-direction:column; gap:16px;">
                    <input type="hidden" name="action" value="add_expense">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Amount (৳)</label>
                        <input type="number" step="0.01" name="amount" class="input-field" required style="border-radius:10px;">
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Category</label>
                        <select name="category_id" class="input-field" style="border-radius:10px;">
                            <option value="">No Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Date</label>
                        <input type="date" name="expense_date" class="input-field" value="<?= date('Y-m-d') ?>" required style="border-radius:10px;">
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Description</label>
                        <textarea name="description" class="input-field" style="height: 80px; border-radius:10px; padding: 10px;" placeholder="Details of expense (e.g., Office rent, Electricity bill)"></textarea>
                    </div>
                    <button type="submit" class="login-btn" style="background: #ef4444; border:none; color:white; border-radius:10px; font-weight:700; height:42px;">Save Expense</button>
                </form>

                <hr style="border: 0; border-top: 1px solid var(--glass-border); margin: 30px 0;">

                <h3 style="margin: 0 0 15px 0; font-size: 16px; font-weight:700;"><i class="fas fa-tags" style="color:#ef4444; margin-right:8px;"></i>Manage Categories</h3>
                <form action="" method="POST" style="display: flex; gap: 10px; margin-bottom:15px;">
                    <input type="hidden" name="action" value="add_category">
                    <input type="text" name="cat_name" class="input-field" placeholder="e.g. Bandwidth, Electricity" required style="border-radius:10px;">
                    <button type="submit" class="login-btn" style="width: auto; padding: 0 20px; background: #ef4444; border:none; color:white; border-radius:10px; font-weight:700;">Add</button>
                </form>
                <div style="display:flex; flex-wrap:wrap; gap:6px;">
                    <?php foreach ($categories as $cat): ?>
                        <span style="display: inline-block; padding: 6px 12px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 8px; font-size: 11.5px; font-weight:600;">
                            <?= htmlspecialchars($cat['name']) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- List Panel -->
            <div class="glass-panel-wrapper">
                <div class="glass-panel-header">
                    <h3><i class="fas fa-list-ul" style="color:#fca5a5; margin-right:8px;"></i>Recent Expenses</h3>
                </div>
                <div style="overflow-x: auto;">
                    <table class="log-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($expenses) > 0): ?>
                                <?php foreach ($expenses as $e): ?>
                                    <tr>
                                        <td><strong><?= date('M d, Y', strtotime($e['expense_date'])) ?></strong></td>
                                        <td>
                                            <span class="status-badge" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 4px 8px; border-radius: 6px; font-size: 11.5px; font-weight:700; border:1px solid rgba(239,68,68,0.15);">
                                                <?= htmlspecialchars($e['category_name'] ?? 'Uncategorized') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="max-width: 250px; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;" title="<?= htmlspecialchars($e['description']) ?>">
                                                <?= htmlspecialchars($e['description']) ?>
                                            </div>
                                            <?php if (isset($expenses_history[$e['id']])): ?>
                                                <div style="margin-top: 6px; font-size: 11px; background: rgba(245, 158, 11, 0.05); border-left: 2px solid #f59e0b; padding: 4px 8px; border-radius: 4px; display: block; width: max-content; max-width: 100%; text-align: left;">
                                                    <div style="font-weight: 700; color: #f59e0b; margin-bottom: 2px;">
                                                        <i class="fas fa-history" style="margin-right: 4px;"></i>Amount Edit History
                                                    </div>
                                                    <?php foreach ($expenses_history[$e['id']] as $hist): ?>
                                                        <div style="color: var(--text-muted); line-height: 1.4;">
                                                            ৳<?= number_format($hist['old_amount'], 2) ?> &rarr; ৳<?= number_format($hist['new_amount'], 2) ?> 
                                                            by <span style="color: var(--text-main); font-weight:600;"><?= htmlspecialchars($hist['changed_by_username']) ?></span> (<?= htmlspecialchars($hist['changed_by_role']) ?>) 
                                                            on <?= date('Y-m-d H:i', strtotime($hist['changed_at'])) ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong style="color: #ef4444;">৳ <?= number_format($e['amount'], 2) ?></strong></td>
                                        <td style="text-align: right;">
                                            <div style="display: inline-flex; gap: 12px; justify-content: flex-end;">
                                                <a href="javascript:void(0)" 
                                                   onclick='openEditModal(<?= json_encode($e) ?>)' 
                                                   style="color: #ef4444; font-size: 14px;" title="Edit">
                                                    <i class="fas fa-pencil"></i>
                                                </a>
                                                <a href="?delete_expense=<?= $e['id'] ?>" style="color: #ef4444; font-size: 14px;" onclick="return confirm('Delete this expense?');" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                        <i class="fas fa-hand-holding-dollar" style="font-size: 26px; display:block; margin-bottom:10px; opacity:0.3;"></i>
                                        No expenses recorded yet for the selected filter.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit Expense Modal -->
    <div id="editModal" class="modal-overlay">
        <div class="modal-body">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="font-size: 20px; font-weight: 700;"><i class="fas fa-pencil" style="color:#ef4444; margin-right:8px;"></i>Edit Expense</h3>
                <button onclick="closeEditModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer;"><i class="fa fa-times" style="font-size: 20px;"></i></button>
            </div>
            <form action="" method="POST" style="display:flex; flex-direction:column; gap:16px;">
                <input type="hidden" name="action" value="edit_expense">
                <input type="hidden" name="expense_id" id="edit_id">
                
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <label style="font-size:12px; font-weight:600;">Amount (৳)</label>
                    <input type="number" step="0.01" name="amount" id="edit_amount" class="input-field" required style="border-radius:10px;">
                </div>
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <label style="font-size:12px; font-weight:600;">Category</label>
                    <select name="category_id" id="edit_category_id" class="input-field" style="border-radius:10px;">
                        <option value="">No Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <label style="font-size:12px; font-weight:600;">Date</label>
                    <input type="date" name="expense_date" id="edit_date" class="input-field" required style="border-radius:10px;">
                </div>
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <label style="font-size:12px; font-weight:600;">Description</label>
                    <textarea name="description" id="edit_description" class="input-field" style="height: 100px; border-radius:10px; padding:10px;"></textarea>
                </div>
                <button type="submit" class="login-btn" style="background: #ef4444; border:none; color:white; font-weight:700; border-radius:10px; height:42px;">Update Expense</button>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(expense) {
            document.getElementById('edit_id').value = expense.id;
            document.getElementById('edit_amount').value = expense.amount;
            document.getElementById('edit_category_id').value = expense.category_id || "";
            document.getElementById('edit_date').value = expense.expense_date;
            document.getElementById('edit_description').value = expense.description;
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // Close when clicking outside center
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>
