<?php
// admin/vpn_customers.php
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

if (!class_exists('Database')) {
    if (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(ROOTPATH . 'includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

$db = Database::getInstance()->getPdo();
$active_page = 'vpn_customers';
$header_title = 'Customer Management';
$header_subtitle = 'View and manage your clients';

$settings_rows = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($header_title) ? htmlspecialchars($header_title) : "VPN Management" ?> | <?= htmlspecialchars($settings['site_name'] ?? 'NUR LAB ISP') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (!empty($settings['favicon_path'])): ?>
        <link rel="icon" type="image/png" href="../<?= htmlspecialchars($settings['favicon_path']) ?>?v=<?= time() ?>">
    <?php endif; ?>
    <style>
        .table-scroll {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
            width: 100% !important;
        }
        .vpn-table-wrap {
            overflow: visible !important;
        }
        @media (max-width: 768px) {
            .vpn-section-header { flex-direction: column; align-items: stretch !important; gap: 10px !important; }
            .vpn-btn-primary { width: 100% !important; justify-content: center !important; }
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
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?= $header_title ?? 'VPN Management' ?></h2>
                <p style="color: var(--text-muted); font-size: 14px;"><?= $header_subtitle ?? '' ?></p>
            </div>
            
            <a href="settings.php?tab=profile" style="margin-left: auto; display: flex; gap: 16px; align-items: center; text-decoration: none; color: inherit; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                <div style="text-align: right;">
                    <p style="font-weight: 600; font-size: 14px;">
                        <?= $_SESSION['admin_username'] ?? 'Super Admin' ?>
                    </p>
                    <p style="color: var(--text-muted); font-size: 12px;">
                        <?= $_SESSION['admin_email'] ?? 'admin@nurlab.isp' ?>
                    </p>
                </div>
                <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(99, 102, 241, 0.1); display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">
                    <i class="fas fa-user-shield" style="color: var(--primary);"></i>
                </div>
            </a>
        </header>
        
        <div style="margin-top: 20px;">
            <?php if (isset($_GET['msg'])): ?>
                <div class="vpn-alert vpn-alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($_GET['msg']) ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="vpn-alert vpn-alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($_GET['error']) ?></span>
                </div>
            <?php endif; ?>

            <div class="vpn-table-wrap">
                <div class="vpn-section-header">
                    <div class="vpn-section-title"><i class="fas fa-users"></i> Customers</div>
                    <button class="vpn-btn vpn-btn-primary" onclick="openModal('addCustomerModal')"><i class="fas fa-user-plus"></i> Add New Client</button>
                </div>
                <div class="table-scroll">
                    <table class="vpn-table" style="width: 100%; min-width: 750px;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Phone</th>
                            <th>Balance</th>
                            <th>Joined</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($customers as $c): ?>
                        <tr>
                            <td><span style="color:var(--text-muted);font-size:12px;">#<?= $c['id'] ?></span></td>
                            <td>
                                <div class="vpn-user-cell">
                                    <div class="vpn-avatar"><?= strtoupper(mb_substr($c['name'] ?? '?', 0, 1)) ?></div>
                                    <div>
                                        <div class="vpn-user-name"><?= htmlspecialchars($c['name'] ?? '') ?></div>
                                        <div class="vpn-user-phone"><?= htmlspecialchars($c['email'] ?? '') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="vpn-pill"><?= htmlspecialchars($c['phone'] ?? 'N/A') ?></span></td>
                            <td><span style="color:#34d399;font-weight:700;font-size:15px;">৳<?= number_format((float)($c['balance'] ?? 0), 2) ?></span></td>
                            <td style="color:var(--text-muted);font-size:13px;"><?= !empty($c['created_at']) ? date('M d, Y', strtotime($c['created_at'])) : 'N/A' ?></td>
                            <td>
                                <div style="display:flex;gap:6px;justify-content:flex-end;">
                                    <a href="vpn_edit_customer.php?id=<?= $c['id'] ?>" class="vpn-btn-icon vpn-btn-blue" title="Edit Profile"><i class="fas fa-user-edit"></i></a>
                                    <a href="vpn_manage_balance.php?id=<?= $c['id'] ?>" class="vpn-btn-icon vpn-btn-green" title="Manage Balance"><i class="fas fa-wallet"></i></a>
                                    <a href="../vpn/api/manage_customer.php?action=delete&id=<?= $c['id'] ?>&redirect=/admin/vpn_customers.php" class="vpn-btn-icon vpn-btn-red" title="Delete" onclick="return confirm('Delete this customer?')"><i class="fas fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($customers)): ?>
                        <tr><td colspan="6">
                            <div class="vpn-empty">
                                <i class="fas fa-users-slash"></i>
                                <p>No customers found</p>
                            </div>
                        </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Add Customer Modal -->
    <div id="addCustomerModal" class="vpn-modal">
        <div class="vpn-modal-box">
            <div class="vpn-modal-header">
                <div class="vpn-modal-title"><i class="fas fa-user-plus"></i> Add New Client</div>
                <button class="vpn-modal-close" onclick="closeModal('addCustomerModal')">&times;</button>
            </div>
            <form action="../vpn/api/manage_customer.php?action=add" method="POST">
                <input type="hidden" name="redirect" value="../../admin/vpn_customers.php">
                <div class="vpn-input-group" style="margin-bottom:16px;">
                    <label class="vpn-label">Full Name</label>
                    <input type="text" name="name" class="vpn-input" placeholder="e.g. Rahim Uddin" required>
                </div>
                <div class="vpn-input-group" style="margin-bottom:16px;">
                    <label class="vpn-label">Phone Number</label>
                    <input type="text" name="phone" class="vpn-input" placeholder="017xxxxxxxx" required>
                </div>
                <div class="vpn-input-group" style="margin-bottom:16px;">
                    <label class="vpn-label">Email (Login Username)</label>
                    <input type="email" name="email" class="vpn-input" placeholder="user@example.com">
                </div>
                <div class="vpn-input-group" style="margin-bottom:24px;">
                    <label class="vpn-label">Address</label>
                    <textarea name="address" class="vpn-input" style="height:80px;resize:vertical;" placeholder="Customer location..."></textarea>
                </div>
                <div class="vpn-modal-footer">
                    <button type="submit" class="vpn-btn vpn-btn-primary" style="flex:1;justify-content:center;"><i class="fas fa-save"></i> Save Client</button>
                    <button type="button" class="vpn-btn vpn-btn-outline" onclick="closeModal('addCustomerModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        // Instant Navigation Switch for VPN Customers Page Links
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
