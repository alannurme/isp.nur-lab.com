<?php
// company/billing/print_invoice.php — Professional Customer Recharge Invoice
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (defined('FCPATH') && file_exists(FCPATH . '../includes/db.php')) {
        require_once FCPATH . '../includes/db.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

$sale_id = (int)($_GET['id'] ?? $_GET['sale_id'] ?? 0);
if ($sale_id <= 0) {
    echo "<div style='font-family:sans-serif; text-align:center; padding:50px;'><h2>Invalid Invoice ID</h2><p>Please specify a valid recharge transaction ID.</p></div>";
    exit;
}

// Fetch sale record
$sale = $db->fetchOne("SELECT * FROM sales WHERE id = ? AND company_id = ?", [$sale_id, $company_id]);
if (!$sale) {
    echo "<div style='font-family:sans-serif; text-align:center; padding:50px;'><h2>Invoice Not Found</h2><p>The requested invoice does not exist or does not belong to your company.</p></div>";
    exit;
}

// Fetch customer user details
$customer = $db->fetchOne("SELECT * FROM users WHERE username = ? AND company_id = ?", [$sale['customer'], $company_id]);

// Fetch company details
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$company_name = $company['company_name'] ?? 'ISP Service';

$logo_url = '';
if (!empty($company['logo'])) {
    $logo_url = preg_match('/^https?:\/\//i', $company['logo']) ? $company['logo'] : (function_exists('base_url') ? base_url($company['logo']) : '../' . $company['logo']);
}

$is_paid = (($sale['payment_status'] ?? 'paid') === 'paid') && ($sale['reversed'] != 1);
$is_reversed = ($sale['reversed'] == 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #INV-<?= str_pad($sale['id'], 6, '0', STR_PAD_LEFT) ?> - <?= htmlspecialchars($customer['fullname'] ?? $sale['customer']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 30px 15px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .action-bar {
            max-width: 820px;
            margin: 0 auto 20px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            border: none;
        }
        .btn-print {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #fff;
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.3);
        }
        .btn-print:hover { opacity: 0.95; transform: translateY(-1px); }
        .btn-back {
            background: #fff;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        .btn-back:hover { background: #f8fafc; color: #0f172a; }

        .invoice-card {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px -5px rgba(0,0,0,0.06), 0 0 0 1px rgba(0,0,0,0.04);
            padding: 40px 45px;
            position: relative;
        }

        .inv-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 25px;
            border-bottom: 2px solid #f1f5f9;
            margin-bottom: 30px;
        }
        .company-meta h2 {
            margin: 0 0 6px 0;
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
        }
        .company-meta p {
            margin: 2px 0;
            font-size: 13px;
            color: #64748b;
            line-height: 1.5;
        }
        .company-logo-img {
            max-height: 55px;
            max-width: 200px;
            object-fit: contain;
            margin-bottom: 12px;
            display: block;
        }

        .inv-badge-wrap {
            text-align: right;
        }
        .inv-title {
            font-size: 28px;
            font-weight: 900;
            letter-spacing: -0.5px;
            color: #0f172a;
            margin: 0 0 4px 0;
        }
        .inv-number {
            font-size: 14px;
            font-family: monospace;
            font-weight: 700;
            color: #6366f1;
            margin: 0 0 10px 0;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-paid {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
        .status-unpaid {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        .status-reversed {
            background: #fef3c7;
            color: #d97706;
            border: 1px solid #fde68a;
        }

        .parties-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 35px;
        }
        .party-box h4 {
            margin: 0 0 12px 0;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #94a3b8;
        }
        .party-box .p-name {
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .party-box .p-line {
            font-size: 13.5px;
            color: #475569;
            margin: 3px 0;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .party-box .p-line i {
            width: 16px;
            color: #94a3b8;
            font-size: 12px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .items-table th {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            border-bottom: 2px solid #e2e8f0;
            padding: 12px 16px;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #475569;
        }
        .items-table td {
            padding: 16px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14px;
            color: #1e293b;
        }
        .items-table td.text-right, .items-table th.text-right {
            text-align: right;
        }

        .summary-wrap {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 40px;
        }
        .summary-box {
            width: 320px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px 22px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13.5px;
            color: #64748b;
            margin-bottom: 8px;
        }
        .summary-row.total-row {
            border-top: 2px dashed #cbd5e1;
            padding-top: 10px;
            margin-top: 10px;
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
        }

        .signatures-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            margin-top: 60px;
            padding-top: 20px;
        }
        .sig-block {
            text-align: center;
        }
        .sig-line {
            border-top: 1px solid #94a3b8;
            margin-bottom: 6px;
        }
        .sig-title {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .inv-footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #f1f5f9;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            line-height: 1.6;
        }

        @media print {
            body { background: #fff; padding: 0; }
            .action-bar { display: none !important; }
            .invoice-card {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body>

    <div class="action-bar">
        <a href="javascript:history.back()" class="btn-action btn-back">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <button onclick="window.print()" class="btn-action btn-print">
            <i class="fas fa-print"></i> Print / Download PDF
        </button>
    </div>

    <div class="invoice-card">
        <!-- Header -->
        <div class="inv-header">
            <div class="company-meta">
                <?php if ($logo_url): ?>
                    <img src="<?= htmlspecialchars($logo_url) ?>" alt="Logo" class="company-logo-img">
                <?php endif; ?>
                <h2><?= htmlspecialchars($company_name) ?></h2>
                <?php if (!empty($company['address'])): ?>
                    <p><i class="fas fa-map-marker-alt" style="width:14px;"></i> <?= htmlspecialchars($company['address']) ?></p>
                <?php endif; ?>
                <?php if (!empty($company['phone'])): ?>
                    <p><i class="fas fa-phone-alt" style="width:14px;"></i> <?= htmlspecialchars($company['phone']) ?></p>
                <?php endif; ?>
                <?php if (!empty($company['email'])): ?>
                    <p><i class="fas fa-envelope" style="width:14px;"></i> <?= htmlspecialchars($company['email']) ?></p>
                <?php endif; ?>
            </div>

            <div class="inv-badge-wrap">
                <div class="inv-title">INVOICE</div>
                <div class="inv-number">#INV-<?= str_pad($sale['id'], 6, '0', STR_PAD_LEFT) ?></div>
                <div>
                    <?php if ($is_reversed): ?>
                        <span class="status-pill status-reversed"><i class="fas fa-undo"></i> Reversed</span>
                    <?php elseif ($is_paid): ?>
                        <span class="status-pill status-paid"><i class="fas fa-check-circle"></i> Paid</span>
                    <?php else: ?>
                        <span class="status-pill status-unpaid"><i class="fas fa-exclamation-circle"></i> Unpaid / Due</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Parties Info -->
        <div class="parties-grid">
            <div class="party-box">
                <h4>Customer Details</h4>
                <div class="p-name"><?= htmlspecialchars($customer['fullname'] ?? $sale['customer']) ?></div>
                <div class="p-line"><i class="fas fa-at"></i> Username: <strong><?= htmlspecialchars($sale['customer']) ?></strong></div>
                <?php if (!empty($customer['phone'])): ?>
                    <div class="p-line"><i class="fas fa-phone"></i> Mobile: <?= htmlspecialchars($customer['phone']) ?></div>
                <?php endif; ?>
                <?php if (!empty($customer['email'])): ?>
                    <div class="p-line"><i class="fas fa-envelope"></i> Email: <?= htmlspecialchars($customer['email']) ?></div>
                <?php endif; ?>
                <?php if (!empty($customer['address'])): ?>
                    <div class="p-line"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($customer['address']) ?></div>
                <?php endif; ?>
                <div class="p-line">
                    <i class="fas fa-network-wired"></i> Connection: <strong style="text-transform:uppercase;"><?= htmlspecialchars($sale['service_type'] ?? ($customer['connection_type'] ?? 'PPPoE')) ?></strong>
                </div>
            </div>

            <div class="party-box" style="text-align: right;">
                <h4>Invoice Summary</h4>
                <div class="p-line" style="justify-content: flex-end;">
                    <i class="fas fa-calendar-alt"></i> Billing Date: <strong><?= date("d M Y, h:i A", strtotime($sale['date'])) ?></strong>
                </div>
                <?php if (!empty($customer['expiry_date'])): ?>
                    <div class="p-line" style="justify-content: flex-end;">
                        <i class="fas fa-clock"></i> Valid Till: <strong><?= date("d M Y, h:i A", strtotime($customer['expiry_date'])) ?></strong>
                    </div>
                <?php endif; ?>
                <div class="p-line" style="justify-content: flex-end;">
                    <i class="fas fa-user-shield"></i> Recharged By: <strong><?= htmlspecialchars($sale['reseller'] ?: 'Company Admin') ?></strong>
                </div>
                <?php if (!empty($sale['voucher_code'])): ?>
                    <div class="p-line" style="justify-content: flex-end;">
                        <i class="fas fa-ticket-alt"></i> Voucher Code: <strong><?= htmlspecialchars($sale['voucher_code']) ?></strong>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Table of Items -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 50px;">#</th>
                    <th>Item Description</th>
                    <th>Service Type</th>
                    <th>Profile / Plan</th>
                    <th class="text-right">Amount (BDT)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>
                        <strong style="color:#0f172a;">Internet Service Recharge</strong>
                        <div style="font-size:12px; color:#64748b; margin-top:3px;">
                            Account: <?= htmlspecialchars($sale['customer']) ?> (<?= htmlspecialchars($customer['fullname'] ?? '') ?>)
                        </div>
                    </td>
                    <td style="text-transform:uppercase; font-weight:700; color:#475569;">
                        <?= htmlspecialchars($sale['service_type'] ?? 'PPPoE') ?>
                    </td>
                    <td>
                        <span style="font-weight:700; color:#4f46e5;"><?= htmlspecialchars($sale['profile']) ?></span>
                    </td>
                    <td class="text-right" style="font-weight:800; font-size:15px;">
                        <?= number_format((float)$sale['price'], 2) ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Summary -->
        <div class="summary-wrap">
            <div class="summary-box">
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span>BDT <?= number_format((float)$sale['price'], 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Discount / VAT:</span>
                    <span>BDT 0.00</span>
                </div>
                <div class="summary-row">
                    <span>Payment Status:</span>
                    <strong style="color: <?= $is_paid ? '#059669' : '#dc2626' ?>;"><?= $is_paid ? 'PAID' : 'DUE / UNPAID' ?></strong>
                </div>
                <div class="summary-row total-row">
                    <span>Total Amount:</span>
                    <span style="color:#4f46e5;">BDT <?= number_format((float)$sale['price'], 2) ?></span>
                </div>
            </div>
        </div>

        <!-- Signatures -->
        <div class="signatures-grid">
            <div class="sig-block">
                <div class="sig-line"></div>
                <div class="sig-title">Customer Signature</div>
            </div>
            <div class="sig-block">
                <div class="sig-line"></div>
                <div class="sig-title">Authorized Representative</div>
            </div>
        </div>

        <!-- Footer -->
        <div class="inv-footer">
            Thank you for choosing <strong><?= htmlspecialchars($company_name) ?></strong>!<br>
            This is a computer generated invoice and requires no physical seal if authorized digitally.
            <?php if (!empty($company['phone'])): ?>
                • Customer Support: <?= htmlspecialchars($company['phone']) ?>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>
