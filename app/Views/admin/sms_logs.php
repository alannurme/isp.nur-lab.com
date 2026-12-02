<?php
// admin/sms_logs.php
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

// Handle Resend Action
if (isset($_POST['resend_sms'])) {
    CSRF::verifyPost();
    if (file_exists($project_root . 'includes/sms_helper.php')) {
        require_once $project_root . 'includes/sms_helper.php';
    } elseif (file_exists($project_root . 'backup/includes/sms_helper.php')) {
        require_once $project_root . 'backup/includes/sms_helper.php';
    } elseif (file_exists(__DIR__ . '/../../includes/sms_helper.php')) {
        require_once __DIR__ . '/../../includes/sms_helper.php';
    }
    
    $log_id = $_POST['log_id'];
    $log = $db->fetchOne("SELECT * FROM sms_logs WHERE id = ?", [$log_id]);
    
    if ($log) {
        $res = SMSHelper::send($log['company_id'], $log['recipient'], $log['message'], $log['sms_type'], $log_id);
        if ($res['success']) {
            $success = "SMS Resent successfully to " . $log['recipient'];
        } else {
            $error = "Failed to resend SMS: " . $res['message'];
        }
    } else {
        $error = "Log entry not found.";
    }
}

// Filters
$company_id = $_GET['company_id'] ?? '';
$status = $_GET['status'] ?? '';

$where_clauses = ["1=1"];
$params = [];

if ($company_id) {
    $where_clauses[] = "l.company_id = ?";
    $params[] = $company_id;
}
if ($status) {
    $where_clauses[] = "l.status = ?";
    $params[] = $status;
}

$where_sql = implode(" AND ", $where_clauses);

// Pagination
$limit = 50;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$total_logs = $db->fetchOne("SELECT count(*) as count FROM sms_logs l WHERE $where_sql", $params)['count'];
$total_pages = ceil($total_logs / $limit);

$logs = $db->fetchAll("
    SELECT l.*, c.company_name 
    FROM sms_logs l 
    LEFT JOIN companies c ON l.company_id = c.id 
    WHERE $where_sql 
    ORDER BY l.sent_at DESC 
    LIMIT $limit OFFSET $offset
", $params);

$companies = $db->fetchAll("SELECT id, company_name FROM companies ORDER BY company_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS History | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-sent { background: rgba(16, 185, 129, 0.1); color: #34d399; }
        .badge-failed { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .badge-pending { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .filter-container {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            background: rgba(255, 255, 255, 0.05);
            padding: 15px;
            border-radius: 8px;
            align-items: flex-end;
        }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
        }
        .page-link {
            padding: 8px 12px;
            background: #1e293b;
            color: white;
            border-radius: 4px;
            text-decoration: none;
            font-size: 13px;
        }
        .page-link.active {
            background: var(--primary);
        }

        .table-scroll {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
            width: 100% !important;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 80px 15px 15px !important;
            }
            .main-content header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            .filter-container {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 15px !important;
            }
            .filter-container div, .filter-container select {
                width: 100% !important;
            }
            .filter-container button, .filter-container a {
                width: 100% !important;
                justify-content: center !important;
                text-align: center !important;
            }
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
                <h2 style="font-size: 24px; font-weight: 700;">SMS History</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Recent system-wide SMS activity logs.</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success" style="padding: 10px; background: rgba(16, 185, 129, 0.1); color: #34d399; margin-bottom: 15px; border-radius: 4px;">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger" style="padding: 10px; background: rgba(239, 68, 68, 0.1); color: #ef4444; margin-bottom: 15px; border-radius: 4px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="GET" class="filter-container">
            <div>
                <label style="display:block; font-size: 12px; margin-bottom: 5px;">Company</label>
                <select name="company_id" class="input-field" style="width: 200px; padding: 8px; background: #0f172a; color: white; border: 1px solid #334155;">
                    <option value="">All Companies</option>
                    <?php foreach ($companies as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $company_id == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['company_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="display:block; font-size: 12px; margin-bottom: 5px;">Status</label>
                <select name="status" class="input-field" style="width: 150px; padding: 8px; background: #0f172a; color: white; border: 1px solid #334155;">
                    <option value="">All Status</option>
                    <option value="sent" <?= $status === 'sent' ? 'selected' : '' ?>>Sent</option>
                    <option value="failed" <?= $status === 'failed' ? 'selected' : '' ?>>Failed</option>
                    <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                </select>
            </div>
            <button type="submit" class="login-btn" style="width: auto; padding: 8px 20px; height: 38px;">Filter</button>
            <a href="<?= function_exists('base_url') ? base_url('admin/sms-logs') : 'sms_logs.php' ?>" class="login-btn" style="width: auto; padding: 8px 20px; height: 38px; background: transparent; border: 1px solid #334155; text-decoration: none; display: flex; align-items: center;">Reset</a>
        </form>

        <div class="card">
            <div class="table-scroll">
                <table class="card-table" style="width: 100%; min-width: 750px;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Company</th>
                            <th>Recipient</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th>Type</th>
                            <th>Sent At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 30px; color: var(--text-muted);">No logs found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td>#<?= $log['id'] ?></td>
                                    <td><?= htmlspecialchars($log['company_name'] ?? 'System') ?></td>
                                    <td><?= htmlspecialchars($log['recipient']) ?></td>
                                    <td>
                                        <div style="max-width: 250px; word-break: break-all; font-size: 12px;">
                                            <?= htmlspecialchars($log['message']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $log['status'] ?>">
                                            <?= ucfirst($log['status']) ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 11px; opacity: 0.8;"><?= ucfirst($log['sms_type']) ?></td>
                                    <td style="font-size: 12px;"><?= date('M d, h:i A', strtotime($log['sent_at'])) ?></td>
                                    <td>
                                        <?php if ($log['status'] === 'failed'): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Resend this SMS?');">
                                                <?= CSRF::tokenField() ?>
                                                <input type="hidden" name="resend_sms" value="1">
                                                <input type="hidden" name="log_id" value="<?= $log['id'] ?>">
                                                <button type="submit" class="login-btn" style="width: auto; padding: 4px 10px; font-size: 11px; background: #3b82f6; border: none; height: auto;">
                                                    <i class="fas fa-redo"></i> Resend
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-size: 11px;">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>

        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?company_id=<?= $company_id ?>&status=<?= $status ?>&page=<?= $i ?>" 
                       class="page-link <?= $page == $i ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    </main>

    <script>
        // Instant Navigation Switch for SMS Logs Page Links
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
