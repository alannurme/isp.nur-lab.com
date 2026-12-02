<?php
// admin/media_library.php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}

if (!isset($_SESSION['admin_logged_in'])) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
    }
    exit;
}

if (!class_exists('Database')) {
    if (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(ROOTPATH . 'includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (!class_exists('CSRF')) {
    if (file_exists($project_root . 'includes/csrf.php')) {
        require_once $project_root . 'includes/csrf.php';
    } elseif (file_exists($project_root . 'backup/includes/csrf.php')) {
        require_once $project_root . 'backup/includes/csrf.php';
    } elseif (file_exists(__DIR__ . '/../../includes/csrf.php')) {
        require_once __DIR__ . '/../../includes/csrf.php';
    }
}

$db = Database::getInstance();
$success = '';
$error = '';

$target_dir = FCPATH . 'uploads/';
$root_target_dir = ROOTPATH . 'uploads/';
if (!is_dir($target_dir)) {
    @mkdir($target_dir, 0755, true);
}
if (!is_dir($root_target_dir)) {
    @mkdir($root_target_dir, 0755, true);
}

// Handle File Uploads
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    CSRF::verifyPost();

    if ($_POST['action'] === 'upload_media') {
        if (isset($_FILES['media_files'])) {
            $uploaded_count = 0;
            $errors = [];
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif', 'pdf', 'zip', 'rar', 'mp4', 'mp3'];

            // Normalize files array for multiple uploads
            $files = $_FILES['media_files'];
            $file_count = is_array($files['name']) ? count($files['name']) : 1;

            for ($i = 0; $i < $file_count; $i++) {
                $name = is_array($files['name']) ? $files['name'][$i] : $files['name'];
                $tmp_name = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
                $error_code = is_array($files['error']) ? $files['error'][$i] : $files['error'];
                $size = is_array($files['size']) ? $files['size'][$i] : $files['size'];

                if ($error_code === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                if ($error_code !== UPLOAD_ERR_OK) {
                    $errors[] = "Error uploading {$name}: Code {$error_code}";
                    continue;
                }

                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed_extensions)) {
                    $errors[] = "File extension '.{$ext}' is not allowed for {$name}.";
                    continue;
                }

                // Sanitize filename to prevent directory traversal or security issues
                $clean_name = preg_replace("/[^a-zA-Z0-9\._-]/", "_", pathinfo($name, PATHINFO_FILENAME));
                $new_filename = 'media_' . time() . '_' . uniqid() . '_' . $clean_name . '.' . $ext;
                $dest_path = $target_dir . $new_filename;

                if (move_uploaded_file($tmp_name, $dest_path)) {
                    @copy($dest_path, $root_target_dir . $new_filename);
                    $uploaded_count++;
                } else {
                    $errors[] = "Failed to save {$name} to uploads folder.";
                }
            }

            if ($uploaded_count > 0) {
                $success = "Successfully uploaded {$uploaded_count} file(s).";
            }
            if (!empty($errors)) {
                $error = implode('<br>', $errors);
            }
        }
    }

    // Handle File Deletion
    if ($_POST['action'] === 'delete_media') {
        $rel_path = ltrim(str_replace(['\\', '..'], ['/', ''], $_POST['filepath'] ?? $_POST['filename'] ?? ''), '/');
        $filename = basename($rel_path);

        $possible_paths = array_unique([
            ROOTPATH . $rel_path,
            FCPATH . $rel_path,
            ROOTPATH . 'public/' . $rel_path,
            FCPATH . 'uploads/' . $filename,
            ROOTPATH . 'uploads/' . $filename,
            FCPATH . 'assets/' . $filename,
            ROOTPATH . 'assets/' . $filename,
            FCPATH . 'img/' . $filename,
            ROOTPATH . 'img/' . $filename
        ]);

        $deleted = false;
        foreach ($possible_paths as $fp) {
            if (file_exists($fp) && is_file($fp)) {
                if (@unlink($fp)) {
                    $deleted = true;
                }
            }
        }

        if ($deleted) {
            $success = "File '{$filename}' permanently deleted from folder.";
        } else {
            $error = "File not found or failed to delete from folder.";
        }
    }
}

// Recursively scan all project media directories (uploads, assets, img, public/uploads, public/assets, public/img)
$allowed_extensions = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif', 'pdf', 'zip', 'rar', 'mp4', 'mp3', 'ico'];
$media_map = [];

$scan_directory = function($dirPath, $urlPrefix = '') use (&$scan_directory, &$media_map, $allowed_extensions) {
    if (!is_dir($dirPath)) return;
    $items = @scandir($dirPath);
    if (!$items) return;

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $fullPath = $dirPath . '/' . $item;
        $relPath = trim($urlPrefix . '/' . $item, '/');

        if (is_dir($fullPath)) {
            if (in_array(strtolower($item), ['vendor', 'system', 'node_modules', 'writable', 'backup', 'tests', '.git', '.agents'])) continue;
            $scan_directory($fullPath, $relPath);
        } elseif (is_file($fullPath)) {
            $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed_extensions)) {
                $mtime = @filemtime($fullPath) ?: 0;
                $size = @filesize($fullPath) ?: 0;

                if (!isset($media_map[$relPath]) || $mtime > $media_map[$relPath]['date']) {
                    $media_map[$relPath] = [
                        'name' => $item,
                        'path' => $relPath,
                        'size' => $size,
                        'date' => $mtime,
                        'ext'  => $ext
                    ];
                }
            }
        }
    }
};

$search_dirs = [
    ['path' => FCPATH . 'uploads', 'prefix' => 'uploads'],
    ['path' => ROOTPATH . 'uploads', 'prefix' => 'uploads'],
    ['path' => FCPATH . 'assets', 'prefix' => 'assets'],
    ['path' => ROOTPATH . 'assets', 'prefix' => 'assets'],
    ['path' => FCPATH . 'img', 'prefix' => 'img'],
    ['path' => ROOTPATH . 'img', 'prefix' => 'img'],
    ['path' => FCPATH . 'public/uploads', 'prefix' => 'uploads'],
    ['path' => FCPATH . 'public/assets', 'prefix' => 'assets'],
    ['path' => FCPATH . 'public/img', 'prefix' => 'img']
];

foreach ($search_dirs as $sd) {
    $scan_directory($sd['path'], $sd['prefix']);
}

$media_files = array_values($media_map);
usort($media_files, function ($a, $b) {
    return $b['date'] - $a['date'];
});

// Format byte sizes helper
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(2, 10 * $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Media Library | Super Admin</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <?php
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    } elseif (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../includes/favicon.php')) {
        include __DIR__ . '/../../includes/favicon.php';
    }
    ?>
    <style>
        .cms-card {
            background: rgba(10, 15, 30, 0.85);
            padding: 30px;
            border-radius: 16px;
            border: 1px solid rgba(0, 240, 255, 0.2);
            margin-bottom: 30px;
            backdrop-filter: blur(20px);
            box-shadow: 0 0 20px rgba(0, 240, 255, 0.1), inset 0 0 15px rgba(217, 70, 239, 0.05);
            position: relative;
            overflow: hidden;
        }

        .cms-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, #00f0ff, #d946ef, #39ff14);
        }

        .upload-area {
            border: 2px dashed rgba(0, 240, 255, 0.4);
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            background: rgba(0, 240, 255, 0.03);
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .upload-area:hover {
            border-color: #00f0ff;
            background: rgba(0, 240, 255, 0.08);
            box-shadow: 0 0 15px rgba(0, 240, 255, 0.2);
        }

        .upload-area i {
            font-size: 40px;
            color: #00f0ff;
            margin-bottom: 15px;
            text-shadow: 0 0 10px rgba(0, 240, 255, 0.4);
        }

        .upload-area p {
            color: #94a3b8;
            margin: 5px 0;
            font-size: 14px;
        }

        .file-input {
            display: none;
        }

        /* Search Bar styling */
        .search-container {
            position: relative;
            margin-bottom: 25px;
        }

        .search-input {
            width: 100%;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 14px 20px 14px 45px;
            border-radius: 10px;
            color: white;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            border-color: #00f0ff;
            outline: none;
            box-shadow: 0 0 10px rgba(0, 240, 255, 0.2);
        }

        .search-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 16px;
        }

        /* Grid */
        .media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
        }

        .media-item {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .media-item:hover {
            transform: translateY(-5px);
            border-color: rgba(0, 240, 255, 0.5);
            box-shadow: 0 5px 20px rgba(0, 240, 255, 0.15);
        }

        .media-preview {
            width: 100%;
            height: 160px;
            background: rgba(10, 15, 30, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding: 10px;
        }

        .media-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: transform 0.3s ease;
        }

        .media-item:hover .media-preview img {
            transform: scale(1.05);
        }

        .media-icon {
            font-size: 48px;
            color: #64748b;
            text-shadow: 0 0 10px rgba(100, 116, 139, 0.2);
        }

        .media-details {
            padding: 12px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .media-name {
            font-size: 13px;
            font-weight: 600;
            color: #f1f5f9;
            margin-bottom: 6px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .media-meta {
            font-size: 11px;
            color: #94a3b8;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
        }

        .media-actions {
            margin-top: auto;
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 8px;
        }

        .btn-copy {
            background: rgba(0, 240, 255, 0.1);
            color: #00f0ff;
            border: 1px solid rgba(0, 240, 255, 0.2);
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s ease;
            text-align: center;
        }

        .btn-copy:hover {
            background: #00f0ff;
            color: #000;
            box-shadow: 0 0 10px rgba(0, 240, 255, 0.4);
        }

        .btn-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.2);
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-delete:hover {
            background: #ef4444;
            color: white;
            box-shadow: 0 0 10px rgba(239, 68, 68, 0.4);
        }

        /* Toast Alert */
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #0f172a;
            border-left: 4px solid #00f0ff;
            color: white;
            padding: 12px 24px;
            border-radius: 6px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
            z-index: 9999;
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .toast.show {
            transform: translateY(0);
            opacity: 1;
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
        $admin_sidebar_file = __DIR__ . '/includes/sidebar.php';
    }
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    }
    ?>

    <main class="main-content" style="padding: 40px 30px;">
        <header style="margin-bottom: 30px;">
            <h2 style="font-size: 28px; font-weight: 700; color: white;">Media Library</h2>
            <p style="color: #94a3b8; margin-top: 5px;">Upload, search, view, and delete media files used across the system pages.</p>
        </header>

        <?php if ($success): ?>
            <div style="padding: 15px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <i class="fas fa-check-circle" style="margin-right: 8px;"></i> <?= $success ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="padding: 15px; background: rgba(239, 68, 68, 0.1); color: #f87171; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);">
                <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <!-- Upload Card -->
        <div class="cms-card">
            <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 20px; color: white;">Upload Media Files</h3>
            <form action="" method="POST" enctype="multipart/form-data" id="uploadForm">
                <input type="hidden" name="action" value="upload_media">
                <?= CSRF::tokenField() ?>

                <div class="upload-area" onclick="document.getElementById('mediaFiles').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p style="font-weight: 600; color: #f1f5f9;">Drag and drop files here or click to browse</p>
                    <p style="font-size: 12px;">Allowed formats: Images (JPG, JPEG, PNG, WEBP, SVG, GIF), Documents (PDF, ZIP, RAR), Media (MP4, MP3)</p>
                    <input type="file" name="media_files[]" id="mediaFiles" class="file-input" multiple onchange="submitUpload()">
                </div>
            </form>
        </div>

        <!-- Media Grid Card -->
        <div class="cms-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                <h3 style="font-size: 18px; font-weight: 700; color: white; margin: 0;">All Media Items</h3>
                <span style="background: rgba(255, 255, 255, 0.05); color: #94a3b8; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                    Total: <?= count($media_files) ?> item(s)
                </span>
            </div>

            <!-- Search -->
            <div class="search-container">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="Search files by name..." onkeyup="filterMedia()">
            </div>

            <?php if (empty($media_files)): ?>
                <div style="text-align: center; padding: 50px 20px; color: #64748b;">
                    <i class="fas fa-images" style="font-size: 48px; margin-bottom: 15px; opacity: 0.3;"></i>
                    <p>No media files found in the uploads folder.</p>
                </div>
            <?php else: ?>
                <div class="media-grid" id="mediaGrid">
                    <?php foreach ($media_files as $file): ?>
                        <?php 
                        $is_img = in_array($file['ext'], ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif']);
                        ?>
                        <div class="media-item" data-name="<?= htmlspecialchars(strtolower($file['name'])) ?>">
                            <div class="media-preview">
                                <?php if ($is_img): ?>
                                    <img src="<?= base_url($file['path']) ?>?v=<?= $file['date'] ?>" data-rel-path="<?= htmlspecialchars($file['path']) ?>" alt="<?= htmlspecialchars($file['name']) ?>" loading="lazy" onerror="this.onerror=null; this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'150\' viewBox=\'0 0 200 150\'><rect width=\'200\' height=\'150\' fill=\'%230f172a\'/><path d=\'M75 50a15 15 0 1 0 0 30 15 15 0 0 0 0-30zm-35 65h120L125 65l-30 40-20-25-35 35z\' fill=\'%23334155\'/><text x=\'50%25\' y=\'85%25\' dominant-baseline=\'middle\' text-anchor=\'middle\' fill=\'%2394a3b8\' font-family=\'sans-serif\' font-size=\'10\'>Missing Image File</text></svg>';">
                                <?php else: ?>
                                    <?php
                                    $icon = 'fa-file';
                                    if ($file['ext'] === 'pdf') $icon = 'fa-file-pdf';
                                    elseif (in_array($file['ext'], ['zip', 'rar'])) $icon = 'fa-file-archive';
                                    elseif ($file['ext'] === 'mp4') $icon = 'fa-file-video';
                                    elseif ($file['ext'] === 'mp3') $icon = 'fa-file-audio';
                                    ?>
                                    <i class="fas <?= $icon ?> media-icon"></i>
                                <?php endif; ?>
                            </div>
                            <div class="media-details">
                                <div class="media-name" title="<?= htmlspecialchars($file['name']) ?>">
                                    <?= htmlspecialchars($file['name']) ?>
                                </div>
                                <div class="media-meta">
                                    <span><?= formatBytes($file['size']) ?></span>
                                    <span><?= date('M d, Y', $file['date']) ?></span>
                                </div>
                                <div class="media-actions">
                                    <button class="btn-copy" onclick="copyPath('<?= htmlspecialchars($file['path']) ?>')">
                                        <i class="fas fa-copy"></i> Copy Path
                                    </button>
                                    <form action="" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this media file permanently?')">
                                        <input type="hidden" name="action" value="delete_media">
                                        <input type="hidden" name="filename" value="<?= htmlspecialchars($file['name']) ?>">
                                        <input type="hidden" name="filepath" value="<?= htmlspecialchars($file['path']) ?>">
                                        <?= CSRF::tokenField() ?>
                                        <button type="submit" class="btn-delete" title="Delete Permanent">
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

    <!-- Toast message element -->
    <div id="toast" class="toast">Path copied to clipboard!</div>

    <script>
        function submitUpload() {
            const fileInput = document.getElementById('mediaFiles');
            if (fileInput.files.length > 0) {
                document.getElementById('uploadForm').submit();
            }
        }

        // Support Drag & Drop
        const uploadArea = document.querySelector('.upload-area');
        if (uploadArea) {
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                uploadArea.addEventListener(eventName, preventDefaults, false);
            });
            function preventDefaults (e) {
                e.preventDefault();
                e.stopPropagation();
            }

            ['dragenter', 'dragover'].forEach(eventName => {
                uploadArea.addEventListener(eventName, () => uploadArea.style.borderColor = '#00f0ff', false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                uploadArea.addEventListener(eventName, () => uploadArea.style.borderColor = 'rgba(0, 240, 255, 0.4)', false);
            });

            uploadArea.addEventListener('drop', handleDrop, false);

            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                const fileInput = document.getElementById('mediaFiles');
                fileInput.files = files;
                submitUpload();
            }
        }

        function filterMedia() {
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            const items = document.querySelectorAll('.media-item');
            
            items.forEach(item => {
                const name = item.getAttribute('data-name');
                if (name.includes(query)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        function copyPath(path) {
            // Copy the standard relative path used inside CMS input fields
            navigator.clipboard.writeText(path).then(() => {
                const toast = document.getElementById('toast');
                toast.classList.add('show');
                setTimeout(() => {
                    toast.classList.remove('show');
                }, 3000);
            }).catch(err => {
                console.error('Could not copy text: ', err);
            });
        }
    </script>
</body>
</html>
