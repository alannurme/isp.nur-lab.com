<?php
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
}

$current_page = 'php_extensions.php';

// Required Extensions Checklist
$required_extensions = [
    'curl'      => ['name' => 'cURL', 'desc' => 'Required for API requests, bKash/Nagad/MikroTik communication.', 'icon' => 'fas fa-globe'],
    'mbstring'  => ['name' => 'Mbstring', 'desc' => 'Required for multi-byte string handling and Unicode characters.', 'icon' => 'fas fa-font'],
    'mysqli'    => ['name' => 'MySQLi / PDO', 'desc' => 'Required for MySQL Database connections and query executions.', 'icon' => 'fas fa-database'],
    'json'      => ['name' => 'JSON', 'desc' => 'Required for parsing and encoding JSON API responses.', 'icon' => 'fas fa-code'],
    'opcache'   => ['name' => 'Zend OPcache', 'desc' => 'Recommended for extreme high-speed PHP performance & caching.', 'icon' => 'fas fa-bolt'],
    'redis'     => ['name' => 'Redis Extension', 'desc' => 'Optional for high-performance memory caching and session storage.', 'icon' => 'fas fa-memory'],
    'fileinfo'  => ['name' => 'FileInfo', 'desc' => 'Required for file upload mime-type verification & media handling.', 'icon' => 'fas fa-file'],
    'gd'        => ['name' => 'GD Library', 'desc' => 'Required for image processing, QR codes, and voucher rendering.', 'icon' => 'fas fa-image'],
    'zip'       => ['name' => 'Zip', 'desc' => 'Required for system updates, backup extractions, and archiving.', 'icon' => 'fas fa-file-archive'],
    'openssl'   => ['name' => 'OpenSSL', 'desc' => 'Required for SSL encryption, secure API calls, and payload hashing.', 'icon' => 'fas fa-lock'],
    'bcmath'    => ['name' => 'BCMath', 'desc' => 'Required for high-precision mathematics and financial gateway calculations.', 'icon' => 'fas fa-calculator'],
    'xml'       => ['name' => 'XML', 'desc' => 'Required for XML document parsing and legacy API payloads.', 'icon' => 'fas fa-file-code'],
];

$opcache_enabled = function_exists('opcache_get_status') && is_array(opcache_get_status(false)) && (opcache_get_status(false)['opcache_enabled'] ?? false);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Extensions | Super Admin</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php 
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    }
    ?>
    <style>
        .table-card {
            background: var(--card-bg, #1e293b);
            border: 1px solid var(--glass-border, rgba(255,255,255,0.08));
            border-radius: 16px;
            overflow: hidden;
            margin-top: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }

        .custom-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .custom-table th {
            background: rgba(15, 23, 42, 0.6);
            padding: 14px 20px;
            font-size: 12px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            border-bottom: 1px solid var(--glass-border, rgba(255,255,255,0.08));
        }

        .custom-table td {
            padding: 14px 20px;
            font-size: 13px;
            color: #cbd5e1;
            border-bottom: 1px solid rgba(255,255,255,0.04);
        }

        .badge-status {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge-active {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .badge-missing {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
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
        $admin_sidebar_file = __DIR__ . '/../includes/sidebar.php';
    }
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    }
    ?>

    <main class="main-content">
        <header class="page-header">
            <div>
                <h1>PHP Extensions Status</h1>
                <p>Check all system required PHP extensions, status, and recommendations.</p>
            </div>
        </header>

        <div class="table-card">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Extension</th>
                        <th>Purpose & Description</th>
                        <th>Type</th>
                        <th>Current Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($required_extensions as $ext_key => $ext): 
                        $is_installed = extension_loaded($ext_key);
                        $is_opcache_special = ($ext_key === 'opcache') ? $opcache_enabled : $is_installed;
                    ?>
                        <tr>
                            <td style="font-weight: 700; color: #f8fafc;">
                                <i class="<?= $ext['icon'] ?>" style="margin-right: 8px; color: #8b5cf6;"></i>
                                <?= htmlspecialchars($ext['name']) ?>
                            </td>
                            <td style="color: #94a3b8;"><?= htmlspecialchars($ext['desc']) ?></td>
                            <td>
                                <?php if (in_array($ext_key, ['curl', 'mbstring', 'mysqli', 'json', 'fileinfo'])): ?>
                                    <span style="color: #ef4444; font-weight: 700;">Mandatory</span>
                                <?php else: ?>
                                    <span style="color: #3b82f6; font-weight: 600;">Recommended</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($is_opcache_special): ?>
                                    <span class="badge-status badge-active">
                                        <i class="fas fa-check-circle"></i> Active / Installed
                                    </span>
                                <?php else: ?>
                                    <span class="badge-status badge-missing">
                                        <i class="fas fa-times-circle"></i> Missing / Off
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script src="<?= base_url('assets/js/script.js') ?>"></script>
</body>

</html>
