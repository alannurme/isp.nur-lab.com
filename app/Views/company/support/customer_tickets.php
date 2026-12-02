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

if (!class_exists('Database')) {
    if (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(ROOTPATH . 'includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (!class_exists('CSRF')) {
    if (file_exists($project_root . 'backup/includes/csrf.php')) {
        require_once $project_root . 'backup/includes/csrf.php';
    } elseif (file_exists(__DIR__ . '/../../includes/csrf.php')) {
        require_once __DIR__ . '/../../includes/csrf.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

// Fetch Company Info
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

// Handle Status Update or New Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (class_exists('CSRF')) {
        CSRF::verifyPost();
    }
    
    // 1. Handle New Reply
    if (isset($_POST['add_reply'])) {
        $ticket_id = (int)$_POST['ticket_id'];
        $reply_message = trim($_POST['reply_message'] ?? '');
        $new_status = $_POST['status'] ?? '';
        
        if (!empty($reply_message)) {
            $db->exec("INSERT INTO customer_ticket_replies (ticket_id, sender_id, sender_role, sender_name, message) VALUES (?, ?, 'company_admin', ?, ?)", [
                $ticket_id,
                $_SESSION['user_id'] ?? 1,
                $company['company_name'] ?? 'ISP Admin',
                $reply_message
            ]);
            
            // Auto update status if a reply is posted
            $status_to_save = !empty($new_status) ? $new_status : 'pending';
            $db->exec("UPDATE customer_tickets SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND company_id = ?", [$status_to_save, $ticket_id, $company_id]);
            
            $_SESSION['success'] = "Reply posted successfully!";
        }
    }
    
    // 2. Handle simple Status Update (without reply)
    if (isset($_POST['update_status']) && !isset($_POST['add_reply'])) {
        $ticket_id = (int)$_POST['ticket_id'];
        $new_status = $_POST['status'];
        if (in_array($new_status, ['open', 'pending', 'closed'])) {
            $db->exec("UPDATE customer_tickets SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND company_id = ?", [$new_status, $ticket_id, $company_id]);
            $_SESSION['success'] = "Ticket status updated successfully!";
        }
    }
    
    $redirect_url = function_exists("base_url") ? base_url("company/support/customer_tickets") : "customer_tickets.php";
    if (isset($_POST['ticket_id'])) {
        $redirect_url .= "?open_id=" . (int)$_POST['ticket_id'];
    }
    header("Location: " . $redirect_url);
    exit;
}

$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_join = "";
$branch_where = "";
$branch_params = [];

if ($selected_branch_id !== null && $selected_branch_id !== '') {
    $branch_join = " LEFT JOIN users u ON t.username = u.username AND u.company_id = t.company_id ";
    $branch_where = " AND u.branch_id = ? ";
    $branch_params[] = $selected_branch_id;
}

// Fetch stats with branch filter
$stats_sql = "
    SELECT COUNT(*) as total_tickets, 
           SUM(CASE WHEN t.status = 'open' THEN 1 ELSE 0 END) as open_tickets,
           SUM(CASE WHEN t.status = 'pending' THEN 1 ELSE 0 END) as pending_tickets,
           SUM(CASE WHEN t.status = 'closed' THEN 1 ELSE 0 END) as closed_tickets 
    FROM customer_tickets t
    {$branch_join}
    WHERE t.company_id = ? {$branch_where}
";
$stats_params = array_merge([$company_id], $branch_params);
$stats = $db->fetchOne($stats_sql, $stats_params);

$total_tickets = (int)($stats['total_tickets'] ?? 0);
$open_tickets = (int)($stats['open_tickets'] ?? 0);
$pending_tickets = (int)($stats['pending_tickets'] ?? 0);
$closed_tickets = (int)($stats['closed_tickets'] ?? 0);

// Get active filter
$filter = $_GET['filter'] ?? 'all';
$valid_filters = ['all', 'open', 'pending', 'closed'];
if (!in_array($filter, $valid_filters)) {
    $filter = 'all';
}

// Fetch Customer Tickets based on filter
$ticket_where = "";
$ticket_params = array_merge([$company_id], $branch_params);
if ($filter !== 'all') {
    $ticket_where = " AND t.status = ? ";
    $ticket_params[] = $filter;
}

$tickets_sql = "SELECT t.* FROM customer_tickets t {$branch_join} WHERE t.company_id = ? {$branch_where} {$ticket_where} ORDER BY t.updated_at DESC";
$tickets = $db->fetchAll($tickets_sql, $ticket_params);

// Check if we need to auto-open a ticket modal on load
$auto_open_id = $_GET['open_id'] ?? 0;
$auto_open_replies = [];
$auto_open_ticket = null;
if ($auto_open_id > 0) {
    $auto_open_ticket = $db->fetchOne("SELECT * FROM customer_tickets WHERE id = ? AND company_id = ?", [$auto_open_id, $company_id]);
    if ($auto_open_ticket) {
        $auto_open_replies = $db->fetchAll("SELECT * FROM customer_ticket_replies WHERE ticket_id = ? ORDER BY created_at ASC", [$auto_open_id]);
    }
}

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Complaints | <?= htmlspecialchars($company['company_name'] ?? 'ISP') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../includes/favicon.php')) {
        include __DIR__ . '/../../includes/favicon.php';
    }
    ?>
    <style>
        /* ── Filter Buttons ── */
        .filter-btn {
            padding: 8px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            background: rgba(15, 23, 42, 0.3);
            border: 1px solid var(--glass-border);
            transition: all 0.2s;
        }
        .filter-btn.active,
        .filter-btn:hover {
            background: var(--primary);
            color: white !important;
            border-color: var(--primary);
        }

        /* ── Glass Wrapper ── */
        .glass-panel-wrapper {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            margin-bottom: 24px;
        }
        .glass-panel-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .glass-panel-header h3 {
            font-size: 16px;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        /* ── Logs Table ── */
        .log-table {
            width: 100%;
            border-collapse: collapse;
        }
        .log-table thead th {
            padding: 14px 20px;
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
            padding: 14px 20px;
            font-size: 13.5px;
            color: #cbd5e1;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            transition: transform 0.25s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .stat-title {
            font-size: 12px;
            font-weight: 700;
            color: #a5b4fc;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .stat-value {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #fff;
        }

        /* Chat Modal Interface */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(10px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content-chat {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            width: 90%;
            max-width: 680px;
            height: 85vh;
            max-height: 720px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 30px 60px rgba(0,0,0,0.4);
            overflow: hidden;
        }
        .chat-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .chat-history {
            flex: 1;
            padding: 24px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 16px;
            scrollbar-width: thin;
        }
        .chat-msg {
            max-width: 80%;
            padding: 12px 18px;
            border-radius: 16px;
            font-size: 14px;
            line-height: 1.5;
            position: relative;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }
        .chat-msg-customer {
            background: rgba(255,255,255,0.03);
            color: var(--text-main);
            align-self: flex-start;
            border-bottom-left-radius: 2px;
            border: 1px solid var(--glass-border);
        }
        .chat-msg-admin {
            background: rgba(99, 102, 241, 0.1);
            color: var(--text-main);
            align-self: flex-end;
            border-bottom-right-radius: 2px;
            border: 1px solid rgba(99, 102, 241, 0.2);
        }
        .chat-meta {
            font-size: 10px;
            color: var(--text-muted);
            margin-top: 6px;
            display: flex;
            justify-content: space-between;
            gap: 15px;
        }
        .chat-input-area {
            padding: 20px 24px;
            border-top: 1px solid var(--glass-border);
        }
        .reply-textarea {
            width: 100%;
            background: rgba(15, 23, 42, 0.2);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            color: var(--text-main);
            padding: 14px;
            font-size: 13px;
            resize: none;
            outline: none;
            margin-bottom: 12px;
            transition: all 0.2s ease;
        }
        .reply-textarea:focus {
            border-color: var(--primary);
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .filter-btn {
            background: #ffffff !important;
            border: 1px solid rgba(99, 102, 241, 0.2) !important;
            color: #64748b !important;
        }
        .filter-btn.active, .filter-btn:hover {
            background: var(--primary) !important;
            color: white !important;
        }
        .glass-panel-wrapper {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .glass-panel-header {
            background: #fafafa !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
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
        .stat-card {
            background: #ffffff !important;
            border: 1px solid rgba(99, 102, 241, 0.15) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03) !important;
        }
        .stat-title {
            color: #4f46e5 !important;
        }
        .stat-value {
            color: #0f172a !important;
        }
        .modal-content-chat {
            background: #ffffff !important;
            border: 1px solid rgba(0,0,0,0.1) !important;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1) !important;
        }
        .chat-header {
            background: #fafafa !important;
            border-bottom: 1px solid rgba(0,0,0,0.06) !important;
            color: #0f172a !important;
        }
        .chat-history {
            background: #f8fafc !important;
        }
        .chat-msg-customer {
            background: #ffffff !important;
            border: 1px solid rgba(0,0,0,0.08) !important;
            color: #334155 !important;
        }
        .chat-msg-admin {
            background: rgba(99, 102, 241, 0.08) !important;
            border: 1px solid rgba(99, 102, 241, 0.15) !important;
            color: #1e1b4b !important;
        }
        .chat-input-area {
            background: #fafafa !important;
            border-top: 1px solid rgba(0,0,0,0.06) !important;
        }
        .reply-textarea {
            background: #ffffff !important;
            border: 1px solid rgba(0,0,0,0.15) !important;
            color: #0f172a !important;
        }
        .input-field {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        <?php else: ?>
        .filter-btn {
            color: var(--text-muted) !important;
            background: rgba(15, 23, 42, 0.3) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .filter-btn.active, .filter-btn:hover {
            background: var(--primary) !important;
            color: white !important;
        }
        .glass-panel-wrapper {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .glass-panel-header {
            background: #0f172a !important;
            border-bottom: 1px solid var(--glass-border) !important;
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
        .stat-card {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .stat-title {
            color: #a5b4fc !important;
        }
        .stat-value {
            color: #ffffff !important;
        }
        .modal-content-chat {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .chat-header {
            background: #0f172a !important;
            border-bottom: 1px solid var(--glass-border) !important;
        }
        .chat-history {
            background: #080c14 !important;
        }
        .chat-msg-customer {
            background: rgba(255,255,255,0.03) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .chat-msg-admin {
            background: rgba(99, 102, 241, 0.15) !important;
            border: 1px solid rgba(99, 102, 241, 0.25) !important;
        }
        .chat-input-area {
            background: rgba(30, 41, 59, 0.4) !important;
            border-top: 1px solid var(--glass-border) !important;
        }
        .reply-textarea {
            background: rgba(15, 23, 42, 0.7) !important;
            border: 1px solid rgba(255,255,255,0.12) !important;
        }
        <?php endif; ?>
    </style>
</head>
<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (!file_exists($side_file)) {
        $side_file = $project_root . 'backup/company/includes/sidebar.php';
    }
    if (!file_exists($side_file)) {
        $side_file = __DIR__ . '/../includes/sidebar.php';
    }
    if (file_exists($side_file)) {
        include $side_file;
    }
    ?>

    <main class="main-content">
        <!-- Header -->
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; gap: 20px; flex-wrap: wrap;">
            <div>
                <h1 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Client Complaints</h1>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Troubleshoot network and connection queries raised by customers</p>
            </div>
        </header>

        <?php if (isset($_SESSION['success'])): ?>
            <div style="padding: 12px 20px; background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2); font-weight:600; font-size:13.5px;">
                <i class="fas fa-check-circle" style="margin-right:6px;"></i><?= $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 24px; margin-bottom: 30px;">
            <div class="stat-card" style="border-left: 4px solid #6366f1;">
                <div class="stat-title">Total Tickets</div>
                <div class="stat-value" style="color: #6366f1;"><?= $total_tickets ?></div>
            </div>
            <div class="stat-card" style="border-left: 4px solid #ef4444;">
                <div class="stat-title">Open</div>
                <div class="stat-value" style="color: #ef4444;"><?= $open_tickets ?></div>
            </div>
            <div class="stat-card" style="border-left: 4px solid #f59e0b;">
                <div class="stat-title">Pending</div>
                <div class="stat-value" style="color: #f59e0b;"><?= $pending_tickets ?></div>
            </div>
            <div class="stat-card" style="border-left: 4px solid #10b981;">
                <div class="stat-title">Resolved</div>
                <div class="stat-value" style="color: #10b981;"><?= $closed_tickets ?></div>
            </div>
        </div>

        <!-- Filter Tab Bar -->
        <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 25px;">
            <a href="<?= base_url('company/support/customer_tickets?filter=all') ?>" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">All Tickets</a>
            <a href="<?= base_url('company/support/customer_tickets?filter=open') ?>" class="filter-btn <?= $filter === 'open' ? 'active' : '' ?>">Open</a>
            <a href="<?= base_url('company/support/customer_tickets?filter=pending') ?>" class="filter-btn <?= $filter === 'pending' ? 'active' : '' ?>">Pending</a>
            <a href="<?= base_url('company/support/customer_tickets?filter=closed') ?>" class="filter-btn <?= $filter === 'closed' ? 'active' : '' ?>">Resolved</a>
        </div>

        <!-- Complaint List Table -->
        <div class="glass-panel-wrapper">
            <div class="glass-panel-header">
                <h3><i class="fas fa-list-check" style="color:#818cf8; margin-right:8px;"></i>Complaints List</h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="log-table">
                    <thead>
                        <tr>
                            <th>Ticket ID</th>
                            <th>Customer</th>
                            <th>Subject</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Last Update</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fas fa-circle-question" style="font-size:26px; display:block; margin-bottom:10px; opacity:0.3;"></i>
                                    No complaints matching this filter.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tickets as $t): ?>
                                <tr>
                                    <td style="font-family: monospace; font-size:13px; font-weight:700;">#<?= $t['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($t['customer_username']) ?></strong></td>
                                    <td><?= htmlspecialchars($t['subject']) ?></td>
                                    <td>
                                        <?php
                                        $priority_color = '#cbd5e1';
                                        if ($t['priority'] === 'urgent') $priority_color = '#ef4444';
                                        if ($t['priority'] === 'high') $priority_color = '#f59e0b';
                                        if ($t['priority'] === 'normal') $priority_color = '#3b82f6';
                                        ?>
                                        <span class="badge" style="background: rgba(255,255,255,0.05); color: <?= $priority_color ?>; font-size: 11px; padding: 3px 8px; border-radius:6px; font-weight:700; border: 1px solid rgba(255,255,255,0.08);">
                                            <?= ucfirst(htmlspecialchars($t['priority'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $badge_style = 'background: rgba(16, 185, 129, 0.1); color: #10b981; border:1px solid rgba(16,185,129,0.2);';
                                        if ($t['status'] === 'closed') {
                                            $badge_style = 'background: rgba(148, 163, 184, 0.1); color: #94a3b8; border:1px solid rgba(148,163,184,0.2);';
                                        } elseif ($t['status'] === 'pending') {
                                            $badge_style = 'background: rgba(245, 158, 11, 0.1); color: #f59e0b; border:1px solid rgba(245,158,11,0.2);';
                                        }
                                        ?>
                                        <span style="padding: 4px 10px; border-radius: 8px; font-weight: 700; font-size: 11px; letter-spacing:0.5px; <?= $badge_style ?>">
                                            <?= ucfirst(htmlspecialchars($t['status'])) ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 13px; color: var(--text-muted); font-weight:600;">
                                        <?= date('d M Y, h:i A', strtotime($t['updated_at'])) ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <a href="<?= base_url('company/support/customer_tickets?open_id=' . $t['id'] . '&filter=' . $filter) ?>" class="filter-btn active" style="padding:6px 12px; font-size:12px; display:inline-flex; align-items:center; gap:6px;">
                                            <i class="fas fa-comments"></i> View Thread
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Live Helpdesk / Chat Thread Modal -->
    <?php if ($auto_open_ticket): ?>
    <div class="modal active" id="complaintModal">
        <div class="modal-content-chat">
            <!-- Header -->
            <div class="chat-header">
                <div>
                    <h3 style="margin: 0; font-size:16px;">Complaint #<?= $auto_open_ticket['id'] ?></h3>
                    <p style="margin: 4px 0 0 0; font-size: 11px; color: var(--text-muted);">
                        Subject: <strong><?= htmlspecialchars($auto_open_ticket['subject']) ?></strong> | Priority: <span style="text-transform: uppercase; font-weight:700; color:#ff8a65;"><?= $auto_open_ticket['priority'] ?></span>
                    </p>
                </div>
                <a href="<?= base_url('company/support/customer_tickets?filter=' . $filter) ?>" style="background:none; border:none; color:var(--text-muted); font-size:24px; cursor:pointer; text-decoration:none;">&times;</a>
            </div>
            
            <!-- Chat History -->
            <div class="chat-history">
                <!-- Original Customer Message -->
                <div class="chat-msg chat-msg-customer">
                    <div style="font-weight: 700; color: #38bdf8; font-size:12px; margin-bottom:4px;"><?= htmlspecialchars($auto_open_ticket['customer_username']) ?></div>
                    <div><?= htmlspecialchars($auto_open_ticket['message']) ?></div>
                    <div class="chat-meta">
                        <span>Original Complaint</span>
                        <span><?= date('d M Y, h:i A', strtotime($auto_open_ticket['created_at'])) ?></span>
                    </div>
                </div>

                <!-- Ticket Replies -->
                <?php foreach ($auto_open_replies as $rep): ?>
                    <div class="chat-msg <?= $rep['sender_role'] === 'customer' ? 'chat-msg-customer' : 'chat-msg-admin' ?>">
                        <div style="font-weight: 700; color: <?= $rep['sender_role'] === 'customer' ? '#38bdf8' : '#818cf8' ?>; font-size:12px; margin-bottom:4px;"><?= htmlspecialchars($rep['sender_name']) ?></div>
                        <div><?= htmlspecialchars($rep['message']) ?></div>
                        <div class="chat-meta">
                            <span><?= ucfirst($rep['sender_role']) ?></span>
                            <span><?= date('d M Y, h:i A', strtotime($rep['created_at'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Chat Reply Form -->
            <div class="chat-input-area">
                <form action="<?= base_url('company/support/customer_tickets') ?>" method="POST" style="margin:0; display:flex; flex-direction:column;">
                    <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                    <input type="hidden" name="add_reply" value="1">
                    <input type="hidden" name="ticket_id" value="<?= $auto_open_ticket['id'] ?>">
                    
                    <textarea name="reply_message" class="reply-textarea" rows="3" placeholder="Write a response to the customer..." required></textarea>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap:wrap; gap:10px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <label style="font-size: 12px; color: var(--text-muted);">Set Status:</label>
                            <select name="status" class="input-field" style="width: auto; padding: 4px 10px; margin: 0; font-size: 12px; border-radius:8px; height:34px;">
                                <option value="open" <?= $auto_open_ticket['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                                <option value="pending" <?= $auto_open_ticket['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="closed" <?= $auto_open_ticket['status'] === 'closed' ? 'selected' : '' ?>>Closed / Resolved</option>
                            </select>
                        </div>
                        <button type="submit" class="filter-btn active" style="border:none; cursor:pointer; padding: 8px 24px; font-size: 13px; font-weight:700; height: auto; margin: 0;">Send Reply</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

</body>
</html>