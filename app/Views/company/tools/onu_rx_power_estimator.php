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
    <title>ONU RX Power Estimator | Tools</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../includes/favicon.php')) {
        include __DIR__ . '/../../includes/favicon.php';
    }
    ?>
    <style>
        .estimator-container {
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
        
        .grid-layout {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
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
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.25rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .form-group.full-width {
            grid-column: span 2;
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
        
        .result-card {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            min-height: 300px;
        }
        
        .rx-value {
            font-size: 4rem;
            font-weight: 800;
            line-height: 1;
            margin: 1rem 0;
            transition: color 0.3s ease;
        }
        
        .rx-status-badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-optimal {
            background: rgba(34, 197, 94, 0.15);
            color: #22c55e;
            border: 1px solid rgba(34, 197, 94, 0.25);
        }
        .status-warning {
            background: rgba(234, 179, 8, 0.15);
            color: #eab308;
            border: 1px solid rgba(234, 179, 8, 0.25);
        }
        .status-critical {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.25);
        }
        
        .loss-breakdown {
            width: 100%;
            margin-top: 1.5rem;
            border-top: 1px dashed rgba(255, 255, 255, 0.1);
            padding-top: 1rem;
            text-align: left;
        }
        .loss-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            color: #94a3b8;
            margin-bottom: 6px;
        }
        .loss-row strong {
            color: #fff;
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
        <div class="estimator-container">
            <h1 class="page-title">ONU RX Power Estimator</h1>
            <p class="page-subtitle">Calculate optical loss budget in FTTH networks and estimate the expected signal level (dBm) at the customer ONU.</p>

            <div class="grid-layout">
                <!-- Input Card -->
                <div class="calculator-card">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="input-label" for="oltTx">OLT TX Power (dBm)</label>
                            <input type="number" step="0.1" id="oltTx" class="text-input" value="3.0" oninput="calculateEstimates()">
                        </div>

                        <div class="form-group">
                            <label class="input-label" for="wavelength">Wavelength</label>
                            <select id="wavelength" class="text-input" onchange="calculateEstimates()">
                                <option value="1490">1490 nm (Downstream - 0.25 dB/km)</option>
                                <option value="1310">1310 nm (Upstream - 0.35 dB/km)</option>
                                <option value="1550">1550 nm (CATV - 0.22 dB/km)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="input-label" for="distance">Fiber Distance (km)</label>
                            <input type="number" step="0.01" id="distance" class="text-input" value="1.5" oninput="calculateEstimates()">
                        </div>

                        <div class="form-group">
                            <label class="input-label" for="splitter">Primary Splitter</label>
                            <select id="splitter" class="text-input" onchange="calculateEstimates()">
                                <option value="0">None</option>
                                <option value="3.5">1:2 (~3.5 dB loss)</option>
                                <option value="7.2">1:4 (~7.2 dB loss)</option>
                                <option value="10.5" selected>1:8 (~10.5 dB loss)</option>
                                <option value="13.8">1:16 (~13.8 dB loss)</option>
                                <option value="17.0">1:32 (~17.0 dB loss)</option>
                                <option value="20.5">1:64 (~20.5 dB loss)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="input-label" for="subSplitter">Secondary Splitter (Optional)</label>
                            <select id="subSplitter" class="text-input" onchange="calculateEstimates()">
                                <option value="0" selected>None</option>
                                <option value="3.5">1:2 (~3.5 dB loss)</option>
                                <option value="7.2">1:4 (~7.2 dB loss)</option>
                                <option value="10.5">1:8 (~10.5 dB loss)</option>
                                <option value="13.8">1:16 (~13.8 dB loss)</option>
                                <option value="17.0">1:32 (~17.0 dB loss)</option>
                                <option value="20.5">1:64 (~20.5 dB loss)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="input-label" for="splices">Number of Splices</label>
                            <input type="number" id="splices" class="text-input" value="4" oninput="calculateEstimates()">
                        </div>

                        <div class="form-group">
                            <label class="input-label" for="connectors">Number of Connectors</label>
                            <input type="number" id="connectors" class="text-input" value="4" oninput="calculateEstimates()">
                        </div>

                        <div class="form-group">
                            <label class="input-label" for="margin">Safety Margin (dB)</label>
                            <input type="number" step="0.1" id="margin" class="text-input" value="1.0" oninput="calculateEstimates()">
                        </div>
                    </div>
                </div>

                <!-- Result Display Card -->
                <div class="result-card">
                    <span style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; font-weight: 600;">Estimated ONU RX Signal</span>
                    <div class="rx-value" id="rxValue">-22.50 dBm</div>
                    <span class="rx-status-badge status-optimal" id="rxStatus">Optimal Signal</span>

                    <div class="loss-breakdown">
                        <div class="loss-row">
                            <span>Wavelength Loss:</span>
                            <span id="waveLossText">0.38 dB</span>
                        </div>
                        <div class="loss-row">
                            <span>Splitter Loss:</span>
                            <span id="splitLossText">10.50 dB</span>
                        </div>
                        <div class="loss-row">
                            <span>Splice & Conn Loss:</span>
                            <span id="spliceConnLossText">1.20 dB</span>
                        </div>
                        <div class="loss-row">
                            <span>Safety Margin:</span>
                            <span id="marginText">1.00 dB</span>
                        </div>
                        <div class="loss-row" style="border-top: 1px solid rgba(255,255,255,0.05); padding-top: 6px; margin-top: 6px; font-weight: 600;">
                            <span style="color: #fff;">Total Optical Loss:</span>
                            <span style="color: #38bdf8;" id="totalLossText">13.08 dB</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function calculateEstimates() {
            var oltTx = parseFloat(document.getElementById('oltTx').value) || 0;
            var wavelength = document.getElementById('wavelength').value;
            var distance = parseFloat(document.getElementById('distance').value) || 0;
            var splitter = parseFloat(document.getElementById('splitter').value) || 0;
            var subSplitter = parseFloat(document.getElementById('subSplitter').value) || 0;
            var splices = parseInt(document.getElementById('splices').value) || 0;
            var connectors = parseInt(document.getElementById('connectors').value) || 0;
            var margin = parseFloat(document.getElementById('margin').value) || 0;

            // Loss constants
            var fiberLossPerKm = 0.25; // default 1490nm
            if (wavelength === '1310') fiberLossPerKm = 0.35;
            if (wavelength === '1550') fiberLossPerKm = 0.22;

            var spliceLossPerUnit = 0.1; // dB
            var connLossPerUnit = 0.2; // dB

            // Math
            var totalFiberLoss = distance * fiberLossPerKm;
            var totalSplitterLoss = splitter + subSplitter;
            var totalSpliceConnLoss = (splices * spliceLossPerUnit) + (connectors * connLossPerUnit);
            var totalLoss = totalFiberLoss + totalSplitterLoss + totalSpliceConnLoss + margin;
            
            var expectedRx = oltTx - totalLoss;

            // Update UI
            document.getElementById('waveLossText').textContent = totalFiberLoss.toFixed(2) + ' dB';
            document.getElementById('splitLossText').textContent = totalSplitterLoss.toFixed(2) + ' dB';
            document.getElementById('spliceConnLossText').textContent = totalSpliceConnLoss.toFixed(2) + ' dB';
            document.getElementById('marginText').textContent = margin.toFixed(2) + ' dB';
            document.getElementById('totalLossText').textContent = totalLoss.toFixed(2) + ' dB';
            
            var rxEl = document.getElementById('rxValue');
            rxEl.textContent = expectedRx.toFixed(2) + ' dBm';

            var statusEl = document.getElementById('rxStatus');

            // Gauge classification
            // Optimal: -15 to -24.9 dBm
            // Warning (Low): -25 to -27.9 dBm
            // Critical (Low): -28 dBm or worse
            // Warning (High/Too Hot): -8 to -14.9 dBm
            // Critical (High/Overload): better than -8 dBm
            if (expectedRx >= -25 && expectedRx <= -15) {
                statusEl.className = 'rx-status-badge status-optimal';
                statusEl.textContent = 'Optimal Signal';
                rxEl.style.color = '#22c55e';
            } else if ((expectedRx < -25 && expectedRx >= -28) || (expectedRx > -15 && expectedRx <= -8)) {
                statusEl.className = 'rx-status-badge status-warning';
                statusEl.textContent = expectedRx < -25 ? 'Low Signal Warning' : 'Too Strong Warning';
                rxEl.style.color = '#eab308';
            } else {
                statusEl.className = 'rx-status-badge status-critical';
                statusEl.textContent = expectedRx < -28 ? 'Critical (Loss of Signal)' : 'Critical (OLT/ONU Overload)';
                rxEl.style.color = '#ef4444';
            }
        }

        // Initialize estimates on load
        document.addEventListener('DOMContentLoaded', calculateEstimates);
    </script>
</body>
</html>
