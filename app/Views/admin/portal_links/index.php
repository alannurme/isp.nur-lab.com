<?php
$base_dir = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
require_once $base_dir . 'includes/session_config.php';
require_once $base_dir . 'includes/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Portal Links | Super Admin</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php require_once $base_dir . 'includes/favicon.php'; ?>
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
            color: #f1f5f9;
        }
        .link-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .link-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        .link-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            border-radius: 20px;
            padding: 1.5px;
            background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            opacity: 0;
            transition: opacity 0.4s ease;
        }
        .link-card:hover::before {
            opacity: 1;
        }
        .link-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 40px rgba(99, 102, 241, 0.15);
            border-color: transparent;
        }
        .link-icon-container {
            width: 56px;
            height: 56px;
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid rgba(99, 102, 241, 0.2);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #a5b4fc;
            margin-bottom: 20px;
            transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
        }
        .link-card:hover .link-icon-container {
            background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
            color: #ffffff;
            transform: scale(1.05) rotate(5deg);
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
        .btn-edit {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            border: 1px solid rgba(99, 102, 241, 0.2);
            padding: 8px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            flex: 1;
        }
        .btn-edit:hover {
            background: var(--primary);
            color: white;
        }
        .btn-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
            padding: 8px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            flex: 1;
        }
        .btn-delete:hover {
            background: #ef4444;
            color: white;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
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

    <!-- Main Content -->
    <main class="main-content">
        <header class="page-header">
            <div>
                <h1>Global Portal Links 🔗</h1>
                <p>Manage useful websites/links displayed on all customer portals by default.</p>
            </div>
            <div>
                <button onclick="showAddForm()" class="btn-submit">
                    <i class="fas fa-plus"></i> Add Global Link
                </button>
            </div>
        </header>

        <?php if (!empty($msg)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($err)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($err) ?>
            </div>
        <?php endif; ?>

        <!-- Form Section (Hidden by Default) -->
        <div id="formSection" class="form-section" style="display: none;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 id="formTitle" style="color: #fff; margin: 0;">Add New Global Link</h3>
                <button onclick="hideForm()" style="background: none; border: none; color: var(--text-muted); font-size: 20px; cursor: pointer;">&times;</button>
            </div>
            <form action="<?= base_url('admin/portal-links') ?>" method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="linkId" value="">
                
                <div class="form-group">
                    <label>Link Title</label>
                    <input type="text" name="title" id="linkTitle" class="form-control" placeholder="e.g. FTP Server, Live TV" required>
                </div>
                
                <div class="form-group">
                    <label>Website URL</label>
                    <input type="url" name="url" id="linkUrl" class="form-control" placeholder="e.g. https://ftp.mynet.com" required>
                </div>

                <div class="form-group">
                    <label>FontAwesome Icon Class (Optional)</label>
                    <input type="text" name="icon" id="linkIcon" class="form-control" placeholder="e.g. fa-globe, fa-play, fa-server">
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn-submit" style="background: #10b981;">Save Link</button>
                    <button type="button" onclick="hideForm()" class="btn-submit" style="background: transparent; border: 1px solid var(--glass-border); color: #fff;">Cancel</button>
                </div>
            </form>
        </div>

        <!-- Links List Grid -->
        <div class="link-grid">
            <?php if (empty($links)): ?>
                <div style="grid-column: 1/-1; background: var(--card-bg); border: 1px dashed var(--glass-border); padding: 50px; text-align: center; border-radius: 16px; width: 100%;">
                    <i class="fas fa-link fa-3x" style="color: var(--text-muted); margin-bottom: 15px;"></i>
                    <h3 style="margin: 0; color: #fff;">No Global Links Configured</h3>
                    <p style="color: var(--text-muted); margin-top: 8px;">Click "Add Global Link" to set up useful portal links for customers.</p>
                </div>
            <?php else: ?>
                <?php foreach ($links as $link): ?>
                    <div class="link-card">
                        <div>
                            <div class="link-icon-container">
                                <i class="fas <?= htmlspecialchars($link['icon'] ?: 'fa-globe') ?>"></i>
                            </div>
                            <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #fff;"><?= htmlspecialchars($link['title']) ?></h3>
                            <a href="<?= htmlspecialchars($link['url']) ?>" target="_blank" style="font-size: 12px; color: var(--primary); text-decoration: none; word-break: break-all; display: block; margin-top: 5px;">
                                <?= htmlspecialchars($link['url']) ?>
                            </a>
                        </div>
                        
                        <div style="display: flex; gap: 10px; margin-top: 20px; border-top: 1px solid var(--glass-border); padding-top: 15px;">
                            <button onclick="editLink(<?= htmlspecialchars(json_encode($link)) ?>)" class="btn-edit">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <a href="<?= base_url('admin/portal-links?delete=' . $link['id']) ?>" onclick="return confirm('Are you sure you want to delete this global link?')" class="btn-delete">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <script src="<?= base_url('assets/js/script.js') ?>"></script>
    <script>
        function showAddForm() {
            document.getElementById('formSection').style.display = 'block';
            document.getElementById('formTitle').textContent = 'Add New Global Link';
            document.getElementById('formAction').value = 'add';
            document.getElementById('linkId').value = '';
            document.getElementById('linkTitle').value = '';
            document.getElementById('linkUrl').value = '';
            document.getElementById('linkIcon').value = 'fa-globe';
            document.getElementById('formSection').scrollIntoView({ behavior: 'smooth' });
        }

        function hideForm() {
            document.getElementById('formSection').style.display = 'none';
        }

        function editLink(link) {
            document.getElementById('formSection').style.display = 'block';
            document.getElementById('formTitle').textContent = 'Edit Global Link';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('linkId').value = link.id;
            document.getElementById('linkTitle').value = link.title;
            document.getElementById('linkUrl').value = link.url;
            document.getElementById('linkIcon').value = link.icon || 'fa-globe';
            document.getElementById('formSection').scrollIntoView({ behavior: 'smooth' });
        }

        // Instant Navigation Switch for Global Portal Links Page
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

