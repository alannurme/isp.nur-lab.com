<?php
// admin/sms_requests.php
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

// Auto sync any expired credits across all companies on page load
try {
    $db->exec("UPDATE company_sms_credits SET balance = 0 WHERE expiry_date IS NOT NULL AND expiry_date < NOW() AND balance > 0");
} catch (\Throwable $e) {}

// Handle Actions (Approve, Reject, Reverse, Manual Top-up, Manual Deduct, Update Expiry)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::verifyPost();

    // 1. Approve / Reject / Reverse pending or approved request
    if (isset($_POST['action_type'])) {
        $req_id = (int)($_POST['request_id'] ?? 0);
        $action = trim($_POST['action_type'] ?? ''); // approve, reject, reverse
        $note   = trim($_POST['admin_note'] ?? '');

        $req = $db->fetchOne("SELECT * FROM sms_recharge_requests WHERE id = ?", [$req_id]);

        if ($req) {
            if ($action === 'approve' && $req['status'] === 'pending') {
                $db->beginTransaction();
                try {
                    $validity_days = !empty($_POST['validity_days']) ? (int)$_POST['validity_days'] : 30;
                    $db->exec(
                        "UPDATE sms_recharge_requests SET status = 'approved', admin_note = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                        [$note, $req_id]
                    );

                    // Check if company credit record exists
                    $chk = $db->fetchOne("SELECT id, expiry_date FROM company_sms_credits WHERE company_id = ?", [$req['company_id']]);
                    if ($chk) {
                        // If current expiry is in the future, extend from that; else from NOW()
                        $cur_exp = ($chk['expiry_date'] && strtotime($chk['expiry_date']) > time()) ? $chk['expiry_date'] : date('Y-m-d H:i:s');
                        $new_exp = date('Y-m-d H:i:s', strtotime("+{$validity_days} days", strtotime($cur_exp)));
                        $db->exec(
                            "UPDATE company_sms_credits SET balance = balance + ?, total_purchased = total_purchased + ?, expiry_date = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                            [$req['requested_amount'], $req['requested_amount'], $new_exp, $chk['id']]
                        );
                    } else {
                        $new_exp = date('Y-m-d H:i:s', strtotime("+{$validity_days} days"));
                        $db->exec(
                            "INSERT INTO company_sms_credits (company_id, balance, total_purchased, expiry_date) VALUES (?, ?, ?, ?)",
                            [$req['company_id'], $req['requested_amount'], $req['requested_amount'], $new_exp]
                        );
                    }

                    $db->commit();
                    $success = "Request #{$req_id} approved! " . number_format($req['requested_amount']) . " SMS added to company balance (Valid for {$validity_days} days).";
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = "Failed to approve request: " . $e->getMessage();
                }
            } elseif ($action === 'reject' && $req['status'] === 'pending') {
                $db->exec(
                    "UPDATE sms_recharge_requests SET status = 'rejected', admin_note = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                    [$note, $req_id]
                );
                $success = "Request #{$req_id} has been rejected.";
            } elseif ($action === 'reverse' && $req['status'] === 'approved') {
                // REVERSE approved request and deduct credits
                $db->beginTransaction();
                try {
                    $reverse_note = trim(($req['admin_note'] ? $req['admin_note'] . " | " : "") . "Reversed on " . date('d M Y, h:i A') . ($note ? " - Reason: " . $note : ""));
                    $db->exec(
                        "UPDATE sms_recharge_requests SET status = 'reversed', admin_note = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                        [$reverse_note, $req_id]
                    );

                    $db->exec(
                        "UPDATE company_sms_credits 
                         SET balance = GREATEST(0, balance - ?), 
                             total_purchased = GREATEST(0, total_purchased - ?), 
                             updated_at = CURRENT_TIMESTAMP 
                         WHERE company_id = ?",
                        [$req['requested_amount'], $req['requested_amount'], $req['company_id']]
                    );

                    $db->commit();
                    $success = "Request #{$req_id} successfully reversed! " . number_format($req['requested_amount']) . " SMS deducted from company.";
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = "Failed to reverse request: " . $e->getMessage();
                }
            } else {
                $error = "Invalid action or request is not in the required state.";
            }
        } else {
            $error = "SMS Request record not found.";
        }
    }

    // 2. Manual Top-up Logic
    if (isset($_POST['manual_recharge'])) {
        $company_id    = (int)($_POST['company_id'] ?? 0);
        $amount        = (int)($_POST['amount'] ?? 0);
        $validity_days = !empty($_POST['validity_days']) ? (int)$_POST['validity_days'] : 30;
        $note          = trim($_POST['admin_note'] ?? '');

        if ($company_id > 0 && $amount > 0) {
            $db->beginTransaction();
            try {
                $db->exec(
                    "INSERT INTO sms_recharge_requests (company_id, requested_amount, status, notes, admin_note, payment_gateway_id, updated_at) VALUES (?, ?, 'approved', 'Manual Admin Top-up', ?, 0, CURRENT_TIMESTAMP)",
                    [$company_id, $amount, $note]
                );

                $chk = $db->fetchOne("SELECT id, expiry_date FROM company_sms_credits WHERE company_id = ?", [$company_id]);
                if ($chk) {
                    $cur_exp = ($chk['expiry_date'] && strtotime($chk['expiry_date']) > time()) ? $chk['expiry_date'] : date('Y-m-d H:i:s');
                    $new_exp = date('Y-m-d H:i:s', strtotime("+{$validity_days} days", strtotime($cur_exp)));
                    $db->exec(
                        "UPDATE company_sms_credits SET balance = balance + ?, total_purchased = total_purchased + ?, expiry_date = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                        [$amount, $amount, $new_exp, $chk['id']]
                    );
                } else {
                    $new_exp = date('Y-m-d H:i:s', strtotime("+{$validity_days} days"));
                    $db->exec(
                        "INSERT INTO company_sms_credits (company_id, balance, total_purchased, expiry_date) VALUES (?, ?, ?, ?)",
                        [$company_id, $amount, $amount, $new_exp]
                    );
                }

                $db->commit();
                $success = "Manual top-up successful! " . number_format($amount) . " SMS added (valid for {$validity_days} days).";
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Failed manual recharge: " . $e->getMessage();
            }
        } else {
            $error = "Please select a company and enter a valid positive amount.";
        }
    }

    // 3. Manual Deduct / Reverse SMS Credits
    if (isset($_POST['manual_deduct'])) {
        $company_id = (int)($_POST['company_id'] ?? 0);
        $amount     = (int)($_POST['amount'] ?? 0);
        $note       = trim($_POST['admin_note'] ?? '');

        if ($company_id > 0 && $amount > 0) {
            $chk = $db->fetchOne("SELECT id, balance FROM company_sms_credits WHERE company_id = ?", [$company_id]);
            if ($chk) {
                $db->beginTransaction();
                try {
                    $db->exec(
                        "INSERT INTO sms_recharge_requests (company_id, requested_amount, status, notes, admin_note, payment_gateway_id, updated_at) VALUES (?, ?, 'reversed', 'Manual Admin Deduction', ?, 0, CURRENT_TIMESTAMP)",
                        [$company_id, $amount, $note ?: 'Manual deduction by Admin']
                    );

                    $db->exec(
                        "UPDATE company_sms_credits SET balance = GREATEST(0, balance - ?), updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                        [$amount, $chk['id']]
                    );

                    $db->commit();
                    $success = "Successfully deducted " . number_format($amount) . " SMS credits from company balance.";
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = "Failed to deduct credits: " . $e->getMessage();
                }
            } else {
                $error = "This company does not have an active SMS credit record.";
            }
        } else {
            $error = "Please select a company and enter a valid deduction amount.";
        }
    }

    // 4. Update Company SMS Balance & Expiry Date directly
    if (isset($_POST['update_company_sms'])) {
        $company_id  = (int)($_POST['company_id'] ?? 0);
        $new_balance = max(0, (int)($_POST['balance'] ?? 0));
        $new_expiry  = !empty($_POST['expiry_date']) ? date('Y-m-d H:i:s', strtotime($_POST['expiry_date'])) : null;
        $note        = trim($_POST['admin_note'] ?? '');

        if ($company_id > 0) {
            $db->beginTransaction();
            try {
                $chk = $db->fetchOne("SELECT id, balance, expiry_date FROM company_sms_credits WHERE company_id = ?", [$company_id]);
                if ($chk) {
                    $db->exec(
                        "UPDATE company_sms_credits SET balance = ?, expiry_date = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                        [$new_balance, $new_expiry, $chk['id']]
                    );
                } else {
                    $db->exec(
                        "INSERT INTO company_sms_credits (company_id, balance, total_purchased, expiry_date) VALUES (?, ?, ?, ?)",
                        [$company_id, $new_balance, $new_balance, $new_expiry]
                    );
                }

                $exp_label = $new_expiry ? date('d M Y, h:i A', strtotime($new_expiry)) : 'No Expiry';
                $log_note  = "Balance adjusted to " . number_format($new_balance) . " SMS, Expiry set to {$exp_label}" . ($note ? " | Reason: {$note}" : "");

                $db->exec(
                    "INSERT INTO sms_recharge_requests (company_id, requested_amount, status, notes, admin_note, payment_gateway_id, updated_at) VALUES (?, ?, 'approved', 'Admin Adjusted Balance & Expiry', ?, 0, CURRENT_TIMESTAMP)",
                    [$company_id, $new_balance, $log_note]
                );

                $db->commit();
                $success = "Company SMS balance and expiry date updated successfully!";
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Failed to update company SMS: " . $e->getMessage();
            }
        } else {
            $error = "Please select a valid company.";
        }
    }

    // 5. Quick Expire Now
    if (isset($_POST['expire_company_sms'])) {
        $company_id = (int)($_POST['company_id'] ?? 0);
        if ($company_id > 0) {
            $db->beginTransaction();
            try {
                $db->exec(
                    "UPDATE company_sms_credits SET balance = 0, expiry_date = DATE_SUB(NOW(), INTERVAL 1 SECOND), updated_at = CURRENT_TIMESTAMP WHERE company_id = ?",
                    [$company_id]
                );
                $db->exec(
                    "INSERT INTO sms_recharge_requests (company_id, requested_amount, status, notes, admin_note, payment_gateway_id, updated_at) VALUES (?, 0, 'reversed', 'Admin Expired SMS Credits', 'Credits manually expired and balance set to 0 by admin', 0, CURRENT_TIMESTAMP)",
                    [$company_id]
                );
                $db->commit();
                $success = "Company SMS credits have been marked as Expired and balance set to 0.";
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Failed to expire credits: " . $e->getMessage();
            }
        }
    }
}

// Fetch Pending Requests
$pending_requests = $db->fetchAll("
    SELECT r.*, c.company_name, c.logo 
    FROM sms_recharge_requests r 
    JOIN companies c ON r.company_id = c.id 
    WHERE r.status = 'pending' 
    ORDER BY r.created_at ASC
");

// Fetch Recent History (Up to 50)
$history_requests = $db->fetchAll("
    SELECT r.*, c.company_name, c.logo 
    FROM sms_recharge_requests r 
    JOIN companies c ON r.company_id = c.id 
    WHERE r.status != 'pending' 
    ORDER BY COALESCE(r.updated_at, r.created_at) DESC, r.id DESC 
    LIMIT 50
");

// Fetch All Active Companies with SMS Credits & Expiry details
$all_companies = $db->fetchAll("
    SELECT c.id, c.company_name, c.logo, 
           COALESCE(sc.balance, 0) as balance, 
           COALESCE(sc.total_purchased, 0) as total_purchased, 
           COALESCE(sc.total_sent, 0) as total_sent, 
           sc.expiry_date, sc.updated_at
    FROM companies c
    LEFT JOIN company_sms_credits sc ON c.id = sc.company_id
    WHERE c.status = 'active'
    ORDER BY c.company_name ASC
");

// Calculate Analytics & KPIs
$now_ts = time();
$pending_count = count($pending_requests);
$total_active_sms = 0;
$total_purchased_sms = 0;
$total_sent_sms = 0;
$active_companies_with_sms = 0;
$expired_companies_count = 0;
$expiring_soon_count = 0;

foreach ($all_companies as $c) {
    $bal = (int)$c['balance'];
    $total_active_sms += $bal;
    $total_purchased_sms += (int)$c['total_purchased'];
    $total_sent_sms += (int)$c['total_sent'];

    if (!empty($c['expiry_date'])) {
        $exp_ts = strtotime($c['expiry_date']);
        if ($exp_ts < $now_ts) {
            $expired_companies_count++;
        } else {
            if ($bal > 0) {
                $active_companies_with_sms++;
                if (($exp_ts - $now_ts) <= (7 * 86400)) {
                    $expiring_soon_count++;
                }
            }
        }
    } elseif ($bal > 0) {
        $active_companies_with_sms++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Requests & Expiry Management | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.2">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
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
        :root {
            --sms-blue: #3b82f6;
            --sms-indigo: #6366f1;
            --sms-emerald: #10b981;
            --sms-amber: #f59e0b;
            --sms-rose: #f43f5e;
            --sms-card-bg: rgba(15, 23, 42, 0.72);
            --sms-border: rgba(255, 255, 255, 0.08);
            --sms-border-glow: rgba(99, 102, 241, 0.25);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #f1f5f9;
        }

        h1, h2, h3, h4, .font-heading {
            font-family: 'Outfit', sans-serif;
        }

        .mono {
            font-family: 'JetBrains Mono', monospace;
        }

        .main-content {
            padding: 24px 30px 60px !important;
            max-width: 1560px;
            margin: 0 auto;
        }

        /* ── Header ── */
        .sms-page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 28px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .page-title-gradient {
            background: linear-gradient(135deg, #ffffff 0%, #cbd5e1 50%, #93c5fd 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
        }

        .header-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .btn-glow-blue {
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            color: #ffffff !important;
            box-shadow: 0 4px 18px rgba(37, 99, 235, 0.35);
            border-color: rgba(99, 102, 241, 0.4);
        }
        .btn-glow-blue:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(37, 99, 235, 0.5);
        }

        .btn-outline-glass {
            background: rgba(255, 255, 255, 0.04);
            color: #cbd5e1 !important;
            backdrop-filter: blur(8px);
        }
        .btn-outline-glass:hover {
            background: rgba(255, 255, 255, 0.09);
            color: #ffffff !important;
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }

        /* ── KPI Grid ── */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 28px;
        }

        .kpi-card {
            background: var(--sms-card-bg);
            backdrop-filter: blur(16px);
            border: 1px solid var(--sms-border);
            border-radius: 18px;
            padding: 22px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        .kpi-card:hover {
            transform: translateY(-3px);
            border-color: rgba(255, 255, 255, 0.18);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.35);
        }

        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
        }
        .kpi-card.amber::before { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
        .kpi-card.emerald::before { background: linear-gradient(90deg, #10b981, #34d399); }
        .kpi-card.indigo::before { background: linear-gradient(90deg, #6366f1, #818cf8); }
        .kpi-card.rose::before { background: linear-gradient(90deg, #f43f5e, #fb7185); }

        .kpi-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .kpi-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #94a3b8;
        }

        .kpi-icon-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .kpi-card.amber .kpi-icon-box { background: rgba(245, 158, 11, 0.12); color: #fbbf24; }
        .kpi-card.emerald .kpi-icon-box { background: rgba(16, 185, 129, 0.12); color: #34d399; }
        .kpi-card.indigo .kpi-icon-box { background: rgba(99, 102, 241, 0.12); color: #a5b4fc; }
        .kpi-card.rose .kpi-icon-box { background: rgba(244, 63, 94, 0.12); color: #fb7185; }

        .kpi-value {
            font-size: 30px;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 6px;
            font-family: 'Outfit', sans-serif;
        }
        .kpi-card.amber .kpi-value { color: #fbbf24; }
        .kpi-card.emerald .kpi-value { color: #34d399; }
        .kpi-card.indigo .kpi-value { color: #ffffff; }
        .kpi-card.rose .kpi-value { color: #fb7185; }

        .kpi-subtext {
            font-size: 12px;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Pulse indicator */
        .pulse-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #f59e0b;
            box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7);
            animation: pulse-ring 1.8s infinite cubic-bezier(0.66, 0, 0, 1);
        }
        @keyframes pulse-ring {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(245, 158, 11, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
        }

        /* ── Modern Glass Box ── */
        .glass-box {
            background: var(--sms-card-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--sms-border);
            border-radius: 20px;
            padding: 26px;
            box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.3);
            margin-bottom: 30px;
            position: relative;
        }

        .glass-box-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 14px;
        }

        .glass-box-title {
            font-size: 18px;
            font-weight: 700;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }

        /* ── Tab Switcher for Quick Action ── */
        .segmented-tabs {
            display: inline-flex;
            background: rgba(10, 15, 30, 0.85);
            padding: 5px;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            gap: 4px;
        }
        .seg-tab-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 18px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .seg-tab-btn:hover {
            color: #ffffff;
        }
        .seg-tab-btn.active-topup {
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.4);
        }
        .seg-tab-btn.active-deduct {
            background: linear-gradient(135deg, #dc2626, #ef4444);
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(220, 38, 38, 0.4);
        }

        /* ── Form Inputs ── */
        .form-field-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }
        .field-label {
            font-size: 12px;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .field-input, .field-select {
            background: rgba(10, 15, 30, 0.7) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-radius: 12px !important;
            color: #ffffff !important;
            padding: 11px 16px !important;
            font-size: 14px !important;
            transition: all 0.2s ease !important;
            outline: none !important;
            width: 100%;
        }
        .field-input:focus, .field-select:focus {
            border-color: rgba(99, 102, 241, 0.6) !important;
            background: rgba(15, 23, 42, 0.95) !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2) !important;
        }
        .field-select option {
            background: #0f172a;
            color: #ffffff;
        }

        /* Chip buttons */
        .preset-chip {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #cbd5e1;
            padding: 5px 11px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .preset-chip:hover {
            background: rgba(99, 102, 241, 0.2);
            border-color: rgba(99, 102, 241, 0.5);
            color: #ffffff;
            transform: translateY(-1px);
        }

        /* ── Tables ── */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            width: 100%;
        }

        .premium-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
            min-width: 800px;
        }

        .premium-table thead th {
            padding: 12px 18px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748b;
            border: none;
            background: transparent;
            white-space: nowrap;
        }

        .premium-table tbody tr {
            background: rgba(255, 255, 255, 0.02);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 14px;
        }
        .premium-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.045);
            transform: translateY(-1px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }

        .premium-table td {
            padding: 14px 18px;
            border: none;
            color: #cbd5e1;
            font-size: 13px;
            vertical-align: middle;
        }
        .premium-table td:first-child {
            border-top-left-radius: 12px;
            border-bottom-left-radius: 12px;
        }
        .premium-table td:last-child {
            border-top-right-radius: 12px;
            border-bottom-right-radius: 12px;
        }

        /* Company Avatar Cell */
        .company-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .company-avatar {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.25), rgba(59, 130, 246, 0.15));
            border: 1px solid rgba(99, 102, 241, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 700;
            color: #93c5fd;
            flex-shrink: 0;
            overflow: hidden;
        }
        .company-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Status Badges */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            white-space: nowrap;
        }
        .pill-pending {
            background: rgba(245, 158, 11, 0.14);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.35);
        }
        .pill-approved, .pill-active {
            background: rgba(16, 185, 129, 0.14);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.35);
        }
        .pill-reversed {
            background: rgba(244, 63, 94, 0.14);
            color: #fb7185;
            border: 1px solid rgba(244, 63, 94, 0.35);
        }
        .pill-rejected, .pill-expired {
            background: rgba(239, 68, 68, 0.14);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.35);
        }
        .pill-warning {
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.4);
        }
        .pill-muted {
            background: rgba(148, 163, 184, 0.1);
            color: #94a3b8;
            border: 1px solid rgba(148, 163, 184, 0.2);
        }

        /* Action Buttons */
        .btn-table-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .btn-act-approve {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border-color: rgba(16, 185, 129, 0.35);
        }
        .btn-act-approve:hover {
            background: #10b981;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
            transform: translateY(-1px);
        }

        .btn-act-reject {
            background: rgba(239, 68, 68, 0.12);
            color: #f87171;
            border-color: rgba(239, 68, 68, 0.3);
        }
        .btn-act-reject:hover {
            background: #ef4444;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
            transform: translateY(-1px);
        }

        .btn-act-edit {
            background: rgba(59, 130, 246, 0.12);
            color: #60a5fa;
            border-color: rgba(59, 130, 246, 0.3);
        }
        .btn-act-edit:hover {
            background: #3b82f6;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
            transform: translateY(-1px);
        }

        .btn-act-reverse {
            background: rgba(244, 63, 94, 0.12);
            color: #fb7185;
            border-color: rgba(244, 63, 94, 0.3);
        }
        .btn-act-reverse:hover {
            background: #f43f5e;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(244, 63, 94, 0.3);
            transform: translateY(-1px);
        }

        .btn-act-expire {
            background: rgba(239, 68, 68, 0.1);
            color: #fca5a5;
            border-color: rgba(239, 68, 68, 0.25);
        }
        .btn-act-expire:hover {
            background: #dc2626;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
            transform: translateY(-1px);
        }

        /* Filter Chips Bar */
        .filter-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .filter-chip-btn {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: #94a3b8;
            padding: 6px 14px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .filter-chip-btn:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.08);
        }
        .filter-chip-btn.active {
            background: rgba(99, 102, 241, 0.2);
            border-color: rgba(99, 102, 241, 0.5);
            color: #a5b4fc;
        }

        /* Progress Mini Bar */
        .progress-track {
            height: 6px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            overflow: hidden;
            width: 100%;
            max-width: 120px;
            margin-top: 4px;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #3b82f6, #10b981);
            border-radius: 10px;
        }

        /* ── Modals ── */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(2, 6, 23, 0.78);
            backdrop-filter: blur(12px);
            z-index: 99999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            animation: fadeIn 0.2s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-box {
            background: #0f172a;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 22px;
            width: 100%;
            max-width: 520px;
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.8), 0 0 0 1px rgba(255, 255, 255, 0.05);
            overflow: hidden;
            animation: modalPop 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes modalPop {
            from { opacity: 0; transform: scale(0.94) translateY(10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .modal-header {
            padding: 20px 26px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.07);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(255, 255, 255, 0.02);
        }
        .modal-body {
            padding: 26px;
        }
        .modal-footer {
            padding: 16px 26px;
            border-top: 1px solid rgba(255, 255, 255, 0.07);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            background: rgba(10, 15, 30, 0.5);
        }

        /* Alerts */
        .modern-alert {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            border-radius: 14px;
            font-size: 13.5px;
            font-weight: 500;
            margin-bottom: 24px;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modern-alert-success {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #34d399;
        }
        .modern-alert-error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
        }

        /* Responsive tweaks */
        @media (max-width: 900px) {
            .main-content {
                padding: 16px 16px 50px !important;
            }
            .sms-page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .page-title-gradient {
                font-size: 23px;
            }
            .kpi-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            .glass-box {
                padding: 18px;
                border-radius: 16px;
            }
        }
        @media (max-width: 550px) {
            .kpi-grid {
                grid-template-columns: 1fr;
            }
            .segmented-tabs {
                width: 100%;
            }
            .seg-tab-btn {
                flex: 1;
                justify-content: center;
                padding: 8px 10px;
                font-size: 12px;
            }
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

        <!-- ── Page Header ── -->
        <header class="sms-page-header">
            <div>
                <h1 class="page-title-gradient">
                    <i class="fas fa-sms" style="color: #60a5fa; -webkit-text-fill-color: #60a5fa;"></i>
                    SMS Requests & Expiry Hub
                </h1>
                <p style="color: #94a3b8; font-size: 13.5px; margin: 6px 0 0 0;">
                    Approve/reject tenant recharge orders, reverse credits, and monitor expiry lifecycles.
                </p>
            </div>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="button" onclick="document.getElementById('quickOpsSection').scrollIntoView({behavior:'smooth'})" 
                    class="header-action-btn btn-outline-glass">
                    <i class="fas fa-bolt text-warning"></i> Quick Operations
                </button>
                <button type="button" onclick="document.getElementById('companyControlSection').scrollIntoView({behavior:'smooth'})" 
                    class="header-action-btn btn-glow-blue">
                    <i class="fas fa-sliders-h"></i> Expiry & Balance Manager
                </button>
            </div>
        </header>

        <!-- ── Flash Notifications ── -->
        <?php if ($success): ?>
            <div class="modern-alert modern-alert-success">
                <i class="fas fa-check-circle" style="font-size: 19px;"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="modern-alert modern-alert-error">
                <i class="fas fa-exclamation-triangle" style="font-size: 19px;"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- ── Top KPI Grid ── -->
        <div class="kpi-grid">
            <!-- KPI 1: Pending Requests -->
            <div class="kpi-card amber" onclick="document.getElementById('pendingRequestsSection').scrollIntoView({behavior:'smooth'})" style="cursor: pointer;">
                <div class="kpi-header">
                    <span class="kpi-title">Pending Orders</span>
                    <div class="kpi-icon-box">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="kpi-value"><?= number_format($pending_count) ?></div>
                <div class="kpi-subtext">
                    <?php if ($pending_count > 0): ?>
                        <span class="pulse-badge pill-pending"><span class="pulse-dot"></span> Needs Review</span>
                    <?php else: ?>
                        <span class="status-pill pill-approved"><i class="fas fa-check"></i> All Caught Up</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- KPI 2: Active Pool Balance -->
            <div class="kpi-card emerald">
                <div class="kpi-header">
                    <span class="kpi-title">Active SMS Pool</span>
                    <div class="kpi-icon-box">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
                <div class="kpi-value"><?= number_format($total_active_sms) ?> <span style="font-size: 14px; font-weight: 500; color: #94a3b8;">SMS</span></div>
                <div class="kpi-subtext">
                    <i class="fas fa-building" style="color: #34d399;"></i> Across <?= number_format($active_companies_with_sms) ?> active companies
                </div>
            </div>

            <!-- KPI 3: Total SMS Sent -->
            <div class="kpi-card indigo">
                <div class="kpi-header">
                    <span class="kpi-title">Lifetime Dispatched</span>
                    <div class="kpi-icon-box">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                </div>
                <div class="kpi-value"><?= number_format($total_sent_sms) ?> <span style="font-size: 14px; font-weight: 500; color: #94a3b8;">SMS</span></div>
                <div class="kpi-subtext">
                    <i class="fas fa-shopping-bag" style="color: #818cf8;"></i> <?= number_format($total_purchased_sms) ?> Total Purchased
                </div>
            </div>

            <!-- KPI 4: Expiration Status -->
            <div class="kpi-card rose">
                <div class="kpi-header">
                    <span class="kpi-title">Expiry Warnings</span>
                    <div class="kpi-icon-box">
                        <i class="fas fa-hourglass-end"></i>
                    </div>
                </div>
                <div class="kpi-value"><?= number_format($expired_companies_count) ?> <span style="font-size: 14px; font-weight: 500; color: #94a3b8;">Expired</span></div>
                <div class="kpi-subtext">
                    <span class="status-pill <?= $expiring_soon_count > 0 ? 'pill-warning' : 'pill-muted' ?>">
                        <i class="fas fa-exclamation-circle"></i> <?= $expiring_soon_count ?> Expiring ≤ 7 days
                    </span>
                </div>
            </div>
        </div>

        <!-- ── SECTION: Dual-Mode Instant Operations (Top-up or Deduct/Reverse) ── -->
        <div id="quickOpsSection" class="glass-box" style="border-color: rgba(99, 102, 241, 0.2);">
            <div class="glass-box-header">
                <div>
                    <h3 class="glass-box-title">
                        <i class="fas fa-bolt" style="color: #60a5fa;"></i>
                        Instant Credit Operations
                    </h3>
                    <p style="color: #94a3b8; font-size: 12.5px; margin: 3px 0 0 0;">
                        Assign top-up recharge with extended validity, or safely deduct/reverse balance with an audit reason.
                    </p>
                </div>
                <!-- Segmented Tabs -->
                <div class="segmented-tabs">
                    <button type="button" id="tabTopupBtn" class="seg-tab-btn active-topup" onclick="switchActionTab('topup')">
                        <i class="fas fa-plus-circle"></i> Manual Top-up (Add SMS)
                    </button>
                    <button type="button" id="tabDeductBtn" class="seg-tab-btn" onclick="switchActionTab('deduct')">
                        <i class="fas fa-minus-circle"></i> Deduct / Reverse Balance
                    </button>
                </div>
            </div>

            <!-- Form Mode 1: Top-up -->
            <form id="formTopup" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; align-items: flex-end;">
                <?= CSRF::tokenField() ?>
                <input type="hidden" name="manual_recharge" value="1">

                <div class="form-field-group" style="grid-column: span 1;">
                    <label class="field-label">Target Company</label>
                    <select name="company_id" id="topupCompanySelect" required class="field-select">
                        <option value="">Select a company...</option>
                        <?php foreach ($all_companies as $c): ?>
                            <option value="<?= $c['id'] ?>">
                                <?= htmlspecialchars($c['company_name']) ?> (Current: <?= number_format($c['balance']) ?> SMS)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-field-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="field-label">SMS Quantity</label>
                        <div style="display: flex; gap: 4px;">
                            <span class="preset-chip" onclick="setTopupAmount(500)">+500</span>
                            <span class="preset-chip" onclick="setTopupAmount(1000)">+1k</span>
                            <span class="preset-chip" onclick="setTopupAmount(5000)">+5k</span>
                        </div>
                    </div>
                    <input type="number" name="amount" id="topupAmountInput" required min="1" placeholder="e.g. 500" class="field-input mono">
                </div>

                <div class="form-field-group">
                    <label class="field-label">Package Validity</label>
                    <select name="validity_days" class="field-select">
                        <option value="30">30 Days (Standard)</option>
                        <option value="60">60 Days (2 Months)</option>
                        <option value="90">90 Days (Quarterly)</option>
                        <option value="180">180 Days (Half Year)</option>
                        <option value="365">365 Days (1 Year)</option>
                    </select>
                </div>

                <div class="form-field-group">
                    <label class="field-label">Admin Note / Invoice Ref</label>
                    <input type="text" name="admin_note" placeholder="e.g. Paid via Bank Transfer / Gift" class="field-input">
                </div>

                <div>
                    <button type="submit" class="header-action-btn btn-glow-blue" style="width: 100%; height: 44px; justify-content: center;">
                        <i class="fas fa-paper-plane"></i> Apply Top-up
                    </button>
                </div>
            </form>

            <!-- Form Mode 2: Deduct / Reverse -->
            <form id="formDeduct" method="POST" style="display: none; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; align-items: flex-end;">
                <?= CSRF::tokenField() ?>
                <input type="hidden" name="manual_deduct" value="1">

                <div class="form-field-group" style="grid-column: span 1;">
                    <label class="field-label" style="color: #fca5a5;">Company to Deduct From</label>
                    <select name="company_id" id="deductCompanySelect" required class="field-select" style="border-color: rgba(239, 68, 68, 0.35) !important;">
                        <option value="">Select company to deduct credits...</option>
                        <?php foreach ($all_companies as $c): ?>
                            <option value="<?= $c['id'] ?>">
                                <?= htmlspecialchars($c['company_name']) ?> (Current: <?= number_format($c['balance']) ?> SMS)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-field-group">
                    <label class="field-label" style="color: #fca5a5;">Deduction Amount</label>
                    <input type="number" name="amount" id="deductAmountInput" required min="1" placeholder="e.g. 200" 
                        class="field-input mono" style="border-color: rgba(239, 68, 68, 0.35) !important;">
                </div>

                <div class="form-field-group" style="grid-column: span 2;">
                    <label class="field-label" style="color: #fca5a5;">Reason for Reversal / Deduction</label>
                    <input type="text" name="admin_note" required placeholder="e.g. Inadvertent recharge error or disputed payment" 
                        class="field-input" style="border-color: rgba(239, 68, 68, 0.35) !important;">
                </div>

                <div>
                    <button type="submit" class="header-action-btn" 
                        style="width: 100%; height: 44px; justify-content: center; background: linear-gradient(135deg, #dc2626, #ef4444); color: white; box-shadow: 0 4px 18px rgba(220, 38, 38, 0.35); border: none;"
                        onclick="return confirm('WARNING: Are you sure you want to deduct these SMS credits? This will immediately decrement the company balance.');">
                        <i class="fas fa-minus-circle"></i> Deduct Balance
                    </button>
                </div>
            </form>
        </div>

        <!-- ── SECTION: Pending Recharge Requests ── -->
        <div id="pendingRequestsSection" class="glass-box" style="<?= $pending_count > 0 ? 'border-color: rgba(245, 158, 11, 0.35); box-shadow: 0 10px 40px -10px rgba(245, 158, 11, 0.15);' : '' ?>">
            <div class="glass-box-header">
                <div>
                    <h3 class="glass-box-title" style="color: <?= $pending_count > 0 ? '#fbbf24' : '#ffffff' ?>;">
                        <i class="fas fa-hourglass-half" style="color: #f59e0b;"></i>
                        Pending Tenant Recharge Orders
                        <span class="status-pill <?= $pending_count > 0 ? 'pill-pending' : 'pill-muted' ?>">
                            <?= $pending_count ?> <?= $pending_count === 1 ? 'Request' : 'Requests' ?>
                        </span>
                    </h3>
                    <p style="color: #94a3b8; font-size: 12.5px; margin: 3px 0 0 0;">
                        Tenant payment proof and top-up requests waiting for administrator authorization.
                    </p>
                </div>
            </div>

            <?php if (empty($pending_requests)): ?>
                <div style="text-align: center; padding: 45px 20px; color: #64748b;">
                    <div style="width: 60px; height: 60px; border-radius: 50%; background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.2); display: flex; align-items: center; justify-content: center; margin: 0 auto 14px; color: #34d399; font-size: 24px;">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <h4 style="font-size: 16px; font-weight: 700; color: #e2e8f0; margin: 0 0 4px 0;">All Requests Clear</h4>
                    <p style="font-size: 13px; color: #64748b; margin: 0;">There are currently no pending recharge orders from any company.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="premium-table">
                        <thead>
                            <tr>
                                <th>Company</th>
                                <th>Requested Volume</th>
                                <th>Transaction / Payment Reference</th>
                                <th>Submitted Timeline</th>
                                <th style="text-align: right; width: 260px;">Review Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_requests as $req): 
                                $initials = strtoupper(substr(trim($req['company_name']), 0, 2));
                            ?>
                                <tr>
                                    <td>
                                        <div class="company-cell">
                                            <div class="company-avatar">
                                                <?php if (!empty($req['logo'])): ?>
                                                    <img src="<?= function_exists('base_url') ? base_url(ltrim($req['logo'], '/')) : '../' . ltrim($req['logo'], '/') ?>" alt="<?= htmlspecialchars($req['company_name']) ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                    <span style="display:none;"><?= $initials ?></span>
                                                <?php else: ?>
                                                    <span><?= $initials ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div style="font-weight: 700; color: #ffffff; font-size: 14px;">
                                                    <?= htmlspecialchars($req['company_name']) ?>
                                                </div>
                                                <small style="color: #64748b; font-size: 11px;">Company ID: #<?= $req['company_id'] ?> • Req #<?= $req['id'] ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-size: 17px; font-weight: 800; color: #38bdf8; font-family: 'Outfit', sans-serif;">
                                            +<?= number_format($req['requested_amount']) ?>
                                            <span style="font-size: 12px; color: #94a3b8; font-weight: 600;">SMS</span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($req['transaction_id'])): ?>
                                            <div style="display: inline-flex; align-items: center; gap: 6px; background: rgba(99, 102, 241, 0.12); padding: 4px 10px; border-radius: 6px; border: 1px solid rgba(99, 102, 241, 0.25);">
                                                <i class="fas fa-receipt" style="color: #a5b4fc; font-size: 11px;"></i>
                                                <span class="mono" style="font-size: 12px; color: #c7d2fe; font-weight: 600;"><?= htmlspecialchars($req['transaction_id']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($req['notes'])): ?>
                                            <div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">
                                                <i class="far fa-comment-dots"></i> <?= htmlspecialchars($req['notes']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="color: #e2e8f0; font-size: 12.5px; font-weight: 500;">
                                            <?= date('M d, Y', strtotime($req['created_at'])) ?>
                                        </div>
                                        <small style="color: #64748b; font-size: 11px;">
                                            <?= date('h:i A', strtotime($req['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                            <!-- Quick Approve (+30 Days) -->
                                            <form method="POST" style="display: inline-block;">
                                                <?= CSRF::tokenField() ?>
                                                <input type="hidden" name="action_type" value="approve">
                                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                                <input type="hidden" name="validity_days" value="30">
                                                <button type="submit" class="btn-table-action btn-act-approve" title="Approve with 30-day standard validity">
                                                    <i class="fas fa-check"></i> Approve (+30d)
                                                </button>
                                            </form>

                                            <!-- Custom Approve Modal Trigger -->
                                            <button type="button" 
                                                onclick="openCustomApproveModal(<?= $req['id'] ?>, '<?= htmlspecialchars(addslashes($req['company_name'])) ?>', <?= (int)$req['requested_amount'] ?>)" 
                                                class="btn-table-action btn-act-edit" title="Custom approval options">
                                                <i class="fas fa-cog"></i> Custom
                                            </button>

                                            <!-- Reject -->
                                            <form method="POST" style="display: inline-block;">
                                                <?= CSRF::tokenField() ?>
                                                <input type="hidden" name="action_type" value="reject">
                                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                                <button type="submit" class="btn-table-action btn-act-reject"
                                                    onclick="return confirm('Are you sure you want to REJECT this SMS recharge request?');">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- ── SECTION: Company SMS Balances & Expiry Control ── -->
        <div id="companyControlSection" class="glass-box">
            <div class="glass-box-header">
                <div>
                    <h3 class="glass-box-title">
                        <i class="fas fa-sliders-h" style="color: #38bdf8;"></i>
                        Company SMS Balances & Expiry Control
                    </h3>
                    <p style="color: #94a3b8; font-size: 12.5px; margin: 3px 0 0 0;">
                        Directly modify tenant SMS balances, customize expiration dates, or immediately zero-out expired packs.
                    </p>
                </div>

                <!-- Live Search & Filter Bar -->
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <div class="filter-bar">
                        <button type="button" class="filter-chip-btn active" onclick="setCompanyFilter('all', this)">All (<?= count($all_companies) ?>)</button>
                        <button type="button" class="filter-chip-btn" onclick="setCompanyFilter('active', this)">Active Balances</button>
                        <button type="button" class="filter-chip-btn" onclick="setCompanyFilter('expiring', this)">Expiring Soon</button>
                        <button type="button" class="filter-chip-btn" onclick="setCompanyFilter('expired', this)">Expired / Zero</button>
                    </div>

                    <div style="position: relative; min-width: 200px;">
                        <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #64748b; font-size: 12px;"></i>
                        <input type="text" id="companySearchInput" placeholder="Search company or ID..." onkeyup="filterCompanyTable()" 
                            class="field-input" style="padding-left: 32px !important; height: 38px; font-size: 13px !important; border-radius: 10px !important;">
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="companyCreditsTable">
                    <thead>
                        <tr>
                            <th>Company</th>
                            <th>Available Balance</th>
                            <th>Expiration Timeline</th>
                            <th>Status Badge</th>
                            <th>Lifetime Metrics (Used / Bought)</th>
                            <th style="text-align: right; width: 230px;">Direct Management</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_companies as $comp): 
                            $is_exp = false;
                            $exp_str = 'No Expiry Set';
                            $exp_input_val = '';
                            $days_left = null;
                            $status_tag = 'no-expiry';

                            if (!empty($comp['expiry_date'])) {
                                $exp_ts = strtotime($comp['expiry_date']);
                                $exp_str = date('d M Y, h:i A', $exp_ts);
                                $exp_input_val = date('Y-m-d\TH:i', $exp_ts);
                                $is_exp = ($exp_ts < $now_ts);
                                if ($is_exp) {
                                    $status_tag = 'expired';
                                } else {
                                    $days_left = ceil(($exp_ts - $now_ts) / 86400);
                                    $status_tag = ($days_left <= 7) ? 'expiring' : 'active';
                                }
                            } elseif ((int)$comp['balance'] === 0) {
                                $status_tag = 'zero';
                            }

                            $bought = (int)$comp['total_purchased'];
                            $sent = (int)$comp['total_sent'];
                            $usage_percent = ($bought > 0) ? min(100, round(($sent / $bought) * 100)) : 0;
                            $initials = strtoupper(substr(trim($comp['company_name']), 0, 2));
                        ?>
                            <tr class="company-row" 
                                data-name="<?= strtolower(htmlspecialchars($comp['company_name'])) ?>"
                                data-id="<?= $comp['id'] ?>"
                                data-status="<?= $status_tag ?>">
                                <td>
                                    <div class="company-cell">
                                        <div class="company-avatar">
                                            <?php if (!empty($comp['logo'])): ?>
                                                <img src="<?= function_exists('base_url') ? base_url(ltrim($comp['logo'], '/')) : '../' . ltrim($comp['logo'], '/') ?>" alt="<?= htmlspecialchars($comp['company_name']) ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                <span style="display:none;"><?= $initials ?></span>
                                            <?php else: ?>
                                                <span><?= $initials ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 700; color: #ffffff; font-size: 14px;">
                                                <?= htmlspecialchars($comp['company_name']) ?>
                                            </div>
                                            <small style="color: #64748b; font-size: 11px;">Tenant ID: #<?= $comp['id'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 18px; font-weight: 800; font-family: 'Outfit', sans-serif; color: <?= ($is_exp || $comp['balance'] <= 0) ? '#f87171' : '#34d399' ?>;">
                                        <?= number_format($comp['balance']) ?>
                                        <span style="font-size: 12px; color: #94a3b8; font-weight: 500;">SMS</span>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 13px; font-weight: 500; color: <?= $is_exp ? '#fca5a5' : '#e2e8f0' ?>;">
                                        <i class="far fa-calendar-alt" style="color: #64748b; margin-right: 5px;"></i>
                                        <?= $exp_str ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (empty($comp['expiry_date'])): ?>
                                        <span class="status-pill pill-muted"><i class="fas fa-infinity"></i> No Expiry</span>
                                    <?php elseif ($is_exp): ?>
                                        <span class="status-pill pill-expired">
                                            <i class="fas fa-exclamation-triangle"></i> Expired
                                        </span>
                                    <?php elseif ($days_left <= 7): ?>
                                        <span class="status-pill pill-warning">
                                            <i class="fas fa-hourglass-half"></i> <?= $days_left ?> <?= $days_left == 1 ? 'day' : 'days' ?> left
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill pill-active">
                                            <i class="fas fa-check-circle"></i> Active (<?= $days_left ?>d)
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-size: 12px; color: #94a3b8;">
                                        <span>Sent: <b style="color: #ffffff;"><?= number_format($sent) ?></b></span> /
                                        <span>Bought: <b style="color: #ffffff;"><?= number_format($bought) ?></b></span>
                                    </div>
                                    <div class="progress-track" title="<?= $usage_percent ?>% of purchased credits used">
                                        <div class="progress-fill" style="width: <?= $usage_percent ?>%;"></div>
                                    </div>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                        <button type="button" 
                                            onclick="openEditCompanyModal(<?= $comp['id'] ?>, '<?= htmlspecialchars(addslashes($comp['company_name'])) ?>', <?= (int)$comp['balance'] ?>, '<?= $exp_input_val ?>')"
                                            class="btn-table-action btn-act-edit" title="Edit Balance & Expiration">
                                            <i class="fas fa-edit"></i> Edit Expiry
                                        </button>
                                        <?php if (!$is_exp && $comp['balance'] > 0): ?>
                                            <form method="POST" style="display: inline-block;">
                                                <?= CSRF::tokenField() ?>
                                                <input type="hidden" name="expire_company_sms" value="1">
                                                <input type="hidden" name="company_id" value="<?= $comp['id'] ?>">
                                                <button type="submit" class="btn-table-action btn-act-expire" title="Immediately expire and zero out credits"
                                                    onclick="return confirm('WARNING: Are you sure you want to expire all SMS credits for <?= htmlspecialchars(addslashes($comp['company_name'])) ?>? Balance will immediately be set to 0.');">
                                                    <i class="fas fa-ban"></i> Expire
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── SECTION: Transaction History & Reverse Audit ── -->
        <div class="glass-box">
            <div class="glass-box-header">
                <div>
                    <h3 class="glass-box-title">
                        <i class="fas fa-history" style="color: #a5b4fc;"></i>
                        Recent SMS Recharge History & Reversals
                    </h3>
                    <p style="color: #94a3b8; font-size: 12.5px; margin: 3px 0 0 0;">
                        Audit log of approvals, manual admin adjustments, and credit reversals.
                    </p>
                </div>

                <div class="filter-bar">
                    <button type="button" class="filter-chip-btn active" onclick="setHistoryFilter('all', this)">All (<?= count($history_requests) ?>)</button>
                    <button type="button" class="filter-chip-btn" onclick="setHistoryFilter('approved', this)">Approved</button>
                    <button type="button" class="filter-chip-btn" onclick="setHistoryFilter('reversed', this)">Reversed</button>
                    <button type="button" class="filter-chip-btn" onclick="setHistoryFilter('rejected', this)">Rejected</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="historyTable">
                    <thead>
                        <tr>
                            <th>Company</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Timestamp</th>
                            <th>Audit Note / Details</th>
                            <th style="text-align: right; width: 150px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history_requests)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 35px; color: #64748b;">
                                    No transaction history found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($history_requests as $h): 
                                $h_initials = strtoupper(substr(trim($h['company_name']), 0, 2));
                            ?>
                                <tr class="history-row" data-status="<?= $h['status'] ?>">
                                    <td>
                                        <div class="company-cell">
                                            <div class="company-avatar" style="width: 32px; height: 32px; font-size: 11px;">
                                                <?php if (!empty($h['logo'])): ?>
                                                    <img src="<?= function_exists('base_url') ? base_url(ltrim($h['logo'], '/')) : '../' . ltrim($h['logo'], '/') ?>" alt="<?= htmlspecialchars($h['company_name']) ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                    <span style="display:none;"><?= $h_initials ?></span>
                                                <?php else: ?>
                                                    <span><?= $h_initials ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div style="font-weight: 600; color: #ffffff; font-size: 13.5px;">
                                                    <?= htmlspecialchars($h['company_name']) ?>
                                                </div>
                                                <small style="color: #64748b; font-size: 11px;">Req #<?= $h['id'] ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="mono" style="font-size: 15px; font-weight: 700; color: <?= $h['status'] === 'reversed' ? '#fb7185' : ($h['status'] === 'approved' ? '#34d399' : '#94a3b8') ?>;">
                                            <?= ($h['status'] === 'reversed' ? '-' : '+') . number_format($h['requested_amount']) ?> SMS
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-pill pill-<?= $h['status'] ?>">
                                            <?php if ($h['status'] === 'approved'): ?>
                                                <i class="fas fa-check"></i> Approved
                                            <?php elseif ($h['status'] === 'reversed'): ?>
                                                <i class="fas fa-undo"></i> Reversed
                                            <?php elseif ($h['status'] === 'rejected'): ?>
                                                <i class="fas fa-times"></i> Rejected
                                            <?php else: ?>
                                                <?= ucfirst($h['status']) ?>
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="color: #cbd5e1; font-size: 12.5px;">
                                            <?= date('M d, Y', strtotime($h['updated_at'] ?? $h['created_at'])) ?>
                                        </div>
                                        <small style="color: #64748b; font-size: 11px;">
                                            <?= date('h:i A', strtotime($h['updated_at'] ?? $h['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td style="font-size: 12.5px; color: #94a3b8; max-width: 280px;">
                                        <?= htmlspecialchars($h['admin_note'] ?: ($h['notes'] ?: '—')) ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <?php if ($h['status'] === 'approved'): ?>
                                            <button type="button" 
                                                onclick="openReverseModal(<?= $h['id'] ?>, '<?= htmlspecialchars(addslashes($h['company_name'])) ?>', <?= (int)$h['requested_amount'] ?>)" 
                                                class="btn-table-action btn-act-reverse" title="Reverse credits from company balance">
                                                <i class="fas fa-undo-alt"></i> Reverse
                                            </button>
                                        <?php else: ?>
                                            <span style="color: #475569; font-size: 12px;">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <!-- ── MODAL 1: Reverse Approved Request Modal ── -->
    <div id="reverseModalOverlay" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-header">
                <h4 style="font-size: 17px; font-weight: 700; color: #fb7185; margin: 0; display: flex; align-items: center; gap: 9px;">
                    <i class="fas fa-shield-alt"></i> Reverse SMS Recharge Request
                </h4>
                <button type="button" onclick="closeReverseModal()" style="background: none; border: none; color: #94a3b8; font-size: 20px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST">
                <?= CSRF::tokenField() ?>
                <input type="hidden" name="action_type" value="reverse">
                <input type="hidden" name="request_id" id="modalReverseReqId" value="">

                <div class="modal-body">
                    <div style="background: rgba(244, 63, 94, 0.08); border: 1px solid rgba(244, 63, 94, 0.25); border-radius: 12px; padding: 14px 18px; margin-bottom: 20px;">
                        <p style="font-size: 13.5px; color: #fecdd3; margin: 0; line-height: 1.5;">
                            Are you sure you want to reverse <b id="modalReverseAmount" style="color: #38bdf8;">0 SMS</b> for <b id="modalReverseCompany" style="color: #ffffff;">Company</b>?
                            <br><span style="color: #f87171; font-weight: 600; font-size: 12.5px;">These credits will be deducted immediately from the company's active SMS balance.</span>
                        </p>
                    </div>

                    <div class="form-field-group">
                        <label class="field-label">Reason for Reversal</label>
                        <input type="text" name="admin_note" required placeholder="e.g. Accidental approval, payment dispute, or test entry" class="field-input">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" onclick="closeReverseModal()" class="header-action-btn btn-outline-glass" style="padding: 9px 18px;">Cancel</button>
                    <button type="submit" class="header-action-btn" style="background: linear-gradient(135deg, #dc2626, #f43f5e); color: white; border: none; padding: 9px 20px;">
                        <i class="fas fa-undo-alt"></i> Confirm Reversal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ── MODAL 2: Edit Company Balance & Expiry Date Modal ── -->
    <div id="editCompanyModalOverlay" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-header">
                <h4 style="font-size: 17px; font-weight: 700; color: #38bdf8; margin: 0; display: flex; align-items: center; gap: 9px;">
                    <i class="fas fa-sliders-h"></i> Edit SMS Balance & Expiry
                </h4>
                <button type="button" onclick="closeEditCompanyModal()" style="background: none; border: none; color: #94a3b8; font-size: 20px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST">
                <?= CSRF::tokenField() ?>
                <input type="hidden" name="update_company_sms" value="1">
                <input type="hidden" name="company_id" id="editModalCompanyId" value="">

                <div class="modal-body">
                    <div style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08); padding: 14px 18px; border-radius: 14px; margin-bottom: 20px;">
                        <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Selected Tenant</span>
                        <div id="editModalCompanyName" style="font-size: 16px; font-weight: 800; color: #ffffff; margin-top: 2px;"></div>
                    </div>

                    <div class="form-field-group" style="margin-bottom: 18px;">
                        <label class="field-label">Available SMS Balance</label>
                        <input type="number" name="balance" id="editModalBalance" min="0" required class="field-input mono" style="font-size: 16px !important; font-weight: 700;">
                    </div>

                    <div class="form-field-group" style="margin-bottom: 18px;">
                        <label class="field-label">Expiry Date & Time</label>
                        <input type="datetime-local" name="expiry_date" id="editModalExpiryDate" class="field-input mono">

                        <!-- Quick Extension Chips -->
                        <div style="display: flex; gap: 6px; margin-top: 8px; flex-wrap: wrap; align-items: center;">
                            <span style="font-size: 11px; color: #64748b;">Quick Set:</span>
                            <span class="preset-chip" onclick="setQuickExpiry(30)">+30 Days</span>
                            <span class="preset-chip" onclick="setQuickExpiry(60)">+60 Days</span>
                            <span class="preset-chip" onclick="setQuickExpiry(365)">+1 Year</span>
                            <span class="preset-chip" onclick="setQuickExpiry(-1)" style="color: #fca5a5; border-color: rgba(239, 68, 68, 0.35);">Expire Yesterday</span>
                            <span class="preset-chip" onclick="clearExpiry()">Never (Clear)</span>
                        </div>
                    </div>

                    <div class="form-field-group">
                        <label class="field-label">Audit Note / Reason</label>
                        <input type="text" name="admin_note" placeholder="e.g. Extended validity per manager authorization" class="field-input">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" onclick="closeEditCompanyModal()" class="header-action-btn btn-outline-glass" style="padding: 9px 18px;">Cancel</button>
                    <button type="submit" class="header-action-btn btn-glow-blue" style="padding: 9px 22px;">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ── MODAL 3: Custom Approve Modal ── -->
    <div id="customApproveModalOverlay" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-header">
                <h4 style="font-size: 17px; font-weight: 700; color: #34d399; margin: 0; display: flex; align-items: center; gap: 9px;">
                    <i class="fas fa-check-circle"></i> Custom Approval Options
                </h4>
                <button type="button" onclick="closeCustomApproveModal()" style="background: none; border: none; color: #94a3b8; font-size: 20px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST">
                <?= CSRF::tokenField() ?>
                <input type="hidden" name="action_type" value="approve">
                <input type="hidden" name="request_id" id="customApproveReqId" value="">

                <div class="modal-body">
                    <div style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.25); border-radius: 12px; padding: 14px 18px; margin-bottom: 20px;">
                        <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Recharge Target</span>
                        <div style="font-size: 15px; font-weight: 700; color: #ffffff; margin-top: 2px;">
                            <span id="customApproveCompany">Company</span> — <span id="customApproveAmount" style="color: #38bdf8;">0 SMS</span>
                        </div>
                    </div>

                    <div class="form-field-group" style="margin-bottom: 18px;">
                        <label class="field-label">Custom Validity Duration</label>
                        <select name="validity_days" class="field-select">
                            <option value="15">15 Days</option>
                            <option value="30" selected>30 Days (Standard)</option>
                            <option value="60">60 Days (2 Months)</option>
                            <option value="90">90 Days (Quarterly)</option>
                            <option value="180">180 Days (Half Year)</option>
                            <option value="365">365 Days (1 Year)</option>
                        </select>
                    </div>

                    <div class="form-field-group">
                        <label class="field-label">Admin Approval Note (Optional)</label>
                        <input type="text" name="admin_note" placeholder="e.g. Verified transaction on bKash merchant statement" class="field-input">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" onclick="closeCustomApproveModal()" class="header-action-btn btn-outline-glass" style="padding: 9px 18px;">Cancel</button>
                    <button type="submit" class="header-action-btn" style="background: linear-gradient(135deg, #059669, #10b981); color: white; border: none; padding: 9px 22px;">
                        <i class="fas fa-check"></i> Authorize & Add Credits
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ── Interactive JavaScript ── -->
    <script>
        // Tab switching between Top-up and Deduct
        function switchActionTab(mode) {
            const formTopup = document.getElementById('formTopup');
            const formDeduct = document.getElementById('formDeduct');
            const btnTopup = document.getElementById('tabTopupBtn');
            const btnDeduct = document.getElementById('tabDeductBtn');

            if (mode === 'topup') {
                formTopup.style.display = 'grid';
                formDeduct.style.display = 'none';
                btnTopup.className = 'seg-tab-btn active-topup';
                btnDeduct.className = 'seg-tab-btn';
            } else {
                formTopup.style.display = 'none';
                formDeduct.style.display = 'grid';
                btnTopup.className = 'seg-tab-btn';
                btnDeduct.className = 'seg-tab-btn active-deduct';
            }
        }

        function setTopupAmount(amt) {
            document.getElementById('topupAmountInput').value = amt;
        }

        // Search & Filter in Company Credits Table
        let currentCompanyFilter = 'all';

        function setCompanyFilter(filter, el) {
            currentCompanyFilter = filter;
            document.querySelectorAll('#companyControlSection .filter-chip-btn').forEach(btn => btn.classList.remove('active'));
            el.classList.add('active');
            filterCompanyTable();
        }

        function filterCompanyTable() {
            const query = (document.getElementById('companySearchInput').value || '').toLowerCase().trim();
            const rows = document.querySelectorAll('.company-row');

            rows.forEach(row => {
                const name = row.getAttribute('data-name') || '';
                const id = row.getAttribute('data-id') || '';
                const status = row.getAttribute('data-status') || '';

                const matchesQuery = (!query || name.includes(query) || id.includes(query));
                let matchesFilter = true;

                if (currentCompanyFilter === 'active') {
                    matchesFilter = (status === 'active' || status === 'expiring');
                } else if (currentCompanyFilter === 'expiring') {
                    matchesFilter = (status === 'expiring');
                } else if (currentCompanyFilter === 'expired') {
                    matchesFilter = (status === 'expired' || status === 'zero');
                }

                if (matchesQuery && matchesFilter) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // History Filter
        function setHistoryFilter(status, el) {
            document.querySelectorAll('#historyTable').forEach(t => {});
            el.parentElement.querySelectorAll('.filter-chip-btn').forEach(b => b.classList.remove('active'));
            el.classList.add('active');

            const rows = document.querySelectorAll('.history-row');
            rows.forEach(row => {
                const rowStatus = row.getAttribute('data-status') || '';
                if (status === 'all' || rowStatus === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Modal 1: Reverse Request
        function openReverseModal(id, companyName, amount) {
            document.getElementById('modalReverseReqId').value = id;
            document.getElementById('modalReverseCompany').textContent = companyName;
            document.getElementById('modalReverseAmount').textContent = Number(amount).toLocaleString() + ' SMS';
            document.getElementById('reverseModalOverlay').style.display = 'flex';
        }

        function closeReverseModal() {
            document.getElementById('reverseModalOverlay').style.display = 'none';
        }

        // Modal 2: Edit Company Balance & Expiry
        function openEditCompanyModal(id, companyName, balance, expiryStr) {
            document.getElementById('editModalCompanyId').value = id;
            document.getElementById('editModalCompanyName').textContent = companyName;
            document.getElementById('editModalBalance').value = balance;
            document.getElementById('editModalExpiryDate').value = expiryStr || '';
            document.getElementById('editCompanyModalOverlay').style.display = 'flex';
        }

        function closeEditCompanyModal() {
            document.getElementById('editCompanyModalOverlay').style.display = 'none';
        }

        // Modal 3: Custom Approve
        function openCustomApproveModal(id, companyName, amount) {
            document.getElementById('customApproveReqId').value = id;
            document.getElementById('customApproveCompany').textContent = companyName;
            document.getElementById('customApproveAmount').textContent = Number(amount).toLocaleString() + ' SMS';
            document.getElementById('customApproveModalOverlay').style.display = 'flex';
        }

        function closeCustomApproveModal() {
            document.getElementById('customApproveModalOverlay').style.display = 'none';
        }

        // Quick Expiry Helpers
        function setQuickExpiry(days) {
            const now = new Date();
            now.setDate(now.getDate() + days);
            const pad = (n) => String(n).padStart(2, '0');
            const iso = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
            document.getElementById('editModalExpiryDate').value = iso;
        }

        function clearExpiry() {
            document.getElementById('editModalExpiryDate').value = '';
        }

        // Close on ESC or overlay click
        window.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeReverseModal();
                closeEditCompanyModal();
                closeCustomApproveModal();
            }
        });

        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.style.display = 'none';
                }
            });
        });
    </script>
</body>

</html>