<?php
// admin/earnings.php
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

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    CSRF::verifyPost();
    
    if ($_POST['action'] === 'manual_update') {
        $tx_id = $_POST['tx_id'];
        $new_status = $_POST['status'];
        $gateway_txid = $_POST['gateway_txid'] ?? '';
        $db->exec("UPDATE automated_payments SET status = ?, gateway_transaction_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?", [
            $new_status, $gateway_txid, $tx_id
        ]);
        header("Location: " . (function_exists('base_url') ? base_url("admin/earnings?success=Transaction updated manually.") : "earnings.php?success=Transaction updated manually."));
        exit;
    }

    if ($_POST['action'] === 'delete_transaction') {
        $tx_id = $_POST['tx_id'];
        $db->exec("DELETE FROM automated_payments WHERE id = ?", [$tx_id]);
        header("Location: " . (function_exists('base_url') ? base_url("admin/earnings?success=Transaction deleted successfully.") : "earnings.php?success=Transaction deleted successfully."));
        exit;
    }

    if ($_POST['action'] === 'bulk_delete') {
        $tx_ids = json_decode($_POST['tx_ids'], true);
        if (is_array($tx_ids) && count($tx_ids) > 0) {
            $placeholders = implode(',', array_fill(0, count($tx_ids), '?'));
            $db->exec("DELETE FROM automated_payments WHERE id IN ($placeholders)", $tx_ids);
            header("Location: " . (function_exists('base_url') ? base_url("admin/earnings?success=" . count($tx_ids) . " transaction(s) deleted successfully.") : "earnings.php?success=" . count($tx_ids) . " transaction(s) deleted successfully."));
        } else {
            header("Location: " . (function_exists('base_url') ? base_url("admin/earnings?error=No transactions selected.") : "earnings.php?error=No transactions selected."));
        }
        exit;
    }
}

$view = $_GET['view'] ?? 'overview';
$company_id = $_GET['company_id'] ?? null;
$status_filter = $_GET['status'] ?? 'completed';

// Stats for Header
$total_vouchers_row = $db->fetchOne("SELECT SUM(amount) as total FROM automated_payments WHERE payment_type = 'voucher_purchase' AND status = 'completed'");
$total_vouchers = (float)($total_vouchers_row ? ($total_vouchers_row['total'] ?? 0) : 0);

$total_subs_row = $db->fetchOne("SELECT SUM(amount) as total FROM automated_payments WHERE payment_type = 'subscription' AND status = 'completed'");
$total_subs = (float)($total_subs_row ? ($total_subs_row['total'] ?? 0) : 0);

$total_sms_row = $db->fetchOne("SELECT SUM(amount) as total FROM automated_payments WHERE payment_type = 'sms_recharge' AND status = 'completed'");
$total_sms = (float)($total_sms_row ? ($total_sms_row['total'] ?? 0) : 0);

$total_admin_revenue = $total_subs + $total_sms;

// Fetch Company wise summary
$company_summary = $db->fetchAll("
    SELECT 
        c.id, 
        c.company_name,
        SUM(CASE WHEN ap.payment_type = 'voucher_purchase' AND ap.status = 'completed' THEN ap.amount ELSE 0 END) as voucher_gross,
        SUM(CASE WHEN ap.payment_type = 'subscription' AND ap.status = 'completed' THEN ap.amount ELSE 0 END) as sub_total,
        SUM(CASE WHEN ap.payment_type = 'sms_recharge' AND ap.status = 'completed' THEN ap.amount ELSE 0 END) as sms_total,
        COUNT(CASE WHEN ap.status = 'completed' THEN 1 END) as total_txs
    FROM companies c
    LEFT JOIN automated_payments ap ON c.id = ap.company_id
    GROUP BY c.id
    ORDER BY total_txs DESC
");

// Details for a specific company or all
$tx_query = "SELECT ap.*, c.company_name FROM automated_payments ap JOIN companies c ON ap.company_id = c.id WHERE ap.payment_type != 'voucher_purchase'";
$params = [];
if ($company_id) {
    $tx_query .= " AND ap.company_id = ?";
    $params[] = $company_id;
}
if ($status_filter !== 'all') {
    $tx_query .= " AND ap.status = ?";
    $params[] = $status_filter;
}
$tx_query .= " ORDER BY ap.id DESC LIMIT 100";
$transactions = $db->fetchAll($tx_query, $params);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform Earnings | NUR LAB ISP</title>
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

        /* ── Page Header ── */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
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

        /* ── Alerts ── */
        .alert-success {
            padding: 12px 18px;
            background: rgba(16,185,129,0.1);
            color: #34d399;
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid rgba(16,185,129,0.25);
            display: flex; align-items: center; gap: 10px;
            font-size: 14px; font-weight: 500;
        }

        /* ── Glass Cards ── */
        .glass-card {
            background: rgba(15,23,42,0.5);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.2);
            margin-bottom: 24px;
        }
        .table-scroll {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            max-width: 100%;
        }

        /* ── Stats Grid ── */
        .dash-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-top: 10px;
            margin-bottom: 25px;
        }
        .stat-card-premium {
            background: linear-gradient(135deg, rgba(255,255,255,0.03), rgba(255,255,255,0.01)) padding-box,
                        linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.02)) border-box;
            border: 1px solid transparent;
            padding: 20px;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            transition: all 0.35s cubic-bezier(0.4,0,0.2,1);
            box-shadow: 0 10px 30px -10px rgba(0,0,0,0.5);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
        }
        .stat-card-premium::before {
            content: '';
            position: absolute;
            top: -30px; right: -30px;
            width: 120px; height: 120px;
            background: radial-gradient(circle, var(--accent-color, #6366f1) 0%, transparent 70%);
            opacity: 0.12;
            filter: blur(10px);
            pointer-events: none;
        }
        .stat-val { font-size: 22px; font-weight: 800; margin: 5px 0; font-family: 'Outfit', sans-serif; }

        /* ── Premium Tables ── */
        table {
            border-collapse: separate;
            border-spacing: 0 7px;
            width: 100%;
            min-width: 700px;
        }
        thead th {
            background: transparent !important;
            border-bottom: 1px solid rgba(255,255,255,0.06) !important;
            padding: 10px 16px !important;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        tbody tr {
            background: rgba(255,255,255,0.02);
            transition: all 0.2s ease;
        }
        tbody tr:hover { background: rgba(99,102,241,0.06); }
        td {
            padding: 13px 16px !important;
            border: none !important;
            font-size: 13px;
            color: #cbd5e1;
            vertical-align: middle;
        }
        td:first-child { border-top-left-radius: 10px; border-bottom-left-radius: 10px; }
        td:last-child { border-top-right-radius: 10px; border-bottom-right-radius: 10px; }

        .search-input {
            background: rgba(255,255,255,0.04) !important;
            border: 1px solid rgba(255,255,255,0.08) !important;
            border-radius: 9px !important;
            color: #fff !important;
            padding: 8px 12px 8px 34px !important;
            font-size: 13px !important;
            height: 38px;
            outline: none !important;
            width: 240px;
        }
        .search-input:focus { border-color: rgba(99,102,241,0.5) !important; }

        /* ── Badges ── */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: none;
        }
        .status-online { background: rgba(16, 185, 129, 0.12); color: #10b981; }
        .status-pending { background: rgba(245, 158, 11, 0.12); color: #f59e0b; }
        .status-offline { background: rgba(239, 68, 68, 0.12); color: #fca5a5; }

        .btn-icon {
            width: 32px; height: 32px;
            border-radius: 8px;
            display: inline-flex; align-items: center; justify-content: center;
            border: none; cursor: pointer;
            transition: all 0.2s; text-decoration: none;
            font-size: 13px;
        }
        .btn-edit { background: rgba(255,255,255,0.04) !important; color: #94a3b8 !important; border: 1px solid rgba(255,255,255,0.08) !important; }
        .btn-edit:hover { background: rgba(255,255,255,0.1) !important; color: #fff !important; }
        .btn-delete { background: rgba(239,68,68,0.1) !important; color: #fca5a5 !important; border: 1px solid rgba(239,68,68,0.2) !important; }
        .btn-delete:hover { background: #ef4444 !important; color: #fff !important; }

        /* ── Modal Form ── */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background: rgba(5,12,30,0.85);
            backdrop-filter: blur(10px);
            align-items: center;
            justify-content: center;
            padding: 14px;
        }
        .modal-content {
            background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95));
            border: 1px solid rgba(99,102,241,0.2);
            max-width: 440px;
            width: 100%;
            padding: 26px;
            border-radius: 20px;
            position: relative;
            box-shadow: 0 25px 60px rgba(0,0,0,0.6);
            box-sizing: border-box;
        }
        .close-btn {
            position: absolute; top: 16px; right: 16px;
            background: rgba(255,255,255,0.05) !important;
            border: 1px solid rgba(255,255,255,0.08) !important;
            color: #94a3b8 !important;
            cursor: pointer;
            width: 34px; height: 34px;
            border-radius: 9px;
            font-size: 18px;
            display: flex; align-items: center; justify-content: center;
            padding: 0;
        }
        .close-btn:hover { background: rgba(239,68,68,0.15) !important; color: #fca5a5 !important; }

        .form-group { display: flex; flex-direction: column; gap: 5px; margin-bottom: 16px; }
        .form-label { font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .form-input {
            background: rgba(255,255,255,0.04) !important;
            border: 1px solid rgba(255,255,255,0.08) !important;
            border-radius: 9px !important;
            color: #fff !important;
            padding: 8px 12px !important;
            font-size: 13px !important;
            height: 38px;
            outline: none !important;
            width: 100%;
        }
        select.form-input option { background: #0f172a; color: #fff; }

        .btn-submit {
            padding: 10px 20px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6) !important;
            border: none !important;
            border-radius: 10px !important;
            color: white !important;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
        }

        /* ── Responsive ── */
        @media (max-width: 1024px) {
            .dash-stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
        }
        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: stretch; }
            .page-title-glow { font-size: 22px !important; }
            .glass-card { padding: 14px !important; border-radius: 14px !important; }
            .dash-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 10px !important; }
            table { min-width: 550px; }
            td, th { padding: 10px 12px !important; font-size: 12px !important; }
        }
        @media (max-width: 480px) {
            .dash-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; }
            .stat-card-premium { padding: 10px !important; }
            .stat-val { font-size: 15px !important; }
            table { min-width: 450px; }
            td { padding: 8px 10px !important; font-size: 11px !important; }
            th { padding: 7px 10px !important; font-size: 10px !important; }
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
                <h2 class="page-title-glow"><i class="fas fa-wallet" style="color:#6366f1;-webkit-text-fill-color:#6366f1;margin-right:10px;"></i>Platform Earnings</h2>
                <p style="color:#64748b;font-size:14px;margin:4px 0 0 0;">Monitor and track direct package subscriptions and SMS credit payouts.</p>
            </div>
        </div>

        <!-- Success Banner -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($_GET['success']) ?></div>
        <?php endif; ?>

        <!-- Stats Section -->
        <section class="dash-stats-grid">
            <div class="stat-card-premium" style="--accent-color: #6366f1;">
                <p style="color:var(--text-muted); font-size:12px; margin:0;">Total Subscriptions</p>
                <p class="stat-val" style="color: #6366f1;">৳ <?= number_format($total_subs, 2) ?></p>
                <span style="font-size:11px; color:#64748b;"><i class="fas fa-file-invoice-dollar"></i> From active packages</span>
            </div>
            <div class="stat-card-premium" style="--accent-color: #10b981;">
                <p style="color:var(--text-muted); font-size:12px; margin:0;">SMS Recharge Revenue</p>
                <p class="stat-val" style="color: #10b981;">৳ <?= number_format($total_sms, 2) ?></p>
                <span style="font-size:11px; color:#64748b;"><i class="fas fa-sms"></i> From SMS credit sales</span>
            </div>
            <div class="stat-card-premium" style="--accent-color: #34d399;">
                <p style="color:var(--text-muted); font-size:12px; margin:0;">Net Platform Earnings</p>
                <p class="stat-val" style="color: #34d399;">৳ <?= number_format($total_admin_revenue, 2) ?></p>
                <span style="font-size:11px; color:#64748b;"><i class="fas fa-chart-line"></i> Total direct platform profit</span>
            </div>
            <div class="stat-card-premium" style="--accent-color: #8b5cf6;">
                <p style="color:var(--text-muted); font-size:12px; margin:0;">ISP External Sales</p>
                <p class="stat-val" style="color: #cbd5e1; opacity:0.75;">৳ <?= number_format($total_vouchers, 2) ?></p>
                <span style="font-size:11px; color:#64748b;"><i class="fas fa-exchange-alt"></i> External voucher payments</span>
            </div>
        </section>

        <!-- Company Wise Summary -->
        <?php if ($view === 'overview'): ?>
            <div class="glass-card">
                <div class="section-header">
                    <h3 class="section-title"><i class="fas fa-building" style="color:#6366f1;"></i>Revenue Summary by Company</h3>
                    <div style="position: relative;">
                        <input type="text" id="companySearch" class="search-input" placeholder="Search company..." onkeyup="filterCompaniesTable()">
                        <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #64748b; font-size: 13px;"></i>
                    </div>
                </div>
                <div class="table-scroll">
                    <table id="companiesTable">
                        <thead>
                            <tr>
                                <th>Company Name</th>
                                <th>Successful Txs</th>
                                <th>Sub. Revenue</th>
                                <th>SMS Revenue</th>
                                <th>Total Admin Gain</th>
                                <th>ISP External Sales</th>
                                <th style="text-align: right; width: 100px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($company_summary as $cs): ?>
                                <?php $gain = $cs['sub_total'] + $cs['sms_total']; ?>
                                <tr>
                                    <td><strong style="color:#fff;"><?= htmlspecialchars($cs['company_name']) ?></strong></td>
                                    <td><?= $cs['total_txs'] ?></td>
                                    <td style="color: #6366f1; font-weight:600;">৳ <?= number_format($cs['sub_total'], 2) ?></td>
                                    <td style="color: #10b981; font-weight:600;">৳ <?= number_format($cs['sms_total'], 2) ?></td>
                                    <td style="color: #34d399; font-weight: 700;">৳ <?= number_format($gain, 2) ?></td>
                                    <td style="color:#cbd5e1; opacity: 0.75;">৳ <?= number_format($cs['voucher_gross'], 2) ?></td>
                                    <td style="text-align: right;">
                                        <a href="earnings.php?view=details&company_id=<?= $cs['id'] ?>" class="status-badge status-online" style="text-decoration:none;"><i class="fas fa-eye"></i> Details</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Transactions Logs List -->
        <div class="glass-card">
            <div class="section-header">
                <div style="display: flex; align-items: center; gap: 12px; min-width:0; flex-wrap:wrap;">
                    <h3 class="section-title" style="margin: 0;"><?= $company_id ? 'Revenue from selected Company' : 'Recent Admin Revenue' ?></h3>
                    <div id="bulkActionBar" style="display: none; align-items: center; gap: 10px;">
                        <span style="font-size: 13px; color: #8b5cf6; font-weight:600;" id="selectedCount">0 selected</span>
                        <button type="button" class="status-badge status-offline" style="border:1px solid rgba(239, 68, 68, 0.2); cursor: pointer;" onclick="bulkDeleteTransactions()">
                            <i class="fas fa-trash"></i> Delete Selected
                        </button>
                    </div>
                </div>
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap:wrap;">
                    <form method="GET" action="earnings.php" style="display: flex; gap: 8px; align-items: center;">
                        <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">
                        <?php if ($company_id): ?>
                            <input type="hidden" name="company_id" value="<?= htmlspecialchars($company_id) ?>">
                        <?php endif; ?>
                        <label style="font-size: 11px; font-weight:600; color: var(--text-muted); text-transform:uppercase;">Status:</label>
                        <select name="status" class="form-input" style="height:32px; padding:0 8px !important; width:140px; font-size:12px;" onchange="this.form.submit()">
                            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Logs</option>
                            <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="failed" <?= $status_filter === 'failed' ? 'selected' : '' ?>>Failed</option>
                        </select>
                    </form>
                    <?php if ($company_id || $status_filter !== 'completed'): ?>
                        <a href="earnings.php" style="color: #6366f1; text-decoration: none; font-size: 12px; font-weight:600;"><i class="fas fa-undo"></i> Reset</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 40px; padding-left:16px !important;">
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()" style="cursor: pointer;">
                            </th>
                            <th>Date</th>
                            <th>Company</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Gateway TxID</th>
                            <th style="text-align:center; width:80px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($transactions) > 0): ?>
                            <?php foreach ($transactions as $tx): ?>
                                <tr>
                                    <td style="padding-left:16px !important;">
                                        <input type="checkbox" class="tx-checkbox" value="<?= $tx['id'] ?>" onchange="updateBulkActionBar()" style="cursor: pointer;">
                                    </td>
                                    <td style="font-size: 12px; color: var(--text-muted);"><?= date('M d, H:i', strtotime($tx['created_at'])) ?></td>
                                    <td><strong style="color:#fff;"><?= htmlspecialchars($tx['company_name']) ?></strong></td>
                                    <td style="text-transform: capitalize; font-size: 12px;"><span class="duration-badge"><?= str_replace('_', ' ', $tx['payment_type']) ?></span></td>
                                    <td style="font-weight: 700; color: #34d399;">৳ <?= number_format($tx['amount'], 2) ?></td>
                                    <td>
                                        <span class="status-badge <?= $tx['status'] === 'completed' ? 'status-online' : ($tx['status'] === 'pending' ? 'status-pending' : 'status-offline') ?>">
                                            <?= ucfirst($tx['status']) ?>
                                        </span>
                                    </td>
                                    <td style="font-family: monospace; font-size: 11px; opacity: 0.75;"><?= htmlspecialchars($tx['gateway_transaction_id']) ?></td>
                                    <td style="text-align:center;">
                                        <div style="display: inline-flex; gap: 6px;">
                                            <button type="button" class="btn-icon btn-edit" title="Edit" 
                                                    onclick="openEditModal(<?= $tx['id'] ?>, '<?= $tx['status'] ?>', '<?= htmlspecialchars($tx['gateway_transaction_id']) ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form action="earnings.php" method="POST" style="margin:0;" onsubmit="return confirm('Delete this transaction log?')">
                                                <?= CSRF::tokenField() ?>
                                                <input type="hidden" name="action" value="delete_transaction">
                                                <input type="hidden" name="tx_id" value="<?= $tx['id'] ?>">
                                                <button type="submit" class="btn-icon btn-delete" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align:center; padding:40px 0 !important; color:#475569;">No transaction records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Edit Transaction Modal -->
    <div id="editTxModal" class="modal">
        <div class="modal-content">
            <button onclick="closeEditModal()" class="close-btn" title="Close">&times;</button>
            <h3 class="modal-title"><i class="fas fa-edit"></i>Edit Transaction</h3>
            
            <form action="earnings.php" method="POST">
                <?= CSRF::tokenField() ?>
                <input type="hidden" name="action" value="manual_update">
                <input type="hidden" name="tx_id" id="modal_tx_id">
                
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" id="modal_status" class="form-input">
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Gateway TxID Reference</label>
                    <input type="text" name="gateway_txid" id="modal_gateway_txid" class="form-input" placeholder="e.g. bkash / sslcommerz TxID">
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden form for bulk action -->
    <form id="bulkActionForm" action="earnings.php" method="POST" style="display: none;">
        <?= CSRF::tokenField() ?>
        <input type="hidden" name="action" value="bulk_delete">
        <input type="hidden" name="tx_ids" id="bulk_tx_ids">
    </form>

    <script>
        function filterCompaniesTable() {
            var input = document.getElementById("companySearch");
            var filter = input.value.toUpperCase();
            var table = document.getElementById("companiesTable");
            if (!table) return;
            var tr = table.getElementsByTagName("tr");
            for (var i = 1; i < tr.length; i++) {
                var td = tr[i].getElementsByTagName("td")[0];
                if (td) {
                    var txtValue = td.textContent || td.innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -index) {
                        tr[i].style.display = "";
                    } else {
                        tr[i].style.display = "none";
                    }
                }
            }
        }

        // JS search fix for case matching
        function filterCompaniesTable() {
            let input = document.getElementById("companySearch").value.toUpperCase();
            let table = document.getElementById("companiesTable");
            let tr = table.getElementsByTagName("tr");
            for (let i = 1; i < tr.length; i++) {
                let td = tr[i].getElementsByTagName("td")[0];
                if (td) {
                    let txtValue = td.textContent || td.innerText;
                    tr[i].style.display = txtValue.toUpperCase().includes(input) ? "" : "none";
                }
            }
        }

        function toggleSelectAll() {
            var master = document.getElementById("selectAll");
            var checkboxes = document.getElementsByClassName("tx-checkbox");
            for (var i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = master.checked;
            }
            updateBulkActionBar();
        }

        function updateBulkActionBar() {
            var checkboxes = document.getElementsByClassName("tx-checkbox");
            var selected = [];
            for (var i = 0; i < checkboxes.length; i++) {
                if (checkboxes[i].checked) {
                    selected.push(checkboxes[i].value);
                }
            }
            var bar = document.getElementById("bulkActionBar");
            var countLabel = document.getElementById("selectedCount");
            if (selected.length > 0) {
                bar.style.display = "inline-flex";
                countLabel.innerText = selected.length + " selected";
            } else {
                bar.style.display = "none";
            }
        }

        function bulkDeleteTransactions() {
            var checkboxes = document.getElementsByClassName("tx-checkbox");
            var selected = [];
            for (var i = 0; i < checkboxes.length; i++) {
                if (checkboxes[i].checked) {
                    selected.push(checkboxes[i].value);
                }
            }
            if (selected.length === 0) return;
            if (confirm("Are you sure you want to delete the " + selected.length + " selected transaction(s)?")) {
                document.getElementById("bulk_tx_ids").value = JSON.stringify(selected);
                document.getElementById("bulkActionForm").submit();
            }
        }

        function openEditModal(id, status, ref) {
            document.getElementById("modal_tx_id").value = id;
            document.getElementById("modal_status").value = status;
            document.getElementById("modal_gateway_txid").value = ref;
            document.getElementById("editTxModal").style.display = "flex";
        }

        function closeEditModal() {
            document.getElementById("editTxModal").style.display = "none";
        }

        window.onclick = function(event) {
            var modal = document.getElementById("editTxModal");
            if (event.target == modal) {
                closeEditModal();
            }
        }

        // Instant Navigation Switch for Earnings Page Links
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
