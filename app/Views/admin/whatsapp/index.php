<?php
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
}

$current_page = 'whatsapp.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Chat Support | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <?php
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    }
    ?>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .whatsapp-card {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            max-width: 650px;
        }
        .form-group-custom {
            margin-bottom: 24px;
        }
        .form-label-custom {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }
        .form-label-custom i {
            color: #25D366;
            font-size: 16px;
        }
        .form-control-custom {
            width: 100%;
            background: rgba(30, 41, 59, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 14px 18px;
            color: #fff;
            font-size: 14px;
            font-weight: 500;
            outline: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-sizing: border-box;
        }
        .form-control-custom:focus {
            border-color: #25D366;
            background: rgba(30, 41, 59, 0.95);
            box-shadow: 0 0 0 4px rgba(37, 211, 102, 0.15);
        }
        select.form-control-custom option {
            background: #0f172a;
            color: #fff;
        }
        .btn-save-whatsapp {
            background: linear-gradient(135deg, #25D366, #128C7E);
            border: none;
            color: #fff;
            padding: 14px 28px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 25px rgba(37, 211, 102, 0.3);
            transition: all 0.3s ease;
            width: 100%;
            justify-content: center;
        }
        .btn-save-whatsapp:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(37, 211, 102, 0.45);
        }
    </style>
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

    <main class="main-content" style="padding: 30px;">
        <header class="page-header" style="margin-bottom: 30px;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <div style="width: 50px; height: 50px; background: rgba(37, 211, 102, 0.15); border: 1px solid rgba(37, 211, 102, 0.3); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: #25D366; font-size: 24px;">
                    <i class="fab fa-whatsapp"></i>
                </div>
                <div>
                    <h1 style="font-size: 24px; font-weight: 800; margin: 0; color: #fff;">WhatsApp Support Widget</h1>
                    <p style="color: #94a3b8; font-size: 14px; margin: 4px 0 0;">Manage your WhatsApp floating button, support number, and preset greetings.</p>
                </div>
            </div>
        </header>

        <div class="whatsapp-card" style="max-width: 100%; border-radius: 24px; padding: 40px;">
            <?php if (!empty($success)): ?>
                <div style="padding: 14px 20px; background: rgba(37, 211, 102, 0.15); color: #34d399; border-radius: 14px; margin-bottom: 24px; border: 1px solid rgba(37, 211, 102, 0.3); display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 14px;">
                    <i class="fas fa-check-circle" style="font-size: 18px;"></i> <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div style="padding: 14px 20px; background: rgba(239, 68, 68, 0.15); color: #f87171; border-radius: 14px; margin-bottom: 24px; border: 1px solid rgba(239, 68, 68, 0.3); display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 14px;">
                    <i class="fas fa-exclamation-circle" style="font-size: 18px;"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('admin/whatsapp') ?>" method="POST">
                <?= csrf_field() ?>

                <?php 
                $status_val = $whatsapp_settings['whatsapp_status'] ?? 'off';
                $is_enabled = ($status_val === 'on' || $status_val === '1');
                ?>

                <div style="background: rgba(255, 255, 255, 0.02); padding: 24px; border-radius: 18px; border: 1px solid rgba(255, 255, 255, 0.08); margin-bottom: 30px; display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <h4 style="margin: 0; font-size: 16px; color: #fff; font-weight: 700;">Widget Status</h4>
                            <span style="padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; background: <?= $is_enabled ? 'rgba(37, 211, 102, 0.2)' : 'rgba(239, 68, 68, 0.2)' ?>; color: <?= $is_enabled ? '#34d399' : '#fca5a5' ?>; border: 1px solid <?= $is_enabled ? 'rgba(37, 211, 102, 0.4)' : 'rgba(239, 68, 68, 0.4)' ?>;">
                                <?= $is_enabled ? 'ACTIVE' : 'DISABLED' ?>
                            </span>
                        </div>
                        <p style="margin: 6px 0 0; font-size: 12px; color: #94a3b8;">Enable or disable floating WhatsApp chat button across the website.</p>
                    </div>

                    <label class="switch" style="position: relative; display: inline-block; width: 56px; height: 28px;">
                        <input type="hidden" name="whatsapp_status" value="off">
                        <input type="checkbox" name="whatsapp_status" value="on" <?= $is_enabled ? 'checked' : '' ?> style="opacity: 0; width: 0; height: 0;">
                        <span class="slider" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #334155; transition: .4s; border-radius: 34px;"></span>
                        <style>
                            .slider:before {
                                position: absolute;
                                content: "";
                                height: 20px;
                                width: 20px;
                                left: 4px;
                                bottom: 4px;
                                background-color: white;
                                transition: .4s;
                                border-radius: 50%;
                            }
                            input:checked + .slider {
                                background-color: #25D366;
                            }
                            input:checked + .slider:before {
                                transform: translateX(28px);
                            }
                        </style>
                    </label>
                </div>

                <div class="form-group-custom">
                    <label class="form-label-custom"><i class="fas fa-mobile-alt"></i> WhatsApp Phone Number</label>
                    <input type="text" name="whatsapp_number" class="form-control-custom" value="<?= htmlspecialchars($whatsapp_settings['whatsapp_number'] ?? '') ?>" placeholder="e.g. +8801700000000">
                    <small style="color: #64748b; font-size: 12px; margin-top: 8px; display: block; line-height: 1.4;">Include country code prefix without spaces or dashes (e.g., <code>+8801612520890</code>). Visitors clicking the float button will be redirected directly.</small>
                </div>

                <div class="form-group-custom">
                    <label class="form-label-custom"><i class="fas fa-comment-dots"></i> Prefilled Message Template</label>
                    <textarea name="whatsapp_message" class="form-control-custom" style="height: 120px; resize: vertical;" placeholder="e.g. Hello Support, I would like to inquire about ISP packages."><?= htmlspecialchars($whatsapp_settings['whatsapp_message'] ?? '') ?></textarea>
                    <small style="color: #64748b; font-size: 12px; margin-top: 8px; display: block;">This text will be pre-filled automatically in the user's WhatsApp input field when they start a chat.</small>
                </div>

                <div style="margin-top: 30px;">
                    <button type="submit" class="btn-save-whatsapp">
                        <i class="fas fa-save"></i> Save WhatsApp Settings
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script src="<?= base_url('assets/js/script.js') ?>"></script>
</body>
</html>
