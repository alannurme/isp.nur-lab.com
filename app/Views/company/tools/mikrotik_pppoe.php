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
    <title>MikroTik PPPoE Server Generator | Tools</title>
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
        .pppoe-container {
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
        <div class="pppoe-container">
            <h1 class="page-title">MikroTik PPPoE Server Setup</h1>
            <p class="page-subtitle">Configure PPPoE interface, client local IP pool, DNS resolvers, profiles, and generate the exact RouterOS CLI setup commands.</p>

            <!-- Input Controls Card -->
            <div class="calculator-card">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="input-label" for="pppoeInt">PPPoE Interface</label>
                        <input type="text" id="pppoeInt" class="text-input" value="ether2" oninput="generatePPPoE()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="pppoeLocalIp">Local Router IP (Gateway)</label>
                        <input type="text" id="pppoeLocalIp" class="text-input" value="10.0.0.1" oninput="generatePPPoE()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="pppoePoolRange">Client IP Pool Range</label>
                        <input type="text" id="pppoePoolRange" class="text-input" value="10.0.0.10-10.0.0.254" oninput="generatePPPoE()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="pppoeProfile">PPP Profile Name</label>
                        <input type="text" id="pppoeProfile" class="text-input" value="pppoe-profile" oninput="generatePPPoE()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="pppoeLimit">Default Speed Limit (Rate-limit)</label>
                        <select id="pppoeLimit" class="text-input" onchange="generatePPPoE()">
                            <option value="">None (Unlimited)</option>
                            <option value="5M/5M">5 Mbps (Symmetric)</option>
                            <option value="10M/10M" selected>10 Mbps (Symmetric)</option>
                            <option value="20M/20M">20 Mbps (Symmetric)</option>
                            <option value="30M/30M">30 Mbps (Symmetric)</option>
                            <option value="50M/50M">50 Mbps (Symmetric)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="pppoeService">Service Name</label>
                        <input type="text" id="pppoeService" class="text-input" value="pppoe-service" oninput="generatePPPoE()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="pppoeUser">Test Username</label>
                        <input type="text" id="pppoeUser" class="text-input" value="user1" oninput="generatePPPoE()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="pppoePass">Test Password</label>
                        <input type="text" id="pppoePass" class="text-input" value="12345" oninput="generatePPPoE()">
                    </div>
                </div>
            </div>

            <!-- Command Output Card -->
            <div class="cmd-output-card">
                <button class="copy-btn" onclick="copyCommand()">
                    <i class="far fa-copy"></i> <span id="copyBtnText">Copy Script</span>
                </button>
                <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 10px; text-transform: uppercase; letter-spacing: 0.5px;">Generated CLI Script</h4>
                <p class="cmd-text" id="resPPPoE" style="line-height: 1.6;"></p>
            </div>
        </div>
    </main>

    <script>
        function generatePPPoE() {
            var pppoeInt = document.getElementById('pppoeInt').value.trim() || 'ether2';
            var localIp = document.getElementById('pppoeLocalIp').value.trim() || '10.0.0.1';
            var poolRange = document.getElementById('pppoePoolRange').value.trim() || '10.0.0.10-10.0.0.254';
            var profile = document.getElementById('pppoeProfile').value.trim() || 'pppoe-profile';
            var limit = document.getElementById('pppoeLimit').value;
            var serviceName = document.getElementById('pppoeService').value.trim() || 'pppoe-service';
            var pppoeUser = document.getElementById('pppoeUser').value.trim() || 'user1';
            var pppoePass = document.getElementById('pppoePass').value.trim() || '12345';

            var limitStr = limit ? ` rate-limit=${limit}` : "";

            var cmd = `# Step 1: Create IP Pool for clients\n`;
            cmd += `/ip pool add name=pppoe-pool ranges=${poolRange}\n\n`;

            cmd += `# Step 2: Create PPP Profile\n`;
            cmd += `/ppp profile add name=${profile} local-address=${localIp} remote-address=pppoe-pool dns-server=${localIp},8.8.8.8,1.1.1.1${limitStr}\n\n`;

            cmd += `# Step 3: Enable PPPoE Server Service\n`;
            cmd += `/interface pppoe-server server add service-name=${serviceName} interface=${pppoeInt} default-profile=${profile} disabled=no\n\n`;

            cmd += `# Step 4: Create a Test PPPoE User Secret\n`;
            cmd += `/ppp secret add name="${pppoeUser}" password="${pppoePass}" service=pppoe profile=${profile}`;

            document.getElementById('resPPPoE').innerText = cmd;
        }

        function copyCommand() {
            var text = document.getElementById('resPPPoE').innerText;
            function onDone() {
                var btnText = document.getElementById('copyBtnText');
                btnText.innerText = "Copied!";
                setTimeout(function() {
                    btnText.innerText = "Copy Script";
                }, 2000);
            }
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(onDone).catch(function() {
                    fallbackCopy(text, onDone);
                });
            } else {
                fallbackCopy(text, onDone);
            }
        }

        function fallbackCopy(text, callback) {
            var ta = document.createElement("textarea");
            ta.value = text;
            ta.style.position = "fixed";
            ta.style.top = "0";
            ta.style.left = "0";
            ta.style.opacity = "0";
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            try {
                document.execCommand('copy');
                if (typeof callback === 'function') callback();
            } catch(e) {}
            document.body.removeChild(ta);
        }

        // Run initially
        generatePPPoE();
    </script>
</body>
</html>