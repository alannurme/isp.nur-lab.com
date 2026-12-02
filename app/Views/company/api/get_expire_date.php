<?php
// app/Views/company/api/get_expire_date.php — Fetch expiration date for Hotspot users & vouchers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$db = \Config\Database::connect();
$username = isset($_GET['name']) ? trim($_GET['name']) : (isset($_GET['username']) ? trim($_GET['username']) : (isset($_POST['username']) ? trim($_POST['username']) : ''));

if (empty($username)) {
    echo json_encode(['status' => 'error', 'message' => 'Username is required']);
    exit;
}

$formatDate = function($timestamp) {
    return date('d M Y, h:i A', $timestamp);
};

// 1. Check users table
$user = null;
try {
    $user = $db->query("SELECT * FROM users WHERE username = ? LIMIT 1", [$username])->getRowArray();
} catch (\Throwable $e) {}

if ($user) {
    $expiry = $user['expiry_date'] ?? $user['expire_date'] ?? $user['expiration_date'] ?? $user['valid_until'] ?? null;
    if ($expiry && $expiry !== '0000-00-00 00:00:00' && $expiry !== '0000-00-00') {
        $timestamp = strtotime($expiry);
        if ($timestamp) {
            echo json_encode([
                'status'      => 'success',
                'username'    => $username,
                'expire_date' => $formatDate($timestamp),
                'raw_date'    => date('Y-m-d H:i:s', $timestamp)
            ]);
            exit;
        }
    }
}

// 2. Check vouchers table
$voucher = null;
try {
    $voucher = $db->query("SELECT * FROM vouchers WHERE code = ? LIMIT 1", [$username])->getRowArray();
} catch (\Throwable $e) {}

if ($voucher) {
    $expiry = $voucher['expiry_date'] ?? $voucher['expire_date'] ?? $voucher['expiration_date'] ?? null;
    if ($expiry && $expiry !== '0000-00-00 00:00:00' && $expiry !== '0000-00-00') {
        $timestamp = strtotime($expiry);
        if ($timestamp) {
            echo json_encode([
                'status'      => 'success',
                'username'    => $username,
                'expire_date' => $formatDate($timestamp),
                'raw_date'    => date('Y-m-d H:i:s', $timestamp)
            ]);
            exit;
        }
    }

    // Calculated expiry from used_at / created_at + validity
    $used_at = $voucher['used_at'] ?? $voucher['created_at'] ?? null;
    $validity = $voucher['validity'] ?? $voucher['profile_validity'] ?? null;
    $validity_unit = strtolower($voucher['validity_unit'] ?? 'days');

    if ($used_at && $validity) {
        $base_time = strtotime($used_at);
        if ($base_time) {
            $multiplier = 86400; // default days
            if (strpos($validity_unit, 'hour') !== false || $validity_unit === 'h') {
                $multiplier = 3600;
            } elseif (strpos($validity_unit, 'month') !== false || $validity_unit === 'm') {
                $multiplier = 86400 * 30;
            }
            $calculated_expiry = $base_time + ($validity * $multiplier);
            echo json_encode([
                'status'      => 'success',
                'username'    => $username,
                'expire_date' => $formatDate($calculated_expiry),
                'raw_date'    => date('Y-m-d H:i:s', $calculated_expiry)
            ]);
            exit;
        }
    }
}

// 3. Fallback if no specific expiration date was found
echo json_encode([
    'status'      => 'success',
    'username'    => $username,
    'expire_date' => 'Unlimited / N/A'
]);
exit;
