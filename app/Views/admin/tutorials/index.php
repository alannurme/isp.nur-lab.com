<?php
// admin/tutorials/index.php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/="../../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/="../../../includes/session_config.php')) {
    require_once __DIR__ . '/="../../../includes/session_config.php';
}

if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['admin_id'])) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../index.php");
    }
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(APPPATH . '../includes/db.php')) {
        require_once APPPATH . '../includes/db.php';
    } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/db.php')) {
        require_once __DIR__ . '/../../../includes/db.php';
    }
}
if (!class_exists('CSRF')) {
    if (file_exists(APPPATH . '../includes/csrf.php')) {
        require_once APPPATH . '../includes/csrf.php';
    } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/csrf.php')) {
        require_once ROOTPATH . 'includes/csrf.php';
    }
}

$db = Database::getInstance();

// Auto-create table if not exists
try {
    $db->exec("CREATE TABLE IF NOT EXISTS tutorial_videos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        video_url TEXT NOT NULL,
        description TEXT DEFAULT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Add sort_order column if it doesn't exist
    $columns = $db->fetchAll("SHOW COLUMNS FROM tutorial_videos LIKE 'sort_order'");
    if (empty($columns)) {
        $db->exec("ALTER TABLE tutorial_videos ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER description;");
    }
} catch (Exception $e) {
    // Silent fail or handling if table exists
}

$current_page = 'tutorials.php';
$msg = '';
$err = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $title = trim($_POST['title']);
            $video_url = trim($_POST['video_url']);
            $description = trim($_POST['description'] ?? '');
            $sort_order = intval($_POST['sort_order'] ?? 0);

            if (empty($title) || empty($video_url)) {
                $err = 'Title and Video URL are required.';
            } else {
                $db->query("INSERT INTO tutorial_videos (title, video_url, description, sort_order) VALUES (?, ?, ?, ?)", [$title, $video_url, $description, $sort_order]);
                $msg = 'Video added successfully!';
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = intval($_POST['id']);
            $title = trim($_POST['title']);
            $video_url = trim($_POST['video_url']);
            $description = trim($_POST['description'] ?? '');
            $sort_order = intval($_POST['sort_order'] ?? 0);

            if (empty($title) || empty($video_url)) {
                $err = 'Title and Video URL are required.';
            } else {
                $db->query("UPDATE tutorial_videos SET title = ?, video_url = ?, description = ?, sort_order = ? WHERE id = ?", [$title, $video_url, $description, $sort_order, $id]);
                $msg = 'Video updated successfully!';
            }
        }
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $db->query("DELETE FROM tutorial_videos WHERE id = ?", [$id]);
    $msg = 'Video deleted successfully!';
}

// Fetch all videos
$videos = $db->fetchAll("SELECT * FROM tutorial_videos ORDER BY sort_order ASC, id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutorial Videos | Super Admin</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    } elseif (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/="../../../includes/favicon.php')) {
        include __DIR__ . '/../../../includes/favicon.php';
    }
    ?>
    <style>
        .form-section {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: white;
        }
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border-radius: 8px;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--glass-border);
            color: white;
            font-family: inherit;
            outline: none;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: var(--primary);
            background: rgba(255,255,255,0.08);
        }
        .btn-submit {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }
        .btn-submit:hover {
            background: var(--primary-hover);
        }
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 25px;
        }
        .video-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            overflow: hidden;
            transition: 0.3s;
        }
        .video-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
        }
        .video-thumbnail-placeholder {
            height: 180px;
            background: linear-gradient(135deg, rgba(59,130,246,0.1), rgba(6,182,212,0.1));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: var(--primary);
            border-bottom: 1px solid var(--glass-border);
        }
        .video-info {
            padding: 20px;
        }
        .video-title {
            font-size: 18px;
            font-weight: 700;
            color: white;
            margin-bottom: 8px;
        }
        .video-url-text {
            font-size: 12px;
            color: var(--text-muted);
            word-break: break-all;
            margin-bottom: 12px;
        }
        .video-desc {
            font-size: 14px;
            color: #94a3b8;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        .video-actions {
            display: flex;
            gap: 10px;
        }
        .btn-edit, .btn-delete {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-edit {
            background: rgba(59, 130, 246, 0.1);
            color: var(--primary);
            border: 1px solid rgba(59, 130, 246, 0.2);
        }
        .btn-edit:hover {
            background: var(--primary);
            color: white;
        }
        .btn-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        .btn-delete:hover {
            background: #ef4444;
            color: white;
        }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #10b981;
        }
        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #ef4444;
        }
        .video-iframe-preview {
            width: 100%;
            height: 180px;
            border: none;
            border-bottom: 1px solid var(--glass-border);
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
            <div>
                <h1>Tutorial Videos</h1>
                <p>Add, edit, or delete tutorial videos that will be displayed on the public guide/help page.</p>
            </div>
            <div>
                <button onclick="showAddForm()" class="btn-submit"><i class="fas fa-plus"></i> Add New Video</button>
            </div>
        </header>

        <?php if ($msg): ?>
            <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <?php if ($err): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <!-- Add/Edit Form Box -->
        <div class="form-section" id="formSection" style="display: none;">
            <h3 id="formTitle" style="color: white; margin-bottom: 20px;">Add New Tutorial Video</h3>
            <form action="tutorials.php" method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="videoId" value="">
                
                <div class="form-group">
                    <label for="title">Video Title</label>
                    <input type="text" name="title" id="videoTitle" class="form-control" placeholder="e.g. How to connect MikroTik Router" required>
                </div>
                
                <div class="form-group">
                    <label for="video_url">Video Embed URL or Direct Link (Supports YouTube Embed, Vimeo, etc.)</label>
                    <input type="text" name="video_url" id="videoUrl" class="form-control" placeholder="e.g. https://www.youtube.com/embed/dQw4w9WgXcQ or YouTube shared link" required>
                    <span style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 5px;">
                        Tip: Provide YouTube embed URL like <strong>https://www.youtube.com/embed/[VIDEO_ID]</strong>. Shared YouTube URLs will be auto-converted to embed format!
                    </span>
                </div>
                
                <div class="form-group">
                    <label for="description">Short Description (Optional)</label>
                    <textarea name="description" id="videoDesc" class="form-control" rows="3" placeholder="Explain what is covered in this tutorial video..."></textarea>
                </div>

                <div class="form-group">
                    <label for="sort_order">Sort Order / Serial Number (ছোট সংখ্যা আগে দেখাবে)</label>
                    <input type="number" name="sort_order" id="videoSortOrder" class="form-control" placeholder="e.g. 1" min="0" value="0" required>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn-submit">Save Video</button>
                    <button type="button" onclick="hideForm()" class="btn-delete" style="border: none;">Cancel</button>
                </div>
            </form>
        </div>

        <div class="video-grid">
            <?php if (empty($videos)): ?>
                <div class="form-section" style="grid-column: 1 / -1; text-align: center; padding: 50px;">
                    <i class="fas fa-video-slash" style="font-size: 48px; color: var(--text-muted); margin-bottom: 20px; display: block;"></i>
                    <p style="color: var(--text-muted);">No tutorial videos added yet. Click "Add New Video" to get started!</p>
                </div>
            <?php else: ?>
                <?php foreach ($videos as $video): 
                    // Attempt to parse YouTube URL and show preview
                    $embed_url = htmlspecialchars($video['video_url']);
                    if (strpos($embed_url, 'youtube.com/watch') !== false) {
                        parse_str(parse_url($embed_url, PHP_URL_QUERY), $query);
                        if (isset($query['v'])) {
                            $embed_url = "https://www.youtube.com/embed/" . $query['v'];
                        }
                    } elseif (strpos($embed_url, 'youtu.be/') !== false) {
                        $parts = explode('youtu.be/', $embed_url);
                        if (isset($parts[1])) {
                            $embed_url = "https://www.youtube.com/embed/" . explode('?', $parts[1])[0];
                        }
                    }
                ?>
                    <div class="video-card">
                        <div style="padding: 18px 20px; border-bottom: 1px solid var(--glass-border); text-align: center; background: rgba(255, 255, 255, 0.02); min-height: 85px; display: flex; align-items: center; justify-content: center;">
                            <h3 class="video-title" style="margin: 0; font-size: 16px; font-weight: 700; color: #fff; letter-spacing: 0.5px; display: inline-flex; align-items: center; justify-content: center; gap: 8px; flex-wrap: wrap; width: 100%;">
                                <span><?= htmlspecialchars($video['title']) ?></span>
                                <span style="font-size: 11px; font-weight: 600; padding: 3px 10px; border-radius: 20px; background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(6, 182, 212, 0.2)); border: 1px solid rgba(59, 130, 246, 0.3); color: var(--primary); display: inline-block;">
                                    Order: <?= htmlspecialchars($video['sort_order']) ?>
                                </span>
                            </h3>
                        </div>
                        <?php if (strpos($embed_url, 'embed') !== false || strpos($embed_url, 'player.vimeo') !== false): ?>
                            <iframe class="video-iframe-preview" src="<?= $embed_url ?>" allowfullscreen></iframe>
                        <?php else: ?>
                            <div class="video-thumbnail-placeholder">
                                <i class="fas fa-video"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="video-info">
                            <p class="video-url-text"><?= htmlspecialchars($video['video_url']) ?></p>
                            <p class="video-desc"><?= nl2br(htmlspecialchars($video['description'])) ?></p>
                            
                            <div class="video-actions">
                                <button onclick="editVideo(<?= htmlspecialchars(json_encode($video)) ?>)" class="btn-edit">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="<?= function_exists('base_url') ? base_url('admin/tutorials?delete=' . $video['id']) : 'tutorials.php?delete=' . $video['id'] ?>" class="btn-delete" onclick="return confirm('Are you sure you want to delete this video?')">
                                    <i class="fas fa-trash-alt"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <script src="../assets/js/script.js"></script>
    <script>
        function showAddForm() {
            document.getElementById('formSection').style.display = 'block';
            document.getElementById('formTitle').textContent = 'Add New Tutorial Video';
            document.getElementById('formAction').value = 'add';
            document.getElementById('videoId').value = '';
            document.getElementById('videoTitle').value = '';
            document.getElementById('videoUrl').value = '';
            document.getElementById('videoDesc').value = '';
            document.getElementById('videoSortOrder').value = '0';
            document.getElementById('formSection').scrollIntoView({ behavior: 'smooth' });
        }

        function hideForm() {
            document.getElementById('formSection').style.display = 'none';
        }

        function editVideo(video) {
            document.getElementById('formSection').style.display = 'block';
            document.getElementById('formTitle').textContent = 'Edit Tutorial Video';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('videoId').value = video.id;
            document.getElementById('videoTitle').value = video.title;
            document.getElementById('videoUrl').value = video.video_url;
            document.getElementById('videoDesc').value = video.description || '';
            document.getElementById('videoSortOrder').value = video.sort_order || '0';
            document.getElementById('formSection').scrollIntoView({ behavior: 'smooth' });
        }
    </script>
</body>
</html>
