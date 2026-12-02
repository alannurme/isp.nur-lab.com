<?php
// company/hotspot/download_template.php
$company      = $company ?? [];
$site_name    = $site_name ?? 'ISP';
$file_list    = $file_list ?? [];
$total_size   = $total_size ?? 0;
$total_files  = $total_files ?? 0;
$load_error   = $load_error ?? '';
$all_profiles = $all_profiles ?? [];
$current_page = 'download_template';

if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $precision = 2) {
        if ($bytes <= 0) return '0 B';
        $base = log($bytes, 1024);
        $suffixes = array('B', 'KB', 'MB', 'GB', 'TB');
        return round(pow(1024, $base - floor($base)), $precision) . ' ' . $suffixes[floor($base)];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotspot Template | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/pwa_tags.php')) include ROOTPATH . 'includes/pwa_tags.php'; ?>
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        /* ── Hero ── */
        .dt-hero {
            background: #0f172a;
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 30px 36px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }
        .dt-hero::before {
            content: '';
            position: absolute;
            top: -50px; right: -50px;
            width: 200px; height: 200px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .dt-hero::after {
            content: '';
            position: absolute;
            bottom: -30px; left: 35%;
            width: 130px; height: 130px;
            background: rgba(255,255,255,0.04);
            border-radius: 50%;
        }
        .dt-hero-left h1 {
            font-size: 22px;
            font-weight: 800;
            color: #fff;
            margin: 0 0 5px 0;
        }
        .dt-hero-left p {
            font-size: 13px;
            color: rgba(255,255,255,0.75);
            margin: 0;
        }
        .dt-hero-tag {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 8px;
            padding: 5px 12px;
            font-size: 11px;
            font-weight: 700;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .dt-hero-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
            position: relative;
            z-index: 1;
        }
        .dt-btn-preview {
            background: rgba(255,255,255,0.18);
            backdrop-filter: blur(8px);
            border: 1.5px solid rgba(255,255,255,0.35);
            border-radius: 10px;
            color: #fff;
            padding: 9px 18px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 7px;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .dt-btn-preview:hover { background: rgba(255,255,255,0.28); transform: translateY(-1px); }
        .dt-btn-edit {
            background: rgba(255,255,255,0.08);
            border: 1.5px solid rgba(255,255,255,0.2);
            border-radius: 10px;
            color: rgba(255,255,255,0.85);
            padding: 9px 18px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 7px;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .dt-btn-edit:hover { background: rgba(255,255,255,0.16); }
        .dt-badge-active {
            background: rgba(16,185,129,0.2);
            border: 1px solid rgba(16,185,129,0.4);
            color: #10b981;
            border-radius: 20px;
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }
        .dt-pulse {
            width: 7px; height: 7px;
            background: #10b981;
            border-radius: 50%;
            animation: dtPulse 1.6s infinite;
        }
        @keyframes dtPulse {
            0%   { box-shadow: 0 0 0 0 rgba(16,185,129,0.7); }
            70%  { box-shadow: 0 0 0 6px rgba(16,185,129,0); }
            100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); }
        }

        /* ── Stats Strip ── */
        .dt-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .dt-stat {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 14px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: transform 0.2s;
        }
        .dt-stat:hover { transform: translateY(-2px); }
        .dt-stat-icon {
            width: 44px; height: 44px;
            border-radius: 11px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .dt-stat-label {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 3px;
        }
        .dt-stat-value {
            font-size: 17px;
            font-weight: 700;
            margin: 0;
            color: #fff;
        }

        /* ── Section Cards ── */
        .dt-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 18px;
            padding: 28px;
            margin-bottom: 22px;
        }
        .dt-card-title {
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 6px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #fff;
        }
        .dt-card-sub {
            font-size: 13px;
            color: var(--text-muted);
            margin: 0 0 20px 0;
            line-height: 1.5;
        }

        /* ── Package Selector ── */
        .dt-pkg-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
        }
        .dt-pkg-label {
            display: flex;
            align-items: center;
            gap: 12px;
            background: var(--bg-dark, #0f172a);
            border: 1.5px solid var(--glass-border);
            padding: 13px 16px;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .dt-pkg-label:hover {
            border-color: rgba(99,102,241,0.4);
            background: rgba(99,102,241,0.04);
        }
        .dt-pkg-label input[type="checkbox"] {
            width: 17px; height: 17px;
            accent-color: var(--primary, #6366f1);
            flex-shrink: 0;
        }
        .dt-pkg-name {
            font-weight: 600;
            font-size: 13px;
            color: #fff;
        }
        .dt-pkg-meta {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 2px;
        }

        /* ── Download Action Zone ── */
        .dt-download-zone {
            background: linear-gradient(135deg, rgba(99,102,241,0.07) 0%, rgba(168,85,247,0.07) 100%);
            border: 1.5px solid rgba(99,102,241,0.2);
            border-radius: 18px;
            padding: 36px 28px;
            text-align: center;
            margin-bottom: 22px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
        }
        .dt-dz-icon {
            width: 72px; height: 72px;
            border-radius: 20px;
            background: rgba(99,102,241,0.12);
            border: 1px solid rgba(99,102,241,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            color: var(--primary, #6366f1);
            filter: drop-shadow(0 0 12px rgba(99,102,241,0.35));
        }
        .dt-dz-title {
            font-size: 20px;
            font-weight: 800;
            margin: 0;
            color: #fff;
        }
        .dt-dz-desc {
            font-size: 13px;
            color: var(--text-muted);
            max-width: 480px;
            margin: 0;
            line-height: 1.6;
        }
        .dt-download-btn {
            background: linear-gradient(135deg, var(--primary, #6366f1), #a855f7);
            border: none;
            border-radius: 12px;
            color: white;
            padding: 14px 36px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            box-shadow: 0 8px 24px rgba(99,102,241,0.35);
            transition: all 0.25s;
            font-family: 'Inter', sans-serif;
        }
        .dt-download-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 32px rgba(99,102,241,0.5);
            filter: brightness(1.08);
        }

        /* ── Branding Panel ── */
        .dt-branding-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 16px;
        }
        .dt-brand-item {
            background: var(--bg-dark, #0f172a);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 20px;
        }
        .dt-brand-item-label {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }
        .dt-applied-badge {
            background: rgba(16,185,129,0.1);
            color: #10b981;
            border: 1px solid rgba(16,185,129,0.2);
            font-size: 10px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .dt-warn-badge {
            background: rgba(245,158,11,0.1);
            color: #f59e0b;
            border: 1px solid rgba(245,158,11,0.2);
            font-size: 10px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        /* ── File Table ── */
        .dt-table-wrap {
            background: var(--bg-dark, #0f172a);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            overflow: hidden;
            margin-top: 4px;
        }
        .dt-table {
            width: 100%;
            border-collapse: collapse;
        }
        .dt-table thead th {
            padding: 12px 16px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--text-muted);
            background: rgba(99,102,241,0.04);
            border-bottom: 1px solid var(--glass-border);
            white-space: nowrap;
            text-align: left;
        }
        .dt-table tbody tr {
            border-bottom: 1px solid rgba(255,255,255,0.04);
            transition: background 0.15s;
        }
        .dt-table tbody tr:last-child { border-bottom: none; }
        .dt-table tbody tr:hover { background: rgba(99,102,241,0.04); }
        .dt-table td {
            padding: 12px 16px;
            font-size: 13px;
            vertical-align: middle;
            color: #cbd5e1;
        }
        .dt-ext-badge {
            font-size: 10px;
            text-transform: uppercase;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 4px;
            background: var(--card-bg);
            color: var(--text-muted);
            border: 1px solid var(--glass-border);
        }
        .dt-edit-link {
            color: var(--primary, #6366f1);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 6px;
            background: rgba(99,102,241,0.08);
            border: 1px solid rgba(99,102,241,0.2);
            transition: all 0.2s;
        }
        .dt-edit-link:hover {
            background: rgba(99,102,241,0.18);
        }
        .dt-readonly {
            font-size: 11px;
            color: var(--text-muted);
            opacity: 0.55;
        }

        /* ── Alert ── */
        .dt-alert-error {
            background: rgba(239,68,68,0.1);
            color: #fca5a5;
            border: 1px solid rgba(239,68,68,0.2);
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .dt-hero { flex-direction: column; align-items: flex-start; }
            .dt-hero-actions { flex-wrap: wrap; }
            .dt-table-wrap { overflow-x: auto; }
            .dt-table { white-space: nowrap; }
        }
    </style>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>

    <main class="main-content">

        <!-- Hero -->
        <div class="dt-hero">
            <div class="dt-hero-left">
                <div class="dt-hero-tag"><i class="fas fa-wifi"></i> Hotspot Template</div>
                <h1>Hotspot Login Template</h1>
                <p>Inspect, customize and download the official MikroTik hotspot template.</p>
            </div>
            <div class="dt-hero-actions">
                <a href="<?= function_exists('base_url') ? base_url('company/hotspot/preview') : 'preview.php' ?>" target="_blank" class="dt-btn-preview" id="previewBtn">
                    <i class="fas fa-eye"></i> Live Preview
                </a>
                <a href="<?= function_exists('base_url') ? base_url('company/hotspot/edit_template') : 'edit_template.php' ?>" class="dt-btn-edit" id="editBtn">
                    <i class="fas fa-code"></i> Edit Files
                </a>
                <span class="dt-badge-active">
                    <span class="dt-pulse"></span> Template Active
                </span>
            </div>
        </div>

        <!-- Stats Strip -->
        <div class="dt-stats">
            <div class="dt-stat">
                <div class="dt-stat-icon" style="background:rgba(99,102,241,0.12); color:#6366f1;">
                    <i class="fas fa-folder-open"></i>
                </div>
                <div>
                    <p class="dt-stat-label">Template Source</p>
                    <h4 class="dt-stat-value">Axoma/hotspot</h4>
                </div>
            </div>
            <div class="dt-stat">
                <div class="dt-stat-icon" style="background:rgba(16,185,129,0.12); color:#10b981;">
                    <i class="fas fa-file-code"></i>
                </div>
                <div>
                    <p class="dt-stat-label">Total Files</p>
                    <h4 class="dt-stat-value"><?= number_format($total_files) ?> Files</h4>
                </div>
            </div>
            <div class="dt-stat">
                <div class="dt-stat-icon" style="background:rgba(245,158,11,0.12); color:#f59e0b;">
                    <i class="fas fa-weight-hanging"></i>
                </div>
                <div>
                    <p class="dt-stat-label">Total Size</p>
                    <h4 class="dt-stat-value"><?= formatBytes($total_size) ?></h4>
                </div>
            </div>
            <div class="dt-stat">
                <div class="dt-stat-icon" style="background:rgba(59,130,246,0.12); color:#3b82f6;">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div>
                    <p class="dt-stat-label">Packages</p>
                    <h4 class="dt-stat-value"><?= count($all_profiles) ?> Active</h4>
                </div>
            </div>
        </div>

        <!-- Error Alert -->
        <?php if ($load_error): ?>
            <div class="dt-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <?= htmlspecialchars($load_error) ?>
            </div>
        <?php endif; ?>

        <form action="<?= function_exists('base_url') ? base_url('company/hotspot/download_template') : 'download_template.php' ?>" method="GET" id="downloadForm">
            <input type="hidden" name="action" value="download">

            <!-- Package Selector -->
            <div class="dt-card">
                <h3 class="dt-card-title">
                    <i class="fas fa-list-check" style="color:#6366f1;"></i>
                    Select Packages to Include
                </h3>
                <p class="dt-card-sub">Choose which internet packages to display on the hotspot portal's pricing page. Unchecked items will be hidden from the downloaded template.</p>
                <div class="dt-pkg-grid">
                    <?php foreach ($all_profiles as $p): ?>
                        <label class="dt-pkg-label">
                            <input type="checkbox" name="selected_packages[]" value="<?= $p['id'] ?>" checked>
                            <div>
                                <div class="dt-pkg-name"><?= htmlspecialchars($p['name']) ?></div>
                                <div class="dt-pkg-meta">
                                    BDT <?= number_format($p['price'], 0) ?> &nbsp;•&nbsp; <?= htmlspecialchars($p['validity']) ?>
                                    &nbsp;•&nbsp; <span style="color:var(--primary);"><?= strtoupper($p['type']) ?></span>
                                </div>
                            </div>
                        </label>
                    <?php endforeach; ?>
                    <?php if (empty($all_profiles)): ?>
                        <div style="grid-column:1/-1; text-align:center; color:var(--text-muted); padding:24px 0; font-size:13px;">
                            No voucher profiles yet.
                            <a href="<?= function_exists('base_url') ? base_url('company/vouchers/profiles') : '../vouchers/profiles.php' ?>" style="color:var(--primary); font-weight:600; text-decoration:underline; margin-left:4px;">Create Profiles</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Download Action Zone -->
            <div class="dt-download-zone">
                <div class="dt-dz-icon"><i class="fas fa-file-zipper"></i></div>
                <h3 class="dt-dz-title">Download Axoma Template</h3>
                <p class="dt-dz-desc">
                    Download the complete hotspot login template as a ZIP archive. It includes modern HTML, CSS, and JS files — pre-injected with your company branding, logo, and selected packages. Upload directly to your MikroTik router.
                </p>
                <button type="submit" class="dt-download-btn">
                    <i class="fas fa-cloud-arrow-down"></i> Download Template (.zip)
                </button>
            </div>
        </form>

        <!-- Branding Status -->
        <div class="dt-card">
            <h3 class="dt-card-title">
                <i class="fas fa-wand-magic-sparkles" style="color:#a855f7;"></i>
                White-Label & Branding Status
            </h3>
            <p class="dt-card-sub">The following business details are automatically injected into every file when you download the template.</p>
            <div class="dt-branding-grid">
                <!-- Company Name -->
                <div class="dt-brand-item">
                    <div class="dt-brand-item-label">Injected Company Name</div>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                        <span style="font-size:18px; font-weight:700; color: #fff;"><?= htmlspecialchars($company['company_name'] ?? 'Demo ISP') ?></span>
                        <span class="dt-applied-badge"><i class="fas fa-check"></i> Applied</span>
                    </div>
                    <p style="font-size:12px; color:var(--text-muted); margin:10px 0 0; line-height:1.4;">
                        Replaces all "NUR-LAB" branding across all hotspot pages.
                    </p>
                </div>
                <!-- Phone -->
                <div class="dt-brand-item">
                    <div class="dt-brand-item-label">Contact Phone</div>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                        <span style="font-size:16px; font-weight:700; color: #fff;"><?= htmlspecialchars($company['phone'] ?? '—') ?></span>
                        <?php if (!empty($company['phone'])): ?>
                            <span class="dt-applied-badge"><i class="fas fa-check"></i> Applied</span>
                        <?php else: ?>
                            <span class="dt-warn-badge"><i class="fas fa-exclamation"></i> Missing</span>
                        <?php endif; ?>
                    </div>
                    <p style="font-size:12px; color:var(--text-muted); margin:10px 0 0;">Replaces default contact number on template pages.</p>
                </div>
                <!-- Logo -->
                <div class="dt-brand-item">
                    <div class="dt-brand-item-label">Active Hotspot Logo</div>
                    <?php
                    $ht_logo_val = $company['logo'] ?? '';
                    $ht_has_logo = !empty($ht_logo_val) && (preg_match('/^https?:\/\//i', $ht_logo_val) || file_exists(realpath(ROOTPATH . $ht_logo_val)));
                    $ht_logo_src = $ht_has_logo ? (preg_match('/^https?:\/\//i', $ht_logo_val) ? $ht_logo_val : (function_exists('base_url') ? base_url($ht_logo_val) : '../../' . $ht_logo_val)) : '';
                    ?>
                    <?php if ($ht_has_logo): ?>
                        <div style="display:flex; align-items:center; gap:14px; margin-top:4px;">
                            <div style="width:48px; height:48px; background:var(--card-bg); border:1px solid var(--glass-border); border-radius:10px; display:flex; align-items:center; justify-content:center; overflow:hidden; padding:4px;">
                                <img src="<?= htmlspecialchars($ht_logo_src) ?>" style="max-width:100%; max-height:100%; object-fit:contain;">
                            </div>
                            <div>
                                <span class="dt-applied-badge" style="margin-bottom:4px; display:inline-flex;"><i class="fas fa-check-circle"></i> Custom Logo Active</span>
                                <p style="font-size:12px; color:var(--text-muted); margin:4px 0 0;">Packed into the ZIP archive.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div style="display:flex; align-items:flex-start; gap:12px; margin-top:6px;">
                            <div style="width:44px; height:44px; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.2); border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:18px; color:#f87171; flex-shrink:0;">
                                <i class="fas fa-image-slash"></i>
                            </div>
                            <div>
                                <span class="dt-warn-badge" style="margin-bottom:5px; display:inline-flex;"><i class="fas fa-exclamation-circle"></i> No Custom Logo</span>
                                <p style="font-size:12px; color:#fca5a5; margin:0; line-height:1.4;">
                                    Upload your logo in <a href="<?= function_exists('base_url') ? base_url('company/settings/general') : '../settings/general.php' ?>" style="color:#818cf8; font-weight:600; text-decoration:underline;">Company Settings</a> to enable white-labeling.
                                </p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- File Structure -->
        <div class="dt-card" style="margin-bottom:0;">
            <h3 class="dt-card-title">
                <i class="fas fa-folder-tree" style="color:var(--primary);"></i>
                Template File Structure
            </h3>
            <p class="dt-card-sub">Full list of files included in the downloaded archive. Only official, safe hotspot files are bundled.</p>
            <div class="dt-table-wrap">
                <table class="dt-table">
                    <thead>
                        <tr>
                            <th>Relative Path</th>
                            <th>Type</th>
                            <th>Size</th>
                            <th>Last Modified</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($file_list)): ?>
                            <?php foreach ($file_list as $file): ?>
                                <tr>
                                    <td>
                                        <?php
                                        $icons = [
                                            'html' => '<i class="fab fa-html5" style="color:#e34c26;"></i>',
                                            'css'  => '<i class="fab fa-css3-alt" style="color:#264de4;"></i>',
                                            'js'   => '<i class="fab fa-js" style="color:#f7df1e;"></i>',
                                            'txt'  => '<i class="fas fa-file-lines" style="color:#94a3b8;"></i>',
                                            'ico'  => '<i class="fas fa-image" style="color:#3b82f6;"></i>',
                                            'png'  => '<i class="fas fa-image" style="color:#10b981;"></i>',
                                            'jpg'  => '<i class="fas fa-image" style="color:#10b981;"></i>',
                                        ];
                                        $icon = $icons[$file['type']] ?? '<i class="fas fa-file" style="color:#94a3b8;"></i>';
                                        echo '<span style="margin-right:8px;">' . $icon . '</span>';
                                        echo htmlspecialchars($file['name']);
                                        ?>
                                    </td>
                                    <td><span class="dt-ext-badge"><?= htmlspecialchars($file['type']) ?></span></td>
                                    <td style="color:var(--text-muted); font-size:12px;"><?= formatBytes($file['size']) ?></td>
                                    <td style="color:var(--text-muted); font-size:12px;"><?= date('M d, Y H:i', $file['modified']) ?></td>
                                    <td>
                                        <?php if (in_array($file['type'], ['html', 'css', 'js', 'txt'])): ?>
                                            <a href="<?= function_exists('base_url') ? base_url('company/hotspot/edit_template?file=' . urlencode(substr($file['name'], 8))) : 'edit_template.php?file=' . urlencode(substr($file['name'], 8)) ?>" class="dt-edit-link">
                                                <i class="fas fa-code"></i> Edit
                                            </a>
                                        <?php else: ?>
                                            <span class="dt-readonly">Read Only</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; padding:50px; color:var(--text-muted);">
                                <i class="fas fa-ghost" style="font-size:40px; opacity:0.15; margin-bottom:12px; display:block;"></i>
                                No template files found.
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const checkboxes = document.querySelectorAll('input[name="selected_packages[]"]');
        const previewBtn = document.getElementById('previewBtn');
        const editBtn    = document.getElementById('editBtn');

        function updateQueryUrls() {
            const selected = [];
            checkboxes.forEach(cb => { if (cb.checked) selected.push(cb.value); });

            if (previewBtn) {
                const q = new URLSearchParams();
                q.append('page', 'login.html');
                selected.forEach(id => q.append('selected_packages[]', id));
                previewBtn.href = '<?= function_exists('base_url') ? base_url('company/hotspot/preview') : 'preview.php' ?>?' + q.toString();
            }
            if (editBtn) {
                const q = new URLSearchParams();
                selected.forEach(id => q.append('selected_packages[]', id));
                editBtn.href = '<?= function_exists('base_url') ? base_url('company/hotspot/edit_template') : 'edit_template.php' ?>?' + q.toString();
            }
        }

        checkboxes.forEach(cb => cb.addEventListener('change', updateQueryUrls));
        updateQueryUrls();
    });
    </script>
</body>
</html>