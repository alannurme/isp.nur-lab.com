<?php
// admin/staff.php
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

if (!function_exists('initializeSchema')) {
    if (file_exists($project_root . 'includes/schema.php')) {
        require_once $project_root . 'includes/schema.php';
    } elseif (file_exists($project_root . 'backup/includes/schema.php')) {
        require_once $project_root . 'backup/includes/schema.php';
    } elseif (file_exists(__DIR__ . '/../../includes/schema.php')) {
        require_once __DIR__ . '/../../includes/schema.php';
    }
}
if (function_exists('initializeSchema')) {
    initializeSchema();
}

$db = Database::getInstance();
$action = $_GET['action'] ?? 'list';
$edit_id = $_GET['edit'] ?? null;
$error = '';
$success = '';

// Check Role
$current_role = $_SESSION['admin_role'] ?? 'manager';
$current_username = $_SESSION['admin_username'] ?? '';
$is_super = ($current_role === 'superadmin' || $current_username === 'admin');

// Handle Deletion
if ($action === 'delete' && isset($_GET['id'])) {
    $del_id = $_GET['id'];
    $target_user = $db->fetchOne("SELECT * FROM admins WHERE id = ?", [$del_id]);

    if ($del_id == $_SESSION['admin_id']) {
        $error = "You cannot delete your own account.";
    } elseif ($target_user && ($target_user['role'] === 'superadmin' || $target_user['username'] === 'admin')) {
        $error = "You cannot delete a Super Admin account.";
    } else {
        try {
            $db->exec("DELETE FROM admins WHERE id = ?", [$del_id]);
            $success = "User deleted successfully!";
            $action = 'list';
        } catch (Exception $e) {
            $error = "Error deleting user: " . $e->getMessage();
        }
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $password = $_POST['password'];

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Edit Mode
        $id = $_POST['id'];
        try {
            if (!empty($password)) {
                $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                $db->exec("UPDATE admins SET username=?, email=?, role=?, password=? WHERE id=?", [$username, $email, $role, $hashed_pass, $id]);
            } else {
                $db->exec("UPDATE admins SET username=?, email=?, role=? WHERE id=?", [$username, $email, $role, $id]);
            }
            $success = "Admin user updated successfully!";
            $action = 'list';
        } catch (Exception $e) {
            $error = "Error updating user: " . $e->getMessage();
        }
    } else {
        // Add Mode
        if (empty($password)) {
            $error = "Password is required for new users.";
        } else {
            try {
                $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                $db->exec("INSERT INTO admins (username, password, email, role) VALUES (?, ?, ?, ?)", [$username, $hashed_pass, $email, $role]);
                $success = "Admin user created successfully!";
                $action = 'list';
            } catch (Exception $e) {
                $error = "Error creating user: " . $e->getMessage();
            }
        }
    }
}

// Fetch Data for Edit
$edit_data = null;
if ($edit_id) {
    $edit_data = $db->fetchOne("SELECT * FROM admins WHERE id = ?", [$edit_id]);
    $action = 'form';
}

// Fetch All Admins
$admins = $db->fetchAll("SELECT * FROM admins ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Users | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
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
        .table-scroll {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
            width: 100% !important;
        }
        @media (max-width: 768px) {
            .header-flex-wrapper {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 12px !important;
            }
            .add-admin-btn {
                width: 100% !important;
                text-align: center !important;
            }
        }
        @media (max-width: 480px) {
            .hide-xs {
                display: none;
            }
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

    <main class="main-content">
        <header style="margin-bottom: 24px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; color: #f8fafc; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-user-shield" style="color: #6366f1;"></i> System Staff Management
                </h2>
                <p style="color: var(--text-muted, #94a3b8); font-size: 14px; margin-top: 4px;">Manage Super Admin and Manager system accounts with precise access levels.</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div style="padding: 14px 18px; background: rgba(16, 185, 129, 0.12); color: #34d399; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(16, 185, 129, 0.25); display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars((string)($success ?? '')) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="padding: 14px 18px; background: rgba(239, 68, 68, 0.12); color: #fca5a5; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(239, 68, 68, 0.25); display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?= htmlspecialchars((string)($error ?? '')) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
            <section class="glass-card" style="background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px; padding: 24px; box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);">
                <div class="header-flex-wrapper" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                    <div>
                        <h3 style="font-size: 18px; font-weight: 600; color: #f8fafc; margin: 0;">Administrators List</h3>
                        <p style="font-size: 13px; color: #94a3b8; margin: 4px 0 0 0;">All registered admin users in the system</p>
                    </div>
                    <a href="<?= function_exists('base_url') ? base_url('admin/staff/add') : 'staff.php?action=add' ?>" class="add-admin-btn"
                        style="display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: #ffffff; padding: 10px 20px; border-radius: 10px; font-size: 14px; font-weight: 600; text-decoration: none; box-shadow: 0 4px 14px rgba(79, 70, 229, 0.4); transition: all 0.2s ease;">
                        <i class="fas fa-plus"></i> Add New Admin
                    </a>
                </div>

                <div class="table-scroll">
                    <table style="width: 100%; min-width: 650px; border-collapse: separate; border-spacing: 0;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                                <th style="padding: 12px 16px; text-align: left; font-size: 12px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; border-bottom: 1px solid rgba(255, 255, 255, 0.08);">Username</th>
                                <th style="padding: 12px 16px; text-align: left; font-size: 12px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; border-bottom: 1px solid rgba(255, 255, 255, 0.08);">Email</th>
                                <th style="padding: 12px 16px; text-align: left; font-size: 12px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; border-bottom: 1px solid rgba(255, 255, 255, 0.08);">Role</th>
                                <th class="hide-xs" style="padding: 12px 16px; text-align: left; font-size: 12px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; border-bottom: 1px solid rgba(255, 255, 255, 0.08);">Created At</th>
                                <th style="padding: 12px 16px; text-align: right; font-size: 12px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; border-bottom: 1px solid rgba(255, 255, 255, 0.08);">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($admins)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 32px; color: #94a3b8;">
                                        No admin users found.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($admins as $admin): ?>
                                    <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.05); transition: background 0.2s;">
                                        <td style="padding: 16px; font-weight: 600; color: #f8fafc; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <div style="width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #3b82f6 0%, #6366f1 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 14px;">
                                                    <?= strtoupper(substr($admin['username'] ?? 'A', 0, 1)) ?>
                                                </div>
                                                <span><?= htmlspecialchars((string)($admin['username'] ?? '')) ?></span>
                                            </div>
                                        </td>
                                        <td style="padding: 16px; color: #cbd5e1; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                                            <?= htmlspecialchars((string)($admin['email'] ?? '')) ?>
                                        </td>
                                        <td style="padding: 16px; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                                            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; background: <?= $admin['role'] === 'superadmin' ? 'rgba(99, 102, 241, 0.2)' : 'rgba(148, 163, 184, 0.15)' ?>; color: <?= $admin['role'] === 'superadmin' ? '#818cf8' : '#cbd5e1' ?>; border: 1px solid <?= $admin['role'] === 'superadmin' ? 'rgba(99, 102, 241, 0.3)' : 'rgba(148, 163, 184, 0.2)' ?>;">
                                                <i class="fas <?= $admin['role'] === 'superadmin' ? 'fa-crown' : 'fa-user-tag' ?>" style="font-size: 11px;"></i>
                                                <?= ucfirst($admin['role']) ?>
                                            </span>
                                        </td>
                                        <td class="hide-xs" style="padding: 16px; color: #94a3b8; border-bottom: 1px solid rgba(255, 255, 255, 0.05); font-size: 13px;">
                                            <?= $admin['created_at'] ? date('M d, Y', strtotime($admin['created_at'])) : 'N/A' ?>
                                        </td>
                                        <td style="padding: 16px; text-align: right; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                                            <?php
                                            $target_is_super = ($admin['role'] === 'superadmin' || $admin['username'] === 'admin');
                                            $can_edit = $is_super || ($admin['id'] == $_SESSION['admin_id']) || !$target_is_super;
                                            $can_delete = ($admin['id'] != $_SESSION['admin_id']) && ($is_super || !$target_is_super);
                                            ?>

                                            <div style="display: inline-flex; items-center; gap: 8px;">
                                                <?php if ($can_edit): ?>
                                                    <a href="staff.php?edit=<?= $admin['id'] ?>" title="Edit Admin"
                                                        style="width: 32px; height: 32px; border-radius: 8px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); color: #cbd5e1; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.2s;">
                                                        <i class="fas fa-edit" style="font-size: 13px;"></i>
                                                    </a>
                                                <?php endif; ?>

                                                <?php if ($can_delete): ?>
                                                    <a href="javascript:void(0)" title="Delete Admin"
                                                        onclick="confirmDelete(<?= $admin['id'] ?>, '<?= htmlspecialchars((string)($admin['username'] ?? '')) ?>')"
                                                        style="width: 32px; height: 32px; border-radius: 8px; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.2s;">
                                                        <i class="fas fa-trash-alt" style="font-size: 13px;"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php else: ?>
            <div class="glass-card" style="max-width: 650px; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px; padding: 28px; box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(99, 102, 241, 0.15); border: 1px solid rgba(99, 102, 241, 0.3); display: flex; align-items: center; justify-content: center; color: #818cf8;">
                        <i class="fas <?= $edit_data ? 'fa-user-edit' : 'fa-user-plus' ?>" style="font-size: 18px;"></i>
                    </div>
                    <div>
                        <h3 style="font-size: 18px; font-weight: 600; color: #f8fafc; margin: 0;">
                            <?= $edit_data ? 'Edit Administrator Account' : 'Create New Administrator' ?>
                        </h3>
                        <p style="font-size: 13px; color: #94a3b8; margin: 2px 0 0 0;">
                            <?= $edit_data ? 'Update details for staff user: ' . htmlspecialchars($edit_data['username']) : 'Fill details to add a new admin staff account.' ?>
                        </p>
                    </div>
                </div>

                <form action="staff.php" method="POST">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id" value="<?= htmlspecialchars($edit_data['id'] ?? '') ?>">
                    <?php endif; ?>

                    <div style="margin-bottom: 20px;">
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #cbd5e1; margin-bottom: 8px;">Username</label>
                        <input type="text" name="username" class="input-field"
                            value="<?= htmlspecialchars($edit_data['username'] ?? '') ?>" required
                            style="width: 100%; padding: 12px 16px; background: rgba(30, 41, 59, 0.6); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; color: #f8fafc; font-size: 14px; outline: none; transition: border-color 0.2s;">
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #cbd5e1; margin-bottom: 8px;">Email Address</label>
                        <input type="email" name="email" class="input-field"
                            value="<?= htmlspecialchars($edit_data['email'] ?? '') ?>" required
                            style="width: 100%; padding: 12px 16px; background: rgba(30, 41, 59, 0.6); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; color: #f8fafc; font-size: 14px; outline: none; transition: border-color 0.2s;">
                    </div>

                    <div style="margin-bottom: 20px;">
                        <?php if ($is_super): ?>
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #cbd5e1; margin-bottom: 8px;">Role Access</label>
                            <select name="role" class="input-field" style="width: 100%; padding: 12px 16px; background: #1e293b; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; color: #f8fafc; font-size: 14px; outline: none;">
                                <option value="manager" <?= ($edit_data['role'] ?? '') === 'manager' ? 'selected' : '' ?>>Manager</option>
                                <option value="superadmin" <?= ($edit_data['role'] ?? '') === 'superadmin' ? 'selected' : '' ?>>Super Admin</option>
                            </select>
                        <?php else: ?>
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #cbd5e1; margin-bottom: 8px;">Role Access</label>
                            <input type="text" class="input-field" value="Manager" readonly style="width: 100%; padding: 12px 16px; background: rgba(30, 41, 59, 0.4); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; color: #94a3b8; font-size: 14px; cursor: not-allowed;">
                            <input type="hidden" name="role" value="manager">
                        <?php endif; ?>
                    </div>

                    <div style="margin-bottom: 24px;">
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #cbd5e1; margin-bottom: 8px;">
                            Password <?= $edit_data ? '<span style="color: #94a3b8; font-weight: 400;">(Leave blank to keep current)</span>' : '' ?>
                        </label>
                        <input type="password" name="password" class="input-field" <?= $edit_data ? '' : 'required' ?>
                            style="width: 100%; padding: 12px 16px; background: rgba(30, 41, 59, 0.6); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; color: #f8fafc; font-size: 14px; outline: none;">
                    </div>

                    <div style="display: flex; gap: 12px; align-items: center;">
                        <button type="submit"
                            style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: #ffffff; padding: 12px 24px; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; box-shadow: 0 4px 14px rgba(79, 70, 229, 0.4); transition: all 0.2s;">
                            <i class="fas <?= $edit_data ? 'fa-save' : 'fa-plus-circle' ?>" style="margin-right: 6px;"></i>
                            <?= $edit_data ? 'Update User' : 'Create User' ?>
                        </button>
                        <a href="staff.php"
                            style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); color: #cbd5e1; padding: 12px 24px; border-radius: 10px; font-size: 14px; font-weight: 500; text-decoration: none; transition: all 0.2s;">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function confirmDelete(id, name) {
            if (confirm(`Are you sure you want to delete admin user "${name}"?`)) {
                window.location.href = `staff.php?action=delete&id=${id}`;
            }
        }

        // Instant Navigation Switch for Staff Page Links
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