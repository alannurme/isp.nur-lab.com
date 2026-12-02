<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';

if (!class_exists('CSRF')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/csrf.php')) {
        require_once ROOTPATH . 'includes/csrf.php';
    } elseif (defined('FCPATH') && file_exists(FCPATH . '../includes/csrf.php')) {
        require_once FCPATH . '../includes/csrf.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/csrf.php')) {
        require_once __DIR__ . '/../../../includes/csrf.php';
    }
}

if (!class_exists('Database')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    } elseif (defined('FCPATH') && file_exists(FCPATH . '../includes/db.php')) {
        require_once FCPATH . '../includes/db.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/db.php')) {
        require_once __DIR__ . '/../../../includes/db.php';
    }
}

if (file_exists(ROOTPATH . 'includes/session_config.php')) {
    require_once ROOTPATH . 'includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../../includes/session_config.php')) {
    require_once __DIR__ . '/../../../includes/session_config.php';
}

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../index.php");
    }
    exit;
}

if (!function_exists('initializeSchema')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/schema.php')) {
        require_once ROOTPATH . 'includes/schema.php';
    } elseif (defined('FCPATH') && file_exists(FCPATH . '../includes/schema.php')) {
        require_once FCPATH . '../includes/schema.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/schema.php')) {
        require_once __DIR__ . '/../../../includes/schema.php';
    }
}

$db = Database::getInstance();
if (function_exists('initializeSchema')) {
    initializeSchema();
}
$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

// Defensive self-healing check in case session cached schema version on live server
if ($company && !array_key_exists('due_auto_disable_enabled', $company)) {
    try {
        $db->exec("ALTER TABLE companies 
            ADD COLUMN IF NOT EXISTS due_auto_disable_enabled TINYINT(1) DEFAULT 0,
            ADD COLUMN IF NOT EXISTS due_auto_disable_days INT DEFAULT 0,
            ADD COLUMN IF NOT EXISTS due_disable_sms_enabled TINYINT(1) DEFAULT 0,
            ADD COLUMN IF NOT EXISTS due_disable_sms_template TEXT NULL,
            ADD COLUMN IF NOT EXISTS due_disable_sms_targets VARCHAR(20) DEFAULT 'both'");
        $db->exec("ALTER TABLE users 
            ADD COLUMN IF NOT EXISTS due_disabled_at DATETIME NULL,
            ADD COLUMN IF NOT EXISTS due_disable_sms_sent_at DATETIME NULL");
        $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
    } catch (\Throwable $e) {}
}
$success = '';
$error = '';

// Defaults to prevent undefined array key errors if migration hasn't fully propagated
$val_enabled = $company['alert_sms_enabled'] ?? 0;
$val_hours = $company['alert_sms_hours'] ?? 24;
$val_template = $company['alert_sms_template'] ?? 'Dear Customer, your internet validity will expire in {hours} hours. Please recharge.';
$val_alert_targets = $company['alert_sms_targets'] ?? 'both';

$val_welcome_enabled = $company['welcome_sms_enabled'] ?? 0;
$val_welcome_template = $company['welcome_sms_template'] ?? 'Welcome {name}! Your account {username} is now active. Thank you for choosing us.';
$val_welcome_targets = $company['welcome_sms_targets'] ?? 'both';

$val_recharge_enabled = $company['recharge_sms_enabled'] ?? 0;
$val_recharge_template = $company['recharge_sms_template'] ?? 'Dear {name}, success! Your account {username} has been recharged with {profile}. New expiry: {expiry_date}.';
$val_recharge_targets = $company['recharge_sms_targets'] ?? 'both';

// Reseller SMS Automation Settings
$val_voucher_assign_enabled = $company['voucher_assign_sms_enabled'] ?? 0;
$val_voucher_assign_template = $company['voucher_assign_sms_template'] ?? 'Dear {reseller_name}, {voucher_count} vouchers ({profiles}) worth {total_amount} BDT have been assigned to you by {company_name}.';

$val_payment_enabled = $company['reseller_payment_sms_enabled'] ?? 0;
$val_payment_template = $company['reseller_payment_sms_template'] ?? 'Dear {reseller_name}, payment of {amount} BDT via {method} has been received by {company_name}. Thank you!';

// Router Offline SMS Alert
$val_router_offline_enabled = $company['router_offline_sms_enabled'] ?? 0;
$val_router_offline_threshold = $company['router_offline_sms_threshold'] ?? 5;
$val_router_offline_template = $company['router_offline_sms_template'] ?? 'Router {router_name} ({ip}) is offline! Please check immediately.';

// Due Customer Auto Line Disabling & Disconnect SMS
$val_due_auto_disable_enabled = $company['due_auto_disable_enabled'] ?? 0;
$val_due_auto_disable_days = (int)($company['due_auto_disable_days'] ?? 0);
$val_due_disable_sms_enabled = $company['due_disable_sms_enabled'] ?? 0;
$val_due_disable_sms_template = !empty($company['due_disable_sms_template']) ? $company['due_disable_sms_template'] : 'Dear {name}, your internet line ({username}) has been temporarily disabled due to an unpaid bill of {due_amount} BDT. Please pay your bill to restore service. - {company_name}';
$val_due_disable_sms_targets = $company['due_disable_sms_targets'] ?? 'both';

// Handle Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::verifyPost();

    $enabled = isset($_POST['alert_sms_enabled']) ? 1 : 0;
    $hours = (int) $_POST['alert_sms_hours'];
    $template = trim($_POST['alert_sms_template']);
    $alert_targets = trim($_POST['alert_sms_targets'] ?? 'both');

    $welcome_enabled = isset($_POST['welcome_sms_enabled']) ? 1 : 0;
    $welcome_template = trim($_POST['welcome_sms_template']);
    $welcome_targets = trim($_POST['welcome_sms_targets'] ?? 'both');

    $recharge_enabled = isset($_POST['recharge_sms_enabled']) ? 1 : 0;
    $recharge_template = trim($_POST['recharge_sms_template']);
    $recharge_targets = trim($_POST['recharge_sms_targets'] ?? 'both');

    // New Reseller SMS Settings
    $voucher_assign_enabled = isset($_POST['voucher_assign_sms_enabled']) ? 1 : 0;
    $voucher_assign_template = trim($_POST['voucher_assign_sms_template']);

    $payment_enabled = isset($_POST['reseller_payment_sms_enabled']) ? 1 : 0;
    $payment_template = trim($_POST['reseller_payment_sms_template']);

    $router_offline_enabled = isset($_POST['router_offline_sms_enabled']) ? 1 : 0;
    $router_offline_threshold = (int)($_POST['router_offline_sms_threshold'] ?? 5);
    $router_offline_template = trim($_POST['router_offline_sms_template']);

    // Due Customer Disconnect Settings
    $due_auto_disable_enabled = isset($_POST['due_auto_disable_enabled']) ? 1 : 0;
    $due_auto_disable_days = max(0, (int)($_POST['due_auto_disable_days'] ?? 0));
    $due_disable_sms_enabled = isset($_POST['due_disable_sms_enabled']) ? 1 : 0;
    $due_disable_sms_template = trim($_POST['due_disable_sms_template'] ?? '');
    $due_disable_sms_targets = trim($_POST['due_disable_sms_targets'] ?? 'both');

    if ($hours < 1)
        $hours = 1;

    $db->exec(
        "UPDATE companies SET 
            alert_sms_enabled = ?, alert_sms_hours = ?, alert_sms_template = ?, alert_sms_targets = ?,
            welcome_sms_enabled = ?, welcome_sms_template = ?, welcome_sms_targets = ?,
            recharge_sms_enabled = ?, recharge_sms_template = ?, recharge_sms_targets = ?,
            voucher_assign_sms_enabled = ?, voucher_assign_sms_template = ?,
            reseller_payment_sms_enabled = ?, reseller_payment_sms_template = ?,
            router_offline_sms_enabled = ?, router_offline_sms_threshold = ?, router_offline_sms_template = ?,
            due_auto_disable_enabled = ?, due_auto_disable_days = ?, due_disable_sms_enabled = ?, due_disable_sms_template = ?, due_disable_sms_targets = ?
        WHERE id = ?",
        [
            $enabled, $hours, $template, $alert_targets,
            $welcome_enabled, $welcome_template, $welcome_targets,
            $recharge_enabled, $recharge_template, $recharge_targets,
            $voucher_assign_enabled, $voucher_assign_template,
            $payment_enabled, $payment_template,
            $router_offline_enabled, $router_offline_threshold, $router_offline_template,
            $due_auto_disable_enabled, $due_auto_disable_days, $due_disable_sms_enabled, $due_disable_sms_template, $due_disable_sms_targets,
            $company_id
        ]
    );

    $success = "Automation settings saved successfully.";
    
    // Refresh company data after save
    $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
    $val_enabled = $company['alert_sms_enabled'] ?? 0;
    $val_hours = $company['alert_sms_hours'] ?? 24;
    $val_template = $company['alert_sms_template'] ?? '';
    $val_alert_targets = $company['alert_sms_targets'] ?? 'both';
    $val_welcome_enabled = $company['welcome_sms_enabled'] ?? 0;
    $val_welcome_template = $company['welcome_sms_template'] ?? '';
    $val_welcome_targets = $company['welcome_sms_targets'] ?? 'both';
    $val_due_auto_disable_enabled = $company['due_auto_disable_enabled'] ?? 0;
    $val_due_auto_disable_days = (int)($company['due_auto_disable_days'] ?? 0);
    $val_due_disable_sms_enabled = $company['due_disable_sms_enabled'] ?? 0;
    $val_due_disable_sms_template = $company['due_disable_sms_template'] ?? '';
    $val_due_disable_sms_targets = $company['due_disable_sms_targets'] ?? 'both';
    $val_recharge_enabled = $company['recharge_sms_enabled'] ?? 0;
    $val_recharge_template = $company['recharge_sms_template'] ?? '';
    $val_recharge_targets = $company['recharge_sms_targets'] ?? 'both';
    $val_voucher_assign_enabled = $company['voucher_assign_sms_enabled'] ?? 0;
    $val_voucher_assign_template = $company['voucher_assign_sms_template'] ?? '';
    $val_payment_enabled = $company['reseller_payment_sms_enabled'] ?? 0;
    $val_payment_template = $company['reseller_payment_sms_template'] ?? '';
    $val_router_offline_enabled = $company['router_offline_sms_enabled'] ?? 0;
    $val_router_offline_threshold = $company['router_offline_sms_threshold'] ?? 5;
    $val_router_offline_template = $company['router_offline_sms_template'] ?? '';
}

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
    <title><?= htmlspecialchars((string)($company['company_name'] ?? 'ISP')) ?> | SMS Automation</title>
    <link rel="stylesheet" href="../../assets/css/dashboard.css?v=1.6">
    <link rel="stylesheet" href="../../assets/css/style.css?v=1.6">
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

        /* ── Main Layout Grid ── */
        .automation-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            align-items: start;
        }

        @media (max-width: 1024px) {
            .automation-grid {
                grid-template-columns: 1fr;
            }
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
        .premium-input-box select,
        .premium-input-box textarea {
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
        .premium-input-box select:focus,
        .premium-input-box textarea:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15) !important;
            background: rgba(15, 23, 42, 0.6) !important;
        }

        /* ── Switches / Controls ── */
        .switch-control-panel {
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            transition: all 0.3s;
        }
        
        /* ── Toggle Switch ── */
        .ios-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 28px;
        }
        .ios-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider-round {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: .4s;
            border-radius: 34px;
        }
        .slider-round:before {
            position: absolute;
            content: "";
            height: 20px; width: 20px;
            left: 3px; bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        input:checked + .slider-round {
            background-color: #4f46e5;
            border-color: #4f46e5;
        }
        input:checked + .slider-round:before {
            transform: translateX(22px);
        }

        /* ── Buttons ── */
        .btn-premium-action {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border: none;
            border-radius: 16px;
            color: white;
            padding: 15px 30px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            font-family: 'Inter', sans-serif;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            width: 100%;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.2);
        }
        .btn-premium-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.35);
            background: linear-gradient(135deg, #4338ca 0%, #4f46e5 100%);
        }

        /* ── Tips card lists ── */
        .tips-list {
            margin: 0;
            padding: 0;
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .tips-list li {
            display: flex;
            gap: 12px;
            font-size: 13.5px;
            line-height: 1.5;
        }
        .tips-list li i {
            color: #818cf8;
            margin-top: 3px;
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
        .premium-input-box select,
        .premium-input-box textarea {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        .premium-input-box input:focus,
        .premium-input-box select:focus,
        .premium-input-box textarea:focus {
            background: #ffffff !important;
            border-color: #4f46e5 !important;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15) !important;
            color: #0f172a !important;
        }
        .switch-control-panel {
            background: #f1f5f9 !important;
            border: 1px solid rgba(0, 0, 0, 0.05) !important;
        }
        .switch-control-panel h4 {
            color: #0f172a !important;
        }
        .switch-control-panel p {
            color: #64748b !important;
        }
        .slider-round {
            background-color: rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(0, 0, 0, 0.1);
        }
        code {
            background: rgba(99, 102, 241, 0.08) !important;
            color: #4f46e5 !important;
            border: 1px solid rgba(99, 102, 241, 0.15) !important;
            padding: 3px 6px;
            border-radius: 6px;
            font-size: 11px;
            font-family: monospace;
            font-weight: 700;
        }
        .tips-list li {
            color: #475569 !important;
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
        .premium-input-box select,
        .premium-input-box textarea {
            background: rgba(15, 23, 42, 0.4) !important;
            border: 1.5px solid rgba(99, 102, 241, 0.2) !important;
            color: #ffffff !important;
        }
        .premium-input-box input:focus,
        .premium-input-box select:focus,
        .premium-input-box textarea:focus {
            background: rgba(15, 23, 42, 0.6) !important;
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15) !important;
            color: #ffffff !important;
        }
        .switch-control-panel {
            background: rgba(15, 23, 42, 0.4) !important;
            border: 1px solid rgba(99, 102, 241, 0.15) !important;
        }
        .switch-control-panel h4 {
            color: #ffffff !important;
        }
        .switch-control-panel p {
            color: var(--text-muted) !important;
        }
        code {
            background: #1e293b !important;
            color: #cbd5e1 !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            padding: 3px 6px;
            border-radius: 6px;
            font-size: 11px;
            font-family: monospace;
        }
        .tips-list li {
            color: var(--text-muted) !important;
        }
        <?php endif; ?>
        @media (max-width: 992px) {
            .automation-grid {
                grid-template-columns: 1fr !important;
                gap: 16px !important;
            }
            .hs-hero {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 20px !important;
            }
        }
        @media (max-width: 768px) {
            .main-content {
                padding: 16px !important;
            }
            .glass-panel-wrapper {
                border-radius: 12px !important;
            }
            .glass-panel-body {
                padding: 15px !important;
            }
            .btn-premium-action {
                padding: 12px 20px !important;
                border-radius: 12px !important;
            }
            .switch-control-panel {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 12px !important;
            }
        }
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
                    <i class="fas fa-robot"></i> Automated Actions
                </div>
                <h1 style="margin-top:12px;">SMS Automation Settings</h1>
                <p>Configure templates and status switches for billing alerts, welcome messages, and router triggers.</p>
            </div>
        </div>

        <!-- System Alerts -->
        <?php if ($success): ?>
            <div class="hs-alert hs-alert-success" style="background:rgba(16, 185, 129, 0.08); border:1px solid rgba(16, 185, 129, 0.25); color:#10b981; padding:16px; border-radius:16px; margin-bottom:24px; display:flex; align-items:center; gap:12px;">
                <i class="fas fa-check-circle" style="font-size:18px;"></i>
                <span style="font-weight:600; font-size:14px;"><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?= CSRF::tokenField() ?>
            
            <div class="automation-grid">
                <!-- Left Side: Controls -->
                <div>
                    <!-- 1. Expiry Alerts -->
                    <div class="glass-panel-wrapper">
                        <div class="switch-control-panel">
                            <div>
                                <h4 style="margin:0; font-size:15px; font-weight:700;">Expiry Alert SMS</h4>
                                <p style="margin:4px 0 0 0; font-size:12.5px;">Notify customers before their package validity runs out</p>
                            </div>
                            <label class="ios-switch">
                                <input type="checkbox" name="alert_sms_enabled" value="1" <?= $val_enabled ? 'checked' : '' ?>>
                                <span class="slider-round"></span>
                            </label>
                        </div>
                        
                        <div class="glass-panel-body" style="padding-top:0;">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                                <div class="premium-form-group">
                                    <label>Alert Timing</label>
                                    <div class="premium-input-box">
                                        <span class="input-icon"><i class="fas fa-clock"></i></span>
                                        <input type="number" name="alert_sms_hours" min="1" max="720" value="<?= htmlspecialchars($val_hours) ?>" required>
                                    </div>
                                    <span style="font-size:11px; color:var(--text-muted); margin-left:4px;">Hours before expiry (e.g. 24 for 1 day)</span>
                                </div>
                                <div class="premium-form-group">
                                    <label>Target Clients</label>
                                    <div class="premium-input-box">
                                        <span class="input-icon"><i class="fas fa-users"></i></span>
                                        <select name="alert_sms_targets">
                                            <option value="both" <?= $val_alert_targets === 'both' ? 'selected' : '' ?>>Both PPPoE & Hotspot</option>
                                            <option value="pppoe" <?= $val_alert_targets === 'pppoe' ? 'selected' : '' ?>>PPPoE Customers Only</option>
                                            <option value="hotspot" <?= $val_alert_targets === 'hotspot' ? 'selected' : '' ?>>Hotspot Customers Only</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="premium-form-group" style="margin-top: 10px; margin-bottom:0;">
                                <label>Alert Template</label>
                                <div class="premium-input-box">
                                    <span class="input-icon" style="top:18px;"><i class="fas fa-message"></i></span>
                                    <textarea name="alert_sms_template" rows="3" required style="padding-top:14px;"><?= htmlspecialchars($val_template) ?></textarea>
                                </div>
                                <div style="margin-top: 8px; display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                    <span style="font-size:11.5px; color:var(--text-muted); font-weight:700;">Placeholders:</span>
                                    <code>{name}</code>
                                    <code>{expiry_date}</code>
                                    <code>{hours}</code>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Due & Overdue Line Disconnection Automation -->
                    <div class="glass-panel-wrapper" style="border-left: 3px solid #f43f5e;">
                        <div class="switch-control-panel" style="background: rgba(244, 63, 94, 0.05) !important;">
                            <div>
                                <h4 style="margin:0; font-size:15px; font-weight:700; color:#fff; display:flex; align-items:center; gap:8px;">
                                    <i class="fas fa-user-slash" style="color:#f43f5e;"></i>
                                    বকেয়া বিলের কারণে লাইন বন্ধ ও নোটিফিকেশন এসএমএস
                                </h4>
                                <p style="margin:4px 0 0 0; font-size:12.5px; color:var(--text-muted);">
                                    কাস্টমারের বিল বকেয়া থাকলে নির্দিষ্ট দিন (গ্রেস পিরিয়ড) পর লাইন স্বয়ংক্রিয়ভাবে ডিজেবল করা ও এসএমএস পাঠানো
                                </p>
                            </div>
                            <label class="ios-switch">
                                <input type="checkbox" name="due_auto_disable_enabled" value="1" <?= $val_due_auto_disable_enabled ? 'checked' : '' ?>>
                                <span class="slider-round" style="background: <?= $val_due_auto_disable_enabled ? '#f43f5e' : '' ?>;"></span>
                            </label>
                        </div>
                        
                        <div class="glass-panel-body" style="padding-top:16px;">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                                <div class="premium-form-group">
                                    <label style="color:#fca5a5; font-weight:700;">
                                        <i class="fas fa-calendar-day"></i> গ্রেস পিরিয়ড (ডিউ এর কত দিন পর লাইন বন্ধ হবে)
                                    </label>
                                    <div class="premium-input-box">
                                        <span class="input-icon"><i class="fas fa-hourglass-half"></i></span>
                                        <input type="number" name="due_auto_disable_days" min="0" max="90" value="<?= htmlspecialchars($val_due_auto_disable_days) ?>" placeholder="0">
                                    </div>
                                    <span style="font-size:11.5px; color:var(--text-muted); margin-left:4px;">
                                        <strong>০ দিন</strong> = ডিউ হওয়ার সাথে সাথেই বন্ধ হবে। <strong>১ দিন</strong> বা তদূর্ধ্ব = ডিউ এর তত দিন পর বন্ধ হবে।
                                    </span>
                                </div>
                                <div class="premium-form-group">
                                    <label>কাস্টমার টাইপ (Target Clients)</label>
                                    <div class="premium-input-box">
                                        <span class="input-icon"><i class="fas fa-users"></i></span>
                                        <select name="due_disable_sms_targets">
                                            <option value="both" <?= $val_due_disable_sms_targets === 'both' ? 'selected' : '' ?>>Both PPPoE & Hotspot</option>
                                            <option value="pppoe" <?= $val_due_disable_sms_targets === 'pppoe' ? 'selected' : '' ?>>PPPoE Customers Only</option>
                                            <option value="hotspot" <?= $val_due_disable_sms_targets === 'hotspot' ? 'selected' : '' ?>>Hotspot Customers Only</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div style="margin-top: 15px; padding: 14px 18px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px; display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <div style="font-weight:700; font-size:13.5px; color:#fff;">
                                        <i class="fas fa-comment-sms" style="color:#38bdf8; margin-right:6px;"></i> লাইন বন্ধের সময় কাস্টমারকে নোটিফিকেশন এসএমএস পাঠানো
                                    </div>
                                    <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
                                        বিল বকেয়ার কারণে লাইন ডিজেবল হওয়ার সাথে সাথে কাস্টমারের ফোনে এসএমএস চলে যাবে
                                    </div>
                                </div>
                                <label class="ios-switch">
                                    <input type="checkbox" name="due_disable_sms_enabled" value="1" <?= $val_due_disable_sms_enabled ? 'checked' : '' ?>>
                                    <span class="slider-round"></span>
                                </label>
                            </div>

                            <div class="premium-form-group" style="margin-top: 15px; margin-bottom:0;">
                                <label style="display:flex; justify-content:space-between; align-items:center;">
                                    <span>লাইন বন্ধের এসএমএস টেমপ্লেট (Disconnection SMS Template)</span>
                                    <span style="font-size:11px; color:#a5b4fc; cursor:pointer;" onclick="setDueDefaultTemplate()">ডিফল্ট টেমপ্লেট লোড করুন</span>
                                </label>
                                <div class="premium-input-box">
                                    <span class="input-icon" style="top:18px;"><i class="fas fa-message"></i></span>
                                    <textarea id="due_disable_sms_template" name="due_disable_sms_template" rows="3" style="padding-top:14px;"><?= htmlspecialchars($val_due_disable_sms_template) ?></textarea>
                                </div>
                                <div style="margin-top: 8px; display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                    <span style="font-size:11.5px; color:var(--text-muted); font-weight:700;">ট্যাগসমূহ (ক্লিক করুন):</span>
                                    <code onclick="insertDueTag('{name}')" style="cursor:pointer;" title="Customer Name">{name}</code>
                                    <code onclick="insertDueTag('{username}')" style="cursor:pointer;" title="Username">{username}</code>
                                    <code onclick="insertDueTag('{due_amount}')" style="cursor:pointer;" title="Due Amount">{due_amount}</code>
                                    <code onclick="insertDueTag('{company_name}')" style="cursor:pointer;" title="Company Name">{company_name}</code>
                                    <code onclick="insertDueTag('{phone}')" style="cursor:pointer;" title="Phone">{phone}</code>
                                    <code onclick="insertDueTag('{expiry_date}')" style="cursor:pointer;" title="Expiry Date">{expiry_date}</code>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Welcome SMS -->
                    <div class="glass-panel-wrapper">
                        <div class="switch-control-panel">
                            <div>
                                <h4 style="margin:0; font-size:15px; font-weight:700;">Welcome SMS</h4>
                                <p style="margin:4px 0 0 0; font-size:12.5px;">Auto-send welcome notice when customer account is generated</p>
                            </div>
                            <label class="ios-switch">
                                <input type="checkbox" name="welcome_sms_enabled" value="1" <?= $val_welcome_enabled ? 'checked' : '' ?>>
                                <span class="slider-round"></span>
                            </label>
                        </div>
                        
                        <div class="glass-panel-body" style="padding-top:0;">
                            <div class="premium-form-group">
                                <label>Target Clients</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-users"></i></span>
                                    <select name="welcome_sms_targets">
                                        <option value="both" <?= $val_welcome_targets === 'both' ? 'selected' : '' ?>>Both PPPoE & Hotspot</option>
                                        <option value="pppoe" <?= $val_welcome_targets === 'pppoe' ? 'selected' : '' ?>>PPPoE Customers Only</option>
                                        <option value="hotspot" <?= $val_welcome_targets === 'hotspot' ? 'selected' : '' ?>>Hotspot Customers Only</option>
                                    </select>
                                </div>
                            </div>

                            <div class="premium-form-group" style="margin-top: 10px; margin-bottom:0;">
                                <label>Welcome Template</label>
                                <div class="premium-input-box">
                                    <span class="input-icon" style="top:18px;"><i class="fas fa-message"></i></span>
                                    <textarea name="welcome_sms_template" rows="3" required style="padding-top:14px;"><?= htmlspecialchars($val_welcome_template) ?></textarea>
                                </div>
                                <div style="margin-top: 8px; display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                    <span style="font-size:11.5px; color:var(--text-muted); font-weight:700;">Placeholders:</span>
                                    <code>{name}</code>
                                    <code>{username}</code>
                                    <code>{password}</code>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Recharge SMS -->
                    <div class="glass-panel-wrapper">
                        <div class="switch-control-panel">
                            <div>
                                <h4 style="margin:0; font-size:15px; font-weight:700;">Recharge SMS</h4>
                                <p style="margin:4px 0 0 0; font-size:12.5px;">Auto-send confirmation after credit recharge or payment success</p>
                            </div>
                            <label class="ios-switch">
                                <input type="checkbox" name="recharge_sms_enabled" value="1" <?= $val_recharge_enabled ? 'checked' : '' ?>>
                                <span class="slider-round"></span>
                            </label>
                        </div>
                        
                        <div class="glass-panel-body" style="padding-top:0;">
                            <div class="premium-form-group">
                                <label>Target Clients</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-users"></i></span>
                                    <select name="recharge_sms_targets">
                                        <option value="both" <?= $val_recharge_targets === 'both' ? 'selected' : '' ?>>Both PPPoE & Hotspot</option>
                                        <option value="pppoe" <?= $val_recharge_targets === 'pppoe' ? 'selected' : '' ?>>PPPoE Customers Only</option>
                                        <option value="hotspot" <?= $val_recharge_targets === 'hotspot' ? 'selected' : '' ?>>Hotspot Customers Only</option>
                                    </select>
                                </div>
                            </div>

                            <div class="premium-form-group" style="margin-top: 10px; margin-bottom:0;">
                                <label>Recharge Template</label>
                                <div class="premium-input-box">
                                    <span class="input-icon" style="top:18px;"><i class="fas fa-message"></i></span>
                                    <textarea name="recharge_sms_template" rows="3" required style="padding-top:14px;"><?= htmlspecialchars($val_recharge_template) ?></textarea>
                                </div>
                                <div style="margin-top: 8px; display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                    <span style="font-size:11.5px; color:var(--text-muted); font-weight:700;">Placeholders:</span>
                                    <code>{name}</code>
                                    <code>{username}</code>
                                    <code>{profile}</code>
                                    <code>{amount}</code>
                                    <code>{expiry_date}</code>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Reseller Vouchers Assign -->
                    <div class="glass-panel-wrapper">
                        <div class="switch-control-panel">
                            <div>
                                <h4 style="margin:0; font-size:15px; font-weight:700;">Reseller Voucher Assignment SMS</h4>
                                <p style="margin:4px 0 0 0; font-size:12.5px;">Notify reseller when new voucher codes are assigned to their store</p>
                            </div>
                            <label class="ios-switch">
                                <input type="checkbox" name="voucher_assign_sms_enabled" value="1" <?= $val_voucher_assign_enabled ? 'checked' : '' ?>>
                                <span class="slider-round"></span>
                            </label>
                        </div>
                        
                        <div class="glass-panel-body" style="padding-top:0;">
                            <div class="premium-form-group" style="margin-bottom:0;">
                                <label>Assignment Template</label>
                                <div class="premium-input-box">
                                    <span class="input-icon" style="top:18px;"><i class="fas fa-message"></i></span>
                                    <textarea name="voucher_assign_sms_template" rows="3" required style="padding-top:14px;"><?= htmlspecialchars($val_voucher_assign_template) ?></textarea>
                                </div>
                                <div style="margin-top: 8px; display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                    <span style="font-size:11.5px; color:var(--text-muted); font-weight:700;">Placeholders:</span>
                                    <code>{reseller_name}</code>
                                    <code>{voucher_count}</code>
                                    <code>{profiles}</code>
                                    <code>{total_amount}</code>
                                    <code>{company_name}</code>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 5. Reseller Payment -->
                    <div class="glass-panel-wrapper">
                        <div class="switch-control-panel">
                            <div>
                                <h4 style="margin:0; font-size:15px; font-weight:700;">Reseller Payment Confirmation SMS</h4>
                                <p style="margin:4px 0 0 0; font-size:12.5px;">Auto-send text confirmation to reseller after they register a payment</p>
                            </div>
                            <label class="ios-switch">
                                <input type="checkbox" name="reseller_payment_sms_enabled" value="1" <?= $val_payment_enabled ? 'checked' : '' ?>>
                                <span class="slider-round"></span>
                            </label>
                        </div>
                        
                        <div class="glass-panel-body" style="padding-top:0;">
                            <div class="premium-form-group" style="margin-bottom:0;">
                                <label>Payment Template</label>
                                <div class="premium-input-box">
                                    <span class="input-icon" style="top:18px;"><i class="fas fa-message"></i></span>
                                    <textarea name="reseller_payment_sms_template" rows="3" required style="padding-top:14px;"><?= htmlspecialchars($val_payment_template) ?></textarea>
                                </div>
                                <div style="margin-top: 8px; display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                    <span style="font-size:11.5px; color:var(--text-muted); font-weight:700;">Placeholders:</span>
                                    <code>{reseller_name}</code>
                                    <code>{amount}</code>
                                    <code>{method}</code>
                                    <code>{company_name}</code>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 6. Router Offline Alert -->
                    <div class="glass-panel-wrapper">
                        <div class="switch-control-panel">
                            <div>
                                <h4 style="margin:0; font-size:15px; font-weight:700;">Router Offline SMS Alert</h4>
                                <p style="margin:4px 0 0 0; font-size:12.5px;">Notify system administrators immediately when a core router disconnects</p>
                            </div>
                            <label class="ios-switch">
                                <input type="checkbox" name="router_offline_sms_enabled" value="1" <?= $val_router_offline_enabled ? 'checked' : '' ?>>
                                <span class="slider-round"></span>
                            </label>
                        </div>
                        
                        <div class="glass-panel-body" style="padding-top:0;">
                            <div class="premium-form-group">
                                <label>Offline Threshold (Minutes)</label>
                                <div class="premium-input-box">
                                    <span class="input-icon"><i class="fas fa-hourglass-start"></i></span>
                                    <input type="number" name="router_offline_sms_threshold" min="0" max="1440" value="<?= htmlspecialchars($val_router_offline_threshold) ?>" required>
                                </div>
                                <span style="font-size:11px; color:var(--text-muted); margin-left:4px;">Minimum down time before alerting. Default: 5.</span>
                            </div>

                            <div class="premium-form-group" style="margin-top: 10px; margin-bottom:0;">
                                <label>Offline Alert Template</label>
                                <div class="premium-input-box">
                                    <span class="input-icon" style="top:18px;"><i class="fas fa-message"></i></span>
                                    <textarea name="router_offline_sms_template" rows="3" required style="padding-top:14px;"><?= htmlspecialchars($val_router_offline_template) ?></textarea>
                                </div>
                                <div style="margin-top: 8px; display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                    <span style="font-size:11.5px; color:var(--text-muted); font-weight:700;">Placeholders:</span>
                                    <code>{router_name}</code>
                                    <code>{ip}</code>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Tips and Save Button -->
                <div>
                    <!-- Save Settings Floating/Side Box -->
                    <div class="glass-panel-wrapper" style="position: sticky; top: 20px;">
                        <div class="glass-panel-header">
                            <h3><i class="fas fa-circle-check" style="color:#10b981;"></i> Save Changes</h3>
                            <p>Commit your configuration details</p>
                        </div>
                        <div class="glass-panel-body">
                            <button type="submit" class="btn-premium-action">
                                <i class="fas fa-save"></i> Save Settings
                            </button>
                        </div>
                    </div>

                    <!-- Guidelines -->
                    <div class="glass-panel-wrapper" style="position: sticky; top: 160px; margin-top: 24px;">
                        <div class="glass-panel-header">
                            <h3><i class="fas fa-lightbulb" style="color:#fbbf24;"></i> Quick Guide</h3>
                            <p>Helpful tips for automation</p>
                        </div>
                        <div class="glass-panel-body">
                            <ul class="tips-list">
                                <li>
                                    <i class="fas fa-circle-info"></i>
                                    <div><strong>SMS Credits:</strong> Ensure you keep your balance topped up to keep triggers firing.</div>
                                </li>
                                <li>
                                    <i class="fas fa-arrows-spin"></i>
                                    <div><strong>Cron Execution:</strong> System check cron scripts evaluate customer states every hour.</div>
                                </li>
                                <li>
                                    <i class="fas fa-envelope-open-text"></i>
                                    <div><strong>Single Alert Cycle:</strong> Expiry alerts are dispatched exactly once per subscription period.</div>
                                </li>
                                <li>
                                    <i class="fas fa-code"></i>
                                    <div><strong>Placeholders:</strong> Wrap attributes in curly braces (e.g. <code>{name}</code>) to render dynamically.</div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </main>
    <script>
        function insertDueTag(tag) {
            const el = document.getElementById('due_disable_sms_template');
            if (!el) return;
            const start = el.selectionStart;
            const end = el.selectionEnd;
            el.value = el.value.substring(0, start) + tag + el.value.substring(end);
            el.focus();
            el.selectionStart = el.selectionEnd = start + tag.length;
        }
        function setDueDefaultTemplate() {
            const el = document.getElementById('due_disable_sms_template');
            if (el) {
                el.value = 'Dear {name}, your internet line ({username}) has been temporarily disabled due to an unpaid bill of {due_amount} BDT. Please pay your bill to restore service. - {company_name}';
            }
        }
    </script>
</body>

</html>
