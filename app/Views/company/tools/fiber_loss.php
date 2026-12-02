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
    <title>Fiber Optic Loss Budget Calculator | Tools</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        .fiber-loss-container {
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
            grid-template-columns: repeat(3, 1fr);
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
            color: #fff;
            font-family: 'Fira Code', monospace;
            word-break: break-all;
        }
        .value-green {
            color: #10b981;
        }
        .value-yellow {
            color: #fbbf24;
        }
        .value-red {
            color: #ef4444;
        }
    </style>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <div class="fiber-loss-container">
            <h1 class="page-title">Fiber Optic Loss Budget Calculator</h1>
            <p class="page-subtitle">Calculate total estimated link loss, expected receiver power, and link feasibility for single-mode/multi-mode fiber cables.</p>

            <!-- Input Card -->
            <div class="calculator-card">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="input-label" for="length">Fiber Length (km)</label>
                        <input type="number" id="length" class="text-input" value="5.0" step="0.1" min="0" oninput="calculateLoss()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="fiberType">Fiber Type & Wavelength</label>
                        <select id="fiberType" class="text-input" onchange="calculateLoss()">
                            <option value="0.35">Single-mode 1310nm (0.35 dB/km)</option>
                            <option value="0.22" selected>Single-mode 1550nm (0.22 dB/km)</option>
                            <option value="3.0">Multi-mode 850nm (3.0 dB/km)</option>
                            <option value="1.0">Multi-mode 1300nm (1.0 dB/km)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="connectors">Connectors (Pairs)</label>
                        <input type="number" id="connectors" class="text-input" value="2" min="0" oninput="calculateLoss()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="splices">Splices (No.)</label>
                        <input type="number" id="splices" class="text-input" value="4" min="0" oninput="calculateLoss()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="splitter">PON Splitter</label>
                        <select id="splitter" class="text-input" onchange="calculateLoss()">
                            <option value="0">None (P2P Link)</option>
                            <option value="3.5">1:2 Splitter (~3.5 dB Loss)</option>
                            <option value="7.2">1:4 Splitter (~7.2 dB Loss)</option>
                            <option value="10.5">1:8 Splitter (~10.5 dB Loss)</option>
                            <option value="13.8">1:16 Splitter (~13.8 dB Loss)</option>
                            <option value="17.0" selected>1:32 Splitter (~17.0 dB Loss)</option>
                            <option value="20.5">1:64 Splitter (~20.5 dB Loss)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="margin">Safety Margin (dB)</label>
                        <input type="number" id="margin" class="text-input" value="3.0" step="0.5" min="0" oninput="calculateLoss()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="txPower">TX Laser Power (dBm)</label>
                        <input type="number" id="txPower" class="text-input" value="2.5" step="0.1" oninput="calculateLoss()">
                    </div>
                </div>
            </div>

            <!-- Output Card -->
            <div class="results-grid">
                <div class="result-item">
                    <span class="result-item-label">TOTAL LINK LOSS</span>
                    <span class="result-item-value value-yellow" id="resLoss">0.00 dB</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">EXPECTED RX POWER</span>
                    <span class="result-item-value" id="resRx">0.00 dBm</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">LINK FEASIBILITY</span>
                    <span class="result-item-value" id="resStatus">-</span>
                </div>
            </div>
        </div>
    </main>

    <script>
        function calculateLoss() {
            var length = parseFloat(document.getElementById('length').value) || 0;
            var fiberLossPerKm = parseFloat(document.getElementById('fiberType').value) || 0;
            var connectors = parseInt(document.getElementById('connectors').value, 10) || 0;
            var splices = parseInt(document.getElementById('splices').value, 10) || 0;
            var splitterLoss = parseFloat(document.getElementById('splitter').value) || 0;
            var margin = parseFloat(document.getElementById('margin').value) || 0;
            var txPower = parseFloat(document.getElementById('txPower').value) || 0;

            // Connector loss = 0.5 dB per connector pair (industry standard standard limit is 0.75 dB)
            var totalConnectorLoss = connectors * 0.5;
            
            // Splice loss = 0.1 dB per splice
            var totalSpliceLoss = splices * 0.1;
            
            // Fiber attenuation loss
            var fiberAttenuation = length * fiberLossPerKm;

            // Total Link Loss calculation
            var totalLoss = fiberAttenuation + totalConnectorLoss + totalSpliceLoss + splitterLoss + margin;
            
            // Expected Rx Power
            var rxPower = txPower - totalLoss;

            // Status criteria (GPON limits are typically -8 dBm to -27 dBm)
            var statusStr = "";
            var statusClass = "";

            if (rxPower >= -27.0 && rxPower >= -28.0) {
                statusStr = "EXCELLENT (GOOD)";
                statusClass = "value-green";
            } else if (rxPower < -27.0 && rxPower >= -30.0) {
                statusStr = "MARGINAL (WARNING)";
                statusClass = "value-yellow";
            } else {
                statusStr = "UNFEASIBLE (CRITICAL)";
                statusClass = "value-red";
            }

            document.getElementById('resLoss').innerText = totalLoss.toFixed(2) + " dB";
            document.getElementById('resRx').innerText = rxPower.toFixed(2) + " dBm";
            
            var statusEl = document.getElementById('resStatus');
            statusEl.innerText = statusStr;
            statusEl.className = "result-item-value " + statusClass;
        }

        // Run calculation initially
        calculateLoss();
    </script>
</body>
</html>
