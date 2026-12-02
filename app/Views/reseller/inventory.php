<?php
// reseller/inventory.php — 1:1 Migrated to CodeIgniter 4
$mpage = "My Inventory";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/header.php')) {
    require_once(APPPATH . 'Views/reseller/header.php');
}

$active_page = 'inventory';

$profile_sq = $db_sq->fetchAll("SELECT DISTINCT profile_name FROM vouchers WHERE assigned_to = ? AND status = 'unused' AND company_id = ?", [$user, $company_id]);
$profiles = array_map(fn($v) => $v['profile_name'] ?? 'Unknown', $profile_sq);
sort($profiles);

// Pagination Logic
$limit = 50;
$p_num = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($p_num - 1) * $limit;

$total_res = $db_sq->fetchOne("SELECT count(*) as total FROM vouchers WHERE assigned_to = ? AND status = 'unused' AND company_id = ?", [$user, $company_id]);
$total_rows = $total_res['total'] ?? 0;
$total_pages = ceil($total_rows / $limit);

$inventory_sq = $db_sq->fetchAll("SELECT code as name, profile_name as profile, password, price, selling_price FROM vouchers WHERE assigned_to = ? AND status = 'unused' AND company_id = ? ORDER BY id DESC LIMIT $limit OFFSET $offset", [$user, $company_id]);

if (file_exists(__DIR__ . '/layout-header.php')) {
    include('layout-header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-header.php')) {
    include(APPPATH . 'Views/reseller/layout-header.php');
}
?>

<div class="page-header">
    <h1 class="page-title">Voucher Inventory 📦</h1>
    <p class="page-subtitle">Manage and deploy your available voucher units</p>
</div>

<div class="data-card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa fa-archive"
                style="margin-right: 8px; color: var(--accent-primary);"></i>Available Units
            (<?= count($inventory_sq) ?>)</h3>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <input type="text" id="inv_search" placeholder="Search codes..." onkeyup="searchInventory()"
                style="padding: 8px 12px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: var(--radius-md); color: var(--text-primary); font-size: 13px; width: 180px;">
            <select id="inv_profile_filter" onchange="filterInventoryTable(this.value)"
                style="padding: 8px 12px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: var(--radius-md); color: var(--text-primary); font-size: 13px;">
                <option value="all">All Profiles</option>
                <?php foreach ($profiles as $p): ?>
                    <option value="<?= htmlspecialchars($p) ?>"><?= htmlspecialchars($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="card-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table class="modern-table" id="inventory_table">
                <thead>
                    <tr>
                        <th>CODE / PASSWORD</th>
                        <th>PROFILE</th>
                        <th>BUY RATE</th>
                        <th>SELL RATE</th>
                        <th style="text-align: right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($inventory_sq)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 60px 20px;">
                                <i class="fa fa-folder-open-o"
                                    style="font-size: 48px; display: block; margin-bottom: 16px; opacity: 0.3; color: var(--text-muted);"></i>
                                <p style="color: var(--text-muted); font-size: 14px; margin: 0;">No vouchers in stock</p>
                            </td>
                        </tr>
                    <?php else:
                        foreach ($inventory_sq as $inv): ?>
                            <tr class="inventory-row" data-profile="<?= htmlspecialchars($inv['profile']) ?>">
                                <td>
                                    <div
                                        style="font-family: 'Poppins', sans-serif; font-weight: 700; color: var(--accent-primary); font-size: 15px; letter-spacing: 0.5px; margin-bottom: 4px;">
                                        <?= htmlspecialchars($inv['name']) ?>
                                    </div>
                                    <div style="font-size: 11px; color: var(--text-muted); font-family: monospace;">Pass:
                                        <?= htmlspecialchars($inv['password']) ?>
                                    </div>
                                </td>
                                <td><span class="badge badge-primary"><?= strtoupper(htmlspecialchars($inv['profile'])) ?></span></td>
                                <td><span style="font-weight: 600; color: var(--text-muted);">৳<?= number_format($inv['price'], 2) ?></span></td>
                                <td><span style="font-weight: 700; color: var(--accent-success);">৳<?= number_format($inv['selling_price'], 2) ?></span></td>
                                <td style="text-align: right;">
                                    <button onclick="window.location.href='<?= function_exists("base_url") ? base_url("reseller/recharge") : "recharge.php" ?>?code=<?= htmlspecialchars($inv['name']) ?>'"
                                        style="padding: 8px 16px; background: var(--accent-primary); color: white; border: none; border-radius: var(--radius-md); font-size: 12px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                                        <span>DISPATCH</span><i class="fa fa-paper-plane"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <?php if ($total_pages > 1): ?>
        <div style="display: flex; justify-content: center; gap: 8px; padding: 20px; border-top: 1px solid var(--border-color);">
            <?php if ($p_num > 1): ?>
                <a href="<?= function_exists('base_url') ? base_url('reseller/inventory?page=' . ($p_num - 1)) : '?page=' . ($p_num - 1) ?>" style="padding: 8px 16px; background: var(--bg-elevated); color: var(--text-primary); text-decoration: none; border-radius: 8px; border: 1px solid var(--border-color); font-size: 13px;">Previous</a>
            <?php endif; ?>
            
            <span style="padding: 8px 16px; color: var(--text-primary); font-size: 13px; font-weight: 600;">Page <?= $p_num ?> of <?= $total_pages ?></span>
            
            <?php if ($p_num < $total_pages): ?>
                <a href="<?= function_exists('base_url') ? base_url('reseller/inventory?page=' . ($p_num + 1)) : '?page=' . ($p_num + 1) ?>" style="padding: 8px 16px; background: var(--bg-elevated); color: var(--text-primary); text-decoration: none; border-radius: 8px; border: 1px solid var(--border-color); font-size: 13px;">Next</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function searchInventory() {
        var filter = document.getElementById("inv_search").value.toUpperCase();
        var tr = document.getElementById("inventory_table").getElementsByTagName("tr");
        for (var i = 1; i < tr.length; i++) {
            var td = tr[i].getElementsByTagName("td")[0];
            if (td) tr[i].style.display = (td.textContent || td.innerText).toUpperCase().indexOf(filter) > -1 ? "" : "none";
        }
    }

    function filterInventoryTable(profile) {
        document.querySelectorAll('.inventory-row').forEach(row => {
            row.style.display = (profile === 'all' || row.getAttribute('data-profile') === profile) ? 'table-row' : 'none';
        });
    }
</script>

<?php 
if (file_exists(__DIR__ . '/layout-footer.php')) {
    include('layout-footer.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-footer.php')) {
    include(APPPATH . 'Views/reseller/layout-footer.php');
}
?>
