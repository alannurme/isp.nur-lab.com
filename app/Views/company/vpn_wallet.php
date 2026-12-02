<?php
// company/vpn_wallet.php
$company      = $company ?? [];
$customer     = $customer ?? [];
$real_cid     = $real_cid ?? 0;
$balance      = $balance ?? 0.00;
$transactions = $transactions ?? [];
$config       = $config ?? [];
$up_active    = $up_active ?? false;
$pp_active    = $pp_active ?? false;
$any_active   = $any_active ?? false;
$site_name    = $site_name ?? 'NUR LAB ISP';
$error        = $error ?? null;
$msg          = $msg ?? null;
$current_page = 'vpn_wallet.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wallet | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <style>
    .wallet-hero {
        background: linear-gradient(135deg, rgba(16,185,129,0.15) 0%, rgba(99,102,241,0.15) 100%);
        border: 1px solid rgba(16,185,129,0.2);
        border-radius: 20px;
        padding: 30px;
        text-align: center;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
    }
    .balance-amount {
        font-size: 3.5rem;
        font-weight: 800;
        color: #10b981;
        letter-spacing: -2px;
        line-height: 1.2;
        margin: 10px 0;
        text-shadow: 0 0 12px rgba(16, 185, 129, 0.2);
    }
    .balance-label {
        color: var(--text-muted);
        font-size: 0.85rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 2px;
    }
    .tx-item {
        background: rgba(15, 23, 42, 0.4);
        border: 1px solid var(--glass-border);
        border-radius: 12px;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        gap: 16px;
        transition: transform 0.2s;
    }
    .tx-item:hover {
        transform: translateY(-2px);
    }
    </style>
</head>
<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>
    <main class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">My Wallet</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Recharge your account balance and view logs</p>
            </div>
            <?php if (file_exists(APPPATH . 'Views/company/includes/header_actions.php')) include APPPATH . 'Views/company/includes/header_actions.php'; ?>
        </header>

        <div style="margin-top: 20px;">
            <?php if ($error): ?>
            <div class="vpn-alert vpn-alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>
            <?php if ($msg): ?>
            <div class="vpn-alert vpn-alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?>
            </div>
            <?php endif; ?>

            <div class="wallet-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; align-items: start; margin-bottom: 32px;">
                <!-- LEFT: Balance + Add Fund -->
                <div>
                    <div class="wallet-hero">
                        <div class="balance-label"><i class="fas fa-wallet" style="margin-right:6px;"></i> Available Balance</div>
                        <div class="balance-amount">৳<?= number_format($balance, 2) ?></div>
                        <div style="color:var(--text-muted); font-size: 0.82rem;">Your active wallet credits for VPN services.</div>
                    </div>

                    <div class="vpn-form-card" style="margin: 0;">
                        <div class="vpn-form-title"><i class="fas fa-plus-circle"></i> Add Balance</div>
                        <p style="color:var(--text-muted); font-size: 0.8rem; margin-bottom: 20px;">Top up your wallet instantly using dynamic payment methods.</p>

                        <?php if (!$any_active): ?>
                        <div style="background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.2); color:#ef4444; padding:16px; border-radius:12px; text-align:center; font-size: 0.85rem;">
                            <i class="fas fa-exclamation-triangle"></i> No active payment gateway configured. Please contact support.
                        </div>
                        <?php else: ?>
                        <form method="GET" action="<?= function_exists('base_url') ? base_url('company/vpn_wallet_topup.php') : 'vpn_wallet_topup.php' ?>">
                            <?php
                            $active_list = [];
                            if ($up_active) $active_list[] = ['id' => 'uddoktapay', 'name' => 'UddoktaPay', 'color' => '#10b981'];
                            if (!empty($pp_active)) $active_list[] = ['id' => 'piprapay', 'name' => 'PipraPay', 'color' => '#14b8a6'];
                            
                            $default_gateway = $active_list[0]['id'] ?? '';
                            $default_name = $active_list[0]['name'] ?? 'Gateway';
                            ?>
                            
                            <?php if (count($active_list) > 1): ?>
                            <div class="vpn-input-group" style="margin-bottom: 20px;">
                                <label class="vpn-label" style="margin-bottom: 8px;">Select Payment Gateway</label>
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px;">
                                    <?php foreach ($active_list as $index => $gw): ?>
                                    <label style="border: <?= $index === 0 ? '2px solid ' . $gw['color'] : '1px solid var(--glass-border)' ?>; background: <?= $index === 0 ? 'rgba(99, 102, 241, 0.05)' : 'transparent' ?>; padding: 12px; border-radius: 12px; display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer; color: <?= $index === 0 ? 'white' : '#94a3b8' ?>; transition: 0.2s;" id="label_<?= $gw['id'] ?>">
                                        <input type="radio" name="gateway" value="<?= $gw['id'] ?>" <?= $index === 0 ? 'checked' : '' ?> style="accent-color: <?= $gw['color'] ?>;" onclick="selectGateway('<?= $gw['id'] ?>')">
                                        <span style="font-weight: 600; font-size: 0.85rem;"><?= $gw['name'] ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <script>
                            function selectGateway(gateway) {
                                const btnText = document.getElementById('submit_btn_text');
                                const gateways = <?= json_encode($active_list) ?>;
                                
                                gateways.forEach(gw => {
                                    const lbl = document.getElementById('label_' + gw.id);
                                    if (gw.id === gateway) {
                                        btnText.innerText = 'Pay with ' + gw.name;
                                        lbl.style.borderColor = gw.color;
                                        lbl.style.background = 'rgba(99, 102, 241, 0.05)';
                                        lbl.style.color = 'white';
                                        lbl.style.borderWidth = '2px';
                                    } else {
                                        lbl.style.borderColor = 'var(--glass-border)';
                                        lbl.style.background = 'transparent';
                                        lbl.style.color = '#94a3b8';
                                        lbl.style.borderWidth = '1px';
                                    }
                                });
                            }
                            </script>
                            <?php else: ?>
                                <input type="hidden" name="gateway" value="<?= $default_gateway ?>">
                            <?php endif; ?>

                            <!-- Quick amounts -->
                            <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-bottom:20px;">
                                <?php foreach([50,100,200,500,1000,2000] as $qa): ?>
                                <button type="button" onclick="document.getElementById('topup_amount').value=<?= $qa ?>" class="vpn-btn vpn-btn-outline" style="font-weight:600; font-size: 0.8rem; height: 38px; justify-content: center;">
                                     ৳<?= number_format($qa) ?>
                                </button>
                                <?php endforeach; ?>
                            </div>

                            <div class="vpn-input-group" style="margin-bottom: 20px;">
                                <label class="vpn-label">Amount (৳)</label>
                                <div style="position:relative;">
                                    <span style="position:absolute; left:16px; top:50%; transform:translateY(-50%); color:#10b981; font-weight:700; font-size:1.1rem;">৳</span>
                                    <input type="number" id="topup_amount" name="amount" class="vpn-input" style="padding-left:36px;" min="10" max="100000" placeholder="0.00" required>
                                </div>
                            </div>
                            <button type="submit" class="vpn-btn vpn-btn-primary" style="width:100%; justify-content:center; height: 44px;">
                                <i class="fas fa-credit-card"></i> <span id="submit_btn_text">Pay with <?= $default_name ?></span>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- RIGHT: Transaction History -->
                <div class="vpn-table-wrap" style="margin: 0;">
                    <div class="vpn-section-header" style="margin-bottom: 20px;">
                        <div class="vpn-section-title"><i class="fas fa-history"></i> Wallet Log</div>
                    </div>
                    <?php if (empty($transactions)): ?>
                        <div style="text-align:center; padding:3rem 0; color:var(--text-muted); font-size: 0.85rem;">
                            <i class="fas fa-receipt" style="font-size:2.5rem; margin-bottom:1rem; display:block; opacity:0.3;"></i>
                            No wallet transactions yet.
                        </div>
                    <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:12px; max-height: 520px; overflow-y: auto; padding-right: 4px;">
                        <?php foreach($transactions as $tx):
                            $type_val = $tx['type'] ?? '';
                            $is_in = in_array($type_val, ['topup','admin_add']);
                            $icon  = match($type_val) {
                                'topup'         => 'fa-arrow-down-to-line',
                                'admin_add'     => 'fa-user-shield',
                                'purchase'      => 'fa-shopping-cart',
                                'renewal'       => 'fa-sync-alt',
                                'admin_deduct'  => 'fa-minus-circle',
                                default         => 'fa-circle'
                            };
                            $label = match($type_val) {
                                'topup'         => 'Balance Topup',
                                'admin_add'     => 'Admin Credit',
                                'purchase'      => 'VPN Purchase',
                                'renewal'       => 'VPN Renewal',
                                'admin_deduct'  => 'Admin Deduct',
                                default         => ucfirst($type_val)
                            };
                        ?>
                        <div class="tx-item">
                            <div style="width:40px; height:40px; border-radius:10px; background:<?= $is_in ? 'rgba(16,185,129,0.12)' : 'rgba(239,68,68,0.12)' ?>; display:flex; align-items:center; justify-content:center; color:<?= $is_in ? '#10b981' : '#ef4444' ?>; flex-shrink:0;">
                                <i class="fas <?= $icon ?>"></i>
                            </div>
                            <div style="flex:1; min-width:0;">
                                <div style="color:white; font-weight:600; font-size:0.88rem;"><?= $label ?></div>
                                <div style="color:var(--text-muted); font-size:0.75rem; margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    <?= htmlspecialchars($tx['description'] ?? '') ?>
                                </div>
                                <div style="color:#475569; font-size:0.7rem; margin-top:2px;">
                                    <?= date('M d, Y H:i', strtotime($tx['created_at'] ?? 'now')) ?>
                                </div>
                            </div>
                            <div style="font-size:1rem; font-weight: 700; color: <?= $is_in ? '#10b981' : '#ef4444' ?>; white-space:nowrap;">
                                <?= $is_in ? '+' : '-' ?>৳<?= number_format(($tx['amount'] ?? 0), 2) ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
