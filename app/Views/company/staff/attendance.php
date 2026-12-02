<?php
// company/staff/attendance.php — Staff Daily Attendance Management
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

// Ensure staff_attendance table exists
try {
    $db->exec("CREATE TABLE IF NOT EXISTS staff_attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INT NOT NULL,
        staff_id INT NOT NULL,
        attendance_date DATE NOT NULL,
        status VARCHAR(20) DEFAULT 'present',
        notes VARCHAR(255) NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_staff_date (company_id, staff_id, attendance_date)
    )");
} catch (\Throwable $e) {}

$date = $_GET['date'] ?? date('Y-m-d');
$msg_success = '';
$msg_error = '';

// Handle Attendance Save Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $att_date = $_POST['attendance_date'] ?? date('Y-m-d');
    $statuses = $_POST['status'] ?? [];
    $notes    = $_POST['notes'] ?? [];

    try {
        $db->beginTransaction();
        foreach ($statuses as $staff_id => $st) {
            $staff_id = (int)$staff_id;
            $note_txt = trim($notes[$staff_id] ?? '');

            $db->exec(
                "INSERT INTO staff_attendance (company_id, staff_id, attendance_date, status, notes) VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE status = VALUES(status), notes = VALUES(notes)",
                [$company_id, $staff_id, $att_date, $st, $note_txt]
            );
        }
        $db->commit();
        $msg_success = "Attendance records for " . date('d M, Y', strtotime($att_date)) . " saved successfully!";
        $date = $att_date;
    } catch (\Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        $msg_error = "Failed to save attendance: " . $e->getMessage();
    }
}

// Fetch Staff List
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_sql = $selected_branch_id ? " AND (s.branch_id = " . (int)$selected_branch_id . " OR s.branch_id IS NULL)" : "";
$staff_members = $db->fetchAll("SELECT s.*, b.name as branch_name FROM staff s LEFT JOIN branches b ON b.id = s.branch_id WHERE s.company_id = ? AND s.status = 'active' {$branch_sql} ORDER BY s.name ASC", [$company_id]);

// Fetch Existing Attendance Records for Target Date
$att_records_raw = $db->fetchAll("SELECT staff_id, status, notes FROM staff_attendance WHERE company_id = ? AND attendance_date = ?", [$company_id, $date]);
$att_map = [];
foreach ($att_records_raw as $r) {
    $att_map[$r['staff_id']] = $r;
}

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
    <title><?= htmlspecialchars($company['company_name'] ?? 'ISP') ?> | Staff Attendance</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists($fav_file)) include $fav_file; ?>
    <style>
        .page-header-container { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .dash-card { background: var(--card-bg, rgba(15, 23, 42, 0.75)); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; padding: 24px; margin-bottom: 24px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15); backdrop-filter: blur(16px); }
        .status-radio-wrap { display: flex; gap: 8px; flex-wrap: wrap; }
        .status-lbl { padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1.5px solid transparent; transition: all 0.2s; display: inline-flex; align-items: center; gap: 5px; }
        .status-lbl-present { background: rgba(16, 185, 129, 0.1); color: #34d399; border-color: rgba(16, 185, 129, 0.2); }
        .status-lbl-absent { background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-color: rgba(239, 68, 68, 0.2); }
        .status-lbl-late { background: rgba(245, 158, 11, 0.1); color: #fbbf24; border-color: rgba(245, 158, 11, 0.2); }
        .status-lbl-leave { background: rgba(99, 102, 241, 0.1); color: #818cf8; border-color: rgba(99, 102, 241, 0.2); }
        input[type="radio"]:checked + .status-lbl-present { background: #10b981; color: white; }
        input[type="radio"]:checked + .status-lbl-absent { background: #ef4444; color: white; }
        input[type="radio"]:checked + .status-lbl-late { background: #f59e0b; color: white; }
        input[type="radio"]:checked + .status-lbl-leave { background: #6366f1; color: white; }
    </style>
</head>
<body>
    <?php if (file_exists($side_file)) include $side_file; ?>

    <main class="main-content">
        <div class="page-header-container">
            <div>
                <h2 style="font-size: 24px; font-weight: 800; margin: 0; color: var(--text-main, #f8fafc);">Staff Attendance 📅</h2>
                <p style="color: var(--text-muted, #94a3b8); font-size: 13px; margin: 4px 0 0 0;">Track daily staff presence, tardiness, and leaves.</p>
            </div>
            <div style="display: flex; gap: 10px; align-items: center;">
                <form method="GET" style="display: flex; gap: 8px; align-items: center;">
                    <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" class="input-field" style="background: rgba(15,23,42,0.6); color: white; padding: 8px 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1);" onchange="this.form.submit()">
                </form>
                <a href="<?= function_exists('base_url') ? base_url('company/staff') : 'index.php' ?>" class="btn-cancel" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; text-decoration: none; padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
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
            <form method="POST">
                <input type="hidden" name="save_attendance" value="1">
                <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($date) ?>">

                <table class="data-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: rgba(15, 23, 42, 0.5); border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                            <th style="padding: 16px 20px; text-align: left; font-size: 12px; text-transform: uppercase; color: #94a3b8;">Staff Member</th>
                            <th style="padding: 16px 20px; text-align: left; font-size: 12px; text-transform: uppercase; color: #94a3b8;">Designation / Branch</th>
                            <th style="padding: 16px 20px; text-align: left; font-size: 12px; text-transform: uppercase; color: #94a3b8;">Attendance Status</th>
                            <th style="padding: 16px 20px; text-align: left; font-size: 12px; text-transform: uppercase; color: #94a3b8;">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($staff_members)): ?>
                            <tr>
                                <td colspan="4" style="padding: 30px; text-align: center; color: #94a3b8;">No active staff members found. Add staff members first.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($staff_members as $st): ?>
                                <?php 
                                    $st_id = $st['id'];
                                    $curr_st = $att_map[$st_id]['status'] ?? 'present';
                                    $curr_note = $att_map[$st_id]['notes'] ?? '';
                                ?>
                                <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                                    <td style="padding: 16px 20px; font-weight: 700; color: #f8fafc;">
                                        <?= htmlspecialchars($st['name']) ?><br>
                                        <small style="color: #94a3b8; font-weight: 400;"><?= htmlspecialchars($st['phone'] ?? 'No phone') ?></small>
                                    </td>
                                    <td style="padding: 16px 20px; color: #cbd5e1;">
                                        <?= htmlspecialchars($st['designation'] ?? 'Staff') ?><br>
                                        <small style="color: #6366f1;"><?= htmlspecialchars($st['branch_name'] ?? 'Global') ?></small>
                                    </td>
                                    <td style="padding: 16px 20px;">
                                        <div class="status-radio-wrap">
                                            <label style="cursor: pointer;">
                                                <input type="radio" name="status[<?= $st_id ?>]" value="present" <?= $curr_st === 'present' ? 'checked' : '' ?> style="display:none;">
                                                <span class="status-lbl status-lbl-present"><i class="fas fa-check"></i> Present</span>
                                            </label>
                                            <label style="cursor: pointer;">
                                                <input type="radio" name="status[<?= $st_id ?>]" value="late" <?= $curr_st === 'late' ? 'checked' : '' ?> style="display:none;">
                                                <span class="status-lbl status-lbl-late"><i class="fas fa-clock"></i> Late</span>
                                            </label>
                                            <label style="cursor: pointer;">
                                                <input type="radio" name="status[<?= $st_id ?>]" value="absent" <?= $curr_st === 'absent' ? 'checked' : '' ?> style="display:none;">
                                                <span class="status-lbl status-lbl-absent"><i class="fas fa-times"></i> Absent</span>
                                            </label>
                                            <label style="cursor: pointer;">
                                                <input type="radio" name="status[<?= $st_id ?>]" value="leave" <?= $curr_st === 'leave' ? 'checked' : '' ?> style="display:none;">
                                                <span class="status-lbl status-lbl-leave"><i class="fas fa-calendar-minus"></i> Leave</span>
                                            </label>
                                        </div>
                                    </td>
                                    <td style="padding: 16px 20px;">
                                        <input type="text" name="notes[<?= $st_id ?>]" value="<?= htmlspecialchars($curr_note) ?>" placeholder="Optional note..." style="background: rgba(15,23,42,0.6); color: white; border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; padding: 6px 10px; font-size: 13px; width: 100%;">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <?php if (!empty($staff_members)): ?>
                    <div style="padding: 20px; text-align: right; background: rgba(15, 23, 42, 0.4);">
                        <button type="submit" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: white; border: none; border-radius: 10px; padding: 12px 28px; font-size: 14px; font-weight: 700; cursor: pointer; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3); display: inline-flex; align-items: center; gap: 8px;">
                            <i class="fas fa-save"></i> Save Attendance Sheet
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </main>
</body>
</html>