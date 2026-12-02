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

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filters
$where = "WHERE company_id = ?";
$params = [$company_id];

if (!empty($_GET['status'])) {
    $where .= " AND status = ?";
    $params[] = $_GET['status'];
}
if (!empty($_GET['type'])) {
    $where .= " AND sms_type = ?";
    $params[] = $_GET['type'];
}
if (!empty($_GET['search'])) {
    $where .= " AND (recipient LIKE ? OR message LIKE ?)";
    $params[] = "%" . $_GET['search'] . "%";
    $params[] = "%" . $_GET['search'] . "%";
}

$total_rows = $db->fetchOne("SELECT COUNT(*) as count FROM sms_logs $where", $params)['count'];
$total_pages = ceil($total_rows / $limit);

$logs = $db->fetchAll("SELECT * FROM sms_logs $where ORDER BY id DESC LIMIT $limit OFFSET $offset", $params);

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
    <title><?= htmlspecialchars($company['company_name']) ?> | SMS Logs</title>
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
            width: 100%;
        }
        .premium-input-box .input-icon {
            position: absolute;
            left: 16px;
            color: #818cf8;
            font-size: 15px;
            pointer-events: none;
        }
        .premium-input-box input,
        .premium-input-box select {
            width: 100%;
            padding: 12px 16px 12px 48px;
            background: rgba(15, 23, 42, 0.4) !important;
            border: 1.5px solid rgba(99, 102, 241, 0.2) !important;
            border-radius: 14px !important;
            color: #fff !important;
            font-size: 14px;
            outline: none;
            transition: all 0.25s;
        }
        .premium-input-box input:focus,
        .premium-input-box select:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15) !important;
            background: rgba(15, 23, 42, 0.6) !important;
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

        .btn-premium-action-inline {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border: none;
            border-radius: 14px;
            color: white;
            padding: 12px 24px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            text-decoration:none;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.2);
        }
        .btn-premium-action-inline:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.35);
            background: linear-gradient(135deg, #4338ca 0%, #4f46e5 100%);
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
        .premium-input-box select {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        .premium-input-box input:focus,
        .premium-input-box select:focus {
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
        .pagination-link {
            background: #ffffff !important;
            border: 1px solid rgba(99, 102, 241, 0.2) !important;
            color: #4f46e5 !important;
        }
        .pagination-link:hover {
            background: #4f46e5 !important;
            color: #ffffff !important;
        }
        .pagination-link.active {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%) !important;
            color: #ffffff !important;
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
        .premium-input-box select {
            background: rgba(15, 23, 42, 0.4) !important;
            border: 1.5px solid rgba(99, 102, 241, 0.2) !important;
            color: #ffffff !important;
        }
        .premium-input-box input:focus,
        .premium-input-box select:focus {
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
        .pagination-link {
            background: rgba(15, 23, 42, 0.4) !important;
            border: 1px solid var(--glass-border) !important;
            color: var(--text-muted) !important;
        }
        @media (max-width: 992px) {
            .glass-panel-body form {
                grid-template-columns: 1fr !important;
                gap: 12px !important;
            }
            .hs-hero {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 20px !important;
            }
            .btn-premium-action-inline {
                width: 100% !important;
                justify-content: center !important;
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
                width: 100% !important;
            }
        }
        /* Table Scroll styling */
        .table-scroll {
            width: 100% !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
        }
        .table-scroll table {
            min-width: 750px !important;
        }
        .table-scroll th, .table-scroll td {
            white-space: nowrap !important;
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
        <!-- Hero Section -->
        <div class="hs-hero">
            <div class="hs-hero-left">
                <div class="hs-hero-badge">
                    <i class="fas fa-list-check"></i> Audit History
                </div>
                <h1 style="margin-top:12px;">SMS Broadcast Logs</h1>
                <p>Track history, review delivery statuses, and audit SMS credits consumed by system alerts.</p>
            </div>
            <div>
                <a href="send.php" class="btn-premium-action-inline">
                    <i class="fas fa-paper-plane"></i> Send New SMS
                </a>
            </div>
        </div>

        <div class="glass-panel-wrapper">
            <!-- Filter Header -->
            <div class="glass-panel-header">
                <div>
                    <h3><i class="fas fa-filter" style="color:#818cf8;"></i> Filter Logs</h3>
                    <p>Narrow down logs by search keywords, message types, or delivery status</p>
                </div>
            </div>
            
            <div class="glass-panel-body" style="padding: 24px 30px;">
                <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)) 120px; gap: 16px; align-items: end;">
                    <div class="premium-form-group">
                        <label>Search Keyword</label>
                        <div class="premium-input-box">
                            <span class="input-icon"><i class="fas fa-magnifying-glass"></i></span>
                            <input type="text" name="search" placeholder="Recipient / Message text..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="premium-form-group">
                        <label>Message Type</label>
                        <div class="premium-input-box">
                            <span class="input-icon"><i class="fas fa-tags"></i></span>
                            <select name="type">
                                <option value="">All Types</option>
                                <option value="manual" <?= ($_GET['type'] ?? '') === 'manual' ? 'selected' : '' ?>>Manual</option>
                                <option value="welcome" <?= ($_GET['type'] ?? '') === 'welcome' ? 'selected' : '' ?>>Welcome</option>
                                <option value="recharge" <?= ($_GET['type'] ?? '') === 'recharge' ? 'selected' : '' ?>>Recharge</option>
                                <option value="alert" <?= ($_GET['type'] ?? '') === 'alert' ? 'selected' : '' ?>>Alert</option>
                            </select>
                        </div>
                    </div>

                    <div class="premium-form-group">
                        <label>Delivery Status</label>
                        <div class="premium-input-box">
                            <span class="input-icon"><i class="fas fa-circle-info"></i></span>
                            <select name="status">
                                <option value="">All Statuses</option>
                                <option value="sent" <?= ($_GET['status'] ?? '') === 'sent' ? 'selected' : '' ?>>Sent</option>
                                <option value="failed" <?= ($_GET['status'] ?? '') === 'failed' ? 'selected' : '' ?>>Failed</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <button type="submit" class="btn-premium-action" style="margin: 0; padding: 12px 24px; height: 46px; border-radius:14px;">
                            <i class="fas fa-filter"></i> Apply
                        </button>
                    </div>
                </form>
            </div>

            <!-- Table Body -->
            <div class="glass-panel-body" style="padding:0; border-top: 1px solid var(--glass-border);">
                <div class="table-scroll">
                    <table class="log-table">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Recipient</th>
                                <th>Type</th>
                                <th>Message Content</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 50px 20px;">
                                        <i class="fas fa-folder-open" style="font-size:26px; display:block; margin-bottom:12px; opacity:0.4;"></i>
                                        No SMS logs match the selected filters.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:700; font-size:13.5px; color:var(--text-main);"><?= date('d M Y', strtotime($log['sent_at'])) ?></div>
                                        <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"><?= date('h:i A', strtotime($log['sent_at'])) ?></div>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($log['recipient']) ?></strong>
                                    </td>
                                    <td>
                                        <span style="font-size: 12px; font-weight: 700; color: <?= $log['sms_type'] === 'manual' ? '#60a5fa' : ($log['sms_type'] === 'welcome' ? '#a78bfa' : ($log['sms_type'] === 'recharge' ? '#fbbf24' : '#f87171')) ?>; display:flex; align-items:center; gap:6px;">
                                            <i class="fas fa-<?= $log['sms_type'] === 'manual' ? 'envelope' : ($log['sms_type'] === 'welcome' ? 'user-plus' : ($log['sms_type'] === 'recharge' ? 'bolt' : 'clock')) ?>"></i>
                                            <?= ucfirst($log['sms_type']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 16px 20px;">
                                        <div style="max-width: 380px; white-space: normal !important; word-break: break-word; font-size: 12px; color: var(--text-muted);">
                                            <?= htmlspecialchars($log['message']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-pill <?= $log['status'] === 'sent' ? 'status-pill-approved' : 'status-pill-rejected' ?>">
                                            <?= ucfirst(htmlspecialchars($log['status'])) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="pagination-container">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>" class="pagination-link">&laquo; Prev</a>
                <?php endif; ?>

                <?php
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                for ($i = $start; $i <= $end; $i++):
                ?>
                    <a href="?page=<?= $i ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>" class="pagination-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>" class="pagination-link">Next &raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>