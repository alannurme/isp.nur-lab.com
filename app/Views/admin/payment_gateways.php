<?php
// admin/payment_gateways.php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}

if (!isset($_SESSION['admin_logged_in'])) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
    }
    exit;
}

// Redirect removed Gateway List page to UddoktaPay settings
if (function_exists('base_url')) {
    header("Location: " . base_url('admin/uddoktapay-settings'));
} else {
    header("Location: uddoktapay_settings.php");
}
exit;

if (!class_exists('Database')) {
    if (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(ROOTPATH . 'includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (!function_exists('initializeSchema')) {
    if (file_exists($project_root . 'includes/schema.php')) {
        require_once $project_root . 'includes/schema.php';
    } elseif (file_exists($project_root . 'backup/includes/schema.php')) {
        require_once $project_root . 'backup/includes/schema.php';
    } elseif (file_exists(__DIR__ . '/../../includes/schema.php')) {
        require_once __DIR__ . '/../../includes/schema.php';
    }
}
if (function_exists('initializeSchema')) {
    initializeSchema();
}

$db = Database::getInstance();

$action = $_GET['action'] ?? 'list';
$edit_id = $_GET['edit'] ?? null;
$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';

// Handle Global Manual Payment Toggle
if ($action === 'toggle_master') {
    $current = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'manual_payment_status'");
    $new_status = ($current && $current['setting_value'] === 'on') ? 'off' : 'on';
    
    if ($current) {
        $db->exec("UPDATE settings SET setting_value = ? WHERE setting_key = 'manual_payment_status'", [$new_status]);
    } else {
        $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('manual_payment_status', ?)", [$new_status]);
    }
    header("Location: " . (function_exists('base_url') ? base_url("admin/payment-gateways?success=Master status updated to " . strtoupper($new_status)) : "payment_gateways.php?success=Master status updated to " . strtoupper($new_status)));
    exit;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $account_number = $_POST['account_number'];
    $account_type = $_POST['account_type'];
    $instructions = $_POST['instructions'];
    $bank_name = $_POST['bank_name'] ?? '';
    $account_holder_name = $_POST['account_holder_name'] ?? '';
    $routing_number = $_POST['routing_number'] ?? '';
    $swift_code = $_POST['swift_code'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $qr_code = '';

    // Ensure DB has bank columns and qr_code
    try {
        $existingPgCols = $db->getTableColumns('payment_gateways');
        if (!in_array('bank_name', $existingPgCols))
            $db->exec("ALTER TABLE payment_gateways ADD COLUMN bank_name TEXT");
        if (!in_array('account_holder_name', $existingPgCols))
            $db->exec("ALTER TABLE payment_gateways ADD COLUMN account_holder_name TEXT");
        if (!in_array('routing_number', $existingPgCols))
            $db->exec("ALTER TABLE payment_gateways ADD COLUMN routing_number TEXT");
        if (!in_array('swift_code', $existingPgCols))
            $db->exec("ALTER TABLE payment_gateways ADD COLUMN swift_code TEXT");
        if (!in_array('qr_code', $existingPgCols))
            $db->exec("ALTER TABLE payment_gateways ADD COLUMN qr_code TEXT");
    } catch (Exception $e) {
        // ignore migration failure; schema.php will handle it
    }

    // Handle QR Code Upload
    if (isset($_FILES['qr_code']) && $_FILES['qr_code']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../uploads/qr_codes/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $allowed_types = ['image/png', 'image/jpeg', 'image/jpg'];
        $file_type = $_FILES['qr_code']['type'];
        $file_size = $_FILES['qr_code']['size'];
        
        if (!in_array($file_type, $allowed_types)) {
            $error = "Invalid file type. Only PNG, JPG, and JPEG are allowed.";
        } elseif ($file_size > 2 * 1024 * 1024) { // 2MB max
            $error = "File size exceeds 2MB limit.";
        } else {
            $file_extension = pathinfo($_FILES['qr_code']['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid('qr_') . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['qr_code']['tmp_name'], $upload_path)) {
                $qr_code = 'uploads/qr_codes/' . $new_filename;
                
                // Delete old QR code if updating
                if (isset($_POST['id']) && !empty($_POST['id'])) {
                    $id = $_POST['id'];
                    $old_data = $db->fetchOne("SELECT qr_code FROM payment_gateways WHERE id = ?", [$id]);
                    if ($old_data && !empty($old_data['qr_code']) && file_exists(__DIR__ . '/../' . $old_data['qr_code'])) {
                        unlink(__DIR__ . '/../' . $old_data['qr_code']);
                    }
                }
            } else {
                $error = "Failed to upload QR code image.";
            }
        }
    } elseif (isset($_POST['id']) && !empty($_POST['id'])) {
        // Keep existing QR code if not uploading new one
        $id = $_POST['id'];
        $existing = $db->fetchOne("SELECT qr_code FROM payment_gateways WHERE id = ?", [$id]);
        $qr_code = $existing['qr_code'] ?? '';
    }

    // Server-side validation: require bank details when Account Type is Bank
    if ($account_type === 'Bank') {
        if (empty(trim($bank_name)) || empty(trim($account_holder_name)) || empty(trim($routing_number))) {
            $error = "Bank Name, Account Holder Name and Routing Number are required for Bank account type.";
        }
    }

    if (empty($error)) {
        if (isset($_POST['id']) && !empty($_POST['id'])) {
            // Edit Mode
            $id = $_POST['id'];
            $sql = "UPDATE payment_gateways SET name=?, account_number=?, account_type=?, instructions=?, bank_name=?, account_holder_name=?, routing_number=?, swift_code=?, qr_code=?, status=? WHERE id=?";
            try {
                $db->exec($sql, [$name, $account_number, $account_type, $instructions, $bank_name, $account_holder_name, $routing_number, $swift_code, $qr_code, $status, $id]);
                $success = "Payment Method updated successfully!";
                $action = 'list';
            } catch (Exception $e) {
                $error = "Error updating payment method: " . $e->getMessage();
            }
        } else {
            // Add Mode
            $sql = "INSERT INTO payment_gateways (name, account_number, account_type, instructions, bank_name, account_holder_name, routing_number, swift_code, qr_code, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            try {
                $db->exec($sql, [$name, $account_number, $account_type, $instructions, $bank_name, $account_holder_name, $routing_number, $swift_code, $qr_code, $status]);
                $success = "Payment Method created successfully!";
                $action = 'list';
            } catch (Exception $e) {
                $error = "Error creating payment method: " . $e->getMessage();
            }
        }
    } else {
        // Stay on form to show validation error
        $action = 'form';
    }
}

// Handle Deletion
if ($action === 'delete' && isset($_GET['id'])) {
    $del_id = $_GET['id'];
    try {
        $db->exec("DELETE FROM payment_gateways WHERE id = ?", [$del_id]);
        $success = "Payment Method deleted successfully!";
        $action = 'list';
    } catch (Exception $e) {
        $error = "Error deleting payment method: " . $e->getMessage();
    }
}

// Handle Status Toggle
if ($action === 'toggle' && isset($_GET['id'])) {
    $toggle_id = $_GET['id'];
    $current = $db->fetchOne("SELECT status FROM payment_gateways WHERE id = ?", [$toggle_id]);
    if ($current) {
        $new_status = ($current['status'] === 'active') ? 'inactive' : 'active';
        try {
            $db->exec("UPDATE payment_gateways SET status = ? WHERE id = ?", [$new_status, $toggle_id]);
            $success = "Status updated to " . ucfirst($new_status) . "!";
            $action = 'list';
        } catch (Exception $e) {
            $error = "Error updating status: " . $e->getMessage();
        }
    }
}

// Fetch Data for Edit
$edit_data = null;
if ($edit_id) {
    $edit_data = $db->fetchOne("SELECT * FROM payment_gateways WHERE id = ?", [$edit_id]);
    $action = 'form';
}

// Fetch All Gateways
$gateways = $db->fetchAll("SELECT * FROM payment_gateways ORDER BY name ASC");

// Fetch Master Status
$master_status_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'manual_payment_status'");
$master_status = ($master_status_row && $master_status_row['setting_value'] === 'on') || !$master_status_row; // Default to ON if not set
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Methods | Super Admin</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    } elseif (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../includes/favicon.php')) {
        include __DIR__ . '/../../includes/favicon.php';
    }
    ?>
    <style>
        .table-scroll {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
            width: 100% !important;
        }
        @media (max-width: 768px) {
            header div[style*="space-between"] {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 15px !important;
            }
            .table-container div[style*="space-between"] {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 10px !important;
            }
            .admin-grid {
                grid-template-columns: 1fr !important;
                gap: 12px !important;
            }
            .login-btn {
                width: 100% !important;
                text-align: center !important;
            }
        }
    </style>
</head>

<body>
    <?php
    $admin_sidebar_file = APPPATH . 'Views/admin/includes/sidebar.php';
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = $project_root . 'backup/admin/includes/sidebar.php';
    }
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = __DIR__ . '/includes/sidebar.php';
    }
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    }
    ?>

    <main class="main-content">
        <header>
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h2 style="font-size: 24px; font-weight: 700;">Manual Payment Gateways</h2>
                    <p style="color: var(--text-muted); font-size: 14px;">Manage payment methods for customers to pay for subscriptions.</p>
                </div>
                
                <div style="background: rgba(30, 41, 59, 0.5); padding: 15px 20px; border-radius: 12px; border: 1px solid var(--glass-border); display: flex; align-items: center; gap: 15px;">
                    <div style="text-align: right;">
                        <span style="display: block; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Master System Status</span>
                        <span style="font-size: 14px; font-weight: 700; color: <?= $master_status ? '#10b981' : '#ef4444' ?>;">
                            <?= $master_status ? 'ENABLED' : 'DISABLED' ?>
                        </span>
                    </div>
                    <a href="payment_gateways.php?action=toggle_master" 
                       class="login-btn" 
                       style="width: auto; margin: 0; padding: 8px 16px; font-size: 12px; background: <?= $master_status ? 'rgba(239, 68, 68, 0.2)' : 'rgba(16, 185, 129, 0.2)' ?>; color: <?= $master_status ? '#fca5a5' : '#34d399' ?>; border: 1px solid <?= $master_status ? 'rgba(239, 68, 68, 0.3)' : 'rgba(16, 185, 129, 0.3)' ?>; text-decoration: none;">
                        <?= $master_status ? 'Disable System' : 'Enable System' ?>
                    </a>
                </div>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success"
                style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"
                style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
            <section class="table-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                    <h3 style="font-size: 18px; font-weight: 600;">Active Gateways</h3>
                    <a href="payment_gateways.php?action=add" class="login-btn"
                        style="text-decoration: none; padding: 8px 16px; font-size: 13px; width: auto; margin: 0;">Add
                        Gateway</a>
                <div class="table-scroll">
                <table style="width: 100%; min-width: 650px;">
                    <thead>
                        <tr>
                            <th>Gateway</th>
                            <th>Account No.</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($gateways) > 0): ?>
                            <?php foreach ($gateways as $gw): ?>
                                <tr>
                                    <td style="font-weight: 600;">
                                        <?= htmlspecialchars($gw['name']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($gw['account_number']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($gw['account_type']) ?>
                                    </td>
                                    <td>
                                        <a href="payment_gateways.php?action=toggle&id=<?= $gw['id'] ?>" 
                                           class="status-badge <?= $gw['status'] === 'active' ? 'status-online' : '' ?>" 
                                           style="text-decoration: none; cursor: pointer; display: inline-block;">
                                            <?= ucfirst($gw['status']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="payment_gateways.php?edit=<?= $gw['id'] ?>"
                                            style="color: var(--text-muted); margin-right: 14px;"><i class="fas fa-edit"></i></a>
                                        <a href="javascript:void(0)"
                                            onclick="confirmDelete(<?= $gw['id'] ?>, '<?= htmlspecialchars($gw['name']) ?>')"
                                            style="color: #ef4444;"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 40px;">No payment
                                    gateways added yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </section>
        <?php else: ?>
            <div class="login-container" style="max-width: 800px; margin: 0;">
                <h3 style="margin-bottom: 20px;">
                    <?= $edit_data ? 'Edit Gateway' : 'Add New Gateway' ?>
                </h3>
                <form action="payment_gateways.php" method="POST" enctype="multipart/form-data">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                    <?php endif; ?>

                    <div class="admin-grid">
                        <div class="input-group">
                            <label>Gateway Name (e.g. bKash)</label>
                            <input type="text" name="name" class="input-field"
                                value="<?= htmlspecialchars($edit_data['name'] ?? '') ?>" required>
                        </div>
                        <div class="input-group">
                            <label>Account Number</label>
                            <input type="text" name="account_number" class="input-field"
                                value="<?= htmlspecialchars($edit_data['account_number'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="admin-grid">
                        <div class="input-group">
                            <label>Account Type</label>
                            <select name="account_type" class="input-field"
                                style="background: rgba(15, 23, 42, 0.5); color: white;">
                                <option value="Personal" <?= ($edit_data['account_type'] ?? '') == 'Personal' ? 'selected' : '' ?>>Personal</option>
                                <option value="Agent" <?= ($edit_data['account_type'] ?? '') == 'Agent' ? 'selected' : '' ?>>
                                    Agent</option>
                                <option value="Merchant" <?= ($edit_data['account_type'] ?? '') == 'Merchant' ? 'selected' : '' ?>>Merchant</option>
                                <option value="Bank" <?= ($edit_data['account_type'] ?? '') == 'Bank' ? 'selected' : '' ?>>Bank
                                </option>
                            </select>
                        </div>
                        <div class="input-group" id="bank_name_group"
                            style="<?= ($edit_data['account_type'] ?? '') == 'Bank' ? '' : 'display:none;' ?>">
                            <label>Bank Name</label>
                            <input type="text" name="bank_name" class="input-field"
                                value="<?= htmlspecialchars($edit_data['bank_name'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="admin-grid">
                        <div class="input-group" id="account_holder_group"
                            style="<?= ($edit_data['account_type'] ?? '') == 'Bank' ? '' : 'display:none;' ?>">
                            <label>Account Holder Name</label>
                            <input type="text" name="account_holder_name" class="input-field"
                                value="<?= htmlspecialchars($edit_data['account_holder_name'] ?? '') ?>">
                        </div>
                        <div class="input-group" id="routing_group"
                            style="<?= ($edit_data['account_type'] ?? '') == 'Bank' ? '' : 'display:none;' ?>">
                            <label>Routing Number</label>
                            <input type="text" name="routing_number" class="input-field"
                                value="<?= htmlspecialchars($edit_data['routing_number'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="admin-grid">
                        <div class="input-group" id="swift_group"
                            style="<?= ($edit_data['account_type'] ?? '') == 'Bank' ? '' : 'display:none;' ?>">
                            <label>SWIFT Code</label>
                            <input type="text" name="swift_code" class="input-field"
                                value="<?= htmlspecialchars($edit_data['swift_code'] ?? '') ?>">
                        </div>
                        <div class="input-group">
                            <label>Status</label>
                            <select name="status" class="input-field"
                                style="background: rgba(15, 23, 42, 0.5); color: white;">
                                <option value="active" <?= ($edit_data['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>
                                    Active</option>
                                <option value="inactive" <?= ($edit_data['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>
                                    Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>QR Code (Optional)</label>
                        <?php if ($edit_data && !empty($edit_data['qr_code'])): ?>
                            <div style="margin-bottom: 12px;">
                                <img src="../<?= htmlspecialchars($edit_data['qr_code']) ?>" alt="Current QR Code" 
                                    style="max-width: 200px; border: 1px solid var(--glass-border); border-radius: 8px; padding: 8px; background: rgba(255,255,255,0.05);">
                                <p style="font-size: 12px; color: var(--text-muted); margin-top: 6px;">Current QR Code (upload new to replace)</p>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="qr_code" class="input-field" accept="image/png,image/jpeg,image/jpg" 
                            style="padding: 10px; cursor: pointer;">
                        <p style="font-size: 12px; color: var(--text-muted); margin-top: 6px;">Upload a QR code image (PNG, JPG, JPEG only, max 2MB)</p>
                    </div>

                    <div class="input-group">
                        <label>Instructions (Visible to customer)</label>
                        <textarea name="instructions" class="input-field" rows="4"
                            placeholder="Enter payment instructions, e.g. Send Money to this number and provide Transaction ID."><?= htmlspecialchars($edit_data['instructions'] ?? '') ?></textarea>
                    </div>

                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="login-btn">Save Gateway</button>
                        <a href="payment_gateways.php" class="login-btn"
                            style="background: transparent; border: 1px solid var(--glass-border); text-align: center; text-decoration: none;">Cancel</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function confirmDelete(id, name) {
            if (confirm(`Are you sure you want to delete the payment method "${name}"?`)) {
                window.location.href = `payment_gateways.php?action=delete&id=${id}`;
            }
        }

        // Show/hide bank-specific fields when Account Type = Bank
        document.addEventListener('DOMContentLoaded', function () {
            const acctType = document.querySelector('select[name="account_type"]');
            if (!acctType) return;

            const bankNameGroup = document.getElementById('bank_name_group');
            const accountHolderGroup = document.getElementById('account_holder_group');
            const routingGroup = document.getElementById('routing_group');
            const swiftGroup = document.getElementById('swift_group');

            const bankNameInput = document.querySelector('input[name="bank_name"]');
            const accountHolderInput = document.querySelector('input[name="account_holder_name"]');
            const routingInput = document.querySelector('input[name="routing_number"]');
            const swiftInput = document.querySelector('input[name="swift_code"]');

            function toggleBankFields() {
                const isBank = acctType.value === 'Bank';
                if (bankNameGroup) bankNameGroup.style.display = isBank ? 'block' : 'none';
                if (accountHolderGroup) accountHolderGroup.style.display = isBank ? 'block' : 'none';
                if (routingGroup) routingGroup.style.display = isBank ? 'block' : 'none';
                if (swiftGroup) swiftGroup.style.display = isBank ? 'block' : 'none';

                if (bankNameInput) bankNameInput.required = isBank;
                if (accountHolderInput) accountHolderInput.required = isBank;
                if (routingInput) routingInput.required = isBank;
                if (swiftInput) swiftInput.required = false; // SWIFT optional
            }

            acctType.addEventListener('change', toggleBankFields);
            toggleBankFields();
        });

        // Instant Navigation Switch for Payment Gateways Page Links
        document.addEventListener('click', function(e) {
            const link = e.target.closest('a[href]');
            if (link) {
                const url = link.getAttribute('href');
                if (url && !url.startsWith('javascript:') && !url.startsWith('#') && !link.hasAttribute('onclick')) {
                    if (!e.ctrlKey && !e.metaKey && !e.shiftKey) {
                        e.preventDefault();
                        window.location.replace(link.href);
                    }
                }
            }
        });
    </script>
</body>

</html>