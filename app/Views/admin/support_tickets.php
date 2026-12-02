<?php
// admin/support_tickets.php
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
$tickets = $db->fetchAll("
    SELECT t.*, c.company_name 
    FROM support_tickets t 
    JOIN companies c ON t.company_id = c.id 
    ORDER BY t.updated_at DESC
");

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Tickets | Super Admin</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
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
            <div class="header-left">
                <h1 class="page-title">Support Tickets</h1>
                <p class="page-subtitle">Manage support requests from companies</p>
            </div>
        </header>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Company</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th>Updated</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tickets)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center;">No tickets found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tickets as $t): ?>
                            <tr>
                                <td>#
                                    <?= $t['id'] ?>
                                </td>
                                <td><strong>
                                        <?= htmlspecialchars($t['company_name']) ?>
                                    </strong></td>
                                <td>
                                    <?= htmlspecialchars($t['subject']) ?>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = 'status-active';
                                    if ($t['status'] === 'closed')
                                        $statusClass = 'status-inactive';
                                    if ($t['status'] === 'pending')
                                        $statusClass = 'status-pending';
                                    ?>
                                    <span class="status-badge <?= $statusClass ?>"
                                        style="<?= $t['status'] === 'pending' ? 'background: rgba(245, 158, 11, 0.1); color: #f59e0b;' : '' ?>">
                                        <?= ucfirst($t['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $pColor = '#94a3b8';
                                    if ($t['priority'] === 'urgent')
                                        $pColor = '#ef4444';
                                    if ($t['priority'] === 'high')
                                        $pColor = '#f59e0b';
                                    if ($t['priority'] === 'normal')
                                        $pColor = '#3b82f6';
                                    ?>
                                    <span style="color: <?= $pColor ?>; font-weight: 600;">
                                        <i class="fas fa-circle" style="font-size: 8px; margin-right: 5px;"></i>
                                        <?= ucfirst($t['priority']) ?>
                                    </span>
                                </td>
                                <td style="font-size: 13px; color: var(--text-muted);">
                                    <?= date('d M, h:i A', strtotime($t['updated_at'])) ?>
                                </td>
                                <td>
                                    <a href="<?= function_exists('base_url') ? base_url('admin/support-tickets/view/' . $t['id']) : 'support_view.php?id=' . $t['id'] ?>" class="btn-action" title="View Ticket">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script>
        // Instant Navigation Switch for Support Tickets Page Links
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