<?php
// customer/network_tools.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Network Tools";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/customer/header.php')) {
    require_once(APPPATH . 'Views/customer/header.php');
}
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="page-title">Network Diagnostics & Tools 🛠️</h1>
        <p class="page-subtitle">Troubleshoot your internet connection, test latency, and reset your active session instantly.</p>
    </div>

    <div class="client-details-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; margin-bottom: 24px;">
        <!-- Diagnostics Control Card -->
        <div class="details-list-card" style="display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h3 class="details-list-title"><i class="fas fa-network-wired"></i> Connection Tools</h3>
                <p style="font-size: 13px; color: #64748b; line-height: 1.5; margin-bottom: 20px;">
                    If you are facing slow speed, packet loss, or browsing issues, use these utilities to diagnose or refresh your network connection.
                </p>

                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <!-- Ping Test Button -->
                    <button onclick="runDiagnostic('ping')" style="padding: 12px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; color: #1e4ed8; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s;">
                        <i class="fas fa-satellite-dish" style="font-size: 16px;"></i>
                        <div style="text-align: left;">
                            <div style="font-size: 13px;">Run Ping Test</div>
                            <div style="font-size: 11px; font-weight: normal; color: #60a5fa; margin-top: 2px;">Check latency/ping to your router</div>
                        </div>
                    </button>

                    <!-- Reboot Session Button -->
                    <button onclick="runDiagnostic('reboot')" style="padding: 12px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; color: #b91c1c; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s;">
                        <i class="fas fa-sync" style="font-size: 16px;"></i>
                        <div style="text-align: left;">
                            <div style="font-size: 13px;">Reset Connection</div>
                            <div style="font-size: 11px; font-weight: normal; color: #f87171; margin-top: 2px;">Restart your active PPPoE/Hotspot session</div>
                        </div>
                    </button>
                </div>
            </div>
            
            <div style="background: var(--bg-elevated); border: 1px solid var(--border-color); padding: 12px; border-radius: 8px; margin-top: 20px;">
                <p style="font-size: 11px; color: var(--text-muted); margin: 0; line-height: 1.4;">
                    <i class="fa fa-info-circle"></i> <strong>Note:</strong> Resetting connection will briefly disconnect you for 10-30 seconds while your router requests a new lease.
                </p>
            </div>
        </div>

        <!-- Terminal Output Card -->
        <div class="details-list-card" style="display: flex; flex-direction: column; min-height: 300px;">
            <h3 class="details-list-title"><i class="fas fa-terminal"></i> Diagnostic Logs</h3>
            <div id="diagLogTerminal" style="flex-grow: 1; background: #0f172a; border-radius: 12px; padding: 16px; font-family: 'Courier New', Courier, monospace; font-size: 13px; color: #e2e8f0; overflow-y: auto; line-height: 1.6; border: 1px solid #1e293b; max-height: 350px;">
                <div style="color: #64748b;">Terminal idle. Select a tool to start diagnosis...</div>
            </div>
        </div>
    </div>

    <!-- Common Router Gateway List -->
    <div class="table-card" style="margin-top: 24px;">
        <h3 class="details-list-title"><i class="fas fa-server"></i> Common Router Gateway Access & Login Guide</h3>
        <p style="font-size: 13px; color: #64748b; line-height: 1.5; margin-bottom: 15px;">
            To change your Wi-Fi name, password, or check local status, you can log in to your router gateway panel. Use a browser to access one of the IP addresses below:
        </p>
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Router Brand</th>
                    <th>Default Gateway IP</th>
                    <th>Default Username</th>
                    <th>Default Password</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>TP-Link</strong></td>
                    <td><a href="http://192.168.0.1" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">192.168.0.1</a> / <a href="http://tplinkwifi.net" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">tplinkwifi.net</a></td>
                    <td>admin</td>
                    <td>admin / (created on 1st setup)</td>
                </tr>
                <tr>
                    <td><strong>Tenda</strong></td>
                    <td><a href="http://192.168.0.1" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">192.168.0.1</a> / <a href="http://tendawifi.com" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">tendawifi.com</a></td>
                    <td>admin</td>
                    <td>admin</td>
                </tr>
                <tr>
                    <td><strong>Netis</strong></td>
                    <td><a href="http://192.168.1.1" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">192.168.1.1</a> / <a href="http://netis.cc" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">netis.cc</a></td>
                    <td>guest</td>
                    <td>guest@123</td>
                </tr>
                <tr>
                    <td><strong>Mi Router (Xiaomi)</strong></td>
                    <td><a href="http://192.168.31.1" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">192.168.31.1</a> / <a href="http://miwifi.com" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">miwifi.com</a></td>
                    <td>admin</td>
                    <td>(password set by user)</td>
                </tr>
                <tr>
                    <td><strong>D-Link</strong></td>
                    <td><a href="http://192.168.0.1" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">192.168.0.1</a> / <a href="http://192.168.1.1" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">192.168.1.1</a></td>
                    <td>admin</td>
                    <td>(leave blank) / admin</td>
                </tr>
                <tr>
                    <td><strong>Mercusys</strong></td>
                    <td><a href="http://192.168.1.1" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">192.168.1.1</a> / <a href="http://mwogin.net" target="_blank" style="color: #3b82f6; font-weight: 700; text-decoration: none;">mwogin.net</a></td>
                    <td>admin</td>
                    <td>(created on 1st setup)</td>
                </tr>
            </tbody>
        </table>
    </div>
</main>

<script>
function runDiagnostic(actionType) {
    const terminal = document.getElementById('diagLogTerminal');
    const time = new Date().toLocaleTimeString();
    
    if (actionType === 'reboot') {
        if (!confirm("Are you sure you want to reset your active internet session? You will be temporarily disconnected.")) {
            return;
        }
    }

    terminal.innerHTML = `<div><span style="color:#6b7280;">[${time}]</span> Initializing ${actionType.toUpperCase()} request... please wait.</div>`;
    
    const formData = new FormData();
    formData.append('action', actionType);
    
    fetch('<?= function_exists("base_url") ? base_url("customer/run_diagnostics") : "run_diagnostics.php" ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const finishTime = new Date().toLocaleTimeString();
        if (data.success) {
            if (actionType === 'ping' && data.results) {
                let logsHTML = `<div><span style="color:#10b981;">[${finishTime}]</span> Success: ${data.message}</div>`;
                data.results.forEach(line => {
                    logsHTML += `<div style="color:#a5f3fc; padding-left: 10px;">${line}</div>`;
                });
                terminal.innerHTML = logsHTML;
            } else {
                terminal.innerHTML = `<div><span style="color:#10b981;">[${finishTime}]</span> Success: ${data.message}</div>`;
            }
        } else {
            terminal.innerHTML = `<div style="color:#ef4444;"><span style="color:#ef4444;">[${finishTime}]</span> Failed: ${data.message}</div>`;
        }
        terminal.scrollTop = terminal.scrollHeight;
    })
    .catch(error => {
        const finishTime = new Date().toLocaleTimeString();
        terminal.innerHTML = `<div style="color:#ef4444;"><span style="color:#ef4444;">[${finishTime}]</span> Connection error: ${error}</div>`;
    });
}
</script>

<?php 
if (file_exists(__DIR__ . '/footer.php')) {
    require_once('footer.php');
} elseif (file_exists(APPPATH . 'Views/customer/footer.php')) {
    require_once(APPPATH . 'Views/customer/footer.php');
}
?>
