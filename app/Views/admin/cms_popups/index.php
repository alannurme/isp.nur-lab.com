<?php
// app/Views/admin/cms_popups/index.php
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Popups | Super Admin</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>?v=2.0">
    <link rel="stylesheet" href="<?= base_url('assets/fontawesome/css/all.min.css') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #0b0f19;
            color: #f1f5f9;
        }

        .popups-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 24px;
        }

        @media (min-width: 768px) {
            .popups-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1366px) {
            .popups-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        .popup-card {
            background: linear-gradient(145deg, rgba(30, 41, 59, 0.7) 0%, rgba(15, 23, 42, 0.9) 100%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            overflow: hidden;
            backdrop-filter: blur(16px);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.5);
        }

        .popup-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 40px -15px rgba(99, 102, 241, 0.25);
            border-color: rgba(99, 102, 241, 0.4);
        }

        .popup-img-wrap {
            position: relative;
            width: 100%;
            height: 190px;
            background: #090d16;
            overflow: hidden;
        }

        .popup-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .popup-card:hover .popup-img-wrap img {
            transform: scale(1.05);
        }

        .popup-body {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .popup-title {
            font-size: 16px;
            font-weight: 700;
            color: #f8fafc;
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .popup-link {
            font-size: 13px;
            color: #818cf8;
            word-break: break-all;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(99, 102, 241, 0.08);
            padding: 6px 12px;
            border-radius: 8px;
            border: 1px solid rgba(99, 102, 241, 0.15);
        }

        .target-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
        }

        .target-badge {
            font-size: 11px;
            padding: 4px 10px;
            border-radius: 8px;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.04);
            color: #64748b;
            border: 1px solid rgba(255, 255, 255, 0.06);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .target-badge.active {
            background: rgba(99, 102, 241, 0.12);
            color: #a5b4fc;
            border-color: rgba(99, 102, 241, 0.25);
        }

        .popup-actions {
            margin-top: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 14px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .btn-action {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: #cbd5e1;
            padding: 8px 14px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-action:hover {
            color: #fff;
            background: rgba(99, 102, 241, 0.2);
            border-color: rgba(99, 102, 241, 0.4);
        }

        .btn-danger-action {
            color: #fca5a5;
        }

        .btn-danger-action:hover {
            color: #fff;
            background: rgba(239, 68, 68, 0.25);
            border-color: rgba(239, 68, 68, 0.4);
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 20px;
            letter-spacing: 0.3px;
        }

        .status-pill.active {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
            box-shadow: 0 0 12px rgba(16, 185, 129, 0.2);
        }

        .status-pill.inactive {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        /* Glassmorphism Premium Modal Styles */
        .modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(5, 8, 15, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from { transform: translateY(20px) scale(0.96); opacity: 0; }
            to { transform: translateY(0) scale(1); opacity: 1; }
        }

        .modal-content {
            background: linear-gradient(160deg, #1e293b 0%, #0f172a 100%);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 24px;
            width: 100%;
            max-width: 540px;
            padding: 30px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7), 0 0 40px rgba(99, 102, 241, 0.15);
            color: #f8fafc;
            animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .modal-title {
            font-size: 20px;
            font-weight: 800;
            background: linear-gradient(135deg, #fff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .close-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #94a3b8;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: all 0.2s ease;
        }

        .close-btn:hover {
            background: rgba(239, 68, 68, 0.2);
            border-color: rgba(239, 68, 68, 0.4);
            color: #fca5a5;
            transform: rotate(90deg);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 700;
            color: #cbd5e1;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control {
            width: 100%;
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            padding: 12px 16px;
            color: #fff;
            font-size: 14px;
            font-family: inherit;
            outline: none;
            transition: all 0.2s ease;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .form-control:focus {
            border-color: #6366f1;
            background: rgba(15, 23, 42, 0.9);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.25), inset 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .file-upload-box {
            position: relative;
            background: rgba(15, 23, 42, 0.5);
            border: 2px dashed rgba(255, 255, 255, 0.15);
            border-radius: 14px;
            padding: 16px;
            text-align: center;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .file-upload-box:hover {
            border-color: #6366f1;
            background: rgba(99, 102, 241, 0.05);
        }

        .file-upload-box input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .checkbox-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            background: rgba(15, 23, 42, 0.5);
            padding: 16px;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .checkbox-card {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            color: #e2e8f0;
            padding: 10px 14px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.06);
            transition: all 0.2s ease;
            user-select: none;
        }

        .checkbox-card:hover {
            background: rgba(99, 102, 241, 0.1);
            border-color: rgba(99, 102, 241, 0.3);
            color: #fff;
        }

        .checkbox-card input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #6366f1;
            cursor: pointer;
            border-radius: 4px;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #fff;
            border: none;
            padding: 14px 24px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            width: 100%;
            margin-top: 10px;
            box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.4);
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -5px rgba(99, 102, 241, 0.6);
            background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
        }

        .btn-primary-custom:active {
            transform: translateY(0);
        }

        select.form-control option {
            background: #0f172a;
            color: #fff;
        }

        /* Image Preview Box */
        .preview-box {
            display: none;
            margin-top: 12px;
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            max-height: 160px;
            background: #090d16;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .preview-box img {
            width: 100%;
            height: 160px;
            object-fit: contain;
            background: #090d16;
            display: block;
        }
    </style>
</head>

<body>
    <?php include APPPATH . 'Views/admin/includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="top-navbar" style="background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(16px); padding: 20px 30px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); display: flex; justify-content: space-between; align-items: center;">
            <div class="page-title">
                <h1 style="font-weight: 800; font-size: 22px; display: flex; align-items: center; gap: 12px; margin: 0;">
                    <span style="background: rgba(99, 102, 241, 0.15); color: #818cf8; width: 42px; height: 42px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid rgba(99, 102, 241, 0.3);">
                        <i class="fas fa-window-restore"></i>
                    </span>
                    System Popups Management
                </h1>
                <p style="color: #94a3b8; font-size: 13.5px; margin-top: 4px; margin-left: 54px; margin-bottom: 0;">Create, customize and control promotional or announcement popups across all user portals</p>
            </div>
            <div>
                <button onclick="openAddModal()" class="btn-primary-custom" style="width: auto; padding: 12px 22px; font-size: 14px;">
                    <i class="fas fa-plus-circle" style="font-size: 16px;"></i> Create New Popup
                </button>
            </div>
        </header>

        <div class="content-body" style="padding: 30px;">
                <?php if (!empty($msg)): ?>
                    <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.3); color: #34d399; padding: 14px 20px; border-radius: 14px; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; font-weight: 600; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.1);">
                        <i class="fas fa-check-circle" style="font-size: 18px;"></i> <?= htmlspecialchars($msg) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3); color: #fca5a5; padding: 14px 20px; border-radius: 14px; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; font-weight: 600; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.1);">
                        <i class="fas fa-exclamation-circle" style="font-size: 18px;"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($popups)): ?>
                    <div style="text-align: center; padding: 80px 20px; background: linear-gradient(145deg, rgba(30, 41, 59, 0.4) 0%, rgba(15, 23, 42, 0.6) 100%); border-radius: 24px; border: 1px dashed rgba(255, 255, 255, 0.12);">
                        <div style="background: rgba(99, 102, 241, 0.1); width: 80px; height: 80px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 20px; border: 1px solid rgba(99, 102, 241, 0.2);">
                            <i class="fas fa-window-restore" style="font-size: 36px; color: #818cf8;"></i>
                        </div>
                        <h3 style="color: #f8fafc; font-weight: 700; font-size: 20px;">No System Popups Found</h3>
                        <p style="color: #94a3b8; font-size: 14px; margin-top: 8px; max-width: 460px; margin-left: auto; margin-right: auto; line-height: 1.6;">Click the button above to launch popup announcements or promotional banners for Company Admins, Resellers, Customers or Hotspot Users.</p>
                        <button onclick="openAddModal()" class="btn-primary-custom" style="width: auto; margin: 24px auto 0; padding: 12px 24px;">
                            <i class="fas fa-plus-circle"></i> Add First Popup
                        </button>
                    </div>
                <?php else: ?>
                    <div class="popups-grid">
                        <?php foreach ($popups as $popup): ?>
                            <div class="popup-card">
                                <div class="popup-img-wrap">
                                    <?php 
                                        $cleanImgPath = ltrim($popup['image_path'], '/');
                                        $primaryUrl = base_url($cleanImgPath);
                                        $fallbackUrl = base_url('public/' . $cleanImgPath);
                                    ?>
                                    <img src="<?= $primaryUrl ?>?v=<?= time() ?>" alt="<?= htmlspecialchars($popup['title']) ?>" onerror="if(!this.dataset.retried){this.dataset.retried='1';this.src='<?= $fallbackUrl ?>?v=<?= time() ?>';}else{this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'400\' height=\'200\' viewBox=\'0 0 400 200\'><rect width=\'400\' height=\'200\' fill=\'%230f172a\'/><text x=\'50%25\' y=\'50%25\' dominant-baseline=\'middle\' text-anchor=\'middle\' fill=\'%2364748b\' font-family=\'sans-serif\' font-size=\'14\'>No Image Available</text></svg>';}">
                                </div>
                                <div class="popup-body">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 10px;">
                                        <div class="popup-title"><?= htmlspecialchars($popup['title']) ?></div>
                                        <span class="status-pill <?= $popup['status'] === 'active' ? 'active' : 'inactive' ?>">
                                            <i class="fas fa-circle" style="font-size: 7px;"></i> <?= ucfirst($popup['status']) ?>
                                        </span>
                                    </div>

                                    <?php if (!empty($popup['link_url'])): ?>
                                        <div class="popup-link">
                                            <i class="fas fa-external-link-alt" style="font-size: 11px;"></i>
                                            <a href="<?= htmlspecialchars($popup['link_url']) ?>" target="_blank" style="color: inherit; text-decoration: none; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars($popup['link_url']) ?></a>
                                        </div>
                                    <?php endif; ?>

                                    <div class="target-badges">
                                        <span class="target-badge <?= !empty($popup['target_company']) ? 'active' : '' ?>">
                                            <i class="fas fa-building"></i> Company
                                        </span>
                                        <span class="target-badge <?= !empty($popup['target_reseller']) ? 'active' : '' ?>">
                                            <i class="fas fa-user-tie"></i> Reseller
                                        </span>
                                        <span class="target-badge <?= !empty($popup['target_customer']) ? 'active' : '' ?>">
                                            <i class="fas fa-users"></i> Customer
                                        </span>
                                        <span class="target-badge <?= !empty($popup['target_hotspot']) ? 'active' : '' ?>">
                                            <i class="fas fa-wifi"></i> Hotspot
                                        </span>
                                    </div>

                                    <div class="popup-actions">
                                        <form method="POST" action="<?= base_url('admin/cms/popups') ?>" style="display: inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="popup_id" value="<?= $popup['id'] ?>">
                                            <button type="submit" class="btn-action">
                                                <i class="fas fa-power-off"></i> Toggle
                                            </button>
                                        </form>

                                            <button type="button" onclick='openEditModal(<?= htmlspecialchars(json_encode($popup), ENT_QUOTES, "UTF-8") ?>)' class="btn-action">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>

                                            <form method="POST" action="<?= base_url('admin/cms/popups') ?>" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this popup?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_popup">
                                                <input type="hidden" name="popup_id" value="<?= $popup['id'] ?>">
                                                <button type="submit" class="btn-action btn-danger-action" title="Delete Popup">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
    </main>

    <!-- Ultra Premium Glassmorphism Modal -->
    <div class="modal-backdrop" id="popupModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title" id="modalTitle">
                    <i class="fas fa-magic" style="color: #818cf8;"></i> Create Popup Banner
                </div>
                <button type="button" class="close-btn" onclick="closeModal()"><i class="fas fa-times"></i></button>
            </div>
            <form id="popupForm" method="POST" action="<?= base_url('admin/cms/popups') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="formAction" value="add_popup">
                <input type="hidden" name="popup_id" id="popupId" value="">

                <div class="form-group">
                    <label class="form-label"><i class="fas fa-heading" style="color: #818cf8;"></i> Popup Title *</label>
                    <input type="text" name="title" id="title" class="form-control" placeholder="e.g. 🚀 স্কুল, কলেজ ও মাদ্রাসা পরিচালনা সহজ" required>
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fas fa-image" style="color: #818cf8;"></i> Upload Banner Image <span id="imgReqMark" style="color: #ef4444;">*</span></label>
                    <div class="file-upload-box">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 28px; color: #818cf8; margin-bottom: 6px;"></i>
                        <div style="font-size: 13px; font-weight: 600; color: #e2e8f0;" id="fileNameDisplay">Click or Drag & Drop Image Here</div>
                        <div style="font-size: 11px; color: #64748b; margin-top: 4px;">Recommended resolution: 600x400px (Max: 5MB)</div>
                        <input type="file" name="image" id="image" accept="image/*" onchange="previewImage(this)">
                    </div>
                    <div class="preview-box" id="previewBox">
                        <img id="imagePreviewImg" src="" alt="Preview">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fas fa-link" style="color: #818cf8;"></i> Target Destination URL (Optional)</label>
                    <input type="url" name="link_url" id="link_url" class="form-control" placeholder="https://edu.nur-lab.com/">
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fas fa-users-cog" style="color: #818cf8;"></i> Target Audience Platforms</label>
                    <div class="checkbox-group">
                        <label class="checkbox-card">
                            <input type="checkbox" name="target_company" id="target_company" value="1"> Company Admins
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="target_reseller" id="target_reseller" value="1"> Resellers
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="target_customer" id="target_customer" value="1"> Customers
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="target_hotspot" id="target_hotspot" value="1"> Hotspot Users
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fas fa-toggle-on" style="color: #818cf8;"></i> Initial Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="active">Active (Visible immediately)</option>
                        <option value="inactive">Inactive (Hidden)</option>
                    </select>
                </div>

                <button type="submit" class="btn-primary-custom" id="submitBtn">
                    <i class="fas fa-paper-plane"></i> Save Popup Banner
                </button>
            </form>
        </div>
    </div>

    <script>
        function previewImage(input) {
            const fileNameDisplay = document.getElementById('fileNameDisplay');
            const previewBox = document.getElementById('previewBox');
            const previewImg = document.getElementById('imagePreviewImg');

            if (input.files && input.files[0]) {
                const file = input.files[0];
                fileNameDisplay.innerText = "Selected: " + file.name;
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.onerror = null;
                    previewImg.dataset.retried = '';
                    previewImg.src = e.target.result;
                    previewBox.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        }

        function openAddModal() {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus-circle" style="color: #818cf8;"></i> Create New Popup';
            document.getElementById('formAction').value = 'add_popup';
            document.getElementById('popupId').value = '';
            document.getElementById('title').value = '';
            document.getElementById('link_url').value = '';
            document.getElementById('target_company').checked = true;
            document.getElementById('target_reseller').checked = true;
            document.getElementById('target_customer').checked = true;
            document.getElementById('target_hotspot').checked = true;
            document.getElementById('status').value = 'active';
            document.getElementById('image').value = '';
            document.getElementById('image').required = true;
            document.getElementById('imgReqMark').style.display = 'inline';
            document.getElementById('fileNameDisplay').innerText = 'Click or Drag & Drop Image Here';
            document.getElementById('previewBox').style.display = 'none';
            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-paper-plane"></i> Save Popup Banner';
            document.getElementById('popupModal').style.display = 'flex';
        }

        function openEditModal(popup) {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit" style="color: #818cf8;"></i> Edit Popup Banner';
            document.getElementById('formAction').value = 'edit_popup';
            document.getElementById('popupId').value = popup.id;
            document.getElementById('title').value = popup.title || '';
            document.getElementById('link_url').value = popup.link_url || '';
            document.getElementById('target_company').checked = parseInt(popup.target_company) === 1;
            document.getElementById('target_reseller').checked = parseInt(popup.target_reseller) === 1;
            document.getElementById('target_customer').checked = parseInt(popup.target_customer) === 1;
            document.getElementById('target_hotspot').checked = parseInt(popup.target_hotspot) === 1;
            document.getElementById('status').value = popup.status || 'active';
            document.getElementById('image').value = '';
            document.getElementById('image').required = false;
            document.getElementById('imgReqMark').style.display = 'none';
            
            if (popup.image_path) {
                document.getElementById('fileNameDisplay').innerText = "Current Image Loaded (Click to change)";
                var cleanPath = popup.image_path.replace(/^\/+/, '');
                var baseUrl = '<?= base_url() ?>'.replace(/\/+$/, '');
                var primarySrc = baseUrl + '/' + cleanPath;
                var fallbackSrc = baseUrl + '/public/' + cleanPath;
                
                var img = document.getElementById('imagePreviewImg');
                img.onerror = function() {
                    if (!this.dataset.retried) {
                        this.dataset.retried = '1';
                        this.src = fallbackSrc + '?v=' + new Date().getTime();
                    } else {
                        this.onerror = null;
                    }
                };
                img.dataset.retried = '';
                img.src = primarySrc + '?v=' + new Date().getTime();
                document.getElementById('previewBox').style.display = 'block';
            } else {
                document.getElementById('fileNameDisplay').innerText = 'Click to select image';
                document.getElementById('previewBox').style.display = 'none';
            }

            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Update Popup Banner';
            document.getElementById('popupModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('popupModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('popupModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>

</html>
