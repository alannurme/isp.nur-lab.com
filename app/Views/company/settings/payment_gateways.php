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

// --- Self-Healing Database Check ---
$cols_needed = [
    'eps_merchant_id' => 'TEXT', 'eps_store_id' => 'TEXT', 'eps_username' => 'TEXT', 'eps_password' => 'TEXT', 
    'eps_hash_key' => 'TEXT', 'eps_status' => "VARCHAR(50) DEFAULT 'disabled'", 'eps_mode' => "VARCHAR(50) DEFAULT 'sandbox'",
    'uddoktapay_status' => "VARCHAR(50) DEFAULT 'disabled'", 'uddoktapay_api_key' => 'TEXT', 'uddoktapay_api_url' => 'TEXT',
    'bkash_status' => "VARCHAR(50) DEFAULT 'disabled'", 'bkash_app_key' => 'TEXT', 'bkash_app_secret' => 'TEXT', 
    'bkash_username' => 'TEXT', 'bkash_password' => 'TEXT', 'bkash_mode' => "VARCHAR(50) DEFAULT 'sandbox'",
    'aamarpay_status' => "VARCHAR(50) DEFAULT 'disabled'", 'aamarpay_store_id' => 'TEXT', 'aamarpay_signature_key' => 'TEXT', 
    'aamarpay_api_url' => 'TEXT', 'aamarpay_mode' => "VARCHAR(50) DEFAULT 'sandbox'",
    'sslcommerz_status' => "VARCHAR(50) DEFAULT 'disabled'", 'sslcommerz_store_id' => 'TEXT', 'sslcommerz_store_password' => 'TEXT', 
    'sslcommerz_mode' => "VARCHAR(50) DEFAULT 'sandbox'",
    'paystation_status' => "VARCHAR(50) DEFAULT 'disabled'", 'paystation_merchant_id' => 'TEXT', 'paystation_password' => 'TEXT',
    'piprapay_status' => "VARCHAR(50) DEFAULT 'disabled'", 'piprapay_api_key' => 'TEXT', 'piprapay_api_url' => 'TEXT',
    'nurlabpay_status' => "VARCHAR(50) DEFAULT 'disabled'", 'nurlabpay_api_key' => 'TEXT', 'nurlabpay_api_url' => 'TEXT',
    'allowed_gateways' => "TEXT"
];
$existing_cols = method_exists($db, 'getTableColumns') ? $db->getTableColumns('companies') : [];
foreach ($cols_needed as $col => $def) {
    if (!empty($existing_cols) && !in_array($col, $existing_cols)) {
        try { $db->exec("ALTER TABLE companies ADD COLUMN $col $def"); } catch (Exception $e) {}
    }
}

$success_msg = $_SESSION['success'] ?? "";
unset($_SESSION['success']);
$error_msg = $_SESSION['error'] ?? "";
unset($_SESSION['error']);

if (isset($_GET['pp_test_return']) && !empty($_GET['transaction_ref'])) {
    if (!class_exists('PipraPayHelper')) {
        $pp_h = defined('ROOTPATH') ? ROOTPATH . 'includes/piprapay_helper.php' : __DIR__ . '/../../../includes/piprapay_helper.php';
        if (file_exists($pp_h)) require_once $pp_h;
    }
    if (class_exists('PipraPayHelper')) {
        $vRes = PipraPayHelper::verifyPayment(trim($_GET['transaction_ref']), $company_id);
        if (!empty($vRes['success'])) {
            $success_msg = "PipraPay Test Payment Verified! Amount: " . number_format((float)$vRes['amount'], 2) . " BDT | Ref: " . htmlspecialchars($_GET['transaction_ref']);
        } else {
            $error_msg = "PipraPay Test Status (" . htmlspecialchars($_GET['pp_status'] ?? 'Failed') . "): " . ($vRes['message'] ?? 'Not completed.');
        }
    }
}

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (class_exists('CSRF')) {
        CSRF::verifyPost();
    }

    $gateway_name = $_POST['gateway_name'] ?? '';
    $updated = false;

    try {
        if ($gateway_name === 'eps') {
            $db->exec(
                "UPDATE companies SET eps_status = ?, eps_mode = ?, eps_merchant_id = ?, eps_store_id = ?, eps_username = ?, eps_password = ?, eps_hash_key = ? WHERE id = ?",
                [$_POST['eps_status'] ?? 'disabled', $_POST['eps_mode'] ?? 'sandbox', $_POST['eps_merchant_id'] ?? '', $_POST['eps_store_id'] ?? '', $_POST['eps_username'] ?? '', $_POST['eps_password'] ?? '', $_POST['eps_hash_key'] ?? '', $company_id]
            );
            $updated = true;
        } elseif ($gateway_name === 'uddoktapay') {
            $db->exec(
                "UPDATE companies SET uddoktapay_status = ?, uddoktapay_api_key = ?, uddoktapay_api_url = ? WHERE id = ?",
                [$_POST['uddoktapay_status'] ?? 'disabled', $_POST['uddoktapay_api_key'] ?? '', $_POST['uddoktapay_api_url'] ?? '', $company_id]
            );
            $updated = true;
        } elseif ($gateway_name === 'piprapay' || $gateway_name === 'nurlabpay') {
            $status = $_POST['piprapay_status'] ?? $_POST['nurlabpay_status'] ?? 'disabled';
            $api_key = trim($_POST['piprapay_api_key'] ?? $_POST['nurlabpay_api_key'] ?? '');
            $api_url = rtrim(trim($_POST['piprapay_api_url'] ?? $_POST['nurlabpay_api_url'] ?? ''), '/');
            $db->exec(
                "UPDATE companies SET piprapay_status = ?, piprapay_api_key = ?, piprapay_api_url = ? WHERE id = ?",
                [$status, $api_key, $api_url, $company_id]
            );
            $updated = true;
        } elseif ($gateway_name === 'bkash') {
            $db->exec(
                "UPDATE companies SET bkash_status = ?, bkash_mode = ?, bkash_app_key = ?, bkash_app_secret = ?, bkash_username = ?, bkash_password = ? WHERE id = ?",
                [$_POST['bkash_status'] ?? 'disabled', $_POST['bkash_mode'] ?? 'sandbox', $_POST['bkash_app_key'] ?? '', $_POST['bkash_app_secret'] ?? '', $_POST['bkash_username'] ?? '', $_POST['bkash_password'] ?? '', $company_id]
            );
            $updated = true;
        } elseif ($gateway_name === 'aamarpay') {
            $db->exec(
                "UPDATE companies SET aamarpay_status = ?, aamarpay_mode = ?, aamarpay_store_id = ?, aamarpay_signature_key = ?, aamarpay_api_url = ? WHERE id = ?",
                [$_POST['aamarpay_status'] ?? 'disabled', $_POST['aamarpay_mode'] ?? 'sandbox', $_POST['aamarpay_store_id'] ?? '', $_POST['aamarpay_signature_key'] ?? '', $_POST['aamarpay_api_url'] ?? '', $company_id]
            );
            $updated = true;
        } elseif ($gateway_name === 'sslcommerz') {
            $db->exec(
                "UPDATE companies SET sslcommerz_status = ?, sslcommerz_mode = ?, sslcommerz_store_id = ?, sslcommerz_store_password = ? WHERE id = ?",
                [$_POST['sslcommerz_status'] ?? 'disabled', $_POST['sslcommerz_mode'] ?? 'sandbox', $_POST['sslcommerz_store_id'] ?? '', $_POST['sslcommerz_store_password'] ?? '', $company_id]
            );
            $updated = true;
        } elseif ($gateway_name === 'paystation') {
            $db->exec(
                "UPDATE companies SET paystation_status = ?, paystation_merchant_id = ?, paystation_password = ? WHERE id = ?",
                [$_POST['paystation_status'] ?? 'disabled', $_POST['paystation_merchant_id'] ?? '', $_POST['paystation_password'] ?? '', $company_id]
            );
            $updated = true;
        } elseif ($gateway_name === 'piprapay' || $gateway_name === 'nurlabpay') {
            $status = $_POST['nurlabpay_status'] ?? $_POST['piprapay_status'] ?? 'disabled';
            $api_key = $_POST['nurlabpay_api_key'] ?? $_POST['piprapay_api_key'] ?? '';
            $api_url = $_POST['nurlabpay_api_url'] ?? $_POST['piprapay_api_url'] ?? '';
            $db->exec(
                "UPDATE companies SET piprapay_status = ?, piprapay_api_key = ?, piprapay_api_url = ?, nurlabpay_status = ?, nurlabpay_api_key = ?, nurlabpay_api_url = ? WHERE id = ?",
                [$status, $api_key, $api_url, $status, $api_key, $api_url, $company_id]
            );
            $updated = true;
        } elseif ($gateway_name === 'preference') {
            $db->exec(
                "UPDATE companies SET use_global_gateways = ? WHERE id = ?",
                [isset($_POST['use_global_gateways']) ? 1 : 0, $company_id]
            );
            $updated = true;
        }

        if ($updated) {
            $_SESSION['success'] = ucfirst($gateway_name) . " settings updated successfully!";
            header("Location: " . (function_exists('base_url') ? base_url('company/settings/payment_gateways') : "payment_gateways.php"));
            exit;
        }
    } catch (Exception $e) {
        $error_msg = "Error updating settings: " . $e->getMessage();
    }
}

// Fetch current company data
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$global_settings_raw = $db->fetchAll("SELECT * FROM settings");
$global_settings = [];
foreach ($global_settings_raw as $s) {
    $global_settings[$s['setting_key']] = $s['setting_value'];
}
$site_name = $global_settings['site_name'] ?? 'NUR LAB ISP';
$commission_percent = $global_settings['gateway_commission'] ?? 10;
$allowed_gateways = ['bkash', 'uddoktapay', 'piprapay', 'eps', 'global'];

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
    <title>Payment Gateways | <?= htmlspecialchars($site_name) ?></title>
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
        
        .gateway-section {
            background: rgba(255, 255, 255, 0.01);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 24px;
        }
        .gateway-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--glass-border);
        }

        /* Switch Toggles */
        .switch {
            position: relative;
            display: inline-block;
            width: 46px;
            height: 24px;
        }
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #374151;
            transition: .3s;
            border-radius: 22px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
        }
        input:checked + .slider {
            background-color: #10b981;
        }
        input:checked + .slider:before {
            transform: translateX(22px);
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .glass-panel-wrapper {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .gateway-section {
            background: #fafafa !important;
            border: 1px solid rgba(0, 0, 0, 0.06) !important;
        }
        .gateway-header {
            border-bottom: 1px solid rgba(0,0,0,0.06) !important;
        }
        .input-field {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        .slider {
            background-color: #cbd5e1 !important;
        }
        input:checked + .slider {
            background-color: #10b981 !important;
        }
        <?php else: ?>
        .glass-panel-wrapper {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .gateway-section {
            background: rgba(255, 255, 255, 0.01) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .gateway-header {
            border-bottom: 1px solid var(--glass-border) !important;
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
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Payment Gateways</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Configure payment processors, API credentials, checkout environment sandboxes.</p>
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

            <?php if (in_array('global', $allowed_gateways)): ?>
            <!-- Gateway Preference -->
            <form action="<?= base_url('company/settings/payment_gateways') ?>" method="POST" class="gateway-section" style="border-left: 4px solid var(--primary); background: rgba(99, 102, 241, 0.03);">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <input type="hidden" name="gateway_name" value="preference">
                <div class="gateway-header" style="border-bottom: none; margin-bottom: 0; padding-bottom: 0;">
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(99, 102, 241, 0.15); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-server" style="color: var(--primary); font-size:18px;"></i>
                        </div>
                        <div>
                            <h4 style="margin: 0; font-size: 15px; font-weight:700;">Global Gateway Preference</h4>
                            <p style="margin: 4px 0 0; font-size: 12px; color: var(--text-muted); line-height:1.4;">
                                Use Super Admin's payment gateways instead of your own.
                                <br>
                                <span style="color: #f59e0b; font-weight: 600;">Note: A <?= $commission_percent ?>% service charge will be deducted from each customer transaction when this is enabled.</span>
                            </p>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <span style="font-size: 13px; color: var(--text-muted); font-weight:600;"><?= ($company['use_global_gateways'] ?? 0) ? 'Enabled' : 'Disabled' ?></span>
                        <label class="switch">
                            <input type="checkbox" name="use_global_gateways" value="1" onchange="this.form.submit()" <?= ($company['use_global_gateways'] ?? 0) ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
            </form>
            <?php endif; ?>

            <?php if (in_array('eps', $allowed_gateways)): ?>
            <!-- EPS Gateway -->
            <form action="<?= base_url('company/settings/payment_gateways') ?>" method="POST" class="gateway-section">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <input type="hidden" name="gateway_name" value="eps">
                <div class="gateway-header">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-university" style="color: #818cf8; font-size: 18px;"></i>
                        <h4 style="margin: 0; font-size: 16px; font-weight:700; color: #818cf8;">EPS Gateway</h4>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="eps_status" value="enabled" <?= ($company['eps_status'] ?? 'disabled') === 'enabled' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; margin-bottom:16px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Gateway Mode</label>
                        <select name="eps_mode" class="input-field" style="border-radius:10px; height:40px;">
                            <option value="sandbox" <?= ($company['eps_mode'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' ?>>Sandbox (Test)</option>
                            <option value="live" <?= ($company['eps_mode'] ?? 'sandbox') === 'live' ? 'selected' : '' ?>>Live (Production)</option>
                        </select>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Merchant ID</label>
                        <input type="text" name="eps_merchant_id" class="input-field" value="<?= htmlspecialchars($company['eps_merchant_id'] ?? '') ?>" placeholder="Merchant ID" style="border-radius:10px;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; margin-bottom:16px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Store ID</label>
                        <input type="text" name="eps_store_id" class="input-field" value="<?= htmlspecialchars($company['eps_store_id'] ?? '') ?>" placeholder="Store ID" style="border-radius:10px;">
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">API Username</label>
                        <input type="text" name="eps_username" class="input-field" value="<?= htmlspecialchars($company['eps_username'] ?? '') ?>" placeholder="API Username" style="border-radius:10px;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; margin-bottom:16px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">API Password</label>
                        <input type="password" name="eps_password" class="input-field" value="<?= htmlspecialchars($company['eps_password'] ?? '') ?>" placeholder="API Password" style="border-radius:10px;">
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Hash Key</label>
                        <input type="password" name="eps_hash_key" class="input-field" value="<?= htmlspecialchars($company['eps_hash_key'] ?? '') ?>" placeholder="Hash Key" style="border-radius:10px;">
                    </div>
                </div>
                <div style="display:flex; justify-content:flex-end; margin-top: 15px;">
                    <button type="submit" class="filter-btn active" style="height:36px; padding:0 24px; border:none; cursor:pointer;">Save EPS Settings</button>
                </div>
            </form>
            <?php endif; ?>

            <?php if (in_array('uddoktapay', $allowed_gateways)): ?>
            <!-- UddoktaPay -->
            <form action="<?= base_url('company/settings/payment_gateways') ?>" method="POST" class="gateway-section">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <input type="hidden" name="gateway_name" value="uddoktapay">
                <div class="gateway-header">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-rocket" style="color: #10b981;"></i>
                        <h4 style="margin: 0; font-size: 16px; font-weight:700; color: #10b981;">UddoktaPay</h4>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="uddoktapay_status" value="enabled" <?= ($company['uddoktapay_status'] ?? 'disabled') === 'enabled' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div style="display:flex; flex-direction:column; gap:16px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">API URL</label>
                        <input type="text" name="uddoktapay_api_url" class="input-field" value="<?= htmlspecialchars($company['uddoktapay_api_url'] ?? '') ?>" placeholder="e.g. https://panel.uddoktapay.com/api/checkout-v2" style="border-radius:10px;">
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">API Key</label>
                        <input type="password" name="uddoktapay_api_key" class="input-field" value="<?= htmlspecialchars($company['uddoktapay_api_key'] ?? '') ?>" placeholder="API Key" style="border-radius:10px;">
                    </div>
                </div>
                <div style="display:flex; justify-content:flex-end; margin-top: 20px;">
                    <button type="submit" class="filter-btn active" style="height:36px; padding:0 24px; border:none; cursor:pointer;">Save UddoktaPay Settings</button>
                </div>
            </form>
            <?php endif; ?>

            <?php if (in_array('piprapay', $allowed_gateways)): ?>
            <!-- PipraPay (pay.nur-lab.com) -->
            <form action="<?= base_url('company/settings/payment_gateways') ?>" method="POST" class="gateway-section">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <input type="hidden" name="gateway_name" value="piprapay">
                <div class="gateway-header">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-credit-card" style="color: #14b8a6;"></i>
                        <h4 style="margin: 0; font-size: 16px; font-weight:700; color: #14b8a6;">PipraPay (pay.nur-lab.com)</h4>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="piprapay_status" value="enabled" <?= ($company['piprapay_status'] ?? 'disabled') === 'enabled' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div style="display:flex; flex-direction:column; gap:16px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Base API URL (up to /api)</label>
                        <input type="text" name="piprapay_api_url" class="input-field" value="<?= htmlspecialchars($company['piprapay_api_url'] ?? '') ?>" placeholder="e.g. https://pay.nur-lab.com/api" style="border-radius:10px;">
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Brand API Key (MHS-PIPRAPAY-API-KEY)</label>
                        <input type="password" name="piprapay_api_key" class="input-field" value="<?= htmlspecialchars($company['piprapay_api_key'] ?? '') ?>" placeholder="Enter your pay.nur-lab.com API Key" style="border-radius:10px;">
                    </div>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top: 20px; flex-wrap:wrap;">
                    <button type="submit" name="test_piprapay_payment" value="1" class="filter-btn" style="height:36px; padding:0 18px; border:1px solid rgba(16,185,129,0.4); background:rgba(16,185,129,0.15); color:#34d399; cursor:pointer; font-weight:700;">
                        <i class="fas fa-vial"></i> Test 10 BDT
                    </button>
                    <button type="submit" class="filter-btn active" style="height:36px; padding:0 24px; border:none; cursor:pointer;">Save PipraPay Settings</button>
                </div>
            </form>
            <?php endif; ?>

            <?php if (in_array('bkash', $allowed_gateways)): ?>
            <!-- bKash Checkout -->
            <form action="<?= base_url('company/settings/payment_gateways') ?>" method="POST" class="gateway-section">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <input type="hidden" name="gateway_name" value="bkash">
                <div class="gateway-header">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-wallet" style="color: #d11277; font-size: 20px;"></i>
                        <h4 style="margin: 0; font-size: 16px; font-weight:700; color: #d11277;">bKash Checkout</h4>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="bkash_status" value="enabled" <?= ($company['bkash_status'] ?? 'disabled') === 'enabled' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; margin-bottom:16px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Gateway Mode</label>
                        <select name="bkash_mode" class="input-field" style="border-radius:10px; height:40px;">
                            <option value="sandbox" <?= ($company['bkash_mode'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' ?>>Sandbox (Test)</option>
                            <option value="live" <?= ($company['bkash_mode'] ?? 'sandbox') === 'live' ? 'selected' : '' ?>>Live (Production)</option>
                        </select>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">App Key</label>
                        <input type="text" name="bkash_app_key" class="input-field" value="<?= htmlspecialchars($company['bkash_app_key'] ?? '') ?>" placeholder="App Key" style="border-radius:10px;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; margin-bottom:16px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">App Secret</label>
                        <input type="password" name="bkash_app_secret" class="input-field" value="<?= htmlspecialchars($company['bkash_app_secret'] ?? '') ?>" placeholder="App Secret" style="border-radius:10px;">
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Username</label>
                        <input type="text" name="bkash_username" class="input-field" value="<?= htmlspecialchars($company['bkash_username'] ?? '') ?>" placeholder="Username" style="border-radius:10px;">
                    </div>
                </div>

                <div style="display:flex; flex-direction:column; gap:6px; margin-bottom:16px;">
                    <label style="font-size:12px; font-weight:600;">Password</label>
                    <input type="password" name="bkash_password" class="input-field" value="<?= htmlspecialchars($company['bkash_password'] ?? '') ?>" placeholder="Password" style="border-radius:10px;">
                </div>
                <div style="display:flex; justify-content:flex-end; margin-top: 15px;">
                    <button type="submit" class="filter-btn active" style="height:36px; padding:0 24px; border:none; cursor:pointer;">Save bKash Settings</button>
                </div>
            </form>
            <?php endif; ?>

        </div>
    </main>
</body>
</html>