<?php
// company/pppoe/profiles.php
$company  = $company ?? [];
$router   = $router ?? [];
$profiles = $profiles ?? [];
$success  = $success ?? null;
$error    = $error ?? null;
$current_page = 'profiles';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'Company') ?> | PPPoE Profiles</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        /* ── Page Hero ── */
        .hs-hero {
            background: #0f172a;
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 28px 32px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .hs-hero::before {
            content: '';
            position: absolute;
            top: -60px; right: -60px;
            width: 220px; height: 220px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .hs-hero-left h1 {
            font-size: 22px;
            font-weight: 800;
            color: #fff;
            margin: 0 0 4px 0;
        }
        .hs-hero-left p {
            font-size: 13px;
            color: rgba(255,255,255,0.75);
            margin: 0;
        }
        .hs-hero-badge {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 10px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-add-hs {
            background: var(--primary, #6366f1);
            border: 1.5px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            color: #fff;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            white-space: nowrap;
            position: relative;
            z-index: 1;
        }
        .btn-add-hs:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(99,102,241,0.25);
        }

        /* ── Table Toolbar ── */
        .hs-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .hs-count-badge {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            background: var(--card-bg, rgba(15, 23, 42, 0.75));
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            padding: 6px 12px;
        }

        /* ── Table ── */
        .hs-table-wrap {
            background: var(--card-bg, rgba(15, 23, 42, 0.75));
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            overflow: hidden;
        }
        .hs-table {
            width: 100%;
            border-collapse: collapse;
        }
        .hs-table thead th {
            padding: 13px 16px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: var(--text-muted);
            background: var(--bg-dark, #0f172a);
            border-bottom: 1px solid var(--glass-border);
            white-space: nowrap;
            text-align: left;
        }
        .hs-table tbody tr {
            border-bottom: 1px solid rgba(255,255,255,0.04);
            transition: background 0.15s;
        }
        .hs-table tbody tr:last-child { border-bottom: none; }
        .hs-table tbody tr:hover {
            background: rgba(99,102,241,0.05);
        }
        .hs-table td {
            padding: 13px 16px;
            font-size: 13.5px;
            vertical-align: middle;
            color: #cbd5e1;
        }
        .hs-username {
            font-weight: 700;
            color: var(--primary, #6366f1);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .hs-username-avatar {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: rgba(99,102,241,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            color: var(--primary, #6366f1);
            flex-shrink: 0;
        }
        .hs-profile-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            background: rgba(99,102,241,0.1);
            color: var(--primary, #6366f1);
            border: 1px solid rgba(99,102,241,0.2);
        }
        .hs-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            justify-content: flex-end;
        }
        .hs-btn-edit {
            width: 32px; height: 32px;
            border-radius: 8px;
            background: rgba(59,130,246,0.1);
            border: 1px solid rgba(59,130,246,0.2);
            color: #3b82f6;
            display: flex; align-items: center; justify-content: center;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.2s;
        }
        .hs-btn-edit:hover {
            background: rgba(59,130,246,0.25);
            transform: scale(1.1);
        }
        .hs-btn-del {
            width: 32px; height: 32px;
            border-radius: 8px;
            background: rgba(239,68,68,0.1);
            border: 1px solid rgba(239,68,68,0.2);
            color: #ef4444;
            display: flex; align-items: center; justify-content: center;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.2s;
        }
        .hs-btn-del:hover {
            background: rgba(239,68,68,0.25);
            transform: scale(1.1);
        }

        /* ── Empty State ── */
        .hs-empty {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        .hs-empty i { font-size: 52px; opacity: 0.15; margin-bottom: 16px; display: block; }
        .hs-empty p { margin: 4px 0; }

        /* ── Alerts ── */
        .hs-alert {
            border-radius: 12px;
            padding: 13px 18px;
            margin-bottom: 16px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .hs-alert-success { background: rgba(16,185,129,0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.25); }
        .hs-alert-error   { background: rgba(239,68,68,0.1);  color: #ef4444; border: 1px solid rgba(239,68,68,0.25); }
    </style>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>

    <main class="main-content">

        <!-- Hero Header -->
        <div class="hs-hero">
            <div class="hs-hero-left">
                <div class="hs-hero-badge" style="margin-bottom:10px; display:inline-flex;">
                    <i class="fas fa-layer-group"></i> PPPoE Profiles
                </div>
                <h1>PPPoE Profiles</h1>
                <p>Manage PPPoE service plans on <strong style="color:#fff;"><?= htmlspecialchars($router['name'] ?? 'Router') ?></strong></p>
            </div>
            <a href="<?= function_exists('base_url') ? base_url('company/pppoe/profiles/add') : 'add.php' ?>" class="btn-add-hs">
                <i class="fas fa-plus"></i> Add Profile
            </a>
        </div>

        <!-- Alerts -->
        <?php if ($success): ?>
            <div class="hs-alert hs-alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="hs-alert hs-alert-error"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Table Toolbar -->
        <div class="hs-toolbar" style="justify-content: flex-end;">
            <div class="hs-count-badge">
                Total: <strong><?= count($profiles) ?></strong> profiles
            </div>
        </div>

        <!-- Data Table -->
        <div class="hs-table-wrap">
            <table class="hs-table">
                <thead>
                    <tr>
                        <th style="padding-left: 18px;">#</th>
                        <th>Name</th>
                        <th>Local Address</th>
                        <th>Remote Address</th>
                        <th>Rate Limit</th>
                        <th>Only One</th>
                        <th style="text-align: right; padding-right: 18px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($profiles) > 0): ?>
                        <?php foreach ($profiles as $i => $p): ?>
                            <tr>
                                <td style="color:var(--text-muted); font-size:12px; padding-left: 18px;"><?= $i + 1 ?></td>
                                <td>
                                    <div class="hs-username">
                                        <div class="hs-username-avatar" style="background:rgba(168,85,247,0.15); color:#a855f7;"><?= strtoupper(substr($p['name'], 0, 1)) ?></div>
                                        <?= htmlspecialchars($p['name']) ?>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($p['local-address'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($p['remote-address'] ?? '—') ?></td>
                                <td>
                                    <span class="hs-profile-badge">
                                        <i class="fas fa-gauge" style="font-size:9px;"></i>
                                        <?= htmlspecialchars($p['rate-limit'] ?? 'Unlimited') ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="font-size:12.5px; text-transform: capitalize; color:var(--text-muted);">
                                        <?= htmlspecialchars($p['only-one'] ?? 'default') ?>
                                    </span>
                                </td>
                                <td style="padding-right: 18px;">
                                    <div class="hs-actions">
                                        <?php if ($p['name'] !== 'default' && $p['name'] !== 'default-encryption'): ?>
                                            <a href="<?= function_exists('base_url') ? base_url('company/pppoe/profiles/add?pid=' . urlencode($p['.id'] ?? '')) : 'add.php?pid=' . urlencode($p['.id'] ?? '') ?>" class="hs-btn-edit" title="Edit Profile">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <a href="<?= function_exists('base_url') ? base_url('company/pppoe/profiles?action=delete&uid=' . urlencode($p['.id'] ?? '')) : 'index.php?action=delete&uid=' . urlencode($p['.id'] ?? '') ?>"
                                                class="hs-btn-del" title="Delete Profile"
                                                onclick="return confirm('Delete profile <?= addslashes(htmlspecialchars($p['name'])) ?>?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <span style="color:var(--text-muted); font-size:11px; opacity:0.5;">System Default</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7">
                            <div class="hs-empty">
                                <i class="fas fa-ghost"></i>
                                <p style="font-weight:600; font-size:15px;">No profiles found</p>
                                <p style="font-size:13px;">Please check router connectivity.</p>
                            </div>
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</body>

</html>