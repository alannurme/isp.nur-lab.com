<?php
// admin/sms_automations.php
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::verifyPost();

    $expected_settings = [
        'sms_auto_reg_superadmin_enabled',
        'sms_auto_reg_superadmin_template',
        'sms_auto_company_welcome_enabled',
        'sms_auto_company_welcome_template',
        'sms_auto_subscription_expiry_enabled',
        'sms_auto_subscription_expiry_days',
        'sms_auto_subscription_expiry_template',
        'sms_auto_low_credit_enabled',
        'sms_auto_low_credit_threshold',
        'sms_auto_low_credit_template',
        'sms_auto_admin_recharge_enabled',
        'sms_auto_admin_number',
        'sms_auto_admin_recharge_template'
    ];

    foreach ($expected_settings as $key) {
        if (strpos($key, '_enabled') !== false) {
            $val = $_POST[$key] ?? 'off';
        } else {
            $val = $_POST[$key] ?? '';
        }
        
        // We use REPLACE INTO style logic or just UPDATE if it exists
        $chk = $db->fetchOne("SELECT id FROM settings WHERE setting_key = ?", [$key]);
        if ($chk) {
            $db->exec("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$val, $key]);
        } else {
            $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $val]);
        }
    }

    $success = "SMS Automation settings updated successfully!";
}

// Fetch current settings
$settings_rows = $db->fetchAll("SELECT * FROM settings WHERE setting_key LIKE 'sms_auto_%'");
$current = [];
foreach ($settings_rows as $row) {
    $current[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Automations | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
        .automation-card {
            background: rgba(30, 41, 59, 0.4);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        .automation-card:hover {
            border-color: var(--primary);
            background: rgba(30, 41, 59, 0.6);
        }
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #334155;
            transition: .4s;
            border-radius: 24px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 18px; width: 18px;
            left: 3px; bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        input:checked + .slider { background-color: #3b82f6; }
        input:checked + .slider:before { transform: translateX(26px); }
        .template-area {
            width: 100%;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            color: #e2e8f0;
            padding: 12px;
            font-family: inherit;
            font-size: 14px;
            margin-top: 10px;
            resize: vertical;
        }
        .placeholder-hint {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 5px;
        }
        .placeholder-tag {
            background: rgba(59, 130, 246, 0.1);
            color: #60a5fa;
            padding: 2px 6px;
            border-radius: 4px;
            margin-right: 4px;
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
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700;">SMS Automations</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Configure automatic system SMS notifications for companies and admins.</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success" style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <i class="fas fa-check-circle"></i> <?= $success ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?= CSRF::tokenField() ?>

            <!-- New Company Registration Alert (Super Admin) -->
            <div class="automation-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <h4 style="margin: 0; font-size: 16px; color: #fff;"><i class="fas fa-user-plus" style="margin-right: 10px; color: #10b981;"></i> New Registration Alert (Admin)</h4>
                        <p style="margin: 5px 0 0; font-size: 12px; color: var(--text-muted);">Notify Super Admin via SMS when a new company registers.</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="sms_auto_reg_superadmin_enabled" value="on" <?= ($current['sms_auto_reg_superadmin_enabled'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                <textarea name="sms_auto_reg_superadmin_template" class="template-area" rows="3"><?= htmlspecialchars($current['sms_auto_reg_superadmin_template'] ?? '') ?></textarea>
                <div class="placeholder-hint">
                    Placeholders: 
                    <span class="placeholder-tag">{company_name}</span>
                    <span class="placeholder-tag">{contact_person}</span>
                    <span class="placeholder-tag">{phone}</span>
                    <span class="placeholder-tag">{site_name}</span>
                </div>
            </div>

            <!-- Company Welcome Automation -->
            <div class="automation-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <h4 style="margin: 0; font-size: 16px; color: #fff;"><i class="fas fa-building" style="margin-right: 10px; color: #60a5fa;"></i> New Company Welcome</h4>
                        <p style="margin: 5px 0 0; font-size: 12px; color: var(--text-muted);">Send SMS to Company Admin when their account is created.</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="sms_auto_company_welcome_enabled" value="on" <?= ($current['sms_auto_company_welcome_enabled'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                <textarea name="sms_auto_company_welcome_template" class="template-area" rows="3"><?= htmlspecialchars($current['sms_auto_company_welcome_template'] ?? '') ?></textarea>
                <div class="placeholder-hint">
                    Placeholders: 
                    <span class="placeholder-tag">{company_name}</span>
                    <span class="placeholder-tag">{username}</span>
                    <span class="placeholder-tag">{password}</span>
                    <span class="placeholder-tag">{login_link}</span>
                    <span class="placeholder-tag">{site_name}</span>
                </div>
            </div>

            <!-- Subscription Expiry Automation -->
            <div class="automation-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <h4 style="margin: 0; font-size: 16px; color: #fff;"><i class="fas fa-hourglass-half" style="margin-right: 10px; color: #f59e0b;"></i> Subscription Expiry Alert</h4>
                        <p style="margin: 5px 0 0; font-size: 12px; color: var(--text-muted);">Alert companies before their subscription expires.</p>
                    </div>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="display: flex; align-items: center; gap: 5px; font-size: 12px; color: var(--text-muted);">
                            Days Before: <input type="number" name="sms_auto_subscription_expiry_days" value="<?= htmlspecialchars($current['sms_auto_subscription_expiry_days'] ?? '3') ?>" style="width: 60px; padding: 4px; background: rgba(0,0,0,0.3); border: 1px solid #334155; color: white; border-radius: 4px;">
                        </div>
                        <label class="switch">
                            <input type="checkbox" name="sms_auto_subscription_expiry_enabled" value="on" <?= ($current['sms_auto_subscription_expiry_enabled'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
                <textarea name="sms_auto_subscription_expiry_template" class="template-area" rows="3"><?= htmlspecialchars($current['sms_auto_subscription_expiry_template'] ?? '') ?></textarea>
                <div class="placeholder-hint">
                    Placeholders: 
                    <span class="placeholder-tag">{company_name}</span>
                    <span class="placeholder-tag">{expiry_date}</span>
                    <span class="placeholder-tag">{days_left}</span>
                </div>
            </div>

            <!-- Low SMS Credit Automation -->
            <div class="automation-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <h4 style="margin: 0; font-size: 16px; color: #fff;"><i class="fas fa-coins" style="margin-right: 10px; color: #f43f5e;"></i> Low SMS Balance Alert</h4>
                        <p style="margin: 5px 0 0; font-size: 12px; color: var(--text-muted);">Notify company admin when their SMS credit is running low.</p>
                    </div>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="display: flex; align-items: center; gap: 5px; font-size: 12px; color: var(--text-muted);">
                            Threshold: <input type="number" name="sms_auto_low_credit_threshold" value="<?= htmlspecialchars($current['sms_auto_low_credit_threshold'] ?? '50') ?>" style="width: 80px; padding: 4px; background: rgba(0,0,0,0.3); border: 1px solid #334155; color: white; border-radius: 4px;">
                        </div>
                        <label class="switch">
                            <input type="checkbox" name="sms_auto_low_credit_enabled" value="on" <?= ($current['sms_auto_low_credit_enabled'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
                <textarea name="sms_auto_low_credit_template" class="template-area" rows="3"><?= htmlspecialchars($current['sms_auto_low_credit_template'] ?? '') ?></textarea>
                <div class="placeholder-hint">
                    Placeholders: 
                    <span class="placeholder-tag">{company_name}</span>
                    <span class="placeholder-tag">{balance}</span>
                </div>
            </div>

            <!-- Admin Recharge Request Automation -->
            <div class="automation-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <h4 style="margin: 0; font-size: 16px; color: #fff;"><i class="fas fa-bell" style="margin-right: 10px; color: #10b981;"></i> New Recharge Request Alert</h4>
                        <p style="margin: 5px 0 0; font-size: 12px; color: var(--text-muted);">Notify Super Admin via SMS when a company requests SMS recharge.</p>
                    </div>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="display: flex; align-items: center; gap: 5px; font-size: 12px; color: var(--text-muted);">
                            Admin Num: <input type="text" name="sms_auto_admin_number" value="<?= htmlspecialchars($current['sms_auto_admin_number'] ?? '') ?>" placeholder="017xxxxxxxx" style="width: 120px; padding: 4px; background: rgba(0,0,0,0.3); border: 1px solid #334155; color: white; border-radius: 4px;">
                        </div>
                        <label class="switch">
                            <input type="checkbox" name="sms_auto_admin_recharge_enabled" value="on" <?= ($current['sms_auto_admin_recharge_enabled'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
                <textarea name="sms_auto_admin_recharge_template" class="template-area" rows="3"><?= htmlspecialchars($current['sms_auto_admin_recharge_template'] ?? '') ?></textarea>
                <div class="placeholder-hint">
                    Placeholders: 
                    <span class="placeholder-tag">{company_name}</span>
                    <span class="placeholder-tag">{amount}</span>
                    <span class="placeholder-tag">{request_id}</span>
                </div>
            </div>

            <div style="margin-top: 30px;">
                <button type="submit" class="login-btn" style="width: auto; padding: 12px 40px; font-weight: 700;">Update Automations</button>
            </div>
        </form>
    </main>

    <script>
        // Instant Navigation Switch for SMS Automations Page Links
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
