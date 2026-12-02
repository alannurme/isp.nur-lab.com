<?php
// admin/coupons.php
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

// Handle Delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $del_id = (int)$_GET['id'];
    try {
        $db->exec("DELETE FROM coupons WHERE id = ?", [$del_id]);
        $success = "Coupon deleted successfully!";
        $action = 'list';
    } catch (Exception $e) {
        $error = "Error deleting coupon: " . $e->getMessage();
    }
}

// Handle Status Toggle
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    $toggle_id = (int)$_GET['id'];
    try {
        $coupon = $db->fetchOne("SELECT status FROM coupons WHERE id = ?", [$toggle_id]);
        if ($coupon) {
            $new_status = $coupon['status'] === 'active' ? 'inactive' : 'active';
            $db->exec("UPDATE coupons SET status = ? WHERE id = ?", [$new_status, $toggle_id]);
            $success = "Coupon status toggled to $new_status!";
        }
        $action = 'list';
    } catch (Exception $e) {
        $error = "Error updating coupon status: " . $e->getMessage();
    }
}

// Handle Form Submission (Add/Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $type = $_POST['type'] ?? 'percentage';
    $value = (float)($_POST['value'] ?? 0);
    $max_uses = (int)($_POST['max_uses'] ?? 0);
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $status = $_POST['status'] ?? 'active';
    $is_secret = (int)($_POST['is_secret'] ?? 0);
    
    // Company Target
    $target_type = $_POST['target_type'] ?? 'all';
    $target_companies_raw = $_POST['target_companies'] ?? null;
    $target_companies = null;
    if ($target_type !== 'all' && !empty($target_companies_raw)) {
        if (is_array($target_companies_raw)) {
            $target_companies = implode(',', array_filter(array_map('intval', $target_companies_raw)));
        } else {
            $target_companies = (string)intval($target_companies_raw);
        }
    }

    // Package Target
    $package_target_type = $_POST['package_target_type'] ?? 'all';
    $target_packages_raw = $_POST['target_packages'] ?? null;
    $target_packages = null;
    if ($package_target_type !== 'all' && !empty($target_packages_raw)) {
        if (is_array($target_packages_raw)) {
            $target_packages = implode(',', array_filter(array_map('intval', $target_packages_raw)));
        } else {
            $target_packages = (string)intval($target_packages_raw);
        }
    }

    $coupon_id = $_POST['id'] ?? '';

    if (empty($code)) {
        $error = "Coupon Code is required.";
    } elseif ($value <= 0) {
        $error = "Value must be greater than 0.";
    } else {
        if (!empty($coupon_id)) {
            // Edit Coupon
            try {
                $db->exec("UPDATE coupons SET 
                    code = ?, type = ?, value = ?, max_uses = ?, expiry_date = ?, status = ?, target_type = ?, target_companies = ?, package_target_type = ?, target_packages = ?, is_secret = ?
                    WHERE id = ?", 
                    [$code, $type, $value, $max_uses, $expiry_date, $status, $target_type, $target_companies, $package_target_type, $target_packages, $is_secret, $coupon_id]
                );
                $success = "Coupon updated successfully!";
                $action = 'list';
            } catch (Exception $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $error = "Coupon code already exists.";
                } else {
                    $error = "Error updating coupon: " . $e->getMessage();
                }
            }
        } else {
            // Add Coupon
            try {
                $db->exec("INSERT INTO coupons 
                    (code, type, value, max_uses, expiry_date, status, target_type, target_companies, package_target_type, target_packages, is_secret) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                    [$code, $type, $value, $max_uses, $expiry_date, $status, $target_type, $target_companies, $package_target_type, $target_packages, $is_secret]
                );
                $success = "Coupon created successfully!";
                $action = 'list';
            } catch (Exception $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $error = "Coupon code already exists.";
                } else {
                    $error = "Error creating coupon: " . $e->getMessage();
                }
            }
        }
    }
}

// Fetch all coupons
$coupons = $db->fetchAll("SELECT * FROM coupons ORDER BY id DESC");

// Fetch companies list for dropdowns
$companies_list = $db->fetchAll("SELECT id, company_name FROM companies ORDER BY company_name ASC");
$companies_map = [];
foreach ($companies_list as $c) {
    $companies_map[$c['id']] = $c['company_name'];
}

// Fetch packages list for dropdowns
$packages_list = $db->fetchAll("SELECT id, name FROM packages ORDER BY price ASC");
$packages_map = [];
foreach ($packages_list as $p) {
    $packages_map[$p['id']] = $p['name'];
}

$settings_site = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings_site ? $settings_site['setting_value'] : 'NUR LAB ISP';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coupons Management | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
        body { font-family: 'Inter', sans-serif; }
        h2, h3, h4 { font-family: 'Outfit', sans-serif; }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 14px;
        }
        .page-title-glow {
            background: linear-gradient(135deg, #ffffff 0%, #a5b4fc 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
            font-size: 26px;
            margin: 0;
        }

        /* Glass containers */
        .glass-card {
            background: rgba(15,23,42,0.5);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.2);
            margin-bottom: 24px;
        }

        .alert-success {
            padding: 12px 18px;
            background: rgba(16,185,129,0.1);
            color: #34d399;
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid rgba(16,185,129,0.25);
            display: flex; align-items: center; gap: 10px;
            font-size: 14px; font-weight: 500;
        }
        .alert-error {
            padding: 12px 18px;
            background: rgba(239,68,68,0.1);
            color: #fca5a5;
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid rgba(239,68,68,0.25);
            display: flex; align-items: center; gap: 10px;
            font-size: 14px; font-weight: 500;
        }

        /* Tables */
        table {
            border-collapse: separate;
            border-spacing: 0 7px;
            width: 100%;
        }
        thead th {
            background: transparent !important;
            border-bottom: 1px solid rgba(255,255,255,0.06) !important;
            padding: 10px 16px !important;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        tbody tr {
            background: rgba(255,255,255,0.02);
            transition: all 0.2s ease;
        }
        tbody tr:hover { background: rgba(99,102,241,0.06); }
        td {
            padding: 13px 16px !important;
            border: none !important;
            font-size: 13px;
            color: #cbd5e1;
            vertical-align: middle;
        }
        td:first-child { border-top-left-radius: 10px; border-bottom-left-radius: 10px; }
        td:last-child { border-top-right-radius: 10px; border-bottom-right-radius: 10px; }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .status-badge.active { background: rgba(16,185,129,0.12); color: #34d399; }
        .status-badge.inactive { background: rgba(239,68,68,0.12); color: #fca5a5; }

        .action-btn {
            width: 32px; height: 32px;
            border-radius: 8px;
            display: inline-flex; align-items: center; justify-content: center;
            color: #fff;
            transition: all 0.2s;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .action-btn.edit { background: rgba(99,102,241,0.15); color: #818cf8; }
        .action-btn.edit:hover { background: #6366f1; color: #fff; }
        .action-btn.delete { background: rgba(239,68,68,0.15); color: #f87171; }
        .action-btn.delete:hover { background: #ef4444; color: #fff; }
        .action-btn.toggle { background: rgba(245,158,11,0.15); color: #fbbf24; }
        .action-btn.toggle:hover { background: #f59e0b; color: #fff; }

        /* Form styling */
        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block; font-size: 12px; font-weight: 700;
            color: #94a3b8; margin-bottom: 8px; text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .input-field {
            width: 100%; height: 42px;
            background: rgba(15,23,42,0.4) !important;
            border: 1px solid rgba(255,255,255,0.08) !important;
            border-radius: 10px;
            padding: 0 14px;
            color: #fff !important;
            font-size: 13.5px;
            box-sizing: border-box;
            transition: all 0.2s;
        }
        .input-field:focus { border-color: #6366f1 !important; outline: none; }
        .btn-premium {
            background: var(--primary);
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            border: none;
            cursor: pointer;
            font-size: 13.5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }
        .btn-premium:hover { opacity: 0.9; transform: translateY(-1px); }

        .modal {
            display: none;
            position: fixed; z-index: 10000;
            left: 0; top: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(8px);
            align-items: center; justify-content: center;
        }
        .modal-content {
            background: #1e293b;
            padding: 30px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.08);
            width: 90%; max-width: 500px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
            position: relative;
        }
        .close-btn {
            position: absolute; top: 16px; right: 16px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            color: #94a3b8;
            cursor: pointer;
            width: 32px; height: 32px;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
        }
        .close-btn:hover { background: rgba(239,68,68,0.15); color: #fca5a5; }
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
        <header class="page-header">
            <div>
                <h2 class="page-title-glow">Coupons Management</h2>
                <p style="color: #64748b; font-size: 13.5px; margin: 4px 0 0 0;">Manage discount coupon codes for company subscriptions.</p>
            </div>
            <div>
                <button onclick="openAddModal()" class="btn-premium">
                    <i class="fas fa-plus"></i> Create Coupon
                </button>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="glass-card">
            <h3 style="font-size: 16px; font-weight: 700; margin: 0 0 16px 0; color: #fff;">
                <i class="fas fa-tags" style="color: var(--primary); margin-right: 8px;"></i> Active Coupons List
            </h3>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Coupon Code</th>
                            <th>Discount Type</th>
                            <th>Value</th>
                            <th>Company Scope</th>
                            <th>Package Scope</th>
                            <th>Usage Limit</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($coupons)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; color: #64748b; padding: 30px !important;">No coupons found. Click "Create Coupon" to create one.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($coupons as $cp): ?>
                                <tr>
                                    <td style="font-weight: 700; color: #fff; font-family: monospace; font-size: 15px;">
                                        <?= htmlspecialchars($cp['code']) ?>
                                        <?php if (isset($cp['is_secret']) && $cp['is_secret'] == 1): ?>
                                            <span style="display: block; font-size: 10px; color: #f43f5e; font-weight: normal; margin-top: 2px;"><i class="fas fa-eye-slash"></i> Hidden in Panel</span>
                                        <?php else: ?>
                                            <span style="display: block; font-size: 10px; color: #10b981; font-weight: normal; margin-top: 2px;"><i class="fas fa-eye"></i> Shown in Panel</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $cp['type'] === 'percentage' ? 'Percentage (%)' : 'Fixed Amount (৳)' ?>
                                    </td>
                                    <td style="font-weight: 600; color: #34d399;">
                                        <?= $cp['type'] === 'percentage' ? number_format($cp['value']) . '%' : '৳' . number_format($cp['value']) ?>
                                    </td>
                                    <td>
                                        <?php if (($cp['target_type'] ?? 'all') === 'all'): ?>
                                            <span style="color:#a5b4fc;"><i class="fas fa-globe"></i> All Companies</span>
                                        <?php elseif ($cp['target_type'] === 'single'): ?>
                                            <span style="color:#fcd34d;"><i class="fas fa-building"></i> <?= htmlspecialchars($companies_map[$cp['target_companies']] ?? 'Company #'.$cp['target_companies']) ?></span>
                                        <?php else: ?>
                                            <?php
                                            $ids = explode(',', $cp['target_companies']);
                                            $names = [];
                                            foreach ($ids as $id) {
                                                if (isset($companies_map[$id])) $names[] = $companies_map[$id];
                                            }
                                            $tooltip = implode(', ', $names);
                                            ?>
                                            <span style="color:#f472b6; cursor:help;" title="<?= htmlspecialchars($tooltip) ?>"><i class="fas fa-users"></i> Multiple (<?= count($ids) ?>)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (($cp['package_target_type'] ?? 'all') === 'all'): ?>
                                            <span style="color:#a5b4fc;"><i class="fas fa-box"></i> All Packages</span>
                                        <?php elseif ($cp['package_target_type'] === 'single'): ?>
                                            <span style="color:#fcd34d;"><i class="fas fa-cube"></i> <?= htmlspecialchars($packages_map[$cp['target_packages']] ?? 'Package #'.$cp['target_packages']) ?></span>
                                        <?php else: ?>
                                            <?php
                                            $ids = explode(',', $cp['target_packages']);
                                            $names = [];
                                            foreach ($ids as $id) {
                                                if (isset($packages_map[$id])) $names[] = $packages_map[$id];
                                            }
                                            $tooltip = implode(', ', $names);
                                            ?>
                                            <span style="color:#f472b6; cursor:help;" title="<?= htmlspecialchars($tooltip) ?>"><i class="fas fa-cubes"></i> Multiple (<?= count($ids) ?>)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $cp['used_count'] ?> / <?= $cp['max_uses'] == 0 ? 'Unlimited' : $cp['max_uses'] ?>
                                    </td>
                                    <td>
                                        <?= $cp['expiry_date'] ? date('M d, Y', strtotime($cp['expiry_date'])) : '<span style="color:#64748b;">Never Expires</span>' ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?= $cp['status'] === 'active' ? 'active' : 'inactive' ?>">
                                            <?= $cp['status'] ?>
                                        </span>
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <a href="javascript:void(0)" onclick="openEditModal(<?= htmlspecialchars(json_encode($cp)) ?>)" class="action-btn edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?action=toggle_status&id=<?= $cp['id'] ?>" class="action-btn toggle" title="Toggle Status">
                                            <i class="fas fa-power-off"></i>
                                        </a>
                                        <a href="?action=delete&id=<?= $cp['id'] ?>" onclick="return confirm('Are you sure you want to delete this coupon?')" class="action-btn delete" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Coupon Modal (Add/Edit) -->
    <div id="couponModal" class="modal">
        <div class="modal-content" style="max-height: 90vh; overflow-y: auto;">
            <button class="close-btn" onclick="closeModal()"><i class="fas fa-times"></i></button>
            <h3 id="modalTitle" style="font-size: 18px; font-weight: 700; margin: 0 0 20px 0; color: #fff;">Create Coupon</h3>
            
            <form method="POST" action="">
                <input type="hidden" name="id" id="formId">
                
                <div class="form-group">
                    <label>Coupon Code</label>
                    <input type="text" name="code" id="formCode" class="input-field" placeholder="e.g. SAVE30" required style="text-transform: uppercase;">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label>Discount Type</label>
                        <select name="type" id="formType" class="input-field" style="height:42px; border-radius:10px;">
                            <option value="percentage">Percentage (%)</option>
                            <option value="fixed">Fixed Amount (৳)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Discount Value</label>
                        <input type="number" step="0.01" name="value" id="formValue" class="input-field" required placeholder="e.g. 10 or 500">
                    </div>
                </div>

                <!-- Company & Package Targeting Scope -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label>Company Target Scope</label>
                        <select name="target_type" id="formTargetType" class="input-field" style="height:42px; border-radius:10px;" onchange="toggleTargetCompanies()">
                            <option value="all">All Companies</option>
                            <option value="single">Single Company</option>
                            <option value="multiple">Multiple Companies</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Package Target Scope</label>
                        <select name="package_target_type" id="formPackageTargetType" class="input-field" style="height:42px; border-radius:10px;" onchange="toggleTargetPackages()">
                            <option value="all">All Packages</option>
                            <option value="single">Single Package</option>
                            <option value="multiple">Multiple Packages</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" id="targetCompaniesGroup" style="display: none;">
                    <label id="targetCompaniesLabel">Select Companies</label>
                    <select name="target_companies[]" id="formTargetCompanies" class="input-field" style="height: 120px; border-radius:10px; padding: 6px;" multiple>
                        <?php foreach ($companies_list as $comp): ?>
                            <option value="<?= $comp['id'] ?>"><?= htmlspecialchars($comp['company_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span style="font-size: 11px; color:#64748b; margin-top: 4px; display:block;">Hold Ctrl / Cmd to select multiple options.</span>
                </div>

                <div class="form-group" id="targetPackagesGroup" style="display: none;">
                    <label id="targetPackagesLabel">Select Packages</label>
                    <select name="target_packages[]" id="formTargetPackages" class="input-field" style="height: 120px; border-radius:10px; padding: 6px;" multiple>
                        <?php foreach ($packages_list as $pkg): ?>
                            <option value="<?= $pkg['id'] ?>"><?= htmlspecialchars($pkg['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span style="font-size: 11px; color:#64748b; margin-top: 4px; display:block;">Hold Ctrl / Cmd to select multiple options.</span>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label>Max Uses Overall</label>
                        <input type="number" name="max_uses" id="formMaxUses" class="input-field" placeholder="0 for unlimited" value="0">
                    </div>
                    <div class="form-group">
                        <label>Expiry Date</label>
                        <input type="date" name="expiry_date" id="formExpiryDate" class="input-field">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="formStatus" class="input-field" style="height:42px; border-radius:10px;">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Visibility in Company Panel</label>
                        <select name="is_secret" id="formIsSecret" class="input-field" style="height:42px; border-radius:10px;">
                            <option value="0">Show (Public)</option>
                            <option value="1">Hide (Secret)</option>
                        </select>
                    </div>
                </div>

                <div style="margin-top: 24px; text-align: right;">
                    <button type="button" class="btn-premium" style="background: transparent; border: 1px solid rgba(255,255,255,0.1); color: #94a3b8;" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-premium">Save Coupon</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('couponModal');
        
        function toggleTargetCompanies() {
            var targetType = document.getElementById('formTargetType').value;
            var targetGroup = document.getElementById('targetCompaniesGroup');
            var select = document.getElementById('formTargetCompanies');
            
            if (targetType === 'all') {
                targetGroup.style.display = 'none';
                select.required = false;
            } else if (targetType === 'single') {
                targetGroup.style.display = 'block';
                document.getElementById('targetCompaniesLabel').textContent = 'Select Targeted Company';
                select.multiple = false;
                select.size = 1;
                select.style.height = '42px';
                select.required = true;
            } else {
                targetGroup.style.display = 'block';
                document.getElementById('targetCompaniesLabel').textContent = 'Select Targeted Companies';
                select.multiple = true;
                select.size = 5;
                select.style.height = '120px';
                select.required = true;
            }
        }

        function toggleTargetPackages() {
            var targetType = document.getElementById('formPackageTargetType').value;
            var targetGroup = document.getElementById('targetPackagesGroup');
            var select = document.getElementById('formTargetPackages');
            
            if (targetType === 'all') {
                targetGroup.style.display = 'none';
                select.required = false;
            } else if (targetType === 'single') {
                targetGroup.style.display = 'block';
                document.getElementById('targetPackagesLabel').textContent = 'Select Targeted Package';
                select.multiple = false;
                select.size = 1;
                select.style.height = '42px';
                select.required = true;
            } else {
                targetGroup.style.display = 'block';
                document.getElementById('targetPackagesLabel').textContent = 'Select Targeted Packages';
                select.multiple = true;
                select.size = 5;
                select.style.height = '120px';
                select.required = true;
            }
        }

        function openAddModal() {
            document.getElementById('modalTitle').innerText = 'Create Coupon';
            document.getElementById('formId').value = '';
            document.getElementById('formCode').value = '';
            document.getElementById('formType').value = 'percentage';
            document.getElementById('formValue').value = '';
            document.getElementById('formMaxUses').value = '0';
            document.getElementById('formTargetType').value = 'all';
            document.getElementById('formPackageTargetType').value = 'all';
            document.getElementById('formIsSecret').value = '0';
            
            // Clear select values
            var selectC = document.getElementById('formTargetCompanies');
            for (var i = 0; i < selectC.options.length; i++) {
                selectC.options[i].selected = false;
            }
            var selectP = document.getElementById('formTargetPackages');
            for (var i = 0; i < selectP.options.length; i++) {
                selectP.options[i].selected = false;
            }
            
            toggleTargetCompanies();
            toggleTargetPackages();
            
            document.getElementById('formExpiryDate').value = '';
            document.getElementById('formStatus').value = 'active';
            modal.style.display = 'flex';
        }

        function openEditModal(coupon) {
            document.getElementById('modalTitle').innerText = 'Edit Coupon: ' + coupon.code;
            document.getElementById('formId').value = coupon.id;
            document.getElementById('formCode').value = coupon.code;
            document.getElementById('formType').value = coupon.type;
            document.getElementById('formValue').value = coupon.value;
            document.getElementById('formMaxUses').value = coupon.max_uses;
            document.getElementById('formTargetType').value = coupon.target_type || 'all';
            document.getElementById('formPackageTargetType').value = coupon.package_target_type || 'all';
            
            // Set select values
            var selectC = document.getElementById('formTargetCompanies');
            var selectedCIds = (coupon.target_companies || '').split(',');
            for (var i = 0; i < selectC.options.length; i++) {
                selectC.options[i].selected = selectedCIds.includes(selectC.options[i].value);
            }

            var selectP = document.getElementById('formTargetPackages');
            var selectedPIds = (coupon.target_packages || '').split(',');
            for (var i = 0; i < selectP.options.length; i++) {
                selectP.options[i].selected = selectedPIds.includes(selectP.options[i].value);
            }
            
            toggleTargetCompanies();
            toggleTargetPackages();

            document.getElementById('formExpiryDate').value = coupon.expiry_date || '';
            document.getElementById('formStatus').value = coupon.status;
            document.getElementById('formIsSecret').value = coupon.is_secret || '0';
            modal.style.display = 'flex';
        }

        function closeModal() {
            modal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                closeModal();
            }
        }

        // Instant Navigation Switch for Coupons Page Links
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
