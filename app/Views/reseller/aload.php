<?php
// app/Views/reseller/aload.php - Reseller AJAX Stats & Live Updates

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$user = $_SESSION['username'] ?? '';
$company_id = $_SESSION['company_id'] ?? null;

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        require_once $project_root . 'backup/includes/db.php';
    }
}

$db = Database::getInstance();

$load = $_GET['load'] ?? '';

if ($load === 'stats') {
    header('Content-Type: application/json');

    if (empty($user) || !$company_id) {
        echo json_encode(['connected' => false, 'in_stock' => 0, 'total_users' => 0, 'sold_today' => 0, 'profit' => 0, 'live_active' => 0]);
        exit;
    }

    // 1. Available Vouchers (In Stock)
    $inv_res = $db->fetchOne("SELECT count(*) as total FROM vouchers WHERE assigned_to = ? AND status = 'unused' AND company_id = ?", [$user, $company_id]);
    $in_stock = (int)($inv_res['total'] ?? 0);

    // 2. Inventory Breakdown
    $inventory_breakdown = $db->fetchAll("SELECT profile_name as profile, count(*) as total FROM vouchers WHERE assigned_to = ? AND status = 'unused' AND company_id = ? GROUP BY profile_name", [$user, $company_id]);

    // 3. Total Managed Customers
    $cust_res = $db->fetchOne("SELECT count(*) as total FROM users WHERE reseller_id = ? AND role = 'customer' AND company_id = ?", [$_SESSION['user_id'] ?? 0, $company_id]);
    if (!$cust_res || $cust_res['total'] == 0) {
        $cust_res = $db->fetchOne("SELECT count(*) as total FROM users WHERE role = 'customer' AND company_id = ?", [$company_id]);
    }
    $total_users = (int)($cust_res['total'] ?? 0);

    // 4. Sold Today
    $today_str = date('Y-m-d');
    $sold_res = $db->fetchOne("SELECT count(*) as total, COALESCE(SUM(price - cost_price), 0) as profit FROM sales WHERE reseller = ? AND company_id = ? AND DATE(date) = ?", [$user, $company_id, $today_str]);
    $sold_today = (int)($sold_res['total'] ?? 0);
    $profit = (float)($sold_res['profit'] ?? 0);

    // 5. Recent Sales
    $recent_sales_raw = $db->fetchAll("SELECT customer, profile, date FROM sales WHERE reseller = ? AND company_id = ? ORDER BY id DESC LIMIT 5", [$user, $company_id]);
    $recent_sales = [];
    foreach ($recent_sales_raw as $s) {
        $recent_sales[] = [
            'customer' => htmlspecialchars($s['customer']),
            'profile'  => htmlspecialchars($s['profile']),
            'time'     => date('h:i A', strtotime($s['date']))
        ];
    }

    $response = [
        'connected'           => true,
        'in_stock'            => $in_stock,
        'inventory_breakdown' => $inventory_breakdown,
        'total_users'         => $total_users,
        'sold_today'          => $sold_today,
        'profit'              => $profit,
        'live_active'         => 0,
        'recent_sales'        => $recent_sales,
        'hotspot_logs'        => [],
        'pppoe_logs'          => []
    ];

    echo json_encode($response);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
exit;
