<?php
// company/api/mark_as_paid.php — Mark Recharge/Sale Record as Paid (JSON API)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_logged_in']) || !in_array($_SESSION['role'] ?? '', ['company_admin', 'manager', 'admin', 'superadmin', 'reseller'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$db = \Config\Database::connect();
$company_id = $_SESSION['company_id'] ?? null;

if (!$company_id) {
    echo json_encode(['success' => false, 'message' => 'Company ID not found in session.']);
    exit;
}

$sale_id = (int)($_POST['sale_id'] ?? $_GET['sale_id'] ?? 0);

if ($sale_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid or missing sale ID.']);
    exit;
}

try {
    // Check if sale exists for this company
    $sale = $db->query("SELECT id, customer, price, payment_status, reversed FROM sales WHERE id = ? AND company_id = ?", [$sale_id, $company_id])->getRowArray();

    if (!$sale) {
        echo json_encode(['success' => false, 'message' => 'Recharge record not found.']);
        exit;
    }

    if ($sale['reversed'] == 1) {
        echo json_encode(['success' => false, 'message' => 'Cannot mark a reversed recharge as paid.']);
        exit;
    }

    if ($sale['payment_status'] === 'paid') {
        echo json_encode(['success' => true, 'message' => 'Already marked as paid.']);
        exit;
    }

    // Update payment status to paid
    $db->query("UPDATE sales SET payment_status = 'paid' WHERE id = ? AND company_id = ?", [$sale_id, $company_id]);

    $auto_reactivated = false;
    $customer_username = $sale['customer'] ?? '';

    if (!empty($customer_username)) {
        // Check if customer has any other remaining unpaid sales
        $unpaid_left = (int)($db->query(
            "SELECT COUNT(*) as count FROM sales WHERE customer = ? AND company_id = ? AND payment_status = 'unpaid' AND reversed = 0", 
            [$customer_username, $company_id]
        )->getRowArray()['count'] ?? 0);

        if ($unpaid_left === 0) {
            // Check if customer was disabled or due-disabled with valid expiry date
            $user = $db->query("SELECT * FROM users WHERE username = ? AND company_id = ?", [$customer_username, $company_id])->getRowArray();
            $now_ts = time();
            $has_valid_expiry = empty($user['expiry_date']) || strtotime($user['expiry_date']) > $now_ts;

            if ($user && ($user['status'] === 'inactive' || !empty($user['due_disabled_at'])) && $has_valid_expiry) {
                // Reactivate customer in DB
                $db->query(
                    "UPDATE users SET status = 'active', due_disabled_at = NULL, due_disable_sms_sent_at = NULL, sync_required = 0 WHERE id = ?", 
                    [$user['id']]
                );
                $auto_reactivated = true;

                // Attempt immediate MikroTik reactivation if router configured
                if (!empty($user['router_id'])) {
                    $router = $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$user['router_id'], $company_id])->getRowArray();
                    if ($router) {
                        $project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
                        $routeros_file = file_exists($project_root . 'includes/routeros_api.class.php')
                            ? $project_root . 'includes/routeros_api.class.php'
                            : (file_exists(__DIR__ . '/../../includes/routeros_api.class.php') ? __DIR__ . '/../../includes/routeros_api.class.php' : false);

                        if ($routeros_file) {
                            require_once $routeros_file;
                            $API = new \RouterosAPI();
                            $API->port = !empty($router['port']) ? (int)$router['port'] : 8728;
                            $API->timeout = 3;
                            if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
                                $is_pppoe = (strtolower($user['connection_type'] ?? 'pppoe') === 'pppoe');
                                $path = $is_pppoe ? "/ppp/secret" : "/ip/hotspot/user";
                                $mt_users = $API->comm($path . "/print", ["?name" => $customer_username]);
                                if (empty($mt_users)) {
                                    $mt_users = $API->comm($path . "/print", ["?name" => strtolower($customer_username)]);
                                }
                                if (isset($mt_users[0])) {
                                    $API->comm($path . "/set", [
                                        ".id" => $mt_users[0]['.id'],
                                        "disabled" => "no",
                                        "comment" => "Bill Paid Restored: " . date('Y-m-d H:i')
                                    ]);
                                }
                                $API->disconnect();
                            }
                        }
                    }
                }
            }
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Recharge record marked as PAID successfully.' . ($auto_reactivated ? ' Customer account was automatically reactivated.' : ''),
        'auto_reactivated' => $auto_reactivated
    ]);
} catch (\Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
exit;