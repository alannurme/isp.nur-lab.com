<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../../includes/session_config.php')) {
    require_once __DIR__ . '/../../../includes/session_config.php';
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
    $db_file = defined('ROOTPATH') ? ROOTPATH . 'includes/db.php' : __DIR__ . '/../../../../includes/db.php';
    if (file_exists($db_file)) {
        require_once $db_file;
    }
}

$db = Database::getInstance();

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings ? $settings['setting_value'] : 'NUR LAB ISP';

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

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
    <title>Billing Settings | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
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
        .form-title {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #a5b4fc;
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .glass-panel-wrapper {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .form-title {
            color: var(--primary) !important;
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
        .form-title {
            color: #a5b4fc !important;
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
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Billing Settings</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Configure your billing currency, tax rates, prefix layouts, and invoice terms.</p>
            </div>
        </header>

        <div class="glass-panel-wrapper" style="max-width: 900px;">
            <form action="" method="POST">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px;">
                    <!-- General Settings -->
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <h3 class="form-title"><i class="fas fa-sliders" style="color:var(--primary);"></i>General Settings</h3>
                        <div style="display:flex; flex-direction:column; gap:6px;">
                            <label style="font-size:12px; font-weight:600;">Currency Symbol</label>
                            <input type="text" class="input-field" value="BDT" placeholder="e.g. BDT, $, €" style="border-radius:10px;">
                        </div>
                        <div style="display:flex; flex-direction:column; gap:6px;">
                            <label style="font-size:12px; font-weight:600;">Invoice Prefix</label>
                            <input type="text" class="input-field" value="INV-" placeholder="e.g. INV-" style="border-radius:10px;">
                        </div>
                        <div style="display:flex; flex-direction:column; gap:6px;">
                            <label style="font-size:12px; font-weight:600;">Tax Rate (%)</label>
                            <input type="number" class="input-field" value="0" placeholder="0" style="border-radius:10px;">
                        </div>
                    </div>

                    <!-- Company Details on Invoice -->
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <h3 class="form-title"><i class="fas fa-file-invoice" style="color:var(--primary);"></i>Invoice Footers & Details</h3>
                        <div style="display:flex; flex-direction:column; gap:6px;">
                            <label style="font-size:12px; font-weight:600;">Billing Address</label>
                            <textarea class="input-field" style="height: 90px; border-radius:10px; padding: 10px;" placeholder="Full address and contact info"><?= htmlspecialchars($company['company_name']) ?></textarea>
                        </div>
                        <div style="display:flex; flex-direction:column; gap:6px;">
                            <label style="font-size:12px; font-weight:600;">Notes / Terms</label>
                            <textarea class="input-field" style="height: 90px; border-radius:10px; padding: 10px;" placeholder="Default notes on invoice footer">Thank you for your business!</textarea>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 30px; border-top: 1px solid var(--glass-border); padding-top: 20px; display:flex; justify-content:flex-end;">
                    <button type="submit" class="login-btn" style="width: auto; padding: 0 40px; background: var(--primary); border:none; color:white; border-radius:10px; font-weight:700; height:42px;">Save Settings</button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
