<?php
// company/staff/salary.php — Staff Salary & Payroll Management
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$project_root = defined('ROOTPATH') ? ROOTPATH : realpath(__DIR__ . '/../../../../') . '/';

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    header("Location: " . (function_exists('base_url') ? base_url('login') : "../index.php"));
    exit;
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

// Ensure staff_salaries table exists
try {
    $db->exec("CREATE TABLE IF NOT EXISTS staff_salaries (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INT NOT NULL,
        staff_id INT NOT NULL,
        month_year VARCHAR(20) NOT NULL,
        base_salary DECIMAL(10,2) DEFAULT 0.00,
        bonus DECIMAL(10,2) DEFAULT 0.00,
        deductions DECIMAL(10,2) DEFAULT 0.00,
        net_paid DECIMAL(10,2) DEFAULT 0.00,
        payment_method VARCHAR(50) DEFAULT 'Cash',
        payment_date DATE NOT NULL,
        notes TEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} catch (\Throwable $e) {}

$msg_success = '';
$msg_error = '';

// Handle Salary Payment Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_salary'])) {
    $staff_id    = (int)($_POST['staff_id'] ?? 0);
    $month_year  = trim($_POST['month_year'] ?? date('Y-m'));
    $base_salary = (float)($_POST['base_salary'] ?? 0);
    $bonus       = (float)($_POST['bonus'] ?? 0);
    $deductions  = (float)($_POST['deductions'] ?? 0);
    $net_paid    = $base_salary + $bonus - $deductions;
    $method      = trim($_POST['payment_method'] ?? 'Cash');
    $notes       = trim($_POST['notes'] ?? '');
    $pay_date    = $_POST['payment_date'] ?? date('Y-m-d');

    if ($staff_id > 0 && $net_paid > 0) {
        try {
            $db->exec(
                "INSERT INTO staff_salaries (company_id, staff_id, month_year, base_salary, bonus, deductions, net_paid, payment_method, payment_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$company_id, $staff_id, $month_year, $base_salary, $bonus, $deductions, $net_paid, $method, $pay_date, $notes]
            );
            $msg_success = "Salary payment recorded successfully!";
        } catch (\Throwable $e) {
            $msg_error = "Error recording salary: " . $e->getMessage();
        }
    } else {
        $msg_error = "Invalid staff member or payment amount.";
    }
}

// Fetch Staff List
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_sql = $selected_branch_id ? " AND (s.branch_id = " . (int)$selected_branch_id . " OR s.branch_id IS NULL)" : "";
$staff_members = $db->fetchAll("SELECT s.*, b.name as branch_name FROM staff s LEFT JOIN branches b ON b.id = s.branch_id WHERE s.company_id = ? {$branch_sql} ORDER BY s.name ASC", [$company_id]);

// Fetch Recent Salary Payments
$salary_history = $db->fetchAll("
    SELECT ss.*, s.name as staff_name, s.designation 
    FROM staff_salaries ss
    LEFT JOIN staff s ON s.id = ss.staff_id
    WHERE ss.company_id = ?
    ORDER BY ss.payment_date DESC, ss.id DESC LIMIT 50
", [$company_id]);

$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]) ?? [];

$fav_file = ROOTPATH . 'includes/favicon.php';
$side_file = APPPATH . 'Views/company/includes/sidebar.php';
$ha_file = APPPATH . 'Views/company/includes/header_actions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'ISP') ?> | Staff Salary & Payroll</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists($fav_file)) include $fav_file; ?>
    <style>
        .page-header-container { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .dash-card { background: var(--card-bg, rgba(15, 23, 42, 0.75)); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; padding: 24px; margin-bottom: 24px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15); backdrop-filter: blur(16px); }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.75); backdrop-filter: blur(5px); z-index: 99999; justify-content: center; align-items: center; }
        .modal-content { background: #1e293b; padding: 30px; border-radius: 16px; width: 100%; max-width: 550px; border: 1px solid rgba(255,255,255,0.1); }
        .input-group { margin-bottom: 15px; }
        .input-group label { display: block; margin-bottom: 6px; font-size: 12px; font-weight: 700; text-transform: uppercase; color: #94a3b8; }
        .input-field { width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; font-size: 14px; }
    </style>
</head>
<body>
    <?php if (file_exists($side_file)) include $side_file; ?>

    <main class="main-content">
        <div class="page-header-container">
            <div>
                <h2 style="font-size: 24px; font-weight: 800; margin: 0; color: var(--text-main, #f8fafc);">Salary & Payroll 💰</h2>
                <p style="color: var(--text-muted, #94a3b8); font-size: 13px; margin: 4px 0 0 0;">Manage monthly staff salary payments and disbursements.</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <button onclick="openPayModal()" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; border-radius: 10px; padding: 10px 20px; font-size: 13.5px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);">
                    <i class="fas fa-hand-holding-usd"></i> Pay Salary
                </button>
                <a href="<?= function_exists('base_url') ? base_url('company/staff') : 'index.php' ?>" class="btn-cancel" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; text-decoration: none; padding: 10px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-arrow-left"></i> Staff List
                </a>
            </div>
        </div>

        <?php if ($msg_success): ?>
            <div style="padding: 14px 18px; background: rgba(16, 185, 129, 0.15); color: #34d399; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.3); font-weight: 600;">
                <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?= htmlspecialchars($msg_success) ?>
            </div>
        <?php endif; ?>

        <?php if ($msg_error): ?>
            <div style="padding: 14px 18px; background: rgba(239, 68, 68, 0.15); color: #f87171; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.3); font-weight: 600;">
                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= htmlspecialchars($msg_error) ?>
            </div>
        <?php endif; ?>

        <div class="dash-card" style="padding: 0; overflow: hidden;">
            <div style="padding: 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #f8fafc;">Salary Disbursement History</h3>
            </div>

            <table class="data-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: rgba(15, 23, 42, 0.5); border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                        <th style="padding: 14px 20px; text-align: left; font-size: 12px; text-transform: uppercase; color: #94a3b8;">Payment Date</th>
                        <th style="padding: 14px 20px; text-align: left; font-size: 12px; text-transform: uppercase; color: #94a3b8;">Staff Member</th>
                        <th style="padding: 14px 20px; text-align: left; font-size: 12px; text-transform: uppercase; color: #94a3b8;">Month</th>
                        <th style="padding: 14px 20px; text-align: right; font-size: 12px; text-transform: uppercase; color: #94a3b8;">Base Salary</th>
                        <th style="padding: 14px 20px; text-align: right; font-size: 12px; text-transform: uppercase; color: #94a3b8;">Net Paid</th>
                        <th style="padding: 14px 20px; text-align: center; font-size: 12px; text-transform: uppercase; color: #94a3b8;">Method</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($salary_history)): ?>
                        <tr>
                            <td colspan="6" style="padding: 30px; text-align: center; color: #94a3b8;">No salary disbursement history recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($salary_history as $s): ?>
                            <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                                <td style="padding: 14px 20px; color: #cbd5e1;"><?= date('d M, Y', strtotime($s['payment_date'])) ?></td>
                                <td style="padding: 14px 20px; font-weight: 700; color: #f8fafc;">
                                    <?= htmlspecialchars($s['staff_name'] ?? 'Former Staff') ?><br>
                                    <small style="color: #94a3b8; font-weight: 400;"><?= htmlspecialchars($s['designation'] ?? '') ?></small>
                                </td>
                                <td style="padding: 14px 20px; color: #6366f1; font-weight: 600;"><?= date('F Y', strtotime($s['month_year'] . '-01')) ?></td>
                                <td style="padding: 14px 20px; text-align: right; color: #cbd5e1;">BDT <?= number_format((float)$s['base_salary'], 2) ?></td>
                                <td style="padding: 14px 20px; text-align: right; font-weight: 800; color: #34d399;">BDT <?= number_format((float)$s['net_paid'], 2) ?></td>
                                <td style="padding: 14px 20px; text-align: center;">
                                    <span style="background: rgba(99, 102, 241, 0.15); color: #818cf8; padding: 4px 10px; border-radius: 6px; font-weight: 600; font-size: 12px;"><?= htmlspecialchars($s['payment_method']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Pay Salary Modal -->
    <div id="payModal" class="modal">
        <div class="modal-content">
            <h3 style="margin: 0 0 20px 0; color: #34d399; font-size: 18px;">Disburse Staff Salary</h3>
            <form method="POST">
                <input type="hidden" name="pay_salary" value="1">

                <div class="input-group">
                    <label>Select Staff Member</label>
                    <select name="staff_id" id="modal_staff_select" class="input-field" required onchange="updateBaseSalary()">
                        <option value="">-- Choose Staff --</option>
                        <?php foreach ($staff_members as $st): ?>
                            <option value="<?= $st['id'] ?>" data-salary="<?= (float)$st['salary'] ?>">
                                <?= htmlspecialchars($st['name']) ?> (BDT <?= number_format((float)$st['salary'], 2) ?>/mo)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="input-group">
                    <label>Salary Month</label>
                    <input type="month" name="month_year" value="<?= date('Y-m') ?>" class="input-field" required>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="input-group">
                        <label>Base Salary (BDT)</label>
                        <input type="number" step="0.01" name="base_salary" id="modal_base_salary" class="input-field" required oninput="calcNetSalary()">
                    </div>
                    <div class="input-group">
                        <label>Bonus (BDT)</label>
                        <input type="number" step="0.01" name="bonus" id="modal_bonus" value="0.00" class="input-field" oninput="calcNetSalary()">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="input-group">
                        <label>Deductions (BDT)</label>
                        <input type="number" step="0.01" name="deductions" id="modal_deductions" value="0.00" class="input-field" oninput="calcNetSalary()">
                    </div>
                    <div class="input-group">
                        <label>Payment Method</label>
                        <select name="payment_method" class="input-field">
                            <option value="Cash">Cash</option>
                            <option value="bKash">bKash</option>
                            <option value="Nagad">Nagad</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                    </div>
                </div>

                <div class="input-group">
                    <label>Payment Date</label>
                    <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" class="input-field" required>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0; padding: 12px; background: rgba(16, 185, 129, 0.1); border-radius: 8px;">
                    <span style="font-weight: 700; font-size: 13px; color: #94a3b8;">Net Salary Payable:</span>
                    <span id="modal_net_display" style="font-size: 18px; font-weight: 800; color: #34d399;">0.00 BDT</span>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button type="submit" style="flex: 1; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; border-radius: 10px; font-weight: 700; height: 42px; cursor: pointer;">
                        <i class="fas fa-check-circle"></i> Confirm Payment
                    </button>
                    <button type="button" onclick="closePayModal()" style="background: rgba(255,255,255,0.05); color: #94a3b8; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; font-weight: 600; padding: 0 20px; height: 42px; cursor: pointer;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openPayModal() {
            document.getElementById('payModal').style.display = 'flex';
        }
        function closePayModal() {
            document.getElementById('payModal').style.display = 'none';
        }
        function updateBaseSalary() {
            const select = document.getElementById('modal_staff_select');
            const selectedOpt = select.options[select.selectedIndex];
            const salary = selectedOpt ? parseFloat(selectedOpt.getAttribute('data-salary') || 0) : 0;
            document.getElementById('modal_base_salary').value = salary.toFixed(2);
            calcNetSalary();
        }
        function calcNetSalary() {
            const base = parseFloat(document.getElementById('modal_base_salary').value || 0);
            const bonus = parseFloat(document.getElementById('modal_bonus').value || 0);
            const ded = parseFloat(document.getElementById('modal_deductions').value || 0);
            const net = Math.max(0, base + bonus - ded);
            document.getElementById('modal_net_display').innerText = "BDT " + net.toLocaleString(undefined, {minimumFractionDigits: 2});
        }
        window.onclick = function(e) {
            if (e.target == document.getElementById('payModal')) closePayModal();
        }
    </script>
</body>
</html>