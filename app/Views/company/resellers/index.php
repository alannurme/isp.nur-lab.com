<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../index.php");
    }
    exit;
}

if (file_exists($project_root . 'backup/includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
} elseif (file_exists(ROOTPATH . 'includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
}

if (file_exists($project_root . 'backup/company/includes/subscription_check.php')) {
    require_once $project_root . 'backup/company/includes/subscription_check.php';
} elseif (file_exists(__DIR__ . '/../includes/subscription_check.php')) {
    require_once __DIR__ . '/../includes/subscription_check.php';
}
$db = Database::getInstance();

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings ? $settings['setting_value'] : 'NUR LAB ISP';

// Fetch all enabled routers for zone assignment
$company_routers = $db->fetchAll("SELECT id, name FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY name ASC", [$company_id]);

$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $r_username = $_POST['reseller_username'];
    $r_pass = $_POST['password'];
    $r_fullname = $_POST['fullname'] ?? '';
    $r_email = $_POST['email'];
    $r_phone = $_POST['phone'] ?? '';
    $r_address = $_POST['address'] ?? '';
    $r_status = $_POST['status'];
    $r_balance = $_POST['balance'] ?? 0.00;
    $r_branch_id = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;
    $r_router_id = !empty($_POST['router_id']) ? (int)$_POST['router_id'] : null;
    if (empty($r_router_id) && count($company_routers) === 1) {
        $r_router_id = (int)$company_routers[0]['id'];
    }

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Edit Mode
        $id = $_POST['id'];
        if (!empty($r_pass)) {
            $password_hash = password_hash($r_pass, PASSWORD_DEFAULT);
            $db->exec(
                "UPDATE users SET username=?, password=?, fullname=?, email=?, phone=?, address=?, balance=?, status=?, router_id=?, branch_id=? WHERE id=? AND company_id=? AND role='reseller'",
                [$r_username, $password_hash, $r_fullname, $r_email, $r_phone, $r_address, $r_balance, $r_status, $r_router_id, $r_branch_id, $id, $company_id]
            );
        } else {
            $db->exec(
                "UPDATE users SET username=?, fullname=?, email=?, phone=?, address=?, balance=?, status=?, router_id=?, branch_id=? WHERE id=? AND company_id=? AND role='reseller'",
                [$r_username, $r_fullname, $r_email, $r_phone, $r_address, $r_balance, $r_status, $r_router_id, $r_branch_id, $id, $company_id]
            );
        }
        $success = "Reseller updated successfully!";
        $action = 'list';
    } else {
        // Add Mode
        $dup = $db->fetchOne("SELECT id FROM users WHERE username = ?", [$r_username]);
        if ($dup) {
            $error = "Username already exists.";
        } else {
            // Check Subscription Limits for Resellers
            $active_sub = $db->fetchOne("SELECT * FROM subscriptions WHERE company_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1", [$company_id]);
            if (!$active_sub) {
                $error = "No active subscription found. Cannot add resellers.";
            } else {
                $reseller_limit = $active_sub['max_resellers'];
                $reseller_count = $db->fetchOne("SELECT count(*) as count FROM users WHERE company_id = ? AND role = 'reseller'", [$company_id])['count'];

                if ($reseller_limit > 0 && $reseller_count >= $reseller_limit) {
                    $error = "Reseller Limit reached! Your current plan allows only $reseller_limit resellers.";
                } else {
                    $password_hash = password_hash($r_pass, PASSWORD_DEFAULT);
                    $db->exec(
                        "INSERT INTO users (company_id, username, password, fullname, email, phone, address, balance, role, status, router_id, branch_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'reseller', ?, ?, ?)",
                        [$company_id, $r_username, $password_hash, $r_fullname, $r_email, $r_phone, $r_address, $r_balance, $r_status, $r_router_id, $r_branch_id]
                    );
                    $success = "Reseller added successfully!";
                    $action = 'list';
                }
            }
        }
    }
} elseif ($action === 'delete') {
    $del_id = $_GET['id'] ?? null;
    if ($del_id) {
        $reseller_to_del = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ? AND role = 'reseller'", [$del_id, $company_id]);
        if ($reseller_to_del) {
            $r_uname = $reseller_to_del['username'];
            // Clean up related tables to prevent FK constraint issues
            try {
                $db->exec("DELETE FROM custom_package_rates WHERE reseller_id = ?", [$del_id]);
            } catch (\Throwable $e) {}
            try {
                $db->exec("DELETE FROM reseller_invoices WHERE reseller_name = ? AND company_id = ?", [$r_uname, $company_id]);
            } catch (\Throwable $e) {}
            try {
                $db->exec("DELETE FROM purchase_history WHERE reseller_name = ? AND company_id = ?", [$r_uname, $company_id]);
            } catch (\Throwable $e) {}
            try {
                $db->exec("DELETE FROM recharge_history WHERE reseller_name = ? AND company_id = ?", [$r_uname, $company_id]);
            } catch (\Throwable $e) {}
            try {
                $db->exec("DELETE FROM sales WHERE reseller = ? AND company_id = ?", [$r_uname, $company_id]);
            } catch (\Throwable $e) {}
            try {
                $db->exec("DELETE FROM role_permissions WHERE user_id = ?", [$del_id]);
            } catch (\Throwable $e) {}
            try {
                $db->exec("DELETE FROM ip_logs WHERE username = ? AND company_id = ?", [$r_uname, $company_id]);
            } catch (\Throwable $e) {}

            $db->exec("DELETE FROM users WHERE id = ? AND company_id = ? AND role = 'reseller'", [$del_id, $company_id]);
            logActivity($company_id, $_SESSION['user_id'], $_SESSION['role'], 'delete', 'reseller', $del_id, "Permanently deleted reseller: " . $r_uname);
            $success = "Reseller permanently deleted along with related records!";
        } else {
            $error = "Reseller not found.";
        }
        $action = 'list';
    }
}

// Fetch Resellers with their Outstanding Due calculation directly from reseller_invoices
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_sql = $selected_branch_id ? " AND (u.branch_id = " . (int)$selected_branch_id . " OR u.branch_id IS NULL)" : "";

$resellers = $db->fetchAll("
    SELECT u.*, b.name as branch_name, b.code as branch_code,
    COALESCE((
        SELECT SUM(total_amount - paid_amount) 
        FROM reseller_invoices 
        WHERE reseller_name = u.username AND company_id = u.company_id AND status IN ('unpaid', 'partial')
    ), 0) as calculated_due
    FROM users u 
    LEFT JOIN branches b ON b.id = u.branch_id
    WHERE u.company_id = ? AND u.role = 'reseller' {$branch_sql}
    ORDER BY u.id DESC
", [$company_id]);

$branches = $db->fetchAll("SELECT id, name, code FROM branches WHERE company_id = ? AND status = 'active' ORDER BY name ASC", [$company_id]);

// Fetch Data for Edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ? AND role='reseller'", [$_GET['edit'], $company_id]);
    $action = 'form';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    session_write_close(); // Release session lock early for GET page renders
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? $site_name ?? 'NUR LAB ISP') ?> | Resellers</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        .input-field,
        input.input-field,
        select.input-field,
        textarea.input-field {
            background: var(--bg-dark) !important;
            border: 1px solid rgba(0, 0, 0, 0.15) !important;
            color: var(--text-main) !important;
        }

        .details-row {
            display: none;
            background: var(--bg-dark) !important;
        }

        .details-container {
            padding: 20px;
            border-bottom: 2px solid var(--glass-border);
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .detail-card {
            background: var(--card-bg) !important;
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 15px;
        }

        .detail-card h4 {
            margin-bottom: 10px;
            font-size: 14px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .detail-card .stat {
            font-size: 24px;
            font-weight: 700;
        }

        .inner-table-container {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            margin-top: 10px;
        }

        .inner-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .inner-table th, .inner-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid var(--glass-border);
        }

        .inner-table th {
            background: rgba(15, 23, 42, 0.5);
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .search-box {
            width: 100%;
            padding: 8px 12px;
            background: rgba(15, 23, 42, 0.5);
            border: 1px solid var(--glass-border);
            border-radius: 6px;
            color: white;
            margin-bottom: 10px;
        }

        .btn-details {
            background: rgba(99, 102, 241, 0.1);
            color: #818cf8;
            border: 1px solid rgba(99, 102, 241, 0.2);
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-details:hover {
            background: #6366f1;
            color: white;
        }

        .expansion-active {
            background: rgba(99, 102, 241, 0.05) !important;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(8px);
            z-index: 99999 !important;
            justify-content: center;
            align-items: center;
            padding: 20px;
            box-sizing: border-box;
        }

        .modal-content {
            background: #111827;
            padding: 28px 32px 32px;
            border-radius: 20px;
            width: 100%;
            max-width: 480px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(255, 255, 255, 0.05);
            position: relative;
            animation: modalFadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: scale(0.96) translateY(-10px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .modal-header-custom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .modal-header-custom h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-close-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #94a3b8;
            border-radius: 8px;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .modal-close-btn:hover {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border-color: rgba(239, 68, 68, 0.3);
        }

        .custom-form-group {
            margin-bottom: 18px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .custom-form-group label {
            font-size: 12px;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .custom-form-control {
            width: 100% !important;
            padding: 12px 14px !important;
            background: rgba(15, 23, 42, 0.6) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            border-radius: 10px !important;
            color: #ffffff !important;
            font-size: 14px !important;
            font-family: inherit !important;
            outline: none !important;
            box-sizing: border-box !important;
            transition: all 0.2s ease !important;
        }

        .custom-form-control:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2) !important;
            background: rgba(15, 23, 42, 0.85) !important;
        }

        select.custom-form-control {
            appearance: none !important;
            -webkit-appearance: none !important;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e") !important;
            background-repeat: no-repeat !important;
            background-position: right 14px center !important;
            background-size: 16px !important;
            padding-right: 40px !important;
            cursor: pointer !important;
        }

        select.custom-form-control option {
            background-color: #1e293b !important;
            color: #ffffff !important;
        }

        textarea.custom-form-control {
            resize: vertical !important;
            min-height: 70px !important;
        }

        .custom-modal-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .btn-pay {
            background: rgba(52, 211, 153, 0.1);
            color: #34d399;
            border: 1px solid rgba(52, 211, 153, 0.2);
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-left: 5px;
        }

        .btn-pay:hover {
            background: #10b981;
            color: white;
        }
    </style>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>
    <main class="main-content">
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700;">Reseller Management</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Manage your ISP resellers.</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div
                style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div
                style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'list' && !$edit_data): ?>
            <section class="table-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                    <h3 style="font-size: 18px; font-weight: 600;">Reseller List</h3>
                    <a href="<?= function_exists('base_url') ? base_url('company/resellers?action=add') : '?action=add' ?>" 
                        style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #ffffff; padding: 10px 22px; border-radius: 12px; font-weight: 700; font-size: 13.5px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3); transition: all 0.2s;"
                        onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 6px 20px rgba(99, 102, 241, 0.45)';"
                        onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 15px rgba(99, 102, 241, 0.3)';">
                        <i class="fas fa-user-plus"></i> Add Reseller
                    </a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Credit / Due</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($resellers) > 0): ?>
                            <?php foreach ($resellers as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['username']) ?></td>
                                    <td><?= htmlspecialchars($r['fullname'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($r['email']) ?></td>
                                    <td><?= htmlspecialchars($r['phone'] ?? '-') ?></td>
                                    <td style="color: #ef4444; font-weight: 700;">BDT <?= number_format($r['calculated_due'], 2) ?>
                                    </td>
                                    <td><span
                                            class="status-badge <?= $r['status'] == 'active' ? 'status-online' : '' ?>"><?= ucfirst($r['status']) ?></span>
                                    </td>
                                    <td>
                                        <button class="btn-details" onclick="toggleDetails(<?= $r['id'] ?>)">
                                            <i class="fas fa-info-circle"></i> Details
                                        </button>
                                        <?php if ($r['calculated_due'] > 0): ?>
                                            <button class="btn-pay" onclick="openPaymentModal(<?= $r['id'] ?>, '<?= htmlspecialchars($r['username']) ?>', <?= $r['calculated_due'] ?>)">
                                                <i class="fas fa-hand-holding-usd"></i> Pay
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn-details" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b; border-color: rgba(245, 158, 11, 0.2); margin-left: 5px;" 
                                            onclick="openAdjustmentModal(<?= $r['id'] ?>, '<?= htmlspecialchars($r['username']) ?>', <?= $r['calculated_due'] ?>)">
                                            <i class="fas fa-sliders-h"></i> Adjust
                                        </button>
                                        <a href="<?= function_exists('base_url') ? base_url('company/resellers?edit=' . $r['id']) : '?edit=' . $r['id'] ?>"
                                            style="color: var(--text-muted); margin-left:10px; margin-right: 18px;"><i class="fas fa-edit"></i></a>
                                        
                                         <a href="<?= function_exists('base_url') ? base_url('company/resellers/custom_rates?reseller_id=' . $r['id']) : 'custom_rates.php?reseller_id=' . $r['id'] ?>" title="Custom Rates" style="color: #10b981; font-size: 13px; font-weight: 600; text-decoration: none; margin-right: 18px;">
                                             <i class="fas fa-tags"></i> Rates
                                         </a>
                                         <a href="<?= function_exists('base_url') ? base_url('company/resellers/login_as') : 'login_as.php' ?>?id=<?= $r['id'] ?>" title="Login As" style="color: var(--primary); font-size: 13px; font-weight: 600; text-decoration: none; margin-right: 18px;">
                                             <i class="fas fa-sign-in-alt"></i> Login As
                                         </a>
                                        <a href="<?= function_exists('base_url') ? base_url('company/resellers?action=delete&id=' . $r['id']) : '?action=delete&id=' . $r['id'] ?>" style="color: #ef4444;"
                                            onclick="return confirm('Are you sure?')"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                                <tr id="details-<?= $r['id'] ?>" class="details-row">
                                    <td colspan="7">
                                        <div class="details-container" id="container-<?= $r['id'] ?>">
                                            <div style="text-align: center; padding: 20px;">
                                                <i class="fas fa-spinner fa-spin fa-2x" style="color: #6366f1;"></i>
                                                <p style="margin-top: 10px;">Loading reseller data...</p>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--text-muted);">No resellers found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        <?php else: ?>

            <style>
            .reseller-form-wrap {
                max-width: 900px;
                margin: 0 auto;
            }
            .reseller-form-header {
                background: #0f172a;
                border: 1px solid var(--glass-border);
                border-bottom: none;
                border-radius: 20px 20px 0 0;
                padding: 32px 36px 28px;
                position: relative;
                overflow: hidden;
            }
            .reseller-form-header::before {
                content: '';
                position: absolute;
                top: -40px; right: -40px;
                width: 180px; height: 180px;
                background: rgba(255,255,255,0.06);
                border-radius: 50%;
            }
            .reseller-form-header h2 {
                font-size: 22px;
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
                border: 1px solid rgba(255,255,255,0.08);
                border-top: none;
                border-radius: 0 0 20px 20px;
                padding: 36px;
            }
            .form-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 20px;
            }
            .form-grid .full-width {
                grid-column: 1 / -1;
            }
            .rf-group {
                display: flex;
                flex-direction: column;
                gap: 6px;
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
            .rf-input-wrap select,
            .rf-input-wrap textarea {
                width: 100%;
                padding: 11px 14px 11px 40px;
                background: var(--bg-dark) !important;
                border: 1.5px solid rgba(99,102,241,0.15) !important;
                border-radius: 10px !important;
                color: var(--text-main) !important;
                font-size: 14px !important;
                font-family: 'Inter', sans-serif;
                transition: border-color 0.2s, box-shadow 0.2s;
                outline: none;
                box-sizing: border-box;
            }
            .rf-input-wrap textarea {
                padding-top: 11px;
                min-height: 90px;
                resize: vertical;
            }
            .rf-input-wrap input:focus,
            .rf-input-wrap select:focus,
            .rf-input-wrap textarea:focus {
                border-color: var(--primary) !important;
                box-shadow: 0 0 0 3px rgba(99,102,241,0.12) !important;
            }
            .rf-input-wrap input:-webkit-autofill,
            .rf-input-wrap input:-webkit-autofill:focus {
                -webkit-box-shadow: 0 0 0 1000px var(--bg-dark) inset !important;
                -webkit-text-fill-color: var(--text-main) !important;
            }
            .rf-input-wrap select option {
                background: var(--bg-dark) !important;
                color: var(--text-main) !important;
            }
            .rf-disabled {
                opacity: 0.5;
                pointer-events: none;
            }
            .rf-section-title {
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 1px;
                color: var(--primary);
                margin: 24px 0 16px 0;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .rf-section-title::after {
                content: '';
                flex: 1;
                height: 1px;
                background: rgba(99,102,241,0.15);
            }
            .rf-actions {
                display: flex;
                gap: 12px;
                margin-top: 28px;
                padding-top: 24px;
                border-top: 1px solid rgba(255,255,255,0.07);
            }
            .btn-save {
                flex: 1;
                padding: 13px 24px;
                background: linear-gradient(135deg, var(--primary), #818cf8);
                border: none;
                border-radius: 10px;
                color: white;
                font-size: 14px;
                font-weight: 600;
                cursor: pointer;
                transition: transform 0.2s, box-shadow 0.2s;
                font-family: 'Inter', sans-serif;
            }
            .btn-save:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(99,102,241,0.3);
            }
            .btn-cancel-rf {
                padding: 13px 24px;
                background: var(--bg-dark);
                border: 1.5px solid rgba(255,255,255,0.1);
                border-radius: 10px;
                color: var(--text-muted);
                font-size: 14px;
                font-weight: 600;
                cursor: pointer;
                text-decoration: none;
                transition: all 0.2s;
                text-align: center;
                font-family: 'Inter', sans-serif;
            }
            .btn-cancel-rf:hover {
                border-color: var(--primary);
                color: var(--primary);
            }
            @media (max-width: 640px) {
                .form-grid { grid-template-columns: 1fr; }
                .reseller-form-body { padding: 24px 20px; }
            }
            </style>

            <div class="reseller-form-wrap">
                <div class="reseller-form-header">
                    <i class="fas fa-<?= $edit_data ? 'user-edit' : 'user-plus' ?>" style="font-size: 28px; color: rgba(255,255,255,0.85); margin-bottom: 12px; display: block;"></i>
                    <h2><?= $edit_data ? 'Edit Reseller Account' : 'Add New Reseller' ?></h2>
                    <p><?= $edit_data ? 'Update reseller credentials and zone assignment.' : 'Create a reseller account to distribute internet packages.' ?></p>
                </div>

                <div class="reseller-form-body">
                    <form action="<?= function_exists('base_url') ? base_url('company/resellers') : '' ?>" method="POST" autocomplete="off">
                        <?php if ($edit_data): ?>
                            <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                        <?php endif; ?>

                        <div class="rf-section-title"><i class="fas fa-lock"></i> Login Credentials</div>

                        <div class="form-grid">
                            <div class="rf-group">
                                <label>Username (Login ID)</label>
                                <div class="rf-input-wrap">
                                    <i class="fas fa-at rf-icon"></i>
                                    <input type="text" name="reseller_username" 
                                        value="<?= htmlspecialchars($edit_data['username'] ?? '') ?>" 
                                        required autocomplete="new-password" placeholder="e.g. reseller01">
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Password <?= $edit_data ? '(Blank = keep current)' : '' ?></label>
                                <div class="rf-input-wrap">
                                    <i class="fas fa-key rf-icon"></i>
                                    <input type="password" name="password" 
                                        <?= $edit_data ? '' : 'required' ?> 
                                        autocomplete="new-password" placeholder="••••••••">
                                </div>
                            </div>
                        </div>

                        <div class="rf-section-title"><i class="fas fa-id-card"></i> Personal Information</div>

                        <div class="form-grid">
                            <div class="rf-group">
                                <label>Full Name</label>
                                <div class="rf-input-wrap">
                                    <i class="fas fa-user rf-icon"></i>
                                    <input type="text" name="fullname" 
                                        value="<?= htmlspecialchars($edit_data['fullname'] ?? '') ?>" 
                                        placeholder="Full legal name">
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Email (Optional)</label>
                                <div class="rf-input-wrap">
                                    <i class="fas fa-envelope rf-icon"></i>
                                    <input type="email" name="email" 
                                        value="<?= htmlspecialchars($edit_data['email'] ?? '') ?>" 
                                        placeholder="email@example.com">
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Phone Number</label>
                                <div class="rf-input-wrap">
                                    <i class="fas fa-phone rf-icon"></i>
                                    <input type="text" name="phone" 
                                        value="<?= htmlspecialchars($edit_data['phone'] ?? '') ?>" 
                                        placeholder="e.g. 01712345678">
                                </div>
                            </div>
                            <?php if ($edit_data): ?>
                            <div class="rf-group rf-disabled">
                                <label>Current Due (Auto-calculated)</label>
                                <div class="rf-input-wrap">
                                    <i class="fas fa-taka-sign rf-icon"></i>
                                    <input type="text" value="BDT <?= number_format($edit_data['calculated_due'] ?? 0, 2) ?>" readonly>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="rf-group full-width">
                                <label>Address</label>
                                <div class="rf-input-wrap">
                                    <i class="fas fa-map-marker-alt rf-icon" style="top: 14px; align-self: flex-start; position: absolute;"></i>
                                    <textarea name="address" placeholder="Full address..."><?= htmlspecialchars($edit_data['address'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="rf-section-title"><i class="fas fa-network-wired"></i> Branch & Account Settings</div>

                        <div class="form-grid">
                            <div class="rf-group">
                                <label>Assigned Branch</label>
                                <div class="rf-input-wrap">
                                    <i class="fas fa-code-branch rf-icon"></i>
                                    <select name="branch_id">
                                        <option value="">All Branches (Global Access)</option>
                                        <?php if (!empty($branches)): ?>
                                            <?php foreach ($branches as $b): ?>
                                                <option value="<?= $b['id'] ?>" <?= ($edit_data['branch_id'] ?? '') == $b['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($b['name']) ?> (<?= htmlspecialchars($b['code']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Assigned Zone / Router</label>
                                <div class="rf-input-wrap">
                                    <i class="fas fa-router rf-icon"></i>
                                    <select name="router_id">
                                        <option value="">-- Select Zone / Router --</option>
                                        <?php foreach ($company_routers as $cr): ?>
                                            <?php 
                                                $selected = '';
                                                if (!empty($edit_data['router_id']) && $edit_data['router_id'] == $cr['id']) {
                                                    $selected = 'selected';
                                                } elseif (empty($edit_data) && count($company_routers) === 1) {
                                                    $selected = 'selected';
                                                }
                                            ?>
                                            <option value="<?= $cr['id'] ?>" <?= $selected ?>><?= htmlspecialchars($cr['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Account Status</label>
                                <div class="rf-input-wrap">
                                    <i class="fas fa-toggle-on rf-icon"></i>
                                    <select name="status">
                                        <option value="active" <?= ($edit_data['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>✅ Active</option>
                                        <option value="inactive" <?= ($edit_data['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>⛔ Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="rf-actions">
                            <button type="submit" class="btn-save">
                                <i class="fas fa-<?= $edit_data ? 'save' : 'user-plus' ?>"></i>
                                <?= $edit_data ? 'Save Changes' : 'Create Reseller Account' ?>
                            </button>
                            <a href="<?= function_exists('base_url') ? base_url('company/resellers') : 'index.php' ?>" class="btn-cancel-rf">
                                <i class="fas fa-arrow-left"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header-custom">
                <h3 id="modalTitle" style="color: #818cf8;">
                    <i class="fas fa-hand-holding-usd" style="color: #6366f1;"></i> Record Reseller Payment
                </h3>
                <button type="button" class="modal-close-btn" onclick="closeModal()" title="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="paymentForm">
                <input type="hidden" name="reseller_id" id="modal_reseller_id">

                <div class="custom-form-group">
                    <label>Payment Amount (BDT)</label>
                    <input type="number" step="0.01" name="amount" id="modal_amount" class="custom-form-control" required placeholder="0.00">
                    <small id="modal_due_hint" style="color: #94a3b8; font-size: 11px; margin-top: 3px; font-weight: 500;"></small>
                </div>

                <div class="custom-form-group">
                    <label>Payment Method</label>
                    <select name="method" class="custom-form-control">
                        <option value="Cash">Cash</option>
                        <option value="bKash">bKash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                    </select>
                </div>

                <div class="custom-form-group">
                    <label>Notes (Optional)</label>
                    <textarea name="notes" class="custom-form-control" placeholder="Add payment reference or remark..."></textarea>
                </div>

                <div class="custom-modal-footer">
                    <button type="button" onclick="closeModal()" class="login-btn"
                        style="background: rgba(255, 255, 255, 0.05); color: #94a3b8; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; font-weight: 600; height: 42px; padding: 0 20px; cursor: pointer; transition: all 0.2s;">
                        Cancel
                    </button>
                    <button type="submit" class="login-btn" id="btnPaySubmit" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; border: none; border-radius: 10px; font-weight: 700; height: 42px; padding: 0 24px; cursor: pointer; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.25); display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;">
                        <i class="fas fa-check-circle"></i> Save Payment
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Adjustment Modal -->
    <div id="adjustmentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header-custom">
                <h3 id="adjModalTitle" style="color: #f59e0b;">
                    <i class="fas fa-sliders-h" style="color: #f59e0b;"></i> Balance Adjustment
                </h3>
                <button type="button" class="modal-close-btn" onclick="closeAdjModal()" title="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="adjustmentForm">
                <input type="hidden" name="reseller_id" id="adj_reseller_id">

                <div class="custom-form-group">
                    <label>Adjustment Type</label>
                    <select name="type" id="adj_type" class="custom-form-control" onchange="updateAdjHint()">
                        <option value="credit">Credit (Reduce Due)</option>
                        <option value="debit">Debit (Increase Due)</option>
                    </select>
                </div>

                <div class="custom-form-group">
                    <label>Amount (BDT)</label>
                    <input type="number" step="0.01" name="amount" id="adj_amount" class="custom-form-control" required placeholder="0.00">
                    <small id="adj_due_hint" style="color: #94a3b8; font-size: 11px; margin-top: 3px; font-weight: 500;"></small>
                </div>

                <div class="custom-form-group">
                    <label>Note / Reason</label>
                    <textarea name="notes" class="custom-form-control" required placeholder="e.g. Opening Balance Correction, Discount, etc."></textarea>
                </div>

                <div class="custom-modal-footer">
                    <button type="button" onclick="closeAdjModal()" class="login-btn"
                        style="background: rgba(255, 255, 255, 0.05); color: #94a3b8; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; font-weight: 600; height: 42px; padding: 0 20px; cursor: pointer; transition: all 0.2s;">
                        Cancel
                    </button>
                    <button type="submit" class="login-btn" id="btnAdjSubmit" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #ffffff; border: none; border-radius: 10px; font-weight: 700; height: 42px; padding: 0 24px; cursor: pointer; box-shadow: 0 4px 15px rgba(245, 158, 11, 0.25); display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;">
                        <i class="fas fa-sliders-h"></i> Save Adjustment
                    </button>
                </div>
            </form>
        </div>
    </div>
    <script>
        const fetchedData = {};

        async function toggleDetails(resellerId) {
            const row = document.getElementById(`details-${resellerId}`);
            const mainRow = row.previousElementSibling;
            
            if (row.style.display === 'table-row') {
                row.style.display = 'none';
                mainRow.classList.remove('expansion-active');
            } else {
                row.style.display = 'table-row';
                mainRow.classList.add('expansion-active');
                if (!fetchedData[resellerId]) {
                    await fetchResellerDetails(resellerId);
                }
            }
        }

        async function fetchResellerDetails(resellerId) {
            const container = document.getElementById(`container-${resellerId}`);
            try {
                const apiBase = "<?= function_exists('base_url') ? base_url('company/api/') : '../api/' ?>";
                const response = await fetch(`${apiBase}get_reseller_details.php?id=${resellerId}`);
                const result = await response.json();

                if (result.success) {
                    fetchedData[resellerId] = result.data;
                    renderDetails(resellerId);
                } else {
                    container.innerHTML = `<div style="color: #ef4444; text-align: center;">${result.message}</div>`;
                }
            } catch (error) {
                container.innerHTML = `<div style="color: #ef4444; text-align: center;">Error loading data.</div>`;
            }
        }

        function renderDetails(resellerId) {
            const data = fetchedData[resellerId];
            const container = document.getElementById(`container-${resellerId}`);

            const usersHtml = data.users.map(u => `
                <tr class="user-item" data-status="${u.status.toLowerCase()}">
                    <td>${u.username}</td>
                    <td>${u.fullname || '-'}</td>
                    <td>${u.phone || '-'}</td>
                    <td><span class="status-badge ${u.status === 'active' ? 'status-online' : ''}">${u.status}</span></td>
                    <td>${u.expiry_date || '-'}</td>
                </tr>
            `).join('');

            const salesHtml = data.sales_summary.map(s => `
                <tr>
                    <td>${s.profile}</td>
                    <td>BDT ${parseFloat(s.price).toLocaleString()}</td>
                    <td>${s.count}</td>
                </tr>
            `).join('');

            const vouchersHtml = data.voucher_inventory.map(v => `
                <tr>
                    <td>${v.profile_name}</td>
                    <td>BDT ${parseFloat(v.price).toLocaleString()}</td>
                    <td>${v.count}</td>
                </tr>
            `).join('');

    const paymentsHtml = data.payment_history.map(p => `
        <tr>
            <td>${p.payment_date}</td>
            <td>BDT ${parseFloat(p.amount).toLocaleString()}</td>
            <td>${p.payment_method}</td>
            <td>${p.notes || '-'}</td>
            <td>
                <button onclick="deletePayment(${p.id})" style="background:none; border:none; color:#ef4444; cursor:pointer;" title="Delete Payment">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </td>
        </tr>
    `).join('');

    container.innerHTML = `
        <div class="details-grid" style="grid-template-columns: repeat(4, 1fr);">
            <div class="detail-card">
                <h4><i class="fas fa-users"></i> Total Customers</h4>
                <div class="stat">${data.users.length}</div>
            </div>
            <div class="detail-card">
                <h4><i class="fas fa-shopping-cart"></i> Lifetime Sales Counts</h4>
                <div class="stat">${data.sales_summary.reduce((acc, curr) => acc + parseInt(curr.count), 0)}</div>
            </div>
            <div class="detail-card">
                <h4><i class="fas fa-ticket-alt"></i> Available Stock</h4>
                <div class="stat">${data.voucher_inventory.reduce((acc, curr) => acc + parseInt(curr.count), 0)}</div>
            </div>
            <div class="detail-card" style="border-right: none;">
                <h4><i class="fas fa-wallet"></i> Total Payments</h4>
                <div class="stat">BDT ${data.payment_history.reduce((acc, curr) => acc + parseFloat(curr.amount), 0).toLocaleString()}</div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1.2fr 1fr 1fr; gap: 20px;">
            <!-- Column 1: Customers -->
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        <span style="background: rgba(15, 23, 42, 0.5); color: var(--text-muted); border: 1px solid var(--glass-border); padding: 4px 10px; border-radius: 6px; font-size: 11px;">
                            Filtered: <b id="count-total-${resellerId}" style="color: white;">0</b>
                        </span>
                        <span style="background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); padding: 4px 10px; border-radius: 6px; font-size: 11px;">
                            Active: <b id="count-active-${resellerId}" style="color: white;">0</b>
                        </span>
                        <span style="background: rgba(239, 68, 68, 0.1); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.2); padding: 4px 10px; border-radius: 6px; font-size: 11px;">
                            Expired: <b id="count-expired-${resellerId}" style="color: white;">0</b>
                        </span>
                    </div>
                    <div style="display: flex; gap: 5px;">
                        <select id="user-status-${resellerId}" class="search-box" style="max-width: 100px; margin: 0; padding: 4px 8px;" onchange="applyUserFilters(${resellerId})">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="expired">Expired</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <input type="text" id="user-search-${resellerId}" class="search-box" placeholder="Search..." style="max-width: 120px; margin: 0; padding: 4px 8px;" onkeyup="applyUserFilters(${resellerId})">
                    </div>
                </div>
                <div class="inner-table-container" style="max-height: 400px;">
                    <table class="inner-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Status</th>
                                <th>Expiry</th>
                            </tr>
                        </thead>
                        <tbody id="user-list-${resellerId}">
                            ${usersHtml || '<tr><td colspan="3" style="text-align: center;">No customers found.</td></tr>'}
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Column 2: Payment History -->
            <div>
                <h4 style="margin-bottom: 10px;">Payment History</h4>
                <div class="inner-table-container" style="max-height: 400px;">
                    <table class="inner-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${paymentsHtml || '<tr><td colspan="4" style="text-align: center;">No history.</td></tr>'}
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Column 3: Sales & Stock Summary -->
            <div>
                <h4 style="margin-bottom: 10px;">Sales Snapshot</h4>
                <div class="inner-table-container" style="margin-bottom: 20px; border: 1px solid rgba(99, 102, 241, 0.3);">
                    <table class="inner-table">
                        <thead>
                            <tr style="background: rgba(99, 102, 241, 0.1);">
                                <th colspan="2">Revenue Summary</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="color: var(--text-muted);">This Month</td>
                                <td style="text-align: right; font-weight: 700; color: #6366f1;">BDT ${data.seasonal_sales.this_month.toLocaleString()}</td>
                            </tr>
                            <tr>
                                <td style="color: var(--text-muted);">Last Month</td>
                                <td style="text-align: right; font-weight: 700; color: #f59e0b;">BDT ${data.seasonal_sales.last_month.toLocaleString()}</td>
                            </tr>
                            <tr>
                                <td style="color: var(--text-muted);">This Year</td>
                                <td style="text-align: right; font-weight: 700; color: #10b981;">BDT ${data.seasonal_sales.this_year.toLocaleString()}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <h4 style="margin-bottom: 10px;">Voucher Inventory</h4>
                <div class="inner-table-container" style="max-height: 220px;">
                    <table class="inner-table">
                        <thead>
                            <tr>
                                <th>Profile</th>
                                <th>Price</th>
                                <th style="text-align: center;">Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${vouchersHtml || '<tr><td colspan="3" style="text-align: center; padding: 15px; color: var(--text-muted);">No stock available.</td></tr>'}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Full-width Sales Summary by Profile -->
        <div style="margin-top: 24px;">
            <h4 style="margin-bottom: 10px; font-size: 15px; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-chart-bar" style="color: #10b981;"></i> Sales Summary (By Profile)
            </h4>
            <div class="inner-table-container" style="border: 1px solid rgba(16, 185, 129, 0.3);">
                <table class="inner-table">
                    <thead>
                        <tr style="background: rgba(16, 185, 129, 0.08);">
                            <th>Profile</th>
                            <th>Price / Voucher</th>
                            <th style="text-align: center;">Vouchers Sold</th>
                            <th style="text-align: right;">Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${data.sales_summary.length > 0 ? data.sales_summary.map(s => `
                            <tr>
                                <td style="font-weight: 600;">${s.profile}</td>
                                <td>BDT ${parseFloat(s.price).toLocaleString()}</td>
                                <td style="text-align: center;">
                                    <span style="background: rgba(16,185,129,0.15); color: #10b981; padding: 2px 12px; border-radius: 12px; font-weight: 700; font-size: 13px;">${s.count}</span>
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #6366f1;">BDT ${parseFloat(s.total_revenue).toLocaleString()}</td>
                            </tr>
                        `).join('') : '<tr><td colspan="4" style="text-align: center; padding: 20px; color: var(--text-muted);">No sales found.</td></tr>'}
                    </tbody>
                    ${data.sales_summary.length > 0 ? `
                    <tfoot>
                        <tr style="background: rgba(15,23,42,0.5); border-top: 2px solid var(--glass-border);">
                            <td colspan="2" style="font-weight: 700; color: var(--text-muted); padding: 10px;">Grand Total</td>
                            <td style="text-align: center; font-weight: 800; color: #10b981; padding: 10px;">${data.sales_summary.reduce((a, s) => a + parseInt(s.count), 0)} vouchers</td>
                            <td style="text-align: right; font-weight: 800; color: #6366f1; padding: 10px;">BDT ${data.sales_summary.reduce((a, s) => a + parseFloat(s.total_revenue), 0).toLocaleString()}</td>
                        </tr>
                    </tfoot>` : ''}
                </table>
            </div>
        </div>
    `;

    // Initialize counts
    setTimeout(() => applyUserFilters(resellerId), 50);
}
        function applyUserFilters(resellerId) {
            const searchValue = document.getElementById(`user-search-${resellerId}`).value.toLowerCase();
            const statusValue = document.getElementById(`user-status-${resellerId}`).value.toLowerCase();
            const tbody = document.getElementById(`user-list-${resellerId}`);
            const rows = tbody.getElementsByClassName('user-item');

            let filteredTotal = 0;
            let activeCount = 0;
            let expiredCount = 0;

            for (let row of rows) {
                const text = row.textContent.toLowerCase();
                const status = row.getAttribute('data-status');
                
                const matchesSearch = text.includes(searchValue);
                const matchesStatus = statusValue === "" || status === statusValue;
                
                if (matchesSearch && matchesStatus) {
                    row.style.display = '';
                    filteredTotal++;
                    if (status === 'active') activeCount++;
                    if (status === 'expired') expiredCount++;
                } else {
                    row.style.display = 'none';
                }
            }

            document.getElementById(`count-total-${resellerId}`).textContent = filteredTotal;
            document.getElementById(`count-active-${resellerId}`).textContent = activeCount;
            document.getElementById(`count-expired-${resellerId}`).textContent = expiredCount;
        }

        async function deletePayment(paymentId) {
            if (confirm("Are you sure you want to delete this payment? This will revert the paid amount and the reseller's outstanding due will increase.")) {
                const formData = new FormData();
                formData.append('id', paymentId);

                try {
                    const apiBase = "<?= function_exists('base_url') ? base_url('company/api/') : '../api/' ?>";
                    const response = await fetch(apiBase + 'delete_reseller_payment.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        alert('Payment deleted successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + result.message);
                    }
                } catch (error) {
                    alert('An error occurred while deleting the payment.');
                }
            }
        }

        // Payment Logic
        function openPaymentModal(id, username, due) {
            document.getElementById('modal_reseller_id').value = id;
            document.getElementById('modal_amount').value = due;
            document.getElementById('modal_due_hint').innerText = "Current Outstanding Due: BDT " + due.toLocaleString(undefined, {minimumFractionDigits: 2});
            document.getElementById('modalTitle').innerText = "Record Payment for " + username;
            document.getElementById('paymentModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const payForm = document.getElementById('paymentForm');
            if (payForm) {
                payForm.onsubmit = async function(e) {
                    e.preventDefault();
                    const btn = document.getElementById('btnPaySubmit');
                    const originalText = btn.innerText;
                    btn.innerText = "Processing...";
                    btn.disabled = true;

                    const formData = new FormData(this);
                    try {
                        const apiBase = "<?= function_exists('base_url') ? base_url('company/api/') : '../api/' ?>";
                        const response = await fetch(apiBase + 'process_reseller_payment.php', {
                            method: 'POST',
                            body: formData
                        });
                        const result = await response.json();

                        if (result.success) {
                            alert('Payment recorded successfully!');
                            location.reload();
                        } else {
                            alert('Error: ' + result.message);
                        }
                    } catch (error) {
                        alert('An error occurred during payment processing.');
                    } finally {
                        btn.innerText = originalText;
                        btn.disabled = false;
                    }
                };
            }
        });

        window.onclick = function (event) {
            if (event.target == document.getElementById('paymentModal')) closeModal();
            if (event.target == document.getElementById('adjustmentModal')) closeAdjModal();
        }

        // Adjustment Logic
        let currentResellerDue = 0;

        function openAdjustmentModal(id, username, due) {
            currentResellerDue = due;
            document.getElementById('adj_reseller_id').value = id;
            document.getElementById('adj_amount').value = "";
            document.getElementById('adjModalTitle').innerText = "Balance Adjustment for " + username;
            updateAdjHint();
            document.getElementById('adjustmentModal').style.display = 'flex';
        }

        function closeAdjModal() {
            document.getElementById('adjustmentModal').style.display = 'none';
        }

        function updateAdjHint() {
            const type = document.getElementById('adj_type').value;
            const hint = document.getElementById('adj_due_hint');
            hint.innerText = "Current Due: BDT " + currentResellerDue.toLocaleString(undefined, {minimumFractionDigits: 2});
            if (type === 'credit') {
                hint.innerText += " (Will decrease after adjustment)";
            } else {
                hint.innerText += " (Will increase after adjustment)";
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const adjForm = document.getElementById('adjustmentForm');
            if (adjForm) {
                adjForm.onsubmit = async function(e) {
                    e.preventDefault();
                    const btn = document.getElementById('btnAdjSubmit');
                    const originalText = btn.innerText;
                    btn.innerText = "Processing...";
                    btn.disabled = true;

                    const formData = new FormData(this);
                    try {
                        const apiBase = "<?= function_exists('base_url') ? base_url('company/api/') : '../api/' ?>";
                        const response = await fetch(apiBase + 'adjust_reseller_balance.php', {
                            method: 'POST',
                            body: formData
                        });
                        const result = await response.json();

                        if (result.success) {
                            alert('Balance adjusted successfully!');
                            location.reload();
                        } else {
                            alert('Error: ' + result.message);
                        }
                    } catch (error) {
                        alert('An error occurred during adjustment.');
                    } finally {
                        btn.innerText = originalText;
                        btn.disabled = false;
                    }
                };
            }
        });
    </script>
</body>

</html>