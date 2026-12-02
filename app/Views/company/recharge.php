<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../includes/session_config.php')) {
    require_once __DIR__ . '/../includes/session_config.php';
}
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
    }
    exit;
}

if (file_exists($project_root . 'backup/includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
} elseif (file_exists(__DIR__ . '/../includes/db.php')) {
    require_once __DIR__ . '/../includes/db.php';
}

if (file_exists($project_root . 'backup/company/includes/subscription_check.php')) {
    require_once $project_root . 'backup/company/includes/subscription_check.php';
} elseif (file_exists(__DIR__ . '/includes/subscription_check.php')) {
    require_once __DIR__ . '/includes/subscription_check.php';
}

$db = Database::getInstance();

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

// URL pre-fills
$prefilled_code = $_GET['code'] ?? '';
$prefilled_user = $_GET['user'] ?? '';

// Branch Filter
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";

// Data Fetching - Admin sees ALL unused vouchers for the active branch
$all_profiles = $db->fetchAll("SELECT * FROM voucher_profiles WHERE company_id = ? {$branch_sql} ORDER BY name", [$company_id]);
$valid_profile_names = array_column($all_profiles, 'name');

if (!empty($valid_profile_names)) {
    $placeholders = implode(',', array_fill(0, count($valid_profile_names), '?'));
    $profile_sq = $db->fetchAll("SELECT DISTINCT profile_name FROM vouchers WHERE company_id = ? AND status = 'unused' AND profile_name IN ($placeholders)", array_merge([$company_id], $valid_profile_names));
    $inventory = $db->fetchAll("
        SELECT v.code as name, v.profile_name as profile, vp.type 
        FROM vouchers v 
        LEFT JOIN voucher_profiles vp ON v.profile_name = vp.name AND v.company_id = vp.company_id
        WHERE v.company_id = ? AND v.status = 'unused' AND v.profile_name IN ($placeholders) LIMIT 500",
        array_merge([$company_id], $valid_profile_names)
    );
} else {
    $profile_sq = [];
    $inventory = [];
}
$profiles = array_map(fn($v) => $v['profile_name'], $profile_sq);
sort($profiles);

session_write_close(); // Release session lock early for instant page load
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recharge Tool | <?= htmlspecialchars($company['company_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=1.6">
    <link rel="stylesheet" href="../assets/css/style.css?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        /* ── Page Hero ── */
        .hs-hero {
            background: #0f172a;
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 28px 32px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .hs-hero::before {
            content: '';
            position: absolute;
            top: -60px; right: -60px;
            width: 220px; height: 220px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .hs-hero-left h1 {
            font-size: 22px;
            font-weight: 800;
            color: #fff;
            margin: 0 0 4px 0;
        }
        .hs-hero-left p {
            font-size: 13px;
            color: rgba(255,255,255,0.75);
            margin: 0;
        }
        .hs-hero-badge {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 10px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* ── Form Wrap ── */
        .reseller-form-wrap {
            max-width: 650px;
            margin: 0 auto;
        }
        .reseller-form-header {
            background: #0f172a;
            border: 1px solid var(--glass-border);
            border-bottom: none;
            border-radius: 20px 20px 0 0;
            padding: 28px 32px;
            position: relative;
            overflow: hidden;
        }
        .reseller-form-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 4px 0;
        }
        .reseller-form-header p {
            font-size: 13px;
            color: rgba(255,255,255,0.75);
            margin: 0;
        }
        .reseller-form-body {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-top: none;
            border-radius: 0 0 20px 20px;
            padding: 32px;
        }
        .rf-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 20px;
        }
        .rf-group label {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .rf-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .rf-input-wrap .rf-icon {
            position: absolute;
            left: 14px;
            color: var(--primary);
            font-size: 14px;
            pointer-events: none;
        }
        .rf-input-wrap input,
        .rf-input-wrap select {
            width: 100%;
            padding: 11px 14px 11px 40px;
            background: var(--bg-dark) !important;
            border: 1.5px solid rgba(99, 102, 241, 0.15) !important;
            border-radius: 12px !important;
            color: var(--text-main) !important;
            font-size: 14px;
            outline: none;
            box-sizing: border-box;
            transition: all 0.25s;
        }
        .rf-input-wrap input:focus,
        .rf-input-wrap select:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3.5px rgba(99, 102, 241, 0.12) !important;
        }

        /* ── Toggle buttons ── */
        .status-option-btn {
            flex: 1;
            padding: 12px;
            border: 1.5px solid rgba(99, 102, 241, 0.15);
            background: var(--bg-dark);
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: var(--text-muted);
            font-size: 13.5px;
            font-weight: 600;
        }
        .status-option-btn.active {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.08);
            color: #fff;
        }
        .status-option-btn.active i {
            color: var(--primary);
        }

        /* ── Submit Button ── */
        .btn-submit-rf {
            background: linear-gradient(135deg, var(--primary), #818cf8);
            border: none;
            border-radius: 12px;
            color: white;
            padding: 14px 28px;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            font-family: 'Inter', sans-serif;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            width: 100%;
        }
        .btn-submit-rf:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.3);
        }
    </style>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <!-- Hero Header -->
        <div class="hs-hero">
            <div class="hs-hero-left">
                <div class="hs-hero-badge" style="margin-bottom:10px; display:inline-flex;">
                    <i class="fas fa-bolt"></i> Recharge System
                </div>
                <h1>Admin Recharge Tool</h1>
                <p>Directly recharge any customer. MicroTik auto-import updates immediately.</p>
            </div>
        </div>

        <div class="reseller-form-wrap">
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div style="padding: 14px 20px; background: rgba(16, 185, 129, 0.15); color: #34d399; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.3); font-weight: 600;">
                    <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?= htmlspecialchars($_SESSION['flash_success']) ?>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div style="padding: 14px 20px; background: rgba(239, 68, 68, 0.15); color: #f87171; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.3); font-weight: 600;">
                    <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= htmlspecialchars($_SESSION['flash_error']) ?>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>
            <form action="<?= function_exists('base_url') ? base_url('company/recharge_process') : 'recharge_process.php' ?>" method="post" autocomplete="off" onsubmit="return validateRechargeForm()">
                <div class="reseller-form-header">
                    <h3>Customer Recharge Panel</h3>
                    <p>Verify customer username and dispatch chosen package profile plan.</p>
                </div>
                <div class="reseller-form-body">
                    <!-- Store Validated Type -->
                    <input type="hidden" id="validated_type_input" value="">
                    <input type="hidden" name="entry_type" value="profile">

                    <div class="rf-group">
                        <label>Target Customer</label>
                        <div class="rf-input-wrap">
                            <span class="rf-icon"><i class="fas fa-search"></i></span>
                            <input type="text" name="customer_user" id="customer_input" value="<?= htmlspecialchars($prefilled_user) ?>" placeholder="Search customer username..." required oninput="validateUser()">
                        </div>
                        <div id="validation_msg" style="font-size:12px; margin-top:6px; font-weight:600; min-height:18px;"></div>
                    </div>

                    <div class="rf-group">
                        <label>Select Profile</label>
                        <div class="rf-input-wrap">
                            <span class="rf-icon"><i class="fas fa-box"></i></span>
                            <select name="profile_direct" id="profile_select" required>
                                <option value="">-- Choose Profile --</option>
                                <?php foreach ($all_profiles as $prof): ?>
                                    <option value="<?= $prof['name'] ?>" data-type="<?= $prof['type'] ?>">
                                        <?= $prof['name'] ?> (<?= strtoupper($prof['type']) ?> - <?= $prof['validity'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="rf-group">
                        <label>Payment Status</label>
                        <div style="display:flex; gap:12px;">
                            <label style="flex:1; cursor:pointer;">
                                <input type="radio" name="payment_status" value="paid" checked style="position:absolute; opacity:0; width:0; height:0;">
                                <div class="status-option-btn active" onclick="selectPaymentStatus(this)">
                                    <i class="fas fa-check-circle"></i> Paid
                                </div>
                            </label>
                            <label style="flex:1; cursor:pointer;">
                                <input type="radio" name="payment_status" value="unpaid" style="position:absolute; opacity:0; width:0; height:0;">
                                <div class="status-option-btn" onclick="selectPaymentStatus(this)">
                                    <i class="far fa-circle"></i> Unpaid
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="rf-group" style="margin-bottom:30px;">
                        <label>Action Purpose</label>
                        <div style="display:flex; gap:12px;">
                            <label style="flex:1; cursor:pointer;">
                                <input type="radio" name="action_type" value="activate" checked style="position:absolute; opacity:0; width:0; height:0;">
                                <div class="status-option-btn active" id="btn_activate" onclick="togglePurpose('activate')">
                                    <i class="fas fa-bolt"></i> Activate Now
                                </div>
                            </label>
                            <label style="flex:1; cursor:pointer;">
                                <input type="radio" name="action_type" value="transfer" style="position:absolute; opacity:0; width:0; height:0;">
                                <div class="status-option-btn" id="btn_transfer" onclick="togglePurpose('transfer')">
                                    <i class="fas fa-briefcase"></i> To Wallet
                                </div>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit-rf">
                        <span>EXECUTE DISPATCH</span>
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function togglePurpose(type) {
            const isAct = type === 'activate';
            document.getElementById('btn_activate').classList.toggle('active', isAct);
            document.getElementById('btn_transfer').classList.toggle('active', !isAct);
            
            // Sync radio inputs
            const actInput = document.querySelector('input[name="action_type"][value="activate"]');
            const trfInput = document.querySelector('input[name="action_type"][value="transfer"]');
            if (isAct) {
                actInput.checked = true;
            } else {
                trfInput.checked = true;
            }
        }

        function selectPaymentStatus(el) {
            // Reset all siblings
            const parent = el.closest('div');
            parent.querySelectorAll('.status-option-btn').forEach(btn => {
                btn.classList.remove('active');
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.className = 'far fa-circle';
                }
            });

            // Set active
            el.classList.add('active');
            const icon = el.querySelector('i');
            if (icon) {
                icon.className = 'fas fa-check-circle';
            }

            // Sync radio input
            const input = el.parentElement.querySelector('input');
            if (input) input.checked = true;
        }

        <?php if ($prefilled_user): ?>
            document.getElementById('customer_input').value = '<?= htmlspecialchars($prefilled_user) ?>';
            validateUser();
        <?php endif; ?>

        let typingTimer;
        function validateUser() {
            clearTimeout(typingTimer);
            const username = document.getElementById('customer_input').value;
            const msgDiv = document.getElementById('validation_msg');
            const typeInput = document.getElementById('validated_type_input');

            if (username.length < 3) {
                msgDiv.innerHTML = '';
                typeInput.value = '';
                return;
            }

            msgDiv.innerHTML = '<span style="color:var(--text-muted);"><i class="fas fa-circle-notch fa-spin"></i> Checking...</span>';

            typingTimer = setTimeout(() => {
                const checkUrl = '<?= function_exists("base_url") ? base_url("company/ajax_check_customer") : "ajax_check_customer.php" ?>';
                $.post(checkUrl, { username: username }, function (response) {
                    let res;
                    try {
                        res = typeof response === 'object' ? response : JSON.parse(response);
                    } catch (e) {
                        msgDiv.innerHTML = '<span style="color:#ef4444;"><i class="fas fa-times-circle"></i> Error checking customer</span>';
                        return;
                    }
                    const profileSelect = document.getElementById('profile_select');

                    if (res && res.status === 'found') {
                        typeInput.value = res.type; // STORE TYPE

                        const typeColor = res.type === 'pppoe' ? '#10b981' : '#6366f1';
                        msgDiv.innerHTML = `<span style="color:${typeColor};"><i class="fas fa-check-circle"></i> <b>Found ${res.type.toUpperCase()} User:</b> ${res.fullname}</span>`;

                        // Filter Profiles by Type
                        let pCount = 0;
                        for (let i = 1; i < profileSelect.options.length; i++) {
                            let opt = profileSelect.options[i];
                            let pType = opt.getAttribute('data-type');

                            if (pType === res.type) {
                                opt.style.display = 'block';
                                pCount++;
                            } else {
                                opt.style.display = 'none';
                            }
                        }
                        profileSelect.value = "";

                        if (pCount === 0) {
                            msgDiv.innerHTML += ` <span style="color:#f59e0b; margin-left:10px;">(Warning: No ${res.type.toUpperCase()} profiles available)</span>`;
                        }

                    } else {
                        msgDiv.innerHTML = '<span style="color:#ef4444;"><i class="fas fa-times-circle"></i> User not found</span>';
                        typeInput.value = '';
                        // Reset filter (Show all)
                        for (let i = 1; i < profileSelect.options.length; i++) {
                            profileSelect.options[i].style.display = 'block';
                        }
                    }
                }, 'json');
            }, 500);
        }

        function validateRechargeForm() {
            const type = document.getElementById('validated_type_input').value;

            if (!type) {
                alert("Please validate a customer first.");
                return false;
            }

            const profileSelect = document.getElementById('profile_select');
            const selectedProfile = profileSelect.options[profileSelect.selectedIndex];
            if (!selectedProfile || selectedProfile.value === "") {
                alert("Please select a profile.");
                return false;
            }
            const pType = selectedProfile.getAttribute('data-type');
            if (pType && pType !== type) {
                alert(`Mismatch! You cannot use a ${pType.toUpperCase()} profile for a ${type.toUpperCase()} user.`);
                return false;
            }
            return true;
        }
    </script>
</body>
</html>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function togglePurpose(type) {
            const isAct = type === 'activate';
            document.getElementById('card_activate').classList.toggle('active', isAct);
            document.getElementById('card_transfer').classList.toggle('active', !isAct);
        }

        function selectPaymentStatus(el) {
            // Reset all options
            document.querySelectorAll('.status-option').forEach(opt => {
                opt.style.borderColor = 'var(--border-color)';
                opt.style.background = 'transparent';
                opt.style.color = 'var(--text-muted)';
                const icon = opt.querySelector('i');
                if (icon) icon.style.color = 'var(--text-muted)';
            });

            // Set active option
            el.style.borderColor = 'var(--accent-primary)';
            el.style.background = 'rgba(99, 102, 241, 0.1)';
            el.style.color = 'var(--text-primary)';
            const activeIcon = el.querySelector('i');
            if (activeIcon) activeIcon.style.color = 'var(--accent-primary)';
            
            // Sync radio input
            const input = el.parentElement.querySelector('input');
            if (input) input.checked = true;
        }


        <?php if ($prefilled_user): ?>
            document.getElementById('customer_input').value = '<?= htmlspecialchars($prefilled_user) ?>';
            validateUser();
        <?php endif; ?>

        let typingTimer;
        function validateUser() {
            clearTimeout(typingTimer);
            const username = document.getElementById('customer_input').value;
            const msgDiv = document.getElementById('validation_msg');
            const typeInput = document.getElementById('validated_type_input');

            if (username.length < 3) {
                msgDiv.innerHTML = '';
                typeInput.value = '';
                return;
            }

            msgDiv.innerHTML = '<span style="color: var(--text-muted);"><i class="fa fa-circle-o-notch fa-spin"></i> Checking...</span>';

            typingTimer = setTimeout(() => {
                const checkUrl = '<?= function_exists("base_url") ? base_url("company/ajax_check_customer") : "ajax_check_customer.php" ?>';
                $.post(checkUrl, { username: username }, function (response) {
                    let res;
                    try {
                        res = typeof response === 'object' ? response : JSON.parse(response);
                    } catch (e) {
                        msgDiv.innerHTML = '<span style="color: #ef4444;"><i class="fa fa-times-circle"></i> Error checking customer</span>';
                        return;
                    }
                    const profileSelect = document.getElementById('profile_select');

                    if (res && res.status === 'found') {
                        typeInput.value = res.type; // STORE TYPE

                        const typeColor = res.type === 'pppoe' ? '#10b981' : '#6366f1';
                        msgDiv.innerHTML = `<span style="color: ${typeColor};"><i class="fa fa-check-circle"></i> <b>Found ${res.type.toUpperCase()} User:</b> ${res.fullname}</span>`;

                        // Filter Profiles by Type
                        let pCount = 0;
                        for (let i = 1; i < profileSelect.options.length; i++) {
                            let opt = profileSelect.options[i];
                            let pType = opt.getAttribute('data-type');

                            if (pType === res.type) {
                                opt.style.display = 'block';
                                pCount++;
                            } else {
                                opt.style.display = 'none';
                            }
                        }
                        profileSelect.value = "";

                        if (pCount === 0) {
                            msgDiv.innerHTML += ` <span style="color: #f59e0b; margin-left: 10px;">(Warning: No ${res.type.toUpperCase()} profiles available)</span>`;
                        }

                    } else {
                        msgDiv.innerHTML = '<span style="color: #ef4444;"><i class="fa fa-times-circle"></i> User not found</span>';
                        typeInput.value = '';
                        // Reset filter (Show all)
                        for (let i = 1; i < profileSelect.options.length; i++) {
                            profileSelect.options[i].style.display = 'block';
                        }
                    }
                }, 'json');
            }, 500);
        }

        function validateRechargeForm() {
            const type = document.getElementById('validated_type_input').value;

            if (!type) {
                alert("Please validate a customer first.");
                return false;
            }

            const profileSelect = document.getElementById('profile_select');
            const selectedProfile = profileSelect.options[profileSelect.selectedIndex];
            if (!selectedProfile || selectedProfile.value === "") {
                alert("Please select a profile.");
                return false;
            }
            const pType = selectedProfile.getAttribute('data-type');
            if (pType && pType !== type) {
                alert(`Mismatch! You cannot use a ${pType.toUpperCase()} profile for a ${type.toUpperCase()} user.`);
                return false;
            }
            return true;
        }
    </script>
</body>

</html>