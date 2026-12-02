<?php
// admin/manage_balance.php
require_once '../includes/db.php';
$active_page = 'vpn_customers';
$header_title = 'Manage Wallet';
$header_subtitle = 'Add or deduct balance & view transactions';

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

// Fetch transactions
$tx_stmt = $db->prepare("SELECT * FROM vpn_wallet_transactions WHERE customer_id = ? ORDER BY id DESC LIMIT 20");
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

<div style="display:grid;grid-template-columns:1fr 1.2fr;gap:2rem;align-items:start;">

    <!-- LEFT column: Current Balance + Balance Adjustment Forms -->
    <div>
        <!-- Customer Info Summary -->
        <div class="card" style="margin-bottom:1.5rem; background: linear-gradient(135deg, rgba(30, 41, 59, 0.7) 0%, rgba(15, 23, 42, 0.8) 100%); border: 1px solid rgba(255,255,255,0.05);">
            <div style="display:flex; align-items:center; gap:15px;">
                <div style="width:50px; height:50px; border-radius:50%; background:rgba(99,102,241,0.15); display:flex; align-items:center; justify-content:center; color:var(--primary); font-size:1.5rem;">
                    <i class="fas fa-user"></i>
                </div>
                <div>
                    <h3 style="margin:0; color:white; font-size:1.2rem;"><?= htmlspecialchars($customer['name'] ?? '') ?></h3>
                    <p style="margin:2px 0 0; color:var(--text-muted); font-size:0.85rem;"><i class="fas fa-phone-alt" style="margin-right:5px; font-size:0.75rem;"></i> <?= htmlspecialchars($customer['phone'] ?? '') ?></p>
                </div>
            </div>
        </div>

        <!-- Balance Management -->
        <div class="card">
            <div class="card-title" style="margin-bottom:1.5rem;"><i class="fas fa-wallet" style="color:#10b981; margin-right:8px;"></i> Wallet Balance Control</div>

            <!-- Current Balance -->
            <div style="background:linear-gradient(135deg,rgba(16,185,129,0.15),rgba(99,102,241,0.08));border:1px solid rgba(16,185,129,0.25);border-radius:1rem;padding:1.5rem;margin-bottom:2rem;display:flex;align-items:center;justify-content:space-between; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);">
                <div>
                    <div style="color:#94a3b8;font-size:0.8rem;font-weight:600;text-transform:uppercase;letter-spacing:1px;">Available Balance</div>
                    <div style="color:#10b981;font-size:2.2rem;font-weight:800; margin-top:5px;">৳<?= number_format($balance, 2) ?></div>
                </div>
                <div style="color:#10b981;font-size:3rem;opacity:0.3;"><i class="fas fa-wallet"></i></div>
            </div>

            <!-- Add Balance -->
            <form action="api/adjust_balance.php" method="POST">
                <input type="hidden" name="customer_id" value="<?= $id ?>">
                <input type="hidden" name="action" value="add">
                <label class="form-label" style="color:#10b981;margin-bottom:0.75rem;display:flex;align-items:center;gap:8px;font-weight:600;"><i class="fas fa-plus-circle"></i> Add Balance (টাকা যোগ করুন)</label>
                <div style="display:flex;gap:0.75rem;margin-bottom:0.75rem;">
                    <input type="number" name="amount" class="form-control" placeholder="Amount (৳)" min="1" step="0.01" required style="flex:1;">
                    <button type="submit" style="background:#10b981;border:none;color:white;padding:0 1.5rem;border-radius:0.75rem;cursor:pointer;font-weight:700;white-space:nowrap;transition:all 0.2s ease;">
                        <i class="fas fa-plus"></i> Add
                    </button>
                </div>
                <input type="text" name="note" class="form-control" placeholder="Optional reference note (e.g. Received cash, Bkash payment...)" style="margin-bottom:1.5rem;">
            </form>

            <hr style="border-color:rgba(255,255,255,0.06);margin:1.5rem 0;">

            <!-- Deduct Balance -->
            <form action="api/adjust_balance.php" method="POST">
                <input type="hidden" name="customer_id" value="<?= $id ?>">
                <input type="hidden" name="action" value="deduct">
                <label class="form-label" style="color:#ef4444;margin-bottom:0.75rem;display:flex;align-items:center;gap:8px;font-weight:600;"><i class="fas fa-minus-circle"></i> Deduct Balance (টাকা কেটে নিন)</label>
                <div style="display:flex;gap:0.75rem;margin-bottom:0.75rem;">
                    <input type="number" name="amount" class="form-control" placeholder="Amount (৳)" min="1" step="0.01" required style="flex:1;">
                    <button type="submit" onclick="return confirm('আপনি কি নিশ্চিত যে কাস্টমারের অ্যাকাউন্ট থেকে ব্যালেন্স কেটে নিতে চান?')"
                        style="background:#ef4444;border:none;color:white;padding:0 1.5rem;border-radius:0.75rem;cursor:pointer;font-weight:700;white-space:nowrap;transition:all 0.2s ease;">
                        <i class="fas fa-minus"></i> Deduct
                    </button>
                </div>
                <input type="text" name="note" class="form-control" placeholder="Optional reference note (e.g. Fine, Adjustment...)" style="margin-bottom:1rem;">
            </form>
            
            <div style="margin-top:2rem;">
                <a href="customers.php" class="btn btn-outline" style="width:100%; height:44px; justify-content:center; align-items:center; display:flex; border-radius:0.75rem;">
                    <i class="fas fa-arrow-left" style="margin-right:8px;"></i> Back to Customers List
                </a>
            </div>
        </div>
    </div>

    <!-- RIGHT column: Transaction History -->
    <div class="card" style="background: linear-gradient(135deg, rgba(30, 41, 59, 0.4) 0%, rgba(15, 23, 42, 0.6) 100%);">
        <div class="card-title" style="margin-bottom:1.5rem;"><i class="fas fa-history" style="color:var(--primary); margin-right:8px;"></i> Wallet Transaction Logs</div>
        
        <?php if (empty($transactions)): ?>
            <div style="text-align:center;padding:4rem 0;color:var(--text-muted);">
                <i class="fas fa-receipt" style="font-size:3rem;display:block;margin-bottom:1.25rem;opacity:0.25;"></i>
                কোনো লেনদেনের ইতিহাস পাওয়া যায়নি।
            </div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:0.75rem;max-height:75vh;overflow-y:auto; padding-right:5px;">
            <?php foreach($transactions as $tx):
                $is_in = in_array($tx['type'], ['topup','admin_add']);
                $label = match($tx['type']) {
                    'topup'        => 'Topup (UddoktaPay)',
                    'admin_add'    => 'Admin Credit',
                    'purchase'     => 'VPN Purchase',
                    'renewal'      => 'VPN Renewal',
                    'admin_deduct' => 'Admin Deduct',
                    default        => ucfirst($tx['type'])
                };
            ?>
            <div style="background:rgba(15, 23, 42, 0.4);border:1px solid rgba(255,255,255,0.05);border-radius:0.75rem;padding:1rem;display:flex;align-items:center;gap:1rem; transition: all 0.2s ease;">
                <div style="width:38px;height:38px;border-radius:10px;background:<?= $is_in ? 'rgba(16,185,129,0.12)' : 'rgba(239,68,68,0.12)' ?>;display:flex;align-items:center;justify-content:center;color:<?= $is_in ? '#10b981' : '#ef4444' ?>;flex-shrink:0;">
                    <i class="fas <?= $is_in ? 'fa-arrow-down' : 'fa-arrow-up' ?>"></i>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="color:white;font-weight:600;font-size:0.875rem;"><?= $label ?></div>
                    <div style="color:#64748b;font-size:0.75rem;margin-top:2px;"><?= date('M d, Y H:i', strtotime($tx['created_at'])) ?></div>
                    <?php if ($tx['description']): ?>
                    <div style="color:#475569;font-size:0.75rem;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($tx['description']) ?></div>
                    <?php endif; ?>
                </div>
                <div style="color:<?= $is_in ? '#10b981' : '#ef4444' ?>;font-weight:700;font-size:1rem;white-space:nowrap;">
                    <?= $is_in ? '+' : '-' ?>৳<?= number_format($tx['amount'], 2) ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php include 'layout/footer.php'; ?>
