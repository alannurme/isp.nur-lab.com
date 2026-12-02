<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification Settings | NUR LAB ISP</title>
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
        .premium-input, .premium-textarea {
            width: 100%;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 14px;
            padding: 14px 18px;
            color: #fff;
            font-size: 13.5px;
            outline: none;
            transition: all 0.3s;
        }
        .premium-textarea {
            min-height: 100px;
            resize: vertical;
        }
        .premium-input:focus, .premium-textarea:focus {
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
        .switch-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255,255,255,0.02);
            padding: 18px 24px;
            border-radius: 16px;
            border: 1px solid rgba(255,255,255,0.08);
            margin-bottom: 15px;
        }
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 26px;
        }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider {
            position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0;
            background-color: rgba(255,255,255,0.1); transition: .4s; border-radius: 34px;
        }
        .slider:before {
            position: absolute; content: ""; height: 18px; width: 18px; left: 4px; bottom: 4px;
            background-color: white; transition: .4s; border-radius: 50%;
        }
        input:checked + .slider { background-color: #6366f1; }
        input:checked + .slider:before { transform: translateX(24px); }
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
                <h2 style="font-size: 24px; font-weight: 800; color: #fff;"><i class="fas fa-bell" style="color: #6366f1; margin-right: 8px;"></i> System Notification Settings</h2>
                <p style="color: #94a3b8; font-size: 14px;">Configure automated alerts, registration emails, and message templates.</p>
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
            <form action="<?= base_url('admin/notification-settings') ?>" method="POST">
                <?= csrf_field() ?>

                <div class="section-header">
                    <div class="section-bar"></div>
                    <h4 class="section-title">Automated Event Triggers</h4>
                </div>

                <div class="switch-container">
                    <div>
                        <strong style="display:block; color:#fff; font-size: 14px;">Notify SuperAdmin on New Registration</strong>
                        <small style="color:#94a3b8; font-size:12px;">Send an email alert when a new company registers</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="reg_notify_superadmin" value="on" <?= ($current_settings['reg_notify_superadmin'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="switch-container">
                    <div>
                        <strong style="display:block; color:#fff; font-size: 14px;">Send Welcome Email to New Company</strong>
                        <small style="color:#94a3b8; font-size:12px;">Send login instructions upon successful registration</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="reg_notify_company" value="on" <?= ($current_settings['reg_notify_company'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="switch-container">
                    <div>
                        <strong style="display:block; color:#fff; font-size: 14px;">Customer Expiry Warning Alerts</strong>
                        <small style="color:#94a3b8; font-size:12px;">Send automated expiration warning messages</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="customer_notify_expiry" value="on" <?= ($current_settings['customer_notify_expiry'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="section-header" style="margin-top: 35px;">
                    <div class="section-bar"></div>
                    <h4 class="section-title">Notification Message Templates</h4>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 25px;">
                    <div class="input-group">
                        <label><i class="fas fa-file-alt"></i> Welcome Email Template</label>
                        <textarea name="tpl_reg_company" class="premium-textarea" placeholder="Welcome {company_name} to NUR LAB ISP..."><?= htmlspecialchars($current_settings['tpl_reg_company'] ?? '') ?></textarea>
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-clock"></i> Expiry Warning Template</label>
                        <textarea name="tpl_customer_expiry" class="premium-textarea" placeholder="Dear {customer_name}, your subscription expires on {expiry_date}..."><?= htmlspecialchars($current_settings['tpl_customer_expiry'] ?? '') ?></textarea>
                    </div>
                </div>

                <div style="margin-top: 30px;">
                    <button type="submit" class="premium-button">
                        <i class="fas fa-save"></i> Save Notification Settings
                    </button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
