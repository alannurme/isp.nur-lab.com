<?php
// admin/settlements.php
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

if (file_exists($project_root . 'includes/notification_helper.php')) {
    require_once $project_root . 'includes/notification_helper.php';
} elseif (file_exists($project_root . 'backup/includes/notification_helper.php')) {
    require_once $project_root . 'backup/includes/notification_helper.php';
} elseif (file_exists(__DIR__ . '/../../includes/notification_helper.php')) {
    require_once __DIR__ . '/../../includes/notification_helper.php';
}

$db = Database::getInstance();

$success = '';
$error = '';

// Handle marking as paid
if (isset($_POST['mark_paid'])) {
    $id = $_POST['settlement_id'];
    try {
        $db->exec("UPDATE company_settlements SET status = 'paid', paid_at = NOW() WHERE id = ?", [$id]);
        $success = "Settlement marked as paid successfully!";
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch stats
$stats = $db->fetchOne("
    SELECT 
        SUM(CASE WHEN status = 'pending' THEN settlement_amount ELSE 0 END) as total_pending,
        SUM(CASE WHEN status = 'paid' THEN settlement_amount ELSE 0 END) as total_paid,
        SUM(commission_amount) as total_commission
    FROM company_settlements
");

// Fetch settlements with company names
$settlements = $db->fetchAll("
    SELECT cs.*, c.company_name, ap.transaction_id, ap.payment_type
    FROM company_settlements cs
    JOIN companies c ON cs.company_id = c.id
    JOIN automated_payments ap ON cs.payment_id = ap.id
    ORDER BY cs.created_at DESC
");

$settings_site = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings_site ? $settings_site['setting_value'] : 'NUR LAB ISP';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Settlements | <?= htmlspecialchars($site_name) ?></title>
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
            grid-template-columns: repeat(3, 1fr);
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
            min-width: 750px;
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
        }
        .status-paid { background: rgba(16, 185, 129, 0.12); color: #10b981; }
        .status-pending { background: rgba(245, 158, 11, 0.12); color: #f59e0b; }

        /* ── Action Button ── */
        .btn-paid {
            background: linear-gradient(135deg, #10b981, #059669) !important;
            color: white !important;
            border: none !important;
            padding: 6px 12px !important;
            border-radius: 8px !important;
            cursor: pointer;
            font-size: 12px;
            font-weight: 700;
            transition: all 0.2s;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.2);
        }
        .btn-paid:hover { transform: scale(1.03); box-shadow: 0 6px 15px rgba(16, 185, 129, 0.3); }

        /* ── Responsive ── */
        @media (max-width: 1024px) {
            .dash-stats-grid { grid-template-columns: repeat(3, 1fr); gap: 12px; }
        }
        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: stretch; }
            .page-title-glow { font-size: 22px !important; }
            .glass-card { padding: 14px !important; border-radius: 14px !important; }
            .dash-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 10px !important; }
            table { min-width: 600px; }
            td, th { padding: 10px 12px !important; font-size: 12px !important; }
        }
        @media (max-width: 480px) {
            .dash-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; }
            .stat-card-premium { padding: 10px !important; }
            .stat-val { font-size: 15px !important; }
            table { min-width: 480px; }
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
                <h2 class="page-title-glow"><i class="fas fa-hand-holding-usd" style="color:#6366f1;-webkit-text-fill-color:#6366f1;margin-right:10px;"></i>Company Settlements</h2>
                <p style="color:#64748b;font-size:14px;margin:4px 0 0 0;">Manage revenue payouts and track commissions collected from global billing portals.</p>
            </div>
        </div>

        <!-- Success Banner -->
        <?php if ($success): ?>
            <div class="alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Stats Section -->
        <section class="dash-stats-grid">
            <div class="stat-card-premium" style="--accent-color: #6366f1;">
                <p style="color:var(--text-muted); font-size:12px; margin:0;">Total Commission (Profit)</p>
                <p class="stat-val" style="color: #6366f1;">৳ <?= number_format((float)$stats['total_commission'], 2) ?></p>
                <span style="font-size:11px; color:#64748b;"><i class="fas fa-percent"></i> Commission earned (10%)</span>
            </div>
            <div class="stat-card-premium" style="--accent-color: #f59e0b;">
                <p style="color:var(--text-muted); font-size:12px; margin:0;">Pending Settlements</p>
                <p class="stat-val" style="color: #f59e0b;">৳ <?= number_format((float)$stats['total_pending'], 2) ?></p>
                <span style="font-size:11px; color:#64748b;"><i class="fas fa-clock"></i> Unpaid to company wallets</span>
            </div>
            <div class="stat-card-premium" style="--accent-color: #10b981;">
                <p style="color:var(--text-muted); font-size:12px; margin:0;">Total Paid Out</p>
                <p class="stat-val" style="color: #10b981;">৳ <?= number_format((float)$stats['total_paid'], 2) ?></p>
                <span style="font-size:11px; color:#64748b;"><i class="fas fa-check-circle"></i> Cleared payments</span>
            </div>
        </section>

        <!-- Settlement Table -->
        <div class="glass-card">
            <div class="section-header">
                <h3 class="section-title"><i class="fas fa-list-ul" style="color:#6366f1;"></i>Settlements Log</h3>
            </div>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Company</th>
                            <th>Transaction ID</th>
                            <th>Total Amount</th>
                            <th>Commission (10%)</th>
                            <th>Net Settlement</th>
                            <th>Status</th>
                            <th style="text-align:center; width:150px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($settlements)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-muted);">No settlements found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($settlements as $s): ?>
                                <tr>
                                    <td style="font-size: 12px; color: var(--text-muted);"><?= date('M d, Y H:i', strtotime($s['created_at'])) ?></td>
                                    <td><strong style="color:#fff;"><?= htmlspecialchars($s['company_name']) ?></strong></td>
                                    <td><span style="font-family: monospace; font-size: 11px; color:#f59e0b;"><?= htmlspecialchars($s['transaction_id']) ?></span></td>
                                    <td>৳ <?= number_format($s['total_amount'], 2) ?></td>
                                    <td style="color: #ef4444; font-weight:600;">৳ <?= number_format($s['commission_amount'], 2) ?></td>
                                    <td style="color: #10b981; font-weight: 700;">৳ <?= number_format($s['settlement_amount'], 2) ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $s['status'] ?>">
                                            <?= strtoupper($s['status']) ?>
                                        </span>
                                    </td>
                                    <td style="text-align:center;">
                                        <?php if ($s['status'] === 'pending'): ?>
                                            <form method="POST" style="margin:0;" onsubmit="return confirm('Mark this settlement as paid?')">
                                                <input type="hidden" name="settlement_id" value="<?= $s['id'] ?>">
                                                <button type="submit" name="mark_paid" class="btn-paid"><i class="fas fa-check"></i> Mark as Paid</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="font-size: 12px; color: var(--text-muted);"><i class="fas fa-check-circle" style="color:#10b981;"></i> Paid on <?= date('M d', strtotime($s['paid_at'])) ?></span>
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

    <script>
        // Instant Navigation Switch for Settlements Page Links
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
