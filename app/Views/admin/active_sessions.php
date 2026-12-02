<?php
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
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    } elseif (file_exists(FCPATH . '../includes/db.php')) {
        require_once FCPATH . '../includes/db.php';
    }
}

$db = Database::getInstance();
$settings_rows = $db->fetchAll("SELECT * FROM settings");
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Active Admin Sessions | <?= htmlspecialchars($settings['site_name'] ?? 'NUR LAB ISP') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-dark: #0b0f19;
            --card-bg: #111827;
            --border-color: rgba(255, 255, 255, 0.08);
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --text-main: #f9fafb;
            --text-muted: #9ca3af;
            --success: #10b981;
            --danger: #ef4444;
        }

        body {
            background-color: var(--bg-dark);
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
        }

        .sessions-container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .header-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
            background: var(--card-bg);
            padding: 20px 24px;
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }

        .header-title h2 {
            margin: 0;
            font-size: 22px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-title p {
            margin: 5px 0 0 0;
            color: var(--text-muted);
            font-size: 13px;
        }

        .session-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            transition: border-color 0.2s, transform 0.2s;
        }

        .session-card:hover {
            border-color: rgba(99, 102, 241, 0.4);
        }

        .session-card.current {
            border-color: rgba(16, 185, 129, 0.5);
            background: linear-gradient(180deg, #111827 0%, rgba(16, 185, 129, 0.05) 100%);
        }

        .device-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .session-card.current .device-icon {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .session-details {
            flex-grow: 1;
        }

        .device-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
        }

        .device-name {
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
        }

        .badge-current {
            background: rgba(16, 185, 129, 0.15);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .meta-info {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            font-size: 13px;
            color: var(--text-muted);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .meta-item i {
            color: rgba(255, 255, 255, 0.4);
            font-size: 12px;
        }

        .btn-terminate {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.3);
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-terminate:hover {
            background: var(--danger);
            color: #ffffff;
            border-color: var(--danger);
        }

        .alert-box {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
    </style>
</head>
<body>

<?php
if (file_exists(APPPATH . 'Views/admin/includes/sidebar.php')) {
    include APPPATH . 'Views/admin/includes/sidebar.php';
}
?>

<div class="main-content">
    <div class="sessions-container">
        
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert-box alert-success">
                <i class="fas fa-check-circle"></i> <?= session()->getFlashdata('success') ?>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert-box alert-error">
                <i class="fas fa-exclamation-triangle"></i> <?= session()->getFlashdata('error') ?>
            </div>
        <?php endif; ?>

        <div class="header-box">
            <div class="header-title">
                <h2><i class="fas fa-desktop" style="color: var(--primary);"></i> Active Admin Sessions</h2>
                <p>Monitor all devices currently logged into the Super Admin panel with location & browser details.</p>
            </div>
            <div>
                <a href="<?= function_exists('base_url') ? base_url('admin/active-sessions') : 'active-sessions' ?>" class="btn-terminate" style="background: rgba(99,102,241,0.1); color: var(--primary); border-color: rgba(99,102,241,0.3);">
                    <i class="fas fa-sync-alt"></i> Refresh List
                </a>
            </div>
        </div>

        <?php if (empty($sessions)): ?>
            <div class="session-card" style="text-align: center; justify-content: center; padding: 40px;">
                <p style="color: var(--text-muted); margin: 0;">No active sessions recorded yet.</p>
            </div>
        <?php else: ?>
            <?php foreach ($sessions as $s): ?>
                <?php 
                    $is_current = ($s['session_id'] === ($current_sess_id ?? ''));
                    $device_type = strtolower($s['device_type'] ?? 'desktop');
                    $icon = 'fa-desktop';
                    if ($device_type === 'mobile') $icon = 'fa-mobile-alt';
                    elseif ($device_type === 'tablet') $icon = 'fa-tablet-alt';
                ?>
                <div class="session-card <?= $is_current ? 'current' : '' ?>">
                    <div class="device-icon">
                        <i class="fas <?= $icon ?>"></i>
                    </div>
                    <div class="session-details">
                        <div class="device-header">
                            <span class="device-name"><?= htmlspecialchars($s['os'] ?? 'Unknown OS') ?> &bull; <?= htmlspecialchars($s['browser'] ?? 'Browser') ?></span>
                            <?php if ($is_current): ?>
                                <span class="badge-current"><i class="fas fa-dot-circle"></i> Current Device</span>
                            <?php endif; ?>
                        </div>
                        <div class="meta-info">
                            <span class="meta-item"><i class="fas fa-user"></i> Admin: <strong><?= htmlspecialchars($s['admin_username'] ?? 'admin') ?></strong></span>
                            <span class="meta-item"><i class="fas fa-network-wired"></i> IP: <code><?= htmlspecialchars($s['ip_address'] ?? '127.0.0.1') ?></code></span>
                            <span class="meta-item"><i class="fas fa-map-marker-alt" style="color: #ef4444;"></i> <?= htmlspecialchars($s['location'] ?? 'Unknown Location') ?></span>
                            <span class="meta-item"><i class="fas fa-clock"></i> Last Active: <?= date('M d, Y H:i:s', strtotime($s['last_activity'])) ?></span>
                        </div>
                    </div>
                    <div>
                        <a href="<?= base_url('admin/active-sessions/terminate/' . $s['session_id']) ?>" 
                           onclick="return confirm('Are you sure you want to terminate this admin session?');"
                           class="btn-terminate">
                            <i class="fas fa-power-off"></i> <?= $is_current ? 'Logout' : 'Terminate' ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>
</div>

</body>
</html>
