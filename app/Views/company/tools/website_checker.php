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

// API endpoint logic inside the same file
if (isset($_GET['api']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $raw_input = file_get_contents('php://input');
    $json_data = json_decode($raw_input, true);
    $url = $json_data['url'] ?? '';

    if (empty($url)) {
        echo json_encode(['error' => 'Please provide a website URL or domain name.']);
        exit;
    }

    // Sanitize and format URL
    if (strpos($url, 'http://') !== 0 && strpos($url, 'https://') !== 0) {
        $target_url = 'http://' . $url;
    } else {
        $target_url = $url;
    }

    $parsed = parse_url($target_url);
    $host = $parsed['host'] ?? '';

    if (empty($host)) {
        echo json_encode(['error' => 'Invalid URL/Domain format.']);
        exit;
    }

    // Resolve DNS IP address
    $resolved_ip = gethostbyname($host);
    if ($resolved_ip === $host) {
        // Could not resolve DNS
        echo json_encode([
            'status' => 'DOWN',
            'error' => 'DNS Resolution Failed (Domain does not exist or DNS is offline)',
            'url' => $url,
            'ip' => 'N/A',
            'response_time' => 0,
            'status_code' => 'N/A'
        ]);
        exit;
    }

    // Perform check via cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $target_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_NOBODY, true); // HEAD request only (fast)
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $start_time = microtime(true);
    $response = curl_exec($ch);
    $end_time = microtime(true);

    if (curl_errno($ch)) {
        // Server offline or port closed
        $error_msg = curl_error($ch);
        echo json_encode([
            'status' => 'DOWN',
            'error' => 'Connection Failed: ' . $error_msg,
            'url' => $target_url,
            'ip' => $resolved_ip,
            'response_time' => 0,
            'status_code' => 'N/A'
        ]);
        curl_close($ch);
        exit;
    }

    $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $response_time = round(($end_time - $start_time) * 1000); // in ms
    curl_close($ch);

    // Any response code between 200 and 499 is considered "UP" for standard sites
    $is_up = ($status_code >= 200 && $status_code < 500);

    echo json_encode([
        'status' => $is_up ? 'UP' : 'DOWN',
        'url' => $target_url,
        'ip' => $resolved_ip,
        'response_time' => $response_time,
        'status_code' => $status_code,
        'error' => $is_up ? '' : 'HTTP Server Error (Status Code: ' . $status_code . ')'
    ]);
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
    <title>Website Up or Down Checker | Tools</title>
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
        .checker-container {
            max-width: 800px;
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
        
        .calculator-card {
            background: rgba(30, 41, 59, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            margin-bottom: 1.5rem;
        }
        
        .search-row {
            display: flex;
            gap: 12px;
        }
        @media (max-width: 576px) {
            .search-row {
                flex-direction: column;
            }
        }
        
        .text-input {
            flex-grow: 1;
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

        .submit-btn {
            background: #38bdf8;
            color: #0f172a;
            font-weight: 700;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 1rem;
            white-space: nowrap;
        }
        .submit-btn:hover {
            background: #0ea5e9;
            transform: translateY(-1px);
        }

        /* Result Cards */
        .result-panel {
            display: none;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .status-hero {
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            color: #fff;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }
        .hero-up {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.2), rgba(34, 197, 94, 0.05));
            border: 1px solid rgba(34, 197, 94, 0.3);
        }
        .hero-down {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(239, 68, 68, 0.05));
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .hero-status-title {
            font-size: 2rem;
            font-weight: 800;
            margin: 0;
            letter-spacing: -0.5px;
        }
        .hero-status-desc {
            font-size: 0.95rem;
            color: #cbd5e1;
            margin: 0;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
        }
        @media (max-width: 576px) {
            .details-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .detail-item {
            background: rgba(30, 41, 59, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 10px;
            padding: 1.25rem;
            text-align: center;
        }
        .detail-label {
            font-size: 0.78rem;
            color: #94a3b8;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }
        .detail-val {
            font-size: 1.15rem;
            font-weight: 700;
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
        <div class="checker-container">
            <h1 class="page-title">Website Up or Down Checker</h1>
            <p class="page-subtitle">Instantly test if a domain name or URL is online (UP) or offline (DOWN) globally. View HTTP status codes, server IPs, and response latency.</p>

            <!-- Search Card -->
            <div class="calculator-card">
                <form id="checkForm" onsubmit="checkStatus(event)">
                    <div class="search-row">
                        <input type="text" id="targetUrl" class="text-input" placeholder="e.g. google.com or https://mywebsite.com" required>
                        <button type="submit" class="submit-btn" id="checkBtn">
                            <i class="fas fa-search"></i> Check Status
                        </button>
                    </div>
                </form>
            </div>

            <!-- Results Panel -->
            <div class="result-panel" id="resultPanel">
                <!-- Status Hero Card -->
                <div class="status-hero" id="statusHero">
                    <i class="fas fa-5x" id="statusIcon"></i>
                    <h2 class="hero-status-title" id="statusTitle">WEBSITE IS UP</h2>
                    <p class="hero-status-desc" id="statusDesc"></p>
                </div>

                <!-- Parameters details -->
                <div class="details-grid">
                    <div class="detail-item">
                        <div class="detail-label">HTTP Code</div>
                        <div class="detail-val" id="valCode">200</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Response Time</div>
                        <div class="detail-val" id="valLatency">45 ms</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Resolved IP</div>
                        <div class="detail-val" id="valIp">142.250.190.46</div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function checkStatus(e) {
            e.preventDefault();

            var checkBtn = document.getElementById('checkBtn');
            var resultPanel = document.getElementById('resultPanel');
            var urlInput = document.getElementById('targetUrl').value.trim();

            checkBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking...';
            checkBtn.disabled = true;

            // Call internal endpoint API
            fetch('?api=1', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    url: urlInput
                })
            })
            .then(response => response.json())
            .then(data => {
                checkBtn.innerHTML = '<i class="fas fa-search"></i> Check Status';
                checkBtn.disabled = false;

                if (data.error && data.status !== 'DOWN') {
                    alert(data.error);
                    return;
                }

                // Show Panel
                resultPanel.style.display = 'flex';

                var statusHero = document.getElementById('statusHero');
                var statusIcon = document.getElementById('statusIcon');
                var statusTitle = document.getElementById('statusTitle');
                var statusDesc = document.getElementById('statusDesc');

                var valCode = document.getElementById('valCode');
                var valLatency = document.getElementById('valLatency');
                var valIp = document.getElementById('valIp');

                valCode.innerText = data.status_code;
                valLatency.innerText = data.response_time > 0 ? (data.response_time + ' ms') : 'N/A';
                valIp.innerText = data.ip;

                if (data.status === 'UP') {
                    statusHero.className = 'status-hero hero-up';
                    statusIcon.className = 'fas fa-check-circle fa-5x';
                    statusIcon.style.color = '#22c55e';
                    statusTitle.innerText = 'WEBSITE IS ONLINE (UP)';
                    statusTitle.style.color = '#22c55e';
                    statusDesc.innerText = `Successfully connected to ${data.url}. The server responded correctly.`;
                } else {
                    statusHero.className = 'status-hero hero-down';
                    statusIcon.className = 'fas fa-exclamation-circle fa-5x';
                    statusIcon.style.color = '#ef4444';
                    statusTitle.innerText = 'WEBSITE IS OFFLINE (DOWN)';
                    statusTitle.style.color = '#ef4444';
                    statusDesc.innerText = data.error || `Could not connect to ${data.url}. The server is unreachable or failed to respond.`;
                }
            })
            .catch(error => {
                checkBtn.innerHTML = '<i class="fas fa-search"></i> Check Status';
                checkBtn.disabled = false;
                alert('An error occurred while trying to check the website status.');
            });
        }
    </script>
</body>
</html>