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

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

$success_msg = $_SESSION['success'] ?? "";
unset($_SESSION['success']);
$error_msg = $_SESSION['error'] ?? "";
unset($_SESSION['error']);

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (class_exists('CSRF')) {
        CSRF::verifyPost();
    }
    $pwa_name = $_POST['pwa_name'] ?? '';
    $pwa_short_name = $_POST['pwa_short_name'] ?? '';
    $pwa_theme_color = $_POST['pwa_theme_color'] ?? '#6366f1';
    $pwa_background_color = $_POST['pwa_background_color'] ?? '#0f172a';

    try {
        // Handle Icon Upload
        if (isset($_FILES['pwa_icon']) && $_FILES['pwa_icon']['error'] === UPLOAD_ERR_OK) {
            $fcpath_upload_dir   = (defined('FCPATH') ? rtrim(FCPATH, '/\\') : $project_root . 'public') . '/assets/uploads/pwa/';
            $rootpath_upload_dir = $project_root . 'assets/uploads/pwa/';

            if (!is_dir($fcpath_upload_dir)) {
                @mkdir($fcpath_upload_dir, 0777, true);
            }
            if (!is_dir($rootpath_upload_dir)) {
                @mkdir($rootpath_upload_dir, 0777, true);
            }

            $file_ext = strtolower(pathinfo($_FILES['pwa_icon']['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'ico'];
            if (!in_array($file_ext, $allowed_exts)) {
                throw new Exception("Invalid PWA icon file type. Only JPG, JPEG, PNG, GIF, SVG, WEBP, and ICO allowed.");
            }
            $new_filename = 'pwa_icon_' . $company_id . '_' . time() . '.' . $file_ext;

            if (move_uploaded_file($_FILES['pwa_icon']['tmp_name'], $fcpath_upload_dir . $new_filename)) {
                @copy($fcpath_upload_dir . $new_filename, $rootpath_upload_dir . $new_filename);
                $icon_path = 'assets/uploads/pwa/' . $new_filename;
                $db->exec("UPDATE companies SET pwa_icon = ? WHERE id = ?", [$icon_path, $company_id]);
            } elseif (move_uploaded_file($_FILES['pwa_icon']['tmp_name'], $rootpath_upload_dir . $new_filename)) {
                @copy($rootpath_upload_dir . $new_filename, $fcpath_upload_dir . $new_filename);
                $icon_path = 'assets/uploads/pwa/' . $new_filename;
                $db->exec("UPDATE companies SET pwa_icon = ? WHERE id = ?", [$icon_path, $company_id]);
            }
        }

        $db->exec(
            "UPDATE companies SET pwa_name = ?, pwa_short_name = ?, pwa_theme_color = ?, pwa_background_color = ? WHERE id = ?",
            [$pwa_name, $pwa_short_name, $pwa_theme_color, $pwa_background_color, $company_id]
        );
        $_SESSION['success'] = "PWA Settings updated successfully!";
        header("Location: " . (function_exists('base_url') ? base_url('company/settings/pwa') : "pwa.php"));
        exit;
    } catch (Exception $e) {
        $error_msg = "Error updating PWA settings: " . $e->getMessage();
    }
}

// Fetch current data
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

// Default values if empty
if (empty($company['pwa_name']))
    $company['pwa_name'] = ($company['company_name'] ?? 'ISP') . ' App';
if (empty($company['pwa_short_name']))
    $company['pwa_short_name'] = $company['company_name'] ?? 'ISP';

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
    <title>PWA Settings | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/favicon.php')) {
        include __DIR__ . '/../../../includes/favicon.php';
    }
    ?>
    <style>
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
            padding: 30px;
        }
        
        .preview-box {
            background: rgba(99, 102, 241, 0.04);
            border: 1px dashed var(--glass-border);
            padding: 24px;
            border-radius: 16px;
            margin-top: 30px;
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .glass-panel-wrapper {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .preview-box {
            background: #fafafa !important;
            border: 1px dashed rgba(0,0,0,0.12) !important;
        }
        .input-field {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        <?php else: ?>
        .glass-panel-wrapper {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .preview-box {
            background: rgba(99, 102, 241, 0.04) !important;
            border: 1px dashed var(--glass-border) !important;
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
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; gap: 20px; flex-wrap: wrap;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">PWA Control Panel</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Customize progressive web application installable labels, shortcuts, splash screen graphics, and themes.</p>
            </div>
        </header>

        <div class="glass-panel-wrapper" style="max-width: 900px;">
            <?php if ($success_msg): ?>
                <div style="padding: 12px 20px; background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(16, 185, 129, 0.2); font-weight:600; font-size:13.5px;">
                    <i class="fas fa-check-circle" style="margin-right:6px;"></i><?= htmlspecialchars($success_msg) ?>
                </div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
                <div style="padding: 12px 20px; background: rgba(239, 68, 68, 0.1); color: #ef4444; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(239, 68, 68, 0.2); font-weight:600; font-size:13.5px;">
                    <i class="fas fa-exclamation-circle" style="margin-right:6px;"></i><?= htmlspecialchars($error_msg) ?>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('company/settings/pwa') ?>" method="POST" enctype="multipart/form-data">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom:20px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Application Name</label>
                        <input type="text" name="pwa_name" class="input-field" value="<?= htmlspecialchars($company['pwa_name'] ?? '') ?>" placeholder="e.g. My ISP Admin" required style="border-radius:10px;">
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Short Name (Icon Label)</label>
                        <input type="text" name="pwa_short_name" class="input-field" value="<?= htmlspecialchars($company['pwa_short_name'] ?? '') ?>" placeholder="e.g. MyISP" required style="border-radius:10px;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom:20px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Theme Color (Browser Bar)</label>
                        <input type="color" name="pwa_theme_color" class="input-field" value="<?= htmlspecialchars($company['pwa_theme_color'] ?: '#6366f1') ?>" style="height: 42px; padding: 4px 8px; border-radius:10px; cursor:pointer;">
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Background Color (Splash Screen)</label>
                        <input type="color" name="pwa_background_color" class="input-field" value="<?= htmlspecialchars($company['pwa_background_color'] ?: '#0f172a') ?>" style="height: 42px; padding: 4px 8px; border-radius:10px; cursor:pointer;">
                    </div>
                </div>

                <div style="display:flex; flex-direction:column; gap:6px; margin-bottom:24px;">
                    <label style="font-size:12px; font-weight:600;">PWA Icon (PNG, 512x512 recommended)</label>
                    <input type="file" name="pwa_icon" accept="image/png, image/jpeg" class="input-field" style="border-radius:10px; padding:8px 12px; height:42px;">
                    <small style="color: var(--text-muted); display: block; margin-top: 5px;">If not set, it will automatically use your Company Logo.</small>
                </div>

                <div style="display:flex; justify-content:flex-end;">
                    <button type="submit" class="filter-btn active" style="height:42px; border:none; cursor:pointer; padding:0 30px; font-weight:700;"><i class="fas fa-save" style="margin-right:6px;"></i>Save PWA Settings</button>
                </div>
            </form>

            <div class="preview-box">
                <h4 style="margin: 0 0 10px 0; font-size:14px; font-weight:700; color: var(--primary);"><i class="fas fa-mobile-alt" style="margin-right:6px;"></i>PWA Info Details</h4>
                <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 15px; line-height:1.4;">These settings directly affect the Progressive Web App manifest. Once saved, users who have already installed the app may see updates within 24-48 hours depending on their browser.</p>
                <div style="display: flex; gap: 12px; align-items: center; background: rgba(0,0,0,0.1); border:1px solid var(--glass-border); padding: 14px; border-radius: 12px;">
                    <img src="<?= base_url(!empty($company['pwa_icon']) ? $company['pwa_icon'] : ($company['logo'] ?: 'assets/img/logo.png')) ?>" style="width: 40px; height: 40px; border-radius: 8px; object-fit: contain;">
                    <div>
                        <div style="font-weight: 700; font-size: 14px; color:var(--text-main);"><?= htmlspecialchars($company['pwa_name'] ?? 'ISP App') ?></div>
                        <div style="font-size: 11px; color: var(--text-muted);">Installable Web Application</div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>