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

if (!function_exists('readSocket')) {
    function readSocket($socket, &$log) {
        $response = "";
        while (($line = fgets($socket, 512)) !== false) {
            $response .= $line;
            if (substr($line, 3, 1) === " ") {
                break;
            }
        }
        $log[] = "S: " . trim($response);
        return $response;
    }
}

if (!function_exists('writeSocket')) {
    function writeSocket($socket, $data, &$log) {
        $log[] = "C: " . trim($data);
        fwrite($socket, $data . "\r\n");
    }
}

// API endpoint logic inside the same file
if (isset($_GET['api']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $raw_input = file_get_contents('php://input');
    $json_data = json_decode($raw_input, true);
    
    $host = $json_data['host'] ?? '';
    $port = intval($json_data['port'] ?? 587);
    $secure = $json_data['secure'] ?? 'none';
    $auth = !empty($json_data['auth']);
    $user = $json_data['user'] ?? '';
    $pass = $json_data['pass'] ?? '';
    $recipient = $json_data['recipient'] ?? '';

    if (empty($host)) {
        echo json_encode(['error' => 'Please specify the SMTP Host.']);
        exit;
    }

    $log = [];
    $is_success = false;

    // Determine protocol wrapper
    $remote_host = $host;
    if ($secure === 'ssl') {
        $remote_host = 'ssl://' . $host;
    }

    $socket = @fsockopen($remote_host, $port, $errno, $errstr, 10);

    if (!$socket) {
        echo json_encode([
            'status' => 'FAIL',
            'error' => "Could not connect to host $host on port $port: $errstr ($errno)",
            'log' => ["Connection failed: $errstr ($errno)"]
        ]);
        exit;
    }

    // Set timeout
    stream_set_timeout($socket, 5);

    try {
        // Read 220 Greeting
        $greeting = readSocket($socket, $log);
        if (substr($greeting, 0, 3) !== "220") throw new Exception("Expected 220 Greeting, got: " . $greeting);

        // EHLO
        writeSocket($socket, "EHLO " . ($_SERVER['SERVER_NAME'] ?? 'localhost'), $log);
        $ehlo_resp = readSocket($socket, $log);
        if (substr($ehlo_resp, 0, 3) !== "250") throw new Exception("EHLO command rejected");

        // STARTTLS
        if ($secure === 'tls') {
            writeSocket($socket, "STARTTLS", $log);
            $tls_resp = readSocket($socket, $log);
            if (substr($tls_resp, 0, 3) !== "220") throw new Exception("STARTTLS negotiation failed");

            // Turn on crypto
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception("Failed to enable TLS encryption wrapper");
            }

            // Say EHLO again over TLS
            writeSocket($socket, "EHLO " . ($_SERVER['SERVER_NAME'] ?? 'localhost'), $log);
            $ehlo_resp = readSocket($socket, $log);
            if (substr($ehlo_resp, 0, 3) !== "250") throw new Exception("EHLO command over TLS rejected");
        }

        // Authentication
        if ($auth) {
            writeSocket($socket, "AUTH LOGIN", $log);
            $auth_resp = readSocket($socket, $log);
            if (substr($auth_resp, 0, 3) !== "334") throw new Exception("AUTH LOGIN rejected: " . $auth_resp);

            // Send Username base64
            writeSocket($socket, base64_encode($user), $log);
            $user_resp = readSocket($socket, $log);
            if (substr($user_resp, 0, 3) !== "334") throw new Exception("Username rejected: " . $user_resp);

            // Send Password base64
            writeSocket($socket, base64_encode($pass), $log);
            $pass_resp = readSocket($socket, $log);
            if (substr($pass_resp, 0, 3) !== "235") throw new Exception("Password/Authentication failed: " . $pass_resp);
        }

        // Send test email if recipient is provided
        if (!empty($recipient)) {
            $sender = !empty($user) ? $user : 'test@' . ($_SERVER['SERVER_NAME'] ?? 'localhost');
            
            writeSocket($socket, "MAIL FROM:<" . $sender . ">", $log);
            $mail_resp = readSocket($socket, $log);
            if (substr($mail_resp, 0, 3) !== "250") throw new Exception("MAIL FROM rejected: " . $mail_resp);

            writeSocket($socket, "RCPT TO:<" . $recipient . ">", $log);
            $rcpt_resp = readSocket($socket, $log);
            if (substr($rcpt_resp, 0, 3) !== "250") throw new Exception("RCPT TO rejected: " . $rcpt_resp);

            writeSocket($socket, "DATA", $log);
            $data_resp = readSocket($socket, $log);
            if (substr($data_resp, 0, 3) !== "354") throw new Exception("DATA rejected: " . $data_resp);

            // Send standard email payload
            $msg = "Subject: SMTP Test Email\r\n";
            $msg .= "To: <" . $recipient . ">\r\n";
            $msg .= "From: <" . $sender . ">\r\n";
            $msg .= "Date: " . date('r') . "\r\n";
            $msg .= "Content-Type: text/plain; charset=utf-8\r\n\r\n";
            $msg .= "Hello! This is a test email sent from the ISP Management Panel SMTP Server Tester.\r\n";
            
            writeSocket($socket, $msg, $log);
            writeSocket($socket, ".", $log); // end of email
            
            $send_resp = readSocket($socket, $log);
            if (substr($send_resp, 0, 3) !== "250") throw new Exception("Email transmission rejected: " . $send_resp);
        }

        // QUIT
        writeSocket($socket, "QUIT", $log);
        readSocket($socket, $log);
        
        $is_success = true;

    } catch (Exception $e) {
        $log[] = "ERROR: " . $e->getMessage();
    }

    fclose($socket);

    echo json_encode([
        'status' => $is_success ? 'SUCCESS' : 'FAIL',
        'log' => $log,
        'error' => $is_success ? '' : end($log)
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
    <title>SMTP Server Tester | Tools</title>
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
        .smtp-container {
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
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.25rem;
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

        /* Results panel */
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

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.9rem;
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
        <div class="smtp-container">
            <h1 class="page-title">SMTP Server Tester</h1>
            <p class="page-subtitle">Verify SMTP credentials, test secure sockets (SSL/TLS), and output step-by-step connection dialog log results to debug email configuration issues.</p>

            <div class="grid-layout">
                <!-- Request Form Card -->
                <div class="calculator-card">
                    <form id="smtpForm" onsubmit="testSmtp(event)">
                        <div class="form-grid">
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="input-label" for="smtpHost">SMTP Hostname / Server</label>
                                <input type="text" id="smtpHost" class="text-input" value="smtp.gmail.com" placeholder="e.g. mail.example.com" required>
                            </div>

                            <div class="form-group">
                                <label class="input-label" for="smtpPort">SMTP Port</label>
                                <input type="number" id="smtpPort" class="text-input" value="587" placeholder="587 or 465" required>
                            </div>

                            <div class="form-group">
                                <label class="input-label" for="smtpSecure">Security Protocol</label>
                                <select id="smtpSecure" class="text-input" onchange="autoSelectPort()">
                                    <option value="none">None (Plain Text)</option>
                                    <option value="ssl">SSL (Implicit TLS)</option>
                                    <option value="tls" selected>TLS (STARTTLS)</option>
                                </select>
                            </div>

                            <div class="form-group" style="grid-column: span 2; flex-direction: row; gap: 8px; align-items: center; margin-top: 5px;">
                                <input type="checkbox" id="smtpAuth" checked onchange="toggleAuthFields()" style="width: 18px; height: 18px; cursor: pointer;">
                                <label class="input-label" for="smtpAuth" style="cursor: pointer; user-select: none;">SMTP Server requires authentication</label>
                            </div>

                            <div class="form-group auth-fields" style="grid-column: span 2;">
                                <label class="input-label" for="smtpUser">SMTP Username</label>
                                <input type="text" id="smtpUser" class="text-input" placeholder="e.g. user@example.com">
                            </div>

                            <div class="form-group auth-fields" style="grid-column: span 2;">
                                <label class="input-label" for="smtpPass">SMTP Password</label>
                                <input type="password" id="smtpPass" class="text-input" placeholder="Enter password">
                            </div>

                            <div class="form-group" style="grid-column: span 2;">
                                <label class="input-label" for="smtpRecipient">Test Recipient Address (Optional)</label>
                                <input type="email" id="smtpRecipient" class="text-input" placeholder="Provide email to send a real test email">
                            </div>
                        </div>

                        <button type="submit" class="submit-btn" id="testBtn">
                            <i class="fas fa-play"></i> Run SMTP Test
                        </button>
                    </form>
                </div>

                <!-- Results & Log card -->
                <div class="result-card">
                    <!-- Status Display -->
                    <div id="statusWrapper" style="display: none;">
                        <span class="status-badge" id="statusBadge"></span>
                    </div>

                    <!-- Connection Log Output -->
                    <div class="cmd-output-card" style="flex-grow: 1; display: flex; flex-direction: column;">
                        <button class="copy-btn" onclick="copyText('resLog', 'copyBtnLog')">
                            <i class="far fa-copy"></i> <span id="copyBtnLog">Copy Log</span>
                        </button>
                        <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 12px; text-transform: uppercase; letter-spacing: 0.5px;">SMTP Handshake Log</h4>
                        <p class="cmd-text" id="resLog" style="color: #a5f3fc; overflow-y: auto; flex-grow: 1; min-height: 250px; max-height: 400px; font-size: 0.82rem;">Logs will appear here after clicking "Run SMTP Test".</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function autoSelectPort() {
            var secure = document.getElementById('smtpSecure').value;
            var portInput = document.getElementById('smtpPort');
            if (secure === 'ssl') {
                portInput.value = 465;
            } else if (secure === 'tls') {
                portInput.value = 587;
            } else {
                portInput.value = 25;
            }
        }

        function toggleAuthFields() {
            var auth = document.getElementById('smtpAuth').checked;
            var fields = document.querySelectorAll('.auth-fields');
            fields.forEach(function(field) {
                if (auth) {
                    field.style.display = 'flex';
                } else {
                    field.style.display = 'none';
                }
            });
        }

        function testSmtp(e) {
            e.preventDefault();

            var testBtn = document.getElementById('testBtn');
            testBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testing Connection...';
            testBtn.disabled = true;

            var host = document.getElementById('smtpHost').value;
            var port = document.getElementById('smtpPort').value;
            var secure = document.getElementById('smtpSecure').value;
            var auth = document.getElementById('smtpAuth').checked;
            var user = document.getElementById('smtpUser').value;
            var pass = document.getElementById('smtpPass').value;
            var recipient = document.getElementById('smtpRecipient').value;

            // Fetch to API endpoint proxy
            fetch('?api=1', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    host: host,
                    port: port,
                    secure: secure,
                    auth: auth,
                    user: user,
                    pass: pass,
                    recipient: recipient
                })
            })
            .then(response => response.json())
            .then(data => {
                testBtn.innerHTML = '<i class="fas fa-play"></i> Run SMTP Test';
                testBtn.disabled = false;

                document.getElementById('statusWrapper').style.display = 'block';
                var statusBadge = document.getElementById('statusBadge');
                
                if (data.status === 'SUCCESS') {
                    statusBadge.className = 'status-badge status-success';
                    statusBadge.innerHTML = `<i class="fas fa-check-circle"></i> Connection & Handshake Successful!`;
                } else {
                    statusBadge.className = 'status-badge status-error';
                    statusBadge.innerHTML = `<i class="fas fa-exclamation-circle"></i> Connection / Authentication Failed`;
                }

                // Format logs output
                if (data.log && data.log.length > 0) {
                    document.getElementById('resLog').innerText = data.log.join('\n');
                } else {
                    document.getElementById('resLog').innerText = "No connection logs generated.";
                }
            })
            .catch(error => {
                testBtn.innerHTML = '<i class="fas fa-play"></i> Run SMTP Test';
                testBtn.disabled = false;

                document.getElementById('statusWrapper').style.display = 'block';
                var statusBadge = document.getElementById('statusBadge');
                statusBadge.className = 'status-badge status-error';
                statusBadge.innerHTML = `<i class="fas fa-exclamation-circle"></i> Connection/Script Error`;
                document.getElementById('resLog').innerText = "An error occurred during testing.";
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
    </script>
</body>
</html>