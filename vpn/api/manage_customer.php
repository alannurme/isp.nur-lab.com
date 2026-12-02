<?php
// vpn/api/manage_customer.php
// Handles editing and management of vpn_customers

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$project_root = dirname(dirname(__DIR__));
require_once $project_root . '/includes/db.php';
$db = Database::getInstance();

$action = $_REQUEST['action'] ?? '';
$id = (int)($_REQUEST['id'] ?? 0);
$redirect = $_REQUEST['redirect'] ?? '';

$sendRedirect = function($type, $msg) use ($redirect, $id) {
    if (!empty($redirect)) {
        $sep = (strpos($redirect, '?') === false) ? '?' : '&';
        header("Location: " . $redirect . $sep . $type . "=" . urlencode($msg));
    } else {
        header("Location: ../admin/vpn_customers.php?" . $type . "=" . urlencode($msg));
    }
    exit;
};

if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($id <= 0) {
        $sendRedirect('error', 'Invalid customer ID.');
    }

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $new_password = trim($_POST['password'] ?? '');

    if (empty($name) || empty($phone)) {
        $sendRedirect('error', 'Name and Phone number are required.');
    }

    if (!empty($new_password)) {
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $db->query("UPDATE vpn_customers SET name = ?, phone = ?, email = ?, address = ?, password = ? WHERE id = ?", [
            $name, $phone, $email, $address, $hash, $id
        ]);
    } else {
        $db->query("UPDATE vpn_customers SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?", [
            $name, $phone, $email, $address, $id
        ]);
    }

    $sendRedirect('msg', 'কাস্টমার প্রোফাইল সফলভাবে আপডেট করা হয়েছে!');
}

$sendRedirect('error', 'Invalid action.');

