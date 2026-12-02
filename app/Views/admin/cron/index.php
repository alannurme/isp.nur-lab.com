<?php
// app/Views/admin/cron/index.php
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';

// Include sidebar safely
$admin_sidebar_file = APPPATH . 'Views/admin/includes/sidebar.php';
if (!file_exists($admin_sidebar_file)) {
    $admin_sidebar_file = $project_root . 'backup/admin/includes/sidebar.php';
}
if (!file_exists($admin_sidebar_file)) {
    $admin_sidebar_file = __DIR__ . '/../includes/sidebar.php';
}

// System Status based on fastest-running job
$sys_color = '#94a3b8'; $sys_label = 'INACTIVE'; $sys_icon = 'fa-circle';
$sys_time_text = 'Never';
if (!empty($last_run_status) && !empty($last_run_status['run_at'])) {
    $sys_ts   = strtotime($last_run_status['run_at']);
    $sys_diff = function_exists('ntp_time') ? (ntp_time() - $sys_ts) : (time() - $sys_ts);
    $sys_time_text = function_exists('ntp_date') ? ntp_date('d M, h:i A', $sys_ts) : date('d M, h:i A', $sys_ts);
    if ($sys_diff < 400) {
        $sys_color = '#10b981'; $sys_label = 'ACTIVE (Running)'; $sys_icon = 'fa-check-circle';
    } elseif ($sys_diff < 700) {
        $sys_color = '#f59e0b'; $sys_label = 'RUNNING SLOW'; $sys_icon = 'fa-exclamation-triangle';
    } else {
        $sys_color = '#ef4444'; $sys_label = 'STOPPED / ERROR'; $sys_icon = 'fa-times-circle';
    }
}

// SSH Crontab Status — check most recently run job from cron_job_logs
$master_color = '#94a3b8'; $master_label = 'INACTIVE'; $master_icon = 'fa-circle';
$master_time_text = 'Never';
if (!empty($last_any_run) && !empty($last_any_run['run_at'])) {
    $mts   = strtotime($last_any_run['run_at']);
    $mdiff = function_exists('ntp_time') ? (ntp_time() - $mts) : (time() - $mts);
    $master_time_text = function_exists('ntp_date') ? ntp_date('d M, h:i A', $mts) : date('d M, h:i A', $mts);
    if ($mdiff < 400) {
        $master_color = '#10b981'; $master_label = 'ACTIVE (Running)'; $master_icon = 'fa-check-circle';
    } elseif ($mdiff < 700) {
        $master_color = '#f59e0b'; $master_label = 'RUNNING SLOW'; $master_icon = 'fa-exclamation-triangle';
    } else {
        $master_color = '#ef4444'; $master_label = 'STOPPED / ERROR'; $master_icon = 'fa-times-circle';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cron Job Management | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    } elseif (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    }
    ?>
    <style>
        * {
            box-sizing: border-box;
        }
        
        .cron-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 24px;
            margin-bottom: 30px;
        }

        .cron-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 15px 35px -10px rgba(0, 0, 0, 0.4);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
            position: relative;
        }

        .cron-card:hover {
            border-color: rgba(99, 102, 241, 0.4);
            transform: translateY(-4px);
            box-shadow: 0 20px 45px -12px rgba(0, 0, 0, 0.6);
            background: rgba(30, 41, 59, 0.85);
        }

        .cron-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 16px;
        }

        .cron-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            box-shadow: 0 8px 20px -6px rgba(0,0,0,0.5);
            flex-shrink: 0;
        }

        .cron-info {
            flex: 1;
            min-width: 0;
        }

        .cron-title {
            font-size: 16px;
            font-weight: 700;
            color: #f8fafc;
            margin: 0 0 6px 0;
            line-height: 1.3;
        }

        .cron-schedule {
            font-size: 12px;
            color: #94a3b8;
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }

        .cron-description {
            font-size: 13px;
            line-height: 1.6;
            color: #cbd5e1;
            margin-bottom: 20px;
            flex-grow: 1;
        }

        .cron-status {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            gap: 12px;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-success {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .status-error {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .status-warning {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .status-unknown {
            background: rgba(148, 163, 184, 0.1);
            color: #94a3b8;
        }

        .test-btn {
            padding: 6px 14px;
            background: rgba(99, 102, 241, 0.1);
            color: #6366f1;
            border: 1px solid rgba(99, 102, 241, 0.2);
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .test-btn:hover {
            background: #6366f1;
            color: white;
        }

        .setup-box {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
            border: 1px solid rgba(99, 102, 241, 0.2);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 30px;
        }

        .download-btn {
            background: #6366f1;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .download-btn:hover {
            background: #4f46e5;
            transform: translateY(-2px);
        }

        .test-output-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            padding: 20px;
        }

        .test-output-content {
            background: #1e293b;
            border-radius: 12px;
            max-width: 700px;
            width: 100%;
            max-height: 80vh;
            overflow: auto;
            padding: 24px;
        }

        .output-text {
            background: #0c1220;
            padding: 16px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            white-space: pre-wrap;
            color: #10b981;
            max-height: 400px;
            overflow-y: auto;
        }

        @media (max-width: 768px) {
            .cron-grid {
                grid-template-columns: 1fr;
            }
            
            .cron-card {
                min-width: 0;
                padding: 16px;
            }
            
            .cron-info {
                min-width: 0;
            }
            
            .setup-box .windows-grid {
                grid-template-columns: 1fr !important;
            }
            
            .setup-box .windows-grid > div:last-child {
                border-left: none !important;
                padding-left: 0 !important;
                margin-top: 20px;
            }
            
            .setup-box .cpanel-grid > div {
                padding: 12px !important;
            }
            
            .cron-header {
                flex-wrap: wrap;
            }
            
            .cron-icon {
                width: 40px;
                height: 40px;
                font-size: 16px;
                flex-shrink: 0;
            }
            
            .cron-title {
                word-break: break-word;
            }
            
            .cron-status {
                flex-direction: column;
                gap: 12px;
                align-items: stretch;
            }
            .test-btn, .download-btn {
                width: 100% !important;
                text-align: center !important;
                justify-content: center !important;
            }
            .main-content header {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 15px !important;
            }
            .setup-box .cpanel-grid {
                grid-template-columns: 1fr !important;
                gap: 12px !important;
            }
            /* Command Box Responsive */
            .setup-box div[style*="display: flex; align-items: center; gap: 10px"], 
            .setup-box div[style*="display: flex; align-items: center; gap: 10px"],
            .setup-box div[style*="display: flex; justify-content: space-between"] {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 8px !important;
            }
            .setup-box code {
                word-break: break-all !important;
                white-space: pre-wrap !important;
                overflow-x: hidden !important;
                width: 100% !important;
                display: block !important;
                font-size: 10px !important;
            }
            .setup-box .test-btn {
                width: 100% !important;
                padding: 10px !important;
                text-align: center !important;
                justify-content: center !important;
            }
            .setup-box {
                padding: 15px !important;
            }
            .main-content {
                padding: 16px !important;
            }
            .main-content header h2 {
                font-size: 20px !important;
            }
        }
    </style>
</head>

<body>
    <?php
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    }
    ?>

    <main class="main-content">
        <header style="margin-bottom: 30px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700;">System Cron Jobs</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Automated tasks for system maintenance and user
                    management.</p>
            </div>
        </header>

        <?php
        $dynamic_root = str_replace('\\', '/', rtrim(defined('ROOTPATH') ? ROOTPATH : $project_root, '/\\'));
        $master_cmd = "nice -n 10 /usr/bin/php {$dynamic_root}/cron/master_cron.php";
        ?>
        <div class="setup-box" style="background: linear-gradient(135deg, rgba(245,158,11,0.08) 0%, rgba(234,88,12,0.08) 100%); border-color: rgba(245,158,11,0.25); margin-bottom: 20px; position:relative; overflow:hidden;">
            <!-- Decorative glow -->
            <div style="position:absolute;top:-40px;right:-40px;width:160px;height:160px;background:radial-gradient(circle,rgba(245,158,11,0.12) 0%,transparent 70%);pointer-events:none;"></div>

            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
                <h3 style="margin:0; display:flex; align-items:center; gap:10px; font-size:16px;">
                    <span style="width:36px;height:36px;background:linear-gradient(135deg,#f59e0b,#ea580c);border-radius:8px;display:flex;align-items:center;justify-content:center;">
                        <i class="fab fa-ubuntu" style="color:white;font-size:16px;"></i>
                    </span>
                    Ubuntu / Linux — Master Cron Setup
                </h3>
                <span style="font-size:11px;color:#f59e0b;background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.3);padding:4px 12px;border-radius:20px;font-weight:600;">
                    ⚡ Recommended — 5 Minute Cycle
                </span>
            </div>

            <p style="color:#94a3b8; font-size:13px; margin-bottom:16px; line-height:1.6;">
                aaPanel-এ প্রতি <strong style="color:#f59e0b;">৫ মিনিট পর পর</strong> রান করার জন্য নিচে দেওয়া সিঙ্গেল কমান্ডটি সেট করুন।
                মাস্টার ক্রন ব্যাকগ্রাউন্ডে ৫ মিনিট পর্যন্ত লুপে থাকবে এবং ১ মিনিটের কাজগুলো (Router Health ও Traffic Sync) প্রতি ৬০ সেকেন্ড পর পর চালু করবে।
                এতে ডাটা সম্পূর্ণ রিয়েলটাইমে থাকবে কিন্তু সিপিইউ ওভারলোড হবে না।
            </p>

            <!-- Features row -->
            <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(160px,1fr)); gap:8px; margin-bottom:16px;">
                <?php foreach ([
                    ['fa-stream',           '#10b981', 'Sequential Loop'],
                    ['fa-clock',            '#6366f1', '1-Min Internal Runs'],
                    ['fa-thermometer-half', '#f59e0b', 'nice -n 10 CPU'],
                    ['fa-lock',             '#ec4899', 'Flock Protected'],
                ] as $f): ?>
                <div style="background:rgba(0,0,0,0.25);border:1px solid rgba(255,255,255,0.06);border-radius:8px;padding:8px 10px;display:flex;align-items:center;gap:8px;">
                    <i class="fas <?= $f[0] ?>" style="color:<?= $f[1] ?>;font-size:13px;"></i>
                    <span style="font-size:12px;color:#cbd5e1;font-weight:600;"><?= $f[2] ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Command box -->
            <div style="background:rgba(0,0,0,0.4);border:1px solid rgba(245,158,11,0.2);border-left:4px solid #f59e0b;border-radius:8px;padding:14px 16px;display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                <i class="fas fa-terminal" style="color:#f59e0b;font-size:13px;flex-shrink:0;"></i>
                <code id="master-cmd-line" style="flex:1;font-family:monospace;font-size:12px;color:#f59e0b;word-break:break-all;user-select:all;cursor:text;"><?= htmlspecialchars($master_cmd) ?></code>
                <button onclick="copyCronCard('master-cmd-line', this)" style="flex-shrink:0;background:rgba(245,158,11,0.1);color:#f59e0b;border:1px solid rgba(245,158,11,0.3);border-radius:6px;padding:6px 12px;cursor:pointer;font-size:11px;font-weight:600;display:flex;align-items:center;gap:6px;transition:all .2s;white-space:nowrap;" onmouseover="this.style.background='rgba(245,158,11,0.25)'" onmouseout="this.style.background='rgba(245,158,11,0.1)'">
                    <i class="fas fa-copy"></i> Copy
                </button>
            </div>

            <!-- How to steps -->
            <div style="font-size:12px;color:#64748b;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <span style="background:rgba(245,158,11,0.1);color:#f59e0b;padding:2px 8px;border-radius:4px;font-weight:700;">aaPanel Setup:</span>
                <span>① Task Type: <strong style="color:#cbd5e1;">Shell Script</strong></span>
                <span>② Cycle: <strong style="color:#cbd5e1;">N Minutes (5 Minutes)</strong></span>
                <span>③ Script Content: <strong style="color:#cbd5e1;">উপরের কমান্ডটি পেস্ট করুন</strong></span>
            </div>
        </div>

        <!-- Windows / XAMPP Setup Box -->
        <div class="setup-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.1) 100%); border-color: rgba(16, 185, 129, 0.2); margin-bottom: 25px;">
            <h3 style="margin: 0 0 12px 0; display: flex; align-items: center; gap: 10px;">
                <i class="fab fa-windows" style="color: #10b981;"></i> Windows / XAMPP Server Setup
            </h3>
            <p style="color: #cbd5e1; margin-bottom: 16px; font-size: 14px;">
                Since you are running on Windows, use <strong>Task Scheduler</strong> to ensure 24/7 monitoring even when you are logged out.
            </p>

            <?php if (!empty($win_cron_message)): ?>
                <div style="padding: 10px 15px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; font-weight: 600; background: <?= $win_cron_msg_type === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)' ?>; color: <?= $win_cron_msg_type === 'success' ? '#10b981' : '#ef4444' ?>; border: 1px solid <?= $win_cron_msg_type === 'success' ? 'rgba(16, 185, 129, 0.2)' : 'rgba(239, 68, 68, 0.2)' ?>;">
                    <i class="fas <?= $win_cron_msg_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i> <?= htmlspecialchars($win_cron_message) ?>
                </div>
            <?php endif; ?>

            <!-- Windows Start/Stop Controller -->
            <div style="background: rgba(0,0,0,0.2); padding: 15px; border-radius: 10px; border: 1px solid rgba(16, 185, 129, 0.2); margin-bottom: 15px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <strong style="color: #60a5fa; font-size: 13px;">LOCAL TASK SCHEDULER STATUS:</strong>
                        <div style="font-size: 12px; color: #cbd5e1; margin-top: 4px;">
                            Task Name: <code style="color: #fff; background: rgba(0,0,0,0.3); padding: 2px 6px; border-radius: 4px;"><?= htmlspecialchars($win_cron_task_name) ?></code>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <?php if ($win_cron_status === 'RUNNING'): ?>
                            <span style="font-size: 11px; font-weight: 700; color: #10b981; background: rgba(16,185,129,0.1); padding: 6px 12px; border-radius: 20px; border: 1px solid rgba(16,185,129,0.3);">
                                <i class="fas fa-check-circle"></i> ACTIVE / RUNNING
                            </span>
                            <a href="<?= base_url('admin/cron?action=toggle_win_cron&state=disable') ?>" class="test-btn" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border-color: rgba(239, 68, 68, 0.3); text-decoration: none;">
                                <i class="fas fa-stop"></i> Stop Cron
                            </a>
                        <?php elseif ($win_cron_status === 'DISABLED'): ?>
                            <span style="font-size: 11px; font-weight: 700; color: #ef4444; background: rgba(239,68,68,0.1); padding: 6px 12px; border-radius: 20px; border: 1px solid rgba(239,68,68,0.3);">
                                <i class="fas fa-times-circle"></i> STOPPED / DISABLED
                            </span>
                            <a href="<?= base_url('admin/cron?action=toggle_win_cron&state=enable') ?>" class="test-btn" style="background: rgba(16, 185, 129, 0.1); color: #10b981; border-color: rgba(16, 185, 129, 0.3); text-decoration: none;">
                                <i class="fas fa-play"></i> Start Cron
                            </a>
                        <?php else: ?>
                            <span style="font-size: 11px; font-weight: 700; color: #f59e0b; background: rgba(245,158,11,0.1); padding: 6px 12px; border-radius: 20px; border: 1px solid rgba(245,158,11,0.3);">
                                <i class="fas fa-exclamation-triangle"></i> NOT FOUND / NOT INSTALLED
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div style="background: rgba(0,0,0,0.3); padding: 20px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.05);">
                <p style="font-size: 13px; color: #e2e8f0; margin-bottom: 12px;">Run this command in <strong>PowerShell as Administrator</strong> to create the task automatically:</p>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <code style="flex: 1; font-size: 11px; color: #34d399; word-break: break-all; background: #000; padding: 12px; border-radius: 6px; border: 1px solid #1e293b;" id="win-cmd-auto">schtasks /create /sc minute /mo 1 /tn "MasterCron" /tr "\"<?= str_replace('\\', '\\\\', $php_binary) ?>\" \"<?= str_replace('\\', '\\\\', $project_root . '\cron\master_cron.php') ?>\"" /f</code>
                    <button onclick="copyToClipboard('win-cmd-auto', this)" class="test-btn" style="white-space: nowrap; background: rgba(16, 185, 129, 0.1); color: #10b981; border-color: rgba(16, 185, 129, 0.3);">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Cron Status Header -->
        <div style="display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap;">
            <!-- System Status -->
            <div style="flex:1; min-width:200px; background:rgba(15,23,42,0.6); border:1px solid rgba(255,255,255,0.08); border-radius:10px; padding:14px 16px; display:flex; align-items:center; justify-content:space-between;">
                <div>
                    <div style="font-size:10px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:.5px; margin-bottom:4px;">System Status</div>
                    <div style="font-size:11px; color:#94a3b8;">Last Successful Run: <span style="color:#e2e8f0;"><?= $sys_time_text ?></span></div>
                </div>
                <span style="font-size:11px; font-weight:700; color:<?= $sys_color ?>; background:<?= $sys_color ?>18; border:1px solid <?= $sys_color ?>40; padding:5px 12px; border-radius:20px; display:flex; align-items:center; gap:6px; white-space:nowrap;">
                    <i class="fas <?= $sys_icon ?>"></i> <?= $sys_label ?>
                </span>
            </div>
            <!-- SSH Crontab Status -->
            <div style="flex:1; min-width:200px; background:rgba(15,23,42,0.6); border:1px solid rgba(255,255,255,0.08); border-radius:10px; padding:14px 16px; display:flex; align-items:center; justify-content:space-between;">
                <div>
                    <div style="font-size:10px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:.5px; margin-bottom:4px;">SSH Crontab Status</div>
                    <div style="font-size:11px; color:#94a3b8;">Last Activity: <span style="color:#e2e8f0;"><?= $master_time_text ?></span></div>
                </div>
                <span style="font-size:11px; font-weight:700; color:<?= $master_color ?>; background:<?= $master_color ?>18; border:1px solid <?= $master_color ?>40; padding:5px 12px; border-radius:20px; display:flex; align-items:center; gap:6px; white-space:nowrap;">
                    <i class="fas <?= $master_icon ?>"></i> <?= $master_label ?>
                </span>
            </div>
        </div>

        <!-- Cron Jobs Grid -->
        <div class="cron-grid">
            <?php foreach ($cron_jobs as $job): ?>
                <div class="cron-card">
                    <div class="cron-header">
                        <div class="cron-icon" style="background: <?= $job['color'] ?>;">
                            <i class="fas <?= $job['icon'] ?>"></i>
                        </div>
                        <div class="cron-info">
                            <h4 class="cron-title">
                                <?= $job['title'] ?>
                            </h4>
                            <div class="cron-schedule">
                                <i class="fas fa-calendar-alt" style="font-size: 10px;"></i>
                                <?= $job['schedule'] ?>
                            </div>
                        </div>
                    </div>

                    <p class="cron-description">
                        <?= $job['description'] ?>
                    </p>

                    <?php
                    // Build crontab command for this job dynamically
                    $job_cmd = "{$job['sched']} /usr/bin/php {$dynamic_root}/{$job['file']}";
                    $job_rid = 'card-cmd-' . $job['name'];
                    ?>
                    <!-- Crontab command box -->
                    <div style="background:rgba(0,0,0,0.35); border:1px solid rgba(255,255,255,0.07); border-left:3px solid <?= $job['color'] ?>; border-radius:6px; padding:8px 10px; margin-bottom:12px; display:flex; align-items:center; gap:8px;">
                        <i class="fas fa-terminal" style="font-size:10px; color:<?= $job['color'] ?>; flex-shrink:0;"></i>
                        <code id="<?= $job_rid ?>" style="flex:1; font-size:10px; color:#f59e0b; font-family:monospace; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; user-select:all; cursor:text;" title="<?= htmlspecialchars($job_cmd) ?>"><?= htmlspecialchars($job_cmd) ?></code>
                        <button onclick="copyCronCard('<?= $job_rid ?>', this)" title="Copy crontab line" style="flex-shrink:0; width:26px; height:26px; background:rgba(245,158,11,0.08); color:#f59e0b; border:1px solid rgba(245,158,11,0.25); border-radius:5px; cursor:pointer; font-size:11px; display:flex; align-items:center; justify-content:center; transition:all .2s;" onmouseover="this.style.background='rgba(245,158,11,0.22)'" onmouseout="this.style.background='rgba(245,158,11,0.08)'">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>

                    <div class="cron-status">
                        <div>
                            <?php if (!empty($job['last_run'])): ?>
                                <div style="font-size: 11px; color: #64748b; margin-top: 6px;">
                                    Last run:
                                    <?= date('M d, h:i A', strtotime($job['last_run']['run_at'])) ?>
                                    (<?= isset($job['last_run']['execution_time']) ? $job['last_run']['execution_time'] : ($job['last_run']['duration'] ?? 0) ?>s)
                                    <a href="<?= base_url('admin/cron?view_log=1&job=' . $job['name']) ?>" style="margin-left: 8px; color: #6366f1; text-decoration: none; font-weight: 700;">[LOG]</a>
                                </div>
                            <?php else: ?>
                                <span class="status-badge status-unknown">Never Run</span>
                            <?php endif; ?>
                        </div>
                        <button onclick="runCronTest(event, '<?= $job['name'] ?>', '<?= htmlspecialchars($job['title'], ENT_QUOTES) ?>')" class="test-btn" style="cursor: pointer; border: none; background: rgba(99, 102, 241, 0.15); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.3); border-radius: 8px; padding: 6px 14px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas fa-play"></i> Test Run
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Test Output Modal -->
        <?php if (!empty($test_output)): ?>
            <div class="test-output-modal" id="testModal" style="display: flex;">
                <div class="test-output-content">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                        <h3 style="margin: 0;">
                            <i class="fas <?= $test_status === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"
                                style="color: <?= $test_status === 'success' ? '#10b981' : '#ef4444' ?>;"></i>
                            Test Run:
                            <?= htmlspecialchars($test_job ?? '') ?>
                        </h3>
                        <button onclick="document.getElementById('testModal').remove()"
                            style="background: none; border: none; color: #94a3b8; font-size: 24px; cursor: pointer;">
                            ×
                        </button>
                    </div>
                    <div class="output-text">
                        <?= htmlspecialchars($test_output) ?>
                    </div>
                    <button onclick="window.location.reload()"
                        style="margin-top: 16px; width: 100%; padding: 10px; background: #6366f1; color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">
                        Done (Refresh Status)
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Log Output Modal -->
        <?php if (!empty($view_output)): ?>
            <div class="test-output-modal" id="logModal">
                <div class="test-output-content">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                        <h3 style="margin: 0;">
                            <i class="fas fa-history" style="color: #6366f1;"></i>
                            Execution Log: <?= htmlspecialchars($view_job_title ?? '') ?>
                        </h3>
                        <a href="<?= base_url('admin/cron') ?>" style="color: #94a3b8; font-size: 24px; text-decoration: none;">&times;</a>
                    </div>
                    <div class="output-text">
                        <?= htmlspecialchars($view_output) ?>
                    </div>
                    <a href="<?= base_url('admin/cron') ?>" style="display: block; text-align: center; margin-top: 16px; width: 100%; padding: 10px; background: #6366f1; color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; text-decoration: none;">
                        Close Window
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function runCronTest(e, jobName, jobTitle) {
            if (e) e.preventDefault();
            let btn = e ? e.currentTarget : null;
            let origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Running...';
                btn.style.pointerEvents = 'none';
            }

            fetch(`<?= base_url('admin/cron') ?>?test=1&job=${jobName}&ajax=1`)
                .then(r => r.text())
                .then(text => {
                    if (btn) {
                        btn.innerHTML = origHtml;
                        btn.style.pointerEvents = 'auto';
                    }
                    let data;
                    try { data = JSON.parse(text); } catch(err) { data = { job: jobTitle, output: text, status: 'success' }; }
                    showTestModal(data.job || jobTitle, data.output || 'Job executed successfully.', data.status || 'success');
                })
                .catch(err => {
                    if (btn) {
                        btn.innerHTML = origHtml;
                        btn.style.pointerEvents = 'auto';
                    }
                    showTestModal(jobTitle, 'Communication error with cron execution: ' + err.message, 'error');
                });
        }

        function showTestModal(jobTitle, output, status) {
            let existingModal = document.getElementById('testModal');
            if (existingModal) existingModal.remove();

            const isSuccess = status === 'success';
            const iconClass = isSuccess ? 'fa-check-circle' : (status === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle');
            const iconColor = isSuccess ? '#10b981' : (status === 'error' ? '#ef4444' : '#6366f1');

            const modalHtml = `
                <div class="test-output-modal" id="testModal" style="display: flex;">
                    <div class="test-output-content">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                            <h3 style="margin: 0; color: #f8fafc; font-size: 18px;">
                                <i class="fas ${iconClass}" style="color: ${iconColor}; margin-right: 8px;"></i>
                                Test Run: ${jobTitle}
                            </h3>
                            <button onclick="document.getElementById('testModal').remove()" style="background: none; border: none; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</button>
                        </div>
                        <div class="output-text" style="background: #0f172a; border: 1px solid rgba(255,255,255,0.1); padding: 15px; border-radius: 8px; font-family: monospace; font-size: 13px; max-height: 320px; overflow-y: auto; white-space: pre-wrap; color: #e2e8f0;">${output}</div>
                        <button onclick="window.location.reload()" style="margin-top: 16px; width: 100%; padding: 12px; background: #6366f1; color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.2s;">Done (Refresh Status)</button>
                    </div>
                </div>
            `;
            document.body.insertAdjacentHTML('beforeend', modalHtml);
        }
        // Universal clipboard helper — works on HTTP & HTTPS
        function fallbackCopy(text, btn, successHtml) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.cssText = 'position:fixed;top:-9999px;left:-9999px;opacity:0;';
            document.body.appendChild(ta);
            ta.focus(); ta.select();
            try { document.execCommand('copy'); } catch(e) {}
            document.body.removeChild(ta);
            if (btn) {
                const orig = btn.innerHTML;
                btn.innerHTML = successHtml || '<i class="fas fa-check"></i>';
                btn.style.color = '#10b981'; btn.style.borderColor = 'rgba(16,185,129,0.5)'; btn.style.background = 'rgba(16,185,129,0.15)';
                setTimeout(() => { btn.innerHTML = orig; btn.style.color = ''; btn.style.borderColor = ''; btn.style.background = ''; }, 1500);
            }
        }
        function clipCopy(text, btn, successHtml) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(() => fallbackCopy(text, btn, successHtml)).catch(() => fallbackCopy(text, btn, successHtml));
            } else {
                fallbackCopy(text, btn, successHtml);
            }
        }

        function copyCronCard(id, btn) {
            const text = document.getElementById(id).getAttribute('title') || document.getElementById(id).textContent.trim();
            clipCopy(text, btn, '<i class="fas fa-check"></i>');
        }
        function copyCpanelCmd(idx, btn) {
            const cmd = document.getElementById('cpanel-cmd-' + idx).innerText;
            const showSuccess = () => {
                const orig = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i>';
                btn.style.background = '#10b981'; btn.style.color = 'white';
                setTimeout(() => { btn.innerHTML = orig; btn.style.background = ''; btn.style.color = ''; }, 1500);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(cmd).then(showSuccess).catch(() => fallbackCopy(cmd, btn));
            } else {
                fallbackCopy(cmd, btn);
                showSuccess();
            }
        }
        function copyToClipboard(id, btn) {
            const text = document.getElementById(id).innerText;
            const orig = btn.innerHTML;
            const done = () => {
                btn.innerHTML = '<i class="fas fa-check"></i>';
                btn.style.background = '#10b981'; btn.style.color = 'white';
                setTimeout(() => { btn.innerHTML = orig; btn.style.background = ''; btn.style.color = ''; }, 1500);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done).catch(() => { fallbackCopy(text); done(); });
            } else {
                fallbackCopy(text); done();
            }
        }

        // Instant Navigation Switch for Cron Job Management Page Links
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
