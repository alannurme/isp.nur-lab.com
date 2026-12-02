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

$company_id = $_SESSION['company_id'];
$db = Database::getInstance();
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IPv4 Subnet Calculator | Tools</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        .subnet-calculator-container {
            max-width: 900px;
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
        
        .input-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 8px;
            display: block;
            text-transform: capitalize;
        }
        .text-input-wrapper {
            position: relative;
        }
        .text-input {
            width: 100%;
            background: rgba(15, 23, 42, 0.6) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            color: #fff !important;
            padding: 14px 18px !important;
            border-radius: 8px !important;
            font-size: 1.1rem !important;
            font-family: 'Fira Code', monospace;
            transition: all 0.2s ease;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        .text-input:focus {
            border-color: #38bdf8 !important;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15), inset 0 2px 4px rgba(0, 0, 0, 0.2) !important;
            outline: none;
        }
        
        .input-help-text {
            font-size: 0.8rem;
            color: #64748b;
            margin-top: 8px;
        }

        /* Preset pills */
        .presets-container {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 15px;
        }
        .preset-pill {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: #94a3b8;
            font-family: 'Fira Code', monospace;
            font-size: 0.82rem;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .preset-pill:hover {
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.15);
        }

        /* Grid results */
        .results-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        @media (max-width: 640px) {
            .results-grid {
                grid-template-columns: 1fr;
            }
        }
        .result-item {
            background: rgba(15, 23, 42, 0.4);
            padding: 1.25rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .result-item-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .result-item-value {
            font-size: 1.05rem;
            font-weight: 600;
            color: #fff;
            font-family: 'Fira Code', monospace;
        }
        .value-green {
            color: #10b981;
        }
        .value-orange {
            color: #f97316;
        }

        .binary-title {
            font-size: 0.72rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .binary-value {
            font-size: 1.05rem;
            font-weight: 600;
            color: #fff;
            font-family: 'Fira Code', monospace;
            letter-spacing: 0.5px;
        }
        
        .error-message {
            padding: 12px 16px;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #fca5a5;
            border-radius: 8px;
            font-size: 0.88rem;
            margin-bottom: 1.5rem;
            display: none;
        }
    </style>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <div class="subnet-calculator-container">
            <h1 class="page-title">IPv4 Subnet Calculator</h1>
            <p class="page-subtitle">Free IPv4 subnet calculator. Enter any CIDR block to instantly get network address, broadcast, netmask, wildcard mask, host range and usable host count.</p>
            
            <!-- Error message container -->
            <div id="errorAlert" class="error-message"></div>

            <!-- Input Card -->
            <div class="calculator-card">
                <label class="input-label" for="cidrInput">CIDR block or IP with prefix</label>
                <div class="text-input-wrapper">
                    <input type="text" id="cidrInput" class="text-input" value="103.191.240.0/24" autocomplete="off" placeholder="e.g. 103.191.240.0/24">
                </div>
                <div class="input-help-text">Enter any address in the block — the network is derived for you.</div>
                
                <!-- Quick presets -->
                <div class="presets-container">
                    <button class="preset-pill" onclick="setPreset('103.191.240.0/24')">103.191.240.0/24</button>
                    <button class="preset-pill" onclick="setPreset('8.8.8.8/32')">8.8.8.8/32</button>
                    <button class="preset-pill" onclick="setPreset('192.168.1.0/24')">192.168.1.0/24</button>
                    <button class="preset-pill" onclick="setPreset('172.16.0.0/12')">172.16.0.0/12</button>
                    <button class="preset-pill" onclick="setPreset('10.0.0.0/8')">10.0.0.0/8</button>
                </div>
            </div>

            <!-- Results Grid -->
            <div class="results-grid">
                <div class="result-item">
                    <span class="result-item-label">Network Address</span>
                    <span class="result-item-value value-green" id="resNetwork">192.168.1.0</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Broadcast Address</span>
                    <span class="result-item-value" id="resBroadcast">192.168.1.255</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Subnet Mask</span>
                    <span class="result-item-value" id="resMask">255.255.255.0</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Wildcard Mask</span>
                    <span class="result-item-value" id="resWildcard">0.0.0.255</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Usable Host Range</span>
                    <span class="result-item-value" id="resRange">192.168.1.1 - 192.168.1.254</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Usable Hosts</span>
                    <span class="result-item-value value-green" id="resUsableHosts">254</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Total Addresses</span>
                    <span class="result-item-value" id="resTotalAddresses">256</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">CIDR Prefix</span>
                    <span class="result-item-value" id="resPrefix">/24</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">IP Class</span>
                    <span class="result-item-value" id="resClass">C</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Scope</span>
                    <span class="result-item-value value-orange" id="resScope">Private (RFC 1918)</span>
                </div>
            </div>

            <!-- Binary Subnet Mask Card -->
            <div class="calculator-card" style="padding: 1.25rem 1.5rem;">
                <div class="binary-title">Binary Subnet Mask</div>
                <div class="binary-value" id="resBinaryMask">11111111.11111111.11111111.00000000</div>
            </div>
        </div>
    </main>

    <script>
        document.getElementById('cidrInput').addEventListener('input', function() {
            calculateSubnet(this.value);
        });

        function setPreset(val) {
            document.getElementById('cidrInput').value = val;
            calculateSubnet(val);
        }

        // Helper functions for IP conversion
        function ip2long(ip) {
            var parts = ip.split('.');
            if (parts.length !== 4) return null;
            var num = 0;
            for (var i = 0; i < 4; i++) {
                var p = parseInt(parts[i], 10);
                if (isNaN(p) || p < 0 || p > 255) return null;
                num = (num << 8) + p;
            }
            return num >>> 0;
        }

        function long2ip(num) {
            return [
                (num >>> 24) & 0xFF,
                (num >>> 16) & 0xFF,
                (num >>> 8) & 0xFF,
                num & 0xFF
            ].join('.');
        }

        function getIpClass(ipLong) {
            var firstOctet = (ipLong >>> 24) & 0xFF;
            if (firstOctet >= 1 && firstOctet <= 126) return 'A';
            if (firstOctet === 127) return 'A (Loopback)';
            if (firstOctet >= 128 && firstOctet <= 191) return 'B';
            if (firstOctet >= 192 && firstOctet <= 223) return 'C';
            if (firstOctet >= 224 && firstOctet <= 239) return 'D (Multicast)';
            if (firstOctet >= 240 && firstOctet <= 255) return 'E (Experimental)';
            return 'Unknown';
        }

        function getIpScope(ipLong) {
            var o1 = (ipLong >>> 24) & 0xFF;
            var o2 = (ipLong >>> 16) & 0xFF;
            
            // Loopback
            if (o1 === 127) return 'Loopback';
            
            // Private RFC 1918
            if (o1 === 10) return 'Private (RFC 1918)';
            if (o1 === 172 && (o2 >= 16 && o2 <= 31)) return 'Private (RFC 1918)';
            if (o1 === 192 && o2 === 168) return 'Private (RFC 1918)';
            
            // Link-Local
            if (o1 === 169 && o2 === 254) return 'Link-Local';
            
            // Shared CGNAT
            if (o1 === 100 && (o2 >= 64 && o2 <= 127)) return 'Shared (RFC 6598)';
            
            // Documentation Test Net
            if (o1 === 192 && o2 === 0 && ((ipLong >>> 8) & 0xFF) === 2) return 'Documentation (RFC 5737)';
            if (o1 === 198 && o2 === 51 && ((ipLong >>> 8) & 0xFF) === 100) return 'Documentation (RFC 5737)';
            if (o1 === 203 && o2 === 0 && ((ipLong >>> 8) & 0xFF) === 113) return 'Documentation (RFC 5737)';
            
            return 'Public';
        }

        function formatBinary(longNum) {
            var binStr = (longNum >>> 0).toString(2);
            binStr = binStr.padStart(32, '0');
            return binStr.match(/.{1,8}/g).join('.');
        }

        function calculateSubnet(inputVal) {
            var errorAlert = document.getElementById('errorAlert');
            errorAlert.style.display = 'none';

            var parts = inputVal.trim().split('/');
            var ipStr = parts[0];
            var cidr = 32;

            if (parts.length > 1) {
                var cVal = parseInt(parts[1], 10);
                if (!isNaN(cVal) && cVal >= 0 && cVal <= 32) {
                    cidr = cVal;
                } else {
                    showError("Invalid CIDR prefix. Must be between 0 and 32.");
                    return;
                }
            }

            var ipLong = ip2long(ipStr);
            if (ipLong === null) {
                showError("Invalid IPv4 address format.");
                return;
            }

            // Calculate Mask
            var maskLong = 0;
            if (cidr > 0) {
                maskLong = (0xFFFFFFFF << (32 - cidr)) >>> 0;
            }
            
            var wildcardLong = (~maskLong) >>> 0;
            var netLong = (ipLong & maskLong) >>> 0;
            var broadLong = (netLong | wildcardLong) >>> 0;

            // Fill details
            document.getElementById('resNetwork').innerText = long2ip(netLong);
            document.getElementById('resBroadcast').innerText = long2ip(broadLong);
            document.getElementById('resMask').innerText = long2ip(maskLong);
            document.getElementById('resWildcard').innerText = long2ip(wildcardLong);
            document.getElementById('resPrefix').innerText = '/' + cidr;
            document.getElementById('resClass').innerText = getIpClass(netLong);
            
            var scope = getIpScope(netLong);
            var scopeEl = document.getElementById('resScope');
            scopeEl.innerText = scope;
            if (scope.includes('Private')) {
                scopeEl.className = "result-item-value value-orange";
            } else {
                scopeEl.className = "result-item-value";
            }

            // Usable range & hosts
            var totalAddresses = Math.pow(2, 32 - cidr);
            document.getElementById('resTotalAddresses').innerText = totalAddresses.toLocaleString();

            var firstIp, lastIp, usableHosts;
            if (cidr === 32) {
                firstIp = long2ip(netLong);
                lastIp = long2ip(netLong);
                usableHosts = 1;
            } else if (cidr === 31) {
                firstIp = long2ip(netLong);
                lastIp = long2ip(broadLong);
                usableHosts = 2;
            } else {
                firstIp = long2ip(netLong + 1);
                lastIp = long2ip(broadLong - 1);
                usableHosts = totalAddresses - 2;
            }

            document.getElementById('resRange').innerText = firstIp + ' - ' + lastIp;
            document.getElementById('resUsableHosts').innerText = usableHosts.toLocaleString();
            document.getElementById('resBinaryMask').innerText = formatBinary(maskLong);
        }

        function showError(msg) {
            var errorAlert = document.getElementById('errorAlert');
            errorAlert.innerText = msg;
            errorAlert.style.display = 'block';
        }

        // Run calculation once on page load
        calculateSubnet(document.getElementById('cidrInput').value);
    </script>
</body>
</html>
