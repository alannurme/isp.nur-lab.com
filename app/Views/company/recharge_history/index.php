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

if (!class_exists('Database')) {
    if (file_exists(APPPATH . '../includes/db.php')) {
        require_once APPPATH . '../includes/db.php';
    } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    } elseif (file_exists(FCPATH . '../includes/db.php')) {
        require_once FCPATH . '../includes/db.php';
    } elseif (file_exists(__DIR__ . '/../includes/db.php')) {
        require_once __DIR__ . '/../includes/db.php';
    }
}
if (!class_exists('CSRF')) {
    if (file_exists(APPPATH . '../includes/csrf.php')) {
        require_once APPPATH . '../includes/csrf.php';
    } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/csrf.php')) {
        require_once ROOTPATH . 'includes/csrf.php';
    }
}

if (file_exists($project_root . 'backup/includes/schema.php')) {
    require_once $project_root . 'backup/includes/schema.php';
} elseif (file_exists(__DIR__ . '/../includes/schema.php')) {
    require_once __DIR__ . '/../includes/schema.php';
}

$db = Database::getInstance();
if (function_exists('initializeSchema')) {
    initializeSchema();
}
$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

// Ensure correct timezone context
$company_tz = !empty($company['timezone']) ? $company['timezone'] : (!empty($_SESSION['timezone']) ? $_SESSION['timezone'] : 'Asia/Dhaka');
date_default_timezone_set($company_tz);
if (method_exists($db, 'setTimezone')) {
    $db->setTimezone($company_tz);
}

// Query param helper to preserve other filters
function getFilterUrl($new_params) {
    $params = $_GET;
    foreach ($new_params as $k => $v) {
        $params[$k] = $v;
    }
    return "?" . http_build_query($params);
}

// Handle Delete Recharge Record
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    // Verify it belongs to this company
    $sale = $db->fetchOne("SELECT * FROM sales WHERE id = ? AND company_id = ?", [$delete_id, $company_id]);
    if ($sale) {
        $target_url = function_exists('base_url') ? base_url('company/recharge_history?msg=deleted') : 'recharge_history.php?msg=deleted';
        header("Location: " . $target_url);
        exit;
    }
}

// Handle Bulk Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action']) && !empty($_POST['selected_ids'])) {
    $selected_ids = array_map('intval', $_POST['selected_ids']);
    $in_clause = implode(',', $selected_ids);
    
    if ($_POST['bulk_action'] === 'pay') {
        $db->query("UPDATE sales SET payment_status = 'paid' WHERE id IN ($in_clause) AND company_id = ? AND payment_status = 'unpaid' AND reversed != 1", [$company_id]);
        
        // Auto-reactivate any customer whose dues are now cleared
        $paid_customers = $db->fetchAll("SELECT DISTINCT customer FROM sales WHERE id IN ($in_clause) AND company_id = ?", [$company_id]);
        foreach ($paid_customers as $pc) {
            $c_username = $pc['customer'];
            $c_user = $db->fetchOne("SELECT * FROM users WHERE username = ? AND company_id = ? AND role = 'customer'", [$c_username, $company_id]);
            if ($c_user && !empty($c_user['due_disabled_at'])) {
                $rem_due = $db->fetchOne("SELECT COALESCE(SUM(price), 0) as total FROM sales WHERE customer = ? AND company_id = ? AND payment_status = 'unpaid' AND reversed = 0", [$c_username, $company_id]);
                if (floatval($rem_due['total'] ?? 0) <= 0) {
                    $db->exec("UPDATE users SET status = 'active', due_disabled_at = NULL, due_disable_sms_sent_at = NULL, sync_required = 0 WHERE id = ?", [$c_user['id']]);
                    if (!empty($c_user['router_id'])) {
                        $r = $db->fetchOne("SELECT * FROM routers WHERE id = ?", [$c_user['router_id']]);
                        if ($r) {
                            $api = new RouterosAPI();
                            $api->port = !empty($r['port']) ? (int)$r['port'] : 8728;
                            $api->timeout = 3;
                            if ($api->connect($r['ip_address'], $r['username'], $r['password'])) {
                                $c_type = strtolower($c_user['connection_type'] ?? 'pppoe');
                                $m_path = ($c_type === 'pppoe' || $c_type === 'ppp') ? "/ppp/secret" : "/ip/hotspot/user";
                                $m_items = $api->comm($m_path . "/print", ["?name" => $c_user['username']]);
                                if (empty($m_items)) $m_items = $api->comm($m_path . "/print", ["?name" => strtolower($c_user['username'])]);
                                if (!empty($m_items)) {
                                    foreach ($m_items as $mi) {
                                        $api->comm($m_path . "/set", [".id" => $mi['.id'], "disabled" => "no", "comment" => "Restored: " . date('Y-m-d H:i')]);
                                    }
                                }
                                $api->disconnect();
                            }
                        }
                    }
                }
            }
        }
        $success_msg = "Successfully marked selected unpaid recharges as PAID.";
    } elseif ($_POST['bulk_action'] === 'delete') {
        $db->query("DELETE FROM sales WHERE id IN ($in_clause) AND company_id = ?", [$company_id]);
        $success_msg = "Successfully deleted selected recharge records.";
    }
    
    $target_url = function_exists('base_url') ? base_url('company/recharge_history?msg_success=' . urlencode($success_msg)) : 'recharge_history.php?msg_success=' . urlencode($success_msg);
    header("Location: " . $target_url);
    exit;
}

// Date Filter
$filter = $_GET['filter'] ?? 'all';
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;

// Source Filter (All, Company Admin, or Reseller)
$source_filter = $_GET['source'] ?? 'all';

// Status Filter (All, Paid, Unpaid, Reversed)
$status_filter = $_GET['status'] ?? 'all';

$date_condition = "";
$params = [$company_id];

if ($filter === 'today') {
    $date_condition = "AND s.date >= CURDATE()";
} elseif ($filter === 'month') {
    $date_condition = "AND s.date >= DATE_FORMAT(CURDATE(), '%Y-%m-01 00:00:00')";
} elseif ($filter === 'custom' && $start_date && $end_date) {
    $date_condition = "AND s.date >= ? AND s.date <= ?";
    $params[] = $start_date . " 00:00:00";
    $params[] = $end_date . " 23:59:59";
}

// Source condition for filtering Company Admin vs Reseller
$source_condition = "";
if ($source_filter === 'company') {
    $source_condition = "AND (s.reseller LIKE 'Company Admin%' OR s.reseller = 'SELF')";
} elseif ($source_filter === 'reseller') {
    $source_condition = "AND s.reseller NOT LIKE 'Company Admin%' AND s.reseller != 'SELF' AND s.reseller IS NOT NULL AND s.reseller != ''";
}

// Creator/Reseller Filter
$creator_filter = $_GET['creator'] ?? 'all';
$creator_condition = "";
if ($creator_filter !== 'all') {
    $creator_condition = "AND s.reseller = ?";
    $params[] = $creator_filter;
}

// Status condition
$status_condition = "";
if ($status_filter === 'paid') {
    $status_condition = "AND s.payment_status = 'paid' AND s.reversed != 1";
} elseif ($status_filter === 'unpaid') {
    $status_condition = "AND s.payment_status = 'unpaid' AND s.reversed != 1";
} elseif ($status_filter === 'reversed') {
    $status_condition = "AND s.reversed = 1";
}

// Search condition
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_condition = "";
if ($search !== "") {
    $search_condition = "AND (s.customer LIKE ? OR u.fullname LIKE ? OR u.phone LIKE ? OR s.voucher_code LIKE ? OR s.profile LIKE ? OR s.reseller LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 50;
$offset = ($page - 1) * $limit;

$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_condition = $selected_branch_id ? " AND (u.branch_id = " . (int)$selected_branch_id . " OR u.branch_id IS NULL)" : "";

// Count query for pagination
$count_sql = "SELECT COUNT(*) as count 
              FROM sales s 
              LEFT JOIN users u ON s.customer = u.username AND s.company_id = u.company_id
              WHERE s.company_id = ? {$branch_condition} $date_condition $source_condition $status_condition $creator_condition $search_condition";
$total_rows = $db->fetchOne($count_sql, $params)['count'];
$total_pages = ceil($total_rows / $limit);

// Get all sales (both company admin and reseller)
$sales_sql = "SELECT s.*, u.fullname as customer_fullname, u.phone as customer_phone, u.id as customer_user_id, u.status as customer_status, u.expiry_date as customer_expiry 
              FROM sales s 
              LEFT JOIN users u ON s.customer = u.username AND s.company_id = u.company_id
              WHERE s.company_id = ? {$branch_condition} $date_condition $source_condition $status_condition $creator_condition $search_condition 
              ORDER BY s.date DESC 
              LIMIT $limit OFFSET $offset";
$sales_data = $db->fetchAll($sales_sql, $params);

// Calculate statistics based on current filters (excluding pagination)
$stats_sql = "SELECT 
                COUNT(s.id) as total_count,
                COALESCE(SUM(s.price), 0) as total_amount,
                COALESCE(SUM(CASE WHEN s.payment_status = 'paid' AND s.reversed != 1 THEN s.price ELSE 0 END), 0) as paid_amount,
                COALESCE(SUM(CASE WHEN s.payment_status = 'unpaid' AND s.reversed != 1 THEN s.price ELSE 0 END), 0) as unpaid_amount
              FROM sales s
              LEFT JOIN users u ON s.customer = u.username AND s.company_id = u.company_id
              WHERE s.company_id = ? {$branch_condition} $date_condition $source_condition $status_condition $creator_condition $search_condition";
$stats_data = $db->fetchOne($stats_sql, $params);

// Fetch all unique creators for the company
$all_creators = $db->fetchAll("SELECT DISTINCT s.reseller FROM sales s LEFT JOIN users u ON s.customer = u.username AND s.company_id = u.company_id WHERE s.company_id = ? {$branch_condition} AND s.reseller IS NOT NULL AND s.reseller != '' ORDER BY s.reseller ASC", [$company_id]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    session_write_close(); // Release session lock early for GET page renders
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recharge History | <?= htmlspecialchars($company['company_name']) ?></title>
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
        .btn-add-hs {
            background: var(--primary);
            border: 1.5px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            color: #fff;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            white-space: nowrap;
            position: relative;
            z-index: 1;
            cursor: pointer;
        }
        .btn-add-hs:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(99,102,241,0.25);
        }

        /* ── Filter Bar ── */
        .filter-bar {
            background: rgba(30, 41, 59, 0.4);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 20px 24px;
            margin-bottom: 24px;
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            gap: 20px 30px;
            align-items: center;
        }
        .filter-row {
            display: flex;
            gap: 14px;
            align-items: center;
            flex-wrap: wrap;
        }
        .filter-label {
            font-size: 11px;
            font-weight: 700;
            color: #a5b4fc;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            width: auto;
            margin-right: 6px;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .filter-row.search-row {
            flex: 1 1 100%;
            border-top: 1px solid rgba(255,255,255,0.05);
            padding-top: 16px;
        }
        .filter-btn {
            padding: 8px 16px;
            background: rgba(15, 23, 42, 0.45);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            color: var(--text-muted);
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .filter-btn:hover {
            background: rgba(99, 102, 241, 0.12);
            border-color: rgba(99, 102, 241, 0.35);
            color: #fff;
            transform: translateY(-1px);
        }
        .filter-btn.active {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border-color: #4f46e5;
            color: #fff !important;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
        }
        
        /* ── Modern Search Group ── */
        .search-group {
            display: flex;
            align-items: center;
            background: rgba(15, 23, 42, 0.45);
            border: 1.5px solid rgba(99, 102, 241, 0.15);
            border-radius: 12px;
            padding: 3px 6px 3px 14px;
            flex-grow: 1;
            transition: all 0.25s ease;
        }
        .search-group:focus-within {
            border-color: #6366f1;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
            background: rgba(15, 23, 42, 0.6);
        }
        .search-input {
            background: transparent !important;
            border: none !important;
            color: #fff !important;
            padding: 8px 0;
            outline: none !important;
            font-family: 'Inter', sans-serif;
            font-size: 13.5px;
            width: 100%;
            box-shadow: none !important;
        }
        .search-btn {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border: none;
            border-radius: 8px;
            color: #fff;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .search-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.2);
        }

        /* ── Date Inputs ── */
        .date-input {
            background: rgba(15, 23, 42, 0.45);
            border: 1px solid var(--glass-border);
            border-radius: 10px;
            color: #fff;
            padding: 7px 12px;
            font-size: 12.5px;
            outline: none;
            transition: all 0.2s;
            color-scheme: dark;
        }
        .date-input:focus {
            border-color: #6366f1;
            background: rgba(15, 23, 42, 0.65);
        }

        /* ── Table Toolbar ── */
        .hs-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .hs-count-badge {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            padding: 6px 12px;
        }

        /* ── Table ── */
        .hs-table-wrap {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            overflow: hidden;
            margin-top: 15px;
        }
        .hs-table {
            width: 100%;
            border-collapse: collapse;
        }
        .hs-table thead th {
            padding: 13px 16px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: var(--text-muted);
            background: var(--bg-dark);
            border-bottom: 1px solid var(--glass-border);
            white-space: nowrap;
            text-align: left;
        }
        .hs-table tbody tr {
            border-bottom: 1px solid rgba(255,255,255,0.04);
            transition: background 0.15s;
        }
        .hs-table tbody tr:last-child { border-bottom: none; }
        .hs-table tbody tr:hover {
            background: rgba(99,102,241,0.05);
        }
        .hs-table td {
            padding: 13px 16px;
            font-size: 13.5px;
            vertical-align: middle;
        }

        .hs-btn-act {
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            color: #fff;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
            text-decoration: none;
        }
        .hs-btn-act:hover {
            transform: translateY(-1px);
        }

        /* ── Alerts ── */
        .hs-alert {
            border-radius: 12px;
            padding: 13px 18px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .hs-alert-success { background: rgba(16,185,129,0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.25); }
        .hs-alert-error   { background: rgba(239,68,68,0.1);  color: #ef4444; border: 1px solid rgba(239,68,68,0.25); }

        /* ── Pagination ── */
        .pagination-container {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin-top: 30px;
        }
        .pagination-link {
            padding: 10px 16px;
            background: rgba(15, 23, 42, 0.4);
            border: 1px solid var(--glass-border);
            color: var(--text-muted);
            text-decoration: none;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 600;
            transition: all 0.2s;
        }
        .pagination-link:hover {
            background: var(--primary);
            color: #fff !important;
            border-color: var(--primary);
            transform: translateY(-1px);
        }

        /* ── Mobile Filter Toggle Button ── */
        .mobile-filter-toggle {
            display: none;
            width: 100%;
            background: rgba(30, 41, 59, 0.45);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            color: #fff;
            padding: 12px 16px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 16px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.25s ease;
            box-sizing: border-box;
        }
        .mobile-filter-toggle:hover {
            background: rgba(30, 41, 59, 0.6);
        }
        
        /* ── Mobile Responsive Styles ── */
        @media (max-width: 768px) {
            .main-content {
                padding: 15px !important;
                margin-left: 0 !important;
                width: 100% !important;
            }
            .hs-hero {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
                padding: 20px 24px;
            }
            .hs-hero-left h1 {
                font-size: 19px;
            }
            .btn-add-hs {
                width: 100%;
                justify-content: center;
                box-sizing: border-box;
            }
            .mobile-filter-toggle {
                display: inline-flex;
            }
            .filter-bar {
                display: none; /* Hidden by default on mobile */
                padding: 16px 20px;
                gap: 16px;
                border-radius: 16px;
            }
            .filter-bar.show {
                display: flex !important;
            }
            .filter-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
                width: 100%;
            }
            .filter-label {
                width: 100%;
                margin-bottom: 2px;
            }
            .filter-row > a.filter-btn {
                flex: 1 1 auto;
                width: 100%;
                box-sizing: border-box;
                text-align: center;
            }
            .filter-row form {
                width: 100%;
                flex-direction: column;
                gap: 8px;
            }
            .search-group {
                width: 100%;
                box-sizing: border-box;
            }
            #custom_dates {
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                margin-left: 0 !important;
            }
            #custom_dates input.date-input {
                width: 100%;
                box-sizing: border-box;
            }
            #custom_dates button {
                width: 100%;
                justify-content: center;
            }
            #bulkActionsPanel {
                flex-direction: column;
                align-items: stretch;
                padding: 14px 20px;
            }
            #bulkActionsPanel > div {
                display: flex;
                gap: 8px;
                width: 100%;
            }
            #bulkActionsPanel button {
                flex: 1;
                justify-content: center;
            }
            .hs-table-wrap {
                overflow-x: auto;
                border-radius: 12px;
            }
            .hs-table {
                min-width: 800px;
            }
            .pagination-container {
                flex-wrap: wrap;
                gap: 8px;
            }
            .pagination-link {
                padding: 8px 12px;
                font-size: 12.5px;
                border-radius: 8px;
            }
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
                    <i class="fas fa-history"></i> Transactions Log
                </div>
                <h1>Recharge History</h1>
                <p>View, search, reverse, or delete direct recharges dispatched by administrators or resellers.</p>
            </div>
            <div style="z-index:1; position:relative;">
                <a href="recharge.php" class="btn-add-hs">
                    <i class="fas fa-bolt"></i> Recharge Tool
                </a>
            </div>
        </div>

        <!-- Alerts -->
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
            <div class="hs-alert hs-alert-success"><i class="fas fa-check-circle"></i>Recharge record deleted successfully.</div>
        <?php endif; ?>
        <?php if (isset($_GET['msg_success'])): ?>
            <div class="hs-alert hs-alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($_GET['msg_success']) ?></div>
        <?php endif; ?>

        <!-- Stats Summary Section -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 24px;">
            <div style="background: rgba(30, 41, 59, 0.45); backdrop-filter: blur(10px); border: 1px solid var(--glass-border); border-radius: 16px; padding: 18px 22px; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #a5b4fc; letter-spacing: 0.5px; margin-bottom: 4px;">Total Sales</div>
                    <div style="font-size: 20px; font-weight: 800; color: #fff;"><?= number_format($stats_data['total_amount'], 2) ?> BDT</div>
                </div>
                <div style="background: rgba(99, 102, 241, 0.15); color: #818cf8; width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>

            <div style="background: rgba(30, 41, 59, 0.45); backdrop-filter: blur(10px); border: 1px solid var(--glass-border); border-radius: 16px; padding: 18px 22px; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #34d399; letter-spacing: 0.5px; margin-bottom: 4px;">Total Count</div>
                    <div style="font-size: 20px; font-weight: 800; color: #fff;"><?= number_format($stats_data['total_count']) ?> Recharges</div>
                </div>
                <div style="background: rgba(16, 185, 129, 0.15); color: #34d399; width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                    <i class="fas fa-receipt"></i>
                </div>
            </div>

            <div style="background: rgba(30, 41, 59, 0.45); backdrop-filter: blur(10px); border: 1px solid var(--glass-border); border-radius: 16px; padding: 18px 22px; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #fbbf24; letter-spacing: 0.5px; margin-bottom: 4px;">Paid Amount</div>
                    <div style="font-size: 20px; font-weight: 800; color: #fff;"><?= number_format($stats_data['paid_amount'], 2) ?> BDT</div>
                </div>
                <div style="background: rgba(251, 191, 36, 0.15); color: #fbbf24; width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                    <i class="fas fa-check-double"></i>
                </div>
            </div>

            <div style="background: rgba(30, 41, 59, 0.45); backdrop-filter: blur(10px); border: 1px solid var(--glass-border); border-radius: 16px; padding: 18px 22px; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #f43f5e; letter-spacing: 0.5px; margin-bottom: 4px;">Unpaid / Due</div>
                    <div style="font-size: 20px; font-weight: 800; color: #fff;"><?= number_format($stats_data['unpaid_amount'], 2) ?> BDT</div>
                </div>
                <div style="background: rgba(244, 63, 94, 0.15); color: #f43f5e; width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
            </div>
        </div>

        <!-- Mobile Filter Toggle Button -->
        <button type="button" class="mobile-filter-toggle" onclick="toggleMobileFilters()">
            <i class="fas fa-filter"></i> <span id="filterToggleText">Show Filters</span>
        </button>

        <!-- Filters Block -->
        <div class="filter-bar">
            <!-- Source Filter -->
            <div class="filter-row">
                <span class="filter-label"><i class="fas fa-sliders-h" style="font-size:12px; color:#818cf8; width: 14px;"></i> Source</span>
                <a href="<?= getFilterUrl(['source' => 'all']) ?>" class="filter-btn <?= $source_filter === 'all' ? 'active' : '' ?>">All</a>
                <a href="<?= getFilterUrl(['source' => 'company']) ?>" class="filter-btn <?= $source_filter === 'company' ? 'active' : '' ?>">Company Admin</a>
                <a href="<?= getFilterUrl(['source' => 'reseller']) ?>" class="filter-btn <?= $source_filter === 'reseller' ? 'active' : '' ?>">Resellers</a>
            </div>

            <!-- Creator/Recharged By Filter -->
            <div class="filter-row">
                <span class="filter-label"><i class="fas fa-user-shield" style="font-size:12px; color:#a78bfa; width: 14px;"></i> Recharged By</span>
                <select class="filter-btn" style="background: rgba(15, 23, 42, 0.45); color: var(--text-muted); border: 1px solid var(--glass-border); padding: 8px 16px; border-radius: 12px; outline: none; cursor: pointer; font-size: 12.5px; font-weight: 600;" onchange="applyCreatorFilter(this.value)">
                    <option value="all" style="background:#1e293b; color:#fff;">All Creators</option>
                    <?php foreach ($all_creators as $c): 
                        $c_val = $c['reseller'];
                        $c_disp = $c_val;
                        if ($c_val === 'SELF') {
                            $c_disp = 'Company (Self)';
                        } elseif (preg_match('/Company Admin \((.*?)\)/', $c_val, $matches)) {
                            $c_disp = 'Company (' . htmlspecialchars($matches[1]) . ')';
                        } elseif ($c_val === 'SELF-PUBLIC') {
                            $c_disp = 'Public Portal';
                        }
                    ?>
                        <option value="<?= htmlspecialchars($c_val) ?>" <?= ($creator_filter === $c_val) ? 'selected' : '' ?> style="background:#1e293b; color:#fff;"><?= htmlspecialchars($c_disp) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Date Filter -->
            <div class="filter-row">
                <span class="filter-label"><i class="fas fa-calendar-alt" style="font-size:12px; color:#60a5fa; width: 14px;"></i> Date</span>
                <a href="<?= getFilterUrl(['filter' => 'all']) ?>" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">All Time</a>
                <a href="<?= getFilterUrl(['filter' => 'today']) ?>" class="filter-btn <?= $filter === 'today' ? 'active' : '' ?>">Today</a>
                <a href="<?= getFilterUrl(['filter' => 'month']) ?>" class="filter-btn <?= $filter === 'month' ? 'active' : '' ?>">This Month</a>
                <a href="<?= getFilterUrl(['filter' => 'custom']) ?>" class="filter-btn <?= $filter === 'custom' ? 'active' : '' ?>" onclick="document.getElementById('custom_dates').style.display='flex'; return false;">Custom</a>
                
                <div id="custom_dates" style="display: <?= $filter === 'custom' ? 'flex' : 'none' ?>; gap: 8px; align-items: center; margin-left: 10px;">
                    <input type="date" id="start_date" value="<?= $start_date ?? '' ?>" class="date-input">
                    <span style="color: var(--text-muted); font-size: 13px;">to</span>
                    <input type="date" id="end_date" value="<?= $end_date ?? '' ?>" class="date-input">
                    <button onclick="applyCustomFilter()" class="search-btn" style="padding: 7px 14px; font-size: 12.5px; border-radius: 8px;">Apply</button>
                </div>
            </div>

            <!-- Status Filter -->
            <div class="filter-row">
                <span class="filter-label"><i class="fas fa-info-circle" style="font-size:12px; color:#34d399; width: 14px;"></i> Status</span>
                <a href="<?= getFilterUrl(['status' => 'all']) ?>" class="filter-btn <?= $status_filter === 'all' ? 'active' : '' ?>">All</a>
                <a href="<?= getFilterUrl(['status' => 'paid']) ?>" class="filter-btn <?= $status_filter === 'paid' ? 'active' : '' ?>">Paid</a>
                <a href="<?= getFilterUrl(['status' => 'unpaid']) ?>" class="filter-btn <?= $status_filter === 'unpaid' ? 'active' : '' ?>">Unpaid</a>
                <a href="<?= getFilterUrl(['status' => 'reversed']) ?>" class="filter-btn <?= $status_filter === 'reversed' ? 'active' : '' ?>">Reversed</a>
            </div>

            <!-- Search Filter -->
            <div class="filter-row search-row" style="margin-top:4px;">
                <span class="filter-label"><i class="fas fa-search" style="font-size:12px; color:#fbbf24; width: 14px;"></i> Search</span>
                <form method="GET" action="" style="display:flex; gap:10px; align-items:center; flex-grow:1;">
                    <?php if (isset($_GET['source'])): ?><input type="hidden" name="source" value="<?= htmlspecialchars($_GET['source']) ?>"><?php endif; ?>
                    <?php if (isset($_GET['filter'])): ?><input type="hidden" name="filter" value="<?= htmlspecialchars($_GET['filter']) ?>"><?php endif; ?>
                    <?php if (isset($_GET['status'])): ?><input type="hidden" name="status" value="<?= htmlspecialchars($_GET['status']) ?>"><?php endif; ?>
                    <?php if (isset($_GET['creator'])): ?><input type="hidden" name="creator" value="<?= htmlspecialchars($_GET['creator']) ?>"><?php endif; ?>
                    <?php if (isset($_GET['start_date'])): ?><input type="hidden" name="start_date" value="<?= htmlspecialchars($_GET['start_date']) ?>"><?php endif; ?>
                    <?php if (isset($_GET['end_date'])): ?><input type="hidden" name="end_date" value="<?= htmlspecialchars($_GET['end_date']) ?>"><?php endif; ?>

                    <div class="search-group">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search customer name, username, mobile, voucher or profile..." class="search-input">
                        <button type="submit" class="search-btn"><i class="fas fa-search"></i> Search</button>
                        <?php if ($search !== ''): ?>
                            <a href="?<?= http_build_query(array_diff_key($_GET, ['search' => ''])) ?>" class="search-btn" style="background:transparent; border: 1px solid var(--glass-border); color:var(--text-muted); padding: 8px 12px; margin-left: 6px;"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bulk Action Log Panel -->
        <div id="bulkActionsPanel" style="display:none; background:rgba(99,102,241,0.08); border:1px solid rgba(99,102,241,0.2); padding:16px 24px; border-radius:16px; margin-bottom:20px; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
            <div style="font-size:14px; font-weight:700; color:#fff;">
                <i class="fas fa-tasks" style="color:var(--primary); margin-right:6px;"></i> <span id="selectedCount">0</span> records selected
            </div>
            <div style="display:flex; gap:10px;">
                <button type="submit" form="bulkForm" name="bulk_action" value="pay" class="hs-btn-act" style="background:#10b981;">
                    <i class="fas fa-money-bill-wave"></i> Bulk Pay
                </button>
                <button type="submit" form="bulkForm" name="bulk_action" value="delete" class="hs-btn-act" style="background:#ef4444;" onclick="return confirm('Are you sure you want to permanently delete all selected recharge records? This will NOT revert customer expiry date.')">
                    <i class="fas fa-trash"></i> Bulk Delete
                </button>
            </div>
        </div>

        <!-- Detailed History Log Table -->
        <div class="hs-toolbar">
            <div class="hs-count-badge">Transaction Records</div>
        </div>

        <div class="hs-table-wrap">
            <form method="POST" id="bulkForm">
                <div class="table-scroll">
                <table class="hs-table">
                    <thead>
                        <tr>
                            <th style="width: 40px; text-align: left;">
                                <input type="checkbox" id="selectAllCheckbox" style="cursor:pointer; width:16px; height:16px;">
                            </th>
                            <th>Customer</th>
                            <th>Source</th>
                            <th>Profile</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Voucher</th>
                            <th>Status</th>
                            <th style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sales_data)): ?>
                            <tr><td colspan="9">
                                <div class="hs-empty">
                                    <i class="fas fa-ghost"></i>
                                    <p style="font-weight:600; font-size:15px;">No transactions logged</p>
                                    <p style="font-size:13px;">No history records match the current filters.</p>
                                </div>
                            </td></tr>
                        <?php else: foreach ($sales_data as $sale): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="selected_ids[]" value="<?= $sale['id'] ?>" class="record-checkbox" style="cursor:pointer; width:16px; height:16px;">
                                </td>
                                <td>
                                    <div style="font-weight:700; color:#fff; font-size:13.5px;">
                                        <?= htmlspecialchars(!empty($sale['customer_fullname']) ? $sale['customer_fullname'] : $sale['customer']) ?>
                                    </div>
                                    <div style="font-size:11.5px; color:#818cf8; margin-top:2px; font-weight:600; display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                        <span><i class="fas fa-user-circle" style="font-size:10px;"></i> <?= htmlspecialchars($sale['customer']) ?></span>
                                        <?php if (!empty($sale['customer_phone'])): ?>
                                            <span style="color:var(--text-muted); font-weight:400;"><i class="fas fa-phone-alt" style="font-size:10px;"></i> <?= htmlspecialchars($sale['customer_phone']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size:10px; color:var(--text-muted); margin-top:3px; text-transform:uppercase; letter-spacing:0.5px;">
                                        <span style="background:rgba(255,255,255,0.06); padding:2px 6px; border-radius:4px;"><?= htmlspecialchars($sale['service_type']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    $reseller = $sale['reseller'];
                                    $isCompanyAdmin = ($reseller === 'SELF' || (is_string($reseller) && strpos($reseller, 'Company Admin') !== false));
                                    ?>
                                    <?php if ($isCompanyAdmin): ?>
                                        <?php 
                                        $admin_name = 'Company';
                                        if (preg_match('/Company Admin \((.*?)\)/', $reseller, $matches)) {
                                            $admin_name = 'Company (' . htmlspecialchars($matches[1]) . ')';
                                        } elseif ($reseller === 'SELF') {
                                            $admin_name = 'Company (Self)';
                                        } else {
                                            $admin_name = htmlspecialchars($reseller);
                                        }
                                        ?>
                                        <span class="hs-profile-badge" style="background:rgba(99,102,241,0.08); color:#818cf8; border-color:rgba(99,102,241,0.15);">
                                            <i class="fas fa-building" style="font-size:9px; margin-right:3px;"></i> <?= $admin_name ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="hs-profile-badge" style="background:rgba(16,185,129,0.08); color:#34d399; border-color:rgba(16,185,129,0.15);">
                                            <i class="fas fa-user-tie" style="font-size:9px; margin-right:3px;"></i> <?= htmlspecialchars($reseller ?? 'N/A') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="hs-profile-badge">
                                        <i class="fas fa-box" style="font-size:9px;"></i>
                                        <?= htmlspecialchars($sale['profile']) ?>
                                    </span>
                                </td>
                                <td><strong><?= number_format($sale['price'], 2) ?> BDT</strong></td>
                                <td>
                                    <div style="font-weight:700; font-size:13px;"><?= date("d M, Y", strtotime($sale['date'])) ?></div>
                                    <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"><?= date("h:i A", strtotime($sale['date'])) ?></div>
                                </td>
                                <td style="font-family:monospace; font-weight:700; letter-spacing:1px; color:#fff; font-size:12px;"><?= htmlspecialchars($sale['voucher_code'] ?? '-') ?></td>
                                <td>
                                    <?php if ($sale['reversed'] == 1): ?>
                                        <span class="hs-profile-badge" style="background:rgba(239,68,68,0.1); color:#ef4444; border-color:rgba(239,68,68,0.15);">REVERSED</span>
                                        <?php if ($sale['reversal_reason']): ?>
                                            <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;" title="<?= htmlspecialchars($sale['reversal_reason']) ?>">
                                                <i class="fas fa-info-circle"></i> <?= htmlspecialchars(substr($sale['reversal_reason'], 0, 30)) ?>...
                                            </div>
                                        <?php endif; ?>
                                    <?php elseif (($sale['payment_status'] ?? 'paid') === 'unpaid'): ?>
                                        <span id="status-badge-<?= $sale['id'] ?>" class="hs-profile-badge" style="background:rgba(239, 68, 68, 0.08); color: #ef4444; border-color:rgba(239, 68, 68, 0.15);">
                                            <i class="fas fa-clock" style="font-size:9px;"></i> UNPAID
                                        </span>
                                    <?php else: ?>
                                        <span class="hs-profile-badge" style="background:rgba(16,185,129,0.08); color:#10b981; border-color:rgba(16,185,129,0.15);"><i class="fas fa-check-circle" style="font-size:9px; margin-right:3px;"></i> Paid</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display:flex; gap:6px; justify-content:center; align-items:center;" id="actions-<?= $sale['id'] ?>">
                                        <a href="<?= function_exists('base_url') ? base_url('company/billing/print_invoice?id=' . $sale['id']) : 'billing/print_invoice.php?id=' . $sale['id'] ?>" target="_blank" class="hs-btn-act" style="background: #6366f1;" title="Print or Download Invoice">
                                            <i class="fas fa-file-invoice"></i> Invoice
                                        </a>
                                        <?php if ($sale['reversed'] != 1): ?>
                                            <?php if (($sale['payment_status'] ?? 'paid') === 'unpaid'): ?>
                                                <button type="button" class="hs-btn-act" style="background: #10b981;" onclick="markAsPaid(<?= $sale['id'] ?>, '<?= htmlspecialchars($sale['customer']) ?>', <?= $sale['price'] ?>, this)">
                                                    <i class="fas fa-money-bill-wave"></i> Pay
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" class="hs-btn-act" style="background: #f97316;" onclick="showReverseModal(<?= $sale['id'] ?>, '<?= htmlspecialchars($sale['customer']) ?>', <?= $sale['price'] ?>, '<?= htmlspecialchars($sale['profile']) ?>')">
                                                <i class="fas fa-undo"></i> Reverse
                                            </button>
                                        <?php endif; ?>
                                        <a href="recharge_history.php?delete=<?= $sale['id'] ?>" class="hs-btn-act" style="background: #ef4444;" onclick="return confirm('Are you sure you want to permanently delete this recharge record? This will NOT revert customer expiry date.')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
                </div>
            </form>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="pagination-container" style="margin-bottom: 24px;">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>" class="pagination-link">&laquo; Prev</a>
                <?php endif; ?>

                <?php
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                for ($i = $start; $i <= $end; $i++):
                ?>
                    <a href="?page=<?= $i ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>" class="pagination-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>" class="pagination-link">Next &raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Reverse Modal -->
    <div id="reverseModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; align-items: center; justify-content: center;">
        <div class="modal-content" style="background: #1f2937; border-radius: 12px; padding: 24px; max-width: 400px; width: 90%; border: 1px solid var(--glass-border);">
            <h3 style="margin: 0 0 16px 0; color: white; font-size: 18px;">
                <i class="fas fa-exclamation-triangle" style="color: #ef4444;"></i> Reverse Recharge
            </h3>
            <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">
                Are you sure you want to reverse this recharge? The amount will be deducted from your income.
            </p>
            <div style="background: rgba(0,0,0,0.2); padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="color: var(--text-muted); font-size: 13px;">Customer:</span>
                    <span style="color: white; font-weight: 600;" id="modal_customer"></span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="color: var(--text-muted); font-size: 13px;">Profile:</span>
                    <span style="color: white;" id="modal_profile"></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted); font-size: 13px;">Amount:</span>
                    <span style="color: #ef4444; font-weight: 600;" id="modal_amount"></span>
                </div>
            </div>
            <form id="reverseForm" method="post" action="<?= function_exists('base_url') ? base_url('company/recharge_reverse_process') : 'recharge_reverse_process.php' ?>">
                <input type="hidden" name="sale_id" id="sale_id">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase;">Reason for reversal *</label>
                    <textarea name="reason" id="reason" rows="3" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(15,23,42,0.3); color: white; font-size: 14px; resize: none;" placeholder="Enter reason..."></textarea>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="button" onclick="closeReverseModal()" style="flex: 1; padding: 10px; background: transparent; border: 1px solid var(--glass-border); color: var(--text-muted); border-radius: 6px; cursor: pointer;">Cancel</button>
                    <button type="submit" style="flex: 1; padding: 10px; background: #ef4444; border: none; color: white; border-radius: 6px; cursor: pointer; font-weight: 600;">Confirm Reverse</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showReverseModal(id, customer, amount, profile) {
            document.getElementById('sale_id').value = id;
            document.getElementById('modal_customer').textContent = customer;
            document.getElementById('modal_profile').textContent = profile;
            document.getElementById('modal_amount').textContent = 'Tk. ' + amount;
            document.getElementById('reason').value = '';
            document.getElementById('reverseModal').style.display = 'flex';
        }

        function markAsPaid(saleId, customer, amount, btn) {
            if (!confirm(`Are you sure you want to mark the Tk. ${amount} recharge for ${customer} as PAID?`)) {
                return;
            }

            const originalContent = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            const formData = new FormData();
            formData.append('sale_id', saleId);

            fetch('<?= function_exists("base_url") ? base_url("company/api/mark_as_paid.php") : "api/mark_as_paid.php" ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Update Status Badge
                    const badge = document.getElementById(`status-badge-${saleId}`);
                    if (badge) {
                        badge.style.background = 'rgba(16,185,129,0.08)';
                        badge.style.borderColor = 'rgba(16,185,129,0.15)';
                        badge.style.color = '#10b981';
                        badge.innerHTML = '<i class="fas fa-check-circle"></i> Paid';
                    }
                    // Remove Pay Button
                    btn.remove();
                } else {
                    alert('Error: ' + data.message);
                    btn.disabled = false;
                    btn.innerHTML = originalContent;
                }
            })
            .catch(err => {
                alert('Request failed: ' + err);
                btn.disabled = false;
                btn.innerHTML = originalContent;
            });
        }

        function closeReverseModal() {
            document.getElementById('reverseModal').style.display = 'none';
        }

        function applyCustomFilter() {
            const start = document.getElementById('start_date').value;
            const end = document.getElementById('end_date').value;
            if (start && end) {
                const urlParams = new URLSearchParams(window.location.search);
                urlParams.set('filter', 'custom');
                urlParams.set('start_date', start);
                urlParams.set('end_date', end);
                window.location.search = urlParams.toString();
            }
        }

        function applyCreatorFilter(value) {
            const urlParams = new URLSearchParams(window.location.search);
            if (value === 'all') {
                urlParams.delete('creator');
            } else {
                urlParams.set('creator', value);
            }
            window.location.search = urlParams.toString();
        }

        // Close modal when clicking outside
        document.getElementById('reverseModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReverseModal();
            }
        });

        // Bulk Actions Select All & Panel Toggle
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        const recordCheckboxes = document.querySelectorAll('.record-checkbox');
        const bulkActionsPanel = document.getElementById('bulkActionsPanel');
        const selectedCount = document.getElementById('selectedCount');

        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                recordCheckboxes.forEach(cb => {
                    cb.checked = selectAllCheckbox.checked;
                });
                toggleBulkPanel();
            });
        }

        recordCheckboxes.forEach(cb => {
            cb.addEventListener('change', toggleBulkPanel);
        });

        function toggleBulkPanel() {
            const checkedBoxes = document.querySelectorAll('.record-checkbox:checked');
            const count = checkedBoxes.length;
            if (selectedCount) selectedCount.textContent = count;
            
            if (bulkActionsPanel) {
                if (count > 0) {
                    bulkActionsPanel.style.display = 'flex';
                } else {
                    bulkActionsPanel.style.display = 'none';
                }
            }
        }

        function toggleMobileFilters() {
            const filterBar = document.querySelector('.filter-bar');
            const toggleText = document.getElementById('filterToggleText');
            const icon = document.querySelector('.mobile-filter-toggle i');
            
            if (filterBar.classList.contains('show')) {
                filterBar.classList.remove('show');
                toggleText.textContent = 'Show Filters';
                icon.className = 'fas fa-filter';
            } else {
                filterBar.classList.add('show');
                toggleText.textContent = 'Hide Filters';
                icon.className = 'fas fa-times';
            }
        }
    </script>
</body>
</html>
