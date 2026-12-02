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
    <title>MikroTik Hotspot Setup Generator | Tools</title>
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
        .hotspot-container {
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
        <div class="hotspot-container">
            <h1 class="page-title">MikroTik Hotspot Setup</h1>
            <p class="page-subtitle">Configure interface, local subnet, DHCP pools, login domains, and instantly generate the MikroTik RouterOS CLI scripts to set up a Hotspot server.</p>

            <!-- Input Controls Card -->
            <div class="calculator-card">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="input-label" for="hsInt">Hotspot Interface</label>
                        <input type="text" id="hsInt" class="text-input" value="ether2" oninput="generateHotspot()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="hsSubnet">Hotspot Local Subnet (IP/CIDR)</label>
                        <input type="text" id="hsSubnet" class="text-input" value="192.168.88.1/24" oninput="generateHotspot()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="hsPoolRange">DHCP Pool Range</label>
                        <input type="text" id="hsPoolRange" class="text-input" value="192.168.88.10-192.168.88.254" oninput="generateHotspot()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="hsDomain">DNS Domain Name (Login URL)</label>
                        <input type="text" id="hsDomain" class="text-input" value="hotspot.local" oninput="generateHotspot()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="hsShared">Shared Users (Simultaneous Logins)</label>
                        <input type="number" id="hsShared" class="text-input" value="1" min="1" oninput="generateHotspot()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="hsProfile">Server Profile Name</label>
                        <input type="text" id="hsProfile" class="text-input" value="hsprof1" oninput="generateHotspot()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="hsUser">Test Username</label>
                        <input type="text" id="hsUser" class="text-input" value="admin" oninput="generateHotspot()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="hsPass">Test Password</label>
                        <input type="text" id="hsPass" class="text-input" value="admin" oninput="generateHotspot()">
                    </div>
                </div>
            </div>

            <!-- Command Output Card -->
            <div class="cmd-output-card">
                <button class="copy-btn" onclick="copyCommand()">
                    <i class="far fa-copy"></i> <span id="copyBtnText">Copy Script</span>
                </button>
                <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 10px; text-transform: uppercase; letter-spacing: 0.5px;">Generated CLI Script</h4>
                <p class="cmd-text" id="resHotspot" style="line-height: 1.6;"></p>
            </div>
        </div>
    </main>

    <script>
        function generateHotspot() {
            var hsInt = document.getElementById('hsInt').value.trim() || 'ether2';
            var hsSubnet = document.getElementById('hsSubnet').value.trim() || '192.168.88.1/24';
            var poolRange = document.getElementById('hsPoolRange').value.trim() || '192.168.88.10-192.168.88.254';
            var domain = document.getElementById('hsDomain').value.trim() || 'hotspot.local';
            var shared = parseInt(document.getElementById('hsShared').value, 10) || 1;
            var profile = document.getElementById('hsProfile').value.trim() || 'hsprof1';
            var hsUser = document.getElementById('hsUser').value.trim() || 'admin';
            var hsPass = document.getElementById('hsPass').value.trim() || 'admin';

            // Extract router gateway IP (strip /CIDR if present)
            var gateway = hsSubnet.split('/')[0];
            
            // Extract subnet network base address
            var octets = gateway.split('.');
            var networkBase = `${octets[0]}.${octets[1]}.${octets[2]}.0`;
            var cidr = hsSubnet.split('/')[1] || '24';
            var networkCidr = `${networkBase}/${cidr}`;

            var cmd = `# Step 1: Assign IP address to interface\n`;
            cmd += `/ip address add address=${hsSubnet} interface=${hsInt}\n\n`;

            cmd += `# Step 2: Configure IP Pool and DHCP Server for clients\n`;
            cmd += `/ip pool add name=hs-pool ranges=${poolRange}\n`;
            cmd += `/ip dhcp-server add name=hs-dhcp interface=${hsInt} address-pool=hs-pool disabled=no\n`;
            cmd += `/ip dhcp-server network add address=${networkCidr} gateway=${gateway} dns-server=${gateway},8.8.8.8,1.1.1.1\n\n`;

            cmd += `# Step 3: Create Hotspot Server & User Profile\n`;
            cmd += `/ip hotspot profile add name=${profile} hotspot-address=${gateway} dns-name=${domain} html-directory=flash/hotspot login-by=cookie,http-chap\n`;
            cmd += `/ip hotspot add name=hs-server interface=${hsInt} address-pool=hs-pool profile=${profile} disabled=no\n`;
            cmd += `/ip hotspot user profile add name=hs-user-profile shared-users=${shared}\n\n`;

            cmd += `# Step 4: Create Test Hotspot Account\n`;
            cmd += `/ip hotspot user add name="${hsUser}" password="${hsPass}" profile=hs-user-profile server=hs-server`;

            document.getElementById('resHotspot').innerText = cmd;
        }

        function copyCommand() {
            var text = document.getElementById('resHotspot').innerText;
            navigator.clipboard.writeText(text).then(function() {
                var btnText = document.getElementById('copyBtnText');
                btnText.innerText = "Copied!";
                setTimeout(function() {
                    btnText.innerText = "Copy Script";
                }, 2000);
            });
        }

        // Run initially
        generateHotspot();
    </script>
</body>
</html>