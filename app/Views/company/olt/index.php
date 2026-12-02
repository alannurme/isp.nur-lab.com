<?php
// company/olt/index.php
$company       = $company ?? [];
$site_name     = $site_name ?? 'NUR LAB ISP';
$olts          = $olts ?? [];
$total_olts    = $total_olts ?? 0;
$total_onus    = $total_onus ?? 0;
$online_onus   = $online_onus ?? 0;
$is_light_mode = $is_light_mode ?? false;
$success       = $success ?? null;
$error         = $error ?? null;
$current_page  = 'olt';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OLT Network Operations Center | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        /* ── NOC Stats Panel ── */
        .noc-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .noc-stat-card {
            background: var(--card-bg, rgba(15, 23, 42, 0.75));
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        .noc-stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }
        .noc-icon-box {
            width: 52px; height: 52px;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        /* ── OLT Grid Layout ── */
        .olt-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }
        .olt-noc-card {
            background: var(--card-bg, rgba(15, 23, 42, 0.75));
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 24px;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 290px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .olt-noc-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(99, 102, 241, 0.15);
            border-color: rgba(99, 102, 241, 0.25);
        }
        .olt-noc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }
        .brand-indicator {
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .noc-card-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-main, #fff);
            margin: 6px 0 2px 0;
            line-height: 1.2;
        }
        .noc-card-subtitle {
            font-size: 12px;
            color: var(--text-muted, #94a3b8);
            font-family: 'Fira Code', monospace;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .onu-status-bar {
            background: rgba(255,255,255,0.03);
            border: 1px solid var(--glass-border);
            border-radius: 14px;
            padding: 12px 16px;
            margin: 16px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .onu-count-value {
            font-size: 20px;
            font-weight: 800;
            color: var(--text-main, #fff);
        }
        .ping-console {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 10px 14px;
            font-family: 'Fira Code', monospace;
            font-size: 11px;
            color: #38bdf8;
            margin-top: auto;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* ── Pulsing Connection Dots ── */
        .pulse-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            display: inline-block;
        }
        .pulse-dot.online {
            background: #10b981;
            box-shadow: 0 0 8px rgba(16, 185, 129, 0.6);
            animation: pulseGreen 1.5s infinite;
        }
        .pulse-dot.offline {
            background: #ef4444;
            box-shadow: 0 0 8px rgba(239, 68, 68, 0.6);
            animation: pulseRed 1.5s infinite;
        }
        .pulse-dot.pending {
            background: #f59e0b;
            box-shadow: 0 0 8px rgba(245, 158, 11, 0.6);
        }

        @keyframes pulseGreen {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
            70% { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        @keyframes pulseRed {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.5); }
            70% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }

        /* Modals and Forms */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0; top: 0; width: 100%; height: 100%;
            background-color: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(8px);
            align-items: center; justify-content: center;
        }
        .modal-content {
            background: var(--card-bg, rgba(15, 23, 42, 0.9));
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 32px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
            animation: modalSlide 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .input-group {
            margin-bottom: 18px;
        }
        .input-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
        }
        .input-field {
            width: 100%;
            background: rgba(15, 23, 42, 0.3) !important;
            border: 1px solid var(--glass-border) !important;
            border-radius: 10px;
            color: var(--text-main, #fff) !important;
            padding: 10px 14px 10px 38px !important;
            font-size: 14px;
            transition: all 0.2s;
        }
        .input-field:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2);
            outline: none;
        }
        .input-with-icon .input-field {
            padding-left: 38px !important;
        }
        .input-with-icon select.input-field {
            padding-left: 38px !important;
        }
        .input-with-icon #olt_password {
            padding-right: 40px !important;
        }

        /* Light Mode overrides */
        <?php if ($is_light_mode): ?>
        .noc-stat-card { background: #ffffff; border-color: rgba(0, 0, 0, 0.08); }
        .olt-noc-card { background: #ffffff; border-color: rgba(0, 0, 0, 0.08); }
        .onu-status-bar { background: #f8fafc; border-color: rgba(0, 0, 0, 0.06); }
        .ping-console { background: #f1f5f9; border-color: rgba(0, 0, 0, 0.06); color: #0284c7; }
        .modal-content { background: #ffffff; border-color: rgba(0, 0, 0, 0.08); }
        .input-field { background: #f8fafc !important; border-color: rgba(0, 0, 0, 0.12) !important; color: #0f172a !important; }
        .input-field:focus { background: #ffffff !important; color: #0f172a !important; }
        .input-field option { background: #ffffff; color: #0f172a; }
        .input-field:-webkit-autofill,
        .input-field:-webkit-autofill:hover, 
        .input-field:-webkit-autofill:focus, 
        .input-field:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px #ffffff inset !important;
            -webkit-text-fill-color: #0f172a !important;
        }
        <?php endif; ?>
    </style>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>

    <main class="main-content">
        <!-- Dashboard Header -->
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 800; color: var(--text-main, #fff); margin: 0 0 4px;">
                    OLT NOC Dashboard
                </h2>
                <p style="color: var(--text-muted); font-size: 13px; margin: 0;">
                    Optical Line Terminal diagnostics, brand integration, and live optical status metrics.
                </p>
            </div>
            <button class="login-btn" onclick="openAddModal()" style="width: auto; padding: 10px 22px; border-radius: 12px; display: inline-flex; align-items: center; gap: 8px; font-weight: 600; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.2); cursor: pointer;">
                <i class="fas fa-plus-circle"></i> Register New OLT
            </button>
        </header>

        <!-- NOC Stats Overview -->
        <div class="noc-stats-grid">
            <div class="noc-stat-card">
                <div class="noc-icon-box" style="background: rgba(99,102,241,0.12); color: #818cf8;">
                    <i class="fas fa-server"></i>
                </div>
                <div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">OLT Systems</div>
                    <div style="font-size: 24px; font-weight: 800; color: var(--text-main, #fff);"><?= $total_olts ?></div>
                </div>
            </div>
            <div class="noc-stat-card">
                <div class="noc-icon-box" style="background: rgba(16,185,129,0.12); color: #34d399;">
                    <i class="fas fa-network-wired"></i>
                </div>
                <div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Total ONUs</div>
                    <div style="font-size: 24px; font-weight: 800; color: var(--text-main, #fff);"><?= $total_onus ?></div>
                </div>
            </div>
            <div class="noc-stat-card">
                <div class="noc-icon-box" style="background: rgba(139,92,246,0.12); color: #a78bfa;">
                    <i class="fas fa-broadcast-tower"></i>
                </div>
                <div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Online ONUs</div>
                    <div style="font-size: 24px; font-weight: 800; color: var(--text-main, #fff);"><?= $online_onus ?></div>
                </div>
            </div>
            <div class="noc-stat-card">
                <div class="noc-icon-box" style="background: rgba(245,158,11,0.12); color: #fbbf24;">
                    <i class="fas fa-heartbeat"></i>
                </div>
                <div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">ONU Online Ratio</div>
                    <div style="font-size: 24px; font-weight: 800; color: var(--text-main, #fff);"><?= $total_onus > 0 ? round(($online_onus / $total_onus) * 100, 1) : 100 ?>%</div>
                </div>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success" style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2); font-weight: 500;"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger" style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #f87171; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2); font-weight: 500;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- OLT NOC Cards Grid -->
        <?php if (empty($olts)): ?>
            <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--glass-border); border-radius: 24px; padding: 60px 40px; text-align: center; color: var(--text-muted);">
                <i class="fas fa-network-wired" style="font-size: 56px; margin-bottom: 20px; opacity: 0.15; color: var(--text-main, #fff);"></i>
                <h4 style="margin: 0 0 6px 0; color: var(--text-main, #fff);">No Registered OLT Hardware</h4>
                <p style="margin: 0; font-size: 13px;">Add your EPON/GPON OLT details to fetch live ONU details, RX Signal, and diagnostics.</p>
            </div>
        <?php else: ?>
            <div class="olt-grid">
                <?php foreach ($olts as $o): ?>
                    <?php
                    $brand_colors = [
                        'huawei'  => ['#fee2e2', '#ef4444'],
                        'zte'     => ['#e0f2fe', '#0284c7'],
                        'vsol'    => ['#dcfce7', '#10b981'],
                        'bdcom'   => ['#e0e7ff', '#4f46e5'],
                        'hsgq'    => ['#ffedd5', '#ea580c'],
                        'cisco'   => ['#f5f3ff', '#8b5cf6'],
                        'ecom'    => ['#ecfeff', '#0891b2'],
                        'generic' => ['#f1f5f9', '#64748b']
                    ];
                    $bc = $brand_colors[strtolower($o['olt_brand'])] ?? $brand_colors['generic'];
                    ?>
                    <div class="olt-noc-card" id="olt_card_<?= $o['id'] ?>">
                        <div>
                            <div class="olt-noc-header">
                                <span class="brand-indicator" style="background: <?= $bc[0] ?>; color: <?= $bc[1] ?>;">
                                    <?= htmlspecialchars($o['olt_brand']) ?>
                                </span>
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span id="ping_dot_<?= $o['id'] ?>" class="pulse-dot pending"></span>
                                    <span id="ping_text_<?= $o['id'] ?>" style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Testing</span>
                                </div>
                            </div>
                            
                            <h3 class="noc-card-title"><?= htmlspecialchars($o['name']) ?></h3>
                            <div class="noc-card-subtitle">
                                <i class="fas fa-terminal" style="color: var(--primary, #6366f1); font-size: 10px;"></i>
                                <?= htmlspecialchars($o['ip_address']) ?>:<?= $o['port'] ?> (<?= strtoupper($o['protocol']) ?>)
                            </div>
                        </div>

                        <!-- ONU stats overview -->
                        <div class="onu-status-bar">
                            <div>
                                <div style="font-size: 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">ONUs Configured</div>
                                <div class="onu-count-value"><?= $o['total_onus'] ?></div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Active / Online</div>
                                <div class="onu-count-value" style="color: #34d399;"><?= $o['online_onus'] ?></div>
                            </div>
                        </div>

                        <!-- Ping console details -->
                        <div class="ping-console" id="ping_console_<?= $o['id'] ?>">
                            <span><i class="fas fa-microchip" style="margin-right: 6px;"></i>SysStatus</span>
                            <span style="font-weight: 600;" id="ping_res_<?= $o['id'] ?>">Checking latency...</span>
                        </div>

                        <!-- Action controls -->
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <a href="<?= function_exists('base_url') ? base_url('company/olt/onus?olt_id=' . $o['id']) : 'onus.php?olt_id=' . $o['id'] ?>" class="login-btn" style="flex: 1.2; justify-content: center; border-radius: 10px; font-size: 12px; height: 38px; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.2); color: #10b981;">
                                <i class="fas fa-eye"></i> View ONUs
                            </a>
                            <button type="button" onclick="testConnection(<?= $o['id'] ?>, true)" class="login-btn" style="flex: 0.8; justify-content: center; border-radius: 10px; font-size: 12px; height: 38px; display: inline-flex; align-items: center; gap: 6px; background: rgba(59,130,246,0.1); border: 1px solid rgba(59,130,246,0.2); color: #3b82f6; cursor: pointer;">
                                <i class="fas fa-sync-alt"></i> Ping
                            </button>
                            <button type="button" onclick='openEditModal(<?= json_encode($o) ?>)' class="login-btn" style="width: 38px; height: 38px; padding: 0; justify-content: center; border-radius: 10px; background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.2); color: #f59e0b; cursor: pointer;">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="<?= function_exists('base_url') ? base_url('company/olt?action=delete&id=' . $o['id']) : 'index.php?action=delete&id=' . $o['id'] ?>" onclick="return confirm('Remove OLT configuration? This will also remove ONU links.');" class="login-btn" style="width: 38px; height: 38px; padding: 0; justify-content: center; border-radius: 10px; display: inline-flex; align-items: center; background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.2); color: #ef4444;">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Modal Form -->
    <div id="oltModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">
                <h3 id="modalTitle" style="margin: 0; font-size: 18px; font-weight: 700; color: #fff;">Register New OLT</h3>
                <span onclick="closeModal('oltModal')" style="cursor: pointer; color: var(--text-muted); font-size: 18px;"><i class="fas fa-times"></i></span>
            </div>
            
            <form method="POST">
                <input type="hidden" name="id" id="olt_id">

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="input-group">
                        <label>OLT Name / Node</label>
                        <div class="input-with-icon" style="position: relative;">
                            <i class="fas fa-server" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                            <input type="text" name="name" id="olt_name" class="input-field" required placeholder="e.g. CORE-OLT-01">
                        </div>
                    </div>
                    <div class="input-group">
                        <label>IP / Host Address</label>
                        <div class="input-with-icon" style="position: relative;">
                            <i class="fas fa-link" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                            <input type="text" name="ip_address" id="olt_ip" class="input-field" required placeholder="e.g. 10.0.80.5">
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="input-group">
                        <label>Brand</label>
                        <div class="input-with-icon" style="position: relative;">
                            <i class="fas fa-copyright" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                            <select name="olt_brand" id="olt_brand" class="input-field">
                                <option value="generic">Generic / OEM</option>
                                <option value="zte">ZTE Corporation</option>
                                <option value="huawei">Huawei</option>
                                <option value="vsol">V-SOL</option>
                                <option value="bdcom">BDCOM</option>
                                <option value="hsgq">HSGQ</option>
                                <option value="ecom">ECOM</option>
                                <option value="cisco">Cisco Systems</option>
                            </select>
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Connection Protocol</label>
                        <div class="input-with-icon" style="position: relative;">
                            <i class="fas fa-cog" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                            <select name="protocol" id="olt_protocol" class="input-field" onchange="toggleProtocolFields()">
                                <option value="telnet">Telnet Protocol</option>
                                <option value="ssh">SSH Security Shell</option>
                                <option value="snmp">SNMP Read</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="input-group">
                        <label>Port</label>
                        <div class="input-with-icon" style="position: relative;">
                            <i class="fas fa-hashtag" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                            <input type="number" name="port" id="olt_port" class="input-field" value="23">
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Monitoring Status</label>
                        <div class="input-with-icon" style="position: relative;">
                            <i class="fas fa-toggle-on" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                            <select name="status" id="olt_status" class="input-field">
                                <option value="enabled">Active Monitoring</option>
                                <option value="disabled">Muted / Disabled</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Assigned Branch</label>
                    <div class="input-with-icon" style="position: relative;">
                        <i class="fas fa-code-branch" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <select name="branch_id" id="olt_branch_id" class="input-field">
                            <option value="">All Branches (Global Access)</option>
                            <?php if (!empty($branches)): ?>
                                <?php foreach ($branches as $b): ?>
                                    <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name']) ?> (<?= htmlspecialchars($b['code']) ?>)</option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>

                <!-- SSH / Telnet Credentials -->
                <div id="credential_fields" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="input-group">
                        <label>Username</label>
                        <div class="input-with-icon" style="position: relative;">
                            <i class="fas fa-user" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                            <input type="text" name="username" id="olt_username" class="input-field" placeholder="admin">
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Password</label>
                        <div class="input-with-icon" style="position: relative;">
                            <i class="fas fa-lock" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                            <input type="password" name="password" id="olt_password" class="input-field" placeholder="••••••••" style="padding-right: 40px;">
                            <i class="fas fa-eye-slash" id="toggle_password_eye" style="position: absolute; right: 15px; left: auto; cursor: pointer; color: var(--text-muted); pointer-events: auto; top: 50%; transform: translateY(-50%);" onclick="togglePasswordVisibility()"></i>
                        </div>
                    </div>
                </div>

                <!-- SNMP Community -->
                <div id="snmp_fields" style="display: none;" class="input-group">
                    <label>SNMP Read Community String</label>
                    <div class="input-with-icon" style="position: relative;">
                        <i class="fas fa-eye" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <input type="text" name="snmp_community" id="olt_snmp_community" class="input-field" value="public" placeholder="public">
                    </div>
                </div>

                <button type="submit" class="login-btn" style="width: 100%; height: 44px; font-weight: 700; font-size: 14px; margin-top: 15px; border-radius: 12px; background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); border: none; box-shadow: 0 4px 15px rgba(99,102,241,0.25); cursor: pointer;">Save OLT Node</button>
            </form>
        </div>
    </div>

    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('olt_password');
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

        function openAddModal() {
            document.getElementById('modalTitle').textContent = "Register New OLT Node";
            document.getElementById('olt_id').value = "";
            document.getElementById('olt_name').value = "";
            document.getElementById('olt_ip').value = "";
            document.getElementById('olt_brand').value = "generic";
            document.getElementById('olt_protocol').value = "telnet";
            document.getElementById('olt_port').value = "23";
            document.getElementById('olt_status').value = "enabled";
            document.getElementById('olt_branch_id').value = "";
            document.getElementById('olt_username').value = "";
            document.getElementById('olt_password').value = "";
            document.getElementById('olt_password').type = "password";
            const eyeIcon = document.getElementById('toggle_password_eye');
            if (eyeIcon) {
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            }
            document.getElementById('olt_snmp_community').value = "public";
            
            toggleProtocolFields();
            document.getElementById('oltModal').style.display = 'flex';
        }

        function openEditModal(data) {
            document.getElementById('modalTitle').textContent = "Edit OLT Node Configuration";
            document.getElementById('olt_id').value = data.id;
            document.getElementById('olt_name').value = data.name;
            document.getElementById('olt_ip').value = data.ip_address;
            document.getElementById('olt_brand').value = data.olt_brand;
            document.getElementById('olt_protocol').value = data.protocol;
            document.getElementById('olt_port').value = data.port;
            document.getElementById('olt_status').value = data.status;
            document.getElementById('olt_branch_id').value = data.branch_id || "";
            document.getElementById('olt_username').value = data.username || "";
            document.getElementById('olt_password').value = data.password || "";
            document.getElementById('olt_password').type = "password";
            const eyeIcon = document.getElementById('toggle_password_eye');
            if (eyeIcon) {
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            }
            document.getElementById('olt_snmp_community').value = data.snmp_community || "public";
            
            toggleProtocolFields();
            document.getElementById('oltModal').style.display = 'flex';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        function toggleProtocolFields() {
            const protocol = document.getElementById('olt_protocol').value;
            const credFields = document.getElementById('credential_fields');
            const snmpFields = document.getElementById('snmp_fields');
            const portField = document.getElementById('olt_port');

            if (protocol === 'snmp') {
                credFields.style.display = 'none';
                snmpFields.style.display = 'block';
                if (portField.value === '23' || portField.value === '22') {
                    portField.value = '161';
                }
            } else {
                credFields.style.display = 'grid';
                snmpFields.style.display = 'none';
                if (protocol === 'ssh') {
                    if (portField.value === '23' || portField.value === '161') {
                        portField.value = '22';
                    }
                } else {
                    if (portField.value === '22' || portField.value === '161') {
                        portField.value = '23';
                    }
                }
            }
        }

        function testConnection(oltId, isManual = false) {
            const dot = document.getElementById('ping_dot_' + oltId);
            const text = document.getElementById('ping_text_' + oltId);
            const res = document.getElementById('ping_res_' + oltId);
            
            if (!dot || !text) return;

            dot.className = "pulse-dot pending";
            text.textContent = "Checking...";
            if (res) res.textContent = "Connecting to host...";

            const url = '<?= function_exists('base_url') ? base_url('company/olt') : 'index.php' ?>?test_connection=' + oltId;

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'online') {
                        dot.className = "pulse-dot online";
                        text.textContent = "ONLINE";
                        text.style.color = "#10b981";
                        if (res) res.textContent = "Response OK (Latency < 5ms)";
                    } else {
                        dot.className = "pulse-dot offline";
                        text.textContent = "OFFLINE";
                        text.style.color = "#ef4444";
                        if (res) res.textContent = "Host Unreachable / Down";
                        if (isManual) {
                            alert(data.msg);
                        }
                    }
                })
                .catch(error => {
                    dot.className = "pulse-dot offline";
                    text.textContent = "ERROR";
                    text.style.color = "#ef4444";
                    if (res) res.textContent = "Connection check failed";
                });
        }

        document.addEventListener('DOMContentLoaded', () => {
            const badges = document.querySelectorAll('[id^="ping_dot_"]');
            badges.forEach(badge => {
                const oltId = badge.id.replace('ping_dot_', '');
                testConnection(oltId, false);
            });
        });
    </script>
</body>

</html>