<?php
// company/api/toggle_mac_lock.php — Toggle MAC Lock (Lock / Unlock MAC Address)
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access.']);
    exit;
}

$db = \Config\Database::connect();
$company_id = $_SESSION['company_id'] ?? 0;

$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
$action = isset($_GET['action']) ? trim($_GET['action']) : (isset($_POST['action']) ? trim($_POST['action']) : '');

if (!$customer_id || !$action) {
    echo json_encode(['success' => false, 'error' => 'Customer ID and action are required.']);
    exit;
}

// Fetch Customer
$customer = $db->query("SELECT * FROM users WHERE id = ? AND company_id = ? AND role = 'customer'", [$customer_id, $company_id])->getRowArray();

if (!$customer) {
    echo json_encode(['success' => false, 'error' => 'Customer not found.']);
    exit;
}

$new_mac = '';

if ($action === 'lock') {
    // Lock current attempted MAC or existing MAC
    $new_mac = !empty($customer['last_attempted_mac']) ? trim($customer['last_attempted_mac']) : trim($customer['mac_address']);
    if (empty($new_mac)) {
        echo json_encode(['success' => false, 'error' => 'No MAC address detected to lock.']);
        exit;
    }
} elseif ($action === 'unlock') {
    $new_mac = '';
} elseif ($action === 'set_mac') {
    $new_mac = isset($_GET['mac']) ? trim($_GET['mac']) : (isset($_POST['mac']) ? trim($_POST['mac']) : '');
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid action specified.']);
    exit;
}

$mt_synced = false;

// MikroTik router sync if available
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
$routeros_file = file_exists($project_root . 'includes/RouterosAPI.php') ? $project_root . 'includes/RouterosAPI.php' : (file_exists($project_root . 'includes/routeros_api.class.php') ? $project_root . 'includes/routeros_api.class.php' : null);

if ($routeros_file && !empty($customer['router_id'])) {
    require_once $routeros_file;
    $router = $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$customer['router_id'], $company_id])->getRowArray();
    if ($router && class_exists('RouterosAPI')) {
        $port = !empty($router['port']) ? (int)$router['port'] : 8728;
        $probeHost = function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : ((strpos(trim($router['ip_address'], '[]'), ':') !== false && filter_var(trim($router['ip_address'], '[]'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) ? '[' . trim($router['ip_address'], '[]') . ']' : $router['ip_address']);
        $socket = @fsockopen($probeHost, $port, $errno, $errstr, 2);
        if ($socket) {
            fclose($socket);
            $API = new \RouterosAPI();
            $API->port = $port;
            $API->timeout = 3;
            if (@$API->connect($router['ip_address'], $router['username'], $router['password'])) {
                $is_pppoe = (strtolower($customer['connection_type'] ?? '') === 'pppoe');
                $path = $is_pppoe ? "/ppp/secret" : "/ip/hotspot/user";

                $mt_users = $API->comm($path . "/print", ["?name" => $customer['username']]);
                if (isset($mt_users[0])) {
                    if ($is_pppoe) {
                        if (empty($new_mac)) {
                            @$API->comm("/ppp/secret/set", [
                                ".id"        => $mt_users[0]['.id'],
                                "caller-id"  => ""
                            ]);
                            @$API->comm("/ppp/secret/unset", [
                                ".id"        => $mt_users[0]['.id'],
                                "value-name" => "caller-id"
                            ]);
                        } else {
                            @$API->comm("/ppp/secret/set", [
                                ".id"        => $mt_users[0]['.id'],
                                "caller-id"  => $new_mac
                            ]);
                        }
                    } else {
                        if (empty($new_mac)) {
                            @$API->comm("/ip/hotspot/user/set", [
                                ".id"         => $mt_users[0]['.id'],
                                "mac-address" => ""
                            ]);
                            @$API->comm("/ip/hotspot/user/unset", [
                                ".id"        => $mt_users[0]['.id'],
                                "value-name" => "mac-address"
                            ]);
                        } else {
                            @$API->comm("/ip/hotspot/user/set", [
                                ".id"         => $mt_users[0]['.id'],
                                "mac-address" => $new_mac
                            ]);
                        }
                    }
                    $mt_synced = true;
                }

                // If unlocking, also clear active sessions and cookies so user is disconnected and can re-authenticate
                if (empty($new_mac)) {
                    if ($is_pppoe) {
                        $actives = $API->comm("/ppp/active/print", ["?name" => $customer['username']]);
                        if (is_array($actives)) {
                            foreach ($actives as $act) {
                                if (isset($act['.id'])) {
                                    $API->comm("/ppp/active/remove", [".id" => $act['.id']]);
                                }
                            }
                        }
                    } else {
                        $actives = $API->comm("/ip/hotspot/active/print", ["?user" => $customer['username']]);
                        if (is_array($actives)) {
                            foreach ($actives as $act) {
                                if (isset($act['.id'])) {
                                    $API->comm("/ip/hotspot/active/remove", [".id" => $act['.id']]);
                                }
                            }
                        }
                        $cookies = $API->comm("/ip/hotspot/cookie/print", ["?user" => $customer['username']]);
                        if (is_array($cookies)) {
                            foreach ($cookies as $ck) {
                                if (isset($ck['.id'])) {
                                    $API->comm("/ip/hotspot/cookie/remove", [".id" => $ck['.id']]);
                                }
                            }
                        }
                    }
                }
                $API->disconnect();
            }
        }
    }
}

// Update DB - only set sync_required=1 if router was not directly synced
$sync_req = $mt_synced ? 0 : 1;
$db->query("UPDATE users SET mac_address = ?, sync_required = ? WHERE id = ?", [$new_mac, $sync_req, $customer_id]);

echo json_encode([
    'success' => true,
    'mac_address' => $new_mac,
    'action' => $action,
    'message' => 'MAC lock updated successfully.'
]);
exit;