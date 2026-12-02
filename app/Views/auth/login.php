<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?= htmlspecialchars($site_name) ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Login to your ISP management dashboard. Access billing, customer management, and network monitoring tools.">
    
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"></noscript>
    <link rel="stylesheet" href="<?= base_url('assets/fontawesome/css/all.min.css') ?>">
    <?php if (!empty($favicon_path)): ?>
        <link rel="icon" type="image/png" href="<?= base_url(htmlspecialchars($favicon_path)) ?>?v=<?= time() ?>">
    <?php endif; ?>
    <style>
        .login-tabs {
            display: flex;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 24px;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .login-tab-btn {
            flex: 1;
            background: transparent;
            border: none;
            color: #94a3b8;
            padding: 10px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            outline: none;
        }
        .login-tab-btn.active {
            background: #6366f1;
            color: #fff;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
        }
        .login-tab-btn:not(.active):hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.03);
        }
        .tab-content {
            display: none;
            animation: tabFadeIn 0.4s ease;
        }
        .tab-content.active {
            display: block;
        }
        @keyframes tabFadeIn {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .alert-box {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 13px;
            display: none;
        }
        .alert-box.success {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .alert-box.error {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
    </style>
</head>

<body class="login-body">
    <div class="login-container">
        <div class="header">
            <div class="logo">
                <?php if (!empty($logo_path)): ?>
                    <img src="<?= base_url(htmlspecialchars($logo_path)) ?>?v=<?= time() ?>" alt="Logo"
                        style="max-height: 80px; width: auto; object-fit: contain;">
                <?php else: ?>
                    <i class="fas fa-server"></i>
                    N
                <?php endif; ?>
            </div>
            <h1 class="title"><?= htmlspecialchars($site_name) ?></h1>
        </div>

        <div class="login-tabs">
            <button type="button" id="btn-login" class="login-tab-btn active" onclick="switchTab('login')">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </button>
            <button type="button" id="btn-recharge" class="login-tab-btn" onclick="switchTab('recharge')">
                <i class="fas fa-bolt"></i> Customer Recharge
            </button>
        </div>

        <!-- TAB 1: Sign In Content -->
        <div id="content-login" class="tab-content active">
            <?php if (!empty($error)): ?>
                <div style="background: rgba(239, 68, 68, 0.2); color: #fca5a5; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; border: 1px solid rgba(239, 68, 68, 0.3);">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('login') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="input-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="input-field" placeholder="Enter your username" value="<?= old('username') ?>" required>
                </div>

                <div class="input-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="input-field" placeholder="••••••••" required>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 8px;">
                        <label style="display: flex; align-items: center; gap: 6px; font-size: 13px; color: var(--text-muted); cursor: pointer;">
                            <input type="checkbox" name="remember" checked style="accent-color: var(--primary);"> Remember Me
                        </label>
                        <a href="<?= base_url('forgot_password.php') ?>" style="color: var(--primary); font-size: 12px; text-decoration: none;">Forgot Password?</a>
                    </div>
                </div>

                <button type="submit" class="login-btn">Sign In to Dashboard</button>
            </form>
        </div>

        <!-- TAB 2: Customer Recharge Content -->
        <div id="content-recharge" class="tab-content">
            <div id="rechargeAlert" class="alert-box"></div>

            <form id="rechargeForm" method="POST" autocomplete="off">
                <div class="input-group">
                    <label for="recharge_username">Username</label>
                    <input type="text" id="recharge_username" name="username" class="input-field" placeholder="Enter customer username" required>
                </div>

                <div id="usernameVerifyDetails" style="display: none; background: rgba(99, 102, 241, 0.05); border: 1px solid rgba(99, 102, 241, 0.2); border-radius: 12px; padding: 12px 16px; margin-bottom: 20px; font-size: 12px; line-height: 1.5; color: #fff; transition: all 0.3s ease;">
                    <div style="font-weight: 700; color: #818cf8; margin-bottom: 6px; text-transform: uppercase; font-size: 10px; letter-spacing: 0.5px;">Verify Details:</div>
                    <div id="verify-info-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px 12px;">
                        <div><span style="color: #94a3b8;">Name:</span> <strong id="verify-name">-</strong></div>
                        <div><span style="color: #94a3b8;">ISP:</span> <strong id="verify-isp">-</strong></div>
                        <div><span style="color: #94a3b8;">Type:</span> <strong id="verify-type">-</strong></div>
                        <div><span style="color: #94a3b8;">Expiry:</span> <strong id="verify-expiry" style="color: #fbbf24;">-</strong></div>
                    </div>
                </div>

                <div class="input-group">
                    <label for="voucher_code">Voucher Code</label>
                    <input type="text" id="voucher_code" name="voucher_code" class="input-field" placeholder="ENTER VOUCHER CODE" style="letter-spacing: 2px; font-weight: 700; text-transform: uppercase;" required>
                </div>

                <button type="submit" class="login-btn" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">Recharge Account</button>
            </form>
        </div>

        <div class="footer">
            <p><?= htmlspecialchars($copyright_text ?? $settings['copyright_text'] ?? '© 2026 NUR LAB ISP CORE. All rights reserved.') ?></p>
        </div>
    </div>

    <script>
        function switchTab(tabId) {
            document.querySelectorAll('.login-tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            document.getElementById('btn-' + tabId).classList.add('active');
            document.getElementById('content-' + tabId).classList.add('active');
        }
    </script>
</body>

</html>
