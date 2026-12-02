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
    <title>MikroTik Simple Queue Generator | Tools</title>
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
        .queue-container {
            max-width: 1000px;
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
        
        /* Card Style */
        .calculator-card {
            background: rgba(30, 41, 59, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 480px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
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
            padding: 12px 16px !important;
            border-radius: 8px !important;
            font-size: 1rem !important;
            transition: all 0.2s ease;
        }
        .text-input:focus {
            border-color: #38bdf8 !important;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15) !important;
            outline: none;
        }
        .text-input option {
            background-color: #0f172a !important;
            color: #fff !important;
        }

        /* Output Command Card */
        .cmd-output-card {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 10px;
            padding: 1.5rem;
            position: relative;
            margin-bottom: 1.5rem;
        }
        .cmd-text {
            font-family: 'Fira Code', monospace;
            color: #38bdf8;
            font-size: 0.95rem;
            white-space: pre-wrap;
            word-break: break-all;
            margin: 0;
            padding-right: 80px;
        }
        .copy-btn {
            position: absolute;
            top: 1.25rem;
            right: 1.5rem;
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: #38bdf8;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .copy-btn:hover {
            background: rgba(56, 189, 248, 0.2);
            border-color: #38bdf8;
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
        <div class="queue-container">
            <h1 class="page-title">MikroTik Simple Queue Generator</h1>
            <p class="page-subtitle">Configure bandwidth limits, target IPs, burst rates, and instantly generate the MikroTik RouterOS Terminal simple queue CLI command.</p>

            <!-- Input Controls Card -->
            <div class="calculator-card">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="input-label" for="qName">Queue Name</label>
                        <input type="text" id="qName" class="text-input" value="client-John" oninput="generateQueue()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="qTarget">Target IP / Subnet</label>
                        <input type="text" id="qTarget" class="text-input" value="192.168.1.50/32" oninput="generateQueue()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="limitUp">Max Limit Upload</label>
                        <select id="limitUp" class="text-input" onchange="generateQueue()">
                            <option value="1M">1 Mbps</option>
                            <option value="2M">2 Mbps</option>
                            <option value="5M">5 Mbps</option>
                            <option value="10M" selected>10 Mbps</option>
                            <option value="20M">20 Mbps</option>
                            <option value="30M">30 Mbps</option>
                            <option value="50M">50 Mbps</option>
                            <option value="100M">100 Mbps</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="limitDown">Max Limit Download</label>
                        <select id="limitDown" class="text-input" onchange="generateQueue()">
                            <option value="1M">1 Mbps</option>
                            <option value="2M">2 Mbps</option>
                            <option value="5M">5 Mbps</option>
                            <option value="10M" selected>10 Mbps</option>
                            <option value="20M">20 Mbps</option>
                            <option value="30M">30 Mbps</option>
                            <option value="50M">50 Mbps</option>
                            <option value="100M">100 Mbps</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="burstUp">Burst Limit Upload (Optional)</label>
                        <select id="burstUp" class="text-input" onchange="generateQueue()">
                            <option value="" selected>None (Disabled)</option>
                            <option value="5M">5 Mbps</option>
                            <option value="10M">10 Mbps</option>
                            <option value="15M">15 Mbps</option>
                            <option value="20M">20 Mbps</option>
                            <option value="30M">30 Mbps</option>
                            <option value="50M">50 Mbps</option>
                            <option value="150M">150 Mbps</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="burstDown">Burst Limit Download (Optional)</label>
                        <select id="burstDown" class="text-input" onchange="generateQueue()">
                            <option value="" selected>None (Disabled)</option>
                            <option value="5M">5 Mbps</option>
                            <option value="10M">10 Mbps</option>
                            <option value="15M">15 Mbps</option>
                            <option value="20M">20 Mbps</option>
                            <option value="30M">30 Mbps</option>
                            <option value="50M">50 Mbps</option>
                            <option value="150M">150 Mbps</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Command Output Card -->
            <div class="cmd-output-card">
                <button class="copy-btn" onclick="copyCommand()">
                    <i class="far fa-copy"></i> <span id="copyBtnText">Copy</span>
                </button>
                <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 10px; text-transform: uppercase; letter-spacing: 0.5px;">Generated CLI Command</h4>
                <p class="cmd-text" id="resCommand">/queue simple add name="client-John" target=192.168.1.50/32 max-limit=10M/10M</p>
            </div>
        </div>
    </main>

    <script>
        function generateQueue() {
            var name = document.getElementById('qName').value.trim() || 'client-unnamed';
            var target = document.getElementById('qTarget').value.trim() || '0.0.0.0/0';
            var limitUp = document.getElementById('limitUp').value;
            var limitDown = document.getElementById('limitDown').value;
            var burstUp = document.getElementById('burstUp').value;
            var burstDown = document.getElementById('burstDown').value;

            // Base command
            var cmd = `/queue simple add name="${name}" target=${target} max-limit=${limitUp}/${limitDown}`;

            // Add burst if enabled
            if (burstUp && burstDown) {
                // For standard bursts in MikroTik, we specify burst-limit, burst-threshold (usually equal to max-limit or slightly lower), and burst-time.
                // We will auto-generate threshold (usually same as max limit) and a standard burst time (8s).
                cmd += ` burst-limit=${burstUp}/${burstDown} burst-threshold=${limitUp}/${limitDown} burst-time=8s/8s`;
            }

            document.getElementById('resCommand').innerText = cmd;
        }

        function copyCommand() {
            var text = document.getElementById('resCommand').innerText;
            navigator.clipboard.writeText(text).then(function() {
                var btnText = document.getElementById('copyBtnText');
                btnText.innerText = "Copied!";
                setTimeout(function() {
                    btnText.innerText = "Copy";
                }, 2000);
            });
        }

        // Run initially
        generateQueue();
    </script>
</body>
</html>