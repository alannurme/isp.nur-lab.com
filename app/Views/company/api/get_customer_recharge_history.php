<?php
// company/api/get_customer_recharge_history.php — Return Customer Recharge History JSON
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_logged_in']) || !in_array($_SESSION['role'] ?? '', ['company_admin', 'manager', 'admin', 'superadmin', 'reseller'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$db = \Config\Database::connect();
$company_id = $_SESSION['company_id'] ?? null;

if (!$company_id) {
    echo json_encode(['success' => false, 'message' => 'Company ID not found in session.']);
    exit;
}

// Ensure correct timezone context
$comp = $db->query("SELECT timezone FROM companies WHERE id = ?", [$company_id])->getRowArray();
$company_tz = !empty($comp['timezone']) ? $comp['timezone'] : (!empty($_SESSION['timezone']) ? $_SESSION['timezone'] : 'Asia/Dhaka');
date_default_timezone_set($company_tz);

$username = trim($_GET['username'] ?? $_POST['username'] ?? '');

if (empty($username)) {
    echo json_encode(['success' => false, 'message' => 'Username parameter is required.']);
    exit;
}

try {
    $sales = $db->query(
        "SELECT id, reseller, customer, profile, price, service_type, voucher_code, comment, date, payment_status, reversed 
         FROM sales 
         WHERE company_id = ? AND customer = ? 
         ORDER BY date DESC LIMIT 100",
        [$company_id, $username]
    )->getResultArray();

    if (!empty($sales)) {
        foreach ($sales as &$s) {
            $s['formatted_date'] = !empty($s['date']) ? date("d M, Y h:i A", strtotime($s['date'])) : 'N/A';
        }
        unset($s);
    }

    echo json_encode([
        'success' => true,
        'data'    => $sales ?: []
    ]);
} catch (\Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database query error: ' . $e->getMessage()
    ]);
}