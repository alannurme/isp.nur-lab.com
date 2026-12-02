<?php
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
}

$current_page = 'tawkto.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tawk.to Configuration | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    }
    ?>
</head>
<body>
    <?php
    $admin_sidebar_file = APPPATH . 'Views/admin/includes/sidebar.php';
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = $project_root . 'backup/admin/includes/sidebar.php';
    }
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = __DIR__ . '/../includes/sidebar.php';
    }
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    }
    ?>

    <main class="main-content">
        <header class="page-header" style="margin-bottom: 30px;">
            <div>
                <h1 style="font-size: 24px; font-weight: 700; margin: 0;">Tawk.to Chat Widget</h1>
                <p style="color: var(--text-muted); font-size: 14px; margin: 5px 0 0;">Configure your Tawk.to live chat integration.</p>
            </div>
        </header>

        <div class="row">
            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h4 style="margin: 0; font-size: 16px;">Tawk.to Configuration</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success" style="padding: 10px; background: rgba(16, 185, 129, 0.1); color: #34d399; margin-bottom: 15px; border-radius: 4px;">
                                <?= htmlspecialchars($success) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger" style="padding: 10px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; margin-bottom: 15px; border-radius: 4px;">
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <form action="<?= base_url('admin/tawkto') ?>" method="POST">
                            <?= csrf_field() ?>

                            <div class="input-group">
                                <label>Widget Status</label>
                                <select name="tawkto_status" class="input-field" style="background: #1e293b; color: white;">
                                    <option value="on" <?= ($tawkto_settings['tawkto_status'] ?? 'off') === 'on' ? 'selected' : '' ?>>Enabled</option>
                                    <option value="off" <?= ($tawkto_settings['tawkto_status'] ?? 'off') === 'off' ? 'selected' : '' ?>>Disabled</option>
                                </select>
                            </div>

                            <div class="input-group">
                                <label>Embed Widget Code</label>
                                <textarea name="tawkto_embed_code" class="input-field" style="height: 180px; font-family: monospace; font-size: 12px; resize: vertical;" placeholder="Paste Tawk.to javascript script block here..." required><?= htmlspecialchars($tawkto_settings['tawkto_embed_code'] ?? '') ?></textarea>
                                <small style="color: var(--text-muted); font-size: 11px; margin-top: 5px; display: block;">Log in to your Tawk.to dashboard, copy the Widget JS Code snippet, and paste it here.</small>
                            </div>

                            <button type="submit" name="save_tawkto" class="login-btn">
                                <i class="fas fa-save"></i> Save Tawk.to Settings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="<?= base_url('assets/js/script.js') ?>"></script>
    <script>
        // Instant Navigation Switch for Tawk.to Page Links
        document.addEventListener('click', function(e) {
            const link = e.target.closest('a[href]');
            if (link) {
                const url = link.getAttribute('href');
                if (url && !url.startsWith('javascript:') && !url.startsWith('#') && !link.hasAttribute('onclick')) {
                    if (!e.ctrlKey && !e.metaKey && !e.shiftKey) {
                        e.preventDefault();
                        window.location.replace(link.href);
                    }
                }
            }
        });
    </script>
</body>
</html>
