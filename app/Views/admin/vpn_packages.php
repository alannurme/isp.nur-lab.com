<?php
// admin/vpn_packages.php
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

$db = Database::getInstance()->getPdo();
$active_page = 'vpn_packages';
$header_title = 'VPN Packages';
$header_subtitle = 'Create and manage service plans';
$settings_rows = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
// Ensure router_id column exists
try {
    $db->exec("ALTER TABLE vpn_packages ADD COLUMN router_id INT DEFAULT NULL");
} catch (Exception $e) {
    // Ignore if column already exists
}

// Fetch routers & packages
$routers = $db->query("SELECT * FROM vpn_routers ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$packages = $db->query("SELECT p.*, r.name as router_name, r.vpn_type as router_vpn_type FROM vpn_packages p LEFT JOIN vpn_routers r ON p.router_id = r.id ORDER BY p.id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($header_title) ? htmlspecialchars($header_title) : "VPN Management" ?> | <?= htmlspecialchars($settings['site_name'] ?? 'NUR LAB ISP') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (!empty($settings['favicon_path'])): ?>
        <link class="favicon" rel="icon" type="image/png" href="../<?= htmlspecialchars($settings['favicon_path']) ?>?v=<?= time() ?>">
    <?php endif; ?>
    <style>
        .table-scroll {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
            width: 100% !important;
        }
        .vpn-table-wrap {
            overflow: visible !important;
        }
        @media (max-width: 768px) {
            .vpn-section-header { flex-direction: column; align-items: stretch !important; gap: 10px !important; }
            .vpn-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 12px !important; }
            .vpn-stat-card { padding: 14px !important; }
            .vpn-stat-value { font-size: 20px !important; }
            .vpn-form-grid { grid-template-columns: 1fr !important; gap: 12px !important; }
        }
        @media (max-width: 480px) {
            .vpn-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; }
            .vpn-stat-card { padding: 10px !important; }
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
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?= $header_title ?></h2>
                <p style="color: var(--text-muted); font-size: 14px;"><?= $header_subtitle ?></p>
            </div>
            <a href="settings.php?tab=profile" style="margin-left: auto; display: flex; gap: 16px; align-items: center; text-decoration: none; color: inherit; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                <div style="text-align: right;">
                    <p style="font-weight: 600; font-size: 14px;"><?= $_SESSION['admin_username'] ?? 'Super Admin' ?></p>
                    <p style="color: var(--text-muted); font-size: 12px;"><?= $_SESSION['admin_email'] ?? 'admin@nurlab.isp' ?></p>
                </div>
                <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(99, 102, 241, 0.1); display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">
                    <i class="fas fa-user-shield" style="color: var(--primary);"></i>
                </div>
            </a>
        </header>

        <div style="margin-top: 20px;">
            <!-- Stats Row -->
            <div class="vpn-stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:24px;">
                <div class="vpn-stat-card">
                    <div class="vpn-stat-icon purple"><i class="fas fa-box-open"></i></div>
                    <div class="vpn-stat-info">
                        <div class="vpn-stat-label">Active Plans</div>
                        <div class="vpn-stat-value"><?= count($packages) ?></div>
                    </div>
                </div>
            </div>

            <!-- Create Package Form -->
            <div class="vpn-form-card" style="margin-bottom:24px;">
                <div class="vpn-form-title" style="display:flex;align-items:center;gap:10px;font-size:1.1rem;font-weight:700;color:#fff;margin-bottom:18px;">
                    <i class="fas fa-plus-circle" style="color:var(--primary);"></i> Create New Package
                </div>
                <form action="<?= function_exists('base_url') ? base_url('admin/vpn/api/add_package.php') : 'api/add_package.php' ?>" method="POST">
                    <div class="vpn-form-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap:18px; margin-bottom:18px;">
                        <div class="vpn-input-group">
                            <label class="vpn-label">Package Name</label>
                            <input type="text" name="name" class="vpn-input" placeholder="e.g. Standard 1 Month" required>
                        </div>
                        <div class="vpn-input-group">
                            <label class="vpn-label">Assigned Router / Server</label>
                            <select name="router_id" class="vpn-input">
                                <option value="">⚡ Auto-Select (Smart Load Balancer)</option>
                                <?php foreach($routers as $rt): ?>
                                    <option value="<?= $rt['id'] ?>">🖥️ <?= htmlspecialchars($rt['name']) ?> (<?= strtoupper($rt['vpn_type']?:'OVPN') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="vpn-input-group">
                            <label class="vpn-label">Regular Price (৳)</label>
                            <input type="number" step="0.01" name="price" class="vpn-input" placeholder="0.00" required>
                        </div>
                        <div class="vpn-input-group">
                            <label class="vpn-label">Offer Price (Optional)</label>
                            <input type="number" step="0.01" name="offer_price" class="vpn-input" placeholder="e.g. 80.00">
                        </div>
                        <div class="vpn-input-group">
                            <label class="vpn-label">Extra Port Price (৳)</label>
                            <input type="number" step="0.01" name="extra_port_price" class="vpn-input" placeholder="50.00" value="50.00" required>
                        </div>
                        <div class="vpn-input-group">
                            <label class="vpn-label">Duration</label>
                            <div style="display:flex;gap:8px;">
                                <input type="number" name="duration_qty" id="add_duration_qty" class="vpn-input" value="1" style="width:50%;" required oninput="updateAddDuration()">
                                <select name="duration_unit" id="add_duration_unit" class="vpn-input" style="width:50%;" onchange="updateAddDuration()">
                                    <option value="days">Day(s)</option>
                                    <option value="months" selected>Month(s)</option>
                                    <option value="years">Year(s)</option>
                                </select>
                            </div>
                            <input type="hidden" name="duration" id="add_duration_val" value="30">
                        </div>
                    </div>
                    <div style="display:flex;justify-content:flex-end;">
                        <button type="submit" class="vpn-btn vpn-btn-primary" style="padding:10px 24px;font-size:0.9rem;border-radius:10px;">
                            <i class="fas fa-save" style="margin-right:6px;"></i> Create Package
                        </button>
                    </div>
                </form>
            </div>

            <!-- Packages Table -->
            <div class="vpn-table-wrap">
                <div class="vpn-section-header">
                    <div class="vpn-section-title"><i class="fas fa-list"></i> All Packages</div>
                </div>
                <div class="table-scroll">
                    <table class="vpn-table" style="width:100%; min-width: 850px;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Package</th>
                                <th>Assigned Server</th>
                                <th>Price</th>
                                <th>Extra Port Fee</th>
                                <th>Duration</th>
                                <th>Status</th>
                                <th style="text-align:right; width: 120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($packages as $p): ?>
                            <tr>
                                <td><span style="color:var(--text-muted);font-size:12px;">#<?= $p['id'] ?></span></td>
                                <td><span style="font-weight:600;color:#fff;"><?= htmlspecialchars($p['name']) ?></span></td>
                                <td>
                                    <?php if (!empty($p['router_name'])): ?>
                                        <span class="vpn-pill" style="background:rgba(99,102,241,0.12);color:#a5b4fc;border:1px solid rgba(99,102,241,0.25);font-size:11px;padding:4px 10px;border-radius:6px;display:inline-flex;align-items:center;gap:6px;">
                                            <i class="fas fa-server" style="color:#818cf8;"></i> <?= htmlspecialchars($p['router_name']) ?> (<?= strtoupper($p['router_vpn_type']?:'OVPN') ?>)
                                        </span>
                                    <?php else: ?>
                                        <span class="vpn-pill" style="background:rgba(16,185,129,0.12);color:#34d399;border:1px solid rgba(16,185,129,0.25);font-size:11px;padding:4px 10px;border-radius:6px;display:inline-flex;align-items:center;gap:6px;">
                                            <i class="fas fa-bolt" style="color:#10b981;"></i> Auto-Select
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if(!empty($p['offer_price']) && $p['offer_price'] > 0): ?>
                                        <del style="color:var(--text-muted);font-size:12px;">৳<?= number_format($p['price'],2) ?></del><br>
                                        <span style="color:#34d399;font-weight:700;">৳<?= number_format($p['offer_price'],2) ?></span>
                                        <span class="vpn-pill" style="background:rgba(245,158,11,0.1);color:#fbbf24;border-color:rgba(245,158,11,0.2);font-size:10px;margin-left:4px;">OFFER</span>
                                    <?php else: ?>
                                        <span style="color:#34d399;font-weight:700;">৳<?= number_format($p['price'],2) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="vpn-pill">৳<?= number_format($p['extra_port_price']??50,2) ?></span></td>
                                <td style="color:var(--text-muted);"><?= $p['duration_qty'] ?> <?= ucfirst($p['duration_unit']) ?></td>
                                <td><span class="vpn-status active">Active</span></td>
                                <td>
                                    <div style="display:flex;gap:6px;justify-content:flex-end;">
                                        <button onclick="openEditModal(<?= htmlspecialchars(json_encode($p),ENT_QUOTES,'UTF-8') ?>)" class="vpn-btn-icon vpn-btn-blue" title="Edit"><i class="fas fa-edit"></i></button>
                                        <a href="<?= function_exists('base_url') ? base_url('admin/vpn/api/delete_package.php?id=' . $p['id']) : 'api/delete_package.php?id=' . $p['id'] ?>" class="vpn-btn-icon vpn-btn-red" onclick="return confirm('Delete this package?')" title="Delete"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($packages)): ?>
                            <tr><td colspan="8"><div class="vpn-empty"><i class="fas fa-box-open"></i><p>No packages yet. Create one above.</p></div></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit Package Modal -->
    <div id="editPackageModal" class="vpn-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(5,12,30,0.85); backdrop-filter: blur(10px); align-items: center; justify-content: center;">
        <div class="vpn-modal-box" style="background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); border: 1px solid rgba(99,102,241,0.2); width:95%; max-width:440px; border-radius: 16px; padding:24px; position:relative; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
            <span class="vpn-modal-close" onclick="closeModal('editPackageModal')" style="position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</span>
            <div class="vpn-modal-title" style="color:#fff; margin:0 0 20px 0; font-size:18px;"><i class="fas fa-edit" style="color:#6366f1; margin-right:8px;"></i> Edit Package</div>
            
            <form action="<?= function_exists('base_url') ? base_url('admin/vpn/api/edit_package.php') : 'api/edit_package.php' ?>" method="POST">
                <input type="hidden" name="id" id="edit_pkg_id">
                <div class="vpn-input-group" style="margin-bottom:14px;">
                    <label class="vpn-label">Package Name</label>
                    <input type="text" name="name" id="edit_pkg_name" class="vpn-input" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;" required>
                </div>
                <div class="vpn-input-group" style="margin-bottom:14px;">
                    <label class="vpn-label">Assigned VPN Router / Server</label>
                    <select name="router_id" id="edit_pkg_router" class="vpn-input" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;">
                        <option value="">⚡ Auto-Select (Smart Load Balancer)</option>
                        <?php foreach($routers as $rt): ?>
                            <option value="<?= $rt['id'] ?>">🖥️ <?= htmlspecialchars($rt['name']) ?> (<?= strtoupper($rt['vpn_type']?:'OVPN') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
                    <div class="vpn-input-group">
                        <label class="vpn-label">Regular Price (৳)</label>
                        <input type="number" step="0.01" name="price" id="edit_pkg_price" class="vpn-input" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;" required>
                    </div>
                    <div class="vpn-input-group">
                        <label class="vpn-label">Offer Price (৳)</label>
                        <input type="number" step="0.01" name="offer_price" id="edit_pkg_offer" class="vpn-input" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;" placeholder="Optional">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
                    <div class="vpn-input-group">
                        <label class="vpn-label">Duration</label>
                        <div style="display:flex;gap:8px;">
                            <input type="number" name="duration_qty" id="edit_pkg_qty" class="vpn-input" style="width:55%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;" required oninput="updateEditDuration()">
                            <select name="duration_unit" id="edit_pkg_unit" class="vpn-input" style="width:45%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;" onchange="updateEditDuration()">
                                <option value="days">Day(s)</option>
                                <option value="months">Month(s)</option>
                                <option value="years">Year(s)</option>
                            </select>
                        </div>
                        <input type="hidden" name="duration" id="edit_pkg_duration" value="30">
                    </div>
                    <div class="vpn-input-group">
                        <label class="vpn-label">Extra Port Fee (৳)</label>
                        <input type="number" step="0.01" name="extra_port_price" id="edit_pkg_extra_port" class="vpn-input" style="width:100%; height:40px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; color:#fff; padding:0 10px;" required>
                    </div>
                </div>
                <div class="vpn-modal-footer" style="display: flex; gap: 10px; margin-top:20px;">
                    <button type="submit" class="vpn-btn vpn-btn-primary" style="flex:1;justify-content:center;height:40px;"><i class="fas fa-check"></i> Update Package</button>
                    <button type="button" class="vpn-btn vpn-btn-outline" style="height:40px;" onclick="closeModal('editPackageModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updateAddDuration() {
            const qty = parseInt(document.getElementById('add_duration_qty').value) || 0;
            const unit = document.getElementById('add_duration_unit').value;
            let days = qty;
            if (unit === 'months') days = qty * 30;
            if (unit === 'years') days = qty * 365;
            document.getElementById('add_duration_val').value = days;
        }
        function updateEditDuration() {
            const qty = parseInt(document.getElementById('edit_pkg_qty').value) || 0;
            const unit = document.getElementById('edit_pkg_unit').value;
            let days = qty;
            if (unit === 'months') days = qty * 30;
            if (unit === 'years') days = qty * 365;
            document.getElementById('edit_pkg_duration').value = days;
        }
        function openEditModal(pkg) {
            document.getElementById('edit_pkg_id').value = pkg.id;
            document.getElementById('edit_pkg_name').value = pkg.name;
            document.getElementById('edit_pkg_price').value = pkg.price;
            document.getElementById('edit_pkg_offer').value = pkg.offer_price || '';
            document.getElementById('edit_pkg_extra_port').value = pkg.extra_port_price ?? '50.00';
            document.getElementById('edit_pkg_qty').value = pkg.duration_qty || 30;
            document.getElementById('edit_pkg_unit').value = pkg.duration_unit || 'months';
            document.getElementById('edit_pkg_duration').value = pkg.duration_days || pkg.duration || 30;
            document.getElementById('edit_pkg_router').value = pkg.router_id || '';
            document.getElementById('editPackageModal').style.display = 'flex';
        }
        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        // Instant Navigation Switch for VPN Packages Page Links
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
