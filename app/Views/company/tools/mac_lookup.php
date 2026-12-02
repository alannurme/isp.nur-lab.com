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
    <title>MAC Address Lookup | Tools</title>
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
            word-break: break-all;
        }
        .value-green {
            color: #10b981;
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
        <div class="subnet-calculator-container">
            <h1 class="page-title">MAC Address Lookup</h1>
            <p class="page-subtitle">Identify MAC address vendor details (OUI) and automatically format MAC addresses into different standards.</p>
            
            <!-- Error message container -->
            <div id="errorAlert" class="error-message"></div>

            <!-- Input Card -->
            <div class="calculator-card">
                <label class="input-label" for="macInput">MAC address</label>
                <div class="text-input-wrapper">
                    <input type="text" id="macInput" class="text-input" value="4C:5E:0C:11:22:33" autocomplete="off" placeholder="e.g. 4C:5E:0C:11:22:33">
                </div>
                <div class="input-help-text">Any format works — colons, hyphens, dots, or bare hex.</div>
                
                <!-- Quick presets -->
                <div class="presets-container">
                    <button class="preset-pill" onclick="setPreset('4C:5E:0C:11:22:33')">4C:5E:0C:11:22:33</button>
                    <button class="preset-pill" onclick="setPreset('00-1B-54-AA-BB-CC')">00-1B-54-AA-BB-CC</button>
                    <button class="preset-pill" onclick="setPreset('0418.d611.2233')">0418.d611.2233</button>
                    <button class="preset-pill" onclick="setPreset('B827EB123456')">B827EB123456</button>
                </div>
            </div>

            <!-- Results Grid -->
            <div class="results-grid">
                <div class="result-item">
                    <span class="result-item-label">VENDOR</span>
                    <span class="result-item-value value-green" id="resVendor">Routerboard.com (MikroTik)</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">OUI PREFIX</span>
                    <span class="result-item-value" id="resOUI">4C5E0C</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">COLON FORMAT</span>
                    <span class="result-item-value" id="resColon">4C:5E:0C:11:22:33</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">HYPHEN FORMAT</span>
                    <span class="result-item-value" id="resHyphen">4C-5E-0C-11-22-33</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">CISCO DOT FORMAT</span>
                    <span class="result-item-value" id="resCisco">4C5E.0C11.2233</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">BARE HEX</span>
                    <span class="result-item-value" id="resBare">4C5E0C112233</span>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Local directory of well-known OUIs
        const localOUIs = {
            '4C5E0C': 'Routerboard.com (MikroTik)',
            'D4CA6D': 'Routerboard.com (MikroTik)',
            'E828C1': 'Routerboard.com (MikroTik)',
            '64D154': 'Routerboard.com (MikroTik)',
            '001B54': 'Cisco Systems, Inc',
            '00000C': 'Cisco Systems, Inc',
            '000AF3': 'Cisco Systems, Inc',
            '0418D6': 'Ubiquiti Networks, Inc',
            'DC9FDB': 'Ubiquiti Networks, Inc',
            'B827EB': 'Raspberry Pi Foundation',
            'DCA632': 'Raspberry Pi Trading Ltd',
            '000C29': 'VMware, Inc',
            '000569': 'VMware, Inc',
            '005056': 'VMware, Inc',
            '00155D': 'Microsoft Corporation',
            '3C08F6': 'TP-Link Technologies Co., Ltd.',
            'B04E26': 'TP-Link Technologies Co., Ltd.',
            'F43E61': 'TP-Link Technologies Co., Ltd.',
            '00E04C': 'Realtek Semiconductor Corp.',
            '00E0F8': 'Realtek Semiconductor Corp.',
            '002682': 'Huawei Technologies Co., Ltd.',
            'F83DFF': 'Huawei Technologies Co., Ltd.',
            'E0247F': 'Huawei Technologies Co., Ltd.',
            '00107A': 'Intel Corporation',
            '001E67': 'Intel Corporation',
            'A03D6F': 'Apple, Inc.',
            'F01898': 'Apple, Inc.',
            'AC3C0B': 'Apple, Inc.',
            '001A11': 'Google, Inc.',
            '3C5AB4': 'Google, Inc.',
            'E4D53D': 'Samsung Electronics Co.,Ltd',
            '70D10E': 'Samsung Electronics Co.,Ltd',
            'FC3497': 'Samsung Electronics Co.,Ltd',
            'F887F1': 'Xiaomi Communications Co., Ltd',
            '640980': 'Xiaomi Communications Co., Ltd',
            'E043DB': 'Shenzhen Bilian Electronic Co., Ltd.'
        };

        let apiDebounceTimeout;

        document.getElementById('macInput').addEventListener('input', function() {
            var val = this.value;
            clearTimeout(apiDebounceTimeout);
            apiDebounceTimeout = setTimeout(() => {
                lookupMac(val);
            }, 300);
        });

        function setPreset(val) {
            document.getElementById('macInput').value = val;
            lookupMac(val);
        }

        function cleanHex(str) {
            return str.replace(/[^0-9a-fA-F]/g, '').toUpperCase();
        }

        function formatColon(hex) {
            return hex.match(/.{1,2}/g).join(':');
        }

        function formatHyphen(hex) {
            return hex.match(/.{1,2}/g).join('-');
        }

        function formatCisco(hex) {
            return hex.match(/.{1,4}/g).join('.');
        }

        function lookupMac(macInput) {
            const errorAlert = document.getElementById('errorAlert');
            errorAlert.style.display = 'none';

            let clean = cleanHex(macInput);
            if (clean.length < 6) {
                showError("Please enter at least 6 hex characters of the MAC address.");
                return;
            }

            // Pads with zeros if partial MAC is supplied
            let fullHex = clean.padEnd(12, '0').substring(0, 12);
            let oui = fullHex.substring(0, 6);

            document.getElementById('resOUI').innerText = oui;
            document.getElementById('resColon').innerText = formatColon(fullHex);
            document.getElementById('resHyphen').innerText = formatHyphen(fullHex);
            document.getElementById('resCisco').innerText = formatCisco(fullHex);
            document.getElementById('resBare').innerText = fullHex;

            // 1. Try local lookups first
            if (localOUIs[oui]) {
                document.getElementById('resVendor').innerText = localOUIs[oui];
            } else {
                // 2. Fetch from free public API
                document.getElementById('resVendor').innerText = "Loading from API...";
                fetch(`https://api.macvendors.com/${oui}`)
                    .then(response => {
                        if (!response.ok) throw new Error("Not Found");
                        return response.text();
                    })
                    .then(vendor => {
                        document.getElementById('resVendor').innerText = vendor;
                    })
                    .catch(() => {
                        document.getElementById('resVendor').innerText = "Unknown / Unassigned OUI";
                    });
            }
        }

        function showError(msg) {
            var errorAlert = document.getElementById('errorAlert');
            errorAlert.innerText = msg;
            errorAlert.style.display = 'block';
        }

        // Initialize lookup
        lookupMac(document.getElementById('macInput').value);
    </script>
</body>
</html>