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

$company_id = $_SESSION['company_id'] ?? 1;
$db = Database::getInstance();
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MikroTik Script & Scheduler Generator | Tools</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../includes/favicon.php')) {
        include __DIR__ . '/../../includes/favicon.php';
    }
    ?>
    <style>
        .script-container {
            max-width: 1100px;
            margin: 0 auto;
            font-family: 'Inter', sans-serif;
        }
        .page-title {
            font-size: 2.2rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }
        .page-subtitle {
            font-size: 0.95rem;
            color: #94a3b8;
            line-height: 1.6;
            margin-bottom: 2rem;
        }
        
        .grid-layout {
            display: grid;
            grid-template-columns: 1fr 1.3fr;
            gap: 1.5rem;
        }
        @media (max-width: 992px) {
            .grid-layout {
                grid-template-columns: 1fr;
            }
        }
        
        .calculator-card {
            background: rgba(30, 41, 59, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            height: fit-content;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 1.25rem;
        }
        
        .input-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #cbd5e1;
        }
        
        .text-input {
            width: 100%;
            background: rgba(15, 23, 42, 0.6) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            color: #fff !important;
            padding: 10px 14px !important;
            border-radius: 8px !important;
            font-size: 0.95rem !important;
            transition: all 0.2s ease;
        }
        .text-input:focus {
            border-color: #38bdf8 !important;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15) !important;
            outline: none;
        }

        /* Results panel */
        .result-card {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .cmd-output-card {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(56, 189, 248, 0.2);
            border-radius: 8px;
            padding: 1.25rem;
            position: relative;
        }
        .cmd-text {
            font-family: 'Fira Code', monospace;
            color: #38bdf8;
            font-size: 0.82rem;
            white-space: pre-wrap;
            word-break: break-all;
            margin: 0;
            padding-right: 70px;
        }
        .copy-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: #38bdf8;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .copy-btn:hover {
            background: rgba(56, 189, 248, 0.2);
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
        $side_file = __DIR__ . '/../includes/sidebar.php';
    }
    if (file_exists($side_file)) {
        include $side_file;
    }
    ?>

    <main class="main-content">
        <div class="script-container">
            <h1 class="page-title">MikroTik Script & Scheduler</h1>
            <p class="page-subtitle">Generate automated scripts and system scheduler commands for automatic backups, scheduled reboots, and netwatch watchdogs.</p>

            <div class="grid-layout">
                <!-- Config Card -->
                <div class="calculator-card">
                    <div class="form-group">
                        <label class="input-label" for="scriptType">Select Script Template</label>
                        <select id="scriptType" class="text-input" onchange="toggleFormFields()">
                            <option value="backup">System Auto-Backup & Email</option>
                            <option value="reboot">Scheduled System Reboot</option>
                            <option value="netwatch">Netwatch Host Watchdog</option>
                        </select>
                    </div>

                    <!-- Backup specific inputs -->
                    <div id="fieldsBackup">
                        <div class="form-group">
                            <label class="input-label" for="backupEmail">Recipient Email Address</label>
                            <input type="email" id="backupEmail" class="text-input" value="backup@example.com" oninput="generateScript()">
                        </div>
                        <div class="form-group">
                            <label class="input-label" for="backupPrefix">Backup File Prefix</label>
                            <input type="text" id="backupPrefix" class="text-input" value="NUR_LAB_Router" oninput="generateScript()">
                        </div>
                        <div class="form-group">
                            <label class="input-label" for="backupInterval">Schedule Interval</label>
                            <select id="backupInterval" class="text-input" onchange="generateScript()">
                                <option value="24:00:00" selected>Every Day (24 hrs)</option>
                                <option value="07:00:00:00">Every Week (7 days)</option>
                                <option value="12:00:00">Every 12 Hours</option>
                            </select>
                        </div>
                    </div>

                    <!-- Reboot specific inputs -->
                    <div id="fieldsReboot" style="display: none;">
                        <div class="form-group">
                            <label class="input-label" for="rebootTime">Daily Reboot Time</label>
                            <input type="text" id="rebootTime" class="text-input" value="04:00:00" placeholder="HH:MM:SS" oninput="generateScript()">
                        </div>
                    </div>

                    <!-- Netwatch specific inputs -->
                    <div id="fieldsNetwatch" style="display: none;">
                        <div class="form-group">
                            <label class="input-label" for="watchIp">Host IP Address to Monitor</label>
                            <input type="text" id="watchIp" class="text-input" value="8.8.8.8" oninput="generateScript()">
                        </div>
                        <div class="form-group">
                            <label class="input-label" for="watchInterval">Ping Interval</label>
                            <select id="watchInterval" class="text-input" onchange="generateScript()">
                                <option value="00:01:00" selected>Every 1 Minute</option>
                                <option value="00:05:00">Every 5 Minutes</option>
                                <option value="00:00:30">Every 30 Seconds</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="input-label" for="watchDownAction">Action on Down Event</label>
                            <select id="watchDownAction" class="text-input" onchange="generateScript()">
                                <option value="log">Log Warning message</option>
                                <option value="reboot">Reboot specific interface (ether1)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Outputs Card -->
                <div class="result-card">
                    <!-- Script Code Box -->
                    <div class="cmd-output-card">
                        <button class="copy-btn" onclick="copyText('resScript', 'copyBtnScript')">
                            <i class="far fa-copy"></i> <span id="copyBtnScript">Copy Script</span>
                        </button>
                        <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 10px; text-transform: uppercase;">1. Code Script</h4>
                        <p class="cmd-text" id="resScript">Loading script...</p>
                    </div>

                    <!-- Scheduler / Integration Command Box -->
                    <div class="cmd-output-card">
                        <button class="copy-btn" onclick="copyText('resCmd', 'copyBtnCmd')">
                            <i class="far fa-copy"></i> <span id="copyBtnCmd">Copy Command</span>
                        </button>
                        <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 10px; text-transform: uppercase;">2. Scheduler / Terminal Command</h4>
                        <p class="cmd-text" id="resCmd">Loading command...</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function toggleFormFields() {
            var type = document.getElementById('scriptType').value;
            document.getElementById('fieldsBackup').style.display = type === 'backup' ? 'block' : 'none';
            document.getElementById('fieldsReboot').style.display = type === 'reboot' ? 'block' : 'none';
            document.getElementById('fieldsNetwatch').style.display = type === 'netwatch' ? 'block' : 'none';
            generateScript();
        }

        function generateScript() {
            var type = document.getElementById('scriptType').value;
            var scriptText = "";
            var commandText = "";

            if (type === 'backup') {
                var email = document.getElementById('backupEmail').value;
                var prefix = document.getElementById('backupPrefix').value;
                var interval = document.getElementById('backupInterval').value;

                scriptText = 
                    "# Auto Backup & Email script\n" +
                    ":local backupName (\"" + prefix + "_\" . [/system clock get date] . \".backup\");\n" +
                    "/system backup save name=$backupName;\n" +
                    ":delay 5s;\n" +
                    "/tool e-mail send to=\"" + email + "\" subject=(\"Backup: \" . $backupName) file=$backupName;\n" +
                    ":delay 10s;\n" +
                    "/file remove $backupName;\n" +
                    ":log info \"Auto Backup Sent successfully\";";
                
                commandText = 
                    "/system scheduler add name=\"auto_backup\" interval=" + interval + " start-date=Jan/01/1970 start-time=00:00:00 on-event=\"" + prefix + "_script\"";
            } 
            else if (type === 'reboot') {
                var time = document.getElementById('rebootTime').value;

                scriptText = 
                    "# Auto Reboot Script\n" +
                    "/system reboot;";
                
                commandText = 
                    "/system scheduler add name=\"auto_reboot\" interval=24:00:00 start-time=" + time + " on-event=\"/system reboot\"";
            }
            else if (type === 'netwatch') {
                var watchIp = document.getElementById('watchIp').value;
                var watchInterval = document.getElementById('watchInterval').value;
                var downAction = document.getElementById('watchDownAction').value;

                var downCmd = "/log error \"Netwatch: Host " + watchIp + " is DOWN!\"";
                if (downAction === 'reboot') {
                    downCmd = "/interface disable ether1; :delay 5s; /interface enable ether1; /log warning \"Netwatch: Restarted ether1 interface!\"";
                }

                scriptText = 
                    "# Netwatch Watchdog for " + watchIp + "\n" +
                    "Host: " + watchIp + "\n" +
                    "Interval: " + watchInterval + "\n" +
                    "On Down: " + downCmd + "\n" +
                    "On Up: /log info \"Netwatch: Host " + watchIp + " is UP\"";

                commandText = 
                    "/tool netwatch add host=" + watchIp + " interval=" + watchInterval + " timeout=00:00:02 " +
                    "up-script=\"/log info \\\"Netwatch: Host " + watchIp + " is UP\\\"\" " +
                    "down-script=\"" + downCmd.replace(/"/g, '\\"') + "\"";
            }

            document.getElementById('resScript').innerText = scriptText;
            document.getElementById('resCmd').innerText = commandText;
        }

        function copyText(elementId, btnId) {
            var text = document.getElementById(elementId).innerText;
            navigator.clipboard.writeText(text).then(function() {
                var btnText = document.getElementById(btnId);
                var originalText = btnText.innerText;
                btnText.innerText = "Copied!";
                setTimeout(function() {
                    btnText.innerText = originalText;
                }, 2000);
            });
        }

        // Initialize estimates on load
        document.addEventListener('DOMContentLoaded', generateScript);
    </script>
</body>
</html>