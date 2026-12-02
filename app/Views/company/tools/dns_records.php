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
    <title>DNS Record Types Reference | Tools</title>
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
        .dns-records-container {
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
        .type-badge {
            background: rgba(56, 189, 248, 0.1);
            color: #38bdf8;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 700;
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
        <div class="dns-records-container">
            <h1 class="page-title">DNS Record Types Reference</h1>
            <p class="page-subtitle">Search database of standard Domain Name System (DNS) resource record types and their functions in internet name resolution.</p>

            <!-- Search Card -->
            <div class="calculator-card">
                <label class="input-label" for="recordSearch">Search DNS Record Type or Description</label>
                <input type="text" id="recordSearch" class="text-input" placeholder="e.g. A, MX, CNAME, TXT, SPF, CAA..." oninput="filterRecords()" autocomplete="off">
            </div>

            <!-- Table Card -->
            <div class="calculator-card" style="padding: 0; overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="records-table">
                        <thead>
                            <tr>
                                <th style="width: 150px;">Record Type</th>
                                <th style="width: 250px;">Full Name</th>
                                <th>Function & Description</th>
                            </tr>
                        </thead>
                        <tbody id="recordsBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        const dnsRecordsDb = [
            { type: "A", name: "IPv4 Address", desc: "Maps a hostname/domain name directly to a 32-bit IPv4 address (e.g. google.com -> 142.250.190.46)." },
            { type: "AAAA", name: "IPv6 Address", desc: "Maps a hostname/domain name directly to a 128-bit IPv6 address (e.g. google.com -> 2607:f8b0:4005:805::200e)." },
            { type: "CNAME", name: "Canonical Name", desc: "Aliases one domain name to another (e.g. www.example.com points to example.com)." },
            { type: "MX", name: "Mail Exchange", desc: "Specifies the mail servers responsible for receiving email on behalf of the domain name (includes a priority number)." },
            { type: "TXT", name: "Text Record", desc: "Allows domain administrators to insert arbitrary text into DNS records. Primarily used for SPF (Sender Policy Framework), DKIM, DMARC, and domain ownership verification." },
            { type: "NS", name: "Name Server", desc: "Specifies which authoritative DNS servers are delegated to handle requests for the domain name." },
            { type: "SOA", name: "Start of Authority", desc: "Contains essential administrative information about the DNS zone, including the primary master nameserver, email of the zone administrator, serial number, and refresh timers." },
            { type: "PTR", name: "Pointer Record", desc: "Used for Reverse DNS (rDNS) lookups to resolve an IP address back to its associated domain name." },
            { type: "SRV", name: "Service Locator", desc: "Defines the hostname and port number for specific servers running specialized services (e.g. SIP, VoIP, Active Directory LDAP)." },
            { type: "CAA", name: "Certification Authority Authorization", desc: "Restricts which Certificate Authorities (CAs) are allowed to issue SSL certificates for the domain name." },
            { type: "DKIM", name: "DomainKeys Identified Mail", desc: "Actually implemented as a TXT record, containing a cryptographic public key used to verify that emails originated from the domain and were not tampered with." },
            { type: "SPF", name: "Sender Policy Framework", desc: "Implemented as a TXT record that defines which mail servers and IP addresses are authorized to send emails on behalf of the domain." },
            { type: "DMARC", name: "Domain-based Message Auth", desc: "Implemented as a TXT record (at _dmarc.domain) that defines the domain's email alignment policies and tells receiving servers what to do if SPF or DKIM checks fail." }
        ];

        function filterRecords() {
            var q = document.getElementById('recordSearch').value.toLowerCase().trim();
            var body = document.getElementById('recordsBody');
            body.innerHTML = "";

            var filtered = dnsRecordsDb.filter(item => {
                return item.type.toLowerCase().includes(q) || 
                       item.name.toLowerCase().includes(q) || 
                       item.desc.toLowerCase().includes(q);
            });

            if (filtered.length === 0) {
                body.innerHTML = `<tr><td colspan="3" style="text-align: center; color: #64748b; padding: 2rem;">No matching DNS record types found.</td></tr>`;
                return;
            }

            filtered.forEach(item => {
                var tr = document.createElement('tr');
                
                var tdType = document.createElement('td');
                tdType.innerHTML = `<span class="type-badge">${item.type}</span>`;
                tr.appendChild(tdType);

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
        filterRecords();
    </script>
</body>
</html>