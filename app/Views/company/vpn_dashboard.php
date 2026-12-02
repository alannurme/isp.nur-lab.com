<?php
// company/vpn_dashboard.php
$company          = $company ?? [];
$customer         = $customer ?? [];
$customer_id_real = $customer_id_real ?? 0;
$vpn_id           = $vpn_id ?? 0;
$all_vpns         = $all_vpns ?? [];
$vpn              = $vpn ?? null;
$ports            = $ports ?? [];
$wallet_balance   = $wallet_balance ?? 0.00;
$pending_pay      = $pending_pay ?? null;
$site_name        = $site_name ?? 'NUR LAB ISP';
$pkgs             = $pkgs ?? [];
$current_page     = 'vpn_dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VPN Dashboard | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <style>
        @media (max-width: 992px) {
            .vpn-dashboard-grid {
                grid-template-columns: 1fr !important;
                gap: 16px !important;
            }
        }
        @media (max-width: 768px) {
            .main-content {
                padding: 80px 15px 15px !important;
            }
            .main-content header {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 15px !important;
            }
            .vpn-stats-grid {
                grid-template-columns: 1fr !important;
            }
            .vpn-btn {
                width: 100% !important;
                text-align: center !important;
                justify-content: center !important;
            }
        }
        .spinning {
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>
    <main class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">VPN Dashboard</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Overview of your VPN connections</p>
            </div>
            <?php if (file_exists(APPPATH . 'Views/company/includes/header_actions.php')) include APPPATH . 'Views/company/includes/header_actions.php'; ?>
        </header>

        <div style="margin-top: 20px;">
            <?php if (isset($_GET['error'])): ?>
            <div class="vpn-alert vpn-alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($_GET['error']) ?>
            </div>
            <?php endif; ?>
            <?php if (isset($_GET['msg'])): ?>
            <div class="vpn-alert vpn-alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_GET['msg']) ?>
            </div>
            <?php endif; ?>

            <?php if ($pending_pay): ?>
            <div class="vpn-alert vpn-alert-warning" style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <i class="fas fa-clock" style="font-size: 1.2rem;"></i>
                    <div>
                        <div style="font-weight: 700;">Payment Pending</div>
                        <div style="font-size: 0.85rem; color: var(--text-muted);">Invoice: <?= htmlspecialchars($pending_pay['invoice_id'] ?? '') ?> — Service will activate automatically once confirmed.</div>
                    </div>
                </div>
                <?php if (!empty($pending_pay['invoice_id'])): ?>
                <a href="<?= function_exists('base_url') ? base_url('company/vpn/payment_callback?invoice_id=' . urlencode($pending_pay['invoice_id'])) : 'vpn_payment_callback.php?invoice_id=' . urlencode($pending_pay['invoice_id']) ?>" class="vpn-btn vpn-btn-outline" style="font-size: 0.85rem; height: auto; padding: 6px 12px;">
                    <i class="fas fa-sync-alt"></i> Verify Payment
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="vpn-stats-grid">
                <!-- Wallet Balance Card -->
                <div class="vpn-stat-card">
                    <div class="vpn-stat-icon green">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="vpn-stat-info">
                        <div class="vpn-stat-label">Wallet Balance</div>
                        <div class="vpn-stat-value" style="color: #34d399;">৳<?= number_format($wallet_balance, 2) ?></div>
                    </div>
                    <a href="<?= function_exists('base_url') ? base_url('company/vpn/wallet') : 'vpn_wallet.php' ?>" class="vpn-btn vpn-btn-green" style="padding: 4px 10px; font-size: 11px; height: auto; margin-left: auto;">
                        <i class="fas fa-plus"></i> Add Fund
                    </a>
                </div>
            </div>

            <div class="vpn-dashboard-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; margin-bottom: 32px;">
                <!-- VPN Connection Details -->
                <div class="vpn-form-card" style="margin: 0; display: flex; flex-direction: column;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <div class="vpn-form-title" style="margin-bottom: 0;"><i class="fas fa-shield-alt"></i> VPN Connection</div>
                        <?php if(count($all_vpns) > 1): ?>
                            <select onchange="window.location.href='?switch=' + this.value" class="vpn-input" style="width: auto; padding: 4px 10px; font-size: 0.8rem; height: auto;">
                                <?php foreach($all_vpns as $av): ?>
                                    <option value="<?= $av['id'] ?>" <?= $av['id'] == $vpn_id ? 'selected' : '' ?>>
                                        Switch: <?= htmlspecialchars($av['vpn_user']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($vpn): ?>
                        <div style="display: flex; flex-direction: column; gap: 12px; flex: 1;">
                            <div style="display: flex; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.05);">
                                <span style="color: var(--text-muted); font-size: 0.85rem;">Service Status</span>
                                <?php 
                                $exp = strtotime($vpn['expiry_date'] ?? 'now');
                                $now = time();
                                $diff = $exp - $now;
                                $status = ($diff < 0) ? 'Expired' : 'Active';
                                $status_class = ($diff < 0) ? 'expired' : 'active';
                                ?>
                                <span class="vpn-status <?= $status_class ?>"><?= $status ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.05);">
                                <span style="color: var(--text-muted); font-size: 0.85rem;">Expiry Date</span>
                                <span style="color: <?= ($diff < 0) ? '#ef4444' : (($diff < 86400 * 3) ? '#f59e0b' : 'white') ?>; font-weight: 700; font-size: 0.85rem;">
                                    <?= date('M d, Y', $exp) ?>
                                </span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.05);">
                                <span style="color: var(--text-muted); font-size: 0.85rem;">VPN IP Address</span>
                                <span style="color: white; font-weight: 600; font-family: monospace; font-size: 0.85rem;"><?= htmlspecialchars($vpn['vpn_ip'] ?? '') ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.05);">
                                <span style="color: var(--text-muted); font-size: 0.85rem;">Server IP</span>
                                <span style="color: white; font-weight: 600; font-family: monospace; font-size: 0.85rem;"><?= htmlspecialchars($vpn['ip_address'] ?? '') ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.05);">
                                <span style="color: var(--text-muted); font-size: 0.85rem;">Account Username</span>
                                <span style="color: white; font-weight: 600; font-family: monospace; font-size: 0.85rem;"><?= htmlspecialchars($vpn['vpn_user'] ?? '') ?></span>
                            </div>
                            
                            <button onclick="openScriptModal('<?= $vpn['id'] ?>', '<?= htmlspecialchars(addslashes($vpn['vpn_user'] ?? '')) ?>')" class="vpn-btn vpn-btn-primary" style="margin-top: auto; width: 100%; justify-content: center; height: 40px;">
                                <i class="fas fa-file-code"></i> Get Connection Script
                            </button>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 2.5rem 0; flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center;">
                            <div style="width: 64px; height: 64px; background: rgba(245, 158, 11, 0.1); color: #f59e0b; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem; font-size: 1.5rem;">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <h4 style="color: white; margin-bottom: 0.5rem; font-weight: 700;">No Active VPN</h4>
                            <p style="color: var(--text-muted); font-size: 0.8rem; max-width: 250px;">Choose a package below to order your first VPN account.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Remote Access Ports -->
                <div class="vpn-form-card" style="margin: 0; display: flex; flex-direction: column;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <div class="vpn-form-title" style="margin-bottom: 0;"><i class="fas fa-network-wired"></i> Remote Ports</div>
                        <a href="<?= function_exists('base_url') ? base_url('company/vpn/order_port') : 'vpn_order_port.php' ?>" class="vpn-btn vpn-btn-primary" style="font-size: 0.8rem; height: 32px; padding: 0 12px; gap: 4px;">
                            <i class="fas fa-plus-circle"></i> Order Port
                        </a>
                    </div>
                    <p style="font-size: 0.78rem; color: var(--text-muted); margin-bottom: 20px;">Forward external ports to your local services.</p>
                    
                    <div style="display: flex; flex-direction: column; gap: 12px; flex: 1; max-height: 320px; overflow-y: auto; padding-right: 4px;">
                        <?php if ($vpn): ?>
                            <?php foreach($ports as $port): 
                                $color = '#6366f1';
                                if(($port['comment'] ?? '') == 'Winbox') { $color = '#10b981'; }
                                if(($port['comment'] ?? '') == 'API') { $color = '#f59e0b'; }
                                if(($port['comment'] ?? '') == 'Web') { $color = '#8b5cf6'; }
                                
                                $label = htmlspecialchars($port['comment'] ?? '');
                                if (isset($port['is_extra']) && $port['is_extra'] == 1) {
                                    $label .= ' <span style="background: rgba(99, 102, 241, 0.15); color: #818cf8; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 700; margin-left: 5px;">EXTRA</span>';
                                }
                            ?>
                                <div style="background: rgba(15, 23, 42, 0.4); padding: 12px 16px; border-radius: 12px; border: 1px solid var(--glass-border); display: flex; flex-direction: column; gap: 8px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
                                        <div style="min-width: 0; flex: 1;">
                                            <div style="color: <?= $color ?>; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 2px;"><?= $label ?></div>
                                            <div style="color: white; font-weight: 700; font-family: monospace; font-size: 0.9rem; word-break: break-all;">
                                                <?= htmlspecialchars($vpn['ip_address'] ?? '') ?>:<?= $port['public_port'] ?>
                                            </div>
                                        </div>
                                        <div style="display: flex; gap: 6px;">
                                            <button onclick="copyTextToClipboard('<?= htmlspecialchars($vpn['ip_address'] ?? '') ?>:<?= $port['public_port'] ?>', (s) => { if(s) { this.innerHTML = '<i class=\'fas fa-check\'></i>'; setTimeout(() => this.innerHTML = '<i class=\'fas fa-copy\'></i>', 1500); } })" class="vpn-btn vpn-btn-outline" style="width: 32px; height: 32px; padding: 0; justify-content: center;" title="Copy Endpoint">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                            <?php if (isset($port['is_extra']) && $port['is_extra'] == 1): ?>
                                            <form method="POST" action="<?= function_exists('base_url') ? base_url('company/vpn/manage_port?action=delete') : 'vpn_manage_port.php?action=delete' ?>" onsubmit="return confirm('Are you sure you want to delete this port?');" style="margin: 0; display: inline;">
                                                <input type="hidden" name="port_id" value="<?= $port['id'] ?>">
                                                <button type="submit" class="vpn-btn vpn-btn-red" style="width: 32px; height: 32px; padding: 0; justify-content: center;" title="Delete Extra Port">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <form method="POST" action="<?= function_exists('base_url') ? base_url('company/vpn/manage_port?action=edit') : 'vpn_manage_port.php?action=edit' ?>" style="border-top: 1px solid rgba(255,255,255,0.05); padding-top: 8px; display: flex; justify-content: space-between; align-items: center; gap: 10px; margin: 0;">
                                        <input type="hidden" name="port_id" value="<?= $port['id'] ?>">
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <span style="font-size: 0.75rem; color: var(--text-muted);"><i class="fas fa-microchip"></i> Private Port:</span>
                                            <input type="number" name="private_port" value="<?= htmlspecialchars($port['private_port']) ?>" class="vpn-input" style="width: 75px; padding: 4px 8px; font-size: 0.8rem; height: 28px; font-family: monospace;" min="1" max="65535" required>
                                        </div>
                                        <button type="submit" class="vpn-btn vpn-btn-primary" style="padding: 4px 10px; font-size: 0.75rem; height: 28px;">Update</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                            <?php if(empty($ports)): ?>
                                <div style="text-align: center; padding: 2rem; color: var(--text-muted); font-style: italic; font-size: 0.8rem; flex: 1; display: flex; justify-content: center; align-items: center;">No ports forwarded yet.</div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div style="text-align: center; padding: 2rem; color: var(--text-muted); font-style: italic; font-size: 0.8rem; flex: 1; display: flex; justify-content: center; align-items: center;">No active VPN connection available to manage ports.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Available Packages -->
            <div class="vpn-table-wrap">
                <div class="vpn-section-header">
                    <div class="vpn-section-title"><i class="fas fa-box-open"></i> Available VPN Packages</div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; padding: 20px 0;">
                    <?php foreach($pkgs as $pkg): ?>
                        <div class="vpn-form-card" style="margin: 0; border-left: 4px solid var(--primary); display: flex; flex-direction: column; justify-content: space-between; gap: 16px; min-width: 0; word-break: break-word;">
                            <div>
                                <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 6px; margin-bottom: 10px;">
                                    <h4 style="color: white; font-weight: 800; font-size: 1.2rem; margin: 0; line-height: 1.2;"><?= htmlspecialchars($pkg['name'] ?? 'VPN Package') ?></h4>
                                    <?php if(!empty($pkg['router_name'])): ?>
                                        <span class="vpn-pill" style="background: rgba(99,102,241,0.12); color: #a5b4fc; border: 1px solid rgba(99,102,241,0.25); font-size: 0.72rem; font-weight: 600; padding: 4px 10px; border-radius: 8px; display: inline-flex; align-items: center; gap: 6px; max-width: 100%;">
                                            <i class="fas fa-server" style="color: #818cf8;"></i> <?= htmlspecialchars($pkg['router_name']) ?> (<?= strtoupper($pkg['router_vpn_type']?:'OVPN') ?>)
                                        </span>
                                    <?php else: ?>
                                        <span class="vpn-pill" style="background: rgba(16,185,129,0.12); color: #34d399; border: 1px solid rgba(16,185,129,0.25); font-size: 0.72rem; font-weight: 600; padding: 4px 10px; border-radius: 8px; display: inline-flex; align-items: center; gap: 6px;">
                                            <i class="fas fa-bolt" style="color: #10b981;"></i> Auto Server (Multi-Protocol)
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p style="font-size: 0.78rem; color: var(--text-muted); margin-bottom: 8px;"><?= htmlspecialchars($pkg['description'] ?? '') ?></p>
                                <div style="color: var(--accent); font-size: 1.25rem; font-weight: 800; margin-top: 12px;">
                                    <?php if(!empty($pkg['offer_price']) && $pkg['offer_price'] > 0): ?>
                                        <del style="color: #64748b; font-size: 0.9rem; font-weight: 400; margin-right: 6px;">৳<?= number_format(($pkg['price'] ?? 0), 0) ?></del> 
                                        <span style="color: #10b981;">৳<?= number_format($pkg['offer_price'], 0) ?></span>
                                    <?php else: ?>
                                        ৳<?= number_format(($pkg['price'] ?? 0), 0) ?>
                                    <?php endif; ?>
                                    <span style="color: #64748b; font-weight: 400; font-size: 0.8rem;">/ <?= $pkg['duration_days'] ?? 30 ?> Days</span>
                                </div>
                            </div>
                            <a href="<?= function_exists('base_url') ? base_url('company/vpn/buy_package?id=' . $pkg['id']) : 'vpn_buy_package.php?id=' . $pkg['id'] ?>" class="vpn-btn vpn-btn-primary" style="width: 100%; justify-content: center; height: 38px;">
                                <i class="fas fa-shopping-cart"></i> Buy Plan
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Script Modal -->
    <div id="scriptModal" class="vpn-modal">
        <div class="vpn-modal-box" style="max-width: 680px;">
            <div class="vpn-modal-header">
                <div class="vpn-modal-title"><i class="fas fa-file-code"></i> Mikrotik Setup Script <span id="scriptUser" style="font-size: 0.8rem; color: var(--text-muted); font-weight: normal;"></span></div>
                <button class="vpn-modal-close" onclick="closeScriptModal()">&times;</button>
            </div>
            
            <div id="scriptLoading" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                <i class="fas fa-circle-notch spinning" style="font-size: 2rem; margin-bottom: 1rem; color: var(--primary);"></i>
                <p>Retrieving router config script...</p>
            </div>
            
            <pre id="modalScriptContent" style="display: none; background: #000; padding: 1.5rem; border-radius: 12px; color: #10b981; overflow-x: auto; white-space: pre-wrap; word-break: break-all; font-family: monospace; font-size: 0.85rem; line-height: 1.5; border: 1px solid rgba(255,255,255,0.05); margin-bottom: 20px; max-height: 300px;"></pre>
            
            <div class="vpn-modal-footer">
                <button class="vpn-btn vpn-btn-primary" onclick="copyModalScript()" style="flex: 1; justify-content: center;"><i class="fas fa-copy"></i> Copy to Clipboard</button>
                <button class="vpn-btn vpn-btn-outline" onclick="closeScriptModal()">Close</button>
            </div>
        </div>
    </div>

    <script>
        function openScriptModal(vpnId, username) {
            document.getElementById('scriptUser').innerText = '(' + username + ')';
            document.getElementById('scriptModal').classList.add('active');
            document.getElementById('scriptLoading').style.display = 'block';
            document.getElementById('modalScriptContent').style.display = 'none';
            
            const baseUrl = '<?= function_exists('base_url') ? base_url('/') : '/' ?>'.replace(/\/+$/, '');
            const scriptUrl = baseUrl + '/company/vpn/api/script?id=' + vpnId + '&raw=1';
            
            fetch(scriptUrl)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('modalScriptContent').innerText = data;
                    document.getElementById('scriptLoading').style.display = 'none';
                    document.getElementById('modalScriptContent').style.display = 'block';
                })
                .catch(err => {
                    document.getElementById('scriptLoading').innerHTML = '<p style="color: red;">Error loading script.</p>';
                });
        }

        function closeScriptModal() {
            document.getElementById('scriptModal').classList.remove('active');
            document.getElementById('modalScriptContent').innerText = '';
        }

        function copyModalScript() {
            const code = document.getElementById('modalScriptContent').innerText;
            if (!code) return;
            copyTextToClipboard(code, function(success) {
                if (success) {
                    const btn = document.querySelector("#scriptModal .vpn-modal-footer .vpn-btn-primary");
                    const oldHTML = btn.innerHTML;
                    btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
                    setTimeout(() => { btn.innerHTML = oldHTML; }, 1500);
                } else {
                    alert('Failed to copy. Please select the script and copy manually.');
                }
            });
        }

        function copyTextToClipboard(text, callback) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(() => {
                    if (typeof callback === 'function') callback(true);
                }).catch(() => {
                    fallbackCopyText(text, callback);
                });
            } else {
                fallbackCopyText(text, callback);
            }
        }

        function fallbackCopyText(text, callback) {
            const ta = document.createElement("textarea");
            ta.value = text;
            ta.style.position = "fixed";
            ta.style.top = "0";
            ta.style.left = "0";
            ta.style.opacity = "0";
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            let success = false;
            try {
                success = document.execCommand('copy');
            } catch (e) {
                success = false;
            }
            document.body.removeChild(ta);
            if (typeof callback === 'function') callback(success);
        }
    </script>
</body>
</html>
