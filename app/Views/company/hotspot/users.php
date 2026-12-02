<?php
// company/hotspot/users.php
$company        = $company ?? [];
$router         = $router ?? [];
$users          = $users ?? [];
$total_users    = $total_users ?? 0;
$total_pages    = $total_pages ?? 1;
$page           = $page ?? 1;
$limit          = $limit ?? 50;
$offset         = $offset ?? 0;
$search         = $search ?? '';
$filter_profile = $filter_profile ?? '';
$profiles       = $profiles ?? [];
$active_hotspot = $active_hotspot ?? 0;
$success        = $success ?? null;
$error          = $error ?? null;
$current_page   = 'users';

if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $precision = 2)
    {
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
    <title><?= htmlspecialchars($company['company_name'] ?? 'Company') ?> | Hotspot Users</title>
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
        .hs-hero::after {
            content: '';
            position: absolute;
            bottom: -40px; left: 40%;
            width: 150px; height: 150px;
            background: rgba(255,255,255,0.04);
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
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            border: 1.5px solid rgba(255,255,255,0.35);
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
            background: rgba(255,255,255,0.32);
            transform: translateY(-2px);
        }

        /* ── Stat Cards ── */
        .hs-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .hs-stat-card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .hs-stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
        }
        .hs-stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .hs-stat-label {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin: 0 0 4px 0;
        }
        .hs-stat-value {
            font-size: 26px;
            font-weight: 800;
            margin: 0;
            line-height: 1;
            color: #fff;
        }

        /* ── Search Bar ── */
        .hs-search-wrap {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 16px 20px;
            margin-bottom: 16px;
            display: flex;
            gap: 12px;
            align-items: center;
        }
        .hs-search-inner {
            position: relative;
            flex: 2;
        }
        .hs-search-inner i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 14px;
            pointer-events: none;
        }
        .hs-search-inner input {
            width: 100%;
            padding: 10px 14px 10px 40px;
            background: var(--bg-dark, #0f172a) !important;
            border: 1.5px solid rgba(99,102,241,0.15) !important;
            border-radius: 10px !important;
            color: #fff !important;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .hs-search-inner input:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.12) !important;
        }
        .hs-search-select {
            flex: 1;
            position: relative;
        }
        .hs-search-select i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 13px;
            pointer-events: none;
        }
        .hs-search-select select {
            width: 100%;
            padding: 10px 14px 10px 38px;
            background: var(--bg-dark, #0f172a) !important;
            border: 1.5px solid rgba(99,102,241,0.15) !important;
            border-radius: 10px !important;
            color: #fff !important;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            outline: none;
            box-sizing: border-box;
            cursor: pointer;
        }
        .btn-search {
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary, #6366f1), #818cf8);
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: transform 0.2s, box-shadow 0.2s;
            white-space: nowrap;
            font-family: 'Inter', sans-serif;
        }
        .btn-search:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(99,102,241,0.3);
        }
        .btn-reset-search {
            padding: 10px 14px;
            background: var(--bg-dark, #0f172a);
            border: 1.5px solid rgba(255,255,255,0.1);
            border-radius: 10px;
            color: var(--text-muted);
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .btn-reset-search:hover {
            border-color: #ef4444;
            color: #ef4444;
        }

        /* ── Table Toolbar ── */
        .hs-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .hs-sync-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--text-muted);
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            padding: 6px 12px;
        }
        .hs-count-badge {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            padding: 6px 12px;
        }

        /* ── Table ── */
        .hs-table-wrap {
            background: var(--card-bg);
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
        .hs-mac {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            color: var(--text-muted);
            background: var(--bg-dark, #0f172a);
            padding: 3px 8px;
            border-radius: 6px;
        }
        .hs-bytes-in  { color: #10b981; font-size: 12px; font-weight: 600; }
        .hs-bytes-out { color: #3b82f6; font-size: 12px; font-weight: 600; }
        .hs-actions { display: flex; align-items: center; gap: 8px; }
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

        /* ── Pagination ── */
        .hs-pagination {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 20px;
        }
        .hs-pg-btn {
            padding: 7px 13px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            border: 1px solid var(--glass-border);
        }
        .hs-pg-btn.active {
            background: var(--primary, #6366f1);
            color: white;
            border-color: var(--primary, #6366f1);
        }
        .hs-pg-btn:not(.active) {
            background: var(--bg-dark, #0f172a);
            color: var(--text-muted);
        }
        .hs-pg-btn:not(.active):hover {
            border-color: var(--primary, #6366f1);
            color: var(--primary, #6366f1);
        }
    </style>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>

    <main class="main-content">

        <!-- Hero Header -->
        <div class="hs-hero">
            <div class="hs-hero-left">
                <div class="hs-hero-badge" style="margin-bottom:10px; display:inline-flex;">
                    <i class="fas fa-wifi"></i> Hotspot Management
                </div>
                <h1>Hotspot User List</h1>
                <p>Managing users on <strong style="color:#fff;"><?= htmlspecialchars($router['name'] ?? 'Router') ?></strong></p>
            </div>
            <a href="<?= function_exists('base_url') ? base_url('company/customers?action=add&type=hotspot&redirect=hotspot') : 'add.php' ?>" class="btn-add-hs">
                <i class="fas fa-user-plus"></i> Add User
            </a>
        </div>

        <!-- Stat Cards -->
        <div class="hs-stats">
            <div class="hs-stat-card">
                <div class="hs-stat-icon" style="background:rgba(99,102,241,0.12); color:#6366f1;">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <p class="hs-stat-label">Total Users</p>
                    <h3 class="hs-stat-value"><?= number_format($total_users) ?></h3>
                </div>
            </div>
            <div class="hs-stat-card">
                <div class="hs-stat-icon" style="background:rgba(16,185,129,0.12); color:#10b981;">
                    <i class="fas fa-circle-dot"></i>
                </div>
                <div>
                    <p class="hs-stat-label">Active Now</p>
                    <h3 class="hs-stat-value" id="top-active-hotspot"><?= number_format($active_hotspot) ?></h3>
                </div>
            </div>
            <div class="hs-stat-card">
                <div class="hs-stat-icon" style="background:rgba(245,158,11,0.12); color:#f59e0b;">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div>
                    <p class="hs-stat-label">Profiles</p>
                    <h3 class="hs-stat-value"><?= count($profiles) ?></h3>
                </div>
            </div>
            <div class="hs-stat-card">
                <div class="hs-stat-icon" style="background:rgba(59,130,246,0.12); color:#3b82f6;">
                    <i class="fas fa-file-lines"></i>
                </div>
                <div>
                    <p class="hs-stat-label">This Page</p>
                    <h3 class="hs-stat-value"><?= count($users) ?></h3>
                </div>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($success): ?>
            <div class="hs-alert hs-alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="hs-alert hs-alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Search Bar -->
        <div class="hs-search-wrap">
            <form method="GET" style="display:contents;">
                <div class="hs-search-inner">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search by username or comment..."
                        value="<?= htmlspecialchars($search) ?>" autocomplete="off">
                </div>
                <div class="hs-search-select">
                    <i class="fas fa-layer-group"></i>
                    <select name="profile">
                        <option value="">All Profiles</option>
                        <?php foreach ($profiles as $p): ?>
                            <option value="<?= htmlspecialchars($p['profile']) ?>" <?= $filter_profile === $p['profile'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['profile']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-search"><i class="fas fa-search"></i> Search</button>
                <?php if (!empty($search) || !empty($filter_profile)): ?>
                    <a href="<?= function_exists('base_url') ? base_url('company/hotspot/users') : 'index.php' ?>" class="btn-reset-search"><i class="fas fa-times"></i> Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Table Toolbar -->
        <div class="hs-toolbar">
            <div class="hs-sync-badge" id="syncIndicator">
                <i class="fas fa-circle" style="font-size:8px; color:#fbbf24;"></i> Syncing...
                <span style="font-size:11px; opacity:0.6;">(Background)</span>
            </div>
            <div class="hs-count-badge">
                Showing <strong><?= count($users) ?></strong> of <strong><?= $total_users ?></strong> users
            </div>
        </div>

        <!-- Data Table -->
        <div class="hs-table-wrap">
            <table class="hs-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Username</th>
                        <th>Profile</th>
                        <th>MAC Address</th>
                        <th>Uptime</th>
                        <th>Data Usage</th>
                        <th>Comment</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) > 0): ?>
                        <?php foreach ($users as $i => $u): ?>
                            <tr>
                                <td style="color:var(--text-muted); font-size:12px;"><?= $offset + $i + 1 ?></td>
                                <td>
                                    <div class="hs-username">
                                        <div class="hs-username-avatar"><?= strtoupper(substr($u['name'] ?? 'U', 0, 1)) ?></div>
                                        <?= htmlspecialchars($u['name'] ?? '') ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="hs-profile-badge">
                                        <i class="fas fa-tag" style="font-size:9px;"></i>
                                        <?= htmlspecialchars($u['profile'] ?? '') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($u['mac_address'])): ?>
                                        <span class="hs-mac"><?= htmlspecialchars($u['mac_address']) ?></span>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted); font-size:12px;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:12px; color:var(--text-muted);">
                                    <i class="fas fa-clock" style="opacity:0.5; margin-right:4px;"></i>
                                    <?= htmlspecialchars($u['uptime'] ?: '—') ?>
                                </td>
                                <td>
                                    <div class="hs-bytes-in"><i class="fas fa-arrow-down"></i> <?= htmlspecialchars(formatBytes($u['bytes_in'] ?? 0)) ?></div>
                                    <div class="hs-bytes-out"><i class="fas fa-arrow-up"></i> <?= htmlspecialchars(formatBytes($u['bytes_out'] ?? 0)) ?></div>
                                </td>
                                <td style="font-size:12px; color:var(--text-muted); max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                    <?= htmlspecialchars($u['comment'] ?: '—') ?>
                                </td>
                                <td style="text-align: right;">
                                    <div class="hs-actions" style="justify-content: flex-end;">
                                        <a href="<?= function_exists('base_url') ? base_url('company/hotspot/users/edit?uid=' . urlencode($u['mikrotik_id'] ?? '')) : 'edit.php?uid=' . urlencode($u['mikrotik_id'] ?? '') ?>" class="hs-btn-edit" title="Edit User">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <a href="<?= function_exists('base_url') ? base_url('company/hotspot/users?action=delete&uid=' . urlencode($u['mikrotik_id'] ?? '')) : 'index.php?action=delete&uid=' . urlencode($u['mikrotik_id'] ?? '') ?>"
                                            class="hs-btn-del" title="Delete User"
                                            onclick="return confirm('Delete user <?= addslashes(htmlspecialchars($u['name'] ?? '')) ?>?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="8">
                            <div class="hs-empty">
                                <i class="fas fa-ghost"></i>
                                <p style="font-weight:600; font-size:15px;">No users found</p>
                                <p style="font-size:13px;">Data syncs automatically in the background.</p>
                            </div>
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="hs-pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&profile=<?= urlencode($filter_profile) ?>"
                        class="hs-pg-btn <?= $i == $page ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    </main>

    <script>
        const syncUrl = '<?= function_exists('base_url') ? base_url('company/api/sync_data.php') : '../../api/sync_data.php' ?>';
        function runSync() {
            const indicator = document.getElementById('syncIndicator');
            fetch(syncUrl)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        indicator.innerHTML = '<i class="fas fa-check-circle" style="color:#10b981;font-size:8px;"></i> Synced <span style="font-size:11px;opacity:0.6;">(Background)</span>';
                        if (data.stats && data.stats.active_hotspot !== undefined) {
                            document.getElementById('top-active-hotspot').textContent = data.stats.active_hotspot;
                        }
                        <?php if (count($users) == 0): ?>
                            if (!sessionStorage.getItem('synced_once')) {
                                sessionStorage.setItem('synced_once', 'true');
                                window.location.reload();
                            }
                        <?php endif; ?>
                    } else {
                        indicator.innerHTML = '<i class="fas fa-exclamation-circle" style="color:#ef4444;font-size:8px;"></i> Sync Failed';
                    }
                })
                .catch(() => {
                    indicator.innerHTML = '<i class="fas fa-exclamation-circle" style="color:#ef4444;font-size:8px;"></i> Connection Error';
                });
        }
        runSync();
        setInterval(runSync, 30000);
    </script>
</body>

</html>