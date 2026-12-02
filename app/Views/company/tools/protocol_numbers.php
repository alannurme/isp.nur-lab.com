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
    <title>IP Protocol Numbers Reference | Tools</title>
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
        .proto-container {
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
        .num-badge {
            background: rgba(129, 140, 248, 0.1);
            color: #818cf8;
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
        <div class="proto-container">
            <h1 class="page-title">IP Protocol Numbers Reference</h1>
            <p class="page-subtitle">Search database of Internet Protocol Numbers used in the Protocol field of IPv4 headers and the Next Header field of IPv6 headers.</p>

            <!-- Search Card -->
            <div class="calculator-card">
                <label class="input-label" for="protoSearch">Search Protocol Number or Keyword</label>
                <input type="text" id="protoSearch" class="text-input" placeholder="e.g. 1, ICMP, 6, TCP, GRE, OSPF..." oninput="filterProtocols()" autocomplete="off">
            </div>

            <!-- Table Card -->
            <div class="calculator-card" style="padding: 0; overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="records-table">
                        <thead>
                            <tr>
                                <th style="width: 150px;">Protocol Number</th>
                                <th style="width: 200px;">Keyword / Name</th>
                                <th>Protocol Description</th>
                            </tr>
                        </thead>
                        <tbody id="protosBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        const protocolsDb = [
            { num: 0, name: "HOPOPT", desc: "IPv6 Hop-by-Hop Option (Options for packet processing)" },
            { num: 1, name: "ICMP", desc: "Internet Control Message Protocol (Ping, unreachable reports)" },
            { num: 2, name: "IGMP", desc: "Internet Group Management Protocol (Multicast group membership)" },
            { num: 3, name: "GGP", desc: "Gateway-to-Gateway Protocol" },
            { num: 4, name: "IPv4", desc: "IPv4 encapsulation (IP in IP)" },
            { num: 6, name: "TCP", desc: "Transmission Control Protocol (Connection-oriented reliable transfer)" },
            { num: 8, name: "EGP", desc: "Exterior Gateway Protocol" },
            { num: 9, name: "IGP", desc: "Interior Gateway Protocol (Any private interior routing protocol)" },
            { num: 17, name: "UDP", desc: "User Datagram Protocol (Simple connectionless transfer)" },
            { num: 41, name: "IPv6", desc: "IPv6 encapsulation (IPv6 in IPv4 tunnels)" },
            { num: 43, name: "IPv6-Route", desc: "Routing Header for IPv6" },
            { num: 44, name: "IPv6-Frag", desc: "Fragment Header for IPv6" },
            { num: 46, name: "RSVP", desc: "Resource Reservation Protocol" },
            { num: 47, name: "GRE", desc: "Generic Routing Encapsulation (Tunneling protocol)" },
            { num: 50, name: "ESP", desc: "Encapsulating Security Payload (IPsec encryption)" },
            { num: 51, name: "AH", desc: "Authentication Header (IPsec authentication)" },
            { num: 58, name: "ICMPv6", desc: "ICMP for IPv6 (Neighbor Discovery, Ping v6)" },
            { num: 59, name: "IPv6-NoNxt", desc: "No Next Header for IPv6" },
            { num: 60, name: "IPv6-Opts", desc: "Destination Options for IPv6" },
            { num: 88, name: "EIGRP", desc: "Enhanced Interior Gateway Routing Protocol (Cisco Proprietary)" },
            { num: 89, name: "OSPF", desc: "Open Shortest Path First (Link-state routing protocol)" },
            { num: 103, name: "PIM", desc: "Protocol Independent Multicast (Multicast routing)" },
            { num: 112, name: "VRRP", desc: "Virtual Router Redundancy Protocol (Router failover)" },
            { num: 115, name: "L2TP", desc: "Layer Two Tunneling Protocol (Tunneling/VPN)" },
            { num: 132, name: "SCTP", desc: "Stream Control Transmission Protocol" }
        ];

        function filterProtocols() {
            var q = document.getElementById('protoSearch').value.toLowerCase().trim();
            var body = document.getElementById('protosBody');
            body.innerHTML = "";

            var filtered = protocolsDb.filter(item => {
                return item.num.toString().includes(q) || 
                       item.name.toLowerCase().includes(q) || 
                       item.desc.toLowerCase().includes(q);
            });

            if (filtered.length === 0) {
                body.innerHTML = `<tr><td colspan="3" style="text-align: center; color: #64748b; padding: 2rem;">No matching protocols found.</td></tr>`;
                return;
            }

            filtered.forEach(item => {
                var tr = document.createElement('tr');
                
                var tdNum = document.createElement('td');
                tdNum.innerHTML = `<span class="num-badge">${item.num}</span>`;
                tr.appendChild(tdNum);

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
        filterProtocols();
    </script>
</body>
</html>