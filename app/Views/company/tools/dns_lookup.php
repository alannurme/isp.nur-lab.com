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

$domain = $_POST['domain'] ?? '';
$type = $_POST['type'] ?? 'ANY';

$error = '';
$results = [];

$dns_types = [
    'ANY' => DNS_ANY,
    'A' => DNS_A,
    'AAAA' => DNS_AAAA,
    'MX' => DNS_MX,
    'TXT' => DNS_TXT,
    'CNAME' => DNS_CNAME,
    'NS' => DNS_NS,
    'SOA' => DNS_SOA
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($domain)) {
    $domain = trim($domain);
    // Remove protocol prefix if entered by user (e.g. http:// or https://)
    $domain = preg_replace('~^https?://~', '', $domain);
    // Remove path or trailing slash if present
    $domain = explode('/', $domain)[0];

    if (filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
        $selected_type = $dns_types[$type] ?? DNS_ANY;
        try {
            $records = @dns_get_record($domain, $selected_type);
            if ($records === false) {
                $error = "DNS query failed or no records found.";
            } else {
                $results = $records;
            }
        } catch (Exception $e) {
            $error = "Error querying DNS: " . $e->getMessage();
        }
    } else {
        $error = "Invalid domain name or hostname format.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DNS Lookup | Tools</title>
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
        .dns-lookup-container {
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
        .text-input option {
            background-color: #0f172a !important;
            color: #fff !important;
        }

        .lookup-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px !important;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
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
        
        /* Table Styles */
        .records-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .records-table th {
            text-align: left;
            padding: 12px 16px;
            background: rgba(15, 23, 42, 0.6);
            color: #94a3b8;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .records-table td {
            padding: 14px 16px;
            font-size: 0.9rem;
            color: #cbd5e1;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-family: 'Fira Code', monospace;
            word-break: break-all;
        }
        .records-table tr:last-child td {
            border-bottom: none;
        }
        .type-badge {
            background: rgba(56, 189, 248, 0.1);
            color: #38bdf8;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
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
        <div class="dns-lookup-container">
            <h1 class="page-title">DNS Lookup</h1>
            <p class="page-subtitle">Fetch DNS records (A, AAAA, MX, CNAME, TXT, NS, SOA) for any domain name or host.</p>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Input Card -->
            <div class="calculator-card">
                <form method="POST" class="form-row">
                    <div class="form-group flex-grow-1">
                        <label class="input-label" for="domain">Domain Name / Hostname</label>
                        <input type="text" id="domain" name="domain" class="text-input" value="<?= htmlspecialchars($domain) ?>" placeholder="e.g. google.com" required>
                    </div>

                    <div class="form-group" style="min-width: 150px;">
                        <label class="input-label" for="type">Record Type</label>
                        <select id="type" name="type" class="text-input">
                            <option value="ANY" <?= $type === 'ANY' ? 'selected' : '' ?>>ANY (All)</option>
                            <option value="A" <?= $type === 'A' ? 'selected' : '' ?>>A (IPv4)</option>
                            <option value="AAAA" <?= $type === 'AAAA' ? 'selected' : '' ?>>AAAA (IPv6)</option>
                            <option value="CNAME" <?= $type === 'CNAME' ? 'selected' : '' ?>>CNAME (Alias)</option>
                            <option value="MX" <?= $type === 'MX' ? 'selected' : '' ?>>MX (Mail Exchange)</option>
                            <option value="TXT" <?= $type === 'TXT' ? 'selected' : '' ?>>TXT (Text)</option>
                            <option value="NS" <?= $type === 'NS' ? 'selected' : '' ?>>NS (Name Server)</option>
                            <option value="SOA" <?= $type === 'SOA' ? 'selected' : '' ?>>SOA (Start of Authority)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" style="visibility: hidden;">Search</label>
                        <button type="submit" class="lookup-btn" style="margin-top: 0 !important; width: 100%;">
                            <i class="fas fa-search"></i> Lookup DNS
                        </button>
                    </div>
                </form>
            </div>

            <!-- Output Card -->
            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error): ?>
                <div class="calculator-card" style="padding: 0; overflow: hidden;">
                    <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.08); background: rgba(15, 23, 42, 0.2);">
                        <h3 style="font-size: 0.95rem; font-weight: 700; color: #fff; margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-list-ul" style="color: var(--primary);"></i> DNS Query Results for <?= htmlspecialchars($domain) ?>
                        </h3>
                    </div>
                    
                    <?php if (count($results) > 0): ?>
                        <div style="overflow-x: auto;">
                            <table class="records-table">
                                <thead>
                                    <tr>
                                        <th>Host Name</th>
                                        <th>Type</th>
                                        <th>TTL</th>
                                        <th>Value / Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results as $rec): 
                                        $rec_type = $rec['type'] ?? '';
                                        $details = '';
                                        switch ($rec_type) {
                                            case 'A':
                                                $details = $rec['ip'] ?? '';
                                                break;
                                            case 'AAAA':
                                                $details = $rec['ipv6'] ?? '';
                                                break;
                                            case 'MX':
                                                $details = "[Priority: " . ($rec['pri'] ?? '0') . "] " . ($rec['target'] ?? '');
                                                break;
                                            case 'CNAME':
                                            case 'NS':
                                                $details = $rec['target'] ?? '';
                                                break;
                                            case 'TXT':
                                                $details = $rec['txt'] ?? (isset($rec['entries']) ? implode("\n", $rec['entries']) : '');
                                                break;
                                            case 'SOA':
                                                $details = "Master: " . ($rec['mname'] ?? '') . " | Responsible: " . ($rec['rname'] ?? '') . " | Serial: " . ($rec['serial'] ?? '');
                                                break;
                                            default:
                                                $details = json_encode($rec);
                                        }
                                    ?>
                                        <tr>
                                            <td><?= htmlspecialchars($rec['host'] ?? '') ?></td>
                                            <td><span class="type-badge"><?= htmlspecialchars($rec_type) ?></span></td>
                                            <td><?= htmlspecialchars($rec['ttl'] ?? '') ?></td>
                                            <td><?= nl2br(htmlspecialchars($details)) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 3rem 1rem; color: #64748b;">
                            <i class="fas fa-search" style="font-size: 2.5rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                            <p style="font-size: 0.9rem; margin: 0;">No DNS records found matching the criteria.</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>