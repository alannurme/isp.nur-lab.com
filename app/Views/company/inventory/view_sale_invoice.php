<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../index.php");
    }
    exit;
}

if (file_exists($project_root . 'backup/includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
} elseif (file_exists(ROOTPATH . 'includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 0;
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings ? $settings['setting_value'] : 'NUR LAB ISP';

$invoice_no = trim($_GET['invoice_no'] ?? '');
$auto_print = isset($_GET['print']) && $_GET['print'] == 1;

$sales = [];
if (!empty($invoice_no)) {
    $sales = $db->fetchAll("
        SELECT ci.*, 
               s.item_name, s.category, s.type as item_type, s.serial_number, s.model, s.unit,
               u.name as registered_user_name, u.phone as registered_user_phone, u.username as registered_username
        FROM customer_inventory ci
        LEFT JOIN inventory_stock s ON ci.stock_id = s.id
        LEFT JOIN users u ON ci.user_id = u.id
        WHERE ci.invoice_no = ? AND ci.company_id = ?
        ORDER BY ci.id ASC
    ", [$invoice_no, $company_id]);
}

$primary = !empty($sales) ? $sales[0] : null;

$customer_name = 'N/A';
$customer_phone = 'N/A';

if ($primary) {
    if (!empty($primary['user_id'])) {
        $customer_name = $primary['registered_user_name'] ?? 'User #' . $primary['user_id'];
        if (!empty($primary['registered_username'])) {
            $customer_name .= ' (' . $primary['registered_username'] . ')';
        }
        $customer_phone = $primary['registered_user_phone'] ?? 'N/A';
    } else {
        $customer_name = !empty($primary['customer_name']) ? $primary['customer_name'] : 'Walk-in Customer';
        $customer_phone = !empty($primary['customer_phone']) ? $primary['customer_phone'] : 'N/A';
    }
}

$grand_total = 0;
foreach ($sales as $item) {
    $grand_total += ((float)$item['quantity'] * (float)$item['sale_price']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sale Invoice - <?= htmlspecialchars($invoice_no ?: 'View') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../../assets/fontawesome/css/all.min.css' ?>">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #0f172a;
            color: #f8fafc;
            margin: 0;
            padding: 24px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
        }
        .invoice-card {
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            width: 100%;
            max-width: 850px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            position: relative;
        }
        .invoice-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-bottom: 24px;
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .btn-print {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        .btn-print:hover { opacity: 0.9; transform: translateY(-1px); }
        .btn-close {
            background: #334155;
            color: #cbd5e1;
        }
        .btn-close:hover { background: #475569; }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 24px;
            margin-bottom: 24px;
        }
        .company-info h1 {
            font-size: 24px;
            font-weight: 800;
            color: #38bdf8;
            margin: 0 0 6px 0;
        }
        .company-info p {
            font-size: 13px;
            color: #94a3b8;
            margin: 2px 0;
        }
        .invoice-title {
            text-align: right;
        }
        .invoice-title h2 {
            font-size: 26px;
            font-weight: 800;
            color: #f8fafc;
            margin: 0 0 6px 0;
            letter-spacing: 1px;
        }
        .badge-inv {
            display: inline-block;
            background: rgba(56, 189, 248, 0.15);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.3);
            font-size: 13px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 6px;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            background: rgba(15, 23, 42, 0.5);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .meta-block h4 {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            margin: 0 0 8px 0;
        }
        .meta-block p {
            font-size: 14px;
            font-weight: 500;
            color: #f1f5f9;
            margin: 3px 0;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            font-size: 12px;
            font-weight: 700;
            border-radius: 6px;
            text-transform: uppercase;
        }
        .status-paid { background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); }
        .status-due { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        table.items-table th {
            background: #0f172a;
            color: #94a3b8;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            text-align: left;
            padding: 12px 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        table.items-table td {
            padding: 14px 16px;
            font-size: 13px;
            color: #e2e8f0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        table.items-table tr:last-child td { border-bottom: none; }

        .invoice-summary {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-top: 24px;
        }
        .invoice-notes {
            max-width: 50%;
        }
        .invoice-notes h5 {
            font-size: 12px;
            color: #64748b;
            text-transform: uppercase;
            margin: 0 0 6px 0;
        }
        .invoice-notes p {
            font-size: 13px;
            color: #94a3b8;
            margin: 0;
        }
        .total-box {
            background: rgba(15, 23, 42, 0.75);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 16px 24px;
            width: 280px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            color: #94a3b8;
            margin-bottom: 8px;
        }
        .total-row.grand {
            font-size: 18px;
            font-weight: 800;
            color: #38bdf8;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 8px;
            margin-bottom: 0;
        }

        .invoice-footer {
            margin-top: 48px;
            padding-top: 24px;
            border-top: 1px dashed rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .signature-line {
            text-align: center;
            width: 200px;
            border-top: 1px solid #475569;
            padding-top: 6px;
            font-size: 12px;
            color: #94a3b8;
        }

        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
            }
            .invoice-card {
                background: #ffffff !important;
                color: #000000 !important;
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
            .invoice-actions { display: none !important; }
            .company-info h1 { color: #0284c7 !important; }
            .company-info p, .meta-block p, .invoice-notes p { color: #334155 !important; }
            .invoice-title h2 { color: #0f172a !important; }
            .meta-grid, .total-box {
                background: #f8fafc !important;
                border: 1px solid #e2e8f0 !important;
            }
            table.items-table th {
                background: #f1f5f9 !important;
                color: #334155 !important;
                border-bottom: 2px solid #cbd5e1 !important;
            }
            table.items-table td {
                color: #0f172a !important;
                border-bottom: 1px solid #e2e8f0 !important;
            }
            .total-row { color: #475569 !important; }
            .total-row.grand { color: #0284c7 !important; }
            .signature-line { border-top-color: #94a3b8 !important; color: #475569 !important; }
        }
    </style>
</head>
<body>

<div class="invoice-card">
    <div class="invoice-actions">
        <button onclick="window.print()" class="btn-action btn-print">
            <i class="fas fa-print"></i> Print Invoice
        </button>
        <button onclick="window.close()" class="btn-action btn-close">
            <i class="fas fa-times"></i> Close
        </button>
    </div>

    <?php if (empty($primary)): ?>
        <div style="text-align: center; padding: 40px 0;">
            <i class="fas fa-exclamation-circle" style="font-size: 48px; color: #f87171; margin-bottom: 16px;"></i>
            <h2 style="font-size: 20px; font-weight: 700; margin: 0 0 8px 0;">Invoice Not Found</h2>
            <p style="color: #94a3b8; font-size: 14px;">No sale records found for invoice number: <strong><?= htmlspecialchars($invoice_no) ?></strong></p>
        </div>
    <?php else: ?>
        <div class="invoice-header">
            <div class="company-info">
                <h1><?= htmlspecialchars($company['company_name'] ?? $site_name) ?></h1>
                <p><i class="fas fa-building"></i> ISP Management & Solutions</p>
                <?php if (!empty($company['phone'])): ?>
                    <p><i class="fas fa-phone"></i> <?= htmlspecialchars($company['phone']) ?></p>
                <?php endif; ?>
                <?php if (!empty($company['address'])): ?>
                    <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($company['address']) ?></p>
                <?php endif; ?>
            </div>
            <div class="invoice-title">
                <h2>SALE INVOICE</h2>
                <div class="badge-inv"><?= htmlspecialchars($primary['invoice_no']) ?></div>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-block">
                <h4>Customer Details</h4>
                <p><strong>Name:</strong> <?= htmlspecialchars($customer_name) ?></p>
                <p><strong>Phone:</strong> <?= htmlspecialchars($customer_phone) ?></p>
            </div>
            <div class="meta-block" style="text-align: right;">
                <h4>Invoice Info</h4>
                <p><strong>Date:</strong> <?= date('d M, Y h:i A', strtotime($primary['created_at'])) ?></p>
                <p><strong>Payment Status:</strong> 
                    <?php if (($primary['payment_status'] ?? 'paid') === 'paid'): ?>
                        <span class="status-badge status-paid">PAID</span>
                    <?php else: ?>
                        <span class="status-badge status-due">DUE</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 50px;">#</th>
                    <th>Item Description</th>
                    <th>Category</th>
                    <th>Serial / Model</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Price</th>
                    <th style="text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php $sl = 1; foreach ($sales as $item): 
                    $qty = (float)$item['quantity'];
                    $price = (float)$item['sale_price'];
                    $total = $qty * $price;
                ?>
                <tr>
                    <td><?= $sl++ ?></td>
                    <td>
                        <strong><?= htmlspecialchars($item['item_name'] ?? 'Inventory Item') ?></strong>
                        <?php if (!empty($item['item_type'])): ?>
                            <span style="font-size: 11px; color: #64748b; margin-left: 4px;">(<?= htmlspecialchars($item['item_type']) ?>)</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($item['category'] ?? 'General') ?></td>
                    <td><?= htmlspecialchars($item['serial_number'] ?? ($item['model'] ?? '-')) ?></td>
                    <td style="text-align: center;"><?= $qty ?> <?= htmlspecialchars($item['unit'] ?? '') ?></td>
                    <td style="text-align: right;">৳<?= number_format($price, 2) ?></td>
                    <td style="text-align: right; font-weight: 600;">৳<?= number_format($total, 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="invoice-summary">
            <div class="invoice-notes">
                <?php if (!empty($primary['notes'])): ?>
                    <h5>Notes / Remarks:</h5>
                    <p><?= nl2br(htmlspecialchars($primary['notes'])) ?></p>
                <?php endif; ?>
            </div>
            <div class="total-box">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>৳<?= number_format($grand_total, 2) ?></span>
                </div>
                <div class="total-row grand">
                    <span>Grand Total:</span>
                    <span>৳<?= number_format($grand_total, 2) ?></span>
                </div>
            </div>
        </div>

        <div class="invoice-footer">
            <div style="font-size: 11px; color: #64748b;">
                Generated on <?= date('Y-m-d H:i:s') ?> | System Invoice
            </div>
            <div class="signature-line">
                Authorized Signature
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($auto_print): ?>
<script>
    window.addEventListener('DOMContentLoaded', () => {
        window.print();
    });
</script>
<?php endif; ?>

</body>
</html>