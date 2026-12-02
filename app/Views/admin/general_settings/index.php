<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Settings | NUR LAB ISP</title>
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
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .settings-wizard {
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
                <h2 style="font-size: 24px; font-weight: 800; color: #fff;">General System Settings</h2>
                <p style="color: #94a3b8; font-size: 14px;">Manage site identity, branding, logos, and global configurations.</p>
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

        <div class="settings-wizard">
            <form action="<?= base_url('admin/general-settings') ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                
                <div class="section-header">
                    <div class="section-bar"></div>
                    <h4 class="section-title">Site Identity & Branding</h4>
                </div>

                <div class="input-group" style="margin-bottom: 20px;">
                    <label><i class="fas fa-heading"></i> Site Name</label>
                    <input type="text" name="site_name" class="premium-input" value="<?= htmlspecialchars($current_settings['site_name'] ?? 'NUR LAB ISP') ?>" required>
                </div>

                <div class="input-group" style="margin-bottom: 20px;">
                    <label><i class="fas fa-copyright"></i> Copyright Text</label>
                    <input type="text" name="copyright_text" class="premium-input" value="<?= htmlspecialchars($current_settings['copyright_text'] ?? '') ?>">
                </div>

                <div class="input-group" style="margin-bottom: 25px;">
                    <label><i class="fas fa-percent"></i> Gateway Recharge Commission (%)</label>
                    <input type="number" step="0.01" name="gateway_commission" class="premium-input" value="<?= htmlspecialchars($current_settings['gateway_commission'] ?? '0') ?>">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 25px; margin-bottom: 30px;">
                    <div>
                        <label style="font-size: 11px; color: #94a3b8; margin-bottom: 10px; display: block; font-weight: 700; text-transform: uppercase;">
                            <i class="fas fa-image" style="color: #6366f1; margin-right: 6px;"></i> System Logo
                        </label>
                        <?php 
                        $logo_rel = $current_settings['logo_path'] ?? '';
                        $logo_url = !empty($logo_rel) ? base_url($logo_rel) : '';
                        ?>
                        <div style="background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.15); border-radius: 18px; padding: 20px; text-align: center;">
                            <div style="margin-bottom: 15px; height: 70px; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.3); border-radius: 12px; padding: 10px;">
                                <img id="logo_preview" src="<?= !empty($logo_url) ? $logo_url . '?v=' . time() : '' ?>" style="max-height: 50px; max-width: 100%; object-fit: contain; display: <?= !empty($logo_url) ? 'block' : 'none' ?>;" onerror="this.style.display='none'; document.getElementById('logo_placeholder').style.display='block';">
                                <div id="logo_placeholder" style="color: #94a3b8; font-size: 12px; display: <?= empty($logo_url) ? 'block' : 'none' ?>;"><i class="fas fa-image fa-2x"></i><br>No logo selected</div>
                            </div>
                            <input type="hidden" name="logo_path" id="logo_path_input" value="<?= htmlspecialchars($logo_rel) ?>">
                            <input type="file" name="site_logo" id="logo_input" accept="image/*" style="display: none;" onchange="previewSelectedFile(this, 'logo_preview', 'logo_path_input')">
                            <div style="display: flex; gap: 12px; justify-content: center;">
                                <button type="button" onclick="openMediaSelector('logo_preview', 'logo_path_input')" style="cursor: pointer; height: 40px; padding: 0 20px; font-size: 13px; font-weight: 700; border-radius: 12px; background: #6366f1; color: #fff; border: none; display: inline-flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-images"></i> Media Library
                                </button>
                                <button type="button" onclick="document.getElementById('logo_input').click()" style="cursor: pointer; height: 40px; padding: 0 20px; font-size: 13px; font-weight: 700; border-radius: 12px; background: rgba(255, 255, 255, 0.08); color: #fff; border: 1px solid rgba(255, 255, 255, 0.15); display: inline-flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-upload"></i> Upload
                                </button>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label style="font-size: 11px; color: #94a3b8; margin-bottom: 10px; display: block; font-weight: 700; text-transform: uppercase;">
                            <i class="fas fa-icons" style="color: #6366f1; margin-right: 6px;"></i> Favicon Icon
                        </label>
                        <?php 
                        $fav_rel = $current_settings['favicon_path'] ?? '';
                        $fav_url = !empty($fav_rel) ? base_url($fav_rel) : '';
                        ?>
                        <div style="background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.15); border-radius: 18px; padding: 20px; text-align: center;">
                            <div style="margin-bottom: 15px; height: 70px; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.3); border-radius: 12px; padding: 10px;">
                                <img id="favicon_preview" src="<?= !empty($fav_url) ? $fav_url . '?v=' . time() : '' ?>" style="width: 36px; height: 36px; object-fit: contain; display: <?= !empty($fav_url) ? 'block' : 'none' ?>;" onerror="this.style.display='none'; document.getElementById('fav_placeholder').style.display='block';">
                                <div id="fav_placeholder" style="color: #94a3b8; font-size: 12px; display: <?= empty($fav_url) ? 'block' : 'none' ?>;"><i class="fas fa-icons fa-2x"></i><br>No favicon selected</div>
                            </div>
                            <input type="hidden" name="favicon_path" id="favicon_path_input" value="<?= htmlspecialchars($fav_rel) ?>">
                            <input type="file" name="site_favicon" id="favicon_input" accept="image/*,.ico" style="display: none;" onchange="previewSelectedFile(this, 'favicon_preview', 'favicon_path_input')">
                            <div style="display: flex; gap: 12px; justify-content: center;">
                                <button type="button" onclick="openMediaSelector('favicon_preview', 'favicon_path_input')" style="cursor: pointer; height: 40px; padding: 0 20px; font-size: 13px; font-weight: 700; border-radius: 12px; background: #6366f1; color: #fff; border: none; display: inline-flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-images"></i> Media Library
                                </button>
                                <button type="button" onclick="document.getElementById('favicon_input').click()" style="cursor: pointer; height: 40px; padding: 0 20px; font-size: 13px; font-weight: 700; border-radius: 12px; background: rgba(255, 255, 255, 0.08); color: #fff; border: 1px solid rgba(255, 255, 255, 0.15); display: inline-flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-upload"></i> Upload
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="section-header" style="margin-top: 40px;">
                    <div class="section-bar" style="background: #ef4444;"></div>
                    <h4 class="section-title">System Controls</h4>
                </div>

                <div class="switch-container">
                    <div>
                        <h4 style="margin: 0; font-size: 14px; color: #fff;">Maintenance Mode</h4>
                        <p style="margin: 5px 0 0; font-size: 11px; color: #94a3b8;">Redirect all users to a maintenance page.</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="maintenance_mode" value="on" <?= ($current_settings['maintenance_mode'] ?? 'off') === 'on' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="switch-container">
                    <div>
                        <h4 style="margin: 0; font-size: 14px; color: #fff;">Remote VPN Purchase Option</h4>
                        <p style="margin: 5px 0 0; font-size: 11px; color: #94a3b8;">Enable/disable the Remote VPN purchase link and banner on the homepage.</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="remote_vpn_status" value="on" <?= ($current_settings['remote_vpn_status'] ?? 'on') === 'on' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="switch-container">
                    <div>
                        <h4 style="margin: 0; font-size: 14px; color: #fff;">Manual Payments</h4>
                        <p style="margin: 5px 0 0; font-size: 11px; color: #94a3b8;">Globally enable/disable manual payment options.</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="manual_payment_status" value="on" <?= ($current_settings['manual_payment_status'] ?? 'on') === 'on' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div style="margin-top: 40px;">
                    <button type="submit" class="premium-button">
                        <i class="fas fa-save"></i> Save General Settings
                    </button>
                </div>
            </form>
        </div>
    </main>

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
