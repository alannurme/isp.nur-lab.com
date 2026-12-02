<?php
// admin/packages.php
require_once '../includes/db.php';
$active_page = 'vpn_packages';
$header_title = 'VPN Packages';
$header_subtitle = 'Create and manage service plans';

include 'layout/header.php';

// Fetch packages
$packages = $db->query("SELECT * FROM vpn_packages ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card" style="margin-bottom: 2.5rem; background: linear-gradient(135deg, rgba(30, 41, 59, 0.7) 0%, rgba(15, 23, 42, 0.8) 100%);">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-plus-circle"></i> Create New Package</h3>
    </div>
    <div class="card-body">
        <form action="../api/add_package.php" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem; align-items: flex-end;">
            <div class="form-group">
                <label class="form-label">Package Name</label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Standard 1 Month" required>
            </div>
            <div class="form-group">
                <label class="form-label">Price (৳)</label>
                <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00" required>
            </div>
            <div class="form-group">
                <label class="form-label">Offer Price (Optional)</label>
                <input type="number" step="0.01" name="offer_price" class="form-control" placeholder="e.g. 80">
            </div>
            <div class="form-group">
                <label class="form-label">Extra Port Price (৳)</label>
                <input type="number" step="0.01" name="extra_port_price" class="form-control" placeholder="50.00" value="50.00" required>
            </div>
            <div class="form-group">
                <label class="form-label">Duration</label>
                <div style="display: flex; gap: 0.5rem; width: 100%;">
                    <input type="number" name="duration_qty" id="add_duration_qty" class="form-control" value="1" style="width: 55%;" required oninput="updateAddDuration()">
                    <select name="duration_unit" id="add_duration_unit" class="form-control" style="width: 45%; background: var(--bg-dark); color: white; border: 1px solid rgba(255,255,255,0.1); border-radius: 0.5rem; padding: 0.75rem;" onchange="updateAddDuration()">
                        <option value="days">Day(s)</option>
                        <option value="months" selected>Month(s)</option>
                        <option value="years">Year(s)</option>
                    </select>
                </div>
                <input type="hidden" name="duration" id="add_duration_val" value="30">
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary" style="width: 100%; height: 48px; border-radius: 0.75rem;">
                    <i class="fas fa-save" style="margin-right: 10px;"></i> Save Package
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-box-open"></i> Available Plans</h3>
    </div>
    <div class="table-container" style="background: transparent; border: none; padding: 0;">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Package Name</th>
                    <th>Price</th>
                    <th>Extra Port Fee</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($packages as $p): ?>
                <tr>
                    <td data-label="ID">#<?= $p['id'] ?></td>
                    <td data-label="Package Name">
                        <div style="font-weight: 600; color: white;"><?= htmlspecialchars($p['name']) ?></div>
                    </td>
                    <td data-label="Price">
                        <?php if(!empty($p['offer_price']) && $p['offer_price'] > 0): ?>
                            <del style="color: #64748b; font-size: 0.9em;">৳<?= number_format($p['price'], 2) ?></del><br>
                            <strong style="color: #10b981;">৳<?= number_format($p['offer_price'], 2) ?></strong>
                            <span class="badge badge-warning" style="font-size: 0.7em; padding: 2px 6px;">Offer</span>
                        <?php else: ?>
                            <strong style="color: var(--accent);">৳<?= number_format($p['price'], 2) ?></strong>
                        <?php endif; ?>
                    </td>
                    <td data-label="Extra Port Fee">৳<?= number_format($p['extra_port_price'] ?? 50.00, 2) ?></td>
                    <td data-label="Duration"><i class="far fa-clock" style="margin-right: 5px; opacity: 0.5;"></i> <?= $p['duration_qty'] ?> <?= ucfirst($p['duration_unit']) ?></td>
                    <td data-label="Status">
                        <span class="badge badge-success">Active</span>
                    </td>
                    <td style="text-align: right;">
                        <button onclick="openEditModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)" class="btn btn-outline" 
                           style="padding: 5px 10px; border-radius: 6px; color: #3b82f6; border-color: rgba(59, 130, 246, 0.2); margin-right: 5px;">
                            <i class="fas fa-edit"></i>
                        </button>
                        <a href="../api/delete_package.php?id=<?= $p['id'] ?>" class="btn btn-outline" 
                           onclick="return confirm('Delete this package?')"
                           style="padding: 5px 10px; border-radius: 6px; color: #ef4444; border-color: rgba(239, 68, 68, 0.2);">
                            <i class="fas fa-trash-alt"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($packages)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 3rem;">No packages created yet.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Package Modal -->
<div id="editPackageModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h2 style="color: white; margin: 0;"><i class="fas fa-edit" style="color: var(--primary); margin-right: 10px;"></i> Edit Package</h2>
            <button onclick="closeModal('editPackageModal')" class="btn btn-outline" style="padding: 0.2rem 0.5rem; color: white; border: none; font-size: 1.5rem;">&times;</button>
        </div>
        <form action="../api/edit_package.php" method="POST">
            <input type="hidden" name="id" id="edit_pkg_id">
            
            <div class="form-group">
                <label class="form-label">Package Name</label>
                <input type="text" name="name" id="edit_pkg_name" class="form-control" required>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Regular Price (৳)</label>
                    <input type="number" step="0.01" name="price" id="edit_pkg_price" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Offer Price (৳)</label>
                    <input type="number" step="0.01" name="offer_price" id="edit_pkg_offer" class="form-control" placeholder="Optional">
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Duration</label>
                    <div style="display: flex; gap: 0.5rem; width: 100%;">
                        <input type="number" name="duration_qty" id="edit_pkg_qty" class="form-control" required oninput="updateEditDuration()">
                        <select name="duration_unit" id="edit_pkg_unit" class="form-control" style="background: var(--bg-dark); color: white; border: 1px solid rgba(255,255,255,0.1); border-radius: 0.5rem; padding: 0.75rem;" onchange="updateEditDuration()">
                            <option value="days">Day(s)</option>
                            <option value="months">Month(s)</option>
                            <option value="years">Year(s)</option>
                        </select>
                    </div>
                    <input type="hidden" name="duration" id="edit_pkg_duration">
                </div>
                <div class="form-group">
                    <label class="form-label">Extra Port Price (৳)</label>
                    <input type="number" step="0.01" name="extra_port_price" id="edit_pkg_extra_port" class="form-control" required>
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1; justify-content: center;">
                    <i class="fas fa-save" style="margin-right: 8px;"></i> Save Changes
                </button>
                <button type="button" class="btn btn-outline" onclick="closeModal('editPackageModal')">Cancel</button>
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
function updateAddDuration() {
    const qty = parseInt(document.getElementById('add_duration_qty').value) || 0;
    const unit = document.getElementById('add_duration_unit').value;
    let days = qty;
    if (unit === 'months') days = qty * 30;
    if (unit === 'years') days = qty * 365;
    document.getElementById('add_duration_val').value = days;
}

function updateEditDuration() {
    const qty = parseInt(document.getElementById('edit_pkg_qty').value) || 0;
    const unit = document.getElementById('edit_pkg_unit').value;
    let days = qty;
    if (unit === 'months') days = qty * 30;
    if (unit === 'years') days = qty * 365;
    document.getElementById('edit_pkg_duration').value = days;
}

function openEditModal(pkg) {
    document.getElementById('edit_pkg_id').value = pkg.id;
    document.getElementById('edit_pkg_name').value = pkg.name;
    document.getElementById('edit_pkg_price').value = pkg.price;
    document.getElementById('edit_pkg_offer').value = pkg.offer_price || '';
    document.getElementById('edit_pkg_extra_port').value = pkg.extra_port_price ?? '50.00';
    
    document.getElementById('edit_pkg_qty').value = pkg.duration_qty || pkg.duration_days || 30;
    document.getElementById('edit_pkg_unit').value = pkg.duration_unit || 'days';
    document.getElementById('edit_pkg_duration').value = pkg.duration_days;
    
    document.getElementById('editPackageModal').style.display = 'flex';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}
</script>

<?php include 'layout/footer.php'; ?>
