<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Customers extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request ?? \Config\Services::request();

        $is_super_admin_viewing = $session->get('admin_logged_in') && $request->getGet('super_admin_view_company_id') !== null;

        if (!$is_super_admin_viewing) {
            $company_id = $session->get('company_id') ?? $_SESSION['company_id'] ?? null;
            $user_logged_in = $session->get('user_logged_in') ?? $_SESSION['user_logged_in'] ?? false;
            if (!$company_id || !$user_logged_in) {
                return redirect()->to('/login');
            }
        } else {
            $company_id = (int)$request->getGet('super_admin_view_company_id');
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['company_id'] = $company_id;
        $_SESSION['user_logged_in'] = true;
        if (!isset($_SESSION['role'])) {
            $_SESSION['role'] = $session->get('role') ?? 'company_admin';
        }
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['user_id'] = $session->get('user_id') ?? 1;
        }
        if (!isset($_SESSION['username'])) {
            $_SESSION['username'] = $session->get('username') ?? 'admin';
        }

        $company = [];
        if ($company_id) {
            try {
                $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
            } catch (\Throwable $e) {}
        }

        $action = $request->getGet('action') ?? $request->getPost('action');
        if ($action === 'delete') {
            $del_id = (int)($request->getGet('id') ?? $request->getPost('id') ?? 0);
            if ($del_id > 0) {
                // Fetch Customer
                $customer = $db->query("SELECT * FROM users WHERE id = ?", [$del_id])->getRowArray();
                if ($customer) {
                    $u_company_id = $customer['company_id'] ?: $company_id;
                    $c_username = trim($customer['username'] ?? '');

                    // MikroTik Removal
                    if (!empty($customer['router_id'])) {
                        $router = $db->query("SELECT * FROM routers WHERE id = ?", [$customer['router_id']])->getRowArray();
                        if ($router) {
                            if (!class_exists('RouterosAPI')) {
                                if (file_exists(ROOTPATH . 'includes/routeros_api.class.php')) {
                                    require_once ROOTPATH . 'includes/routeros_api.class.php';
                                } elseif (file_exists(ROOTPATH . 'includes/RouterosAPI.php')) {
                                    require_once ROOTPATH . 'includes/RouterosAPI.php';
                                }
                            }
                            if (class_exists('RouterosAPI')) {
                                $api = new \RouterosAPI();
                                $api->timeout = 3;
                                $port = !empty($router['port']) ? (int)$router['port'] : 8728;
                                $probeHost = function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : ((strpos(trim($router['ip_address'], '[]'), ':') !== false && filter_var(trim($router['ip_address'], '[]'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) ? '[' . trim($router['ip_address'], '[]') . ']' : $router['ip_address']);
                                $socket = @fsockopen($probeHost, $port, $errno, $errstr, 2);
                                if ($socket && $api->connect($router['ip_address'], $router['username'], $router['password'])) {
                                    fclose($socket);
                                    $mt_path = ($customer['connection_type'] === 'pppoe') ? "/ppp/secret" : "/ip/hotspot/user";
                                    $mt_users = $api->comm($mt_path . "/print", ["?name" => $c_username]);
                                    if (empty($mt_users)) {
                                        $mt_users = $api->comm($mt_path . "/print", ["?name" => strtolower($c_username)]);
                                    }
                                    if (!empty($mt_users)) {
                                        foreach ($mt_users as $mu) {
                                            $api->comm($mt_path . "/remove", [".id" => $mu['.id']]);
                                        }
                                    }
                                    // Remove active sessions
                                    $act_path = ($customer['connection_type'] === 'pppoe') ? "/ppp/active" : "/ip/hotspot/active";
                                    $param_key = ($customer['connection_type'] === 'pppoe') ? "name" : "user";
                                    $active_list = $api->comm($act_path . "/print");
                                    if (is_array($active_list)) {
                                        foreach ($active_list as $act) {
                                            if (isset($act[$param_key]) && strcasecmp(trim($act[$param_key]), $c_username) === 0) {
                                                $api->comm($act_path . "/remove", [".id" => $act['.id']]);
                                            }
                                        }
                                    }
                                    $api->disconnect();
                                }
                            }
                        }
                    }

                    // Disable Foreign Key checks & execute complete Relational Database Cleanup
                    try { $db->query("SET FOREIGN_KEY_CHECKS = 0"); } catch (\Throwable $e) {}

                    $clean_queries = [
                        ["DELETE FROM sales WHERE (customer = ? OR username = ?)", [$c_username, $c_username]],
                        ["DELETE FROM recharge_history WHERE customer_id = ?", [$del_id]],
                        ["DELETE FROM mac_binding_logs WHERE customer_id = ?", [$del_id]],
                        ["DELETE FROM ip_logs WHERE username = ?", [$c_username]],
                        ["DELETE FROM referrals WHERE (referrer_id = ? OR referred_id = ?)", [$del_id, $del_id]],
                        ["DELETE FROM invoices WHERE (customer_id = ? OR user_id = ?)", [$del_id, $del_id]],
                        ["DELETE FROM payments WHERE customer_id = ?", [$del_id]],
                        ["DELETE FROM customer_tickets WHERE customer_id = ?", [$del_id]],
                        ["DELETE FROM tickets WHERE customer_id = ?", [$del_id]],
                        ["DELETE FROM sms_logs WHERE customer_id = ?", [$del_id]],
                        ["DELETE FROM vpn_accounts WHERE customer_id = ?", [$del_id]],
                        ["DELETE FROM user_meta WHERE user_id = ?", [$del_id]],
                        ["DELETE FROM user_bills WHERE username = ?", [$c_username]],
                        ["DELETE FROM user_usage_logs WHERE username = ?", [$c_username]],
                        ["DELETE FROM user_traffic_cache_v2 WHERE username = ?", [$c_username]],
                        ["DELETE FROM user_vouchers WHERE username = ?", [$c_username]],
                        ["DELETE FROM customer_inventory WHERE user_id = ?", [$del_id]],
                        ["DELETE FROM expiry_reminders_sent WHERE user_id = ?", [$del_id]],
                        ["DELETE FROM login_logs WHERE (user_id = ? OR username = ?)", [$del_id, $c_username]],
                        ["DELETE FROM activity_logs WHERE user_id = ?", [$del_id]],
                        ["DELETE FROM remember_tokens WHERE user_id = ?", [$del_id]],
                        ["DELETE FROM notification_reads WHERE user_id = ?", [$del_id]],
                        ["DELETE FROM vpn_referral_earnings WHERE (referrer_id = ? OR referred_id = ?)", [$del_id, $del_id]],
                        ["DELETE FROM vpn_support_tickets WHERE customer_id = ?", [$del_id]],
                        ["UPDATE olt_onus SET customer_id = NULL WHERE customer_id = ?", [$del_id]],
                        ["UPDATE vouchers SET customer_id = NULL WHERE customer_id = ?", [$del_id]],
                    ];
                    foreach ($clean_queries as $cq) {
                        try { $db->query($cq[0], $cq[1]); } catch (\Throwable $e) {}
                    }

                    try {
                        $db->query("DELETE FROM users WHERE id = ?", [$del_id]);
                        try { $db->query("SET FOREIGN_KEY_CHECKS = 1"); } catch (\Throwable $e) {}
                        $_SESSION['flash_success'] = "Customer '$c_username' deleted successfully!";
                        $session->setFlashdata('flash_success', "Customer '$c_username' deleted successfully!");
                    } catch (\Throwable $e) {
                        try { $db->query("SET FOREIGN_KEY_CHECKS = 1"); } catch (\Throwable $ex) {}
                        $_SESSION['flash_error'] = "Failed to delete customer: " . $e->getMessage();
                        $session->setFlashdata('flash_error', "Failed to delete customer: " . $e->getMessage());
                    }
                } else {
                    $_SESSION['flash_error'] = "Customer not found.";
                    $session->setFlashdata('flash_error', "Customer not found.");
                }
            }
            return redirect()->to(base_url('company/customers'));
        }

        if ($action === 'ban' || $action === 'unban') {
            $target_id = (int)($request->getGet('id') ?? $request->getPost('id') ?? 0);
            if ($target_id > 0) {
                $customer = $db->query("SELECT u.*, 
                    (SELECT profile FROM sales 
                     WHERE customer = u.username AND company_id = u.company_id AND reversed = 0 
                     ORDER BY date DESC LIMIT 1) as latest_profile
                    FROM users u 
                    WHERE u.id = ? AND u.company_id = ? AND u.role = 'customer'", [$target_id, $company_id])->getRowArray();

                if ($customer) {
                    $new_status = ($action === 'ban') ? 'inactive' : 'active';
                    $db->query("UPDATE users SET status = ? WHERE id = ?", [$new_status, $target_id]);

                    $mt_synced = false;
                    $mt_error = "";
                    $u_name = trim($customer['username']);

                    if (!empty($customer['router_id'])) {
                        $router = $db->query("SELECT * FROM routers WHERE id = ?", [$customer['router_id']])->getRowArray();
                    } else {
                        // Fallback to company active router
                        $router = $db->query("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$company_id])->getRowArray();
                    }

                    if ($router) {
                        if (!class_exists('RouterosAPI')) {
                            if (file_exists(ROOTPATH . 'includes/routeros_api.class.php')) {
                                require_once ROOTPATH . 'includes/routeros_api.class.php';
                            } elseif (file_exists(ROOTPATH . 'includes/RouterosAPI.php')) {
                                require_once ROOTPATH . 'includes/RouterosAPI.php';
                            }
                        }
                        if (class_exists('RouterosAPI')) {
                            $api = new \RouterosAPI();
                            $api->timeout = 5;
                            $port = !empty($router['port']) ? (int)$router['port'] : 8728;
                            $api->port = $port;

                            $conn_success = false;
                            $probeHost = function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : ((strpos(trim($router['ip_address'], '[]'), ':') !== false && filter_var(trim($router['ip_address'], '[]'), FILTER_FLAG_IPV6)) ? '[' . trim($router['ip_address'], '[]') . ']' : $router['ip_address']);
                            $socket = @fsockopen($probeHost, $port, $errno, $errstr, 3);
                            if ($socket) {
                                fclose($socket);
                                $conn_success = $api->connect($router['ip_address'], $router['username'], $router['password']);
                            } else {
                                // Try connecting directly via API in case fsockopen had environment restriction
                                $conn_success = $api->connect($router['ip_address'], $router['username'], $router['password']);
                            }

                            if ($conn_success) {
                                $conn_type = strtolower($customer['connection_type'] ?? 'pppoe');
                                $path = ($conn_type === 'pppoe' || $conn_type === 'ppp') ? "/ppp/secret" : "/ip/hotspot/user";
                                $act_path = ($conn_type === 'pppoe' || $conn_type === 'ppp') ? "/ppp/active" : "/ip/hotspot/active";
                                $act_key = ($conn_type === 'pppoe' || $conn_type === 'ppp') ? "name" : "user";

                                $mt_users = $api->comm($path . "/print", ["?name" => $u_name]);
                                if (empty($mt_users)) {
                                    $mt_users = $api->comm($path . "/print", ["?name" => strtolower($u_name)]);
                                }

                                $desired_disabled = ($action === 'ban') ? 'yes' : 'no';
                                $comment_text = ($action === 'ban') ? 'Banned from Admin Panel' : 'Unbanned from Admin Panel';

                                if (!empty($mt_users)) {
                                    foreach ($mt_users as $mu) {
                                        $resp = $api->comm($path . "/set", [
                                            ".id" => $mu['.id'],
                                            "disabled" => $desired_disabled,
                                            "comment" => $comment_text
                                        ]);
                                        if (!isset($resp['!trap'])) {
                                            $mt_synced = true;
                                        } else {
                                            $mt_error = "MT: " . ($resp['!trap'][0]['message'] ?? 'Error');
                                        }
                                    }
                                } else {
                                    // Self-healing: create on router
                                    $create_data = [
                                        "name" => $u_name,
                                        "password" => $customer['password_raw'] ?: "123456",
                                        "profile" => $customer['latest_profile'] ?: "default",
                                        "disabled" => $desired_disabled,
                                        "comment" => $comment_text
                                    ];
                                    if ($conn_type === 'pppoe' || $conn_type === 'ppp') {
                                        $create_data["service"] = "pppoe";
                                        if (!empty($customer['mac_address'])) $create_data["caller-id"] = $customer['mac_address'];
                                    } else {
                                        if (!empty($customer['mac_address'])) $create_data["mac-address"] = $customer['mac_address'];
                                    }
                                    $resp = $api->comm($path . "/add", $create_data);
                                    if (!isset($resp['!trap'])) {
                                        $mt_synced = true;
                                    } else {
                                        $mt_error = "MT Add: " . ($resp['!trap'][0]['message'] ?? 'Error');
                                    }
                                }

                                // Kill active session if banning
                                if ($action === 'ban') {
                                    $filter_param = ($act_key === 'name') ? "?name" : "?user";
                                    $active_sessions = $api->comm($act_path . "/print", [$filter_param => $u_name]);
                                    if (empty($active_sessions)) {
                                        $active_sessions = $api->comm($act_path . "/print", [$filter_param => strtolower($u_name)]);
                                    }
                                    if (is_array($active_sessions)) {
                                        foreach ($active_sessions as $act) {
                                            $api->comm($act_path . "/remove", [".id" => $act['.id']]);
                                        }
                                    }
                                }

                                $api->disconnect();
                            } else {
                                $mt_error = "Failed to connect to MikroTik router ({$router['ip_address']}:{$port}). Check credentials or router firewall.";
                            }
                        } else {
                            $mt_error = "RouterosAPI class not available.";
                        }
                    } else {
                        $mt_error = "No active router found for this customer.";
                    }

                    if ($mt_synced) {
                        $msg = ($action === 'ban') ? "Customer '$u_name' banned & disconnected from MikroTik!" : "Customer '$u_name' unbanned & enabled on MikroTik!";
                        $_SESSION['flash_success'] = $msg;
                        $session->setFlashdata('flash_success', $msg);
                    } else {
                        $msg = ($action === 'ban') ? "Customer '$u_name' banned locally (MT Sync failed: $mt_error)" : "Customer '$u_name' unbanned locally (MT Sync failed: $mt_error)";
                        $_SESSION['flash_error'] = $msg;
                        $session->setFlashdata('flash_error', $msg);
                    }
                } else {
                    $_SESSION['flash_error'] = "Customer not found.";
                    $session->setFlashdata('flash_error', "Customer not found.");
                }
            }
            return redirect()->to(base_url('company/customers'));
        }

        $data = [
            'company' => $company,
        ];

        return view('company/customers/index', $data);
    }

    public function import()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request ?? \Config\Services::request();

        $is_super_admin_viewing = $session->get('admin_logged_in') && $request->getGet('super_admin_view_company_id') !== null;

        if (!$is_super_admin_viewing) {
            $company_id = $session->get('company_id') ?? $_SESSION['company_id'] ?? null;
            $user_logged_in = $session->get('user_logged_in') ?? $_SESSION['user_logged_in'] ?? false;
            if (!$company_id || !$user_logged_in) {
                return redirect()->to('/login');
            }
        } else {
            $company_id = (int)$request->getGet('super_admin_view_company_id');
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['company_id'] = $company_id;
        $_SESSION['user_logged_in'] = true;

        if (!class_exists('Database')) {
            require_once ROOTPATH . 'includes/db.php';
        }
        $legacyDb = \Database::getInstance();

        // Handle POST Requests (Import Execution)
        if ($request->getMethod() === 'post' || !empty($_POST)) {
            $action = $request->getPost('action') ?? $_POST['action'] ?? 'import_mikrotik';
            
            if ($action === 'import_mikrotik') {
                $router_id = (int)($request->getPost('router_id') ?? $_POST['router_id'] ?? 0);
                $import_type = $request->getPost('import_type') ?? $_POST['import_type'] ?? 'pppoe'; // pppoe or hotspot

                if (!$router_id) {
                    return $this->response->setJSON(['status' => 'error', 'message' => 'Please select a valid router.']);
                }

                $router = $legacyDb->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
                if (!$router) {
                    return $this->response->setJSON(['status' => 'error', 'message' => 'Selected router not found.']);
                }

                // Load RouterosAPI
                if (!class_exists('RouterosAPI')) {
                    if (file_exists(ROOTPATH . 'includes/RouterosAPI.php')) {
                        require_once ROOTPATH . 'includes/RouterosAPI.php';
                    } elseif (file_exists(ROOTPATH . 'vpn/includes/RouterosAPI.php')) {
                        require_once ROOTPATH . 'vpn/includes/RouterosAPI.php';
                    }
                }

                if (!class_exists('RouterosAPI')) {
                    return $this->response->setJSON(['status' => 'error', 'message' => 'RouterosAPI class not available on server.']);
                }

                $api = new \RouterosAPI();
                $api->port = !empty($router['port']) ? (int)$router['port'] : 8728;
                $api->timeout = 5;

                if (!$api->connect($router['ip_address'], $router['username'], $router['password'])) {
                    return $this->response->setJSON(['status' => 'error', 'message' => "Failed to connect to MikroTik router ({$router['ip_address']}:{$api->port}). Check IP/credentials."]);
                }

                $imported = 0;
                $updated = 0;
                $skipped = 0;
                $errors = 0;

                if ($import_type === 'pppoe') {
                    // Fetch PPPoE Secrets
                    $secrets = $api->comm('/ppp/secret/print');
                    $api->disconnect();

                    if (empty($secrets) || !is_array($secrets)) {
                        return $this->response->setJSON(['status' => 'error', 'message' => 'No PPPoE secrets found on the router.']);
                    }

                    foreach ($secrets as $sec) {
                        $uname = trim($sec['name'] ?? '');
                        if (empty($uname)) continue;

                        $pass = $sec['password'] ?? '';
                        $profile = $sec['profile'] ?? 'default';
                        $disabled = ($sec['disabled'] ?? 'false') === 'true';
                        $comment = $sec['comment'] ?? '';

                        $existing = $legacyDb->fetchOne("SELECT id FROM users WHERE username = ? AND company_id = ?", [$uname, $company_id]);

                        if ($existing) {
                            $legacyDb->exec("UPDATE users SET password = ?, connection_type = 'pppoe', router_id = ?, status = ? WHERE id = ? AND company_id = ?", [
                                $pass, $router_id, ($disabled ? 'disabled' : 'active'), $existing['id'], $company_id
                            ]);
                            $updated++;
                        } else {
                            $legacyDb->exec("INSERT INTO users (company_id, role, username, password, fullname, connection_type, router_id, status, created_at) VALUES (?, 'customer', ?, ?, ?, 'pppoe', ?, ?, NOW())", [
                                $company_id, $uname, $pass, ($comment ? $comment : $uname), $router_id, ($disabled ? 'disabled' : 'active')
                            ]);
                            $imported++;
                        }
                    }

                } else {
                    // Fetch Hotspot Users
                    $hs_users = $api->comm('/ip/hotspot/user/print');
                    $api->disconnect();

                    if (empty($hs_users) || !is_array($hs_users)) {
                        return $this->response->setJSON(['status' => 'error', 'message' => 'No Hotspot users found on the router.']);
                    }

                    foreach ($hs_users as $hu) {
                        $uname = trim($hu['name'] ?? '');
                        if (empty($uname) || $uname === 'default-trial') continue;

                        $pass = $hu['password'] ?? '';
                        $disabled = ($hu['disabled'] ?? 'false') === 'true';
                        $comment = $hu['comment'] ?? '';

                        $existing = $legacyDb->fetchOne("SELECT id FROM users WHERE username = ? AND company_id = ?", [$uname, $company_id]);

                        if ($existing) {
                            $legacyDb->exec("UPDATE users SET password = ?, connection_type = 'hotspot', router_id = ?, status = ? WHERE id = ? AND company_id = ?", [
                                $pass, $router_id, ($disabled ? 'disabled' : 'active'), $existing['id'], $company_id
                            ]);
                            $updated++;
                        } else {
                            $legacyDb->exec("INSERT INTO users (company_id, role, username, password, fullname, connection_type, router_id, status, created_at) VALUES (?, 'customer', ?, ?, ?, 'hotspot', ?, ?, NOW())", [
                                $company_id, $uname, $pass, ($comment ? $comment : $uname), $router_id, ($disabled ? 'disabled' : 'active')
                            ]);
                            $imported++;
                        }
                    }
                }

                return $this->response->setJSON([
                    'status' => 'success',
                    'message' => "Import completed successfully!",
                    'details' => [
                        'imported' => $imported,
                        'updated'  => $updated,
                        'total'    => $imported + $updated
                    ]
                ]);
            }
        }

        // Fetch Company & Routers
        $company = $legacyDb->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
        $routers = $legacyDb->fetchAll("SELECT id, name, ip_address, status FROM routers WHERE company_id = ? ORDER BY id DESC", [$company_id]);

        $data = [
            'company' => $company,
            'routers' => $routers,
            'title'   => 'Import Customers | ISP Management'
        ];

        return view('company/customers/import', $data);
    }
}
