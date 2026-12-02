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
    <title>HTTP Status Code Reference | Tools</title>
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
        .status-container {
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
        .code-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 700;
            font-family: 'Fira Code', monospace;
        }
        .badge-1xx { background: rgba(56, 189, 248, 0.1); color: #38bdf8; }
        .badge-2xx { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .badge-3xx { background: rgba(129, 140, 248, 0.1); color: #818cf8; }
        .badge-4xx { background: rgba(251, 191, 36, 0.1); color: #fbbf24; }
        .badge-5xx { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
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
        <div class="status-container">
            <h1 class="page-title">HTTP Status Code Reference</h1>
            <p class="page-subtitle">Search and look up standard HTTP response status codes returned by web servers when browser requests are processed.</p>

            <!-- Search Card -->
            <div class="calculator-card">
                <label class="input-label" for="codeSearch">Search Status Code or Message</label>
                <input type="text" id="codeSearch" class="text-input" placeholder="e.g. 200, OK, 404, Not Found, 502..." oninput="filterCodes()" autocomplete="off">
            </div>

            <!-- Table Card -->
            <div class="calculator-card" style="padding: 0; overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="records-table">
                        <thead>
                            <tr>
                                <th style="width: 150px;">Status Code</th>
                                <th style="width: 250px;">Status Message</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody id="codesBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        const statusCodesDb = [
            // 1xx
            { code: 100, name: "Continue", class: "1xx", desc: "The server has received the request headers and the client should proceed to send the request body." },
            { code: 101, name: "Switching Protocols", class: "1xx", desc: "The requester has asked the server to switch protocols and the server has agreed to do so." },
            // 2xx
            { code: 200, name: "OK", class: "2xx", desc: "Standard response for successful HTTP requests." },
            { code: 201, name: "Created", class: "2xx", desc: "The request has been fulfilled, resulting in the creation of a new resource." },
            { code: 202, name: "Accepted", class: "2xx", desc: "The request has been accepted for processing, but the processing has not been completed." },
            { code: 204, name: "No Content", class: "2xx", desc: "The server successfully processed the request, and is not returning any content." },
            // 3xx
            { code: 301, name: "Moved Permanently", class: "3xx", desc: "This and all future requests should be directed to the given URI." },
            { code: 302, name: "Found / Redirect", class: "3xx", desc: "Temporary redirect. The resource resides temporarily under a different URI." },
            { code: 304, name: "Not Modified", class: "3xx", desc: "Indicates that the resource has not been modified since the version specified by the request headers." },
            // 4xx
            { code: 400, name: "Bad Request", class: "4xx", desc: "The server cannot or will not process the request due to an apparent client error." },
            { code: 401, name: "Unauthorized", class: "4xx", desc: "Similar to 403 Forbidden, but specifically for use when authentication is required and has failed." },
            { code: 403, name: "Forbidden", class: "4xx", desc: "The request was valid, but the server is refusing action. The user might not have the necessary permissions." },
            { code: 404, name: "Not Found", class: "4xx", desc: "The requested resource could not be found but may be available in the future." },
            { code: 405, name: "Method Not Allowed", class: "4xx", desc: "A request method is not supported for the requested resource (e.g. GET vs POST)." },
            { code: 408, name: "Request Timeout", class: "4xx", desc: "The server timed out waiting for the request." },
            { code: 429, name: "Too Many Requests", class: "4xx", desc: "The user has sent too many requests in a given amount of time (Rate limiting)." },
            // 5xx
            { code: 500, name: "Internal Server Error", class: "5xx", desc: "A generic error message, given when an unexpected condition was encountered and no more specific message is suitable." },
            { code: 502, name: "Bad Gateway", class: "5xx", desc: "The server, while acting as a gateway or proxy, received an invalid response from the upstream server." },
            { code: 503, name: "Service Unavailable", class: "5xx", desc: "The server cannot handle the request (because it is overloaded or down for maintenance)." },
            { code: 504, name: "Gateway Timeout", class: "5xx", desc: "The server, while acting as a gateway or proxy, did not receive a timely response from the upstream server." }
        ];

        function filterCodes() {
            var q = document.getElementById('codeSearch').value.toLowerCase().trim();
            var body = document.getElementById('codesBody');
            body.innerHTML = "";

            var filtered = statusCodesDb.filter(item => {
                return item.code.toString().includes(q) || 
                       item.name.toLowerCase().includes(q) || 
                       item.desc.toLowerCase().includes(q);
            });

            if (filtered.length === 0) {
                body.innerHTML = `<tr><td colspan="3" style="text-align: center; color: #64748b; padding: 2rem;">No matching status codes found.</td></tr>`;
                return;
            }

            filtered.forEach(item => {
                var tr = document.createElement('tr');
                
                var tdCode = document.createElement('td');
                tdCode.innerHTML = `<span class="code-badge badge-${item.class}">${item.code}</span>`;
                tr.appendChild(tdCode);

                var tdName = document.createElement('td');
                tdName.innerHTML = `<strong style="color: #fff;">${item.name}</strong>`;
                tr.appendChild(tdName);

                var tdDesc = document.createElement('td');
                tdDesc.innerText = item.desc;
                tr.appendChild(tdDesc);

                body.appendChild(tr);
            });
        }

        // Initialize table
        filterCodes();
    </script>
</body>
</html>