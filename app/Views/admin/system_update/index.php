<?php
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
}
if (file_exists($project_root . 'includes/db.php')) {
    require_once $project_root . 'includes/db.php';
}
if (file_exists($project_root . 'includes/csrf.php')) {
    require_once $project_root . 'includes/csrf.php';
}

$current_page = 'system_update.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Update | Super Admin</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php 
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    }
    ?>
    <style>
        .progress-container {
            display: none;
            margin-top: 25px;
            padding: 24px;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(59, 130, 246, 0.2);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        .progress-bar-wrapper {
            width: 100%;
            height: 24px;
            background: rgba(30, 41, 59, 0.7);
            border-radius: 12px;
            overflow: hidden;
            position: relative;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.5);
            border: 1px solid rgba(255,255,255,0.05);
        }
        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #2563eb, #60a5fa, #3b82f6);
            background-size: 40px 40px;
            background-image: linear-gradient(
                45deg,
                rgba(255, 255, 255, 0.15) 25%,
                transparent 25%,
                transparent 50%,
                rgba(255, 255, 255, 0.15) 50%,
                rgba(255, 255, 255, 0.15) 75%,
                transparent 75%,
                transparent
            );
            width: 0%;
            transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 12px;
            box-shadow: 0 0 12px rgba(59, 130, 246, 0.6);
            animation: progress-bar-stripes 1s linear infinite;
        }
        @keyframes progress-bar-stripes {
            from { background-position: 40px 0; }
            to { background-position: 0 0; }
        }
        .progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: #ffffff;
            font-weight: 800;
            font-size: 13px;
            text-shadow: 0 1px 3px rgba(0,0,0,0.8);
            letter-spacing: 0.5px;
        }
        .progress-status {
            margin-top: 15px;
            color: #94a3b8;
            font-size: 14px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 500;
        }
        .spinner {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255,255,255,0.1);
            border-radius: 50%;
            border-top-color: #60a5fa;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* File Manager Styles */
        .fm-container {
            margin-top: 40px;
            background: rgba(30, 41, 59, 0.4);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
        }
        .fm-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .fm-header h2 {
            margin: 0;
            font-size: 20px;
            color: #60a5fa;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .fm-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        .fm-btn:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }
        .fm-btn-danger {
            background: #dc2626;
        }
        .fm-btn-danger:hover {
            background: #b91c1c;
        }
        .fm-btn-secondary {
            background: rgba(255,255,255,0.08);
            color: #e2e8f0;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .fm-btn-secondary:hover {
            background: rgba(255,255,255,0.15);
        }
        .fm-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .fm-table th, .fm-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            font-size: 13px;
        }
        .fm-table th {
            color: #94a3b8;
            font-weight: 600;
            background: rgba(0,0,0,0.15);
        }
        .fm-table td {
            color: #e2e8f0;
        }
        .fm-table tr:hover td {
            background: rgba(255,255,255,0.02);
        }
        .fm-item-name {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            font-weight: 500;
        }
        .fm-item-name:hover {
            color: #60a5fa;
        }
        .fm-item-icon {
            font-size: 16px;
        }
        .fm-icon-folder { color: #f59e0b; }
        .fm-icon-file { color: #94a3b8; }
        .fm-icon-code { color: #3b82f6; }
        
        .fm-breadcrumbs {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 15px;
            background: rgba(0,0,0,0.2);
            padding: 10px 16px;
            border-radius: 8px;
        }
        .fm-breadcrumb-item {
            cursor: pointer;
        }
        .fm-breadcrumb-item:hover {
            color: #60a5fa;
        }
        
        /* Modal Styles */
        .fm-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 10000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(5px);
        }
        .fm-modal-content {
            background: #1e293b;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            padding: 24px;
            width: 90%;
            max-width: 800px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            display: flex;
            flex-direction: column;
            max-height: 90vh;
        }
        .fm-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .fm-modal-title {
            margin: 0;
            font-size: 18px;
            color: #ffffff;
            font-weight: 700;
        }
        .fm-modal-close {
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 20px;
            cursor: pointer;
        }
        .fm-modal-close:hover {
            color: #ffffff;
        }
        .fm-editor {
            width: 100%;
            height: 400px;
            background: #0f172a;
            color: #f8fafc;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 8px;
            padding: 15px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 14px;
            resize: none;
            line-height: 1.5;
            outline: none;
        }
        .fm-editor:focus {
            border-color: #3b82f6;
        }
        .fm-form-group {
            margin-bottom: 15px;
        }
        .fm-form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            color: #94a3b8;
            font-weight: 600;
        }
        .fm-actions-row {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        /* Custom scrollbar for file manager listing */
        .fm-scroll-container {
            max-height: 520px;
            overflow-y: auto;
            padding-right: 4px;
        }
        .fm-scroll-container::-webkit-scrollbar {
            width: 6px;
        }
        .fm-scroll-container::-webkit-scrollbar-track {
            background: rgba(30, 41, 59, 0.4);
            border-radius: 4px;
        }
        .fm-scroll-container::-webkit-scrollbar-thumb {
            background: rgba(59, 130, 246, 0.3);
            border-radius: 4px;
        }
        .fm-scroll-container::-webkit-scrollbar-thumb:hover {
            background: rgba(59, 130, 246, 0.5);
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
    <main class="main-content">
        <header class="page-header">
            <h1><i class="fas fa-sync-alt"></i> System Update</h1>
        </header>

        <div class="update-split-layout" style="display: flex; gap: 24px; align-items: flex-start; width: 100%; flex-wrap: wrap;">
            <!-- Left Side: File Manager -->
            <div class="fm-container" style="flex: 2; min-width: 480px; margin-top: 0;">
                <div class="fm-header">
                    <h2><i class="fas fa-folder-open"></i> Project File Manager</h2>
                    <div id="fmHeaderActions">
                        <?php if (!empty($fm_authenticated)): ?>
                            <button onclick="fmLogout()" class="fm-btn fm-btn-danger"><i class="fas fa-sign-out-alt"></i> Lock Manager</button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Auth Screen -->
                <div id="fmAuthScreen" style="display: <?= !empty($fm_authenticated) ? 'none' : 'block' ?>;">
                    <div style="max-width: 400px; margin: 40px auto; text-align: center;">
                        <p style="color: #94a3b8; font-size: 14px; margin-bottom: 20px;">
                            Enter the secure administrator file manager password to unlock access to edit, delete, and add project files.
                        </p>
                        <div class="fm-form-group">
                            <input type="password" id="fmAuthPassword" class="input-field" placeholder="Enter File Manager Password..." style="text-align: center;" autocomplete="new-password">
                        </div>
                        <button onclick="fmAuthenticate()" class="fm-btn" style="width: 100%; justify-content: center; margin-top: 10px;">
                            <i class="fas fa-unlock"></i> Unlock Manager
                        </button>
                        <p id="fmAuthError" style="color: #fca5a5; font-size: 13px; margin-top: 12px; display: none;"></p>
                    </div>
                </div>

                <!-- Main File Manager UI -->
                <div id="fmExplorerScreen" style="display: <?= !empty($fm_authenticated) ? 'block' : 'none' ?>;">
                    <!-- Actions Row -->
                    <div class="fm-actions-row">
                        <button onclick="fmShowCreateModal('file')" class="fm-btn fm-btn-secondary"><i class="fas fa-file-circle-plus"></i> New File</button>
                        <button onclick="fmShowCreateModal('dir')" class="fm-btn fm-btn-secondary"><i class="fas fa-folder-plus"></i> New Folder</button>
                        <button onclick="fmShowUploadModal()" class="fm-btn fm-btn-secondary"><i class="fas fa-upload"></i> Upload File</button>
                        <button onclick="fmLoadDirectory(currentFmPath)" class="fm-btn fm-btn-secondary" style="margin-left: auto;"><i class="fas fa-sync"></i> Refresh</button>
                    </div>

                    <!-- Breadcrumbs -->
                    <div class="fm-breadcrumbs" id="fmBreadcrumbs">
                        <!-- Populated by JS -->
                    </div>

                    <!-- Directory Listing Table -->
                    <div class="fm-scroll-container">
                        <table class="fm-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Size</th>
                                    <th>Last Modified</th>
                                    <th style="text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="fmDirectoryList">
                                <!-- Populated by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Side: Upload Update Package -->
            <div class="login-container" style="flex: 1; min-width: 300px; max-width: 450px; margin: 0; background: rgba(30, 41, 59, 0.5);">
                <?php if (!empty($success)): ?>
                    <div style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <div style="background: rgba(59, 130, 246, 0.1); border: 1px solid rgba(59, 130, 246, 0.2); padding: 20px; border-radius: 12px; margin-bottom: 25px;">
                    <h3 style="color: #60a5fa; margin-top: 0;"><i class="fas fa-sparkles"></i> Upload Update Package</h3>
                    <p style="color: #94a3b8; font-size: 13px; line-height: 1.6;">
                        Upload a <code>.zip</code> file containing the update files. The files will be automatically extracted and will overwrite any existing files in the project root.
                    </p>
                    <div style="margin-top: 15px; padding: 10px; background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; border-radius: 4px;">
                        <p style="color: #fca5a5; font-size: 12px; margin: 0;">
                            <strong><i class="fas fa-exclamation-triangle"></i> WARNING:</strong> Please make a full backup of your files and database before proceeding.
                        </p>
                    </div>
                </div>

                <form action="<?= base_url('admin/system-update') ?>" method="POST" enctype="multipart/form-data" id="updateForm" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="input-group">
                        <label style="font-weight: 600; font-size: 13px;">Select Update ZIP File</label>
                        <input type="file" name="update_zip" id="updateZip" class="input-field" accept=".zip" required>
                        <p style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">Only .zip files are allowed.</p>
                    </div>
                    <button type="submit" class="login-btn" id="submitBtn" style="width: 100%;">
                        <i class="fas fa-upload"></i> Start Update
                    </button>
                </form>

                <!-- Progress Bar Section -->
                <div class="progress-container" id="progressContainer">
                    <div class="progress-bar-wrapper">
                        <div class="progress-bar" id="progressBar"></div>
                        <span class="progress-text" id="progressText">0%</span>
                    </div>
                    <p class="progress-status" id="progressStatus">
                        <span class="spinner"></span>Uploading file...
                    </p>
                </div>
            </div>
        </div>

        <!-- Modals (Outside layout wrapper) -->
        <!-- Create File/Folder Modal -->
        <div class="fm-modal" id="fmCreateModal">
            <div class="fm-modal-content" style="max-width: 400px;">
                <div class="fm-modal-header">
                    <h3 class="fm-modal-title" id="fmCreateModalTitle">Create Item</h3>
                    <button class="fm-modal-close" onclick="fmCloseModal('fmCreateModal')">&times;</button>
                </div>
                <div class="fm-form-group">
                    <label id="fmCreateLabel">Item Name</label>
                    <input type="text" id="fmCreateName" class="input-field" placeholder="Enter name..." autocomplete="off">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 15px;">
                    <button onclick="fmCloseModal('fmCreateModal')" class="fm-btn fm-btn-secondary">Cancel</button>
                    <button onclick="fmCreateItemSubmit()" class="fm-btn">Create</button>
                </div>
            </div>
        </div>

        <!-- Upload File Modal -->
        <div class="fm-modal" id="fmUploadModal">
            <div class="fm-modal-content" style="max-width: 400px;">
                <div class="fm-modal-header">
                    <h3 class="fm-modal-title">Upload File</h3>
                    <button class="fm-modal-close" onclick="fmCloseModal('fmUploadModal')">&times;</button>
                </div>
                <div class="fm-form-group">
                    <label>Select File to Upload</label>
                    <input type="file" id="fmUploadFileInput" class="input-field">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 15px;">
                    <button onclick="fmCloseModal('fmUploadModal')" class="fm-btn fm-btn-secondary">Cancel</button>
                    <button onclick="fmUploadItemSubmit()" class="fm-btn">Upload</button>
                </div>
            </div>
        </div>

        <!-- Edit File Modal -->
        <div class="fm-modal" id="fmEditModal">
            <div class="fm-modal-content" style="max-width: 900px; width: 95%;">
                <div class="fm-modal-header">
                    <h3 class="fm-modal-title" id="fmEditTitle">Edit File</h3>
                    <button class="fm-modal-close" onclick="fmCloseModal('fmEditModal')">&times;</button>
                </div>
                <div style="flex-grow: 1; display: flex; flex-direction: column;">
                    <textarea class="fm-editor" id="fmFileEditor"></textarea>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 15px;">
                    <span id="fmEditStatus" style="color: #60a5fa; font-size: 13px; align-self: center; margin-right: auto; font-weight: 500;"></span>
                    <button onclick="fmCloseModal('fmEditModal')" class="fm-btn fm-btn-secondary">Cancel</button>
                    <button onclick="fmSaveFileSubmit()" class="fm-btn"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </div>
        </div>
    </main>

    <script>
        const form = document.getElementById('updateForm');
        const progressContainer = document.getElementById('progressContainer');
        const progressBar = document.getElementById('progressBar');
        const progressText = document.getElementById('progressText');
        const progressStatus = document.getElementById('progressStatus');
        const submitBtn = document.getElementById('submitBtn');
        const fileInput = document.getElementById('updateZip');

        const baseUrl = '<?= base_url('admin/system-update') ?>';

        form.addEventListener('submit', function(e) {
            e.preventDefault();

            if (!fileInput.files[0]) {
                alert('Please select a ZIP file first.');
                return;
            }

            if (!confirm('Are you sure you want to start the system update? Current files may be overwritten.')) {
                return;
            }

            // Show progress container
            progressContainer.style.display = 'block';
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';

            const formData = new FormData(form);
            const xhr = new XMLHttpRequest();
            let progressInterval = null;

            // Track upload progress
            xhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    const percentComplete = Math.round((e.loaded / e.total) * 100);
                    if (percentComplete < 100) {
                        updateProgress(Math.round(percentComplete * 0.4), 'Uploading update file: ' + percentComplete + '%');
                    } else {
                        updateProgress(40, 'Upload completed. Extracting package...');
                        startPollingExtraction();
                    }
                }
            });

            function startPollingExtraction() {
                if (progressInterval) return;
                progressInterval = setInterval(function() {
                    fetch(baseUrl + '?ajax=progress')
                    .then(res => res.text())
                    .then(percent => {
                        const pct = parseInt(percent) || 0;
                        if (pct > 0 && pct < 100) {
                            // Scale extraction progress from 40% to 95%
                            const scaledProgress = 40 + Math.round(pct * 0.55);
                            updateProgress(scaledProgress, 'Extracting and installing files: ' + pct + '%');
                        }
                    });
                }, 300);
            }

            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (progressInterval) clearInterval(progressInterval);
                    if (xhr.status === 200) {
                        // Parse response
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(xhr.responseText, 'text/html');
                        
                        // Check for success or error in response
                        const successMsg = doc.querySelector('div[style*="background: rgba(16, 185, 129"]');
                        const errorMsg = doc.querySelector('div[style*="background: rgba(239, 68, 68"]');

                        if (successMsg) {
                            updateProgress(100, 'Update completed successfully!');
                            // Avoid layout inception by reloading
                            setTimeout(() => {
                                window.location.href = baseUrl + '?success=1';
                            }, 1000);
                        } else if (errorMsg) {
                            updateProgress(0, 'Update failed!');
                            // Show error
                            const errorText = errorMsg.textContent;
                            alert(errorText);
                            progressContainer.style.display = 'none';
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fas fa-upload"></i> Start Update';
                        } else {
                            // Reload page to show result
                            window.location.reload();
                        }
                    } else {
                        updateProgress(0, 'Error: Server returned status ' + xhr.status);
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fas fa-upload"></i> Start Update';
                    }
                }
            };

            xhr.open('POST', baseUrl);
            xhr.send(formData);
        });

        function updateProgress(percent, status) {
            progressBar.style.width = percent + '%';
            progressText.textContent = percent + '%';
            progressStatus.innerHTML = '<span class="spinner"></span>' + status;
        }

        // File input change handler to show selected file
        fileInput.addEventListener('change', function() {
            if (this.files[0]) {
                const fileSize = (this.files[0].size / 1024 / 1024).toFixed(2);
                console.log('Selected file: ' + this.files[0].name + ' (' + fileSize + ' MB)');
            }
        });

        // File Manager Frontend Logic
        let currentFmPath = '';
        let createModalType = 'file';
        let currentEditingFile = '';

        function fmAuthenticate() {
            const password = document.getElementById('fmAuthPassword').value;
            const errorEl = document.getElementById('fmAuthError');
            errorEl.style.display = 'none';

            const formData = new FormData();
            formData.append('fm_auth_password', password);
            const csrfToken = document.querySelector('input[name="<?= csrf_token() ?>"]')?.value || '';
            formData.append('<?= csrf_token() ?>', csrfToken);

            fetch(baseUrl, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    errorEl.textContent = data.error || 'Authentication failed';
                    errorEl.style.display = 'block';
                }
            })
            .catch(() => {
                errorEl.textContent = 'Server error';
                errorEl.style.display = 'block';
            });
        }

        function fmLogout() {
            fetch(baseUrl + '?fm_action=logout')
            .then(() => location.reload());
        }

        function formatBytes(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function fmLoadDirectory(path) {
            currentFmPath = path;
            const listEl = document.getElementById('fmDirectoryList');
            listEl.innerHTML = '<tr><td colspan="4" style="text-align:center;color:#94a3b8;"><i class="fas fa-spinner fa-spin"></i> Loading files...</td></tr>';
            
            fetch(baseUrl + '?fm_action=list&path=' + encodeURIComponent(path))
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    listEl.innerHTML = `<tr><td colspan="4" style="text-align:center;color:#fca5a5;"><i class="fas fa-exclamation-circle"></i> ${data.error || 'Failed to load directory'}</td></tr>`;
                    return;
                }
                
                // Render Breadcrumbs
                const bcEl = document.getElementById('fmBreadcrumbs');
                bcEl.innerHTML = `<span class="fm-breadcrumb-item" onclick="fmLoadDirectory('')"><i class="fas fa-home"></i> Root</span>`;
                
                if (data.current_path) {
                    const parts = data.current_path.split('/');
                    let accumulated = '';
                    parts.forEach(part => {
                        if (!part) return;
                        accumulated += (accumulated ? '/' : '') + part;
                        const currentAccumulated = accumulated;
                        bcEl.innerHTML += ` <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.5;"></i> <span class="fm-breadcrumb-item" onclick="fmLoadDirectory('${currentAccumulated}')">${part}</span>`;
                    });
                }
                
                // Render Items
                if (data.items.length === 0) {
                    listEl.innerHTML = '<tr><td colspan="4" style="text-align:center;color:#94a3b8;">This folder is empty.</td></tr>';
                    return;
                }
                
                listEl.innerHTML = '';
                data.items.forEach(item => {
                    const iconClass = item.is_dir ? 'fa-folder fm-icon-folder' : (item.name.match(/\.(php|html|js|css|json)$/i) ? 'fa-code fm-icon-code' : 'fa-file fm-icon-file');
                    const sizeText = item.is_dir ? '--' : formatBytes(item.size);
                    const nameAction = item.is_dir ? `onclick="fmLoadDirectory('${item.path}')"` : `onclick="fmEditFile('${item.path}')"`;
                    
                    let actionButtons = '<div style="display:flex; gap:8px; justify-content:flex-end; align-items:center;">';
                    if (item.is_dir) {
                        actionButtons += `<button class="fm-btn fm-btn-secondary" style="padding:4px 8px;" onclick="fmLoadDirectory('${item.path}')"><i class="fas fa-folder-open"></i> Open</button>`;
                    } else {
                        actionButtons += `<button class="fm-btn fm-btn-secondary" style="padding:4px 8px;" onclick="fmEditFile('${item.path}')"><i class="fas fa-edit"></i> Edit</button>`;
                    }
                    actionButtons += `<button class="fm-btn fm-btn-danger" style="padding:4px 8px;background:#ef4444;" onclick="fmDeleteItem('${item.path}', ${item.is_dir})"><i class="fas fa-trash-alt"></i> Delete</button></div>`;
                    
                    listEl.innerHTML += `
                        <tr>
                            <td>
                                <div class="fm-item-name" ${nameAction}>
                                    <i class="fas ${iconClass} fm-item-icon"></i>
                                    <span>${item.name}</span>
                                </div>
                            </td>
                            <td>${sizeText}</td>
                            <td>${item.modified}</td>
                            <td style="text-align:right;">${actionButtons}</td>
                        </tr>
                    `;
                });
            });
        }

        function fmShowCreateModal(type) {
            createModalType = type;
            document.getElementById('fmCreateModalTitle').textContent = type === 'dir' ? 'Create New Folder' : 'Create New File';
            document.getElementById('fmCreateLabel').textContent = type === 'dir' ? 'Folder Name' : 'File Name';
            document.getElementById('fmCreateName').value = '';
            document.getElementById('fmCreateModal').style.display = 'flex';
        }

        function fmShowUploadModal() {
            document.getElementById('fmUploadFileInput').value = '';
            document.getElementById('fmUploadModal').style.display = 'flex';
        }

        function fmCloseModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        function fmCreateItemSubmit() {
            const name = document.getElementById('fmCreateName').value.trim();
            if (!name) return alert('Name is required');

            fetch(baseUrl + '?fm_action=create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    path: currentFmPath,
                    name: name,
                    type: createModalType
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    fmCloseModal('fmCreateModal');
                    fmLoadDirectory(currentFmPath);
                } else {
                    alert(data.error || 'Failed to create item');
                }
            });
        }

        function fmUploadItemSubmit() {
            const fileInput = document.getElementById('fmUploadFileInput');
            if (!fileInput.files[0]) return alert('Please select a file to upload');

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);
            formData.append('path', currentFmPath);

            fetch(baseUrl + '?fm_action=upload', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    fmCloseModal('fmUploadModal');
                    fmLoadDirectory(currentFmPath);
                } else {
                    alert(data.error || 'Failed to upload file');
                }
            });
        }

        function fmDeleteItem(path, isDir) {
            if (!confirm(`Are you sure you want to delete this ${isDir ? 'folder and all its contents' : 'file'}? This action is irreversible!`)) {
                return;
            }

            fetch(baseUrl + '?fm_action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ path: path })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    fmLoadDirectory(currentFmPath);
                } else {
                    alert(data.error || 'Failed to delete item');
                }
            });
        }

        function fmEditFile(path) {
            currentEditingFile = path;
            const editorEl = document.getElementById('fmFileEditor');
            const statusEl = document.getElementById('fmEditStatus');
            editorEl.value = 'Loading file content...';
            statusEl.textContent = 'Opening ' + path.split('/').pop();
            
            document.getElementById('fmEditTitle').textContent = 'Edit File: ' + path;
            document.getElementById('fmEditModal').style.display = 'flex';

            fetch(baseUrl + '?fm_action=read&file=' + encodeURIComponent(path))
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    editorEl.value = data.content;
                    statusEl.textContent = '';
                } else {
                    editorEl.value = 'Error loading file: ' + data.error;
                }
            });
        }

        function fmSaveFileSubmit() {
            const content = document.getElementById('fmFileEditor').value;
            const statusEl = document.getElementById('fmEditStatus');
            statusEl.textContent = 'Saving changes...';

            fetch(baseUrl + '?fm_action=save', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    file: currentEditingFile,
                    content: content
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    statusEl.textContent = 'File saved successfully!';
                    setTimeout(() => { statusEl.textContent = ''; }, 2000);
                } else {
                    statusEl.textContent = 'Save failed: ' + data.error;
                }
            });
        }

        // Auto load first directory if authenticated
        document.addEventListener('DOMContentLoaded', () => {
            if (document.getElementById('fmExplorerScreen') && document.getElementById('fmExplorerScreen').style.display === 'block') {
                fmLoadDirectory('');
            }
        });

        // Recursive Drag & Drop Directory & File Uploads
        let activeUploadsCount = 0;

        function traverseFileTree(item, path = '') {
            if (item.isFile) {
                item.file(file => {
                    uploadSingleFile(file, path);
                });
            } else if (item.isDirectory) {
                const dirReader = item.createReader();
                const readEntries = () => {
                    dirReader.readEntries(entries => {
                        if (entries.length > 0) {
                            entries.forEach(entry => {
                                traverseFileTree(entry, path + (path ? '/' : '') + item.name);
                            });
                            readEntries(); // Keep reading in case of paginated entries
                        }
                    });
                };
                readEntries();
            }
        }

        function uploadSingleFile(file, relSubpath) {
            activeUploadsCount++;
            showFmProgressToast();
            
            const formData = new FormData();
            formData.append('file', file);
            formData.append('path', currentFmPath);
            formData.append('rel_subpath', relSubpath);

            fetch(baseUrl + '?fm_action=upload', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                activeUploadsCount--;
                if (!data.success) {
                    console.error('Failed to upload file: ' + file.name, data.error);
                }
                if (activeUploadsCount === 0) {
                    hideFmProgressToast();
                    fmLoadDirectory(currentFmPath);
                } else {
                    showFmProgressToast();
                }
            })
            .catch(err => {
                activeUploadsCount--;
                console.error('Upload error: ', err);
                if (activeUploadsCount === 0) {
                    hideFmProgressToast();
                    fmLoadDirectory(currentFmPath);
                } else {
                    showFmProgressToast();
                }
            });
        }

        function showFmProgressToast() {
            let toast = document.getElementById('fmUploadToast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'fmUploadToast';
                toast.style.position = 'fixed';
                toast.style.bottom = '24px';
                toast.style.right = '24px';
                toast.style.background = '#2563eb';
                toast.style.color = '#fff';
                toast.style.padding = '12px 24px';
                toast.style.borderRadius = '10px';
                toast.style.boxShadow = '0 10px 25px rgba(0,0,0,0.5)';
                toast.style.zIndex = '999999';
                toast.style.fontWeight = '700';
                toast.style.fontSize = '13px';
                toast.style.display = 'flex';
                toast.style.alignItems = 'center';
                toast.style.gap = '10px';
                document.body.appendChild(toast);
            }
            toast.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Drag & Drop: Uploading ${activeUploadsCount} items...`;
            toast.style.display = 'flex';
        }

        function hideFmProgressToast() {
            const toast = document.getElementById('fmUploadToast');
            if (toast) {
                toast.innerHTML = `<i class="fas fa-check-circle" style="color:#10b981;"></i> Drag & Drop Upload Completed!`;
                setTimeout(() => {
                    toast.style.display = 'none';
                }, 2000);
            }
        }

        // Drag and Drop Event Listeners
        const fmContainer = document.querySelector('.fm-container');
        if (fmContainer) {
            ['dragenter', 'dragover'].forEach(eventName => {
                fmContainer.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    if (document.getElementById('fmExplorerScreen').style.display === 'block') {
                        fmContainer.style.border = '2px dashed #60a5fa';
                        fmContainer.style.background = 'rgba(59, 130, 246, 0.05)';
                    }
                }, false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                fmContainer.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    fmContainer.style.border = '1px solid rgba(255,255,255,0.08)';
                    fmContainer.style.background = 'rgba(30, 41, 59, 0.4)';
                }, false);
            });

            fmContainer.addEventListener('drop', (e) => {
                if (document.getElementById('fmExplorerScreen').style.display !== 'block') return;
                
                const items = e.dataTransfer.items;
                if (items) {
                    for (let i = 0; i < items.length; i++) {
                        const item = items[i].webkitGetAsEntry();
                        if (item) {
                            traverseFileTree(item);
                        }
                    }
                } else {
                    const files = e.dataTransfer.files;
                    for (let i = 0; i < files.length; i++) {
                        uploadSingleFile(files[i], '');
                    }
                }
            }, false);
        }

        // Instant Navigation Switch for System Update Page Links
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
