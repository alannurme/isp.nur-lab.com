<?php
// reseller/purchase_history.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Purchase History";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/header.php')) {
    require_once(APPPATH . 'Views/reseller/header.php');
}

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'includes/csrf.php')) {
    require_once $project_root . 'includes/csrf.php';
} elseif (file_exists($project_root . 'backup/includes/csrf.php')) {
    require_once $project_root . 'backup/includes/csrf.php';
}

$active_page = 'purchase_history';

// Date Filtering Logic
$filter = $_GET['filter'] ?? 'all';
$from_date = $_GET['from_date'] ?? '';
$to_date = $_GET['to_date'] ?? '';

$where_clause = "ph.reseller_name = ? AND ph.company_id = ?";
$params = [$user, $company_id];

if ($filter === 'today') {
    $where_clause .= " AND ph.date >= CURDATE()";
} elseif ($filter === 'this_month') {
    $where_clause .= " AND ph.date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";
} elseif ($filter === 'last_month') {
    $where_clause .= " AND ph.date >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-01') AND ph.date < DATE_FORMAT(CURDATE(), '%Y-%m-01')";
} elseif ($filter === 'this_year') {
    $where_clause .= " AND ph.date >= DATE_FORMAT(CURDATE(), '%Y-01-01')";
} elseif ($filter === 'last_year') {
    $where_clause .= " AND ph.date >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 YEAR), '%Y-01-01') AND ph.date < DATE_FORMAT(CURDATE(), '%Y-01-01')";
} elseif ($filter === 'custom' && !empty($from_date) && !empty($to_date)) {
    $where_clause .= " AND ph.date >= ? AND ph.date <= ?";
    $params[] = $from_date . " 00:00:00";
    $params[] = $to_date . " 23:59:59";
}

// Pagination Logic
$limit = 50;
$p_num = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($p_num - 1) * $limit;

$total_res = $db_sq->fetchOne("SELECT count(*) as total FROM purchase_history ph WHERE $where_clause", $params);
$total_rows = $total_res['total'] ?? 0;
$total_pages = ceil($total_rows / $limit);

// Fetch Purchase History for this specific reseller
$history = $db_sq->fetchAll("
    SELECT ph.*, ri.share_token 
    FROM purchase_history ph 
    LEFT JOIN reseller_invoices ri ON ph.invoice_id = ri.id 
    WHERE $where_clause 
    ORDER BY ph.date DESC LIMIT $limit OFFSET $offset
", $params);

// Keep track of filter params for pagination links
$extra_params = "&filter=$filter&from_date=$from_date&to_date=$to_date";
$voucher_profiles = $db_sq->fetchAll("
    SELECT vp.*, COALESCE(rr.custom_price, vp.reseller_price) as reseller_price 
    FROM voucher_profiles vp 
    LEFT JOIN reseller_rates rr ON rr.profile_id = vp.id AND rr.reseller_username = ? 
    WHERE vp.company_id = ? 
    ORDER BY vp.name ASC
", [$user, $company_id]);

if (file_exists(__DIR__ . '/layout-header.php')) {
    include('layout-header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-header.php')) {
    include(APPPATH . 'Views/reseller/layout-header.php');
}
?>

<!-- Buy Vouchers Modal -->
<div id="buyVouchersModal" class="modal">
    <div class="modal-content" style="max-width: 750px;">
        <h3 style="margin-bottom: 20px; color: var(--accent-primary); display: flex; align-items: center; gap: 8px;">
            <i class="fa fa-shopping-cart"></i> Buy Vouchers (Auto Payment)
        </h3>
        <form action="<?= function_exists('base_url') ? base_url('reseller/initiate_payment') : 'initiate_payment.php' ?>" method="POST">
            <?php if (class_exists('CSRF') && method_exists('CSRF', 'tokenField')): ?>
                <?= CSRF::tokenField() ?>
            <?php endif; ?>

            <div style="margin-bottom: 10px;">
                <label style="font-weight: 700; color: var(--text-muted); font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Billing Items</label>
            </div>

            <div style="display: grid; grid-template-columns: 2.2fr 1fr 1fr 1fr 40px; gap: 12px; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid var(--border-color);">
                <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Voucher Profile</span>
                <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Qty</span>
                <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Unit Rate</span>
                <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Subtotal</span>
                <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); text-align: center; letter-spacing: 0.5px;">Del</span>
            </div>

            <div id="buy-profile-rows-container">
                <div class="buy-profile-row" style="display: grid; grid-template-columns: 2.2fr 1fr 1fr 1fr 40px; gap: 12px; margin-bottom: 12px; align-items: flex-start;">
                    <div>
                        <select name="profiles[]" class="modal-input buy-profile-select" onchange="updateBuyRate(this); calculateBuyGrandTotal();" style="margin-top:0;" required>
                            <option value="">-- Profile --</option>
                            <?php foreach ($voucher_profiles as $p): ?>
                                <option value="<?= htmlspecialchars($p['id']) ?>" data-reseller-price="<?= htmlspecialchars($p['reseller_price'] ?? 0) ?>">
                                    <?= htmlspecialchars($p['name']) ?> (৳<?= number_format($p['reseller_price'], 2) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <input type="number" name="qtys[]" class="modal-input buy-qty-input" value="10" min="1" oninput="calculateBuyGrandTotal()" style="margin-top:0;" required>
                    </div>
                    <div>
                        <input type="number" step="0.01" name="rates[]" class="modal-input buy-rate-input" value="0.00" min="0" oninput="calculateBuyGrandTotal()" style="margin-top:0;" readonly>
                    </div>
                    <div>
                        <input type="text" class="modal-input buy-row-total" value="0.00 BDT" style="background:rgba(255,255,255,0.03) !important; color:var(--accent-primary) !important; font-weight:700; margin-top:0;" readonly>
                    </div>
                    <div>
                        <button type="button" onclick="removeBuyRow(this)" class="remove-row-btn">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="button" class="btn-secondary-sm" onclick="addBuyRow()" style="background: rgba(99, 102, 241, 0.15); border: 1px solid rgba(99, 102, 241, 0.25); width: auto; font-size: 13px; margin-bottom: 20px; padding: 6px 15px; border-radius:8px;">
                <i class="fas fa-plus"></i> Add Profile Plan
            </button>

            <div style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0 15px; padding: 12px; background: rgba(99, 102, 241, 0.05); border-radius: 8px;">
                <span style="font-weight: 700; font-size: 13px; color: var(--text-muted);">Grand Total Amount:</span>
                <span id="buy-grand-total" style="font-size: 18px; font-weight: 800; color: var(--accent-success);">0.00 BDT</span>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" class="btn-primary-sm" style="flex: 1; padding: 12px; font-size: 14px; border-radius: 8px; font-weight: 700; border: none; cursor: pointer;">
                    Proceed to Payment
                </button>
                <button type="button" onclick="closeBuyModal()" class="btn-secondary-sm" style="padding: 12px 20px; font-size: 14px; border-radius: 8px; font-weight: 700; cursor: pointer;">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<div class="page-header" style="flex-direction: column; align-items: flex-start; gap: 15px;">
    <div style="display: flex; justify-content: space-between; align-items: center; width: 100%; flex-wrap: wrap; gap: 10px;">
        <div>
            <h1 class="page-title">Purchase History 🛒</h1>
            <p class="page-subtitle">History of vouchers assigned to you by the administrator</p>
        </div>
        <a href="javascript:void(0)" onclick="openBuyModal()" class="btn-primary-sm" style="padding: 12px 24px; font-size: 13.5px; border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; color: white;">
            <i class="fa fa-shopping-cart"></i> Buy Vouchers
        </a>
    </div>

    <!-- Filter UI -->
    <div style="background: var(--bg-elevated); padding: 15px; border-radius: var(--radius-md); border: 1px solid var(--border-color); width: 100%;">
        <form method="GET" action="<?= function_exists('base_url') ? base_url('reseller/purchase_history') : '' ?>" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 6px;">Quick Range</label>
                <div style="display: flex; gap: 5px;">
                    <a href="<?= function_exists('base_url') ? base_url('reseller/purchase_history?filter=today') : '?filter=today' ?>" class="btn-filter <?= $filter == 'today' ? 'active' : '' ?>">Today</a>
                    <a href="<?= function_exists('base_url') ? base_url('reseller/purchase_history?filter=this_month') : '?filter=this_month' ?>" class="btn-filter <?= $filter == 'this_month' ? 'active' : '' ?>">This Month</a>
                    <a href="<?= function_exists('base_url') ? base_url('reseller/purchase_history?filter=last_month') : '?filter=last_month' ?>" class="btn-filter <?= $filter == 'last_month' ? 'active' : '' ?>">Last Month</a>
                    <a href="<?= function_exists('base_url') ? base_url('reseller/purchase_history?filter=this_year') : '?filter=this_year' ?>" class="btn-filter <?= $filter == 'this_year' ? 'active' : '' ?>">This Year</a>
                    <a href="<?= function_exists('base_url') ? base_url('reseller/purchase_history?filter=last_year') : '?filter=last_year' ?>" class="btn-filter <?= $filter == 'last_year' ? 'active' : '' ?>">Last Year</a>
                </div>
            </div>
            
            <div style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap;">
                <input type="hidden" name="filter" value="custom">
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 6px;">From</label>
                    <input type="date" name="from_date" value="<?= htmlspecialchars($from_date) ?>" class="input-field-sm">
                </div>
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 6px;">To</label>
                    <input type="date" name="to_date" value="<?= htmlspecialchars($to_date) ?>" class="input-field-sm">
                </div>
                <button type="submit" class="btn-primary-sm" style="padding: 10px 20px;"><i class="fa fa-search"></i> FILTER</button>
                <a href="<?= function_exists('base_url') ? base_url('reseller/purchase_history') : 'purchase_history.php' ?>" class="btn-secondary-sm" style="padding: 10px 20px; text-decoration: none;">RESET</a>
            </div>
        </form>
    </div>
</div>

<style>
    .btn-filter {
        padding: 6px 12px;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid var(--border-color);
        color: var(--text-muted);
        text-decoration: none;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.2s;
    }
    .btn-filter:hover {
        background: rgba(99, 102, 241, 0.1);
        color: var(--accent-primary);
        border-color: var(--accent-primary);
    }
    .btn-filter.active {
        background: var(--accent-primary);
        color: white;
        border-color: var(--accent-primary);
    }
    .input-field-sm {
        padding: 8px 12px;
        background: var(--bg-main);
        border: 1px solid var(--border-color);
        border-radius: 6px;
        color: var(--text-primary);
        font-size: 13px;
    }
    .btn-primary-sm {
        background: var(--accent-primary);
        color: white;
        border: none;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }
    .btn-secondary-sm {
        background: var(--bg-elevated);
        color: var(--text-primary);
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }
    
    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(7, 9, 25, 0.8);
        backdrop-filter: blur(8px);
        z-index: 99999 !important;
        justify-content: center;
        align-items: center;
    }
    .modal-content {
        background: var(--bg-elevated);
        border: 1px solid var(--border-color);
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        border-radius: 16px;
        padding: 30px;
        width: 90%;
        max-width: 850px;
        color: var(--text-primary);
    }
    .modal-input {
        width: 100%;
        padding: 12px;
        background: var(--bg-main);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        color: var(--text-primary);
        font-size: 14px;
        margin-top: 5px;
        outline: none;
    }
    .modal-input option {
        background: #0f172a !important;
        color: #f8fafc !important;
    }
    .remove-row-btn {
        background: rgba(239, 68, 68, 0.1) !important;
        color: #ef4444 !important;
        border: 1px solid rgba(239, 68, 68, 0.2) !important;
        border-radius: 8px;
        width: 38px;
        height: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
        margin-top: 0;
    }
    .remove-row-btn:hover {
        background: #ef4444 !important;
        color: white !important;
    }
</style>

<div class="data-card">
    <div class="card-header">
        <h3 class="card-title">My Purchases</h3>
    </div>

    <div class="card-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>DATE</th>
                        <th>BATCH ID</th>
                        <th>VOUCHERS</th>
                        <th>PROFILE</th>
                        <th>STATUS</th>
                        <th>INVOICE</th>
                        <th style="text-align: right;">TOTAL PRICE</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 60px 20px;">
                                <i class="fa fa-shopping-cart"
                                    style="font-size: 48px; display: block; margin-bottom: 16px; opacity: 0.3; color: var(--text-muted);"></i>
                                <p style="color: var(--text-muted); font-size: 14px; margin: 0;">No purchase records found
                                </p>
                            </td>
                        </tr>
                    <?php else:
                        foreach ($history as $h): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 600; color: var(--text-primary);">
                                        <?= date('d M Y', strtotime($h['date'])) ?>
                                    </div>
                                    <div style="font-size: 11px; color: var(--text-muted);">
                                        <?= date('h:i A', strtotime($h['date'])) ?>
                                    </div>
                                </td>
                                <td style="font-family: monospace; font-weight: 600;"><?= htmlspecialchars($h['batch_id']) ?></td>
                                <td>
                                    <span class="badge"
                                        style="background: rgba(79, 70, 229, 0.1); color: #4f46e5; border: 1px solid rgba(79, 70, 229, 0.2);">
                                        <?= htmlspecialchars($h['voucher_count']) ?> Vouchers
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($h['profile_name']) ?></td>
                                <td>
                                    <?php 
                                    $status = strtolower($h['payment_status'] ?? 'unpaid');
                                    $badge_style = 'background: rgba(148, 163, 184, 0.1); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.2);';
                                    
                                    if ($status == 'paid') {
                                        $badge_style = 'background: rgba(34, 197, 94, 0.1); color: #22c55e; border: 1px solid rgba(34, 197, 94, 0.2);';
                                    } elseif ($status == 'partial') {
                                        $badge_style = 'background: rgba(234, 179, 8, 0.1); color: #eab308; border: 1px solid rgba(234, 179, 8, 0.2);';
                                    } elseif ($status == 'unpaid') {
                                        $badge_style = 'background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2);';
                                    }
                                    ?>
                                    <span class="badge" style="<?= $badge_style ?>">
                                        <?= strtoupper($status) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($h['share_token']): ?>
                                        <a href="<?= function_exists('base_url') ? base_url('company/resellers/view_invoice?token=' . $h['share_token']) : '../company/resellers/view_invoice.php?token=' . $h['share_token'] ?>" target="_blank" class="badge" 
                                           style="background: rgba(99, 102, 241, 0.1); color: #6366f1; border: 1px solid rgba(99, 102, 241, 0.2); text-decoration: none;">
                                            <i class="fas fa-file-invoice"></i> View
                                        </a>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 11px;">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right; font-weight: 700; color: var(--accent-success);">
                                    BDT <?= number_format($h['total_price'], 2) ?>
                                    <?php if ($status === 'partial' && isset($h['paid_amount'])): ?>
                                        <?php $due = max(0, $h['total_price'] - $h['paid_amount']); ?>
                                        <div style="font-size: 11px; color: #ef4444; font-weight: 600;">(Due: BDT <?= number_format($due, 2) ?>)</div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <?php if ($total_pages > 1): ?>
        <div style="display: flex; justify-content: center; gap: 8px; padding: 20px; border-top: 1px solid var(--border-color);">
            <?php if ($p_num > 1): ?>
                <a href="<?= function_exists('base_url') ? base_url('reseller/purchase_history?page=' . ($p_num - 1) . $extra_params) : '?page=' . ($p_num - 1) . $extra_params ?>" style="padding: 8px 16px; background: var(--bg-elevated); color: var(--text-primary); text-decoration: none; border-radius: 8px; border: 1px solid var(--border-color); font-size: 13px;">Previous</a>
            <?php endif; ?>
            
            <span style="padding: 8px 16px; color: var(--text-primary); font-size: 13px; font-weight: 600;">Page <?= $p_num ?> of <?= $total_pages ?></span>
            
            <?php if ($p_num < $total_pages): ?>
                <a href="<?= function_exists('base_url') ? base_url('reseller/purchase_history?page=' . ($p_num + 1) . $extra_params) : '?page=' . ($p_num + 1) . $extra_params ?>" style="padding: 8px 16px; background: var(--bg-elevated); color: var(--text-primary); text-decoration: none; border-radius: 8px; border: 1px solid var(--border-color); font-size: 13px;">Next</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function openBuyModal() {
        document.getElementById('buyVouchersModal').style.display = 'flex';
        calculateBuyGrandTotal();
    }
    function closeBuyModal() {
        document.getElementById('buyVouchersModal').style.display = 'none';
    }
    function updateBuyRate(select) {
        const option = select.options && select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
        const price = option ? option.getAttribute('data-reseller-price') : 0;
        const row = select.closest('.buy-profile-row');
        const rateInput = row.querySelector('.buy-rate-input');
        if (rateInput) {
            rateInput.value = parseFloat(price || 0).toFixed(2);
        }
    }
    function calculateBuyGrandTotal() {
        const rows = document.querySelectorAll('.buy-profile-row');
        let grandTotal = 0;
        rows.forEach(row => {
            const select = row.querySelector('.buy-profile-select');
            const qtyInput = row.querySelector('.buy-qty-input');
            const rateInput = row.querySelector('.buy-rate-input');
            const rowTotalInput = row.querySelector('.buy-row-total');
            
            if (qtyInput && rateInput) {
                const qty = parseInt(qtyInput.value) || 0;
                const rate = parseFloat(rateInput.value) || 0;
                const rowTotal = qty * rate;
                grandTotal += rowTotal;
                if (rowTotalInput) {
                    rowTotalInput.value = rowTotal.toFixed(2) + ' BDT';
                }
            }
        });
        document.getElementById('buy-grand-total').innerText = grandTotal.toFixed(2) + ' BDT';
    }
    function addBuyRow() {
        const container = document.getElementById('buy-profile-rows-container');
        const firstRow = container.querySelector('.buy-profile-row');
        const newRow = firstRow.cloneNode(true);
        
        newRow.querySelector('select').selectedIndex = 0;
        newRow.querySelector('.buy-qty-input').value = 10;
        newRow.querySelector('.buy-rate-input').value = '0.00';
        newRow.querySelector('.buy-row-total').value = '0.00 BDT';
        
        container.appendChild(newRow);
        calculateBuyGrandTotal();
    }
    function removeBuyRow(button) {
        const container = document.getElementById('buy-profile-rows-container');
        const rows = container.querySelectorAll('.buy-profile-row');
        if (rows.length > 1) {
            button.closest('.buy-profile-row').remove();
            calculateBuyGrandTotal();
        } else {
            alert("At least one profile must be selected.");
        }
    }

    window.onclick = function(event) {
        const modal = document.getElementById('buyVouchersModal');
        if (event.target === modal) {
            closeBuyModal();
        }
    }
</script>

<?php 
if (file_exists(__DIR__ . '/layout-footer.php')) {
    include('layout-footer.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-footer.php')) {
    include(APPPATH . 'Views/reseller/layout-footer.php');
}
?>
