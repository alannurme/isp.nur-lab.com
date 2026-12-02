<?php
// admin/service_orders.php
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

// Handle Status Update
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['status'];
    $payment_status = $_POST['payment_status'] ?? 'Pending';
    $db->exec("UPDATE service_orders SET status = ?, payment_status = ? WHERE id = ?", [$new_status, $payment_status, $order_id]);
    $success = "Status updated successfully!";
}

// Handle Order Deletion
if (isset($_POST['delete_order'])) {
    $order_id = $_POST['order_id'];
    $db->exec("DELETE FROM service_orders WHERE id = ?", [$order_id]);
    $success = "Order deleted successfully!";
}

// Fetch Orders
$orders = $db->fetchAll("SELECT * FROM service_orders ORDER BY created_at DESC");

$page_title = "Service Orders";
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

        /* ── Page Header ── */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            flex-wrap: wrap;
            gap: 14px;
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

        /* ── Alerts ── */
        .alert-success {
            padding: 14px 20px;
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border-radius: 14px;
            margin-bottom: 25px;
            border: 1px solid rgba(16, 185, 129, 0.25);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 600;
        }

        /* ── Glass Cards & Table ── */
        .glass-card-3d {
            background: linear-gradient(135deg, rgba(20, 30, 50, 0.45) 0%, rgba(10, 15, 30, 0.75) 100%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4), 
                        inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }

        .table-scroll {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            max-width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #94a3b8;
            padding: 16px 20px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.06);
        }

        td {
            padding: 18px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            color: #cbd5e1;
            font-size: 13.5px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        tr {
            transition: all 0.2s ease;
        }

        tr:hover td {
            background: rgba(255, 255, 255, 0.02);
            color: white;
        }

        /* ── Badges ── */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }
        .status-pending { background: rgba(245,158,11,0.12); color: #fbbf24; border: 1px solid rgba(245,158,11,0.2); }
        .status-contacted { background: rgba(59,130,246,0.12); color: #60a5fa; border: 1px solid rgba(59,130,246,0.2); }
        .status-completed { background: rgba(16,185,129,0.12); color: #34d399; border: 1px solid rgba(16,185,129,0.2); }
        .status-cancelled { background: rgba(239,68,68,0.12); color: #f87171; border: 1px solid rgba(239,68,68,0.2); }

        .pay-badge {
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            display: inline-block;
            text-transform: uppercase;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        .pay-paid { background: rgba(16,185,129,0.15); color: #34d399; border: 1px solid rgba(16,185,129,0.25); }
        .pay-pending { background: rgba(245,158,11,0.15); color: #fbbf24; border: 1px solid rgba(245,158,11,0.25); }
        .pay-failed { background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.25); }

        .duration-badge {
            background: rgba(99, 102, 241, 0.1);
            color: #a5b4fc;
            padding: 4px 10px;
            border-radius: 8px;
            font-weight: 600;
            border: 1px solid rgba(99, 102, 241, 0.15);
        }

        /* Card Action Buttons */
        .btn-icon {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.05);
            color: #64748b;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-icon:hover { transform: translateY(-2px); }
        .btn-icon.btn-view:hover { color: #60a5fa; background: rgba(59, 130, 246, 0.1); border-color: rgba(59, 130, 246, 0.2); }
        .btn-icon.btn-delete:hover { color: #f87171; background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.2); }

        /* ── Form Modal ── */
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15,23,42,0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-content {
            background: linear-gradient(135deg, rgba(20, 30, 50, 0.95) 0%, rgba(10, 15, 30, 0.95) 100%);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 28px;
            padding: 35px;
            width: 100%;
            max-width: 500px;
            position: relative;
            box-shadow: 0 30px 60px rgba(0,0,0,0.6), 
                        inset 0 1px 1px rgba(255,255,255,0.1);
        }
        .close-modal {
            position: absolute;
            top: 20px; right: 20px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            color: #94a3b8;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            font-size: 18px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
        }
        .close-modal:hover { background: rgba(239, 68, 68, 0.15) !important; color: #fca5a5 !important; }

        .form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 18px; }
        .form-label { font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-input {
            background: rgba(15,23,42,0.6) !important;
            border: 1px solid rgba(255,255,255,0.08) !important;
            border-radius: 12px !important;
            color: #fff !important;
            padding: 10px 14px !important;
            font-size: 13.5px !important;
            outline: none !important;
            width: 100%;
            box-sizing: border-box;
            transition: all 0.2s ease;
        }
        .form-input:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 12px rgba(99, 102, 241, 0.2);
        }
        select.form-input option { background: #0f172a; color: #fff; }

        .btn-submit {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            border: none;
            color: white;
            padding: 14px 20px;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.25);
            transition: all 0.2s;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(99, 102, 241, 0.4);
        }

        /* ── Responsive ── */
        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: stretch; }
            .page-title-glow { font-size: 22px !important; }
            .glass-card-3d { padding: 18px !important; border-radius: 18px !important; }
            table { min-width: 750px; }
            td, th { padding: 12px 14px !important; font-size: 12px !important; }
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
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h2 class="page-title-glow"><i class="fas fa-shopping-cart" style="color:#6366f1;-webkit-text-fill-color:#6366f1;margin-right:10px;"></i>Service Orders</h2>
                <p style="color:#64748b;font-size:14px;margin:4px 0 0 0;">Manage and trace custom specialized IT service orders and payment details.</p>
            </div>
        </div>

        <!-- Success Banner -->
        <?php if (isset($success)): ?>
            <div class="alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Orders Table Container -->
        <div class="glass-card-3d">
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer Name</th>
                            <th>Phone</th>
                            <th>Services Ordered</th>
                            <th>Total Price</th>
                            <th>Payment</th>
                            <th>Order Status</th>
                            <th>Date</th>
                            <th style="text-align:center; width:100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($orders) > 0): ?>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><strong style="color:#fff;">#<?= $order['id'] ?></strong></td>
                                    <td><?= htmlspecialchars($order['customer_name'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($order['phone'] ?? 'N/A') ?></td>
                                    <td><span class="duration-badge"><?= htmlspecialchars($order['package_name']) ?></span></td>
                                    <td style="color:#ff8a65; font-weight:800;">৳ <?= number_format($order['price'] ?? 0) ?></td>
                                    <td>
                                        <span class="pay-badge pay-<?= strtolower($order['payment_status'] ?? 'pending') ?>">
                                            <?= htmlspecialchars($order['payment_status'] ?? 'Pending') ?>
                                        </span>
                                        <?php if (!empty($order['payment_method'])): ?>
                                            <br><small style="color: #64748b; font-size:10px; font-weight: 700; text-transform: uppercase;"><?= htmlspecialchars($order['payment_method'] ?? '') ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= strtolower($order['status'] ?? 'pending') ?>">
                                            <?= ucfirst($order['status'] ?? 'Pending') ?>
                                        </span>
                                    </td>
                                    <td style="font-size:12px; color: var(--text-muted);"><?= date('M d, Y H:i', strtotime($order['created_at'])) ?></td>
                                    <td style="text-align:center;">
                                        <div style="display:inline-flex; gap:6px;">
                                            <button class="btn-icon btn-view" title="View / Update Status" onclick='openModal(<?= json_encode($order) ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" style="margin:0;" onsubmit="return confirm('Delete this service order record?')">
                                                <?= CSRF::tokenField() ?>
                                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                <button type="submit" name="delete_order" class="btn-icon btn-delete" title="Delete Order">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align:center; padding:40px 0 !important; color:#475569;">No service orders found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Update Order Modal -->
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeModal()">&times;</button>
            <h3 style="font-size:19px; font-weight:800; color:#fff; margin:0 0 25px 0; display: flex; align-items: center; gap: 8px;"><i class="fas fa-edit" style="color:#6366f1;"></i> Order Details</h3>
            
            <form method="POST">
                <?= CSRF::tokenField() ?>
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="order_id" id="modal_order_id">
                
                <div class="form-group">
                    <label class="form-label">Customer Name</label>
                    <input type="text" id="modal_customer" class="form-input" readonly>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Services Ordered</label>
                    <input type="text" id="modal_service" class="form-input" readonly>
                </div>

                <div class="form-group">
                    <label class="form-label">Total Price (BDT)</label>
                    <input type="text" id="modal_price" class="form-input" readonly>
                </div>

                <div class="form-group">
                    <label class="form-label">Payment Status</label>
                    <select name="payment_status" id="modal_payment_status" class="form-input">
                        <option value="Pending">Pending</option>
                        <option value="Paid">Paid</option>
                        <option value="Failed">Failed</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 28px;">
                    <label class="form-label">Order Status</label>
                    <select name="status" id="modal_status" class="form-input">
                        <option value="pending">Pending</option>
                        <option value="contacted">Contacted</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-submit"><i class="fas fa-save" style="margin-right: 6px;"></i> Update Order Status</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(order) {
            document.getElementById('modal_order_id').value = order.id;
            document.getElementById('modal_customer').value = order.customer_name;
            document.getElementById('modal_service').value = order.package_name;
            document.getElementById('modal_price').value = '৳ ' + Number(order.price).toLocaleString();
            document.getElementById('modal_payment_status').value = order.payment_status;
            document.getElementById('modal_status').value = order.status;
            document.getElementById('orderModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('orderModal').style.display = 'none';
        }

        window.onclick = function(event) {
            let modal = document.getElementById('orderModal');
            if (event.target == modal) {
                closeModal();
            }
        }

        // Instant Navigation Switch for Service Orders Page Links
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
