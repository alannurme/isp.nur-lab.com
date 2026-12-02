<?php
// admin/api/login_as.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    die("Unauthorized");
}

$customer_id = $_GET['id'] ?? 0;

if ($customer_id) {
    // Fetch Customer
    $stmt = $db->prepare("SELECT * FROM vpn_customers WHERE id = ?");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($customer) {
        // Find if they have a VPN account
        $stmt = $db->prepare("SELECT id FROM vpn_accounts WHERE customer_id = ? LIMIT 1");
        $stmt->execute([$customer['id']]);
        $vpn_acc = $stmt->fetch(PDO::FETCH_ASSOC);

        // Set customer session
        $_SESSION['customer_id'] = $vpn_acc ? $vpn_acc['id'] : 0;
        $_SESSION['real_customer_id'] = $customer['id'];
        $_SESSION['customer_name'] = $customer['name'];
        $_SESSION['logged_in_as'] = true; // Flag to indicate admin is viewing this

        header("Location: ../../customer/index.php");
        exit;
    }
}

header("Location: ../customers.php?error=Customer not found");
exit;
?>
