<?php
// company/vpn_my_vpns.php
$company          = $company ?? [];
$customer         = $customer ?? [];
$customer_id_real = $customer_id_real ?? 0;
$vpn_id           = $vpn_id ?? 0;
$vpns             = $vpns ?? [];
$site_name        = $site_name ?? 'NUR LAB ISP';
$pkgs             = $pkgs ?? [];
$current_page     = 'vpn_my_vpns.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My VPN Tunnels | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <style>
        @media (max-width: 768px) {
            .main-content {
                padding: 80px 15px 15px !important;
            }
            .main-content header {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 15px !important;
            }
            .vpn-btn {
                width: 100% !important;
                text-align: center !important;
                justify-content: center !important;
            }
            .vpn-modal-box {
                width: calc(100% - 30px) !important;
                margin: 15px !important;
                padding: 15px !important;
            }
            .vpn-table-wrap {
                padding: 10px !important;
                border-radius: 12px !important;
                margin-top: 10px !important;
            }
        }
        .table-responsive {
            width: 100% !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
        }
        .table-responsive table {
            min-width: 800px !important;
        }
        .table-responsive th, .table-responsive td {
            white-space: nowrap !important;
        }
    </style>
</head>
<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>
    <main class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">My VPN Tunnels</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Manage and view your active VPN tunnels</p>
            </div>
            <?php if (file_exists(APPPATH . 'Views/company/includes/header_actions.php')) include APPPATH . 'Views/company/includes/header_actions.php'; ?>
        </header>

        <div style="margin-top: 20px;">
            <?php if (isset($_GET['msg'])): ?>
                <div class="vpn-alert vpn-alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($_GET['msg']) ?></span>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
                <div class="vpn-alert vpn-alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($_GET['error']) ?></span>
                </div>
            <?php endif; ?>

            <div class="vpn-table-wrap">
                <div class="vpn-section-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div class="vpn-section-title"><i class="fas fa-network-wired"></i> VPN Tunnels</div>
                    <a href="<?= function_exists('base_url') ? base_url('company/vpn/dashboard') : 'vpn_dashboard.php' ?>" class="vpn-btn vpn-btn-primary" style="padding: 6px 14px; font-size: 0.85rem; height: auto;">
                        <i class="fas fa-plus-circle"></i> Buy New VPN
                    </a>
                </div>
                <div class="table-responsive">
                <table class="vpn-table">
                    <thead>
                        <tr>
                            <th>VPN User</th>
                            <th>Branch</th>
                            <th>Server</th>
                            <th>Internal IP</th>
                            <th>Expiry</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($vpns as $v): 
                            $extra_ports_count = (int)($v['extra_ports_count'] ?? 0);
                            $total_ports = (int)($v['total_ports'] ?? 0);

                            if ($extra_ports_count === 0 && $total_ports > 2) {
                                $extra_ports_count = $total_ports - 2;
                            }
                        ?>
                        <tr>
                            <td style="font-weight: 700; color: white;">
                                <i class="fas fa-user-circle" style="margin-right: 10px; color: var(--primary);"></i>
                                <?= htmlspecialchars($v['vpn_user']) ?>
                            </td>
                            <td>
                                <span style="background: rgba(99, 102, 241, 0.1); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.2); padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 600;">
                                    <?= htmlspecialchars($v['branch_name'] ?? 'All Branches') ?>
                                </span>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #cbd5e1;"><?= htmlspecialchars($v['router_name'] ?? 'Router') ?></div>
                                <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($v['ip_address'] ?? '') ?></div>
                            </td>
                            <td><code style="background: rgba(0,0,0,0.2); padding: 4px 8px; border-radius: 6px; color: #60a5fa; font-family: monospace; font-size: 0.85rem;"><?= htmlspecialchars($v['vpn_ip'] ?? '') ?></code></td>
                            <td>
                                <?php 
                                $exp = strtotime($v['expiry_date'] ?? 'now');
                                $now = time();
                                $diff = $exp - $now;
                                $color = '#cbd5e1';
                                if($diff < 0) $color = '#ef4444';
                                elseif($diff < 86400 * 3) $color = '#f59e0b';
                                ?>
                                <span style="color: <?= $color ?>; font-weight: 600; font-size: 0.85rem;">
                                    <?= date('M d, Y', $exp) ?>
                                </span>
                            </td>
                            <td>
                                <?php if($diff < 0): ?>
                                    <span class="vpn-status expired">Expired</span>
                                <?php else: ?>
                                    <span class="vpn-status active">Active</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; align-items: center; gap: 8px;">
                                    <?php if ($v['id'] == $vpn_id): ?>
                                        <span style="color: #10b981; font-weight: 700; font-size: 0.8rem; margin-right: 8px;">
                                            <i class="fas fa-check-circle"></i> ACTIVE
                                        </span>
                                    <?php else: ?>
                                        <a href="?switch=<?= $v['id'] ?>" class="vpn-btn vpn-btn-outline" style="padding: 4px 10px; font-size: 11px; height: auto;">
                                            Use
                                        </a>
                                    <?php endif; ?>
                                    
                                    <button onclick="openScriptModal('<?= $v['id'] ?>', '<?= htmlspecialchars(addslashes($v['vpn_user'] ?? '')) ?>')" class="vpn-btn vpn-btn-outline" style="padding: 4px 10px; font-size: 11px; height: auto;">
                                        <i class="fas fa-file-code"></i> Script
                                    </button>
                                    <button onclick="openRenewModal('<?= $v['id'] ?>', '<?= htmlspecialchars(addslashes($v['vpn_user'] ?? '')) ?>', <?= $extra_ports_count ?>, '<?= $v['package_id'] ?? '' ?>')" class="vpn-btn vpn-btn-primary" style="padding: 4px 10px; font-size: 11px; height: auto;">
                                        <i class="fas fa-sync"></i> Renew
                                    </button>
                                    <a href="<?= function_exists('base_url') ? base_url('company/vpn_delete_vpn.php?id=' . $v['id']) : 'vpn_delete_vpn.php?id=' . $v['id'] ?>" class="vpn-btn vpn-btn-red" onclick="return confirm('Are you sure you want to delete this VPN account? This will remove all ports and secrets from Mikrotik.')" style="padding: 4px 10px; font-size: 11px; height: auto;">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($vpns)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 4rem; color: var(--text-muted); font-style: italic;">
                                <i class="fas fa-network-wired" style="display: block; font-size: 2.5rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                                No VPN accounts found. Purchase a package to get started.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Renew Modal -->
    <div id="renewModal" class="vpn-modal">
        <div class="vpn-modal-box">
            <div class="vpn-modal-header">
                <div class="vpn-modal-title"><i class="fas fa-sync"></i> Renew Account: <span id="renewingUser" style="color: white;"></span></div>
                <button class="vpn-modal-close" onclick="closeRenewModal()">&times;</button>
            </div>
            
            <div style="display: grid; gap: 12px; max-height: 320px; overflow-y: auto; padding: 10px 0;">
                <?php foreach($pkgs as $pkg): 
                    $base_price = !empty($pkg['offer_price']) && (float)$pkg['offer_price'] > 0 ? (float)$pkg['offer_price'] : (float)$pkg['price'];
                ?>
                    <div class="renew-pkg-card" data-pkg-id="<?= $pkg['id'] ?>" style="background: rgba(255,255,255,0.03); padding: 12px 16px; border-radius: 12px; border: 1px solid var(--glass-border); display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="color: white; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                                <span><?= htmlspecialchars($pkg['name'] ?? 'VPN Package') ?></span>
                                <?php if(!empty($pkg['router_name'])): ?>
                                    <span class="vpn-pill" style="background: rgba(99,102,241,0.15); color: #818cf8; border: 1px solid rgba(99,102,241,0.3); font-size: 0.65rem; font-weight: 600; padding: 2px 6px; border-radius: 4px;">
                                        <?= htmlspecialchars($pkg['router_name']) ?> (<?= strtoupper($pkg['router_vpn_type']?:'OVPN') ?>)
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div style="color: var(--accent); font-size: 0.85rem; font-weight: 800; margin-top: 2px;">
                                <span id="pkgPrice_<?= $pkg['id'] ?>">৳<?= number_format($base_price, 0) ?></span> 
                                <span style="color: #64748b; font-weight: 400;">/ <?= $pkg['duration_days'] ?? 30 ?> Days</span>
                            </div>
                            <div id="pkgExtra_<?= $pkg['id'] ?>" style="font-size: 0.72rem; color: #a5b4fc; margin-top: 4px; font-weight: 600;"></div>
                        </div>
                        <a id="buyBtn_<?= $pkg['id'] ?>" data-base-price="<?= $base_price ?>" data-extra-port-price="<?= $pkg['extra_port_price'] ?? 50.00 ?>" href="<?= function_exists('base_url') ? base_url('company/vpn_renew_process?vpn_id=0&package_id=' . $pkg['id']) : 'vpn_renew_process.php?vpn_id=0&package_id=' . $pkg['id'] ?>" class="vpn-btn vpn-btn-primary" style="padding: 6px 12px; font-size: 0.8rem; height: auto;">
                            Select
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="vpn-modal-footer">
                <button class="vpn-btn vpn-btn-outline" onclick="closeRenewModal()" style="width: 100%; justify-content: center;">Cancel</button>
            </div>
        </div>
    </div>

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
        function openRenewModal(vpnId, username, extraPorts, currentPkgId) {
            document.getElementById('renewingUser').innerText = username;
            document.getElementById('renewModal').classList.add('active');
            
            const count = parseInt(extraPorts) || 0;
            const cards = document.querySelectorAll('.renew-pkg-card');
            let hasMatch = false;

            cards.forEach(card => {
                const pId = card.getAttribute('data-pkg-id');
                if (currentPkgId && pId == currentPkgId) {
                    card.style.display = 'flex';
                    hasMatch = true;
                } else {
                    card.style.display = 'none';
                }
            });

            if (!hasMatch || !currentPkgId) {
                cards.forEach(card => card.style.display = 'flex');
            }

            const buttons = document.querySelectorAll('[id^="buyBtn_"]');
            const renewBaseUrl = '<?= function_exists('base_url') ? base_url('company/vpn_renew_process') : 'vpn_renew_process.php' ?>?vpn_id=';
            
            buttons.forEach(btn => {
                const pkgId = btn.id.split('_')[1];
                btn.href = renewBaseUrl + vpnId + '&package_id=' + pkgId;
                
                const basePrice = parseFloat(btn.getAttribute('data-base-price') || 0);
                const extraPortPrice = parseFloat(btn.getAttribute('data-extra-port-price') || 50.00);
                const extraCost = count * extraPortPrice;
                const totalPrice = basePrice + extraCost;
                
                const priceSpan = document.getElementById('pkgPrice_' + pkgId);
                if (priceSpan) {
                    priceSpan.innerText = '৳' + totalPrice.toLocaleString();
                }

                const extraDiv = document.getElementById('pkgExtra_' + pkgId);
                if (extraDiv) {
                    if (count > 0) {
                        extraDiv.innerHTML = '<span style="color: #f59e0b;"><i class="fas fa-network-wired"></i> +৳' + extraCost + ' (' + count + ' Extra Port' + (count > 1 ? 's' : '') + ')</span>';
                    } else {
                        extraDiv.innerHTML = '';
                    }
                }
            });
        }

        function closeRenewModal() {
            document.getElementById('renewModal').classList.remove('active');
        }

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
                    alert('Script copied to clipboard!');
                } else {
                    alert('Failed to copy script automatically. Please select and copy manually.');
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
