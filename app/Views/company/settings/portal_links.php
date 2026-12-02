<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
} elseif (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
}

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../../index.php");
    }
    exit;
}

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (!class_exists('CSRF')) {
    if (file_exists($project_root . 'includes/csrf.php')) {
        require_once $project_root . 'includes/csrf.php';
    } elseif (file_exists($project_root . 'backup/includes/csrf.php')) {
        require_once $project_root . 'backup/includes/csrf.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

$success_msg = $_SESSION['success'] ?? "";
unset($_SESSION['success']);
$error_msg = "";

// Fetch current company data
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings_site = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings_site ? $settings_site['setting_value'] : 'NUR LAB ISP';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (class_exists('CSRF')) {
        CSRF::verifyPost();
    }
    
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $title = trim($_POST['title'] ?? '');
            $url = trim($_POST['url'] ?? '');
            $icon = trim($_POST['icon'] ?? 'fa-globe');
            
            if (empty($title) || empty($url)) {
                $error_msg = "Title and URL are required.";
            } else {
                $db->exec("INSERT INTO portal_links (company_id, title, url, icon) VALUES (?, ?, ?, ?)", [$company_id, $title, $url, $icon]);
                $_SESSION['success'] = "Custom link added successfully!";
                header("Location: " . (function_exists('base_url') ? base_url('company/settings/portal_links') : "portal_links.php"));
                exit;
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = intval($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $url = trim($_POST['url'] ?? '');
            $icon = trim($_POST['icon'] ?? 'fa-globe');
            
            if (empty($title) || empty($url)) {
                $error_msg = "Title and URL are required.";
            } else {
                $db->exec("UPDATE portal_links SET title = ?, url = ?, icon = ? WHERE id = ? AND company_id = ?", [$title, $url, $icon, $id, $company_id]);
                $_SESSION['success'] = "Custom link updated successfully!";
                header("Location: " . (function_exists('base_url') ? base_url('company/settings/portal_links') : "portal_links.php"));
                exit;
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = intval($_POST['id']);
            $db->exec("DELETE FROM portal_links WHERE id = ? AND company_id = ?", [$id, $company_id]);
            $_SESSION['success'] = "Custom link deleted successfully!";
            header("Location: " . (function_exists('base_url') ? base_url('company/settings/portal_links') : "portal_links.php"));
            exit;
        } elseif ($_POST['action'] === 'disable_global') {
            $link_id = intval($_POST['link_id']);
            $exists = $db->fetchOne("SELECT 1 FROM company_disabled_links WHERE company_id = ? AND link_id = ?", [$company_id, $link_id]);
            if (!$exists) {
                $db->exec("INSERT INTO company_disabled_links (company_id, link_id) VALUES (?, ?)", [$company_id, $link_id]);
            }
            $_SESSION['success'] = "Global link hidden for your customers.";
            header("Location: " . (function_exists('base_url') ? base_url('company/settings/portal_links') : "portal_links.php"));
            exit;
        } elseif ($_POST['action'] === 'enable_global') {
            $link_id = intval($_POST['link_id']);
            $db->exec("DELETE FROM company_disabled_links WHERE company_id = ? AND link_id = ?", [$company_id, $link_id]);
            $_SESSION['success'] = "Global link made visible to your customers.";
            header("Location: " . (function_exists('base_url') ? base_url('company/settings/portal_links') : "portal_links.php"));
            exit;
        }
    }
}

// Fetch all global links
$global_links = $db->fetchAll("SELECT * FROM portal_links WHERE company_id IS NULL ORDER BY id DESC");

// Fetch company-specific custom links
$custom_links = $db->fetchAll("SELECT * FROM portal_links WHERE company_id = ? ORDER BY id DESC", [$company_id]);

// Fetch disabled global link IDs
$disabled_rows = $db->fetchAll("SELECT link_id FROM company_disabled_links WHERE company_id = ?", [$company_id]);
$disabled_link_ids = array_column($disabled_rows, 'link_id');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Links | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/favicon.php')) {
        include __DIR__ . '/../../../includes/favicon.php';
    }
    ?>
    <style>
        .settings-card {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-color);
        }
        .input-field {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            color: var(--text-color);
            font-size: 14px;
        }
        .input-field:focus {
            border-color: var(--primary);
            outline: none;
        }
        .link-item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: rgba(255,255,255,0.02);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            margin-bottom: 12px;
        }
        .btn-action {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-action.danger {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            border: 1px solid rgba(239,68,68,0.2);
        }
        .btn-action.success {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            border: 1px solid rgba(16,185,129,0.2);
        }
        .btn-action.info {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            border: 1px solid rgba(99, 102, 241, 0.2);
        }
        .btn-add-custom {
            background: var(--primary);
            color: #ffffff;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (!file_exists($side_file)) {
        $side_file = $project_root . 'backup/company/includes/sidebar.php';
    }
    if (!file_exists($side_file)) {
        $side_file = __DIR__ . '/../../includes/sidebar.php';
    }
    if (file_exists($side_file)) {
        include $side_file;
    }
    ?>

    <main class="main-content">
        <header style="margin-bottom: 30px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700;">Portal Links Management 🔗</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Manage global website links and create custom portal links for your customer panel.</p>
            </div>
        </header>

        <?php if (!empty($success_msg)): ?>
            <div style="background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.3); color: #34d399; padding: 15px; border-radius: 12px; margin-bottom: 25px;">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_msg) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: #f87171; padding: 15px; border-radius: 12px; margin-bottom: 25px;">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_msg) ?>
            </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; align-items: start;">
            <!-- Custom Links Form & List -->
            <div>
                <div class="settings-card">
                    <h3 id="formHeader" style="margin: 0 0 20px 0; font-size: 18px; font-weight: 700; color: var(--text-color);"><i class="fas fa-plus"></i> Add Custom Link</h3>
                    <form action="<?= base_url('company/settings/portal_links') ?>" method="POST" id="customLinkForm">
                        <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="id" id="linkId" value="">
                        
                        <div class="form-group">
                            <label>Link Title</label>
                            <input type="text" name="title" id="linkTitle" class="input-field" placeholder="e.g. My FTP Server" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Website URL</label>
                            <input type="url" name="url" id="linkUrl" class="input-field" placeholder="e.g. http://10.10.10.10" required>
                        </div>

                        <div class="form-group">
                            <label>Icon Class (Optional)</label>
                            <input type="text" name="icon" id="linkIcon" class="input-field" placeholder="e.g. fa-play-circle, fa-hdd">
                        </div>

                        <div style="display: flex; gap: 10px;">
                            <button type="submit" id="submitBtn" class="btn-add-custom">Add Link</button>
                            <button type="button" id="cancelBtn" onclick="cancelEdit()" class="btn-add-custom" style="background: transparent; border: 1px solid var(--glass-border); color: var(--text-color); display: none;">Cancel</button>
                        </div>
                    </form>
                </div>

                <div class="settings-card">
                    <h3 style="margin: 0 0 20px 0; font-size: 18px; font-weight: 700; color: var(--text-color);"><i class="fas fa-folder-open"></i> Your Custom Links</h3>
                    <?php if (empty($custom_links)): ?>
                        <p style="color: var(--text-muted); font-size: 13px;">No custom links added yet.</p>
                    <?php else: ?>
                        <?php foreach ($custom_links as $link): ?>
                            <div class="link-item-row">
                                <div>
                                    <h4 style="margin: 0; font-size: 14px; font-weight: 700; color: var(--text-color);"><i class="fas <?= htmlspecialchars($link['icon'] ?: 'fa-globe') ?>"></i> <?= htmlspecialchars($link['title']) ?></h4>
                                    <span style="font-size: 11px; color: var(--text-muted); word-break: break-all;"><?= htmlspecialchars($link['url']) ?></span>
                                </div>
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn-action info" onclick="editLink(<?= htmlspecialchars(json_encode($link)) ?>)"><i class="fas fa-edit"></i> Edit</button>
                                    <form action="<?= base_url('company/settings/portal_links') ?>" method="POST" style="margin:0;">
                                        <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $link['id'] ?>">
                                        <button type="submit" class="btn-action danger" onclick="return confirm('Are you sure?')"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Global Links Toggle List -->
            <div class="settings-card">
                <h3 style="margin: 0 0 20px 0; font-size: 18px; font-weight: 700; color: var(--text-color);"><i class="fas fa-globe"></i> Global Links (Super Admin)</h3>
                <p style="font-size: 12px; color: var(--text-muted); line-height: 1.5; margin-bottom: 20px;">
                    These links are provided globally. You can toggle visibility for your specific customers.
                </p>

                <?php if (empty($global_links)): ?>
                    <p style="color: var(--text-muted); font-size: 13px;">No global links configured by super admin.</p>
                <?php else: ?>
                    <?php foreach ($global_links as $link): 
                        $is_disabled = in_array($link['id'], $disabled_link_ids);
                    ?>
                        <div class="link-item-row" style="opacity: <?= $is_disabled ? '0.6' : '1' ?>;">
                            <div>
                                <h4 style="margin: 0; font-size: 14px; font-weight: 700; color: var(--text-color);"><i class="fas <?= htmlspecialchars($link['icon'] ?: 'fa-globe') ?>"></i> <?= htmlspecialchars($link['title']) ?></h4>
                                <span style="font-size: 11px; color: var(--text-muted); word-break: break-all;"><?= htmlspecialchars($link['url']) ?></span>
                            </div>
                            
                            <form action="<?= base_url('company/settings/portal_links') ?>" method="POST" style="margin: 0;">
                                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                                <?php if ($is_disabled): ?>
                                    <input type="hidden" name="action" value="enable_global">
                                    <input type="hidden" name="link_id" value="<?= $link['id'] ?>">
                                    <button type="submit" class="btn-action success"><i class="fas fa-eye"></i> Show</button>
                                <?php else: ?>
                                    <input type="hidden" name="action" value="disable_global">
                                    <input type="hidden" name="link_id" value="<?= $link['id'] ?>">
                                    <button type="submit" class="btn-action danger"><i class="fas fa-eye-slash"></i> Hide</button>
                                <?php endif; ?>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        function editLink(link) {
            document.getElementById('formHeader').innerHTML = '<i class="fas fa-edit"></i> Edit Custom Link';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('linkId').value = link.id;
            document.getElementById('linkTitle').value = link.title;
            document.getElementById('linkUrl').value = link.url;
            document.getElementById('linkIcon').value = link.icon || 'fa-globe';
            document.getElementById('submitBtn').innerText = 'Update Link';
            document.getElementById('cancelBtn').style.display = 'inline-block';
            document.getElementById('customLinkForm').scrollIntoView({ behavior: 'smooth' });
        }

        function cancelEdit() {
            document.getElementById('formHeader').innerHTML = '<i class="fas fa-plus"></i> Add Custom Link';
            document.getElementById('formAction').value = 'add';
            document.getElementById('linkId').value = '';
            document.getElementById('linkTitle').value = '';
            document.getElementById('linkUrl').value = '';
            document.getElementById('linkIcon').value = '';
            document.getElementById('submitBtn').innerText = 'Add Link';
            document.getElementById('cancelBtn').style.display = 'none';
        }
    </script>
</body>

</html>