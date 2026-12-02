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

// Handle New Ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['open_ticket'])) {
    if (class_exists('CSRF')) {
        CSRF::verifyPost();
    }
    $subject = trim($_POST['subject'] ?? '');
    $priority = $_POST['priority'] ?? 'normal';
    $message = trim($_POST['message'] ?? '');

    if (!empty($subject) && !empty($message)) {
        $db->exec("INSERT INTO support_tickets (company_id, subject, message, priority) VALUES (?, ?, ?, ?)", [
            $company_id,
            $subject,
            $message,
            $priority
        ]);
        $_SESSION['success'] = "Support ticket opened successfully!";
        
        // --- Super Admin Notification ---
        $notif_file = $project_root . 'backup/includes/notification_helper.php';
        if (!file_exists($notif_file)) {
            $notif_file = __DIR__ . '/../../includes/notification_helper.php';
        }
        if (file_exists($notif_file)) {
            require_once $notif_file;
            if (class_exists('NotificationHelper')) {
                $lastId = $db->lastInsertId();
                NotificationHelper::create(0, 'superadmin', null, 'New Support Ticket', "New ticket #{$lastId} from company #{$company_id}: $subject", 'warning');
            }
        }
        // --- End Notification ---
    }
    if (function_exists('base_url')) {
        header("Location: " . base_url('company/support'));
    } else {
        header("Location: index.php");
    }
    exit;
}

// Fetch Company Info
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

// Fetch Tickets
$tickets = $db->fetchAll("SELECT * FROM support_tickets WHERE company_id = ? ORDER BY updated_at DESC", [$company_id]);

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
    <title>Support Tickets | <?= htmlspecialchars($company['company_name'] ?? 'ISP') ?></title>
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

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }
        .modal-body {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            padding: 30px;
            border-radius: 24px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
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
        .modal-body {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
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
        .modal-body {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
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
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Technical Helpdesk</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Create support tickets, track issues and communicate directly with Super Admins.</p>
            </div>
            <button class="filter-btn active" style="border:none; cursor:pointer; height:38px; display:inline-flex; align-items:center; gap:8px;" onclick="document.getElementById('newTicketModal').style.display='flex'">
                <i class="fas fa-plus"></i> Open New Ticket
            </button>
        </header>

        <?php if (isset($_SESSION['success'])): ?>
            <div style="padding: 12px 20px; background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2); font-weight:600; font-size:13.5px;">
                <i class="fas fa-check-circle" style="margin-right:6px;"></i><?= $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <!-- Tickets Logs Table -->
        <div class="glass-panel-wrapper">
            <div class="glass-panel-header">
                <h3><i class="fas fa-ticket" style="color:#818cf8; margin-right:8px;"></i>Support Tickets</h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="log-table">
                    <thead>
                        <tr>
                            <th>Ticket ID</th>
                            <th>Subject Info</th>
                            <th>Priority</th>
                            <th>Last Updated</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fas fa-ticket-simple" style="font-size:26px; display:block; margin-bottom:10px; opacity:0.3;"></i>
                                    You have not opened any support tickets yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tickets as $t): ?>
                                <tr>
                                    <td style="font-family: monospace; font-size:13px; font-weight:700;">#<?= $t['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($t['subject']) ?></strong></td>
                                    <td>
                                        <?php
                                        $priority_color = '#a5b4fc';
                                        if ($t['priority'] === 'urgent') $priority_color = '#ef4444';
                                        if ($t['priority'] === 'high') $priority_color = '#f59e0b';
                                        if ($t['priority'] === 'normal') $priority_color = '#3b82f6';
                                        ?>
                                        <span class="badge" style="background: rgba(255,255,255,0.05); color: <?= $priority_color ?>; font-size: 11px; padding: 3px 8px; border-radius:6px; font-weight:700; border: 1px solid rgba(255,255,255,0.08);">
                                            <?= ucfirst(htmlspecialchars($t['priority'])) ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 13px; color: var(--text-muted); font-weight:600;">
                                        <?= date('d M Y, h:i A', strtotime($t['updated_at'])) ?>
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
                                    <td style="text-align: right;">
                                        <a href="<?= base_url('company/support/view?id=' . $t['id']) ?>" class="filter-btn" style="padding:6px 12px; font-size:12px; display:inline-flex; align-items:center; gap:6px;">
                                            <i class="fas fa-comments"></i> View Conversation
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

    <!-- New Ticket Modal -->
    <div id="newTicketModal" class="modal-overlay">
        <div class="modal-body">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">
                <h3 style="font-size: 20px; font-weight: 700; margin:0;"><i class="fas fa-plus-circle" style="color:var(--primary); margin-right:8px;"></i>Open Support Ticket</h3>
                <button onclick="document.getElementById('newTicketModal').style.display='none'" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size:18px;"><i class="fas fa-times"></i></button>
            </div>
            
            <form method="POST" style="display:flex; flex-direction:column; gap:16px;">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <label style="font-size:12px; font-weight:600;">Subject</label>
                    <input type="text" name="subject" class="input-field" placeholder="Brief summary of issue" required style="border-radius:10px;">
                </div>
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <label style="font-size:12px; font-weight:600;">Priority</label>
                    <select name="priority" class="input-field" style="border-radius:10px;">
                        <option value="low">Low</option>
                        <option value="normal" selected>Normal</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <label style="font-size:12px; font-weight:600;">Message Detail</label>
                    <textarea name="message" class="input-field" style="min-height: 120px; border-radius:10px; padding:10px;" placeholder="Describe your problem in detail..." required></textarea>
                </div>
                <button type="submit" name="open_ticket" class="login-btn" style="background: var(--primary); border:none; color:white; font-weight:700; border-radius:10px; height:42px;">Create Ticket</button>
            </form>
        </div>
    </div>

    <script>
        // Close on click outside
        window.onclick = function(event) {
            const modal = document.getElementById('newTicketModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>