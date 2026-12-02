<?php
// admin/customers.php
require_once '../includes/db.php';

$active_page = 'vpn_customers';
$header_title = 'Customer Management';
$header_subtitle = 'View and manage your clients';

// Auto-sync companies from main system to vpn_customers
$companies_stmt = $db->query("SELECT * FROM companies");
if ($companies_stmt) {
    $companies = $companies_stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($companies as $comp) {
        if (!empty($comp['email'])) {
            $stmt_check = $db->prepare("SELECT id FROM vpn_customers WHERE email = ?");
            $stmt_check->execute([$comp['email']]);
            if (!$stmt_check->fetch()) {
                $password_hash = password_hash($comp['phone'] ?? '123456', PASSWORD_DEFAULT);
                $stmt_ins = $db->prepare("INSERT INTO vpn_customers (name, email, password, phone, address, balance) VALUES (?, ?, ?, ?, ?, 0.00)");
                $stmt_ins->execute([$comp['company_name'], $comp['email'], $password_hash, $comp['phone'], $comp['address']]);
            }
        }
    }
}

$stmt = $db->query("SELECT * FROM vpn_customers WHERE email IS NOT NULL AND email != '' ORDER BY id DESC");
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'layout/header.php';
?>

<?php if (isset($_GET['msg'])): ?>
    <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid var(--accent); color: var(--accent); padding: 1rem; border-radius: 0.8rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-check-circle"></i>
        <span><?= htmlspecialchars($_GET['msg']) ?></span>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); padding: 1rem; border-radius: 0.8rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-exclamation-circle"></i>
        <span><?= htmlspecialchars($_GET['error']) ?></span>
    </div>
<?php endif; ?>

<div class="table-container">
    <div class="table-header">
        <h2>Customer List</h2>
        <button class="btn btn-primary" onclick="openModal('addCustomerModal')"><i class="fas fa-user-plus"></i> Add New Customer</button>
    </div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Phone Number</th>
                <th>Balance</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($customers as $c): ?>
            <tr>
                <td data-label="ID"><?= $c['id'] ?></td>
                <td style="font-weight: 600;" data-label="Full Name"><?= htmlspecialchars($c['name'] ?? '') ?></td>
                <td data-label="Phone Number"><?= htmlspecialchars($c['phone'] ?? '') ?></td>
                <td data-label="Balance">
                    <span style="color:#10b981;font-weight:700;">৳<?= number_format((float)($c['balance'] ?? 0), 2) ?></span>
                </td>
                <td data-label="Created"><?= !empty($c['created_at']) ? date('M d, Y', strtotime($c['created_at'])) : 'N/A' ?></td>
                <td style="display: flex; gap: 8px;">
                    <a href="api/login_as.php?id=<?= $c['id'] ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: #f59e0b; border-color: rgba(245, 158, 11, 0.3);" title="Login as Customer">
                        <i class="fas fa-user-secret"></i>
                    </a>
                    <a href="edit_customer.php?id=<?= $c['id'] ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: #3b82f6; border-color: rgba(59, 130, 246, 0.3);" title="Edit Profile">
                        <i class="fas fa-user-edit"></i>
                    </a>
                    <a href="manage_balance.php?id=<?= $c['id'] ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: #10b981; border-color: rgba(16, 185, 129, 0.3);" title="Add/Deduct Balance">
                        <i class="fas fa-wallet"></i>
                    </a>
                    <a href="../api/manage_customer.php?action=delete&id=<?= $c['id'] ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: var(--danger); border-color: var(--danger);" title="Delete Customer" onclick="return confirm('Are you sure?')">
                        <i class="fas fa-trash"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($customers)): ?>
            <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 3rem;">No customers found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Customer Modal -->
<div id="addCustomerModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h2 style="color: white; margin: 0;">Add New Customer</h2>
            <button onclick="closeModal('addCustomerModal')" class="btn btn-outline" style="padding: 0.2rem 0.5rem; color: white; border: none; font-size: 1.5rem;">&times;</button>
        </div>
        <form action="../api/manage_customer.php?action=add" method="POST">
            <div class="form-group">
                <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Customer Name</label>
                <input type="text" name="name" placeholder="Full Name" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
            </div>
            <div class="form-group" style="margin-top: 1rem;">
                <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Phone Number</label>
                <input type="text" name="phone" placeholder="017xxxxxxxx" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
            </div>
            <div class="form-group" style="margin-top: 1rem;">
                <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Address</label>
                <textarea name="address" placeholder="Customer location..." style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white; height: 80px;"></textarea>
            </div>
            
            <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-primary">Save Customer</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('addCustomerModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
.modal {
    display: none; 
    position: fixed; 
    z-index: 99999; 
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.7);
    backdrop-filter: blur(5px);
    align-items: center;
    justify-content: center;
}
.modal.active {
    display: flex;
}
.modal-content {
    background: #1e293b;
    padding: 2.5rem;
    border-radius: 1.5rem;
    width: 90%;
    border: 1px solid rgba(255,255,255,0.1);
    box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
}
</style>

<script>
function openModal(id) { 
    document.getElementById(id).classList.add('active');
}
function closeModal(id) { 
    document.getElementById(id).classList.remove('active');
}
</script>

<?php include 'layout/footer.php'; ?>
