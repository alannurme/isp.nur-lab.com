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

$host = $_POST['host'] ?? '';
$port = $_POST['port'] ?? '443';
$error = '';
$cert_details = [];
$query_run = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($host)) {
    $host = trim($host);
    // Remove protocol
    $host = preg_replace('~^https?://~i', '', $host);
    $host = explode('/', $host)[0];
    
    // Validate domain or IP
    if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || filter_var($host, FILTER_VALIDATE_IP)) {
        $query_run = true;
        $port_val = intval($port);
        if ($port_val < 1 || $port_val > 65535) {
            $port_val = 443;
        }

        // Fetch SSL Certificate via stream context
        $g = stream_context_create(["ssl" => ["capture_peer_cert" => true, "verify_peer" => false, "verify_peer_name" => false]]);
        $timeout = 5.0;
        $r = @stream_socket_client("ssl://" . $host . ":" . $port_val, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $g);

        if ($r) {
            $cont = stream_context_get_params($r);
            if (isset($cont["options"]["ssl"]["peer_certificate"])) {
                $cert_parsed = openssl_x509_parse($cont["options"]["ssl"]["peer_certificate"]);
                
                if ($cert_parsed) {
                    $valid_from = $cert_parsed['validFrom_time_t'] ?? 0;
                    $valid_to = $cert_parsed['validTo_time_t'] ?? 0;
                    $time_left = $valid_to - time();
                    $days_left = ceil($time_left / 86400);

                    $cert_details = [
                        'subject_cn' => $cert_parsed['subject']['CN'] ?? '',
                        'issuer_cn' => $cert_parsed['issuer']['CN'] ?? '',
                        'issuer_o' => $cert_parsed['issuer']['O'] ?? '',
                        'valid_from' => date('Y-m-d H:i:s T', $valid_from),
                        'valid_to' => date('Y-m-d H:i:s T', $valid_to),
                        'days_left' => $days_left,
                        'signature_type' => $cert_parsed['signatureTypeSN'] ?? 'Unknown',
                        'serial_number' => $cert_parsed['serialNumber'] ?? 'Unknown',
                        'san' => isset($cert_parsed['extensions']['subjectAltName']) ? str_replace('DNS:', '', $cert_parsed['extensions']['subjectAltName']) : ''
                    ];
                } else {
                    $error = "Failed to parse SSL Certificate.";
                }
            } else {
                $error = "SSL Certificate not found on remote server.";
            }
            @fclose($r);
        } else {
            $error = "Failed to connect to host over SSL: $errstr ($errno)";
        }
    } else {
        $error = "Invalid IP Address or Hostname format.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SSL / TLS Certificate Checker | Tools</title>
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
        .ssl-container {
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

        .check-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s ease;
            border: none;
            background: linear-gradient(135deg, var(--primary) 0%, #4f46e5 100%) !important;
            color: #fff !important;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2) !important;
            height: 46px;
            box-sizing: border-box;
        }
        .check-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.3) !important;
        }
        
        .error-message {
            padding: 12px 16px;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #fca5a5;
            border-radius: 8px;
            font-size: 0.88rem;
            margin-bottom: 1.5rem;
        }

        /* Results Grid */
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
            font-size: 1rem;
            font-weight: 600;
            color: #fff;
            font-family: 'Inter', sans-serif;
            word-break: break-all;
        }
        .value-green {
            color: #10b981;
        }
        .value-red {
            color: #ef4444;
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
        <div class="ssl-container">
            <h1 class="page-title">SSL / TLS Certificate Checker</h1>
            <p class="page-subtitle">Verify SSL certificate validity, issuer authority, expiration date, and security metrics for any host.</p>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Input Card -->
            <div class="calculator-card">
                <form method="POST" class="form-row">
                    <div class="form-group flex-grow-1">
                        <label class="input-label" for="host">Domain Name / Hostname</label>
                        <input type="text" id="host" name="host" class="text-input" value="<?= htmlspecialchars($host) ?>" placeholder="e.g. google.com" required>
                    </div>

                    <div class="form-group" style="min-width: 120px;">
                        <label class="input-label" for="port">Port</label>
                        <input type="number" id="port" name="port" class="text-input" value="<?= htmlspecialchars($port) ?>" placeholder="443" min="1" max="65535" required>
                    </div>

                    <div class="form-group">
                        <label class="input-label" style="visibility: hidden;">Check</label>
                        <button type="submit" class="check-btn" style="margin-top: 0 !important; width: 100%;">
                            <i class="fas fa-shield-halved"></i> Check SSL
                        </button>
                    </div>
                </form>
            </div>

            <!-- Output Card -->
            <?php if ($query_run && !$error && !empty($cert_details)): 
                $is_expired = $cert_details['days_left'] <= 0;
            ?>
                <div class="calculator-card" style="padding: 0; overflow: hidden; border-bottom: none;">
                    <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.08); background: rgba(15, 23, 42, 0.2);">
                        <h3 style="font-size: 0.95rem; font-weight: 700; color: #fff; margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-shield-alt" style="color: <?= $is_expired ? '#ef4444' : '#10b981' ?>;"></i> SSL Details for <?= htmlspecialchars($host) ?>:<?= htmlspecialchars($port) ?>
                        </h3>
                    </div>
                    
                    <div class="results-grid" style="border-radius: 0; border: none; margin-bottom: 0;">
                        <div class="result-item">
                            <span class="result-item-label">COMMON NAME (CN)</span>
                            <span class="result-item-value <?= $is_expired ? 'value-red' : 'value-green' ?>"><?= htmlspecialchars($cert_details['subject_cn']) ?></span>
                        </div>
                        <div class="result-item">
                            <span class="result-item-label">SSL STATUS</span>
                            <span class="result-item-value <?= $is_expired ? 'value-red' : 'value-green' ?>"><?= $is_expired ? 'EXPIRED' : 'ACTIVE / VALID' ?></span>
                        </div>
                        
                        <div class="result-item">
                            <span class="result-item-label">ISSUER ORGANIZATION</span>
                            <span class="result-item-value"><?= htmlspecialchars($cert_details['issuer_o']) ?></span>
                        </div>
                        <div class="result-item">
                            <span class="result-item-label">ISSUER COMMON NAME</span>
                            <span class="result-item-value"><?= htmlspecialchars($cert_details['issuer_cn']) ?></span>
                        </div>

                        <div class="result-item">
                            <span class="result-item-label">VALID FROM</span>
                            <span class="result-item-value" style="font-family: 'Fira Code', monospace; font-size: 0.9rem;"><?= htmlspecialchars($cert_details['valid_from']) ?></span>
                        </div>
                        <div class="result-item">
                            <span class="result-item-label">VALID UNTIL</span>
                            <span class="result-item-value" style="font-family: 'Fira Code', monospace; font-size: 0.9rem;"><?= htmlspecialchars($cert_details['valid_to']) ?></span>
                        </div>

                        <div class="result-item">
                            <span class="result-item-label">DAYS REMAINING</span>
                            <span class="result-item-value <?= $is_expired ? 'value-red' : 'value-green' ?>"><?= htmlspecialchars($cert_details['days_left']) ?> Days</span>
                        </div>
                        <div class="result-item">
                            <span class="result-item-label">SIGNATURE ALGORITHM</span>
                            <span class="result-item-value" style="font-family: 'Fira Code', monospace; font-size: 0.9rem;"><?= htmlspecialchars($cert_details['signature_type']) ?></span>
                        </div>

                        <div class="result-item" style="grid-column: span 2;">
                            <span class="result-item-label">SUBJECT ALTERNATIVE NAMES (SAN)</span>
                            <span class="result-item-value" style="font-family: 'Fira Code', monospace; font-size: 0.85rem; color: #cbd5e1; line-height: 1.5;"><?= htmlspecialchars($cert_details['san']) ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>