<?php
// company/api/process_reseller_payment.php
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

if (file_exists($project_root . 'includes/sms_helper.php')) {
    require_once $project_root . 'includes/sms_helper.php';
} elseif (file_exists($project_root . 'backup/includes/sms_helper.php')) {
    require_once $project_root . 'backup/includes/sms_helper.php';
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
$amount = (float)($_POST['amount'] ?? 0);
$method = $_POST['method'] ?? 'Cash';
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

try {
    $db->beginTransaction();

    // Fetch all unpaid or partial purchase history records (FIFO)
    $history_items = $db->fetchAll("
        SELECT id, total_price, paid_amount, invoice_id 
        FROM purchase_history 
        WHERE reseller_name = ? AND company_id = ? AND (payment_status IS NULL OR payment_status != 'paid') AND total_price > paid_amount
        ORDER BY id ASC
    ", [$username, $company_id]);

    $remaining_payment = $amount;

    foreach ($history_items as $hist) {
        if ($remaining_payment <= 0) break;

        $hist_due = $hist['total_price'] - $hist['paid_amount'];
        $payment_for_this_hist = min($remaining_payment, $hist_due);

        if ($payment_for_this_hist > 0) {
            $new_hist_paid = $hist['paid_amount'] + $payment_for_this_hist;
            $hist_status = ($new_hist_paid >= $hist['total_price']) ? 'paid' : 'partial';

            // Update purchase history
            $db->exec("UPDATE purchase_history SET paid_amount = ?, payment_status = ? WHERE id = ?", [
                $new_hist_paid, $hist_status, $hist['id']
            ]);

            // If linked to an invoice, sync with reseller_invoices
            if (!empty($hist['invoice_id'])) {
                $inv = $db->fetchOne("SELECT id, total_amount, paid_amount FROM reseller_invoices WHERE id = ?", [$hist['invoice_id']]);
                if ($inv) {
                    $new_inv_paid = $inv['paid_amount'] + $payment_for_this_hist;
                    if ($new_inv_paid > $inv['total_amount']) {
                        $new_inv_paid = $inv['total_amount'];
                    }
                    $inv_status = ($new_inv_paid >= $inv['total_amount']) ? 'paid' : 'partial';
                    $db->exec("UPDATE reseller_invoices SET paid_amount = ?, status = ? WHERE id = ?", [
                        $new_inv_paid, $inv_status, $inv['id']
                    ]);
                }
            }

            $remaining_payment -= $payment_for_this_hist;
        }
    }

    // Always log the payment record
    $db->exec("INSERT INTO reseller_payments (company_id, reseller_name, amount, payment_method, notes) VALUES (?, ?, ?, ?, ?)", [
        $company_id, $username, $amount, $method, $notes
    ]);

    $db->commit();

    // Send SMS notification to reseller (non-blocking)
    if (class_exists('SMSHelper')) {
        try {
            SMSHelper::sendResellerPaymentSMS($company_id, $username, $amount, $method);
        } catch (Exception $sms_error) {
            error_log("Failed to send reseller payment SMS: " . $sms_error->getMessage());
        }
    }

    echo json_encode(['success' => true, 'message' => 'Payment processed successfully']);
} catch (Exception $e) {
    if ($db->getPdo()->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Error processing payment: ' . $e->getMessage()]);
}