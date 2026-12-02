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
    <title>MikroTik Mangle Rule Generator | Tools</title>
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
        .mangle-container {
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
        <div class="mangle-container">
            <h1 class="page-title">Mangle Rule Generator</h1>
            <p class="page-subtitle">Build MikroTik IP Mangle configuration scripts for multi-WAN PCC load balancing or BDIX local exchange routing.</p>

            <div class="grid-layout">
                <!-- Config Card -->
                <div class="calculator-card">
                    <div class="form-group">
                        <label class="input-label" for="ruleType">Select Mangle Configuration</label>
                        <select id="ruleType" class="text-input" onchange="toggleFormFields()">
                            <option value="pcc">PCC Load Balancing (Multi-WAN)</option>
                            <option value="bdix">BDIX / Local Routing Mark</option>
                        </select>
                    </div>

                    <!-- PCC Inputs -->
                    <div id="fieldsPcc">
                        <div class="form-group">
                            <label class="input-label" for="pccWans">Number of WAN Ports</label>
                            <select id="pccWans" class="text-input" onchange="generateRules()">
                                <option value="2" selected>2 WAN Load Balancing</option>
                                <option value="3">3 WAN Load Balancing</option>
                                <option value="4">4 WAN Load Balancing</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="input-label" for="pccLan">LAN Interface Name</label>
                            <input type="text" id="pccLan" class="text-input" value="ether3-LAN" oninput="generateRules()">
                        </div>
                        <div class="form-group">
                            <label class="input-label" for="pccWanPrefix">WAN Interface Prefix</label>
                            <input type="text" id="pccWanPrefix" class="text-input" value="ether" placeholder="e.g. ether for ether1, ether2" oninput="generateRules()">
                        </div>
                    </div>

                    <!-- BDIX Inputs -->
                    <div id="fieldsBdix" style="display: none;">
                        <div class="form-group">
                            <label class="input-label" for="bdixList">BDIX Address List Name</label>
                            <input type="text" id="bdixList" class="text-input" value="BDIX_IP_List" oninput="generateRules()">
                        </div>
                        <div class="form-group">
                            <label class="input-label" for="bdixGateway">BDIX Routing Gateway IP</label>
                            <input type="text" id="bdixGateway" class="text-input" value="10.10.10.1" oninput="generateRules()">
                        </div>
                    </div>
                </div>

                <!-- Outputs Card -->
                <div class="result-card">
                    <div class="cmd-output-card" style="flex-grow: 1; display: flex; flex-direction: column;">
                        <button class="copy-btn" onclick="copyText('resRules', 'copyBtnRules')">
                            <i class="far fa-copy"></i> <span id="copyBtnRules">Copy Rules</span>
                        </button>
                        <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 12px; text-transform: uppercase;">Generated MikroTik Script</h4>
                        <p class="cmd-text" id="resRules" style="overflow-y: auto; flex-grow: 1; min-height: 350px; max-height: 550px; font-size: 0.8rem;">Loading rules...</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function toggleFormFields() {
            var type = document.getElementById('ruleType').value;
            document.getElementById('fieldsPcc').style.display = type === 'pcc' ? 'block' : 'none';
            document.getElementById('fieldsBdix').style.display = type === 'bdix' ? 'block' : 'none';
            generateRules();
        }

        function generateRules() {
            var type = document.getElementById('ruleType').value;
            var script = "";

            if (type === 'pcc') {
                var wans = parseInt(document.getElementById('pccWans').value);
                var lan = document.getElementById('pccLan').value;
                var prefix = document.getElementById('pccWanPrefix').value;

                script += "# PCC Load Balancing Configuration for " + wans + " WANs\n\n";
                
                // Add local policy routing bypasses
                script += "# Accept local subnet traffic without marking\n";
                script += "/ip firewall mangle\n";
                for (var i = 1; i <= wans; i++) {
                    script += "add chain=prerouting dst-address-type=local action=accept in-interface=" + lan + "\n";
                }
                
                script += "\n# Mark incoming connections from WAN interfaces\n";
                for (var i = 1; i <= wans; i++) {
                    var iface = prefix + i;
                    script += "add chain=prerouting in-interface=" + iface + " connection-state=new action=mark-connection new-connection-mark=WAN" + i + "_conn passthrough=yes\n";
                }

                script += "\n# Distribute LAN traffic evenly using PCC classifier\n";
                for (var i = 0; i < wans; i++) {
                    var wanNum = i + 1;
                    var iface = prefix + wanNum;
                    script += "add chain=prerouting in-interface=" + lan + " connection-mark=no-mark dst-address-type=!local \\\n" +
                              "    per-connection-classifier=both-addresses-and-ports:" + wans + "/" + i + " \\\n" +
                              "    action=mark-connection new-connection-mark=WAN" + wanNum + "_conn passthrough=yes\n";
                }

                script += "\n# Assign routing marks based on connection marks\n";
                for (var i = 1; i <= wans; i++) {
                    script += "add chain=prerouting in-interface=" + lan + " connection-mark=WAN" + i + "_conn action=mark-routing new-routing-mark=to_WAN" + i + " passthrough=yes\n";
                    script += "add chain=output connection-mark=WAN" + i + "_conn action=mark-routing new-routing-mark=to_WAN" + i + " passthrough=yes\n";
                }
                
                script += "\n# Create Static Route rules in /ip route\n";
                script += "/ip route\n";
                for (var i = 1; i <= wans; i++) {
                    script += "add gateway=(WAN" + i + "_Gateway_IP) routing-mark=to_WAN" + i + " check-gateway=ping\n";
                }
            } 
            else if (type === 'bdix') {
                var list = document.getElementById('bdixList').value;
                var gateway = document.getElementById('bdixGateway').value;

                script += "# BDIX / Local Routing Mark configuration\n\n";
                script += "/ip firewall mangle\n";
                script += "add chain=prerouting dst-address-list=" + list + " action=mark-connection new-connection-mark=BDIX_conn passthrough=yes\n";
                script += "add chain=prerouting connection-mark=BDIX_conn action=mark-routing new-routing-mark=BDIX_route passthrough=yes\n";
                script += "add chain=output connection-mark=BDIX_conn action=mark-routing new-routing-mark=BDIX_route passthrough=yes\n\n";
                
                script += "# Routing Table entry\n";
                script += "/ip route\n";
                script += "add gateway=" + gateway + " routing-mark=BDIX_route check-gateway=ping comment=\"BDIX Local Traffic Route\"";
            }

            document.getElementById('resRules').innerText = script;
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
        document.addEventListener('DOMContentLoaded', generateRules);
    </script>
</body>
</html>