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

// API endpoint logic inside the same file
if (isset($_GET['api']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $raw_input = file_get_contents('php://input');
    $json_data = json_decode($raw_input, true);
    
    $query = trim($json_data['query'] ?? '');

    if (empty($query)) {
        echo json_encode(['error' => 'Please provide an IP Address or Domain.']);
        exit;
    }

    // Resolve domain to IP if necessary
    $ip = $query;
    if (!filter_var($query, FILTER_VALIDATE_IP)) {
        $resolved = gethostbyname($query);
        if ($resolved === $query) {
            echo json_encode(['error' => 'Could not resolve domain name: ' . htmlspecialchars($query)]);
            exit;
        }
        $ip = $resolved;
    }

    // Call ip-api.com for ASN details
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "http://ip-api.com/json/" . urlencode($ip) . "?fields=status,message,country,countryCode,regionName,city,zip,lat,lon,timezone,isp,org,as,query");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response_data = curl_exec($ch);
    curl_close($ch);

    if (!$response_data) {
        echo json_encode(['error' => 'Failed to reach ASN lookup server.']);
        exit;
    }

    $result = json_decode($response_data, true);
    if (($result['status'] ?? 'fail') === 'fail') {
        echo json_encode(['error' => 'Lookup failed: ' . ($result['message'] ?? 'Unknown error')]);
        exit;
    }

    echo json_encode([
        'status' => 'SUCCESS',
        'data' => [
            'ip' => $result['query'] ?? $ip,
            'country' => $result['country'] ?? 'Unknown',
            'countryCode' => strtolower($result['countryCode'] ?? ''),
            'region' => $result['regionName'] ?? 'Unknown',
            'city' => $result['city'] ?? 'Unknown',
            'lat' => $result['lat'] ?? 0,
            'lon' => $result['lon'] ?? 0,
            'timezone' => $result['timezone'] ?? 'Unknown',
            'isp' => $result['isp'] ?? 'Unknown',
            'org' => $result['org'] ?? 'Unknown',
            'as' => $result['as'] ?? 'Unknown'
        ]
    ]);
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
    <title>ASN Lookup | Tools</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../includes/favicon.php')) {
        include __DIR__ . '/../../includes/favicon.php';
    }
    ?>
    <style>
        .asn-container {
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
        
        .grid-layout {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 1.5rem;
        }
        @media (max-width: 992px) {
            .grid-layout {
                grid-template-columns: 1fr;
            }
        }
        
        .calculator-card {
            background: rgba(30, 41, 59, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            height: fit-content;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 1.25rem;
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
            font-size: 0.95rem !important;
            transition: all 0.2s ease;
        }
        .text-input:focus {
            border-color: #38bdf8 !important;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15) !important;
            outline: none;
        }

        .submit-btn {
            background: #38bdf8;
            color: #0f172a;
            font-weight: 700;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            font-size: 1rem;
        }
        .submit-btn:hover {
            background: #0ea5e9;
            transform: translateY(-1px);
        }
        
        .result-card {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            display: none;
            flex-direction: column;
            gap: 1.25rem;
        }
        
        .asn-badge {
            background: rgba(56, 189, 248, 0.15);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.25);
            padding: 6px 14px;
            border-radius: 6px;
            font-weight: 700;
            font-family: monospace;
            font-size: 1.1rem;
            width: fit-content;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 10px 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 0.9rem;
            color: #cbd5e1;
        }
        .info-table td.label {
            font-weight: 600;
            color: #94a3b8;
            width: 35%;
        }
        .info-table tr:last-child td {
            border-bottom: none;
        }
        
        .error-message {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.25);
            padding: 12px;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: none;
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
        <div class="asn-container">
            <h1 class="page-title">ASN Lookup</h1>
            <p class="page-subtitle">Search IP addresses or domain names to query their Autonomous System Number (ASN), ISP name, geo-location, and routing prefixes.</p>

            <div class="grid-layout">
                <!-- Search Card -->
                <div class="calculator-card">
                    <form id="asnForm" onsubmit="lookupAsn(event)">
                        <div class="error-message" id="errorBox"></div>
                        
                        <div class="form-group">
                            <label class="input-label" for="searchQuery">IP Address or Domain Name</label>
                            <input type="text" id="searchQuery" class="text-input" placeholder="e.g. 8.8.8.8 or google.com" required>
                        </div>

                        <button type="submit" class="submit-btn" id="searchBtn">
                            <i class="fas fa-search"></i> Look Up ASN
                        </button>
                    </form>
                </div>

                <!-- Result Card -->
                <div class="result-card" id="resultCard">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; font-weight: 600;">Autonomous System Details</span>
                        <div class="asn-badge" id="resAsn">AS15169</div>
                    </div>
                    
                    <table class="info-table">
                        <tr>
                            <td class="label">Queried Host</td>
                            <td id="resIp">8.8.8.8</td>
                        </tr>
                        <tr>
                            <td class="label">AS Organization</td>
                            <td id="resOrg">Google LLC</td>
                        </tr>
                        <tr>
                            <td class="label">ISP Name</td>
                            <td id="resIsp">Google LLC</td>
                        </tr>
                        <tr>
                            <td class="label">Country / City</td>
                            <td id="resGeo">United States / Mountain View</td>
                        </tr>
                        <tr>
                            <td class="label">Timezone</td>
                            <td id="resTimezone">America/Los_Angeles</td>
                        </tr>
                        <tr>
                            <td class="label">Coordinates</td>
                            <td>
                                <span id="resCoords">37.4223, -122.084</span> 
                                <a id="resMapLink" href="#" target="_blank" style="color: #38bdf8; margin-left: 8px; text-decoration: underline; font-size: 0.8rem;"><i class="fas fa-external-link-alt"></i> View Maps</a>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        function lookupAsn(e) {
            e.preventDefault();
            var query = document.getElementById('searchQuery').value.trim();
            var searchBtn = document.getElementById('searchBtn');
            var resultCard = document.getElementById('resultCard');
            var errorBox = document.getElementById('errorBox');

            searchBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Querying...';
            searchBtn.disabled = true;
            errorBox.style.display = 'none';
            resultCard.style.display = 'none';

            fetch('?api=1', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ query: query })
            })
            .then(res => res.json())
            .then(data => {
                searchBtn.innerHTML = '<i class="fas fa-search"></i> Look Up ASN';
                searchBtn.disabled = false;

                if (data.error) {
                    errorBox.innerText = data.error;
                    errorBox.style.display = 'block';
                } else if (data.status === 'SUCCESS') {
                    document.getElementById('resAsn').innerText = data.data.as.split(' ')[0] || 'Unknown';
                    document.getElementById('resIp').innerText = data.data.ip;
                    document.getElementById('resOrg').innerText = data.data.org;
                    document.getElementById('resIsp').innerText = data.data.isp;
                    document.getElementById('resGeo').innerText = data.data.country + ' (' + data.data.countryCode.toUpperCase() + ') / ' + data.data.city;
                    document.getElementById('resTimezone').innerText = data.data.timezone;
                    document.getElementById('resCoords').innerText = data.data.lat + ', ' + data.data.lon;
                    document.getElementById('resMapLink').href = 'https://www.google.com/maps?q=' + data.data.lat + ',' + data.data.lon;
                    
                    resultCard.style.display = 'flex';
                }
            })
            .catch(err => {
                searchBtn.innerHTML = '<i class="fas fa-search"></i> Look Up ASN';
                searchBtn.disabled = false;
                errorBox.innerText = 'Failed to connect to server.';
                errorBox.style.display = 'block';
            });
        }
    </script>
</body>
</html>