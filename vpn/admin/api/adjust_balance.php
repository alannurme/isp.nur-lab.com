<?php
// admin/api/adjust_balance.php — Admin balance add/deduct
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    header("Location: ../customers.php");
    exit;
}

if (file_exists(__DIR__ . '/../../includes/db.php')) {
    require_once __DIR__ . '/../../includes/db.php';
} elseif (file_exists(__DIR__ . '/../../../includes/db.php')) {
    require_once __DIR__ . '/../../../includes/db.php';
}

$action      = $_POST['action']      ?? '';
$customer_id = (int)($_POST['customer_id'] ?? 0);
$amount      = (float)($_POST['amount'] ?? 0);
$note        = trim($_POST['note'] ?? '');
$admin_name  = $_SESSION['admin_name'] ?? 'Admin';
$redirect    = $_POST['redirect']    ?? '';

if (strpos($redirect, 'vpn_manage_balance.php') !== false) {
    $redirect = '../../admin/vpn_manage_balance.php';
} elseif (!empty($redirect) && substr($redirect, 0, 1) === '/') {
    $redirect = '../..' . $redirect;
}

$get_redirect = function($param_name, $value) use ($redirect, $customer_id) {
    if (!empty($redirect)) {
        $sep = (strpos($redirect, '?') === false) ? '?' : '&';
        return $redirect . $sep . "id=" . $customer_id . "&" . $param_name . "=" . urlencode($value);
    }
    return "../../admin/vpn_manage_balance.php?id=" . $customer_id . "&" . $param_name . "=" . urlencode($value);
};

if (!$customer_id || $amount <= 0 || !in_array($action, ['add','deduct'])) {
    header("Location: " . $get_redirect('error', "Invalid input."));
    exit;
}

// Check customer exists
$cust = $db->prepare("SELECT balance FROM vpn_customers WHERE id = ?");
$cust->execute([$customer_id]);
$customer = $cust->fetch(PDO::FETCH_ASSOC);
if (!$customer) {
    if (!empty($redirect)) {
        $dir = dirname($redirect);
        header("Location: " . $dir . "/vpn_customers.php?error=" . urlencode("Customer not found."));
    } else {
        header("Location: ../customers.php?error=" . urlencode("Customer not found."));
    }
    exit;
}

$current_balance = (float)($customer['balance'] ?? 0);

if ($action === 'add') {
    $db->prepare("UPDATE vpn_customers SET balance = balance + ? WHERE id = ?")
       ->execute([$amount, $customer_id]);

    $db->prepare("INSERT INTO vpn_wallet_transactions (customer_id, type, amount, description) VALUES (?, 'admin_add', ?, ?)")
       ->execute([$customer_id, $amount, $note ?: "Admin ($admin_name) credit"]);

    $new_bal = $current_balance + $amount;
    header("Location: " . $get_redirect('msg', "✅ ৳" . number_format($amount, 2) . " যোগ হয়েছে! নতুন Balance: ৳" . number_format($new_bal, 2)));

} elseif ($action === 'deduct') {
    if ($amount > $current_balance) {
        header("Location: " . $get_redirect('error', "Balance কম আছে! Current: ৳" . number_format($current_balance, 2)));
        exit;
    }

    $db->prepare("UPDATE vpn_customers SET balance = balance - ? WHERE id = ?")
       ->execute([$amount, $customer_id]);

    $db->prepare("INSERT INTO vpn_wallet_transactions (customer_id, type, amount, description) VALUES (?, 'admin_deduct', ?, ?)")
       ->execute([$customer_id, $amount, $note ?: "Admin ($admin_name) deduction"]);

    $new_bal = $current_balance - $amount;
    header("Location: " . $get_redirect('msg', "✅ ৳" . number_format($amount, 2) . " কাটা হয়েছে! নতুন Balance: ৳" . number_format($new_bal, 2)));
}
exit;
?>
