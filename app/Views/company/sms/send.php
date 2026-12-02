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

if (!class_exists('SMSHelper')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/sms_helper.php')) {
        require_once ROOTPATH . 'includes/sms_helper.php';
    } elseif (defined('FCPATH') && file_exists(FCPATH . '../includes/sms_helper.php')) {
        require_once FCPATH . '../includes/sms_helper.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/sms_helper.php')) {
        require_once __DIR__ . '/../../../includes/sms_helper.php';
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
if (function_exists('initializeSchema')) {
    initializeSchema();
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
$is_system = ($company_id <= 0 || $company_id === null);
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$success = '';
$error = '';

// Auto-expire credits if expiry date has passed
try {
    $db->exec("UPDATE company_sms_credits SET balance = 0 WHERE company_id = ? AND expiry_date IS NOT NULL AND expiry_date < NOW() AND balance > 0", [$company_id]);
} catch (\Throwable $e) {}

$credit = $db->fetchOne("SELECT * FROM company_sms_credits WHERE company_id = ?", [$company_id]);
$is_expired = (!empty($credit['expiry_date']) && strtotime($credit['expiry_date']) < time());
$balance = ($credit && !$is_expired) ? (int)$credit['balance'] : 0;
$expiry_timestamp = (!empty($credit['expiry_date'])) ? strtotime($credit['expiry_date']) : null;
$expiry_date = $expiry_timestamp ? date('d M Y', $expiry_timestamp) : 'N/A';

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::verifyPost();
    
    $message = trim($_POST['message'] ?? '');
    $recipient_type = $_POST['recipient_type'] ?? 'single';

    if (empty($message)) {
        $error = "Message content cannot be empty.";
    } else {
        $credits_per_msg = SMSHelper::countCredits($message);
        $recipients = [];

        if ($recipient_type === 'single') {
            $number = trim($_POST['number'] ?? '');
            if (!empty($number))
                $recipients[] = $number;
        } else {
            // Bulk Logic
            $selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
            $branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";
            $sql = "SELECT phone FROM users WHERE company_id = ? AND phone IS NOT NULL AND phone != '' {$branch_sql}";
            $params = [$company_id];

            if ($recipient_type === 'active_users') {
                $sql .= " AND role = 'customer' AND status = 'active'";
            } elseif ($recipient_type === 'inactive_users') {
                $sql .= " AND role = 'customer' AND status != 'active'";
            } elseif ($recipient_type === 'expired_users') {
                $sql .= " AND role = 'customer' AND expiry_date IS NOT NULL AND expiry_date < NOW()";
            } elseif ($recipient_type === 'resellers') {
                $sql .= " AND role = 'reseller'";
            } elseif ($recipient_type === 'all_users') {
                $sql .= " AND role = 'customer'";
            } elseif ($recipient_type === 'pppoe_all') {
                $sql .= " AND role = 'customer' AND connection_type = 'pppoe'";
            } elseif ($recipient_type === 'pppoe_active') {
                $sql .= " AND role = 'customer' AND connection_type = 'pppoe' AND status = 'active'";
            } elseif ($recipient_type === 'pppoe_inactive') {
                $sql .= " AND role = 'customer' AND connection_type = 'pppoe' AND status != 'active'";
            } elseif ($recipient_type === 'hotspot_all') {
                $sql .= " AND role = 'customer' AND connection_type = 'hotspot'";
            } elseif ($recipient_type === 'hotspot_active') {
                $sql .= " AND role = 'customer' AND connection_type = 'hotspot' AND status = 'active'";
            } elseif ($recipient_type === 'hotspot_inactive') {
                $sql .= " AND role = 'customer' AND connection_type = 'hotspot' AND status != 'active'";
            }

            $rows = $db->fetchAll($sql, $params);
            foreach ($rows as $r)
                $recipients[] = $r['phone'];
        }

        $total_credits_needed = $credits_per_msg * count($recipients);

        if (empty($recipients)) {
            $error = "No valid recipients found.";
        } elseif (!$is_system && $balance < $total_credits_needed) {
            $error = "Insufficient SMS Balance. Required: $total_credits_needed, Available: $balance";
        } else {
            $sent_count = 0;
            $fail_count = 0;

            foreach ($recipients as $number) {
                $result = SMSHelper::send($company_id, $number, $message);
                if ($result['success']) {
                    $sent_count++;
                } else {
                    $fail_count++;
                }
            }

            $total_deducted = $sent_count * $credits_per_msg;
            $success = "SMS Processed: $sent_count sent, $fail_count failed. Total credits used: $total_deducted";
            
            // Refresh balance
            $credit = $db->fetchOne("SELECT balance FROM company_sms_credits WHERE company_id = ?", [$company_id]);
            $balance = $credit ? $credit['balance'] : 0;
        }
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
    <title><?= htmlspecialchars($company['company_name']) ?> | Send SMS</title>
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

        /* ── Main Grid ── */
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

        /* ── Form Inputs ── */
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

        /* ── Table Styling ── */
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
                    <i class="fas fa-paper-plane"></i> Broadcast Center
                </div>
                <h1 style="margin-top:12px;">Send SMS & Broadcasts</h1>
                <p>Broadcast messages, billing notices, or custom text alerts to active/expired customer segments.</p>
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
            <!-- Left Side: Send SMS Form -->
            <div class="glass-panel-wrapper">
                <div class="glass-panel-header">
                    <div>
                        <h3><i class="fas fa-edit" style="color:#818cf8;"></i> Compose Broadcast</h3>
                        <p>Write your message content and target audience</p>
                    </div>
                </div>
                <div class="glass-panel-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>

                        <div class="premium-form-group">
                            <label>Recipient Type</label>
                            <div class="premium-input-box">
                                <span class="input-icon"><i class="fas fa-users-viewfinder"></i></span>
                                <select name="recipient_type" onchange="toggleSingle(this.value)" required>
                                    <option value="single">Single Number</option>
                                    <option value="active_users">Active Customers Only</option>
                                    <option value="inactive_users">Inactive Customers Only</option>
                                    <option value="expired_users">Expired Customers (Overdue)</option>
                                    <option value="resellers">Resellers Only</option>
                                    <option value="all_users">All Customers</option>
                                    <option value="pppoe_all">All PPPoE Customers</option>
                                    <option value="pppoe_active">Active PPPoE Customers</option>
                                    <option value="pppoe_inactive">Inactive PPPoE Customers</option>
                                    <option value="hotspot_all">All Hotspot Customers</option>
                                    <option value="hotspot_active">Active Hotspot Customers</option>
                                    <option value="hotspot_inactive">Inactive Hotspot Customers</option>
                                </select>
                            </div>
                        </div>

                        <div class="premium-form-group" id="single_num_group">
                            <label>Mobile Number</label>
                            <div class="premium-input-box">
                                <span class="input-icon"><i class="fas fa-phone"></i></span>
                                <input type="text" name="number" placeholder="e.g. 017xxxxxxxx">
                            </div>
                        </div>

                        <div class="premium-form-group">
                            <label>Message Content</label>
                            <div class="premium-input-box">
                                <span class="input-icon" style="top:18px;"><i class="fas fa-message"></i></span>
                                <textarea name="message" rows="5" placeholder="Type your message here..." required oninput="countChars(this)" style="padding-top:14px;"></textarea>
                            </div>
                            
                            <div style="display:flex; justify-content: space-between; font-size:11px; margin-top:8px; color:var(--text-muted); padding:0 4px;">
                                <span>
                                    <span id="unicodeWarning" style="display:none; color: #fbbf24; font-weight:700;"><i class="fas fa-language"></i> Bangla Mode | </span>
                                    Credits Needed: <span id="creditCount" style="color:var(--primary); font-weight: 800;">1</span> per recipient
                                </span>
                                <span>Characters: <span id="charCount" style="font-weight:700;">0</span> / <span id="charLimit" style="font-weight:700;">160</span></span>
                            </div>
                        </div>

                        <button type="submit" class="btn-premium-action">
                            <i class="fas fa-paper-plane"></i> Dispatch Broadcast SMS
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Side: Last 5 Sent Log -->
            <div class="glass-panel-wrapper">
                <div class="glass-panel-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h3><i class="fas fa-clock-rotate-left" style="color:#818cf8;"></i> Recent Sent Logs</h3>
                        <p>Latest sent broadcast attempts</p>
                    </div>
                    <a href="logs.php" style="font-size: 12px; color: var(--primary); text-decoration: none; font-weight:700; display:flex; align-items:center; gap:4px;">
                        View All Logs <i class="fas fa-chevron-right" style="font-size: 10px;"></i>
                    </a>
                </div>
                <div class="glass-panel-body" style="padding:0;">
                    <div style="overflow-x:auto;">
                        <table class="log-table">
                            <thead>
                                <tr>
                                    <th>Recipient</th>
                                    <th>Type</th>
                                    <th>Message Snippet</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $logs = $db->fetchAll("SELECT * FROM sms_logs WHERE company_id = ? ORDER BY id DESC LIMIT 5", [$company_id]);
                                if (empty($logs)):
                                ?>
                                    <tr>
                                        <td colspan="4" style="text-align:center; padding:50px 20px; color:var(--text-muted);">
                                            <i class="fas fa-history" style="font-size:26px; display:block; margin-bottom:12px; opacity:0.4;"></i>
                                            No logs sent recently.
                                        </td>
                                    </tr>
                                <?php else: foreach ($logs as $log): ?>
                                    <tr>
                                        <td>
                                            <strong style="font-size:13.5px;"><?= htmlspecialchars($log['recipient']) ?></strong>
                                        </td>
                                        <td>
                                            <span style="font-size:12px; font-weight:700; color: <?= $log['sms_type'] === 'manual' ? '#60a5fa' : ($log['sms_type'] === 'welcome' ? '#a78bfa' : ($log['sms_type'] === 'recharge' ? '#fbbf24' : '#f87171')) ?>;">
                                                <?= ucfirst($log['sms_type']) ?>
                                            </span>
                                        </td>
                                        <td style="font-size: 12px; color:var(--text-muted); max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?= htmlspecialchars($log['message']) ?>">
                                            <?= htmlspecialchars($log['message']) ?>
                                        </td>
                                        <td>
                                            <span class="status-pill <?= $log['status'] === 'sent' ? 'status-pill-approved' : 'status-pill-rejected' ?>">
                                                <?= ucfirst(htmlspecialchars($log['status'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function toggleSingle(val) {
            const grp = document.getElementById('single_num_group');
            if (val === 'single') {
                grp.style.display = 'block';
            } else {
                grp.style.display = 'none';
            }
        }
        
        function countChars(el) {
            const val = el.value;
            const isUnicode = /[^\x00-\x7F]/.test(val);
            const limit = isUnicode ? 70 : 160;
            const len = val.length;
            const credits = len === 0 ? 1 : Math.ceil(len / limit);
            
            document.getElementById('charCount').innerText = len;
            document.getElementById('charLimit').innerText = limit;
            document.getElementById('creditCount').innerText = credits;
            document.getElementById('unicodeWarning').style.display = isUnicode ? 'inline' : 'none';
        }
        
        // Trigger initial check
        toggleSingle(document.getElementsByName('recipient_type')[0].value);
    </script>
</body>
</html>