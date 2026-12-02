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

if (function_exists('initializeSchema')) {
    initializeSchema();
} elseif (file_exists($project_root . 'backup/includes/schema.php')) {
    require_once $project_root . 'backup/includes/schema.php';
    if (function_exists('initializeSchema')) {
        initializeSchema();
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

// Filter logic
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$sql = "SELECT d.*, r.name as router_name, r.ip_address 
        FROM router_downtimes d 
        JOIN routers r ON d.router_id = r.id 
        WHERE d.company_id = ? 
        AND DATE(d.offline_time) >= ? AND DATE(d.offline_time) <= ?
        AND (d.online_time IS NULL OR (d.duration_minutes IS NOT NULL AND d.duration_minutes >= 2))
        ORDER BY d.offline_time DESC";
$downtimes = $db->fetchAll($sql, [$company_id, $start_date, $end_date]);

// Summary stats
$total_incidents = count($downtimes);
$total_downtime = 0;
foreach ($downtimes as $d) {
    if ($d['duration_minutes']) {
        $total_downtime += $d['duration_minutes'];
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
    <title><?= htmlspecialchars($company['company_name']) ?> | Router Offline Report</title>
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
            width: fit-content;
        }
        .hs-hero-badge i {
            color: #a5b4fc !important;
        }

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
        <?php endif; ?>
    </style>
</head>
<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <!-- Header -->
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; gap: 20px; flex-wrap: wrap;">
            <div>
                <a href="index.php" class="filter-btn" style="padding: 6px 12px; font-size:12px; display:inline-flex; align-items:center; gap:6px; margin-bottom:12px;">
                    <i class="fas fa-arrow-left"></i> Back to Reports
                </a>
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Router Offline Report</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Tracking Mikrotik server stability metrics and real-time offline incidents.</p>
            </div>
            <form action="router_offline_report.php" method="GET" style="display: flex; gap: 12px; align-items: center; background: rgba(99, 102, 241, 0.04); padding: 12px; border-radius: 16px; border: 1px solid var(--glass-border); flex-wrap: wrap;">
                <div style="display:flex; flex-direction:column; gap:4px;">
                    <label style="font-size: 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">From</label>
                    <input type="date" name="start_date" value="<?= $start_date ?>" class="input-field" style="width: 135px; padding: 4px 10px; font-size: 12px; height: 34px; border-radius:8px;">
                </div>
                <div style="display:flex; flex-direction:column; gap:4px; margin:0 2px; align-self:flex-end; padding-bottom:8px;">
                    <span style="color: var(--text-muted); font-size: 12px;">to</span>
                </div>
                <div style="display:flex; flex-direction:column; gap:4px;">
                    <label style="font-size: 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">To</label>
                    <input type="date" name="end_date" value="<?= $end_date ?>" class="input-field" style="width: 135px; padding: 4px 10px; font-size: 12px; height: 34px; border-radius:8px;">
                </div>
                <div style="align-self:flex-end;">
                    <button type="submit" class="filter-btn active" style="padding: 0 16px; height: 34px; border: none; cursor: pointer; border-radius:8px;">Filter</button>
                </div>
            </form>
        </header>

        <!-- Stats Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; margin-bottom: 30px;">
            <div class="stat-card" style="border-left: 4px solid #ef4444; background: rgba(239, 68, 68, 0.03);">
                <div class="stat-title">Total Incidents</div>
                <div class="stat-value" style="color: #ef4444;"><?= $total_incidents ?></div>
                <p style="font-size: 11px; color: var(--text-muted); margin: 0;">Number of times routers went offline.</p>
            </div>
            
            <div class="stat-card" style="border-left: 4px solid #f59e0b; background: rgba(245, 158, 11, 0.03);">
                <div class="stat-title">Total Downtime</div>
                <div class="stat-value" style="color: #f59e0b;"><?= $total_downtime ?> <span style="font-size: 16px;">Min</span></div>
                <p style="font-size: 11px; color: var(--text-muted); margin: 0;">Cumulative time routers were disconnected.</p>
            </div>
        </div>

        <!-- Incidents List -->
        <div class="glass-panel-wrapper">
            <div class="glass-panel-header">
                <h3><i class="fas fa-tower-broadcast" style="color:#ef4444;"></i> Downtime Log History</h3>
            </div>
            <div style="overflow-x:auto;">
                <table class="log-table">
                    <thead>
                        <tr>
                            <th>Router / Server</th>
                            <th>Offline Time</th>
                            <th>Online Time</th>
                            <th>Downtime Duration</th>
                            <th style="text-align: right;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($downtimes)): ?>
                            <tr><td colspan="5" style="text-align: center; padding: 40px; color: var(--text-muted);">No downtime records found for the selected period. 🎉</td></tr>
                        <?php else: ?>
                            <?php foreach ($downtimes as $d): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($d['router_name']) ?></strong>
                                        <div style="font-size: 11px; color: var(--text-muted); margin-top:2px;"><i class="fas fa-network-wired" style="margin-right:4px;"></i><?= $d['ip_address'] ?></div>
                                    </td>
                                    <td style="font-weight:600; color:var(--text-muted);"><?= date("d M Y, h:i A", strtotime($d['offline_time'])) ?></td>
                                    <td style="font-weight:600;"><?= $d['online_time'] ? date("d M Y, h:i A", strtotime($d['online_time'])) : '<span style="color: #ef4444; font-weight: 700;">Still Offline</span>' ?></td>
                                    <td>
                                        <?php 
                                        if ($d['duration_minutes'] !== null) {
                                            if ($d['duration_minutes'] < 60) {
                                                echo "<strong>" . $d['duration_minutes'] . " Min</strong>";
                                            } else {
                                                $hours = floor($d['duration_minutes'] / 60);
                                                $mins = $d['duration_minutes'] % 60;
                                                echo "<strong>{$hours}h {$mins}m</strong>";
                                            }
                                        } else {
                                            // Still offline, calculate current duration
                                            $offline_ts = strtotime($d['offline_time']);
                                            $now_ts = time();
                                            $diff_mins = max(0, floor(($now_ts - $offline_ts) / 60));
                                            
                                            echo '<strong class="live-duration" style="color:#ef4444;" data-offline-time="' . $d['offline_time'] . '">';
                                            if ($diff_mins < 60) {
                                                echo $diff_mins . " Min";
                                            } else {
                                                 $hours = floor($diff_mins / 60);
                                                 $mins = $diff_mins % 60;
                                                 echo "{$hours}h {$mins}m";
                                            }
                                            echo ' (Ongoing)</strong>';
                                        }
                                        ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <?php if ($d['online_time']): ?>
                                            <span style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 4px 10px; border-radius: 8px; font-weight: 700; font-size: 11px; letter-spacing:0.5px; border: 1px solid rgba(16,185,129,0.2);">
                                                Resolved
                                            </span>
                                        <?php else: ?>
                                            <span style="background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 4px 10px; border-radius: 8px; font-weight: 700; font-size: 11px; letter-spacing:0.5px; border: 1px solid rgba(239,68,68,0.2);">
                                                Active
                                            </span>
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
        function updateLiveDurations() {
            const now = new Date();
            document.querySelectorAll('.live-duration').forEach(function(el) {
                const offlineTime = new Date(el.getAttribute('data-offline-time'));
                const diffMs = now - offlineTime;
                const diffMins = Math.floor(diffMs / 60000);
                
                let text = '';
                if (diffMins < 60) {
                    text = diffMins + " Min";
                } else {
                    const hours = Math.floor(diffMins / 60);
                    const mins = diffMins % 60;
                    text = hours + "h " + mins + "m";
                }
                el.innerHTML = text + ' (Ongoing)';
            });
        }
        
        setInterval(updateLiveDurations, 30000); // Update every 30 seconds
    </script>
</body>
</html>
