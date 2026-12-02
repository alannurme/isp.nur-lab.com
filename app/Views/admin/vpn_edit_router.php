<?php
// admin/vpn_edit_router.php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(ROOTPATH . 'includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

$db = Database::getInstance()->getPdo();
$active_page = 'vpn_routers';
$header_title = 'Edit Router';
$header_subtitle = 'Update Mikrotik server details';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if (!isset($_SESSION['admin_logged_in'])) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
    }
    exit;
}

$router_id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$router = null;
if ($router_id > 0) {
    $stmt = $db->prepare("SELECT * FROM vpn_routers WHERE id = ?");
    $stmt->execute([$router_id]);
    $router = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$router) {
    header("Location: " . (function_exists('base_url') ? base_url('admin/vpn/routers') : 'vpn_routers.php'));
    exit;
}

$settings_rows = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($header_title) ? htmlspecialchars($header_title) : "VPN Management" ?> | <?= htmlspecialchars($settings['site_name'] ?? 'NUR LAB ISP') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css?v=2.0') : '../assets/css/dashboard.css?v=2.0' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (!empty($settings['favicon_path'])): ?>
        <link rel="icon" type="image/png" href="<?= function_exists('base_url') ? base_url($settings['favicon_path']) : '../' . htmlspecialchars($settings['favicon_path']) ?>?v=<?= time() ?>">
    <?php endif; ?>
</head>
<body>
    <?php 
    $admin_sidebar_file = APPPATH . 'Views/admin/includes/sidebar.php';
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    } elseif (file_exists(__DIR__ . '/includes/sidebar.php')) {
        include __DIR__ . '/includes/sidebar.php';
    }
    ?>
    <main class="main-content">
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?= $header_title ?? 'VPN Management' ?></h2>
                <p style="color: var(--text-muted); font-size: 14px;"><?= $header_subtitle ?? '' ?></p>
            </div>
            
            <a href="<?= function_exists('base_url') ? base_url('admin/system-settings') : 'settings.php?tab=profile' ?>" style="margin-left: auto; display: flex; gap: 16px; align-items: center; text-decoration: none; color: inherit; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                <div style="text-align: right;">
                    <p style="font-weight: 600; font-size: 14px;">
                        <?= $_SESSION['admin_username'] ?? 'Super Admin' ?>
                    </p>
                    <p style="color: var(--text-muted); font-size: 12px;">
                        <?= $_SESSION['admin_email'] ?? 'admin@nurlab.isp' ?>
                    </p>
                </div>
                <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(99, 102, 241, 0.1); display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">
                    <i class="fas fa-user-shield" style="color: var(--primary);"></i>
                </div>
            </a>
        </header>
        
        <div style="margin-top: 24px; max-width: 650px;">
            <div class="vpn-form-card" style="background: linear-gradient(135deg, rgba(15,23,42,0.95), rgba(30,41,59,0.9)); border: 1px solid rgba(99,102,241,0.25); border-radius: 16px; padding: 28px; box-shadow: 0 20px 40px rgba(0,0,0,0.4);">
                <?php 
                $is_vps = (($router['vpn_type'] ?? '') === 'vps');
                ?>
                <div class="vpn-form-title" style="color: #fff; font-size: 20px; font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas <?= $is_vps ? 'fa-server' : 'fa-network-wired' ?>" style="color: <?= $is_vps ? '#0ea5e9' : '#6366f1' ?>;"></i> 
                    <?= $is_vps ? 'Edit VPS (Linux Server)' : 'Edit Router (MikroTik)' ?>
                </div>
                
                <form action="<?= function_exists('base_url') ? base_url('vpn/api/manage_router.php?action=edit') : '../vpn/api/manage_router.php?action=edit' ?>" method="POST">
                    <input type="hidden" name="id" value="<?= $router['id'] ?>">
                    
                    <div class="vpn-input-group" style="margin-bottom: 18px;">
                        <label class="vpn-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;"><?= $is_vps ? 'VPS Server Name' : 'Router Name' ?></label>
                        <input type="text" name="name" class="vpn-input" value="<?= htmlspecialchars($router['name']) ?>" placeholder="<?= $is_vps ? 'e.g. US Cloud VPS 1' : 'e.g. Core Mikrotik' ?>" style="width: 100%; height: 44px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: #fff; padding: 0 14px; font-size: 14px; outline: none; transition: border-color 0.2s;" required>
                    </div>
                    
                    <div class="vpn-input-group" style="margin-bottom: 18px;">
                        <label class="vpn-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;"><?= $is_vps ? 'Public IP Address / Domain' : 'IP Address' ?></label>
                        <input type="text" name="ip_address" class="vpn-input" value="<?= htmlspecialchars($router['ip_address']) ?>" placeholder="e.g. 103.x.x.x" style="width: 100%; height: 44px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: #fff; padding: 0 14px; font-size: 14px; outline: none; transition: border-color 0.2s;" required>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px;">
                        <div class="vpn-input-group">
                            <label class="vpn-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;"><?= $is_vps ? 'SSH / Management Username' : 'API Username' ?></label>
                            <input type="text" name="username" class="vpn-input" value="<?= htmlspecialchars($router['username']) ?>" style="width: 100%; height: 44px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: #fff; padding: 0 14px; font-size: 14px; outline: none; transition: border-color 0.2s;" required>
                        </div>
                        <div class="vpn-input-group">
                            <label class="vpn-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;"><?= $is_vps ? 'SSH Password / API Secret' : 'API Password' ?></label>
                            <div style="position: relative;">
                                <input type="password" id="router_password" name="password" class="vpn-input" value="<?= htmlspecialchars($router['password'] ?? '') ?>" placeholder="<?= $is_vps ? 'Enter SSH Password' : 'Enter API Password' ?>" style="width: 100%; height: 44px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: #fff; padding: 0 40px 0 14px; font-size: 14px; outline: none; transition: border-color 0.2s;">
                                <i class="fas fa-eye" onclick="togglePasswordVisibility('router_password', this)" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; cursor: pointer;"></i>
                            </div>
                        </div>
                    </div>

                    <div class="vpn-input-group" style="margin-bottom: 18px;">
                        <label class="vpn-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;"><?= $is_vps ? 'SSH Port' : 'API Port' ?></label>
                        <input type="number" name="api_port" class="vpn-input" value="<?= htmlspecialchars($router['api_port']) ?>" style="width: 100%; height: 44px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: #fff; padding: 0 14px; font-size: 14px; outline: none; transition: border-color 0.2s;" required>
                    </div>
                    
                    <?php if (!$is_vps): ?>
                    <div class="vpn-input-group" style="margin-bottom: 18px;">
                        <label class="vpn-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;">WireGuard Public Key <span style="color: #64748b; font-weight: normal;">(Auto-synced from Router API)</span></label>
                        <input type="text" name="wireguard_public_key" class="vpn-input" value="<?= htmlspecialchars($router['wireguard_public_key'] ?? '') ?>" placeholder="Auto-filled from MikroTik WireGuard interface" style="width: 100%; height: 44px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: #a78bfa; padding: 0 14px; font-size: 13px; font-family: monospace; outline: none; transition: border-color 0.2s;">
                    </div>
                    <?php endif; ?>

                    <div style="display: flex; gap: 12px; align-items: center;">
                        <button type="submit" class="vpn-btn vpn-btn-primary" style="height: 44px; padding: 0 24px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, <?= $is_vps ? '#0ea5e9, #0284c7' : '#6366f1, #4f46e5' ?>); border: none; border-radius: 10px; color: white; cursor: pointer;">
                            <i class="fas fa-save"></i> <?= $is_vps ? 'Update VPS' : 'Update Router' ?>
                        </button>
                        <a href="<?= function_exists('base_url') ? base_url('admin/vpn/routers') : 'vpn_routers.php' ?>" class="vpn-btn vpn-btn-outline" style="height: 44px; padding: 0 20px; display: inline-flex; align-items: center; gap: 8px; border: 1px solid rgba(255,255,255,0.15); border-radius: 10px; color: #94a3b8; text-decoration: none; font-size: 14px; transition: all 0.2s;">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (input.type === 'password') {
            input.type = 'text';
            btn.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            btn.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }
    </script>
</body>
</html>
