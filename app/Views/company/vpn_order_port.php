<?php
// company/vpn_order_port.php
$company   = $company ?? [];
$customer  = $customer ?? [];
$real_cid  = $real_cid ?? 0;
$balance   = $balance ?? 0.00;
$vpns      = $vpns ?? [];
$site_name = $site_name ?? 'NUR LAB ISP';
$error     = $error ?? null;
$msg       = $msg ?? null;
$current_page = 'vpn_order_port.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Extra Port | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
</head>
<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>
    <main class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Order Extra Port</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Open additional public ports for your VPN services</p>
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

            <div class="vpn-form-card" style="max-width: 600px; margin: 0 auto;">
                <div class="vpn-form-title"><i class="fas fa-plug"></i> Request New Port Forwarding</div>
                <form action="<?= function_exists('base_url') ? base_url('company/vpn_order_port') : '' ?>" method="POST">
                    <div class="vpn-input-group" style="margin-bottom: 16px;">
                        <label class="vpn-label">Select VPN Account</label>
                        <select name="vpn_id" class="vpn-input" required>
                            <option value="">-- select VPN --</option>
                            <?php foreach($vpns as $v): 
                                $port_fee = (float)($v['extra_port_price'] ?? 50.00);
                            ?>
                                <option value="<?= $v['id'] ?>" data-fee="<?= $port_fee ?>" <?= (int)($_POST['vpn_id'] ?? 0) === (int)$v['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($v['vpn_user']) ?> (<?= htmlspecialchars($v['vpn_ip'] ?? '') ?>) - Extra Port: ৳<?= number_format($port_fee, 0) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="vpn-input-group" style="margin-bottom: 16px;">
                        <label class="vpn-label">Private Port (Internal Port on your Router)</label>
                        <input type="number" name="private_port" class="vpn-input" placeholder="e.g. 80, 8080, 3389" value="<?= htmlspecialchars($_POST['private_port'] ?? '') ?>" min="1" max="65535" required>
                        <span style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; display: block;">The port where your local router service is currently running.</span>
                    </div>

                    <div class="vpn-input-group" style="margin-bottom: 16px;">
                        <label class="vpn-label">Protocol</label>
                        <select name="protocol" class="vpn-input">
                            <option value="tcp" <?= ($_POST['protocol'] ?? '') === 'tcp' ? 'selected' : '' ?>>TCP (Normal)</option>
                            <option value="udp" <?= ($_POST['protocol'] ?? '') === 'udp' ? 'selected' : '' ?>>UDP</option>
                        </select>
                    </div>

                    <div class="vpn-input-group" style="margin-bottom: 24px;">
                        <label class="vpn-label">Port Label / Comment (Optional)</label>
                        <input type="text" name="comment" class="vpn-input" placeholder="e.g. Minecraft Server, DVR, WebServer" value="<?= htmlspecialchars($_POST['comment'] ?? '') ?>">
                    </div>

                    <div style="background: rgba(99,102,241,0.05); border: 1px dashed var(--primary); padding: 1.25rem; border-radius: 12px; margin-bottom: 24px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span style="color: var(--text-muted); font-size: 0.9rem;">Port Setup Cost:</span>
                            <strong style="color: #10b981;" id="setup_cost_label">৳0.00 (One-time)</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted); font-size: 0.9rem;">Monthly Rate Increase:</span>
                            <strong style="color: #10b981;" id="monthly_cost_label">৳0.00 / month</strong>
                        </div>
                    </div>

                    <button type="submit" class="vpn-btn vpn-btn-primary" style="width: 100%; justify-content: center; height: 44px;">
                        <i class="fas fa-shopping-cart"></i> Order & Activate Port
                    </button>
                </form>
            </div>
        </div>
    </main>

    <script>
    function updatePortCosts() {
        const select = document.querySelector('select[name="vpn_id"]');
        if (!select) return;
        const selectedOption = select.options[select.selectedIndex];
        if (selectedOption && selectedOption.value !== "") {
            const fee = parseFloat(selectedOption.getAttribute('data-fee') || 50);
            document.getElementById('setup_cost_label').innerText = '৳' + fee.toFixed(2) + ' (One-time)';
            document.getElementById('monthly_cost_label').innerText = '৳' + fee.toFixed(2) + ' / month';
        } else {
            document.getElementById('setup_cost_label').innerText = '৳0.00 (One-time)';
            document.getElementById('monthly_cost_label').innerText = '৳0.00 / month';
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const vpnSelect = document.querySelector('select[name="vpn_id"]');
        if (vpnSelect) {
            vpnSelect.addEventListener('change', updatePortCosts);
            updatePortCosts();
        }
    });
    </script>
</body>
</html>
