<?php
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
}
if (!isset($_SESSION['user_logged_in']) || $_SESSION['role'] !== 'company_admin') {
    header("Location: ../../index.php");
    exit;
}

if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
if (file_exists($project_root . 'includes/csrf.php')) {
    require_once $project_root . 'includes/csrf.php';
}
if (file_exists($project_root . 'company/includes/subscription_check.php')) {
    require_once $project_root . 'company/includes/subscription_check.php';
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
$reseller_id = $_GET['reseller_id'] ?? null;

if (!$reseller_id) {
    header("Location: index.php");
    exit;
}

$reseller = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ? AND role = 'reseller'", [$reseller_id, $company_id]);
if (!$reseller) {
    die("Reseller not found.");
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::verifyPost();
    
    if (isset($_POST['rates']) && is_array($_POST['rates'])) {
        try {
            $db->beginTransaction();
            foreach ($_POST['rates'] as $profile_id => $custom_price) {
                $profile_id = (int)$profile_id;
                
                // Validate if profile belongs to this company
                $profile = $db->fetchOne("SELECT id FROM voucher_profiles WHERE id = ? AND company_id = ?", [$profile_id, $company_id]);
                if (!$profile) continue;

                if ($custom_price === '' || $custom_price === null) {
                    // Delete override if left blank (revert to default)
                    $db->exec("DELETE FROM reseller_rates WHERE company_id = ? AND reseller_username = ? AND profile_id = ?", [$company_id, $reseller['username'], $profile_id]);
                } else {
                    // Upsert custom price
                    $custom_price = (float)$custom_price;
                    if ($custom_price >= 0) {
                        $db->exec(
                            "INSERT INTO reseller_rates (company_id, reseller_username, profile_id, custom_price) VALUES (?, ?, ?, ?)
                             ON DUPLICATE KEY UPDATE custom_price = ?",
                            [$company_id, $reseller['username'], $profile_id, $custom_price, $custom_price]
                        );
                    }
                }
            }
            $db->commit();
            $success = "Reseller custom profile rates updated successfully!";
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $error = "Error updating rates: " . $e->getMessage();
        }
    }
}

// Fetch all profiles
$profiles = $db->fetchAll("SELECT * FROM voucher_profiles WHERE company_id = ? ORDER BY name ASC", [$company_id]);

// Fetch custom rates
$custom_rates_raw = $db->fetchAll("SELECT profile_id, custom_price FROM reseller_rates WHERE company_id = ? AND reseller_username = ?", [$company_id, $reseller['username']]);
$custom_rates = [];
foreach ($custom_rates_raw as $row) {
    $custom_rates[$row['profile_id']] = $row['custom_price'];
}

$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Custom Rates for <?= htmlspecialchars($reseller['username']) ?></title>
    <link rel="stylesheet" href="../../assets/css/dashboard.css?v=1.6">
    <link rel="stylesheet" href="../../assets/css/style.css?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php 
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    }
    ?>
    <style>
        .input-field {
            background: var(--bg-dark) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            color: var(--text-main) !important;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 13px;
            width: 150px;
        }
        .btn-save {
            background: var(--accent-primary, #6366f1);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: opacity 0.2s;
        }
        .btn-save:hover {
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>
    <main class="main-content">
        <header style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700;">Custom Rates 🏷️</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Set custom voucher rates for reseller: <strong><?= htmlspecialchars($reseller['username']) ?> (<?= htmlspecialchars($reseller['fullname']) ?>)</strong></p>
            </div>
            <a href="<?= function_exists('base_url') ? base_url('company/resellers') : 'index.php' ?>" class="btn-cancel" style="background: rgba(255,255,255,0.05); border: 1px solid var(--border-color); color: var(--text-primary); text-decoration: none; padding: 10px 20px; border-radius: 8px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
                <i class="fas fa-arrow-left"></i> Back to Resellers
            </a>
        </header>

        <?php if ($success): ?>
            <div style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="data-card">
            <div class="card-header" style="border-bottom: 1px solid var(--border-color); padding: 20px;">
                <h3 class="card-title" style="font-size: 16px; font-weight: 700; color: var(--text-primary);">Profile Price Settings</h3>
                <p style="font-size:12px; color: var(--text-muted); margin-top: 4px;">Leave the custom price blank to use the profile's default reseller price.</p>
            </div>
            <div class="card-body" style="padding: 0;">
                <form action="" method="POST">
                    <?= CSRF::tokenField() ?>
                    <table class="data-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.1);">
                                <th style="padding: 15px 20px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Profile Name</th>
                                <th style="padding: 15px 20px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Default Customer Price</th>
                                <th style="padding: 15px 20px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Default Reseller Price</th>
                                <th style="padding: 15px 20px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Custom Price for Reseller</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($profiles)): ?>
                                <tr>
                                    <td colspan="4" style="padding: 20px; text-align: center; color: var(--text-muted);">No profiles configured for this company.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($profiles as $p): ?>
                                    <?php 
                                        $has_custom = isset($custom_rates[$p['id']]);
                                        $custom_val = $has_custom ? number_format($custom_rates[$p['id']], 2, '.', '') : '';
                                    ?>
                                    <tr style="border-bottom: 1px solid var(--border-color);">
                                        <td style="padding: 15px 20px; font-weight: 600; color: var(--text-primary);">
                                            <?= htmlspecialchars($p['name']) ?>
                                        </td>
                                        <td style="padding: 15px 20px; color: var(--text-muted);">
                                            ৳<?= number_format($p['price'], 2) ?>
                                        </td>
                                        <td style="padding: 15px 20px; color: var(--text-muted); font-weight: 500;">
                                            ৳<?= number_format($p['reseller_price'], 2) ?>
                                        </td>
                                        <td style="padding: 15px 20px;">
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span style="color: var(--text-muted);">৳</span>
                                                <input type="number" step="0.01" name="rates[<?= $p['id'] ?>]" class="input-field" value="<?= htmlspecialchars($custom_val) ?>" placeholder="e.g. <?= number_format($p['reseller_price'], 2, '.', '') ?>">
                                                <?php if ($has_custom): ?>
                                                    <span style="font-size: 11px; background: rgba(16, 185, 129, 0.1); color: #34d399; padding: 2px 6px; border-radius: 4px; border: 1px solid rgba(16, 185, 129, 0.2);">Override Active</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div style="padding: 20px; display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Save Rates Configuration
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
