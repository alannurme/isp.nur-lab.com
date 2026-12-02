<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .profile-card {
            background: linear-gradient(145deg, #1e293b 0%, #0f172a 100%);
            width: 100%;
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            border: 1px solid rgba(255,255,255,0.08);
        }
        .premium-input {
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
        .premium-input:focus {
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
        .profile-pic {
            width: 90px;
            height: 90px;
            border-radius: 20px;
            object-fit: cover;
            border: 2px solid rgba(99, 102, 241, 0.4);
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
                <h2 style="font-size: 24px; font-weight: 800; color: #fff;"><i class="fas fa-user-shield" style="color: #6366f1; margin-right: 8px;"></i> Admin Profile Settings</h2>
                <p style="color: #94a3b8; font-size: 14px;">Manage account credentials, profile photo, and login details.</p>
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

        <div class="profile-card">
            <form action="<?= base_url('admin/profile') ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="section-header">
                    <div class="section-bar"></div>
                    <h4 class="section-title">Admin Identity & Avatar</h4>
                </div>

                <div style="display: flex; align-items: center; gap: 24px; margin-bottom: 35px; background: rgba(255,255,255,0.02); padding: 25px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.08);">
                    <div style="position: relative;">
                        <?php if (!empty($admin_profile['photo'])): ?>
                            <img id="admin_profile_img" src="<?= base_url($admin_profile['photo']) ?>" class="profile-pic">
                        <?php else: ?>
                            <div id="admin_profile_img" class="profile-pic" style="display: flex; align-items: center; justify-content: center; background: #1e293b; font-size: 32px; color: #94a3b8;">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                        <label for="profile_input" style="position: absolute; bottom: 5px; right: -5px; width: 32px; height: 32px; background: #6366f1; border-radius: 10px; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid #0f172a; color: #fff;">
                            <i class="fas fa-camera" style="font-size: 12px;"></i>
                        </label>
                        <input type="file" name="profile_photo" id="profile_input" style="display: none;" onchange="if(this.files && this.files[0]){ const r = new FileReader(); r.onload = e => { const img = document.getElementById('admin_profile_img'); if(img.tagName === 'IMG') img.src = e.target.result; }; r.readAsDataURL(this.files[0]); }">
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 20px; font-weight: 800; color: #fff;"><?= htmlspecialchars($admin_profile['username']) ?></h3>
                        <p style="margin: 4px 0 0; color: #94a3b8; font-size: 14px;"><?= htmlspecialchars($admin_profile['email']) ?></p>
                        <span style="display: inline-block; margin-top: 10px; padding: 4px 12px; background: rgba(99, 102, 241, 0.15); color: #818cf8; border-radius: 8px; font-size: 11px; font-weight: 800; text-transform: uppercase;">Super Administrator</span>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 25px;">
                    <div class="input-group">
                        <label><i class="fas fa-user"></i> Username</label>
                        <input type="text" name="username" class="premium-input" value="<?= htmlspecialchars($admin_profile['username']) ?>" required>
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" class="premium-input" value="<?= htmlspecialchars($admin_profile['email']) ?>" required>
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-lock"></i> New Password (leave blank to keep current)</label>
                        <input type="password" name="password" class="premium-input" placeholder="••••••••">
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-shield-alt"></i> Confirm New Password</label>
                        <input type="password" name="confirm_password" class="premium-input" placeholder="••••••••">
                    </div>
                </div>

                <div style="margin-top: 30px;">
                    <button type="submit" class="premium-button">
                        <i class="fas fa-user-edit"></i> Update Admin Profile
                    </button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
