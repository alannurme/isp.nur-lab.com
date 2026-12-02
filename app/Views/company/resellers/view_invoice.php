<?php
// company/resellers/view_invoice.php — Reseller Billing Invoice Viewer
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$project_root = defined('ROOTPATH') ? ROOTPATH : realpath(__DIR__ . '/../../../../') . '/';

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

$db = Database::getInstance();

$invoice_id = $_GET['id'] ?? null;
$share_token = $_GET['token'] ?? null;

$invoice = null;
if ($share_token) {
    $invoice = $db->fetchOne("SELECT * FROM reseller_invoices WHERE share_token = ?", [$share_token]);
} elseif ($invoice_id) {
    $company_id = $_SESSION['company_id'] ?? null;
    if ($company_id) {
        $invoice = $db->fetchOne("SELECT * FROM reseller_invoices WHERE id = ? AND company_id = ?", [(int)$invoice_id, $company_id]);
    } else {
        $invoice = $db->fetchOne("SELECT * FROM reseller_invoices WHERE id = ?", [(int)$invoice_id]);
    }
}

if (!$invoice) {
    echo "<h2 style='text-align:center; color:#ef4444; margin-top:50px; font-family:sans-serif;'>Invoice not found or invalid access token.</h2>";
    exit;
}

$company_id = $invoice['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]) ?? [];
$reseller = $db->fetchOne("SELECT * FROM users WHERE username = ? AND company_id = ? AND role = 'reseller'", [$invoice['reseller_name'], $company_id]) ?? [];

// Fetch items linked to this invoice
$items = $db->fetchAll("SELECT * FROM purchase_history WHERE invoice_id = ? ORDER BY id ASC", [$invoice['id']]);

$total_amount = (float)$invoice['total_amount'];
$paid_amount  = (float)$invoice['paid_amount'];
$due_amount   = max(0, $total_amount - $paid_amount);

$status_class = 'badge-unpaid';
if ($invoice['status'] === 'paid') $status_class = 'badge-paid';
elseif ($invoice['status'] === 'partial') $status_class = 'badge-partial';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= htmlspecialchars($invoice['invoice_no']) ?> - <?= htmlspecialchars($company['company_name'] ?? 'ISP') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../../../assets/fontawesome/css/all.min.css' ?>">
    <style>
        * { box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: #0f172a; color: #f8fafc; margin: 0; padding: 40px 20px; }
        .invoice-card {
            max-width: 800px;
            margin: 0 auto;
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 20px; }
        .logo-title { font-size: 24px; font-weight: 800; color: #6366f1; text-transform: uppercase; margin: 0; }
        .company-info { font-size: 13px; color: #94a3b8; margin-top: 6px; line-height: 1.5; }
        .invoice-title { font-size: 28px; font-weight: 800; color: #f8fafc; text-align: right; margin: 0; }
        .inv-meta { font-size: 13px; color: #94a3b8; text-align: right; margin-top: 6px; }
        
        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-weight: 700; font-size: 12px; text-transform: uppercase; margin-top: 8px; }
        .badge-paid { background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); }
        .badge-partial { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); }
        .badge-unpaid { background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.3); }

        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .info-box { background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.05); padding: 16px; border-radius: 10px; }
        .info-box h4 { margin: 0 0 8px 0; font-size: 11px; text-transform: uppercase; color: #6366f1; letter-spacing: 0.5px; }
        .info-box p { margin: 2px 0; font-size: 13px; color: #cbd5e1; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th { background: rgba(15, 23, 42, 0.7); color: #94a3b8; font-size: 12px; font-weight: 700; text-transform: uppercase; padding: 12px 16px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.1); }
        td { padding: 14px 16px; font-size: 13px; color: #f1f5f9; border-bottom: 1px solid rgba(255,255,255,0.05); }

        .summary-wrap { display: flex; justify-content: flex-end; }
        .summary-table { width: 280px; }
        .summary-table tr td:first-child { color: #94a3b8; }
        .summary-table tr td:last-child { text-align: right; font-weight: 700; }

        .actions { display: flex; justify-content: space-between; align-items: center; margin-top: 40px; pt: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .btn { padding: 10px 20px; border-radius: 8px; font-weight: 600; font-size: 13px; text-decoration: none; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-print { background: #6366f1; color: white; }
        .btn-print:hover { background: #4f46e5; }
        .btn-close { background: rgba(255,255,255,0.1); color: #94a3b8; }

        @media print {
            body { background: white; color: black; padding: 0; }
            .invoice-card { background: white; border: none; box-shadow: none; color: black; max-width: 100%; }
            .logo-title { color: #000; }
            .invoice-title { color: #000; }
            .info-box { background: #f8fafc; border: 1px solid #e2e8f0; }
            .info-box p { color: #334155; }
            th { background: #f1f5f9; color: #475569; }
            td { color: #1e293b; border-bottom: 1px solid #e2e8f0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="invoice-card">
        <div class="header">
            <div>
                <h1 class="logo-title"><?= htmlspecialchars($company['company_name'] ?? 'NUR LAB ISP') ?></h1>
                <div class="company-info">
                    <?= htmlspecialchars($company['email'] ?? '') ?><br>
                    <?= htmlspecialchars($company['phone'] ?? '') ?><br>
                    <?= htmlspecialchars($company['address'] ?? '') ?>
                </div>
            </div>
            <div>
                <h2 class="invoice-title">INVOICE</h2>
                <div class="inv-meta">
                    <strong>#<?= htmlspecialchars($invoice['invoice_no']) ?></strong><br>
                    Date: <?= date('d M, Y h:i A', strtotime($invoice['created_at'])) ?><br>
                    <span class="badge <?= $status_class ?>"><?= ucfirst($invoice['status']) ?></span>
                </div>
            </div>
        </div>

        <div class="details-grid">
            <div class="info-box">
                <h4>Billed To (Reseller)</h4>
                <p><strong><?= htmlspecialchars($reseller['fullname'] ?? $invoice['reseller_name']) ?></strong></p>
                <p>Username: <?= htmlspecialchars($invoice['reseller_name']) ?></p>
                <p>Phone: <?= htmlspecialchars($reseller['phone'] ?? 'N/A') ?></p>
                <p>Email: <?= htmlspecialchars($reseller['email'] ?? 'N/A') ?></p>
            </div>
            <div class="info-box">
                <h4>Payment Info</h4>
                <p>Total Amount: <strong>BDT <?= number_format($total_amount, 2) ?></strong></p>
                <p>Paid Amount: <strong style="color: #34d399;">BDT <?= number_format($paid_amount, 2) ?></strong></p>
                <p>Outstanding Due: <strong style="color: #fca5a5;">BDT <?= number_format($due_amount, 2) ?></strong></p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item Description / Profile</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Total Price</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($items)): ?>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($item['profile_name']) ?></strong>
                                <?php if (!empty($item['batch_id'])): ?>
                                    <br><small style="color: #94a3b8;">Batch: <?= htmlspecialchars($item['batch_id']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;"><?= (int)$item['voucher_count'] ?></td>
                            <td style="text-align: right;">BDT <?= number_format((float)$item['total_price'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td>Reseller Invoice Charges</td>
                        <td style="text-align: center;">1</td>
                        <td style="text-align: right;">BDT <?= number_format($total_amount, 2) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="summary-wrap">
            <table class="summary-table">
                <tr>
                    <td>Total Amount:</td>
                    <td>BDT <?= number_format($total_amount, 2) ?></td>
                </tr>
                <tr>
                    <td>Paid Amount:</td>
                    <td>BDT <?= number_format($paid_amount, 2) ?></td>
                </tr>
                <tr style="border-top: 1px solid rgba(255,255,255,0.1); font-size: 15px;">
                    <td style="color: #f8fafc; padding-top: 8px;">Net Due:</td>
                    <td style="color: #ef4444; padding-top: 8px;">BDT <?= number_format($due_amount, 2) ?></td>
                </tr>
            </table>
        </div>

        <div class="actions">
            <button onclick="window.close()" class="btn btn-close"><i class="fas fa-times"></i> Close Window</button>
            <button onclick="window.print()" class="btn btn-print"><i class="fas fa-print"></i> Print Invoice</button>
        </div>
    </div>
</body>
</html>