<?php
// customer/buy_voucher.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Buy Recharge";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/customer/header.php')) {
    require_once(APPPATH . 'Views/customer/header.php');
}

// Fetch voucher profiles for this company and matching the user's connection type
$profiles = $db_sq->fetchAll("SELECT * FROM voucher_profiles WHERE company_id = ? AND type = ? ORDER BY price ASC", [$company_id, $type]);
?>

<style>
    /* Ensure Layout & Font-Awesome Render Instantly */
    body { font-family: 'Inter', -apple-system, sans-serif !important; }
    .main-content { margin-left: 280px; margin-top: 72px; padding: 32px; min-height: calc(100vh - 72px); box-sizing: border-box; }
    @media (max-width: 991px) { .main-content { margin-left: 0 !important; padding: 16px !important; } }
    
    /* Ecommerce Product Card Design for Packages */
    .product-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 24px;
        margin-top: 24px;
    }
    .product-card {
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 20px !important;
        width: 300px;
        max-width: 100%;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(148, 163, 184, 0.15) !important;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .product-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 20px 35px rgba(148, 163, 184, 0.25) !important;
        border-color: #3b82f6 !important;
    }
    
    .product-banner {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        height: 140px;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        border-bottom: 1px solid #e2e8f0;
    }
    .product-banner-icon {
        width: 68px;
        height: 68px;
        border-radius: 50%;
        background: #ffffff;
        color: #3b82f6;
        font-size: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.15);
    }
    .product-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        background: #3b82f6;
        color: #ffffff;
        font-size: 10px;
        font-weight: 800;
        padding: 4px 12px;
        border-radius: 50px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .product-badge.pppoe {
        background: #10b981;
    }

    .product-details {
        padding: 24px;
        text-align: center;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .product-name {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a !important;
        margin: 0 0 10px 0;
    }
    .product-meta-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px dashed #e2e8f0;
        font-size: 13px;
        color: #475569;
    }
    .product-price-section {
        margin-top: 20px;
    }
    .product-price-label {
        font-size: 11px;
        color: #94a3b8;
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.5px;
    }
    .product-price-value {
        font-size: 32px;
        font-weight: 900;
        color: #10b981;
        margin-top: 4px;
    }

    .product-footer {
        padding: 20px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .btn-buy-now {
        width: 100%;
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        border: none;
        padding: 12px;
        border-radius: 10px;
        color: white !important;
        font-weight: 700;
        font-size: 14px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s ease;
    }
    .btn-buy-now:hover {
        opacity: 0.95;
        box-shadow: 0 4px 12px rgba(29, 78, 216, 0.2);
    }
    .btn-wallet-pay {
        width: 100%;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        padding: 10px;
        border-radius: 10px;
        color: #475569 !important;
        font-weight: 600;
        font-size: 12px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .btn-wallet-pay:hover {
        background: #f1f5f9;
    }

    .target-option-card {
        flex: 1;
        min-width: 220px;
        border: 2px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        gap: 12px;
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        user-select: none;
    }
    .target-option-card:hover {
        border-color: #93c5fd;
        background-color: #f8fafc;
    }
    .target-option-card.active {
        border-color: #3b82f6;
        background-color: #eff6ff;
        box-shadow: 0 4px 15px rgba(59, 130, 246, 0.1);
    }
    .target-option-card input[type="radio"] {
        display: none;
    }
    .target-option-card .custom-radio-indicator {
        width: 20px;
        height: 20px;
        border: 2px solid #cbd5e1;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }
    .target-option-card.active .custom-radio-indicator {
        border-color: #3b82f6;
    }
    .target-option-card .custom-radio-indicator::after {
        content: '';
        width: 10px;
        height: 10px;
        background-color: #3b82f6;
        border-radius: 50%;
        transform: scale(0);
        transition: transform 0.2s ease;
    }
    .target-option-card.active .custom-radio-indicator::after {
        transform: scale(1);
    }
    .target-option-icon {
        font-size: 20px;
        color: #64748b;
        transition: color 0.2s ease;
    }
    .target-option-card.active .target-option-icon {
        color: #3b82f6;
    }
    .target-option-text {
        display: flex;
        flex-direction: column;
        text-align: left;
    }
    .target-option-title {
        font-weight: 700;
        font-size: 14px;
        color: #1e293b;
    }
    .target-option-desc {
        font-size: 11px;
        color: #64748b;
        margin-top: 2px;
    }
</style>

<!-- Main Content -->
<main class="main-content">
    <div class="page-header">
        <h1 class="page-title">Buy Recharge Plan 🛒</h1>
        <p class="page-subtitle">Select a plan to recharge your <?= strtoupper(htmlspecialchars($type)) ?> account instantly.</p>
    </div>

    <!-- Recharge Target Selection Card -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 24px; margin-bottom: 30px; box-shadow: 0 10px 25px rgba(148, 163, 184, 0.08);">
        <h3 style="margin: 0 0 18px 0; color: #0f172a; font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-user-cog" style="color: #3b82f6;"></i> Recharge Target (কার জন্য রিচার্জ করবেন?)
        </h3>
        
        <div style="display: flex; flex-wrap: wrap; gap: 16px;">
            <label class="target-option-card active" id="card-target-self">
                <input type="radio" name="recharge_target" value="self" checked onchange="toggleRechargeTarget(this.value)">
                <div class="custom-radio-indicator"></div>
                <i class="fas fa-user target-option-icon"></i>
                <div class="target-option-text">
                    <span class="target-option-title">For Myself</span>
                    <span class="target-option-desc">আমার নিজের অ্যাকাউন্টে</span>
                </div>
            </label>
            <label class="target-option-card" id="card-target-gift">
                <input type="radio" name="recharge_target" value="gift" onchange="toggleRechargeTarget(this.value)">
                <div class="custom-radio-indicator"></div>
                <i class="fas fa-gift target-option-icon"></i>
                <div class="target-option-text">
                    <span class="target-option-title">Gift to Someone Else</span>
                    <span class="target-option-desc">অন্য কাউকে গিফট করুন 🎁</span>
                </div>
            </label>
        </div>

        <div id="gift-fields-container" style="display: none; margin-top: 20px; max-width: 500px;">
            <label style="display: block; font-size: 13px; font-weight: 700; color: #475569; margin-bottom: 8px;">Recipient's Username (গ্রহীতার ইউজারনেম)</label>
            <div style="display: flex; gap: 10px;">
                <input type="text" id="recipient_username_input" placeholder="e.g. customer123" style="flex-grow: 1; border: 1px solid #cbd5e1; border-radius: 10px; padding: 10px 16px; font-size: 14px; outline: none; transition: border-color 0.2s;" oninput="onUsernameInputChanged()">
                <button type="button" id="btn-verify-recipient" onclick="verifyRecipient()" style="background: #3b82f6; border: none; color: white; padding: 10px 20px; border-radius: 10px; font-weight: 600; font-size: 14px; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: background-color 0.2s;">
                    <i class="fas fa-search"></i> Verify
                </button>
            </div>
            <div id="verification-status" style="margin-top: 8px; font-size: 13px; font-weight: 600;"></div>
        </div>
    </div>

    <?php if (empty($profiles)): ?>
        <div style="background: #ffffff; border: 1px dashed #e2e8f0; padding: 50px; text-align: center; border-radius: 20px;">
            <i class="fas fa-folder-open fa-3x" style="color: #cbd5e1; margin-bottom: 15px;"></i>
            <h3 style="margin: 0; color: #0f172a;">No Plans Available</h3>
            <p style="color: #64748b; margin-top: 10px;">There are no <?= strtoupper(htmlspecialchars($type)) ?> plans configured for your area.</p>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($profiles as $p): ?>
                <div class="product-card">
                    <div class="product-banner">
                        <span class="product-badge <?= htmlspecialchars($type) ?>"><?= strtoupper(htmlspecialchars($type)) ?></span>
                        <div class="product-banner-icon">
                            <i class="fas <?= $type === 'pppoe' ? 'fa-network-wired' : 'fa-wifi' ?>"></i>
                        </div>
                    </div>
                    
                    <div class="product-details">
                        <h3 class="product-name"><?= htmlspecialchars($p['name']) ?></h3>
                        
                        <div style="margin: 15px 0;">
                            <div class="product-meta-row">
                                <span>Validity</span>
                                <strong style="color: #0f172a;"><?= htmlspecialchars($p['validity']) ?></strong>
                            </div>
                            <div class="product-meta-row">
                                <span>Connection</span>
                                <strong style="color: #0f172a; text-transform: uppercase;"><?= htmlspecialchars($type) ?></strong>
                            </div>
                        </div>

                        <div class="product-price-section">
                            <div class="product-price-label">Price</div>
                            <div class="product-price-value">BDT <?= number_format($p['price'], 2) ?></div>
                        </div>
                    </div>
                    
                    <div class="product-footer">
                        <form action="<?= function_exists('base_url') ? base_url('customer/initiate_payment') : 'initiate_payment.php' ?>" method="POST" class="purchase-form" style="margin: 0;">
                            <?php if (class_exists('CSRF') && method_exists('CSRF', 'tokenField')): ?>
                                <?= CSRF::tokenField() ?>
                            <?php endif; ?>
                            <input type="hidden" name="profile_id" value="<?= htmlspecialchars($p['id']) ?>">
                            <input type="hidden" name="recipient_username" class="target-recipient-input" value="">
                            <button type="submit" class="btn-buy-now">
                                BUY NOW <i class="fas fa-arrow-right"></i>
                            </button>
                        </form>

                        <?php if (($customer_data['wallet_balance'] ?? 0) >= $p['price']): ?>
                        <form action="<?= function_exists('base_url') ? base_url('customer/pay_wallet') : 'pay_wallet.php' ?>" method="POST" class="purchase-form" style="margin: 0;">
                            <?php if (class_exists('CSRF') && method_exists('CSRF', 'tokenField')): ?>
                                <?= CSRF::tokenField() ?>
                            <?php endif; ?>
                            <input type="hidden" name="profile_id" value="<?= htmlspecialchars($p['id']) ?>">
                            <input type="hidden" name="recipient_username" class="target-recipient-input" value="">
                            <button type="submit" onclick="return confirm('Use BDT <?= number_format($p['price'], 2) ?> from your wallet?')" class="btn-wallet-pay">
                                PAY WITH WALLET <i class="fas fa-wallet"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</main>

<script>
    function toggleRechargeTarget(value) {
        const container = document.getElementById('gift-fields-container');
        const statusDiv = document.getElementById('verification-status');
        const usernameInput = document.getElementById('recipient_username_input');
        
        document.getElementById('card-target-self').classList.remove('active');
        document.getElementById('card-target-gift').classList.remove('active');
        
        if (value === 'gift') {
            document.getElementById('card-target-gift').classList.add('active');
            container.style.display = 'block';
        } else {
            document.getElementById('card-target-self').classList.add('active');
            container.style.display = 'none';
            usernameInput.value = '';
            statusDiv.innerHTML = '';
            updateFormsRecipient('');
        }
    }

    function onUsernameInputChanged() {
        const username = document.getElementById('recipient_username_input').value.trim();
        const statusDiv = document.getElementById('verification-status');
        statusDiv.style.color = '#e11d48';
        statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Please verify the username before purchasing.';
        updateFormsRecipient('');
    }

    function verifyRecipient() {
        const username = document.getElementById('recipient_username_input').value.trim();
        const statusDiv = document.getElementById('verification-status');
        const btn = document.getElementById('btn-verify-recipient');
        
        if (!username) {
            statusDiv.style.color = '#e11d48';
            statusDiv.innerHTML = 'Please enter a username.';
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking...';
        statusDiv.innerHTML = '';

        fetch('<?= function_exists("base_url") ? base_url("customer/verify_recipient") : "verify_recipient.php" ?>?username=' + encodeURIComponent(username))
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-search"></i> Verify';
                
                if (data.success) {
                    statusDiv.style.color = '#16a34a';
                    statusDiv.innerHTML = '<i class="fas fa-check-circle"></i> Recipient Found: ' + data.fullname + ' (' + (data.status === 'active' ? 'Active' : 'Inactive') + ')';
                    updateFormsRecipient(username);
                } else {
                    statusDiv.style.color = '#e11d48';
                    statusDiv.innerHTML = '<i class="fas fa-times-circle"></i> ' + data.message;
                    updateFormsRecipient('');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-search"></i> Verify';
                statusDiv.style.color = '#e11d48';
                statusDiv.innerHTML = 'An error occurred. Please try again.';
                updateFormsRecipient('');
            });
    }

    function updateFormsRecipient(username) {
        const inputs = document.querySelectorAll('.target-recipient-input');
        inputs.forEach(input => {
            input.value = username;
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('.purchase-form');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                const targetRadio = document.querySelector('input[name="recharge_target"]:checked');
                if (targetRadio && targetRadio.value === 'gift') {
                    const recipientVal = form.querySelector('.target-recipient-input').value;
                    if (!recipientVal) {
                        e.preventDefault();
                        alert('Please enter and verify a valid recipient username first.');
                    }
                }
            });
        });
    });
</script>

<?php 
if (file_exists(__DIR__ . '/footer.php')) {
    require_once('footer.php');
} elseif (file_exists(APPPATH . 'Views/customer/footer.php')) {
    require_once(APPPATH . 'Views/customer/footer.php');
}
?>
