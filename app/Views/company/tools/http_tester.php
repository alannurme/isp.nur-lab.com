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

// cURL API Proxy Handler to bypass CORS and perform safe server-side requests
if (isset($_GET['api']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $raw_input = file_get_contents('php://input');
    if (!$raw_input) {
        // Fallback to post variables if raw input is empty
        $url = $_POST['url'] ?? '';
        $method = $_POST['method'] ?? 'GET';
        $headers_raw = $_POST['headers'] ?? '';
        $body = $_POST['body'] ?? '';
    } else {
        $json_data = json_decode($raw_input, true);
        $url = $json_data['url'] ?? '';
        $method = $json_data['method'] ?? 'GET';
        $headers_raw = $json_data['headers'] ?? '';
        $body = $json_data['body'] ?? '';
    }

    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        echo json_encode(['error' => 'Invalid target URL specified.']);
        exit;
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true); // Get response headers
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Allow self-signed test endpoints

    // Prepare headers
    $formatted_headers = [];
    if (!empty($headers_raw)) {
        // Raw headers can be array from JSON or newline-separated string
        if (is_array($headers_raw)) {
            foreach ($headers_raw as $h) {
                if (trim($h)) $formatted_headers[] = trim($h);
            }
        } else {
            $lines = explode("\n", $headers_raw);
            foreach ($lines as $line) {
                if (trim($line)) $formatted_headers[] = trim($line);
            }
        }
    }
    
    if (!empty($formatted_headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $formatted_headers);
    }

    // Set request body for POST/PUT/etc.
    if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE']) && !empty($body)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        $error_msg = curl_error($ch);
        echo json_encode(['error' => 'cURL Error: ' . $error_msg]);
        curl_close($ch);
        exit;
    }

    $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $response_headers_raw = substr($response, 0, $header_size);
    $response_body = substr($response, $header_size);
    $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    echo json_encode([
        'status_code' => $status_code,
        'headers' => trim($response_headers_raw),
        'body' => $response_body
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
    <title>Online HTTP Request Tester (cURL) | Tools</title>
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
        .tester-container {
            max-width: 1100px;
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
            grid-template-columns: 1fr 1fr;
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
            height: fit-content;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 1.25rem;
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
            font-size: 0.95rem !important;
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
        
        .textarea-input {
            height: 100px;
            resize: vertical;
            font-family: 'Fira Code', monospace;
            font-size: 0.85rem !important;
        }

        .submit-btn {
            background: #38bdf8;
            color: #0f172a;
            font-weight: 700;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            font-size: 1rem;
        }
        .submit-btn:hover {
            background: #0ea5e9;
            transform: translateY(-1px);
        }

        /* Result Section */
        .result-card {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .cmd-output-card {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(56, 189, 248, 0.2);
            border-radius: 8px;
            padding: 1.25rem;
            position: relative;
        }
        .cmd-text {
            font-family: 'Fira Code', monospace;
            color: #38bdf8;
            font-size: 0.85rem;
            white-space: pre-wrap;
            word-break: break-all;
            margin: 0;
            padding-right: 70px;
        }
        .copy-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: #38bdf8;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .copy-btn:hover {
            background: rgba(56, 189, 248, 0.2);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.85rem;
            width: fit-content;
        }
        .status-success {
            background: rgba(34, 197, 94, 0.15);
            color: #22c55e;
            border: 1px solid rgba(34, 197, 94, 0.25);
        }
        .status-error {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.25);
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
        <div class="tester-container">
            <h1 class="page-title">Online HTTP Request Tester</h1>
            <p class="page-subtitle">Send HTTP requests (GET, POST, PUT, DELETE) server-side to test APIs, view response codes, headers, bodies, and instantly get the equivalent cURL CLI commands.</p>

            <div class="grid-layout">
                <!-- Request Form Card -->
                <div class="calculator-card">
                    <form id="httpForm" onsubmit="sendRequest(event)">
                        <div class="form-group">
                            <label class="input-label" for="reqMethod">Request Method</label>
                            <select id="reqMethod" class="text-input" onchange="toggleBodyField(); updateCurlCmd();">
                                <option value="GET" selected>GET</option>
                                <option value="POST">POST</option>
                                <option value="PUT">PUT</option>
                                <option value="DELETE">DELETE</option>
                                <option value="PATCH">PATCH</option>
                                <option value="HEAD">HEAD</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="input-label" for="reqUrl">Target URL</label>
                            <input type="url" id="reqUrl" class="text-input" value="https://httpbin.org/get" placeholder="https://api.example.com/data" required oninput="updateCurlCmd()">
                        </div>

                        <div class="form-group">
                            <label class="input-label" for="reqHeaders">Headers (One per line, e.g. Content-Type: application/json)</label>
                            <textarea id="reqHeaders" class="text-input textarea-input" placeholder="Accept: application/json&#10;Authorization: Bearer token123" oninput="updateCurlCmd()"></textarea>
                        </div>

                        <div class="form-group" id="bodyGroup" style="display: none;">
                            <label class="input-label" for="reqBody">Request Body (Raw Data)</label>
                            <textarea id="reqBody" class="text-input textarea-input" placeholder='{"name": "test", "value": "123"}' oninput="updateCurlCmd()"></textarea>
                        </div>

                        <button type="submit" class="submit-btn" id="sendBtn">
                            <i class="fas fa-paper-plane"></i> Send Request
                        </button>
                    </form>
                </div>

                <!-- Response / CLI commands Card -->
                <div class="result-card">
                    <!-- CLI cURL command -->
                    <div class="cmd-output-card">
                        <button class="copy-btn" onclick="copyText('resCurl', 'copyBtnCurl')">
                            <i class="far fa-copy"></i> <span id="copyBtnCurl">Copy</span>
                        </button>
                        <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 8px; text-transform: uppercase; letter-spacing: 0.5px;">Equivalent cURL Command</h4>
                        <p class="cmd-text" id="resCurl">curl -X GET "https://httpbin.org/get"</p>
                    </div>

                    <!-- Status Display -->
                    <div id="statusWrapper" style="display: none;">
                        <span class="status-badge" id="statusBadge"></span>
                    </div>

                    <!-- Response Headers -->
                    <div class="cmd-output-card" id="headersWrapper" style="display: none;">
                        <button class="copy-btn" onclick="copyText('resHeaders', 'copyBtnHeaders')">
                            <i class="far fa-copy"></i> <span id="copyBtnHeaders">Copy</span>
                        </button>
                        <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 8px; text-transform: uppercase; letter-spacing: 0.5px;">Response Headers</h4>
                        <p class="cmd-text" id="resHeaders" style="color: #a7f3d0; max-height: 150px; overflow-y: auto;"></p>
                    </div>

                    <!-- Response Body -->
                    <div class="cmd-output-card" id="bodyWrapper" style="display: none;">
                        <button class="copy-btn" onclick="copyText('resBody', 'copyBtnBody')">
                            <i class="far fa-copy"></i> <span id="copyBtnBody">Copy</span>
                        </button>
                        <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 8px; text-transform: uppercase; letter-spacing: 0.5px;">Response Body</h4>
                        <p class="cmd-text" id="resBody" style="color: #e2e8f0; max-height: 250px; overflow-y: auto;"></p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function toggleBodyField() {
            var method = document.getElementById('reqMethod').value;
            var bodyGroup = document.getElementById('bodyGroup');
            if (['POST', 'PUT', 'PATCH', 'DELETE'].includes(method)) {
                bodyGroup.style.display = 'flex';
            } else {
                bodyGroup.style.display = 'none';
            }
        }

        function updateCurlCmd() {
            var method = document.getElementById('reqMethod').value;
            var url = document.getElementById('reqUrl').value.trim() || 'https://httpbin.org/get';
            var headersText = document.getElementById('reqHeaders').value.trim();
            var bodyText = document.getElementById('reqBody').value.trim();

            var cmd = `curl -X ${method} "${url}"`;

            if (headersText) {
                var lines = headersText.split('\n');
                lines.forEach(function(line) {
                    if (line.trim()) {
                        // escape double quotes
                        var escLine = line.replace(/"/g, '\\"');
                        cmd += ` \\\n  -H "${escLine}"`;
                    }
                });
            }

            if (['POST', 'PUT', 'PATCH', 'DELETE'].includes(method) && bodyText) {
                var escBody = bodyText.replace(/"/g, '\\"').replace(/\n/g, '');
                cmd += ` \\\n  -d "${escBody}"`;
            }

            document.getElementById('resCurl').innerText = cmd;
        }

        function sendRequest(e) {
            e.preventDefault();
            
            var sendBtn = document.getElementById('sendBtn');
            sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            sendBtn.disabled = true;

            var method = document.getElementById('reqMethod').value;
            var url = document.getElementById('reqUrl').value;
            var headersText = document.getElementById('reqHeaders').value;
            var bodyText = document.getElementById('reqBody').value;

            // Prepare headers array
            var headersArr = headersText.split('\n').filter(function(h) { return h.trim() !== ''; });

            // Post request to our own API endpoint proxy
            fetch('?api=1', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    url: url,
                    method: method,
                    headers: headersArr,
                    body: bodyText
                })
            })
            .then(response => response.json())
            .then(data => {
                sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Request';
                sendBtn.disabled = false;

                // Show status, headers, body elements
                document.getElementById('statusWrapper').style.display = 'block';
                var statusBadge = document.getElementById('statusBadge');
                
                if (data.error) {
                    statusBadge.className = 'status-badge status-error';
                    statusBadge.innerHTML = `<i class="fas fa-exclamation-circle"></i> Error: ${data.error}`;
                    document.getElementById('headersWrapper').style.display = 'none';
                    document.getElementById('bodyWrapper').style.display = 'none';
                } else {
                    var isSuccess = data.status_code >= 200 && data.status_code < 400;
                    statusBadge.className = 'status-badge ' + (isSuccess ? 'status-success' : 'status-error');
                    statusBadge.innerHTML = `<i class="fas ${isSuccess ? 'fa-check-circle' : 'fa-exclamation-triangle'}"></i> Status: ${data.status_code}`;
                    
                    document.getElementById('headersWrapper').style.display = 'block';
                    document.getElementById('resHeaders').innerText = data.headers;

                    document.getElementById('bodyWrapper').style.display = 'block';
                    try {
                        // Pretty format JSON if it is one
                        var parsed = JSON.parse(data.body);
                        document.getElementById('resBody').innerText = JSON.stringify(parsed, null, 2);
                    } catch (e) {
                        document.getElementById('resBody').innerText = data.body;
                    }
                }
            })
            .catch(error => {
                sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Request';
                sendBtn.disabled = false;
                
                document.getElementById('statusWrapper').style.display = 'block';
                var statusBadge = document.getElementById('statusBadge');
                statusBadge.className = 'status-badge status-error';
                statusBadge.innerHTML = `<i class="fas fa-exclamation-circle"></i> Connection/Server Error`;
            });
        }

        function copyText(elementId, btnId) {
            var text = document.getElementById(elementId).innerText;
            navigator.clipboard.writeText(text).then(function() {
                var btnText = document.getElementById(btnId);
                var originalText = btnText.innerText;
                btnText.innerText = "Copied!";
                setTimeout(function() {
                    btnText.innerText = originalText;
                }, 2000);
            });
        }

        // Run initially
        updateCurlCmd();
    </script>
</body>
</html>