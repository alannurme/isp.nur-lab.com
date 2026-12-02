<?php
// reseller/initiate_payment.php — 1:1 Migrated to CodeIgniter 4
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

if (!isset($_SESSION["user_logged_in"]) || $_SESSION["role"] != "reseller") {
    die("Unauthorized");
}

if (!isset($_POST['profiles']) || !is_array($_POST['profiles']) || !isset($_POST['qtys']) || !is_array($_POST['qtys'])) {
    $redirect_url = function_exists('base_url') ? base_url('reseller/purchase_history') : 'purchase_history.php';
    header("Location: " . $redirect_url);
    exit;
}

if (class_exists('CSRF') && method_exists('CSRF', 'verifyPost')) {
    CSRF::verifyPost();
}

$db = Database::getInstance();
$user_id = $_SESSION["user_id"];
$user = $_SESSION["username"];
$company_id = $_SESSION["company_id"];

$post_profiles = $_POST['profiles'];
$post_qtys = $_POST['qtys'];

// Group duplicates
$items = [];
foreach ($post_profiles as $index => $profile_id) {
    if (empty($profile_id)) continue;
    $qty = isset($post_qtys[$index]) ? (int)$post_qtys[$index] : 0;
    if ($qty <= 0) continue;
    
    if (isset($items[$profile_id])) {
        $items[$profile_id] += $qty;
    } else {
        $items[$profile_id] = $qty;
    }
}

if (empty($items)) {
    die("No valid profiles and quantities selected.");
}

// Fetch rates and validate
$amount = 0;
$item_details = [];
$product_names = [];

foreach ($items as $profile_id => $qty) {
    $profile = $db->fetchOne("
        SELECT vp.*, COALESCE(rr.custom_price, vp.reseller_price) as reseller_price 
        FROM voucher_profiles vp 
        LEFT JOIN reseller_rates rr ON rr.profile_id = vp.id AND rr.reseller_username = ? 
        WHERE vp.id = ? AND vp.company_id = ?
    ", [$user, $profile_id, $company_id]);
    if (!$profile) {
        die("Invalid Profile selected: ID " . htmlspecialchars($profile_id));
    }
    $rate = (float)($profile['reseller_price'] ?? 0);
    $amount += $rate * $qty;
    $item_details[] = [
        'profile_id' => $profile_id,
        'qty' => $qty,
        'rate' => $rate
    ];
    $product_names[] = $profile['name'] . " x $qty";
}

if ($amount <= 0) {
    die("Invalid amount calculated.");
}

// 2. Fetch Reseller & Company Info for Gateway
$reseller_data = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$user_id]);
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

$full_name = ($reseller_data && !empty($reseller_data['fullname'])) ? $reseller_data['fullname'] : $user;
$email = ($reseller_data && !empty($reseller_data['email'])) ? $reseller_data['email'] : ($company ? ($company['email'] ?? 'reseller@isp.com') : 'reseller@isp.com');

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

// Generate unique transaction ID starting with R
$transaction_id = 'R' . date('ymdHis') . rand(100, 999);

// 4. Prepare Metadata
$metadata = [
    'items' => $item_details,
    'profile_id' => $item_details[0]['profile_id'],
    'qty' => $item_details[0]['qty'],
    'user_id' => $user_id,
    'reseller_name' => $user,
    'company_id' => $company_id, 
    'type' => 'reseller_voucher_purchase',
    'use_global' => $use_global ? 1 : 0
];

// 5. Trace the transaction
$db->exec(
    "INSERT INTO automated_payments (company_id, transaction_id, amount, payment_type, status, payload) VALUES (?, ?, ?, ?, ?, ?)",
    [$company_id, $transaction_id, $amount, 'reseller_voucher_purchase', 'pending', json_encode($metadata)]
);

$base_url_val = function_exists('base_url') ? base_url() : '/';
$root_url = rtrim($base_url_val, '/');

$post_data = [
    'full_name' => (string) ($full_name ?: 'Reseller'),
    'email' => (string) ($email ?: 'reseller@isp.com'),
    'amount' => number_format((float) $amount, 2, '.', ''),
    'invoice_id' => $transaction_id,
    'merchantTransactionId' => $transaction_id,
    'orderId' => 'RESELLER-' . $transaction_id,
    'customerName' => $full_name ?: 'Reseller',
    'customerEmail' => $email ?: 'reseller@isp.com',
    'customerPhone' => $reseller_data['phone'] ?? '01700000000',
    'customerAddress' => $reseller_data['address'] ?? 'Reseller Address',
    'productName' => implode(', ', $product_names),
    'return_type' => 'GET',
    'metadata' => array_merge($metadata, ['transaction_id' => $transaction_id]),
    'redirect_url' => $root_url . "/reseller/purchase_history?pay_status=success&tran_id=" . $transaction_id,
    'return_url' => $root_url . "/reseller/purchase_history?pay_status=success&tran_id=" . $transaction_id,
    'cancel_url' => $root_url . "/reseller/purchase_history?pay_status=cancel&tran_id=" . $transaction_id,
    'successUrl' => $root_url . "/gateways/eps_callback.php?merchantTransactionId=" . $transaction_id,
    'failUrl' => $root_url . "/gateways/eps_callback.php?merchantTransactionId=" . $transaction_id . "&status=fail",
    'cancelUrl' => $root_url . "/gateways/eps_callback.php?merchantTransactionId=" . $transaction_id . "&status=cancel",
    'webhook_url' => $root_url . '/gateways/uddoktapay_callback.php'
];

if (($gw_config['eps_status'] ?? 'disabled') === 'enabled') {
    if (file_exists($project_root . 'includes/eps_helper.php')) require_once $project_root . 'includes/eps_helper.php';
    elseif (file_exists($project_root . 'backup/includes/eps_helper.php')) require_once $project_root . 'backup/includes/eps_helper.php';
    if (class_exists('EPSHelper')) {
        $response = EPSHelper::initializePayment($post_data, $target_company_id);
        if ($response['success']) {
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
    $active_gws = [];
    foreach ($gw_config as $k => $v) {
        if (strpos($k, '_status') !== false || strpos($k, '_gateway_enabled') !== false) {
            $active_gws[$k] = $v;
        }
    }
    $debug_info = "No active payment gateway configured by company admin.\n";
    $debug_info .= "Use Global: " . ($use_global ? 'YES' : 'NO') . "\n";
    $debug_info .= "Loaded Gateway States:\n" . print_r($active_gws, true);
    $db->exec("DELETE FROM automated_payments WHERE transaction_id = ?", [$transaction_id]);
    die(nl2br(htmlspecialchars($debug_info)));
}

if (isset($response['status']) && $response['status'] === true && isset($response['payment_url'])) {
    header("Location: " . $response['payment_url']);
    exit;
} elseif (isset($response['payment_url'])) {
    header("Location: " . $response['payment_url']);
    exit;
} else {
    die("Payment initialization failed: " . ($response['message'] ?? 'Unknown Error'));
}
