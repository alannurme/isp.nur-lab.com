<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
} elseif (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
}

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../../index.php");
    }
    exit;
}

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (!class_exists('CSRF')) {
    if (file_exists($project_root . 'includes/csrf.php')) {
        require_once $project_root . 'includes/csrf.php';
    } elseif (file_exists($project_root . 'backup/includes/csrf.php')) {
        require_once $project_root . 'backup/includes/csrf.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

// Create table if not exists
try {
    $db->exec("CREATE TABLE IF NOT EXISTS role_permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INT NOT NULL,
        role VARCHAR(50) NOT NULL,
        permission_key VARCHAR(100) NOT NULL,
        allowed TINYINT(1) DEFAULT 0,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        UNIQUE KEY uq_role_perm (company_id, role, permission_key)
    )");
} catch (Exception $e) {}

// Create custom_roles table if not exists
try {
    $db->exec("CREATE TABLE IF NOT EXISTS custom_roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INT NOT NULL,
        role_key VARCHAR(50) NOT NULL,
        role_name VARCHAR(100) NOT NULL,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        UNIQUE KEY uq_company_role (company_id, role_key)
    )");
} catch (Exception $e) {}

$success_msg = $_SESSION['success'] ?? "";
unset($_SESSION['success']);
$error_msg = $_SESSION['error'] ?? "";
unset($_SESSION['error']);

// Ensure default roles are inserted
try {
    $check_defaults = $db->fetchOne("SELECT count(*) as count FROM custom_roles WHERE company_id = ?", [$company_id]);
    if ((int)$check_defaults['count'] === 0) {
        $db->exec("INSERT INTO custom_roles (company_id, role_key, role_name) VALUES (?, 'branch_admin', 'Branch Admin')", [$company_id]);
        $db->exec("INSERT INTO custom_roles (company_id, role_key, role_name) VALUES (?, 'manager', 'Manager')", [$company_id]);
        $db->exec("INSERT INTO custom_roles (company_id, role_key, role_name) VALUES (?, 'staff', 'Staff / Technician')", [$company_id]);
    } else {
        $check_ba = $db->fetchOne("SELECT count(*) as count FROM custom_roles WHERE company_id = ? AND role_key = 'branch_admin'", [$company_id]);
        if ((int)$check_ba['count'] === 0) {
            $db->exec("INSERT INTO custom_roles (company_id, role_key, role_name) VALUES (?, 'branch_admin', 'Branch Admin')", [$company_id]);
        }
    }
} catch (Exception $e) {}

$categories = [
    'core' => [
        'title' => 'Core & Overview',
        'icon' => 'fa-tachometer-alt',
        'color' => '#6366f1',
        'modules' => [
            'dashboard' => ['title' => 'Dashboard Overview', 'desc' => 'Access main dashboard, status widgets & system summary', 'icon' => 'fa-home'],
            'branch_switch' => ['title' => 'Branch Switcher', 'desc' => 'Allow switching branches from top header dropdown selector', 'icon' => 'fa-code-branch'],
        ]
    ],
    'settings' => [
        'title' => 'System & Settings',
        'icon' => 'fa-cogs',
        'color' => '#8b5cf6',
        'modules' => [
            'settings' => ['title' => 'General Settings', 'desc' => 'Company profile, general settings, and operational options', 'icon' => 'fa-cog'],
            'appearance' => ['title' => 'Appearance & Theme', 'desc' => 'Panel theme colors, dark/light modes & branding', 'icon' => 'fa-paint-brush'],
            'users_manage' => ['title' => 'System Users Management', 'desc' => 'Add, edit, assign roles & manage system users', 'icon' => 'fa-users-cog'],
            'payment_gateways' => ['title' => 'Payment Gateways', 'desc' => 'Configure online payment gateways & manual payment methods', 'icon' => 'fa-credit-card'],
            'pwa_settings' => ['title' => 'PWA Settings', 'desc' => 'Progressive Web App installation & app settings', 'icon' => 'fa-mobile-alt'],
            'subscription' => ['title' => 'Subscription & Settlements', 'desc' => 'Company cloud subscription plan, invoices & payouts', 'icon' => 'fa-file-invoice-dollar'],
        ]
    ],
    'network' => [
        'title' => 'Network Infrastructure & Devices',
        'icon' => 'fa-network-wired',
        'color' => '#3b82f6',
        'modules' => [
            'routers' => ['title' => 'Routers & Branches', 'desc' => 'Router connections, API parameters & 1:1 branch mapping', 'icon' => 'fa-server'],
            'mikrotik' => ['title' => 'MikroTik Manager', 'desc' => 'Router configs, ARP, Bridge, DHCP, DNS, IP Pools, Routes', 'icon' => 'fa-network-wired'],
            'mikrotik_terminal' => ['title' => 'MikroTik Web Terminal', 'desc' => 'Interactive web terminal execution on connected MikroTik routers', 'icon' => 'fa-terminal'],
            'hotspot' => ['title' => 'Hotspot Manager', 'desc' => 'Active hotspot users, profiles, bindings, templates, hosts, cookies', 'icon' => 'fa-wifi'],
            'pppoe' => ['title' => 'PPPoE Manager', 'desc' => 'Active PPPoE secrets, secrets list, user profiles', 'icon' => 'fa-ethernet'],
            'olt' => ['title' => 'OLT Manager', 'desc' => 'OLT configurations, ONU lists, optical power readings & status', 'icon' => 'fa-satellite-dish'],
            'network_diagram' => ['title' => 'Network Diagram', 'desc' => 'View network architecture layout, node topology & link status', 'icon' => 'fa-project-diagram'],
            'vpn' => ['title' => 'VPN Tunnels', 'desc' => 'Order VPN ports, Wallet topup, Manage active VPN connections', 'icon' => 'fa-shield-alt'],
        ]
    ],
    'customers' => [
        'title' => 'Customers & Resellers',
        'icon' => 'fa-users',
        'color' => '#10b981',
        'modules' => [
            'customers' => ['title' => 'Customer List & Profiles', 'desc' => 'View subscriber list, profiles, connections & details', 'icon' => 'fa-users'],
            'customer_add_edit' => ['title' => 'Add & Edit Customers', 'desc' => 'Create new customers, change packages, modify credentials', 'icon' => 'fa-user-edit'],
            'customer_recharge' => ['title' => 'Recharge Customer Accounts', 'desc' => 'Perform account recharges, renew validity & collect payments', 'icon' => 'fa-bolt'],
            'customer_delete' => ['title' => 'Delete / Ban Customers', 'desc' => 'Delete subscriber accounts, disable lines or ban users', 'icon' => 'fa-user-slash'],
            'resellers' => ['title' => 'Resellers Manager', 'desc' => 'Reseller accounts list, reseller billing & credit allocations', 'icon' => 'fa-store'],
            'buy_services' => ['title' => 'Buy Services', 'desc' => 'Purchase additional cloud services, addons & packages', 'icon' => 'fa-shopping-bag'],
        ]
    ],
    'vouchers' => [
        'title' => 'Vouchers, Recharge & SMS',
        'icon' => 'fa-ticket-alt',
        'color' => '#f59e0b',
        'modules' => [
            'vouchers' => ['title' => 'Vouchers Generator & Stock', 'desc' => 'Batch voucher generator, card template editor, stock inventory, print', 'icon' => 'fa-ticket-alt'],
            'admin_recharge' => ['title' => 'Admin Instant Recharge', 'desc' => 'Direct admin quick recharge tool for users & customers', 'icon' => 'fa-charging-station'],
            'recharge_history' => ['title' => 'Recharge History & Audit', 'desc' => 'Complete log of all customer recharges, payments & voucher uses', 'icon' => 'fa-history'],
            'sms' => ['title' => 'SMS Manager', 'desc' => 'SMS Gateway credits, manual SMS sending, logs & automated SMS alerts', 'icon' => 'fa-sms'],
        ]
    ],
    'finance' => [
        'title' => 'Billing, Accounts & Reports',
        'icon' => 'fa-chart-pie',
        'color' => '#ec4899',
        'modules' => [
            'billing' => ['title' => 'Billing & Accounts', 'desc' => 'Daily expenses, custom earnings, payment history & billing config', 'icon' => 'fa-file-invoice-dollar'],
            'reports' => ['title' => 'Reports & Analytics', 'desc' => 'Income breakdown reports, sales analytics, collection logs', 'icon' => 'fa-chart-pie'],
            'ip_logs' => ['title' => 'IP History (Legal)', 'desc' => 'Legal NAT IP logging history for BTRC / regulatory compliance', 'icon' => 'fa-history'],
        ]
    ],
    'operations' => [
        'title' => 'Staff, Operations & Tools',
        'icon' => 'fa-briefcase',
        'color' => '#06b6d4',
        'modules' => [
            'staff' => ['title' => 'Staff & Payroll', 'desc' => 'Employee database, designations, salary disbursements & attendance', 'icon' => 'fa-users-cog'],
            'inventory' => ['title' => 'Inventory Management', 'desc' => 'Stock products, categories, sales to clients & equipment reports', 'icon' => 'fa-boxes'],
            'tools' => ['title' => 'Tools & Calculators', 'desc' => 'Subnet calculators, fiber loss, optical calculators & MikroTik rule generator', 'icon' => 'fa-tools'],
            'support' => ['title' => 'Support & Complaints', 'desc' => 'Support tickets, client complaints, line issue troubleshooting', 'icon' => 'fa-headset'],
            'announcement' => ['title' => 'Announcements', 'desc' => 'Create broadcast announcements, popups & notifications', 'icon' => 'fa-bullhorn'],
            'documents' => ['title' => 'Documents & Files', 'desc' => 'Upload and manage internal documents, agreements & technical notes', 'icon' => 'fa-folder-open'],
            'portal_links' => ['title' => 'Portal Links', 'desc' => 'Quick external portal links and web shortcuts', 'icon' => 'fa-link'],
        ]
    ]
];

// Collect all module keys across categories
$all_module_keys = [];
foreach ($categories as $cat) {
    foreach ($cat['modules'] as $mod_key => $mod_info) {
        $all_module_keys[] = $mod_key;
    }
}

// Handle POST actions (Add Role, Delete Role, Save Permissions)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (class_exists('CSRF')) {
        CSRF::verifyPost();
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'add_role') {
        $role_name = trim($_POST['role_name'] ?? '');
        $role_key = preg_replace('/[^a-z0-9_]/', '', strtolower(str_replace(' ', '_', $role_name)));

        if (empty($role_name) || empty($role_key)) {
            $error_msg = "Invalid role name.";
        } elseif (in_array($role_key, ['company_admin', 'reseller', 'customer'])) {
            $error_msg = "This role name is reserved by the system.";
        } else {
            try {
                $db->exec("INSERT INTO custom_roles (company_id, role_key, role_name) VALUES (?, ?, ?)", [$company_id, $role_key, $role_name]);
                $_SESSION['success'] = "Role '$role_name' added successfully!";
                header("Location: " . (function_exists('base_url') ? base_url('company/settings/roles?role=' . $role_key) : "roles.php?role=" . $role_key));
                exit;
            } catch (Exception $e) {
                $error_msg = "Role already exists or error occurred: " . $e->getMessage();
            }
        }
    } elseif ($action === 'delete_role') {
        $role_key_to_delete = $_POST['role_key'] ?? '';
        if (in_array($role_key_to_delete, ['manager', 'staff', 'branch_admin'])) {
            $error_msg = "Default system roles cannot be deleted.";
        } else {
            try {
                // Check if any user currently has this role
                $user_chk = $db->fetchOne("SELECT count(*) as count FROM users WHERE company_id = ? AND role = ?", [$company_id, $role_key_to_delete]);
                if ((int)$user_chk['count'] > 0) {
                    $error_msg = "Cannot delete role. There are " . $user_chk['count'] . " users assigned to this role.";
                } else {
                    $db->exec("DELETE FROM custom_roles WHERE company_id = ? AND role_key = ?", [$company_id, $role_key_to_delete]);
                    $db->exec("DELETE FROM role_permissions WHERE company_id = ? AND role = ?", [$company_id, $role_key_to_delete]);
                    $_SESSION['success'] = "Role deleted successfully!";
                    header("Location: " . (function_exists('base_url') ? base_url('company/settings/roles') : "roles.php"));
                    exit;
                }
            } catch (Exception $e) {
                $error_msg = "Error deleting role: " . $e->getMessage();
            }
        }
    } else {
        // Default Save Permissions Action
        $role_to_save = $_POST['role'] ?? 'manager';
        $posted_perms = $_POST['perms'] ?? [];

        try {
            // Clear old permissions
            $db->exec("DELETE FROM role_permissions WHERE company_id = ? AND role = ?", [$company_id, $role_to_save]);

            // Insert new permissions
            foreach ($all_module_keys as $key) {
                $allowed = isset($posted_perms[$key]) ? 1 : 0;
                $db->exec(
                    "INSERT INTO role_permissions (company_id, role, permission_key, allowed) VALUES (?, ?, ?, ?)",
                    [$company_id, $role_to_save, $key, $allowed]
                );
            }
            $_SESSION['success'] = "Permissions updated successfully!";
            header("Location: " . (function_exists('base_url') ? base_url('company/settings/roles?role=' . $role_to_save) : "roles.php?role=" . $role_to_save));
            exit;
        } catch (Exception $e) {
            $error_msg = "Error updating permissions: " . $e->getMessage();
        }
    }
}

// Fetch all custom roles
$roles_raw = $db->fetchAll("SELECT role_key, role_name FROM custom_roles WHERE company_id = ? ORDER BY id ASC", [$company_id]);
$roles = [];
foreach ($roles_raw as $r) {
    $roles[$r['role_key']] = $r['role_name'];
}

$selected_role = $_GET['role'] ?? 'manager';
if (!array_key_exists($selected_role, $roles)) {
    $selected_role = !empty($roles) ? array_key_first($roles) : 'manager';
}

// Fetch current permissions
$current_perms = [];
$perms_rows = $db->fetchAll("SELECT permission_key, allowed FROM role_permissions WHERE company_id = ? AND role = ?", [$company_id, $selected_role]);
foreach ($perms_rows as $row) {
    $current_perms[$row['permission_key']] = (bool)$row['allowed'];
}

// If no permissions exist, load defaults
if (empty($perms_rows)) {
    $defaults = [
        'branch_admin' => [
            'dashboard' => true, 'branch_switch' => false, 'settings' => false, 'appearance' => false,
            'users_manage' => false, 'payment_gateways' => false, 'pwa_settings' => false, 'subscription' => false,
            'routers' => true, 'mikrotik' => true, 'mikrotik_terminal' => false, 'hotspot' => true, 'pppoe' => true,
            'olt' => true, 'network_diagram' => true, 'vpn' => false, 'buy_services' => false,
            'customers' => true, 'customer_add_edit' => true, 'customer_recharge' => true, 'customer_delete' => false,
            'resellers' => true, 'vouchers' => true, 'admin_recharge' => true, 'recharge_history' => true,
            'sms' => true, 'billing' => true, 'reports' => true, 'ip_logs' => true,
            'staff' => true, 'inventory' => true, 'tools' => true, 'support' => true,
            'announcement' => true, 'documents' => true, 'portal_links' => true
        ],
        'manager' => [
            'dashboard' => true, 'branch_switch' => true, 'settings' => false, 'appearance' => false,
            'users_manage' => false, 'payment_gateways' => false, 'pwa_settings' => false, 'subscription' => false,
            'routers' => true, 'mikrotik' => true, 'mikrotik_terminal' => false, 'hotspot' => true, 'pppoe' => true,
            'olt' => true, 'network_diagram' => true, 'vpn' => true, 'buy_services' => true,
            'customers' => true, 'customer_add_edit' => true, 'customer_recharge' => true, 'customer_delete' => false,
            'resellers' => true, 'vouchers' => true, 'admin_recharge' => true, 'recharge_history' => true,
            'sms' => true, 'billing' => false, 'reports' => true, 'ip_logs' => true,
            'staff' => false, 'inventory' => true, 'tools' => true, 'support' => true,
            'announcement' => true, 'documents' => true, 'portal_links' => true
        ],
        'staff' => [
            'dashboard' => true, 'branch_switch' => false, 'settings' => false, 'appearance' => false,
            'users_manage' => false, 'payment_gateways' => false, 'pwa_settings' => false, 'subscription' => false,
            'routers' => false, 'mikrotik' => false, 'mikrotik_terminal' => false, 'hotspot' => true, 'pppoe' => true,
            'olt' => false, 'network_diagram' => true, 'vpn' => false, 'buy_services' => false,
            'customers' => true, 'customer_add_edit' => false, 'customer_recharge' => true, 'customer_delete' => false,
            'resellers' => false, 'vouchers' => true, 'admin_recharge' => true, 'recharge_history' => true,
            'sms' => true, 'billing' => false, 'reports' => false, 'ip_logs' => false,
            'staff' => false, 'inventory' => true, 'tools' => true, 'support' => true,
            'announcement' => true, 'documents' => true, 'portal_links' => true
        ]
    ];
    $current_perms = $defaults[$selected_role] ?? [];
}

$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings_site = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings_site ? $settings_site['setting_value'] : 'NUR LAB ISP';

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Role Permissions | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/favicon.php')) {
        include __DIR__ . '/../../../includes/favicon.php';
    }
    ?>
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        /* ── Filter Buttons ── */
        .filter-btn {
            padding: 10px 20px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-muted);
            background: rgba(15, 23, 42, 0.4);
            border: 1px solid rgba(255,255,255,0.08);
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        .filter-btn.active,
        .filter-btn:hover {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white !important;
            border-color: #6366f1;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        /* ── Glass Wrapper ── */
        .glass-panel-wrapper {
            background: rgba(30, 41, 59, 0.45) !important;
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            margin-bottom: 24px;
            padding: 30px;
        }

        /* ── Category Sections ── */
        .category-section {
            margin-bottom: 30px;
            background: rgba(15, 23, 42, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 18px;
            padding: 20px;
        }

        .category-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            flex-wrap: wrap;
            gap: 10px;
        }

        .category-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
            font-weight: 800;
            color: #ffffff;
        }

        .category-title i {
            font-size: 16px;
        }
        
        .perm-list {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }

        @media (min-width: 768px) {
            .perm-list {
                grid-template-columns: 1fr 1fr;
                gap: 16px;
            }
        }

        .perm-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255, 255, 255, 0.015);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 16px;
            padding: 16px 20px;
            transition: all 0.25s ease;
            cursor: pointer;
            user-select: none;
        }
        .perm-item:hover {
            background: rgba(99, 102, 241, 0.06);
            border-color: rgba(99, 102, 241, 0.4);
            transform: translateY(-2px);
        }
        .perm-info {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .perm-module-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.03);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: #818cf8;
            border: 1px solid rgba(255,255,255,0.06);
            transition: all 0.3s ease;
        }
        .perm-item:hover .perm-module-icon {
            background: rgba(99, 102, 241, 0.15);
            color: #c7d2fe;
            border-color: rgba(99,102,241,0.25);
        }
        .perm-info h4 {
            font-size: 15px;
            font-weight: 700;
            color: white;
            margin: 0 0 4px 0;
        }
        .perm-info p {
            font-size: 11px;
            color: var(--text-muted);
            margin: 0;
            max-width: 250px;
            line-height: 1.4;
        }

        /* Switch Toggles */
        .switch {
            position: relative;
            display: inline-block;
            width: 46px;
            height: 24px;
            pointer-events: none; /* Let the row handle click */
        }
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #374151;
            transition: .25s ease;
            border-radius: 34px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .25s ease;
            border-radius: 50%;
        }
        input:checked + .slider {
            background-color: #4f46e5;
            box-shadow: 0 0 8px rgba(99, 102, 241, 0.4);
        }
        input:checked + .slider:before {
            transform: translateX(22px);
        }

        .alert-toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            padding: 16px 24px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 11000;
            animation: slideInToast 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            border: 1px solid rgba(255,255,255,0.08);
            backdrop-filter: blur(10px);
        }

        @keyframes slideInToast {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .toast-success { background: rgba(16, 185, 129, 0.95); color: white; }
        .toast-error { background: rgba(239, 68, 68, 0.95); color: white; }

        /* Search input */
        .search-container {
            position: relative;
            margin-bottom: 25px;
        }
        .search-container i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 14px;
        }
        .search-container input {
            padding-left: 40px !important;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(8px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5);
            animation: modalSlide 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
        }

        .form-control {
            width: 100%;
            background: rgba(15, 23, 42, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 10px 14px;
            color: white;
            outline: none;
            font-size: 14px;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        .form-control:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.25);
            background: rgba(15, 23, 42, 0.6);
        }

        .btn-add {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .glass-panel-wrapper {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
        }
        .category-section {
            background: #f8fafc !important;
            border: 1px solid rgba(0, 0, 0, 0.06) !important;
        }
        .category-title {
            color: #0f172a !important;
        }
        .form-control {
            background: #f8fafc !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        .perm-item {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.06) !important;
        }
        .perm-item:hover {
            background: rgba(99, 102, 241, 0.03) !important;
            border-color: var(--primary) !important;
        }
        .perm-info h4 {
            color: #0f172a !important;
        }
        .perm-info p {
            color: #475569 !important;
        }
        .slider {
            background-color: #cbd5e1 !important;
        }
        input:checked + .slider {
            background-color: var(--primary) !important;
        }
        .perm-module-icon {
            background: rgba(0, 0, 0, 0.02);
            color: #4f46e5;
            border: 1px solid rgba(0,0,0,0.06);
        }
        .perm-item:hover .perm-module-icon {
            background: rgba(99, 102, 241, 0.1);
            color: #3730a3;
        }
        .modal-content {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            color: #0f172a !important;
        }
        <?php else: ?>
        .glass-panel-wrapper {
            background: rgba(30, 41, 59, 0.45) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
        }
        .perm-info h4 {
            color: #ffffff !important;
        }
        <?php endif; ?>
    </style>
</head>
<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (!file_exists($side_file)) {
        $side_file = $project_root . 'backup/company/includes/sidebar.php';
    }
    if (!file_exists($side_file)) {
        $side_file = __DIR__ . '/../../includes/sidebar.php';
    }
    if (file_exists($side_file)) {
        include $side_file;
    }
    ?>

    <main class="main-content">
        <!-- Header -->
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; gap: 20px; flex-wrap: wrap;">
            <div>
                <h2 style="font-size: 26px; font-weight: 800; margin: 0; letter-spacing: -0.5px;">Role & Staff Permissions</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin: 5px 0 0 0;">Define granular module access control rules for employee roles, managers, branch admins, and technical staff.</p>
            </div>
        </header>

        <div class="glass-panel-wrapper" style="max-width: 1000px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 20px;">
                <div style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
                    <div style="display:flex; flex-direction:column; gap:6px; width: 230px;">
                        <label style="font-size:12px; font-weight:700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Select User Role</label>
                        <select class="form-control" onchange="location.href='<?= base_url('company/settings/roles?role=') ?>'+this.value" style="border-radius:10px; height:42px; background: rgba(15, 23, 42, 0.4); color: white;">
                            <?php foreach ($roles as $val => $name): ?>
                                <option value="<?= $val ?>" <?= $selected_role === $val ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="button" class="filter-btn active" onclick="showModal('addRoleModal')" style="height: 42px;">
                        <i class="fas fa-plus"></i> Add Custom Role
                    </button>

                    <?php if (!in_array($selected_role, ['manager', 'staff', 'branch_admin'])): ?>
                        <button type="button" class="filter-btn" onclick="confirmDeleteRole('<?= htmlspecialchars($selected_role) ?>', '<?= htmlspecialchars($roles[$selected_role] ?? '') ?>')" style="height: 42px; background: rgba(239,68,68,0.1); border-color: rgba(239,68,68,0.25); color: #f87171;">
                            <i class="fas fa-trash"></i> Delete Role
                        </button>
                    <?php endif; ?>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="button" class="filter-btn" onclick="toggleAllPerms(true)" style="background: rgba(16, 185, 129, 0.1); border-color: rgba(16, 185, 129, 0.2); color: #34d399;">
                        <i class="fas fa-check-double"></i> Select All
                    </button>
                    <button type="button" class="filter-btn" onclick="toggleAllPerms(false)" style="background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.2); color: #f87171;">
                        <i class="fas fa-times-circle"></i> Clear All
                    </button>
                </div>
            </div>

            <!-- Search Filter -->
            <div class="search-container">
                <i class="fas fa-search"></i>
                <input type="text" id="module-search" class="form-control" placeholder="Search permissions by name, feature, or description...">
            </div>

            <form action="<?= base_url('company/settings/roles') ?>" method="POST">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <input type="hidden" name="role" value="<?= htmlspecialchars($selected_role) ?>">

                <div id="perm-list-container">
                    <?php foreach ($categories as $cat_key => $cat_data): ?>
                        <div class="category-section" data-category="<?= $cat_key ?>">
                            <div class="category-header">
                                <div class="category-title">
                                    <i class="fas <?= $cat_data['icon'] ?>" style="color: <?= $cat_data['color'] ?>;"></i>
                                    <span><?= htmlspecialchars($cat_data['title']) ?></span>
                                    <span style="font-size: 11px; padding: 2px 8px; border-radius: 20px; background: rgba(255,255,255,0.06); color: var(--text-muted); font-weight: 600;">
                                        <?= count($cat_data['modules']) ?> permissions
                                    </span>
                                </div>
                                <div style="display: flex; gap: 8px;">
                                    <button type="button" class="filter-btn" onclick="toggleCategoryPerms('<?= $cat_key ?>', true)" style="font-size: 12px; padding: 4px 10px; height: 30px;">
                                        Select Category
                                    </button>
                                    <button type="button" class="filter-btn" onclick="toggleCategoryPerms('<?= $cat_key ?>', false)" style="font-size: 12px; padding: 4px 10px; height: 30px;">
                                        Clear
                                    </button>
                                </div>
                            </div>
                            <div class="perm-list">
                                <?php foreach ($cat_data['modules'] as $key => $info): ?>
                                    <div class="perm-item" onclick="toggleRowCheckbox(this)">
                                        <div class="perm-info">
                                            <div class="perm-module-icon" style="color: <?= $cat_data['color'] ?>;">
                                                <i class="fas <?= $info['icon'] ?>"></i>
                                            </div>
                                            <div>
                                                <h4 class="perm-module-title"><?= htmlspecialchars($info['title']) ?></h4>
                                                <p class="perm-module-desc"><?= htmlspecialchars($info['desc']) ?></p>
                                            </div>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" class="perm-checkbox" data-cat="<?= $cat_key ?>" name="perms[<?= $key ?>]" value="1" <?= ($current_perms[$key] ?? false) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="margin-top: 40px; display:flex; justify-content:flex-end;">
                    <button type="submit" class="filter-btn active" style="height:46px; border:none; cursor:pointer; padding:0 35px; font-weight:800; font-size:15px;">
                        <i class="fas fa-save"></i> Save Permissions
                    </button>
                </div>
            </form>
        </div>
    </main>

    <!-- Add Role Modal -->
    <div id="addRoleModal" class="modal">
        <div class="modal-content" style="max-width: 400px;">
            <h3 style="margin-top: 0; margin-bottom: 20px; font-weight: 800; font-size: 18px; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-user-shield" style="color: #6366f1;"></i> Add Custom Role
            </h3>
            <form action="<?= base_url('company/settings/roles') ?>" method="POST">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <input type="hidden" name="action" value="add_role">
                <div class="form-group">
                    <label>Role Name</label>
                    <input type="text" name="role_name" class="form-control" placeholder="e.g. Support Agent, Accountant" required autocomplete="off">
                </div>
                <div style="display: flex; gap: 10px; margin-top: 25px;">
                    <button type="submit" class="btn-add" style="flex: 1; justify-content: center; margin: 0;">Add Role</button>
                    <button type="button" class="btn-add" onclick="hideModal('addRoleModal')"
                        style="flex: 1; justify-content: center; margin: 0; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notifications -->
    <?php if ($success_msg): ?>
        <div class="alert-toast toast-success" id="success-toast">
            <i class="fas fa-check-circle" style="font-size: 18px;"></i>
            <span><?= htmlspecialchars($success_msg) ?></span>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert-toast toast-error" id="error-toast">
            <i class="fas fa-exclamation-circle" style="font-size: 18px;"></i>
            <span><?= htmlspecialchars($error_msg) ?></span>
        </div>
    <?php endif; ?>

    <script>
        function showModal(id) {
            document.getElementById(id).style.display = 'flex';
        }
        function hideModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        // Toggle the checkbox inside the clicked row
        function toggleRowCheckbox(rowElement) {
            const checkbox = rowElement.querySelector('.perm-checkbox');
            if (checkbox) {
                checkbox.checked = !checkbox.checked;
            }
        }

        // Toggle all check boxes
        function toggleAllPerms(status) {
            const checkboxes = document.querySelectorAll('.perm-checkbox');
            checkboxes.forEach(chk => {
                chk.checked = status;
            });
        }

        // Toggle per category
        function toggleCategoryPerms(categoryKey, status) {
            const checkboxes = document.querySelectorAll(`.perm-checkbox[data-cat="${categoryKey}"]`);
            checkboxes.forEach(chk => {
                chk.checked = status;
            });
        }

        function confirmDeleteRole(roleKey, roleName) {
            if (confirm(`Are you sure you want to delete the role "${roleName}"? This will delete all permissions mapped to it.`)) {
                const form = document.createElement('form');
                form.action = '<?= base_url('company/settings/roles') ?>';
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_role">
                    <input type="hidden" name="role_key" value="${roleKey}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Auto hide toast notifications
        setTimeout(() => {
            const sToast = document.getElementById('success-toast');
            const eToast = document.getElementById('error-toast');
            if (sToast) sToast.style.display = 'none';
            if (eToast) eToast.style.display = 'none';
        }, 4000);

        // Real-time search/filter for permissions list
        const searchInput = document.getElementById('module-search');
        const permItems = document.querySelectorAll('.perm-item');
        const catSections = document.querySelectorAll('.category-section');

        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();

            catSections.forEach(section => {
                let hasVisibleChild = false;
                const items = section.querySelectorAll('.perm-item');
                
                items.forEach(item => {
                    const title = item.querySelector('.perm-module-title').textContent.toLowerCase();
                    const desc = item.querySelector('.perm-module-desc').textContent.toLowerCase();

                    if (title.includes(query) || desc.includes(query)) {
                        item.style.display = '';
                        hasVisibleChild = true;
                    } else {
                        item.style.display = 'none';
                    }
                });

                if (hasVisibleChild) {
                    section.style.display = '';
                } else {
                    section.style.display = 'none';
                }
            });
        });

        window.onclick = function (event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>