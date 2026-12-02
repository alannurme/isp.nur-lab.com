<?php
// admin/domain_requests.php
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

$success_msg = "";
$error_msg = "";

// Handle Actions (Approve / Reject / Edit / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $request_id = $_POST['request_id'];
    $action = $_POST['action'];
    $admin_notes = $_POST['admin_notes'] ?? '';

    $req = $db->fetchOne("SELECT * FROM domain_requests WHERE id = ?", [$request_id]);
    if ($req) {
        if ($action === 'approve') {
            try {
                $db->beginTransaction();
                // 1. Update domain_requests table
                $db->exec("UPDATE domain_requests SET status = 'approved', admin_notes = ? WHERE id = ?", [$admin_notes, $request_id]);
                // 2. Update companies table with the new custom_domain
                $db->exec("UPDATE companies SET custom_domain = ? WHERE id = ?", [$req['requested_domain'], $req['company_id']]);
                $db->commit();
                $success_msg = "Request approved and company domain updated!";
            } catch (Exception $e) {
                $db->rollBack();
                $error_msg = "Error approving request: " . $e->getMessage();
            }
        } elseif ($action === 'reject') {
            $db->exec("UPDATE domain_requests SET status = 'rejected', admin_notes = ? WHERE id = ?", [$admin_notes, $request_id]);
            $success_msg = "Request rejected.";
        } elseif ($action === 'delete') {
            $db->exec("DELETE FROM domain_requests WHERE id = ?", [$request_id]);
            $success_msg = "Request deleted successfully.";
        } elseif ($action === 'edit') {
            $new_domain = $_POST['requested_domain'] ?? $req['requested_domain'];
            $db->exec("UPDATE domain_requests SET requested_domain = ?, admin_notes = ? WHERE id = ?", [$new_domain, $admin_notes, $request_id]);
            $success_msg = "Request updated successfully.";
        }
    }
}

// Fetch Pending Requests
$requests = $db->fetchAll("
    SELECT dr.*, c.company_name, c.email as company_email 
    FROM domain_requests dr 
    JOIN companies c ON dr.company_id = c.id 
    ORDER BY dr.created_at DESC
");

$settings_site = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings_site ? $settings_site['setting_value'] : 'NUR LAB ISP';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Domain Requests | <?= htmlspecialchars($site_name) ?></title>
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

        /* ── Page Header ── */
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

        /* ── Alerts ── */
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

        /* ── Domain Cards ── */
        .request-card {
            background: rgba(15,23,42,0.5);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.2);
            margin-bottom: 24px;
        }

        /* ── Badges ── */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-approved { background: rgba(16, 185, 129, 0.12); color: #10b981; }
        .status-pending { background: rgba(245, 158, 11, 0.12); color: #f59e0b; }
        .status-rejected { background: rgba(239, 68, 68, 0.12); color: #fca5a5; }

        /* ── Buttons ── */
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 16px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6) !important;
            border: none;
            border-radius: 10px;
            color: white !important;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
            box-shadow: 0 4px 15px rgba(99,102,241,0.3);
        }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(99,102,241,0.4); }

        .btn-icon {
            width: 32px; height: 32px;
            border-radius: 8px;
            display: inline-flex; align-items: center; justify-content: center;
            border: none; cursor: pointer;
            transition: all 0.2s; text-decoration: none;
            font-size: 13px;
        }
        .btn-edit { background: rgba(99,102,241,0.1) !important; color: #a5b4fc !important; border: 1px solid rgba(99,102,241,0.2) !important; }
        .btn-edit:hover { background: #6366f1 !important; color: #fff !important; transform: scale(1.05); }
        
        .btn-delete { background: rgba(239,68,68,0.1) !important; color: #fca5a5 !important; border: 1px solid rgba(239,68,68,0.2) !important; }
        .btn-delete:hover { background: #ef4444 !important; color: #fff !important; transform: scale(1.05); }

        .btn-action-sm {
            padding: 7px 14px;
            border-radius: 8px;
            border: none;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }
        .btn-approve { background: #10b981; color: white; }
        .btn-approve:hover { background: #059669; transform: scale(1.03); }
        .btn-reject { background: #ef4444; color: white; }
        .btn-reject:hover { background: #dc2626; transform: scale(1.03); }

        .admin-notes-area {
            width: 100%;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 9px;
            color: white;
            padding: 10px;
            margin: 10px 0;
            font-size: 13px;
            outline: none;
            resize: vertical;
            transition: border 0.3s;
        }
        .admin-notes-area:focus { border-color: rgba(99,102,241,0.5); }

        /* ── Modal ── */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background: rgba(5,12,30,0.85);
            backdrop-filter: blur(10px);
            align-items: center;
            justify-content: center;
            padding: 14px;
        }
        .modal-content {
            background: linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95));
            border: 1px solid rgba(99,102,241,0.2);
            max-width: 450px;
            width: 100%;
            padding: 26px;
            border-radius: 20px;
            position: relative;
            box-shadow: 0 25px 60px rgba(0,0,0,0.6);
            box-sizing: border-box;
        }
        .close-modal {
            position: absolute; top: 16px; right: 16px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            color: #94a3b8;
            cursor: pointer;
            width: 34px; height: 34px;
            border-radius: 9px;
            font-size: 18px;
            display: flex; align-items: center; justify-content: center;
        }
        .close-modal:hover { background: rgba(239,68,68,0.15); color: #fca5a5; }

        .form-group { display: flex; flex-direction: column; gap: 5px; margin-bottom: 16px; }
        .form-label { font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .form-input {
            background: rgba(255,255,255,0.04) !important;
            border: 1px solid rgba(255,255,255,0.08) !important;
            border-radius: 9px !important;
            color: #fff !important;
            padding: 8px 12px !important;
            font-size: 13px !important;
            height: 38px;
            outline: none !important;
            width: 100%;
        }

        /* ── Responsive ── */
        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: stretch; }
            .page-title-glow { font-size: 22px !important; }
            .request-card { padding: 16px !important; border-radius: 14px !important; }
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
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h2 class="page-title-glow"><i class="fas fa-globe" style="color:#6366f1;-webkit-text-fill-color:#6366f1;margin-right:10px;"></i>Domain Mapping Requests</h2>
                <p style="color:#64748b;font-size:14px;margin:4px 0 0 0;">Map user custom domains to access their specific company portal settings.</p>
            </div>
        </div>

        <section style="margin-top: 10px;">
            <!-- Alert Banners -->
            <?php if ($success_msg): ?>
                <div class="alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success_msg) ?></div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
                <div class="alert-error"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error_msg) ?></div>
            <?php endif; ?>

            <?php if (count($requests) > 0): ?>
                <?php foreach ($requests as $req): ?>
                    <div class="request-card">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; flex-wrap: wrap; gap:10px;">
                            <div>
                                <h3 style="font-size: 18px; margin:0 0 4px 0; color:#fff;"><?= htmlspecialchars($req['company_name']) ?></h3>
                                <p style="font-size: 13px; color: var(--text-muted); margin:0;"><?= htmlspecialchars($req['company_email']) ?></p>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="status-badge status-<?= $req['status'] ?>"><?= $req['status'] ?></span>
                                <button type="button" class="btn-icon btn-edit" onclick='openEditModal(<?= json_encode($req) ?>)' title="Edit Request">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to delete this request?')">
                                    <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                    <button type="submit" name="action" value="delete" class="btn-icon btn-delete" title="Delete Request">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div style="background: rgba(255,255,255,0.02); padding: 15px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.04);">
                            <p style="font-size: 12px; color: var(--text-muted); margin:0 0 4px 0; text-transform:uppercase; font-weight:600; letter-spacing:0.5px;">Requested Domain Name</p>
                            <p style="font-size: 17px; font-weight: 700; color: #a5b4fc; margin:0;"><i class="fas fa-link" style="font-size:14px; margin-right:6px;"></i><?= htmlspecialchars($req['requested_domain']) ?></p>
                        </div>

                        <?php if ($req['status'] === 'pending'): ?>
                            <form method="POST" style="margin-top: 15px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 15px;">
                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                <label class="form-label">Admin Response Notes (Optional)</label>
                                <textarea name="admin_notes" class="admin-notes-area" rows="2" placeholder="Provide setup instructions or reasons if rejecting..."></textarea>
                                
                                <div style="display: flex; gap: 8px; flex-wrap:wrap; margin-top: 10px;">
                                    <button type="submit" name="action" value="approve" class="btn-action-sm btn-approve">
                                        <i class="fas fa-check"></i> Approve & Map
                                    </button>
                                    <button type="submit" name="action" value="reject" class="btn-action-sm btn-reject" onclick="return confirm('Reject this custom domain mapping request?')">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div style="margin-top: 15px; font-size: 13px; color: var(--text-muted); border-top:1px solid rgba(255,255,255,0.04); padding-top:12px;">
                                <p style="margin:0 0 4px 0;"><strong>Processed on:</strong> <?= date('d M Y H:i', strtotime($req['updated_at'])) ?></p>
                                <?php if ($req['admin_notes']): ?>
                                    <p style="margin:0;"><strong>Notes:</strong> <?= htmlspecialchars($req['admin_notes']) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 50px 20px; background: rgba(255,255,255,0.02); border-radius: 16px; border: 1px dashed rgba(255,255,255,0.1);">
                    <i class="fas fa-globe-americas fa-3x" style="color:#475569; margin-bottom: 15px;"></i>
                    <p style="color: var(--text-muted); margin:0;">No custom domain mapping requests found.</p>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <!-- Edit Request Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeEditModal()">&times;</button>
            <h3 style="font-size: 18px; font-weight: 700; color:#fff; margin:0 0 20px 0;"><i class="fas fa-edit" style="color:#6366f1; margin-right:8px;"></i>Edit Domain Request</h3>
            
            <form method="POST">
                <input type="hidden" name="request_id" id="edit_request_id">
                <div class="form-group">
                    <label class="form-label">Requested Domain Name</label>
                    <input type="text" name="requested_domain" id="edit_requested_domain" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Admin Notes</label>
                    <textarea name="admin_notes" id="edit_admin_notes" class="admin-notes-area" rows="3" placeholder="Provide notes..."></textarea>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="action" value="edit" class="btn-primary" style="flex: 1; height:38px; justify-content:center;">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <button type="button" onclick="closeEditModal()" class="btn-primary" style="flex: 1; height:38px; justify-content:center; background:rgba(255,255,255,0.04) !important; border:1px solid rgba(255,255,255,0.08) !important; box-shadow:none; color:#cbd5e1 !important;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(request) {
            document.getElementById('edit_request_id').value = request.id;
            document.getElementById('edit_requested_domain').value = request.requested_domain;
            document.getElementById('edit_admin_notes').value = request.admin_notes || '';
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        window.onclick = function(event) {
            let modal = document.getElementById('editModal');
            if (event.target == modal) {
                closeEditModal();
            }
        }

        // Instant Navigation Switch for Domain Requests Page Links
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
