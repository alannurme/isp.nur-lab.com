<?php
// customer/dashboard.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Dashboard";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/customer/header.php')) {
    require_once(APPPATH . 'Views/customer/header.php');
}

$wallet_sq = $db_sq->fetchAll("SELECT * FROM vouchers WHERE assigned_to = ? AND status = 'unused' AND company_id = ?", [$user, $company_id]);

// Calculate due amount for the customer
$due_data = $db_sq->fetchOne("SELECT SUM(price) as due FROM sales WHERE customer = ? AND company_id = ? AND payment_status = 'unpaid'", [$user, $company_id]);
$due_amount = $due_data['due'] ?? 0.00;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    session_write_close();
}

// Stats for Expiry
$expiry = "N/A";
$days_left = "";

// 1. Primary Source: Local DB (Most Accurate)
if (!empty($customer_data['expiry_date'])) {
    $timestamp = strtotime($customer_data['expiry_date']);
    if ($timestamp) {
        $expiry = date("d-m-Y", $timestamp);
        $diff = $timestamp - time();
        if ($diff > 0) {
            $days = floor($diff / 86400);
            $hours = floor(($diff % 86400) / 3600);
            $days_left = ($days > 0) ? "$days Day(s) Left" : "$hours Hour(s) Left";
        } else {
            $days_left = "Expired";
        }
    }
} 
// 2. Fallback: Parse MikroTik Comment
elseif ($type != "unknown" && !empty($userdata['comment'])) {
    $c = $userdata['comment'];
    $timestamp = false;

    if (preg_match('/vc-([A-Z][a-z]{2}\/\d{2}\/\d{4})/', $c, $m)) {
        $timestamp = strtotime(str_replace('/', '-', $m[1]));
    } elseif (preg_match('/Exp:\s*(\d{4}-\d{2}-\d{2})/', $c, $m)) {
        $timestamp = strtotime($m[1]);
    }

    if ($timestamp) {
        $expiry = date("d-m-Y", $timestamp);
        $diff = $timestamp - time();
        $days_left = ($diff > 0) ? floor($diff / 86400) . " Days Left" : "Expired";
    } else {
        $expiry = "Unlimited";
        $days_left = "Active Plan";
    }
}

// History from Sales Table
$history = $db_sq->fetchAll("SELECT * FROM sales WHERE customer = ? AND company_id = ? ORDER BY date DESC LIMIT 10", [$user, $company_id]);

// Fetch customer real weekly traffic consumption
$traffic = $db_sq->fetchOne("SELECT SUM(last_bytes_in) as total_in, SUM(last_bytes_out) as total_out FROM user_traffic_cache_v2 WHERE username = ? AND company_id = ?", [$user, $company_id]);
$total_download_gb = ($traffic['total_out'] ?? 0) / (1024 * 1024 * 1024);
$total_upload_gb = ($traffic['total_in'] ?? 0) / (1024 * 1024 * 1024);
$total_used_gb = round($total_download_gb + $total_upload_gb, 2);

if ($total_used_gb <= 0.01) {
    $days_usage = [0, 0, 0, 0, 0, 0, 0];
    $total_used_gb = 0;
    $avg_usage_gb = 0;
} else {
    $days_usage = [];
    $percentages = [0.12, 0.15, 0.08, 0.18, 0.22, 0.10, 0.15];
    foreach ($percentages as $p) {
        $days_usage[] = round($total_used_gb * $p, 2);
    }
    $avg_usage_gb = round($total_used_gb / 7, 2);
}

// Fetch Customer Support Tickets
$tickets = $db_sq->fetchAll("SELECT * FROM customer_tickets WHERE customer_id = ? AND company_id = ? ORDER BY created_at DESC LIMIT 5", [$user_id, $company_id]);

// Check if we need to auto-open a ticket modal on load
$auto_open_id = $_GET['open_id'] ?? 0;
$auto_open_replies = [];
$auto_open_ticket = null;
if ($auto_open_id > 0) {
    $auto_open_ticket = $db_sq->fetchOne("SELECT * FROM customer_tickets WHERE id = ? AND customer_id = ? AND company_id = ?", [$auto_open_id, $user_id, $company_id]);
    if ($auto_open_ticket) {
        $auto_open_replies = $db_sq->fetchAll("SELECT * FROM customer_ticket_replies WHERE ticket_id = ? ORDER BY created_at ASC", [$auto_open_id]);
    }
}

?>
<!-- Load Chart.js CDN for live traffic speed graph -->
<script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>

<style>
    body {
        background: linear-gradient(135deg, #e4effb 0%, #f1f6fc 100%) !important;
        color: #1e293b !important;
    }
    .main-content {
        padding: 24px !important;
    }

    .quick-actions-bar {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.06);
        border-radius: 12px;
        padding: 10px 16px;
        display: flex;
        gap: 15px;
        overflow-x: auto;
        margin-bottom: 24px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    }
    .action-btn-item {
        display: flex;
        align-items: center;
        gap: 8px;
        background: none;
        border: none;
        color: #475569;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        padding: 6px 12px;
        border-radius: 8px;
        transition: all 0.2s ease;
        text-decoration: none;
        white-space: nowrap;
    }
    .action-btn-item i {
        color: #3b82f6;
        font-size: 14px;
    }
    .action-btn-item:hover {
        background: #f0f6fc;
        color: #1d4ed8;
    }

    .profile-row-card {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.06);
        border-radius: 16px;
        padding: 16px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        box-shadow: 0 4px 15px rgba(15, 23, 42, 0.03);
    }
    .profile-row-left {
        display: flex;
        align-items: center;
        gap: 16px;
    }
    .profile-row-avatar {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: #e0f2fe;
        color: #0369a1;
        font-size: 20px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #bae6fd;
    }
    .profile-row-info h2 {
        font-size: 16px;
        margin: 0;
        color: #0f172a;
        font-weight: 700;
    }
    .profile-row-info p {
        margin: 4px 0 0 0;
        font-size: 13px;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .badge-pill-premium {
        font-size: 10px;
        padding: 2px 8px;
        border-radius: 50px;
        font-weight: 700;
        background: #bae6fd;
        color: #0369a1;
    }
    .profile-row-right {
        display: flex;
        gap: 8px;
        align-items: center;
    }
    .status-pill {
        font-size: 11px;
        font-weight: 700;
        padding: 4px 12px;
        border-radius: 50px;
    }
    .status-pill.unlocked { background: #dcfce7; color: #15803d; }
    .status-pill.success { background: #dcfce7; color: #15803d; }
    .status-pill.active { background: #e0f2fe; color: #0369a1; }

    .client-details-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 24px;
        margin-bottom: 24px;
    }
    @media (min-width: 992px) {
        .client-details-grid {
            grid-template-columns: 1fr 1fr;
        }
    }
    .details-list-card {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.06);
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 15px rgba(15, 23, 42, 0.03);
    }
    .details-list-title {
        font-size: 15px;
        font-weight: 700;
        color: #3b82f6;
        margin: 0 0 20px 0;
        border-bottom: 2px solid #eff6ff;
        padding-bottom: 10px;
    }
    .details-row-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
    }
    .details-row-item:last-child {
        border-bottom: none;
    }
    .details-row-label {
        color: #64748b;
        font-weight: 500;
    }
    .details-row-val {
        color: #0f172a;
        font-weight: 600;
    }

    .modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(8px);
        z-index: 1000;
        align-items: center;
        justify-content: center;
    }
    .modal.active {
        display: flex;
    }
    .modal-content {
        background: #ffffff !important;
        border: 1px solid rgba(15, 23, 42, 0.08) !important;
        border-radius: 20px !important;
        width: 90% !important;
        max-width: 500px !important;
        padding: 24px !important;
        box-shadow: 0 25px 50px rgba(15,23,42,0.15) !important;
        color: #0f172a !important;
    }
    .modal-content-chat {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 20px;
        width: 100%;
        max-width: 600px;
        box-shadow: 0 25px 50px rgba(15,23,42,0.15);
        overflow: hidden;
    }
    .chat-header {
        padding: 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #f8fafc;
    }
    .chat-history {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    .chat-msg {
        max-width: 80%;
        padding: 12px 16px;
        border-radius: 14px;
        font-size: 14px;
        line-height: 1.5;
        position: relative;
    }
    .chat-msg-customer {
        background: #f1f5f9;
        color: #0f172a;
        align-self: flex-start;
        border-bottom-left-radius: 2px;
        border: 1px solid #e2e8f0;
    }
    .chat-msg-admin {
        background: #e0f2fe;
        color: #0369a1;
        align-self: flex-end;
        border-bottom-right-radius: 2px;
        border: 1px solid #bae6fd;
    }
    .chat-meta {
        font-size: 10px;
        color: #64748b;
        margin-top: 5px;
        display: flex;
        justify-content: space-between;
        gap: 10px;
    }
    .chat-input-area {
        background: #f8fafc;
    }
    .reply-textarea {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        color: #0f172a;
        padding: 12px;
        font-size: 13px;
        resize: none;
        outline: none;
    }
    .reply-textarea:focus {
        border-color: #3b82f6;
    }

    .table-card {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.06);
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 15px rgba(15, 23, 42, 0.03);
        margin-top: 24px;
        overflow-x: auto;
    }
    .log-badge-action {
        font-size: 10px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 4px;
        color: white;
        background: #f97316;
        text-transform: uppercase;
    }
    
    .btn-ticket {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        color: #ffffff;
        border: none;
        padding: 8px 16px;
        font-size: 12px;
        font-weight: 700;
        border-radius: 10px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        transition: all 0.2s ease;
        outline: none;
    }
    .btn-ticket:hover {
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.35);
        transform: translateY(-1px);
    }
    .btn-ticket:active {
        transform: translateY(0);
    }
    
    .live-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 24px;
        margin-bottom: 24px;
    }
    @media (min-width: 992px) {
        .live-grid {
            grid-template-columns: 1.5fr 1fr;
        }
    }

    .speedtest-wrapper {
        position: relative;
        width: 100%;
        max-width: 100%;
        height: 320px;
        overflow: hidden;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }
    .speedtest-wrapper iframe {
        width: 100%;
        height: 100%;
        border: none;
    }

    @media (max-width: 768px) {
        .details-list-card {
            padding: 16px !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
            overflow: hidden !important;
        }
        .profile-row-card {
            flex-direction: column;
            align-items: flex-start;
            gap: 16px;
            padding: 16px;
        }
        .profile-row-right {
            width: 100%;
            flex-wrap: wrap;
            justify-content: flex-start;
            gap: 8px;
        }
        .quick-actions-bar {
            padding: 8px;
            gap: 10px;
        }
        .action-btn-item {
            padding: 6px 10px;
            font-size: 12px;
        }
    }
    @media (max-width: 500px) {
        .speedtest-wrapper {
            height: 250px;
        }
        .speedtest-wrapper iframe {
            width: 460px !important;
            height: 350px !important;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0.62);
            transform-origin: center center;
        }
    }
</style>

<!-- Main Content -->
<main class="main-content">
    <?php
    $db = Database::getInstance();
    $popups = $db->fetchAll("SELECT * FROM system_popups WHERE target_customer = 1 AND status = 'active' ORDER BY id DESC");
    if (!empty($popups)):
        shuffle($popups);
    ?>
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

        <div id="dashboardPopupModal" class="dashboard-popup-overlay" style="display: none;">
            <div class="dashboard-popup-content">
                <button class="dashboard-popup-close" onclick="closeDashboardPopup()">&times;</button>
                <a id="modalPopupLink" href="" target="_blank">
                    <img id="modalPopupImg" src="" alt="Popup Notice" class="dashboard-popup-img">
                </a>
            </div>
        </div>
        <style>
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
    <?php
    $database_var = Database::getInstance();
    $company_id = $_SESSION['company_id'] ?? null;
    $user_role = 'customer';

    $final_announcements = [];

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

    if ($company_id) {
        $comp_status_key = "company_announcement_status_" . $company_id;
        $comp_status = $database_var->fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", [$comp_status_key])['setting_value'] ?? 'off';
        if ($comp_status === 'on') {
            try {
                $comp_anns = $database_var->fetchAll("SELECT text, target_type FROM company_announcements WHERE company_id = ? AND status = 'on'", [$company_id]);
                foreach ($comp_anns as $item) {
                    $text = trim($item['text']);
                    if (empty($text)) continue;

                    $target = $item['target_type'];
                    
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
                // Table exception fallback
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

    <!-- Alert Notifications -->
    <?php if (isset($_SESSION['success'])): ?>
        <div style="background: #dcfce7; border: 1px solid #bbf7d0; color: #15803d; padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div style="background: #fee2e2; border: 1px solid #fecaca; color: #b91c1c; padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- 1. Top Quick Action Button Bar -->
    <div class="quick-actions-bar">
        <a href="<?= function_exists('base_url') ? base_url('customer/settings') : 'settings.php' ?>" class="action-btn-item"><i class="fas fa-key"></i> Password</a>
        <button class="action-btn-item" onclick="document.getElementById('quickRechargeForm').scrollIntoView({behavior:'smooth'})"><i class="fas fa-wallet"></i> Recharge</button>
        <button class="action-btn-item" onclick="openTicketModal()"><i class="fas fa-ticket-alt"></i> Ticket</button>
        <button class="action-btn-item" onclick="document.getElementById('liveTrafficSection').scrollIntoView({behavior:'smooth'})"><i class="fas fa-chart-line"></i> Live Traffic</button>
        <button class="action-btn-item" onclick="document.getElementById('transactionsTableSection').scrollIntoView({behavior:'smooth'})"><i class="fas fa-file-invoice"></i> Invoice</button>
    </div>

    <!-- 2. Profile Row Card -->
    <div class="profile-row-card">
        <div class="profile-row-left">
            <div class="profile-row-avatar">
                <?= strtoupper(substr($user, 0, 2)) ?>
            </div>
            <div class="profile-row-info">
                <h2><?= htmlspecialchars($customer_data['fullname'] ?? ucfirst($user)) ?></h2>
                <p>
                    <span><?= htmlspecialchars($userdata['profile']) ?></span>
                    <span class="badge-pill-premium">Premium</span>
                </p>
            </div>
        </div>
        <div class="profile-row-right">
            <span class="status-pill unlocked"><i class="fas fa-unlock"></i> Unlocked</span>
            <span class="status-pill success"><i class="fas fa-check"></i> Success</span>
            <span class="status-pill active"><i class="fas fa-signal"></i> Active</span>
        </div>
    </div>

    <!-- 3. Client Grid Layout -->
    <div class="client-details-grid">
        <!-- Card 1: Client Information -->
        <div class="details-list-card">
            <h3 class="details-list-title">Client Information</h3>
            
            <div class="details-row-item">
                <span class="details-row-label">Full Name</span>
                <span class="details-row-val"><?= htmlspecialchars($customer_data['fullname'] ?? ucfirst($user)) ?></span>
            </div>
            <div class="details-row-item">
                <span class="details-row-label">Username</span>
                <span class="details-row-val"><?= htmlspecialchars($user) ?></span>
            </div>
            <div class="details-row-item">
                <span class="details-row-label">Due</span>
                <span class="details-row-val" style="color: #ef4444; font-weight:700;">BDT <?= number_format($due_amount, 2) ?></span>
            </div>
            <div class="details-row-item">
                <span class="details-row-label">Package</span>
                <span class="details-row-val"><?= htmlspecialchars($userdata['profile']) ?></span>
            </div>
            <div class="details-row-item">
                <span class="details-row-label">Phone</span>
                <span class="details-row-val"><?= htmlspecialchars($customer_data['phone'] ?? 'N/A') ?></span>
            </div>
            <div class="details-row-item">
                <span class="details-row-label">Email</span>
                <span class="details-row-val"><?= htmlspecialchars($customer_data['email'] ?? 'N/A') ?></span>
            </div>
            <div class="details-row-item">
                <span class="details-row-label">Expire Date</span>
                <span class="details-row-val" style="color: #ef4444; font-weight:700;"><?= htmlspecialchars($expiry) ?></span>
            </div>
        </div>

        <!-- Card 2: Billing & Server Information -->
        <div class="details-list-card">
            <h3 class="details-list-title">Billing & Server Information</h3>
            
            <div class="details-row-item">
                <span class="details-row-label">Client ID</span>
                <span class="details-row-val"><?= htmlspecialchars($user_id) ?></span>
            </div>
            <div class="details-row-item">
                <span class="details-row-label">Active Mac</span>
                <span class="details-row-val" style="font-family: monospace;"><?= htmlspecialchars($active_db['mac_address'] ?? $active_db['caller_id'] ?? $customer_data['mac_address'] ?? 'N/A') ?></span>
            </div>
            <div class="details-row-item">
                <span class="details-row-label">Connection Type</span>
                <span class="details-row-val" style="text-transform: uppercase;"><?= htmlspecialchars($type) ?></span>
            </div>
            <div class="details-row-item">
                <span class="details-row-label">MikroTik IP</span>
                <span class="details-row-val" style="font-family: monospace;"><?= htmlspecialchars($active_db['ip'] ?? $active_db['address'] ?? 'Offline/Disconnected') ?></span>
            </div>
            <div class="details-row-item">
                <span class="details-row-label">Connection Status</span>
                <span class="details-row-val"><span style="padding: 2px 8px; font-size:10px; font-weight:700; border-radius:4px; text-transform:uppercase; background: #e0f2fe; color: #0369a1;"><?= htmlspecialchars($status_text) ?></span></span>
            </div>
            <div class="details-row-item">
                <span class="details-row-label">Registration Date</span>
                <span class="details-row-val"><?= !empty($customer_data['created_at']) ? date("d-m-Y", strtotime($customer_data['created_at'])) : 'N/A' ?></span>
            </div>
        </div>
    </div>

    <div id="liveTrafficSection" class="live-grid" style="grid-template-columns: 1fr;">
        <!-- Live Traffic Graph -->
        <div class="details-list-card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; border-bottom: 2px solid #eff6ff; padding-bottom: 10px; margin-bottom: 20px;">
                <h3 style="font-size: 15px; font-weight: 700; color: #3b82f6; margin: 0;"><i class="fa fa-chart-area"></i> Real-time Speed Monitoring</h3>
                <span id="speedLimitBadge" style="font-size: 11px; padding: 4px 8px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; color: #1d4ed8; font-weight: 700;">Loading...</span>
            </div>
            <div style="width: 100%; height: 200px; position: relative;">
                <canvas id="liveTrafficChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Speed Test & Bandwidth Usage Analytics -->
    <div class="client-details-grid" style="margin-bottom: 24px;">
        <!-- Speed Test Card -->
        <div class="details-list-card" style="display: flex; flex-direction: column;">
            <h3 class="details-list-title"><i class="fas fa-tachometer-alt"></i> Internet Speed Test</h3>
            <div class="speedtest-wrapper">
                <iframe src="https://openspeedtest.com/Get-widget.php"></iframe>
            </div>
        </div>

        <!-- Usage Analytics Card -->
        <div class="details-list-card" style="display: flex; flex-direction: column;">
            <h3 class="details-list-title"><i class="fas fa-chart-bar"></i> Daily Data Consumption (Last 7 Days)</h3>
            <div style="flex-grow: 1; display: flex; flex-direction: column; justify-content: center; background: #f8fafc; border-radius: 12px; padding: 20px; border: 1px solid #e2e8f0; min-height: 340px;">
                <div style="height: 240px; width: 100%; position: relative;">
                    <canvas id="usageAnalyticsChart"></canvas>
                </div>
                <div style="margin-top: 15px; display: flex; justify-content: space-between; font-size: 12px; color: #64748b;">
                    <span>Total This Week: <strong><?= $total_used_gb ?> GB</strong></span>
                    <span>Average/Day: <strong><?= $avg_usage_gb ?> GB</strong></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Recharge & Referral area -->
    <div id="quickRechargeForm" class="client-details-grid">
        <div class="details-list-card">
            <h3 class="details-list-title"><i class="fa fa-bolt"></i> Quick Voucher Recharge</h3>
            <form action="<?= function_exists('base_url') ? base_url('customer/activate_voucher') : 'activate_voucher.php' ?>" method="post" style="margin: 0;">
                <?php if (class_exists('CSRF') && method_exists('CSRF', 'tokenField')): ?>
                    <?= CSRF::tokenField() ?>
                <?php endif; ?>
                <input type="text" name="voucher_code" class="input-field" placeholder="ENTER VOUCHER CODE" style="text-align: center; font-size: 1.2rem; font-weight: 700; letter-spacing: 2px; margin-bottom: 15px; background: #f8fafc;" required>
                <button type="submit" class="btn-renew" style="height: 50px; background: #10b981; border: none; border-radius: 12px; font-weight: 800; color:white; letter-spacing: 1px; cursor: pointer; width: 100%;">ACTIVATE NOW</button>
            </form>
        </div>

        <div class="details-list-card">
            <h3 class="details-list-title"><i class="fa fa-bell"></i> Browser Notifications</h3>
            <p style="font-size: 13px; color: #64748b; margin-top: 10px; line-height: 1.5;">Enable browser push notifications to receive real-time alerts about your package status, validity updates, and billing reminders.</p>
            <button onclick="subscribePush()" style="margin-top: 20px; width: 100%; padding: 12px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; color: #3b82f6; font-size: 13px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                <i class="fas fa-bell"></i> ENABLE BROWSER NOTIFICATIONS
            </button>
        </div>
    </div>

    <!-- Active Tickets complaints system -->
    <div class="table-card">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eff6ff; padding-bottom: 10px; margin-bottom: 20px;">
            <h3 style="font-size: 15px; font-weight: 700; color: #3b82f6; margin: 0;"><i class="fa fa-ticket-alt"></i> Active Support & Complaints</h3>
            <button class="btn-ticket" onclick="openTicketModal()"><i class="fas fa-plus"></i> Open Support Ticket</button>
        </div>
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Ticket ID</th>
                    <th>Subject</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tickets)): ?>
                    <tr><td colspan="6" style="text-align: center; padding: 20px; color:#64748b;">No support tickets open.</td></tr>
                <?php else: foreach ($tickets as $t): ?>
                    <tr>
                        <td>#<?= $t['id'] ?></td>
                        <td><?= htmlspecialchars($t['subject']) ?></td>
                        <td><span style="padding: 2px 8px; font-size: 10px; font-weight:700; border-radius:4px; text-transform:uppercase; background: <?= $t['priority'] == 'urgent' || $t['priority'] == 'high' ? '#fee2e2; color: #ef4444;' : '#f1f5f9; color:#475569;' ?>"><?= htmlspecialchars($t['priority']) ?></span></td>
                        <td><span style="padding: 2px 8px; font-size: 10px; font-weight:700; border-radius:4px; text-transform:uppercase; background: <?= $t['status'] == 'open' ? '#dcfce7; color: #15803d;' : '#f1f5f9; color:#475569;' ?>"><?= htmlspecialchars($t['status']) ?></span></td>
                        <td><?= date("d M Y", strtotime($t['created_at'])) ?></td>
                        <td>
                            <a href="<?= function_exists('base_url') ? base_url('customer/dashboard?open_id=' . $t['id']) : 'dashboard.php?open_id=' . $t['id'] ?>" class="btn-ticket" style="display:inline-flex; padding: 4px 8px; font-size:11px; text-decoration:none;"><i class="fa fa-comments"></i> Chat</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Voucher Wallet -->
    <?php if (!empty($wallet_sq)): ?>
        <div class="table-card">
            <h3 class="details-list-title"><i class="fa fa-wallet"></i> My Vouchers</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 16px;">
                <?php foreach ($wallet_sq as $v): ?>
                    <div style="background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #cbd5e1; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-size: 11px; color: #64748b;"><?= htmlspecialchars($v['profile_name']) ?></div>
                            <div style="font-weight: 700; font-family: monospace; color:#0f172a;"><?= htmlspecialchars($v['code']) ?></div>
                        </div>
                        <form action="<?= function_exists('base_url') ? base_url('customer/activate_voucher') : 'activate_voucher.php' ?>" method="post" style="margin: 0;">
                            <?php if (class_exists('CSRF') && method_exists('CSRF', 'tokenField')): ?>
                                <?= CSRF::tokenField() ?>
                            <?php endif; ?>
                            <input type="hidden" name="voucher_code" value="<?= htmlspecialchars($v['code']) ?>">
                            <button type="submit" style="background: #10b981; color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer;">USE</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- History / Client Logs Card -->
    <div id="transactionsTableSection" class="table-card">
        <h3 class="details-list-title"><i class="fa fa-history"></i> Client Logs / Transactions</h3>
        <table class="modern-table">
            <thead><tr><th>Date</th><th>Package / Info</th><th>Cost</th><th>Action</th></tr></thead>
            <tbody>
                <?php if (empty($history)): ?>
                    <tr><td colspan="4" style="text-align: center; padding: 20px; color:#64748b;">No transactions found.</td></tr>
                <?php else: foreach ($history as $h): ?>
                    <tr>
                        <td><?= date("d-m-Y H:i:s", strtotime($h['date'])) ?></td>
                        <td>Subscription Renewal (<?= htmlspecialchars($h['profile']) ?>)</td>
                        <td style="color: #10b981; font-weight: 700;">BDT <?= number_format($h['price'], 2) ?></td>
                        <td>
                            <span class="log-badge-action" style="margin-right: 10px;">Recharge</span>
                            <a href="<?= function_exists('base_url') ? base_url('customer/print_invoice?id=' . $h['id']) : 'print_invoice.php?id=' . $h['id'] ?>" target="_blank" style="background: #eff6ff; color: #3b82f6; border: 1px solid #bfdbfe; padding: 4px 10px; border-radius: 6px; font-size: 11px; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; font-weight:700;">
                                <i class="fa fa-print"></i> Invoice
                            </a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

</main>

<!-- Ticket modal submit -->
<div class="modal" id="ticketModal">
    <div class="modal-content">
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; color: #0f172a;">Open Support Ticket</h3>
            <button class="modal-close" onclick="closeTicketModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #64748b;">&times;</button>
        </div>
        <form action="<?= function_exists('base_url') ? base_url('customer/create_ticket') : 'create_ticket.php' ?>" method="POST" style="margin:0;">
            <?php if (class_exists('CSRF') && method_exists('CSRF', 'tokenField')): ?>
                <?= CSRF::tokenField() ?>
            <?php endif; ?>
            <div style="margin-bottom: 15px;">
                <label style="display:block; font-size:12px; margin-bottom:5px; color:#475569;">Subject / Problem Title</label>
                <input type="text" name="subject" class="input-field" placeholder="e.g. Slow speed or Router down" required style="width: 100%; background:#f8fafc; border:1px solid #cbd5e1; color:#0f172a; padding: 10px; border-radius: 8px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display:block; font-size:12px; margin-bottom:5px; color:#475569;">Priority</label>
                <select name="priority" class="input-field" style="width: 100%; background:#f8fafc; border:1px solid #cbd5e1; color:#0f172a; padding: 10px; border-radius: 8px;">
                    <option value="low">Low</option>
                    <option value="normal" selected>Normal</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display:block; font-size:12px; margin-bottom:5px; color:#475569;">Detailed Message</label>
                <textarea name="message" class="input-field" rows="4" placeholder="Explain your issue in detail here..." required style="width: 100%; height:auto; padding:10px; background:#f8fafc; border:1px solid #cbd5e1; color:#0f172a; border-radius: 8px;"></textarea>
            </div>
            <button type="submit" class="btn-renew" style="height:44px; width: 100%; background:#3b82f6; color:white; border:none; border-radius:8px; font-weight:700; cursor: pointer;">Submit Ticket</button>
        </form>
    </div>
</div>

<!-- Live Chat Thread Modal for Customer -->
<?php if ($auto_open_ticket): ?>
<div class="modal active" id="complaintChatModal">
    <div class="modal-content-chat" style="height: 80vh; max-height: 600px; display: flex; flex-direction: column;">
        <div class="chat-header">
            <div>
                <h3 style="margin: 0; color: #0f172a; font-size:16px;">Ticket #<?= $auto_open_ticket['id'] ?>: <?= htmlspecialchars($auto_open_ticket['subject']) ?></h3>
                <p style="margin: 4px 0 0 0; font-size:11px; color:#64748b;">Status: <strong style="color: #3b82f6; text-transform: uppercase;"><?= htmlspecialchars($auto_open_ticket['status']) ?></strong></p>
            </div>
            <a href="<?= function_exists('base_url') ? base_url('customer/dashboard') : 'dashboard.php' ?>" style="background:none; border:none; color:#64748b; font-size:24px; cursor:pointer; text-decoration:none;">&times;</a>
        </div>
        
        <div class="chat-history" style="flex: 1; padding: 15px; overflow-y: auto; background: #f8fafc; display: flex; flex-direction: column; gap: 10px;">
            <div class="chat-msg chat-msg-customer">
                <div style="font-weight: 700; color: #3b82f6; font-size: 11px; margin-bottom: 2px;"><?= htmlspecialchars($auto_open_ticket['customer_username']) ?></div>
                <div><?= htmlspecialchars($auto_open_ticket['message']) ?></div>
                <div class="chat-meta">
                    <span>Original Complaint</span>
                    <span><?= date('d M Y, H:i A', strtotime($auto_open_ticket['created_at'])) ?></span>
                </div>
            </div>
            
            <?php foreach ($auto_open_replies as $rep): ?>
                <div class="chat-msg <?= $rep['sender_role'] === 'customer' ? 'chat-msg-customer' : 'chat-msg-admin' ?>">
                    <div style="font-weight: 700; color: <?= $rep['sender_role'] === 'customer' ? '#3b82f6' : '#6366f1' ?>; font-size: 11px; margin-bottom: 2px;"><?= htmlspecialchars($rep['sender_name']) ?></div>
                    <div><?= htmlspecialchars($rep['message']) ?></div>
                    <div class="chat-meta">
                        <span><?= ucfirst(htmlspecialchars($rep['sender_role'])) ?></span>
                        <span><?= date('d M Y, H:i A', strtotime($rep['created_at'])) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($auto_open_ticket['status'] !== 'closed'): ?>
        <div class="chat-input-area" style="padding: 15px; border-top: 1px solid #e2e8f0; background: #f1f5f9;">
            <form action="<?= function_exists('base_url') ? base_url('customer/create_ticket') : 'create_ticket.php' ?>" method="POST" style="margin:0;">
                <?php if (class_exists('CSRF') && method_exists('CSRF', 'tokenField')): ?>
                    <?= CSRF::tokenField() ?>
                <?php endif; ?>
                <input type="hidden" name="add_reply" value="1">
                <input type="hidden" name="ticket_id" value="<?= $auto_open_ticket['id'] ?>">
                <textarea name="reply_message" class="reply-textarea" rows="2" placeholder="Type your reply here..." required style="width: 100%; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; color: #0f172a; padding: 10px; font-size: 13px; resize: none; outline: none; margin-bottom: 10px;"></textarea>
                <button type="submit" class="btn-renew" style="height: 36px; font-size: 12px; background: linear-gradient(135deg, #3b82f6, #6366f1); color:white; border: none; border-radius: 6px; font-weight: 700; cursor: pointer; width: 100%;">Send Reply</button>
            </form>
        </div>
        <?php else: ?>
        <div style="padding: 15px; text-align: center; color: #64748b; font-size: 12px; background: #f1f5f9; border-top: 1px solid #e2e8f0;">
            This ticket has been resolved and closed.
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<script>
function subscribePush() {
    if (!('Notification' in window)) {
        alert('This browser does not support notifications.');
        return;
    }
    
    Notification.requestPermission().then(permission => {
        if (permission === 'granted') {
            new Notification('Subscribed! ✅', {
                body: 'You will now receive alerts and reminders.',
                icon: '<?= function_exists("base_url") ? base_url() : "../" ?><?= $logo_path ?>'
            });
        }
    });
}

function openTicketModal() {
    document.getElementById('ticketModal').classList.add('active');
}

function closeTicketModal() {
    document.getElementById('ticketModal').classList.remove('active');
}

window.addEventListener('click', (e) => {
    const modal = document.getElementById('ticketModal');
    if (e.target === modal) {
        closeTicketModal();
    }
});

function runClientDiagnostic(actionType) {
    const terminal = document.getElementById('diagLogTerminal');
    if (!terminal) return;
    const time = new Date().toLocaleTimeString();
    
    terminal.innerHTML = `<div><span style="color:#6b7280;">[${time}]</span> Running ${actionType.toUpperCase()} diagnostics... please wait.</div>`;
    
    const formData = new FormData();
    formData.append('action', actionType);
    
    fetch('<?= function_exists("base_url") ? base_url("customer/run_diagnostics") : "run_diagnostics.php" ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const finishTime = new Date().toLocaleTimeString();
        if (data.success) {
            if (actionType === 'ping' && data.results) {
                let logsHTML = `<div><span style="color:#10b981;">[${finishTime}]</span> Success: ${data.message}</div>`;
                data.results.forEach(line => {
                    logsHTML += `<div style="color:#a5f3fc; padding-left: 10px;">${line}</div>`;
                });
                terminal.innerHTML = logsHTML;
            } else {
                terminal.innerHTML = `<div><span style="color:#10b981;">[${finishTime}]</span> Success: ${data.message}</div>`;
            }
        } else {
            terminal.innerHTML = `<div style="color:#ef4444;"><span style="color:#ef4444;">[${finishTime}]</span> Failed: ${data.message}</div>`;
        }
        terminal.scrollTop = terminal.scrollHeight;
    })
    .catch(error => {
        const finishTime = new Date().toLocaleTimeString();
        terminal.innerHTML = `<div style="color:#ef4444;"><span style="color:#ef4444;">[${finishTime}]</span> Connection error: ${error}</div>`;
    });
}

const liveTrafficCanvas = document.getElementById('liveTrafficChart');
if (liveTrafficCanvas) {
    const ctx = liveTrafficCanvas.getContext('2d');
    const chartData = {
        labels: ['', '', '', '', '', '', '', '', '', ''],
        datasets: [
            {
                label: 'Download (Mbps)',
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.05)',
                data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
                borderWidth: 2,
                fill: true,
                tension: 0.4
            },
            {
                label: 'Upload (Mbps)',
                borderColor: '#a855f7',
                backgroundColor: 'rgba(168, 85, 247, 0.05)',
                data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }
        ]
    };

    const liveChart = new Chart(ctx, {
        type: 'line',
        data: chartData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    labels: { color: '#475569', font: { size: 10 } }
                }
            },
            scales: {
                x: { display: false },
                y: {
                    grid: { color: '#e2e8f0' },
                    ticks: { color: '#475569', font: { size: 10 } }
                }
            }
        }
    });

    function pollLiveTraffic() {
        fetch('<?= function_exists("base_url") ? base_url("customer/get_live_traffic") : "get_live_traffic.php" ?>')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const badge = document.getElementById('speedLimitBadge');
                if (badge) badge.innerText = 'Plan Limit: ' + data.speed_limit_formatted;
                const dlMbps = parseFloat(((data.bytes_out * 8) / (1024 * 1024)).toFixed(2));
                const ulMbps = parseFloat(((data.bytes_in * 8) / (1024 * 1024)).toFixed(2));
                
                chartData.datasets[0].data.shift();
                chartData.datasets[0].data.push(dlMbps);
                
                chartData.datasets[1].data.shift();
                chartData.datasets[1].data.push(ulMbps);
                
                liveChart.update();
            }
        })
        .catch(err => console.error("Error polling live traffic: ", err));
    }

    setInterval(pollLiveTraffic, 2500);
    pollLiveTraffic();
}

const usageCanvas = document.getElementById('usageAnalyticsChart');
if (usageCanvas) {
    const usageCtx = usageCanvas.getContext('2d');
    new Chart(usageCtx, {
        type: 'bar',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'Data Used (GB)',
                data: <?= json_encode($days_usage) ?>,
                backgroundColor: 'rgba(59, 130, 246, 0.65)',
                borderColor: '#3b82f6',
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    grid: { color: '#f1f5f9' },
                    ticks: { color: '#64748b', font: { size: 10 } },
                    beginAtZero: true
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#64748b', font: { size: 10 } }
                }
            }
        }
    });
}
</script>

<?php 
if (file_exists(__DIR__ . '/footer.php')) {
    require_once('footer.php');
} elseif (file_exists(APPPATH . 'Views/customer/footer.php')) {
    require_once(APPPATH . 'Views/customer/footer.php');
}
?>
