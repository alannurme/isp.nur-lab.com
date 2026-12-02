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

$db = Database::getInstance();

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

// Auto-expire credits if expiry date has passed
try {
    $db->exec("UPDATE company_sms_credits SET balance = 0 WHERE company_id = ? AND expiry_date IS NOT NULL AND expiry_date < NOW() AND balance > 0", [$company_id]);
} catch (\Throwable $e) {}

// Create/Fetch Credit Record
$credit = $db->fetchOne("SELECT * FROM company_sms_credits WHERE company_id = ?", [$company_id]);
if (!$credit) {
    $db->exec("INSERT INTO company_sms_credits (company_id, balance, expiry_date) VALUES (?, 0, DATE_ADD(NOW(), INTERVAL 30 DAY))", [$company_id]);
    $credit = $db->fetchOne("SELECT * FROM company_sms_credits WHERE company_id = ?", [$company_id]);
}
$is_expired = (!empty($credit['expiry_date']) && strtotime($credit['expiry_date']) < time());
$balance = $is_expired ? 0 : (int)$credit['balance'];
$expiry_timestamp = (!empty($credit['expiry_date'])) ? strtotime($credit['expiry_date']) : null;
$expiry_date = $expiry_timestamp ? date('d M Y', $expiry_timestamp) : 'N/A';
$error = '';
$success = '';

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_recharge'])) {
    CSRF::verifyPost();

    $amount = (int) $_POST['amount'];
    $gateway_id = !empty($_POST['gateway_id']) ? (int) $_POST['gateway_id'] : null;
    $transaction_id = !empty($_POST['transaction_id']) ? trim($_POST['transaction_id']) : null;
    $notes = !empty($_POST['notes']) ? trim($_POST['notes']) : null;
    
    if ($amount < 10) {
        $error = "Minimum recharge amount is 10 SMS.";
    } elseif ($gateway_id && empty($transaction_id)) {
        $error = "Transaction ID is required when using a payment gateway.";
    } else {
        $db->exec(
            "INSERT INTO sms_recharge_requests (company_id, requested_amount, payment_gateway_id, transaction_id, notes) VALUES (?, ?, ?, ?, ?)", 
            [$company_id, $amount, $gateway_id, $transaction_id, $notes]
        );
        $success = "Recharge request submitted successfully! Admin will review your payment shortly.";

        // --- Super Admin Notification ---
        if (file_exists(ROOTPATH . 'includes/notification_helper.php')) {
            require_once ROOTPATH . 'includes/notification_helper.php';
        }
        NotificationHelper::create(0, 'superadmin', null, 'New SMS Recharge Request', "Company #{$company_id} requested $amount SMS. Transaction ID: $transaction_id", 'info');
        
        $last_id = $db->lastInsertId();
        if (file_exists(ROOTPATH . 'includes/sms_helper.php')) {
            require_once ROOTPATH . 'includes/sms_helper.php';
        }
        SMSHelper::sendAdminRechargeAlert($last_id);
    }
}

// Fetch Request History
$requests = $db->fetchAll("SELECT * FROM sms_recharge_requests WHERE company_id = ? ORDER BY id DESC LIMIT 10", [$company_id]);

// Fetch Manual Payment Gateways
$payment_gateways = $db->fetchAll("SELECT * FROM payment_gateways WHERE status = 'active'");

$up_status_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'uddoktapay_status'");
$up_enabled = ($up_status_row && $up_status_row['setting_value'] === 'enabled');

$ps_status_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'paystation_status'");
$ps_enabled = ($ps_status_row && $ps_status_row['setting_value'] === 'enabled');

$pp_status_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'piprapay_status'");
if (!$pp_status_row || empty($pp_status_row['setting_value'])) {
    $pp_status_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'nurlabpay_status'");
}
$pp_enabled = ($pp_status_row && $pp_status_row['setting_value'] === 'enabled');

if (isset($_GET['pay_status'])) {
    if ($_GET['pay_status'] === 'success') {
        $success = "Payment successful! SMS credits added automatically.";

        if (!empty($_GET['tran_id'])) {
            $tran_id = $_GET['tran_id'];

            $check_pay = $db->fetchOne("SELECT id, status, gateway_name, gateway_transaction_id FROM automated_payments WHERE transaction_id = ?", [$tran_id]);
            $v_res = null;
            if (!$check_pay || $check_pay['status'] === 'pending') {
                $gateway_name = $check_pay['gateway_name'] ?? 'piprapay';
                if ($gateway_name === 'piprapay' || $gateway_name === 'nurlabpay') {
                    if (file_exists($project_root . 'includes/piprapay_helper.php')) {
                        require_once $project_root . 'includes/piprapay_helper.php';
                    } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/piprapay_helper.php')) {
                        require_once ROOTPATH . 'includes/piprapay_helper.php';
                    }
                    if (class_exists('PipraPayHelper')) {
                        $pp_id = $_GET['transaction_ref'] ?? ($check_pay['gateway_transaction_id'] ?? $tran_id);
                        $v_res = PipraPayHelper::verifyPayment($pp_id);
                    }
                } else {
                    if (file_exists($project_root . 'includes/uddoktapay_helper.php')) {
                        require_once $project_root . 'includes/uddoktapay_helper.php';
                    } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/uddoktapay_helper.php')) {
                        require_once ROOTPATH . 'includes/uddoktapay_helper.php';
                    }
                    if (class_exists('UddoktaPayHelper')) {
                        $v_res = UddoktaPayHelper::verifyPayment($tran_id);
                    }
                }
                
                if ($v_res && (strtoupper($v_res['status'] ?? '') === 'COMPLETED' || strtoupper($v_res['status'] ?? '') === 'SUCCESS')) {
                    $meta = $v_res['metadata'] ?? [];
                    if (is_string($meta)) {
                        $meta = json_decode($meta, true) ?: [];
                    }
                    $p_comp_id = $meta['company_id'] ?? $company_id;
                    $p_type = $meta['type'] ?? 'sms_recharge';
                    $p_sms_amount = (int) ($meta['sms_amount'] ?? 0);

                    if ($check_pay) {
                        $db->exec("UPDATE automated_payments SET status = 'completed', gateway_transaction_id = ?, payload = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?", [
                            $v_res['transaction_id'] ?? '', json_encode($v_res), $check_pay['id']
                        ]);
                    } else {
                        $db->exec("INSERT INTO automated_payments (company_id, transaction_id, amount, payment_type, status, gateway_transaction_id, payload) VALUES (?, ?, ?, ?, 'completed', ?, ?)", [
                            $p_comp_id, $tran_id, (float) ($v_res['amount'] ?? 0), $p_type, $v_res['transaction_id'] ?? '', json_encode($v_res)
                        ]);
                    }

                    if (($p_type === 'sms_recharge' || $p_type === 'company_sms_recharge') && $p_sms_amount > 0) {
                        $already_logged = $db->fetchOne("SELECT id FROM sms_recharge_requests WHERE transaction_id = ?", [$tran_id]);
                        if (!$already_logged) {
                            $db->exec("UPDATE company_sms_credits SET balance = balance + ?, expiry_date = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE company_id = ?", [$p_sms_amount, $p_comp_id]);
                            $db->exec("INSERT INTO sms_recharge_requests (company_id, requested_amount, status, transaction_id, admin_note) VALUES (?, ?, 'approved', ?, 'Auto-verified via online payment (Passive)')", [$p_comp_id, $p_sms_amount, $tran_id]);
                            $success = "Payment verified! " . number_format($p_sms_amount) . " SMS credits added.";
                        }
                    }
                }
            } else {
                // If payment was already completed via webhook IPN, ensure SMS credit request is checked & processed
                $already_logged = $db->fetchOne("SELECT id FROM sms_recharge_requests WHERE transaction_id = ?", [$tran_id]);
                if (!$already_logged) {
                    $payload_data = json_decode($check_pay['payload'] ?? '{}', true) ?: [];
                    $p_sms_amount = (int)($payload_data['sms_amount'] ?? ($payload_data['metadata']['sms_amount'] ?? 30));
                    $p_comp_id = (int)($check_pay['company_id'] ?? $company_id);
                    if ($p_sms_amount > 0 && $p_comp_id > 0) {
                        $db->exec("UPDATE company_sms_credits SET balance = balance + ?, expiry_date = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE company_id = ?", [$p_sms_amount, $p_comp_id]);
                        $db->exec("INSERT INTO sms_recharge_requests (company_id, requested_amount, status, transaction_id, admin_note) VALUES (?, ?, 'approved', ?, 'Auto-verified via online payment (IPN Backfill)')", [$p_comp_id, $p_sms_amount, $tran_id]);
                        $success = "Payment verified! " . number_format($p_sms_amount) . " SMS credits added.";
                    }
                }
            }

            // Always re-fetch updated credit record to show accurate balance on page
            $credit = $db->fetchOne("SELECT * FROM company_sms_credits WHERE company_id = ?", [$company_id]);
            if ($credit) {
                $balance = $credit['balance'];
                $expiry_date = (isset($credit['expiry_date']) && $credit['expiry_date']) ? date('d M Y', strtotime($credit['expiry_date'])) : 'N/A';
            }
        }
    } elseif ($_GET['pay_status'] === 'cancel') {
    }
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
    <title><?= htmlspecialchars($company['company_name']) ?> | SMS Recharge</title>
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
            color: #fff !important;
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

        /* ── Balance Card ── */
        .balance-glow-card {
            background: linear-gradient(135deg, #1e1b4b 0%, #0f172a 100%) !important;
            border: 1px solid rgba(99, 102, 241, 0.25) !important;
            border-radius: 24px;
            padding: 24px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.35);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            height: 100%;
            min-height: 160px;
        }
        .balance-glow-card::after {
            content: '';
            position: absolute;
            bottom: -50px;
            right: -50px;
            width: 150px;
            height: 150px;
            background: #6366f1;
            filter: blur(80px);
            opacity: 0.3;
            border-radius: 50%;
        }
        .balance-header {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #a5b4fc !important;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .balance-val {
            font-size: 44px;
            font-weight: 900;
            color: #ffffff !important;
            margin: 16px 0;
            line-height: 1;
            letter-spacing: -1px;
            display: flex;
            align-items: baseline;
            gap: 8px;
        }
        .balance-val span {
            font-size: 20px;
            color: #818cf8 !important;
            font-weight: 700;
        }
        .balance-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            padding-top: 14px;
            margin-top: auto;
            font-size: 12.5px;
            color: #cbd5e1 !important;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* ── Main Layout Grid ── */
        .recharge-dashboard-grid {
            display: grid;
            grid-template-columns: 1.1fr 1.4fr;
            gap: 24px;
            align-items: start;
        }

        @media (max-width: 1024px) {
            .recharge-dashboard-grid {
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

        /* ── Input styling ── */
        .premium-form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 24px;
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
            padding: 14px 16px 14px 48px;
            background: rgba(15, 23, 42, 0.4) !important;
            border: 1.5px solid rgba(99, 102, 241, 0.2) !important;
            border-radius: 16px !important;
            color: #fff !important;
            font-size: 14.5px;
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

        /* ── Buttons ── */
        .btn-premium-action {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border: none;
            border-radius: 16px;
            color: white;
            padding: 15px 30px;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            font-family: 'Inter', sans-serif;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            width: 100%;
            margin-top: 10px;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.2);
        }
        .btn-premium-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.35);
            background: linear-gradient(135deg, #4338ca 0%, #4f46e5 100%);
        }

        /* ── Log Table ── */
        .log-table {
            width: 100%;
            border-collapse: collapse;
        }
        .log-table thead th {
            padding: 16px 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #a5b4fc;
            background: rgba(15, 23, 42, 0.4);
            border-bottom: 1px solid var(--glass-border);
            text-align: left;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            transition: background 0.2s;
        }
        .log-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.04);
        }
        .log-table td {
            padding: 16px 20px;
            font-size: 13.5px;
            color: #e2e8f0;
            vertical-align: middle;
        }

        /* ── Badges ── */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-pill-approved { background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); }
        .status-pill-pending  { background: rgba(245, 158, 11, 0.1); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.2); }
        .status-pill-rejected { background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); }

        /* ── Modal popup ── */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0; top: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-content {
            border-radius: 28px;
            width: 100%;
            max-width: 520px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            overflow: hidden;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 24px 30px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .gateway-info-box {
            display: flex;
            gap: 12px;
            align-items: flex-start;
            flex-direction: column;
            padding: 14px;
            border-radius: 10px;
            width: 100%;
        }

        /* ── Gateway Cards ── */
        .gateway-card {
            border-radius: 16px;
            padding: 20px;
            transition: all 0.3s;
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
        .log-table thead th {
            background: rgba(99, 102, 241, 0.06) !important;
            color: #4f46e5 !important;
            border-bottom: 1px solid rgba(99, 102, 241, 0.12) !important;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(0, 0, 0, 0.05) !important;
        }
        .log-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.03) !important;
        }
        .log-table td {
            color: #334155 !important;
        }
        .log-table td strong {
            color: #0f172a !important;
        }
        .gateway-card {
            background: #ffffff !important;
            border: 1px solid rgba(99, 102, 241, 0.15) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03) !important;
        }
        .modal-content {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .modal-header {
            background: #fafafa !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
        }
        .gateway-info-box {
            background: #f1f5f9 !important;
            border: 1px solid rgba(0, 0, 0, 0.06) !important;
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
        .log-table thead th {
            background: rgba(15, 23, 42, 0.4) !important;
            color: #a5b4fc !important;
            border-bottom: 1px solid var(--glass-border) !important;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.03) !important;
        }
        .log-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.04) !important;
        }
        .log-table td {
            color: #cbd5e1 !important;
        }
        .log-table td strong {
            color: #ffffff !important;
        }
        .gateway-card {
            background: rgba(15, 23, 42, 0.6) !important;
            border: 1px solid rgba(99, 102, 241, 0.25) !important;
        }
        .modal-content {
            background: #1e293b !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
        }
        .modal-header {
            background: #0f172a !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06) !important;
        }
        .gateway-info-box {
            background: rgba(0, 0, 0, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.04) !important;
        }
        <?php endif; ?>
        @media (max-width: 992px) {
            .recharge-dashboard-grid {
                grid-template-columns: 1fr !important;
                gap: 16px !important;
            }
            .hs-hero {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 20px !important;
            }
            .hs-hero > div:last-child {
                width: 100% !important;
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
            .modal-content {
                width: 100% !important;
                margin: 10px !important;
            }
        }
        /* Table Scroll styling */
        .table-scroll {
            width: 100% !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
        }
        .table-scroll table {
            min-width: 600px !important;
        }
        .table-scroll th, .table-scroll td {
            white-space: nowrap !important;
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
                    <i class="fas fa-sms"></i> Messaging Core
                </div>
                <h1 style="margin-top:12px;">SMS Recharge & Top-up</h1>
                <p>Verify details, estimate total expenses, and top up SMS credits via local or instant gateways.</p>
            </div>
            <div style="width: 320px;">
                <!-- Balance Box -->
                <div class="balance-glow-card" style="<?= $is_expired ? 'border-color: rgba(239, 68, 68, 0.4); box-shadow: 0 10px 30px rgba(239, 68, 68, 0.15);' : '' ?>">
                    <div class="balance-header">
                        <i class="fas fa-comment-dots"></i> Available Balance
                    </div>
                    <div class="balance-val" style="<?= $is_expired ? 'color: #f87171;' : '' ?>">
                        <?= number_format($balance) ?> <span>SMS</span>
                    </div>
                    <div class="balance-footer">
                        <span>Expiry Date</span>
                        <span style="font-weight:700; color:<?= $is_expired ? '#f87171' : '#fff' ?>;">
                            <?= $expiry_date ?> <?= $is_expired ? '<span style="background: rgba(239,68,68,0.2); color:#fca5a5; font-size:10px; font-weight:700; padding:2px 6px; border-radius:4px; text-transform:uppercase; margin-left:4px;">Expired</span>' : '' ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Alerts -->
        <?php if ($success): ?>
            <div class="hs-alert hs-alert-success" style="background:rgba(16, 185, 129, 0.08); border:1px solid rgba(16, 185, 129, 0.25); color:#10b981; padding:16px; border-radius:16px; margin-bottom:24px; display:flex; align-items:center; gap:12px;">
                <i class="fas fa-check-circle" style="font-size:18px;"></i>
                <span style="font-weight:600; font-size:14px;"><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="hs-alert hs-alert-error" style="background:rgba(239, 68, 68, 0.08); border:1px solid rgba(239, 68, 68, 0.25); color:#ef4444; padding:16px; border-radius:16px; margin-bottom:24px; display:flex; align-items:center; gap:12px;">
                <i class="fas fa-exclamation-circle" style="font-size:18px;"></i>
                <span style="font-weight:600; font-size:14px;"><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Dashboard Layout Grid -->
        <div class="recharge-dashboard-grid">
            <!-- Left Side: Interactive Calc & Recharge Form -->
            <div class="glass-panel-wrapper">
                <div class="glass-panel-header">
                    <div>
                        <h3><i class="fas fa-calculator" style="color:#818cf8;"></i> SMS Price Calculator</h3>
                        <p>Generate transaction quotes instantly</p>
                    </div>
                </div>
                <div class="glass-panel-body">
                    <?php
                    $rate_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_price'");
                    $rate = $rate_row ? (float) $rate_row['setting_value'] : 0.50;
                    ?>
                    <form id="quickCalcForm">
                        <?= csrf_field() ?>
                        <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                        <div class="premium-form-group">
                            <label>Amount (SMS Count)</label>
                            <div class="premium-input-box">
                                <span class="input-icon"><i class="fas fa-cubes"></i></span>
                                <input type="number" name="amount" id="smsAmount" min="10" step="10" placeholder="Enter target SMS count" required oninput="calcCost()">
                            </div>
                            <span style="font-size:11.5px; color:var(--text-muted); margin-left:4px;">Pricing Rate: <strong><?= number_format($rate, 2) ?> BDT</strong> per SMS unit.</span>
                        </div>

                        <div class="premium-form-group" style="margin-bottom:30px;">
                            <label>Estimated Cost</label>
                            <div class="premium-input-box">
                                <span class="input-icon"><i class="fas fa-hand-holding-dollar"></i></span>
                                <input type="text" id="totalCost" value="0.00 BDT" readonly style="color:#fbbf24 !important; font-weight:800; background:rgba(251,191,36,0.03) !important;">
                            </div>
                        </div>

                        <?php if (!$up_enabled && !$ps_enabled && !$pp_enabled): ?>
                            <button type="button" class="btn-premium-action" onclick="openManualPaymentModal()">
                                <i class="fas fa-money-check-dollar"></i> Manual Payment Verification
                            </button>
                        <?php endif; ?>
                        <?php if ($up_enabled): ?>
                            <button type="button" class="btn-premium-action" onclick="payOnline('uddoktapay')" style="background: #4f46e5;">
                                <i class="fas fa-bolt"></i> Pay with UddoktaPay
                            </button>
                        <?php endif; ?>
                        <?php if ($ps_enabled): ?>
                            <button type="button" class="btn-premium-action" onclick="payOnline('paystation')" style="background: #7c3aed;">
                                <i class="fas fa-wallet"></i> Pay with Paystation
                            </button>
                        <?php endif; ?>
                        <?php if ($pp_enabled): ?>
                            <button type="button" class="btn-premium-action" onclick="payOnline('nurlabpay')" style="background: #4338ca;">
                                <i class="fas fa-credit-card"></i> Pay with Pipra Pay
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Right Side: Transactions / Logs -->
            <div class="glass-panel-wrapper">
                <div class="glass-panel-header">
                    <div>
                        <h3><i class="fas fa-receipt" style="color:#818cf8;"></i> Recharge Requests Log</h3>
                        <p>Latest top-up entries & status alerts</p>
                    </div>
                </div>
                <div class="glass-panel-body" style="padding:0;">
                    <div class="table-scroll">
                        <table class="log-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Volume</th>
                                    <th>Status</th>
                                    <th>Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($requests)): ?>
                                    <tr>
                                        <td colspan="4" style="text-align:center; padding:50px 20px; color:var(--text-muted);">
                                            <i class="fas fa-folder-open" style="font-size:26px; display:block; margin-bottom:12px; opacity:0.4;"></i>
                                            No recent transactions logged.
                                        </td>
                                    </tr>
                                <?php else: foreach ($requests as $req): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight:700; font-size:13.5px;"><?= date("d M Y", strtotime($req['created_at'])) ?></div>
                                            <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"><?= date("h:i A", strtotime($req['created_at'])) ?></div>
                                        </td>
                                        <td><strong><?= number_format($req['requested_amount']) ?> SMS</strong></td>
                                        <td>
                                            <?php if ($req['status'] === 'approved'): ?>
                                                <span class="status-pill status-pill-approved"><i class="fas fa-circle-check"></i> Approved</span>
                                            <?php elseif ($req['status'] === 'rejected'): ?>
                                                <span class="status-pill status-pill-rejected"><i class="fas fa-circle-xmark"></i> Rejected</span>
                                            <?php else: ?>
                                                <span class="status-pill status-pill-pending"><i class="fas fa-hourglass-half"></i> Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-size:12px; color:var(--text-muted); max-width:180px; word-wrap:break-word;"><?= htmlspecialchars($req['admin_note'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Official Gateways Block -->
        <div style="margin-top: 40px;">
            <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 16px; color: var(--text-main);">
                <i class="fas fa-wallet" style="margin-right: 6px; color:var(--primary);"></i> Official Manual Payment Gateways
            </h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
                <?php foreach ($payment_gateways as $gw): ?>
                    <div class="gateway-card">
                        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
                            <div style="width: 40px; height: 40px; background: rgba(99,102,241,0.12); color:var(--primary); border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-money-bill-wave" style="font-size: 18px;"></i>
                            </div>
                            <div>
                                <p style="font-weight: 700; margin:0; font-size:14px; color: var(--text-main);"><?= htmlspecialchars($gw['name']) ?></p>
                                <p style="font-size: 11.5px; color: var(--text-muted); margin:2px 0 0;">
                                    <?= htmlspecialchars($gw['account_type']) ?> Account
                                </p>
                            </div>
                        </div>
                        <p style="font-size: 18px; font-weight: 800; color: var(--primary); margin: 8px 0 0;">
                            <?= htmlspecialchars($gw['account_number']) ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Manual Payment Modal -->
        <div id="manualPaymentModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 style="font-size: 18px; font-weight: 700; margin:0; color:var(--text-main);">Submit Manual Payment</h3>
                    <i class="fas fa-times" style="cursor: pointer; color: var(--text-muted);" onclick="closeManualPaymentModal()"></i>
                </div>

                <form method="POST" action="recharge.php">
                    <?= csrf_field() ?>
                    <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                    <input type="hidden" name="submit_recharge" value="1">
                    <input type="hidden" name="amount" id="modalSmsAmount">
                    
                    <div class="premium-form-group">
                        <label>SMS Amount</label>
                        <div class="premium-input-box">
                            <span class="input-icon"><i class="fas fa-cubes"></i></span>
                            <input type="text" id="modalSmsDisplay" readonly style="opacity: 0.7;">
                        </div>
                    </div>

                    <div class="premium-form-group">
                        <label>Total Cost</label>
                        <div class="premium-input-box">
                            <span class="input-icon"><i class="fas fa-wallet"></i></span>
                            <input type="text" id="modalCostDisplay" readonly style="opacity: 0.7; font-weight: 700; color: #10b981;">
                        </div>
                    </div>

                    <div class="premium-form-group">
                        <label>Payment Method Used</label>
                        <div class="premium-input-box">
                            <span class="input-icon"><i class="fas fa-building-columns"></i></span>
                            <select name="gateway_id" id="gatewaySelect" required>
                                <option value="">-- Select a Gateway --</option>
                                <?php foreach ($payment_gateways as $gw): ?>
                                    <option value="<?= $gw['id'] ?>"><?= htmlspecialchars($gw['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div id="gatewayInfo" class="premium-form-group" style="display:none; margin-bottom:20px;">
                        <div class="gateway-info-box">
                            <div id="gatewayAccountRow" style="display:flex; justify-content:space-between; align-items:center; width:100%;">
                                <div>
                                    <div style="font-size:12px; color:var(--text-muted);">Account Number</div>
                                    <div id="gatewayAccount" style="font-weight:700; color: #10b981; font-size:15px;"></div>
                                </div>
                                <div style="align-self:flex-start;">
                                    <button type="button" id="copyGatewayAccount" class="btn-add-hs" style="background:transparent; border-color:var(--glass-border); padding:6px 12px; font-size:12px; border-radius:8px;">Copy</button>
                                </div>
                            </div>

                            <div id="gatewayBankNameRow" style="display:none; margin-top:8px; width:100%;">
                                <div style="font-size:12px; color:var(--text-muted);">Bank Name</div>
                                <div id="gatewayBankName" style="font-weight:700; color: #10b981; font-size:13.5px;"></div>
                            </div>

                            <div id="gatewayAccountHolderRow" style="display:none; margin-top:8px; width:100%;">
                                <div style="font-size:12px; color:var(--text-muted);">Account Holder</div>
                                <div id="gatewayAccountHolder" style="font-weight:700; color:#10b981; font-size:13.5px;"></div>
                            </div>

                            <div id="gatewayRoutingRow" style="display:none; margin-top:8px; justify-content:space-between; align-items:center; width:100%;">
                                <div>
                                    <div style="font-size:12px; color:var(--text-muted);">Routing Number</div>
                                    <div id="gatewayRouting" style="font-weight:700; color:#10b981; font-size:13.5px;"></div>
                                </div>
                                <div style="align-self:flex-start;">
                                    <button type="button" id="copyGatewayRouting" class="btn-add-hs" style="background:transparent; border-color:var(--glass-border); padding:6px 12px; font-size:12px; border-radius:8px;">Copy</button>
                                </div>
                            </div>

                            <div id="gatewaySwiftRow" style="display:none; margin-top:8px; width:100%;">
                                <div style="font-size:12px; color:var(--text-muted);">SWIFT Code</div>
                                <div id="gatewaySwift" style="font-weight:700; color:#10b981; font-size:13.5px;"></div>
                            </div>

                            <div id="gatewayQRRow" style="display:none; margin-top:16px; width:100%; text-align:center;">
                                <div style="font-size:12px; color:var(--text-muted); margin-bottom:8px;">Scan QR Code to Pay</div>
                                <img id="gatewayQR" src="" alt="QR Code" style="max-width: 200px; border: 1px solid var(--glass-border); border-radius: 8px; padding: 8px; background: white;">
                            </div>

                            <div style="margin-top:8px; width:100%;">
                                <div style="font-size:12px; color:var(--text-muted);">Instructions</div>
                                <div id="gatewayInstructions" style="font-size:12px; color:var(--text-muted); margin-top:4px; line-height:1.4;"></div>
                            </div>
                        </div>
                    </div>

                    <div class="premium-form-group">
                        <label>Transaction ID / Reference</label>
                        <div class="premium-input-box">
                            <span class="input-icon"><i class="fas fa-barcode"></i></span>
                            <input type="text" name="transaction_id" placeholder="Enter your payment reference" required>
                        </div>
                    </div>

                    <div class="premium-form-group">
                        <label>Additional Notes (Optional)</label>
                        <div class="premium-input-box">
                            <span class="input-icon"><i class="fas fa-comment-dots"></i></span>
                            <textarea name="notes" rows="2" placeholder="Any info for admin..."></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit-rf" style="margin-top: 15px;">Submit Payment Request</button>
                </form>
            </div>
        </div>

        <script>
            const manualPaymentModal = document.getElementById('manualPaymentModal');
            const gateways = <?= json_encode($payment_gateways) ?>;

            function payOnline(gateway) {
                const amount = document.getElementById('smsAmount').value;
                if (amount < 10) {
                    alert("Minimum recharge is 10 SMS.");
                    return;
                }
                window.location.href = "../automated_payment_process.php?type=sms_recharge&sms_amount=" + amount + "&gateway=" + gateway;
            }

            function calcCost() {
                const amount = document.getElementById('smsAmount').value;
                const rate = <?= $rate ?>;
                const total = amount * rate;
                document.getElementById('totalCost').value = total.toFixed(2) + " BDT";
            }

            function openManualPaymentModal() {
                const smsAmount = document.getElementById('smsAmount').value;
                const totalCost = document.getElementById('totalCost').value;
                
                if (!smsAmount || smsAmount < 10) {
                    alert('Please enter valid SMS amount (minimum 10)');
                    return;
                }

                document.getElementById('modalSmsAmount').value = smsAmount;
                document.getElementById('modalSmsDisplay').value = smsAmount + ' SMS';
                document.getElementById('modalCostDisplay').value = totalCost;
                
                manualPaymentModal.style.display = 'flex';
            }

            function closeManualPaymentModal() {
                manualPaymentModal.style.display = 'none';
                document.getElementById('gatewaySelect').value = '';
                document.getElementById('gatewayInfo').style.display = 'none';
            }

            // Gateway selection handler
            document.getElementById('gatewaySelect').addEventListener('change', function() {
                const selectedGatewayId = this.value;
                const gatewayInfoDiv = document.getElementById('gatewayInfo');
                
                if (selectedGatewayId) {
                    const selectedGateway = gateways.find(g => g.id == selectedGatewayId);
                    
                    if (selectedGateway) {
                        document.getElementById('gatewayAccount').textContent = selectedGateway.account_number || '';
                        document.getElementById('gatewayInstructions').textContent = selectedGateway.instructions || '';
                        document.getElementById('gatewayBankName').textContent = selectedGateway.bank_name || '';
                        document.getElementById('gatewayAccountHolder').textContent = selectedGateway.account_holder_name || '';
                        document.getElementById('gatewayRouting').textContent = selectedGateway.routing_number || '';
                        document.getElementById('gatewaySwift').textContent = selectedGateway.swift_code || '';

                        // Display QR code if available
                        const gatewayQRRow = document.getElementById('gatewayQRRow');
                        const gatewayQRImg = document.getElementById('gatewayQR');
                        gatewayQRRow.style.display = 'none';
                        
                        if (selectedGateway.qr_code && selectedGateway.qr_code.trim() !== '') {
                            const qrPath = '../../' + selectedGateway.qr_code;
                            gatewayQRImg.src = qrPath;
                            gatewayQRImg.onload = function() {
                                gatewayQRRow.style.display = 'block';
                            };
                            gatewayQRImg.onerror = function() {
                                gatewayQRRow.style.display = 'none';
                            };
                        }

                        gatewayInfoDiv.style.display = 'block';

                        // Show bank-specific fields
                        if (selectedGateway.account_type === 'Bank') {
                            document.getElementById('gatewayBankNameRow').style.display = 'block';
                            document.getElementById('gatewayAccountHolderRow').style.display = 'block';
                            document.getElementById('gatewayRoutingRow').style.display = 'flex';
                            document.getElementById('gatewaySwiftRow').style.display = 'block';
                        } else {
                            document.getElementById('gatewayBankNameRow').style.display = 'none';
                            document.getElementById('gatewayAccountHolderRow').style.display = 'none';
                            document.getElementById('gatewayRoutingRow').style.display = 'none';
                            document.getElementById('gatewaySwiftRow').style.display = 'none';
                        }
                    } else {
                        gatewayInfoDiv.style.display = 'none';
                    }
                } else {
                    gatewayInfoDiv.style.display = 'none';
                    document.getElementById('gatewayQRRow').style.display = 'none';
                }
            });

            // Copy buttons
            document.getElementById('copyGatewayAccount').addEventListener('click', function() {
                const val = document.getElementById('gatewayAccount').textContent;
                if (val) {
                    navigator.clipboard.writeText(val).then(() => {
                        alert('Account number copied!');
                    }).catch(() => {
                        alert('Copy failed');
                    });
                }
            });

            document.getElementById('copyGatewayRouting').addEventListener('click', function() {
                const val = document.getElementById('gatewayRouting').textContent;
                if (val) {
                    navigator.clipboard.writeText(val).then(() => {
                        alert('Routing number copied!');
                    }).catch(() => {
                        alert('Copy failed');
                    });
                }
            });

            // Close modal on outside click
            window.onclick = function(event) {
                if (event.target == manualPaymentModal) {
                    closeManualPaymentModal();
                }
            };
        </script>
    </main>
</body>
</html>