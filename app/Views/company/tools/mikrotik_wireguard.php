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
    <title>WireGuard Config Generator | Tools</title>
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
        .wg-container {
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
        <div class="wg-container">
            <h1 class="page-title">WireGuard Config Generator</h1>
            <p class="page-subtitle">Configure interface, Router public IP, Client allowed address, and generate both MikroTik RouterOS CLI commands and Client WireGuard .conf file.</p>

            <!-- Input Controls Card -->
            <div class="calculator-card">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="input-label" for="wgInt">WireGuard Interface Name</label>
                        <input type="text" id="wgInt" class="text-input" value="wg0" oninput="generateWireGuard()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="wgPort">Listen Port</label>
                        <input type="number" id="wgPort" class="text-input" value="13231" oninput="generateWireGuard()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="wgRouterIp">Router WireGuard IP/CIDR</label>
                        <input type="text" id="wgRouterIp" class="text-input" value="10.0.10.1/24" oninput="generateWireGuard()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="wgEndpoint">Router Public IP / Domain</label>
                        <input type="text" id="wgEndpoint" class="text-input" value="103.45.67.89" oninput="generateWireGuard()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="wgClientIp">Client Tunnel IP</label>
                        <input type="text" id="wgClientIp" class="text-input" value="10.0.10.2/32" oninput="generateWireGuard()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="wgClientComment">Client Comment</label>
                        <input type="text" id="wgClientComment" class="text-input" value="John-Phone" oninput="generateWireGuard()">
                    </div>

                    <div class="form-group" style="grid-column: span 3;">
                        <label class="input-label" for="wgRouterPub">Router Public Key (Optional)</label>
                        <input type="text" id="wgRouterPub" class="text-input" placeholder="Paste router public key if already generated, or leave blank to use placeholder" oninput="generateWireGuard()">
                    </div>

                    <div class="form-group" style="grid-column: span 3;">
                        <label class="input-label" for="wgClientPub">Client Public Key (Optional)</label>
                        <input type="text" id="wgClientPub" class="text-input" placeholder="Paste client public key if already generated, or leave blank to use placeholder" oninput="generateWireGuard()">
                    </div>
                </div>
            </div>

            <!-- Command Output Card (RouterOS) -->
            <div class="cmd-output-card">
                <button class="copy-btn" onclick="copyText('resRouterCmd', 'copyBtnRouter')">
                    <i class="far fa-copy"></i> <span id="copyBtnRouter">Copy Router CLI</span>
                </button>
                <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 10px; text-transform: uppercase; letter-spacing: 0.5px;">MikroTik RouterOS Config CLI</h4>
                <p class="cmd-text" id="resRouterCmd" style="line-height: 1.6;"></p>
            </div>

            <!-- Command Output Card (Client Conf) -->
            <div class="cmd-output-card">
                <button class="copy-btn" onclick="copyText('resClientConf', 'copyBtnClient')">
                    <i class="far fa-copy"></i> <span id="copyBtnClient">Copy Client Conf</span>
                </button>
                <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 10px; text-transform: uppercase; letter-spacing: 0.5px;">Client Configuration (.conf format)</h4>
                <p class="cmd-text" id="resClientConf" style="line-height: 1.6;"></p>
            </div>
        </div>
    </main>

    <script>
        function generateWireGuard() {
            var wgInt = document.getElementById('wgInt').value.trim() || 'wg0';
            var wgPort = document.getElementById('wgPort').value.trim() || '13231';
            var routerIp = document.getElementById('wgRouterIp').value.trim() || '10.0.10.1/24';
            var endpoint = document.getElementById('wgEndpoint').value.trim() || '103.45.67.89';
            var clientIp = document.getElementById('wgClientIp').value.trim() || '10.0.10.2/32';
            var comment = document.getElementById('wgClientComment').value.trim() || 'Client';
            
            var routerPub = document.getElementById('wgRouterPub').value.trim() || '<ROUTER_PUBLIC_KEY>';
            var clientPub = document.getElementById('wgClientPub').value.trim() || '<CLIENT_PUBLIC_KEY>';

            // 1. Router CLI script
            var routerCmd = `# Step 1: Add WireGuard interface\n`;
            routerCmd += `/interface wireguard add name=${wgInt} listen-port=${wgPort}\n\n`;
            routerCmd += `# Step 2: Assign tunnel IP to the interface\n`;
            routerCmd += `/ip address add address=${routerIp} interface=${wgInt}\n\n`;
            routerCmd += `# Step 3: Add Client as Peer\n`;
            routerCmd += `/interface wireguard peers add interface=${wgInt} public-key="${clientPub}" allowed-address=${clientIp} comment="${comment}"`;

            // 2. Client Conf file
            // Determine client subnet mask context (typically same as router subnet structure, e.g. /24)
            var mask = routerIp.split('/')[1] || '24';
            var clientTunnelIpOnly = clientIp.split('/')[0];

            var clientConf = `[Interface]\n`;
            clientConf += `PrivateKey = <CLIENT_PRIVATE_KEY>\n`;
            clientConf += `Address = ${clientTunnelIpOnly}/${mask}\n`;
            clientConf += `DNS = 8.8.8.8, 1.1.1.1\n\n`;
            clientConf += `[Peer]\n`;
            clientConf += `PublicKey = ${routerPub}\n`;
            clientConf += `Endpoint = ${endpoint}:${wgPort}\n`;
            clientConf += `AllowedIPs = 0.0.0.0/0\n`;
            clientConf += `PersistentKeepalive = 25`;

            document.getElementById('resRouterCmd').innerText = routerCmd;
            document.getElementById('resClientConf').innerText = clientConf;
        }

        function copyText(elementId, btnId) {
            var text = document.getElementById(elementId).innerText;
            var btnText = document.getElementById(btnId);
            var originalText = btnText.innerText;
            
            function onDone() {
                btnText.innerText = "Copied!";
                setTimeout(function() {
                    btnText.innerText = originalText;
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
        generateWireGuard();
    </script>
</body>
</html>