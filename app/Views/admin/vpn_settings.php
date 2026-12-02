<?php
// admin/vpn_settings.php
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
$active_page = 'vpn_settings';
$header_title = 'System Settings';
$header_subtitle = 'Configure your VPN management platform';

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

// Fetch settings
$settings_stmt = $db->query("SELECT * FROM vpn_settings");
$config = [];
if ($settings_stmt) {
    while($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
        $config[$row['key']] = $row['value'];
    }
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
        
        <div style="margin-top: 24px;">

<?php if (isset($_GET['success'])): ?>
<div class="vpn-alert vpn-alert-success" style="margin-bottom: 20px;">
    <i class="fas fa-check-circle"></i> System settings saved successfully!
</div>
<?php endif; ?>

<div class="settings-container" style="max-width: 1000px;">
    <form action="<?= function_exists('base_url') ? base_url('vpn/admin/api/save_settings.php') : 'api/save_settings.php' ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="redirect" value="<?= function_exists('base_url') ? base_url('admin/vpn/settings.php') : 'settings.php' ?>">
        
        <!-- Branding Section -->
        <div class="card" style="margin-bottom: 2rem; background: linear-gradient(135deg, rgba(15,23,42,0.95), rgba(30,41,59,0.9)); border: 1px solid rgba(99,102,241,0.2); border-radius: 16px; padding: 24px;">
            <h3 class="card-title" style="color: #fff; font-size: 18px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;"><i class="fas fa-bullhorn" style="color: #6366f1;"></i> Branding & Identity</h3>
            <div class="form-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                <div class="form-group">
                    <label class="form-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;">Site Name</label>
                    <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars($config['site_name'] ?? 'MikroVPN Pro') ?>" style="width: 100%; height: 42px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff; padding: 0 14px;">
                </div>
                <div class="form-group">
                    <label class="form-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;">Site Logo (Transparent PNG recommended)</label>
                    <input type="file" name="site_logo" class="form-control" accept="image/*" style="width: 100%; height: 42px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff; padding: 6px 14px;">
                    <?php if(!empty($config['site_logo'])): ?>
                        <div style="margin-top: 10px; padding: 10px; background: rgba(0,0,0,0.2); border-radius: 8px; display: inline-block;">
                            <img src="<?= function_exists('base_url') ? base_url($config['site_logo']) : '../' . $config['site_logo'] ?>" height="30" alt="Logo">
                        </div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label class="form-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;">Site Favicon (.ico or .png)</label>
                    <input type="file" name="site_favicon" class="form-control" accept="image/*" style="width: 100%; height: 42px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff; padding: 6px 14px;">
                    <?php if(!empty($config['site_favicon'])): ?>
                        <div style="margin-top: 10px; display: inline-block;">
                            <img src="<?= function_exists('base_url') ? base_url($config['site_favicon']) : '../' . $config['site_favicon'] ?>" width="32" height="32" alt="Favicon">
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- General Config -->
        <div class="card" style="margin-bottom: 2rem; background: linear-gradient(135deg, rgba(15,23,42,0.95), rgba(30,41,59,0.9)); border: 1px solid rgba(99,102,241,0.2); border-radius: 16px; padding: 24px;">
            <h3 class="card-title" style="color: #fff; font-size: 18px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;"><i class="fas fa-tools" style="color: #6366f1;"></i> General Configuration</h3>
            <div class="form-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                <div class="form-group">
                    <label class="form-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;">Company Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($config['email'] ?? 'admin@mikrovpn.pro') ?>" style="width: 100%; height: 42px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff; padding: 0 14px;">
                </div>
                <div class="form-group">
                    <label class="form-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;">Currency Symbol</label>
                    <input type="text" name="currency" class="form-control" value="<?= htmlspecialchars($config['currency'] ?? '৳') ?>" style="width: 100%; height: 42px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff; padding: 0 14px;">
                </div>
                <div class="form-group">
                    <label class="form-label" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 13px; font-weight: 600;">WhatsApp Support Number</label>
                    <input type="text" name="whatsapp_number" class="form-control" placeholder="e.g. 8801700000000 (with country code)" value="<?= htmlspecialchars($config['whatsapp_number'] ?? '') ?>" style="width: 100%; height: 42px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff; padding: 0 14px;">
                </div>
            </div>
        </div>

        <div style="margin-top: 2rem; display: flex; gap: 1rem;">
            <button type="submit" class="vpn-btn vpn-btn-primary" style="padding: 0.8rem 2.5rem; font-weight: 700; background: linear-gradient(135deg, #6366f1, #4f46e5); border: none; border-radius: 10px; color: white; cursor: pointer;"><i class="fas fa-save"></i> Save All Settings</button>
            <button type="reset" class="vpn-btn vpn-btn-outline" style="padding: 0.8rem 2rem; border: 1px solid rgba(255,255,255,0.15); border-radius: 10px; color: #94a3b8; cursor: pointer;">Reset Changes</button>
        </div>
    </form>
</div>

        </div>
    </main>
</body>
</html>
