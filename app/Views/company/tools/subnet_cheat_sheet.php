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
    <title>Subnet Mask Cheat Sheet | Tools</title>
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
        .sheet-container {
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
        
        .input-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 8px;
            display: block;
        }
        
        .text-input {
            width: 100%;
            background: rgba(15, 23, 42, 0.6) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            color: #fff !important;
            padding: 12px 16px !important;
            border-radius: 8px !important;
            font-size: 1.1rem !important;
            transition: all 0.2s ease;
        }
        .text-input:focus {
            border-color: #38bdf8 !important;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15) !important;
            outline: none;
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
            font-family: 'Inter', sans-serif;
        }
        .records-table tr:last-child td {
            border-bottom: none;
        }
        .cidr-badge {
            background: rgba(56, 189, 248, 0.1);
            color: #38bdf8;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 700;
            font-family: 'Fira Code', monospace;
        }
        .font-code {
            font-family: 'Fira Code', monospace;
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
        <div class="sheet-container">
            <h1 class="page-title">Subnet Mask Cheat Sheet</h1>
            <p class="page-subtitle">Quick reference table mapping CIDR notation prefixes, subnet masks, wildcard masks, and total/usable hosts for IPv4 networks.</p>

            <!-- Search Card -->
            <div class="calculator-card">
                <label class="input-label" for="sheetSearch">Search CIDR prefix, Subnet Mask, or Usable Hosts</label>
                <input type="text" id="sheetSearch" class="text-input" placeholder="e.g. /24, 255.255.255.0, 254..." oninput="filterSheet()" autocomplete="off">
            </div>

            <!-- Table Card -->
            <div class="calculator-card" style="padding: 0; overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="records-table">
                        <thead>
                            <tr>
                                <th style="width: 100px;">CIDR Prefix</th>
                                <th>Subnet Mask</th>
                                <th>Wildcard Mask</th>
                                <th>Total Hosts</th>
                                <th>Usable Hosts</th>
                            </tr>
                        </thead>
                        <tbody id="sheetBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Generate Subnets /32 to /8 dynamically
        const sheetDb = [];
        for (let i = 32; i >= 8; i--) {
            // Calculate mask
            let mask = "";
            let wildcard = "";
            let totalHosts = Math.pow(2, 32 - i);
            let usableHosts = (i === 32) ? 1 : (i === 31) ? 2 : totalHosts - 2;

            let bits = 32 - i;
            let maskArr = [];
            let wildArr = [];
            for (let octet = 0; octet < 4; octet++) {
                if (bits >= 8) {
                    maskArr.push(0);
                    wildArr.push(255);
                    bits -= 8;
                } else if (bits > 0) {
                    let val = 256 - Math.pow(2, 8 - bits);
                    maskArr.push(256 - 1 - val);
                    wildArr.push(val);
                    bits = 0;
                } else {
                    maskArr.push(255);
                    wildArr.push(0);
                }
            }
            mask = maskArr.reverse().join(".");
            wildcard = wildArr.reverse().join(".");

            sheetDb.push({
                cidr: "/" + i,
                mask: mask,
                wildcard: wildcard,
                total: totalHosts,
                usable: usableHosts
            });
        }

        function filterSheet() {
            var q = document.getElementById('sheetSearch').value.toLowerCase().trim();
            var body = document.getElementById('sheetBody');
            body.innerHTML = "";

            var filtered = sheetDb.filter(item => {
                return item.cidr.includes(q) || 
                       item.cidr.replace("/", "").includes(q) ||
                       item.mask.includes(q) || 
                       item.wildcard.includes(q) || 
                       item.usable.toString().includes(q) || 
                       item.total.toString().includes(q);
            });

            if (filtered.length === 0) {
                body.innerHTML = `<tr><td colspan="5" style="text-align: center; color: #64748b; padding: 2rem;">No matching subnets found.</td></tr>`;
                return;
            }

            filtered.forEach(item => {
                var tr = document.createElement('tr');
                
                var tdCidr = document.createElement('td');
                tdCidr.innerHTML = `<span class="cidr-badge">${item.cidr}</span>`;
                tr.appendChild(tdCidr);

                var tdMask = document.createElement('td');
                tdMask.className = "font-code";
                tdMask.innerText = item.mask;
                tr.appendChild(tdMask);

                var tdWild = document.createElement('td');
                tdWild.className = "font-code";
                tdWild.innerText = item.wildcard;
                tr.appendChild(tdWild);

                var tdTotal = document.createElement('td');
                tdTotal.className = "font-code";
                tdTotal.innerText = item.total.toLocaleString();
                tr.appendChild(tdTotal);

                var tdUsable = document.createElement('td');
                tdUsable.className = "font-code value-green";
                tdUsable.innerText = item.usable.toLocaleString();
                tr.appendChild(tdUsable);

                body.appendChild(tr);
            });
        }

        // Initialize table
        filterSheet();
    </script>
</body>
</html>