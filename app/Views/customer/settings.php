<?php
// customer/settings.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Settings";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/customer/header.php')) {
    require_once(APPPATH . 'Views/customer/header.php');
}

if (!$mikrotik_connected) {
    $redirect_back = function_exists('base_url') ? base_url('customer/dashboard') : 'dashboard.php';
    echo "<div style='display: flex; align-items: center; justify-content: center; min-height: 100vh; background: #e8eff9; color: #1e293b;'>
            <div style='text-align: center; padding: 40px; background: #ffffff; border-radius: 16px; border: 1px solid rgba(15, 23, 42, 0.06); box-shadow: 0 10px 25px rgba(0,0,0,0.05);'>
                <div style='font-size: 64px; margin-bottom: 20px;'>⚠️</div>
                <h2 style='font-weight: 800; margin-bottom: 12px;'>Disconnected</h2>
                <p style='margin-bottom: 24px; color: #64748b;'>Unable to reach the router to change settings.</p>
                <a href='" . $redirect_back . "' style='display: inline-block; padding: 12px 24px; background: #3b82f6; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);'>Go Back</a>
            </div>
         </div></body></html>";
    exit;
}
?>

<!-- Main Content -->
<main class="main-content">
    <div class="page-header">
        <h1 class="page-title">Account Settings</h1>
        <p class="page-subtitle">Update your personal information and internet password.</p>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div
            style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 12px; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
            <i class="fa fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']);
            unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div
            style="background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 12px; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);">
            <i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($_SESSION['error']);
            unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="data-card" style="max-width: 800px;">
        <div class="card-header">
            <h3 class="card-title"><i class="fa fa-user-circle"></i> Profile Security</h3>
        </div>
        <div class="card-body">
            <form action="<?= function_exists('base_url') ? base_url('customer/update_profile') : 'update_profile.php' ?>" method="post">
                <?php if (class_exists('CSRF') && method_exists('CSRF', 'tokenField')): ?>
                    <?= CSRF::tokenField() ?>
                <?php endif; ?>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">Username (Locked)</label>
                        <input type="text" value="<?= htmlspecialchars($user) ?>" class="input-field" style="text-align: left; font-size: 1rem; padding: 12px; background: var(--bg-elevated); cursor: not-allowed; opacity: 0.6;" readonly>
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">Full Name</label>
                        <input type="text" name="fullname" value="<?= htmlspecialchars($customer_data['fullname'] ?? '') ?>" class="input-field" style="text-align: left; font-size: 1rem; padding: 12px; background: #ffffff;" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">Email Address</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($customer_data['email'] ?? '') ?>" class="input-field" style="text-align: left; font-size: 1rem; padding: 12px; background: #ffffff;" required>
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">Current Password</label>
                        <div style="position: relative; display: flex; align-items: center; width: 100%;">
                            <input id="currentPasswordInput" type="password" value="<?= htmlspecialchars($userdata['password'] ?? '') ?>" class="input-field" style="text-align: left; font-size: 1rem; padding: 12px; padding-right: 40px; background: #dcfce7; border: 1px solid #bbf7d0; color: #15803d; font-weight: 600;" readonly>
                            <button type="button" onclick="togglePasswordVisibility('currentPasswordInput', this)" style="position: absolute; right: 12px; background: none; border: none; color: #15803d; cursor: pointer; padding: 0; outline: none;">
                                <i class="fa fa-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">Address</label>
                        <input type="text" name="address" value="<?= htmlspecialchars($customer_data['address'] ?? '') ?>" class="input-field" style="text-align: left; font-size: 1rem; padding: 12px; background: #ffffff;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">New Password (leave blank to keep current)</label>
                        <div style="position: relative; display: flex; align-items: center; width: 100%;">
                            <input id="newPasswordInput" type="password" name="new_password" placeholder="••••••••" class="input-field" style="text-align: left; font-size: 1rem; padding: 12px; padding-right: 40px; letter-spacing: normal; background: #ffffff;">
                            <button type="button" onclick="togglePasswordVisibility('newPasswordInput', this)" style="position: absolute; right: 12px; background: none; border: none; color: var(--text-muted); cursor: pointer; padding: 0; outline: none;">
                                <i class="fa fa-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                    <div>
                        <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">Confirm New Password</label>
                        <div style="position: relative; display: flex; align-items: center; width: 100%;">
                            <input id="confirmPasswordInput" type="password" name="confirm_password" placeholder="••••••••" class="input-field" style="text-align: left; font-size: 1rem; padding: 12px; padding-right: 40px; letter-spacing: normal; background: #ffffff;">
                            <button type="button" onclick="togglePasswordVisibility('confirmPasswordInput', this)" style="position: absolute; right: 12px; background: none; border: none; color: var(--text-muted); cursor: pointer; padding: 0; outline: none;">
                                <i class="fa fa-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">Device MAC Address (optional)</label>
                        <input type="text" name="mac_address" value="<?= htmlspecialchars($customer_data['mac_address'] ?? '') ?>" placeholder="e.g. AA:BB:CC:DD:EE:FF" class="input-field" style="text-align: left; font-size: 1rem; padding: 12px; background: #ffffff;">
                    </div>
                </div>

                <div style="background: var(--bg-elevated); border: 1px solid var(--border-color); padding: 16px; border-radius: 8px; margin-bottom: 24px;">
                    <p style="font-size: 12px; color: var(--text-muted); margin: 0;">
                        <i class="fa fa-info-circle"></i> <strong>Note:</strong> Updating your password will also change your internet login password.
                    </p>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button type="submit" class="btn-renew" style="margin: 0; width: auto; padding: 12px 32px; background: #3b82f6; color: white; border: none; border-radius: 8px; font-weight: 700; cursor: pointer;">Save
                        Changes</button>
                    <a href="<?= function_exists('base_url') ? base_url('customer/dashboard') : 'dashboard.php' ?>"
                        style="display: flex; align-items: center; justify-content: center; padding: 12px 24px; color: var(--text-muted); text-decoration: none; font-size: 14px; font-weight: 600;">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="data-card" style="max-width: 800px; margin-top: 30px;">
        <div class="card-header">
            <h3 class="card-title"><i class="fa fa-id-card"></i> KYC Verification Status</h3>
        </div>
        <div class="card-body">
            <?php
            $kyc_status = $customer_data['kyc_status'] ?? 'none';
            $status_labels = [
                'verified' => ['label' => 'Verified', 'color' => '#10b981', 'bg' => 'rgba(16, 185, 129, 0.1)', 'icon' => 'fa-check-circle'],
                'approved' => ['label' => 'Verified', 'color' => '#10b981', 'bg' => 'rgba(16, 185, 129, 0.1)', 'icon' => 'fa-check-circle'],
                'pending' => ['label' => 'Pending Verification', 'color' => '#f59e0b', 'bg' => 'rgba(245, 158, 11, 0.1)', 'icon' => 'fa-clock-o'],
                'rejected' => ['label' => 'Rejected', 'color' => '#ef4444', 'bg' => 'rgba(239, 68, 68, 0.1)', 'icon' => 'fa-times-circle'],
                'failed' => ['label' => 'Rejected', 'color' => '#ef4444', 'bg' => 'rgba(239, 68, 68, 0.1)', 'icon' => 'fa-times-circle'],
                'none' => ['label' => 'Not Verified', 'color' => '#6b7280', 'bg' => 'rgba(107, 114, 128, 0.1)', 'icon' => 'fa-exclamation-circle']
            ];
            $current_status = $status_labels[$kyc_status] ?? $status_labels['none'];
            ?>
            
            <div style="display: flex; align-items: center; gap: 15px; padding: 16px; border-radius: 12px; background: <?= $current_status['bg'] ?>; border: 1px solid <?= $current_status['color'] ?>; margin-bottom: 24px;">
                <i class="fa <?= $current_status['icon'] ?>" style="font-size: 24px; color: <?= $current_status['color'] ?>;"></i>
                <div>
                    <h4 style="margin: 0; color: #1e293b; font-weight: 700; font-size: 15px; text-align: left;">Verification Status: <span style="color: <?= $current_status['color'] ?>;"><?= $current_status['label'] ?></span></h4>
                    <?php if ($kyc_status === 'verified' || $kyc_status === 'approved'): ?>
                        <p style="margin: 4px 0 0 0; font-size: 12px; color: #475569; text-align: left;">Your KYC verification is complete. Your account is fully verified.</p>
                    <?php elseif ($kyc_status === 'pending'): ?>
                        <p style="margin: 4px 0 0 0; font-size: 12px; color: #475569; text-align: left;">Your documents have been submitted and are pending review by our support team.</p>
                    <?php elseif ($kyc_status === 'rejected' || $kyc_status === 'failed'): ?>
                        <p style="margin: 4px 0 0 0; font-size: 12px; color: #475569; text-align: left;">Your submission was rejected. Please re-upload a clear copy of your National ID / Passport.</p>
                    <?php else: ?>
                        <p style="margin: 4px 0 0 0; font-size: 12px; color: #475569; text-align: left;">Please upload a copy of your National ID card or Passport to verify your identity.</p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($kyc_status === 'none' || $kyc_status === 'rejected' || $kyc_status === 'failed'): ?>
                <form action="<?= function_exists('base_url') ? base_url('customer/update_profile') : 'update_profile.php' ?>" method="post" enctype="multipart/form-data">
                    <?php if (class_exists('CSRF') && method_exists('CSRF', 'tokenField')): ?>
                        <?= CSRF::tokenField() ?>
                    <?php endif; ?>
                    <input type="hidden" name="kyc_action" value="upload">
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; font-size: 13px; color: var(--text-muted); margin-bottom: 8px; font-weight: 600; text-align: left;">Upload National ID Card (NID Front Page) / Passport</label>
                        <input type="file" name="nid_front" class="input-field" style="padding: 10px;" accept="image/*,.pdf" required>
                        <span style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 4px; text-align: left;">Allowed formats: JPG, PNG, PDF. Max size: 1MB.</span>
                    </div>
                    <button type="submit" class="btn-renew" style="margin: 0; width: auto; padding: 10px 24px; background: #3b82f6; color: white; border: none; border-radius: 8px; font-weight: 700; cursor: pointer;">Submit Documents</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

<script>
function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    }
}
</script>

<?php 
if (file_exists(__DIR__ . '/footer.php')) {
    require_once('footer.php');
} elseif (file_exists(APPPATH . 'Views/customer/footer.php')) {
    require_once(APPPATH . 'Views/customer/footer.php');
}
?>
