<?php
// admin/edit_customer.php
require_once '../includes/db.php';
$active_page = 'vpn_customers';
$header_title = 'Edit Customer';
$header_subtitle = 'Update customer profile & manage balance';

include 'layout/header.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM vpn_customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    echo "<div class='card'>Customer not found.</div>";
    include 'layout/footer.php';
    exit;
}

$balance = (float)($customer['balance'] ?? 0);

// Fetch recent transactions
$tx_stmt = $db->prepare("SELECT * FROM vpn_wallet_transactions WHERE customer_id = ? ORDER BY id DESC LIMIT 15");
$tx_stmt->execute([$id]);
$transactions = $tx_stmt->fetchAll(PDO::FETCH_ASSOC);

$msg   = $_GET['msg']   ?? '';
$error = $_GET['error'] ?? '';
?>

<?php if ($msg): ?>
<div style="background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.3);color:#10b981;padding:1rem 1.5rem;border-radius:1rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:10px;">
    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);color:#ef4444;padding:1rem 1.5rem;border-radius:1rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:10px;">
    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div style="max-width: 650px; margin: 0 auto;">

<!-- Profile Edit -->
<div class="card">
    <div class="card-title" style="margin-bottom:1.5rem;"><i class="fas fa-user-edit" style="color:var(--primary); margin-right:8px;"></i> Customer Profile: <?= htmlspecialchars($customer['name'] ?? '') ?></div>
    <form action="../api/manage_customer.php?action=edit" method="POST">
        <input type="hidden" name="id" value="<?= $customer['id'] ?>">
        <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($customer['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Email (Username)</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($customer['email'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Password</label>
            <?php
                $is_hashed = (strpos($customer['password'] ?? '', '$2y$') === 0);
                $display_password = $is_hashed ? '' : ($customer['password'] ?? '');
            ?>
            <input type="text" name="password" class="form-control"
                   value="<?= htmlspecialchars($display_password) ?>"
                   placeholder="<?= $is_hashed ? 'Hidden. Type new to change.' : 'Leave blank to keep' ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" style="height:80px;resize:vertical;"><?= htmlspecialchars($customer['address'] ?? '') ?></textarea>
        </div>
        <div style="display:flex;gap:10px;margin-top:2rem;">
            <button type="submit" class="btn btn-primary" style="flex:1;height:44px;"><i class="fas fa-save" style="margin-right:8px;"></i>Save Changes</button>
            <a href="customers.php" class="btn btn-outline" style="flex:1;height:44px;justify-content:center;align-items:center;display:flex;">Cancel</a>
        </div>
    </form>
</div>

</div>

<?php include 'layout/footer.php'; ?>
