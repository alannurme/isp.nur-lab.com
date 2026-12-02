<?php
// admin/cron_settings.php
require_once '../includes/db.php';

$active_page = 'cron_settings';
$header_title = 'Cron Job Settings';
$header_subtitle = 'Automate expiry checks and manage system background tasks';

include 'layout/header.php';

// Fetch settings
$settings_stmt = $db->query("SELECT * FROM vpn_settings");
$config = [];
if ($settings_stmt) {
    while($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
        $config[$row['key']] = $row['value'];
    }
}

$last_run = $config['cron_last_run'] ?? null;
$last_processed = $config['cron_last_processed'] ?? 0;
$last_status = $config['cron_last_status'] ?? 'none';

// Determine health status
$is_healthy = false;
$health_text = 'Not Run Yet';
$health_class = 'badge-danger';
$health_style = 'background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2);';

if ($last_run) {
    $last_run_time = strtotime($last_run);
    $time_diff = time() - $last_run_time;
    if ($time_diff <= 86400) { // run in last 24 hours
        $is_healthy = true;
        $health_text = 'Active & Healthy';
        $health_class = 'badge-success';
        $health_style = 'background: rgba(16, 185, 129, 0.1); color: var(--accent); border: 1px solid rgba(16, 185, 129, 0.2);';
    } else {
        $health_text = 'Inactive (Warning)';
        $health_class = 'badge-warning';
        $health_style = 'background: rgba(245, 158, 11, 0.1); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.2);';
    }
}
?>

<style>
    /* Status Ring Indicator */
    .status-ring {
        position: relative;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        display: inline-block;
    }
    .status-ring.healthy {
        background: #10b981;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        animation: pulse-green 2s infinite;
    }
    .status-ring.warning {
        background: #f59e0b;
        box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7);
        animation: pulse-orange 2s infinite;
    }
    .status-ring.danger {
        background: #ef4444;
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
        animation: pulse-red 2s infinite;
    }

    @keyframes pulse-green {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    @keyframes pulse-orange {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(245, 158, 11, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
    }
    @keyframes pulse-red {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }

    /* Terminal Console */
    .console-box {
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.05);
        border-radius: 0.75rem;
        padding: 1.5rem;
        font-family: 'Courier New', Courier, monospace;
        color: #38bdf8;
        max-height: 280px;
        min-height: 180px;
        overflow-y: auto;
        margin-top: 1.25rem;
        box-shadow: inset 0 2px 10px rgba(0,0,0,0.8);
    }
    .console-line {
        margin-bottom: 0.6rem;
        line-height: 1.5;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .console-success {
        color: #4ade80;
    }
    .console-error {
        color: #f87171;
    }
    .console-loading {
        color: #fbbf24;
    }

    /* Layout Grid */
    .cron-grid {
        display: grid;
        grid-template-columns: 1.1fr 1.3fr;
        gap: 2rem;
        align-items: start;
    }

    .stat-cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    @media (max-width: 992px) {
        .cron-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="stat-cards-grid">
    <!-- Card 1: Health Status -->
    <div class="card" style="display: flex; align-items: center; justify-content: space-between; flex-direction: row; padding: 1.5rem;">
        <div>
            <span style="color: var(--text-muted); font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Cron Status</span>
            <div style="font-size: 1.35rem; font-weight: 700; color: white; display: flex; align-items: center; gap: 8px; margin-top: 5px;">
                <span class="status-ring <?= !$last_run ? 'danger' : ($is_healthy ? 'healthy' : 'warning') ?>" id="status-ring-el"></span>
                <span id="health-text-el"><?= $health_text ?></span>
            </div>
        </div>
        <div style="background: rgba(99, 102, 241, 0.1); width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-heartbeat" style="color: var(--primary); font-size: 1.25rem;"></i>
        </div>
    </div>

    <!-- Card 2: Last Run -->
    <div class="card" style="display: flex; align-items: center; justify-content: space-between; flex-direction: row; padding: 1.5rem;">
        <div>
            <span style="color: var(--text-muted); font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Last Triggered</span>
            <div style="font-size: 1.2rem; font-weight: 700; color: white; margin-top: 5px;" id="last-run-el">
                <?= $last_run ? date('Y-m-d H:i:s', strtotime($last_run)) : 'Never' ?>
            </div>
        </div>
        <div style="background: rgba(99, 102, 241, 0.1); width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-history" style="color: var(--primary); font-size: 1.25rem;"></i>
        </div>
    </div>

    <!-- Card 3: Processed -->
    <div class="card" style="display: flex; align-items: center; justify-content: space-between; flex-direction: row; padding: 1.5rem;">
        <div>
            <span style="color: var(--text-muted); font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Last Accounts Disabled</span>
            <div style="font-size: 1.35rem; font-weight: 700; color: white; margin-top: 5px;" id="last-processed-el">
                <?= htmlspecialchars($last_processed) ?> accounts
            </div>
        </div>
        <div style="background: rgba(99, 102, 241, 0.1); width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-user-slash" style="color: var(--primary); font-size: 1.25rem;"></i>
        </div>
    </div>
</div>

<div class="cron-grid">
    <!-- Left Column: Commands and Instructions -->
    <div style="display: flex; flex-direction: column; gap: 2rem;">
        
        <!-- Command Card -->
        <div class="card">
            <h3 class="card-title"><i class="fas fa-terminal" style="color: var(--primary); margin-right: 0.5rem;"></i> Automated Integration</h3>
            <p style="color: var(--text-muted); font-size: 0.875rem; line-height: 1.6; margin-bottom: 1.5rem;">
                To automate expiration checks, schedule a task runner on your hosting server. We recommend setting it to trigger once every minute or hourly.
            </p>

            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label class="form-label" style="font-weight: 600; font-size: 0.85rem;">Linux Server Crontab CLI Command (Recommended)</label>
                <?php 
                    $php_path = "/usr/bin/php"; // Standard path
                    $script_full_path = realpath(__DIR__ . '/../api/cron_check_expiry.php');
                    // Fallback if realpath fails
                    if (!$script_full_path) {
                        $script_full_path = $_SERVER['DOCUMENT_ROOT'] . str_replace('admin/cron_settings.php', 'api/cron_check_expiry.php', $_SERVER['SCRIPT_NAME']);
                    }
                    $cron_cmd = "* * * * * " . $php_path . " " . $script_full_path . " > /dev/null 2>&1";
                ?>
                <div style="display: flex; gap: 10px; margin-top: 5px;">
                    <input type="text" id="cron-cli-input" class="form-control" value="<?= htmlspecialchars($cron_cmd) ?>" readonly style="background: rgba(0,0,0,0.3); border-color: rgba(255,255,255,0.05); font-family: monospace; font-size: 0.8rem; overflow-x: auto;">
                    <button type="button" class="btn btn-outline" onclick="copyToClipboard('cron-cli-input', 'CLI Command Copied!')" style="white-space: nowrap;"><i class="fas fa-copy"></i> Copy</button>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" style="font-weight: 600; font-size: 0.85rem;">Alternative HTTP Web URL (Web Cron / UptimeKuma)</label>
                <?php 
                    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                    $host = $_SERVER['HTTP_HOST'];
                    $script_path = str_replace('admin/cron_settings.php', 'api/cron_check_expiry.php', $_SERVER['SCRIPT_NAME']);
                    $cron_url = $protocol . "://" . $host . $script_path;
                ?>
                <div style="display: flex; gap: 10px; margin-top: 5px;">
                    <input type="text" id="cron-http-input" class="form-control" value="<?= htmlspecialchars($cron_url) ?>" readonly style="background: rgba(0,0,0,0.3); border-color: rgba(255,255,255,0.05); font-size: 0.85rem;">
                    <button type="button" class="btn btn-outline" onclick="copyToClipboard('cron-http-input', 'HTTP URL Copied!')" style="white-space: nowrap;"><i class="fas fa-copy"></i> Copy</button>
                </div>
                <small style="display: block; margin-top: 12px; color: #94a3b8; line-height: 1.4;">
                    <i class="fas fa-info-circle"></i> Best practices: Schedule CLI command in server <code>crontab -e</code>. Using HTTP Web URL requires web server public reachability.
                </small>
            </div>
        </div>
        
        <!-- Info Card -->
        <div class="card" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.05), rgba(16, 185, 129, 0.02)); border: 1px solid rgba(99, 102, 241, 0.1);">
            <h4 style="margin-top: 0; margin-bottom: 0.5rem; color: white;"><i class="fas fa-info-circle" style="color: var(--primary); margin-right: 0.5rem;"></i> How does it work?</h4>
            <p style="color: var(--text-muted); font-size: 0.85rem; line-height: 1.5; margin: 0;">
                The Cron check script reads all active VPN accounts in the SQLite database and compares their expiry dates to the current system time. When a VPN account is past its expiry:
            </p>
            <ul style="margin: 0.75rem 0 0 0; padding-left: 1.25rem; color: var(--text-muted); font-size: 0.85rem; line-height: 1.5;">
                <li style="margin-bottom: 0.25rem;">Establishes an API connection to the respective MikroTik Router.</li>
                <li style="margin-bottom: 0.25rem;">Disables the matching PPP secret inside the MikroTik secret database.</li>
                <li>Terminates the active PPP connection if the customer is currently online.</li>
            </ul>
        </div>
    </div>

    <!-- Right Column: Interactive Manual Console -->
    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; min-height: 400px;">
        <div>
            <h3 class="card-title" style="margin-bottom: 0.5rem;"><i class="fas fa-clock" style="color: var(--primary); margin-right: 0.5rem;"></i> Manual Expiry Control</h3>
            <p style="color: var(--text-muted); font-size: 0.875rem; line-height: 1.5;">
                Manually invoke the VPN expiration logic. Use this if you want to immediately disconnect expired accounts or test connection integrity to the configured MikroTik routers.
            </p>

            <div class="console-box" id="console-box-el">
                <div class="console-line"><span style="color: #64748b;">[CONSOLE]</span> Ready. Press the trigger button below to run checks.</div>
            </div>
        </div>

        <div style="margin-top: 1.5rem;">
            <button type="button" class="btn btn-primary" id="btn-trigger-cron" style="width: 100%; justify-content: center; height: 50px; font-weight: 600; font-size: 0.95rem;">
                <i class="fas fa-play" style="margin-right: 0.5rem;"></i> Trigger Cron Check Now
            </button>
        </div>
    </div>
</div>

<script>
function copyToClipboard(elementId, alertMsg) {
    const inputEl = document.getElementById(elementId);
    if (inputEl) {
        navigator.clipboard.writeText(inputEl.value)
            .then(() => {
                alert(alertMsg);
            })
            .catch(err => {
                console.error('Failed to copy: ', err);
            });
    }
}
document.addEventListener('DOMContentLoaded', function() {
    const btnTrigger = document.getElementById('btn-trigger-cron');
    const consoleBox = document.getElementById('console-box-el');
    
    // Stats elements
    const statusRing = document.getElementById('status-ring-el');
    const healthText = document.getElementById('health-text-el');
    const lastRun = document.getElementById('last-run-el');
    const lastProcessed = document.getElementById('last-processed-el');

    function logToConsole(message, type = 'normal') {
        const line = document.createElement('div');
        line.className = 'console-line';
        
        const timestamp = new Date().toLocaleTimeString();
        let indicator = `[${timestamp}]`;
        
        if (type === 'success') {
            line.className += ' console-success';
            line.innerHTML = `<span style="color: #64748b;">${indicator}</span> <i class="fas fa-check-circle"></i> ${message}`;
        } else if (type === 'error') {
            line.className += ' console-error';
            line.innerHTML = `<span style="color: #64748b;">${indicator}</span> <i class="fas fa-times-circle"></i> ${message}`;
        } else if (type === 'loading') {
            line.className += ' console-loading';
            line.innerHTML = `<span style="color: #64748b;">${indicator}</span> <i class="fas fa-sync fa-spin"></i> ${message}`;
        } else {
            line.innerHTML = `<span style="color: #64748b;">${indicator}</span> <span>${message}</span>`;
        }
        
        consoleBox.appendChild(line);
        consoleBox.scrollTop = consoleBox.scrollHeight;
    }

    btnTrigger.addEventListener('click', function() {
        btnTrigger.disabled = true;
        btnTrigger.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Execution In Progress...';
        
        // Reset console box with standard start logs
        consoleBox.innerHTML = '';
        logToConsole('Requesting manual task execution from administrative pool...', 'normal');
        logToConsole('Loading database configuration...', 'loading');

        setTimeout(() => {
            fetch('api/run_cron.php')
                .then(res => res.json())
                .then(data => {
                    btnTrigger.disabled = false;
                    btnTrigger.innerHTML = '<i class="fas fa-redo"></i> Run Cron Job Again';

                    if (data.success) {
                        // Print each capture log to console
                        if (data.logs && data.logs.length > 0) {
                            data.logs.forEach(logLine => {
                                // Add styling cues based on line content
                                if (logLine.includes('Disabled secret') || logLine.includes('Kicked active session') || logLine.includes('Done.')) {
                                    logToConsole(logLine, 'success');
                                } else if (logLine.includes('Failed to connect')) {
                                    logToConsole(logLine, 'error');
                                } else {
                                    logToConsole(logLine, 'normal');
                                }
                            });
                        }
                        
                        logToConsole('Execution sequence completed safely.', 'success');

                        // Update dashboard stats cards dynamically!
                        if (data.stats) {
                            // Update last run time
                            lastRun.innerText = data.stats.last_run;
                            
                            // Update processed count
                            lastProcessed.innerText = data.stats.last_processed + ' accounts';
                            
                            // Update health status
                            statusRing.className = 'status-ring healthy';
                            healthText.innerText = 'Active & Healthy';
                        }
                    } else {
                        logToConsole(data.message || 'An unknown execution error occurred.', 'error');
                        
                        statusRing.className = 'status-ring danger';
                        healthText.innerText = 'Execution Failed';
                    }
                })
                .catch(err => {
                    btnTrigger.disabled = false;
                    btnTrigger.innerHTML = '<i class="fas fa-play"></i> Trigger Cron Check Now';
                    logToConsole('Failed to reach backend executor endpoint: ' + err.message, 'error');
                });
        }, 1200); // Visual buffer for premium micro-interactions
    });
});
</script>

<?php include 'layout/footer.php'; ?>
