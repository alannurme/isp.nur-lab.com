<?php
// company/api/get_reseller_details.php — Return JSON reseller details
if (session_status() === PHP_SESSION_NONE) { session_start(); }

header('Content-Type: application/json');

$project_root = defined('ROOTPATH') ? ROOTPATH : realpath(__DIR__ . '/../../../../') . '/';

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (empty($_SESSION['user_logged_in']) && empty($_SESSION['admin_logged_in'])) {
    echo json_encode(['error' => 'Unauthorized access. Please log in first.']);
    exit;
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
$reseller_id = $_GET['id'] ?? null;

if (!$reseller_id) {
    echo json_encode(['success' => false, 'message' => 'Reseller ID required']);
    exit;
}

// Fetch Reseller Info
$reseller = $db->fetchOne("SELECT username FROM users WHERE id = ? AND company_id = ? AND role = 'reseller'", [$reseller_id, $company_id]);
if (!$reseller) {
    echo json_encode(['success' => false, 'message' => 'Reseller not found']);
    exit;
}
$username = $reseller['username'];

// 1. Fetch Users created by this reseller
$users = $db->fetchAll("
    SELECT id, username, fullname, phone, status, expiry_date, connection_type 
    FROM users 
    WHERE reseller_id = ? AND company_id = ? AND role = 'customer'
    ORDER BY created_at DESC
", [$reseller_id, $company_id]);

// 2. Fetch Sales Summary (By Profile)
$sales_summary = $db->fetchAll("
    SELECT profile, price, COUNT(*) as count, SUM(price) as total_revenue
    FROM sales 
    WHERE reseller = ? AND company_id = ? AND reversed = 0
    GROUP BY profile, price
", [$username, $company_id]);

// 3. Fetch Voucher Inventory Summary (Unused)
$voucher_inventory = $db->fetchAll("
    SELECT profile_name, price, COUNT(*) as count 
    FROM vouchers 
    WHERE (assigned_to = ? OR assigned_to = ?) AND company_id = ? AND status = 'unused'
    GROUP BY profile_name, price
", [$username, $reseller_id, $company_id]);

// 4. Fetch Payment History
$payment_history = $db->fetchAll("
    SELECT id, amount, payment_method, payment_date, notes
    FROM reseller_payments
    WHERE reseller_name = ? AND company_id = ?
    ORDER BY payment_date DESC
", [$username, $company_id]);

// 5. Seasonal Sales Summary (Revenue)
$this_month_start = date('Y-m-01 00:00:00');
$last_month_start = date('Y-m-01 00:00:00', strtotime('first day of last month'));
$last_month_end = date('Y-m-t 23:59:59', strtotime('last day of last month'));
$this_year_start = date('Y-01-01 00:00:00');

$sales_this_month = $db->fetchOne("SELECT SUM(price) as total FROM sales WHERE reseller = ? AND company_id = ? AND date >= ? AND reversed = 0", [$username, $company_id, $this_month_start])['total'] ?? 0;
$sales_last_month = $db->fetchOne("SELECT SUM(price) as total FROM sales WHERE reseller = ? AND company_id = ? AND date >= ? AND date <= ? AND reversed = 0", [$username, $company_id, $last_month_start, $last_month_end])['total'] ?? 0;
$sales_this_year = $db->fetchOne("SELECT SUM(price) as total FROM sales WHERE reseller = ? AND company_id = ? AND date >= ? AND reversed = 0", [$username, $company_id, $this_year_start])['total'] ?? 0;

echo json_encode([
    'success' => true,
    'data' => [
        'users' => $users,
        'sales_summary' => $sales_summary,
        'voucher_inventory' => $voucher_inventory,
        'payment_history' => $payment_history,
        'seasonal_sales' => [
            'this_month' => (float)$sales_this_month,
            'last_month' => (float)$sales_last_month,
            'this_year' => (float)$sales_this_year
        ]
    ]
]);