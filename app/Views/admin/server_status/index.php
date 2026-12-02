<?php
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
}
if (file_exists($project_root . 'includes/db.php')) {
    require_once $project_root . 'includes/db.php';
}

$current_page = 'server_status.php';

// Required Extensions Checklist
$required_extensions = [
    'curl'      => ['name' => 'cURL', 'desc' => 'Required for API requests, bKash/Nagad/MikroTik communication.', 'icon' => 'fas fa-globe'],
    'mbstring'  => ['name' => 'Mbstring', 'desc' => 'Required for multi-byte string handling and Unicode characters.', 'icon' => 'fas fa-font'],
    'mysqli'    => ['name' => 'MySQLi / PDO', 'desc' => 'Required for MySQL Database connections and query executions.', 'icon' => 'fas fa-database'],
    'json'      => ['name' => 'JSON', 'desc' => 'Required for parsing and encoding JSON API responses.', 'icon' => 'fas fa-code'],
    'opcache'   => ['name' => 'Zend OPcache', 'desc' => 'Recommended for extreme high-speed PHP performance & script caching.', 'icon' => 'fas fa-bolt'],
    'redis'     => ['name' => 'Redis Extension', 'desc' => 'Optional for high-performance memory caching and session storage.', 'icon' => 'fas fa-memory'],
    'apcu'      => ['name' => 'APCu Buffer', 'desc' => 'Optional in-memory user data caching for maximum speed.', 'icon' => 'fas fa-tachometer-alt'],
    'sockets'   => ['name' => 'Sockets', 'desc' => 'Required for low-level network connections and MikroTik API sockets.', 'icon' => 'fas fa-network-wired'],
    'fileinfo'  => ['name' => 'FileInfo', 'desc' => 'Required for file upload mime-type verification & media handling.', 'icon' => 'fas fa-file'],
    'gd'        => ['name' => 'GD Library', 'desc' => 'Required for image processing, QR codes, and voucher rendering.', 'icon' => 'fas fa-image'],
    'zip'       => ['name' => 'Zip', 'desc' => 'Required for system updates, backup extractions, and archiving.', 'icon' => 'fas fa-file-archive'],
    'openssl'   => ['name' => 'OpenSSL', 'desc' => 'Required for SSL encryption, secure API calls, and payload hashing.', 'icon' => 'fas fa-lock'],
    'intl'      => ['name' => 'Intl', 'desc' => 'Required for internationalization and CodeIgniter localized formatting.', 'icon' => 'fas fa-language'],
    'bcmath'    => ['name' => 'BCMath', 'desc' => 'Required for high-precision mathematics and financial gateway calculations.', 'icon' => 'fas fa-calculator'],
    'xml'       => ['name' => 'XML', 'desc' => 'Required for XML document parsing and legacy API payloads.', 'icon' => 'fas fa-file-code'],
];

// Gather Installed Extensions
$loaded_extensions = get_loaded_extensions();
natcasesort($loaded_extensions);

// System Hardware Info
$php_version = PHP_VERSION;
$operating_system = PHP_OS_FAMILY . ' (' . php_uname('r') . ')';
$server_software = $_SERVER['SERVER_SOFTWARE'] ?? 'N/A';
$memory_limit = ini_get('memory_limit');
$max_execution_time = ini_get('max_execution_time') . 's';
$upload_max_filesize = ini_get('upload_max_filesize');
$post_max_size = ini_get('post_max_size');
$opcache_loaded = extension_loaded('Zend OPcache') || extension_loaded('opcache');
$opcache_status_info = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
$opcache_enabled = $opcache_loaded && is_array($opcache_status_info) && !empty($opcache_status_info['opcache_enabled']);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Server Status & Extensions | Super Admin</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=2.0') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php 
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    }
    ?>
    <style>
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .status-card {
            background: var(--card-bg, #1e293b);
            border: 1px solid var(--glass-border, rgba(255,255,255,0.08));
            border-radius: 16px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .status-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .status-info h4 {
            margin: 0 0 4px 0;
            font-size: 12px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-info p {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #f8fafc;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #f8fafc;
            margin: 30px 0 15px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-card {
            background: var(--card-bg, #1e293b);
            border: 1px solid var(--glass-border, rgba(255,255,255,0.08));
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 30px;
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

        .custom-table tr:last-child td {
            border-bottom: none;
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

        .ext-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
            padding: 20px;
        }

        .ext-item {
            background: rgba(15, 23, 42, 0.4);
            border: 1px solid rgba(255,255,255,0.05);
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            color: #e2e8f0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .ext-item i {
            color: #10b981;
            font-size: 10px;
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
        <header class="page-header" style="margin-bottom: 25px;">
            <div>
                <h1>Server Status & PHP Extensions</h1>
                <p>Monitor server environment, memory usage, required modules, and loaded PHP extensions.</p>
            </div>
        </header>

        <!-- System Overview Cards -->
        <div class="status-grid">
            <div class="status-card">
                <div class="status-icon" style="background: rgba(99, 102, 241, 0.15); color: #6366f1;">
                    <i class="fab fa-php"></i>
                </div>
                <div class="status-info">
                    <h4>PHP Version</h4>
                    <p><?= $php_version ?></p>
                </div>
            </div>

            <div class="status-card">
                <div class="status-icon" style="background: rgba(16, 185, 129, 0.15); color: #10b981;">
                    <i class="fas fa-server"></i>
                </div>
                <div class="status-info">
                    <h4>Operating System</h4>
                    <p><?= $operating_system ?></p>
                </div>
            </div>

            <div class="status-card">
                <div class="status-icon" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b;">
                    <i class="fas fa-bolt"></i>
                </div>
                <div class="status-info">
                    <h4>Zend OPcache</h4>
                    <p><?= $opcache_enabled ? '<span style="color:#10b981;">Active</span>' : ($opcache_loaded ? '<span style="color:#f59e0b;">Installed (Off)</span>' : '<span style="color:#ef4444;">Not Installed</span>') ?></p>
                </div>
            </div>

            <div class="status-card">
                <div class="status-icon" style="background: rgba(139, 92, 246, 0.15); color: #8b5cf6;">
                    <i class="fas fa-microchip"></i>
                </div>
                <div class="status-info">
                    <h4>Memory Limit</h4>
                    <p><?= $memory_limit ?></p>
                </div>
            </div>
        </div>

        <!-- Required Extensions Checklist Table -->
        <div class="section-title">
            <i class="fas fa-check-circle" style="color: #3b82f6;"></i> Required Extensions Checklist
        </div>

        <div class="table-card">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Extension</th>
                        <th>Purpose & Functionality</th>
                        <th>Requirement</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($required_extensions as $ext_key => $ext): 
                        $is_installed = extension_loaded($ext_key);
                        $is_opcache_special = ($ext_key === 'opcache') ? $opcache_enabled : $is_installed;
                    ?>
                        <tr>
                            <td style="font-weight: 700; color: #f8fafc;">
                                <i class="<?= $ext['icon'] ?>" style="margin-right: 8px; color: #6366f1;"></i>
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
                                <?php if ($ext_key === 'opcache'): ?>
                                    <?php if ($opcache_enabled): ?>
                                        <span class="badge-status badge-active">
                                            <i class="fas fa-check-circle"></i> Active / Running
                                        </span>
                                    <?php elseif ($opcache_loaded): ?>
                                        <span class="badge-status" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3);">
                                            <i class="fas fa-exclamation-triangle"></i> Installed (Disabled in php.ini)
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-status badge-missing">
                                            <i class="fas fa-times-circle"></i> Not Installed
                                        </span>
                                    <?php endif; ?>
                                <?php elseif ($is_installed): ?>
                                    <span class="badge-status badge-active">
                                        <i class="fas fa-check-circle"></i> Active / Installed
                                    </span>
                                <?php else: ?>
                                    <span class="badge-status badge-missing">
                                        <i class="fas fa-times-circle"></i> Not Installed
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- All Loaded PHP Extensions List -->
        <div class="section-title">
            <i class="fas fa-cubes" style="color: #10b981;"></i> All Active Server Extensions (<?= count($loaded_extensions) ?> Loaded)
        </div>

        <div class="table-card">
            <div class="ext-grid">
                <?php foreach ($loaded_extensions as $ext_name): ?>
                    <div class="ext-item">
                        <i class="fas fa-circle"></i>
                        <span><?= htmlspecialchars($ext_name) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    </main>

    <script src="<?= base_url('assets/js/script.js') ?>"></script>
    <script>
        // Instant Navigation Switch for Server Status Page Links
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
