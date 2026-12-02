<?php
// company/api/adjust_reseller_balance.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

header('Content-Type: application/json');

$project_root = defined('ROOTPATH') ? ROOTPATH : realpath(__DIR__ . '/../../../../') . '/';

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (!isset($_SESSION['user_logged_in']) || $_SESSION['role'] !== 'company_admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$reseller_id = $_POST['reseller_id'] ?? null;
$type = $_POST['type'] ?? 'credit'; // credit or debit
$amount = (float)($_POST['amount'] ?? 0);
$notes = $_POST['notes'] ?? '';

if (!$reseller_id || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit;
}

// Fetch Reseller Info
$reseller = $db->fetchOne("SELECT username FROM users WHERE id = ? AND company_id = ? AND role = 'reseller'", [$reseller_id, $company_id]);
if (!$reseller) {
    echo json_encode(['success' => false, 'message' => 'Reseller not found']);
    exit;
}
$username = $reseller['username'];

// Determine total_price (Positive increases due, Negative decreases due)
// Credit = Reduce Due = Negative price
// Debit = Increase Due = Positive price
$total_price = ($type === 'credit') ? -$amount : $amount;

try {
    $batch_id = "ADJ-" . strtoupper(substr(md5(time() . uniqid()), 0, 6));
    
    $db->beginTransaction();

    $invoice_id = null;
    $invoice_no = "INV-ADJ-" . strtoupper(substr(md5(time() . uniqid()), 0, 6));
    $share_token = bin2hex(random_bytes(16));
    $inv_amount = ($type === 'credit') ? -$amount : $amount;

    $db->exec(
        "INSERT INTO reseller_invoices (company_id, reseller_name, invoice_no, total_amount, paid_amount, status, share_token) VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$company_id, $username, $invoice_no, $inv_amount, 0, 'unpaid', $share_token]
    );
    $invoice_id = $db->lastInsertId();

    $db->exec(
        "INSERT INTO purchase_history (company_id, reseller_name, batch_id, voucher_count, profile_name, total_price, invoice_id) VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$company_id, $username, $batch_id, 0, "Manual Adjustment: $notes", $total_price, $invoice_id]
    );

    $db->commit();
    echo json_encode(['success' => true, 'message' => 'Balance adjusted successfully']);
} catch (Exception $e) {
    if ($db->getPdo()->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Error adjusting balance: ' . $e->getMessage()]);
}