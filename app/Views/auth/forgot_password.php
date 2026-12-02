<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/fontawesome/css/all.min.css') ?>">
    <?php if (!empty($favicon_path)): ?>
        <link rel="icon" type="image/png" href="<?= base_url(htmlspecialchars($favicon_path)) ?>?v=<?= time() ?>">
    <?php endif; ?>
</head>

<body class="login-body">
    <div class="login-container">
        <div class="header">
            <div class="logo">
                <?php if (!empty($logo_path)): ?>
                    <img src="<?= base_url(htmlspecialchars($logo_path)) ?>?v=<?= time() ?>" alt="Logo" style="max-height: 80px; width: auto; object-fit: contain;">
                <?php else: ?>
                    <i class="fas fa-server"></i> N
                <?php endif; ?>
            </div>
            <h1 class="title">Reset Password</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin-top: 5px;">Enter your email to receive a password reset link</p>
        </div>

        <?php if (!empty($error)): ?>
            <div style="background: rgba(239, 68, 68, 0.2); color: #fca5a5; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; border: 1px solid rgba(239, 68, 68, 0.3);">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div style="background: rgba(16, 185, 129, 0.2); color: #34d399; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; border: 1px solid rgba(16, 185, 129, 0.3);">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('forgot-password') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="input-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="input-field" placeholder="your@email.com" value="<?= old('email') ?>" required>
            </div>

            <button type="submit" class="login-btn">Send Reset Link</button>
        </form>

        <div style="text-align: center; margin-top: 20px;">
            <a href="<?= base_url('login') ?>" style="color: var(--text-muted); font-size: 13px; text-decoration: none;">
                <i class="fas fa-arrow-left"></i> Back to Login
            </a>
        </div>

        <div class="footer" style="margin-top: 30px;">
            <p><?= htmlspecialchars($settings['copyright_text'] ?? '© 2026 NUR LAB ISP CORE. All rights reserved.') ?></p>
        </div>
    </div>
</body>

</html>
