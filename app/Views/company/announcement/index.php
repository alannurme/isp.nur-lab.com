<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}

if (!isset($_SESSION['user_logged_in']) || (!in_array($_SESSION['role'], ['company_admin', 'manager']))) {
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

if (!class_exists('CSRF')) {
    if (file_exists($project_root . 'backup/includes/csrf.php')) {
        require_once $project_root . 'backup/includes/csrf.php';
    } elseif (file_exists(__DIR__ . '/../../includes/csrf.php')) {
        require_once __DIR__ . '/../../includes/csrf.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

// Self-healing table check to guarantee existence
static $ann_table_checked = false;
if (!$ann_table_checked) {
    $ann_table_checked = true;
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS company_announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            text TEXT NOT NULL,
            target_type VARCHAR(50) DEFAULT 'all',
            status VARCHAR(10) DEFAULT 'on',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (\Throwable $e) {
        error_log("Inline creation of company_announcements failed: " . $e->getMessage());
    }
}

$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$is_light_mode = $company && in_array($company['panel_bg_color'] ?? '', ['#f8fafc', '#fafafa', '#ffffff']);

$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);
$error = '';

$status_key = "company_announcement_status_" . $company_id;

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (class_exists('CSRF')) {
        CSRF::verifyPost();
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
        $ann_status = $_POST['announcement_status'] ?? 'off';
        
        $chk = $db->fetchOne("SELECT id FROM settings WHERE setting_key = ?", [$status_key]);
        if ($chk) {
            $db->exec("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$ann_status, $status_key]);
        } else {
            $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$status_key, $ann_status]);
        }
        $_SESSION['success'] = "Announcement display status updated!";
        header("Location: " . (function_exists('base_url') ? base_url('company/announcement') : "announcement.php"));
        exit;
    } elseif (isset($_POST['action']) && $_POST['action'] === 'add_announcement') {
        $new_ann_text = trim($_POST['new_announcement'] ?? '');
        $target_type = $_POST['target_type'] ?? 'all';
        
        if (!empty($new_ann_text)) {
            $new_ann_text = str_replace(["\r", "\n"], " ", $new_ann_text);
            $db->exec(
                "INSERT INTO company_announcements (company_id, text, target_type, status) VALUES (?, ?, ?, 'on')",
                [$company_id, $new_ann_text, $target_type]
            );
            $_SESSION['success'] = "New announcement added successfully!";
            header("Location: " . (function_exists('base_url') ? base_url('company/announcement') : "announcement.php"));
            exit;
        } else {
            $error = "Announcement text cannot be empty.";
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'edit_announcement') {
        $target_id = (int)$_POST['edit_id'];
        $updated_ann_text = trim($_POST['new_announcement'] ?? '');
        $target_type = $_POST['target_type'] ?? 'all';
        
        if (!empty($updated_ann_text)) {
            $updated_ann_text = str_replace(["\r", "\n"], " ", $updated_ann_text);
            $db->exec(
                "UPDATE company_announcements SET text = ?, target_type = ? WHERE id = ? AND company_id = ?",
                [$updated_ann_text, $target_type, $target_id, $company_id]
            );
            $_SESSION['success'] = "Announcement updated successfully!";
            header("Location: " . (function_exists('base_url') ? base_url('company/announcement') : "announcement.php"));
            exit;
        } else {
            $error = "Announcement text cannot be empty.";
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    $db->exec("DELETE FROM company_announcements WHERE id = ? AND company_id = ?", [$delete_id, $company_id]);
    $_SESSION['success'] = "Announcement removed successfully!";
    header("Location: " . (function_exists('base_url') ? base_url('company/announcement') : "announcement.php"));
    exit;
}

// Fetch Current Settings
$ann_status = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", [$status_key])['setting_value'] ?? 'off';

// Edit Mode Check
$edit_id = null;
$edit_item = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_item = $db->fetchOne("SELECT * FROM company_announcements WHERE id = ? AND company_id = ?", [$edit_id, $company_id]);
}

// Fetch all company announcements
$announcements = $db->fetchAll("SELECT * FROM company_announcements WHERE company_id = ? ORDER BY id DESC", [$company_id]);

// Generate the Marquee Preview String
$preview_lines = [];
foreach ($announcements as $item) {
    if ($item['status'] === 'on') {
        $preview_lines[] = htmlspecialchars($item['text']);
    }
}
$preview_marquee_str = implode(' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <i class="fas fa-star" style="color: #a855f7; font-size: 8px;"></i> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ', $preview_lines);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements | Admin Panel</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../includes/favicon.php')) {
        include __DIR__ . '/../../includes/favicon.php';
    }
    ?>
    <style>
        *, *:before, *:after {
            box-sizing: border-box;
        }

        :root {
            --glass-bg: var(--card-bg);
            --glass-border: var(--glass-border);
            --primary: #6366f1;
            --accent: #a855f7;
            --text-muted: var(--text-muted);
        }

        .centered-container {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        /* 3D Glass Card style */
        .card-3d {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4), 
                        inset 0 1px 0 rgba(255, 255, 255, 0.1),
                        0 0 25px rgba(99, 102, 241, 0.03);
            transition: all 0.3s ease;
        }

        .card-3d:hover {
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5), 
                        inset 0 1px 0 rgba(255, 255, 255, 0.15);
            border-color: rgba(99, 102, 241, 0.2);
        }

        /* Live Preview Marquee Styling */
        .live-preview-container {
            background: linear-gradient(90deg, rgba(99, 102, 241, 0.12) 0%, rgba(168, 85, 247, 0.12) 100%);
            border: 1px solid rgba(99, 102, 241, 0.2);
            border-radius: 16px;
            padding: 14px 20px;
            overflow: hidden;
            display: flex;
            align-items: center;
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }

        .preview-badge {
            background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
            color: white;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            white-space: nowrap;
            margin-right: 15px;
            z-index: 10;
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3);
        }

        .marquee-content-preview {
            display: inline-block;
            white-space: nowrap;
            padding-left: 50%;
            animation: marquee-anim-preview 90s linear infinite;
            font-size: 13.5px;
            font-weight: 600;
            color: #cbd5e1;
        }

        @keyframes marquee-anim-preview {
            0% { transform: translateX(0); }
            100% { transform: translateX(-100%); }
        }

        .live-preview-container:hover .marquee-content-preview {
            animation-play-state: paused !important;
        }

        /* 3D Input style */
        .input-field-3d {
            box-sizing: border-box;
            width: 100%;
            background: rgba(10, 15, 30, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 13px 16px;
            color: #fff;
            outline: none;
            font-size: 14px;
            transition: all 0.3s;
            box-shadow: inset 0 3px 6px rgba(0, 0, 0, 0.5), 
                        0 1px 0 rgba(255, 255, 255, 0.05);
        }

        .input-field-3d:focus {
            border-color: var(--primary);
            background: rgba(10, 15, 30, 0.8);
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.5), 
                        0 0 15px rgba(99, 102, 241, 0.2);
        }

        /* 3D Button style */
        .btn-3d {
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            border: none;
            border-radius: 12px;
            color: white;
            padding: 12px 28px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 6px 15px rgba(99, 102, 241, 0.25), 
                        inset 0 1px 0 rgba(255, 255, 255, 0.2);
            transform: translateY(0);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-3d:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(99, 102, 241, 0.4), 
                        inset 0 1px 0 rgba(255, 255, 255, 0.3);
        }

        .btn-3d:active {
            transform: translateY(1px);
            box-shadow: 0 3px 8px rgba(99, 102, 241, 0.2);
        }

        /* 3D Tactile Switch Small */
        .switch-3d-sm {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 22px;
        }

        .switch-3d-sm input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider-3d-sm {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #1e293b;
            transition: .4s;
            border-radius: 22px;
            border: 1px solid rgba(255,255,255,0.05);
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.5);
        }

        .slider-3d-sm:before {
            position: absolute;
            content: "";
            height: 14px;
            width: 14px;
            left: 3px;
            bottom: 3px;
            background: linear-gradient(180deg, #fff 0%, #cbd5e1 100%);
            transition: .4s;
            border-radius: 50%;
            box-shadow: 0 2px 4px rgba(0,0,0,0.4);
        }

        input:checked + .slider-3d-sm {
            background-color: rgba(99, 102, 241, 0.25);
            border-color: rgba(99, 102, 241, 0.5);
        }

        input:checked + .slider-3d-sm:before {
            transform: translateX(22px);
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            box-shadow: 0 0 8px var(--primary);
        }

        /* Table 3D hover row */
        .table-row-3d {
            transition: all 0.2s ease;
        }

        .table-row-3d:hover td {
            background: rgba(255, 255, 255, 0.02) !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.3);
        }

        /* 3D Target badges */
        .badge-3d {
            padding: 5px 10px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 11px;
            display: inline-block;
            box-shadow: 0 3px 6px rgba(0,0,0,0.2), inset 0 1px 0 rgba(255,255,255,0.05);
        }

        .badge-all-3d {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #34d399;
        }

        .badge-except-3d {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #fca5a5;
        }

        .badge-only-3d {
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid rgba(99, 102, 241, 0.2);
            color: #a5b4fc;
        }

        /* Action Buttons Flexbox Layout */
        .edit-btn-3d {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 6px !important;
            color: #6366f1 !important;
            font-weight: 700 !important;
            text-decoration: none !important;
            padding: 6px 12px !important;
            border-radius: 8px !important;
            background: rgba(99, 102, 241, 0.08) !important;
            border: 1px solid rgba(99, 102, 241, 0.2) !important;
            transition: all 0.2s ease !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.15) !important;
            margin-right: 8px;
        }

        .edit-btn-3d:hover {
            background: #6366f1 !important;
            color: #fff !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3) !important;
        }

        .delete-btn-3d {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 6px !important;
            color: #ef4444 !important;
            font-weight: 700 !important;
            text-decoration: none !important;
            padding: 6px 12px !important;
            border-radius: 8px !important;
            background: rgba(239, 68, 68, 0.08) !important;
            border: 1px solid rgba(239, 68, 68, 0.2) !important;
            transition: all 0.2s ease !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.15) !important;
        }

        .delete-btn-3d:hover {
            background: #ef4444 !important;
            color: #fff !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.3) !important;
        }

        <?php if ($is_light_mode): ?>
        .input-field-3d {
            background: var(--bg-dark) !important;
            color: var(--text-main) !important;
            border: 1px solid var(--glass-border) !important;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05) !important;
        }
        .input-field-3d:focus {
            background: var(--bg-dark) !important;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05), 0 0 8px rgba(99, 102, 241, 0.2) !important;
        }
        .slider-3d-sm {
            background-color: var(--bg-dark) !important;
            border: 1px solid var(--glass-border) !important;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05) !important;
        }
        .table-row-3d:hover td {
            background: rgba(15, 23, 42, 0.02) !important;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.05) !important;
        }
        .badge-all-3d {
            background: rgba(16, 185, 129, 0.15) !important;
            color: #059669 !important;
        }
        .badge-except-3d {
            background: rgba(220, 38, 38, 0.15) !important;
            color: #dc2626 !important;
        }
        .badge-only-3d {
            background: rgba(79, 70, 229, 0.15) !important;
            color: #4f46e5 !important;
        }
        .card-3d {
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05), inset 0 1px 0 rgba(255, 255, 255, 0.8) !important;
        }
        .card-3d:hover {
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.9) !important;
        }
        .live-preview-container {
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.04), inset 0 1px 0 rgba(255, 255, 255, 0.8) !important;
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
        $side_file = __DIR__ . '/../includes/sidebar.php';
    }
    if (file_exists($side_file)) {
        include $side_file;
    }
    ?>

    <main class="main-content">
        <div class="centered-container">

            <!-- Live Preview Marquee Bar -->
            <?php if (!empty($preview_lines)): ?>
                <div class="live-preview-container">
                    <div class="preview-badge">
                        <i class="fas fa-eye"></i> LIVE PREVIEW
                    </div>
                    <div style="overflow: hidden; width: 100%; display: flex; align-items: center;">
                        <div class="marquee-content-preview">
                            <?= $preview_marquee_str ?>
                        </div>
                    </div>
                    <?php if ($ann_status !== 'on'): ?>
                        <div style="background: rgba(239, 68, 68, 0.9); color: white; padding: 4px 8px; border-radius: 5px; font-size: 9px; font-weight: 800; text-transform: uppercase; margin-left: 10px; white-space: nowrap;">
                            OFF
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div style="background: rgba(16, 185, 129, 0.1); color: #34d399; padding: 14px; border-radius: 12px; border: 1px solid rgba(16, 185, 129, 0.2); box-shadow: 0 8px 16px rgba(16, 185, 129, 0.05);">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div style="background: rgba(239, 68, 68, 0.1); color: #fca5a5; padding: 14px; border-radius: 12px; border: 1px solid rgba(239, 68, 68, 0.2); box-shadow: 0 8px 16px rgba(239, 68, 68, 0.05);">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Configuration Card -->
            <div class="card-3d">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 25px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); padding: 0 5px 15px 5px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-edit" style="font-size: 20px; color: var(--primary);"></i>
                        <h3 style="font-size: 16px; font-weight: 700; color: #fff; margin: 0;"><?= $edit_item ? 'Edit Announcement' : 'Add Announcement' ?></h3>
                    </div>
                    <!-- Toggle switch on the top right corner -->
                    <form action="<?= base_url('company/announcement') ?>" method="POST" style="margin: 0; display: flex; align-items: center; gap: 10px;">
                        <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                        <input type="hidden" name="action" value="toggle_status">
                        <span style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Show:</span>
                        <label class="switch-3d-sm">
                            <input type="checkbox" name="announcement_status" value="on" <?= $ann_status === 'on' ? 'checked' : '' ?> onchange="this.form.submit()">
                            <span class="slider-3d-sm"></span>
                        </label>
                    </form>
                </div>

                <!-- Input Fields Form -->
                <form action="<?= base_url('company/announcement') ?>" method="POST">
                    <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                    <?php if ($edit_item): ?>
                        <input type="hidden" name="action" value="edit_announcement">
                        <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
                    <?php else: ?>
                        <input type="hidden" name="action" value="add_announcement">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label class="form-label" style="font-weight: 700; font-size: 13px; color: #cbd5e1; margin-bottom: 8px;">Announcement Content</label>
                        <input type="text" name="new_announcement" class="input-field-3d" placeholder="Type notice content here..." value="<?= $edit_item ? htmlspecialchars($edit_item['text']) : '' ?>" required>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr; gap: 20px; margin-top: 20px;">
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 13px; color: #cbd5e1; margin-bottom: 8px;">Target Audience</label>
                            <select name="target_type" class="input-field-3d" required style="cursor: pointer; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;utf8,<svg fill=\'%23ffffff\' height=\'24\' viewBox=\'0 0 24 24\' width=\'24\' xmlns=\'http://www.w3.org/2000/svg\'><path d=\'M7 10l5 5 5-5z\'/><path d=\'M0 0h24v24H0z\' fill=\'none\'/></svg>'); background-repeat: no-repeat; background-position: right 15px center;">
                                <option value="all" <?= ($edit_item && $edit_item['target_type'] === 'all') ? 'selected' : '' ?>>All Users (Resellers + Customers)</option>
                                <option value="reseller" <?= ($edit_item && $edit_item['target_type'] === 'reseller') ? 'selected' : '' ?>>Resellers Only</option>
                                <option value="customer" <?= ($edit_item && $edit_item['target_type'] === 'customer') ? 'selected' : '' ?>>Customers Only</option>
                            </select>
                        </div>
                    </div>

                    <div style="text-align: right; margin-top: 25px; display: flex; justify-content: flex-end; gap: 10px;">
                        <?php if ($edit_item): ?>
                            <a href="<?= base_url('company/announcement') ?>" class="btn-3d" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); color: #fff; text-decoration: none;">
                                Cancel Edit
                            </a>
                            <button type="submit" class="btn-3d" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); box-shadow: 0 6px 15px rgba(16, 185, 129, 0.25);">
                                <i class="fas fa-check"></i> Update Announcement
                            </button>
                        <?php else: ?>
                            <button type="submit" class="btn-3d">
                                <i class="fas fa-plus"></i> Save & Publish Notice
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- List Card -->
            <div class="card-3d" style="padding: 0; overflow: hidden;">
                <div style="padding: 20px 25px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); display: flex; align-items: center; gap: 10px; background: rgba(0,0,0,0.15);">
                    <i class="fas fa-list" style="font-size: 18px; color: var(--accent);"></i>
                    <h3 style="font-size: 16px; font-weight: 700; color: #fff; margin: 0;">Active Announcements List</h3>
                </div>

                <?php if (empty($announcements)): ?>
                    <div style="padding: 40px; text-align: center; color: var(--text-muted); font-size: 13px;">
                        <i class="fas fa-bullhorn" style="font-size: 28px; display: block; margin-bottom: 10px; opacity: 0.3;"></i>
                        No active announcements found. Save one above to display it.
                    </div>
                <?php else: ?>
                    <div class="table-container" style="border: none; box-shadow: none; background: transparent; padding: 0; margin: 0; overflow-x: auto;">
                        <table style="width: 100%;">
                            <thead>
                                <tr>
                                    <th style="width: 60px; padding: 15px; font-weight: 800; font-size: 11px; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">SL</th>
                                    <th style="padding: 15px; font-weight: 800; font-size: 11px; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Content</th>
                                    <th style="width: 250px; padding: 15px; font-weight: 800; font-size: 11px; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Target</th>
                                    <th style="width: 200px; text-align: right; padding: 15px; font-weight: 800; font-size: 11px; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $sl = 1;
                                foreach ($announcements as $item): 
                                    $text = $item['text'];
                                    $target_type = $item['target_type'];
                                ?>
                                    <tr class="table-row-3d">
                                        <td style="padding: 15px; font-weight: 700; color: var(--primary);"><?= $sl++ ?></td>
                                        <td style="font-weight: 600; font-size: 13.5px; color: #e2e8f0; white-space: normal; word-break: break-word;"><?= htmlspecialchars($text) ?></td>
                                        <td style="padding: 15px;">
                                            <?php if ($target_type === 'all'): ?>
                                                <span class="badge-3d badge-all-3d">All Users</span>
                                            <?php elseif ($target_type === 'reseller'): ?>
                                                <span class="badge-3d badge-only-3d">Resellers Only</span>
                                            <?php elseif ($target_type === 'customer'): ?>
                                                <span class="badge-3d badge-except-3d">Customers Only</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: right; padding: 15px; white-space: nowrap;">
                                            <a href="<?= base_url('company/announcement?edit=' . $item['id']) ?>" class="edit-btn-3d">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="<?= base_url('company/announcement?action=delete&id=' . $item['id']) ?>" 
                                               class="delete-btn-3d"
                                               onclick="return confirm('Are you sure you want to delete this announcement?')">
                                                <i class="fas fa-trash-alt"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>