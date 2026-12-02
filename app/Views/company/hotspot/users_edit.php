<?php
// company/hotspot/users_edit.php
$company  = $company ?? [];
$router   = $router ?? [];
$user     = $user ?? [];
$profiles = $profiles ?? [];
$uid      = $uid ?? '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Hotspot User | <?= htmlspecialchars($company['company_name'] ?? 'Company') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>
    <main class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; color: #fff;">Edit User: <?= htmlspecialchars($user['name'] ?? '') ?></h2>
            </div>
            <a href="<?= function_exists('base_url') ? base_url('company/hotspot/users') : 'index.php' ?>" class="btn btn-secondary"
                style="text-decoration: none; padding: 10px 20px; background: #64748b; color: white; border-radius: 8px; font-size: 14px; font-weight: 600;">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </header>

        <div style="background: var(--card-bg, rgba(15, 23, 42, 0.75)); padding: 24px; border-radius: 16px; border: 1px solid var(--glass-border); max-width: 600px; box-shadow: 0 8px 32px rgba(0,0,0,0.1);">
            <form method="POST">
                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Username</label>
                    <input type="text" name="username" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;"
                        value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
                </div>

                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Password</label>
                    <input type="text" name="password" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;"
                        value="<?= htmlspecialchars($user['password'] ?? '') ?>" required>
                </div>

                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Profile</label>
                    <select name="profile" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;">
                        <?php foreach ($profiles as $p): ?>
                            <option value="<?= htmlspecialchars($p['name']) ?>" <?= ($user['profile'] ?? '') === $p['name'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="input-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Email</label>
                    <input type="email" name="email" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;"
                        value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                </div>

                <div class="input-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Comment</label>
                    <input type="text" name="comment" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;"
                        value="<?= htmlspecialchars($user['comment'] ?? '') ?>">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">Save Changes</button>
            </form>
        </div>
    </main>
</body>

</html>
