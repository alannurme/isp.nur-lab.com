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
    <title>OLT & PON Capacity Planner | Tools</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        .planner-container {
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
        @media (max-width: 768px) {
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
            font-size: 1.3rem;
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
        <div class="planner-container">
            <h1 class="page-title">OLT & PON Capacity Planner</h1>
            <p class="page-subtitle">Simulate OLT capacity and client subscriptions per PON port based on speed packages, split limits, and contention ratios.</p>

            <!-- Input Card -->
            <div class="calculator-card">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="input-label" for="tech">PON Technology</label>
                        <select id="tech" class="text-input" onchange="calculatePlanner()">
                            <option value="2488" selected>GPON (2.48 Gbps / 1.24 Gbps)</option>
                            <option value="1250">EPON (1.25 Gbps / 1.25 Gbps)</option>
                            <option value="10000">XG-PON (10.0 Gbps / 2.50 Gbps)</option>
                            <option value="10001">XGS-PON (10.0 Gbps / 10.0 Gbps)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="splitLimit">Physical Split Limit</label>
                        <select id="splitLimit" class="text-input" onchange="calculatePlanner()">
                            <option value="32">1:32 Split</option>
                            <option value="64" selected>1:64 Split</option>
                            <option value="128">1:128 Split</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="userSpeed">Package Speed per User (Mbps)</label>
                        <input type="number" id="userSpeed" class="text-input" value="10" min="1" oninput="calculatePlanner()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="contention">Oversubscription Ratio (1:X)</label>
                        <input type="number" id="contention" class="text-input" value="8" min="1" oninput="calculatePlanner()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="activeUsers">Connected Clients (ONU/ONT)</label>
                        <input type="number" id="activeUsers" class="text-input" value="45" min="0" oninput="calculatePlanner()">
                    </div>
                </div>
            </div>

            <!-- Results Grid -->
            <div class="results-grid">
                <div class="result-item">
                    <span class="result-item-label">PON PORT CAPACITY (DL)</span>
                    <span class="result-item-value value-blue" id="resCapacity">2.48 Gbps</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">EFFECTIVE BANDWIDTH PER USER</span>
                    <span class="result-item-value value-blue" id="resEffBandwidth">1.25 Mbps</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">PEAK CONCURRENCY DEMAND</span>
                    <span class="result-item-value" id="resPeakDemand">56.25 Mbps</span>
                </div>

                <div class="result-item">
                    <span class="result-item-label">MAX LOGICAL SUBSCRIBERS</span>
                    <span class="result-item-value value-green" id="resMaxBandwidthSub">1990 Users</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">PORT UTILIZATION</span>
                    <span class="result-item-value" id="resUtilization">2.26 %</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">PORT STATUS</span>
                    <span class="result-item-value" id="resStatus">-</span>
                </div>
            </div>
        </div>
    </main>

    <script>
        function calculatePlanner() {
            var capacityVal = parseFloat(document.getElementById('tech').value);
            var splitLimit = parseInt(document.getElementById('splitLimit').value, 10);
            var userSpeed = parseFloat(document.getElementById('userSpeed').value) || 1;
            var contention = parseFloat(document.getElementById('contention').value) || 1;
            var activeUsers = parseInt(document.getElementById('activeUsers').value, 10) || 0;

            // Downstream capacity text
            var capText = (capacityVal >= 10000) ? "10.00 Gbps" : (capacityVal / 1000).toFixed(2) + " Gbps";
            document.getElementById('resCapacity').innerText = capText;

            // Effective bandwidth per user (committed information rate estimation based on oversubscription)
            var effBandwidth = userSpeed / contention;
            document.getElementById('resEffBandwidth').innerText = effBandwidth.toFixed(2) + " Mbps";

            // Peak concurrency bandwidth demand for active users
            var peakDemand = activeUsers * effBandwidth;
            document.getElementById('resPeakDemand').innerText = peakDemand.toFixed(2) + " Mbps";

            // Max logical subscribers capacity by bandwidth constraints
            var maxLogicalSubscribers = Math.floor(capacityVal / effBandwidth);
            document.getElementById('resMaxBandwidthSub').innerText = maxLogicalSubscribers + " Users";

            // Port utilization percentage
            var utilization = (peakDemand / capacityVal) * 100;
            document.getElementById('resUtilization').innerText = utilization.toFixed(2) + " %";

            // Status checks based on physical split limit and bandwidth limits
            var statusStr = "";
            var statusClass = "";

            if (activeUsers > splitLimit) {
                statusStr = "OVERLIMIT (PHYSICAL SPLIT EXCEEDED)";
                statusClass = "value-red";
            } else {
                if (utilization < 70) {
                    statusStr = "HEALTHY (GOOD)";
                    statusClass = "value-green";
                } else if (utilization >= 70 && utilization < 90) {
                    statusStr = "HEAVY LOAD (WARNING)";
                    statusClass = "value-yellow";
                } else {
                    statusStr = "CONGESTED (CRITICAL)";
                    statusClass = "value-red";
                }
            }

            var statusEl = document.getElementById('resStatus');
            statusEl.innerText = statusStr;
            statusEl.className = "result-item-value " + statusClass;
        }

        // Run initially
        calculatePlanner();
    </script>
</body>
</html>
