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
$error_msg = $_SESSION['error'] ?? "";
unset($_SESSION['error']);

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (class_exists('CSRF')) {
        CSRF::verifyPost();
    }
    $company_name = $_POST['company_name'] ?? '';
    $contact_person = $_POST['contact_person'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $timezone = $_POST['timezone'] ?? 'Asia/Dhaka';

    try {
        // Handle Logo Upload
        $logo_path = null;
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $fcpath_upload_dir   = (defined('FCPATH') ? rtrim(FCPATH, '/\\') : $project_root . 'public') . '/assets/uploads/logos/';
            $rootpath_upload_dir = $project_root . 'assets/uploads/logos/';

            if (!is_dir($fcpath_upload_dir)) {
                @mkdir($fcpath_upload_dir, 0777, true);
            }
            if (!is_dir($rootpath_upload_dir)) {
                @mkdir($rootpath_upload_dir, 0777, true);
            }

            $file_ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'];
            if (!in_array($file_ext, $allowed_exts)) {
                throw new Exception("Invalid logo file type. Only JPG, JPEG, PNG, GIF, SVG, and WEBP allowed.");
            }
            $new_filename = 'logo_' . $company_id . '_' . time() . '.' . $file_ext;

            if (move_uploaded_file($_FILES['logo']['tmp_name'], $fcpath_upload_dir . $new_filename)) {
                @copy($fcpath_upload_dir . $new_filename, $rootpath_upload_dir . $new_filename);
                $logo_path = 'assets/uploads/logos/' . $new_filename;
                // Update logo in DB
                $db->exec("UPDATE companies SET logo = ? WHERE id = ?", [$logo_path, $company_id]);
            } elseif (move_uploaded_file($_FILES['logo']['tmp_name'], $rootpath_upload_dir . $new_filename)) {
                @copy($rootpath_upload_dir . $new_filename, $fcpath_upload_dir . $new_filename);
                $logo_path = 'assets/uploads/logos/' . $new_filename;
                // Update logo in DB
                $db->exec("UPDATE companies SET logo = ? WHERE id = ?", [$logo_path, $company_id]);
            } else {
                $error_msg = "Failed to upload logo.";
            }
        }

        // Update other info
        $db->exec(
            "UPDATE companies SET company_name = ?, contact_person = ?, email = ?, phone = ?, address = ?, timezone = ? WHERE id = ?",
            [$company_name, $contact_person, $email, $phone, $address, $timezone, $company_id]
        );

        // Handle Domain Request
        if (isset($_POST['requested_domain']) && !empty($_POST['requested_domain'])) {
            $requested_domain = trim($_POST['requested_domain']);
            // Check if already requested or exists
            $existing_request = $db->fetchOne("SELECT id FROM domain_requests WHERE company_id = ? AND requested_domain = ? AND status = 'pending'", [$company_id, $requested_domain]);
            if (!$existing_request) {
                $db->exec("INSERT INTO domain_requests (company_id, requested_domain, status) VALUES (?, ?, 'pending')", [$company_id, $requested_domain]);
                $_SESSION['success'] = "Company information updated and domain request submitted successfully!";
            } else {
                $_SESSION['success'] = "Company information updated successfully!";
            }
        } else {
            $_SESSION['success'] = "Company information updated successfully!";
        }
        header("Location: " . (function_exists('base_url') ? base_url('company/settings/general') : "general.php"));
        exit;
    } catch (Exception $e) {
        $error_msg = "Error updating information: " . $e->getMessage();
    }
}

// Fetch current company data
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

$settings_site = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings_site ? $settings_site['setting_value'] : 'NUR LAB ISP';

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Settings | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/favicon.php')) {
        include __DIR__ . '/../../../includes/favicon.php';
    }
    ?>
    <style>
        /* ── Glass Wrapper ── */
        .glass-panel-wrapper {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            margin-bottom: 24px;
            padding: 30px;
        }
        
        .logo-preview-container {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 16px;
            border: 1px dashed var(--glass-border);
        }
        .logo-preview {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 1px solid var(--glass-border);
        }
        .logo-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .dns-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 13px;
        }
        .dns-table th, .dns-table td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .dns-table th {
            color: var(--text-muted);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }
        .dns-table td {
            color: var(--text-main);
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 11px;
            letter-spacing: 0.5px;
            text-transform: capitalize;
            display: inline-block;
        }
        .status-pending { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245,158,11,0.2); }
        .status-approved { background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16,185,129,0.2); }
        .status-rejected { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.2); }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .glass-panel-wrapper {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .logo-preview-container {
            background: #fafafa !important;
            border: 1px dashed rgba(0,0,0,0.12) !important;
        }
        .logo-preview {
            background: #ffffff !important;
            border: 1px solid rgba(0,0,0,0.1) !important;
        }
        .input-field {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        .dns-table th {
            color: #4f46e5 !important;
            border-bottom: 1px solid rgba(0,0,0,0.06) !important;
        }
        .dns-table td {
            color: #334155 !important;
            border-bottom: 1px solid rgba(0,0,0,0.06) !important;
        }
        .dns-table code {
            background: #f1f5f9 !important;
            color: #0f172a !important;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
        <?php else: ?>
        .glass-panel-wrapper {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .dns-table code {
            background: rgba(0,0,0,0.2) !important;
            color: #fff !important;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
        <?php endif; ?>
    </style>
</head>
<body>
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
        <!-- Header -->
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; gap: 20px; flex-wrap: wrap;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Company Profile Settings</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Manage company logo, addresses, system timezones, and white-label custom domains.</p>
            </div>
        </header>

        <div class="glass-panel-wrapper" style="max-width: 900px;">
            <?php if ($success_msg): ?>
                <div style="padding: 12px 20px; background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(16, 185, 129, 0.2); font-weight:600; font-size:13.5px;">
                    <i class="fas fa-check-circle" style="margin-right:6px;"></i><?= htmlspecialchars($success_msg) ?>
                </div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
                <div style="padding: 12px 20px; background: rgba(239, 68, 68, 0.1); color: #ef4444; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(239, 68, 68, 0.2); font-weight:600; font-size:13.5px;">
                    <i class="fas fa-exclamation-circle" style="margin-right:6px;"></i><?= htmlspecialchars($error_msg) ?>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('company/settings/general') ?>" method="POST" enctype="multipart/form-data">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <div class="logo-preview-container">
                    <div class="logo-preview">
                        <?php 
                        $has_logo = false;
                        if (!empty($company['logo'])) {
                            $check_file = (defined('ROOTPATH') ? ROOTPATH : $project_root) . $company['logo'];
                            $check_file_public = (defined('ROOTPATH') ? ROOTPATH . 'public/' : $project_root . 'public/') . $company['logo'];
                            if (file_exists($check_file) || file_exists($check_file_public)) {
                                $has_logo = true;
                            }
                        }
                        ?>
                        <?php if ($has_logo): ?>
                            <img id="logo-img" src="<?= base_url(htmlspecialchars($company['logo'])) ?>" alt="Logo">
                        <?php else: ?>
                            <img id="logo-img" src="" alt="Logo" style="display:none;">
                            <i id="logo-icon" class="fas fa-image fa-2x" style="color: var(--text-muted);"></i>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label for="logo" class="filter-btn active" style="display: inline-flex; align-items:center; gap:8px; cursor: pointer; border:none; height:38px;">
                            <i class="fas fa-upload"></i> Upload New Logo
                        </label>
                        <input type="file" id="logo" name="logo" hidden accept="image/*">
                        <p style="font-size: 12px; color: var(--text-muted); margin-top: 8px;">Recommended size: 200x200px. PNG or JPG.</p>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom:20px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Company Name</label>
                        <input type="text" name="company_name" class="input-field" value="<?= htmlspecialchars($company['company_name'] ?? '') ?>" required style="border-radius:10px;">
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Contact Person</label>
                        <input type="text" name="contact_person" class="input-field" value="<?= htmlspecialchars($company['contact_person'] ?? '') ?>" style="border-radius:10px;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom:20px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Email Address</label>
                        <input type="email" name="email" class="input-field" value="<?= htmlspecialchars($company['email'] ?? '') ?>" style="border-radius:10px;">
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size:12px; font-weight:600;">Phone Number</label>
                        <input type="text" name="phone" class="input-field" value="<?= htmlspecialchars($company['phone'] ?? '') ?>" style="border-radius:10px;">
                    </div>
                </div>

                <div style="display:flex; flex-direction:column; gap:6px; margin-bottom:20px;">
                    <label style="font-size:12px; font-weight:600;">Address</label>
                    <textarea name="address" class="input-field" rows="3" style="border-radius:10px; padding:10px; min-height:80px;"><?= htmlspecialchars($company['address'] ?? '') ?></textarea>
                </div>

                <div style="display:flex; flex-direction:column; gap:6px; margin-bottom:30px;">
                    <label style="font-size:12px; font-weight:600;">System Timezone</label>
                    <select name="timezone" class="input-field" style="border-radius:10px;">
                        <?php
                        $timezones = DateTimeZone::listIdentifiers();
                        foreach ($timezones as $tz) {
                            $selected = (($company['timezone'] ?? 'Asia/Dhaka') === $tz) ? 'selected' : '';
                            echo "<option value=\"" . htmlspecialchars($tz) . "\" $selected>" . htmlspecialchars($tz) . "</option>";
                        }
                        ?>
                    </select>
                    <p style="font-size: 12px; color: var(--text-muted); margin-top: 5px;">This will adjust all time-based features including customer expiry and automated reminders.</p>
                </div>

                <!-- Custom Domain Setup -->
                <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid var(--glass-border);">
                    <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 20px; display:flex; align-items:center; gap:8px;"><i class="fas fa-globe" style="color:var(--primary);"></i>Custom Domain (White-label)</h3>
                    
                    <div style="background: rgba(99, 102, 241, 0.04); border: 1px solid var(--glass-border); padding: 20px; border-radius: 16px; margin-bottom: 24px;">
                        <h4 style="margin: 0 0 10px 0; font-size:14px; font-weight:700;"><i class="fas fa-circle-info" style="margin-right:6px; color:var(--primary);"></i>DNS Configuration Instructions</h4>
                        <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 15px;">To point your domain or subdomain to this ISP portal, update your domain DNS settings with the following values:</p>
                        <table class="dns-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Host/Name</th>
                                    <th>Value/Target</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>A Record</td>
                                    <td>@ (Root) or subdomain</td>
                                    <td><code><?= $_SERVER['SERVER_ADDR'] ?? 'YOUR_SERVER_IP' ?></code></td>
                                </tr>
                                <tr>
                                    <td>CNAME</td>
                                    <td>www (Optional)</td>
                                    <td><code><?= $_SERVER['HTTP_HOST'] ?? 'localhost' ?></code></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:6px; margin-bottom:20px;">
                        <label style="font-size:12px; font-weight:600;">Request Custom Subdomain / Domain</label>
                        <input type="text" name="requested_domain" class="input-field" placeholder="e.g. portal.yourisp.com" value="<?= htmlspecialchars($company['custom_domain'] ?? '') ?>" style="border-radius:10px;">
                        <p style="font-size: 12px; color: var(--text-muted); margin-top: 5px;">Once submitted, the administrator will review and verify your DNS setup.</p>
                    </div>

                    <?php
                    $requests = $db->fetchAll("SELECT * FROM domain_requests WHERE company_id = ? ORDER BY created_at DESC", [$company_id]);
                    if ($requests):
                    ?>
                    <div style="margin-top: 24px;">
                        <h4 style="font-size: 13px; font-weight: 700; margin-bottom: 12px;">Recent Requests Log</h4>
                        <table class="dns-table">
                            <thead>
                                <tr>
                                    <th>Domain</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($requests as $req): ?>
                                <tr>
                                    <td style="font-weight:600; font-family:monospace;"><?= htmlspecialchars($req['requested_domain']) ?></td>
                                    <td><span class="status-badge status-<?= $req['status'] ?>"><?= htmlspecialchars($req['status']) ?></span></td>
                                    <td style="color: var(--text-muted); font-size:12.5px;"><?= date('d M Y', strtotime($req['created_at'])) ?></td>
                                </tr>
                                <?php if (!empty($req['admin_notes'])): ?>
                                <tr style="border: none;">
                                    <td colspan="3" style="font-size: 12px; color: #ef4444; padding-top: 0; font-weight:600;">Note: <?= htmlspecialchars($req['admin_notes']) ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>

                <div style="margin-top: 30px; display:flex; justify-content:flex-end;">
                    <button type="submit" class="filter-btn active" style="height:42px; border:none; cursor:pointer; padding:0 30px; font-weight:700;">Save Changes</button>
                </div>
            </form>
        </div>
    </main>

    <script>
        // File selection and instant image preview
        document.getElementById('logo').onchange = function () {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                const label = document.querySelector('label[for="logo"]');
                label.innerHTML = '<i class="fas fa-check"></i> ' + file.name;
                label.style.background = '#10b981';

                const reader = new FileReader();
                reader.onload = function (e) {
                    const img = document.getElementById('logo-img');
                    const icon = document.getElementById('logo-icon');
                    if (img) {
                        img.src = e.target.result;
                        img.style.display = 'block';
                    }
                    if (icon) {
                        icon.style.display = 'none';
                    }
                };
                reader.readAsDataURL(file);
            }
        };
    </script>
</body>
</html>