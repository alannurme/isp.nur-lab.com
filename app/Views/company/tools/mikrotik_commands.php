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
    <title>MikroTik Command Cheat Sheet | Tools</title>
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
        .cmd-container {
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
        .cmd-badge {
            background: rgba(56, 189, 248, 0.1);
            color: #38bdf8;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            font-family: 'Fira Code', monospace;
            display: inline-block;
            border: 1px solid rgba(56, 189, 248, 0.2);
            word-break: break-all;
        }
        .category-badge {
            background: rgba(255, 255, 255, 0.05);
            color: #94a3b8;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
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
        <div class="cmd-container">
            <h1 class="page-title">MikroTik CLI Commands</h1>
            <p class="page-subtitle">Search and look up standard MikroTik RouterOS Terminal (CLI) commands for interfaces, IP setups, routing, PPPoE server, diagnostics, and backups.</p>

            <!-- Search Card -->
            <div class="calculator-card">
                <label class="input-label" for="cmdSearch">Search Commands, Description, or Category</label>
                <input type="text" id="cmdSearch" class="text-input" placeholder="e.g. /ip address, PPPoE secret, firewall NAT, backup, export..." oninput="filterCommands()" autocomplete="off">
            </div>

            <!-- Table Card -->
            <div class="calculator-card" style="padding: 0; overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="records-table">
                        <thead>
                            <tr>
                                <th style="width: 150px;">Category</th>
                                <th style="width: 320px;">Command Syntax</th>
                                <th>Description / Function</th>
                            </tr>
                        </thead>
                        <tbody id="cmdsBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        const commandsDb = [
            { cat: "Interfaces", cmd: "/interface print", desc: "Lists all physical and virtual interfaces (Ethernet, VLAN, PPPoE, etc.) on the router." },
            { cat: "Interfaces", cmd: "/interface vlan add name=vlan10 vlan-id=10 interface=ether1", desc: "Creates a new VLAN 10 interface on top of ether1 physical port." },
            { cat: "IP Setup", cmd: "/ip address print", desc: "Lists all IP addresses configured on the router interfaces." },
            { cat: "IP Setup", cmd: "/ip address add address=192.168.1.1/24 interface=ether1", desc: "Assigns IP address 192.168.1.1/24 to the ether1 interface." },
            { cat: "IP Setup", cmd: "/ip dns set servers=8.8.8.8,1.1.1.1 allow-remote-requests=yes", desc: "Configures public DNS servers and permits the router to resolve LAN client queries." },
            { cat: "ARP Table", cmd: "/ip arp print", desc: "Lists the dynamically and statically mapped IPv4-to-MAC address ARP table." },
            { cat: "Routing", cmd: "/ip route print", desc: "Lists all routes in the main routing table." },
            { cat: "Routing", cmd: "/ip route add dst-address=0.0.0.0/0 gateway=192.168.1.254", desc: "Adds a default gateway route pointing to 192.168.1.254." },
            { cat: "PPPoE Server", cmd: "/ppp active print", desc: "Lists all currently logged in and active PPP/PPPoE client sessions." },
            { cat: "PPPoE Server", cmd: "/ppp secret print", desc: "Lists all local PPPoE user profiles (username and password)." },
            { cat: "PPPoE Server", cmd: "/ppp secret add name=user password=pass service=ppoe profile=default", desc: "Creates a new PPPoE user account with username and password." },
            { cat: "Firewall", cmd: "/ip firewall nat print", desc: "Lists all NAT rules (masquerading, port forwarding, etc.)." },
            { cat: "Firewall", cmd: "/ip firewall nat add chain=srcnat action=masquerade out-interface=ether1", desc: "Adds a source masquerade NAT rule to interface ether1." },
            { cat: "Firewall", cmd: "/ip firewall filter print", desc: "Lists all packet filtering firewall rules." },
            { cat: "Firewall", cmd: "/ip firewall filter add chain=input protocol=icmp action=accept", desc: "Appends a firewall filter rule allowing incoming ICMP ping packets." },
            { cat: "Firewall", cmd: "/ip firewall address-list add list=blocked_ips address=192.168.1.100", desc: "Adds the specified IP address to a custom firewall address list." },
            { cat: "DHCP Server", cmd: "/ip dhcp-server lease print", desc: "Lists all active DHCP IP leases assigned to devices." },
            { cat: "Traffic Control", cmd: "/queue simple print", desc: "Lists all configured simple queue speed limits." },
            { cat: "Traffic Control", cmd: "/queue simple add name=client1 target=192.168.1.50/32 max-limit=10M/10M", desc: "Creates a queue limiting IP 192.168.1.50 to 10 Mbps upload and download speeds." },
            { cat: "Diagnostics", cmd: "/tool ping 8.8.8.8", desc: "Pings the destination address 8.8.8.8 continuously." },
            { cat: "Diagnostics", cmd: "/tool traceroute 8.8.8.8", desc: "Traces path hops to destination 8.8.8.8." },
            { cat: "Diagnostics", cmd: "/tool bandwidth-test address=192.168.1.254 user=admin password=pass", desc: "Tests network bandwidth throughput speed to a target MikroTik router." },
            { cat: "Diagnostics", cmd: "/log print", desc: "Prints the system log buffer entries (reboots, logins, errors)." },
            { cat: "System Resources", cmd: "/system resource print", desc: "Displays CPU utilization, free memory, disk space, and system uptime stats." },
            { cat: "System Resources", cmd: "/system identity set name=Core-Router", desc: "Sets a custom identity hostname (Core-Router) for the MikroTik system." },
            { cat: "System Resources", cmd: "/system package print", desc: "Lists installed RouterOS software packages and their current active versions." },
            { cat: "Backup & Export", cmd: "/system backup save name=backup_file", desc: "Creates a binary backup file containing system configurations." },
            { cat: "Backup & Export", cmd: "/export file=config_script", desc: "Exports the entire system configuration script to a plain text .rsc file." },
            { cat: "System Power", cmd: "/system reboot", desc: "Reboots the MikroTik RouterOS device." }
        ];

        function filterCommands() {
            var q = document.getElementById('cmdSearch').value.toLowerCase().trim();
            var body = document.getElementById('cmdsBody');
            body.innerHTML = "";

            var filtered = commandsDb.filter(item => {
                return item.cat.toLowerCase().includes(q) || 
                       item.cmd.toLowerCase().includes(q) || 
                       item.desc.toLowerCase().includes(q);
            });

            if (filtered.length === 0) {
                body.innerHTML = `<tr><td colspan="3" style="text-align: center; color: #64748b; padding: 2rem;">No matching MikroTik commands found.</td></tr>`;
                return;
            }

            filtered.forEach(item => {
                var tr = document.createElement('tr');
                
                var tdCat = document.createElement('td');
                tdCat.innerHTML = `<span class="category-badge">${item.cat}</span>`;
                tr.appendChild(tdCat);

                var tdCmd = document.createElement('td');
                tdCmd.innerHTML = `<code class="cmd-badge">${item.cmd}</code>`;
                tr.appendChild(tdCmd);

                var tdDesc = document.createElement('td');
                tdDesc.innerText = item.desc;
                tr.appendChild(tdDesc);

                body.appendChild(tr);
            });
        }

        // Initialize table
        filterCommands();
    </script>
</body>
</html>