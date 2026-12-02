<?php
// app/Views/company/api/check_mac_autologin.php — Check MAC Address for Auto-Login
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$db = \Config\Database::connect();
$mac = isset($_GET['mac']) ? trim($_GET['mac']) : (isset($_POST['mac']) ? trim($_POST['mac']) : '');

if (empty($mac)) {
    echo json_encode(['status' => 'error', 'message' => 'MAC address is required']);
    exit;
}

// Clean up MAC format (uppercase, without separators)
$clean_mac = strtoupper(str_replace(['-', ':', '.'], '', $mac));

// 1. Check users table for matching customer MAC address
$customer = null;
try {
    $query = "SELECT username, COALESCE(password_raw, password) AS password, status FROM users 
              WHERE REPLACE(REPLACE(REPLACE(UPPER(mac_address), '-', ''), ':', ''), '.', '') = ? 
              AND status = 'active' LIMIT 1";
    $customer = $db->query($query, [$clean_mac])->getRowArray();
} catch (\Throwable $e) {}

if ($customer && !empty($customer['username'])) {
    echo json_encode([
        'status'   => 'success',
        'username' => $customer['username'],
        'password' => $customer['password'] ?? ''
    ]);
    exit;
}

// 2. Check vouchers table if mac_address column exists in the installation
$voucher = null;
try {
    // Check if mac_address column exists in vouchers table
    $hasVoucherMac = $db->query("SHOW COLUMNS FROM vouchers LIKE 'mac_address'")->getRowArray();
    if ($hasVoucherMac) {
        $vQuery = "SELECT code, COALESCE(password, code) as password, status FROM vouchers 
                   WHERE REPLACE(REPLACE(REPLACE(UPPER(mac_address), '-', ''), ':', ''), '.', '') = ? 
                   AND status = 'active' LIMIT 1";
        $voucher = $db->query($vQuery, [$clean_mac])->getRowArray();
    }
} catch (\Throwable $e) {}

if ($voucher && !empty($voucher['code'])) {
    echo json_encode([
        'status'   => 'success',
        'username' => $voucher['code'],
        'password' => $voucher['password'] ?? $voucher['code']
    ]);
    exit;
}

echo json_encode([
    'status'  => 'error',
    'message' => 'MAC address not registered or inactive'
]);
exit;


