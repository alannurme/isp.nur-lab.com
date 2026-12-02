<?php
// customer/speed_test.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Speed Test";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/customer/header.php')) {
    require_once(APPPATH . 'Views/customer/header.php');
}
?>

<style>
    .speedtest-container {
        width: 100%;
        max-width: 800px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 24px;
        padding: 24px;
        box-shadow: 0 10px 25px rgba(148, 163, 184, 0.08);
        text-align: center;
        margin: 0 auto;
    }
    .speedtest-frame {
        width: 100%;
        height: 500px;
        border: none;
        border-radius: 16px;
        background: #fafafa;
    }
</style>

<main class="main-content">
    <div class="page-header">
        <h1 class="page-title">Internet Speed Test ⚡</h1>
        <p class="page-subtitle">Test your download speed, upload speed, and ping latency in real-time.</p>
    </div>

    <div class="speedtest-container">
        <h3 style="margin: 0 0 20px 0; color: #0f172a; font-size: 16px; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 8px;">
            <i class="fas fa-gauge-high" style="color: #3b82f6;"></i> Bandwidth Speedometer
        </h3>
        
        <iframe class="speedtest-frame" src="https://openspeedtest.com/Get-widget.php"></iframe>
        
        <div style="margin-top: 20px; padding: 15px; background: #eff6ff; border-radius: 12px; border: 1px solid #bfdbfe; text-align: left;">
            <h4 style="margin: 0 0 6px 0; color: #1e4ed8; font-weight: 700; font-size: 14px;">How to get accurate speed test results:</h4>
            <ul style="margin: 0; padding-left: 20px; font-size: 12px; color: #1e4ed8; line-height: 1.6;">
                <li>For best results, connect your computer directly to the router using an Ethernet/LAN cable.</li>
                <li>If using Wi-Fi, stand close to your wireless router with no physical obstacles.</li>
                <li>Temporarily pause any active downloads, updates, or video streams on other connected devices.</li>
            </ul>
        </div>
    </div>
</main>

<?php 
if (file_exists(__DIR__ . '/footer.php')) {
    require_once('footer.php');
} elseif (file_exists(APPPATH . 'Views/customer/footer.php')) {
    require_once(APPPATH . 'Views/customer/footer.php');
}
?>
