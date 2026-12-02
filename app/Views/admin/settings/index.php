<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <script>
        window.openMediaSelector = function(previewId, inputId) {
            window.currentPreviewId = previewId;
            window.currentInputId = inputId;
            var modal = document.getElementById('mediaPickerModal');
            if (modal) {
                modal.style.cssText = 'display: flex !important; position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.85); backdrop-filter: blur(10px); z-index: 99999999; align-items: center; justify-content: center;';
                window.loadMediaItems();
            }
        };

        window.closeMediaSelector = function() {
            var modal = document.getElementById('mediaPickerModal');
            if (modal) {
                modal.style.cssText = 'display: none !important;';
            }
        };

        window.loadMediaItems = function() {
            var grid = document.getElementById('mediaPickerGrid');
            if (!grid) return;
            grid.innerHTML = '<div style="color: #94a3b8; text-align: center; grid-column: 1/-1; padding: 40px;"><i class="fas fa-spinner fa-spin fa-2x"></i><p style="margin-top:10px;">Loading Media Library...</p></div>';

            fetch('<?= base_url('admin/media-library') ?>')
                .then(function(res) { return res.text(); })
                .then(function(html) {
                    var parser = new DOMParser();
                    var doc = parser.parseFromString(html, 'text/html');
                    var images = doc.querySelectorAll('.media-preview img, .media-item img');
                    grid.innerHTML = '';

                    var found = 0;
                    images.forEach(function(img) {
                        var src = img.getAttribute('src');
                        var rel = img.getAttribute('data-rel-path') || src;
                        if (src) {
                            found++;
                            var div = document.createElement('div');
                            div.style.cssText = 'background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); border-radius: 12px; padding: 10px; cursor: pointer; text-align: center; transition: all 0.2s;';
                            div.onmouseover = function() { div.style.borderColor = '#6366f1'; };
                            div.onmouseout = function() { div.style.borderColor = 'rgba(255,255,255,0.15)'; };
                            div.onclick = function() { window.selectMediaFile(src, rel); };

                            var previewImg = document.createElement('img');
                            previewImg.src = src;
                            previewImg.style.cssText = 'max-height: 80px; max-width: 100%; object-fit: contain; border-radius: 6px; margin-bottom: 6px;';

                            div.appendChild(previewImg);
                            grid.appendChild(div);
                        }
                    });

                    if (found === 0) {
                        grid.innerHTML = '<div style="color: #94a3b8; text-align: center; grid-column: 1/-1; padding: 40px;">No images found in Media Library. Please upload one.</div>';
                    }
                })
                .catch(function() {
                    grid.innerHTML = '<div style="color: #ef4444; text-align: center; grid-column: 1/-1; padding: 40px;">Failed to load Media Library files.</div>';
                });
        };

        window.selectMediaFile = function(fullUrl, explicitRelPath) {
            var baseUrl = '<?= base_url() ?>';
            var pathStr = explicitRelPath || fullUrl || '';
            
            // Clean up url parameters
            pathStr = pathStr.split('?')[0];

            if (baseUrl && pathStr.indexOf(baseUrl) === 0) {
                pathStr = pathStr.substring(baseUrl.length);
            }
            var relPath = pathStr.replace(/^\/+/, '');

            if (window.currentInputId) {
                var input = document.getElementById(window.currentInputId);
                if (input) {
                    input.value = relPath;
                }
            }

            if (window.currentPreviewId) {
                var img = document.getElementById(window.currentPreviewId);
                if (img) {
                    img.src = (baseUrl ? baseUrl.replace(/\/+$/, '') + '/' : '') + relPath + '?v=' + new Date().getTime();
                    img.style.display = 'block';
                }
                var ph = document.getElementById(window.currentPreviewId === 'logo_preview' ? 'logo_placeholder' : 'fav_placeholder');
                if (ph) ph.style.display = 'none';
            }

            var fileInputId = window.currentInputId === 'logo_path_input' ? 'logo_input' : 'favicon_input';
            var fileInput = document.getElementById(fileInputId);
            if (fileInput) {
                fileInput.value = '';
            }

            window.closeMediaSelector();
        };

        window.previewSelectedFile = function(fileInput, previewId, inputId) {
            if (fileInput.files && fileInput.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var img = document.getElementById(previewId);
                    if (img) {
                        img.src = e.target.result;
                        img.style.display = 'block';
                    }
                    var ph = document.getElementById(previewId === 'logo_preview' ? 'logo_placeholder' : 'fav_placeholder');
                    if (ph) ph.style.display = 'none';
                };
                reader.readAsDataURL(fileInput.files[0]);
                var hiddenInput = document.getElementById(inputId);
                if (hiddenInput) {
                    hiddenInput.value = '';
                }
            }
        };
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .settings-wizard {
            background: linear-gradient(145deg, #1e293b 0%, #0f172a 100%);
            width: 100%;
            max-width: 100%;
            margin: 0;
            min-height: 700px;
            border-radius: 24px;
            display: flex;
            border: 1px solid rgba(255, 255, 255, 0.08);
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            position: relative;
        }

        .settings-sidebar {
            width: 300px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            border-right: 1px solid var(--glass-border);
            padding: 40px 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            flex-shrink: 0;
        }

        .tab-btn {
            background: transparent;
            border: none;
            color: var(--text-muted);
            padding: 10px 14px;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-align: left;
            width: 100%;
            text-decoration: none !important;
        }

        .tab-btn span, .tab-btn small {
            text-decoration: none !important;
        }

        .tab-icon {
            width: 30px;
            height: 30px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            font-size: 12px;
        }

        .tab-btn:hover {
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
        }

        .tab-btn.active {
            background: linear-gradient(135deg, var(--primary) 0%, #4f46e5 100%);
            color: white;
            box-shadow: 0 15px 30px -5px rgba(79, 70, 229, 0.4);
        }

        .tab-btn.active .tab-icon {
            background: rgba(255, 255, 255, 0.2);
        }

        .settings-content {
            flex: 1;
            padding: 40px 50px;
            overflow-y: auto;
            background: transparent;
        }

        .premium-input {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            padding: 14px 18px;
            color: #fff;
            width: 100%;
            font-size: 13px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            outline: none;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.2);
        }

        .premium-input:focus {
            border-color: #6366f1;
            background: rgba(99, 102, 241, 0.08);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.2), inset 0 2px 4px rgba(0,0,0,0.1);
        }

        .input-group {
            margin-bottom: 24px;
        }

        .input-group label {
            display: block;
            font-size: 11px;
            color: var(--text-muted);
            font-weight: 700;
            margin-bottom: 10px;
            margin-left: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .input-group label i {
            margin-right: 6px;
            color: var(--primary);
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 35px;
        }

        .section-bar {
            width: 4px;
            height: 24px;
            background: var(--primary);
            border-radius: 2px;
        }

        .section-title {
            color: white;
            font-size: 18px;
            font-weight: 700;
            margin: 0;
        }

        .premium-button {
            padding: 0 32px;
            height: 50px;
            border-radius: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .premium-button.primary {
            background: linear-gradient(135deg, var(--primary) 0%, #4f46e5 100%);
            color: white;
            box-shadow: 0 10px 20px -5px rgba(79, 70, 229, 0.4);
        }

        .premium-button:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
        }

        .switch-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(255, 255, 255, 0.02);
            padding: 20px;
            border-radius: 18px;
            border: 1px solid var(--glass-border);
            margin-bottom: 15px;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 24px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #334155;
            transition: .4s;
            border-radius: 24px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--primary);
        }

        input:checked + .slider:before {
            transform: translateX(24px);
        }

        .file-upload-box {
            background: rgba(255, 255, 255, 0.02);
            border: 2px dashed rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s;
        }

        .file-upload-box:hover {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.05);
        }

        .profile-pic {
            width: 100px;
            height: 100px;
            border-radius: 24px;
            object-fit: cover;
            border: 2px solid var(--glass-border);
            margin-bottom: 15px;
        }

        @media (max-width: 992px) {
            .settings-wizard {
                flex-direction: column !important;
                border-radius: 20px !important;
                min-height: auto !important;
            }
            .settings-sidebar {
                width: 100% !important;
                flex-direction: row !important;
                overflow-x: auto !important;
                white-space: nowrap !important;
                padding: 10px !important;
                gap: 8px !important;
                border-right: none !important;
                border-bottom: 1px solid var(--glass-border) !important;
            }
            .settings-sidebar div[style*="margin-bottom"] {
                display: none !important;
            }
            .tab-btn {
                width: auto !important;
                padding: 8px 12px !important;
                border-radius: 8px !important;
                gap: 6px !important;
            }
            .tab-btn small {
                display: none !important;
            }
            .settings-content {
                padding: 20px 15px !important;
            }
        }
        @media (max-width: 768px) {
            .main-content header[style*="display: flex"] {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 15px !important;
            }
            .admin-grid, .form-grid {
                grid-template-columns: 1fr !important;
                gap: 12px !important;
            }
            .premium-button {
                width: 100% !important;
                justify-content: center !important;
            }
        }
    </style>
</head>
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
                <h2 style="font-size: 24px; font-weight: 800;">System Configuration</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Manage core platform settings and identity.</p>
            </div>
            
            <div style="display: flex; align-items: center; gap: 15px;">
                <?php if ($success): ?>
                    <div style="padding: 8px 16px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 10px; font-size: 13px; font-weight: 600; border: 1px solid rgba(16, 185, 129, 0.2);">
                        <i class="fas fa-check-circle"></i> <?= $success ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div style="padding: 8px 16px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 10px; font-size: 13px; font-weight: 600; border: 1px solid rgba(239, 68, 68, 0.2);">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>
            </div>
        </header>

        <div class="settings-wizard">
            <!-- Sidebar Navigation -->
            <div class="settings-sidebar">
                <div style="margin-bottom: 20px;">
                    <h3 style="margin: 0; font-size: 16px; font-weight: 800; color: #fff;">System Settings</h3>
                    <p style="margin: 4px 0 0; color: var(--text-muted); font-size: 12px;">Configuration Panel</p>
                </div>

                <a href="<?= base_url('admin/settings?tab=profile') ?>" class="tab-btn <?= $active_tab === 'profile' ? 'active' : '' ?>">
                    <div class="tab-icon"><i class="fas fa-user-shield"></i></div>
                    <div>
                        <strong style="display:block; color:#fff;">Admin Profile</strong>
                        <small style="color: var(--text-muted); font-size: 11px;">Credentials & Photo</small>
                    </div>
                </a>

                <a href="<?= base_url('admin/settings?tab=smtp') ?>" class="tab-btn <?= $active_tab === 'smtp' ? 'active' : '' ?>">
                    <div class="tab-icon"><i class="fas fa-envelope-open-text"></i></div>
                    <div>
                        <strong style="display:block; color:#fff;">SMTP Setup</strong>
                        <small style="color: var(--text-muted); font-size: 11px;">Email Configuration</small>
                    </div>
                </a>

                <a href="<?= base_url('admin/settings?tab=notifications') ?>" class="tab-btn <?= $active_tab === 'notifications' ? 'active' : '' ?>">
                    <div class="tab-icon"><i class="fas fa-bell"></i></div>
                    <div>
                        <strong style="display:block; color:#fff;">Notifications</strong>
                        <small style="color: var(--text-muted); font-size: 11px;">Templates & Alerts</small>
                    </div>
                </a>

                <a href="<?= base_url('admin/ntp-settings') ?>" class="tab-btn <?= $active_tab === 'ntp' ? 'active' : '' ?>">
                    <div class="tab-icon"><i class="fas fa-clock"></i></div>
                    <div>
                        <strong style="display:block; color:#fff;">NTP Synchronization</strong>
                        <small style="color: var(--text-muted); font-size: 11px;">Time Settings</small>
                    </div>
                </a>
            </div>

            <!-- Content -->
            <div class="settings-content">
                <?php if (!empty($success)): ?>
                    <div style="padding: 14px 20px; background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); border-radius: 14px; margin-bottom: 24px; font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-check-circle" style="font-size: 18px;"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div style="padding: 14px 20px; background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 14px; margin-bottom: 24px; font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 18px;"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <div class="tab-content" id="tab-profile" style="display: <?= $active_tab === 'profile' ? 'block' : 'none' ?>;">
                    <form action="<?= base_url('admin/settings') ?>" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="tab" value="profile">
                        <?= csrf_field() ?>

                        <div class="section-header">
                            <div class="section-bar"></div>
                            <h4 class="section-title">Admin Identity</h4>
                        </div>

                        <div style="display: flex; align-items: center; gap: 30px; margin-bottom: 40px; background: rgba(255,255,255,0.02); padding: 30px; border-radius: 24px; border: 1px solid var(--glass-border);">
                            <div style="position: relative;">
                                <?php if (!empty($admin_profile['photo'])): ?>
                                    <img id="admin_profile_img" src="<?= base_url($admin_profile['photo']) ?>" class="profile-pic">
                                <?php else: ?>
                                    <div id="admin_profile_img" class="profile-pic" style="display: flex; align-items: center; justify-content: center; background: #1e293b; font-size: 30px; color: var(--text-muted);">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php endif; ?>
                                <label for="profile_input" style="position: absolute; bottom: 10px; right: -5px; width: 32px; height: 32px; background: var(--primary); border-radius: 10px; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid var(--card-bg);">
                                    <i class="fas fa-camera" style="font-size: 12px;"></i>
                                </label>
                                <input type="file" name="profile_photo" id="profile_input" style="display: none;" onchange="if(this.files && this.files[0]){ const r = new FileReader(); r.onload = e => { const img = document.getElementById('admin_profile_img'); if(img.tagName === 'IMG') img.src = e.target.result; }; r.readAsDataURL(this.files[0]); }">
                            </div>
                            <div>
                                <h3 style="margin: 0; font-size: 20px; font-weight: 800;"><?= htmlspecialchars($admin_profile['username']) ?></h3>
                                <p style="margin: 5px 0 0; color: var(--text-muted); font-size: 14px;"><?= htmlspecialchars($admin_profile['email']) ?></p>
                                <span style="display: inline-block; margin-top: 10px; padding: 4px 12px; background: rgba(99, 102, 241, 0.1); color: var(--primary); border-radius: 8px; font-size: 11px; font-weight: 800; text-transform: uppercase;">Super Administrator</span>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                            <div class="input-group">
                                <label><i class="fas fa-user"></i> Username</label>
                                <input type="text" name="username" class="premium-input" value="<?= htmlspecialchars($admin_profile['username']) ?>" required>
                            </div>
                            <div class="input-group">
                                <label><i class="fas fa-envelope"></i> Email Address</label>
                                <input type="email" name="email" class="premium-input" value="<?= htmlspecialchars($admin_profile['email']) ?>" required>
                            </div>
                            <div class="input-group">
                                <label><i class="fas fa-lock"></i> New Password</label>
                                <input type="password" name="password" class="premium-input" placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢">
                            </div>
                            <div class="input-group">
                                <label><i class="fas fa-shield-alt"></i> Confirm Password</label>
                                <input type="password" name="confirm_password" class="premium-input" placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢">
                            </div>
                        </div>

                        <div style="margin-top: 30px;">
                            <button type="submit" class="premium-button primary">
                                <i class="fas fa-user-edit"></i> Update Admin Profile
                            </button>
                        </div>
                    </form>
                </div>

                <div class="tab-content" id="tab-smtp" style="display: <?= $active_tab === 'smtp' ? 'block' : 'none' ?>;">
                    <form action="<?= base_url('admin/settings') ?>" method="POST">
                        <input type="hidden" name="tab" value="smtp">
                        <?= csrf_field() ?>

                        <div class="section-header">
                            <div class="section-bar"></div>
                            <h4 class="section-title">SMTP Server Configuration</h4>
                        </div>

                        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
                            <div class="input-group">
                                <label><i class="fas fa-server"></i> SMTP Host</label>
                                <input type="text" name="smtp_host" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_host'] ?? '') ?>" placeholder="e.g. smtp.gmail.com">
                            </div>
                            <div class="input-group">
                                <label><i class="fas fa-plug"></i> Port</label>
                                <input type="text" name="smtp_port" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_port'] ?? '587') ?>" placeholder="587">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <div class="input-group">
                                <label><i class="fas fa-user-tag"></i> Username</label>
                                <input type="text" name="smtp_user" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_user'] ?? '') ?>" placeholder="email@example.com">
                            </div>
                            <div class="input-group">
                                <label><i class="fas fa-key"></i> Password</label>
                                <input type="password" name="smtp_pass" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_pass'] ?? '') ?>" placeholder="App Password">
                            </div>
                        </div>

                        <div class="input-group">
                            <label><i class="fas fa-lock"></i> Encryption Type</label>
                            <select name="smtp_encryption" class="premium-input">
                                <option value="tls" <?= ($current_settings['smtp_encryption'] ?? '') === 'tls' ? 'selected' : '' ?>>TLS (Recommended for Port 587)</option>
                                <option value="ssl" <?= ($current_settings['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL (Port 465)</option>
                                <option value="none" <?= ($current_settings['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' ?>>None</option>
                            </select>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <div class="input-group">
                                <label><i class="fas fa-paper-plane"></i> From Email</label>
                                <input type="email" name="smtp_from_email" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_from_email'] ?? '') ?>" placeholder="noreply@yoursite.com">
                            </div>
                            <div class="input-group">
                                <label><i class="fas fa-signature"></i> From Name</label>
                                <input type="text" name="smtp_from_name" class="premium-input" value="<?= htmlspecialchars($current_settings['smtp_from_name'] ?? 'NUR LAB ISP') ?>">
                            </div>
                        </div>

                        <div style="display: flex; gap: 15px; margin-top: 30px;">
                            <button type="submit" name="save_smtp" class="premium-button primary">
                                <i class="fas fa-save"></i> Save Configuration
                            </button>
                            <button type="submit" name="test_smtp" class="premium-button" style="background: rgba(99, 102, 241, 0.1); color: var(--primary); border: 1px solid rgba(99, 102, 241, 0.2);">
                                <i class="fas fa-vial"></i> Test Connection
                            </button>
                        </div>
                    </form>
                </div>

                <div class="tab-content" id="tab-notifications" style="display: <?= $active_tab === 'notifications' ? 'block' : 'none' ?>;">
                    <form action="<?= base_url('admin/settings') ?>" method="POST">
                        <input type="hidden" name="tab" value="notifications">
                        <?= csrf_field() ?>

                        <div class="section-header">
                            <div class="section-bar"></div>
                            <h4 class="section-title">Automated Email Alerts</h4>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 40px;">
                            <div class="switch-container">
                                <div>
                                    <h4 style="margin: 0; font-size: 14px; color: #fff;">New Company Alert</h4>
                                    <p style="margin: 5px 0 0; font-size: 11px; color: var(--text-muted);">Notify Super Admin when a new company registers.</p>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" name="reg_notify_superadmin" value="on" <?= ($current_settings['reg_notify_superadmin'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            <div class="switch-container">
                                <div>
                                    <h4 style="margin: 0; font-size: 14px; color: #fff;">Company Welcome Email</h4>
                                    <p style="margin: 5px 0 0; font-size: 11px; color: var(--text-muted);">Send credentials to company admins after registration.</p>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" name="reg_notify_company" value="on" <?= ($current_settings['reg_notify_company'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            <div class="switch-container">
                                <div>
                                    <h4 style="margin: 0; font-size: 14px; color: #fff;">Customer Welcome Email</h4>
                                    <p style="margin: 5px 0 0; font-size: 11px; color: var(--text-muted);">Send account details to new customers automatically.</p>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" name="customer_notify_add" value="on" <?= ($current_settings['customer_notify_add'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            <div class="switch-container">
                                <div>
                                    <h4 style="margin: 0; font-size: 14px; color: #fff;">Expiry & Renewal Alerts</h4>
                                    <p style="margin: 5px 0 0; font-size: 11px; color: var(--text-muted);">Notify customers about service expiry and recharges.</p>
                                </div>
                                <div style="display: flex; gap: 20px;">
                                    <label style="font-size: 10px; color: var(--text-muted); display: flex; align-items: center; gap: 8px;">
                                        Expiry <input type="checkbox" name="customer_notify_expiry" value="on" <?= ($current_settings['customer_notify_expiry'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                                    </label>
                                    <label style="font-size: 10px; color: var(--text-muted); display: flex; align-items: center; gap: 8px;">
                                        Renew <input type="checkbox" name="customer_notify_renew" value="on" <?= ($current_settings['customer_notify_renew'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="section-header">
                            <div class="section-bar" style="background: var(--accent);"></div>
                            <h4 class="section-title">Template Configuration</h4>
                        </div>

                        <?php
                        $tpls = [
                            ['key' => 'tpl_reg_superadmin', 'title' => 'Admin Alert (New Company)', 'desc' => '{company_name}, {contact_person}, {email}, {phone}, {plan_name}, {site_name}, {admin_link}'],
                            ['key' => 'tpl_reg_company', 'title' => 'Company Welcome Email', 'desc' => '{company_name}, {contact_person}, {username}, {password}, {site_name}, {login_link}'],
                            ['key' => 'tpl_customer_add', 'title' => 'Customer Welcome Email', 'desc' => '{fullname}, {username}, {password}, {connection_type}, {site_name}'],
                            ['key' => 'tpl_customer_expiry', 'title' => 'Expiry Notification', 'desc' => '{fullname}, {username}, {expiry_date}, {site_name}'],
                            ['key' => 'tpl_customer_renew', 'title' => 'Renewal Notification', 'desc' => '{fullname}, {username}, {expiry_date}, {site_name}']
                        ];

                        foreach ($tpls as $t): ?>
                            <div class="input-group">
                                <label><i class="fas fa-file-code"></i> <?= $t['title'] ?></label>
                                <p style="font-size: 10px; color: var(--accent); margin-bottom: 8px; font-weight: 600;">Placeholders: <?= $t['desc'] ?></p>
                                <textarea name="<?= $t['key'] ?>" class="premium-input" style="min-height: 120px; line-height: 1.6; font-family: 'JetBrains Mono', monospace;"><?= htmlspecialchars($current_settings[$t['key']] ?? '') ?></textarea>
                            </div>
                        <?php endforeach; ?>

                        <div style="margin-top: 40px; padding: 30px; background: rgba(168, 85, 247, 0.05); border: 1px dashed var(--accent); border-radius: 24px;">
                            <h4 style="margin: 0 0 10px; font-size: 16px; color: var(--accent);">Verification Console</h4>
                            <p style="margin: 0 0 20px; font-size: 13px; color: var(--text-muted);">Send test emails for all active templates to verify appearance.</p>
                            <div style="display: flex; gap: 12px;">
                                <input type="email" name="test_email_address" class="premium-input" style="flex: 1;" placeholder="Enter recipient email..." value="<?= htmlspecialchars($_SESSION['admin_email'] ?? '') ?>">
                                <button type="submit" name="send_test_emails" class="premium-button" style="background: var(--accent); color: white; padding: 0 25px;">
                                    <i class="fas fa-paper-plane"></i> Run Tests
                                </button>
                            </div>
                        </div>

                        <div style="margin-top: 40px;">
                            <button type="submit" class="premium-button primary">
                                <i class="fas fa-save"></i> Save Notification Logic
                            </button>
                        </div>
                    </form>
                </div>

                <div class="tab-content" id="tab-cron" style="display: <?= $active_tab === 'cron' ? 'block' : 'none' ?>;">
                    <div class="section-header">
                        <div class="section-bar"></div>
                        <h4 class="section-title">Automation & Cron Jobs</h4>
                    </div>

                    <?php 
                    $last_run = $db->table('settings')->where('setting_key', 'last_pseudo_cron_run')->get()->getRowArray();
                    $last_run_time = $last_run ? (int)$last_run['setting_value'] : 0;
                    $time_diff = time() - $last_run_time;
                    $status_color = ($time_diff < 3600) ? '#10b981' : '#f59e0b';
                    $status_text = ($time_diff < 3600) ? 'ACTIVE & HEALTHY' : 'IDLE / CHECK REQUIRED';
                    ?>

                    <div style="background: rgba(255, 255, 255, 0.02); padding: 30px; border-radius: 24px; border: 1px solid var(--glass-border); margin-bottom: 30px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px;">
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <div style="width: 12px; height: 12px; background: <?= $status_color ?>; border-radius: 50%; box-shadow: 0 0 15px <?= $status_color ?>;"></div>
                                <h4 style="margin: 0; font-size: 16px; font-weight: 800; color: #fff;"><?= $status_text ?></h4>
                            </div>
                            <span style="font-size: 11px; color: var(--text-muted);">Last Pulse: <?= $last_run_time ? date('d M, Y h:i:s A', $last_run_time) : 'Never' ?></span>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr; gap: 20px;">
                            <div style="padding: 20px; background: rgba(15, 23, 42, 0.5); border-radius: 18px; border: 1px solid var(--glass-border);">
                                <h5 style="margin: 0 0 10px; font-size: 13px; color: var(--primary);">Server Cron Command (CLI)</h5>
                                <code style="font-size: 11px; color: var(--text-muted);">* * * * * php <?= realpath(__DIR__ . '/../cron/master_cron.php') ?></code>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-content" id="tab-ntp" style="display: <?= $active_tab === 'ntp' ? 'block' : 'none' ?>;">
                    <div class="section-header">
                        <div class="section-bar" style="background: var(--accent);"></div>
                        <h4 class="section-title">Network Time Protocol (NTP) Synchronization</h4>
                    </div>

                    <form action="<?= base_url('admin/settings') ?>" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="tab" value="ntp">

                        <div class="input-group">
                            <label><i class="fas fa-server"></i> NTP Server Address</label>
                            <input type="text" name="ntp_server" class="premium-input" placeholder="e.g. pool.ntp.org, time.google.com" value="<?= htmlspecialchars($current_settings['ntp_server'] ?? 'time.google.com') ?>" required>
                            <small class="helper-text" style="color: var(--text-muted); font-size: 11px; margin-top: 5px; display: block;">The server used to fetch current time. Default: time.google.com.</small>
                        </div>

                        <div class="input-group" style="margin-top: 20px;">
                            <label><i class="fas fa-globe"></i> System Timezone</label>
                            <select name="system_timezone" class="premium-input" style="background: var(--card-bg); color: #fff; border: 1px solid var(--glass-border); border-radius: 14px; height: 50px; padding: 0 15px; font-weight: 500; font-size: 14px; width: 100%;">
                                <?php
                                $selected_tz = $current_settings['system_timezone'] ?? 'Asia/Dhaka';
                                $timezones = DateTimeZone::listIdentifiers();
                                foreach ($timezones as $tz) {
                                    $selected = ($tz === $selected_tz) ? 'selected' : '';
                                    echo "<option value=\"" . htmlspecialchars($tz) . "\" $selected>" . htmlspecialchars($tz) . "</option>";
                                }
                                ?>
                            </select>
                            <small class="helper-text" style="color: var(--text-muted); font-size: 11px; margin-top: 5px; display: block;">The timezone that the system will use for formatting dates. Default: Asia/Dhaka.</small>
                        </div>

                        <div style="background: rgba(255, 255, 255, 0.02); padding: 30px; border-radius: 24px; border: 1px solid var(--glass-border); margin-bottom: 30px; margin-top: 25px;">
                            <h4 style="margin: 0 0 20px; font-size: 15px; color: #fff;"><i class="fas fa-history"></i> Current Time Status</h4>
                            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px;">
                                <div style="padding: 15px; background: rgba(15, 23, 42, 0.5); border-radius: 14px; border: 1px solid var(--glass-border);">
                                    <span style="font-size: 11px; color: var(--text-muted); display: block; text-transform: uppercase;">Server Time</span>
                                    <strong style="font-size: 14px; color: #fff; display: block; margin-top: 5px;"><?= date('Y-m-d h:i:s A') ?></strong>
                                </div>
                                <div style="padding: 15px; background: rgba(15, 23, 42, 0.5); border-radius: 14px; border: 1px solid var(--glass-border);">
                                    <span style="font-size: 11px; color: var(--text-muted); display: block; text-transform: uppercase;">NTP Time</span>
                                    <strong style="font-size: 14px; color: #f59e0b; display: block; margin-top: 5px;"><?= date('Y-m-d h:i:s A', time() + (int)($current_settings['ntp_offset'] ?? 0)) ?></strong>
                                </div>
                                <div style="padding: 15px; background: rgba(15, 23, 42, 0.5); border-radius: 14px; border: 1px solid var(--glass-border);">
                                    <span style="font-size: 11px; color: var(--text-muted); display: block; text-transform: uppercase;">ISP Software Time</span>
                                    <strong style="font-size: 14px; color: #34d399; display: block; margin-top: 5px;"><?= ntp_date('Y-m-d h:i:s A') ?></strong>
                                </div>
                                <div style="padding: 15px; background: rgba(15, 23, 42, 0.5); border-radius: 14px; border: 1px solid var(--glass-border);">
                                    <span style="font-size: 11px; color: var(--text-muted); display: block; text-transform: uppercase;">Calculated Clock Offset</span>
                                    <strong style="font-size: 14px; color: var(--accent); display: block; margin-top: 5px;"><?= (int)($current_settings['ntp_offset'] ?? 0) ?> seconds</strong>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top: 40px;">
                            <button type="submit" name="sync_ntp" class="premium-button primary">
                                <i class="fas fa-sync-alt"></i> Connect & Use NTP Server
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const tabButtons = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');

        tabButtons.forEach(btn => {
            btn.addEventListener('click', function(e) {
                const tabName = this.getAttribute('data-tab');
                if (!tabName) return;

                e.preventDefault();

                // Update URL gracefully without reloading
                const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?tab=' + tabName;
                window.history.pushState({ path: newUrl }, '', newUrl);

                // Toggle active class on buttons
                tabButtons.forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                // Toggle visibility of contents
                tabContents.forEach(content => {
                    if (content.id === 'tab-' + tabName) {
                        content.style.display = 'block';
                    } else {
                        content.style.display = 'none';
                    }
                });
            });
    });
    </script>
    <!-- Media Picker Modal -->
    <div id="mediaPickerModal" onclick="if(event.target === this) window.closeMediaSelector()" style="display: none !important; position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.85); backdrop-filter: blur(10px); z-index: 99999999; align-items: center; justify-content: center;">
        <div style="background: #0f172a; border: 1px solid rgba(255,255,255,0.15); border-radius: 24px; width: 90%; max-width: 750px; max-height: 85vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.8); margin: auto;">
            <div style="padding: 20px 25px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.02);">
                <h4 style="margin: 0; color: #fff; font-size: 16px; font-weight: 700;"><i class="fas fa-images" style="color: #6366f1; margin-right: 8px;"></i> Select Image from Media Library</h4>
                <button type="button" onclick="window.closeMediaSelector()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #fff; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer;"><i class="fas fa-times"></i></button>
            </div>
            <div id="mediaPickerGrid" style="padding: 25px; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 15px; flex: 1;">
            </div>
        </div>
    </div>
</body>
</html>
