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

$ip = $_POST['ip'] ?? '';
$error = '';
$resolved_hostname = '';
$query_run = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($ip)) {
    $ip = trim($ip);
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        $query_run = true;
        // gethostbyaddr works for both IPv4 and IPv6
        $resolved_hostname = @gethostbyaddr($ip);
        if ($resolved_hostname === $ip || $resolved_hostname === false) {
            // Check if there are actual PTR records via dns_get_record as a secondary check
            $ptr_target = '';
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $ptr_domain = implode('.', array_reverse(explode('.', $ip))) . '.in-addr.arpa';
                $records = @dns_get_record($ptr_domain, DNS_PTR);
                if (!empty($records) && isset($records[0]['target'])) {
                    $ptr_target = $records[0]['target'];
                }
            } else {
                // IPv6 reverse hex domain
                $hex = unpack('H*', inet_pton($ip));
                if ($hex) {
                    $ptr_domain = implode('.', array_reverse(str_split($hex[1]))) . '.ip6.arpa';
                    $records = @dns_get_record($ptr_domain, DNS_PTR);
                    if (!empty($records) && isset($records[0]['target'])) {
                        $ptr_target = $records[0]['target'];
                    }
                }
            }

            if (!empty($ptr_target)) {
                $resolved_hostname = $ptr_target;
            } else {
                $resolved_hostname = "No PTR record found (No reverse DNS configuration detected)";
            }
        }
    } else {
        $error = "Invalid IP Address format. Please enter a valid IPv4 or IPv6 address.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reverse DNS (PTR) Lookup | Tools</title>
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
        .rdns-container {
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

        .lookup-btn {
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
        .lookup-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.3) !important;
        }
        
        .result-box-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .result-value {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            padding: 16px 20px;
            font-family: 'Fira Code', monospace;
            font-size: 1.1rem;
            color: #10b981;
            word-break: break-all;
        }
        .result-value-failed {
            color: #f87171;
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
        <div class="rdns-container">
            <h1 class="page-title">Reverse DNS (PTR) Lookup</h1>
            <p class="page-subtitle">Perform a Reverse DNS lookup (PTR record) to find the domain name associated with an IPv4 or IPv6 address.</p>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Input Card -->
            <div class="calculator-card">
                <form method="POST" class="form-row">
                    <div class="form-group flex-grow-1">
                        <label class="input-label" for="ip">IP Address (IPv4 or IPv6)</label>
                        <input type="text" id="ip" name="ip" class="text-input" value="<?= htmlspecialchars($ip) ?>" placeholder="e.g. 8.8.8.8" required>
                    </div>

                    <div class="form-group">
                        <label class="input-label" style="visibility: hidden;">Search</label>
                        <button type="submit" class="lookup-btn" style="margin-top: 0 !important; width: 100%;">
                            <i class="fas fa-search"></i> Lookup Reverse DNS
                        </button>
                    </div>
                </form>
            </div>

            <!-- Output Card -->
            <?php if ($query_run && !$error): 
                $is_failed = (strpos($resolved_hostname, 'No PTR record') !== false || strpos($resolved_hostname, 'failed') !== false);
            ?>
                <div class="calculator-card">
                    <h3 class="result-box-title">
                        <i class="fas fa-history" style="color: var(--primary);"></i> Reverse DNS Results for <?= htmlspecialchars($ip) ?>
                    </h3>
                    <div class="result-value <?= $is_failed ? 'result-value-failed' : '' ?>">
                        <?= htmlspecialchars($resolved_hostname) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>