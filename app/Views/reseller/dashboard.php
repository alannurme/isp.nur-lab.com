<?php
// reseller/dashboard.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Dashboard";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/header.php')) {
    require_once(APPPATH . 'Views/reseller/header.php');
}

$active_page = 'dashboard';

// Router connection is now handled asynchronously via AJAX.
$mikrotik_connected = true; 

$hotspot_users = [];
$my_active_count = 0;
$today_sales_sq = ['total' => 0];
$sales_history_sq = [];

$reseller_username = $_SESSION['username'] ?? '';
$company_id = $_SESSION['company_id'] ?? null;

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

$db_init = Database::getInstance();

// Fetch initial inventory statistics
$inv_res = $db_init->fetchOne("SELECT count(*) as total FROM vouchers WHERE assigned_to = ? AND status = 'unused' AND company_id = ?", [$reseller_username, $company_id]);
$inventory_count = (int)($inv_res['total'] ?? 0);
$inventory_breakdown = $db_init->fetchAll("SELECT profile_name as profile, count(*) as total FROM vouchers WHERE assigned_to = ? AND status = 'unused' AND company_id = ? GROUP BY profile_name", [$reseller_username, $company_id]);
$inventory_sq = $db_init->fetchAll("SELECT code as name, profile_name as profile FROM vouchers WHERE assigned_to = ? AND status = 'unused' AND company_id = ? ORDER BY id DESC LIMIT 5", [$reseller_username, $company_id]);

// Calculate overall invoice statistics for reseller (including partial payments)
$invoice_stats = $db_init->fetchOne("
    SELECT 
        COALESCE(SUM(total_amount), 0) as total_bill,
        COALESCE(SUM(paid_amount), 0) as total_paid,
        COALESCE(SUM(total_amount - paid_amount), 0) as total_due
    FROM reseller_invoices 
    WHERE reseller_name = ? AND company_id = ? AND status IN ('unpaid', 'partial')
", [$reseller_username, $company_id]);

$unpaid_balance = (float)($invoice_stats['total_due'] ?? 0);
$total_invoice_bill = (float)($invoice_stats['total_bill'] ?? 0);
$total_invoice_paid = (float)($invoice_stats['total_paid'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    session_write_close();
}
?>

<?php 
if (file_exists(__DIR__ . '/layout-header.php')) {
    include('layout-header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-header.php')) {
    include(APPPATH . 'Views/reseller/layout-header.php');
}
?>

<?php
$db = Database::getInstance();
$popups = $db->fetchAll("SELECT * FROM system_popups WHERE target_reseller = 1 AND status = 'active' ORDER BY id DESC");
if (!empty($popups)):
    shuffle($popups);
?>
    <!-- The Notification Container on the right -->
    <div class="popup-notifications-container">
        <?php foreach ($popups as $index => $p): 
            $toast_id = "popupToast_" . $p['id'];
            $escaped_title = htmlspecialchars($p['title']);
            $escaped_image = htmlspecialchars($p['image_path']);
            $escaped_link = htmlspecialchars($p['link_url'] ?? '');
            $display_style = ($index === 0) ? '' : 'style="display: none;"';
        ?>
            <div id="<?= $toast_id ?>" class="popup-notification-toast" <?= $display_style ?> onclick="openDashboardPopupFromToast('<?= addslashes($escaped_image) ?>', '<?= addslashes($escaped_link) ?>', '<?= $toast_id ?>')">
                <div class="popup-toast-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="popup-toast-body">
                    <div class="popup-toast-title">Important Notice</div>
                    <div class="popup-toast-desc"><?= $escaped_title ?></div>
                </div>
                <button class="popup-toast-close" onclick="closePopupToast(event, '<?= $toast_id ?>')">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- The Modal (Hidden by default) -->
    <div id="dashboardPopupModal" class="dashboard-popup-overlay" style="display: none;">
        <div class="dashboard-popup-content">
            <button class="dashboard-popup-close" onclick="closeDashboardPopup()">&times;</button>
            <a id="modalPopupLink" href="" target="_blank">
                <img id="modalPopupImg" src="" alt="Popup Notice" class="dashboard-popup-img">
            </a>
        </div>
    </div>
    <style>
        /* Notification Container */
        .popup-notifications-container {
            position: fixed;
            bottom: 80px;
            right: 25px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            z-index: 99990;
            max-width: 320px;
            width: 100%;
        }
        /* Notification Toast Styling */
        .popup-notification-toast {
            background: #1e293b;
            border: 1px solid rgba(245, 158, 11, 0.3);
            border-radius: 12px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4), 0 0 15px rgba(245, 158, 11, 0.1);
            cursor: pointer;
            animation: toastSlideIn 0.5s cubic-bezier(0.68, -0.55, 0.27, 1.55);
            transition: all 0.3s ease;
        }
        .popup-notification-toast:hover {
            transform: translateY(-3px);
            border-color: rgba(245, 158, 11, 0.6);
            box-shadow: 0 15px 30px -5px rgba(0, 0, 0, 0.5), 0 0 20px rgba(245, 158, 11, 0.2);
        }
        .popup-toast-icon {
            background: rgba(245, 158, 11, 0.15);
            color: #f59e0b;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
            animation: toastPulse 2s infinite;
        }
        .popup-toast-body {
            flex-grow: 1;
            overflow: hidden;
        }
        .popup-toast-title {
            font-weight: 700;
            font-size: 14px;
            color: #f59e0b;
            margin-bottom: 2px;
            font-family: 'Inter', sans-serif;
        }
        .popup-toast-desc {
            font-size: 12px;
            color: #94a3b8;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            font-family: 'Inter', sans-serif;
            line-height: 1.4;
        }
        .popup-toast-close {
            background: none;
            border: none;
            color: #64748b;
            font-size: 18px;
            cursor: pointer;
            padding: 0;
            line-height: 1;
            margin-left: 5px;
            flex-shrink: 0;
            transition: color 0.2s;
        }
        .popup-toast-close:hover {
            color: #f87171;
        }

        /* Overlay & Modal Styling */
        .dashboard-popup-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 99999;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .dashboard-popup-content {
            position: relative;
            width: 90%;
            max-width: 650px;
            aspect-ratio: 1/1;
            background: #000;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            border: 2px solid rgba(255, 255, 255, 0.1);
            animation: popupZoomIn 0.3s ease-out;
        }
        .dashboard-popup-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .dashboard-popup-close {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(0, 0, 0, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #fff;
            font-size: 24px;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
            z-index: 10;
            transition: all 0.2s;
        }
        .dashboard-popup-close:hover {
            background: rgba(239, 68, 68, 0.9);
            border-color: transparent;
        }

        @keyframes toastSlideIn {
            from { transform: translateX(120%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes toastPulse {
            0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.4); }
            70% { box-shadow: 0 0 0 8px rgba(245, 158, 11, 0); }
            100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
        }
        @keyframes popupZoomIn {
            from { transform: scale(0.8); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
    </style>
    <script>
        function openDashboardPopupFromToast(imagePath, linkUrl, toastId) {
            const modal = document.getElementById('dashboardPopupModal');
            const img = document.getElementById('modalPopupImg');
            const link = document.getElementById('modalPopupLink');
            
            img.src = '<?= function_exists("base_url") ? base_url() : "../" ?>' + imagePath;
            if (linkUrl && linkUrl.trim() !== '') {
                link.href = linkUrl;
                link.style.cursor = 'pointer';
                link.onclick = null;
            } else {
                link.removeAttribute('href');
                link.style.cursor = 'default';
                link.onclick = function(e) { e.preventDefault(); };
            }
            
            modal.style.display = 'flex';
            closePopupToast(null, toastId);
        }
        function closeDashboardPopup() {
            document.getElementById('dashboardPopupModal').style.display = 'none';
        }
        function closePopupToast(event, toastId) {
            if (event) event.stopPropagation();
            const toast = document.getElementById(toastId);
            if (toast) {
                toast.style.display = 'none';
                toast.classList.add('closed');
                
                const container = toast.parentElement;
                if (container) {
                    const toasts = container.getElementsByClassName('popup-notification-toast');
                    for (let i = 0; i < toasts.length; i++) {
                        if (!toasts[i].classList.contains('closed')) {
                            toasts[i].style.display = 'flex';
                            break;
                        }
                    }
                }
            }
        }
    </script>
<?php endif; ?>

<!-- Main Content -->
<div class="dashboard-content">
    <?php
    // --- Fetch Merged Announcements (Super Admin + Company Admin) ---
    $database_var = Database::getInstance();
    $company_id = $_SESSION['company_id'] ?? null;
    $user_role = $_SESSION['role'] ?? 'reseller';

    $final_announcements = [];

    // 1. Fetch Super Admin Announcements
    $super_status = $database_var->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'announcement_status'")['setting_value'] ?? 'off';
    $super_text = $database_var->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'announcement_text'")['setting_value'] ?? '';
    if ($super_status === 'on' && !empty($super_text)) {
        $decoded = json_decode($super_text, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            foreach ($decoded as $item) {
                $text = is_array($item) ? trim($item['text'] ?? '') : trim($item);
                if (empty($text)) continue;

                $target_type = is_array($item) ? ($item['target_type'] ?? 'all') : 'all';
                $target_cids = [];
                if (is_array($item)) {
                    if (isset($item['target_company_ids']) && is_array($item['target_company_ids'])) {
                        $target_cids = array_map('intval', $item['target_company_ids']);
                    } elseif (isset($item['target_company_id']) && !empty($item['target_company_id'])) {
                        $target_cids = [(int)$item['target_company_id']];
                    }
                }

                $matches = false;
                if ($target_type === 'all') {
                    $matches = true;
                } elseif ($target_type === 'except') {
                    if (!in_array((int)$company_id, $target_cids)) {
                        $matches = true;
                    }
                } elseif ($target_type === 'only') {
                    if (in_array((int)$company_id, $target_cids)) {
                        $matches = true;
                    }
                }
                if ($matches) {
                    $final_announcements[] = "[SYSTEM] " . $text;
                }
            }
        }
    }

    // 2. Fetch Company Admin Announcements
    if ($company_id) {
        $comp_status_key = "company_announcement_status_" . $company_id;
        $comp_status = $database_var->fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", [$comp_status_key])['setting_value'] ?? 'off';
        if ($comp_status === 'on') {
            try {
                $comp_anns = $database_var->fetchAll("SELECT text, target_type FROM company_announcements WHERE company_id = ? AND status = 'on'", [$company_id]);
                foreach ($comp_anns as $item) {
                    $text = trim($item['text']);
                    if (empty($text)) continue;

                    $target = $item['target_type']; // all, reseller, customer
                    
                    $matches = false;
                    if ($target === 'all') {
                        $matches = true;
                    } elseif ($target === 'reseller' && in_array($user_role, ['reseller', 'company_admin', 'manager', 'staff'])) {
                        $matches = true;
                    } elseif ($target === 'customer' && $user_role === 'customer') {
                        $matches = true;
                    }
                    
                    if ($matches) {
                        $final_announcements[] = $text;
                    }
                }
            } catch (Exception $e) {
                // Table might not exist or failed
            }
        }
    }

    if (!empty($final_announcements)):
        $marquee_str = implode(' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <i class="fas fa-star" style="color: #a855f7; font-size: 8px;"></i> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ', array_map('htmlspecialchars', $final_announcements));
    ?>
    <div class="announcement-marquee-wrapper" style="background: linear-gradient(90deg, rgba(99, 102, 241, 0.15) 0%, rgba(168, 85, 247, 0.15) 100%); border: 1px solid rgba(99, 102, 241, 0.25); border-radius: 12px; padding: 10px 20px; margin-bottom: 20px; overflow: hidden; position: relative; display: flex; align-items: center; box-shadow: 0 4px 20px rgba(99, 102, 241, 0.1);">
        <div style="background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); color: white; padding: 4px 12px; border-radius: 6px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; white-space: nowrap; margin-right: 20px; z-index: 10; box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3); display: flex; align-items: center; gap: 6px;">
            <i class="fas fa-bullhorn" style="animation: marquee-bounce 1s infinite alternate;"></i>
            ANNOUNCEMENT
        </div>
        <div style="overflow: hidden; width: 100%; display: flex; align-items: center;">
            <div class="marquee-content" style="display: inline-block; white-space: nowrap; padding-left: 50%; animation: marquee-anim 90s linear infinite; font-size: 14px; font-weight: 600; color: var(--text-main); letter-spacing: 0.5px;">
                <?= $marquee_str ?>
            </div>
        </div>
    </div>
    <style>
    .announcement-marquee-wrapper:hover .marquee-content {
        animation-play-state: paused !important;
    }
    @keyframes marquee-anim {
        0% { transform: translateX(0); }
        100% { transform: translateX(-100%); }
    }
    @keyframes marquee-bounce {
        0% { transform: scale(1); }
        100% { transform: scale(1.2); }
    }
    </style>
    <?php endif; ?>
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">Welcome back, <?= ucfirst($_SESSION['username'] ?? 'Reseller') ?>! 👋</h1>
        <p class="page-subtitle">Here's what's happening with your business today</p>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
        <!-- Card 1: Total Unpaid Dues (First Position) -->
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon warning" style="background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.2); color: #ef4444;">
                    <i class="fa fa-exclamation-circle"></i>
                </div>
            </div>
            <div class="stat-label">Total Unpaid Dues</div>
            <div class="stat-value" id="stat-unpaid">৳ <?= number_format($unpaid_balance, 2) ?></div>
            <div class="stat-change negative" style="display: flex; flex-direction: column; align-items: flex-start; gap: 3px; margin-top: 6px;">
                <div style="font-size: 11px; color: #94a3b8; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    <span>Total Unpaid Bills: <strong style="color: #cbd5e1;">৳<?= number_format($total_invoice_bill, 0) ?></strong></span>
                    <?php if ($total_invoice_paid > 0): ?>
                        <span style="opacity: 0.4;">|</span>
                        <span>Paid: <strong style="color: #10b981;">৳<?= number_format($total_invoice_paid, 0) ?></strong></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Card 2: Total Users -->
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon primary">
                    <i class="fa fa-users"></i>
                </div>
            </div>
            <div class="stat-label">Total Users</div>
            <div class="stat-value" id="stat-total-users"><?= count($hotspot_users) ?></div>
            <div class="stat-change positive">
                <i class="fa fa-arrow-up"></i>
                <span>Managed accounts</span>
            </div>
        </div>

        <!-- Card 3: Sold Today -->
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon success">
                    <i class="fa fa-shopping-cart"></i>
                </div>
            </div>
            <div class="stat-label">Sold Today</div>
            <div class="stat-value" id="stat-sold-today"><?= $today_sales_sq['total'] ?? 0 ?></div>
            <div class="stat-change positive">
                <i class="fa fa-arrow-up"></i>
                <span>Today's sales</span>
            </div>
        </div>

        <!-- Card 4: In Stock -->
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon warning">
                    <i class="fa fa-archive"></i>
                </div>
            </div>
            <div id="in-stock-container">
                <div class="stat-value" id="stat-in-stock"><?= $inventory_count ?></div>
                <div id="stat-in-stock-breakdown">
                    <?php if (!empty($inventory_breakdown)): ?>
                        <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 10px;">
                            <?php foreach ($inventory_breakdown as $pb): ?>
                                <span class="badge badge-primary" style="font-size: 10px; padding: 2px 8px;" title="<?= $pb['profile'] ?>">
                                    <?= $pb['profile'] ?>: <?= $pb['total'] ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="stat-change">
                <i class="fa fa-minus"></i>
                <span>Available vouchers</span>
            </div>
        </div>

        <!-- Card 5: Live Active -->
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon info">
                    <i class="fa fa-wifi"></i>
                </div>
            </div>
            <div class="stat-label">Live Active</div>
            <div class="stat-value" id="stat-live-active"><?= $my_active_count ?></div>
            <div class="stat-change positive">
                <i class="fa fa-circle"></i>
                <span>Real-time</span>
            </div>
        </div>

        <!-- Card 6: Today's Profit -->
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon success">
                    <i class="fa fa-money-bill-trend-up"></i>
                </div>
            </div>
            <div class="stat-label">Today's Profit</div>
            <div class="stat-value" id="stat-profit">0.00</div>
            <div class="stat-change positive">
                <i class="fa fa-arrow-up"></i>
                <span>Profit Earnings</span>
            </div>
        </div>
    </div>

    <!-- Data Cards Grid -->
    <div class="card-grid">
        <!-- Recent Activity -->
        <div class="data-card">
            <div class="card-header">
                <h3 class="card-title">Recent Activity</h3>
                <a href="<?= function_exists('base_url') ? base_url('reseller/history') : 'history.php' ?>" class="card-action">View All →</a>
            </div>
            <div class="card-body">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Profile</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody id="recent-activity-body">
                        <?php if (empty($sales_history_sq)): ?>
                            <tr>
                                <td colspan="3" style="text-align:center; padding: 40px; color: var(--text-muted);">No
                                    recent sales</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sales_history_sq as $sale): ?>
                                <tr>
                                    <td style="font-weight: 600; color: var(--text-primary);"><?= $sale['customer'] ?></td>
                                    <td><span class="badge badge-success"><?= $sale['profile'] ?></span></td>
                                    <td><?= date('h:i A', strtotime($sale['date'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Live Reports: Hotspot & PPPoE -->
        <div style="grid-column: span 2; display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
            <!-- Hotspot Log -->
            <div class="data-card" style="margin: 0;">
                <div class="card-header">
                    <h3 class="card-title"><i class="fa fa-wifi" style="margin-right: 8px; color: var(--accent-success);"></i>Hotspot Log</h3>
                </div>
                <div class="card-body">
                    <div style="overflow-x: auto; max-height: 250px;">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th style="min-width: 150px;">Message</th>
                                </tr>
                            </thead>
                            <tbody id="hotspot-log-body">
                                <tr>
                                    <td colspan="2" style="text-align:center; padding: 40px; color: var(--text-muted);">
                                        <i class="fa fa-circle-o-notch fa-spin"></i> Fetching logs...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- PPPoE Log -->
            <div class="data-card" style="margin: 0;">
                <div class="card-header">
                    <h3 class="card-title"><i class="fa fa-server" style="margin-right: 8px; color: var(--accent-info);"></i>PPPoE Log</h3>
                </div>
                <div class="card-body">
                    <div style="overflow-x: auto; max-height: 250px;">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th style="min-width: 150px;">Message</th>
                                </tr>
                            </thead>
                            <tbody id="pppoe-log-body">
                                <tr>
                                    <td colspan="2" style="text-align:center; padding: 40px; color: var(--text-muted);">
                                        <i class="fa fa-circle-o-notch fa-spin"></i> Fetching logs...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Inventory Preview -->
        <div class="data-card">
            <div class="card-header">
                <h3 class="card-title">Inventory Preview</h3>
                <a href="<?= function_exists('base_url') ? base_url('reseller/inventory') : 'inventory.php' ?>" class="card-action">Manage Stock →</a>
            </div>
            <div class="card-body">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Voucher</th>
                            <th>Profile</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($inventory_sq)): ?>
                            <tr>
                                <td colspan="3" style="text-align:center; padding: 40px; color: var(--text-muted);">Stock is
                                    empty</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($inventory_sq as $inv): ?>
                                <tr>
                                    <td style="font-family: monospace; font-weight: 600; color: var(--accent-info);">
                                        <?= $inv['name'] ?>
                                    </td>
                                    <td><span class="badge badge-primary"><?= $inv['profile'] ?></span></td>
                                    <td>
                                        <a href="<?= function_exists('base_url') ? base_url('reseller/recharge?code=') : 'recharge.php?code=' ?><?= $inv['name'] ?>"
                                            style="color: var(--accent-primary); text-decoration: none; font-weight: 600; font-size: 13px;">
                                            Recharge →
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    /* Pulse animation for router status */
    @keyframes pulse {
        0%,
        100% {
            opacity: 1;
            transform: scale(1);
        }

        50% {
            opacity: 0.7;
            transform: scale(1.1);
        }
    }

    /* Mobile responsiveness for router status */
    @media (max-width: 768px) {
        .router-status span {
            display: none !important;
        }

        .navbar-brand span {
            display: none !important;
        }

        .router-status {
            padding: 8px !important;
        }
    }
</style>

<script>
    // PWA Install Logic
    let deferredPrompt;
    const installBtn = document.getElementById('pwaInstallBtn');

    if (installBtn) {
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            installBtn.style.display = 'flex';
        });

        installBtn.addEventListener('click', async () => {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                console.log(`User response to the install prompt: ${outcome}`);
                deferredPrompt = null;
                installBtn.style.display = 'none';
            }
        });
    }
</script>

<script>
    // Listen for live stat updates from layout-header.php
    $(document).on('statsUpdated', function (e, data) {
        if (data) {
            $('#stat-total-users').text(data.total_users);
            $('#stat-sold-today').text(data.sold_today);
            $('#stat-profit').text(parseFloat(data.profit).toFixed(2));
            $('#stat-in-stock').text(data.in_stock);
            $('#stat-live-active').text(data.live_active);
            
            // Update Inventory Breakdown
            if (data.inventory_breakdown && data.inventory_breakdown.length > 0) {
                let breakdownHtml = '<div style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 10px;">';
                data.inventory_breakdown.forEach(pb => {
                    breakdownHtml += `<span class="badge badge-primary" style="font-size: 10px; padding: 2px 8px;" title="${pb.profile}">${pb.profile}: ${pb.total}</span>`;
                });
                breakdownHtml += '</div>';
                $('#stat-in-stock-breakdown').html(breakdownHtml);
            } else {
                $('#stat-in-stock-breakdown').html('');
            }

            // Update Recent Activity Table
            if (data.recent_sales && data.recent_sales.length > 0) {
                let html = '';
                data.recent_sales.forEach(sale => {
                    html += `<tr>
                        <td style="font-weight: 600; color: var(--text-primary);">${sale.customer}</td>
                        <td><span class="badge badge-success">${sale.profile}</span></td>
                        <td>${sale.time}</td>
                    </tr>`;
                });
                $('#recent-activity-body').html(html);
            } else {
                $('#recent-activity-body').html('<tr><td colspan="3" style="text-align:center; padding: 40px; color: var(--text-muted);">No recent sales</td></tr>');
            }

            // Update Hotspot Log
            if (data.hotspot_logs && data.hotspot_logs.length > 0) {
                let logHtml = '';
                data.hotspot_logs.forEach(log => {
                    logHtml += `<tr>
                        <td style="white-space: nowrap; vertical-align: top; font-size: 11px; color: var(--text-muted);">${log.time}</td>
                        <td style="font-size: 11px; color: var(--text-primary);">${log.message}</td>
                    </tr>`;
                });
                $('#hotspot-log-body').html(logHtml);
            } else if (data.connected) {
                $('#hotspot-log-body').html('<tr><td colspan="2" style="text-align:center; padding: 20px; color: var(--text-muted); font-size: 12px;">No hotspot activity</td></tr>');
            } else {
                $('#hotspot-log-body').html('<tr><td colspan="2" style="text-align:center; padding: 20px; color: var(--text-danger);"><i class="fa fa-exclamation-triangle"></i> Offline</td></tr>');
            }

            // Update PPPoE Log
            if (data.pppoe_logs && data.pppoe_logs.length > 0) {
                let logHtml = '';
                data.pppoe_logs.forEach(log => {
                    logHtml += `<tr>
                        <td style="white-space: nowrap; vertical-align: top; font-size: 11px; color: var(--text-muted);">${log.time}</td>
                        <td style="font-size: 11px; color: var(--text-primary);">${log.message}</td>
                    </tr>`;
                });
                $('#pppoe-log-body').html(logHtml);
            } else if (data.connected) {
                $('#pppoe-log-body').html('<tr><td colspan="2" style="text-align:center; padding: 20px; color: var(--text-muted); font-size: 12px;">No PPPoE activity</td></tr>');
            } else {
                $('#pppoe-log-body').html('<tr><td colspan="2" style="text-align:center; padding: 20px; color: var(--text-danger);"><i class="fa fa-exclamation-triangle"></i> Offline</td></tr>');
            }

        }
    });
</script>

<?php 
if (file_exists(__DIR__ . '/layout-footer.php')) {
    include('layout-footer.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-footer.php')) {
    include(APPPATH . 'Views/reseller/layout-footer.php');
}
?>
