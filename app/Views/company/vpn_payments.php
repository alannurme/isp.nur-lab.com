<?php
// company/vpn_payments.php
$company   = $company ?? [];
$customer  = $customer ?? [];
$real_cid  = $real_cid ?? 0;
$payments  = $payments ?? [];
$site_name = $site_name ?? 'NUR LAB ISP';
$current_page = 'vpn_payments.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment History | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <style>
        @media (max-width: 768px) {
            .main-content {
                padding: 80px 15px 15px !important;
            }
            .main-content header {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 15px !important;
            }
            .vpn-table-wrap {
                padding: 10px !important;
                border-radius: 12px !important;
                margin-top: 10px !important;
            }
        }
        .table-responsive {
            width: 100% !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
        }
        .table-responsive table {
            min-width: 700px !important;
        }
        .table-responsive th, .table-responsive td {
            white-space: nowrap !important;
        }
    </style>
</head>
<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>
    <main class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Payment History</h2>
                <p style="color: var(--text-muted); font-size: 14px;">View your past transactions and invoice details</p>
            </div>
            <?php if (file_exists(APPPATH . 'Views/company/includes/header_actions.php')) include APPPATH . 'Views/company/includes/header_actions.php'; ?>
        </header>

        <div style="margin-top: 20px;">
            <div class="vpn-table-wrap">
                <div class="vpn-section-header">
                    <div class="vpn-section-title"><i class="fas fa-file-invoice-dollar"></i> Recent Invoices</div>
                </div>
                <div class="table-responsive">
                <table class="vpn-table">
                    <thead>
                        <tr>
                            <th>Invoice ID</th>
                            <th>Package</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($payments as $p): ?>
                        <tr>
                            <td data-label="Invoice ID"><code style="background: rgba(255,255,255,0.05); padding: 4px 8px; border-radius: 6px; color: #60a5fa; font-family: monospace; font-size: 0.85rem;"><?= htmlspecialchars($p['invoice_id'] ?? '') ?></code></td>
                            <td style="font-weight: 600; color: white;" data-label="Package"><?= htmlspecialchars($p['package_name'] ?? '') ?></td>
                            <td data-label="Amount"><strong style="color: var(--accent);">৳<?= number_format(($p['amount'] ?? 0), 2) ?></strong></td>
                            <td data-label="Date"><?= date('M d, Y', strtotime($p['created_at'] ?? 'now')) ?></td>
                            <td data-label="Status">
                                <span class="vpn-status <?= strtolower($p['status'] ?? '') === 'completed' ? 'active' : 'pending' ?>">
                                    <?= strtoupper(htmlspecialchars($p['status'] ?? 'PENDING')) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($payments)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 4rem; color: var(--text-muted); font-style: italic;">
                                <i class="fas fa-folder-open" style="display: block; font-size: 2.5rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                                No payment records found.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
