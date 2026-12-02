<?php
// app/Views/company/api/get_customer_usage_logs.php — Fetch customer usage logs with date filter & pagination JSON
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');

if (empty($_SESSION['user_logged_in']) && empty($_SESSION['admin_logged_in'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access.']);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    } elseif (file_exists(FCPATH . '../includes/db.php')) {
        require_once FCPATH . '../includes/db.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;
$customer_id = (int)($_GET['id'] ?? $_GET['customer_id'] ?? 0);

if (!$customer_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid customer ID']);
    exit;
}

$customer = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ? AND role = 'customer'", [$customer_id, $company_id]);
if (!$customer) {
    echo json_encode(['success' => false, 'error' => 'Customer not found']);
    exit;
}

if (!function_exists('format_bytes_api')) {
    function format_bytes_api($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

$uname = $customer['username'];
$from_date = trim($_GET['from_date'] ?? '');
$to_date = trim($_GET['to_date'] ?? '');

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = max(1, (int)($_GET['limit'] ?? 10));
$offset = ($page - 1) * $limit;

$where_clauses = ["username = ?"];
$params = [$uname];

if (!empty($from_date)) {
    $where_clauses[] = "usage_date >= ?";
    $params[] = $from_date;
}
if (!empty($to_date)) {
    $where_clauses[] = "usage_date <= ?";
    $params[] = $to_date;
}

$where_sql = implode(' AND ', $where_clauses);

$total_records = 0;
$daily_records = [];

try {
    $count_res = $db->fetchOne("SELECT COUNT(*) as cnt FROM user_usage_logs WHERE {$where_sql}", $params);
    $total_records = (int)($count_res['cnt'] ?? 0);

    $query_params = array_merge($params, [$limit, $offset]);
    $logs = $db->fetchAll("SELECT * FROM user_usage_logs WHERE {$where_sql} ORDER BY usage_date DESC LIMIT ? OFFSET ?", $query_params);

    if (!empty($logs)) {
        foreach ($logs as $log) {
            $dl = (float)($log['download_bytes'] ?? $log['bytes_out'] ?? 0);
            $ul = (float)($log['upload_bytes'] ?? $log['bytes_in'] ?? 0);
            $uDate = $log['usage_date'] ?? date('Y-m-d', strtotime($log['created_at'] ?? 'now'));

            $daily_records[] = [
                'date' => $uDate,
                'download' => format_bytes_api($dl),
                'upload' => format_bytes_api($ul),
                'total' => format_bytes_api($dl + $ul),
                'session_time' => $log['session_time'] ?? '-'
            ];
        }
    }
} catch (\Throwable $e) {}

// Fallback/Supplement from active session cache if table empty and page == 1
if (empty($daily_records) && $page == 1 && empty($from_date) && empty($to_date)) {
    try {
        $cache = $db->fetchOne("SELECT * FROM user_traffic_cache_v2 WHERE username = ?", [$uname]);
        if ($cache) {
            $today_dl = (float)($cache['download_bytes'] ?? 0);
            $today_ul = (float)($cache['upload_bytes'] ?? 0);

            $daily_records[] = [
                'date' => date('Y-m-d'),
                'download' => format_bytes_api($today_dl),
                'upload' => format_bytes_api($today_ul),
                'total' => format_bytes_api($today_dl + $today_ul),
                'session_time' => 'Active Session'
            ];
            $total_records = 1;
        }
    } catch (\Throwable $e) {}
}

$total_pages = ceil(max($total_records, 1) / $limit);

echo json_encode([
    'success' => true,
    'customer' => [
        'id' => $customer['id'],
        'username' => $customer['username'],
        'fullname' => $customer['fullname']
    ],
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total_records' => $total_records,
        'total_pages' => $total_pages
    ],
    'daily_records' => $daily_records
]);
