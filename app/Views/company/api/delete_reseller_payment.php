<?php
// company/api/delete_reseller_payment.php — Delete reseller payment and revert due balance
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

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$payment_id = $_POST['id'] ?? null;
if (!$payment_id) {
    echo json_encode(['success' => false, 'message' => 'Payment ID required.']);
    exit;
}

try {
    $payment = $db->fetchOne("SELECT * FROM reseller_payments WHERE id = ? AND company_id = ?", [$payment_id, $company_id]);
    if (!$payment) {
        echo json_encode(['success' => false, 'message' => 'Payment record not found.']);
        exit;
    }

    $amount_to_revert = (float)$payment['amount'];
    $username = $payment['reseller_name'];

    $db->beginTransaction();

    // Revert paid amounts from purchase_history (LIFO or newest first)
    $history_items = $db->fetchAll("
        SELECT id, total_price, paid_amount, invoice_id 
        FROM purchase_history 
        WHERE reseller_name = ? AND company_id = ? AND paid_amount > 0
        ORDER BY id DESC
    ", [$username, $company_id]);

    $remaining_revert = $amount_to_revert;

    foreach ($history_items as $hist) {
        if ($remaining_revert <= 0) break;

        $revert_for_this_hist = min($remaining_revert, (float)$hist['paid_amount']);
        if ($revert_for_this_hist > 0) {
            $new_hist_paid = (float)$hist['paid_amount'] - $revert_for_this_hist;
            $hist_status = ($new_hist_paid >= (float)$hist['total_price']) ? 'paid' : (($new_hist_paid > 0) ? 'partial' : 'unpaid');

            $db->exec("UPDATE purchase_history SET paid_amount = ?, payment_status = ? WHERE id = ?", [
                $new_hist_paid, $hist_status, $hist['id']
            ]);

            if (!empty($hist['invoice_id'])) {
                $inv = $db->fetchOne("SELECT id, total_amount, paid_amount FROM reseller_invoices WHERE id = ?", [$hist['invoice_id']]);
                if ($inv) {
                    $new_inv_paid = max(0, (float)$inv['paid_amount'] - $revert_for_this_hist);
                    $inv_status = ($new_inv_paid >= (float)$inv['total_amount']) ? 'paid' : (($new_inv_paid > 0) ? 'partial' : 'unpaid');
                    $db->exec("UPDATE reseller_invoices SET paid_amount = ?, status = ? WHERE id = ?", [
                        $new_inv_paid, $inv_status, $inv['id']
                    ]);
                }
            }

            $remaining_revert -= $revert_for_this_hist;
        }
    }

    // Delete payment record
    $db->exec("DELETE FROM reseller_payments WHERE id = ? AND company_id = ?", [$payment_id, $company_id]);

    $db->commit();

    echo json_encode(['success' => true, 'message' => 'Payment deleted successfully.']);
} catch (\Exception $e) {
    if ($db->getPdo()->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Error deleting payment: ' . $e->getMessage()]);
}