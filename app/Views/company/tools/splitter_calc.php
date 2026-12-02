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
    <title>Split Ratio & Splitter Loss Calculator | Tools</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        .splitter-calc-container {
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

        /* Results Grid */
        .results-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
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
            font-size: 1.4rem;
            font-weight: 700;
            color: #10b981;
            font-family: 'Fira Code', monospace;
            word-break: break-all;
        }
        .value-blue {
            color: #38bdf8;
        }
    </style>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <div class="splitter-calc-container">
            <h1 class="page-title">Split Ratio & Splitter Loss Calculator</h1>
            <p class="page-subtitle">Calculate insertion loss and expected output optical power for balanced splitters and asymmetric/unbalanced tap couplers.</p>

            <!-- Input Card -->
            <div class="calculator-card">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="input-label" for="splitterMode">Splitter Category</label>
                        <select id="splitterMode" class="text-input" onchange="toggleMode()">
                            <option value="balanced" selected>Balanced / Even Splitter</option>
                            <option value="unbalanced">Unbalanced / Tap Coupler</option>
                        </select>
                    </div>

                    <div class="form-group" id="balancedGroup">
                        <label class="input-label" for="balancedRatio">Split Ratio (Even)</label>
                        <select id="balancedRatio" class="text-input" onchange="calculateSplitter()">
                            <option value="3.5" selected>1:2 Splitter (Loss ~3.5 dB)</option>
                            <option value="7.2">1:4 Splitter (Loss ~7.2 dB)</option>
                            <option value="10.5">1:8 Splitter (Loss ~10.5 dB)</option>
                            <option value="13.8">1:16 Splitter (Loss ~13.8 dB)</option>
                            <option value="17.0">1:32 Splitter (Loss ~17.0 dB)</option>
                            <option value="20.5">1:64 Splitter (Loss ~20.5 dB)</option>
                        </select>
                    </div>

                    <div class="form-group" id="unbalancedGroup" style="display: none;">
                        <label class="input-label" for="unbalancedRatio">Split Ratio (Asymmetric)</label>
                        <select id="unbalancedRatio" class="text-input" onchange="calculateSplitter()">
                            <option value="5" selected>5/95 (Tap/Through)</option>
                            <option value="10">10/90 (Tap/Through)</option>
                            <option value="15">15/85 (Tap/Through)</option>
                            <option value="20">20/80 (Tap/Through)</option>
                            <option value="30">30/70 (Tap/Through)</option>
                            <option value="40">40/60 (Tap/Through)</option>
                            <option value="50">50/50 (Tap/Through)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="inputPower">Input Optical Power (dBm)</label>
                        <input type="number" id="inputPower" class="text-input" value="3.0" step="0.1" oninput="calculateSplitter()">
                    </div>
                </div>
            </div>

            <!-- Balanced Output Grid -->
            <div class="results-grid" id="balancedResults">
                <div class="result-item">
                    <span class="result-item-label">INSERTION LOSS</span>
                    <span class="result-item-value value-blue" id="resBalLoss">3.50 dB</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">OUTPUT POWER (ALL BRANCHES)</span>
                    <span class="result-item-value" id="resBalPower">-0.50 dBm</span>
                </div>
            </div>

            <!-- Unbalanced Output Grid -->
            <div class="results-grid" id="unbalancedResults" style="display: none;">
                <div class="result-item">
                    <span class="result-item-label">TAP PORT (DROP / LOCAL CLIENT)</span>
                    <span class="result-item-value value-blue" id="resTapLoss">Loss: 14.00 dB</span>
                    <span class="result-item-value" id="resTapPower">-11.00 dBm</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">THROUGH PORT (PASS TO NEXT BOX)</span>
                    <span class="result-item-value value-blue" id="resPassLoss">Loss: 0.40 dB</span>
                    <span class="result-item-value" id="resPassPower">2.60 dBm</span>
                </div>
            </div>
        </div>
    </main>

    <script>
        function toggleMode() {
            var mode = document.getElementById('splitterMode').value;
            var balGroup = document.getElementById('balancedGroup');
            var unbalGroup = document.getElementById('unbalancedGroup');
            var balRes = document.getElementById('balancedResults');
            var unbalRes = document.getElementById('unbalancedResults');

            if (mode === 'balanced') {
                balGroup.style.display = 'flex';
                unbalGroup.style.display = 'none';
                balRes.style.display = 'grid';
                unbalRes.style.display = 'none';
            } else {
                balGroup.style.display = 'none';
                unbalGroup.style.display = 'flex';
                balRes.style.display = 'none';
                unbalRes.style.display = 'grid';
            }

            calculateSplitter();
        }

        // Tap/Through loss dictionary for unbalanced couplers
        const unbalLosses = {
            '5':  { tap: 14.0, pass: 0.4 },
            '10': { tap: 10.5, pass: 0.6 },
            '15': { tap: 8.8,  pass: 0.8 },
            '20': { tap: 7.4,  pass: 1.1 },
            '30': { tap: 5.7,  pass: 1.8 },
            '40': { tap: 4.4,  pass: 2.5 },
            '50': { tap: 3.5,  pass: 3.5 }
        };

        function calculateSplitter() {
            var mode = document.getElementById('splitterMode').value;
            var inputPower = parseFloat(document.getElementById('inputPower').value) || 0;

            if (mode === 'balanced') {
                var loss = parseFloat(document.getElementById('balancedRatio').value) || 0;
                var outPower = inputPower - loss;

                document.getElementById('resBalLoss').innerText = loss.toFixed(2) + " dB";
                document.getElementById('resBalPower').innerText = outPower.toFixed(2) + " dBm";
            } else {
                var ratio = document.getElementById('unbalancedRatio').value;
                var data = unbalLosses[ratio];
                
                var tapPower = inputPower - data.tap;
                var passPower = inputPower - data.pass;

                document.getElementById('resTapLoss').innerText = "Loss: " + data.tap.toFixed(2) + " dB";
                document.getElementById('resTapPower').innerText = tapPower.toFixed(2) + " dBm";
                
                document.getElementById('resPassLoss').innerText = "Loss: " + data.pass.toFixed(2) + " dB";
                document.getElementById('resPassPower').innerText = passPower.toFixed(2) + " dBm";
            }
        }

        // Run calculation initially
        calculateSplitter();
    </script>
</body>
</html>
