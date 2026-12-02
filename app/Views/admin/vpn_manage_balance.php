<?php
// admin/vpn_manage_balance.php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    } elseif (file_exists(ROOTPATH . 'includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

$db = Database::getInstance()->getPdo();
$active_page = 'vpn_customers';
$header_title = 'Manage Wallet';
$header_subtitle = 'Add or deduct balance & view transactions';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if (!isset($_SESSION['admin_logged_in'])) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
    }
    exit;
}

$settings_rows = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($header_title) ? htmlspecialchars($header_title) : "VPN Management" ?> | <?= htmlspecialchars($settings['site_name'] ?? 'NUR LAB ISP') ?></title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css?v=2.0') : '../assets/css/dashboard.css?v=2.0' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/vpn-panel.css') : '../assets/css/vpn-panel.css' ?>">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (!empty($settings['favicon_path'])): ?>
        <link rel="icon" type="image/png" href="<?= function_exists('base_url') ? base_url($settings['favicon_path']) : '../' . htmlspecialchars($settings['favicon_path']) ?>?v=<?= time() ?>">
    <?php endif; ?>
</head>
<body>
    <?php 
    $admin_sidebar_file = APPPATH . 'Views/admin/includes/sidebar.php';
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    } elseif (file_exists(__DIR__ . '/includes/sidebar.php')) {
        include __DIR__ . '/includes/sidebar.php';
    }
    ?>
    <main class="main-content">
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?= $header_title ?? 'VPN Management' ?></h2>
                <p style="color: var(--text-muted); font-size: 14px;"><?= $header_subtitle ?? '' ?></p>
            </div>
            
            <a href="<?= function_exists('base_url') ? base_url('admin/settings') : 'settings.php?tab=profile' ?>" style="margin-left: auto; display: flex; gap: 16px; align-items: center; text-decoration: none; color: inherit; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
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
<?php
$msg   = $_GET['msg']   ?? '';
$error = $_GET['error'] ?? '';

if ($msg): ?>
<div class="vpn-alert vpn-alert-success">
    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="vpn-alert vpn-alert-danger">
    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<?php
$id = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM vpn_customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    echo "<div class='vpn-alert vpn-alert-danger'><i class='fas fa-exclamation-circle'></i> Customer not found.</div>";
} else {
    // Load transactions
    $txn_stmt = $db->prepare("SELECT * FROM vpn_wallet_transactions WHERE customer_id = ? ORDER BY created_at DESC LIMIT 30");
    $txn_stmt->execute([$id]);
    $transactions = $txn_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Customer info card -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;" class="vpn-stats-grid">
    <div class="vpn-stat-card" style="grid-column:span 1;">
        <div class="vpn-avatar" style="width:52px;height:52px;font-size:20px;"><?= strtoupper(mb_substr($customer['name']??'?',0,1)) ?></div>
        <div class="vpn-stat-info">
            <div class="vpn-stat-label">Customer</div>
            <div class="vpn-user-name" style="font-size:18px;"><?= htmlspecialchars($customer['name']) ?></div>
            <div class="vpn-user-phone"><?= htmlspecialchars($customer['phone']??'') ?></div>
        </div>
    </div>
    <div class="vpn-stat-card">
        <div class="vpn-stat-icon green"><i class="fas fa-wallet"></i></div>
        <div class="vpn-stat-info">
            <div class="vpn-stat-label">Current Balance</div>
            <div class="vpn-stat-value" style="color:#34d399;">৳<?= number_format((float)$customer['balance'],2) ?></div>
        </div>
    </div>
</div>

<!-- Add/Deduct Form -->
<div class="vpn-form-card" style="max-width:540px;margin-bottom:24px;">
    <div class="vpn-form-title"><i class="fas fa-money-bill-wave"></i> Adjust Balance</div>
    <form method="POST" action="<?= function_exists('base_url') ? base_url('vpn/admin/api/adjust_balance') : '../vpn/admin/api/adjust_balance' ?>">
        <input type="hidden" name="customer_id" value="<?= $customer['id'] ?>">
        <input type="hidden" name="redirect" value="<?= function_exists('base_url') ? base_url('admin/vpn/vpn_manage_balance.php?id=' . $id) : '../../admin/vpn_manage_balance.php?id=' . $id ?>">
        <div class="vpn-form-grid" style="grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
            <div class="vpn-input-group">
                <label class="vpn-label">Action</label>
                <select name="action" class="vpn-input">
                    <option value="add">➕ Add Balance</option>
                    <option value="deduct">➖ Deduct Balance</option>
                </select>
            </div>
            <div class="vpn-input-group">
                <label class="vpn-label">Amount (৳)</label>
                <input type="number" name="amount" step="0.01" min="0.01" class="vpn-input" placeholder="0.00" required>
            </div>
        </div>
        <div class="vpn-input-group" style="margin-bottom:20px;">
            <label class="vpn-label">Note (optional)</label>
            <input type="text" name="note" class="vpn-input" placeholder="e.g. Monthly recharge">
        </div>
        <div style="display:flex;gap:10px;">
            <button type="submit" class="vpn-btn vpn-btn-primary"><i class="fas fa-check"></i> Apply</button>
            <a href="<?= function_exists('base_url') ? base_url('admin/vpn/customers') : 'vpn_customers.php' ?>" class="vpn-btn vpn-btn-outline"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
    </form>
</div>

<!-- Transaction History -->
<div class="vpn-table-wrap">
    <div class="vpn-section-header">
        <div class="vpn-section-title"><i class="fas fa-history"></i> Transaction History</div>
    </div>
    <table class="vpn-table">
        <thead><tr><th>Date</th><th>Type</th><th>Amount</th><th>Note</th></tr></thead>
        <tbody>
            <?php if(empty($transactions)): ?>
            <tr><td colspan="4"><div class="vpn-empty"><i class="fas fa-receipt"></i><p>No transactions yet.</p></div></td></tr>
            <?php else: foreach($transactions as $t): 
                $is_add = in_array($t['type'] ?? '', ['topup', 'admin_add']);
            ?>
            <tr>
                <td style="color:var(--text-muted);font-size:13px;"><?= date('M d, Y H:i', strtotime($t['created_at'])) ?></td>
                <td>
                    <span class="vpn-status <?= $is_add ? 'active' : 'expired' ?>">
                        <?= strtoupper($is_add ? 'ADD' : 'DEDUCT') ?>
                    </span>
                </td>
                <td style="font-weight:700;color:<?= $is_add ? '#34d399' : '#f87171' ?>;">
                    <?= $is_add ? '+' : '-' ?>৳<?= number_format((float)($t['amount']??0),2) ?>
                </td>
                <td style="color:var(--text-muted);"><?= htmlspecialchars($t['description']??'') ?></td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php } ?>
        </div>
    </main>
</body>
</html>
