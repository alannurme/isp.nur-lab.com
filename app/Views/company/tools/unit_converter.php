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
    <title>Data Unit Converter | Tools</title>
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
        .converter-container {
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
        
        .form-row {
            display: flex;
            gap: 12px;
            align-items: flex-end;
        }
        @media (max-width: 640px) {
            .form-row {
                flex-direction: column;
                align-items: stretch;
            }
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .flex-grow-1 {
            flex: 1;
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
        
        .section-header {
            font-size: 1rem;
            font-weight: 700;
            color: #fff;
            margin: 1.5rem 0 0.8rem;
            display: flex;
            align-items: center;
            gap: 8px;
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
        @media (max-width: 768px) {
            .results-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 480px) {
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
            font-size: 1.15rem;
            font-weight: 700;
            color: #fff;
            font-family: 'Fira Code', monospace;
            word-break: break-all;
        }
        .value-green {
            color: #10b981;
        }
        .value-blue {
            color: #38bdf8;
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
        <div class="converter-container">
            <h1 class="page-title">Data Unit Converter</h1>
            <p class="page-subtitle">Convert data rates (networking speeds in bits) and storage sizes (file sizes in bytes) dynamically in real-time.</p>

            <!-- Input Card -->
            <div class="calculator-card">
                <div class="form-row">
                    <div class="form-group flex-grow-1">
                        <label class="input-label" for="convValue">Enter Value</label>
                        <input type="number" id="convValue" class="text-input" value="1" step="any" oninput="calculateUnits()">
                    </div>

                    <div class="form-group" style="min-width: 250px;">
                        <label class="input-label" for="convUnit">From Unit</label>
                        <select id="convUnit" class="text-input" onchange="calculateUnits()">
                            <optgroup label="Bits (Bandwidth / Speed)">
                                <option value="b" selected>bits (b)</option>
                                <option value="Kb">Kilobits (Kb)</option>
                                <option value="Mb">Megabits (Mb)</option>
                                <option value="Gb">Gigabits (Gb)</option>
                                <option value="Tb">Terabits (Tb)</option>
                            </optgroup>
                            <optgroup label="Bytes (File Size / Storage)">
                                <option value="B">Bytes (B)</option>
                                <option value="KB">Kilobytes (KB)</option>
                                <option value="MB">Megabytes (MB)</option>
                                <option value="GB">Gigabytes (GB)</option>
                                <option value="TB">Terabytes (TB)</option>
                            </optgroup>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Bits Outputs -->
            <div class="section-header">
                <i class="fas fa-network-wired" style="color: #38bdf8;"></i> Network Speeds (Bits)
            </div>
            <div class="results-grid">
                <div class="result-item">
                    <span class="result-item-label">bits (b)</span>
                    <span class="result-item-value value-blue" id="res_b">0</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Kilobits (Kb)</span>
                    <span class="result-item-value value-blue" id="res_Kb">0</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Megabits (Mb)</span>
                    <span class="result-item-value value-blue" id="res_Mb">0</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Gigabits (Gb)</span>
                    <span class="result-item-value value-blue" id="res_Gb">0</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Terabits (Tb)</span>
                    <span class="result-item-value value-blue" id="res_Tb">0</span>
                </div>
            </div>

            <!-- Bytes Outputs -->
            <div class="section-header">
                <i class="fas fa-hdd" style="color: #10b981;"></i> Storage & File Sizes (Bytes)
            </div>
            <div class="results-grid">
                <div class="result-item">
                    <span class="result-item-label">Bytes (B)</span>
                    <span class="result-item-value value-green" id="res_B">0</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Kilobytes (KB)</span>
                    <span class="result-item-value value-green" id="res_KB">0</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Megabytes (MB)</span>
                    <span class="result-item-value value-green" id="res_MB">0</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Gigabytes (GB)</span>
                    <span class="result-item-value value-green" id="res_GB">0</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">Terabytes (TB)</span>
                    <span class="result-item-value value-green" id="res_TB">0</span>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Multipliers relative to bits (1 bit)
        // Storage units standard uses 1024 base for KB/MB/GB/TB relative to Bytes
        // Speed units uses 1000 base for Kb/Mb/Gb/Tb relative to bits
        
        function calculateUnits() {
            var val = parseFloat(document.getElementById('convValue').value);
            if (isNaN(val) || val < 0) {
                val = 0;
            }
            var unit = document.getElementById('convUnit').value;

            // Step 1: Convert input to bits (base value)
            var bits = 0;
            switch (unit) {
                case 'b':  bits = val; break;
                case 'Kb': bits = val * 1000; break;
                case 'Mb': bits = val * 1000000; break;
                case 'Gb': bits = val * 1000000000; break;
                case 'Tb': bits = val * 1000000000000; break;
                case 'B':  bits = val * 8; break;
                case 'KB': bits = val * 8 * 1024; break;
                case 'MB': bits = val * 8 * 1024 * 1024; break;
                case 'GB': bits = val * 8 * 1024 * 1024 * 1024; break;
                case 'TB': bits = val * 8 * 1024 * 1024 * 1024 * 1024; break;
            }

            // Step 2: Convert bits to all other formats and render
            document.getElementById('res_b').innerText = formatNum(bits) + " b";
            document.getElementById('res_Kb').innerText = formatNum(bits / 1000) + " Kb";
            document.getElementById('res_Mb').innerText = formatNum(bits / 1000000) + " Mb";
            document.getElementById('res_Gb').innerText = formatNum(bits / 1000000000) + " Gb";
            document.getElementById('res_Tb').innerText = formatNum(bits / 1000000000000) + " Tb";

            var bytes = bits / 8;
            document.getElementById('res_B').innerText = formatNum(bytes) + " B";
            document.getElementById('res_KB').innerText = formatNum(bytes / 1024) + " KB";
            document.getElementById('res_MB').innerText = formatNum(bytes / (1024 * 1024)) + " MB";
            document.getElementById('res_GB').innerText = formatNum(bytes / (1024 * 1024 * 1024)) + " GB";
            document.getElementById('res_TB').innerText = formatNum(bytes / (1024 * 1024 * 1024 * 1024)) + " TB";
        }

        function formatNum(num) {
            if (num === 0) return "0";
            // Clean decimal points
            if (num % 1 === 0) {
                return num.toLocaleString();
            }
            // If very small, use scientific notation, else limit to 6 decimals
            if (num < 0.00001) {
                return num.toExponential(4);
            }
            return parseFloat(num.toFixed(6)).toLocaleString(undefined, {maximumFractionDigits: 6});
        }

        // Run initially
        calculateUnits();
    </script>
</body>
</html>