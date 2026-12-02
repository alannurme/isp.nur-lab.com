<?php
// customer/device_details.php — 1:1 Migrated to CodeIgniter 4
$mpage = "My Device Details";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/customer/header.php')) {
    require_once(APPPATH . 'Views/customer/header.php');
}

// Detect Browser & OS details
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

if (!function_exists('getOS')) {
    function getOS() { 
        global $user_agent;
        $os_platform  = "Unknown OS";
        $os_array     = array(
            '/windows nt 10/i'      =>  'Windows 10 / 11',
            '/windows nt 6.3/i'     =>  'Windows 8.1',
            '/windows nt 6.2/i'     =>  'Windows 8',
            '/windows nt 6.1/i'     =>  'Windows 7',
            '/windows nt 6.0/i'     =>  'Windows Vista',
            '/windows nt 5.2/i'     =>  'Windows Server 2003/XP x64',
            '/windows nt 5.1/i'     =>  'Windows XP',
            '/windows xp/i'         =>  'Windows XP',
            '/macintosh|mac os x/i' =>  'Mac OS X',
            '/mac_powerpc/i'        =>  'Mac OS 9',
            '/linux/i'              =>  'Linux',
            '/ubuntu/i'             =>  'Ubuntu',
            '/iphone/i'             =>  'iPhone',
            '/ipod/i'               =>  'iPod',
            '/ipad/i'               =>  'iPad',
            '/android/i'            =>  'Android',
            '/blackberry/i'         =>  'BlackBerry',
            '/webos/i'              =>  'Mobile'
        );

        foreach ($os_array as $regex => $value) {
            if (preg_match($regex, $user_agent)) {
                $os_platform = $value;
            }
        }
        return $os_platform;
    }
}

if (!function_exists('getBrowser')) {
    function getBrowser() {
        global $user_agent;
        $browser        = "Unknown Browser";
        $browser_array  = array(
            '/msie/i'      => 'Internet Explorer',
            '/firefox/i'   => 'Firefox',
            '/safari/i'    => 'Safari',
            '/chrome/i'    => 'Chrome',
            '/edge/i'      => 'Edge',
            '/opera/i'     => 'Opera',
            '/netscape/i'  => 'Netscape',
            '/maxthon/i'   => 'Maxthon',
            '/konqueror/i' => 'Konqueror',
            '/mobile/i'    => 'Handheld Browser'
        );

        foreach ($browser_array as $regex => $value) {
            if (preg_match($regex, $user_agent)) {
                $browser = $value;
            }
        }
        return $browser;
    }
}

$user_os      = getOS();
$user_browser = getBrowser();
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="page-title">Device & IP Information 💻</h1>
        <p class="page-subtitle">View details about your current connection, public/local IP, and client device specifications.</p>
    </div>

    <div class="client-details-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
        <!-- Network & IP Card -->
        <div class="details-list-card">
            <h3 class="details-list-title"><i class="fas fa-globe"></i> Network Information</h3>
            
            <div class="details-row-item">
                <span class="details-row-label">Public IP Address</span>
                <span class="details-row-val" style="font-family: monospace; font-weight: 700; color: #3b82f6;"><?= $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1' ?></span>
            </div>
            
            <div class="details-row-item">
                <span class="details-row-label">Assigned Local IP</span>
                <span class="details-row-val" style="font-family: monospace;"><?= htmlspecialchars($active_db['ip'] ?? $active_db['address'] ?? 'Offline/Disconnected') ?></span>
            </div>

            <div class="details-row-item">
                <span class="details-row-label">MAC Address</span>
                <span class="details-row-val" style="font-family: monospace;"><?= htmlspecialchars($active_db['mac_address'] ?? $active_db['caller_id'] ?? $customer_data['mac_address'] ?? 'N/A') ?></span>
            </div>

            <div class="details-row-item">
                <span class="details-row-label">Connection Protocol</span>
                <span class="details-row-val"><?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'HTTPS (Secure)' : 'HTTP (Unsecure)' ?></span>
            </div>

            <div class="details-row-item">
                <span class="details-row-label">Connection Status</span>
                <span class="details-row-val"><span style="padding: 2px 8px; font-size:10px; font-weight:700; border-radius:4px; text-transform:uppercase; background: <?= $mikrotik_connected ? '#dcfce7; color: #15803d;' : '#fee2e2; color: #ef4444;' ?>;"><?= htmlspecialchars($status_text) ?></span></span>
            </div>

            <div class="details-row-item">
                <span class="details-row-label">Active Plan</span>
                <span class="details-row-val" style="font-weight: 700; color: #a855f7;"><?= htmlspecialchars($userdata['profile']) ?></span>
            </div>

            <div class="details-row-item">
                <span class="details-row-label">Session Uptime</span>
                <span class="details-row-val"><?= htmlspecialchars($active_db['uptime'] ?? 'N/A (Offline)') ?></span>
            </div>

            <div class="details-row-item">
                <span class="details-row-label">Data Transmitted (Upload)</span>
                <span class="details-row-val" style="color: #6366f1; font-weight: 600;"><i class="fas fa-arrow-up"></i> <?= formatBytes($active_db['bytes_in'] ?? 0) ?></span>
            </div>

            <div class="details-row-item">
                <span class="details-row-label">Data Received (Download)</span>
                <span class="details-row-val" style="color: #10b981; font-weight: 600;"><i class="fas fa-arrow-down"></i> <?= formatBytes($active_db['bytes_out'] ?? 0) ?></span>
            </div>
            
            <div class="details-row-item">
                <span class="details-row-label">Server Port</span>
                <span class="details-row-val" style="font-family: monospace;"><?= $_SERVER['REMOTE_PORT'] ?? '80' ?></span>
            </div>
        </div>

        <!-- Device & Software Card -->
        <div class="details-list-card">
            <h3 class="details-list-title"><i class="fas fa-laptop-code"></i> Device & Browser</h3>
            
            <div class="details-row-item">
                <span class="details-row-label">Operating System</span>
                <span class="details-row-val" style="font-weight: 600; color: #1e293b;"><?= htmlspecialchars($user_os) ?></span>
            </div>

            <div class="details-row-item">
                <span class="details-row-label">Web Browser</span>
                <span class="details-row-val" style="font-weight: 600; color: #1e293b;"><?= htmlspecialchars($user_browser) ?></span>
            </div>

            <div class="details-row-item">
                <span class="details-row-label">Screen Resolution</span>
                <span class="details-row-val" id="screen-resolution" style="font-weight: 600; color: #1e293b;">Detecting...</span>
            </div>

            <div class="details-row-item">
                <span class="details-row-label">Browser Language</span>
                <span class="details-row-val" id="browser-language" style="font-weight: 600; color: #1e293b;">Detecting...</span>
            </div>

            <div class="details-row-item">
                <span class="details-row-label">Device Type</span>
                <span class="details-row-val" id="device-type-detect" style="font-weight: 600; color: #1e293b;">Detecting...</span>
            </div>

            <div class="details-row-item" style="flex-direction: column; align-items: flex-start; gap: 8px;">
                <span class="details-row-label">Full User Agent String</span>
                <div style="width: 100%; font-size: 11px; color: #64748b; font-family: monospace; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; word-break: break-all; line-height: 1.4;">
                    <?= htmlspecialchars($user_agent) ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const width = window.screen.width * window.devicePixelRatio;
    const height = window.screen.height * window.devicePixelRatio;
    document.getElementById('screen-resolution').innerText = `${window.screen.width}x${window.screen.height} (Physical: ${Math.round(width)}x${Math.round(height)})`;
    
    document.getElementById('browser-language').innerText = navigator.language || navigator.userLanguage;
    
    let deviceType = "Desktop";
    if (/Mobi|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
        deviceType = "Mobile / Tablet";
    }
    document.getElementById('device-type-detect').innerText = deviceType;
});
</script>

<?php 
if (file_exists(__DIR__ . '/footer.php')) {
    require_once('footer.php');
} elseif (file_exists(APPPATH . 'Views/customer/footer.php')) {
    require_once(APPPATH . 'Views/customer/footer.php');
}
?>
