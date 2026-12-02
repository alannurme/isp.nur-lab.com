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
$count = $_POST['count'] ?? '4';
$error = '';
$ping_output = '';
$query_run = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($host)) {
    $host = trim($host);
    // Remove protocols if any
    $host = preg_replace('~^https?://~i', '', $host);
    $host = explode('/', $host)[0];
    
    // Validate hostname or IP
    if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || filter_var($host, FILTER_VALIDATE_IP)) {
        $query_run = true;
        $count_val = intval($count);
        if ($count_val < 1 || $count_val > 10) {
            $count_val = 4;
        }

        // Determine OS and run appropriate ping command
        if (stristr(PHP_OS, 'WIN')) {
            $cmd = "ping -n " . $count_val . " " . escapeshellarg($host);
        } else {
            $cmd = "ping -c " . $count_val . " -W 2 " . escapeshellarg($host);
        }

        // Run command
        $output_lines = [];
        $result_code = 0;
        @exec($cmd, $output_lines, $result_code);
        
        if (empty($output_lines)) {
            // Fallback: if exec/ping is disabled on the server, try socket connection as a fallback
            $start_time = microtime(true);
            $fp = @fsockopen($host, 80, $errno, $errstr, 2.0);
            $end_time = microtime(true);
            if ($fp) {
                fclose($fp);
                $latency = round(($end_time - $start_time) * 1000, 2);
                $ping_output = "Ping command not available on this server.\nFallback TCP connection on port 80 to $host was SUCCESSFUL.\nLatency: {$latency}ms";
            } else {
                $ping_output = "Ping command not available on this server.\nFallback TCP connection to $host failed.\nError: $errstr ($errno)";
            }
        } else {
            // Convert encoding if windows
            $raw_output = implode("\n", $output_lines);
            if (function_exists('mb_convert_encoding')) {
                $ping_output = @mb_convert_encoding($raw_output, 'UTF-8', 'GBK,UTF-8,ASCII');
            } else {
                $ping_output = $raw_output;
            }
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
    <title>Online Ping Test | Tools</title>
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
        .ping-container {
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

        .ping-btn {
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
        .ping-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.3) !important;
        }
        
        .ping-output {
            width: 100%;
            height: 350px;
            background: rgba(15, 23, 42, 0.7) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            color: #38bdf8 !important;
            padding: 1.5rem !important;
            border-radius: 10px !important;
            font-family: 'Fira Code', monospace;
            font-size: 0.95rem !important;
            line-height: 1.6 !important;
            resize: vertical;
            overflow-y: auto;
            white-space: pre-wrap;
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
        <div class="ping-container">
            <h1 class="page-title">Online Ping Test</h1>
            <p class="page-subtitle">Test network latency and packet loss from your web server to any remote IP address or domain name.</p>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Input Card -->
            <div class="calculator-card">
                <form method="POST" class="form-row">
                    <div class="form-group flex-grow-1">
                        <label class="input-label" for="host">IP Address / Domain Name</label>
                        <input type="text" id="host" name="host" class="text-input" value="<?= htmlspecialchars($host) ?>" placeholder="e.g. 8.8.8.8 or google.com" required>
                    </div>

                    <div class="form-group" style="min-width: 120px;">
                        <label class="input-label" for="count">Packets (Count)</label>
                        <select id="count" name="count" class="text-input">
                            <option value="4" <?= $count === '4' ? 'selected' : '' ?>>4 Packets</option>
                            <option value="10" <?= $count === '10' ? 'selected' : '' ?>>10 Packets</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" style="visibility: hidden;">Ping</label>
                        <button type="submit" class="ping-btn" style="margin-top: 0 !important; width: 100%;">
                            <i class="fas fa-terminal"></i> Run Ping
                        </button>
                    </div>
                </form>
            </div>

            <!-- Output Card -->
            <?php if ($query_run && !$error && !empty($ping_output)): ?>
                <div class="calculator-card">
                    <h3 style="font-size: 0.95rem; font-weight: 700; color: #fff; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-terminal" style="color: var(--primary);"></i> Ping Output Console
                    </h3>
                    <div class="ping-output"><?= htmlspecialchars($ping_output) ?></div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>