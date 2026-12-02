<?php
// admin/active_sessions.php
require_once '../includes/db.php';

$active_page = 'active_sessions';
$header_title = 'Active Sessions';
$header_subtitle = 'Monitor real-time VPN connections and manage live sessions';

include 'layout/header.php';
?>

<style>
    /* Metric Cards Grid */
    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2.5rem;
    }
    
    .metric-card {
        background: var(--bg-card);
        border-radius: 1.25rem;
        padding: 1.5rem;
        border: 1px solid rgba(255, 255, 255, 0.05);
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2);
        display: flex;
        align-items: center;
        gap: 1.25rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .metric-card:hover {
        transform: translateY(-2px);
        border-color: rgba(99, 102, 241, 0.2);
        box-shadow: 0 15px 30px -5px rgba(0, 0, 0, 0.3);
    }
    
    .metric-icon {
        width: 48px;
        height: 48px;
        border-radius: 0.75rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        color: white;
    }
    
    .metric-icon.active-conn {
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.2) 0%, rgba(168, 85, 247, 0.2) 100%);
        border: 1px solid rgba(99, 102, 241, 0.3);
        color: #818cf8;
    }
    
    .metric-icon.routers-stat {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.2) 0%, rgba(37, 99, 235, 0.2) 100%);
        border: 1px solid rgba(59, 130, 246, 0.3);
        color: #60a5fa;
    }
    
    .metric-icon.traffic-up {
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.2) 0%, rgba(217, 119, 6, 0.2) 100%);
        border: 1px solid rgba(245, 158, 11, 0.3);
        color: #fbbf24;
    }
    
    .metric-icon.traffic-down {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(5, 150, 105, 0.2) 100%);
        border: 1px solid rgba(16, 185, 129, 0.3);
        color: #34d399;
    }
    
    .metric-info {
        flex: 1;
    }
    
    .metric-label {
        font-size: 0.8rem;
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

    /* Glowing indicator dot */
    .status-ring {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
    }
    .status-ring.online {
        background-color: #10b981;
        box-shadow: 0 0 8px #10b981;
        animation: pulse-green 1.5s infinite;
    }
    .status-ring.offline {
        background-color: #ef4444;
        box-shadow: 0 0 8px #ef4444;
    }
    
    @keyframes pulse-green {
        0% { transform: scale(0.95); opacity: 0.8; }
        50% { transform: scale(1.15); opacity: 1; box-shadow: 0 0 12px #10b981; }
        100% { transform: scale(0.95); opacity: 0.8; }
    }

    /* Split Screen Layout for Routers Status + Connections */
    .dashboard-layout {
        display: grid;
        grid-template-columns: 280px 1fr;
        gap: 1.5rem;
        align-items: start;
    }
    
    @media (max-width: 1024px) {
        .dashboard-layout {
            grid-template-columns: 1fr;
        }
    }

    /* Router Status List Card */
    .router-status-card {
        background: var(--bg-card);
        border-radius: 1.25rem;
        padding: 1.5rem;
        border: 1px solid rgba(255, 255, 255, 0.05);
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2);
    }
    
    .router-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.75rem 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }
    
    .router-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    
    .router-item-name {
        font-weight: 600;
        font-size: 0.875rem;
        color: white;
    }
    
    .router-item-ip {
        font-size: 0.75rem;
        color: var(--text-muted);
        font-family: monospace;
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
    
    .toast.show {
        transform: translateX(0);
    }
    
    .toast.success {
        border-left: 4px solid #10b981;
    }
    
    .toast.error {
        border-left: 4px solid #ef4444;
    }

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

    /* Responsive Styling */
    @media (max-width: 1024px) {
        .dashboard-layout {
            display: flex;
            flex-direction: column-reverse;
            gap: 1.5rem;
        }
    }

    @media (max-width: 768px) {
        .session-controls {
            width: 100%;
            flex-direction: column;
            align-items: stretch;
            gap: 0.75rem;
        }
        
        .search-box-container {
            width: 100%;
        }
        
        .search-box-container input {
            width: 100%;
        }
        
        .action-buttons-container {
            width: 100%;
            display: flex;
            gap: 0.75rem;
        }
        
        .auto-refresh-badge, .refresh-button {
            flex: 1;
            justify-content: center;
        }
        
        /* Mobile Card Table Transformation */
        #sessionsTableBody tr.session-row {
            display: block;
            background: rgba(30, 41, 59, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 1rem;
            padding: 1.25rem;
            margin-bottom: 1rem;
            box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
        }
        
        #sessionsTableBody tr.session-row:hover {
            transform: translateY(-2px);
            border-color: rgba(99, 102, 241, 0.2);
            background: rgba(30, 41, 59, 0.6);
        }
        
        #sessionsTableBody tr.session-row td {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.6rem 0 !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.02) !important;
            font-size: 0.85rem;
            text-align: left;
            width: 100%;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        #sessionsTableBody tr.session-row td:last-child {
            border-bottom: none !important;
            padding-bottom: 0 !important;
        }
        
        #sessionsTableBody tr.session-row td::before {
            content: attr(data-label);
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-right: 1rem;
        }
        
        /* Specialized cells in mobile card mode */
        #sessionsTableBody tr.session-row td:first-child {
            display: block;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06) !important;
            padding-bottom: 0.75rem !important;
            margin-bottom: 0.4rem;
        }
        
        #sessionsTableBody tr.session-row td:first-child::before {
            display: none;
        }
        
        #sessionsTableBody tr.session-row td:last-child {
            display: block;
            border-top: 1px solid rgba(255, 255, 255, 0.06) !important;
            border-bottom: none !important;
            padding-top: 0.75rem !important;
            margin-top: 0.4rem;
            text-align: center;
        }
        
        #sessionsTableBody tr.session-row td:last-child::before {
            display: none;
        }
        
        #sessionsTableBody tr.session-row td:last-child button {
            width: 100%;
            justify-content: center;
            padding: 0.6rem 1rem !important;
        }
        
        /* Hide regular table header on mobile */
        .table-responsive table thead {
            display: none;
        }
        
        .table-responsive table, 
        .table-responsive tbody, 
        .table-responsive tr {
            display: block;
            width: 100%;
        }
    }
    
    @media (max-width: 576px) {
        /* Mobile-optimized 2x2 grid for metrics cards */
        .metrics-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }
        
        .metric-card {
            padding: 1rem;
            gap: 0.75rem;
            border-radius: 0.85rem;
            flex-direction: column;
            align-items: flex-start;
        }
        
        .metric-icon {
            width: 38px;
            height: 38px;
            font-size: 1rem;
            border-radius: 0.6rem;
        }
        
        .metric-label {
            font-size: 0.65rem;
            margin-bottom: 0.15rem;
        }
        
        .metric-value {
            font-size: 1.15rem;
        }
    }
</style>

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

<div class="dashboard-layout">
    <!-- Router Status List (Left Pane) -->
    <div class="router-status-card">
        <h3 class="card-title" style="margin-bottom: 1rem; font-size: 1rem;">
            <i class="fas fa-plug" style="color: #60a5fa;"></i> Router Connectivity
        </h3>
        <div id="routersList">
            <div style="text-align: center; padding: 1rem; color: var(--text-muted); font-size: 0.85rem;">
                <i class="fas fa-circle-notch spinning"></i> Loading routers...
            </div>
        </div>
    </div>

    <!-- Active Connections Table (Right Pane) -->
    <div class="table-container" style="margin-bottom: 0;">
        <div class="table-header" style="flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2 style="font-size: 1.25rem; font-weight: 700; color: white;">Live Connections</h2>
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 2px;">Real-time MikroTik tunnel activity</p>
            </div>
            
            <div class="session-controls">
                <!-- Search box -->
                <div class="search-box-container">
                    <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.85rem;"></i>
                    <input type="text" id="sessionSearch" placeholder="Search name, phone, IP..." class="form-control" style="padding: 0.5rem 0.75rem 0.5rem 2.2rem; font-size: 0.85rem; background: rgba(15, 23, 42, 0.4); border-color: rgba(255,255,255,0.06); border-radius: 0.5rem; width: 100%;">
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
                    <button class="btn btn-outline refresh-button" id="refreshBtn" onclick="loadSessions(true)">
                        <i class="fas fa-sync" id="refreshIcon"></i>
                        <span>Refresh</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table style="width: 100%;">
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

<script>
    let refreshInterval = null;
    let isRefreshing = false;
    let allSessions = [];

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
        
        // Trigger show animation
        setTimeout(() => toast.classList.add('show'), 50);
        
        // Remove after 4 seconds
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
            const response = await fetch('api/get_active_sessions.php');
            const data = await response.json();

            if (data.success) {
                allSessions = data.sessions || [];
                updateMetrics(allSessions, data.routers || []);
                renderRouterList(data.routers || []);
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
            <div style="text-align: center; padding: 1rem; color: #ef4444; font-size: 0.85rem;">
                <i class="fas fa-exclamation-circle"></i> Connection failed
            </div>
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
        // Total connections
        document.getElementById('activeSessionsCount').textContent = sessions.length;

        // Online routers count
        const totalRouters = routers.length;
        const onlineRouters = routers.filter(r => r.online).length;
        document.getElementById('onlineRoutersCount').textContent = `${onlineRouters} / ${totalRouters}`;

        // Total bandwidth bytes sum
        let totalUp = 0;
        let totalDown = 0;
        sessions.forEach(s => {
            totalUp += s.bytes_in || 0; // bytes-in is upload to the router
            totalDown += s.bytes_out || 0; // bytes-out is download from the router
        });

        document.getElementById('totalUpTraffic').textContent = formatBytesJS(totalUp);
        document.getElementById('totalDownTraffic').textContent = formatBytesJS(totalDown);
    }

    // 5. Render Router List (Left Pane)
    function renderRouterList(routers) {
        const listDiv = document.getElementById('routersList');
        if (routers.length === 0) {
            listDiv.innerHTML = `<div style="text-align: center; padding: 1rem; color: var(--text-muted); font-size: 0.85rem;">No routers configured.</div>`;
            return;
        }

        let html = '';
        routers.forEach(r => {
            const statusClass = r.online ? 'online' : 'offline';
            const statusTitle = r.online ? 'Online & connected' : `Offline: ${r.error || 'Connection failed'}`;
            
            html += `
                <div class="router-item" title="${statusTitle}">
                    <div>
                        <div class="router-item-name">${escapeHtml(r.name)}</div>
                        <div class="router-item-ip">${escapeHtml(r.ip)}</div>
                    </div>
                    <span class="status-ring ${statusClass}"></span>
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
            // Determine a protocol badge color
            let protoColor = '#6366f1';
            let srv = s.service.toLowerCase();
            if (srv.includes('ovpn')) protoColor = '#10b981';
            else if (srv.includes('pptp')) protoColor = '#3b82f6';
            else if (srv.includes('l2tp')) protoColor = '#8b5cf6';

            // Escaped variables for clean JS call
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
                        <button class="btn btn-outline" 
                                style="padding: 0.4rem 0.8rem; color: var(--danger); border-color: rgba(239, 68, 68, 0.2); font-size: 0.75rem; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;"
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
            // Find target row
            const rowId = `row-${routerId}-${username}`;
            const rowElement = document.getElementById(rowId);
            
            // Build form payload
            const formData = new FormData();
            formData.append('router_id', routerId);
            formData.append('vpn_user', username);

            const response = await fetch('api/kick_session.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                showToast(data.message, 'success');
                
                // Add fade-out animation and then trigger reloading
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

    // 8. Search Filter Logic
    document.getElementById('sessionSearch').addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase().trim();
        const rows = document.querySelectorAll('#sessionsTableBody tr.session-row');
        
        let visibleCount = 0;

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(query)) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        // If all filtered out, we could show a notice (handled dynamically)
        const emptyRow = document.getElementById('searchEmptyNotice');
        if (visibleCount === 0 && allSessions.length > 0) {
            if (!emptyRow) {
                const tr = document.createElement('tr');
                tr.id = 'searchEmptyNotice';
                tr.innerHTML = `
                    <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 3rem;">
                        <i class="fas fa-search" style="font-size: 1.5rem; opacity: 0.3; margin-bottom: 0.5rem; display: block;"></i>
                        No active connections matching your search query.
                    </td>
                `;
                document.getElementById('sessionsTableBody').appendChild(tr);
            }
        } else if (emptyRow) {
            emptyRow.remove();
        }
    });

    // 9. Auto Refresh Timer Setup
    function setupAutoRefresh() {
        const toggle = document.getElementById('autoRefreshToggle');
        
        // Clear existing interval
        if (refreshInterval) {
            clearInterval(refreshInterval);
            refreshInterval = null;
        }

        if (toggle && toggle.checked) {
            refreshInterval = setInterval(() => {
                loadSessions(false);
            }, 10000); // 10 seconds refresh
        }
    }

    document.getElementById('autoRefreshToggle').addEventListener('change', setupAutoRefresh);

    // Helper: Escape HTML strings to prevent XSS
    function escapeHtml(str) {
        if (!str) return '';
        return str
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Initialize page on load
    window.addEventListener('DOMContentLoaded', () => {
        loadSessions(false);
        setupAutoRefresh();
    });
</script>

<?php include 'layout/footer.php'; ?>
