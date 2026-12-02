<?php
// admin/service_list.php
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

if (!class_exists('CSRF')) {
    if (file_exists($project_root . 'includes/csrf.php')) {
        require_once $project_root . 'includes/csrf.php';
    } elseif (file_exists($project_root . 'backup/includes/csrf.php')) {
        require_once $project_root . 'backup/includes/csrf.php';
    } elseif (file_exists(__DIR__ . '/../../includes/csrf.php')) {
        require_once __DIR__ . '/../../includes/csrf.php';
    }
}

$db = Database::getInstance();

$success = '';
$error = '';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::verifyPost();

    if (isset($_POST['add_service'])) {
        try {
            $db->exec("INSERT INTO landing_services (title, price, period, tagline, icon, features, sort_order, button_color) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", [
                trim($_POST['title']),
                (float)$_POST['price'],
                trim($_POST['period']),
                trim($_POST['tagline']),
                trim($_POST['icon']),
                trim($_POST['features']),
                (int)($_POST['sort_order'] ?? 0),
                trim($_POST['button_color'])
            ]);
            $success = "Service package added successfully!";
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    } elseif (isset($_POST['edit_service'])) {
        try {
            $db->exec("UPDATE landing_services SET title=?, price=?, period=?, tagline=?, icon=?, features=?, sort_order=?, button_color=? WHERE id=?", [
                trim($_POST['title']),
                (float)$_POST['price'],
                trim($_POST['period']),
                trim($_POST['tagline']),
                trim($_POST['icon']),
                trim($_POST['features']),
                (int)($_POST['sort_order'] ?? 0),
                trim($_POST['button_color']),
                (int)$_POST['service_id']
            ]);
            $success = "Service package updated successfully!";
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    } elseif (isset($_POST['delete_service'])) {
        try {
            $db->exec("DELETE FROM landing_services WHERE id = ?", [(int)$_POST['service_id']]);
            $success = "Service package removed successfully!";
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Fetch Services
$services = $db->fetchAll("SELECT * FROM landing_services ORDER BY sort_order ASC, id DESC");

$edit_s = null;
if (isset($_GET['edit'])) {
    $edit_s = $db->fetchOne("SELECT * FROM landing_services WHERE id = ?", [(int)$_GET['edit']]);
}

$page_title = "Services Shop Manager";
$current_page = "service_list.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> | Super Admin</title>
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
        body { font-family: 'Inter', sans-serif; background-color: #0b0f19; }
        h2, h3, h4 { font-family: 'Outfit', sans-serif; }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .page-title-glow {
            background: linear-gradient(135deg, #ffffff 0%, #a5b4fc 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
            font-size: 28px;
            margin: 0;
            letter-spacing: -0.5px;
        }

        /* Premium 3D Grid & Cards */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)) !important;
            gap: 30px;
            margin-top: 20px;
            perspective: 1500px;
            width: 100% !important;
            max-width: 100% !important;
        }

        .service-card {
            background: rgba(30, 41, 59, 0.75);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 28px;
            position: relative;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 15px 35px -10px rgba(0, 0, 0, 0.5);
            overflow: hidden;
        }

        .service-card:hover {
            transform: translateY(-4px);
            border-color: rgba(99, 102, 241, 0.4);
            box-shadow: 0 20px 45px -12px rgba(0, 0, 0, 0.7);
            background: rgba(30, 41, 59, 0.9);
        }

        .service-card-inner {
            transform: none;
        }

        /* Glowing circular icon box */
        .icon-box-3d {
            width: 56px;
            height: 56px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }

        .service-card:hover .icon-box-3d {
            transform: scale(1.1) translateZ(10px);
            background: var(--btn-color, var(--primary));
            color: #fff !important;
            box-shadow: 0 10px 20px var(--btn-glow, rgba(99, 102, 241, 0.3));
            border-color: transparent;
        }

        /* 3D Pricing badge */
        .price-badge-3d {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.06);
            padding: 10px 18px;
            border-radius: 16px;
            display: inline-block;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.03);
            transition: all 0.3s ease;
        }

        .service-card:hover .price-badge-3d {
            transform: translateZ(15px);
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.15);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }

        /* Premium Form Layout (3D Glass) */
        .glass-card-3d {
            background: linear-gradient(135deg, rgba(20, 30, 50, 0.6) 0%, rgba(10, 15, 30, 0.8) 100%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 28px;
            padding: 40px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.6), 
                        inset 0 1px 1px rgba(255,255,255,0.08);
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box;
        }

        .form-cols {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        /* Input fields stylings */
        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #94a3b8;
        }

        .input-field {
            width: 100%;
            padding: 14px 16px;
            border-radius: 14px;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: white;
            box-sizing: border-box;
            outline: none;
            transition: all 0.2s ease;
            font-size: 14px;
        }

        .input-field:focus {
            border-color: var(--primary);
            box-shadow: 0 0 15px rgba(99, 102, 241, 0.2);
            background: rgba(15, 23, 42, 0.8);
        }

        /* Buttons micro-actions */
        .btn-gradient {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%) !important;
            color: #ffffff !important;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.4);
        }

        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(99, 102, 241, 0.5);
            opacity: 0.95;
        }

        .btn-cancel {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: #cbd5e1;
            border-radius: 14px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }

        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.08);
            color: white;
            border-color: rgba(255, 255, 255, 0.15);
        }

        /* Card Action Buttons */
        .card-actions {
            position: absolute;
            top: 24px;
            right: 24px;
            display: flex;
            gap: 12px;
            z-index: 10;
        }

        .action-link {
            color: #64748b;
            transition: all 0.2s;
            cursor: pointer;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 13px;
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .action-link.edit:hover { color: #60a5fa; background: rgba(59, 130, 246, 0.1); border-color: rgba(59, 130, 246, 0.2); }
        .action-link.delete:hover { color: #f87171; background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.2); }

        @media (max-width: 768px) {
            .form-cols {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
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

    <!-- Main Dashboard Content -->
    <main class="main-content">
        <!-- Header -->
        <div class="page-header">
            <div>
                <h2 class="page-title-glow"><?= $page_title ?></h2>
                <p style="color: var(--text-muted); font-size: 14px; margin-top: 4px;">Create and manage specialized services displayed on the frontend shop.</p>
            </div>
            <?php if (isset($_GET['edit']) || (isset($_GET['action']) && $_GET['action'] === 'add')): ?>
                <div>
                    <a href="service_list.php" class="btn-gradient" style="padding: 12px 20px; text-decoration: none;">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                </div>
            <?php else: ?>
                <div>
                    <a href="?action=add" class="btn-gradient" style="padding: 12px 20px; text-decoration: none;">
                        <i class="fas fa-plus-circle"></i> Add Service
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert-success" style="background: rgba(239, 68, 68, 0.1); color: #f87171; border-color: rgba(239, 68, 68, 0.2);">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Add/Edit Form View -->
        <?php if (isset($_GET['edit']) || (isset($_GET['action']) && $_GET['action'] === 'add')): ?>
        <div class="glass-card-3d" style="margin-bottom: 30px;">
            <h3 style="font-size: 19px; color: white; margin-bottom: 25px; display: flex; align-items: center; gap: 8px; font-weight: 700;">
                <i class="fas <?= $edit_s ? 'fa-edit' : 'fa-plus-circle' ?>" style="color: var(--primary);"></i>
                <?= $edit_s ? 'Edit Service Details' : 'Add New Service Package' ?>
            </h3>
            
            <form action="service_list.php" method="POST">
                <?= CSRF::tokenField() ?>
                <?php if ($edit_s): ?>
                    <input type="hidden" name="service_id" value="<?= $edit_s['id'] ?>">
                <?php endif; ?>

                <div class="form-cols">
                    <div class="input-group" style="margin-bottom: 20px;">
                        <label>Service Title</label>
                        <input type="text" name="title" class="input-field" required value="<?= htmlspecialchars($edit_s['title'] ?? '') ?>" placeholder="e.g. MIKROTIK HOTSPOT SETUP">
                    </div>
                    <div class="input-group" style="margin-bottom: 20px;">
                        <label>Price (BDT)</label>
                        <input type="number" name="price" class="input-field" required value="<?= htmlspecialchars($edit_s['price'] ?? '') ?>" placeholder="e.g. 3000">
                    </div>
                </div>

                <div class="form-cols">
                    <div class="input-group" style="margin-bottom: 20px;">
                        <label>Period Label (e.g. One Time, / Month)</label>
                        <input type="text" name="period" class="input-field" required value="<?= htmlspecialchars($edit_s['period'] ?? 'One Time') ?>">
                    </div>
                    <div class="input-group" style="margin-bottom: 20px;">
                        <label>Service Type Badge (e.g. REMOTE SERVICE, PHYSICAL VISIT)</label>
                        <input type="text" name="tagline" class="input-field" required value="<?= htmlspecialchars($edit_s['tagline'] ?? 'REMOTE SERVICE') ?>">
                    </div>
                </div>

                <div class="form-cols">
                    <div class="input-group" style="margin-bottom: 20px;">
                        <label>Icon (FontAwesome Class e.g. fa-wifi, fa-desktop)</label>
                        <input type="text" name="icon" class="input-field" required value="<?= htmlspecialchars($edit_s['icon'] ?? 'fa-wifi') ?>">
                    </div>
                    <div class="input-group" style="margin-bottom: 20px;">
                        <label>Button Theme Color</label>
                        <input type="color" name="button_color" class="input-field" style="height: 48px; padding: 5px; cursor: pointer;" value="<?= htmlspecialchars($edit_s['button_color'] ?? '#ff8a65') ?>">
                    </div>
                </div>

                <div class="input-group" style="margin-bottom: 20px;">
                    <label style="display: flex; justify-content: space-between; align-items: center;">
                        <span>Features / Bullet Points</span>
                        <span style="font-size: 11px; color: var(--primary); font-weight: 600;">Add, Edit & Delete items below</span>
                    </label>
                    
                    <div id="featuresListContainer" style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 12px;">
                        <!-- Dynamic Feature Rows will be inserted here -->
                    </div>

                    <button type="button" onclick="addFeatureRow('')" class="btn-cancel" style="padding: 8px 16px; font-size: 13px; border-style: dashed; width: 100%;">
                        <i class="fas fa-plus" style="color: var(--primary);"></i> Add New Feature
                    </button>

                    <!-- Hidden textarea that compiles all features into lines before submit -->
                    <textarea name="features" id="hiddenFeaturesInput" style="display: none;"></textarea>
                </div>

                <div class="input-group" style="margin-bottom: 25px;">
                    <label>Sort Order</label>
                    <input type="number" name="sort_order" class="input-field" value="<?= htmlspecialchars($edit_s['sort_order'] ?? '0') ?>">
                </div>

                <div style="display: flex; gap: 12px; margin-top: 20px;">
                    <button type="submit" name="<?= $edit_s ? 'edit_service' : 'add_service' ?>" class="btn-gradient" style="padding: 12px 28px;">
                        <i class="fas fa-save"></i>
                        <?= $edit_s ? 'Update Service' : 'Create Service' ?>
                    </button>
                    <a href="service_list.php" class="btn-cancel" style="padding: 12px 28px;">Cancel</a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- List Grid View -->
        <?php if (!isset($_GET['edit']) && (!isset($_GET['action']) || $_GET['action'] !== 'add')): ?>
        <h3 style="font-size: 19px; color: white; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; font-weight: 700;">
            <i class="fas fa-list-ul" style="color: var(--primary);"></i>
            Existing Services & Packages
        </h3>

        <div class="services-grid">
            <?php foreach ($services as $svc): 
                $btn_color = $svc['button_color'] ?: '#6366f1';
                $glow_color = $btn_color . '44';
            ?>
                <div class="service-card" style="--btn-color: <?= $btn_color ?>; --btn-glow: <?= $glow_color ?>;">
                    <div class="service-card-inner">
                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 22px;">
                            <div style="display: flex; align-items: center; gap: 16px;">
                                <div class="icon-box-3d" style="color: <?= $btn_color ?>; border-color: <?= $btn_color ?>44; background: <?= $btn_color ?>15;">
                                    <i class="fas <?= htmlspecialchars($svc['icon']) ?>"></i>
                                </div>
                                <div>
                                    <h4 style="color: white; font-size: 17px; font-weight: 800; margin: 0; letter-spacing: -0.3px;"><?= htmlspecialchars($svc['title']) ?></h4>
                                    <span style="font-size: 9.5px; color: <?= $btn_color ?>; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;"><?= htmlspecialchars($svc['tagline']) ?></span>
                                </div>
                            </div>
                            <div style="display: flex; gap: 8px;">
                                <a href="?edit=<?= $svc['id'] ?>" class="action-link edit" title="Edit"><i class="fas fa-edit"></i></a>
                                <form action="service_list.php" method="POST" onsubmit="return confirm('Delete this service package?');" style="margin: 0; display: inline;">
                                    <?= CSRF::tokenField() ?>
                                    <input type="hidden" name="service_id" value="<?= $svc['id'] ?>">
                                    <button type="submit" name="delete_service" class="action-link delete" title="Delete"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            </div>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <div class="price-badge-3d">
                                <span style="font-size: 22px; font-weight: 800; color: #ff8a65;">৳<?= number_format($svc['price']) ?></span>
                                <span style="font-size: 11px; color: #94a3b8; font-weight: 500;">/ <?= htmlspecialchars($svc['period']) ?></span>
                            </div>
                        </div>

                        <div style="font-size: 13.5px; color: #cbd5e1; line-height: 1.6; border-top: 1px solid rgba(255,255,255,0.06); padding-top: 16px; display: flex; flex-direction: column; gap: 8px;">
                            <?php 
                            $fs = explode("\n", $svc['features']);
                            foreach (array_slice($fs, 0, 3) as $f) {
                                echo '<div style="display: flex; align-items: center; gap: 8px;"><i class="fas fa-check" style="color: #10b981; font-size: 11px;"></i> <span>' . htmlspecialchars(trim($f)) . '</span></div>';
                            }
                            if (count($fs) > 3) echo '<div style="color: #64748b; font-size: 11px; padding-left: 19px; font-weight: 600;">+ ' . (count($fs) - 3) . ' more features</div>';
                            ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </main>

    <script>
        const initialFeatures = <?= json_encode(array_filter(array_map('trim', explode("\n", $edit_s['features'] ?? '')))) ?>;

        function addFeatureRow(text = '') {
            const container = document.getElementById('featuresListContainer');
            if (!container) return;

            const div = document.createElement('div');
            div.className = 'feature-row';
            div.style.cssText = 'display: flex; gap: 8px; align-items: center;';

            div.innerHTML = `
                <div style="background: rgba(99, 102, 241, 0.1); border: 1px solid rgba(99, 102, 241, 0.2); width: 32px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: 12px; flex-shrink: 0;">
                    <i class="fas fa-check"></i>
                </div>
                <input type="text" class="input-field feature-item-input" value="${escapeHtml(text)}" placeholder="Enter feature bullet point..." style="flex: 1; padding: 9px 14px;">
                <button type="button" onclick="this.parentElement.remove()" class="action-link delete" title="Delete feature" style="width: 38px; height: 38px; flex-shrink: 0;">
                    <i class="fas fa-trash-alt"></i>
                </button>
            `;
            container.appendChild(div);
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        document.addEventListener("DOMContentLoaded", () => {
            const container = document.getElementById('featuresListContainer');
            if (container) {
                if (initialFeatures.length > 0) {
                    initialFeatures.forEach(f => addFeatureRow(f));
                } else {
                    addFeatureRow('');
                }

                // Compile items into text before submit
                const form = container.closest('form');
                if (form) {
                    form.addEventListener('submit', function(e) {
                        const inputs = container.querySelectorAll('.feature-item-input');
                        const featuresList = [];
                        inputs.forEach(input => {
                            const val = input.value.trim();
                            if (val) featuresList.push(val);
                        });
                        document.getElementById('hiddenFeaturesInput').value = featuresList.join("\n");
                    });
                }
            }

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('action') && urlParams.get('action') === 'add') {
                const titleInput = document.querySelector('input[name="title"]');
                if (titleInput) {
                    titleInput.focus();
                }
            }
        });

        // Instant Navigation Switch for Services Page Links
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
