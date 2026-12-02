<?php
// customer/recharge_history.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Recharge History";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/customer/header.php')) {
    require_once(APPPATH . 'Views/customer/header.php');
}

// Fetch all sales/recharge records for the user
$history = $db_sq->fetchAll("SELECT * FROM sales WHERE customer = ? AND company_id = ? ORDER BY date DESC", [$user, $company_id]);
?>

<!-- Main Content -->
<main class="main-content">
    <div class="page-header">
        <h1 class="page-title">Recharge & Due History 📑</h1>
        <p class="page-subtitle">Track your package recharges, bills, paid status, and invoices.</p>
    </div>

    <!-- Alert Notifications -->
    <?php if (isset($_SESSION['success'])): ?>
        <div style="background: #dcfce7; border: 1px solid #bbf7d0; color: #15803d; padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div style="background: #fee2e2; border: 1px solid #fecaca; color: #b91c1c; padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="data-card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list-ul"></i> Transaction History</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <div style="overflow-x: auto;">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Plan / Profile</th>
                            <th>Cost</th>
                            <th>Status</th>
                            <th>Voucher</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fas fa-receipt fa-2x" style="margin-bottom: 10px; opacity: 0.3;"></i>
                                    <p>No transactions found.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($history as $h): ?>
                                <?php 
                                    $is_due = (isset($h['payment_status']) && strtolower($h['payment_status']) === 'unpaid');
                                ?>
                                <tr>
                                    <td><?= date("d M Y, h:i A", strtotime($h['date'])) ?></td>
                                    <td><strong><?= htmlspecialchars($h['profile']) ?></strong></td>
                                    <td style="font-weight: 700; color: #3b82f6;">BDT <?= number_format($h['price'], 2) ?></td>
                                    <td>
                                        <?php if ($is_due): ?>
                                            <span style="padding: 4px 10px; font-size: 10px; font-weight: 800; border-radius: 20px; background: #fee2e2; color: #ef4444; border: 1px solid #fca5a5;">DUE</span>
                                        <?php else: ?>
                                            <span style="padding: 4px 10px; font-size: 10px; font-weight: 800; border-radius: 20px; background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;">PAID</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-family: monospace; font-size: 13px;"><?= htmlspecialchars($h['voucher_code'] ?? 'N/A') ?></td>
                                    <td>
                                        <div style="display: flex; gap: 8px;">
                                            <a href="<?= function_exists('base_url') ? base_url('customer/print_invoice?id=' . $h['id']) : 'print_invoice.php?id=' . $h['id'] ?>" target="_blank" class="btn-renew" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; font-size: 11px; width: auto; background: #eff6ff; border: 1px solid #bfdbfe; color: #3b82f6; text-decoration: none; border-radius: 8px; font-weight: 700;">
                                                <i class="fa fa-print"></i> Invoice
                                            </a>
                                            
                                            <?php if ($is_due): ?>
                                                <form action="<?= function_exists('base_url') ? base_url('customer/initiate_payment') : 'initiate_payment.php' ?>" method="POST" style="margin:0;">
                                                    <?php if (class_exists('CSRF') && method_exists('CSRF', 'tokenField')): ?>
                                                        <?= CSRF::tokenField() ?>
                                                    <?php endif; ?>
                                                    <input type="hidden" name="profile_id" value="<?= htmlspecialchars($h['id']) ?>">
                                                    <input type="hidden" name="is_due_payment" value="1">
                                                    <button type="submit" class="btn-renew" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; font-size: 11px; width: auto; background: #10b981; border: none; color: white; border-radius: 8px; font-weight: 700; cursor: pointer;">
                                                        <i class="fa fa-credit-card"></i> Pay Online
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php 
if (file_exists(__DIR__ . '/footer.php')) {
    require_once('footer.php');
} elseif (file_exists(APPPATH . 'Views/customer/footer.php')) {
    require_once(APPPATH . 'Views/customer/footer.php');
}
?>
