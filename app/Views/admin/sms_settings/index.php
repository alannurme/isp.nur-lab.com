<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NUR-LAB SMS Gateway Settings | ISP Admin</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Fira+Code:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(APPPATH . 'Views/includes/favicon.php')) { include APPPATH . 'Views/includes/favicon.php'; } ?>
    <style>
        :root {
            --card-radius: 18px;
            --primary-grad: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            --accent-green: #10b981;
            --dark-surface: rgba(30, 41, 59, 0.75);
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: #0f172a;
            color: #f8fafc;
        }

        /* Header Bar */
        .page-header-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
        }

        .header-title-group h2 {
            font-size: 26px;
            font-weight: 800;
            color: #f8fafc;
            margin: 0 0 4px 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-title-group p {
            color: #94a3b8;
            font-size: 14px;
            margin: 0;
        }

        /* Stats Row */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: var(--dark-surface);
            backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: var(--card-radius);
            padding: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.5);
            transition: all 0.25s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            border-color: rgba(99, 102, 241, 0.3);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--card-accent, #6366f1);
        }

        .stat-label {
            font-size: 12px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-bottom: 6px;
        }

        .stat-value {
            font-size: 22px;
            font-weight: 800;
            color: #f8fafc;
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            background: var(--icon-bg, rgba(99, 102, 241, 0.15));
            color: var(--icon-color, #818cf8);
        }

        /* Status Badges */
        .badge-status {
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .badge-online {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .badge-offline {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
            box-shadow: 0 0 10px currentColor;
        }

        /* Tabs & Panels */
        .tab-nav-container {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 12px;
            overflow-x: auto;
        }

        .tab-btn {
            background: rgba(30, 41, 59, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: #94a3b8;
            padding: 10px 20px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .tab-btn:hover {
            color: #f1f5f9;
            background: rgba(51, 65, 85, 0.8);
        }

        .tab-btn.active {
            background: var(--primary-grad);
            color: #ffffff;
            border-color: transparent;
            box-shadow: 0 4px 16px rgba(79, 70, 229, 0.4);
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
        }

        /* Cards & Forms */
        .panel-card {
            background: var(--dark-surface);
            backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: var(--card-radius);
            padding: 28px;
            margin-bottom: 24px;
            box-shadow: 0 15px 35px -10px rgba(0, 0, 0, 0.5);
        }

        .panel-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
            padding-bottom: 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .panel-card-title {
            font-size: 17px;
            font-weight: 700;
            color: #f8fafc;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group-custom {
            margin-bottom: 18px;
        }

        .form-group-custom label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #cbd5e1;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control-custom {
            width: 100%;
            padding: 12px 16px;
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            color: #f8fafc;
            font-size: 14px;
            transition: all 0.2s;
            box-sizing: border-box;
        }

        .form-control-custom:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.3);
            background: rgba(15, 23, 42, 0.95);
        }

        .btn-submit-primary {
            background: var(--primary-grad);
            color: #ffffff;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 16px rgba(79, 70, 229, 0.4);
            transition: all 0.25s ease;
        }

        .btn-submit-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(79, 70, 229, 0.5);
        }

        /* Code Snippet Box */
        .code-block {
            background: #090d16;
            border: 1px solid rgba(99, 102, 241, 0.2);
            border-radius: 14px;
            padding: 18px;
            font-family: 'Fira Code', monospace;
            font-size: 13px;
            color: #a5b4fc;
            overflow-x: auto;
            white-space: pre-wrap;
            line-height: 1.6;
        }

        @media (max-width: 1024px) {
            .main-content {
                padding: 80px 16px 24px !important;
            }
        }
    </style>
</head>

<body>
    <?php 
    if (file_exists(APPPATH . 'Views/admin/includes/sidebar.php')) {
        include APPPATH . 'Views/admin/includes/sidebar.php';
    } elseif (file_exists(FCPATH . 'backup/admin/includes/sidebar.php')) {
        include FCPATH . 'backup/admin/includes/sidebar.php';
    }
    ?>

    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header-container">
            <div class="header-title-group">
                <h2>
                    <i class="fas fa-tower-cell" style="color: #6366f1;"></i> NUR-LAB SMS Gateway Control Center
                </h2>
                <p>Manage your Android SMS Gateway Server, Devices, SIM Slots, Live Sandbox & Customer Pricing.</p>
            </div>

            <div>
                <?php if ($connected): ?>
                    <span class="badge-status badge-online">
                        <span class="pulse-dot"></span> Gateway Online
                    </span>
                <?php else: ?>
                    <span class="badge-status badge-offline">
                        <span class="pulse-dot"></span> Disconnected / Key Invalid
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Flash Alerts -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success" style="padding: 14px 18px; background: rgba(16, 185, 129, 0.12); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 14px; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-circle-check" style="font-size: 18px;"></i>
                <span style="font-size: 14px; font-weight: 600;"><?= esc($success) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" style="padding: 14px 18px; background: rgba(239, 68, 68, 0.12); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 14px; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-triangle-exclamation" style="font-size: 18px;"></i>
                <span style="font-size: 14px; font-weight: 600;"><?= esc($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Stat Cards Grid -->
        <div class="stats-grid">
            <!-- Server URL -->
            <div class="stat-card" style="--card-accent: #38bdf8; --icon-bg: rgba(56, 189, 248, 0.15); --icon-color: #38bdf8;">
                <div>
                    <div class="stat-label">Gateway Server URL</div>
                    <div class="stat-value" style="font-size: 16px; font-family: monospace; color: #38bdf8; word-break: break-all;">
                        <?= htmlspecialchars($server_url) ?>
                    </div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-globe"></i>
                </div>
            </div>

            <!-- Credits Remaining -->
            <div class="stat-card" style="--card-accent: #10b981; --icon-bg: rgba(16, 185, 129, 0.15); --icon-color: #34d399;">
                <div>
                    <div class="stat-label">Message Credits Left</div>
                    <div class="stat-value" style="color: #34d399;">
                        <?= htmlspecialchars($credits_left) ?>
                    </div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-comments"></i>
                </div>
            </div>

            <!-- Default Device ID -->
            <div class="stat-card" style="--card-accent: #818cf8; --icon-bg: rgba(129, 140, 248, 0.15); --icon-color: #818cf8;">
                <div>
                    <div class="stat-label">Device / SIM Slot</div>
                    <div class="stat-value">
                        <?= htmlspecialchars($device_id) ?> <span style="font-size: 12px; font-weight: 500; color: #94a3b8;">(Default)</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-mobile-screen-button"></i>
                </div>
            </div>

            <!-- Selling Rate Card -->
            <div class="stat-card" style="--card-accent: #f59e0b; --icon-bg: rgba(245, 158, 11, 0.15); --icon-color: #fbbf24; flex-direction: column; align-items: stretch; justify-content: center;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                    <div class="stat-label" style="margin-bottom: 0;">Selling Price Per SMS</div>
                    <div style="font-size: 14px; font-weight: 700; color: #fbbf24;">৳<?= htmlspecialchars($sms_rate) ?></div>
                </div>
                <form method="POST" action="<?= site_url('admin/sms-settings') ?>" style="display: flex; gap: 8px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_rate">
                    <input type="number" step="0.01" name="sms_price" value="<?= htmlspecialchars($sms_rate) ?>" class="form-control-custom" style="padding: 6px 10px; font-weight: 700; color: #fbbf24;" required>
                    <button type="submit" class="btn-submit-primary" style="padding: 6px 14px; font-size: 12px; white-space: nowrap;">
                        Save Rate
                    </button>
                </form>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="tab-nav-container">
            <button type="button" class="tab-btn active" onclick="switchTab('tab-config', this)">
                <i class="fas fa-sliders"></i> Gateway Credentials & Setup
            </button>
            <button type="button" class="tab-btn" onclick="switchTab('tab-tester', this)">
                <i class="fas fa-paper-plane"></i> Live SMS Sandbox (Tester)
            </button>
            <button type="button" class="tab-btn" onclick="switchTab('tab-ussd', this)">
                <i class="fas fa-terminal"></i> USSD Tester (*150#)
            </button>
        </div>

        <!-- TAB 1: Gateway Configuration -->
        <div id="tab-config" class="tab-pane active">
            <div class="panel-card">
                <div class="panel-card-header">
                    <h3 class="panel-card-title">
                        <i class="fas fa-key" style="color: #6366f1;"></i> NUR-LAB SMS Gateway Server Configuration
                    </h3>
                    <span style="font-size: 12px; color: #94a3b8;">Compatible with RBSoft Android SMS Gateway Server</span>
                </div>

                <form method="POST" action="<?= site_url('admin/sms-settings') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save_gateway_config">

                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group-custom">
                                <label><i class="fas fa-globe" style="color: #38bdf8;"></i> Gateway Server Base URL</label>
                                <input type="text" name="server_url" class="form-control-custom" value="<?= htmlspecialchars($server_url) ?>" placeholder="https://sms.nur-lab.com" required>
                                <small style="color: #94a3b8; font-size: 11px; margin-top: 4px; display: block;">Base domain URL where your SMS Gateway Server is hosted.</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group-custom">
                                <label><i class="fas fa-key" style="color: #a5b4fc;"></i> API Key Token</label>
                                <input type="text" name="api_key" class="form-control-custom" value="<?= htmlspecialchars($api_key) ?>" placeholder="e.g. 51732ac0a1341eddcca39eef196a6c90d0a09220" required>
                                <small style="color: #94a3b8; font-size: 11px; margin-top: 4px; display: block;">Generated API Key from your SMS Gateway Profile panel.</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-4">
                            <div class="form-group-custom">
                                <label><i class="fas fa-mobile-screen-button" style="color: #818cf8;"></i> Device ID / SIM Slot Index</label>
                                <input type="text" name="device_id" class="form-control-custom" value="<?= htmlspecialchars($device_id) ?>" placeholder="0 or 1 or 1|0">
                                <small style="color: #94a3b8; font-size: 11px; margin-top: 4px; display: block;">Set <code>0</code> for primary device, <code>1</code> for device ID, or <code>1|0</code> for Device 1 & SIM Slot 1.</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="form-group-custom">
                                <label><i class="fas fa-bolt" style="color: #fbbf24;"></i> High Priority Delivery (OTP)</label>
                                <select name="prioritize" class="form-control-custom">
                                    <option value="0" <?= $prioritize == 0 ? 'selected' : '' ?>>No (Standard Speed)</option>
                                    <option value="1" <?= $prioritize == 1 ? 'selected' : '' ?>>Yes (High Priority for OTP / Reply)</option>
                                </select>
                                <small style="color: #94a3b8; font-size: 11px; margin-top: 4px; display: block;">Prioritizes message sending queue for instant OTP verification.</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="form-group-custom">
                                <label><i class="fas fa-toggle-on" style="color: #34d399;"></i> Gateway Status</label>
                                <select name="status" class="form-control-custom">
                                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active (Enabled)</option>
                                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive (Disabled)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 20px; padding-top: 15px; border-top: 1px dashed rgba(255,255,255,0.1);">
                        <h4 style="font-size: 14px; font-weight: 700; color: #38bdf8; margin: 0 0 12px 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-sliders-h"></i> API Request Parameter Field Names (Mapping)
                        </h4>
                        <div class="row">
                            <div class="col-12 col-md-3">
                                <div class="form-group-custom">
                                    <label>API Key Parameter</label>
                                    <input type="text" name="param_api_key" class="form-control-custom" value="<?= htmlspecialchars($param_api_key ?? 'key') ?>" placeholder="key">
                                    <small style="color: #94a3b8; font-size: 11px; margin-top: 2px; display: block;">Default: <code>key</code></small>
                                </div>
                            </div>
                            <div class="col-12 col-md-3">
                                <div class="form-group-custom">
                                    <label>Mobile Number Parameter</label>
                                    <input type="text" name="param_number" class="form-control-custom" value="<?= htmlspecialchars($param_number ?? 'number') ?>" placeholder="number">
                                    <small style="color: #94a3b8; font-size: 11px; margin-top: 2px; display: block;">Default: <code>number</code></small>
                                </div>
                            </div>
                            <div class="col-12 col-md-3">
                                <div class="form-group-custom">
                                    <label>Message Content Parameter</label>
                                    <input type="text" name="param_message" class="form-control-custom" value="<?= htmlspecialchars($param_message ?? 'message') ?>" placeholder="message">
                                    <small style="color: #94a3b8; font-size: 11px; margin-top: 2px; display: block;">Default: <code>message</code></small>
                                </div>
                            </div>
                            <div class="col-12 col-md-3">
                                <div class="form-group-custom">
                                    <label>Sender ID Parameter (Optional)</label>
                                    <input type="text" name="param_sender_id" class="form-control-custom" value="<?= htmlspecialchars($param_sender_id ?? 'sender_id') ?>" placeholder="sender_id">
                                    <small style="color: #94a3b8; font-size: 11px; margin-top: 2px; display: block;">Default: <code>sender_id</code></small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 15px;">
                        <button type="submit" class="btn-submit-primary">
                            <i class="fas fa-save"></i> Save Gateway Configuration
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- TAB 2: Live SMS Sandbox (Tester) -->
        <div id="tab-tester" class="tab-pane">
            <div class="panel-card">
                <div class="panel-card-header">
                    <h3 class="panel-card-title">
                        <i class="fas fa-paper-plane" style="color: #38bdf8;"></i> Send Live Test SMS Message
                    </h3>
                    <span style="font-size: 12px; color: #94a3b8;">Endpoint: <code><?= htmlspecialchars($server_url) ?>/services/send.php</code></span>
                </div>

                <form method="POST" action="<?= site_url('admin/sms-settings') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="send_test_sms">

                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group-custom">
                                <label><i class="fas fa-mobile"></i> Recipient Mobile Number</label>
                                <input type="text" name="test_number" class="form-control-custom" placeholder="e.g. 017xxxxxxxx or 8801xxxxxxxxx" required>
                            </div>
                        </div>

                        <div class="col-12 col-md-3">
                            <div class="form-group-custom">
                                <label><i class="fas fa-sim-card"></i> Device / SIM Slot</label>
                                <input type="text" name="test_device" class="form-control-custom" value="<?= htmlspecialchars($device_id) ?>" placeholder="0">
                            </div>
                        </div>

                        <div class="col-12 col-md-3">
                            <div class="form-group-custom">
                                <label><i class="fas fa-bolt"></i> Priority</label>
                                <select name="test_prioritize" class="form-control-custom">
                                    <option value="0">Standard</option>
                                    <option value="1">Priority OTP</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group-custom">
                        <label><i class="fas fa-comment-dots"></i> Message Content</label>
                        <textarea name="test_message" class="form-control-custom" rows="3" required>Test single message from NUR-LAB ISP Admin Panel.</textarea>
                    </div>

                    <button type="submit" class="btn-submit-primary" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);">
                        <i class="fas fa-paper-plane"></i> Dispatch Test SMS Now
                    </button>
                </form>
            </div>
        </div>

        <!-- TAB 3: USSD Request Tester -->
        <div id="tab-ussd" class="tab-pane">
            <div class="panel-card">
                <div class="panel-card-header">
                    <h3 class="panel-card-title">
                        <i class="fas fa-terminal" style="color: #fbbf24;"></i> Execute USSD Request via Android Gateway
                    </h3>
                    <span style="font-size: 12px; color: #94a3b8;">Endpoint: <code><?= htmlspecialchars($server_url) ?>/services/send-ussd-request.php</code></span>
                </div>

                <form method="POST" action="<?= site_url('admin/sms-settings') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="send_ussd">

                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group-custom">
                                <label><i class="fas fa-code"></i> USSD Command Code</label>
                                <input type="text" name="ussd_code" class="form-control-custom" value="*150#" placeholder="e.g. *150# or *566#" required>
                            </div>
                        </div>

                        <div class="col-12 col-md-3">
                            <div class="form-group-custom">
                                <label><i class="fas fa-mobile-screen"></i> Device ID</label>
                                <input type="number" name="ussd_device" class="form-control-custom" value="1" required>
                            </div>
                        </div>

                        <div class="col-12 col-md-3">
                            <div class="form-group-custom">
                                <label><i class="fas fa-sim-card"></i> SIM Slot Index</label>
                                <select name="ussd_sim" class="form-control-custom">
                                    <option value="0">SIM 1 (Slot 0)</option>
                                    <option value="1">SIM 2 (Slot 1)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit-primary" style="background: linear-gradient(135deg, #d97706 0%, #b45309 100%);">
                        <i class="fas fa-bolt"></i> Send USSD Command
                    </button>
                </form>
            </div>
        </div>

    </main>

    <script>
        function switchTab(tabId, btn) {
            document.querySelectorAll('.tab-pane').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
            
            document.getElementById(tabId).classList.add('active');
            btn.classList.add('active');
        }
    </script>
</body>

</html>
