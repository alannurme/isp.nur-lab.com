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
    <title>Port Number Lookup | Tools</title>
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
        .port-lookup-container {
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
        .port-badge {
            background: rgba(56, 189, 248, 0.1);
            color: #38bdf8;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 700;
            font-family: 'Fira Code', monospace;
        }
        .proto-badge {
            background: rgba(255, 255, 255, 0.05);
            color: #cbd5e1;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            font-family: 'Fira Code', monospace;
            margin-right: 4px;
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
        <div class="port-lookup-container">
            <h1 class="page-title">Port Number Lookup</h1>
            <p class="page-subtitle">Search database of well-known port numbers (TCP/UDP) used by systems, network services, and ISP platforms (like MikroTik).</p>

            <!-- Search Card -->
            <div class="calculator-card">
                <label class="input-label" for="portSearch">Search Port or Service Name</label>
                <input type="text" id="portSearch" class="text-input" placeholder="e.g. 80, SSH, Winbox, 3306..." oninput="filterPorts()" autocomplete="off">
            </div>

            <!-- Table Card -->
            <div class="calculator-card" style="padding: 0; overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="records-table">
                        <thead>
                            <tr>
                                <th style="width: 120px;">Port</th>
                                <th style="width: 150px;">Service / Protocol</th>
                                <th style="width: 120px;">Transport</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody id="portsBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        const portsDb = [
            { port: 20, name: "FTP-DATA", proto: "TCP", desc: "File Transfer Protocol (Data Transfer)" },
            { port: 21, name: "FTP", proto: "TCP", desc: "File Transfer Protocol (Control Connection)" },
            { port: 22, name: "SSH / SFTP", proto: "TCP", desc: "Secure Shell / Secure FTP (Remote Administration)" },
            { port: 23, name: "Telnet", proto: "TCP", desc: "Unencrypted text communications (Remote Administration)" },
            { port: 25, name: "SMTP", proto: "TCP", desc: "Simple Mail Transfer Protocol (Email Routing)" },
            { port: 53, name: "DNS", proto: "TCP/UDP", desc: "Domain Name System resolution" },
            { port: 67, name: "DHCP Server", proto: "UDP", desc: "Dynamic Host Configuration Protocol (Bootstrap Protocol Server)" },
            { port: 68, name: "DHCP Client", proto: "UDP", desc: "Dynamic Host Configuration Protocol (Bootstrap Protocol Client)" },
            { port: 69, name: "TFTP", proto: "UDP", desc: "Trivial File Transfer Protocol" },
            { port: 80, name: "HTTP", proto: "TCP", desc: "Hypertext Transfer Protocol (Unsecure Web Traffic)" },
            { port: 110, name: "POP3", proto: "TCP", desc: "Post Office Protocol version 3 (Email Retrieval)" },
            { port: 123, name: "NTP", proto: "UDP", desc: "Network Time Protocol (Time Synchronization)" },
            { port: 143, name: "IMAP", proto: "TCP", desc: "Internet Message Access Protocol (Email Management)" },
            { port: 161, name: "SNMP", proto: "UDP", desc: "Simple Network Management Protocol (Network Monitoring Agent)" },
            { port: 162, name: "SNMP-Trap", proto: "TCP/UDP", desc: "SNMP Traps notifications receiver" },
            { port: 179, name: "BGP", proto: "TCP", desc: "Border Gateway Protocol (Routing Protocol)" },
            { port: 389, name: "LDAP", proto: "TCP/UDP", desc: "Lightweight Directory Access Protocol" },
            { port: 443, name: "HTTPS", proto: "TCP", desc: "Hypertext Transfer Protocol Secure (Encrypted Web Traffic)" },
            { port: 445, name: "SMB", proto: "TCP", desc: "Microsoft-DS Active Directory, Windows shares" },
            { port: 500, name: "ISAKMP / IKE", proto: "UDP", desc: "Internet Security Association and Key Management Protocol (IPsec VPN)" },
            { port: 514, name: "Syslog", proto: "UDP", desc: "System logging protocol listener" },
            { port: 520, name: "RIP", proto: "UDP", desc: "Routing Information Protocol" },
            { port: 587, name: "SMTP Secure", proto: "TCP", desc: "Secure SMTP Email Submission (TLS)" },
            { port: 636, name: "LDAPS", proto: "TCP", desc: "LDAP over SSL/TLS" },
            { port: 993, name: "IMAPS", proto: "TCP", desc: "IMAP over SSL/TLS" },
            { port: 995, name: "POP3S", proto: "TCP", desc: "POP3 over SSL/TLS" },
            { port: 1701, name: "L2TP", proto: "UDP", desc: "Layer 2 Tunneling Protocol (VPN)" },
            { port: 1723, name: "PPTP", proto: "TCP/UDP", desc: "Point-to-Point Tunneling Protocol (VPN)" },
            { port: 1812, name: "RADIUS Auth", proto: "UDP", desc: "Remote Authentication Dial-In User Service (Auth Port)" },
            { port: 1813, name: "RADIUS Acct", proto: "UDP", desc: "Remote Authentication Dial-In User Service (Accounting Port)" },
            { port: 3306, name: "MySQL", proto: "TCP", desc: "MySQL Database Server" },
            { port: 3389, name: "RDP", proto: "TCP", desc: "Remote Desktop Protocol (Windows Remote Desktop)" },
            { port: 5060, name: "SIP", proto: "TCP/UDP", desc: "Session Initiation Protocol (VoIP Signalling)" },
            { port: 5061, name: "SIPS", proto: "TCP/UDP", desc: "SIP over TLS (Secure VoIP)" },
            { port: 5432, name: "PostgreSQL", proto: "TCP", desc: "PostgreSQL Database Server" },
            { port: 8080, name: "HTTP Alternate", proto: "TCP", desc: "HTTP Alternate / Web proxy / Apache Tomcat default" },
            { port: 8291, name: "MikroTik Winbox", proto: "TCP", desc: "MikroTik RouterOS Winbox graphical administration utility" },
            { port: 8728, name: "MikroTik API", proto: "TCP", desc: "MikroTik RouterOS API Command Port" },
            { port: 8729, name: "MikroTik API SSL", proto: "TCP", desc: "MikroTik RouterOS API Secure SSL Port" },
            { port: 9090, name: "Cockpit / Webmin", proto: "TCP", desc: "Linux server web administration console cockpit/alternative webmin" }
        ];

        function filterPorts() {
            var q = document.getElementById('portSearch').value.toLowerCase().trim();
            var body = document.getElementById('portsBody');
            body.innerHTML = "";

            var filtered = portsDb.filter(item => {
                return item.port.toString().includes(q) || 
                       item.name.toLowerCase().includes(q) || 
                       item.desc.toLowerCase().includes(q) ||
                       item.proto.toLowerCase().includes(q);
            });

            if (filtered.length === 0) {
                body.innerHTML = `<tr><td colspan="4" style="text-align: center; color: #64748b; padding: 2rem;">No matching ports found.</td></tr>`;
                return;
            }

            filtered.forEach(item => {
                var tr = document.createElement('tr');
                
                var tdPort = document.createElement('td');
                tdPort.innerHTML = `<span class="port-badge">${item.port}</span>`;
                tr.appendChild(tdPort);

                var tdName = document.createElement('td');
                tdName.innerHTML = `<strong style="color: #fff;">${item.name}</strong>`;
                tr.appendChild(tdName);

                var tdProto = document.createElement('td');
                tdProto.innerHTML = `<span class="proto-badge">${item.proto}</span>`;
                tr.appendChild(tdProto);

                var tdDesc = document.createElement('td');
                tdDesc.innerText = item.desc;
                tr.appendChild(tdDesc);

                body.appendChild(tr);
            });
        }

        // Initialize table
        filterPorts();
    </script>
</body>
</html>