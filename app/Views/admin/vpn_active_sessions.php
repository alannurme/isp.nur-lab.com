<?php
// admin/vpn_active_sessions.php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}

if (!isset($_SESSION['admin_logged_in'])) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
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

$db = Database::getInstance()->getPdo();
$active_page = 'active_sessions';
$header_title = 'Active Sessions';
$header_subtitle = 'Monitor real-time VPN connections and manage live sessions';
$settings_rows = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($header_title) ? htmlspecialchars($header_title) : "VPN Management" ?> | <?= htmlspecialchars($settings['site_name'] ?? 'NUR LAB ISP') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (!empty($settings['favicon_path'])): ?>
        <link rel="icon" type="image/png" href="../<?= htmlspecialchars($settings['favicon_path']) ?>?v=<?= time() ?>">
    <?php endif; ?>
    <style>
    /* Metric Cards Grid */
    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-bottom: 32px;
    }
    .metric-card {
        background: var(--card-bg);
        border-radius: 20px;
        padding: 22px 24px;
        border: 1px solid var(--glass-border);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25), 0 1px 3px rgba(255, 255, 255, 0.05);
        display: flex;
        align-items: center;
        gap: 1.25rem;
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
    }
    .metric-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
        border-color: rgba(99, 102, 241, 0.3);
    }
    .metric-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        color: white;
    }
    .metric-icon.active-conn {
        background: rgba(99, 102, 241, 0.15);
        border: 1px solid rgba(99, 102, 241, 0.25);
        color: #818cf8;
    }
    .metric-icon.routers-stat {
        background: rgba(59, 130, 246, 0.15);
        border: 1px solid rgba(59, 130, 246, 0.25);
        color: #60a5fa;
    }
    .metric-icon.traffic-up {
        background: rgba(245, 158, 11, 0.15);
        border: 1px solid rgba(245, 158, 11, 0.25);
        color: #fbbf24;
    }
    .metric-icon.traffic-down {
        background: rgba(16, 185, 129, 0.15);
        border: 1px solid rgba(16, 185, 129, 0.25);
        color: #34d399;
    }
    .metric-info { flex: 1; }
    .metric-label {
        font-size: 11px;
        color: var(--text-muted);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 0.25rem;
    }
    .metric-value {
        font-size: 1.5rem;
        font-weight: 800;
        color: white;
    }
    /* Toggle Switch */
    .switch {
        position: relative;
        display: inline-block;
        width: 38px;
        height: 20px;
    }
    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .slider {
        position: absolute;
        cursor: pointer;
        top: 0; left: 0; right: 0; bottom: 0;
        background-color: rgba(255, 255, 255, 0.1);
        transition: .3s;
        border-radius: 20px;
        border: 1px solid rgba(255, 255, 255, 0.05);
    }
    .slider:before {
        position: absolute;
        content: "";
        height: 12px;
        width: 12px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .3s;
        border-radius: 50%;
    }
    input:checked + .slider {
        background-color: var(--primary);
    }
    input:checked + .slider:before {
        transform: translateX(18px);
    }
    /* Table Spinner */
    .spinning {
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    /* Row Animations */
    tr.session-row {
        animation: trFadeIn 0.3s ease-out forwards;
    }
    @keyframes trFadeIn {
        from { opacity: 0; transform: translateY(5px); }
        to { opacity: 1; transform: translateY(0); }
    }
    tr.row-fade-out {
        animation: trFadeOut 0.4s ease-out forwards;
    }
    @keyframes trFadeOut {
        from { opacity: 1; transform: scale(1); }
        to { opacity: 0; transform: scale(0.95); background: rgba(239, 68, 68, 0.1); }
    }
    /* Toast styling */
    .toast-container {
        position: fixed;
        top: 24px;
        right: 24px;
        z-index: 999999;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .toast {
        background: rgba(30, 41, 59, 0.95);
        border: 1px solid rgba(255, 255, 255, 0.08);
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 0.75rem;
        box-shadow: 0 15px 30px -5px rgba(0, 0, 0, 0.4);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        display: flex;
        align-items: center;
        gap: 12px;
        transform: translateX(130%);
        transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        max-width: 380px;
    }
    .toast.show { transform: translateX(0); }
    .toast.success { border-left: 4px solid #10b981; }
    .toast.error { border-left: 4px solid #ef4444; }

    /* Table Header & Controls Responsiveness */
    .session-controls {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }
    .search-box-container {
        position: relative;
        width: 250px;
    }
    .action-buttons-container {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    .auto-refresh-badge {
        display: flex;
        align-items: center;
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.05);
        padding: 0.4rem 0.75rem;
        border-radius: 0.5rem;
        gap: 8px;
    }
    .auto-refresh-label {
        font-size: 0.75rem;
        color: var(--text-muted);
        font-weight: 600;
        white-space: nowrap;
    }
    .refresh-button {
        padding: 0.5rem 0.8rem;
        border-radius: 0.5rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.85rem;
    }
    @media (max-width: 768px) {
        .session-controls {
            width: 100%;
            flex-direction: column;
            align-items: stretch;
            gap: 0.75rem;
        }
        .search-box-container { width: 100%; }
        .search-box-container input { width: 100%; }
        .action-buttons-container {
            width: 100%;
            display: flex;
            gap: 0.75rem;
        }
        .auto-refresh-badge, .refresh-button {
            flex: 1;
            justify-content: center;
        }
        .metrics-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 12px !important; }
        .metric-card { padding: 14px !important; gap: 10px !important; }
        .metric-value { font-size: 1.1rem !important; }
        .metric-icon { width: 38px !important; height: 38px !important; font-size: 15px !important; }
    }
    @media (max-width: 480px) {
        .metrics-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; }
        .metric-card { padding: 10px !important; }
        .metric-value { font-size: 1rem !important; }
    .table-scroll {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
        width: 100% !important;
    }
    .vpn-table-wrap {
        overflow: visible !important;
    }
    </style>
</head>
<body>
    <?php
    $admin_sidebar_file = APPPATH . 'Views/admin/includes/sidebar.php';
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = $project_root . 'backup/admin/includes/sidebar.php';
    }
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = __DIR__ . '/includes/sidebar.php';
    }
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    }
    ?>
    <main class="main-content">
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?= $header_title ?? 'VPN Management' ?></h2>
                <p style="color: var(--text-muted); font-size: 14px;"><?= $header_subtitle ?? '' ?></p>
            </div>
            
            <a href="settings.php?tab=profile" style="margin-left: auto; display: flex; gap: 16px; align-items: center; text-decoration: none; color: inherit; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                <div style="text-align: right;">
                    <p style="font-weight: 600; font-size: 14px;">
                        <?= $_SESSION['admin_username'] ?? 'Super Admin' ?>
                    </p>
                    <p style="color: var(--text-muted); font-size: 12px;">
                        <?= $_SESSION['admin_email'] ?? 'admin@nurlab.isp' ?>
                    </p>
                </div>
                <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(99, 102, 241, 0.1); display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">
                    <i class="fas fa-user-shield" style="color: var(--primary);"></i>
                </div>
            </a>
        </header>
        
        <div style="margin-top: 20px;">
            <!-- Dynamic Toast Alerts -->
            <div class="toast-container" id="toastContainer"></div>

            <!-- Live Metric Cards -->
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-icon active-conn">
                        <i class="fas fa-network-wired"></i>
                    </div>
                    <div class="metric-info">
                        <div class="metric-label">Active VPN Users</div>
                        <div class="metric-value" id="activeSessionsCount">0</div>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon routers-stat">
                        <i class="fas fa-server"></i>
                    </div>
                    <div class="metric-info">
                        <div class="metric-label">Online Routers</div>
                        <div class="metric-value" id="onlineRoutersCount">0 / 0</div>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon traffic-up">
                        <i class="fas fa-upload"></i>
                    </div>
                    <div class="metric-info">
                        <div class="metric-label">Total Up Traffic</div>
                        <div class="metric-value" id="totalUpTraffic">0 B</div>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon traffic-down">
                        <i class="fas fa-download"></i>
                    </div>
                    <div class="metric-info">
                        <div class="metric-label">Total Down Traffic</div>
                        <div class="metric-value" id="totalDownTraffic">0 B</div>
                    </div>
                </div>
            </div>

            <!-- Live Connections Table Wrapper -->
            <div class="vpn-table-wrap" style="margin-bottom: 0;">
                <div class="vpn-section-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 20px;">
                    <div>
                        <div class="vpn-section-title"><i class="fas fa-network-wired"></i> Live Connections</div>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 2px;">Real-time MikroTik tunnel activity</p>
                    </div>
                    
                    <!-- Moved Router Connectivity here as a clean status row -->
                    <div style="display: flex; align-items: center; gap: 12px; background: rgba(15, 23, 42, 0.4); border: 1px solid var(--glass-border); padding: 8px 16px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);" id="routersList">
                        <span style="font-size: 0.85rem; color: var(--text-muted);"><i class="fas fa-circle-notch spinning" style="margin-right: 6px;"></i> Loading Router Status...</span>
                    </div>
                    
                    <div class="session-controls">
                        <!-- Search box -->
                        <div class="search-box-container">
                            <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.85rem;"></i>
                            <input type="text" id="sessionSearch" placeholder="Search name, phone, IP..." class="vpn-input" style="padding: 0.5rem 0.75rem 0.5rem 2.2rem; font-size: 0.85rem; width: 100%;">
                        </div>
                        
                        <div class="action-buttons-container">
                            <!-- Auto-refresh controls -->
                            <div class="auto-refresh-badge">
                                <label class="switch">
                                    <input type="checkbox" id="autoRefreshToggle" checked>
                                    <span class="slider"></span>
                                </label>
                                <span class="auto-refresh-label">Auto (10s)</span>
                            </div>
                            
                            <!-- Manual refresh -->
                            <button class="vpn-btn vpn-btn-outline refresh-button" id="refreshBtn" onclick="loadSessions(true)">
                                <i class="fas fa-sync" id="refreshIcon"></i>
                                <span>Refresh</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="vpn-table" style="width: 100%; min-width: 850px;">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>VPN User</th>
                                <th>Router</th>
                                <th>Tunnel IP</th>
                                <th>Caller IP</th>
                                <th>Bandwidth (TX/RX)</th>
                                <th>Uptime</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="sessionsTableBody">
                            <tr>
                                <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 4rem;">
                                    <i class="fas fa-circle-notch spinning" style="font-size: 1.5rem; margin-bottom: 1rem; color: var(--primary);"></i>
                                    <div>Establishing connection to MikroTik routers...</div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        let refreshInterval = null;
        let isRefreshing = false;
        let allSessions = [];

        function escapeHtml(string) {
            return String(string).replace(/[&<>"']/g, function (s) {
                return {
                    "&": "&amp;",
                    "<": "&lt;",
                    ">": "&gt;",
                    '"': "&quot;",
                    "'": "&#039;"
                }[s];
            });
        }

        // 1. Toast Notification Trigger
        function showToast(message, type = 'success') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            
            const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
            const color = type === 'success' ? '#10b981' : '#ef4444';
            
            toast.innerHTML = `
                <i class="fas ${icon}" style="color: ${color}; font-size: 1.15rem;"></i>
                <div style="flex: 1; font-size: 0.875rem; font-weight: 500;">${message}</div>
            `;
            
            container.appendChild(toast);
            
            setTimeout(() => toast.classList.add('show'), 50);
            
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 400);
            }, 4000);
        }

        // 2. Fetch Sessions and Router Status
        async function loadSessions(manual = false) {
            if (isRefreshing) return;
            isRefreshing = true;

            const refreshIcon = document.getElementById('refreshIcon');
            if (refreshIcon) refreshIcon.classList.add('spinning');

            try {
                const response = await fetch('<?= function_exists('base_url') ? base_url('admin/vpn/get-active-sessions') : '../vpn/admin/api/get_active_sessions.php' ?>');
                const data = await response.json();

                if (data.success) {
                    allSessions = data.sessions || [];
                    const routersList = data.vpn_routers || data.routers || [];
                    updateMetrics(allSessions, routersList);
                    renderRouterList(routersList);
                    renderSessionsTable(allSessions);
                    
                    if (manual) {
                        showToast('Live session statistics updated', 'success');
                    }
                } else {
                    showToast(data.message || 'Failed to fetch sessions', 'error');
                    renderErrorRow(data.message || 'Failed to fetch sessions from vpn_routers.');
                }
            } catch (error) {
                console.error('Error fetching sessions:', error);
                showToast('Unable to connect to VPN active monitor API', 'error');
                renderErrorRow('Connection to server API failed or timed out.');
            } finally {
                isRefreshing = false;
                if (refreshIcon) refreshIcon.classList.remove('spinning');
            }
        }

        // Helper to render error states nicely and clear spinners
        function renderErrorRow(msg) {
            const tbody = document.getElementById('sessionsTableBody');
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" style="text-align: center; color: var(--danger); padding: 4rem;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 1rem; color: #ef4444; display: block;"></i>
                        <div style="font-size: 1rem; font-weight: 600; color: white;">Error Loading Connections</div>
                        <div style="font-size: 0.85rem; margin-top: 4px; color: var(--text-muted);">${escapeHtml(msg)}</div>
                    </td>
                </tr>
            `;
            
            const listDiv = document.getElementById('routersList');
            listDiv.innerHTML = `
                <span style="color: #ef4444; font-size: 0.85rem;"><i class="fas fa-exclamation-circle"></i> Connection failed</span>
            `;
        }

        // 3. Format byte values dynamically in JS
        function formatBytesJS(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const dm = 2;
            const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
        }

        // 4. Update Metrics Panel
        function updateMetrics(sessions, routers) {
            document.getElementById('activeSessionsCount').textContent = sessions.length;

            const totalRouters = routers.length;
            const onlineRouters = routers.filter(r => r.online).length;
            document.getElementById('onlineRoutersCount').textContent = `${onlineRouters} / ${totalRouters}`;

            let totalUp = 0;
            let totalDown = 0;
            sessions.forEach(s => {
                totalUp += s.bytes_in || 0;
                totalDown += s.bytes_out || 0;
            });

            document.getElementById('totalUpTraffic').textContent = formatBytesJS(totalUp);
            document.getElementById('totalDownTraffic').textContent = formatBytesJS(totalDown);
        }

        // 5. Render Router List (Inline Badges)
        function renderRouterList(routers) {
            const listDiv = document.getElementById('routersList');
            if (routers.length === 0) {
                listDiv.innerHTML = `<span style="color: var(--text-muted); font-size: 0.85rem;"><i class="fas fa-plug"></i> No routers configured.</span>`;
                return;
            }

            let html = '<span style="font-size: 0.8rem; color: var(--text-muted); font-weight: 600; margin-right: 4px;"><i class="fas fa-plug"></i> Routers:</span>';
            routers.forEach(r => {
                const statusTitle = r.online ? 'Online' : `Offline: ${r.error || 'Connection failed'}`;
                const glowColor = r.online ? '#10b981' : '#ef4444';
                
                html += `
                    <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); padding: 4px 10px; border-radius: 8px;" title="${statusTitle}">
                        <span style="font-size: 0.75rem; font-weight: 600; color: white;">${escapeHtml(r.name)}</span>
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: ${glowColor}; box-shadow: 0 0 6px ${glowColor};"></span>
                    </div>
                `;
            });
            listDiv.innerHTML = html;
        }

        // 6. Render Connections Table
        function renderSessionsTable(sessions) {
            const tbody = document.getElementById('sessionsTableBody');
            
            if (sessions.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 4rem;">
                            <i class="fas fa-network-wired" style="font-size: 2.5rem; opacity: 0.2; margin-bottom: 1rem; display: block;"></i>
                            <div style="font-size: 1rem; font-weight: 600; color: white;">No Active Tunnels</div>
                            <div style="font-size: 0.85rem; margin-top: 4px;">There are no active VPN secrets connected on your routers right now.</div>
                        </td>
                    </tr>
                `;
                return;
            }

            let html = '';
            sessions.forEach(s => {
                let protoColor = '#6366f1';
                let srv = s.service.toLowerCase();
                if (srv.includes('ovpn')) protoColor = '#10b981';
                else if (srv.includes('pptp')) protoColor = '#3b82f6';
                else if (srv.includes('l2tp')) protoColor = '#8b5cf6';

                const escapedUser = escapeHtml(s.vpn_user);
                const routerId = s.router_id;

                html += `
                    <tr class="session-row" id="row-${routerId}-${escapedUser}">
                        <td data-label="Customer">
                            <div style="font-weight: 700; color: white; font-size: 0.9rem;">${escapeHtml(s.customer_name)}</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);"><i class="fas fa-phone-alt" style="font-size: 0.65rem;"></i> ${escapeHtml(s.customer_phone)}</div>
                        </td>
                        <td data-label="VPN User">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span style="font-family: monospace; font-weight: 600; background: rgba(255,255,255,0.06); padding: 4px 8px; border-radius: 6px; color: #f8fafc;">${escapedUser}</span>
                                <span style="font-size: 0.65rem; background: rgba(255,255,255,0.03); color: ${protoColor}; padding: 3px 8px; border-radius: 6px; border: 1px solid ${protoColor}44; font-weight: 800; text-transform: uppercase;">${escapeHtml(s.service)}</span>
                            </div>
                        </td>
                        <td data-label="Router">
                            <span style="font-weight: 500; font-size: 0.85rem; color: var(--text-muted); display: inline-flex; align-items: center; gap: 6px;">
                                <i class="fas fa-server" style="font-size: 0.75rem;"></i> ${escapeHtml(s.router_name)}
                            </span>
                        </td>
                        <td data-label="Tunnel IP"><code style="color: #60a5fa; font-weight: 600; font-size: 0.85rem;">${escapeHtml(s.vpn_ip)}</code></td>
                        <td data-label="Caller IP">
                            <span style="font-size: 0.8rem; font-family: monospace; color: var(--text-muted); display: inline-flex; align-items: center; gap: 6px;">
                                <i class="fas fa-globe" style="font-size: 0.75rem;"></i> ${escapeHtml(s.caller_id)}
                            </span>
                        </td>
                        <td data-label="Bandwidth">
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 0.8rem;">
                                <span style="color: #a5b4fc; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;" title="Upload Bytes (TX)">
                                    <i class="fas fa-arrow-up" style="font-size: 0.7rem; color: #6366f1;"></i> ${escapeHtml(s.upload_formatted)}
                                </span>
                                <span style="color: #a7f3d0; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;" title="Download Bytes (RX)">
                                    <i class="fas fa-arrow-down" style="font-size: 0.7rem; color: #10b981;"></i> ${escapeHtml(s.download_formatted)}
                                </span>
                            </div>
                        </td>
                        <td data-label="Uptime">
                            <span style="font-size: 0.8rem; font-weight: 600; color: #fbbf24; display: inline-flex; align-items: center; gap: 6px;">
                                <i class="far fa-clock" style="font-size: 0.75rem;"></i> ${escapeHtml(s.uptime)}
                            </span>
                        </td>
                        <td style="text-align: right;">
                            <button class="vpn-btn vpn-btn-red" 
                                    style="padding: 6px 12px; font-size: 11px; height: auto;"
                                    onclick="kickSession(${routerId}, '${escapedUser}')">
                                <i class="fas fa-unlink"></i> Disconnect
                            </button>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        }

        // 7. Kick/Disconnect User Connection
        async function kickSession(routerId, username) {
            if (!confirm(`Are you absolutely sure you want to disconnect active session for VPN account: "${username}"?`)) {
                return;
            }

            try {
                const rowId = `row-${routerId}-${username}`;
                const rowElement = document.getElementById(rowId);
                
                const formData = new FormData();
                formData.append('router_id', routerId);
                formData.append('vpn_user', username);

                const response = await fetch('<?= function_exists('base_url') ? base_url('admin/vpn/kick-session') : '../vpn/admin/api/kick_session.php' ?>', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    showToast(data.message, 'success');
                    if (rowElement) {
                        rowElement.classList.add('row-fade-out');
                        setTimeout(() => {
                            loadSessions(false);
                        }, 400);
                    } else {
                        loadSessions(false);
                    }
                } else {
                    showToast(data.message || 'Failed to disconnect user', 'error');
                }
            } catch (error) {
                console.error('Error kicking session:', error);
                showToast('Failed to execute disconnect request', 'error');
            }
        }

        // Search filtering function
        document.getElementById('sessionSearch').addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#sessionsTableBody .session-row');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(term)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Initialize Live session monitor loop
        loadSessions(false);
        
        const autoRefreshToggle = document.getElementById('autoRefreshToggle');
        
        function startInterval() {
            refreshInterval = setInterval(() => {
                loadSessions(false);
            }, 10000);
        }
        
        autoRefreshToggle.addEventListener('change', function(e) {
            if (e.target.checked) {
                startInterval();
                showToast('Auto-refresh activated (10s intervals)', 'success');
            } else {
                clearInterval(refreshInterval);
                showToast('Auto-refresh paused', 'error');
            }
        });
        
        startInterval();

        // Instant Navigation Switch for Active Sessions Page Links
        document.addEventListener('click', function(e) {
            const link = e.target.closest('a[href]');
            if (link) {
                const url = link.getAttribute('href');
                if (url && !url.startsWith('javascript:') && !url.startsWith('#') && !link.hasAttribute('onclick')) {
                    if (!e.ctrlKey && !e.metaKey && !e.shiftKey) {
                        e.preventDefault();
                        window.location.replace(link.href);
                    }
                }
            }
        });
    </script>
</body>
</html>
