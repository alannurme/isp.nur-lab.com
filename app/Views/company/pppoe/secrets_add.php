<?php
// company/pppoe/secrets_add.php
$company  = $company ?? [];
$router   = $router ?? [];
$profiles = $profiles ?? [];
$error    = $error ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'Company') ?> | Add PPPoE Secret</title>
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
                <h2 style="font-size: 24px; font-weight: 700; color: #fff;">Add PPPoE Secret</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin-top: 4px;">Create a new PPPoE user secret on <strong><?= htmlspecialchars($router['name'] ?? 'Router') ?></strong>.</p>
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
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Username</label>
                    <input type="text" name="name" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;" required placeholder="PPPoE Username">
                </div>
                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Password</label>
                    <input type="password" name="password" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;" required placeholder="Password">
                </div>
                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Service</label>
                    <select name="service" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15, 23, 42, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: white;">
                        <option value="pppoe" selected>pppoe</option>
                        <option value="any">any</option>
                    </select>
                </div>
                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Profile</label>
                    <select name="profile" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15, 23, 42, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: white;">
                        <option value="default">default</option>
                        <?php foreach ($profiles as $p): ?>
                            <?php if (($p['name'] ?? '') !== 'default'): ?>
                                <option value="<?= htmlspecialchars($p['name'] ?? '') ?>"><?= htmlspecialchars($p['name'] ?? '') ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Remote Address</label>
                    <input type="text" name="remote_address" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;" placeholder="e.g. 10.0.0.50 (Optional)">
                </div>
                <div class="input-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Comment</label>
                    <input type="text" name="comment" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;" placeholder="Comment (Optional)">
                </div>
                <div style="display: flex; gap: 12px; justify-content: flex-end;">
                    <a href="<?= function_exists('base_url') ? base_url('company/pppoe/secrets') : 'index.php' ?>"
                        style="padding: 10px 20px; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); color: #cbd5e1; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600;">Cancel</a>
                    <button type="submit" style="padding: 10px 20px; background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;">Add Secret</button>
                </div>
            </form>
        </div>
    </main>
</body>

</html>