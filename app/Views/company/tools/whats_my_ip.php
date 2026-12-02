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

if (!function_exists('getUserIP')) {
    function getUserIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        } else {
            return $_SERVER['REMOTE_ADDR'];
        }
    }
}

$user_ip = getUserIP();
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

// Detect IP version simple logic
$ip_version = (strpos($user_ip, ':') !== false) ? 'IPv6' : 'IPv4';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>What's My IP | Tools</title>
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
        .whats-my-ip-container {
            max-width: 900px;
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
        
        /* Main IP Card */
        .ip-card {
            background: rgba(30, 41, 59, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }
        .ip-card-label {
            font-size: 0.75rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }
        .ip-display {
            font-size: 3.2rem;
            font-weight: 800;
            color: #10b981;
            font-family: 'Fira Code', monospace;
            word-break: break-all;
            letter-spacing: -0.5px;
            margin-bottom: 15px;
        }
        @media (max-width: 640px) {
            .ip-display {
                font-size: 2.2rem;
            }
        }
        .copy-btn {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #cbd5e1;
            padding: 8px 20px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .copy-btn:hover {
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.15);
        }

        /* Results Grid */
        .results-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        @media (max-width: 640px) {
            .results-grid {
                grid-template-columns: 1fr;
            }
        }
        .result-item {
            background: rgba(15, 23, 42, 0.4);
            padding: 1.25rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .result-item-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .result-item-value {
            font-size: 1rem;
            font-weight: 600;
            color: #fff;
            font-family: 'Inter', sans-serif;
            word-break: break-all;
        }
        .value-green {
            color: #10b981;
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
        <div class="whats-my-ip-container">
            <h1 class="page-title">What's My IP Address</h1>
            <p class="page-subtitle">Instantly detect your public IP address, location details, internet service provider (ISP), and connection metadata.</p>
            
            <!-- Main Display -->
            <div class="ip-card">
                <div class="ip-card-label">YOUR PUBLIC IP ADDRESS</div>
                <div class="ip-display" id="userIp"><?= htmlspecialchars($user_ip) ?></div>
                <button class="copy-btn" onclick="copyIp()"><i class="fas fa-copy"></i> Copy</button>
            </div>

            <!-- Details Grid -->
            <div class="results-grid">
                <div class="result-item">
                    <span class="result-item-label">IP VERSION</span>
                    <span class="result-item-value value-green" id="ipVersion"><?= $ip_version ?></span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">ISP</span>
                    <span class="result-item-value" id="geoIsp">Detecting...</span>
                </div>
                
                <div class="result-item">
                    <span class="result-item-label">NETWORK (ASN)</span>
                    <span class="result-item-value" id="geoAsn">Detecting...</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">ORGANIZATION</span>
                    <span class="result-item-value" id="geoOrg">Detecting...</span>
                </div>

                <div class="result-item">
                    <span class="result-item-label">LOCATION</span>
                    <span class="result-item-value" id="geoLoc">Detecting...</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">TIMEZONE</span>
                    <span class="result-item-value" id="geoTz">Detecting...</span>
                </div>

                <div class="result-item">
                    <span class="result-item-label">COORDINATES</span>
                    <span class="result-item-value" id="geoCoords">Detecting...</span>
                </div>
                <div class="result-item">
                    <span class="result-item-label">BROWSER</span>
                    <span class="result-item-value" style="font-family: 'Fira Code', monospace; font-size: 0.85rem; color: #cbd5e1;"><?= htmlspecialchars($user_agent) ?></span>
                </div>
            </div>
        </div>
    </main>

    <script>
        function copyIp() {
            var ipText = document.getElementById('userIp').innerText;
            navigator.clipboard.writeText(ipText).then(() => {
                alert("IP Address copied to clipboard!");
            });
        }

        const userIpStr = "<?= htmlspecialchars($user_ip) ?>";
        
        function loadGeoDetails(ip) {
            // Update IP version dynamically
            const isV6 = ip.indexOf(':') !== -1;
            document.getElementById('ipVersion').innerText = isV6 ? 'IPv6' : 'IPv4';

            // Fetch from ipapi.co
            fetch(`https://ipapi.co/${ip}/json/`)
                .then(res => {
                    if (!res.ok) throw new Error("Fallback required");
                    return res.json();
                })
                .then(data => {
                    if (data.error) throw new Error("Fallback required");
                    document.getElementById('geoIsp').innerText = data.org || "Unknown ISP";
                    document.getElementById('geoAsn').innerText = data.asn || "Unknown ASN";
                    document.getElementById('geoOrg').innerText = data.org || "Unknown Organization";
                    document.getElementById('geoLoc').innerText = `${data.city || ''}, ${data.region || ''}, ${data.country_name || ''}`;
                    document.getElementById('geoTz').innerText = data.timezone || "Unknown";
                    document.getElementById('geoCoords').innerText = `${data.latitude || '0'}, ${data.longitude || '0'}`;
                })
                .catch(() => {
                    // Fallback to ip-api.com
                    fetch(`https://ipapi.co/${ip}/json/`) // or fallback URL
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === "success" || data.country) {
                                document.getElementById('geoIsp').innerText = data.org || "Unknown ISP";
                                document.getElementById('geoAsn').innerText = data.asn || "Unknown ASN";
                                document.getElementById('geoOrg').innerText = data.org || "Unknown Organization";
                                document.getElementById('geoLoc').innerText = `${data.city || ''}, ${data.region || ''}, ${data.country_name || ''}`;
                                document.getElementById('geoTz').innerText = data.timezone || "Unknown";
                                document.getElementById('geoCoords').innerText = `${data.latitude || '0'}, ${data.longitude || '0'}`;
                            } else {
                                fallbackToOffline();
                            }
                        })
                        .catch(() => {
                            fallbackToOffline();
                        });
                });
        }

        // If running locally, request client's real public IP via external JSON API
        if (userIpStr === "127.0.0.1" || userIpStr === "::1" || userIpStr.startsWith("192.168.") || userIpStr.startsWith("10.")) {
            fetch('https://api.ipify.org?format=json')
                .then(res => res.json())
                .then(data => {
                    document.getElementById('userIp').innerText = data.ip;
                    loadGeoDetails(data.ip);
                })
                .catch(() => {
                    // fallback local info
                    document.getElementById('geoIsp').innerText = "Localhost / Private Network";
                    document.getElementById('geoAsn').innerText = "N/A";
                    document.getElementById('geoOrg').innerText = "Localhost";
                    document.getElementById('geoLoc').innerText = "Localhost";
                    document.getElementById('geoTz').innerText = Intl.DateTimeFormat().resolvedOptions().timeZone;
                    document.getElementById('geoCoords').innerText = "0.0, 0.0";
                });
        } else {
            loadGeoDetails(userIpStr);
        }

        function fallbackToOffline() {
            document.getElementById('geoIsp').innerText = "N/A";
            document.getElementById('geoAsn').innerText = "N/A";
            document.getElementById('geoOrg').innerText = "N/A";
            document.getElementById('geoLoc').innerText = "Unavailable";
            document.getElementById('geoTz').innerText = Intl.DateTimeFormat().resolvedOptions().timeZone;
            document.getElementById('geoCoords').innerText = "N/A";
        }
    </script>
</body>
</html>