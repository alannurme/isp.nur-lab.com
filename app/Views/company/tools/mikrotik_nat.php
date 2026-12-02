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
    <title>MikroTik NAT & Port Forward Generator | Tools</title>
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
        .nat-container {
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
        <div class="nat-container">
            <h1 class="page-title">MikroTik NAT & Port Forward</h1>
            <p class="page-subtitle">Generate source NAT masquerading rules for WAN internet sharing or destination NAT rules for incoming port forwarding.</p>

            <!-- Input Controls Card -->
            <div class="calculator-card">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="input-label" for="natType">NAT Action Type</label>
                        <select id="natType" class="text-input" onchange="toggleNatFields()">
                            <option value="masquerade" selected>Masquerade (LAN internet share)</option>
                            <option value="srcnat">Source NAT (Static Public IP NAT)</option>
                            <option value="dstnat">Dst-NAT (Port Forwarding)</option>
                        </select>
                    </div>

                    <!-- Fields for Masquerade & Src-NAT -->
                    <div class="form-group" id="outIntGroup">
                        <label class="input-label" for="outInt">Out. Interface (WAN Port)</label>
                        <input type="text" id="outInt" class="text-input" value="ether1" oninput="generateNAT()">
                    </div>

                    <div class="form-group" id="srcAddrGroup" style="display: none;">
                        <label class="input-label" for="srcAddr">Local IP Subnet (Source)</label>
                        <input type="text" id="srcAddr" class="text-input" placeholder="e.g. 192.168.1.0/24" oninput="generateNAT()">
                    </div>

                    <div class="form-group" id="toAddrGroup" style="display: none;">
                        <label class="input-label" for="toAddr">Static Public IP (to-addresses)</label>
                        <input type="text" id="toAddr" class="text-input" placeholder="e.g. 103.45.67.89" oninput="generateNAT()">
                    </div>

                    <!-- Fields for Port Forwarding (Dst-NAT) -->
                    <div class="form-group" id="dstAddrGroup" style="display: none;">
                        <label class="input-label" for="dstAddr">Incoming Public IP (dst-address)</label>
                        <input type="text" id="dstAddr" class="text-input" placeholder="e.g. 103.45.67.89" oninput="generateNAT()">
                    </div>

                    <div class="form-group" id="protoGroup" style="display: none;">
                        <label class="input-label" for="proto">Protocol</label>
                        <select id="proto" class="text-input" onchange="generateNAT()">
                            <option value="tcp" selected>tcp</option>
                            <option value="udp">udp</option>
                        </select>
                    </div>

                    <div class="form-group" id="dstPortGroup" style="display: none;">
                        <label class="input-label" for="dstPort">Incoming Port (dst-port)</label>
                        <input type="text" id="dstPort" class="text-input" placeholder="e.g. 8080" oninput="generateNAT()">
                    </div>

                    <div class="form-group" id="toLocalAddrGroup" style="display: none;">
                        <label class="input-label" for="toLocalAddr">Local Target IP (to-addresses)</label>
                        <input type="text" id="toLocalAddr" class="text-input" placeholder="e.g. 192.168.1.50" oninput="generateNAT()">
                    </div>

                    <div class="form-group" id="toLocalPortGroup" style="display: none;">
                        <label class="input-label" for="toLocalPort">Local Target Port (to-ports)</label>
                        <input type="text" id="toLocalPort" class="text-input" placeholder="e.g. 80" oninput="generateNAT()">
                    </div>

                    <div class="form-group" style="grid-column: span 3;">
                        <label class="input-label" for="natComment">Comment / Rule Description</label>
                        <input type="text" id="natComment" class="text-input" placeholder="e.g. WAN Masquerade NAT..." oninput="generateNAT()">
                    </div>
                </div>
            </div>

            <!-- Command Output Card -->
            <div class="cmd-output-card">
                <button class="copy-btn" onclick="copyCommand()">
                    <i class="far fa-copy"></i> <span id="copyBtnText">Copy Rule</span>
                </button>
                <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 10px; text-transform: uppercase; letter-spacing: 0.5px;">Generated CLI Command</h4>
                <p class="cmd-text" id="resNat"></p>
            </div>
        </div>
    </main>

    <script>
        function toggleNatFields() {
            var type = document.getElementById('natType').value;
            
            // Groups
            var outInt = document.getElementById('outIntGroup');
            var srcAddr = document.getElementById('srcAddrGroup');
            var toAddr = document.getElementById('toAddrGroup');
            var dstAddr = document.getElementById('dstAddrGroup');
            var proto = document.getElementById('protoGroup');
            var dstPort = document.getElementById('dstPortGroup');
            var toLocalAddr = document.getElementById('toLocalAddrGroup');
            var toLocalPort = document.getElementById('toLocalPortGroup');

            if (type === 'masquerade') {
                outInt.style.display = 'flex';
                srcAddr.style.display = 'none';
                toAddr.style.display = 'none';
                dstAddr.style.display = 'none';
                proto.style.display = 'none';
                dstPort.style.display = 'none';
                toLocalAddr.style.display = 'none';
                toLocalPort.style.display = 'none';
            } else if (type === 'srcnat') {
                outInt.style.display = 'flex';
                srcAddr.style.display = 'flex';
                toAddr.style.display = 'flex';
                dstAddr.style.display = 'none';
                proto.style.display = 'none';
                dstPort.style.display = 'none';
                toLocalAddr.style.display = 'none';
                toLocalPort.style.display = 'none';
            } else if (type === 'dstnat') {
                outInt.style.display = 'none';
                srcAddr.style.display = 'none';
                toAddr.style.display = 'none';
                dstAddr.style.display = 'flex';
                proto.style.display = 'flex';
                dstPort.style.display = 'flex';
                toLocalAddr.style.display = 'flex';
                toLocalPort.style.display = 'flex';
            }

            generateNAT();
        }

        function generateNAT() {
            var type = document.getElementById('natType').value;
            var comment = document.getElementById('natComment').value.trim();
            var cmd = "";

            if (type === 'masquerade') {
                var outInt = document.getElementById('outInt').value.trim();
                cmd = `/ip firewall nat add chain=srcnat action=masquerade`;
                if (outInt) cmd += ` out-interface=${outInt}`;
            } else if (type === 'srcnat') {
                var outInt = document.getElementById('outInt').value.trim();
                var srcAddr = document.getElementById('srcAddr').value.trim();
                var toAddr = document.getElementById('toAddr').value.trim();
                
                cmd = `/ip firewall nat add chain=srcnat action=src-nat`;
                if (srcAddr) cmd += ` src-address=${srcAddr}`;
                if (outInt) cmd += ` out-interface=${outInt}`;
                if (toAddr) cmd += ` to-addresses=${toAddr}`;
            } else if (type === 'dstnat') {
                var dstAddr = document.getElementById('dstAddr').value.trim();
                var proto = document.getElementById('proto').value;
                var dstPort = document.getElementById('dstPort').value.trim();
                var toLocalAddr = document.getElementById('toLocalAddr').value.trim();
                var toLocalPort = document.getElementById('toLocalPort').value.trim();

                cmd = `/ip firewall nat add chain=dstnat action=dst-nat protocol=${proto}`;
                if (dstAddr) cmd += ` dst-address=${dstAddr}`;
                if (dstPort) cmd += ` dst-port=${dstPort}`;
                if (toLocalAddr) cmd += ` to-addresses=${toLocalAddr}`;
                if (toLocalPort) cmd += ` to-ports=${toLocalPort}`;
            }

            if (comment) {
                cmd += ` comment="${comment}"`;
            }

            document.getElementById('resNat').innerText = cmd;
        }

        function copyCommand() {
            var text = document.getElementById('resNat').innerText;
            navigator.clipboard.writeText(text).then(function() {
                var btnText = document.getElementById('copyBtnText');
                btnText.innerText = "Copied!";
                setTimeout(function() {
                    btnText.innerText = "Copy Rule";
                }, 2000);
            });
        }

        // Run initially
        toggleNatFields();
    </script>
</body>
</html>