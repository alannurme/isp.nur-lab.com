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
    <title>IPv6 Subnet Calculator | Tools</title>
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
            text-transform: none;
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
            word-break: break-all;
        }
        .value-green {
            color: #10b981;
        }
        .value-orange {
            color: #f97316;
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
            <h1 class="page-title">IPv6 Subnet Calculator</h1>
            <p class="page-subtitle">Free IPv6 subnet calculator. Enter any CIDR block to instantly get network address, broadcast, netmask, wildcard mask, host range and usable host count.</p>
            
            <!-- Error message container -->
            <div id="errorAlert" class="error-message"></div>

            <!-- Input Card -->
            <div class="calculator-card">
                <label class="input-label" for="cidrInput">IPv6 address with optional prefix</label>
                <div class="text-input-wrapper">
                    <input type="text" id="cidrInput" class="text-input" value="2404:6800:4003:c00::/64" autocomplete="off" placeholder="e.g. 2404:6800:4003:c00::/64">
                </div>
                
                <!-- Quick presets -->
                <div class="presets-container">
                    <button class="preset-pill" onclick="setPreset('2404:6800:4003:c00::/64')">2404:6800:4003:c00::/64</button>
                    <button class="preset-pill" onclick="setPreset('2606:4700:4700::1111/64')">2606:4700:4700::1111/64</button>
                    <button class="preset-pill" onclick="setPreset('2001:db8::/32')">2001:db8::/32</button>
                    <button class="preset-pill" onclick="setPreset('fe80::1/10')">fe80::1/10</button>
                    <button class="preset-pill" onclick="setPreset('fd00::/8')">fd00::/8</button>
                </div>
            </div>

            <!-- Results Grid -->
            <div class="results-grid">
                <div class="result-item">
                    <span class="result-item-label">COMPRESSED</span>
                    <span class="result-item-value value-green" id="resCompressed">2001:db8::</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">EXPANDED (FULL)</span>
                    <span class="result-item-value" id="resExpanded">2001:0db8:0000:0000:0000:0000:0000:0000</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">NETWORK</span>
                    <span class="result-item-value" id="resNetwork">2001:db8::</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">PREFIX</span>
                    <span class="result-item-value" id="resPrefix">/32</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">FIRST ADDRESS</span>
                    <span class="result-item-value" id="resFirst">2001:db8::</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">LAST ADDRESS</span>
                    <span class="result-item-value" id="resLast">2001:db8:ffff:ffff:ffff:ffff:ffff:ffff</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">TOTAL ADDRESSES</span>
                    <span class="result-item-value" id="resTotal">79,228,162,514,264,337,593,543,950,336</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">ADDRESS TYPE</span>
                    <span class="result-item-value value-green" id="resType">Global Unicast</span>
                </div>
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

        // Expanded IPv6 string representation
        function expandIPv6(ip) {
            ip = ip.trim().toLowerCase();
            
            // Check for double colon
            var parts = ip.split('::');
            if (parts.length > 2) return null;

            var left = parts[0] ? parts[0].split(':') : [];
            var right = parts[1] ? parts[1].split(':') : [];

            if (parts.length === 2) {
                var missingCount = 8 - (left.length + right.length);
                if (missingCount < 0) return null;
                var middle = Array(missingCount).fill('0000');
                var full = left.concat(middle).concat(right);
            } else {
                if (left.length !== 8) return null;
                var full = left;
            }

            for (var i = 0; i < 8; i++) {
                if (!full[i]) {
                    full[i] = '0000';
                }
                if (!/^[0-9a-f]{1,4}$/.test(full[i])) {
                    return null;
                }
                full[i] = full[i].padStart(4, '0');
            }

            return full;
        }

        function compressIPv6(groups) {
            var cleanGroups = groups.map(g => parseInt(g, 16).toString(16));
            var ipStr = cleanGroups.join(':');

            // Find longest consecutive zero sequence
            var zeroRegex = /(?:^|:)(?:0:){1,7}0(?::|$)/g;
            var match, longest = '', maxLen = 0;
            while ((match = zeroRegex.exec(ipStr)) !== null) {
                if (match[0].length > maxLen) {
                    longest = match[0];
                    maxLen = match[0].length;
                }
            }

            if (longest) {
                ipStr = ipStr.replace(longest, '::');
                ipStr = ipStr.replace(':::', '::'); // correction for boundary replacements
            }

            return ipStr;
        }

        function groupsToBinary(groups) {
            return groups.map(g => parseInt(g, 16).toString(2).padStart(16, '0')).join('');
        }

        function binaryToGroups(bin) {
            var groups = [];
            for (var i = 0; i < 128; i += 16) {
                var hex = parseInt(bin.substring(i, i + 16), 2).toString(16).padStart(4, '0');
                groups.push(hex);
            }
            return groups;
        }

        function getIPv6Scope(groups) {
            var g0 = parseInt(groups[0], 16);
            
            // Loopback
            if (groups.join(':') === '0000:0000:0000:0000:0000:0000:0000:0001') {
                return 'Loopback';
            }
            if (groups.join(':') === '0000:0000:0000:0000:0000:0000:0000:0000') {
                return 'Unspecified';
            }
            
            // Documentation (RFC 3849)
            if (g0 === 0x2001 && parseInt(groups[1], 16) === 0x0db8) {
                return 'Documentation (RFC 3849)';
            }
            
            // Unique Local Address (fc00::/7)
            if ((g0 & 0xfe00) === 0xfc00) {
                return 'Unique Local (ULA - RFC 4193)';
            }
            
            // Link-Local (fe80::/10)
            if ((g0 & 0xffc0) === 0xfe80) {
                return 'Link-Local Unicast';
            }
            
            // Multicast (ff00::/8)
            if ((g0 & 0xff00) === 0xff00) {
                return 'Multicast';
            }

            return 'Global Unicast';
        }

        function calculateSubnet(inputVal) {
            var errorAlert = document.getElementById('errorAlert');
            errorAlert.style.display = 'none';

            var parts = inputVal.trim().split('/');
            var ipStr = parts[0];
            var cidr = 64; // Default to /64

            if (parts.length > 1) {
                var cVal = parseInt(parts[1], 10);
                if (!isNaN(cVal) && cVal >= 0 && cVal <= 128) {
                    cidr = cVal;
                } else {
                    showError("Invalid IPv6 prefix length. Must be between 0 and 128.");
                    return;
                }
            }

            var groups = expandIPv6(ipStr);
            if (groups === null) {
                showError("Invalid IPv6 address format.");
                return;
            }

            // Compressed & Expanded of input IP
            var compressedIP = compressIPv6(groups);
            var expandedIP = groups.join(':');

            document.getElementById('resCompressed').innerText = compressedIP;
            document.getElementById('resExpanded').innerText = expandedIP;

            var binStr = groupsToBinary(groups);
            
            // Apply prefix boundary
            var netBin = binStr.substring(0, cidr).padEnd(128, '0');
            var broadBin = binStr.substring(0, cidr).padEnd(128, '1');

            var netGroups = binaryToGroups(netBin);
            var broadGroups = binaryToGroups(broadBin);

            var netComp = compressIPv6(netGroups);
            var broadComp = compressIPv6(broadGroups);

            document.getElementById('resNetwork').innerText = netComp;
            document.getElementById('resFirst').innerText = netComp;
            document.getElementById('resLast').innerText = broadComp;
            document.getElementById('resPrefix').innerText = '/' + cidr;
            document.getElementById('resType').innerText = getIPv6Scope(netGroups);

            // Calculate Usable Hosts/Addresses
            var hostBits = 128 - cidr;
            var usableHostsText = '';
            if (hostBits === 0) {
                usableHostsText = '1';
            } else {
                var val = BigInt(2) ** BigInt(hostBits);
                usableHostsText = val.toLocaleString();
            }

            document.getElementById('resTotal').innerText = usableHostsText;
        }

        function showError(msg) {
            var errorAlert = document.getElementById('errorAlert');
            errorAlert.innerText = msg;
            errorAlert.style.display = 'block';
        }

        // Run calculation on load
        calculateSubnet(document.getElementById('cidrInput').value);
    </script>
</body>
</html>
