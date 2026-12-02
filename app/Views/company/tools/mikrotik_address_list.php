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
    <title>MikroTik Address List Generator | Tools</title>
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
        .addr-container {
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
            grid-template-columns: repeat(2, 1fr);
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }
        @media (max-width: 768px) {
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
        
        .textarea-input {
            height: 150px;
            resize: vertical;
            font-family: 'Fira Code', monospace;
            font-size: 0.9rem !important;
        }

        /* Output Command Card */
        .cmd-output-card {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 10px;
            padding: 1.5rem;
            position: relative;
            margin-bottom: 1.5rem;
        }
        .cmd-text {
            font-family: 'Fira Code', monospace;
            color: #38bdf8;
            font-size: 0.95rem;
            white-space: pre-wrap;
            word-break: break-all;
            margin: 0;
            padding-right: 80px;
        }
        .copy-btn {
            position: absolute;
            top: 1.25rem;
            right: 1.5rem;
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: #38bdf8;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .copy-btn:hover {
            background: rgba(56, 189, 248, 0.2);
            border-color: #38bdf8;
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
        <div class="addr-container">
            <h1 class="page-title">MikroTik Address List Generator</h1>
            <p class="page-subtitle">Configure list name, paste a bulk list of IPs, subnets or domains, and instantly generate RouterOS CLI address-list configuration commands.</p>

            <!-- Input Controls Card -->
            <div class="calculator-card">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="input-label" for="listName">Address List Name</label>
                        <input type="text" id="listName" class="text-input" value="VIP-Users" oninput="generateAddressList()">
                    </div>

                    <div class="form-group">
                        <label class="input-label" for="listComment">Comment (Optional)</label>
                        <input type="text" id="listComment" class="text-input" placeholder="e.g. VIP clients allowed priority traffic" oninput="generateAddressList()">
                    </div>

                    <div class="form-group" style="grid-column: span 2;">
                        <label class="input-label" for="listAddresses">IPs / Subnets / Domains (One per line)</label>
                        <textarea id="listAddresses" class="text-input textarea-input" placeholder="192.168.1.50&#10;192.168.1.100-192.168.1.120&#10;10.0.0.0/24&#10;facebook.com" oninput="generateAddressList()">192.168.1.50
192.168.1.100-192.168.1.120
10.0.0.0/24
facebook.com</textarea>
                    </div>
                </div>
            </div>

            <!-- Command Output Card -->
            <div class="cmd-output-card">
                <button class="copy-btn" onclick="copyCommand()">
                    <i class="far fa-copy"></i> <span id="copyBtnText">Copy Rules</span>
                </button>
                <h4 style="color: #94a3b8; font-size: 0.72rem; margin: 0 0 10px; text-transform: uppercase; letter-spacing: 0.5px;">Generated CLI Commands</h4>
                <p class="cmd-text" id="resAddressList" style="line-height: 1.6;"></p>
            </div>
        </div>
    </main>

    <script>
        function generateAddressList() {
            var listName = document.getElementById('listName').value.trim() || 'VIP-Users';
            var comment = document.getElementById('listComment').value.trim();
            var addressesText = document.getElementById('listAddresses').value;

            var lines = addressesText.split('\n');
            var cmd = "";

            var commentStr = comment ? ` comment="${comment}"` : "";

            for (var i = 0; i < lines.length; i++) {
                var addr = lines[i].trim();
                if (addr) {
                    cmd += `/ip firewall address-list add list="${listName}" address=${addr}${commentStr}\n`;
                }
            }

            if (!cmd) {
                cmd = "# Please enter at least one IP address, subnet or domain.";
            }

            document.getElementById('resAddressList').innerText = cmd;
        }

        function copyCommand() {
            var text = document.getElementById('resAddressList').innerText;
            navigator.clipboard.writeText(text).then(function() {
                var btnText = document.getElementById('copyBtnText');
                btnText.innerText = "Copied!";
                setTimeout(function() {
                    btnText.innerText = "Copy Rules";
                }, 2000);
            });
        }

        // Run initially
        generateAddressList();
    </script>
</body>
</html>