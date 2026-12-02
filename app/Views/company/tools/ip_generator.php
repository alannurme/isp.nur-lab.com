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
    <title>Random IP Generator | Tools</title>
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
        .generator-container {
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
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }
        @media (max-width: 640px) {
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
        
        .input-help-text {
            font-size: 0.78rem;
            color: #64748b;
            margin-top: 2px;
        }

        .generate-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            background: #10b981 !important;
            color: #000 !important;
            width: fit-content;
        }
        .generate-btn:hover {
            background: #34d399 !important;
            transform: translateY(-1px);
        }

        /* Output Box */
        .output-box-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .output-box-title {
            font-size: 0.9rem;
            font-weight: 700;
            color: #cbd5e1;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .copy-btn {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            color: #cbd5e1;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .copy-btn:hover {
            background: rgba(255,255,255,0.1);
            color: #fff;
        }
        .textarea-output {
            width: 100%;
            height: 300px;
            background: rgba(15, 23, 42, 0.7) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            color: #38bdf8 !important;
            padding: 1.25rem !important;
            border-radius: 10px !important;
            font-family: 'Fira Code', monospace;
            font-size: 1rem !important;
            line-height: 1.6 !important;
            resize: vertical;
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
        <div class="generator-container">
            <h1 class="page-title">Random IP Address Generator</h1>
            <p class="page-subtitle">Quickly generate bulk lists of random IPv4 or IPv6 addresses with optional CIDR constraints and address space scopes.</p>
            
            <!-- Error message container -->
            <div id="errorAlert" class="error-message"></div>

            <!-- Configuration Card -->
            <div class="calculator-card">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="input-label" for="ipVersion">IP version</label>
                        <select id="ipVersion" class="text-input" onchange="toggleInputs()">
                            <option value="ipv4">IPv4</option>
                            <option value="ipv6">IPv6</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="input-label" for="howMany">How many</label>
                        <input type="number" id="howMany" class="text-input" value="10" min="1" max="1000">
                        <span class="input-help-text">1-1000.</span>
                    </div>

                    <div class="form-group" id="cidrGroup">
                        <label class="input-label" for="cidrConstraint">CIDR constraint (IPv4, optional)</label>
                        <input type="text" id="cidrConstraint" class="text-input" placeholder="e.g. 10.20.0.0/16">
                    </div>

                    <div class="form-group" id="spaceGroup">
                        <label class="input-label" for="addrSpace">Address space (IPv4)</label>
                        <select id="addrSpace" class="text-input">
                            <option value="any">Any</option>
                            <option value="public">Public</option>
                            <option value="private">Private (RFC 1918)</option>
                        </select>
                    </div>
                </div>

                <button class="generate-btn" onclick="generateIPs()">
                    Generate
                </button>
            </div>

            <!-- Output Card -->
            <div class="calculator-card" id="outputCard" style="display: none;">
                <div class="output-box-header">
                    <span class="output-box-title">Generated IP Addresses</span>
                    <button class="copy-btn" onclick="copyToClipboard()"><i class="fas fa-copy"></i> Copy All</button>
                </div>
                <textarea id="outputArea" class="textarea-output" readonly></textarea>
            </div>
        </div>
    </main>

    <script>
        function toggleInputs() {
            var version = document.getElementById('ipVersion').value;
            var cidrGroup = document.getElementById('cidrGroup');
            var spaceGroup = document.getElementById('spaceGroup');
            
            if (version === 'ipv6') {
                cidrGroup.style.display = 'none';
                spaceGroup.style.display = 'none';
            } else {
                cidrGroup.style.display = 'flex';
                spaceGroup.style.display = 'flex';
            }
        }

        // Helper: Convert IP to integer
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

        function isPrivate(ipLong) {
            var o1 = (ipLong >>> 24) & 0xFF;
            var o2 = (ipLong >>> 16) & 0xFF;
            if (o1 === 10) return true;
            if (o1 === 172 && (o2 >= 16 && o2 <= 31)) return true;
            if (o1 === 192 && o2 === 168) return true;
            return false;
        }

        function isReservedOrLoopback(ipLong) {
            var o1 = (ipLong >>> 24) & 0xFF;
            var o2 = (ipLong >>> 16) & 0xFF;
            if (o1 === 127) return true; // loopback
            if (o1 === 0) return true; // zero/broadcast host
            if (o1 === 169 && o2 === 254) return true; // link local
            if (o1 >= 224) return true; // multicast / reserved / experimental
            return false;
        }

        function randomIPv4(minLong, maxLong, space) {
            // loop to get matches based on filters
            for (var attempt = 0; attempt < 5000; attempt++) {
                var rand = Math.floor(Math.random() * (maxLong - minLong + 1)) + minLong;
                rand = rand >>> 0;
                
                if (space === 'private') {
                    if (isPrivate(rand)) return long2ip(rand);
                } else if (space === 'public') {
                    if (!isPrivate(rand) && !isReservedOrLoopback(rand)) return long2ip(rand);
                } else {
                    // Any
                    if (!isReservedOrLoopback(rand)) return long2ip(rand);
                }
            }
            // fallback if filter is too restrictive or loop fails
            return long2ip(Math.floor(Math.random() * 0xFFFFFFFF) >>> 0);
        }

        function generateIPv6() {
            // Generate standard Global Unicast IPv6 block format
            var hex = '2001:0db8:'; // Documentation block as base or common ranges
            var parts = [];
            for (var i = 0; i < 6; i++) {
                var val = Math.floor(Math.random() * 65536).toString(16).padStart(4, '0');
                parts.push(val);
            }
            return '2001:db8:' + parts.slice(0, 2).join(':') + ':' + parts.slice(2).join(':');
        }

        function generateIPs() {
            var errorAlert = document.getElementById('errorAlert');
            var outputCard = document.getElementById('outputCard');
            var outputArea = document.getElementById('outputArea');
            
            errorAlert.style.display = 'none';
            outputCard.style.display = 'none';

            var version = document.getElementById('ipVersion').value;
            var howMany = parseInt(document.getElementById('howMany').value, 10);
            var cidrConstraint = document.getElementById('cidrConstraint').value.trim();
            var space = document.getElementById('addrSpace').value;

            if (isNaN(howMany) || howMany < 1 || howMany > 1000) {
                showError("Count must be a number between 1 and 1000.");
                return;
            }

            var generated = [];

            if (version === 'ipv4') {
                let minLong = 0;
                let maxLong = 0xFFFFFFFF;

                if (cidrConstraint !== "") {
                    var parts = cidrConstraint.split('/');
                    var ipStr = parts[0];
                    var maskLen = 32;
                    if (parts.length > 1) {
                        maskLen = parseInt(parts[1], 10);
                    }
                    
                    if (isNaN(maskLen) || maskLen < 0 || maskLen > 32) {
                        showError("Invalid CIDR suffix length (must be 0-32).");
                        return;
                    }

                    var ipLong = ip2long(ipStr);
                    if (ipLong === null) {
                        showError("Invalid IPv4 constraint address.");
                        return;
                    }

                    var maskLong = (maskLen === 0) ? 0 : (0xFFFFFFFF << (32 - maskLen)) >>> 0;
                    minLong = (ipLong & maskLong) >>> 0;
                    maxLong = (minLong | (~maskLong)) >>> 0;
                } else {
                    // Adjust defaults depending on space requested
                    if (space === 'private') {
                        // Pick a random block from private blocks
                        // We will allow the generator loop to pick inside full space
                        minLong = 0;
                        maxLong = 0xFFFFFFFF;
                    }
                }

                for (var i = 0; i < howMany; i++) {
                    generated.push(randomIPv4(minLong, maxLong, space));
                }

            } else {
                // IPv6
                for (var i = 0; i < howMany; i++) {
                    generated.push(generateIPv6());
                }
            }

            outputArea.value = generated.join('\n');
            outputCard.style.display = 'block';
        }

        function showError(msg) {
            var errorAlert = document.getElementById('errorAlert');
            errorAlert.innerText = msg;
            errorAlert.style.display = 'block';
        }

        function copyToClipboard() {
            var outputArea = document.getElementById('outputArea');
            outputArea.select();
            document.execCommand('copy');
            alert("All generated IP addresses copied to clipboard!");
        }
    </script>
</body>
</html>