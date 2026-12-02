<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../index.php");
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
    if (file_exists($project_root . 'backup/includes/csrf.php')) {
        require_once $project_root . 'backup/includes/csrf.php';
    } elseif (file_exists(__DIR__ . '/../../includes/csrf.php')) {
        require_once __DIR__ . '/../../includes/csrf.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

$success_msg = $_SESSION['success'] ?? "";
unset($_SESSION['success']);
$error_msg = "";

$base_full_url = function_exists('base_url') ? base_url('') : '/';

// Directory check
$base_upload = $project_root . 'assets/uploads/documents/';
if (!is_dir($base_upload)) {
    @mkdir($base_upload, 0777, true);
}

// Handle Delete Request (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_document'])) {
    if (class_exists('CSRF')) {
        CSRF::verifyPost();
    }
    $doc_id = (int) ($_POST['delete_document'] ?? 0);
    $doc = $db->fetchOne("SELECT * FROM company_documents WHERE id = ? AND company_id = ?", [$doc_id, $company_id]);

    if ($doc) {
        $file_path = $project_root . $doc['file_path'];
        if (file_exists($file_path)) {
            @unlink($file_path);
        }
        $db->exec("DELETE FROM company_documents WHERE id = ?", [$doc_id]);
        $_SESSION['success'] = "Document deleted successfully!";
        header("Location: " . (function_exists('base_url') ? base_url('company/documents') : "index.php"));
        exit;
    } else {
        $error_msg = "Document not found or access denied.";
    }
}

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['document'])) {
    $file = $_FILES['document'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $upload_dir = $project_root . 'assets/uploads/documents/company_' . $company_id . '/';
        if (!is_dir($upload_dir)) {
            if (!@mkdir($upload_dir, 0777, true)) {
                $error_msg = "Failed to create upload directory. Check permissions.";
            }
        }

        if (empty($error_msg)) {
            $original_name = $file['name'];
            $file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'];

            if (!in_array($file_ext, $allowed_exts)) {
                $error_msg = "Only images (JPG, PNG, GIF, SVG, WEBP) are allowed.";
            } else {
                $new_filename = 'img_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                $destination = $upload_dir . $new_filename;
                $db_path = 'assets/uploads/documents/company_' . $company_id . '/' . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    try {
                        $db->exec(
                            "INSERT INTO company_documents (company_id, file_name, file_path, file_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)",
                            [$company_id, $original_name, $db_path, $file['type'], $file['size'], $_SESSION['username'] ?? 'Admin']
                        );
                        $_SESSION['success'] = "Image uploaded successfully!";
                        header("Location: " . (function_exists('base_url') ? base_url('company/documents') : "index.php"));
                        exit;
                    } catch (Exception $e) {
                        $error_msg = "Database error: " . $e->getMessage();
                        if (file_exists($destination)) {
                            @unlink($destination);
                        }
                    }
                } else {
                    $error_msg = "Failed to move uploaded file. Check directory permissions.";
                }
            }
        }
    } else {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
            UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
            UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.',
        ];
        $error_msg = $error_messages[$file['error']] ?? "Unknown upload error: " . $file['error'];
    }
}

// Fetch documents
$documents = $db->fetchAll("SELECT * FROM company_documents WHERE company_id = ? ORDER BY created_at DESC", [$company_id]);

// Branding
$settings_site = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings_site ? $settings_site['setting_value'] : 'NUR LAB ISP';

// Company Info for Sidebar
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documents | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/pwa_tags.php')) {
        include $project_root . 'backup/includes/pwa_tags.php';
    } elseif (file_exists(__DIR__ . '/../../includes/pwa_tags.php')) {
        include __DIR__ . '/../../includes/pwa_tags.php';
    }
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../includes/favicon.php')) {
        include __DIR__ . '/../../includes/favicon.php';
    }
    ?>
    <style>
        .doc-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .upload-section {
            background: rgba(59, 130, 246, 0.05);
            border: 1px dashed var(--primary);
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }

        .upload-section:hover {
            background: rgba(59, 130, 246, 0.08);
        }

        .doc-table {
            width: 100%;
            border-collapse: collapse;
        }

        .doc-table th,
        .doc-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--glass-border);
        }

        .doc-table th {
            color: var(--text-muted);
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .doc-icon {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .btn-action {
            padding: 8px;
            border-radius: 6px;
            color: white;
            text-decoration: none;
            font-size: 14px;
            margin-right: 5px;
            transition: opacity 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            cursor: pointer;
        }

        .btn-download {
            background: #3b82f6;
        }

        .btn-copy {
            background: #10b981;
        }

        .btn-delete {
            background: #ef4444;
        }

        .btn-action:hover {
            opacity: 0.8;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        /* Mobile Responsiveness */
        @media (max-width: 1024px) {
            .main-content {
                padding: 80px 15px 15px !important;
            }
        }

        @media (max-width: 768px) {
            header {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 15px;
                margin-bottom: 25px !important;
            }
            .header-actions {
                width: 100%;
            }
            .header-actions button {
                width: 100%;
                text-align: center;
            }
            #uploadForm div[style*="display: flex"] {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 10px !important;
            }
            #uploadForm button {
                width: 100%;
            }
            .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .doc-table th, .doc-table td {
                white-space: nowrap;
            }
            .btn-action {
                margin-bottom: 5px;
            }
        }
    </style>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (!file_exists($side_file)) {
        $side_file = $project_root . 'backup/company/includes/sidebar.php';
    }
    if (!file_exists($side_file)) {
        $side_file = __DIR__ . '/../includes/sidebar.php';
    }
    if (file_exists($side_file)) {
        include $side_file;
    }
    ?>

    <main class="main-content">
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700;">Company Gallery</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Upload and manage company images and assets.</p>
            </div>
            <div class="header-actions">
                <button onclick="document.getElementById('fileInput').click()" class="btn-primary"
                    style="background: var(--primary); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600;">
                    <i class="fas fa-upload"></i> Upload Image
                </button>
            </div>
        </header>

        <div class="content-body">
            <?php if ($success_msg): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_msg) ?></div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_msg) ?></div>
            <?php endif; ?>

            <form id="uploadForm" action="<?= base_url('company/documents') ?>" method="POST" enctype="multipart/form-data"
                style="background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; border: 1px dashed var(--glass-border); margin-bottom: 20px;">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <label style="display: block; margin-bottom: 15px; color: var(--text-muted); font-size: 14px;">Select
                    Image to Upload:</label>
                <div style="display: flex; gap: 15px; align-items: center;">
                    <input type="file" id="fileInput" name="document" accept="image/*" class="form-control"
                        style="flex: 1;">
                    <button type="submit" class="btn-primary" style="padding: 10px 25px; height: 45px;">
                        <i class="fas fa-upload"></i> Upload
                    </button>
                </div>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 10px;">Allowed: JPG, PNG, GIF, SVG,
                    WEBP. Max size: 40MB.</p>
            </form>

            <div class="doc-card">
                <?php if (empty($documents)): ?>
                    <div style="text-align: center; padding: 50px;">
                        <i class="fas fa-images fa-3x"
                            style="color: var(--text-muted); opacity: 0.3; margin-bottom: 20px;"></i>
                        <h3 style="color: var(--text-muted);">No images found</h3>
                        <p style="color: var(--text-muted); font-size: 14px;">Upload your first image to get started.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="doc-table">
                            <thead>
                                <tr>
                                    <th>Preview</th>
                                    <th>File Name</th>
                                    <th>Size</th>
                                    <th>Uploaded By</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($documents as $doc): ?>
                                    <tr>
                                        <td>
                                            <div
                                                style="width: 50px; height: 50px; border-radius: 6px; overflow: hidden; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border);">
                                                <img src="<?= base_url(htmlspecialchars($doc['file_path'])) ?>"
                                                    style="width: 100%; height: 100%; object-fit: cover;">
                                            </div>
                                        </td>
                                        <td>
                                            <div style="font-weight: 600; font-size: 14px;">
                                                <?= htmlspecialchars($doc['file_name'] ?? $doc['title'] ?? 'Document') ?>
                                            </div>
                                            <div style="font-size: 12px; color: var(--text-muted);">
                                                <?= htmlspecialchars($doc['file_type'] ?? '') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                            $size = $doc['file_size'] ?? 0;
                                            if ($size >= 1048576)
                                                $size = number_format($size / 1048576, 2) . ' MB';
                                            elseif ($size >= 1024)
                                                $size = number_format($size / 1024, 2) . ' KB';
                                            else
                                                $size = $size . ' bytes';
                                            echo $size;
                                            ?>
                                        </td>
                                        <td><?= htmlspecialchars($doc['uploaded_by'] ?? 'Admin') ?></td>
                                        <td><?= date('M d, Y', strtotime($doc['created_at'])) ?></td>
                                        <td>
                                            <a href="<?= base_url(htmlspecialchars($doc['file_path'])) ?>"
                                                download="<?= htmlspecialchars($doc['file_name'] ?? 'document') ?>"
                                                class="btn-action btn-download" title="Download">
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <button type="button" class="btn-action btn-copy" title="Copy Link"
                                                onclick="copyToClipboard('<?= base_url(htmlspecialchars($doc['file_path'])) ?>')">
                                                <i class="fas fa-link"></i>
                                            </button>
                                            <form action="<?= base_url('company/documents') ?>" method="POST" style="display:inline" onsubmit="return confirm('Are you sure you want to delete this image?');">
                                                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                                                <input type="hidden" name="delete_document" value="<?= htmlspecialchars($doc['id']) ?>">
                                                <button type="submit" class="btn-action btn-delete" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function () {
                const btn = event.currentTarget;
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i>';
                btn.style.background = '#059669';

                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                    btn.style.background = '#10b981';
                }, 2000);
            }, function (err) {
                console.error('Could not copy text: ', err);
                alert("Failed to copy link.");
            });
        }
    </script>
</body>

</html>