<?php
// admin/payment_gateway.php
require_once '../includes/db.php';

$active_page = 'payment_gateway';
$header_title = 'Payment Gateway';
$header_subtitle = 'Configure and manage your automated payment systems';

include 'layout/header.php';

// Fetch settings
$settings_stmt = $db->query("SELECT * FROM vpn_settings");
$config = [];
if ($settings_stmt) {
    while($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
        $config[$row['key']] = $row['value'];
    }
}
?>

<style>
.status-toggle-container {
    background: rgba(0, 0, 0, 0.4);
    padding: 3px;
    border-radius: 30px;
    display: inline-flex;
    border: 1px solid rgba(255, 255, 255, 0.08);
}
.status-toggle-label {
    margin: 0;
    cursor: pointer;
    position: relative;
    display: inline-block;
}
.status-toggle-input {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}
.status-toggle-span {
    padding: 6px 16px;
    border-radius: 30px;
    font-size: 0.75rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #94a3b8;
    transition: all 0.25s ease;
}
.status-toggle-input:checked + .status-toggle-span.status-active {
    background: rgba(16, 185, 129, 0.15);
    color: #10b981;
    border: 1px solid rgba(16, 185, 129, 0.2);
    box-shadow: 0 0 10px rgba(16, 185, 129, 0.1);
}
.status-toggle-input:checked + .status-toggle-span.status-inactive {
    background: rgba(239, 68, 68, 0.15);
    color: #ef4444;
    border: 1px solid rgba(239, 68, 68, 0.2);
    box-shadow: 0 0 10px rgba(239, 68, 68, 0.1);
}
</style>

<div class="settings-container" style="max-width: 1000px;">
    <?php if (isset($_GET['success'])): ?>
        <div class="card" style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); margin-bottom: 2rem; border-radius: 12px; padding: 1rem 1.5rem;">
            <div style="display: flex; align-items: center; gap: 12px; color: #10b981;">
                <i class="fas fa-check-circle" style="font-size: 1.25rem;"></i>
                <div>
                    <h4 style="margin: 0; font-weight: 600;">Settings Saved</h4>
                    <p style="margin: 2px 0 0 0; font-size: 0.85rem; color: #a7f3d0;">Your payment gateway configurations have been updated successfully!</p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <form action="api/save_settings.php" method="POST">
        <!-- Pass redirect parameter to save_settings.php -->
        <input type="hidden" name="redirect" value="payment_gateway.php">


        <!-- 2. UddoktaPay Integration -->
        <div class="card" style="margin-bottom: 2rem; overflow: hidden; position: relative;">
            <div style="position: absolute; top: -100px; right: -100px; width: 300px; height: 300px; background: radial-gradient(circle, rgba(16,185,129,0.15) 0%, rgba(0,0,0,0) 70%); pointer-events: none;"></div>

            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 1.25rem; margin-bottom: 1.5rem;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 48px; height: 48px; border-radius: 10px; background: rgba(16, 185, 129, 0.1); display: flex; align-items: center; justify-content: center; color: #10b981;">
                        <i class="fas fa-credit-card" style="font-size: 1.5rem;"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.2rem; font-weight: 600;">UddoktaPay Integration</h3>
                        <p style="margin: 2px 0 0 0; font-size: 0.85rem; color: var(--text-muted);">Receive automated payments inside your VPN panel via UddoktaPay</p>
                    </div>
                </div>
                <div>
                    <div class="status-toggle-container">
                        <label class="status-toggle-label">
                            <input type="radio" name="uddoktapay_status" value="active" <?= ($config['uddoktapay_status'] ?? 'active') === 'active' ? 'checked' : '' ?> class="status-toggle-input">
                            <span class="status-toggle-span status-active"><span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981; display: inline-block;"></span> Active</span>
                        </label>
                        <label class="status-toggle-label">
                            <input type="radio" name="uddoktapay_status" value="inactive" <?= ($config['uddoktapay_status'] ?? 'active') === 'inactive' ? 'checked' : '' ?> class="status-toggle-input">
                            <span class="status-toggle-span status-inactive"><span style="width: 6px; height: 6px; border-radius: 50%; background: #ef4444; display: inline-block;"></span> Inactive</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                <div class="form-group">
                    <label class="form-label" style="display: flex; align-items: center; gap: 6px;">
                        API Key <i class="fas fa-info-circle" style="font-size: 0.75rem; color: var(--text-muted);" title="Acquired from your UddoktaPay panel"></i>
                    </label>
                    <input type="password" name="uddoktapay_api_key" class="form-control" value="<?= htmlspecialchars($config['uddoktapay_api_key'] ?? '') ?>" placeholder="Enter UddoktaPay API Key" style="background: rgba(0,0,0,0.2);">
                </div>
                <div class="form-group">
                    <label class="form-label" style="display: flex; align-items: center; gap: 6px;">
                        API URL <i class="fas fa-info-circle" style="font-size: 0.75rem; color: var(--text-muted);" title="Endpoint to submit payments to UddoktaPay"></i>
                    </label>
                    <input type="text" name="uddoktapay_api_url" class="form-control" value="<?= htmlspecialchars($config['uddoktapay_api_url'] ?? '') ?>" placeholder="https://sandbox.uddoktapay.com/api/checkout-v2" style="background: rgba(0,0,0,0.2);">
                </div>
            </div>
            
            <div style="background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.1); border-radius: 8px; padding: 1rem; margin-top: 1.5rem;">
                <h4 style="margin: 0 0 0.5rem 0; color: #34d399; font-size: 0.9rem; font-weight: 600;"><i class="fas fa-link"></i> Webhook Callback URL</h4>
                <p style="margin: 0 0 0.75rem 0; font-size: 0.85rem; color: var(--text-muted);">
                    Ensure your UddoktaPay account panel webhook is configured correctly. For this app, configure your callback/IPN URLs to point to:
                </p>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <?php 
                        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                        $host = $_SERVER['HTTP_HOST'];
                        $webhook_url = $protocol . "://" . $host . str_replace('admin/payment_gateway.php', 'api/wallet_webhook.php', $_SERVER['SCRIPT_NAME']);
                    ?>
                    <input type="text" class="form-control" value="<?= $webhook_url ?>" readonly style="background: rgba(0,0,0,0.3); border-color: rgba(255,255,255,0.05); font-family: monospace; font-size: 0.85rem;">
                    <button type="button" class="btn btn-outline" onclick="navigator.clipboard.writeText('<?= $webhook_url ?>'); alert('Webhook URL Copied!');" style="white-space: nowrap;"><i class="fas fa-copy"></i> Copy</button>
                </div>
            </div>
        </div>

        <!-- 3. ZiniPay Integration -->
        <div class="card" style="margin-bottom: 2rem; overflow: hidden; position: relative;">
            <div style="position: absolute; top: -100px; right: -100px; width: 300px; height: 300px; background: radial-gradient(circle, rgba(20,184,166,0.15) 0%, rgba(0,0,0,0) 70%); pointer-events: none;"></div>

            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 1.25rem; margin-bottom: 1.5rem;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 48px; height: 48px; border-radius: 10px; background: rgba(20, 184, 166, 0.1); display: flex; align-items: center; justify-content: center; color: #14b8a6;">
                        <i class="fas fa-credit-card" style="font-size: 1.5rem;"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.2rem; font-weight: 600;">ZiniPay Integration</h3>
                        <p style="margin: 2px 0 0 0; font-size: 0.85rem; color: var(--text-muted);">Receive automated payments inside your VPN panel via ZiniPay</p>
                    </div>
                </div>
                <div>
                    <div class="status-toggle-container">
                        <label class="status-toggle-label">
                            <input type="radio" name="zinipay_status" value="active" <?= ($config['zinipay_status'] ?? 'inactive') === 'active' ? 'checked' : '' ?> class="status-toggle-input">
                            <span class="status-toggle-span status-active"><span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981; display: inline-block;"></span> Active</span>
                        </label>
                        <label class="status-toggle-label">
                            <input type="radio" name="zinipay_status" value="inactive" <?= ($config['zinipay_status'] ?? 'inactive') === 'inactive' ? 'checked' : '' ?> class="status-toggle-input">
                            <span class="status-toggle-span status-inactive"><span style="width: 6px; height: 6px; border-radius: 50%; background: #ef4444; display: inline-block;"></span> Inactive</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                <div class="form-group">
                    <label class="form-label" style="display: flex; align-items: center; gap: 6px;">
                        Brand API Key <i class="fas fa-info-circle" style="font-size: 0.75rem; color: var(--text-muted);" title="Acquired from your ZiniPay dashboard"></i>
                    </label>
                    <input type="password" name="zinipay_api_key" class="form-control" value="<?= htmlspecialchars($config['zinipay_api_key'] ?? '') ?>" placeholder="Enter ZiniPay Brand API Key" style="background: rgba(0,0,0,0.2);">
                </div>
                <div class="form-group">
                    <label class="form-label" style="display: flex; align-items: center; gap: 6px;">
                        API URL <i class="fas fa-info-circle" style="font-size: 0.75rem; color: var(--text-muted);" title="Endpoint to submit payments to ZiniPay"></i>
                    </label>
                    <input type="text" name="zinipay_api_url" class="form-control" value="<?= htmlspecialchars($config['zinipay_api_url'] ?? 'https://api.zinipay.com') ?>" placeholder="https://api.zinipay.com" style="background: rgba(0,0,0,0.2);">
                </div>
            </div>
            
            <div style="background: rgba(20, 184, 166, 0.05); border: 1px solid rgba(20, 184, 166, 0.1); border-radius: 8px; padding: 1rem; margin-top: 1.5rem;">
                <h4 style="margin: 0 0 0.5rem 0; color: #14b8a6; font-size: 0.9rem; font-weight: 600;"><i class="fas fa-link"></i> Webhook Callback URL</h4>
                <p style="margin: 0 0 0.75rem 0; font-size: 0.85rem; color: var(--text-muted);">
                    Ensure your ZiniPay account panel webhook is configured correctly. For this app, configure your callback/IPN URLs to point to:
                </p>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <?php 
                        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                        $host = $_SERVER['HTTP_HOST'];
                        $webhook_url = $protocol . "://" . $host . str_replace('admin/payment_gateway.php', 'api/wallet_webhook.php', $_SERVER['SCRIPT_NAME']);
                    ?>
                    <input type="text" class="form-control" value="<?= $webhook_url ?>" readonly style="background: rgba(0,0,0,0.3); border-color: rgba(255,255,255,0.05); font-family: monospace; font-size: 0.85rem;">
                    <button type="button" class="btn btn-outline" onclick="navigator.clipboard.writeText('<?= $webhook_url ?>'); alert('Webhook URL Copied!');" style="white-space: nowrap;"><i class="fas fa-copy"></i> Copy</button>
                </div>
            </div>
        </div>



        <!-- Future Gateways Placeholder with gorgeous design -->
        <div class="card" style="margin-bottom: 2rem; opacity: 0.6; background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.08);">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 48px; height: 48px; border-radius: 10px; background: rgba(255, 255, 255, 0.05); display: flex; align-items: center; justify-content: center; color: var(--text-muted);">
                        <i class="fas fa-plus" style="font-size: 1.25rem;"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.1rem; font-weight: 600; color: var(--text-muted);">bKash / Rocket / Nagad / SSLCommerz</h3>
                        <p style="margin: 2px 0 0 0; font-size: 0.8rem; color: var(--text-muted);">Additional payment gateways will be supported in future updates</p>
                    </div>
                </div>
                <div>
                    <span class="status-badge" style="background: rgba(255, 255, 255, 0.05); color: var(--text-muted); border: 1px solid rgba(255, 255, 255, 0.05); padding: 4px 10px; border-radius: 30px; font-size: 0.7rem;">
                        Coming Soon
                    </span>
                </div>
            </div>
        </div>

        <div style="margin-top: 2rem; display: flex; gap: 1rem;">
            <button type="submit" class="btn btn-primary" style="padding: 1rem 3rem;"><i class="fas fa-save"></i> Save Gateway Configuration</button>
            <a href="settings.php" class="btn btn-outline" style="padding: 1rem 2rem; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Back to Settings</a>
        </div>
    </form>


</div>

<?php include 'layout/footer.php'; ?>
