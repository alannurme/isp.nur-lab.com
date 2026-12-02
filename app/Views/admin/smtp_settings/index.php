<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMTP Setup & Mail Server | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .settings-card {
            background: linear-gradient(145deg, #1e293b 0%, #0f172a 100%);
            width: 100%;
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            border: 1px solid rgba(255,255,255,0.08);
        }
        .premium-input, .premium-select {
            width: 100%;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 14px;
            padding: 14px 18px;
            color: #fff;
            font-size: 14px;
            outline: none;
            transition: all 0.3s;
        }
        .premium-input:focus, .premium-select:focus {
            border-color: #6366f1;
            box-shadow: 0 0 15px rgba(99, 102, 241, 0.25);
        }
        .input-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #94a3b8;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .section-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
        }
        .section-bar {
            width: 4px;
            height: 24px;
            background: #6366f1;
            border-radius: 4px;
        }
        .section-title {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: #fff;
        }
        .premium-button {
            height: 48px;
            padding: 0 30px;
            font-size: 14px;
            font-weight: 700;
            border-radius: 14px;
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #fff;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
            transition: all 0.3s;
        }
        .premium-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 25px rgba(99, 102, 241, 0.4);
        }
        .premium-button.secondary {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: none;
        }
        .premium-button.secondary:hover {
            background: rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body>
    <?php 
    $sidebar_path = APPPATH . 'Views/admin/includes/sidebar.php';
    if (!file_exists($sidebar_path)) {
        $sidebar_path = __DIR__ . '/../includes/sidebar.php';
    }
    include $sidebar_path; 
    ?>

    <main class="main-content">
        <header style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h2 style="font-size: 24px; font-weight: 800; color: #fff;"><i class="fas fa-envelope-open-text" style="color: #6366f1; margin-right: 8px;"></i> SMTP Mail Server Setup</h2>
                <p style="color: #94a3b8; font-size: 14px;">Configure outgoing SMTP email settings for notifications, invoices, and password resets.</p>
            </div>
            
            <div style="display: flex; align-items: center; gap: 15px;">
                <?php if (!empty($success)): ?>
                    <div style="padding: 8px 16px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 10px; font-size: 13px; font-weight: 600; border: 1px solid rgba(16, 185, 129, 0.2);">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div style="padding: 8px 16px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 10px; font-size: 13px; font-weight: 600; border: 1px solid rgba(239, 68, 68, 0.2);">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
            </div>
        </header>

        <div class="settings-card">
            <form action="<?= base_url('admin/smtp-settings') ?>" method="POST">
                <?= csrf_field() ?>

                <div class="section-header">
                    <div class="section-bar"></div>
                    <h4 class="section-title">SMTP Host & Authentication</h4>
                </div>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div class="input-group">
                        <label><i class="fas fa-server"></i> SMTP Host</label>
                        <input type="text" name="smtp_host" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_host'] ?? '') ?>" placeholder="e.g. smtp.gmail.com" required>
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-plug"></i> SMTP Port</label>
                        <input type="text" name="smtp_port" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_port'] ?? '587') ?>" placeholder="587" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                    <div class="input-group">
                        <label><i class="fas fa-user"></i> SMTP Username</label>
                        <input type="text" name="smtp_user" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_user'] ?? '') ?>" placeholder="user@domain.com">
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-key"></i> SMTP Password</label>
                        <input type="password" name="smtp_pass" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_pass'] ?? '') ?>" placeholder="••••••••">
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-shield-alt"></i> Encryption</label>
                        <select name="smtp_encryption" class="premium-select" style="background: #0f172a;">
                            <?php $enc = strtolower($current_settings['smtp_encryption'] ?? 'tls'); ?>
                            <option value="tls" <?= $enc === 'tls' ? 'selected' : '' ?>>TLS (Port 587)</option>
                            <option value="ssl" <?= $enc === 'ssl' ? 'selected' : '' ?>>SSL (Port 465)</option>
                            <option value="none" <?= $enc === 'none' ? 'selected' : '' ?>>None (Port 25)</option>
                        </select>
                    </div>
                </div>

                <div class="section-header" style="margin-top: 35px;">
                    <div class="section-bar"></div>
                    <h4 class="section-title">Sender Identity</h4>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                    <div class="input-group">
                        <label><i class="fas fa-paper-plane"></i> From Email Address</label>
                        <input type="email" name="smtp_from_email" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_from_email'] ?? '') ?>" placeholder="noreply@domain.com" required>
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-signature"></i> Sender Name</label>
                        <input type="text" name="smtp_from_name" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_from_name'] ?? 'NUR LAB ISP') ?>" placeholder="NUR LAB ISP Support" required>
                    </div>
                </div>

                <div style="display: flex; gap: 15px; align-items: center; margin-top: 30px;">
                    <button type="submit" class="premium-button">
                        <i class="fas fa-save"></i> Save SMTP Settings
                    </button>
                    <button type="submit" name="test_smtp" value="1" class="premium-button secondary">
                        <i class="fas fa-vial"></i> Send Test Email
                    </button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
