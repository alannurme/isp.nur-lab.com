<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    header("Location: " . (function_exists('base_url') ? base_url('login') : "../index.php"));
    exit;
}

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'includes/db.php')) {
    require_once $project_root . 'includes/db.php';
} elseif (file_exists(__DIR__ . '/../../includes/db.php')) {
    require_once __DIR__ . '/../../includes/db.php';
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];
$user_id    = $_SESSION['user_id'];

// Get Request Parameters
$type       = $_GET['type'] ?? 'subscription';
$gateway    = strtolower($_GET['gateway'] ?? 'uddoktapay');
$period     = $_GET['period'] ?? 'monthly';
$package_id = (int)($_GET['package_id'] ?? 0);
$sms_amount = (float)($_GET['sms_amount'] ?? 0);

$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
if (!$company) {
    die("Company not found.");
}

$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$user_id]);

$amount = 0;
$product_name = 'Subscription Payment';
$payment_type = 'company_subscription';
$metadata = [
    'company_id' => $company_id,
    'user_id'    => $user_id,
    'type'       => $type,
    'period'     => $period,
    'gateway'    => $gateway
];

if ($type === 'subscription') {
    $pkg = $db->fetchOne("SELECT * FROM packages WHERE id = ?", [$package_id]);
    if (!$pkg) {
        die("Invalid Package Selected.");
    }

    $raw_amount = ($period === 'yearly') ? (float)($pkg['yearly_price'] ?? ($pkg['price'] * 12)) : (float)$pkg['price'];
    
    // Check for Coupon Code Discount
    $coupon_code = trim($_GET['coupon_code'] ?? '');
    $coupon_discount = 0.00;
    if (!empty($coupon_code)) {
        $coupon = $db->fetchOne("SELECT * FROM coupons WHERE UPPER(code) = ? AND status = 'active'", [strtoupper($coupon_code)]);
        if ($coupon) {
            $today = date('Y-m-d');
            $expired = !empty($coupon['expiry_date']) && $coupon['expiry_date'] < $today;
            $maxed = ((int)$coupon['max_uses'] > 0 && (int)$coupon['used_count'] >= (int)$coupon['max_uses']);
            
            $target_ok = true;
            if (($coupon['target_type'] ?? 'all') !== 'all') {
                $allowed = explode(',', $coupon['target_companies'] ?? '');
                if (!in_array($company_id, $allowed)) $target_ok = false;
            }
            
            $package_target_ok = true;
            if (($coupon['package_target_type'] ?? 'all') !== 'all') {
                $allowed_pkgs = explode(',', $coupon['target_packages'] ?? '');
                if (!in_array($package_id, $allowed_pkgs)) $package_target_ok = false;
            }

            if (!$expired && !$maxed && $target_ok && $package_target_ok) {
                if (($coupon['type'] ?? 'percentage') === 'percentage') {
                    $coupon_discount = $raw_amount * ((float)$coupon['value'] / 100);
                } else {
                    $coupon_discount = (float)$coupon['value'];
                }
                $coupon_discount = min($coupon_discount, $raw_amount);
                $metadata['coupon_code'] = $coupon['code'];
                $metadata['discount'] = round($coupon_discount, 2);
            }
        }
    }

    // Check for active subscription to calculate Pro-Rata Credit Discount
    $latest_active = $db->fetchOne("SELECT * FROM subscriptions WHERE company_id = ? AND status = 'active' ORDER BY end_date DESC LIMIT 1", [$company_id]);
    $pro_rata_credit = 0;
    if ($latest_active && strtotime($latest_active['end_date']) > time() && $latest_active['package_id'] != $package_id) {
        $sub_start = strtotime($latest_active['start_date']);
        $sub_end = strtotime($latest_active['end_date']);
        $total_duration = max(1, $sub_end - $sub_start);
        $remaining_duration = max(0, $sub_end - time());
        if ($remaining_duration > 0 && $latest_active['price'] > 0) {
            $unused_ratio = $remaining_duration / $total_duration;
            $pro_rata_credit = round($latest_active['price'] * $unused_ratio, 2);
        }
    }

    $amount = max(1, $raw_amount - $coupon_discount - $pro_rata_credit);
    $product_name = "Subscription: " . $pkg['name'] . " (" . ucfirst($period) . ")";
    if ($coupon_discount > 0) {
        $product_name .= " (Coupon Discount -৳" . number_format($coupon_discount, 2) . ")";
    }
    if ($pro_rata_credit > 0) {
        $product_name .= " (Pro-Rata Credit -৳" . number_format($pro_rata_credit, 2) . ")";
    }
    $payment_type = 'company_subscription';

    $metadata['package_id']      = $package_id;
    $metadata['package_name']    = $pkg['name'];
    $metadata['pro_rata_credit'] = $pro_rata_credit;
} elseif ($type === 'sms_recharge') {
    if ($sms_amount <= 0) {
        die("Invalid SMS Recharge Amount.");
    }
    $rate_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_price'");
    $sms_rate = $rate_row ? (float)$rate_row['setting_value'] : 0.50;
    $amount = round($sms_amount * $sms_rate, 2);
    $product_name = "SMS Recharge (" . number_format($sms_amount) . " SMS): ৳" . number_format($amount, 2);
    $payment_type = 'company_sms_recharge';
    $metadata['sms_amount'] = $sms_amount;
} else {
    die("Invalid Payment Type.");
}

if ($amount <= 0) {
    die("Invalid payment amount.");
}

// Generate unique transaction ID
$transaction_id = 'COMP' . date('ymdHis') . rand(100, 999);
$metadata['transaction_id'] = $transaction_id;

// 1. Insert into automated_payments table
$db->exec(
    "INSERT INTO automated_payments (company_id, transaction_id, gateway_name, amount, payment_type, status, payload) VALUES (?, ?, ?, ?, ?, ?, ?)",
    [$company_id, $transaction_id, $gateway, $amount, $payment_type, 'pending', json_encode($metadata)]
);

// Base URLs
$base_url_val = function_exists('base_url') ? base_url() : '/';
$root_url = rtrim($base_url_val, '/');

$redirect_success = $root_url . "/company/settings/subscription?pay_status=success&tran_id=" . $transaction_id;
$redirect_cancel  = $root_url . "/company/settings/subscription?pay_status=cancel&tran_id=" . $transaction_id;

if ($type === 'sms_recharge') {
    $redirect_success = $root_url . "/company/sms/recharge?pay_status=success&tran_id=" . $transaction_id;
    $redirect_cancel  = $root_url . "/company/sms/recharge?pay_status=cancel&tran_id=" . $transaction_id;
}

$post_data = [
    'amount'        => number_format($amount, 2, '.', ''),
    'customerName'  => $company['company_name'],
    'customerEmail' => $company['email'] ?: ($user['email'] ?? 'admin@company.com'),
    'customerPhone' => $company['phone'] ?: ($user['phone'] ?? '01700000000'),
    'productName'   => $product_name,
    'redirect_url'  => $redirect_success,
    'cancel_url'    => $redirect_cancel,
    'metadata'      => $metadata,
    'invoice_id'    => $transaction_id
];

$response = null;

if ($gateway === 'piprapay' || $gateway === 'nurlabpay') {
    if (file_exists($project_root . 'includes/piprapay_helper.php')) {
        require_once $project_root . 'includes/piprapay_helper.php';
    } elseif (file_exists(__DIR__ . '/../../includes/piprapay_helper.php')) {
        require_once __DIR__ . '/../../includes/piprapay_helper.php';
    }

    if (class_exists('PipraPayHelper')) {
        $response = PipraPayHelper::createPayment($post_data);
        if (!empty($response['pp_id'])) {
            $db->exec("UPDATE automated_payments SET gateway_transaction_id = ? WHERE transaction_id = ?", [$response['pp_id'], $transaction_id]);
        }
    }
} else {
    // Default to UddoktaPay
    if (file_exists($project_root . 'includes/uddoktapay_helper.php')) {
        require_once $project_root . 'includes/uddoktapay_helper.php';
    } elseif (file_exists(__DIR__ . '/../../includes/uddoktapay_helper.php')) {
        require_once __DIR__ . '/../../includes/uddoktapay_helper.php';
    }

    if (class_exists('UddoktaPayHelper')) {
        $response = UddoktaPayHelper::createPayment($post_data);
    }
}

if (isset($response['status']) && $response['status'] === true && isset($response['payment_url'])) {
    header("Location: " . $response['payment_url']);
    exit;
} elseif (isset($response['payment_url'])) {
    header("Location: " . $response['payment_url']);
    exit;
} else {
    $db->exec("DELETE FROM automated_payments WHERE transaction_id = ?", [$transaction_id]);
    die("Payment Initialization Failed: " . ($response['message'] ?? ($response['error'] ?? 'Unable to connect to gateway')));
}