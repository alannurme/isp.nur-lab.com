<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}
if (file_exists(ROOTPATH . 'includes/notification_helper.php')) {
    require_once ROOTPATH . 'includes/notification_helper.php';
}

$db_header = class_exists('Database') ? Database::getInstance() : null;
$comp_id_header = $_SESSION['company_id'] ?? 0;

// Fetch SMS Credits
$sms_balance = 0;
if ($comp_id_header && $db_header) {
    try {
        $sms_credits = $db_header->fetchOne("SELECT balance, expiry_date FROM company_sms_credits WHERE company_id = ?", [$comp_id_header]);
        if ($sms_credits) {
            $is_exp = (!empty($sms_credits['expiry_date']) && strtotime($sms_credits['expiry_date']) < time());
            $sms_balance = $is_exp ? 0 : (int)$sms_credits['balance'];
        }
    } catch (\Throwable $e) {}
}

// Fetch VPN Wallet Balance
$vpn_balance = 0.00;
if ($comp_id_header && $db_header) {
    try {
        $comp_email_row = $db_header->fetchOne("SELECT email FROM companies WHERE id = ?", [$comp_id_header]);
        if ($comp_email_row) {
            $vpn_cust = $db_header->fetchOne("SELECT balance FROM vpn_customers WHERE email = ?", [$comp_email_row['email']]);
            if ($vpn_cust) {
                $vpn_balance = (float)$vpn_cust['balance'];
            }
        }
    } catch (\Throwable $e) {}
}

// Fetch Active Coupons valid for this company
$today = date('Y-m-d');
$valid_coupons = [];
$pkgs_map = [];

if ($db_header) {
    try {
        $active_coupons_raw = $db_header->fetchAll("
            SELECT * FROM coupons 
            WHERE status = 'active' 
              AND is_secret = 0
              AND (expiry_date IS NULL OR expiry_date >= ?)
            ORDER BY id DESC
        ", [$today]);

        foreach ($active_coupons_raw as $c) {
            if (($c['target_type'] ?? 'all') === 'all') {
                $valid_coupons[] = $c;
            } else {
                $allowed = explode(',', $c['target_companies'] ?? '');
                if (in_array($comp_id_header, $allowed)) {
                    $valid_coupons[] = $c;
                }
            }
        }

        $pkgs_raw = $db_header->fetchAll("SELECT id, name FROM packages");
        foreach ($pkgs_raw as $p) {
            $pkgs_map[$p['id']] = $p['name'];
        }
    } catch (\Throwable $e) {}
}

// Check current theme safely
$is_light_mode = false;
if ($comp_id_header && $db_header) {
    try {
        $comp_theme = $db_header->fetchOne("SELECT panel_bg_color FROM companies WHERE id = ?", [$comp_id_header]);
        $is_light_mode = ($comp_theme && in_array($comp_theme['panel_bg_color'] ?? '', ['#f8fafc', '#fafafa', '#ffffff']));
    } catch (\Throwable $e) {}
}
?>

<div class="header-right" style="display: flex; align-items: center; gap: 12px;">
    <!-- Coupons Dropdown Toggle Button -->
    <?php if (count($valid_coupons) > 0): ?>
    <div class="coupon-dropdown-wrapper" style="position: relative; display: inline-block;">
        <button onclick="toggleCouponDropdown()" class="nav-icon-btn coupon-btn" title="Available Coupons"
            style="color: var(--text-main); font-size: 18px; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 10px; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.2); cursor: pointer; position: relative;">
            <i class="fas fa-tags" style="color: #f59e0b;"></i>
            <span class="coupon-badge" style="position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; font-size: 9px; font-weight: 800; border-radius: 50%; width: 16px; height: 16px; display: flex; align-items: center; justify-content: center; border: 2px solid #0f172a;"><?= count($valid_coupons) ?></span>
        </button>
        
        <!-- Dropdown Menu -->
        <div id="couponDropdown" class="coupon-dropdown-menu" style="display: none; position: absolute; right: 0; top: 50px; width: 280px; background: var(--sidebar-bg, #0f172a); border: 1px solid var(--glass-border, rgba(255,255,255,0.08)); border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.5); z-index: 1000; padding: 12px; box-sizing: border-box;">
            <h4 style="margin: 0 0 10px 0; font-size: 14px; font-weight: 700; color: var(--text-main, #fff); border-bottom: 1px solid var(--glass-border, rgba(255,255,255,0.08)); padding-bottom: 8px;">Available Coupons</h4>
            <div style="max-height: 200px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px;">
                <?php foreach ($valid_coupons as $vc): ?>
                    <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--glass-border, rgba(255,255,255,0.08)); padding: 8px 10px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                        <div style="text-align: left;">
                            <div style="font-weight: 700; font-family: monospace; color: #f59e0b; font-size: 13.5px;"><?= htmlspecialchars($vc['code']) ?></div>
                            <div style="font-size: 11px; color: var(--text-muted, #94a3b8); margin-top: 2px;">
                                <?= ($vc['type'] ?? 'percentage') === 'percentage' ? number_format($vc['value']).'% OFF' : '৳'.number_format($vc['value']).' OFF' ?>
                                <?php if (($vc['package_target_type'] ?? 'all') !== 'all'): ?>
                                    <?php 
                                    $p_ids = explode(',', $vc['target_packages'] ?? '');
                                    $p_names = [];
                                    foreach ($p_ids as $pid) {
                                        if (isset($pkgs_map[$pid])) $p_names[] = $pkgs_map[$pid];
                                    }
                                    ?>
                                    <span style="display:block; font-size:10px; color:#818cf8; margin-top: 1px;" title="<?= htmlspecialchars(implode(', ', $p_names)) ?>">
                                        For: <?= count($p_names) > 1 ? 'Multiple PKGs' : ($p_names[0] ?? 'Selected PKG') ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <button type="button" onclick="copyCouponCode('<?= htmlspecialchars(addslashes($vc['code'])) ?>', this)" style="padding: 4px 8px; background: var(--primary, #6366f1); border: none; border-radius: 6px; color: white; font-size: 11px; font-weight: 700; cursor: pointer; transition: all 0.2s;">Copy</button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Theme Toggle Button (Light/Dark Mode) -->
    <button onclick="toggleTheme()" class="nav-icon-btn" id="themeToggleBtn" title="Toggle Light/Dark Mode"
        style="color: var(--text-main); font-size: 18px; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 10px; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border, rgba(255,255,255,0.08)); cursor: pointer;">
        <i class="fas <?= $is_light_mode ? 'fa-moon' : 'fa-sun' ?>" style="color: var(--text-main);"></i>
    </button>

    <!-- SMS Credits Display -->
    <a href="<?= function_exists('cb_url') ? cb_url('sms/recharge.php') : (function_exists('base_url') ? base_url('company/sms/recharge.php') : 'sms/recharge.php') ?>" class="nav-icon-btn sms-credit-badge" title="Buy SMS Credits"
        style="display: flex; align-items: center; gap: 8px; padding: 0 15px; height: 40px; border-radius: 10px; background: rgba(99, 102, 241, 0.1); border: 1px solid rgba(99, 102, 241, 0.2); text-decoration: none; transition: all 0.3s ease;">
        <i class="fas fa-comment-sms" style="color: #6366f1; font-size: 16px;"></i>
        <span style="color: var(--text-main); font-weight: 700; font-size: 14px;"><?= number_format($sms_balance) ?></span>
        <span style="color: var(--text-muted); font-size: 11px; font-weight: 500; text-transform: uppercase; margin-left: -2px;">Credits</span>
    </a>

    <!-- VPN Wallet Balance Display -->
    <a href="<?= function_exists('base_url') ? base_url('company/vpn/wallet') : 'vpn_wallet.php' ?>" class="nav-icon-btn vpn-balance-badge" title="VPN Wallet Balance"
        style="display: flex; align-items: center; gap: 8px; padding: 0 15px; height: 40px; border-radius: 10px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); text-decoration: none; transition: all 0.3s ease;">
        <i class="fas fa-wallet" style="color: #10b981; font-size: 16px;"></i>
        <span style="color: var(--text-main); font-weight: 700; font-size: 14px;">৳<?= number_format($vpn_balance, 2) ?></span>
        <span style="color: var(--text-muted); font-size: 11px; font-weight: 500; text-transform: uppercase; margin-left: -2px;">VPN Balance</span>
    </a>
</div>

<style>
.sms-credit-badge:hover {
    background: rgba(99, 102, 241, 0.2) !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(99, 102, 241, 0.2);
}
.coupon-btn:hover {
    background: rgba(245, 158, 11, 0.2) !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(245, 158, 11, 0.2);
}
.vpn-balance-badge:hover {
    background: rgba(16, 185, 129, 0.2) !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.2);
}
@media (max-width: 600px) {
    .sms-credit-badge span:last-child, .vpn-balance-badge span:last-child {
        display: none;
    }
    .sms-credit-badge, .vpn-balance-badge {
        padding: 0 10px;
    }
}
</style>

<script>
    function toggleCouponDropdown() {
        var menu = document.getElementById('couponDropdown');
        if (menu) {
            if (menu.style.display === 'none' || menu.style.display === '') {
                menu.style.display = 'block';
            } else {
                menu.style.display = 'none';
            }
        }
    }

    window.addEventListener('click', function(e) {
        var menu = document.getElementById('couponDropdown');
        var btn = document.querySelector('.coupon-btn');
        if (menu && btn && !menu.contains(e.target) && !btn.contains(e.target)) {
            menu.style.display = 'none';
        }
    });

    function copyCouponCode(code, btn) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(code).then(function() {
                var origText = btn.textContent;
                btn.textContent = 'Copied!';
                btn.style.background = '#10b981';
                setTimeout(function() {
                    btn.textContent = origText;
                    btn.style.background = '';
                }, 1500);
            });
        }
    }

    function toggleTheme() {
        const btn = document.getElementById('themeToggleBtn');
        if (!btn) return;
        
        btn.disabled = true;
        const icon = btn.querySelector('i');
        if (!icon) return;
        const originalClass = icon.className;
        icon.className = 'fas fa-spinner fa-spin';
        
        fetch('<?= function_exists('base_url') ? base_url('company/api/toggle_theme.php') : 'api/toggle_theme.php' ?>')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Failed to toggle theme: ' + (data.error || 'Unknown error'));
                    btn.disabled = false;
                    icon.className = originalClass;
                }
            })
            .catch(err => {
                console.error('Theme switch error:', err);
                alert('An error occurred while switching themes.');
                btn.disabled = false;
                icon.className = originalClass;
            });
    }
</script>
