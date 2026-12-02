<?php
// reseller/settings.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Account Settings";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/header.php')) {
    require_once(APPPATH . 'Views/reseller/header.php');
}

$active_page = 'settings';

$reseller_info = $db_sq->fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);

$msg = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_fullname = $_POST['fullname'] ?? '';
    $new_address = $_POST['address'] ?? '';
    $new_username = trim($_POST['username'] ?? '');
    $new_password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 1. Validate Username Availability (if changed)
    $username_changed = ($new_username !== $reseller_info['username']);
    if ($username_changed) {
        $existing = $db_sq->fetchOne("SELECT id FROM users WHERE username = ? AND id != ?", [$new_username, $_SESSION['user_id']]);
        if ($existing) {
            $error = "Error: Username '$new_username' is already taken!";
        }
    }

    // 2. Validate Password
    if (empty($error) && !empty($new_password)) {
        if ($new_password !== $confirm_password) {
            $error = "Error: Passwords do not match!";
        }
    }

    if (empty($error)) {
        $db_sq->beginTransaction();
        try {
            // Update Full Name and Address
            $db_sq->exec("UPDATE users SET fullname = ?, address = ? WHERE id = ?", [$new_fullname, $new_address, $_SESSION['user_id']]);
            
            // Update Password if provided
            if (!empty($new_password)) {
                $db_sq->exec("UPDATE users SET password = ? WHERE id = ?", [password_hash($new_password, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            }

            // Update Username and Cascade
            if ($username_changed) {
                $old_username = $reseller_info['username'];
                
                // Update User table
                $db_sq->exec("UPDATE users SET username = ? WHERE id = ?", [$new_username, $_SESSION['user_id']]);
                
                // Cascade to Sales
                $db_sq->exec("UPDATE sales SET reseller = ? WHERE reseller = ? AND company_id = ?", [$new_username, $old_username, $company_id]);
                
                // Cascade to Vouchers
                $db_sq->exec("UPDATE vouchers SET assigned_to = ? WHERE assigned_to = ? AND company_id = ?", [$new_username, $old_username, $company_id]);
                
                // Cascade to Purchase History
                $db_sq->exec("UPDATE purchase_history SET reseller_name = ? WHERE reseller_name = ? AND company_id = ?", [$new_username, $old_username, $company_id]);
                
                // Update Session
                $_SESSION['username'] = $new_username;
            }

            $db_sq->commit();
            $msg = "Success: Account settings updated successfully!";
            // Refresh info
            $reseller_info = $db_sq->fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
        } catch (Exception $e) {
            $db_sq->rollBack();
            $error = "Error: Failed to update settings. " . $e->getMessage();
        }
    }
}

if (file_exists(__DIR__ . '/layout-header.php')) {
    include('layout-header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-header.php')) {
    include(APPPATH . 'Views/reseller/layout-header.php');
}
?>

<div class="page-header">
    <h1 class="page-title">Account Settings ⚙️</h1>
    <p class="page-subtitle">Manage your profile and security credentials</p>
</div>

<div style="max-width: 600px;">
    <?php if ($msg): ?>
        <div style="padding: 16px; background: rgba(34, 197, 94, 0.1); border: 1px solid #22c55e; color: #22c55e; border-radius: 8px; margin-bottom: 24px;">
            <i class="fa fa-check-circle"></i> <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div style="padding: 16px; background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444; border-radius: 8px; margin-bottom: 24px;">
            <i class="fa fa-times-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="data-card">
        <div class="card-body">
            <form method="POST" autocomplete="off">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">Full Name</label>
                    <input type="text" name="fullname" value="<?= htmlspecialchars($reseller_info['fullname'] ?? '') ?>" required
                        style="width: 100%; padding: 12px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">Address</label>
                    <textarea name="address" style="width: 100%; padding: 12px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); height: 80px;"><?= htmlspecialchars($reseller_info['address'] ?? '') ?></textarea>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">Username</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($reseller_info['username'] ?? '') ?>" required
                        style="width: 100%; padding: 12px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                    <small style="color: var(--text-muted); font-size: 11px;">Changing your username will update all your historical records.</small>
                </div>

                <div style="border-top: 1px solid var(--border-color); margin: 32px 0 24px;"></div>
                <h3 style="font-size: 14px; font-weight: 700; margin-bottom: 16px;">Security (Leave blank to keep current)</h3>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">New Password</label>
                    <input type="password" name="password" autocomplete="new-password"
                        style="width: 100%; padding: 12px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                </div>

                <div style="margin-bottom: 32px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">Confirm New Password</label>
                    <input type="password" name="confirm_password"
                        style="width: 100%; padding: 12px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; padding: 14px; background: var(--accent-primary); color: white; border: none; border-radius: 8px; font-weight: 700; cursor: pointer;">
                    Update Profile Settings
                </button>
            </form>
        </div>
    </div>
</div>

<?php 
if (file_exists(__DIR__ . '/layout-footer.php')) {
    include('layout-footer.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-footer.php')) {
    include(APPPATH . 'Views/reseller/layout-footer.php');
}
?>
