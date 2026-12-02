<?php
// admin/piprapay_settings.php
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

if (!class_exists('PipraPayHelper')) {
    if (file_exists($project_root . 'includes/piprapay_helper.php')) {
        require_once $project_root . 'includes/piprapay_helper.php';
    } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/piprapay_helper.php')) {
        require_once ROOTPATH . 'includes/piprapay_helper.php';
    }
}

// Handle return from 10 BDT test payment
if (isset($_GET['pp_test_return']) && !empty($_GET['transaction_ref'])) {
    $pp_ref = trim($_GET['transaction_ref']);
    if (class_exists('PipraPayHelper')) {
        $vRes = PipraPayHelper::verifyPayment($pp_ref, null);
        if (!empty($vRes['success'])) {
            $success = "Test Payment Verified! Status: SUCCESS | Amount: " . number_format((float)$vRes['amount'], 2) . " BDT | Gateway: " . ($vRes['payment_method'] ?? 'PipraPay') . " | Ref: " . $pp_ref;
        } else {
            $error = "Test Payment Status (" . ($_GET['pp_status'] ?? ($vRes['status'] ?? 'Failed')) . "): " . ($vRes['message'] ?? 'Payment not completed.');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::verifyPost();

    if (isset($_POST['test_piprapay_payment'])) {
        if (class_exists('PipraPayHelper')) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'isp.nur-lab.com';
            $returnUrl = $scheme . '://' . $host . '/admin/piprapay-settings?pp_test_return=1';
            $res = PipraPayHelper::createPayment([
                'customerName'  => $_SESSION['admin_username'] ?? 'Super Admin Test',
                'customerEmail' => 'admin@isp.nur-lab.com',
                'customerPhone' => '01700000000',
                'amount'        => 10,
                'currency'      => 'BDT',
                'redirect_url'  => $returnUrl,
                'metadata'      => ['type' => 'admin_test_payment', 'amount' => 10]
            ], null);

            if (!empty($res['payment_url'])) {
                header("Location: " . $res['payment_url']);
                exit;
            } else {
                $error = "Test Payment Failed: " . ($res['message'] ?? 'Unable to connect to PipraPay.');
            }
        }
    } else {
        $api_key = trim($_POST['piprapay_api_key'] ?? '');
        $api_url = rtrim(trim($_POST['piprapay_api_url'] ?? ''), '/');
        $status = $_POST['piprapay_status'] ?? 'disabled';

        $keys = [
            'piprapay_api_key' => $api_key,
            'piprapay_api_url' => $api_url,
            'piprapay_status' => $status
        ];

        foreach ($keys as $key => $val) {
            $chk = $db->fetchOne("SELECT id FROM settings WHERE setting_key = ?", [$key]);
            if ($chk) {
                $db->exec("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$val, $key]);
            } else {
                $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $val]);
            }
        }

        $success = "PipraPay (pay.nur-lab.com) settings updated successfully!";
    }
}

$settings_raw = $db->fetchAll("SELECT * FROM settings WHERE setting_key LIKE 'piprapay_%'");
$config = [
    'piprapay_api_key' => '',
    'piprapay_api_url' => '',
    'piprapay_status' => 'disabled'
];
foreach ($settings_raw as $s) {
    $config[$s['setting_key']] = $s['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PipraPay Configuration | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
        body { font-family: 'Inter', sans-serif; }
        h2, h3, h4 { font-family: 'Outfit', sans-serif; }

        .main-content { padding-top: 20px !important; }

        /* ── Page Header ── */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 14px;
        }
        .page-title-glow {
            background: linear-gradient(135deg, #ffffff 0%, #a5b4fc 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
            font-size: 26px;
            margin: 0;
        }

        /* ── Alert Banners ── */
        .alert-success {
            padding: 12px 18px;
            background: rgba(16,185,129,0.12);
            color: #34d399;
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid rgba(16,185,129,0.25);
            display: flex; align-items: center; gap: 10px;
            font-size: 14px; font-weight: 500;
        }

        /* ── Glass Cards ── */
        .glass-card {
            background: rgba(15, 23, 42, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 26px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            margin-bottom: 24px;
        }
        .card-title {
            font-size: 16px;
            font-weight: 700;
            color: #fff;
            margin: 0 0 18px 0;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ── Grid Layout ── */
        .form-grid-2cols {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 24px;
            align-items: start;
        }

        /* ── Form Inputs ── */
        .form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 18px; }
        .form-label {
            font-size: 11px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-input {
            background: rgba(15, 23, 42, 0.7) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            border-radius: 10px !important;
            color: #fff !important;
            padding: 10px 14px !important;
            font-size: 13.5px !important;
            height: 42px;
            transition: all 0.2s !important;
            outline: none !important;
            width: 100%;
            box-sizing: border-box;
        }
        .form-input:focus {
            border-color: rgba(99,102,241,0.7) !important;
            background: rgba(99,102,241,0.08) !important;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.18) !important;
        }
        select.form-input option { background: #0f172a; color: #fff; }

        .info-box {
            background: rgba(99, 102, 241, 0.08);
            border: 1px solid rgba(99, 102, 241, 0.25);
            border-radius: 12px;
            padding: 14px 16px;
            margin: 18px 0;
            font-size: 13px;
            color: #cbd5e1;
            line-height: 1.6;
        }
        .info-box code {
            display: inline-block;
            background: rgba(15, 23, 42, 0.8);
            color: #60a5fa;
            padding: 4px 10px;
            border-radius: 6px;
            font-family: monospace;
            margin-top: 6px;
            font-size: 12px;
            border: 1px solid rgba(96, 165, 250, 0.2);
            word-break: break-all;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6) !important;
            border: none;
            border-radius: 12px;
            color: white !important;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
            box-shadow: 0 4px 18px rgba(99,102,241,0.35);
            width: 100%;
        }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 24px rgba(99,102,241,0.45); }

        .step-list { display: flex; flex-direction: column; gap: 12px; font-size: 13px; color: #94a3b8; }
        .step-item { display: flex; align-items: flex-start; gap: 10px; line-height: 1.5; }
        .step-number {
            width: 24px; height: 24px;
            border-radius: 50%;
            background: rgba(99, 102, 241, 0.15);
            color: #818cf8;
            border: 1px solid rgba(99, 102, 241, 0.3);
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700;
            flex-shrink: 0;
        }

        @media (max-width: 980px) {
            .form-grid-2cols { grid-template-columns: 1fr !important; }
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
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h2 class="page-title-glow"><i class="fas fa-credit-card" style="color:#6366f1;-webkit-text-fill-color:#6366f1;margin-right:10px;"></i>PipraPay (pay.nur-lab.com) Configuration</h2>
                <p style="color:#64748b;font-size:14px;margin:4px 0 0 0;">Setup automated payment gateway (PipraPay V3) for subscriptions, SMS credit top-ups, and wallet deposits.</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-success" style="background: rgba(239,68,68,0.12); color: #f87171; border-color: rgba(239,68,68,0.25);">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="form-grid-2cols">
            <!-- Left: Credentials Form -->
            <div class="glass-card">
                <h4 class="card-title">
                    <i class="fas fa-key" style="color:#6366f1;"></i> API Credentials & Status
                </h4>

                <form method="POST">
                    <?= CSRF::tokenField() ?>

                    <div class="form-group">
                        <label class="form-label">Gateway Status</label>
                        <select name="piprapay_status" class="form-input">
                            <option value="enabled" <?= $config['piprapay_status'] === 'enabled' ? 'selected' : '' ?>>Enabled (Active)</option>
                            <option value="disabled" <?= $config['piprapay_status'] === 'disabled' ? 'selected' : '' ?>>Disabled (Inactive)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Base API URL</label>
                        <input type="url" name="piprapay_api_url" class="form-input"
                            placeholder="https://pay.nur-lab.com/api"
                            value="<?= htmlspecialchars($config['piprapay_api_url']) ?>" required>
                        <span style="color: #64748b; font-size: 11px; margin-top:2px;">Enter base API URL up to /api (endpoints like /checkout/redirect are appended automatically)</span>
                    </div>

                    <div class="form-group">
                        <label class="form-label">PipraPay Brand API Key (MHS-PIPRAPAY-API-KEY)</label>
                        <input type="text" name="piprapay_api_key" class="form-input"
                            style="font-family: monospace; letter-spacing: 0.5px;" placeholder="Enter your pay.nur-lab.com API Key"
                            value="<?= htmlspecialchars($config['piprapay_api_key']) ?>" required>
                    </div>

                    <div class="info-box">
                        <i class="fas fa-info-circle" style="color:#6366f1; margin-right:6px;"></i>
                        <strong>Webhook / IPN URL:</strong> Automatically sent with every checkout request, or you can reference:<br>
                        <code><?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . ($_SERVER['HTTP_HOST'] ?? 'isp.nur-lab.com') ?>/gateways/piprapay/callback</code>
                    </div>

                    <div style="display:flex; gap:12px; flex-wrap:wrap;">
                        <button type="submit" class="btn-primary" style="flex:1;">
                            <i class="fas fa-save"></i> Save Configuration
                        </button>
                        <button type="submit" name="test_piprapay_payment" value="1" formnovalidate class="btn-primary" style="flex:1; background: linear-gradient(135deg, #10b981, #059669) !important; box-shadow: 0 4px 18px rgba(16,185,129,0.35);">
                            <i class="fas fa-vial"></i> Test 10 BDT Payment
                        </button>
                    </div>
                </form>
            </div>

            <!-- Right: Instructions & Workflow -->
            <div class="glass-card" style="background: rgba(15, 23, 42, 0.45);">
                <h4 class="card-title">
                    <i class="fas fa-cogs" style="color:#10b981;"></i> Automated Integration Workflow
                </h4>

                <div class="step-list">
                    <div class="step-item">
                        <div class="step-number">1</div>
                        <div>Tenant ISP Admin clicks <strong>Renew Package</strong>, <strong>Recharge SMS</strong>, or <strong>Add Wallet Balance</strong>.</div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">2</div>
                        <div>System calls <code>/api/checkout/redirect</code> on <strong>pay.nur-lab.com</strong> using <code>MHS-PIPRAPAY-API-KEY</code>.</div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">3</div>
                        <div>The user is redirected to the secure <strong>pay.nur-lab.com</strong> checkout page.</div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">4</div>
                        <div>Upon successful payment, <strong>pay.nur-lab.com</strong> triggers a webhook POST and redirects back with <code>transaction_ref</code>.</div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">5</div>
                        <div>The system verifies via <code>/api/verify-payment</code>, extends subscription duration, or credits SMS/Wallet balance.</div>
                    </div>
                </div>

                <div style="margin-top: 22px; padding: 14px; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.25); border-radius: 12px; font-size: 12.5px; color: #fbbf24; display:flex; gap:10px; align-items:flex-start;">
                    <i class="fas fa-shield-alt" style="font-size:16px; flex-shrink:0; margin-top:2px;"></i>
                    <div><strong>Security Note:</strong> Always ensure your API key has both <code>create_payment</code> and <code>verify_payment</code> scopes enabled on <strong>pay.nur-lab.com</strong>.</div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
