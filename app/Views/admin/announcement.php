<?php
// admin/announcement.php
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

if (!class_exists('CSRF')) {
    if (file_exists($project_root . 'includes/csrf.php')) {
        require_once $project_root . 'includes/csrf.php';
    } elseif (file_exists($project_root . 'backup/includes/csrf.php')) {
        require_once $project_root . 'backup/includes/csrf.php';
    } elseif (file_exists(__DIR__ . '/../../includes/csrf.php')) {
        require_once __DIR__ . '/../../includes/csrf.php';
    }
}

$db = Database::getInstance();

$success = '';
$error = '';

// Fetch Current Settings
$ann_status = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'announcement_status'")['setting_value'] ?? 'off';
$ann_text_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'announcement_text'");
$ann_text = $ann_text_row ? $ann_text_row['setting_value'] : null;

// Convert JSON to array
$announcements = [];
$has_setting = ($ann_text_row !== false);

if ($has_setting && !empty($ann_text)) {
    $decoded = json_decode($ann_text, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $announcements = $decoded;
    } else {
        // Fallback for old plain text format
        $lines = array_filter(array_map('trim', explode("\n", $ann_text)));
        foreach ($lines as $line) {
            $announcements[] = [
                'text' => $line,
                'target_type' => 'all',
                'target_company_ids' => []
            ];
        }
    }
}

// Seed 3 demo announcements only if setting does not exist in DB at all
if (!$has_setting) {
    $announcements = [
        [
            'text' => '🔔 Attention: Monthly system maintenance will be conducted this Sunday from 2:00 AM to 4:00 AM. Expect brief downtime.',
            'target_type' => 'all',
            'target_company_ids' => []
        ],
        [
            'text' => '🚀 Exciting news! We have upgraded our core internet gateway routing servers to enhance browsing speed by 30%.',
            'target_type' => 'all',
            'target_company_ids' => []
        ],
        [
            'text' => '💳 Billing Reminder: Please clear outstanding subscription dues before the 5th of this month to avoid auto-disconnection.',
            'target_type' => 'all',
            'target_company_ids' => []
        ]
    ];
    $new_text = json_encode($announcements, JSON_UNESCAPED_UNICODE);
    $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('announcement_text', ?)", [$new_text]);
    
    // Auto turn on the marquee status
    $chk_status = $db->fetchOne("SELECT id FROM settings WHERE setting_key = 'announcement_status'");
    if ($chk_status) {
        $db->exec("UPDATE settings SET setting_value = 'on' WHERE setting_key = 'announcement_status'");
    } else {
        $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('announcement_status', 'on')");
    }
    $ann_status = 'on';
    $ann_text = $new_text;
}

// Fetch all companies for target options
$companies = $db->fetchAll("SELECT id, company_name FROM companies ORDER BY company_name ASC");
$company_map = [];
foreach ($companies as $c) {
    $company_map[$c['id']] = $c['company_name'];
}

// Edit Mode Check
$edit_id = null;
$edit_item = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    if (isset($announcements[$edit_id])) {
        $edit_item = $announcements[$edit_id];
    }
}

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::verifyPost();
    
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
        $ann_status = $_POST['announcement_status'] ?? 'off';
        
        $chk = $db->fetchOne("SELECT id FROM settings WHERE setting_key = 'announcement_status'");
        if ($chk) {
            $db->exec("UPDATE settings SET setting_value = ? WHERE setting_key = 'announcement_status'", [$ann_status]);
        } else {
            $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('announcement_status', ?)", [$ann_status]);
        }
        $success = "Announcement display status updated!";
    } elseif (isset($_POST['action']) && $_POST['action'] === 'add_announcement') {
        $new_ann_text = trim($_POST['new_announcement'] ?? '');
        $target_type = $_POST['target_type'] ?? 'all';
        
        $target_company_ids = [];
        if (isset($_POST['target_company_ids']) && is_array($_POST['target_company_ids'])) {
            foreach ($_POST['target_company_ids'] as $cid) {
                if (!empty($cid)) {
                    $target_company_ids[] = (int)$cid;
                }
            }
        }
        
        if (!empty($new_ann_text)) {
            $new_ann_text = str_replace(["\r", "\n"], " ", $new_ann_text);
            $announcements[] = [
                'text' => $new_ann_text,
                'target_type' => $target_type,
                'target_company_ids' => $target_company_ids
            ];
            $new_text = json_encode($announcements, JSON_UNESCAPED_UNICODE);
            
            $chk = $db->fetchOne("SELECT id FROM settings WHERE setting_key = 'announcement_text'");
            if ($chk) {
                $db->exec("UPDATE settings SET setting_value = ? WHERE setting_key = 'announcement_text'", [$new_text]);
            } else {
                $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('announcement_text', ?)", [$new_text]);
            }
            $success = "New announcement added successfully!";
            $ann_text = $new_text;
        } else {
            $error = "Announcement text cannot be empty.";
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'edit_announcement') {
        $target_index = (int)$_POST['edit_index'];
        $updated_ann_text = trim($_POST['new_announcement'] ?? '');
        $target_type = $_POST['target_type'] ?? 'all';
        
        $target_company_ids = [];
        if (isset($_POST['target_company_ids']) && is_array($_POST['target_company_ids'])) {
            foreach ($_POST['target_company_ids'] as $cid) {
                if (!empty($cid)) {
                    $target_company_ids[] = (int)$cid;
                }
            }
        }
        
        if (isset($announcements[$target_index]) && !empty($updated_ann_text)) {
            $updated_ann_text = str_replace(["\r", "\n"], " ", $updated_ann_text);
            $announcements[$target_index] = [
                'text' => $updated_ann_text,
                'target_type' => $target_type,
                'target_company_ids' => $target_company_ids
            ];
            $new_text = json_encode($announcements, JSON_UNESCAPED_UNICODE);
            $db->exec("UPDATE settings SET setting_value = ? WHERE setting_key = 'announcement_text'", [$new_text]);
            
            $success = "Announcement updated successfully!";
            // Redirect to clear edit state
            header("Location: " . (function_exists('base_url') ? base_url("admin/announcements") : "announcement.php"));
            exit;
        } else {
            $error = "Announcement text cannot be empty.";
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['index'])) {
    $delete_index = (int)$_GET['index'];
    if (isset($announcements[$delete_index])) {
        unset($announcements[$delete_index]);
        // Re-index array
        $announcements = array_values($announcements);
        $new_text = json_encode($announcements, JSON_UNESCAPED_UNICODE);
        $db->exec("UPDATE settings SET setting_value = ? WHERE setting_key = 'announcement_text'", [$new_text]);
        $success = "Announcement removed successfully!";
        // Redirect to clear query params
        header("Location: " . (function_exists('base_url') ? base_url("admin/announcements") : "announcement.php"));
        exit;
    }
}

// Generate the Marquee Preview String
$preview_lines = [];
foreach ($announcements as $item) {
    $text = is_array($item) ? ($item['text'] ?? '') : $item;
    if (!empty($text)) {
        $preview_lines[] = htmlspecialchars($text);
    }
}
$preview_marquee_str = implode(' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <i class="fas fa-star" style="color: #a855f7; font-size: 8px;"></i> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ', $preview_lines);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcement | Super Admin</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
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
        *, *:before, *:after {
            box-sizing: border-box;
        }

        :root {
            --glass-bg: linear-gradient(135deg, rgba(30, 41, 59, 0.5) 0%, rgba(15, 23, 42, 0.75) 100%);
            --glass-border: rgba(255, 255, 255, 0.08);
            --primary: #6366f1;
            --accent: #a855f7;
            --text-muted: #94a3b8;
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

        .table-scroll {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
            width: 100% !important;
        }
        .table-scroll table {
            width: 100% !important;
            min-width: 900px !important;
            border-collapse: collapse !important;
        }
        .table-scroll th, .table-scroll td {
            white-space: nowrap !important;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 80px 15px 15px !important;
            }
            .card-3d {
                padding: 20px !important;
            }
            .btn-3d {
                width: 100% !important;
                text-align: center !important;
            }
            div[style*="justify-content: flex-end"] {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 10px !important;
            }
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

        /* 3D Checkbox Pills */
        .company-pills-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 10px;
            max-height: 150px;
            overflow-y: auto;
            padding: 12px;
            background: rgba(10, 15, 30, 0.5);
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.03);
            box-shadow: inset 0 3px 6px rgba(0, 0, 0, 0.5);
            scrollbar-width: thin;
        }

        .company-pill {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            background: rgba(30, 41, 59, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            color: #94a3b8;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            user-select: none;
            transition: all 0.2s ease;
            box-shadow: 0 3px 5px rgba(0,0,0,0.2), 
                        inset 0 1px 0 rgba(255,255,255,0.05);
        }

        .company-pill:hover {
            transform: translateY(-2px);
            border-color: rgba(99, 102, 241, 0.3);
            color: #fff;
        }

        .hidden-check {
            display: none !important;
        }

        .hidden-check:checked + .company-pill {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.2) 0%, rgba(168, 85, 247, 0.2) 100%);
            border-color: var(--primary);
            color: #fff;
            box-shadow: 0 6px 15px rgba(99, 102, 241, 0.3), 
                        inset 0 1px 0 rgba(255,255,255,0.15);
            transform: translateY(-1px);
        }

        .hidden-check:checked + .company-pill::after {
            content: "\f00c";
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            font-size: 10px;
            color: #34d399;
            text-shadow: 0 0 8px rgba(52, 211, 153, 0.5);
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
                    <form action="<?= function_exists('base_url') ? base_url('admin/announcements') : 'announcement.php' ?>" method="POST" style="margin: 0; display: flex; align-items: center; gap: 10px;">
                        <?= CSRF::tokenField() ?>
                        <input type="hidden" name="action" value="toggle_status">
                        <span style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Show:</span>
                        <label class="switch-3d-sm">
                            <input type="checkbox" name="announcement_status" value="on" <?= $ann_status === 'on' ? 'checked' : '' ?> onchange="this.form.submit()">
                            <span class="slider-3d-sm"></span>
                        </label>
                    </form>
                </div>

                <!-- Input Fields Form -->
                <form action="<?= function_exists('base_url') ? base_url('admin/announcements') : 'announcement.php' ?>" method="POST">
                    <?= CSRF::tokenField() ?>
                    <?php if ($edit_item): ?>
                        <input type="hidden" name="action" value="edit_announcement">
                        <input type="hidden" name="edit_index" value="<?= $edit_id ?>">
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
                            <select name="target_type" id="targetTypeSelect" class="input-field-3d" onchange="toggleCompanySelect()" required style="cursor: pointer; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;utf8,<svg fill=\'%23ffffff\' height=\'24\' viewBox=\'0 0 24 24\' width=\'24\' xmlns=\'http://www.w3.org/2000/svg\'><path d=\'M7 10l5 5 5-5z\'/><path d=\'M0 0h24v24H0z\' fill=\'none\'/></svg>'); background-repeat: no-repeat; background-position: right 15px center;">
                                <option value="all" <?= ($edit_item && $edit_item['target_type'] === 'all') ? 'selected' : '' ?>>All Companies</option>
                                <option value="except" <?= ($edit_item && $edit_item['target_type'] === 'except') ? 'selected' : '' ?>>All Except Selected Companies</option>
                                <option value="only" <?= ($edit_item && $edit_item['target_type'] === 'only') ? 'selected' : '' ?>>Only Selected Companies</option>
                            </select>
                        </div>

                        <?php 
                        $target_cids = [];
                        if ($edit_item) {
                            if (isset($edit_item['target_company_ids']) && is_array($edit_item['target_company_ids'])) {
                                $target_cids = $edit_item['target_company_ids'];
                            } elseif (isset($edit_item['target_company_id']) && !empty($edit_item['target_company_id'])) {
                                $target_cids = [(int)$edit_item['target_company_id']];
                            }
                        }
                        ?>
                        <div id="companySelectWrapper" style="display: <?= ($edit_item && $edit_item['target_type'] !== 'all') ? 'block' : 'none' ?>;">
                            <label id="companySelectLabel" class="form-label" style="font-weight: 700; font-size: 13px; color: #cbd5e1; margin-bottom: 8px;">Select Target Companies</label>
                            <div class="company-pills-grid">
                                <?php foreach ($companies as $c): ?>
                                    <div>
                                        <input type="checkbox" name="target_company_ids[]" id="comp_<?= $c['id'] ?>" value="<?= $c['id'] ?>" class="hidden-check" <?= in_array($c['id'], $target_cids) ? 'checked' : '' ?>>
                                        <label for="comp_<?= $c['id'] ?>" class="company-pill">
                                            <span><?= htmlspecialchars($c['company_name']) ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div style="text-align: right; margin-top: 25px; display: flex; justify-content: flex-end; gap: 10px;">
                        <?php if ($edit_item): ?>
                            <a href="<?= function_exists('base_url') ? base_url('admin/announcements') : 'announcement.php' ?>" class="btn-3d" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); color: #fff; text-decoration: none;">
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
                    <div class="table-scroll" style="border: none; box-shadow: none; background: transparent; padding: 0; margin: 0;">
                        <table style="width: 100%; min-width: 750px;">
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
                                foreach ($announcements as $index => $item): 
                                    $text = is_array($item) ? ($item['text'] ?? '') : $item;
                                    $target_type = is_array($item) ? ($item['target_type'] ?? 'all') : 'all';
                                    
                                    $target_cids = [];
                                    if (is_array($item)) {
                                        if (isset($item['target_company_ids']) && is_array($item['target_company_ids'])) {
                                            $target_cids = $item['target_company_ids'];
                                        } elseif (isset($item['target_company_id']) && !empty($item['target_company_id'])) {
                                            $target_cids = [(int)$item['target_company_id']];
                                        }
                                    }
                                ?>
                                    <tr class="table-row-3d">
                                        <td style="padding: 15px; font-weight: 700; color: var(--primary);"><?= $sl++ ?></td>
                                         <td style="font-weight: 600; font-size: 13.5px; color: #e2e8f0;"><?= htmlspecialchars($text) ?></td>
                                        <td style="padding: 15px;">
                                            <?php if ($target_type === 'all'): ?>
                                                <span class="badge-3d badge-all-3d">All Companies</span>
                                            <?php else: 
                                                $comp_names = [];
                                                foreach ($target_cids as $cid) {
                                                    if (isset($company_map[$cid])) {
                                                        $comp_names[] = $company_map[$cid];
                                                    }
                                                }
                                                $comp_list_str = !empty($comp_names) ? implode(', ', $comp_names) : 'None';
                                            ?>
                                                <?php if ($target_type === 'except'): ?>
                                                    <span class="badge-3d badge-except-3d" title="<?= htmlspecialchars($comp_list_str) ?>">Except: <?= htmlspecialchars($comp_list_str) ?></span>
                                                <?php elseif ($target_type === 'only'): ?>
                                                    <span class="badge-3d badge-only-3d" title="<?= htmlspecialchars($comp_list_str) ?>">Only: <?= htmlspecialchars($comp_list_str) ?></span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: right; padding: 15px; white-space: nowrap;">
                                            <a href="<?= function_exists('base_url') ? base_url('admin/announcements?edit=' . $index) : 'announcement.php?edit=' . $index ?>" class="edit-btn-3d">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="<?= function_exists('base_url') ? base_url('admin/announcements?action=delete&index=' . $index) : 'announcement.php?action=delete&index=' . $index ?>" 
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

    <script>
        function toggleCompanySelect() {
            const select = document.getElementById('targetTypeSelect');
            const wrapper = document.getElementById('companySelectWrapper');
            const label = document.getElementById('companySelectLabel');
            
            if (select.value === 'except' || select.value === 'only') {
                wrapper.style.display = 'block';
                if (select.value === 'except') {
                    label.textContent = "Select Companies to Exclude";
                } else {
                    label.textContent = "Select Companies to Target";
                }
            } else {
                wrapper.style.display = 'none';
            }
        }

        // Instant Navigation Switch for Announcement Page Links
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
