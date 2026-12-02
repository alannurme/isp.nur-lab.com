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
    <title>Linux Networking Commands Cheat Sheet | Tools</title>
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
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            font-family: 'Fira Code', monospace;
            display: inline-block;
            border: 1px solid rgba(16, 185, 129, 0.2);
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
            <h1 class="page-title">Linux Networking Commands</h1>
            <p class="page-subtitle">Search and look up standard Linux networking CLI commands for interfaces, routing, monitoring, diagnostics, and DNS.</p>

            <!-- Search Card -->
            <div class="calculator-card">
                <label class="input-label" for="cmdSearch">Search Commands, Description, or Category</label>
                <input type="text" id="cmdSearch" class="text-input" placeholder="e.g. ip addr, routing, listening ports, tcpdump, DNS..." oninput="filterCommands()" autocomplete="off">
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
            { cat: "IP Address", cmd: "ip addr show", desc: "Displays IP addresses and properties of all active network interfaces." },
            { cat: "IP Address", cmd: "ip link set eth0 up", desc: "Enables and brings up the network interface eth0." },
            { cat: "IP Address", cmd: "ip addr add 192.168.1.50/24 dev eth0", desc: "Assigns a temporary IP address 192.168.1.50 to interface eth0." },
            { cat: "IP Address", cmd: "hostname -I", desc: "Displays only the configured IP addresses of the host machine." },
            { cat: "ARP Table", cmd: "ip neigh show", desc: "Displays current ARP cache / table (IP to MAC mapping)." },
            { cat: "Routing", cmd: "ip route show", desc: "Displays the active kernel IPv4 routing table." },
            { cat: "Routing", cmd: "ip route add default via 192.168.1.1", desc: "Adds a default gateway route pointing to 192.168.1.1." },
            { cat: "Routing", cmd: "ip rule show", desc: "Lists policy routing rules (routing policy database)." },
            { cat: "Ports & Services", cmd: "ss -tulpn", desc: "Lists all listening TCP and UDP ports along with their PID and process names." },
            { cat: "Ports & Services", cmd: "netstat -rn", desc: "Shows the kernel routing table in numeric format (legacy method)." },
            { cat: "Packet Capturing", cmd: "tcpdump -i eth0 -n", desc: "Captures and displays traffic on interface eth0 without resolving hostnames." },
            { cat: "Packet Capturing", cmd: "tcpdump -i eth0 port 80", desc: "Captures only HTTP web traffic (port 80) on eth0." },
            { cat: "DNS Lookup", cmd: "dig example.com ANY", desc: "Queries DNS servers and displays all available resource records for the domain." },
            { cat: "DNS Lookup", cmd: "nslookup google.com", desc: "Performs basic interactive or non-interactive DNS queries." },
            { cat: "DNS Lookup", cmd: "cat /etc/resolv.conf", desc: "Displays the system's DNS resolver configuration file (configured DNS IPs)." },
            { cat: "Diagnostics", cmd: "mtr 8.8.8.8", desc: "Launches My Traceroute (MTR) combining real-time ping latency and hop traceroute diagnostics." },
            { cat: "Diagnostics", cmd: "ping -c 4 8.8.8.8", desc: "Sends 4 ICMP Echo requests to destination IP 8.8.8.8 to verify basic connectivity." },
            { cat: "Diagnostics", cmd: "traceroute -n 8.8.8.8", desc: "Traces the packet path route to destination without resolving hostnames for speed." },
            { cat: "Web & API Test", cmd: "curl -I https://google.com", desc: "Fetches and displays only the HTTP header response from the web server." },
            { cat: "Web & API Test", cmd: "wget -O /dev/null http://speedtest.tele2.net/100mb.bin", desc: "Runs a speed test by downloading a 100MB file and discarding it." },
            { cat: "Firewall", cmd: "ufw status", desc: "Shows the status and rules of the Uncomplicated Firewall (Ubuntu/Debian)." },
            { cat: "Firewall", cmd: "iptables -L -v -n", desc: "Lists all active iptables rules with verbose counters and numeric IP formats." },
            { cat: "Hardware & Link", cmd: "ethtool eth0", desc: "Queries network hardware settings like speed, duplex mode, and link status of eth0." },
            { cat: "IP DHCP client", cmd: "dhclient -r && dhclient", desc: "Releases the current IP address and requests a new DHCP lease from the server." },
            { cat: "System Logs", cmd: "journalctl -u NetworkManager -f", desc: "Tails the real-time system logs for the NetworkManager service." }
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
                body.innerHTML = `<tr><td colspan="3" style="text-align: center; color: #64748b; padding: 2rem;">No matching Linux commands found.</td></tr>`;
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