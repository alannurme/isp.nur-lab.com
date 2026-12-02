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

$edit_abs_file = realpath(($base_root ?? ROOTPATH) . '/' . ($edit_file_rel ?? ''));
$current_page = 'file_manager.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project File Manager | Super Admin</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php 
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    }
    ?>
    <style>
        :root {
            --fm-bg: #090e1a;
            --fm-panel: #111827;
            --fm-border: rgba(255, 255, 255, 0.05);
            --fm-text: #9ca3af;
            --fm-btn-bg: rgba(255, 255, 255, 0.06);
            --fm-btn-hover: rgba(255, 255, 255, 0.1);
        }

        body {
            background-color: var(--fm-bg) !important;
            color: #f3f4f6 !important;
        }

        .fm-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .fm-title {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 20px;
            font-weight: 700;
            color: #f3f4f6;
        }

        .fm-title i {
            color: #3b82f6;
        }

        .btn-fm {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--fm-btn-bg);
            border: 1px solid var(--fm-border);
            color: #e5e7eb;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn-fm:hover {
            background: var(--fm-btn-hover);
        }

        .btn-lock {
            background: #dc2626;
            border-color: rgba(220, 38, 38, 0.2);
            color: white;
        }

        .btn-lock:hover {
            background: #b91c1c;
        }

        .fm-panel {
            background: var(--fm-panel);
            border: 1px solid var(--fm-border);
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.30);
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .breadcrumb-container {
            background: #1f2937;
            border: 1px solid var(--fm-border);
            border-radius: 8px;
            padding: 10px 16px;
            margin-bottom: 20px;
            font-size: 13.5px;
            color: #cbd5e1;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .breadcrumb-container a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 600;
        }

        .breadcrumb-container a:hover {
            text-decoration: underline;
        }

        .fm-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        .fm-table th, .fm-table td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid var(--fm-border);
        }

        .fm-table th {
            color: #9ca3af;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.01);
            text-transform: capitalize;
        }

        .fm-table tr:hover td {
            background: rgba(255, 255, 255, 0.02);
        }

        .item-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #e5e7eb;
            text-decoration: none;
            font-weight: 500;
        }

        .item-link:hover {
            color: #3b82f6;
        }

        .icon-folder {
            color: #f59e0b;
        }

        .icon-file {
            color: #3b82f6;
        }

        .btn-table-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--fm-btn-bg);
            border: 1px solid var(--fm-border);
            color: #e5e7eb;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-table-action:hover {
            background: var(--fm-btn-hover);
        }

        .btn-table-delete {
            background: #dc2626;
            color: white;
            border-color: rgba(220, 38, 38, 0.2);
        }

        .btn-table-delete:hover {
            background: #b91c1c;
        }

        /* Modal styling */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(5px);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: #111827;
            border: 1px solid var(--fm-border);
            border-radius: 12px;
            width: 90%;
            max-width: 480px;
            padding: 24px;
            box-shadow: 0 20px 45px rgba(0,0,0,0.5);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            font-size: 16px;
            font-weight: 700;
            margin: 0;
            color: #f3f4f6;
        }

        .modal-close {
            background: none;
            border: none;
            color: #9ca3af;
            font-size: 20px;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group label {
            font-size: 12.5px;
            font-weight: 600;
            color: #9ca3af;
        }

        .form-input {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--fm-border);
            padding: 10px 14px;
            border-radius: 8px;
            color: white;
            font-size: 13.5px;
            outline: none;
        }

        .form-input:focus {
            border-color: #3b82f6;
        }

        .editor-textarea {
            width: 100%;
            min-height: 480px;
            background: #090d16;
            border: 1px solid var(--fm-border);
            border-radius: 10px;
            color: #e2e8f0;
            font-family: 'Courier New', Courier, monospace;
            font-size: 14px;
            padding: 18px;
            outline: none;
            resize: vertical;
            line-height: 1.5;
        }

        .editor-textarea:focus {
            border-color: #3b82f6;
        }

        /* Lock Screen Styling */
        .lock-container {
            max-width: 400px;
            margin: 100px auto;
            background: var(--fm-panel);
            border: 1px solid var(--fm-border);
            border-radius: 16px;
            padding: 35px 30px;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
        }

        @keyframes bounce {
            from { transform: translateY(0); }
            to { transform: translateY(-10px); }
        }
    </style>
</head>

<body>
    <!-- Drag and Drop Overlay -->
    <div id="drag-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(9, 14, 26, 0.9); z-index: 9999; border: 4px dashed #3b82f6; align-items: center; justify-content: center; flex-direction: column; gap: 15px; color: white;">
        <i class="fas fa-cloud-upload-alt" style="font-size: 60px; color: #3b82f6; animation: bounce 1s infinite alternate; display: block;"></i>
        <h2 style="font-size: 24px; font-weight: 700; margin: 0;">Drop files to upload</h2>
        <p style="font-size: 14px; color: #9ca3af; margin: 0;">Uploading to: <strong style="color: #3b82f6;">/<?= htmlspecialchars($project_relative_dir ?: 'Root') ?></strong></p>
    </div>

    <!-- Uploading Overlay -->
    <div id="uploading-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(9, 14, 26, 0.85); z-index: 10000; align-items: center; justify-content: center; flex-direction: column; gap: 15px; color: white;">
        <i class="fas fa-spinner fa-spin" style="font-size: 50px; color: #3b82f6; display: block;"></i>
        <h3 style="font-size: 18px; font-weight: 600; margin: 0;" id="upload-status-text">Uploading file...</h3>
    </div>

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
        
        <?php if (!empty($is_locked)): ?>
            <!-- Lock Screen View -->
            <div class="lock-container">
                <div style="width: 60px; height: 60px; background: rgba(220, 38, 38, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; color: #dc2626; font-size: 24px;">
                    <i class="fas fa-lock"></i>
                </div>
                <h2 style="font-size: 20px; font-weight: 700; margin-bottom: 8px; color: white;">File Manager Locked</h2>
                <p style="font-size: 13px; color: var(--fm-text); margin-bottom: 25px;">Enter your admin account password to unlock the file manager.</p>
                
                <?php if (!empty($error_msg)): ?>
                    <div style="padding: 10px; background: rgba(239,68,68,0.1); color: #ef4444; border-radius: 8px; margin-bottom: 15px; font-size: 12.5px; border: 1px solid rgba(239,68,68,0.2);">
                        <?= htmlspecialchars($error_msg) ?>
                    </div>
                <?php endif; ?>

                <form action="<?= base_url('admin/file-manager') ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="unlock">
                    <div class="form-group" style="text-align: left; margin-bottom: 20px;">
                        <input type="password" name="unlock_password" class="form-input" placeholder="Password" style="border-radius:8px; text-align:center;" required autofocus>
                    </div>
                    <button type="submit" class="btn-fm" style="width: 100%; justify-content: center; background: #3b82f6; border: none; color: white; height: 42px;">Unlock Manager</button>
                </form>
            </div>
        <?php elseif (!empty($is_editing)): ?>
            <!-- Editor View -->
            <div class="fm-header">
                <div class="fm-title">
                    <i class="fas fa-edit"></i>
                    <span>Editing File: <?= htmlspecialchars(basename($edit_abs_file)) ?></span>
                </div>
                <div>
                    <a href="<?= base_url('admin/file-manager?dir=' . urlencode(dirname($edit_file_rel))) ?>" class="btn-fm"><i class="fas fa-arrow-left"></i> Cancel</a>
                </div>
            </div>

            <!-- Message Alerts -->
            <?php if (!empty($success_msg)): ?>
                <div style="padding: 12px 20px; background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2); font-weight:600; font-size:13.5px;">
                    <i class="fas fa-check-circle" style="margin-right:6px;"></i><?= htmlspecialchars($success_msg) ?>
                </div>
            <?php endif; ?>

            <div class="fm-panel">
                <div class="breadcrumb-container" style="margin-bottom: 20px;">
                    <a href="<?= base_url('admin/file-manager') ?>"><i class="fas fa-home"></i> root</a>
                    <?php
                    $parts = explode('/', str_replace('\\', '/', dirname($edit_file_rel)));
                    $path_accum = '';
                    foreach ($parts as $part) {
                        if (empty($part) || $part === '.') continue;
                        $path_accum .= $part . '/';
                        echo '<span>/</span>';
                        echo '<a href="' . base_url('admin/file-manager?dir=' . urlencode(rtrim($path_accum, '/'))) . '">' . htmlspecialchars($part) . '</a>';
                    }
                    echo '<span>/</span>';
                    echo '<strong style="color:white;">' . htmlspecialchars(basename($edit_abs_file)) . '</strong>';
                    ?>
                </div>

                <form action="<?= base_url('admin/file-manager') ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="edit_file">
                    <input type="hidden" name="file_path" value="<?= htmlspecialchars($edit_file_rel) ?>">
                    
                    <div style="margin-bottom: 15px; display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn-fm" style="background:#3b82f6; color:white; border:none;">Save Changes</button>
                    </div>

                    <textarea name="content" class="editor-textarea"><?= htmlspecialchars($edit_file_content) ?></textarea>
                </form>
            </div>
        <?php else: ?>
            <!-- Main File Manager View -->
            <div class="fm-header">
                <div class="fm-title">
                    <i class="fas fa-folder-open"></i>
                    <span>Project File Manager</span>
                </div>
                <div>
                    <a href="<?= base_url('admin/file-manager?lock=1') ?>" class="btn-fm btn-lock"><i class="fas fa-lock"></i> Lock Manager</a>
                </div>
            </div>

            <!-- Message Alerts -->
            <?php if (!empty($success_msg)): ?>
                <div style="padding: 12px 20px; background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2); font-weight:600; font-size:13.5px;">
                    <i class="fas fa-check-circle" style="margin-right:6px;"></i><?= htmlspecialchars($success_msg) ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($error_msg)): ?>
                <div style="padding: 12px 20px; background: rgba(239, 68, 68, 0.1); color: #ef4444; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2); font-weight:600; font-size:13.5px;">
                    <i class="fas fa-exclamation-circle" style="margin-right:6px;"></i><?= htmlspecialchars($error_msg) ?>
                </div>
            <?php endif; ?>

            <div class="fm-panel">
                
                <!-- Toolbar -->
                <div class="toolbar">
                    <div class="toolbar-group">
                        <button class="btn-fm" onclick="openCreateModal('file')"><i class="fas fa-file"></i> New File</button>
                        <button class="btn-fm" onclick="openCreateModal('folder')"><i class="fas fa-folder-plus"></i> New Folder</button>
                        <button class="btn-fm" onclick="openModal('uploadModal')"><i class="fas fa-cloud-upload-alt"></i> Upload File</button>
                    </div>
                    <div>
                        <a href="<?= base_url('admin/file-manager?dir=' . urlencode($project_relative_dir)) ?>" class="btn-fm"><i class="fas fa-sync-alt"></i> Refresh</a>
                    </div>
                </div>

                <!-- Breadcrumb -->
                <div class="breadcrumb-container">
                    <i class="fas fa-home"></i>
                    <a href="<?= base_url('admin/file-manager') ?>">Root</a>
                    <?php
                    if (!empty($project_relative_dir)) {
                        $parts = explode('/', str_replace('\\', '/', $project_relative_dir));
                        $path_accum = '';
                        foreach ($parts as $part) {
                            if (empty($part)) continue;
                            $path_accum .= $part . '/';
                            echo '<span>/</span>';
                            echo '<a href="' . base_url('admin/file-manager?dir=' . urlencode(rtrim($path_accum, '/'))) . '">' . htmlspecialchars($part) . '</a>';
                        }
                    }
                    ?>
                </div>

                <!-- Directories & Files Table List -->
                <div style="overflow-x:auto;">
                    <table class="fm-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th style="width:120px;">Size</th>
                                <th style="width:180px;">Last Modified</th>
                                <th style="width:180px; text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Parent Directory Option -->
                            <?php if (!empty($project_relative_dir)): ?>
                                <tr>
                                    <td colspan="4">
                                        <a href="<?= base_url('admin/file-manager?dir=' . urlencode(dirname($project_relative_dir) === '.' ? '' : dirname($project_relative_dir))) ?>" class="item-link" style="color:#3b82f6; font-weight:600;">
                                            <i class="fas fa-arrow-up icon-folder"></i> .. (Parent Directory)
                                        </a>
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <!-- Folders List -->
                            <?php foreach ($directories as $dir): ?>
                                <tr>
                                    <td>
                                        <a href="<?= base_url('admin/file-manager?dir=' . urlencode($dir['path'])) ?>" class="item-link">
                                            <i class="fas fa-folder icon-folder"></i> <?= htmlspecialchars($dir['name']) ?>
                                        </a>
                                    </td>
                                    <td>--</td>
                                    <td><?= $dir['modified'] ?></td>
                                    <td style="text-align:right; display:flex; justify-content:flex-end; gap:8px;">
                                        <a href="<?= base_url('admin/file-manager?dir=' . urlencode($dir['path'])) ?>" class="btn-fm btn-table-action"><i class="fas fa-folder-open"></i> Open</a>
                                        <form action="<?= base_url('admin/file-manager') ?>" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this folder? ALL contents will be deleted.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_item">
                                            <input type="hidden" name="item_path" value="<?= htmlspecialchars($dir['path']) ?>">
                                            <button type="submit" class="btn-table-action btn-table-delete"><i class="fas fa-trash-alt"></i> Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <!-- Files List -->
                            <?php foreach ($files as $file): ?>
                                <tr>
                                    <td>
                                        <a href="<?= base_url('admin/file-manager?edit=' . urlencode($file['path'])) ?>" class="item-link">
                                            <i class="fas fa-file-code icon-file"></i> <?= htmlspecialchars($file['name']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php
                                        if ($file['size'] >= 1048576) {
                                            echo round($file['size'] / 1048576, 2) . ' MB';
                                        } elseif ($file['size'] >= 1024) {
                                            echo round($file['size'] / 1024, 2) . ' KB';
                                        } else {
                                            echo $file['size'] . ' B';
                                        }
                                        ?>
                                    </td>
                                    <td><?= $file['modified'] ?></td>
                                    <td style="text-align:right; display:flex; justify-content:flex-end; gap:8px;">
                                        <a href="<?= base_url('admin/file-manager?edit=' . urlencode($file['path'])) ?>" class="btn-fm btn-table-action"><i class="fas fa-edit"></i> Edit</a>
                                        <form action="<?= base_url('admin/file-manager') ?>" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this file?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_item">
                                            <input type="hidden" name="item_path" value="<?= htmlspecialchars($file['path']) ?>">
                                            <button type="submit" class="btn-table-action btn-table-delete"><i class="fas fa-trash-alt"></i> Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <!-- Empty Directory Status -->
                            <?php if (empty($directories) && empty($files)): ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; padding: 40px; color: var(--fm-text);">
                                        <i class="fas fa-folder-open" style="font-size:30px; margin-bottom:12px; display:block; opacity:0.5;"></i>
                                        This directory is empty.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        <?php endif; ?>
    </main>

    <!-- Modal: Create New File/Folder -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="create-modal-title">Create New Item</h3>
                <button class="modal-close" onclick="closeModal('createModal')">&times;</button>
            </div>
            <form action="<?= base_url('admin/file-manager') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_item">
                <input type="hidden" name="item_type" id="create_item_type" value="file">
                <div class="form-group">
                    <label id="create-item-label">Item Name</label>
                    <input type="text" name="item_name" class="form-input" placeholder="e.g. script.php" required>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-fm btn-secondary" onclick="closeModal('createModal')">Cancel</button>
                    <button type="submit" class="btn-fm" style="background:#3b82f6; color:white; border:none;">Create</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Upload File -->
    <div id="uploadModal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Upload File</h3>
                <button class="modal-close" onclick="closeModal('uploadModal')">&times;</button>
            </div>
            <form action="<?= base_url('admin/file-manager') ?>" method="POST" enctype="multipart/form-data" id="uploadForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload_file">
                
                <!-- Drag and Drop Zone -->
                <div id="dropzone" style="border: 2px dashed #3b82f6; border-radius: 12px; background: rgba(255, 255, 255, 0.02); padding: 40px 20px; text-align: center; cursor: pointer; transition: all 0.2s ease; margin-bottom: 20px;">
                    <i class="fas fa-cloud-upload-alt" style="font-size: 36px; color: #3b82f6; margin-bottom: 12px; display: block;"></i>
                    <p style="margin: 0; font-size: 14px; font-weight: 600; color: #cbd5e1;">Drag & Drop your file here</p>
                    <p style="margin: 5px 0 0 0; font-size: 12.5px; color: var(--fm-text);">or click to browse files</p>
                    <input type="file" name="uploaded_file" id="uploaded_file" style="display: none;" required>
                </div>
                
                <div id="file-info" style="display: none; padding: 10px 14px; background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 8px; margin-bottom: 20px; font-size: 13px; color: #10b981; align-items: center; gap: 8px;">
                    <i class="fas fa-file"></i> <span id="file-name-display" style="font-weight: 600;"></span>
                </div>
                
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-fm btn-secondary" onclick="closeModal('uploadModal')">Cancel</button>
                    <button type="submit" class="btn-fm" style="background:#3b82f6; color:white; border:none;">Upload</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= base_url('assets/js/script.js') ?>"></script>
    <script>
        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        function openCreateModal(type) {
            document.getElementById('create_item_type').value = type;
            const title = document.getElementById('create-modal-title');
            const label = document.getElementById('create-item-label');
            const input = document.querySelector('#createModal input[name="item_name"]');
            
            if (type === 'folder') {
                title.textContent = 'Create New Folder';
                label.textContent = 'Folder Name';
                input.placeholder = 'e.g. assets';
            } else {
                title.textContent = 'Create New File';
                label.textContent = 'File Name';
                input.placeholder = 'e.g. script.php';
            }
            openModal('createModal');
        }

        // Close modal when clicking outside content
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }

        // Drag & Drop Functionality
        const dropzone = document.getElementById('dropzone');
        const fileInput = document.getElementById('uploaded_file');
        const fileInfo = document.getElementById('file-info');
        const fileNameDisplay = document.getElementById('file-name-display');

        if (dropzone) {
            // Click to browse
            dropzone.addEventListener('click', () => fileInput.click());

            // File selected via dialog
            fileInput.addEventListener('change', () => {
                if (fileInput.files.length > 0) {
                    showFileInfo(fileInput.files[0].name);
                }
            });

            // Hover states
            ['dragenter', 'dragover'].forEach(eventName => {
                dropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.style.background = 'rgba(99, 102, 241, 0.08)';
                    dropzone.style.borderColor = '#818cf8';
                }, false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                dropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.style.background = 'rgba(255, 255, 255, 0.02)';
                    dropzone.style.borderColor = '#3b82f6';
                }, false);
            });

            // Drop handler
            dropzone.addEventListener('drop', (e) => {
                const dt = e.dataTransfer;
                const files = dt.files;
                if (files.length > 0) {
                    fileInput.files = files;
                    showFileInfo(files[0].name);
                }
            });
        }

        function showFileInfo(name) {
            fileNameDisplay.textContent = name;
            fileInfo.style.display = 'flex';
        }

        // Global Drag & Drop Page Upload (only if manager is not locked)
        const isLocked = <?= json_encode($is_locked ?? false) ?>;
        if (!isLocked) {
            const dragOverlay = document.getElementById('drag-overlay');
            const uploadingOverlay = document.getElementById('uploading-overlay');
            const uploadStatusText = document.getElementById('upload-status-text');

            let dragCounter = 0;

            window.addEventListener('dragenter', (e) => {
                e.preventDefault();
                dragCounter++;
                if (dragCounter === 1) {
                    dragOverlay.style.display = 'flex';
                }
            });

            window.addEventListener('dragover', (e) => {
                e.preventDefault();
            });

            window.addEventListener('dragleave', (e) => {
                e.preventDefault();
                dragCounter--;
                if (dragCounter === 0) {
                    dragOverlay.style.display = 'none';
                }
            });

            window.addEventListener('drop', (e) => {
                e.preventDefault();
                dragCounter = 0;
                dragOverlay.style.display = 'none';

                const items = e.dataTransfer.items;
                if (items && items.length > 0) {
                    uploadItems(items);
                } else {
                    const files = e.dataTransfer.files;
                    if (files.length > 0) {
                        uploadFiles(files);
                    }
                }
            });

            async function uploadItems(items) {
                uploadingOverlay.style.display = 'flex';
                uploadStatusText.textContent = "Scanning files and folders...";

                const filesToUpload = [];

                // Helper to read entries recursively
                async function traverseFileTree(item, path = '') {
                    if (item.isFile) {
                        const file = await new Promise((resolve) => item.file(resolve));
                        filesToUpload.push({
                            file: file,
                            relativePath: path + file.name
                        });
                    } else if (item.isDirectory) {
                        const dirReader = item.createReader();
                        const entries = await new Promise((resolve) => {
                            dirReader.readEntries(resolve);
                        });
                        for (const entry of entries) {
                            await traverseFileTree(entry, path + item.name + '/');
                        }
                    }
                }

                // Process all dropped items
                for (let i = 0; i < items.length; i++) {
                    const item = items[i].webkitGetAsEntry();
                    if (item) {
                        await traverseFileTree(item);
                    }
                }

                if (filesToUpload.length === 0) {
                    uploadingOverlay.style.display = 'none';
                    return;
                }

                // Upload files sequentially
                let uploadedCount = 0;
                const totalCount = filesToUpload.length;

                for (const item of filesToUpload) {
                    uploadStatusText.textContent = `Uploading ${uploadedCount + 1}/${totalCount}: ${item.relativePath}...`;
                    
                    const formData = new FormData();
                    formData.append('action', 'upload_file');
                    formData.append('uploaded_file', item.file);
                    formData.append('relative_path', item.relativePath);
                    
                    const csrfToken = document.querySelector('input[name="<?= csrf_token() ?>"]')?.value || '';
                    formData.append('<?= csrf_token() ?>', csrfToken);

                    try {
                        await fetch(window.location.href, {
                            method: 'POST',
                            body: formData
                        });
                        uploadedCount++;
                    } catch (error) {
                        console.error("Upload error for " + item.relativePath, error);
                    }
                }

                window.location.reload();
            }

            function uploadFiles(files) {
                uploadingOverlay.style.display = 'flex';
                
                const formData = new FormData();
                formData.append('action', 'upload_file');
                formData.append('uploaded_file', files[0]);
                
                const csrfToken = document.querySelector('input[name="<?= csrf_token() ?>"]')?.value || '';
                formData.append('<?= csrf_token() ?>', csrfToken);

                uploadStatusText.textContent = "Uploading " + files[0].name + "...";

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(() => {
                    window.location.reload();
                })
                .catch(error => {
                    alert("Upload failed: " + error);
                    uploadingOverlay.style.display = 'none';
                });
            }
        }

        // Instant Navigation Switch for File Manager Page Links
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
