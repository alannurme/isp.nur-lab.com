<?php
// customer/initiate_payment.php — CodeIgniter 4 Customer Payment Initiator
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'includes/csrf.php')) {
    require_once $project_root . 'includes/csrf.php';
} elseif (file_exists($project_root . 'backup/includes/csrf.php')) {
    require_once $project_root . 'backup/includes/csrf.php';
}

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (!isset($_SESSION["user_logged_in"]) || $_SESSION["role"] !== "customer") {
    $login_url = function_exists('base_url') ? base_url('login') : '../login';
    header("Location: " . $login_url);
    exit;
}

if (class_exists('CSRF') && method_exists('CSRF', 'verifyPost')) {
    CSRF::verifyPost();
}

$profile_id = $_POST['profile_id'] ?? $_GET['profile_id'] ?? null;
if (!$profile_id) {
    $redirect_url = function_exists('base_url') ? base_url('customer/buy_voucher') : 'buy_voucher.php';
    header("Location: " . $redirect_url);
    exit;
}

$db = Database::getInstance();
$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];
$company_id = $_SESSION["company_id"];

// 1. Fetch Profile Info
$profile = $db->fetchOne("SELECT * FROM voucher_profiles WHERE id = ? AND company_id = ?", [$profile_id, $company_id]);
if (!$profile) {
    die("Selected package/profile does not exist.");
}

$amount = (float)$profile['price'];
if ($amount <= 0) {
    die("Invalid package amount.");
}

// Check if gift recipient is specified
$recipient_username = $_POST['recipient_username'] ?? '';
$target_user = !empty($recipient_username) ? trim($recipient_username) : $username;

// 2. Fetch Customer & Company Info for Gateway
$customer_data = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$user_id]);
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

$full_name = ($customer_data && !empty($customer_data['fullname'])) ? $customer_data['fullname'] : $username;
$email = ($customer_data && !empty($customer_data['email'])) ? $customer_data['email'] : ($company['email'] ?? 'customer@isp.com');
$phone = ($customer_data && !empty($customer_data['phone'])) ? $customer_data['phone'] : '01700000000';

// 3. Fetch Gateway Configuration (Company vs Global)
$use_global = (bool)($company['use_global_gateways'] ?? 0);
$gw_config = [];

if ($use_global) {
    $settings_raw = $db->fetchAll("SELECT * FROM settings WHERE setting_key REGEXP '^(uddoktapay|eps|bkash|aamarpay|sslcommerz|paystation|piprapay|nurlabpay)_' OR setting_key LIKE 'company_%_gateway_enabled'");
    foreach ($settings_raw as $row) {
        $gw_config[$row['setting_key']] = $row['setting_value'];
    }
    
    $gateways_list = ['eps', 'bkash', 'piprapay', 'uddoktapay'];
    foreach ($gateways_list as $gw) {
        $super_status = $gw_config["{$gw}_status"] ?? 'disabled';
        if ($super_status === 'enabled' || $super_status === 'on') {
            $gw_config["{$gw}_status"] = 'enabled';
        } else {
            $gw_config["{$gw}_status"] = 'disabled';
        }
    }
    $target_company_id = null;
} else {
    $gw_config = $company;
    $target_company_id = $company_id;
}

// Generate unique transaction ID starting with C
$transaction_id = 'C' . date('ymdHis') . rand(100, 999);

// 4. Prepare Metadata
$metadata = [
    'profile_id' => $profile_id,
    'user_id' => $user_id,
    'username' => $username,
    'target_user' => $target_user,
    'company_id' => $company_id,
    'type' => 'customer_package_recharge',
    'use_global' => $use_global ? 1 : 0
];

// 5. Save payment transaction
$db->exec(
    "INSERT INTO automated_payments (company_id, transaction_id, amount, payment_type, status, payload) VALUES (?, ?, ?, ?, ?, ?)",
    [$company_id, $transaction_id, $amount, 'customer_package_recharge', 'pending', json_encode($metadata)]
);

$base_url_val = function_exists('base_url') ? base_url() : '/';
$root_url = rtrim($base_url_val, '/');

$post_data = [
    'full_name' => (string) $full_name,
    'email' => (string) $email,
    'amount' => number_format((float) $amount, 2, '.', ''),
    'invoice_id' => $transaction_id,
    'merchantTransactionId' => $transaction_id,
    'orderId' => 'CUST-' . $transaction_id,
    'customerName' => $full_name,
    'customerEmail' => $email,
    'customerPhone' => $phone,
    'customerAddress' => $customer_data['address'] ?? 'Customer Address',
    'productName' => $profile['name'],
    'return_type' => 'GET',
    'metadata' => array_merge($metadata, ['transaction_id' => $transaction_id]),
    'redirect_url' => $root_url . "/customer/recharge_history?pay_status=success&tran_id=" . $transaction_id,
    'return_url' => $root_url . "/customer/recharge_history?pay_status=success&tran_id=" . $transaction_id,
    'cancel_url' => $root_url . "/customer/recharge_history?pay_status=cancel&tran_id=" . $transaction_id,
    'successUrl' => $root_url . "/gateways/eps_callback.php?merchantTransactionId=" . $transaction_id,
    'failUrl' => $root_url . "/gateways/eps_callback.php?merchantTransactionId=" . $transaction_id . "&status=fail",
    'cancelUrl' => $root_url . "/gateways/eps_callback.php?merchantTransactionId=" . $transaction_id . "&status=cancel",
    'webhook_url' => $root_url . '/gateways/uddoktapay_callback.php'
];

$response = null;

if (($gw_config['eps_status'] ?? 'disabled') === 'enabled') {
    if (file_exists($project_root . 'includes/eps_helper.php')) require_once $project_root . 'includes/eps_helper.php';
    elseif (file_exists($project_root . 'backup/includes/eps_helper.php')) require_once $project_root . 'backup/includes/eps_helper.php';
    if (class_exists('EPSHelper')) {
        $response = EPSHelper::initializePayment($post_data, $target_company_id);
        if (isset($response['success']) && $response['success']) {
            $response['status'] = true;
            $response['payment_url'] = $response['redirect_url'];
        }
    }
} elseif (($gw_config['bkash_status'] ?? 'disabled') === 'enabled') {
    if (file_exists($project_root . 'includes/bkash_helper.php')) require_once $project_root . 'includes/bkash_helper.php';
    elseif (file_exists($project_root . 'backup/includes/bkash_helper.php')) require_once $project_root . 'backup/includes/bkash_helper.php';
    if (class_exists('BkashHelper')) {
        $response = BkashHelper::createPayment($post_data, $target_company_id);
        if (isset($response['paymentID'])) {
            $db->exec("UPDATE automated_payments SET gateway_transaction_id = ? WHERE transaction_id = ?", [$response['paymentID'], $transaction_id]);
        }
    }
} elseif (($gw_config['piprapay_status'] ?? 'disabled') === 'enabled') {
    if (file_exists($project_root . 'includes/piprapay_helper.php')) require_once $project_root . 'includes/piprapay_helper.php';
    elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/piprapay_helper.php')) require_once ROOTPATH . 'includes/piprapay_helper.php';
    if (class_exists('PipraPayHelper')) {
        $response = PipraPayHelper::createPayment($post_data, $target_company_id);
        if (!empty($response['pp_id'])) {
            $db->exec("UPDATE automated_payments SET gateway_transaction_id = ? WHERE transaction_id = ?", [$response['pp_id'], $transaction_id]);
        }
    }
} elseif (($gw_config['uddoktapay_status'] ?? 'disabled') === 'enabled') {
    if (file_exists($project_root . 'includes/uddoktapay_helper.php')) require_once $project_root . 'includes/uddoktapay_helper.php';
    elseif (file_exists($project_root . 'backup/includes/uddoktapay_helper.php')) require_once $project_root . 'backup/includes/uddoktapay_helper.php';
    if (class_exists('UddoktaPayHelper')) {
        $response = UddoktaPayHelper::createPayment($post_data, $target_company_id); 
    }
} else {
    $db->exec("DELETE FROM automated_payments WHERE transaction_id = ?", [$transaction_id]);
    die("No active payment gateway configured by company admin for customer recharge.");
}

if (isset($response['status']) && $response['status'] === true && isset($response['payment_url'])) {
    header("Location: " . $response['payment_url']);
    exit;
} elseif (isset($response['payment_url'])) {
    header("Location: " . $response['payment_url']);
    exit;
} else {
    die("Payment initialization failed: " . ($response['message'] ?? ($response['error'] ?? 'Unknown Error')));
}
