<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../../includes/session_config.php')) {
    require_once __DIR__ . '/../../../includes/session_config.php';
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
    $db_file = defined('ROOTPATH') ? ROOTPATH . 'includes/db.php' : __DIR__ . '/../../../../includes/db.php';
    if (file_exists($db_file)) {
        require_once $db_file;
    }
}

$db = Database::getInstance();

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings ? $settings['setting_value'] : 'NUR LAB ISP';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'delete_payment' && isset($_POST['id'])) {
            $db->exec("DELETE FROM automated_payments WHERE id = ? AND company_id = ?", [$_POST['id'], $company_id]);
            header("Location: index.php?msg=deleted");
            exit;
        }
        if ($_POST['action'] === 'update_payment' && isset($_POST['id'])) {
            $status = $_POST['status'];
            $amount = $_POST['amount'];
            $db->exec("UPDATE automated_payments SET status = ?, amount = ? WHERE id = ? AND company_id = ?", 
                [$status, $amount, $_POST['id'], $company_id]);
            header("Location: index.php?msg=updated");
            exit;
        }
    }
}

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    session_write_close(); // Release session lock early for GET page renders
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment History | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        /* ── Filter Buttons ── */
        .filter-btn {
            padding: 8px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            background: rgba(15, 23, 42, 0.3);
            border: 1px solid var(--glass-border);
            transition: all 0.2s;
        }
        .filter-btn.active,
        .filter-btn:hover {
            background: var(--primary);
            color: white !important;
            border-color: var(--primary);
        }

        /* ── Glass Wrapper ── */
        .glass-panel-wrapper {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            margin-bottom: 24px;
        }
        .glass-panel-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--glass-border);
        }
        .glass-panel-header h3 {
            font-size: 16px;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        /* ── Logs Table ── */
        .log-table {
            width: 100%;
            border-collapse: collapse;
        }
        .log-table thead th {
            padding: 14px 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #a5b4fc;
            background: rgba(15, 23, 42, 0.4);
            border-bottom: 1px solid var(--glass-border);
            text-align: left;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            transition: background 0.2s;
        }
        .log-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.04);
        }
        .log-table td {
            padding: 14px 20px;
            font-size: 13.5px;
            color: #cbd5e1;
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }
        .modal-body {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            padding: 30px;
            border-radius: 24px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .filter-btn {
            background: #ffffff !important;
            border: 1px solid rgba(99, 102, 241, 0.2) !important;
            color: #64748b !important;
        }
        .filter-btn.active, .filter-btn:hover {
            background: var(--primary) !important;
            color: white !important;
        }
        .glass-panel-wrapper {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .glass-panel-header {
            background: #fafafa !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
            color: #0f172a !important;
        }
        .log-table thead th {
            background: rgba(99, 102, 241, 0.06) !important;
            color: #4f46e5 !important;
            border-bottom: 1px solid rgba(99, 102, 241, 0.12) !important;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(0, 0, 0, 0.05) !important;
        }
        .log-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.03) !important;
        }
        .log-table td {
            color: #334155 !important;
        }
        .log-table td strong {
            color: #0f172a !important;
        }
        .modal-body {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
            color: #0f172a !important;
        }
        .input-field {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        <?php else: ?>
        .filter-btn {
            color: var(--text-muted) !important;
            background: rgba(15, 23, 42, 0.3) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .filter-btn.active, .filter-btn:hover {
            background: var(--primary) !important;
            color: white !important;
        }
        .glass-panel-wrapper {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        .glass-panel-header {
            background: #0f172a !important;
            border-bottom: 1px solid var(--glass-border) !important;
            color: #ffffff !important;
        }
        .log-table thead th {
            background: rgba(15, 23, 42, 0.4) !important;
            color: #a5b4fc !important;
            border-bottom: 1px solid var(--glass-border) !important;
        }
        .log-table tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.03) !important;
        }
        .log-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.04) !important;
        }
        .log-table td {
            color: #cbd5e1 !important;
        }
        .modal-body {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border) !important;
        }
        <?php endif; ?>
    </style>
</head>
<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>
    <main class="main-content">
        <!-- Header -->
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; gap: 20px; flex-wrap: wrap;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Payment History Logs</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Track automated gateway transactions, payment payloads, and invoice reconciliations.</p>
            </div>
        </header>

        <!-- Payments Log Table -->
        <div class="glass-panel-wrapper">
            <div class="glass-panel-header">
                <h3><i class="fas fa-money-bill-transfer" style="color:#818cf8; margin-right:8px;"></i>Transactions Log</h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="log-table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Customer / Details</th>
                            <th>Amount</th>
                            <th>Gateway</th>
                            <th>Transaction ID</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $payments = $db->fetchAll("SELECT * FROM automated_payments WHERE company_id = ? ORDER BY created_at DESC", [$company_id]);
                        
                        if (count($payments) > 0):
                            foreach ($payments as $p): 
                                $meta = json_decode($p['payload'] ?? '{}', true);
                                $customer_name = $meta['username'] ?? ($meta['reseller_name'] ?? ($meta['full_name'] ?? 'Guest'));
                                $method = ucfirst($p['gateway_name'] ?? 'Unknown');
                                $type_label = ucfirst(str_replace('_', ' ', $p['payment_type']));
                                
                                $status_badge_style = 'background: rgba(148,163,184,0.1); color: #94a3b8; border: 1px solid rgba(148,163,184,0.2);';
                                if ($p['status'] === 'completed') {
                                    $status_badge_style = 'background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.2);';
                                } elseif ($p['status'] === 'pending') {
                                    $status_badge_style = 'background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245,158,11,0.2);';
                                } elseif ($p['status'] === 'failed') {
                                    $status_badge_style = 'background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.2);';
                                }
                        ?>
                            <tr>
                                <td style="font-weight:600; color:var(--text-muted); font-size:13px;">
                                    <?= date('d M Y, h:i A', strtotime($p['created_at'])) ?>
                                </td>
                                <td>
                                    <div style="display:flex; flex-direction:column; gap:2px;">
                                        <strong><?= htmlspecialchars($customer_name) ?></strong>
                                        <span style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($type_label) ?></span>
                                    </div>
                                </td>
                                <td><strong style="color:#10b981;">৳ <?= number_format($p['amount'], 2) ?></strong></td>
                                <td>
                                    <span style="background: rgba(99, 102, 241, 0.1); color: #818cf8; padding:4px 8px; border-radius:6px; font-weight:700; font-size:11.5px;">
                                        <?= htmlspecialchars($method) ?>
                                    </span>
                                </td>
                                <td style="font-family: monospace; font-size: 12.5px; font-weight:600; color:var(--text-muted);"><?= htmlspecialchars($p['transaction_id']) ?></td>
                                <td>
                                    <span style="padding: 4px 10px; border-radius: 8px; font-weight: 700; font-size: 11px; letter-spacing:0.5px; <?= $status_badge_style ?>">
                                        <?= ucfirst(htmlspecialchars($p['status'])) ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 12px; justify-content: flex-end;">
                                        <a href="javascript:void(0)" onclick='viewPayment(<?= json_encode($p) ?>)' style="color: var(--primary); font-size:14px;" title="Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="javascript:void(0)" onclick='editPayment(<?= json_encode($p) ?>)' style="color: #f59e0b; font-size:14px;" title="Edit">
                                            <i class="fas fa-pencil"></i>
                                        </a>
                                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this record?');" style="display:inline;">
                                            <input type="hidden" name="action" value="delete_payment">
                                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                            <button type="submit" style="background: none; border: none; cursor: pointer; color: #ef4444; padding:0; font-size:14px;" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fas fa-receipt" style="font-size:26px; display:block; margin-bottom:10px; opacity:0.3;"></i>
                                    No payment history logs found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Details Modal -->
        <div id="paymentModal" class="modal-overlay">
            <div class="modal-body">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">
                    <h3 style="font-size: 20px; font-weight: 700; margin:0;"><i class="fas fa-circle-info" style="color:var(--primary); margin-right:8px;"></i>Payment Details</h3>
                    <button onclick="closeModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 18px;"><i class="fas fa-times"></i></button>
                </div>
                <div id="modalContent" style="font-size: 13.5px; line-height: 1.6; display:flex; flex-direction:column; gap:16px;"></div>
            </div>
        </div>

        <!-- Edit Modal -->
        <div id="editModal" class="modal-overlay">
            <div class="modal-body">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">
                    <h3 style="font-size: 20px; font-weight: 700; margin:0;"><i class="fas fa-pencil" style="color:var(--primary); margin-right:8px;"></i>Edit Payment</h3>
                    <button onclick="closeEditModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 18px;"><i class="fas fa-times"></i></button>
                </div>
                
                <form method="POST" style="display:flex; flex-direction:column; gap:16px;">
                    <input type="hidden" name="action" value="update_payment">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size: 12px; font-weight:600;">Amount</label>
                        <input type="number" step="0.01" name="amount" id="edit_amount" required class="input-field" style="border-radius:10px;">
                    </div>
                    
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label style="font-size: 12px; font-weight:600;">Status</label>
                        <select name="status" id="edit_status" class="input-field" style="border-radius:10px;">
                            <option value="pending">Pending</option>
                            <option value="completed">Completed</option>
                            <option value="failed">Failed</option>
                        </select>
                    </div>

                    <button type="submit" class="login-btn" style="background:var(--primary); border:none; color:white; font-weight:700; border-radius:10px; height:42px;">Update Payment</button>
                </form>
            </div>
        </div>

        <script>
            function editPayment(data) {
                document.getElementById('edit_id').value = data.id;
                document.getElementById('edit_amount').value = data.amount;
                document.getElementById('edit_status').value = data.status;
                document.getElementById('editModal').style.display = 'flex';
            }

            function closeEditModal() {
                document.getElementById('editModal').style.display = 'none';
            }

            function viewPayment(data) {
                const modal = document.getElementById('paymentModal');
                const content = document.getElementById('modalContent');
                
                let metaHtml = '';
                try {
                    const meta = JSON.parse(data.payload || '{}');
                    for (const [key, value] of Object.entries(meta)) {
                        if (typeof value !== 'object') {
                            metaHtml += `<div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.05); padding: 6px 0;">
                                <span style="opacity: 0.7; text-transform: capitalize;">${key.replace(/_/g, ' ')}:</span>
                                <strong>${value}</strong>
                            </div>`;
                        }
                    }
                } catch(e) {}

                content.innerHTML = `
                    <div>
                        <div style="font-size: 11px; font-weight:700; color:var(--text-muted); text-transform:uppercase;">Transaction ID</div>
                        <div style="font-family: monospace; font-size: 15px; font-weight: bold; color: var(--primary); margin-top:2px;">${data.transaction_id}</div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; background: rgba(99,102,241,0.03); border:1px solid var(--glass-border); padding:16px; border-radius:12px;">
                        <div>
                            <div style="font-size: 11px; opacity: 0.7;">Amount</div>
                            <div style="font-weight: 700; font-size:16px; color: #10b981;">৳ ${parseFloat(data.amount).toFixed(2)}</div>
                        </div>
                        <div>
                            <div style="font-size: 11px; opacity: 0.7;">Status</div>
                            <div style="font-weight: 700; font-size:15px; text-transform: capitalize;">${data.status}</div>
                        </div>
                        <div>
                            <div style="font-size: 11px; opacity: 0.7;">Gateway</div>
                            <div style="font-weight:600;">${data.gateway_name || 'N/A'}</div>
                        </div>
                        <div>
                            <div style="font-size: 11px; opacity: 0.7;">Type</div>
                            <div style="font-weight:600;">${data.payment_type}</div>
                        </div>
                    </div>
                    <div style="background: rgba(0,0,0,0.1); padding: 15px; border-radius: 12px; border:1px solid var(--glass-border);">
                        <h4 style="margin: 0 0 10px; font-size: 12px; font-weight:700; text-transform:uppercase; color:var(--text-muted);">Payload Metadata</h4>
                        ${metaHtml || '<p style="opacity:0.5; font-size:12px; margin:0;">No extra details available.</p>'}
                    </div>
                `;
                
                modal.style.display = 'flex';
            }

            function closeModal() {
                document.getElementById('paymentModal').style.display = 'none';
            }
            
            // Close on click outside
            window.onclick = function(event) {
                const pModal = document.getElementById('paymentModal');
                const eModal = document.getElementById('editModal');
                if (event.target == pModal) closeModal();
                if (event.target == eModal) closeEditModal();
            }
        </script>
    </main>
</body>
</html>
