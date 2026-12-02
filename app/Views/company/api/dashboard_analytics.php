<?php
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['company_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
session_write_close();

$cacheKey = 'company_dash_analytics_' . $company_id;
if (function_exists('cache')) {
    try {
        $cached = cache()->get($cacheKey);
        if (!empty($cached)) {
            echo $cached;
            exit;
        }
    } catch (\Throwable $e) {}
}

// 1. Last 7 Days Revenue
$revenue_data = [];
$labels = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('D', strtotime($date));
    
    $res = $db->fetchOne("SELECT SUM(price) as total FROM sales WHERE company_id = ? AND DATE(date) = ? AND reversed = 0", [$company_id, $date]);
    $revenue_data[] = (float)($res['total'] ?? 0);
}

// 2. Top 5 Selling Packages
$top_packages = $db->fetchAll("SELECT profile, COUNT(*) as sales_count, SUM(price) as total_revenue 
                               FROM sales 
                               WHERE company_id = ? AND reversed = 0 
                               GROUP BY profile 
                               ORDER BY sales_count DESC 
                               LIMIT 5", [$company_id]);

// 3. Recent Activity Logs (Last 5)
$recent_activities = [];
try {
    $recent_activities = $db->fetchAll("SELECT al.*, u.username as admin_name 
                                        FROM activity_logs al 
                                        LEFT JOIN users u ON al.user_id = u.id 
                                        WHERE al.company_id = ? 
                                        ORDER BY al.created_at DESC 
                                        LIMIT 5", [$company_id]);
} catch (Exception $e) {}

$out = json_encode([
    'success' => true,
    'revenue' => [
        'labels' => $labels,
        'data' => $revenue_data
    ],
    'top_packages' => $top_packages,
    'activities' => $recent_activities
]);
if (function_exists('cache')) {
    try { cache()->save($cacheKey, $out, 60); } catch (\Throwable $e) {}
}
echo $out;