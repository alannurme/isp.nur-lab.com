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

$db = Database::getInstance();

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings ? $settings['setting_value'] : 'NUR LAB ISP';

$router_id = $_SESSION['router_id'] ?? null;
$router_name = $_SESSION['router_name'] ?? 'Not Connected';

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}
session_write_close(); // Release session lock early for instant page load
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name']) ?> | Reports Dashboard</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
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

        /* ── Premium Report Grid ── */
        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
        }

        .premium-report-card {
            text-decoration: none;
            display: flex;
            flex-direction: column;
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            padding: 30px;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        .premium-report-card:hover {
            transform: translateY(-5px);
            border-color: rgba(99, 102, 241, 0.4);
            box-shadow: 0 15px 30px rgba(99, 102, 241, 0.15);
        }

        .icon-box-rep {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 24px;
            transition: all 0.3s ease;
        }
        .premium-report-card:hover .icon-box-rep {
            transform: scale(1.08);
        }

        .premium-report-card h3 {
            font-size: 18px;
            font-weight: 700;
            margin: 0 0 10px 0;
            transition: color 0.2s;
        }
        .premium-report-card p {
            font-size: 13.5px;
            line-height: 1.6;
            margin: 0 0 20px 0;
            flex-grow: 1;
        }

        .card-link-footer {
            font-size: 12.5px;
            font-weight: 700;
            color: #818cf8;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: auto;
        }
        .premium-report-card:hover .card-link-footer {
            color: #6366f1;
        }

        /* ── Light Mode Theme Adaptation ── */
        <?php if ($is_light_mode): ?>
        .premium-report-card {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .premium-report-card:hover {
            border-color: rgba(99, 102, 241, 0.35) !important;
            box-shadow: 0 15px 30px rgba(99, 102, 241, 0.1) !important;
        }
        .premium-report-card h3 {
            color: #0f172a !important;
        }
        .premium-report-card p {
            color: #64748b !important;
        }
        .card-link-footer {
            color: #4f46e5 !important;
        }
        .premium-report-card:hover .card-link-footer {
            color: #312e81 !important;
        }
        <?php else: ?>
        .premium-report-card {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .premium-report-card h3 {
            color: #ffffff !important;
        }
        .premium-report-card p {
            color: var(--text-muted) !important;
        }
        .card-link-footer {
            color: #818cf8 !important;
        }
        .premium-report-card:hover .card-link-footer {
            color: #a5b4fc !important;
        }
        <?php endif; ?>
    </style>
</head>
<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <!-- Hero Banner -->
        <div class="hs-hero">
            <div class="hs-hero-left">
                <div class="hs-hero-badge">
                    <i class="fas fa-chart-pie"></i> Reporting Suite
                </div>
                <h1 style="margin-top:12px;">Analytical Reports</h1>
                <p>Track business transactions, audit operations, and inspect connection diagnostics.</p>
            </div>
        </div>

        <!-- Cards Grid -->
        <div class="report-grid">
            <!-- Sales Report Card -->
            <a href="<?= base_url('company/reports/sales_report') ?>" class="premium-report-card">
                <div class="icon-box-rep" style="background: rgba(99, 102, 241, 0.12); color: #818cf8;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>Voucher Sales</h3>
                <p>Analyze reseller balance logs, verify unsold inventory values, and examine generated batches.</p>
                <div class="card-link-footer">
                    Open Report <i class="fas fa-arrow-right"></i>
                </div>
            </a>

            <!-- Activity Log Card -->
            <a href="<?= base_url('company/reports/activity_report') ?>" class="premium-report-card">
                <div class="icon-box-rep" style="background: rgba(16, 185, 129, 0.12); color: #34d399;">
                    <i class="fas fa-history"></i>
                </div>
                <h3>Activity Audit Logs</h3>
                <p>Track system edits, deletions, and config uploads performed by Administrators and Managers.</p>
                <div class="card-link-footer">
                    Open Report <i class="fas fa-arrow-right"></i>
                </div>
            </a>

            <!-- Login History Card -->
            <a href="<?= base_url('company/reports/login_report') ?>" class="premium-report-card">
                <div class="icon-box-rep" style="background: rgba(245, 158, 11, 0.12); color: #fbbf24;">
                    <i class="fas fa-user-clock"></i>
                </div>
                <h3>Login & Session Logs</h3>
                <p>Audit system security sessions, trace client access times, IP locations, and device types.</p>
                <div class="card-link-footer">
                    Open Report <i class="fas fa-arrow-right"></i>
                </div>
            </a>

            <!-- Income Report Card -->
            <a href="<?= base_url('company/reports/income_report') ?>" class="premium-report-card">
                <div class="icon-box-rep" style="background: rgba(16, 185, 129, 0.12); color: #10b981;">
                    <i class="fas fa-wallet"></i>
                </div>
                <h3>Income Statement</h3>
                <p>Monitor revenue streams, review monthly summaries, and trace cash receipts from reseller payments.</p>
                <div class="card-link-footer">
                    Open Report <i class="fas fa-arrow-right"></i>
                </div>
            </a>

            <!-- Reseller Purchases Card -->
            <a href="<?= base_url('company/reports/reseller_purchases') ?>" class="premium-report-card">
                <div class="icon-box-rep" style="background: rgba(129, 140, 248, 0.12); color: #818cf8;">
                    <i class="fas fa-shopping-basket"></i>
                </div>
                <h3>Reseller Purchases</h3>
                <p>Trace transaction batches, outstanding credit liabilities, generated balance sheets, and due bills.</p>
                <div class="card-link-footer">
                    Open Report <i class="fas fa-arrow-right"></i>
                </div>
            </a>

            <!-- Router Offline Report Card -->
            <a href="<?= base_url('company/reports/router_offline_report') ?>" class="premium-report-card">
                <div class="icon-box-rep" style="background: rgba(239, 68, 68, 0.12); color: #f87171;">
                    <i class="fas fa-wifi"></i>
                </div>
                <h3>Offline Diagnostic Logs</h3>
                <p>Inspect connection uptime histories, trace route disconnections, and evaluate overall network stability.</p>
                <div class="card-link-footer">
                    Open Report <i class="fas fa-arrow-right"></i>
                </div>
            </a>
        </div>
    </main>
</body>
</html>
