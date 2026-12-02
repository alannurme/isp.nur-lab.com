<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

error_reporting(E_ALL);
ini_set('display_errors', 0);
set_time_limit(300);

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_logged_in']) || !in_array($_SESSION['role'] ?? '', ['company_admin', 'manager', 'admin', 'superadmin', 'reseller'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access.']);
    exit;
}

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../../';
if (file_exists($project_root . 'includes/RouterosAPI.php')) {
    require_once $project_root . 'includes/RouterosAPI.php';
} elseif (file_exists($project_root . 'includes/routeros_api.class.php')) {
    require_once $project_root . 'includes/routeros_api.class.php';
} elseif (file_exists($project_root . 'backup/includes/routeros_api.class.php')) {
    require_once $project_root . 'backup/includes/routeros_api.class.php';
}

$db = \Config\Database::connect();
$company_id = $_SESSION['company_id'] ?? null;

if (!$company_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid session company ID.']);
    exit;
}

$customer_id = $_POST['customer_id'] ?? $_GET['customer_id'] ?? null;
$router_id = $_POST['router_id'] ?? $_GET['router_id'] ?? null;

// Determine target customers
$customers = [];
if (!empty($customer_id)) {
    $cust = $db->table('users')->where('id', $customer_id)->where('company_id', $company_id)->get()->getRowArray();
    if ($cust) {
        $customers[] = $cust;
    }
} elseif (!empty($router_id)) {
    $customers = $db->table('users')
        ->where('company_id', $company_id)
        ->where('router_id', $router_id)
        ->whereIn('role', ['customer', 'user'])
        ->get()->getResultArray();
} else {
    $customers = $db->table('users')
        ->where('company_id', $company_id)
        ->whereIn('role', ['customer', 'user'])
        ->get()->getResultArray();
}

if (empty($customers)) {
    echo json_encode([
        'success' => true,
        'message' => 'No customers found to sync.',
        'stats' => ['total' => 0, 'synced' => 0, 'skipped' => 0, 'errors' => 0]
    ]);
    exit;
}

// Group customers by router_id to minimize connection overhead
$by_router = [];
foreach ($customers as $c) {
    $r_id = !empty($c['router_id']) ? $c['router_id'] : 0;
    $by_router[$r_id][] = $c;
}

$total_synced = 0;
$total_skipped = 0;
$total_errors = 0;
$error_details = [];

$now = date('Y-m-d H:i:s');

foreach ($by_router as $r_id => $cust_list) {
    if (!$r_id) {
        // Fallback to primary router for company
        $router = $db->table('routers')->where('company_id', $company_id)->where('status', 'enabled')->orderBy('id', 'ASC')->get()->getRowArray();
    } else {
        $router = $db->table('routers')->where('id', $r_id)->where('company_id', $company_id)->get()->getRowArray();
    }

    if (!$router) {
        $total_errors += count($cust_list);
        $error_details[] = "No valid router found for " . count($cust_list) . " customer(s).";
        continue;
    }

    $API = class_exists('RouterosAPI') ? new RouterosAPI() : (class_exists('\RouterosAPI') ? new \RouterosAPI() : null);
    if (!$API) {
        $total_errors += count($cust_list);
        $error_details[] = "RouterosAPI class unavailable.";
        continue;
    }

    if (!empty($router['port'])) {
        $API->port = (int)$router['port'];
    }
    $API->timeout = 5;
    $API->attempts = 2;

    $probeHost = function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address'];
    $socket = @fsockopen($probeHost, $API->port ?: 8728, $errno, $errstr, 3);
    if (!$socket) {
        $total_errors += count($cust_list);
        $error_details[] = "Router {$router['name']} ({$router['ip_address']}) is unreachable.";
        continue;
    }
    fclose($socket);

    if (!$API->connect($router['ip_address'], $router['username'], $router['password'])) {
        $total_errors += count($cust_list);
        $error_details[] = "Authentication failed for router {$router['name']} ({$router['ip_address']}).";
        continue;
    }

    // Pre-fetch Mikrotik user list for faster lookup
    $mt_ppp_secrets = $API->comm("/ppp/secret/print", [".proplist" => ".id,name"]);
    $mt_hotspot_users = $API->comm("/ip/hotspot/user/print", [".proplist" => ".id,name"]);

    $ppp_map = [];
    if (is_array($mt_ppp_secrets)) {
        foreach ($mt_ppp_secrets as $s) {
            if (!empty($s['name'])) {
                $ppp_map[strtolower($s['name'])] = $s['.id'];
            }
        }
    }

    $hotspot_map = [];
    if (is_array($mt_hotspot_users)) {
        foreach ($mt_hotspot_users as $hu) {
            if (!empty($hu['name'])) {
                $hotspot_map[strtolower($hu['name'])] = $hu['.id'];
            }
        }
    }

    foreach ($cust_list as $cust) {
        $username = trim($cust['username'] ?? '');
        $password = $cust['password_raw'] ?? $cust['clear_password'] ?? $cust['password'] ?? '';
        $type = strtolower($cust['connection_type'] ?? 'pppoe');
        $profile = !empty($cust['package_name']) ? $cust['package_name'] : (!empty($cust['profile']) ? $cust['profile'] : 'default');

        if (empty($username)) {
            $total_skipped++;
            continue;
        }

        $is_active = ($cust['status'] === 'active');
        $is_not_expired = (empty($cust['expiry_date']) || $cust['expiry_date'] >= $now);
        $disabled_str = ($is_active && $is_not_expired) ? "no" : "yes";

        $mac = !empty($cust['mac_address']) ? $cust['mac_address'] : '';

        try {
            if (in_array($type, ['pppoe', 'ppp'])) {
                $params = [
                    'name' => $username,
                    'password' => $password,
                    'profile' => $profile,
                    'disabled' => $disabled_str
                ];
                if (!empty($mac)) {
                    $params['caller-id'] = $mac;
                }

                $uname_lower = strtolower($username);
                if (isset($ppp_map[$uname_lower])) {
                    $params['.id'] = $ppp_map[$uname_lower];
                    $API->comm("/ppp/secret/set", $params);
                    if (empty($mac)) {
                        @$API->comm("/ppp/secret/unset", [".id" => $ppp_map[$uname_lower], "value-name" => "caller-id"]);
                    }
                } else {
                    $API->comm("/ppp/secret/add", $params);
                }
                $total_synced++;

            } else {
                // Hotspot
                $params = [
                    'name' => $username,
                    'password' => $password,
                    'profile' => $profile,
                    'disabled' => $disabled_str
                ];
                if (!empty($mac)) {
                    $params['mac-address'] = $mac;
                }

                $uname_lower = strtolower($username);
                if (isset($hotspot_map[$uname_lower])) {
                    $params['.id'] = $hotspot_map[$uname_lower];
                    $API->comm("/ip/hotspot/user/set", $params);
                    if (empty($mac)) {
                        @$API->comm("/ip/hotspot/user/unset", [".id" => $hotspot_map[$uname_lower], "value-name" => "mac-address"]);
                    }
                } else {
                    $API->comm("/ip/hotspot/user/add", $params);
                }
                $total_synced++;
            }

            // Mark as synced in database
            $db->table('users')->where('id', $cust['id'])->update(['sync_required' => 0]);

        } catch (\Exception $e) {
            $total_errors++;
            $error_details[] = "Error syncing customer {$username}: " . $e->getMessage();
        }
    }

    $API->disconnect();
}

echo json_encode([
    'success' => true,
    'stats' => [
        'total' => count($customers),
        'synced' => $total_synced,
        'skipped' => $total_skipped,
        'errors' => $total_errors
    ],
    'error_details' => $error_details
]);