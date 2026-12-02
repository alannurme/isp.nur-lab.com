<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../index.php");
    }
    exit;
}

if (file_exists($project_root . 'backup/includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
} elseif (file_exists(ROOTPATH . 'includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
}

if (file_exists($project_root . 'backup/includes/schema.php')) {
    require_once $project_root . 'backup/includes/schema.php';
} elseif (file_exists(__DIR__ . '/../../includes/schema.php')) {
    require_once __DIR__ . '/../../includes/schema.php';
}

$db = Database::getInstance();
if (function_exists('initializeSchema')) {
    initializeSchema();
}
$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

// Handle Add Bill Submission (Dynamic Voucher Generation)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_bill'])) {
    $reseller_username = $_POST['reseller'];
    $profiles_to_process_raw = $_POST['profiles'] ?? [];
    $qtys_to_process_raw = $_POST['qtys'] ?? [];
    $rates_to_process_raw = $_POST['rates'] ?? [];

    $profiles_to_process = [];
    $qtys_to_process = [];
    $rates_to_process = [];

    $grouped = [];
    foreach ($profiles_to_process_raw as $index => $profile_name) {
        if (empty($profile_name)) continue;
        $qty = (int)($qtys_to_process_raw[$index] ?? 0);
        $rate = (float)($rates_to_process_raw[$index] ?? 0);
        if ($qty <= 0) continue;

        if (!isset($grouped[$profile_name])) {
            $grouped[$profile_name] = [
                'qty' => 0,
                'rate' => $rate
            ];
        }
        $grouped[$profile_name]['qty'] += $qty;
    }

    foreach ($grouped as $profile_name => $data) {
        $profiles_to_process[] = $profile_name;
        $qtys_to_process[] = $data['qty'];
        $rates_to_process[] = $data['rate'];
    }
    
    // Optional initial payment fields
    $paid_amount = (float) ($_POST['paid_amount'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'Cash';
    $payment_notes = $_POST['payment_notes'] ?? '';

    $total_vouchers_assigned = 0;
    $total_price_all = 0;
    $processed_profiles = [];
    $assignment_data = [];

    if (!empty($reseller_username) && !empty($profiles_to_process)) {
        $batch_id = "TRANS-" . strtoupper(substr(md5(time()), 0, 6));

        foreach ($profiles_to_process as $index => $profile_name) {
            if (empty($profile_name)) continue;
            $qty = (int) ($qtys_to_process[$index] ?? 0);
            if ($qty <= 0) continue;

            // Fetch profile details
            $profile = $db->fetchOne("SELECT * FROM voucher_profiles WHERE name = ? AND company_id = ?", [$profile_name, $company_id]);
            if (!$profile) continue;

            // Determine unit price
            $unit_price = isset($rates_to_process[$index]) && $rates_to_process[$index] !== '' ? (float)$rates_to_process[$index] : (float)($profile['reseller_price'] ?? 0);
            $profile_total_price = $unit_price * $qty;

            // Generate unique voucher codes and insert into vouchers table
            for ($i = 0; $i < $qty; $i++) {
                $code = null;
                $attempts = 0;
                while ($attempts < 20) {
                    $attempts++;
                    $chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
                    $gen_code = "";
                    for ($j = 0; $j < 8; $j++) {
                        $gen_code .= $chars[random_int(0, strlen($chars) - 1)];
                    }
                    $exists = $db->fetchOne("SELECT id FROM vouchers WHERE code = ? AND company_id = ?", [$gen_code, $company_id]);
                    if (!$exists) {
                        $code = $gen_code;
                        break;
                    }
                }
                if (!$code) {
                    $code = random_int(10000000, 99999999);
                }

                $db->exec(
                    "INSERT INTO vouchers (company_id, code, password, profile_name, validity, price, selling_price, status, assigned_to, created_by, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'unused', ?, ?, CURRENT_TIMESTAMP)",
                    [
                        $company_id,
                        $code,
                        $code,
                        $profile['name'],
                        $profile['validity'],
                        $unit_price,
                        $profile['price'],
                        $reseller_username,
                        $_SESSION['username']
                    ]
                );
            }

            $total_vouchers_assigned += $qty;
            $total_price_all += $profile_total_price;
            $processed_profiles[] = "$qty x $profile_name";
            $assignment_data[] = [
                'profile' => $profile_name,
                'qty' => $qty,
                'total_price' => $profile_total_price
            ];
        }

        if ($total_vouchers_assigned > 0) {
            // Create Invoice
            $invoice_no = "INV-" . date("Ymd") . "-" . strtoupper(substr(md5(uniqid()), 0, 4));
            $share_token = bin2hex(random_bytes(16));
            
            $status = 'unpaid';
            $actual_paid = 0.00;
            if ($paid_amount > 0) {
                $actual_paid = min($paid_amount, $total_price_all);
                $status = ($actual_paid >= $total_price_all) ? 'paid' : 'partial';
            }

            $db->exec(
                "INSERT INTO reseller_invoices (company_id, reseller_name, invoice_no, total_amount, paid_amount, status, share_token) VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$company_id, $reseller_username, $invoice_no, $total_price_all, $actual_paid, $status, $share_token]
            );
            $invoice_id = $db->lastInsertId();

            if ($actual_paid > 0) {
                $db->exec("INSERT INTO reseller_payments (company_id, reseller_name, notes, amount, payment_method) VALUES (?, ?, ?, ?, ?)", [
                    $company_id,
                    $reseller_username,
                    $payment_notes ?: "Initial payment during invoice generation",
                    $actual_paid,
                    $payment_method
                ]);
            }

            foreach ($assignment_data as $data) {
                $db->exec(
                    "INSERT INTO purchase_history (company_id, reseller_name, batch_id, voucher_count, profile_name, total_price, invoice_id) VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [$company_id, $reseller_username, $batch_id, $data['qty'], $data['profile'], $data['total_price'], $invoice_id]
                );
            }

            try {
                if (file_exists(ROOTPATH . 'includes/sms_helper.php')) {
                    require_once ROOTPATH . 'includes/sms_helper.php';
                }
                SMSHelper::sendVoucherAssignSMS($company_id, $reseller_username, $total_vouchers_assigned, $total_price_all, implode(', ', $processed_profiles));
            } catch (Exception $e) {
                // Ignore SMS helper loading/sending errors
            }

            $_SESSION['success'] = "Bill created successfully! Invoice #$invoice_no generated. $total_vouchers_assigned vouchers created & assigned to $reseller_username.";
        } else {
            $_SESSION['error'] = "Failed to add bill. No profiles selected or quantities were invalid.";
        }
    }
    header("Location: billing.php");
    exit;
}

// Handle Payment Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment'])) {
    $purchase_id = $_POST['purchase_id'];
    $amount = (float) $_POST['amount'];
    $method = $_POST['method'] ?? 'Cash';
    $notes = $_POST['notes'] ?? '';

    if ($amount > 0) {
        $invoice = $db->fetchOne("SELECT * FROM reseller_invoices WHERE id = ? AND company_id = ?", [$purchase_id, $company_id]);

        if ($invoice) {
            // Insert Payment Record
            $db->exec("INSERT INTO reseller_payments (company_id, reseller_name, notes, amount, payment_method) VALUES (?, ?, ?, ?, ?)", [
                $company_id,
                $invoice['reseller_name'],
                $notes,
                $amount,
                $method
            ]);

            // Update Invoice
            $new_paid = $invoice['paid_amount'] + $amount;
            $status = ($new_paid >= $invoice['total_amount']) ? 'paid' : 'partial';

            $db->exec("UPDATE reseller_invoices SET paid_amount = ?, status = ? WHERE id = ?", [
                $new_paid,
                $status,
                $purchase_id
            ]);

            $_SESSION['success'] = "Payment recorded successfully!";
        }
    }
    header("Location: billing.php");
    exit;
}

// Auto-Heal block removed to prevent automatic regeneration of sold/deleted vouchers on billing page load.

// Filters
$reseller_filter = $_GET['reseller'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date_filter'] ?? 'all';
$from_date = $_GET['from_date'] ?? '';
$to_date = $_GET['to_date'] ?? '';

// Branch Filter
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_sql = $selected_branch_id ? " AND (u.branch_id = " . (int)$selected_branch_id . " OR u.branch_id IS NULL)" : "";

$where_clause = "i.company_id = ?";
$params = [$company_id];

if ($selected_branch_id) {
    $where_clause .= " AND (u.branch_id = ? OR u.branch_id IS NULL)";
    $params[] = (int)$selected_branch_id;
}

if ($reseller_filter) {
    $where_clause .= " AND i.reseller_name = ?";
    $params[] = $reseller_filter;
}
if ($status_filter) {
    $where_clause .= " AND i.status = ?";
    $params[] = $status_filter;
}

// Date Filter Logic
if ($date_filter === 'this_month') {
    $where_clause .= " AND i.created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";
} elseif ($date_filter === 'last_month') {
    $where_clause .= " AND i.created_at >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-01') AND i.created_at < DATE_FORMAT(CURDATE(), '%Y-%m-01')";
} elseif ($date_filter === 'this_year') {
    $where_clause .= " AND i.created_at >= DATE_FORMAT(CURDATE(), '%Y-01-01')";
} elseif ($date_filter === 'last_year') {
    $where_clause .= " AND i.created_at >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 YEAR), '%Y-01-01') AND i.created_at < DATE_FORMAT(CURDATE(), '%Y-01-01')";
} elseif ($date_filter === 'custom' && !empty($from_date) && !empty($to_date)) {
    $where_clause .= " AND i.created_at >= ? AND i.created_at <= ?";
    $params[] = $from_date . " 00:00:00";
    $params[] = $to_date . " 23:59:59";
}

// Pagination Settings
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Count total items
$total_items = $db->fetchOne("SELECT COUNT(*) as count FROM reseller_invoices i LEFT JOIN users u ON i.reseller_name = u.username AND i.company_id = u.company_id WHERE $where_clause", $params)['count'];
$total_pages = ceil($total_items / $limit);

$sql = "SELECT i.*, u.fullname FROM reseller_invoices i 
        LEFT JOIN users u ON i.reseller_name = u.username AND i.company_id = u.company_id 
        WHERE $where_clause 
        ORDER BY i.created_at DESC LIMIT $limit OFFSET $offset";
$invoices = $db->fetchAll($sql, $params);

// Fetch All Resellers for the "Add Bill" modal and filters
$all_resellers = $db->fetchAll("SELECT u.username as reseller_name, u.fullname, 
       COALESCE((SELECT SUM(i.total_amount - i.paid_amount) FROM reseller_invoices i WHERE i.reseller_name = u.username AND i.company_id = u.company_id), 0) as due_amount 
FROM users u WHERE u.company_id = ? AND u.role = 'reseller' AND u.status = 'active' {$branch_sql}", [$company_id]);
$profile_branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";
$voucher_profiles = $db->fetchAll("SELECT * FROM voucher_profiles WHERE company_id = ? {$profile_branch_sql} ORDER BY name ASC", [$company_id]);

// Summary Stats (Sync with filters)
$stats_sql = "SELECT SUM(i.total_amount) as total_bill, SUM(i.paid_amount) as total_paid FROM reseller_invoices i LEFT JOIN users u ON i.reseller_name = u.username AND i.company_id = u.company_id WHERE $where_clause";
$stats = $db->fetchOne($stats_sql, $params);
$total_due = max(0, ($stats['total_bill'] ?? 0) - ($stats['total_paid'] ?? 0));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= htmlspecialchars($company['company_name']) ?> | Reseller Billing
    </title>
    <link rel="stylesheet" href="../../assets/css/dashboard.css?v=1.6">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        /* ── Hero & Header ── */
        .billing-hero {
            background: linear-gradient(135deg, #1e1b4b 0%, #0f172a 100%);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 28px 32px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .billing-hero::before {
            content: '';
            position: absolute;
            top: -60px; right: -60px;
            width: 220px; height: 220px;
            background: rgba(99, 102, 241, 0.1);
            border-radius: 50%;
            filter: blur(40px);
        }

        /* ── Stats Grid ── */
        .billing-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 22px 24px;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.25s ease;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
            border-color: rgba(99, 102, 241, 0.25);
        }
        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }
        .stat-label {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin: 0 0 5px 0;
        }
        .stat-value {
            font-size: 24px;
            font-weight: 800;
            margin: 0;
            line-height: 1.1;
        }

        /* ── Table & Toolbar ── */
        .table-container {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
        }
        .billing-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .billing-table th {
            padding: 14px 18px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--text-muted);
            background: rgba(15, 23, 42, 0.4);
            border-bottom: 1.5px solid var(--glass-border);
            text-align: left;
        }
        .billing-table tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            transition: all 0.2s ease;
        }
        .billing-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.04);
        }
        .billing-table td {
            padding: 16px 18px;
            font-size: 13.5px;
            vertical-align: middle;
        }

        /* ── Input Styling ── */
        .input-field {
            background: rgba(15, 23, 42, 0.6) !important;
            border: 1.5px solid rgba(255, 255, 255, 0.08) !important;
            border-radius: 10px !important;
            color: #fff !important;
            padding: 10px 14px !important;
            outline: none !important;
            font-size: 13.5px !important;
            transition: all 0.2s ease !important;
        }
        .input-field:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 12px rgba(99, 102, 241, 0.25) !important;
        }

        /* ── Badges ── */
        .badge {
            font-size: 10px;
            font-weight: 700;
            padding: 5px 11px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .badge-paid {
            background: rgba(16, 185, 129, 0.12) !important;
            color: #34d399 !important;
            border: 1px solid rgba(16, 185, 129, 0.2) !important;
        }
        .badge-partial {
            background: rgba(245, 158, 11, 0.12) !important;
            color: #f59e0b !important;
            border: 1px solid rgba(245, 158, 11, 0.2) !important;
        }
        .badge-unpaid {
            background: rgba(239, 68, 68, 0.12) !important;
            color: #ef4444 !important;
            border: 1px solid rgba(239, 68, 68, 0.2) !important;
        }

        /* ── Modals ── */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(7, 9, 25, 0.8);
            backdrop-filter: blur(8px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            padding: 20px;
            box-sizing: border-box;
        }
        .modal-content {
            background: #111827;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 28px 32px 32px;
            width: 100%;
            max-width: 480px;
            color: var(--text-main);
            position: relative;
            animation: modalFadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: scale(0.96) translateY(-10px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .modal-header-custom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .modal-header-custom h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-close-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #94a3b8;
            border-radius: 8px;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .modal-close-btn:hover {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border-color: rgba(239, 68, 68, 0.3);
        }

        .custom-form-group {
            margin-bottom: 18px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .custom-form-group label {
            font-size: 12px;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .custom-form-control {
            width: 100% !important;
            padding: 12px 14px !important;
            background: rgba(15, 23, 42, 0.6) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            border-radius: 10px !important;
            color: #ffffff !important;
            font-size: 14px !important;
            font-family: inherit !important;
            outline: none !important;
            box-sizing: border-box !important;
            transition: all 0.2s ease !important;
        }

        .custom-form-control:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2) !important;
            background: rgba(15, 23, 42, 0.85) !important;
        }

        select.custom-form-control {
            appearance: none !important;
            -webkit-appearance: none !important;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e") !important;
            background-repeat: no-repeat !important;
            background-position: right 14px center !important;
            background-size: 16px !important;
            padding-right: 40px !important;
            cursor: pointer !important;
        }

        select.custom-form-control option {
            background-color: #1e293b !important;
            color: #ffffff !important;
        }

        textarea.custom-form-control {
            resize: vertical !important;
            min-height: 70px !important;
        }

        .custom-modal-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        /* ── Pagination ── */
        .pagination-container {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin-top: 30px;
        }
        .pagination-link {
            padding: 10px 16px;
            background: rgba(15, 23, 42, 0.4);
            border: 1px solid var(--glass-border);
            color: var(--text-muted);
            text-decoration: none;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 600;
            transition: all 0.2s;
        }
        .pagination-link:hover {
            background: var(--primary);
            color: #fff !important;
            border-color: var(--primary);
            transform: translateY(-1px);
        }
        .pagination-link.active {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            color: #fff !important;
            border-color: #4f46e5;
        }

        /* ── Action Buttons ── */
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 32px;
            width: 32px;
            border-radius: 8px;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            font-size: 13.5px;
            padding: 0;
            margin: 0;
        }
        .action-btn-pay {
            background: var(--primary);
            color: #fff !important;
            width: auto;
            padding: 0 14px;
            font-size: 12px;
            font-weight: 700;
        }
        .action-btn-pay:hover {
            opacity: 0.9;
        }
        .action-btn-view {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--glass-border);
            color: var(--text-main) !important;
        }
        .action-btn-view:hover {
            background: rgba(255, 255, 255, 0.15);
        }
        .action-btn-edit {
            background: rgba(99, 102, 241, 0.12);
            border-color: rgba(99, 102, 241, 0.2);
            color: #818cf8 !important;
        }
        .action-btn-edit:hover {
            background: rgba(99, 102, 241, 0.25);
        }
        .action-btn-share {
            background: rgba(16, 185, 129, 0.12);
            border-color: rgba(16, 185, 129, 0.2);
            color: #34d399 !important;
        }
        .action-btn-share:hover {
            background: rgba(16, 185, 129, 0.25);
        }
        .action-btn-delete {
            background: rgba(239, 68, 68, 0.12);
            border-color: rgba(239, 68, 68, 0.2);
            color: #f87171 !important;
        }
        .action-btn-delete:hover {
            background: rgba(239, 68, 68, 0.25);
        }

        /* ── Remove Row Button ── */
        .remove-row-btn {
            background: rgba(239, 68, 68, 0.12) !important;
            color: #f87171 !important;
            border: 1px solid rgba(239, 68, 68, 0.2) !important;
            height: 34px !important;
            width: 34px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 0 !important;
            margin: 4px 0 0 0 !important;
            border-radius: 8px !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
            font-size: 13px !important;
        }
        .remove-row-btn:hover {
            background: rgba(239, 68, 68, 0.25) !important;
        }
    </style>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <header>
            <h2 style="font-size: 24px; font-weight: 700;">Reseller Billing</h2>
            <p style="color: var(--text-muted);">Manage unpaid bills and payments from resellers.</p>
        </header>

        <?php if (isset($_SESSION['success'])): ?>
            <div
                style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px;">
                <?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div
                style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #ef4444; border-radius: 8px; margin-bottom: 20px;">
                <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="billing-stats">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(99, 102, 241, 0.12); color: var(--primary);">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <div>
                    <p class="stat-label">Total Billed</p>
                    <h3 class="stat-value">৳<?= number_format($stats['total_bill'] ?? 0, 2) ?></h3>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(16, 185, 129, 0.12); color: #10b981;">
                    <i class="fas fa-hand-holding-dollar"></i>
                </div>
                <div>
                    <p class="stat-label">Total Paid</p>
                    <h3 class="stat-value" style="color: #34d399;">৳<?= number_format($stats['total_paid'] ?? 0, 2) ?></h3>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(239, 68, 68, 0.12); color: #ef4444;">
                    <i class="fas fa-circle-exclamation"></i>
                </div>
                <div>
                    <p class="stat-label">Outstanding Due</p>
                    <h3 class="stat-value" style="color: #f87171;">৳<?= number_format($total_due, 2) ?></h3>
                </div>
            </div>
        </div>

        <section class="table-container">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 15px;">
                <div style="display: flex; gap: 12px; align-items: center;">
                    <h3 style="font-size: 18px; margin: 0;">Billing Records</h3>
                    <button onclick="openAddBillModal()" style="display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #ffffff !important; padding: 9px 20px; border-radius: 12px; font-weight: 600; font-size: 13.5px; border: none; cursor: pointer; box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35); transition: all 0.25 ease; text-decoration: none;">
                        <i class="fas fa-plus"></i> Add Bill
                    </button>
                </div>
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
                    <div>
                        <label style="display: block; font-size: 10px; color: var(--text-muted); margin-bottom: 4px;">Reseller</label>
                        <select name="reseller" class="input-field" style="width: auto; padding: 5px 15px;">
                            <option value="">All Resellers</option>
                            <?php foreach ($all_resellers as $r): ?>
                                <option value="<?= $r['reseller_name'] ?>" <?= $reseller_filter === $r['reseller_name'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($r['reseller_name']) ?><?= $r['fullname'] ? ' (' . htmlspecialchars($r['fullname']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 10px; color: var(--text-muted); margin-bottom: 4px;">Status</label>
                        <select name="status" class="input-field" style="width: auto; padding: 5px 15px;">
                            <option value="">All Status</option>
                            <option value="unpaid" <?= $status_filter === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                            <option value="partial" <?= $status_filter === 'partial' ? 'selected' : '' ?>>Partial</option>
                            <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>Paid</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 10px; color: var(--text-muted); margin-bottom: 4px;">Period</label>
                        <select name="date_filter" class="input-field" style="width: auto; padding: 5px 15px;">
                            <option value="all">All Time</option>
                            <option value="this_month" <?= $date_filter === 'this_month' ? 'selected' : '' ?>>This Month</option>
                            <option value="last_month" <?= $date_filter === 'last_month' ? 'selected' : '' ?>>Last Month</option>
                            <option value="this_year" <?= $date_filter === 'this_year' ? 'selected' : '' ?>>This Year</option>
                            <option value="last_year" <?= $date_filter === 'last_year' ? 'selected' : '' ?>>Last Year</option>
                            <option value="custom" <?= $date_filter === 'custom' ? 'selected' : '' ?>>Custom Range</option>
                        </select>
                    </div>
                    
                    <div id="custom-range" style="display: <?= $date_filter === 'custom' ? 'flex' : 'none' ?>; gap: 10px;">
                        <div>
                            <label style="display: block; font-size: 10px; color: var(--text-muted); margin-bottom: 4px;">From</label>
                            <input type="date" name="from_date" value="<?= $from_date ?>" class="input-field" style="width: auto; padding: 4px 10px;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 10px; color: var(--text-muted); margin-bottom: 4px;">To</label>
                            <input type="date" name="to_date" value="<?= $to_date ?>" class="input-field" style="width: auto; padding: 4px 10px;">
                        </div>
                    </div>

                    <button type="submit" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; background: rgba(99, 102, 241, 0.15); color: #818cf8 !important; border: 1px solid rgba(99, 102, 241, 0.3); padding: 8px 16px; border-radius: 10px; font-weight: 600; font-size: 13px; cursor: pointer; transition: all 0.2s ease;">
                        <i class="fas fa-filter" style="font-size: 11px;"></i> Apply
                    </button>
                    <a href="billing.php" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; background: rgba(255, 255, 255, 0.05); color: var(--text-muted) !important; border: 1px solid var(--glass-border); padding: 8px 14px; border-radius: 10px; font-weight: 600; font-size: 13px; text-decoration: none; transition: all 0.2s ease;">
                        Reset
                    </a>
                </form>
            </div>

            <script>
                document.querySelector('select[name="date_filter"]').addEventListener('change', function() {
                    document.getElementById('custom-range').style.display = (this.value === 'custom') ? 'flex' : 'none';
                });
            </script>

            <!-- Bulk Action Bar -->
            <div id="bulkActionBar" style="display: none; align-items: center; justify-content: space-between; padding: 14px 20px; background: rgba(99, 102, 241, 0.12); border: 1px solid rgba(99, 102, 241, 0.25); border-radius: 12px; margin-bottom: 15px;">
                <div style="font-size: 14px; font-weight: 600; color: var(--text-main);">
                    <span id="selectedCount" style="color: #818cf8; font-weight: 700;">0</span> invoices selected
                </div>
                <div style="display: flex; gap: 10px;">
                    <button onclick="performBulkAction('mark_as_paid')" class="login-btn" style="width: auto; padding: 0 15px; height: 36px; background: #10b981;">
                        <i class="fas fa-check-circle"></i> Mark as Paid
                    </button>
                    <button onclick="performBulkAction('delete')" class="login-btn" style="width: auto; padding: 0 15px; height: 36px; background: rgba(15, 23, 42, 0.05); border: 1px solid var(--glass-border); color: var(--text-main);">
                        <i class="fas fa-trash-alt"></i> Delete
                    </button>
                    <button onclick="performBulkAction('force_delete')" class="login-btn" style="width: auto; padding: 0 15px; height: 36px; background: #ef4444;">
                        <i class="fas fa-exclamation-triangle"></i> Force Delete
                    </button>
                </div>
            </div>

            <table class="billing-table">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" id="selectAllInvoices" onclick="toggleSelectAll(this)" style="cursor: pointer; transform: scale(1.15);">
                        </th>
                        <th>Date</th>
                        <th>Reseller</th>
                        <th>Vouchers</th>
                        <th>Profile</th>
                        <th>Bill Amount</th>
                        <th>Paid</th>
                        <th>Due</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $inv):
                        $due = $inv['total_amount'] - $inv['paid_amount'];
                        // Get item summary for this invoice
                        $items = $db->fetchAll("SELECT voucher_count, profile_name FROM purchase_history WHERE invoice_id = ?", [$inv['id']]);
                        $item_summary = [];
                        $total_vouchers = 0;
                        foreach ($items as $item) {
                            $item_summary[] = "{$item['voucher_count']} x {$item['profile_name']}";
                            $total_vouchers += $item['voucher_count'];
                        }
                        $profiles_str = implode("\n", $item_summary);
                        ?>
                        <tr>
                            <td style="text-align: center;">
                                <input type="checkbox" class="invoice-checkbox" value="<?= $inv['id'] ?>" onclick="updateBulkBarVisibility()" style="cursor: pointer; transform: scale(1.15);">
                            </td>
                            <td><small>
                                    <?= date("d M Y", strtotime($inv['created_at'])) ?>
                                </small></td>
                            <td style="font-weight: 600;">
                                <div style="font-size: 14px;"><?= htmlspecialchars($inv['fullname'] ?: $inv['reseller_name']) ?></div>
                                <div style="font-size: 10px; color: var(--text-muted);">
                                    <?= htmlspecialchars($inv['reseller_name']) ?> | 
                                    <a href="<?= function_exists('base_url') ? base_url('company/resellers/view_invoice?id=' . $inv['id']) : 'view_invoice.php?id=' . $inv['id'] ?>" target="_blank" title="<?= htmlspecialchars($profiles_str) ?>" style="color: inherit; text-decoration: none;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">
                                        <?= htmlspecialchars($inv['invoice_no']) ?>
                                    </a>
                                </div>
                            </td>
                            <td>
                                <?= $total_vouchers ?>
                            </td>
                            <td><small title="<?= htmlspecialchars($profiles_str) ?>">
                                    <?= strlen($profiles_str) > 30 ? substr(htmlspecialchars($profiles_str), 0, 30) . '...' : htmlspecialchars($profiles_str) ?>
                                </small></td>
                            <td style="font-weight: 600;">৳
                                <?= number_format($inv['total_amount'], 2) ?>
                            </td>
                            <td style="color: #34d399;">৳
                                <?= number_format($inv['paid_amount'], 2) ?>
                            </td>
                            <td style="color: #f87171; font-weight: 700;">৳
                                <?= number_format($due, 2) ?>
                            </td>
                            <td>
                                <?php if ($inv['status'] === 'paid'): ?>
                                    <span class="badge badge-paid"><i class="fas fa-check-circle"></i> Paid</span>
                                <?php elseif ($inv['status'] === 'partial'): ?>
                                    <span class="badge badge-partial"><i class="fas fa-clock"></i> Partial</span>
                                <?php else: ?>
                                    <span class="badge badge-unpaid"><i class="fas fa-exclamation-circle"></i> Unpaid</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <?php if ($due > 0): ?>
                                        <button
                                            onclick="openPaymentModal(<?= $inv['id'] ?>, '<?= htmlspecialchars($inv['reseller_name']) ?>', <?= $due ?>)"
                                            class="action-btn action-btn-pay">
                                            Pay
                                        </button>
                                    <?php endif; ?>
                                    <a href="<?= function_exists('base_url') ? base_url('company/resellers/view_invoice?id=' . $inv['id']) : 'view_invoice.php?id=' . $inv['id'] ?>" target="_blank" class="action-btn action-btn-view" title="View Invoice">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button onclick="openEditModal(<?= $inv['id'] ?>)" class="action-btn action-btn-edit" title="Edit Invoice">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="copyShareLink('<?= $inv['share_token'] ?>')" class="action-btn action-btn-share" title="Copy Share Link">
                                        <i class="fas fa-share-alt"></i>
                                    </button>
                                    <button onclick="deleteInvoice(<?= $inv['id'] ?>)" class="action-btn action-btn-delete" title="Delete Invoice">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    <button onclick="deleteInvoice(<?= $inv['id'] ?>, true)" class="action-btn" style="background: rgba(239, 68, 68, 0.2); border-color: rgba(239, 68, 68, 0.4); color: #f87171;" title="Force Delete Invoice">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($total_pages > 1): ?>
                <div class="pagination-container">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>" class="pagination-link">&laquo; Prev</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?= $i ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>" class="pagination-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>" class="pagination-link">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <!-- Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header-custom">
                <h3 id="modalTitle" style="color: #818cf8;">
                    <i class="fas fa-hand-holding-usd" style="color: #6366f1;"></i> Record Reseller Payment
                </h3>
                <button type="button" class="modal-close-btn" onclick="closeModal()" title="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="billing.php" method="POST">
                <input type="hidden" name="add_payment" value="1">
                <input type="hidden" name="purchase_id" id="modal_purchase_id">

                <div class="custom-form-group">
                    <label>Payment Amount (BDT)</label>
                    <input type="number" step="0.01" name="amount" id="modal_amount" class="custom-form-control" required placeholder="0.00">
                    <small id="modal_due_hint" style="color: #94a3b8; font-size: 11px; margin-top: 3px; font-weight: 500;"></small>
                </div>

                <div class="custom-form-group">
                    <label>Payment Method</label>
                    <select name="method" class="custom-form-control">
                        <option value="Cash">Cash</option>
                        <option value="bKash">bKash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                    </select>
                </div>

                <div class="custom-form-group">
                    <label>Notes (Optional)</label>
                    <textarea name="notes" class="custom-form-control" placeholder="Add payment reference or remark..."></textarea>
                </div>

                <div class="custom-modal-footer">
                    <button type="button" onclick="closeModal()" style="background: rgba(255, 255, 255, 0.05); color: #94a3b8; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; font-weight: 600; height: 42px; padding: 0 20px; cursor: pointer; font-size: 14px; transition: all 0.2s; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; border: none; border-radius: 10px; font-weight: 700; height: 42px; padding: 0 24px; cursor: pointer; font-size: 14px; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.25); display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;">
                        <i class="fas fa-check-circle"></i> Save Payment
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Invoice Modal -->
    <div id="editInvoiceModal" class="modal">
        <div class="modal-content" style="max-width: 900px; width: 90%; max-height: 90vh; overflow-y: auto;">
            <h3 style="margin-bottom: 20px; color: var(--primary);">Edit Invoice <span id="edit_invoice_no"></span></h3>
            <form id="editInvoiceForm">
                <input type="hidden" name="id" id="edit_invoice_id">
                
                <div style="margin-bottom: 10px;">
                    <label style="font-weight: 700; color: var(--text-muted); font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">Billing Items</label>
                </div>

                <div style="display: grid; grid-template-columns: 2.2fr 1fr 1fr 1fr 40px; gap: 12px; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.06);">
                    <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Voucher Profile</span>
                    <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Qty</span>
                    <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Unit Rate</span>
                    <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Subtotal</span>
                    <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); text-align: center; letter-spacing: 0.5px;">Del</span>
                </div>

                <div id="edit_items_container">
                    <!-- Items will be loaded here dynamically -->
                </div>

                <button type="button" class="login-btn" onclick="addEditBillRow()" style="background: rgba(99, 102, 241, 0.15); border: 1px solid rgba(99, 102, 241, 0.25); width: auto; font-size: 13px; margin-bottom: 20px; padding: 5px 15px;">
                    <i class="fas fa-plus"></i> Add Profile Plan
                </button>

                <div style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0 15px; padding: 12px; background: rgba(99, 102, 241, 0.05); border-radius: 8px;">
                    <span style="font-weight: 700; font-size: 13px; color: var(--text-muted);">Grand Total Bill:</span>
                    <span id="edit-bill-grand-total" style="font-size: 18px; font-weight: 800; color: var(--primary);">0.00 BDT</span>
                </div>

                <div style="display: flex; gap: 12px; margin-top: 24px;">
                    <button type="submit" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #ffffff; border: none; border-radius: 10px; font-weight: 700; height: 42px; padding: 0 24px; cursor: pointer; font-size: 14px; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3); display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <button type="button" onclick="closeEditModal()" style="background: rgba(255, 255, 255, 0.05); color: #94a3b8; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; font-weight: 600; height: 42px; padding: 0 20px; cursor: pointer; font-size: 14px; transition: all 0.2s; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openPaymentModal(id, name, due) {
            document.getElementById('modal_purchase_id').value = id;
            document.getElementById('modal_amount').value = due;
            document.getElementById('modal_due_hint').innerText = "Current Due: ৳" + due.toFixed(2);
            document.getElementById('modalTitle').innerText = "Record Payment for " + name;
            document.getElementById('paymentModal').style.display = 'flex';
        }
        function closeModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }
        function deleteInvoice(id, force = false) {
            const confirmMsg = force 
                ? "WARNING: Force deleting will delete the billing record and all remaining UNUSED vouchers in this invoice, even if some have already been sold. Are you sure you want to proceed?"
                : "Are you sure you want to delete this invoice? This will delete the invoice and all unused vouchers associated with it.";
            
            if (confirm(confirmMsg)) {
                const formData = new FormData();
                formData.append('id', id);
                if (force) {
                    formData.append('force', '1');
                }

                fetch('<?= function_exists("base_url") ? base_url("company/api/delete_reseller_invoice.php") : "../api/delete_reseller_invoice.php" ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert("An error occurred. Please try again.");
                });
            }
        }

        function toggleSelectAll(selectAllCheckbox) {
            const checkboxes = document.querySelectorAll('.invoice-checkbox');
            checkboxes.forEach(cb => cb.checked = selectAllCheckbox.checked);
            updateBulkBarVisibility();
        }

        function updateBulkBarVisibility() {
            const checkboxes = document.querySelectorAll('.invoice-checkbox');
            const selected = Array.from(checkboxes).filter(cb => cb.checked);
            const bulkBar = document.getElementById('bulkActionBar');
            const selectedCountSpan = document.getElementById('selectedCount');
            
            if (selected.length > 0) {
                bulkBar.style.display = 'flex';
                selectedCountSpan.innerText = selected.length;
            } else {
                bulkBar.style.display = 'none';
                document.getElementById('selectAllInvoices').checked = false;
            }
        }

        function performBulkAction(action) {
            const checkboxes = document.querySelectorAll('.invoice-checkbox');
            const selectedIds = Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
            
            if (selectedIds.length === 0) return;

            let actionConfirmMsg = "Are you sure you want to perform this action on " + selectedIds.length + " selected invoices?";
            if (action === 'force_delete') {
                actionConfirmMsg = "WARNING: Force deleting will delete the billing records and all remaining UNUSED vouchers in these " + selectedIds.length + " invoices, even if some vouchers have already been sold. Are you sure you want to proceed?";
            } else if (action === 'delete') {
                actionConfirmMsg = "Are you sure you want to delete these " + selectedIds.length + " selected invoices? This will delete the invoices and all unused vouchers associated with them.";
            }

            if (!confirm(actionConfirmMsg)) return;

            const formData = new FormData();
            selectedIds.forEach(id => formData.append('ids[]', id));
            formData.append('action', action);

            fetch('<?= function_exists("base_url") ? base_url("company/api/bulk_invoice_actions.php") : "../api/bulk_invoice_actions.php" ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert("An error occurred during bulk processing.");
            });
        }
        function closeEditModal() {
            document.getElementById('editInvoiceModal').style.display = 'none';
        }

        function openEditModal(id) {
            fetch('<?= function_exists("base_url") ? base_url("company/api/get_invoice_details.php") : "../api/get_invoice_details.php" ?>?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('edit_invoice_no').innerText = '#' + data.invoice.invoice_no;
                        document.getElementById('edit_invoice_id').value = id;
                        
                        const container = document.getElementById('edit_items_container');
                        container.innerHTML = '';
                        
                        data.items.forEach(item => {
                            addEditBillRow(item.profile_name, item.voucher_count, item.total_price / item.voucher_count, item.used_count || 0);
                        });
                        
                        calculateEditBillGrandTotal();
                        document.getElementById('editInvoiceModal').style.display = 'flex';
                    } else {
                        alert("Error: " + data.message);
                    }
                });
        }

        function addEditBillRow(profileName = '', qty = 1, rate = 0, usedCount = 0) {
            const container = document.getElementById('edit_items_container');
            const row = document.createElement('div');
            row.className = 'edit-profile-row';
            row.style.background = 'rgba(15, 23, 42, 0.4)';
            row.style.border = '1px solid var(--glass-border)';
            row.style.padding = '15px';
            row.style.borderRadius = '10px';
            row.style.marginBottom = '15px';
            
            let optionsHtml = '<option value="">-- Select Voucher Profile --</option>';
            <?php foreach ($voucher_profiles as $p): ?>
                optionsHtml += `<option value="<?= htmlspecialchars($p['name']) ?>" data-reseller-price="<?= htmlspecialchars($p['reseller_price'] ?? 0) ?>" ${profileName === '<?= htmlspecialchars($p['name']) ?>' ? 'selected' : ''}><?= htmlspecialchars($p['name']) ?> (৳<?= number_format($p['reseller_price'], 2) ?>)</option>`;
            <?php endforeach; ?>

            const subtotal = (qty * rate).toFixed(2);

            row.innerHTML = `
                <!-- Line 1: Profile Selection with Inline Remove Button -->
                <div style="margin-bottom: 12px;">
                    <label style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 6px;">Voucher Profile</label>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <select name="profiles[]" class="input-field edit-profile-select" onchange="updateEditBillRate(this); calculateEditBillGrandTotal();" style="background: rgba(15, 23, 42, 0.8); color: white; padding: 10px 12px; font-size: 13px; width: 100%; flex: 1;" required>
                            ${optionsHtml}
                        </select>
                        <button type="button" onclick="removeEditBillRow(this)" class="remove-row-btn" style="width: 42px; height: 42px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 8px; cursor: pointer;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    ${usedCount > 0 ? `<div style="font-size: 11px; color: #10b981; margin-top: 4px; font-weight: 600;"><i class="fas fa-check-double"></i> Used: ${usedCount}</div>` : `<div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">Used: 0</div>`}
                </div>

                <!-- Line 2: Qty, Rate, Subtotal in 3 Wide Columns -->
                <div style="display: grid; grid-template-columns: 1fr 1fr 1.2fr; gap: 12px; align-items: center;">
                    <div>
                        <label style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 4px;">Qty</label>
                        <input type="number" name="qtys[]" class="input-field edit-qty-input" value="${qty}" min="1" oninput="calculateEditBillGrandTotal();" placeholder="Quantity" style="padding: 10px 12px; font-size: 13px; width: 100%;" required>
                    </div>
                    <div>
                        <label style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 4px;">Unit Rate (BDT)</label>
                        <input type="number" step="0.01" name="rates[]" class="input-field edit-rate-input" value="${rate.toFixed(2)}" min="0" oninput="calculateEditBillGrandTotal();" placeholder="Unit Rate" style="padding: 10px 12px; font-size: 13px; width: 100%;" required>
                    </div>
                    <div>
                        <label style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 4px;">Subtotal</label>
                        <input type="text" class="input-field edit-row-total" value="${subtotal} BDT" style="background:var(--bg-dark) !important; color:var(--primary) !important; font-weight:700; padding: 10px 12px; font-size: 13px; width: 100%;" readonly>
                    </div>
                </div>
            `;
            container.appendChild(row);
            calculateEditBillGrandTotal();
        }

        function removeEditBillRow(button) {
            const container = document.getElementById('edit_items_container');
            const rows = container.querySelectorAll('.edit-profile-row');
            if (rows.length > 1) {
                button.closest('.edit-profile-row').remove();
                calculateEditBillGrandTotal();
            } else {
                alert("At least one profile must be selected.");
            }
        }

        function updateEditBillRate(select) {
            const option = select.options[select.selectedIndex];
            const price = option.getAttribute('data-reseller-price') || 0;
            const row = select.closest('.edit-profile-row');
            const rateInput = row.querySelector('.edit-rate-input');
            if (rateInput) {
                rateInput.value = parseFloat(price).toFixed(2);
            }
        }

        function calculateEditBillGrandTotal() {
            const rows = document.querySelectorAll('.edit-profile-row');
            let grandTotal = 0;
            rows.forEach(row => {
                const qtyInput = row.querySelector('.edit-qty-input');
                const rateInput = row.querySelector('.edit-rate-input');
                const rowTotalInput = row.querySelector('.edit-row-total');
                if (qtyInput && rateInput) {
                    const qty = parseInt(qtyInput.value) || 0;
                    const rate = parseFloat(rateInput.value) || 0;
                    const rowTotal = qty * rate;
                    grandTotal += rowTotal;
                    if (rowTotalInput) {
                        rowTotalInput.value = rowTotal.toFixed(2) + ' BDT';
                    }
                }
            });
            document.getElementById('edit-bill-grand-total').innerText = grandTotal.toFixed(2) + ' BDT';
        }

        document.getElementById('editInvoiceForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('<?= function_exists("base_url") ? base_url("company/api/update_reseller_invoice.php") : "../api/update_reseller_invoice.php" ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert("An error occurred. Please try again.");
            });
        });

        function copyShareLink(token) {
            const currentPath = window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/'));
            const url = window.location.origin + currentPath + '/view_invoice.php?token=' + token;
            navigator.clipboard.writeText(url).then(() => {
                alert('Share link copied to clipboard!');
            });
        }

        function openInvoiceIframe(url) {
            document.getElementById('invoiceIframe').src = url;
            document.getElementById('invoiceModal').style.display = 'flex';
        }
        function closeInvoiceModal(e) {
            if (e.target.id === 'invoiceModal') {
                document.getElementById('invoiceModal').style.display = 'none';
                document.getElementById('invoiceIframe').src = '';
            }
        }

        window.onclick = function (event) {
            if (event.target == document.getElementById('paymentModal')) closeModal();
            if (event.target == document.getElementById('editInvoiceModal')) closeEditModal();
            if (event.target == document.getElementById('addBillModal')) closeAddBillModal();
            if (event.target == document.getElementById('invoiceModal')) {
                document.getElementById('invoiceModal').style.display = 'none';
                document.getElementById('invoiceIframe').src = '';
            }
        }

        function openAddBillModal() {
            document.getElementById('addBillModal').style.display = 'flex';
        }
        function closeAddBillModal() {
            document.getElementById('addBillModal').style.display = 'none';
            const dueDiv = document.getElementById('reseller-due-info');
            if (dueDiv) dueDiv.style.display = 'none';
            const select = document.querySelector('select[name="reseller"]');
            if (select) select.selectedIndex = 0;
        }
        function updateResellerDue(select) {
            const option = select.options[select.selectedIndex];
            const dueDiv = document.getElementById('reseller-due-info');
            const dueSpan = document.getElementById('reseller-due-amount');
            if (option && option.value) {
                const due = parseFloat(option.getAttribute('data-due') || 0);
                dueSpan.textContent = due.toFixed(2);
                dueDiv.style.display = 'flex';
            } else {
                dueDiv.style.display = 'none';
            }
        }
        function updateBillRate(select) {
            const option = select.options[select.selectedIndex];
            const price = option.getAttribute('data-reseller-price') || 0;
            const row = select.closest('.bill-profile-row');
            const rateInput = row.querySelector('.bill-rate-input');
            if (rateInput) {
                rateInput.value = parseFloat(price).toFixed(2);
            }
        }
        function calculateBillGrandTotal() {
            const rows = document.querySelectorAll('.bill-profile-row');
            let grandTotal = 0;
            rows.forEach(row => {
                const qtyInput = row.querySelector('.bill-qty-input');
                const rateInput = row.querySelector('.bill-rate-input');
                const rowTotalInput = row.querySelector('.bill-row-total');
                if (qtyInput && rateInput) {
                    const qty = parseInt(qtyInput.value) || 0;
                    const rate = parseFloat(rateInput.value) || 0;
                    const rowTotal = qty * rate;
                    grandTotal += rowTotal;
                    if (rowTotalInput) {
                        rowTotalInput.value = rowTotal.toFixed(2) + ' BDT';
                    }
                }
            });
            document.getElementById('bill-grand-total').innerText = grandTotal.toFixed(2) + ' BDT';
        }
        function addBillRow() {
            const container = document.getElementById('bill-profile-rows-container');
            const firstRow = container.querySelector('.bill-profile-row');
            const newRow = firstRow.cloneNode(true);
            
            // Reset inputs
            newRow.querySelector('select').selectedIndex = 0;
            newRow.querySelector('.bill-qty-input').value = 1;
            newRow.querySelector('.bill-rate-input').value = '0.00';
            newRow.querySelector('.bill-row-total').value = '0.00 BDT';
            
            container.appendChild(newRow);
            calculateBillGrandTotal();
        }
        function removeBillRow(button) {
            const container = document.getElementById('bill-profile-rows-container');
            const rows = container.querySelectorAll('.bill-profile-row');
            if (rows.length > 1) {
                button.closest('.bill-profile-row').remove();
                calculateBillGrandTotal();
            } else {
                alert("At least one profile must be selected.");
            }
        }
    </script>

    <!-- Add Bill Modal -->
    <div id="addBillModal" class="modal">
        <div class="modal-content" style="max-width: 980px; width: 95%; max-height: 90vh; overflow-y: auto; padding: 25px;">
            <h3 style="margin-bottom: 20px; color: var(--primary);">Add Bill & Generate Vouchers</h3>
            <form action="billing.php" method="POST">
                <input type="hidden" name="add_bill" value="1">

                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Target Reseller</label>
                    <select name="reseller" class="input-field" onchange="updateResellerDue(this)" required>
                        <option value="">-- Select Reseller --</option>
                        <?php foreach ($all_resellers as $r): ?>
                            <option value="<?= htmlspecialchars($r['reseller_name']) ?>" data-due="<?= (float)($r['due_amount'] ?? 0) ?>">
                                <?= htmlspecialchars($r['reseller_name']) ?><?= $r['fullname'] ? ' (' . htmlspecialchars($r['fullname']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="reseller-due-info" style="margin-top: 8px; padding: 8px 12px; background: rgba(244, 63, 94, 0.1); border: 1px solid rgba(244, 63, 94, 0.2); border-radius: 6px; font-size: 13px; font-weight: 600; color: #f43f5e; display: none; align-items: center; gap: 6px;">
                        <i class="fas fa-exclamation-circle"></i> Previous Due: <span id="reseller-due-amount">0.00</span> BDT
                    </div>
                </div>

                <div style="margin-top: 15px; margin-bottom: 10px;">
                    <label style="font-weight: 700; color: var(--text-muted); font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">Billing Items</label>
                </div>

                <div id="bill-profile-rows-container">
                    <div class="bill-profile-row" style="background: var(--bg-dark); border: 1px solid var(--glass-border); padding: 15px; border-radius: 10px; margin-bottom: 15px;">
                        <!-- Line 1: Profile Selection with Inline Remove Button -->
                        <div style="margin-bottom: 12px;">
                            <label style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 6px;">Voucher Profile</label>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <select name="profiles[]" class="input-field bill-profile-select" onchange="updateBillRate(this); calculateBillGrandTotal();" style="padding: 10px 12px; font-size: 13px; width: 100%; flex: 1;" required>
                                    <option value="">-- Select Voucher Profile --</option>
                                    <?php foreach ($voucher_profiles as $p): ?>
                                        <option value="<?= htmlspecialchars($p['name']) ?>" data-reseller-price="<?= htmlspecialchars($p['reseller_price'] ?? 0) ?>">
                                            <?= htmlspecialchars($p['name']) ?> (৳<?= number_format($p['reseller_price'], 2) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" onclick="removeBillRow(this)" class="remove-row-btn" style="width: 42px; height: 42px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 8px; cursor: pointer;">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Line 2: Qty, Rate, Subtotal in 3 Wide Columns -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1.2fr; gap: 12px; align-items: center;">
                            <div>
                                <label style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 4px;">Qty</label>
                                <input type="number" name="qtys[]" class="input-field bill-qty-input" value="1" min="1" oninput="calculateBillGrandTotal();" placeholder="Quantity" style="padding: 10px 12px; font-size: 13px; width: 100%;" required>
                            </div>
                            <div>
                                <label style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 4px;">Unit Rate (BDT)</label>
                                <input type="number" step="0.01" name="rates[]" class="input-field bill-rate-input" value="0.00" min="0" oninput="calculateBillGrandTotal();" placeholder="Unit Rate" style="padding: 10px 12px; font-size: 13px; width: 100%;" required>
                            </div>
                            <div>
                                <label style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 4px;">Subtotal</label>
                                <input type="text" class="input-field bill-row-total" value="0.00 BDT" style="background:var(--bg-dark) !important; color:var(--primary) !important; font-weight:700; padding: 10px 12px; font-size: 13px; width: 100%;" readonly>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="button" class="login-btn" onclick="addBillRow()" style="background: rgba(99, 102, 241, 0.15); border: 1px solid rgba(99, 102, 241, 0.25); color: var(--text-main); width: auto; font-size: 13px; margin-bottom: 20px; padding: 5px 15px;">
                    <i class="fas fa-plus"></i> Add Profile Plan
                </button>



                <div style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0 15px; padding: 12px; background: rgba(99, 102, 241, 0.05); border-radius: 8px;">
                    <span style="font-weight: 700; font-size: 13px; color: var(--text-muted);">Grand Total Bill:</span>
                    <span id="bill-grand-total" style="font-size: 18px; font-weight: 800; color: var(--primary);">0.00 BDT</span>
                </div>

                <div style="display: flex; gap: 12px; margin-top: 24px;">
                    <button type="submit" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #ffffff; border: none; border-radius: 10px; font-weight: 700; height: 44px; padding: 0 24px; cursor: pointer; font-size: 14px; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.35); display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;">
                        <i class="fas fa-file-invoice-dollar"></i> Add Bill & Generate
                    </button>
                    <button type="button" onclick="closeAddBillModal()" style="background: rgba(255, 255, 255, 0.05); color: #94a3b8; border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 10px; font-weight: 600; height: 44px; padding: 0 20px; cursor: pointer; font-size: 14px; transition: all 0.2s; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="invoiceModal" class="modal" onclick="closeInvoiceModal(event)">
        <div class="modal-content" style="max-width: 900px; width: 90%; height: 85vh; padding: 10px; position: relative;">
            <button onclick="document.getElementById('invoiceModal').style.display='none'" style="position: absolute; right: 10px; top: 10px; background: none; border: none; color: var(--text-main); font-size: 20px; cursor: pointer; z-index: 10;"><i class="fas fa-times"></i></button>
            <iframe id="invoiceIframe" src="" style="width: 100%; height: 100%; border: none; border-radius: 8px; background: #fff;"></iframe>
        </div>
    </div>
</body>

</html>