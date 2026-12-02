<?php
// company/olt/onus.php
$company     = $company ?? [];
$site_name   = $site_name ?? 'NUR LAB ISP';
$olt         = $olt ?? [];
$customers   = $customers ?? [];
$linked_onus = $linked_onus ?? [];

$olt_id = $olt['id'] ?? 0;
$is_online = $is_online ?? false;

// Build list of ONUs to show
$simulated_onus = [];
$pon_ports = [];

$raw_onus_to_show = [];
foreach ($linked_onus as $mac => $link) {
    $raw_onus_to_show[] = [
        'mac'       => $mac,
        'port'      => strstr($link['onu_interface'] ?? 'epon_0/0/1:1', ':', true) ?: 'epon_0/0/1',
        'onu_id'    => substr(strrchr($link['onu_interface'] ?? 'epon_0/0/1:1', ':'), 1) ?: 1,
        'interface' => $link['onu_interface'] ?? 'epon_0/0/1:1',
        'status'    => $link['onu_status'] ?? 'offline',
        'notes'     => $link['notes'] ?? '',
        'rx_power'  => $link['rx_power'] ?? $link['olt_rx_power'] ?? null,
        'tx_power'  => $link['tx_power'] ?? $link['olt_tx_power'] ?? null,
        'temp'      => $link['temperature'] ?? $link['olt_temperature'] ?? null,
        'distance'  => $link['distance'] ?? $link['olt_distance'] ?? null,
        'voltage'   => $link['voltage'] ?? $link['olt_voltage'] ?? null,
        'updated_at'=> $link['updated_at'] ?? null,
        'customer_id' => $link['customer_id'] ?? null,
    ];
    if (!empty($link['onu_interface'])) {
        $p = strstr($link['onu_interface'], ':', true) ?: 'epon_0/0/1';
        $pon_ports[] = $p;
    }
}

$pon_ports = array_unique($pon_ports);
sort($pon_ports);

if (empty($pon_ports)) {
    $is_epon = (stripos($olt['name'] ?? '', 'epon') !== false || stripos($olt['protocol'] ?? '', 'epon') !== false || stripos($olt['olt_brand'] ?? '', 'bdcom') !== false);
    if ($is_epon) {
        $pon_ports = ['epon_0/1', 'epon_0/2', 'epon_0/3', 'epon_0/4'];
    } else {
        $pon_ports = ['gpon-olt_1/1/1', 'gpon-olt_1/1/2', 'gpon-olt_1/1/3', 'gpon-olt_1/1/4'];
    }
}

$idx = 1;
foreach ($raw_onus_to_show as $item) {
    $mac    = $item['mac'];
    $port   = $item['port']   ?? 'epon_0/0/1';
    $onu_id = $item['onu_id'] ?? 1;
    $status = $item['status'] ?? 'offline';

    $rx          = $item['rx_power'];
    $tx_power    = $item['tx_power'];
    $temperature = $item['temp'];
    $distance    = $item['distance'];
    $voltage     = $item['voltage'];

    if ($rx !== null && $rx !== '' && is_numeric($rx)) {
        if ($rx >= -20)      $signal_quality = 'excellent';
        elseif ($rx >= -24)  $signal_quality = 'good';
        elseif ($rx >= -28)  $signal_quality = 'weak';
        else                 $signal_quality = 'critical';
    } else {
        $signal_quality = 'none';
    }

    $mapped_customer_id       = $item['customer_id'];
    $mapped_customer_username = '';
    $mapped_customer_fullname = '';
    $notes = $item['notes'];

    if ($mapped_customer_id) {
        foreach ($customers as $c) {
            if ($c['id'] == $mapped_customer_id) {
                $mapped_customer_username = $c['username'];
                $mapped_customer_fullname = $c['fullname'];
                break;
            }
        }
    }

    $simulated_onus[] = [
        'onu_index'         => $idx++,
        'onu_port'          => $port,
        'onu_id'            => $onu_id,
        'onu_interface'     => $item['interface'] ?? ($port . ':' . $onu_id),
        'mac'               => $mac,
        'status'            => $status,
        'rx_power'          => ($rx !== null && $rx !== '' && is_numeric($rx)) ? number_format((float)$rx, 2) : 'N/A',
        'signal_quality'    => $signal_quality,
        'distance'          => $distance,
        'temperature'       => $temperature,
        'tx_power'          => $tx_power,
        'voltage'           => $voltage,
        'updated_at'        => $item['updated_at'] ?? null,
        'customer_id'       => $mapped_customer_id,
        'customer_username' => $mapped_customer_username,
        'customer_fullname' => $mapped_customer_fullname,
        'notes'             => $notes
    ];
}
$current_page = 'olt';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'Company') ?> | ONUs List - <?= htmlspecialchars($olt['name'] ?? 'OLT') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        .page-header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 15px;
            flex-wrap: wrap;
        }
        .olt-summary-card {
            background: var(--card-bg, rgba(15, 23, 42, 0.75));
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            backdrop-filter: blur(8px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }
        .filter-panel {
            background: var(--card-bg, rgba(15, 23, 42, 0.75));
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.04);
        }
        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .filter-field {
            background: var(--bg-dark, #0f172a);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: var(--text-main, #fff);
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 13px;
            outline: none;
            transition: all 0.3s;
        }
        .filter-field:focus {
            border-color: var(--primary, #6366f1);
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2);
        }
        .onu-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .onu-table th, .onu-table td {
            padding: 14px 18px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 13.5px;
            color: var(--text-main, #fff);
        }
        .onu-table th {
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }
        .onu-table tr:hover {
            background: rgba(255, 255, 255, 0.01);
        }
        .badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .badge-success { background: rgba(16, 185, 129, 0.15); color: #10b981; }
        .badge-warning { background: rgba(245, 158, 11, 0.15); color: #f59e0b; }
        .badge-danger { background: rgba(239, 68, 68, 0.15); color: #ef4444; }
        .badge-secondary { background: rgba(148, 163, 184, 0.15); color: #94a3b8; }
        
        .signal-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .signal-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }
        .signal-excellent { background: #10b981; box-shadow: 0 0 6px #10b981; }
        .signal-good { background: #34d399; box-shadow: 0 0 6px #34d399; }
        .signal-weak { background: #f59e0b; box-shadow: 0 0 6px #f59e0b; }
        .signal-critical { background: #ef4444; box-shadow: 0 0 8px #ef4444; animation: pulse-red 1.5s infinite; }
        @keyframes pulse-red { 0%, 100% { opacity: 1; } 50% { opacity: 0.4; } }
        .signal-none { background: #64748b; }
        .optical-tooltip {
            position: relative;
            cursor: default;
        }
        .optical-tooltip:hover .tooltip-box {
            display: block;
        }
        .tooltip-box {
            display: none;
            position: absolute;
            bottom: calc(100% + 8px);
            left: 50%;
            transform: translateX(-50%);
            background: rgba(15, 23, 42, 0.97);
            border: 1px solid rgba(99, 102, 241, 0.3);
            border-radius: 10px;
            padding: 12px 14px;
            min-width: 180px;
            z-index: 100;
            box-shadow: 0 8px 24px rgba(0,0,0,0.5);
            font-size: 12px;
            line-height: 1.7;
        }
        .tooltip-box::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            border: 6px solid transparent;
            border-top-color: rgba(99, 102, 241, 0.3);
        }
        .tooltip-row { display: flex; justify-content: space-between; gap: 12px; }
        .tooltip-label { color: #64748b; }
        .tooltip-value { color: #fff; font-weight: 600; font-family: 'JetBrains Mono', monospace; }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(8px);
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: var(--card-bg, rgba(15, 23, 42, 0.9));
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 30px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            color: var(--text-main, #fff);
        }
    </style>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header-container">
            <div>
                <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 5px;">
                    <a href="<?= function_exists('base_url') ? base_url('company/olt') : 'index.php' ?>" style="color: var(--primary, #6366f1); text-decoration: none;"><i class="fas fa-arrow-left"></i> OLT integrations</a> / Connected ONUs
                </div>
                <h2 style="margin: 0; font-size: 24px; font-weight: 700; color: var(--text-main, #fff); display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-microchip" style="color: #10b981;"></i> Connected ONUs List
                </h2>
            </div>
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <label style="display: flex; align-items: center; gap: 8px; color: var(--text-muted); font-size: 13px; cursor: pointer; user-select: none; background: var(--card-bg, rgba(15, 23, 42, 0.75)); border: 1px solid rgba(255, 255, 255, 0.08); padding: 8px 12px; border-radius: 8px; margin: 0;">
                    <input type="checkbox" id="autoRefreshCheck" style="accent-color: var(--primary, #6366f1); width: 15px; height: 15px; cursor: pointer; margin: 0;">
                    <span id="autoRefreshLabel">Auto Refresh (5m)</span>
                </label>
                <button id="btnClear" class="login-btn" onclick="clearOltData()" style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.25); color: #ef4444; width: auto; padding: 10px 18px; display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                    <i id="clearIcon" class="fas fa-trash-alt"></i> <span id="clearText">Clear Previous Data</span>
                </button>
                <button id="btnRefresh" class="login-btn" onclick="syncOltData()" style="background: rgba(99, 102, 241, 0.15); border: 1px solid rgba(99, 102, 241, 0.2); color: var(--primary, #6366f1); width: auto; padding: 10px 18px; display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                    <i id="refreshIcon" class="fas fa-sync"></i> <span id="refreshText">Refresh List</span>
                </button>
            </div>
        </div>

        <!-- OLT Device Info Header Card -->
        <div class="olt-summary-card">
            <div style="display: flex; align-items: center; gap: 20px;">
                <div style="background: rgba(16, 185, 129, 0.1); width: 60px; height: 60px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 28px; color: #10b981;">
                    <i class="fas fa-server"></i>
                </div>
                <div>
                    <h3 style="margin: 0; color: var(--text-main, #fff); font-size: 18px; font-weight: 600;">
                        <?= htmlspecialchars($olt['name'] ?? 'OLT') ?>
                        <span class="badge badge-secondary" style="margin-left: 10px;"><?= strtoupper(htmlspecialchars($olt['olt_brand'] ?? 'GENERIC')) ?></span>
                    </h3>
                    <p style="margin: 5px 0 0 0; color: var(--text-muted); font-size: 13px; display: flex; gap: 20px;">
                        <span><i class="fas fa-link" style="margin-right: 5px;"></i>Host: <?= htmlspecialchars($olt['ip_address'] ?? '0.0.0.0') ?>:<?= $olt['port'] ?? 23 ?></span>
                        <span><i class="fas fa-cog" style="margin-right: 5px;"></i>Protocol: <?= strtoupper(htmlspecialchars($olt['protocol'] ?? 'TELNET')) ?></span>
                    </p>
                </div>
            </div>
            <div>
                <?php if ($is_online): ?>
                    <span class="badge badge-success" style="font-size: 13px; padding: 8px 14px;"><i class="fas fa-check-circle"></i> OLT ONLINE</span>
                <?php else: ?>
                    <span class="badge badge-danger" style="font-size: 13px; padding: 8px 14px;"><i class="fas fa-times-circle"></i> OLT OFFLINE</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filters panel -->
        <div class="filter-panel">
            <div class="filter-group" style="flex: 1; min-width: 200px;">
                <i class="fas fa-search" style="color: #94a3b8; margin-right: -35px; z-index: 10;"></i>
                <input type="text" id="searchFilter" placeholder="Search by MAC Address, PON Port or Username..." class="filter-field" style="width: 100%; padding-left: 40px;">
            </div>
            
            <div class="filter-group">
                <label style="font-size: 12px; color: #94a3b8;">Status</label>
                <select id="statusFilter" class="filter-field">
                    <option value="">All Statuses</option>
                    <option value="online">Online</option>
                    <option value="offline">Offline</option>
                    <option value="dying-gasp">Dying Gasp</option>
                    <option value="los">LOS (Signal Loss)</option>
                </select>
            </div>

            <div class="filter-group">
                <label style="font-size: 12px; color: #94a3b8;">PON Port</label>
                <select id="portFilter" class="filter-field">
                    <option value="">All PON Ports</option>
                    <?php foreach ($pon_ports as $p): ?>
                        <option value="<?= htmlspecialchars($p) ?>"><?= htmlspecialchars($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="font-size: 12px; color: #64748b; font-weight: 500;" id="filteredCount">
                Showing <?= count($simulated_onus) ?> ONUs
            </div>
        </div>

        <!-- ONUs List Table Card -->
        <div style="background: var(--card-bg, rgba(15, 23, 42, 0.75)); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; overflow: hidden; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);">
            <div style="overflow-x: auto;">
                <table class="onu-table" id="onuTable">
                    <thead>
                        <tr>
                            <th>PON Interface</th>
                            <th>MAC Address</th>
                            <th>Status</th>
                            <th>RX Power (Signal)</th>
                            <th>TX Power</th>
                            <th>Temperature</th>
                            <th>Linked Customer</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($simulated_onus) > 0): ?>
                            <?php foreach ($simulated_onus as $onu): ?>
                                <tr class="onu-row" data-mac="<?= htmlspecialchars($onu['mac']) ?>" data-port="<?= htmlspecialchars(strtolower(trim($onu['onu_port']))) ?>" data-status="<?= htmlspecialchars($onu['status']) ?>" data-username="<?= htmlspecialchars($onu['customer_username']) ?>">
                                    <td style="font-weight: 600; font-family: 'JetBrains Mono', monospace;">
                                        <i class="fas fa-ethernet" style="color: #6366f1; margin-right: 5px;"></i><?= htmlspecialchars($onu['onu_interface']) ?>
                                    </td>
                                    <td style="font-family: 'JetBrains Mono', monospace; font-weight: 500;">
                                        <?= htmlspecialchars($onu['mac']) ?>
                                    </td>
                                    <td>
                                        <?php if ($onu['status'] === 'online'): ?>
                                            <span class="badge badge-success"><i class="fas fa-check"></i> Online</span>
                                        <?php elseif ($onu['status'] === 'offline'): ?>
                                            <span class="badge badge-secondary"><i class="fas fa-power-off"></i> Offline</span>
                                        <?php elseif ($onu['status'] === 'dying-gasp'): ?>
                                            <span class="badge badge-warning" title="Power Failure at ONU"><i class="fas fa-bolt"></i> Dying Gasp</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger" title="Fiber Cut / Laser Loss"><i class="fas fa-ban"></i> LOS</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="signal-indicator optical-tooltip">
                                            <span class="signal-dot signal-<?= $onu['signal_quality'] ?>"></span>
                                            <span style="font-family: 'JetBrains Mono', monospace; font-weight: 600; color: <?= $onu['status'] === 'online' ? 'var(--text-main)' : 'var(--text-muted)' ?>">
                                                <?= $onu['rx_power'] ?> <?= $onu['rx_power'] !== 'N/A' ? 'dBm' : '' ?>
                                            </span>
                                            <?php if ($onu['status'] === 'online'): ?>
                                                <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase;">(<?= $onu['signal_quality'] ?>)</span>
                                            <?php endif; ?>
                                            <?php if ($onu['temperature'] !== null || $onu['tx_power'] !== null): ?>
                                            <div class="tooltip-box">
                                                <div style="font-size: 11px; color: #6366f1; font-weight: 700; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-satellite-dish" style="margin-right: 4px;"></i>OLT Live Data</div>
                                                <?php if ($onu['rx_power'] !== 'N/A'): ?>
                                                <div class="tooltip-row"><span class="tooltip-label">OLT Rx Power</span><span class="tooltip-value"><?= $onu['rx_power'] ?> dBm</span></div>
                                                <?php endif; ?>
                                                <?php if ($onu['tx_power'] !== null): ?>
                                                <div class="tooltip-row"><span class="tooltip-label">ONU Tx Power</span><span class="tooltip-value"><?= number_format($onu['tx_power'], 2) ?> dBm</span></div>
                                                <?php endif; ?>
                                                <?php if ($onu['temperature'] !== null): ?>
                                                <div class="tooltip-row"><span class="tooltip-label">Temperature</span><span class="tooltip-value"><?= number_format($onu['temperature'], 1) ?> °C</span></div>
                                                <?php endif; ?>
                                                <?php if ($onu['voltage'] !== null): ?>
                                                <div class="tooltip-row"><span class="tooltip-label">Voltage</span><span class="tooltip-value"><?= number_format($onu['voltage'], 2) ?> V</span></div>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td style="font-family: 'JetBrains Mono', monospace; font-size: 13px; font-weight: 500;">
                                        <i class="fas fa-broadcast-tower" style="color: #38bdf8; margin-right: 5px; font-size: 11px;"></i><?= ($onu['tx_power'] !== null && $onu['tx_power'] !== '') ? number_format((float)$onu['tx_power'], 2) . ' dBm' : 'N/A' ?>
                                    </td>
                                    <td style="font-family: 'JetBrains Mono', monospace; font-size: 13px; font-weight: 500;">
                                        <i class="fas fa-thermometer-half" style="color: #f43f5e; margin-right: 5px; font-size: 11px;"></i><?= ($onu['temperature'] !== null && $onu['temperature'] !== '') ? number_format((float)$onu['temperature'], 1) . ' °C' : 'N/A' ?>
                                    </td>
                                    <td>
                                        <?php if ($onu['customer_id']): ?>
                                            <div style="display: flex; flex-direction: column;">
                                                <span style="font-weight: 600; color: var(--text-main);"><i class="fas fa-user" style="color: var(--primary, #6366f1); margin-right: 6px; font-size: 12px;"></i><?= htmlspecialchars($onu['customer_username']) ?></span>
                                                <span style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($onu['customer_fullname'] ?: 'No Fullname') ?></span>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-style: italic;"><i class="fas fa-link-slash" style="margin-right: 5px;"></i>Unmapped</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-flex; gap: 5px;">
                                            <button type="button" class="login-btn" onclick="openLinkModal(<?= htmlspecialchars(json_encode($onu)) ?>)" style="background: rgba(99, 102, 241, 0.1); border: 1px solid rgba(99, 102, 241, 0.2); color: var(--primary, #6366f1); padding: 6px 10px; width: auto; font-size: 12px; display: inline-flex; align-items: center; gap: 4px; cursor: pointer;">
                                                <i class="fas fa-link"></i> Map Client
                                            </button>
                                            <button type="button" class="login-btn" onclick="rebootOnu('<?= htmlspecialchars($onu['mac']) ?>', '<?= htmlspecialchars($onu['onu_interface']) ?>')" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; padding: 6px 10px; width: auto; font-size: 12px; display: inline-flex; align-items: center; gap: 4px; cursor: pointer;">
                                                <i class="fas fa-power-off"></i> Reboot
                                            </button>
                                            <button type="button" class="login-btn" onclick="deleteOnu('<?= htmlspecialchars($onu['mac']) ?>', '<?= htmlspecialchars($onu['onu_interface']) ?>')" style="background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.35); color: #f87171; padding: 6px 10px; width: auto; font-size: 12px; display: inline-flex; align-items: center; gap: 4px; cursor: pointer;">
                                                <i class="fas fa-trash-alt"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 40px; font-style: italic;">
                                    No ONUs found for this OLT.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Mapping customer Modal -->
    <div id="linkModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 12px;">
                <h3 style="margin: 0; font-size: 18px; font-weight: 700; color: #fff;"><i class="fas fa-link" style="color: var(--primary, #6366f1); margin-right: 8px;"></i>Map ONU to Customer</h3>
                <span onclick="closeModal('linkModal')" style="cursor: pointer; color: var(--text-muted); font-size: 18px;"><i class="fas fa-times"></i></span>
            </div>
            
            <form id="linkForm" onsubmit="submitLink(event)">
                <input type="hidden" name="onu_mac" id="modal_onu_mac">

                <div style="background: rgba(15, 23, 42, 0.4); border: 1px solid rgba(255,255,255,0.05); padding: 12px 15px; border-radius: 8px; margin-bottom: 20px;">
                    <div style="font-size: 12px; color: #94a3b8; text-transform: uppercase; font-weight: 600;">Selected ONU MAC</div>
                    <div id="modal_mac_display" style="font-size: 16px; font-weight: 700; color: #fff; font-family: 'JetBrains Mono', monospace; margin-top: 4px;">MAC</div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 3px;" id="modal_interface_display">Interface: GPON 1/1/1:5</div>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 12px; font-weight: 600; color: #9ca3af; text-transform: uppercase;">Select Customer Account</label>
                    <input type="text" id="customer_search" placeholder="🔍 Search by username or name..." class="filter-field" style="width: 100%; height: 38px; margin-bottom: 8px; font-size: 13px;">
                    <select name="customer_id" id="modal_customer_id" class="filter-field" style="width: 100%; height: 42px;">
                        <option value="">-- Select Unmapped Client --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['username']) ?> (<?= htmlspecialchars($c['fullname'] ?: 'No Fullname') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: flex; gap: 12px; margin-bottom: 20px;">
                    <div style="flex: 1;">
                        <label style="display: block; margin-bottom: 6px; font-size: 11px; font-weight: 600; color: #9ca3af; text-transform: uppercase;">Rx Power / Signal (dBm)</label>
                        <input type="number" step="0.01" name="rx_power" id="modal_rx_power" class="filter-field" style="width: 100%; height: 38px;" placeholder="e.g., -18.50">
                    </div>
                    <div style="flex: 1;">
                        <label style="display: block; margin-bottom: 6px; font-size: 11px; font-weight: 600; color: #9ca3af; text-transform: uppercase;">Distance (meters)</label>
                        <input type="number" name="distance" id="modal_distance" class="filter-field" style="width: 100%; height: 38px;" placeholder="e.g., 1250">
                    </div>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 12px; font-weight: 600; color: #9ca3af; text-transform: uppercase;">Internal Notes / Splice Point</label>
                    <textarea name="notes" id="modal_notes" class="filter-field" style="width: 100%; min-height: 70px; resize: vertical;" placeholder="e.g., Connected via Box-04 Splitter port 3"></textarea>
                </div>

                <button type="submit" class="login-btn" style="width: 100%; height: 42px; font-weight: 600; font-size: 14px; margin-top: 10px; cursor: pointer;">Save Mapping</button>
                <div style="text-align: center; margin-top: 12px; cursor: pointer; color: var(--text-muted); font-size: 13px;" onclick="closeModal('linkModal')">Cancel</div>
            </form>
        </div>
    </div>

    <script>
        function openLinkModal(onu) {
            const searchInput = document.getElementById('customer_search');
            if (searchInput) {
                searchInput.value = '';
                searchInput.dispatchEvent(new Event('input'));
            }
            document.getElementById('modal_onu_mac').value = onu.mac;
            document.getElementById('modal_mac_display').textContent = onu.mac;
            document.getElementById('modal_interface_display').textContent = 'Interface: ' + onu.onu_interface + (onu.distance ? ' | distance: ' + onu.distance + 'm' : '');
            document.getElementById('modal_customer_id').value = onu.customer_id || "";
            document.getElementById('modal_notes').value = onu.notes || "";
            document.getElementById('modal_rx_power').value = (onu.rx_power && onu.rx_power !== 'N/A') ? onu.rx_power : "";
            document.getElementById('modal_distance').value = onu.distance || "";
            document.getElementById('linkModal').style.display = 'flex';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        function submitLink(event) {
            event.preventDefault();
            const form = document.getElementById('linkForm');
            const formData = new FormData(form);

            fetch('<?= function_exists('base_url') ? base_url('company/olt/onus') : 'onus.php' ?>?olt_id=<?= $olt_id ?>&action=link_customer', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    closeModal('linkModal');
                    alert(data.msg);
                    location.reload();
                } else {
                    alert(data.msg);
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred while linking customer.');
            });
        }

        function rebootOnu(mac, iface) {
            if (!confirm('Are you sure you want to reboot ONU: ' + mac + ' (' + iface + ')? This will cause a brief service disruption.')) {
                return;
            }

            fetch('<?= function_exists('base_url') ? base_url('company/olt/onus') : 'onus.php' ?>?olt_id=<?= $olt_id ?>&action=reboot_onu&mac=' + encodeURIComponent(mac) + '&interface=' + encodeURIComponent(iface))
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.msg);
                } else {
                    alert('Failed to reboot ONU: ' + (data.msg || ''));
                }
            });
        }

        function deleteOnu(mac, iface) {
            if (!confirm('Are you sure you want to delete/deregister ONU: ' + mac + ' (' + iface + ')? This will delete the mapping and remove it from the OLT device configuration.')) {
                return;
            }

            fetch('<?= function_exists('base_url') ? base_url('company/olt/onus') : 'onus.php' ?>?olt_id=<?= $olt_id ?>&action=delete_onu&mac=' + encodeURIComponent(mac) + '&interface=' + encodeURIComponent(iface))
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.msg);
                    location.reload();
                } else {
                    alert('Failed to delete ONU: ' + (data.msg || ''));
                }
            });
        }

        const searchInput = document.getElementById('searchFilter');
        const statusSelect = document.getElementById('statusFilter');
        const portSelect = document.getElementById('portFilter');
        const countDisplay = document.getElementById('filteredCount');

        function filterTable() {
            const query = searchInput.value.toLowerCase().trim();
            const statusVal = statusSelect.value;
            const portVal = portSelect.value;
            let visibleCount = 0;
            const currentRows = document.querySelectorAll('.onu-row');

            currentRows.forEach(row => {
                const mac = row.getAttribute('data-mac').toLowerCase();
                const port = row.getAttribute('data-port');
                const status = row.getAttribute('data-status');
                const username = row.getAttribute('data-username').toLowerCase();

                const matchesSearch = mac.includes(query) || username.includes(query) || port.includes(query);
                const matchesStatus = !statusVal || status === statusVal;
                const matchesPort = !portVal || port === portVal;

                if (matchesSearch && matchesStatus && matchesPort) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            countDisplay.textContent = `Showing ${visibleCount} ONUs`;
        }

        searchInput.addEventListener('input', filterTable);
        statusSelect.addEventListener('change', filterTable);
        portSelect.addEventListener('change', filterTable);

        let allCustomers = [];
        document.addEventListener('DOMContentLoaded', () => {
            const select = document.getElementById('modal_customer_id');
            if (select) {
                for (let i = 0; i < select.options.length; i++) {
                    const opt = select.options[i];
                    allCustomers.push({
                        value: opt.value,
                        text: opt.textContent
                    });
                }
            }
            
            const searchInputCust = document.getElementById('customer_search');
            if (searchInputCust) {
                searchInputCust.addEventListener('input', function() {
                    const filter = this.value.toLowerCase();
                    const selectEl = document.getElementById('modal_customer_id');
                    const currentValue = selectEl.value;
                    
                    selectEl.innerHTML = '';
                    
                    allCustomers.forEach(cust => {
                        if (cust.value === "" || cust.text.toLowerCase().includes(filter)) {
                            const opt = document.createElement('option');
                            opt.value = cust.value;
                            opt.textContent = cust.text;
                            if (cust.value === currentValue) {
                                opt.selected = true;
                            }
                            selectEl.appendChild(opt);
                        }
                    });
                });
            }
        });

        function clearOltData() {
            if (!confirm('Are you sure you want to clear all previous cached ONU data for this OLT?')) return;

            const icon = document.getElementById('clearIcon');
            const text = document.getElementById('clearText');
            const btn  = document.getElementById('btnClear');

            if (icon) icon.className = 'fas fa-spinner fa-spin';
            if (text) text.textContent = 'Clearing...';
            if (btn) btn.style.opacity = '0.7';

            fetch('<?= function_exists('base_url') ? base_url('company/olt/onus') : 'onus.php' ?>?olt_id=<?= $olt_id ?>&action=clear_olt_data')
                .then(res => res.json())
                .then(data => {
                    if (data && data.status === 'success') {
                        if (text) text.textContent = 'Cleared!';
                        setTimeout(() => {
                            location.reload();
                        }, 400);
                    } else {
                        alert('Error: ' + (data.msg || 'Unable to clear OLT data.'));
                        if (icon) icon.className = 'fas fa-trash-alt';
                        if (text) text.textContent = 'Clear Previous Data';
                        if (btn) btn.style.opacity = '1';
                    }
                })
                .catch(err => {
                    console.error("Clear data error:", err);
                    alert("Error: Network or server error while clearing data.");
                    if (icon) icon.className = 'fas fa-trash-alt';
                    if (text) text.textContent = 'Clear Previous Data';
                    if (btn) btn.style.opacity = '1';
                });
        }

        let isSyncing = false;
        function syncOltData(isSilent = false) {
            if (isSyncing) return;
            isSyncing = true;

            const icon = document.getElementById('refreshIcon');
            const text = document.getElementById('refreshText');
            const btn = document.getElementById('btnRefresh');

            if (!isSilent) {
                if (icon) icon.className = 'fas fa-sync fa-spin';
                if (text) text.textContent = 'Collecting Data from OLT...';
                if (btn) btn.style.opacity = '0.7';
            }

            fetch('<?= function_exists('base_url') ? base_url('company/olt/onus') : 'onus.php' ?>?olt_id=<?= $olt_id ?>&action=sync_olt')
                .then(async res => {
                    const textStr = await res.text();
                    try {
                        // Extract JSON string if wrapped in HTML or whitespace
                        const jsonMatch = textStr.match(/\{[\s\S]*\}/);
                        if (jsonMatch) {
                            return JSON.parse(jsonMatch[0]);
                        }
                        return JSON.parse(textStr);
                    } catch (e) {
                        throw new Error('Server returned HTML or invalid response. Please check server connection.');
                    }
                })
                .then(data => {
                    if (data && data.status === 'success') {
                        if (!isSilent && text) text.textContent = 'Updated!';
                        setTimeout(() => {
                            location.reload();
                        }, 500);
                    } else {
                        if (!isSilent) {
                            alert('Sync Error: ' + (data.msg || 'Unable to connect to OLT device'));
                        } else {
                            console.warn("Background OLT sync status:", data ? data.msg : 'No data');
                        }
                        if (icon) icon.className = 'fas fa-sync';
                        if (text) text.textContent = 'Refresh List';
                        if (btn) btn.style.opacity = '1';
                        isSyncing = false;
                    }
                })
                .catch(err => {
                    console.error("OLT Sync error:", err);
                    if (!isSilent) {
                        alert("Sync Error: " + (err.message || "Network or server timeout occurred while connecting to OLT."));
                    }
                    if (icon) icon.className = 'fas fa-sync';
                    if (text) text.textContent = 'Refresh List';
                    if (btn) btn.style.opacity = '1';
                    isSyncing = false;
                });
        }

        let autoRefreshInterval = null;
        const autoRefreshCheck = document.getElementById('autoRefreshCheck');

        if (autoRefreshCheck) {
            if (localStorage.getItem('olt_auto_refresh') === 'true') {
                autoRefreshCheck.checked = true;
                startAutoRefresh();
            }

            autoRefreshCheck.addEventListener('change', function() {
                localStorage.setItem('olt_auto_refresh', this.checked);
                if (this.checked) {
                    startAutoRefresh();
                } else {
                    stopAutoRefresh();
                }
            });
        }

        function startAutoRefresh() {
            stopAutoRefresh();
            // Repeat silent background sync every 5 minutes (300000ms) without post-load loop
            autoRefreshInterval = setInterval(() => {
                syncOltData(true);
            }, 300000);
        }

        function stopAutoRefresh() {
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
                autoRefreshInterval = null;
            }
        }
    </script>
</body>

</html>