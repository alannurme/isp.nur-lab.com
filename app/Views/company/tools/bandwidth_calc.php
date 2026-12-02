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
    <title>Bandwidth & Download Time Calculator | Tools</title>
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
        .bandwidth-container {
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
            font-size: 1.2rem;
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
        .value-yellow {
            color: #fbbf24;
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
        <div class="bandwidth-container">
            <h1 class="page-title">Bandwidth & Download Time Calculator</h1>
            <p class="page-subtitle">Convert network line speeds (e.g. Mbps) to actual download speeds (e.g. MB/s) and estimate the download time for files.</p>

            <!-- Input Card -->
            <div class="calculator-card">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="input-label" for="speed">Internet Speed</label>
                        <input type="number" id="speed" class="text-input" value="10" step="any" min="0" oninput="calculateBandwidth()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="speedUnit">Speed Unit</label>
                        <select id="speedUnit" class="text-input" onchange="calculateBandwidth()">
                            <option value="Mbps" selected>Mbps (Megabits per second)</option>
                            <option value="Kbps">Kbps (Kilobits per second)</option>
                            <option value="Gbps">Gbps (Gigabits per second)</option>
                            <option value="MB/s">MB/s (Megabytes per second)</option>
                            <option value="KB/s">KB/s (Kilobytes per second)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="fileSize">File Size (GB)</label>
                        <input type="number" id="fileSize" class="text-input" value="5" step="any" min="0" oninput="calculateBandwidth()">
                    </div>
                </div>
            </div>

            <!-- Conversion Outputs -->
            <div class="section-header">
                <i class="fas fa-exchange-alt" style="color: #38bdf8;"></i> Equivalent Speed Rates
            </div>
            <div class="results-grid">
                <div class="result-item">
                    <span class="result-item-label">LINE SPEED (ISP PACKAGE)</span>
                    <span class="result-item-value value-blue" id="resLineSpeed">10.00 Mbps</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">ACTUAL DOWNLOAD SPEED</span>
                    <span class="result-item-value value-green" id="resDownloadSpeed">1.25 MB/s</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">TRANSFER RATE (KILOBITS)</span>
                    <span class="result-item-value" id="resKbpsSpeed">10,000 Kbps</span>
                </div>
            </div>

            <!-- Download Time Estimator -->
            <div class="section-header">
                <i class="fas fa-clock" style="color: #fbbf24;"></i> Download Time Estimation
            </div>
            <div class="results-grid">
                <div class="result-item">
                    <span class="result-item-label">YOUR FILE SIZE</span>
                    <span class="result-item-value value-yellow" id="resUserFileSize">5.00 GB</span>
                </div>
                <div class="result-item" style="grid-column: span 2;">
                    <span class="result-item-label">ESTIMATED DOWNLOAD TIME</span>
                    <span class="result-item-value value-yellow" id="resUserDownloadTime">00:00:00</span>
                </div>
            </div>

            <!-- Common Size Estimators -->
            <div class="section-header">
                <i class="fas fa-list" style="color: #cbd5e1;"></i> Estimated Times for Common Sizes
            </div>
            <div class="results-grid">
                <div class="result-item">
                    <span class="result-item-label">1 GB MOVIE FILE</span>
                    <span class="result-item-value" id="resCommon1">00:00:00</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">10 GB HD VIDEO / SOFTWARE</span>
                    <span class="result-item-value" id="resCommon10">00:00:00</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">50 GB GAME / OS IMAGE</span>
                    <span class="result-item-value" id="resCommon50">00:00:00</span>
                </div>
            </div>
        </div>
    </main>

    <script>
        function calculateBandwidth() {
            var speed = parseFloat(document.getElementById('speed').value);
            if (isNaN(speed) || speed < 0) speed = 0;
            var unit = document.getElementById('speedUnit').value;
            var fileSizeGb = parseFloat(document.getElementById('fileSize').value);
            if (isNaN(fileSizeGb) || fileSizeGb < 0) fileSizeGb = 0;

            // Step 1: Normalize speed to bits per second (bps)
            var bps = 0;
            switch (unit) {
                case 'Mbps': bps = speed * 1000000; break;
                case 'Kbps': bps = speed * 1000; break;
                case 'Gbps': bps = speed * 1000000000; break;
                case 'MB/s': bps = speed * 8 * 1000000; break; // 1 MB = 8 Mb
                case 'KB/s': bps = speed * 8 * 1000; break;
            }

            // Step 2: Show equivalent speeds
            var mbpsVal = bps / 1000000;
            var mbytesVal = mbpsVal / 8;
            var kbpsVal = bps / 1000;

            document.getElementById('resLineSpeed').innerText = mbpsVal.toFixed(2) + " Mbps";
            document.getElementById('resDownloadSpeed').innerText = mbytesVal.toFixed(2) + " MB/s";
            document.getElementById('resKbpsSpeed').innerText = kbpsVal.toLocaleString(undefined, {maximumFractionDigits: 0}) + " Kbps";

            // Step 3: Estimate user file size download time
            // 1 GB = 1000 * 1000 * 1000 Bytes = 8 * 10^9 bits
            // We use standard 1000-based decimal transmission for ISP bandwidth and storage estimation.
            document.getElementById('resUserFileSize').innerText = fileSizeGb.toFixed(2) + " GB";
            
            var userBits = fileSizeGb * 8 * 1000 * 1000 * 1000;
            document.getElementById('resUserDownloadTime').innerText = formatTime(userBits, bps);

            // Step 4: Common Sizes Estimations
            // 1 GB, 10 GB, 50 GB
            document.getElementById('resCommon1').innerText = formatTime(1 * 8 * 1000 * 1000 * 1000, bps);
            document.getElementById('resCommon10').innerText = formatTime(10 * 8 * 1000 * 1000 * 1000, bps);
            document.getElementById('resCommon50').innerText = formatTime(50 * 8 * 1000 * 1000 * 1000, bps);
        }

        function formatTime(bits, bps) {
            if (bps === 0) return "Infinite (Speed is 0)";
            var seconds = bits / bps;
            
            var days = Math.floor(seconds / 86400);
            seconds %= 86400;
            var hours = Math.floor(seconds / 3600);
            seconds %= 3600;
            var minutes = Math.floor(seconds / 60);
            var secs = Math.floor(seconds % 60);

            var timeStr = "";
            if (days > 0) timeStr += days + "d ";
            
            // Pad hours, minutes, seconds
            timeStr += String(hours).padStart(2, '0') + ":" + 
                       String(minutes).padStart(2, '0') + ":" + 
                       String(secs).padStart(2, '0');
            
            return timeStr;
        }

        // Run initially
        calculateBandwidth();
    </script>
</body>
</html>