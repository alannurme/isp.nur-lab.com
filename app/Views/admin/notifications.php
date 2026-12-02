<?php
// admin/notifications.php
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
$companies = $db->fetchAll("SELECT id, company_name FROM companies WHERE status = 'active'");

// Handle Send Notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_notif'])) {
    $target = $_POST['target_company'];
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);

    if (!empty($title) && !empty($message)) {
        if ($target === 'all') {
            $db->exec("INSERT INTO notifications (sender_id, sender_role, target_role, title, message) VALUES (?, 'superadmin', 'company_admin', ?, ?)", [
                $_SESSION['admin_id'], $title, $message
            ]);
        } else {
            $db->exec("INSERT INTO notifications (sender_id, sender_role, company_id, target_role, title, message) VALUES (?, 'superadmin', ?, 'company_admin', ?, ?)", [
                $_SESSION['admin_id'], $target, $title, $message
            ]);
        }

        if (isset($_POST['send_email']) && $_POST['send_email'] == '1') {
            if ($target === 'all') {
                $admins = $db->fetchAll("SELECT u.email, u.username, c.company_name FROM users u JOIN companies c ON u.company_id = c.id WHERE u.role = 'company_admin' AND c.status = 'active'");
                foreach ($admins as $admin) {
                    if (!empty($admin['email'])) {
                        NotificationHelper::sendEmail($admin['email'], $admin['username'], $title, $message);
                    }
                }
            } else {
                $admin = $db->fetchOne("SELECT email, username FROM users WHERE company_id = ? AND role = 'company_admin'", [$target]);
                if ($admin && !empty($admin['email'])) {
                    NotificationHelper::sendEmail($admin['email'], $admin['username'], $title, $message);
                }
            }
        }

        $_SESSION['success'] = "Notification sent successfully!";
    }
    header("Location: " . (function_exists('base_url') ? base_url("admin/notifications") : "notifications.php"));
    exit;
}

// Fetch Sent Notifications
$sent_notifs = $db->fetchAll("
    SELECT n.*, c.company_name 
    FROM notifications n 
    LEFT JOIN companies c ON n.company_id = c.id 
    WHERE n.sender_role = 'superadmin' 
    ORDER BY n.created_at DESC
");

// Fetch Received Notifications (System/Staff Alerts)
$received_notifs = $db->fetchAll("
    SELECT * FROM notifications 
    WHERE target_role = 'superadmin' 
    ORDER BY created_at DESC 
    LIMIT 20
");

// Mark all as read
NotificationHelper::markAllAsRead($_SESSION['admin_id'], 'superadmin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Notifications | Super Admin</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
            --primary: #6366f1;
            --primary-glow: rgba(99, 102, 241, 0.3);
            --accent: #fbbf24;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #60a5fa;
        }

        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, h4 { font-family: 'Outfit', sans-serif; }

        /* ── Page Header ── */
        .notif-page-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 36px;
        }
        .notif-header-icon {
            width: 60px; height: 60px;
            background: linear-gradient(135deg, rgba(99,102,241,0.2), rgba(99,102,241,0.05));
            border: 1px solid rgba(99,102,241,0.3);
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            font-size: 26px; color: var(--primary);
            box-shadow: 0 0 20px rgba(99,102,241,0.15);
            animation: pulse-icon 3s ease-in-out infinite;
        }
        @keyframes pulse-icon {
            0%, 100% { box-shadow: 0 0 20px rgba(99,102,241,0.15); }
            50% { box-shadow: 0 0 35px rgba(99,102,241,0.35); }
        }
        .notif-header-text h1 {
            font-size: 28px; font-weight: 800;
            background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            margin: 0 0 4px 0;
        }
        .notif-header-text p {
            color: #64748b; font-size: 14px; margin: 0;
        }

        /* ── Stats Row ── */
        .notif-stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 30px;
        }
        .notif-stat-card {
            background: linear-gradient(135deg, rgba(20, 28, 48, 0.6) 0%, rgba(12, 18, 35, 0.8) 100%);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 18px;
            padding: 20px 22px;
            display: flex; align-items: center; gap: 16px;
            transition: all 0.3s ease;
            position: relative; overflow: hidden;
        }
        .notif-stat-card::before {
            content: ''; position: absolute;
            top: 0; left: 0; right: 0; height: 2px;
            background: linear-gradient(90deg, transparent, var(--stat-color, #6366f1), transparent);
        }
        .notif-stat-card:hover { transform: translateY(-3px); border-color: rgba(255,255,255,0.12); }
        .stat-icon-box {
            width: 46px; height: 46px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            background: var(--stat-bg, rgba(99,102,241,0.12));
            color: var(--stat-color, #6366f1);
        }
        .stat-value { font-size: 24px; font-weight: 800; color: white; line-height: 1; }
        .stat-label { font-size: 11px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 3px; }

        /* ── Two-Column Layout ── */
        .notif-main-grid {
            display: grid;
            grid-template-columns: 400px 1fr;
            gap: 24px;
            align-items: start;
        }

        /* ── Glass Card ── */
        .glass-card {
            background: linear-gradient(135deg, rgba(20, 28, 48, 0.55) 0%, rgba(12, 18, 35, 0.75) 100%);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.35);
            transition: border-color 0.3s;
        }
        .glass-card:hover { border-color: rgba(255,255,255,0.12); }

        .glass-card-header {
            padding: 20px 26px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            display: flex; align-items: center; justify-content: space-between;
            background: rgba(255,255,255,0.02);
        }
        .glass-card-header h3 {
            font-size: 16px; font-weight: 700; color: white;
            display: flex; align-items: center; gap: 10px; margin: 0;
        }
        .glass-card-header h3 i {
            width: 32px; height: 32px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px;
        }
        .glass-card-body { padding: 24px 26px; }

        /* ── Compose Form ── */
        .compose-form .form-group { margin-bottom: 18px; }
        .compose-form label {
            display: block; font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.5px;
            color: #94a3b8; margin-bottom: 8px;
        }
        .compose-form select,
        .compose-form input[type="text"],
        .compose-form textarea {
            width: 100%; padding: 12px 16px;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.09);
            border-radius: 12px; color: white;
            font-size: 14px; font-family: 'Inter', sans-serif;
            transition: all 0.2s; outline: none;
            box-sizing: border-box;
        }
        .compose-form select:focus,
        .compose-form input[type="text"]:focus,
        .compose-form textarea:focus {
            border-color: rgba(99,102,241,0.5);
            background: rgba(99,102,241,0.05);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
        }
        .compose-form textarea { min-height: 110px; resize: vertical; }
        .compose-form select option { background: #0f172a; color: white; }

        .email-toggle {
            display: flex; align-items: center; gap: 12px;
            padding: 14px 18px;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 12px; cursor: pointer;
            transition: all 0.2s;
        }
        .email-toggle:hover { background: rgba(255,255,255,0.06); border-color: rgba(99,102,241,0.3); }
        .email-toggle input { width: 16px; height: 16px; accent-color: var(--primary); margin: 0; }
        .email-toggle-text { font-size: 13px; color: #cbd5e1; font-weight: 500; }
        .email-toggle-text span { color: #60a5fa; font-weight: 700; }

        .btn-broadcast {
            width: 100%; padding: 15px;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            border: none; border-radius: 14px;
            color: white; font-size: 15px; font-weight: 700;
            cursor: pointer; font-family: 'Outfit', sans-serif;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
            box-shadow: 0 8px 20px rgba(99,102,241,0.25);
            margin-top: 20px;
        }
        .btn-broadcast:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(99,102,241,0.4);
        }
        .btn-broadcast:active { transform: translateY(0); }

        /* ── Right Panel: Tabs ── */
        .tab-switcher {
            display: flex; gap: 4px;
            background: rgba(255,255,255,0.04);
            border-radius: 12px; padding: 4px;
            margin-bottom: 20px;
        }
        .tab-btn {
            flex: 1; padding: 9px 14px;
            background: transparent; border: none;
            border-radius: 9px; color: #64748b;
            font-size: 12px; font-weight: 700;
            cursor: pointer; transition: all 0.25s;
            display: flex; align-items: center; justify-content: center; gap: 6px;
            font-family: 'Inter', sans-serif;
        }
        .tab-btn.active {
            background: rgba(99,102,241,0.15);
            color: #a5b4fc;
            border: 1px solid rgba(99,102,241,0.25);
        }
        .tab-btn:hover:not(.active) { color: #94a3b8; background: rgba(255,255,255,0.04); }
        .tab-count {
            background: rgba(99,102,241,0.25); color: #a5b4fc;
            border-radius: 20px; padding: 1px 7px; font-size: 10px;
        }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; }

        /* ── Notification Item ── */
        .notif-item {
            display: flex; gap: 14px; align-items: flex-start;
            padding: 16px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            transition: all 0.2s;
            animation: fadeSlideIn 0.4s ease both;
        }
        .notif-item:last-child { border-bottom: none; }
        @keyframes fadeSlideIn {
            from { opacity: 0; transform: translateX(-10px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        .notif-dot {
            width: 38px; height: 38px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; flex-shrink: 0; margin-top: 2px;
        }

        .notif-body { flex: 1; min-width: 0; }
        .notif-title {
            font-size: 14px; font-weight: 700; color: white;
            margin-bottom: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .notif-msg {
            font-size: 12.5px; color: #64748b; line-height: 1.5;
            display: -webkit-box; -webkit-line-clamp: 2;
            -webkit-box-orient: vertical; overflow: hidden;
        }
        .notif-meta {
            display: flex; align-items: center; gap: 8px; margin-top: 6px; flex-wrap: wrap;
        }
        .notif-time { font-size: 11px; color: #475569; }
        .notif-target-badge {
            font-size: 10px; font-weight: 700; padding: 2px 8px;
            border-radius: 20px; text-transform: uppercase; letter-spacing: 0.3px;
        }

        .empty-state {
            text-align: center; padding: 50px 20px;
        }
        .empty-icon {
            font-size: 48px; color: rgba(99,102,241,0.2);
            margin-bottom: 16px;
            animation: float 3s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }
        .empty-state h4 { color: #334155; font-size: 15px; margin: 0 0 6px; }
        .empty-state p { color: #475569; font-size: 13px; margin: 0; }

        /* ── Alert Banner ── */
        .success-banner {
            background: linear-gradient(135deg, rgba(16,185,129,0.12) 0%, rgba(16,185,129,0.06) 100%);
            border: 1px solid rgba(16,185,129,0.25);
            border-radius: 14px; padding: 15px 20px;
            display: flex; align-items: center; gap: 12px;
            margin-bottom: 24px; color: #34d399; font-weight: 600; font-size: 14px;
            animation: slideDown 0.4s ease;
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-15px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .success-banner i { font-size: 18px; }

        /* ── Scrollable list ── */
        .notif-scroll { max-height: 520px; overflow-y: auto; padding-right: 4px; }
        .notif-scroll::-webkit-scrollbar { width: 4px; }
        .notif-scroll::-webkit-scrollbar-track { background: transparent; }
        .notif-scroll::-webkit-scrollbar-thumb { background: rgba(99,102,241,0.3); border-radius: 4px; }

        @media (max-width: 1100px) {
            .notif-main-grid { grid-template-columns: 1fr; }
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
        <div class="notif-page-header">
            <div class="notif-header-icon">
                <i class="fas fa-bell"></i>
            </div>
            <div class="notif-header-text">
                <h1>Notification Center</h1>
                <p>Broadcast messages and monitor system alerts in real time</p>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="success-banner">
                <i class="fas fa-check-circle"></i>
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <!-- Stats Row -->
        <div class="notif-stats-row">
            <div class="notif-stat-card" style="--stat-color:#6366f1; --stat-bg:rgba(99,102,241,0.12);">
                <div class="stat-icon-box"><i class="fas fa-paper-plane"></i></div>
                <div>
                    <div class="stat-value"><?= count($sent_notifs) ?></div>
                    <div class="stat-label">Total Sent</div>
                </div>
            </div>
            <div class="notif-stat-card" style="--stat-color:#10b981; --stat-bg:rgba(16,185,129,0.12);">
                <div class="stat-icon-box"><i class="fas fa-building"></i></div>
                <div>
                    <div class="stat-value"><?= count($companies) ?></div>
                    <div class="stat-label">Companies</div>
                </div>
            </div>
            <div class="notif-stat-card" style="--stat-color:#f59e0b; --stat-bg:rgba(245,158,11,0.12);">
                <div class="stat-icon-box"><i class="fas fa-shield-alt"></i></div>
                <div>
                    <div class="stat-value"><?= count($received_notifs) ?></div>
                    <div class="stat-label">System Alerts</div>
                </div>
            </div>
            <div class="notif-stat-card" style="--stat-color:#60a5fa; --stat-bg:rgba(96,165,250,0.12);">
                <div class="stat-icon-box"><i class="fas fa-broadcast-tower"></i></div>
                <div>
                    <div class="stat-value"><?= count(array_filter($sent_notifs, fn($n) => !$n['company_id'])) ?></div>
                    <div class="stat-label">Broadcasts</div>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="notif-main-grid">

            <!-- ── Left: Compose Form ── -->
            <div class="glass-card">
                <div class="glass-card-header">
                    <h3>
                        <i class="fas fa-edit" style="background:rgba(99,102,241,0.15); color:#a5b4fc;"></i>
                        Compose Message
                    </h3>
                </div>
                <div class="glass-card-body">
                    <form method="POST" class="compose-form">

                        <div class="form-group">
                            <label><i class="fas fa-bullseye" style="margin-right:6px; color:#6366f1;"></i>Target Recipient</label>
                            <select name="target_company" required>
                                <option value="all">📢 All Companies (Broadcast)</option>
                                <?php foreach ($companies as $c): ?>
                                    <option value="<?= $c['id'] ?>">
                                        🏢 <?= htmlspecialchars((string)($c['company_name'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-heading" style="margin-right:6px; color:#6366f1;"></i>Notification Title</label>
                            <input type="text" name="title" placeholder="e.g. System Maintenance Notice" required>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-align-left" style="margin-right:6px; color:#6366f1;"></i>Message Body</label>
                            <textarea name="message" placeholder="Write your notification message here..." required></textarea>
                        </div>

                        <div class="form-group">
                            <label class="email-toggle">
                                <input type="checkbox" name="send_email" value="1">
                                <i class="fas fa-envelope" style="color:#60a5fa; font-size:16px;"></i>
                                <div class="email-toggle-text">
                                    Also send via <span>Email</span> to company admins
                                </div>
                            </label>
                        </div>

                        <button type="submit" name="send_notif" class="btn-broadcast">
                            <i class="fas fa-broadcast-tower"></i>
                            Send Broadcast
                        </button>
                    </form>
                </div>
            </div>

            <!-- ── Right: Tabbed Notification History ── -->
            <div class="glass-card">
                <div class="glass-card-header">
                    <h3>
                        <i class="fas fa-history" style="background:rgba(251,191,36,0.12); color:#fbbf24;"></i>
                        Activity Log
                    </h3>
                </div>
                <div class="glass-card-body">
                    <div class="tab-switcher">
                        <button class="tab-btn active" id="tab-btn-sent" onclick="switchTab('sent')">
                            <i class="fas fa-paper-plane"></i> Sent
                            <span class="tab-count"><?= count($sent_notifs) ?></span>
                        </button>
                        <button class="tab-btn" id="tab-btn-alerts" onclick="switchTab('alerts')">
                            <i class="fas fa-shield-alt"></i> System Alerts
                            <span class="tab-count"><?= count($received_notifs) ?></span>
                        </button>
                    </div>

                    <!-- Sent Tab -->
                    <div class="tab-pane active notif-scroll" id="tab-sent">
                        <?php if (empty($sent_notifs)): ?>
                            <div class="empty-state">
                                <div class="empty-icon"><i class="fas fa-paper-plane"></i></div>
                                <h4>No broadcasts yet</h4>
                                <p>Compose a message on the left to send your first notification.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($sent_notifs as $idx => $n): 
                                $is_broadcast = !$n['company_id'];
                                $target_label = $is_broadcast ? 'All Companies' : htmlspecialchars((string)($n['company_name'] ?? 'Company'));
                                $target_color = $is_broadcast ? '#6366f1' : '#10b981';
                                $target_bg = $is_broadcast ? 'rgba(99,102,241,0.15)' : 'rgba(16,185,129,0.12)';
                            ?>
                                <div class="notif-item" style="animation-delay: <?= $idx * 0.04 ?>s;">
                                    <div class="notif-dot" style="background: rgba(99,102,241,0.12); color:#a5b4fc;">
                                        <i class="fas <?= $is_broadcast ? 'fa-broadcast-tower' : 'fa-building' ?>"></i>
                                    </div>
                                    <div class="notif-body">
                                        <div class="notif-title"><?= htmlspecialchars((string)($n['title'] ?? '')) ?></div>
                                        <div class="notif-msg"><?= htmlspecialchars((string)($n['message'] ?? '')) ?></div>
                                        <div class="notif-meta">
                                            <span class="notif-target-badge" style="background:<?= $target_bg ?>; color:<?= $target_color ?>;">
                                                <?= $target_label ?>
                                            </span>
                                            <span class="notif-time">
                                                <i class="fas fa-clock" style="margin-right:4px;"></i>
                                                <?= $n['created_at'] ? date('d M Y, H:i', strtotime($n['created_at'])) : 'N/A' ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- System Alerts Tab -->
                    <div class="tab-pane notif-scroll" id="tab-alerts">
                        <?php if (empty($received_notifs)): ?>
                            <div class="empty-state">
                                <div class="empty-icon"><i class="fas fa-shield-alt"></i></div>
                                <h4>No system alerts</h4>
                                <p>System activity notifications will appear here automatically.</p>
                            </div>
                        <?php else: ?>
                            <?php
                            $type_map = [
                                'success' => ['icon' => 'fa-check-circle', 'color' => '#10b981', 'bg' => 'rgba(16,185,129,0.12)'],
                                'warning' => ['icon' => 'fa-exclamation-triangle', 'color' => '#f59e0b', 'bg' => 'rgba(245,158,11,0.12)'],
                                'danger'  => ['icon' => 'fa-times-circle', 'color' => '#ef4444', 'bg' => 'rgba(239,68,68,0.12)'],
                                'info'    => ['icon' => 'fa-info-circle', 'color' => '#60a5fa', 'bg' => 'rgba(96,165,250,0.12)'],
                            ];
                            foreach ($received_notifs as $idx => $n):
                                $t = $type_map[$n['type'] ?? 'info'] ?? $type_map['info'];
                            ?>
                                <div class="notif-item" style="animation-delay: <?= $idx * 0.04 ?>s;">
                                    <div class="notif-dot" style="background:<?= $t['bg'] ?>; color:<?= $t['color'] ?>;">
                                        <i class="fas <?= $t['icon'] ?>"></i>
                                    </div>
                                    <div class="notif-body">
                                        <div class="notif-title" style="color:<?= $t['color'] ?>;">
                                            <?= htmlspecialchars((string)($n['title'] ?? '')) ?>
                                        </div>
                                        <div class="notif-msg"><?= htmlspecialchars((string)($n['message'] ?? '')) ?></div>
                                        <div class="notif-meta">
                                            <span class="notif-target-badge" style="background:<?= $t['bg'] ?>; color:<?= $t['color'] ?>;">
                                                <?= ucfirst($n['type'] ?? 'info') ?>
                                            </span>
                                            <span class="notif-time">
                                                <i class="fas fa-clock" style="margin-right:4px;"></i>
                                                <?= $n['created_at'] ? date('d M Y, H:i', strtotime($n['created_at'])) : 'N/A' ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div><!-- /notif-main-grid -->
    </main>

    <script>
        function switchTab(tab) {
            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById('tab-' + tab).classList.add('active');
            document.getElementById('tab-btn-' + tab).classList.add('active');
        }

        // Instant Navigation Switch for Notifications Page Links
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