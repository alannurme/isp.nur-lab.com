<?php
// admin/settings.php
require_once '../includes/db.php';

$active_page = 'vpn_settings';
$header_title = 'System Settings';
$header_subtitle = 'Configure your VPN management platform';

include 'layout/header.php';

// Fetch settings
$settings_stmt = $db->query("SELECT * FROM vpn_settings");
$config = [];
if ($settings_stmt) {
    while($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
        $config[$row['key']] = $row['value'];
    }
}
?>

<div class="settings-container" style="max-width: 1000px;">
    <form action="api/save_settings.php" method="POST" enctype="multipart/form-data">
        
        <!-- Branding Section -->
        <div class="card" style="margin-bottom: 2rem;">
            <h3 class="card-title"><i class="fas fa-bullhorn"></i> Branding & Identity</h3>
            <div class="form-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                <div class="form-group">
                    <label class="form-label">Site Name</label>
                    <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars($config['site_name'] ?? 'MikroVPN Pro') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Site Logo (Transparent PNG recommended)</label>
                    <input type="file" name="site_logo" class="form-control" accept="image/*">
                    <?php if(!empty($config['site_logo'])): ?>
                        <div style="margin-top: 10px; padding: 10px; background: rgba(0,0,0,0.2); border-radius: 8px; display: inline-block;">
                            <img src="../<?= $config['site_logo'] ?>" height="30" alt="Logo">
                        </div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label class="form-label">Site Favicon (.ico or .png)</label>
                    <input type="file" name="site_favicon" class="form-control" accept="image/*">
                    <?php if(!empty($config['site_favicon'])): ?>
                        <div style="margin-top: 10px; display: inline-block;">
                            <img src="../<?= $config['site_favicon'] ?>" width="32" height="32" alt="Favicon">
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- General Config -->
        <div class="card" style="margin-bottom: 2rem;">
            <h3 class="card-title"><i class="fas fa-tools"></i> General Configuration</h3>
            <div class="form-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                <div class="form-group">
                    <label class="form-label">Company Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($config['email'] ?? 'admin@mikrovpn.pro') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Currency Symbol</label>
                    <input type="text" name="currency" class="form-control" value="<?= htmlspecialchars($config['currency'] ?? '৳') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">WhatsApp Support Number</label>
                    <input type="text" name="whatsapp_number" class="form-control" placeholder="e.g. 8801700000000 (with country code)" value="<?= htmlspecialchars($config['whatsapp_number'] ?? '') ?>">
                </div>
            </div>
        </div>




        <div style="margin-top: 2rem; display: flex; gap: 1rem;">
            <button type="submit" class="btn btn-primary" style="padding: 1rem 3rem;"><i class="fas fa-save"></i> Save All Settings</button>
            <button type="reset" class="btn btn-outline" style="padding: 1rem 2rem;">Reset Changes</button>
        </div>
    </form>
</div>

<?php include 'layout/footer.php'; ?>
