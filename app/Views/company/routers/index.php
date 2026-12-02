<?php
// company/routers/index.php
$company   = $company ?? [];
$site_name = $site_name ?? 'NUR LAB ISP';
$action    = $action ?? 'list';
$edit_id   = $edit_id ?? null;
$edit_data = $edit_data ?? null;
$routers   = $routers ?? [];
$success   = $success ?? null;
$error     = $error ?? null;
$current_page = 'routers';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? $site_name) ?> | Routers & Branches</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        @media (max-width: 768px) {
            .main-content {
                padding: 16px !important;
            }
            .main-content header {
                margin-bottom: 20px !important;
            }
            .table-container {
                padding: 16px !important;
            }
            .table-container div[style*="display: flex"] {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 12px !important;
            }
            .table-container div[style*="display: flex"] a {
                width: 100% !important;
                text-align: center !important;
            }
            .form-grid {
                grid-template-columns: 1fr !important;
                gap: 12px !important;
            }
        }
        /* Table Scroll styling */
        .table-scroll {
            width: 100% !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
            margin-top: 15px !important;
        }
        .table-scroll table {
            min-width: 900px !important;
        }
        .table-scroll th, .table-scroll td {
            white-space: nowrap !important;
        }
    </style>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>

    <main class="main-content">
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700;">Routers & Branches</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Connect and manage MikroTik routers & branch locations.</p>
            </div>
            <?php if (file_exists(APPPATH . 'Views/company/includes/header_actions.php')) include APPPATH . 'Views/company/includes/header_actions.php'; ?>
        </header>

        <?php if ($success): ?>
            <div
                style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div
                style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['router_warning'])): ?>
            <div
                style="padding: 12px; background: rgba(245, 158, 11, 0.1); color: #fcd34d; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(245, 158, 11, 0.2);">
                <i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i>
                <?= htmlspecialchars($_SESSION['router_warning']) ?>
                <?php unset($_SESSION['router_warning']); ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'list' && !$edit_id && $action !== 'add'): ?>
            <section class="table-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                    <h3 style="font-size: 18px; font-weight: 600;">Connected Routers & Branches</h3>
                    <a href="<?= function_exists('base_url') ? base_url('company/routers?action=add') : 'index.php?action=add' ?>"
                        style="text-decoration: none; padding: 8px 16px; background: var(--primary); border: none; border-radius: 8px; color: white; font-size: 13px; font-weight: 500; cursor: pointer;">Add
                        Router</a>
                </div>
                <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 40px;"></th>
                            <th>Router / Branch</th>
                            <th>Code</th>
                            <th>Status</th>
                            <th>Online Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($routers) > 0): ?>
                            <?php foreach ($routers as $r): ?>
                                <tr>
                                    <td style="text-align: center;">
                                        <button type="button" 
                                                onclick="toggleBranchRow(<?= $r['id'] ?>)" 
                                                id="expand-btn-<?= $r['id'] ?>"
                                                style="background: rgba(99, 102, 241, 0.15); border: 1px solid rgba(99, 102, 241, 0.3); color: #818cf8; width: 28px; height: 28px; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s;"
                                                title="Click to expand details">
                                            <i class="fas fa-chevron-down" style="font-size: 11px; transition: transform 0.2s;"></i>
                                        </button>
                                    </td>
                                    <td style="font-weight: 600; color: #ffffff;">
                                        <?= htmlspecialchars($r['name']) ?>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: rgba(14, 165, 233, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3); padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 600;">
                                            <?= htmlspecialchars($r['branch_code'] ?? ('RTR-' . $r['id'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (($r['status'] ?? 'enabled') === 'enabled'): ?>
                                            <a href="<?= function_exists('base_url') ? base_url('company/routers?action=toggle_status&id=' . $r['id']) : 'index.php?action=toggle_status&id=' . $r['id'] ?>" class="status-badge status-online" style="text-decoration: none; display: inline-flex; align-items: center; gap: 4px;" title="Click to Disable">
                                                <i class="fas fa-check-circle"></i> Enabled
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= function_exists('base_url') ? base_url('company/routers?action=toggle_status&id=' . $r['id']) : 'index.php?action=toggle_status&id=' . $r['id'] ?>" class="status-badge" style="background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); text-decoration: none; display: inline-flex; align-items: center; gap: 4px;" title="Click to Enable">
                                                <i class="fas fa-ban"></i> Disabled
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                     <td id="router-status-<?= $r['id'] ?>">
                                         <?php if (($r['status'] ?? 'enabled') === 'disabled'): ?>
                                             <span style="color: #64748b; font-size: 13px;"><i class="fas fa-ban"></i> Disabled</span>
                                         <?php elseif (($r['health_status'] ?? 'offline') === 'online'): ?>
                                             <span style="color: #10b981; font-weight: 600; font-size: 13px;"><i class="fas fa-signal"></i> Online <a href="javascript:void(0)" onclick="checkSingleRouterStatus(<?= $r['id'] ?>)" title="Re-check"><i class="fas fa-sync-alt" style="font-size: 11px; opacity: 0.7; margin-left: 3px;"></i></a></span>
                                         <?php else: ?>
                                             <span style="color: #ef4444; font-weight: 600; font-size: 13px;"><i class="fas fa-times-circle"></i> Offline <a href="javascript:void(0)" onclick="checkSingleRouterStatus(<?= $r['id'] ?>)" title="Re-check"><i class="fas fa-sync-alt" style="font-size: 11px; opacity: 0.7; margin-left: 3px;"></i></a></span>
                                         <?php endif; ?>
                                     </td>
                                     <td>
                                         <?php if (($r['status'] ?? 'enabled') === 'disabled'): ?>
                                             <span style="color: var(--text-muted); margin-right: 15px;"><i class="fas fa-plug-slash"></i> Disabled</span>
                                         <?php elseif (($r['health_status'] ?? 'offline') === 'online'): ?>
                                             <span id="router-conn-badge-<?= $r['id'] ?>" style="color: #10b981; font-weight: 600; margin-right: 15px;"><i class="fas fa-check-circle"></i> Connected</span>
                                         <?php else: ?>
                                             <span id="router-conn-badge-<?= $r['id'] ?>" style="color: #ef4444; font-weight: 600; margin-right: 15px;"><i class="fas fa-times-circle"></i> Disconnected</span>
                                         <?php endif; ?>
                                        <a href="<?= function_exists('base_url') ? base_url('company/routers?edit=' . $r['id']) : 'index.php?edit=' . $r['id'] ?>"
                                            style="color: var(--text-muted); margin-right: 10px;" title="Edit"><i
                                                class="fas fa-edit"></i></a>
                                        <a href="<?= function_exists('base_url') ? base_url('company/routers?action=delete&id=' . $r['id']) : 'index.php?action=delete&id=' . $r['id'] ?>" style="color: #ef4444;" title="Delete"
                                            onclick="return confirm('Are you sure you want to delete this router?');"><i
                                                class="fas fa-trash"></i></a>
                                             
                                        <a href="javascript:void(0)"
                                           onclick="openRouterMonitor(<?= $r['id'] ?>)"
                                           style="color: #10b981; margin-left: 10px;"
                                           title="Monitor Router (Live View)">
                                            <i class="fas fa-desktop"></i> Monitor
                                        </a>

                                        <a href="<?= function_exists('base_url') ? base_url('company/routers?action=sync_wg&id=' . $r['id']) : 'index.php?action=sync_wg&id=' . $r['id'] ?>" 
                                           style="color: #f59e0b; margin-left: 10px;" 
                                           title="Setup Walled Garden (Auto-add Payment Gateways)">
                                            <i class="fas fa-shield-alt"></i>
                                        </a>

                                        <a href="javascript:void(0)" 
                                           onclick="testConnection(<?= $r['id'] ?>)"
                                           style="color: #6366f1; margin-left: 10px;" 
                                           title="Test Connection & View Logs">
                                            <i class="fas fa-terminal"></i>
                                        </a>
                                    </td>
                                </tr>
                                <!-- Expandable Branch Details Row -->
                                <tr id="branch-details-row-<?= $r['id'] ?>" style="display: none; background: rgba(15, 23, 42, 0.5);">
                                    <td colspan="6" style="padding: 16px 12px; border-bottom: 1px solid rgba(99, 102, 241, 0.2);">
                                        <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 16px; background: rgba(30, 41, 59, 0.6); padding: 16px 20px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.08); width: 100%; box-sizing: border-box;">
                                            <div>
                                                <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #a5b4fc; margin-bottom: 4px;">
                                                    <i class="fas fa-network-wired"></i> IP Address & Port
                                                </div>
                                                <div style="font-size: 13px; color: #f8fafc; font-weight: 600;">
                                                    <?= htmlspecialchars($r['ip_address']) ?> : <?= htmlspecialchars($r['port']) ?>
                                                    <?php
                                                    $bks = json_decode($r['backup_endpoints'] ?? '[]', true);
                                                    if (is_array($bks) && count($bks) > 0):
                                                    ?>
                                                    <span style="display: inline-block; margin-left: 6px; padding: 2px 7px; font-size: 10px; font-weight: 600; border-radius: 999px; background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);">+<?= count($bks) ?> Backup</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div>
                                                <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #818cf8; margin-bottom: 4px;">
                                                    <i class="fas fa-code-branch"></i> Branch Code
                                                </div>
                                                <div style="font-size: 13px; color: #f8fafc; font-weight: 600;">
                                                    <?= htmlspecialchars($r['branch_code'] ?? ('RTR-' . $r['id'])) ?>
                                                </div>
                                            </div>
                                            <div>
                                                <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #34d399; margin-bottom: 4px;">
                                                    <i class="fas fa-phone"></i> Contact Phone
                                                </div>
                                                <div style="font-size: 13px; color: #f8fafc;">
                                                    <?= !empty($r['branch_phone']) ? htmlspecialchars($r['branch_phone']) : '<span style="opacity: 0.5;">Not Specified</span>' ?>
                                                </div>
                                            </div>
                                            <div>
                                                <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #38bdf8; margin-bottom: 4px;">
                                                    <i class="fas fa-envelope"></i> Contact Email
                                                </div>
                                                <div style="font-size: 13px; color: #f8fafc;">
                                                    <?= !empty($r['branch_email']) ? htmlspecialchars($r['branch_email']) : '<span style="opacity: 0.5;">Not Specified</span>' ?>
                                                </div>
                                            </div>
                                            <div>
                                                <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #f59e0b; margin-bottom: 4px;">
                                                    <i class="fas fa-location-dot"></i> Branch Location
                                                </div>
                                                <div style="font-size: 13px; color: #f8fafc;">
                                                    <?= !empty($r['branch_address']) ? htmlspecialchars($r['branch_address']) : '<span style="opacity: 0.5;">Not Specified</span>' ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: var(--text-muted);">No routers connected.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </section>
            
            <script>
            function toggleBranchRow(id) {
                const row = document.getElementById('branch-details-row-' + id);
                const btn = document.getElementById('expand-btn-' + id);
                if (!row) return;
                const isHidden = row.style.display === 'none';
                row.style.display = isHidden ? 'table-row' : 'none';
                if (btn) {
                    const icon = btn.querySelector('i');
                    if (isHidden) {
                        btn.style.background = 'rgba(99, 102, 241, 0.35)';
                        btn.style.borderColor = '#6366f1';
                        btn.style.color = '#ffffff';
                        if (icon) icon.style.transform = 'rotate(180deg)';
                    } else {
                        btn.style.background = 'rgba(99, 102, 241, 0.15)';
                        btn.style.borderColor = 'rgba(99, 102, 241, 0.3)';
                        btn.style.color = '#818cf8';
                        if (icon) icon.style.transform = 'rotate(0deg)';
                    }
                }
            }
            </script>
            
            <!-- Chart.js Library -->
            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

            <script>
            let monitorInterval = null;
            let trafficChart = null;
            let activeMonitorRouterId = null;
            const maxChartPoints = 30;

            function openRouterMonitor(routerId) {
                activeMonitorRouterId = routerId;
                document.body.style.overflow = 'hidden';
                const overlay = document.getElementById('monitorOverlay');
                overlay.style.display = 'flex';
                document.getElementById('monRouterName').innerText = 'Loading...';
                
                fetchMonitorDetails(routerId);
                initTrafficChart();

                if (monitorInterval) clearInterval(monitorInterval);
                monitorInterval = setInterval(() => {
                    if (activeMonitorRouterId) {
                        fetchMonitorDetails(activeMonitorRouterId);
                        fetchLiveTraffic(activeMonitorRouterId);
                    }
                }, 2000);
            }

            function closeRouterMonitor() {
                document.body.style.overflow = '';
                document.getElementById('monitorOverlay').style.display = 'none';
                activeMonitorRouterId = null;
                if (monitorInterval) {
                    clearInterval(monitorInterval);
                    monitorInterval = null;
                }
            }

            function initTrafficChart() {
                const ctx = document.getElementById('routerTrafficChart').getContext('2d');
                if (trafficChart) {
                    trafficChart.destroy();
                }
                trafficChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: [],
                        datasets: [
                            {
                                label: 'Received (RX)',
                                data: [],
                                borderColor: '#10b981',
                                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                fill: true,
                                tension: 0.3,
                                borderWidth: 2,
                                pointRadius: 0
                            },
                            {
                                label: 'Sent (TX)',
                                data: [],
                                borderColor: '#f59e0b',
                                backgroundColor: 'rgba(245, 158, 11, 0.1)',
                                fill: true,
                                tension: 0.3,
                                borderWidth: 2,
                                pointRadius: 0
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            intersect: false,
                            mode: 'index'
                        },
                        scales: {
                            x: {
                                grid: { color: 'rgba(255, 255, 255, 0.05)' },
                                ticks: { color: '#94a3b8', font: { size: 10 } }
                            },
                            y: {
                                grid: { color: 'rgba(255, 255, 255, 0.05)' },
                                ticks: {
                                    color: '#94a3b8',
                                    font: { size: 10 },
                                    callback: function(val) { return val + ' Mbps'; }
                                }
                            }
                        },
                        plugins: {
                            legend: { display: false }
                        }
                    }
                });
            }

            function fetchMonitorDetails(routerId) {
                const url = '<?= function_exists('base_url') ? base_url('company/api/get_router_monitor_details.php?id=') : '../api/get_router_monitor_details.php?id=' ?>' + routerId + '&_=' + Date.now();
                fetch(url)
                    .then(r => r.json())
                    .then(res => {
                        if (res.success && res.router) {
                            const r = res.router;
                            document.getElementById('monRouterName').innerText = r.name;
                            document.getElementById('monRouterIp').innerText = r.ip + ' • ' + (r.model || 'MikroTik');
                            
                            const badge = document.getElementById('monStatusBadge');
                            if (r.status === 'online') {
                                badge.className = 'mon-badge mon-badge-online';
                                badge.innerHTML = '<i class="fas fa-circle" style="font-size:8px;"></i> ONLINE';
                            } else {
                                badge.className = 'mon-badge mon-badge-offline';
                                badge.innerHTML = '<i class="fas fa-circle" style="font-size:8px;"></i> OFFLINE';
                            }

                            // Hardware stats
                            document.getElementById('monModelVal').innerText = r.model || 'N/A';
                            document.getElementById('monRouterOSVal').innerText = r.routeros || 'N/A';
                            document.getElementById('monBoardVal').innerText = r.board || 'N/A';
                            document.getElementById('monSerialVal').innerText = r.serial || 'N/A';
                            document.getElementById('monMgmtIpVal').innerText = r.ip || 'N/A';
                            document.getElementById('monUptimeVal').innerText = r.uptime || 'N/A';

                            const chassisModel = document.getElementById('chassisModelText');
                            if (chassisModel) chassisModel.innerText = r.model || r.name || 'ROUTER';

                            const chassisSub = document.getElementById('chassisSubText');
                            if (chassisSub) chassisSub.innerText = (r.board && r.board !== r.model) ? r.board.toUpperCase() : 'CLOUD CORE ROUTER';

                            // Gauges
                            document.getElementById('monCpuVal').innerText = r.cpu_load + '%';
                            document.getElementById('monCpuSub').innerText = r.cpu_load + '% load';
                            document.getElementById('monCpuBar').style.width = r.cpu_load + '%';

                            document.getElementById('monMemVal').innerText = r.memory_load + '%';
                            document.getElementById('monMemSub').innerText = (r.used_memory && r.total_memory) ? (r.used_memory + ' / ' + r.total_memory + ' used (' + r.free_memory + ' free)') : (r.memory_load + '% used');
                            document.getElementById('monMemBar').style.width = r.memory_load + '%';

                            const activePortsText = r.running_ports + '/' + r.total_ports;
                            const portPercent = r.total_ports > 0 ? Math.round((r.running_ports / r.total_ports) * 100) : 0;
                            document.getElementById('monPortsVal').innerText = activePortsText;
                            document.getElementById('monPortsSub').innerText = activePortsText + ' up';
                            document.getElementById('monPortsBar').style.width = portPercent + '%';

                            document.getElementById('monActiveIfaceCount').innerText = r.running_ports;
                            document.getElementById('monOnlinePppoeCount').innerText = r.active_pppoe;
                            document.getElementById('monTotalSecretsCount').innerText = r.total_secrets;
                            document.getElementById('monProfilesCount').innerText = r.total_profiles;

                            // Render Ports Graphic
                            renderPorts(r.ports, r);
                        }
                    })
                    .catch(err => console.error(err));
            }

            function renderPorts(ports, routerInfo = {}) {
                const container = document.getElementById('monPortsContainer');
                
                let renderPortsList = (ports && ports.length > 0) ? ports : [
                    { name: 'ether1', running: false },
                    { name: 'ether2', running: false },
                    { name: 'ether3', running: false },
                    { name: 'ether4', running: false },
                    { name: 'ether5', running: false }
                ];

                let sfpPorts = [];
                let ethPorts = [];

                renderPortsList.forEach(p => {
                    if (p.name && p.name.toLowerCase().includes('sfp')) {
                        sfpPorts.push(p);
                    } else {
                        ethPorts.push(p);
                    }
                });

                const modelText = routerInfo.model || routerInfo.name || '';
                const subText = (routerInfo.board && routerInfo.board !== routerInfo.model) ? routerInfo.board.toUpperCase() : 'CLOUD CORE ROUTER';

                let html = `
                <div class="mikrotik-chassis">
                    <!-- Left Rack Bracket -->
                    <div class="chassis-bracket chassis-bracket-left">
                        <div class="chassis-screw"></div>
                        <div class="chassis-screw"></div>
                    </div>

                    <!-- Inner Bezel -->
                    <div class="chassis-inner">
                        <!-- Port Section Left -->
                        <div class="chassis-ports-section">
                            <!-- SFP Group -->
                            ${sfpPorts.length > 0 ? `
                                <div class="port-group">
                                    <div class="port-group-row">
                                        ${sfpPorts.map(p => `
                                            <div class="m-port-wrap">
                                                <div class="m-led ${p.running ? 'led-on' : 'led-off'}"></div>
                                                <div class="m-port-jack sfp-jack ${p.running ? 'active-jack' : ''}">
                                                    <div class="sfp-inner"></div>
                                                </div>
                                                <div class="m-port-label">${p.name.toUpperCase()}</div>
                                            </div>
                                        `).join('')}
                                    </div>
                                    <div class="group-title">SFP</div>
                                </div>
                            ` : ''}

                            <!-- Ethernet Group -->
                            ${ethPorts.length > 0 ? `
                                <div class="port-group">
                                    <div class="port-group-row">
                                        ${ethPorts.map((p, i) => {
                                            let shortName = p.name.replace(/^ether/i, 'E').replace(/^eth/i, 'E');
                                            return `
                                                <div class="m-port-wrap">
                                                    <div class="m-led ${p.running ? 'led-on' : 'led-off'}"></div>
                                                    <div class="m-port-jack eth-jack ${p.running ? 'active-jack' : ''}">
                                                        <div class="eth-clip"></div>
                                                    </div>
                                                    <div class="m-port-label ${p.running ? 'active-lbl' : ''}">${shortName.toUpperCase()}</div>
                                                </div>
                                            `;
                                        }).join('')}
                                    </div>
                                    <div class="group-title">ETHERNET</div>
                                </div>
                            ` : ''}
                        </div>

                        <!-- Right Panel Info & Display -->
                        <div class="chassis-right-panel">
                            <!-- System Status LEDs -->
                            <div class="sys-leds">
                                <div class="sys-led-item"><span class="led-dot led-off"></span> USR</div>
                                <div class="sys-led-item"><span class="led-dot led-off"></span> FAULT</div>
                                <div class="sys-led-item"><span class="led-dot led-on"></span> PWR1</div>
                                <div class="sys-led-item"><span class="led-dot led-on"></span> PWR2</div>
                            </div>

                            <!-- Live Screen Display -->
                            <div class="live-screen-wrap">
                                <div class="live-screen">
                                    <div class="screen-header">
                                        <span class="stx">stx</span> <span class="srx">srx</span> <span class="screen-iface" id="screenIfaceText">ether1</span>
                                    </div>
                                    <div class="screen-chart-placeholder">
                                        <div class="screen-line line-tx"></div>
                                        <div class="screen-line line-rx"></div>
                                    </div>
                                    <div class="screen-footer" id="screenTrafficText">
                                        TX 0.00 Mbps · RX 0.00 Mbps
                                    </div>
                                </div>
                                <div class="screen-caption">LIVE UPLINK</div>
                            </div>

                            <!-- MikroTik Brand Logo -->
                            <div class="brand-block">
                                <div class="brand-title">MikroTik</div>
                                <div class="brand-sub" id="chassisSubText">${subText}</div>
                                <div class="brand-model" id="chassisModelText">${modelText}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Rack Bracket -->
                    <div class="chassis-bracket chassis-bracket-right">
                        <div class="chassis-screw"></div>
                        <div class="chassis-screw"></div>
                    </div>
                </div>
                `;
                container.innerHTML = html;
            }

            function fetchLiveTraffic(routerId) {
                const baseUrl = '<?= function_exists('base_url') ? base_url('company/api/traffic.php') : '../api/traffic.php' ?>';
                const url = baseUrl + '?router_id=' + (routerId || activeMonitorRouterId || '') + '&_=' + Date.now();
                fetch(url)
                    .then(r => r.json())
                    .then(res => {
                        if (res.success && trafficChart) {
                            const nowStr = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                            const rx = parseFloat(res.rx || 0);
                            const tx = parseFloat(res.tx || 0);

                            document.getElementById('monRxLast').innerText = rx.toFixed(2) + ' Mbps';
                            document.getElementById('monTxLast').innerText = tx.toFixed(2) + ' Mbps';

                            const screenElem = document.getElementById('screenTrafficText');
                            if (screenElem) {
                                screenElem.innerText = `TX ${tx.toFixed(2)} Mbps · RX ${rx.toFixed(2)} Mbps`;
                            }

                            const ifaceElem = document.getElementById('screenIfaceText');
                            if (ifaceElem && res.interface) {
                                ifaceElem.innerText = res.interface;
                            }

                            if (trafficChart.data.labels.length >= maxChartPoints) {
                                trafficChart.data.labels.shift();
                                trafficChart.data.datasets[0].data.shift();
                                trafficChart.data.datasets[1].data.shift();
                            }

                            trafficChart.data.labels.push(nowStr);
                            trafficChart.data.datasets[0].data.push(rx);
                            trafficChart.data.datasets[1].data.push(tx);
                            trafficChart.update('none');
                        }
                    })
                    .catch(err => console.error(err));
            }

            function updateRouterStatuses() {
                const url = '<?= function_exists('base_url') ? base_url('company/api/get_router_status.php') : '../api/get_router_status.php' ?>';
                fetch(url)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            for (const routerId in data.statuses) {
                                const statusData = data.statuses[routerId];
                                const cell = document.getElementById(`router-status-${routerId}`);
                                if (cell) cell.innerHTML = statusData.html;
                            }
                        }
                    });
            }

            function checkRouter(id, btn) {
                let icon = null;
                if (btn) {
                    icon = btn.querySelector('i');
                    if (icon) icon.classList.add('fa-spin');
                    btn.style.opacity = '0.5';
                    btn.style.pointerEvents = 'none';
                }

                const url = '<?= function_exists('base_url') ? base_url('company/api/check_router.php?id=') : '../api/check_router.php?id=' ?>' + id;
                fetch(url)
                    .then(r => r.json())
                    .then(data => {
                        if (icon) icon.classList.remove('fa-spin');
                        if (btn) {
                            btn.style.opacity = '1';
                            btn.style.pointerEvents = 'auto';
                        }
                        
                        if (data.success) {
                            updateRouterStatuses();
                        } else {
                            const cell = document.getElementById(`router-status-${id}`);
                            if (cell) {
                                cell.innerHTML = `<span style="color: #ef4444; font-size: 13px;" title="${data.error}"><i class="fas fa-exclamation-triangle"></i> Error</span> 
                                                  <a href="javascript:void(0)" onclick="checkRouter(${id}, this)" title="Retry" style="color: var(--primary); font-size: 12px; margin-left: 8px;"><i class="fas fa-sync-alt"></i></a>`;
                            }
                            alert('Connection Error: ' + data.error);
                        }
                    })
                    .catch(() => {
                        const cell = document.getElementById(`router-status-${id}`);
                        if (cell) cell.innerHTML = `<span style="color: #ef4444; font-size: 13px;"><i class="fas fa-times"></i> Time Out</span>`;
                    });
            }

            document.addEventListener('DOMContentLoaded', updateRouterStatuses);
            setInterval(updateRouterStatuses, 30000);

            function testConnection(id) {
                const overlay = document.getElementById('debugOverlay');
                const content = document.getElementById('debugContent');
                overlay.style.display = 'flex';
                content.innerHTML = '<div style="padding: 10px; color: #a1a1aa;"><i class="fas fa-spinner fa-spin"></i> Testing connection... please wait...</div>';

                const url = '<?= function_exists('base_url') ? base_url('company/api/test_router_connection.php?id=') : '../api/test_router_connection.php?id=' ?>' + id + '&_=' + Date.now();
                fetch(url)
                    .then(r => r.text())
                    .then(text => {
                        try {
                            const data = JSON.parse(text);
                            let html = '';
                            if (data.success) {
                                html = `<div style="color: #10b981; font-weight: bold; margin-bottom: 10px;"><i class="fas fa-check-circle"></i> SUCCESS: ${data.message || 'Connection Established'}</div>`;
                            } else {
                                const errorText = data.error || data.message || data.error_msg || 'Connection failed to MikroTik router';
                                html = `<div style="color: #ef4444; font-weight: bold; margin-bottom: 10px;"><i class="fas fa-exclamation-triangle"></i> FAILED: ${errorText}</div>`;
                                html += `<div style="background: rgba(239, 68, 68, 0.1); padding: 12px; border-radius: 8px; border: 1px solid rgba(239, 68, 68, 0.2); margin-bottom: 15px;">
                                            <strong style="color: #fca5a5;">Troubleshooting Tips:</strong>
                                            <ul style="margin: 5px 0 0 20px; font-size: 13px; color: #cbd5e1; line-height: 1.6;">
                                                <li>Verify Username/Password are correct in edit form.</li>
                                                <li>Ensure <strong>IP -> Services -> api</strong> is enabled on MikroTik.</li>
                                                <li>Check if your server IP is allowed in MikroTik API service settings.</li>
                                            </ul>
                                         </div>`;
                            }
                            if (Array.isArray(data.endpoints_report) && data.endpoints_report.length > 0) {
                                const esc = (s) => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
                                html += `<div style="margin-bottom: 15px;">
                                    <strong style="display: block; margin-bottom: 8px; color: #f8fafc; font-size: 13px;">Endpoint Status (${data.endpoints_report.length} checked):</strong>
                                    <div style="display: flex; flex-direction: column; gap: 8px;">`;
                                data.endpoints_report.forEach(ep => {
                                    const ok = !!ep.success;
                                    const borderCol = ok ? 'rgba(16, 185, 129, 0.35)' : 'rgba(239, 68, 68, 0.35)';
                                    const bgCol = ok ? 'rgba(16, 185, 129, 0.08)' : 'rgba(239, 68, 68, 0.08)';
                                    const badgeCol = ok ? '#10b981' : '#ef4444';
                                    const statusTxt = ok ? 'Connected' : 'Failed';
                                    const latTxt = (ep.latency_ms !== undefined && ep.latency_ms !== null) ? `${ep.latency_ms} ms` : '';
                                    html += `<div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 8px; border: 1px solid ${borderCol}; background: ${bgCol}; font-size: 12px;">
                                        <div>
                                            <span style="font-weight: 700; color: #e2e8f0; margin-right: 6px;">[${esc(ep.label)}]</span>
                                            <code style="color: #93c5fd;">${esc(ep.ip)}:${esc(ep.port)}</code>
                                            ${(!ok && ep.error) ? `<div style="color: #fca5a5; font-size: 11px; margin-top: 3px;">${esc(ep.error)}</div>` : ''}
                                        </div>
                                        <div style="text-align: right; white-space: nowrap;">
                                            <span style="color: ${badgeCol}; font-weight: 700;">${statusTxt}</span>
                                            ${latTxt ? `<div style="color: #94a3b8; font-size: 11px;">${esc(latTxt)}</div>` : ''}
                                        </div>
                                    </div>`;
                                });
                                html += `</div></div>`;
                            }
                            const debugText = (data.debug && String(data.debug).trim() !== '') ? data.debug : (data.log || 'No debug log produced by connection test.');
                            html += `<strong>Debug Log:</strong><pre style="margin-top: 10px; background: #000; color: #0f0; padding: 15px; border-radius: 8px; font-family: monospace; white-space: pre-wrap; overflow-y: auto; max-height: 350px; font-size: 12px; border: 1px solid rgba(255,255,255,0.1);">${debugText}</pre>`;
                            content.innerHTML = html;
                        } catch (e) {
                            content.innerHTML = `<div style="color: #ef4444; font-weight: bold; margin-bottom: 10px;">Request Failed: JSON Parse Error</div>
                                                 <div style="font-size: 13px; margin-bottom: 10px; color: var(--text-muted);">${e.message}</div>
                                                 <strong>Raw Response:</strong>
                                                 <pre style="margin-top: 10px; background: #2d3748; color: #fff; padding: 15px; border-radius: 8px; font-family: monospace; white-space: pre-wrap; overflow-y: auto; max-height: 350px; font-size: 12px;">${text}</pre>`;
                        }
                    })
                    .catch(err => {
                        content.innerHTML = `<div style="color: #ef4444; font-weight: bold;">Request Failed: ${err.message}</div>`;
                    });
            }

            function closeDebug() {
                document.getElementById('debugOverlay').style.display = 'none';
            }
            </script>

            <!-- Router Live Monitor Overlay & Modal -->
            <style>
                .mon-overlay {
                    display: none;
                    position: fixed;
                    top: 0; left: 0; width: 100vw; height: 100vh;
                    background: rgba(15, 23, 42, 0.95);
                    z-index: 999999;
                    justify-content: center;
                    align-items: center;
                    padding: 0;
                    margin: 0;
                    backdrop-filter: blur(8px);
                    overflow: hidden;
                }
                .mon-modal {
                    background: #0f172a;
                    color: #f8fafc;
                    width: 100vw;
                    height: 100vh;
                    max-width: 100vw;
                    max-height: 100vh;
                    border-radius: 0;
                    border: none;
                    box-shadow: none;
                    display: flex;
                    flex-direction: column;
                    overflow: hidden;
                    font-family: 'Inter', sans-serif;
                }
                .mon-header {
                    padding: 16px 24px;
                    background: #1e293b;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    flex-shrink: 0;
                }
                .mon-badge {
                    padding: 4px 10px;
                    border-radius: 20px;
                    font-size: 12px;
                    font-weight: 600;
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                }
                .mon-badge-online {
                    background: rgba(16, 185, 129, 0.15);
                    color: #10b981;
                    border: 1px solid rgba(16, 185, 129, 0.3);
                }
                .mon-badge-offline {
                    background: rgba(239, 68, 68, 0.15);
                    color: #ef4444;
                    border: 1px solid rgba(239, 68, 68, 0.3);
                }
                .mon-body {
                    padding: 24px;
                    flex: 1;
                    overflow-y: auto;
                    display: flex;
                    flex-direction: column;
                    gap: 20px;
                    width: 100%;
                    max-width: 1200px;
                    margin: 0 auto;
                    box-sizing: border-box;
                    -ms-overflow-style: none;
                    scrollbar-width: none;
                }
                .mon-body::-webkit-scrollbar {
                    display: none;
                }
                .mon-card {
                    background: #1e293b;
                    border: 1px solid rgba(255, 255, 255, 0.06);
                    border-radius: 12px;
                    padding: 18px 20px;
                    width: 100%;
                    box-sizing: border-box;
                }
                .mon-card-title {
                    font-size: 13px;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    color: #94a3b8;
                    margin-bottom: 14px;
                    display: flex;
                    align-items: center;
                    gap: 8px;
                }
                .mon-grid-4 {
                    display: grid;
                    grid-template-columns: repeat(4, 1fr);
                    gap: 14px;
                }
                .mon-grid-3 {
                    display: grid;
                    grid-template-columns: repeat(3, 1fr);
                    gap: 14px;
                }
                @media (max-width: 900px) {
                    .mon-grid-4, .mon-grid-3 { grid-template-columns: 1fr 1fr; }
                }
                @media (max-width: 600px) {
                    .mon-grid-4, .mon-grid-3 { grid-template-columns: 1fr; }
                }
                .mon-stat-box {
                    background: rgba(15, 23, 42, 0.6);
                    border: 1px solid rgba(255, 255, 255, 0.05);
                    border-radius: 10px;
                    padding: 14px 16px;
                }
                .mon-stat-label {
                    font-size: 11px;
                    color: #64748b;
                    text-transform: uppercase;
                    font-weight: 600;
                }
                .mon-stat-val {
                    font-size: 16px;
                    font-weight: 700;
                    color: #f1f5f9;
                    margin-top: 4px;
                }
                .mon-gauge-box {
                    background: rgba(15, 23, 42, 0.6);
                    border: 1px solid rgba(255, 255, 255, 0.05);
                    border-radius: 10px;
                    padding: 14px 16px;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                }
                .mon-progress-track {
                    width: 100%;
                    height: 6px;
                    background: rgba(255, 255, 255, 0.1);
                    border-radius: 3px;
                    margin-top: 10px;
                    overflow: hidden;
                }
                .mon-progress-fill {
                    height: 100%;
                    border-radius: 3px;
                    transition: width 0.4s ease;
                }
                .mon-ports-container {
                    padding: 0;
                    background: transparent;
                    border: none;
                    width: 100%;
                    overflow-x: auto;
                    -webkit-overflow-scrolling: touch;
                }
                
                /* MikroTik Chassis Styling */
                .mikrotik-chassis {
                    background: #f1f5f9;
                    border-radius: 14px;
                    border: 2px solid #cbd5e1;
                    box-shadow: inset 0 2px 4px rgba(255,255,255,0.8), 0 10px 25px -5px rgba(0,0,0,0.3);
                    padding: 12px 16px !important;
                    display: flex;
                    align-items: center;
                    min-width: 960px;
                    min-height: 150px !important;
                    box-sizing: border-box;
                    font-family: 'Inter', sans-serif;
                    position: relative;
                }
                .chassis-bracket {
                    width: 22px;
                    height: 100%;
                    min-height: 130px !important;
                    background: linear-gradient(135deg, #cbd5e1, #94a3b8);
                    border-radius: 4px;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                    align-items: center;
                    padding: 10px 0;
                    box-sizing: border-box;
                }
                .chassis-screw {
                    width: 12px;
                    height: 12px;
                    border-radius: 50%;
                    background: radial-gradient(circle at 30% 30%, #e2e8f0, #475569);
                    border: 1px solid #334155;
                    box-shadow: inset 0 1px 2px rgba(0,0,0,0.4);
                }
                .chassis-inner {
                    flex: 1;
                    background: #f8fafc;
                    border-radius: 8px;
                    border: 1px solid #cbd5e1;
                    box-shadow: inset 0 2px 6px rgba(0,0,0,0.06);
                    margin: 0 8px;
                    padding: 18px 22px !important;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    min-height: 120px !important;
                }
                .chassis-ports-section {
                    display: flex;
                    align-items: center;
                    gap: 18px;
                }
                .port-group {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                }
                .port-group-row {
                    display: flex;
                    align-items: center;
                    gap: 6px;
                }
                .group-title {
                    font-size: 10px;
                    font-weight: 800;
                    color: #64748b;
                    letter-spacing: 1.5px;
                    margin-top: 8px;
                }
                .m-port-wrap {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                }
                .m-led {
                    width: 7px;
                    height: 7px;
                    border-radius: 50%;
                    margin-bottom: 5px;
                }
                .led-on {
                    background: #10b981;
                    box-shadow: 0 0 6px #10b981, 0 0 2px #34d399;
                }
                .led-off {
                    background: #cbd5e1;
                }
                .m-port-jack {
                    width: 32px;
                    height: 28px;
                    background: #1e293b;
                    border-radius: 4px;
                    box-shadow: inset 0 2px 4px rgba(0,0,0,0.8), 0 1px 0 rgba(255,255,255,0.8);
                    position: relative;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .sfp-jack {
                    width: 44px;
                    height: 28px;
                }
                .sfp-inner {
                    width: 32px;
                    height: 14px;
                    border-radius: 2px;
                    background: #0f172a;
                    border: 1px solid #334155;
                }
                .eth-clip {
                    width: 16px;
                    height: 12px;
                    background: #0f172a;
                    border-radius: 2px 2px 0 0;
                    border-top: 1px solid #334155;
                }
                .active-jack {
                    border: 2px solid #0284c7;
                    box-shadow: 0 0 8px rgba(2, 132, 199, 0.6), inset 0 2px 4px rgba(0,0,0,0.8);
                }
                .m-port-label {
                    font-size: 10px;
                    font-weight: 700;
                    color: #64748b;
                    margin-top: 5px;
                }
                .active-lbl {
                    color: #0284c7;
                    font-weight: 800;
                }
                .chassis-right-panel {
                    display: flex;
                    align-items: center;
                    gap: 20px;
                }
                .sys-leds {
                    display: flex;
                    flex-direction: column;
                    gap: 4px;
                    font-size: 9px;
                    font-weight: 700;
                    color: #64748b;
                }
                .sys-led-item {
                    display: flex;
                    align-items: center;
                    gap: 5px;
                }
                .led-dot {
                    width: 6px;
                    height: 6px;
                    border-radius: 50%;
                }
                .live-screen-wrap {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                }
                .live-screen {
                    width: 190px !important;
                    height: 75px !important;
                    background: #3b0707;
                    border: 2px solid #5c1d1d;
                    border-radius: 6px;
                    box-shadow: inset 0 2px 6px rgba(0,0,0,0.8), 0 0 10px rgba(92, 29, 29, 0.3);
                    padding: 6px 10px !important;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                    box-sizing: border-box;
                    color: #fca5a5;
                    font-family: monospace;
                }
                .screen-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    font-size: 10px !important;
                }
                .stx { color: #38bdf8; font-weight: bold; }
                .srx { color: #f87171; font-weight: bold; }
                .screen-iface { color: #f87171; font-size: 10px !important; font-weight: bold; }
                .screen-chart-placeholder {
                    height: 28px !important;
                    position: relative;
                    background: rgba(0,0,0,0.5);
                    border-radius: 3px;
                    overflow: hidden;
                    margin: 3px 0;
                    border: 1px dashed rgba(252, 165, 165, 0.15);
                }
                .screen-line {
                    position: absolute;
                    width: 100%;
                    height: 1px;
                }
                .line-tx { top: 9px; background: #38bdf8; }
                .line-rx { top: 18px; background: #f87171; }
                .screen-footer {
                    font-size: 10px !important;
                    text-align: center;
                    color: #fca5a5;
                    white-space: nowrap;
                    font-weight: 700;
                    letter-spacing: 0.3px;
                }
                .screen-caption {
                    font-size: 9px;
                    font-weight: 800;
                    color: #64748b;
                    margin-top: 4px;
                    letter-spacing: 1.2px;
                }
                .brand-block {
                    text-align: right;
                    color: #0f172a;
                    margin-left: 10px;
                }
                .brand-title {
                    font-size: 17px;
                    font-weight: 900;
                    letter-spacing: -0.5px;
                    line-height: 1;
                    color: #0f172a;
                }
                .brand-sub {
                    font-size: 7px;
                    font-weight: 800;
                    color: #64748b;
                    letter-spacing: 1px;
                    margin-top: 3px;
                    max-width: 120px;
                    white-space: nowrap;
                    overflow: hidden;
                    text-overflow: ellipsis;
                }
                .brand-model {
                    font-size: 10px;
                    font-weight: 900;
                    color: #0f172a;
                    margin-top: 2px;
                    max-width: 120px;
                    white-space: nowrap;
                    overflow: hidden;
                    text-overflow: ellipsis;
                }
            </style>

            <div id="monitorOverlay" class="mon-overlay">
                <div class="mon-modal">
                    <!-- Header -->
                    <div class="mon-header">
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <div style="width: 44px; height: 44px; background: rgba(99, 102, 241, 0.15); color: #818cf8; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                                <i class="fas fa-server"></i>
                            </div>
                            <div>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <h3 id="monRouterName" style="margin: 0; font-size: 18px; font-weight: 700; color: #f8fafc;">---</h3>
                                    <span id="monStatusBadge" class="mon-badge mon-badge-online"><i class="fas fa-circle" style="font-size:8px;"></i> ONLINE</span>
                                </div>
                                <div id="monRouterIp" style="font-size: 13px; color: #94a3b8; margin-top: 2px;">---</div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <button onclick="openRouterMonitor(activeMonitorRouterId)" style="padding: 8px 14px; background: #10b981; border: none; border-radius: 8px; color: white; font-size: 13px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 6px;">
                                <i class="fas fa-sync-alt"></i> Refresh metrics
                            </button>
                            <button onclick="closeRouterMonitor()" style="background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 22px; padding: 4px 8px;">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Body -->
                    <div class="mon-body">
                        <!-- RUNNING STATE / PORTS -->
                        <div class="mon-card">
                            <div class="mon-card-title">
                                <i class="fas fa-network-wired" style="color: #6366f1;"></i> Running State
                            </div>
                            <div id="monPortsContainer" class="mon-ports-container">
                                <!-- Dynamic Port Boxes -->
                            </div>
                        </div>

                        <!-- HARDWARE & RESOURCE -->
                        <div class="mon-card">
                            <div class="mon-card-title">
                                <i class="fas fa-microchip" style="color: #3b82f6;"></i> Hardware & Resource
                            </div>
                            <div class="mon-grid-4" style="margin-bottom: 16px;">
                                <div class="mon-stat-box">
                                    <div class="mon-stat-label">Model</div>
                                    <div id="monModelVal" class="mon-stat-val">---</div>
                                </div>
                                <div class="mon-stat-box">
                                    <div class="mon-stat-label">RouterOS</div>
                                    <div id="monRouterOSVal" class="mon-stat-val">---</div>
                                </div>
                                <div class="mon-stat-box">
                                    <div class="mon-stat-label">Board</div>
                                    <div id="monBoardVal" class="mon-stat-val">---</div>
                                </div>
                                <div class="mon-stat-box">
                                    <div class="mon-stat-label">Serial Number</div>
                                    <div id="monSerialVal" class="mon-stat-val">---</div>
                                </div>
                            </div>
                            <div class="mon-grid-3" style="margin-bottom: 20px;">
                                <div class="mon-stat-box">
                                    <div class="mon-stat-label">Management IP</div>
                                    <div id="monMgmtIpVal" class="mon-stat-val">---</div>
                                </div>
                                <div class="mon-stat-box">
                                    <div class="mon-stat-label">Uptime</div>
                                    <div id="monUptimeVal" class="mon-stat-val">---</div>
                                </div>
                                <div class="mon-stat-box">
                                    <div class="mon-stat-label">System Type</div>
                                    <div class="mon-stat-val" style="color: #10b981;">MikroTik Router</div>
                                </div>
                            </div>

                            <!-- Gauges -->
                            <div class="mon-grid-3">
                                <div class="mon-gauge-box">
                                    <div>
                                        <div class="mon-stat-label"><i class="fas fa-microchip"></i> CPU Load</div>
                                        <div id="monCpuVal" style="font-size: 22px; font-weight: 700; color: #10b981; margin-top: 6px;">0%</div>
                                        <div id="monCpuSub" style="font-size: 12px; color: #64748b;">0% load</div>
                                    </div>
                                    <div class="mon-progress-track">
                                        <div id="monCpuBar" class="mon-progress-fill" style="width: 0%; background: #10b981;"></div>
                                    </div>
                                </div>

                                <div class="mon-gauge-box">
                                    <div>
                                        <div class="mon-stat-label"><i class="fas fa-memory"></i> Memory</div>
                                        <div id="monMemVal" style="font-size: 22px; font-weight: 700; color: #3b82f6; margin-top: 6px;">0%</div>
                                        <div id="monMemSub" style="font-size: 12px; color: #64748b;">0% used</div>
                                    </div>
                                    <div class="mon-progress-track">
                                        <div id="monMemBar" class="mon-progress-fill" style="width: 0%; background: #3b82f6;"></div>
                                    </div>
                                </div>

                                <div class="mon-gauge-box">
                                    <div>
                                        <div class="mon-stat-label"><i class="fas fa-ethernet"></i> Active Ports</div>
                                        <div id="monPortsVal" style="font-size: 22px; font-weight: 700; color: #8b5cf6; margin-top: 6px;">0/0</div>
                                        <div id="monPortsSub" style="font-size: 12px; color: #64748b;">0 ports up</div>
                                    </div>
                                    <div class="mon-progress-track">
                                        <div id="monPortsBar" class="mon-progress-fill" style="width: 0%; background: #8b5cf6;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- STAT CARDS -->
                        <div class="mon-grid-4">
                            <div class="mon-stat-box" style="display: flex; align-items: center; gap: 14px;">
                                <div style="width: 40px; height: 40px; background: rgba(59, 130, 246, 0.15); color: #3b82f6; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                                    <i class="fas fa-network-wired"></i>
                                </div>
                                <div>
                                    <div class="mon-stat-label">Active Interfaces</div>
                                    <div id="monActiveIfaceCount" class="mon-stat-val">0</div>
                                </div>
                            </div>

                            <div class="mon-stat-box" style="display: flex; align-items: center; gap: 14px;">
                                <div style="width: 40px; height: 40px; background: rgba(16, 185, 129, 0.15); color: #10b981; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div>
                                    <div class="mon-stat-label">Online PPPoE</div>
                                    <div id="monOnlinePppoeCount" class="mon-stat-val">0</div>
                                </div>
                            </div>

                            <div class="mon-stat-box" style="display: flex; align-items: center; gap: 14px;">
                                <div style="width: 40px; height: 40px; background: rgba(245, 158, 11, 0.15); color: #f59e0b; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                                    <i class="fas fa-key"></i>
                                </div>
                                <div>
                                    <div class="mon-stat-label">Total Secrets</div>
                                    <div id="monTotalSecretsCount" class="mon-stat-val">0</div>
                                </div>
                            </div>

                            <div class="mon-stat-box" style="display: flex; align-items: center; gap: 14px;">
                                <div style="width: 40px; height: 40px; background: rgba(139, 92, 246, 0.15); color: #8b5cf6; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                                    <i class="fas fa-layer-group"></i>
                                </div>
                                <div>
                                    <div class="mon-stat-label">Profiles</div>
                                    <div id="monProfilesCount" class="mon-stat-val">0</div>
                                </div>
                            </div>
                        </div>

                        <!-- NETWORK TRAFFIC CHART -->
                        <div class="mon-card">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                                <div class="mon-card-title" style="margin: 0;">
                                    <i class="fas fa-chart-line" style="color: #10b981;"></i> Network Traffic
                                </div>
                                <div style="display: flex; gap: 16px; font-size: 12px; font-weight: 600;">
                                    <div style="display: flex; align-items: center; gap: 6px; color: #10b981;">
                                        <span style="width: 10px; height: 10px; background: #10b981; border-radius: 50%; display: inline-block;"></span>
                                        RX: <span id="monRxLast">0.00 Mbps</span>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 6px; color: #f59e0b;">
                                        <span style="width: 10px; height: 10px; background: #f59e0b; border-radius: 50%; display: inline-block;"></span>
                                        TX: <span id="monTxLast">0.00 Mbps</span>
                                    </div>
                                </div>
                            </div>
                            <div style="position: relative; height: 260px; width: 100%;">
                                <canvas id="routerTrafficChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Debug Modal -->
            <div id="debugOverlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 10000; justify-content: center; align-items: center; padding: 20px; backdrop-filter: blur(5px);">
                <div style="background: var(--card-bg); color: var(--text-main); width: 100%; max-width: 800px; border-radius: 12px; border: 1px solid var(--glass-border); box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15); display: flex; flex-direction: column;">
                    <div style="padding: 15px 20px; border-bottom: 1px solid var(--glass-border); display: flex; justify-content: space-between; align-items: center;">
                        <h4 style="margin: 0; font-size: 16px; font-weight: 600;">Connection Debugger</h4>
                        <button onclick="closeDebug()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 20px;"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="debugContent" style="padding: 20px; color: var(--text-main); font-size: 14px; overflow-y: auto; max-height: 80vh;">
                        Loading...
                    </div>
                    <div style="padding: 15px 20px; border-top: 1px solid var(--glass-border); text-align: right;">
                        <button onclick="closeDebug()" style="background: rgba(255, 255, 255, 0.08); border: 1px solid var(--glass-border); color: var(--text-main); padding: 8px 20px; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 500; transition: all 0.2s ease;">Close</button>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Add/Edit Form -->
            <div class="table-container" style="max-width: 800px; margin: 0; padding: 28px; background: var(--card-bg, rgba(15, 23, 42, 0.75)); border: 1px solid var(--glass-border); border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 16px; margin-bottom: 24px; border-bottom: 1px solid var(--glass-border);">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(99, 102, 241, 0.15); display: flex; align-items: center; justify-content: center; color: #818cf8; font-size: 18px;">
                            <i class="fas <?= $edit_data ? 'fa-server' : 'fa-plus-circle' ?>"></i>
                        </div>
                        <div>
                            <h3 style="margin: 0; font-size: 18px; font-weight: 600; color: var(--text-main);"><?= $edit_data ? 'Edit Router' : 'Add New Router' ?></h3>
                            <p style="margin: 4px 0 0; font-size: 13px; color: var(--text-muted);"><?= $edit_data ? 'Update MikroTik router connection parameters' : 'Configure a new MikroTik router connection' ?></p>
                        </div>
                    </div>
                </div>

                <form action="<?= function_exists('base_url') ? base_url('company/routers') : 'index.php' ?>" method="POST">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                    <?php endif; ?>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Router Name (Session ID)</label>
                        <input type="text" name="name" class="input-field"
                            value="<?= htmlspecialchars($edit_data['name'] ?? '') ?>" placeholder="e.g. Mikrotik-Main"
                            required style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 12px 16px !important; color: var(--text-main) !important; font-size: 14px;">
                    </div>

                    <div class="admin-grid-2-1" style="margin-bottom: 20px;">
                        <div class="form-group" style="margin: 0;">
                            <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">IP Address / Hostname</label>
                            <input type="text" name="ip_address" class="input-field"
                                value="<?= htmlspecialchars($edit_data['ip_address'] ?? '') ?>" placeholder="192.168.88.1"
                                required style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 12px 16px !important; color: var(--text-main) !important; font-size: 14px;">
                        </div>
                        <div class="form-group" style="margin: 0;">
                            <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">API Port</label>
                            <input type="number" name="port" class="input-field"
                                value="<?= htmlspecialchars($edit_data['port'] ?? '8728') ?>" required style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 12px 16px !important; color: var(--text-main) !important; font-size: 14px;">
                        </div>
                    </div>
                    <?php
                    $existing_backups = [];
                    if (!empty($edit_data['backup_endpoints'])) {
                        $decoded_bk = json_decode($edit_data['backup_endpoints'], true);
                        if (is_array($decoded_bk)) $existing_backups = $decoded_bk;
                    }
                    ?>
                    <div style="margin-bottom: 20px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                            <label style="font-size: 13px; font-weight: 500; color: var(--text-muted); margin: 0;">Backup IP &amp; Port (Failover)</label>
                            <button type="button" onclick="addBackupEndpointRow()" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.35); border-radius: 8px; padding: 6px 12px; font-size: 12px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                                <i class="fas fa-plus"></i> Add Backup IP &amp; Port
                            </button>
                        </div>
                        <div id="backupEndpointsContainer" style="display: flex; flex-direction: column; gap: 10px;">
                            <?php foreach ($existing_backups as $bk): ?>
                            <div class="backup-endpoint-row" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 10px; align-items: center;">
                                <input type="text" name="backup_ip[]" class="input-field" value="<?= htmlspecialchars($bk['ip'] ?? '') ?>" placeholder="Backup IP / Hostname" style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 10px 14px !important; color: var(--text-main) !important; font-size: 13px;">
                                <input type="number" name="backup_port[]" class="input-field" value="<?= htmlspecialchars($bk['port'] ?? '8728') ?>" placeholder="8728" min="1" max="65535" style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 10px 14px !important; color: var(--text-main) !important; font-size: 13px;">
                                <button type="button" onclick="this.closest('.backup-endpoint-row').remove()" title="Remove" style="background: rgba(239, 68, 68, 0.12); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 10px; padding: 10px 12px; cursor: pointer;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <script>
                    function addBackupEndpointRow(ip = '', port = '8728') {
                        const container = document.getElementById('backupEndpointsContainer');
                        if (!container) return;
                        const row = document.createElement('div');
                        row.className = 'backup-endpoint-row';
                        row.style.cssText = 'display: grid; grid-template-columns: 2fr 1fr auto; gap: 10px; align-items: center;';
                        row.innerHTML = `
                            <input type="text" name="backup_ip[]" class="input-field" value="${String(ip).replace(/"/g, '&quot;')}" placeholder="Backup IP / Hostname" style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 10px 14px !important; color: var(--text-main) !important; font-size: 13px;">
                            <input type="number" name="backup_port[]" class="input-field" value="${String(port).replace(/"/g, '&quot;')}" placeholder="8728" min="1" max="65535" style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 10px 14px !important; color: var(--text-main) !important; font-size: 13px;">
                            <button type="button" onclick="this.closest('.backup-endpoint-row').remove()" title="Remove" style="background: rgba(239, 68, 68, 0.12); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 10px; padding: 10px 12px; cursor: pointer;">
                                <i class="fas fa-trash"></i>
                            </button>
                        `;
                        container.appendChild(row);
                    }
                    </script>

                    <div class="admin-grid" style="margin-bottom: 20px;">
                        <div class="form-group" style="margin: 0;">
                            <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Router Username</label>
                            <input type="text" name="username" class="input-field"
                                value="<?= htmlspecialchars($edit_data['username'] ?? '') ?>" required style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 12px 16px !important; color: var(--text-main) !important; font-size: 14px;">
                        </div>
                        <div class="form-group" style="margin: 0;">
                            <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Router Password</label>
                            <div style="position: relative; display: flex; align-items: center; width: 100%;">
                                <input type="password" name="password" id="router_password" class="input-field"
                                    value="<?= htmlspecialchars($edit_data['password'] ?? '') ?>" required style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 12px 42px 12px 16px !important; color: var(--text-main) !important; font-size: 14px;">
                                <i class="fas fa-eye-slash" id="toggle_password_eye" 
                                   style="position: absolute; right: 14px; cursor: pointer; color: var(--text-muted); font-size: 15px; opacity: 0.7; transition: opacity 0.2s;" 
                                   onclick="togglePasswordVisibility()"
                                   onmouseover="this.style.opacity='1'"
                                   onmouseout="this.style.opacity='0.7'"></i>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 24px; margin-bottom: 20px; padding-top: 16px; border-top: 1px dashed var(--glass-border);">
                        <h4 style="font-size: 14px; font-weight: 700; color: #a5b4fc; margin: 0 0 16px 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-building"></i> Branch Details
                        </h4>
                        
                        <div class="admin-grid" style="margin-bottom: 16px;">
                            <div class="form-group" style="margin: 0;">
                                <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Branch Code</label>
                                <input type="text" name="branch_code" class="input-field"
                                    value="<?= htmlspecialchars($edit_data['branch_code'] ?? '') ?>" placeholder="e.g. BR-01"
                                    style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 12px 16px !important; color: var(--text-main) !important; font-size: 14px;">
                            </div>
                            <div class="form-group" style="margin: 0;">
                                <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Contact Phone</label>
                                <input type="text" name="branch_phone" class="input-field"
                                    value="<?= htmlspecialchars($edit_data['branch_phone'] ?? '') ?>" placeholder="e.g. +8801700000000"
                                    style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 12px 16px !important; color: var(--text-main) !important; font-size: 14px;">
                            </div>
                        </div>

                        <div class="admin-grid" style="margin-bottom: 16px;">
                            <div class="form-group" style="margin: 0;">
                                <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Contact Email</label>
                                <input type="email" name="branch_email" class="input-field"
                                    value="<?= htmlspecialchars($edit_data['branch_email'] ?? '') ?>" placeholder="e.g. branch@isp.com"
                                    style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 12px 16px !important; color: var(--text-main) !important; font-size: 14px;">
                            </div>
                            <div class="form-group" style="margin: 0;">
                                <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Status</label>
                                <select name="status" class="input-field" style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 12px 16px !important; color: var(--text-main) !important; font-size: 14px;">
                                    <option value="enabled" <?= ($edit_data['status'] ?? '') == 'enabled' ? 'selected' : '' ?>>Enabled</option>
                                    <option value="disabled" <?= ($edit_data['status'] ?? '') == 'disabled' ? 'selected' : '' ?>>Disabled</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 24px;">
                            <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Branch Address / Location</label>
                            <textarea name="branch_address" class="input-field" rows="2" placeholder="Enter branch full address or location"
                                style="width: 100%; background: rgba(15, 23, 42, 0.6) !important; border: 1px solid var(--glass-border) !important; border-radius: 10px !important; padding: 12px 16px !important; color: var(--text-main) !important; font-size: 14px; resize: vertical;"><?= htmlspecialchars($edit_data['branch_address'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div style="display: flex; gap: 12px; align-items: center; pt: 8px;">
                        <button type="submit" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #ffffff; padding: 12px 28px; font-weight: 600; font-size: 14px; border: none; border-radius: 10px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.35); transition: all 0.25s ease;">
                            <i class="fas fa-save"></i> Save Router
                        </button>
                        <a href="<?= function_exists('base_url') ? base_url('company/routers') : 'index.php' ?>" 
                           style="background: rgba(255, 255, 255, 0.05); color: var(--text-muted); padding: 12px 24px; font-weight: 500; font-size: 14px; border: 1px solid var(--glass-border); border-radius: 10px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all 0.25s ease;">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
            <script>
            function togglePasswordVisibility() {
                const passwordInput = document.getElementById('router_password');
                const eyeIcon = document.getElementById('toggle_password_eye');
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    eyeIcon.classList.remove('fa-eye-slash');
                    eyeIcon.classList.add('fa-eye');
                } else {
                    passwordInput.type = 'password';
                    eyeIcon.classList.remove('fa-eye');
                    eyeIcon.classList.add('fa-eye-slash');
                }
            }

            function checkSingleRouterStatus(routerId) {
                const statusCell = document.getElementById('router-status-' + routerId);
                const connBadge = document.getElementById('router-conn-badge-' + routerId);
                if (statusCell) {
                    statusCell.innerHTML = '<span style="color: #38bdf8; font-size: 13px;"><i class="fas fa-spinner fa-spin"></i> Checking...</span>';
                }
                const checkUrl = '<?= function_exists('base_url') ? base_url('company/api/check_router.php?id=') : '../api/check_router.php?id=' ?>' + routerId + '&_=' + Date.now();
                
                fetch(checkUrl)
                    .then(r => r.json())
                    .then(data => {
                        if (data.is_online) {
                            if (statusCell) {
                                statusCell.innerHTML = '<span style="color: #10b981; font-weight: 600; font-size: 13px;"><i class="fas fa-signal"></i> Online <a href="javascript:void(0)" onclick="checkSingleRouterStatus(' + routerId + ')" title="Re-check"><i class="fas fa-sync-alt" style="font-size: 11px; opacity: 0.7; margin-left: 3px;"></i></a></span>';
                            }
                            if (connBadge) {
                                connBadge.style.color = '#10b981';
                                connBadge.innerHTML = '<i class="fas fa-check-circle"></i> Connected';
                            }
                        } else {
                            if (statusCell) {
                                statusCell.innerHTML = '<span style="color: #ef4444; font-weight: 600; font-size: 13px;"><i class="fas fa-times-circle"></i> Offline <a href="javascript:void(0)" onclick="checkSingleRouterStatus(' + routerId + ')" title="Re-check"><i class="fas fa-sync-alt" style="font-size: 11px; opacity: 0.7; margin-left: 3px;"></i></a></span>';
                            }
                            if (connBadge) {
                                connBadge.style.color = '#ef4444';
                                connBadge.innerHTML = '<i class="fas fa-times-circle"></i> Disconnected';
                            }
                        }
                    })
                    .catch(err => {
                        if (statusCell) {
                            statusCell.innerHTML = '<span style="color: #ef4444; font-weight: 600; font-size: 13px;"><i class="fas fa-times-circle"></i> Offline <a href="javascript:void(0)" onclick="checkSingleRouterStatus(' + routerId + ')" title="Re-check"><i class="fas fa-sync-alt" style="font-size: 11px; opacity: 0.7; margin-left: 3px;"></i></a></span>';
                        }
                        if (connBadge) {
                            connBadge.style.color = '#ef4444';
                            connBadge.innerHTML = '<i class="fas fa-times-circle"></i> Disconnected';
                        }
                    });
            }

            document.addEventListener('DOMContentLoaded', function() {
                function pollAllRouters() {
                    const statusCells = document.querySelectorAll('[id^="router-status-"]');
                    statusCells.forEach(cell => {
                        const rId = cell.id.replace('router-status-', '');
                        if (rId && !cell.textContent.includes('Disabled')) {
                            checkSingleRouterStatus(rId);
                        }
                    });
                }
                setTimeout(pollAllRouters, 1000);
                setInterval(pollAllRouters, 12000);
            });
            </script>
        <?php endif; ?>
    </main>
</body>

</html>
