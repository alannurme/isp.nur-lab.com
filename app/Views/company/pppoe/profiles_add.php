<?php
// company/pppoe/profiles_add.php
$company = $company ?? [];
$router  = $router ?? [];
$error   = $error ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'Company') ?> | Add PPPoE Profile</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>

    <main class="main-content">
        <header style="margin-bottom: 24px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; color: #fff;">Add PPPoE Profile</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin-top: 4px;">Create a new PPPoE service plan profile on <strong><?= htmlspecialchars($router['name'] ?? 'Router') ?></strong>.</p>
            </div>
        </header>

        <?php if ($error): ?>
            <div style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #f87171; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2); font-weight: 500;">
                <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div style="max-width: 600px; margin: 0; background: var(--card-bg, rgba(15, 23, 42, 0.75)); padding: 24px; border-radius: 16px; border: 1px solid var(--glass-border); box-shadow: 0 8px 32px rgba(0,0,0,0.1);">
            <form method="POST">
                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Profile Name</label>
                    <input type="text" name="name" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;" required placeholder="e.g. 10Mbps_Plan">
                </div>
                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Local Address</label>
                    <input type="text" name="local_address" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;" placeholder="Gateway IP / Pool Name (Optional)">
                </div>
                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Remote Address</label>
                    <input type="text" name="remote_address" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;" placeholder="Client Pool Name (Optional)">
                </div>
                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Rate Limit (Rx/Tx)</label>
                    <input type="text" name="rate_limit" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;" placeholder="e.g. 5M/10M (Optional)">
                </div>
                <div class="input-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">DNS Server</label>
                    <input type="text" name="dns_server" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;" placeholder="e.g. 8.8.8.8,1.1.1.1 (Optional)">
                </div>
                <div style="display: flex; gap: 12px; justify-content: flex-end;">
                    <a href="<?= function_exists('base_url') ? base_url('company/pppoe/profiles') : 'index.php' ?>"
                        style="padding: 10px 20px; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); color: #cbd5e1; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600;">Cancel</a>
                    <button type="submit" style="padding: 10px 20px; background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;">Add Profile</button>
                </div>
            </form>
        </div>
    </main>
</body>

</html>