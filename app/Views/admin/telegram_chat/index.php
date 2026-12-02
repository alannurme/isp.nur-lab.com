<?php
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
}

$current_page = 'telegram_chat.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Telegram Chat Support | NUR LAB ISP</title>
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
                <h1 style="font-size: 24px; font-weight: 700; margin: 0;">Telegram Chat Support</h1>
                <p style="color: var(--text-muted); font-size: 14px; margin: 5px 0 0;">Configure your Telegram Bot settings & auto-responder rules in one place.</p>
            </div>
        </header>

        <div class="row">
            <!-- Left Side: Bot Settings -->
            <div class="col-12 col-lg-5" style="margin-bottom: 30px;">
                <div class="card">
                    <div class="card-header">
                        <h4 style="margin: 0; font-size: 16px;">Bot Settings</h4>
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

                        <form action="<?= base_url('admin/telegram-chat') ?>" method="POST">
                            <?= csrf_field() ?>
                            
                            <div class="input-group">
                                <label>Widget Status</label>
                                <select name="telegram_status" class="input-field" style="background: #1e293b; color: white;">
                                    <option value="on" <?= ($telegram_settings['telegram_status'] ?? 'off') === 'on' ? 'selected' : '' ?>>Enabled</option>
                                    <option value="off" <?= ($telegram_settings['telegram_status'] ?? 'off') === 'off' ? 'selected' : '' ?>>Disabled</option>
                                </select>
                            </div>

                            <div class="input-group">
                                <label>Support Username (without @)</label>
                                <input type="text" name="telegram_username" class="input-field" value="<?= htmlspecialchars($telegram_settings['telegram_username'] ?? '') ?>" placeholder="e.g. nurlab_support" required>
                            </div>

                            <div class="input-group">
                                <label>Telegram Bot Token</label>
                                <input type="password" name="telegram_bot_token" class="input-field" value="<?= htmlspecialchars($telegram_settings['telegram_bot_token'] ?? '') ?>" placeholder="Token from @BotFather" required>
                            </div>

                            <div class="input-group">
                                <label>Alert Chat ID</label>
                                <input type="text" name="telegram_chat_id" class="input-field" value="<?= htmlspecialchars($telegram_settings['telegram_chat_id'] ?? '') ?>" placeholder="e.g. 8939531452" required>
                            </div>

                            <button type="submit" name="save_telegram" class="login-btn" style="margin-bottom: 15px;">
                                <i class="fas fa-save"></i> Save Bot Settings
                            </button>

                            <div style="display: flex; gap: 10px;">
                                <button type="submit" name="setup_webhook" class="login-btn" style="background: transparent; border: 1px solid #475569; font-size: 13px; height: auto; padding: 10px 15px; margin-top: 0;">
                                    <i class="fas fa-sync"></i> Register Webhook
                                </button>
                                <button type="submit" name="test_bot" class="login-btn" style="background: transparent; border: 1px solid #475569; font-size: 13px; height: auto; padding: 10px 15px; margin-top: 0;">
                                    <i class="fas fa-paper-plane"></i> Test Message
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Side: Auto Responder Rules -->
            <div class="col-12 col-lg-7">
                <div class="card" style="margin-bottom: 30px;">
                    <div class="card-header">
                        <h4 style="margin: 0; font-size: 16px;"><?= $edit_faq ? 'Edit Responder Rule' : 'Add Responder Rule' ?></h4>
                    </div>
                    <div class="card-body">
                        <form action="<?= base_url('admin/telegram-chat') ?>" method="POST">
                            <?= csrf_field() ?>
                            <?php if ($edit_faq): ?>
                                <input type="hidden" name="faq_id" value="<?= $edit_faq['id'] ?>">
                            <?php endif; ?>

                            <div class="input-group">
                                <label>Trigger Keyword</label>
                                <input type="text" name="keyword" class="input-field" value="<?= htmlspecialchars($edit_faq['keyword'] ?? '') ?>" placeholder="e.g. package" required>
                            </div>

                            <div class="input-group">
                                <label>Answer Template (supports Markdown)</label>
                                <textarea name="answer" class="input-field" style="height: 120px; resize: vertical;" placeholder="Type automated response..." required><?= htmlspecialchars($edit_faq['answer'] ?? '') ?></textarea>
                            </div>

                            <div style="display: flex; gap: 10px;">
                                <button type="submit" name="save_faq" class="login-btn" style="width: auto; padding: 10px 20px;">
                                    <?= $edit_faq ? 'Update Rule' : 'Save Rule' ?>
                                </button>
                                <?php if ($edit_faq): ?>
                                    <a href="<?= base_url('admin/telegram-chat') ?>" class="login-btn" style="background: transparent; border: 1px solid #475569; width: auto; padding: 10px 20px; text-decoration: none; text-align: center; line-height: 20px;">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4 style="margin: 0; font-size: 16px;">Active FAQ Keywords</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="card-table">
                            <thead>
                                <tr>
                                    <th>Keyword</th>
                                    <th>Response Template</th>
                                    <th style="width: 100px; text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($faqs)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center; padding: 20px; color: var(--text-muted);">No rules configured.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($faqs as $faq): ?>
                                        <tr>
                                            <td>
                                                <span class="badge-default" style="background: #1e293b; color: #38bdf8; border: 1px solid #334155; padding: 3px 8px; border-radius: 4px; font-weight: 600;">
                                                    <?= htmlspecialchars($faq['keyword']) ?>
                                                </span>
                                            </td>
                                            <td style="color: var(--text-muted); font-size: 13px; max-width: 280px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                <?= htmlspecialchars(strip_tags($faq['answer'])) ?>
                                            </td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <a href="<?= base_url('admin/telegram-chat?edit=' . $faq['id']) ?>" class="test-btn" style="color: #f59e0b; border-color: rgba(245, 158, 11, 0.2); padding: 5px 10px; margin-right: 5px; text-decoration: none;" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="<?= base_url('admin/telegram-chat?delete=' . $faq['id']) ?>" class="test-btn" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.2); padding: 5px 10px; text-decoration: none;" title="Delete" onclick="return confirm('Are you sure you want to delete this rule?');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="<?= base_url('assets/js/script.js') ?>"></script>
    <script>
        // Instant Navigation Switch for Telegram Chat Page Links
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
