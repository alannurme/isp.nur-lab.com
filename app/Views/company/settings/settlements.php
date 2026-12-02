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

// Fetch company for light mode
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings_site = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings_site ? $settings_site['setting_value'] : 'NUR LAB ISP';

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}

// Fetch Stats for this company
$stats = $db->fetchOne("
    SELECT 
        SUM(CASE WHEN status = 'pending' THEN settlement_amount ELSE 0 END) as total_pending,
        SUM(CASE WHEN status = 'paid' THEN settlement_amount ELSE 0 END) as total_settled,
        SUM(commission_amount) as total_commission_paid,
        COUNT(*) as total_count,
        COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_count,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count
    FROM company_settlements
    WHERE company_id = ?
", [$company_id]);

// Fetch Settlement History
$settlements = $db->fetchAll("
    SELECT cs.*, ap.transaction_id, ap.payment_type
    FROM company_settlements cs
    LEFT JOIN automated_payments ap ON cs.payment_id = ap.id
    WHERE cs.company_id = ?
    ORDER BY cs.created_at DESC
", [$company_id]);

$total_pending  = (float)($stats['total_pending'] ?? 0);
$total_settled  = (float)($stats['total_settled'] ?? 0);
$total_comm     = (float)($stats['total_commission_paid'] ?? 0);
$total_earnings = $total_settled + $total_pending;
$settle_rate    = $total_earnings > 0 ? round(($total_settled / $total_earnings) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settlement History | <?= htmlspecialchars($site_name) ?></title>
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
        /* ── Stats Grid ── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 22px 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: transform 0.25s, box-shadow 0.25s;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        }
        .stat-icon {
            width: 48px; height: 48px;
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .stat-info { flex: 1; }
        .stat-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--text-muted);
            margin-bottom: 4px;
        }
        .stat-value {
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: var(--text-main);
            line-height: 1;
        }
        .stat-sub {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        /* ── Progress Bar ── */
        .settle-progress-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 22px 24px;
            margin-bottom: 28px;
            display: flex;
            align-items: center;
            gap: 24px;
        }
        .progress-bar-wrap {
            flex: 1;
        }
        .progress-bar-label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .progress-bar-track {
            height: 8px;
            background: rgba(255,255,255,0.06);
            border-radius: 999px;
            overflow: hidden;
        }
        .progress-bar-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #10b981, #34d399);
            transition: width 1s ease;
        }

        /* ── Table ── */
        .glass-table-wrap {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }
        .glass-table-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .glass-table-header h3 {
            font-size: 15px;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .settle-table {
            width: 100%;
            border-collapse: collapse;
        }
        .settle-table thead th {
            padding: 12px 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--text-muted);
            text-align: left;
            border-bottom: 1px solid var(--glass-border);
            white-space: nowrap;
        }
        .settle-table tbody tr {
            border-bottom: 1px solid rgba(255,255,255,0.03);
            transition: background 0.2s;
        }
        .settle-table tbody tr:last-child { border-bottom: none; }
        .settle-table tbody tr:hover { background: rgba(255,255,255,0.02); }
        .settle-table td {
            padding: 15px 20px;
            font-size: 13px;
            color: var(--text-main);
        }
        .txn-badge {
            font-family: 'JetBrains Mono', 'Courier New', monospace;
            font-size: 11px;
            background: rgba(99,102,241,0.08);
            color: #818cf8;
            border: 1px solid rgba(99,102,241,0.15);
            padding: 3px 8px;
            border-radius: 6px;
            display: inline-block;
        }
        .type-pill {
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .status-pill {
            font-size: 11px;
            font-weight: 800;
            padding: 4px 12px;
            border-radius: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .status-pill.pending {
            background: rgba(245,158,11,0.12);
            color: #fbbf24;
            border: 1px solid rgba(245,158,11,0.25);
        }
        .status-pill.paid {
            background: rgba(16,185,129,0.12);
            color: #34d399;
            border: 1px solid rgba(16,185,129,0.25);
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        .empty-state i {
            font-size: 40px;
            opacity: 0.3;
            display: block;
            margin-bottom: 12px;
        }

        /* ── Light mode overrides ── */
        <?php if ($is_light_mode): ?>
        .stat-card { background: #ffffff; border-color: rgba(0,0,0,0.07); }
        .settle-progress-card { background: #ffffff; border-color: rgba(0,0,0,0.07); }
        .glass-table-wrap { background: #ffffff; border-color: rgba(0,0,0,0.07); }
        .glass-table-header { border-color: rgba(0,0,0,0.06); }
        .settle-table thead th { color: #64748b; border-bottom-color: rgba(0,0,0,0.06); }
        .settle-table tbody tr { border-color: rgba(0,0,0,0.04); }
        .settle-table tbody tr:hover { background: rgba(0,0,0,0.02); }
        .settle-table td { color: #1e293b; }
        .txn-badge { background: rgba(99,102,241,0.06); border-color: rgba(99,102,241,0.12); }
        .progress-bar-track { background: rgba(0,0,0,0.06); }
        <?php endif; ?>

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .settle-progress-card { flex-direction: column; }
            .glass-table-wrap { overflow-x: auto; }
            .settle-table th, .settle-table td { white-space: nowrap; }
        }
        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
        }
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
        <header>
            <div>
                <h2 style="font-size: 22px; font-weight: 800; margin: 0 0 4px;">Settlement History</h2>
                <p style="color: var(--text-muted); font-size: 13px; margin: 0;">
                    Earnings and settlements for payments processed through the Super Admin gateway
                </p>
            </div>
            <div style="display: flex; gap: 10px; align-items: center;">
                <a href="<?= base_url('company/settings/general') ?>" style="display: inline-flex; align-items: center; gap: 6px; padding: 9px 16px; border-radius: 10px; border: 1px solid var(--glass-border); background: transparent; color: var(--text-muted); font-size: 13px; font-weight: 600; text-decoration: none; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='transparent'">
                    <i class="fas fa-cog"></i> General Settings
                </a>
            </div>
        </header>

        <!-- Summary Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(245,158,11,0.12); color: #fbbf24;">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Pending Settlement</div>
                    <div class="stat-value" style="color: #fbbf24;">৳<?= number_format($total_pending, 2) ?></div>
                    <div class="stat-sub"><?= $stats['pending_count'] ?? 0 ?> transaction<?= ($stats['pending_count'] ?? 0) != 1 ? 's' : '' ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(16,185,129,0.12); color: #34d399;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Settled</div>
                    <div class="stat-value" style="color: #34d399;">৳<?= number_format($total_settled, 2) ?></div>
                    <div class="stat-sub"><?= $stats['paid_count'] ?? 0 ?> payment<?= ($stats['paid_count'] ?? 0) != 1 ? 's' : '' ?> received</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(239,68,68,0.12); color: #f87171;">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Commission Deducted</div>
                    <div class="stat-value" style="color: #f87171;">৳<?= number_format($total_comm, 2) ?></div>
                    <div class="stat-sub">Platform fee total</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(99,102,241,0.12); color: #818cf8;">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Gross Earnings</div>
                    <div class="stat-value" style="color: #818cf8;">৳<?= number_format($total_earnings, 2) ?></div>
                    <div class="stat-sub"><?= $stats['total_count'] ?? 0 ?> total record<?= ($stats['total_count'] ?? 0) != 1 ? 's' : '' ?></div>
                </div>
            </div>
        </div>

        <!-- Settlement Rate Bar -->
        <div class="settle-progress-card">
            <div class="stat-icon" style="background: rgba(16,185,129,0.12); color: #34d399; width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0;">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="progress-bar-wrap">
                <div class="progress-bar-label">
                    <span style="font-size: 13px; font-weight: 700; color: var(--text-main);">Settlement Progress</span>
                    <span style="font-size: 15px; font-weight: 800; color: #34d399;"><?= $settle_rate ?>% settled</span>
                </div>
                <div class="progress-bar-track">
                    <div class="progress-bar-fill" style="width: <?= $settle_rate ?>%;"></div>
                </div>
                <div style="display: flex; justify-content: space-between; margin-top: 6px;">
                    <span style="font-size: 11px; color: var(--text-muted);">৳<?= number_format($total_settled, 2) ?> settled</span>
                    <span style="font-size: 11px; color: var(--text-muted);">৳<?= number_format($total_pending, 2) ?> pending</span>
                </div>
            </div>
        </div>

        <!-- Settlement Table -->
        <div class="glass-table-wrap">
            <div class="glass-table-header">
                <h3>
                    <i class="fas fa-list-alt" style="color: #818cf8;"></i>
                    All Settlement Records
                </h3>
                <div style="font-size: 12px; color: var(--text-muted);">
                    <?= count($settlements) ?> record<?= count($settlements) != 1 ? 's' : '' ?> found
                </div>
            </div>
            <div style="overflow-x: auto;">
                <table class="settle-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Transaction ID</th>
                            <th>Payment Type</th>
                            <th>Gross Amount</th>
                            <th>Commission</th>
                            <th>Net Payout</th>
                            <th>Status</th>
                            <th>Action / Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($settlements)): ?>
                            <tr>
                                <td colspan="9">
                                    <div class="empty-state">
                                        <i class="fas fa-file-invoice-dollar"></i>
                                        <div style="font-size: 15px; font-weight: 600; margin-bottom: 6px;">No Settlement Records</div>
                                        <div style="font-size: 13px;">Settlements will appear here once payments are processed through the Super Admin gateway.</div>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($settlements as $idx => $s): ?>
                                <?php
                                $total_amt  = (float)($s['total_amount'] ?? 0);
                                $comm_amt   = (float)($s['commission_amount'] ?? 0);
                                $net_amt    = (float)($s['settlement_amount'] ?? 0);
                                $comm_pct   = $total_amt > 0 ? round(($comm_amt / $total_amt) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td style="color: var(--text-muted); font-size: 12px; width: 36px;"><?= $idx + 1 ?></td>
                                    <td>
                                        <div style="font-weight: 600; font-size: 12px;"><?= date('d M Y', strtotime($s['created_at'])) ?></div>
                                        <div style="font-size: 11px; color: var(--text-muted);"><?= date('H:i', strtotime($s['created_at'])) ?></div>
                                    </td>
                                    <td>
                                        <?php if (!empty($s['transaction_id'])): ?>
                                            <span class="txn-badge"><?= htmlspecialchars($s['transaction_id']) ?></span>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-size: 12px;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $pt = $s['payment_type'] ?? '';
                                        $type_colors = [
                                            'bkash'        => ['#e11d48', 'rgba(225,29,72,0.1)'],
                                            'nagad'        => ['#f97316', 'rgba(249,115,22,0.1)'],
                                            'card'         => ['#3b82f6', 'rgba(59,130,246,0.1)'],
                                            'bank'         => ['#6366f1', 'rgba(99,102,241,0.1)'],
                                            'bank_transfer'=> ['#6366f1', 'rgba(99,102,241,0.1)'],
                                            'sslcommerz'   => ['#10b981', 'rgba(16,185,129,0.1)'],
                                        ];
                                        $tc = $type_colors[strtolower($pt)] ?? ['#94a3b8', 'rgba(148,163,184,0.1)'];
                                        ?>
                                        <span class="type-pill" style="color: <?= $tc[0] ?>; background: <?= $tc[1] ?>;">
                                            <?= ucfirst(str_replace('_', ' ', $pt ?: 'N/A')) ?>
                                        </span>
                                    </td>
                                    <td style="font-weight: 700;">৳<?= number_format($total_amt, 2) ?></td>
                                    <td>
                                        <div style="color: #f87171; font-weight: 600;">৳<?= number_format($comm_amt, 2) ?></div>
                                        <?php if ($comm_pct > 0): ?>
                                            <div style="font-size: 10px; color: var(--text-muted);">(<?= $comm_pct ?>%)</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="color: #34d399; font-weight: 800; font-size: 15px;">৳<?= number_format($net_amt, 2) ?></div>
                                    </td>
                                    <td>
                                        <?php if ($s['status'] === 'paid'): ?>
                                            <span class="status-pill paid">
                                                <i class="fas fa-check-circle" style="font-size: 10px;"></i> Paid
                                            </span>
                                        <?php else: ?>
                                            <span class="status-pill pending">
                                                <i class="fas fa-hourglass-half" style="font-size: 10px;"></i> Pending
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 12px;">
                                        <?php if ($s['status'] === 'paid' && !empty($s['paid_at'])): ?>
                                            <div style="color: var(--text-muted);">
                                                <i class="fas fa-calendar-check" style="color: #34d399; margin-right: 4px;"></i>
                                                Paid <?= date('d M Y', strtotime($s['paid_at'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <div style="color: var(--text-muted); display: flex; align-items: center; gap: 5px;">
                                                <i class="fas fa-clock" style="color: #fbbf24;"></i>
                                                Awaiting disbursement
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Footer Summary -->
            <?php if (!empty($settlements)): ?>
            <div style="padding: 16px 24px; border-top: 1px solid var(--glass-border); display: flex; gap: 24px; flex-wrap: wrap; align-items: center;">
                <div style="font-size: 12px; color: var(--text-muted);">
                    <span style="font-weight: 700; color: var(--text-main);">Totals:</span>
                </div>
                <div style="font-size: 13px;">
                    Gross: <span style="font-weight: 700; color: var(--text-main);">৳<?= number_format($total_earnings, 2) ?></span>
                </div>
                <div style="font-size: 13px;">
                    Commission: <span style="font-weight: 700; color: #f87171;">৳<?= number_format($total_comm, 2) ?></span>
                </div>
                <div style="font-size: 13px;">
                    Net Settled: <span style="font-weight: 800; color: #34d399;">৳<?= number_format($total_settled, 2) ?></span>
                </div>
                <div style="font-size: 13px; margin-left: auto;">
                    <span style="background: rgba(245,158,11,0.1); color: #fbbf24; border: 1px solid rgba(245,158,11,0.2); padding: 3px 12px; border-radius: 8px; font-weight: 700;">
                        ৳<?= number_format($total_pending, 2) ?> pending
                    </span>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>