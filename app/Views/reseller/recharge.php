<?php
// reseller/recharge.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Recharge Tool";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/header.php')) {
    require_once(APPPATH . 'Views/reseller/header.php');
}

$active_page = 'recharge';

// URL pre-fills
$prefilled_code = $_GET['code'] ?? '';
$prefilled_user = $_GET['user'] ?? '';

// Data Fetching
$inventory = $db_sq->fetchAll("
    SELECT v.code as name, v.profile_name as profile, vp.type, v.price, v.selling_price 
    FROM vouchers v 
    LEFT JOIN voucher_profiles vp ON v.profile_name = vp.name AND v.company_id = vp.company_id
    WHERE v.assigned_to = ? AND v.status = 'unused' AND v.company_id = ?", 
    [$user, $company_id]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    session_write_close();
}

if (file_exists(__DIR__ . '/layout-header.php')) {
    include('layout-header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-header.php')) {
    include(APPPATH . 'Views/reseller/layout-header.php');
}
?>

<div class="page-header">
    <h1 class="page-title">Recharge Voucher 🔋</h1>
    <p class="page-subtitle">Distribute vouchers directly to customers or wallets</p>
</div>

<div style="max-width: 700px; margin: 0 auto;">
    <div class="data-card">
        <div class="card-body">
            <form id="rechargeForm" autocomplete="off">
                <!-- Store Validated Type -->
                <input type="hidden" id="validated_type_input" value="">

                <div style="margin-bottom: 24px;">
                    <label
                        style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Target
                        Customer</label>
                    <div style="position: relative;">
                        <input type="text" name="customer_user" id="customer_input"
                            style="width: 100%; padding: 12px 16px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: var(--radius-md); color: var(--text-primary); font-size: 14px;"
                            value="<?= htmlspecialchars($prefilled_user ?? '') ?>" placeholder="Search customer username..."
                            required oninput="validateUser()">
                        <div id="validation_msg"
                            style="font-size: 12px; margin-top: 6px; font-weight: 600; min-height: 18px;"></div>
                    </div>
                </div>

                <div style="margin-bottom: 24px;">
                    <label
                        style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Entry
                        Method</label>
                    <div
                        style="display: flex; gap: 8px; background: var(--bg-elevated); padding: 4px; border-radius: var(--radius-md);">
                        <label id="lbl_select" class="method-toggle active" onclick="toggleEntry('select')"
                            style="flex: 1; text-align: center; padding: 10px; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600; transition: all 0.2s;">
                            <input type="radio" name="entry_type" value="select" id="radio_select" checked
                                style="display: none;">
                            Inventory Select
                        </label>
                        <label id="lbl_manual" class="method-toggle" onclick="toggleEntry('manual')"
                            style="flex: 1; text-align: center; padding: 10px; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600; transition: all 0.2s;">
                            <input type="radio" name="entry_type" value="manual" id="radio_manual"
                                style="display: none;">
                            Manual Entry
                        </label>
                    </div>
                </div>

                <div id="select_div">
                    <div style="margin-bottom: 24px;">
                        <div style="width: 100%;">
                            <label
                                style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px;">Choose
                                Package</label>
                            
                            <!-- Hidden Select for Backend Compatibility -->
                            <select name="voucher_code_select" id="voucher_select" style="display: none;">
                                <option value="">-- Choose Code --</option>
                                <?php foreach ($inventory as $inv): ?>
                                    <option value="<?= htmlspecialchars($inv['name']) ?>" 
                                            data-profile="<?= htmlspecialchars($inv['profile']) ?>" 
                                            data-type="<?= htmlspecialchars($inv['type'] ?? 'hotspot') ?>"
                                            data-price="<?= htmlspecialchars($inv['selling_price']) ?>">
                                        <?= htmlspecialchars($inv['name']) ?> (<?= htmlspecialchars($inv['profile']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <!-- Modern Package Grid -->
                            <div id="package_grid" class="package-grid">
                                <div style="grid-column: 1 / -1; text-align: center; padding: 40px; background: rgba(255,255,255,0.02); border-radius: var(--radius-md); border: 1px dashed var(--border-color);">
                                    <i class="fa fa-user-circle-o" style="font-size: 24px; color: var(--text-muted); margin-bottom: 12px; display: block;"></i>
                                    <span style="color: var(--text-muted); font-size: 13px;">Please validate a customer to see available packages</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="manual_div" style="display: none; margin-bottom: 24px;">
                    <label
                        style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Voucher
                        Code</label>
                    <input type="text" name="voucher_code_manual" id="voucher_manual"
                        style="width: 100%; padding: 12px 16px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: var(--radius-md); color: var(--text-primary); font-size: 14px;"
                        placeholder="Enter or paste voucher code">
                </div>

                <div style="margin-bottom: 32px;">
                    <label
                        style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Action
                        Purpose</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <label id="card_activate" class="action-card active" onclick="togglePurpose('activate')"
                            style="padding: 16px; border: 2px solid var(--border-color); border-radius: var(--radius-md); text-align: center; cursor: pointer; transition: all 0.2s;">
                            <input type="radio" name="action_type" value="activate" checked style="display: none;">
                            <i class="fa fa-bolt"
                                style="display: block; font-size: 24px; margin-bottom: 8px; color: var(--accent-primary);"></i>
                            <span style="font-size: 13px; font-weight: 700; color: var(--text-primary);">Activate
                                Now</span>
                        </label>
                        <label id="card_transfer" class="action-card" onclick="togglePurpose('transfer')"
                            style="padding: 16px; border: 2px solid var(--border-color); border-radius: var(--radius-md); text-align: center; cursor: pointer; transition: all 0.2s;">
                            <input type="radio" name="action_type" value="transfer" style="display: none;">
                            <i class="fa fa-briefcase"
                                style="display: block; font-size: 24px; margin-bottom: 8px; color: var(--text-muted);"></i>
                            <span style="font-size: 13px; font-weight: 700; color: var(--text-primary);">To
                                Wallet</span>
                        </label>
                    </div>
                </div>

                <button type="submit" id="btn_execute"
                    style="width: 100%; padding: 16px; background: linear-gradient(135deg, var(--accent-primary), var(--accent-secondary)); color: white; border: none; border-radius: var(--radius-md); font-size: 14px; font-weight: 700; letter-spacing: 0.5px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.3s;">
                    <span id="btn_text">EXECUTE DISPATCH</span>
                    <i id="btn_icon" class="fa fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<style>
    .method-toggle {
        color: var(--text-muted);
    }

    .method-toggle.active {
        background: var(--accent-primary);
        color: white;
    }

    .action-card {
        background: var(--bg-elevated);
    }

    .action-card.active {
        border-color: var(--accent-primary);
        background: rgba(99, 102, 241, 0.1);
    }

    .action-card.active i {
        color: var(--accent-primary) !important;
    }
</style>

<script>
    // Store all inventory and group by Profile
    let groupedPackages = [];

    document.addEventListener('DOMContentLoaded', function () {
        const select = document.getElementById('voucher_select');
        let tempGroups = {};

        for (let i = 1; i < select.options.length; i++) {
            const opt = select.options[i];
            const profile = opt.getAttribute('data-profile');
            const type = opt.getAttribute('data-type');
            const price = opt.getAttribute('data-price');
            const code = opt.value;

            const key = profile + '_' + type + '_' + price;
            if (!tempGroups[key]) {
                tempGroups[key] = {
                    profile: profile,
                    type: type,
                    price: price,
                    stock: 0,
                    codes: []
                };
            }
            tempGroups[key].stock++;
            tempGroups[key].codes.push(code);
        }
        
        groupedPackages = Object.values(tempGroups);
        // Sort by price
        groupedPackages.sort((a, b) => parseFloat(a.price) - parseFloat(b.price));
    });

    function toggleEntry(type) {
        const isMan = type === 'manual';
        document.getElementById('manual_div').style.display = isMan ? 'block' : 'none';
        document.getElementById('select_div').style.display = isMan ? 'none' : 'block';
        document.getElementById('voucher_select').required = !isMan;
        document.getElementById('voucher_manual').required = isMan;
        document.getElementById('lbl_select').classList.toggle('active', !isMan);
        document.getElementById('lbl_manual').classList.toggle('active', isMan);
    }

    function togglePurpose(type) {
        const isAct = type === 'activate';
        document.getElementById('card_activate').classList.toggle('active', isAct);
        document.getElementById('card_transfer').classList.toggle('active', !isAct);
    }

    function renderPackageGrid(typeFilter) {
        const grid = document.getElementById('package_grid');
        const hiddenSelect = document.getElementById('voucher_select');
        grid.innerHTML = '';
        
        const filtered = groupedPackages.filter(p => {
            return (!typeFilter || p.type === typeFilter);
        });

        if (filtered.length === 0) {
            grid.innerHTML = `<div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: var(--text-muted); font-size: 13px;">No ${typeFilter ? typeFilter.toUpperCase() : ''} packages available in your inventory</div>`;
            return 0;
        }

        filtered.forEach((p, idx) => {
            const card = document.createElement('div');
            card.className = 'package-card';
            if (p.stock === 0) card.className += ' out-of-stock';
            
            card.innerHTML = `
                <div class="package-name">${p.profile}</div>
                <div class="package-price">৳ ${parseFloat(p.price).toFixed(2)}</div>
                <div class="package-stock">${p.stock} In Stock</div>
            `;

            card.onclick = function() {
                if (p.stock === 0) return;
                
                // UI Toggle
                document.querySelectorAll('.package-card').forEach(c => c.classList.remove('active'));
                card.classList.add('active');
                
                // Select the first available code
                hiddenSelect.value = p.codes[0];
            };
            
            grid.appendChild(card);
        });
        
        return filtered.length;
    }

    <?= $prefilled_code ? "toggleEntry('manual'); document.getElementById('voucher_manual').value='" . htmlspecialchars($prefilled_code) . "';" : "" ?>
    <?php if ($prefilled_user): ?>
        document.getElementById('customer_input').value = '<?= htmlspecialchars($prefilled_user) ?>';
        validateUser(true);
    <?php endif; ?>

    let typingTimer;
    function validateUser(skipDelay = false) {
        clearTimeout(typingTimer);
        const username = document.getElementById('customer_input').value;
        const msgDiv = document.getElementById('validation_msg');
        const typeInput = document.getElementById('validated_type_input');

        if (username.length < 3) {
            msgDiv.innerHTML = '';
            typeInput.value = '';
            return;
        }

        const triggerAction = () => {
            msgDiv.innerHTML = '<span style="color: var(--text-muted); font-size: 11px;"><i class="fa fa-circle-o-notch fa-spin"></i> Validating customer...</span>';
            $.post('<?= function_exists("base_url") ? base_url("reseller/ajax_check_customer") : "ajax_check_customer.php" ?>', { username: username }, function(response) {
                let res;
                try {
                    res = typeof response === 'object' ? response : JSON.parse(response);
                } catch (e) {
                    console.error("Parse Error:", e, response);
                    msgDiv.innerHTML = '<span style="color: #ef4444; font-size: 11px;"><i class="fa fa-times-circle"></i> Invalid server response</span>';
                    return;
                }

                if (res.status === 'found') {
                    typeInput.value = res.type;
                    const typeColor = res.type === 'pppoe' ? '#10b981' : '#6366f1';
                    msgDiv.innerHTML = `<span style="color: ${typeColor}; font-size: 11px;"><i class="fa fa-check-circle"></i> <b>Found ${res.type.toUpperCase()}:</b> ${res.fullname}</span>`;

                    renderPackageGrid(res.type);
                } else {
                    msgDiv.innerHTML = '<span style="color: #ef4444; font-size: 11px;"><i class="fa fa-times-circle"></i> Customer not found in your list</span>';
                    typeInput.value = '';
                    renderPackageGrid('');
                }
            }, 'json');
        };

        if (skipDelay) {
            triggerAction();
        } else {
            typingTimer = setTimeout(triggerAction, 300);
        }
    }

    function validateRechargeForm() {
        const type = document.getElementById('validated_type_input').value;
        const method = document.querySelector('input[name="entry_type"]:checked').value;

        if (!type) {
            alert("Please select a valid customer first.");
            return false;
        }

        if (method === 'select') {
            const select = document.getElementById('voucher_select');
            const selectedOpt = select.options[select.selectedIndex];
            if (!selectedOpt || selectedOpt.value === "") {
                alert("Please select a voucher.");
                return false;
            }
            const vType = selectedOpt.getAttribute('data-type');
            if (vType && vType !== type) {
                alert(`Mismatch! You cannot use a ${vType.toUpperCase()} voucher for a ${type.toUpperCase()} user.`);
                return false;
            }
        }
        return true;
    }

    let isSubmitting = false;
    $('#rechargeForm').on('submit', function(e) {
        e.preventDefault();
        
        if (isSubmitting) return;
        if (!validateRechargeForm()) return;

        const btn = $('#btn_execute');
        const btnText = $('#btn_text');
        const btnIcon = $('#btn_icon');
        
        isSubmitting = true;
        btn.prop('disabled', true).css('opacity', '0.7');
        btnText.text('PROCESSING...');
        btnIcon.removeClass('fa-paper-plane').addClass('fa-circle-o-notch fa-spin');

        $.ajax({
            url: '<?= function_exists("base_url") ? base_url("reseller/recharge_process") : "recharge_process.php" ?>',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    alert(res.message);
                    $('#customer_input').val('');
                    $('#voucher_manual').val('');
                    $('#voucher_select').val('');
                    $('#validation_msg').html('');
                    $('#validated_type_input').val('');
                    renderPackageGrid('');
                } else {
                    alert(res.message || 'An unexpected error occurred.');
                }
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error:", status, error);
                alert('Connection error. Please try again.');
            },
            complete: function() {
                isSubmitting = false;
                btn.prop('disabled', false).css('opacity', '1');
                btnText.text('EXECUTE DISPATCH');
                btnIcon.removeClass('fa-circle-o-notch fa-spin').addClass('fa-paper-plane');
            }
        });
    });
</script>

<?php 
if (file_exists(__DIR__ . '/layout-footer.php')) {
    include('layout-footer.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-footer.php')) {
    include(APPPATH . 'Views/reseller/layout-footer.php');
}
?>
