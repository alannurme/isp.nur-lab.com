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

// Global DNS servers list
$dns_servers = [
    ['name' => 'Google Public DNS', 'ip' => '8.8.8.8', 'location' => 'United States'],
    ['name' => 'Cloudflare DNS', 'ip' => '1.1.1.1', 'location' => 'Global/Anycast'],
    ['name' => 'Quad9 Security DNS', 'ip' => '9.9.9.9', 'location' => 'Switzerland'],
    ['name' => 'OpenDNS Home', 'ip' => '208.67.222.222', 'location' => 'United States'],
    ['name' => 'Level3 Communications', 'ip' => '4.2.2.1', 'location' => 'United States'],
    ['name' => 'Comodo Secure DNS', 'ip' => '8.26.56.26', 'location' => 'United States'],
    ['name' => 'AdGuard Public DNS', 'ip' => '94.140.14.14', 'location' => 'Cyprus'],
    ['name' => 'DNS.WATCH Servers', 'ip' => '84.200.69.80', 'location' => 'Germany']
];

if (!function_exists('parseDNSName')) {
    function parseDNSName($packet, $offset) {
        $name = "";
        $len_packet = strlen($packet);
        $loop_safety = 0;
        while ($offset < $len_packet && $loop_safety < 100) {
            $loop_safety++;
            $len = ord($packet[$offset]);
            if ($len == 0) {
                break;
            }
            if (($len & 0xc0) == 0xc0) {
                if ($offset + 1 >= $len_packet) break;
                $ptr = (($len & 0x3f) << 8) + ord($packet[$offset+1]);
                $name .= parseDNSName($packet, $ptr);
                break;
            }
            $name .= substr($packet, $offset + 1, $len) . ".";
            $offset += $len + 1;
        }
        return rtrim($name, '.');
    }
}

if (!function_exists('resolveDNS')) {
    function resolveDNS($dns_server, $domain, $type = 'A') {
        $types = [
            'A' => 1,
            'AAAA' => 28,
            'MX' => 15,
            'TXT' => 16,
            'CNAME' => 5,
            'NS' => 2
        ];
        $qtype = $types[$type] ?? 1;
        
        // Construct Query Packet
        $data = chr(rand(10, 99)) . chr(rand(10, 99)); // ID
        $data .= chr(1) . chr(0); // Flags: Standard query
        $data .= chr(0) . chr(1); // QDCOUNT: 1 question
        $data .= chr(0) . chr(0); // ANCOUNT: 0 answers
        $data .= chr(0) . chr(0); // NSCOUNT: 0 authority
        $data .= chr(0) . chr(0); // ARCOUNT: 0 additional
        
        // Explode Domain
        $parts = explode('.', $domain);
        foreach ($parts as $part) {
            $data .= chr(strlen($part)) . $part;
        }
        $data .= chr(0); // End of domain
        
        // QTYPE & QCLASS
        $data .= chr(0) . chr($qtype); // QTYPE
        $data .= chr(0) . chr(1); // QCLASS: IN (Internet)

        // Send over UDP
        $socket = @fsockopen("udp://" . $dns_server, 53, $errno, $errstr, 2.0);
        if (!$socket) {
            return ["error" => "Timeout / Offline"];
        }
        
        stream_set_timeout($socket, 2);
        @fwrite($socket, $data);
        $response = @fread($socket, 512);
        @fclose($socket);
        
        if (empty($response)) {
            return ["error" => "No response"];
        }
        
        $ancount = (ord($response[6]) << 8) + ord($response[7]);
        if ($ancount === 0) {
            return ["records" => [], "status" => "No records"];
        }
        
        $question_len = strlen($data);
        $answers = [];
        $offset = $question_len;
        $len_response = strlen($response);
        
        for ($i = 0; $i < $ancount; $i++) {
            if ($offset >= $len_response) break;
            
            // Name field pointer
            if ((ord($response[$offset]) & 0xc0) == 0xc0) {
                $offset += 2;
            } else {
                while ($offset < $len_response && ord($response[$offset]) > 0) {
                    $offset += ord($response[$offset]) + 1;
                }
                $offset += 1;
            }
            
            if ($offset + 10 > $len_response) break;
            
            $type_val = (ord($response[$offset]) << 8) + ord($response[$offset+1]);
            $rdlength = (ord($response[$offset+8]) << 8) + ord($response[$offset+9]);
            $offset += 10;
            
            if ($offset + $rdlength > $len_response) break;
            
            if ($type_val === 1 && $rdlength === 4) { // A
                $ip = ord($response[$offset]) . '.' . ord($response[$offset+1]) . '.' . ord($response[$offset+2]) . '.' . ord($response[$offset+3]);
                $answers[] = $ip;
            } elseif ($type_val === 28 && $rdlength === 16) { // AAAA
                $ipv6_parts = [];
                for ($j = 0; $j < 16; $j += 2) {
                    $ipv6_parts[] = sprintf("%02x%02x", ord($response[$offset+$j]), ord($response[$offset+$j+1]));
                }
                $answers[] = implode(':', $ipv6_parts);
            } elseif ($type_val === 5 || $type_val === 2) { // CNAME or NS
                $answers[] = parseDNSName($response, $offset);
            }
            
            $offset += $rdlength;
        }
        
        return ["records" => $answers, "status" => "OK"];
    }
}

// Handle Ajax request for async checking
if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    header('Content-Type: application/json');
    $target_server = $_GET['server'] ?? '';
    $target_domain = $_GET['domain'] ?? '';
    $target_type = $_GET['type'] ?? 'A';
    
    if (empty($target_server) || empty($target_domain)) {
        echo json_encode(['error' => 'Missing parameter']);
        exit;
    }
    
    $res = resolveDNS($target_server, $target_domain, $target_type);
    echo json_encode($res);
    exit;
}

$domain = $_POST['domain'] ?? '';
$type = $_POST['type'] ?? 'A';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DNS Propagation Checker | Tools</title>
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
        .propagation-container {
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

        .check-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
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
        .check-btn:hover {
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
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .status-loading {
            background: rgba(251, 191, 36, 0.1);
            color: #fbbf24;
        }
        .status-success {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }
        .status-failed {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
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
        <div class="propagation-container">
            <h1 class="page-title">DNS Propagation Checker</h1>
            <p class="page-subtitle">Check DNS records on multiple public DNS servers globally to see the propagation status.</p>

            <!-- Input Card -->
            <div class="calculator-card">
                <form id="propForm" onsubmit="startChecking(event)" class="form-row">
                    <div class="form-group flex-grow-1">
                        <label class="input-label" for="domain">Domain Name / Hostname</label>
                        <input type="text" id="domain" class="text-input" value="google.com" placeholder="e.g. google.com" required>
                    </div>

                    <div class="form-group" style="min-width: 150px;">
                        <label class="input-label" for="type">Record Type</label>
                        <select id="type" class="text-input">
                            <option value="A">A (IPv4)</option>
                            <option value="AAAA">AAAA (IPv6)</option>
                            <option value="CNAME">CNAME (Alias)</option>
                            <option value="MX">MX (Mail Exchange)</option>
                            <option value="TXT">TXT (Text)</option>
                            <option value="NS">NS (Name Server)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="input-label" style="visibility: hidden;">Check</label>
                        <button type="submit" class="check-btn" style="margin-top: 0 !important; width: 100%;">
                            <i class="fas fa-play"></i> Start Check
                        </button>
                    </div>
                </form>
            </div>

            <!-- Output Card -->
            <div class="calculator-card" id="outputCard" style="display: none; padding: 0; overflow: hidden;">
                <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.08); background: rgba(15, 23, 42, 0.2);">
                    <h3 style="font-size: 0.95rem; font-weight: 700; color: #fff; margin: 0;" id="resultsTitle">
                        DNS Propagation Results
                    </h3>
                </div>
                
                <table class="records-table">
                    <thead>
                        <tr>
                            <th>DNS Server</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Result</th>
                        </tr>
                    </thead>
                    <tbody id="resultsBody">
                        <?php foreach ($dns_servers as $index => $srv): ?>
                            <tr id="server-row-<?= $index ?>">
                                <td style="font-weight: 600; color: #fff; font-family: 'Inter', sans-serif;">
                                    <?= htmlspecialchars($srv['name']) ?> <span style="font-size: 0.78rem; color: #64748b; font-family: 'Fira Code', monospace;">(<?= htmlspecialchars($srv['ip']) ?>)</span>
                                </td>
                                <td><?= htmlspecialchars($srv['location']) ?></td>
                                <td id="status-<?= $index ?>"><span class="status-badge status-loading"><i class="fas fa-spinner fa-spin"></i> Pending</span></td>
                                <td id="result-<?= $index ?>" style="color: #64748b;">-</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        const dnsServers = <?= json_encode($dns_servers) ?>;

        function startChecking(e) {
            e.preventDefault();

            var domain = document.getElementById('domain').value.trim();
            var type = document.getElementById('type').value;

            // Remove HTTP prefix or paths
            domain = domain.replace(/^https?:\/\//i, '').split('/')[0];

            document.getElementById('resultsTitle').innerText = `DNS Propagation Results for ${domain} (${type})`;
            document.getElementById('outputCard').style.display = 'block';

            // Reset statuses
            dnsServers.forEach((srv, index) => {
                document.getElementById(`status-${index}`).innerHTML = `<span class="status-badge status-loading"><i class="fas fa-spinner fa-spin"></i> Checking</span>`;
                document.getElementById(`result-${index}`).innerText = "-";
                document.getElementById(`result-${index}`).style.color = "#64748b";

                // Query asynchronously
                fetch(`?ajax=1&server=${srv.ip}&domain=${encodeURIComponent(domain)}&type=${type}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.error) {
                            document.getElementById(`status-${index}`).innerHTML = `<span class="status-badge status-failed">Error</span>`;
                            document.getElementById(`result-${index}`).innerText = data.error;
                            document.getElementById(`result-${index}`).style.color = "#f87171";
                        } else if (data.records && data.records.length > 0) {
                            document.getElementById(`status-${index}`).innerHTML = `<span class="status-badge status-success">Resolved</span>`;
                            document.getElementById(`result-${index}`).innerHTML = data.records.join('<br>');
                            document.getElementById(`result-${index}`).style.color = "#10b981";
                        } else {
                            document.getElementById(`status-${index}`).innerHTML = `<span class="status-badge status-failed">No Record</span>`;
                            document.getElementById(`result-${index}`).innerText = "No DNS record found";
                            document.getElementById(`result-${index}`).style.color = "#cbd5e1";
                        }
                    })
                    .catch(err => {
                        document.getElementById(`status-${index}`).innerHTML = `<span class="status-badge status-failed">Failed</span>`;
                        document.getElementById(`result-${index}`).innerText = "Query failed";
                        document.getElementById(`result-${index}`).style.color = "#f87171";
                    });
            });
        }
    </script>
</body>
</html>