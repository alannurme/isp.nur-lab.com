<?php
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
header('Content-Type: application/json');
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}
if (file_exists(ROOTPATH . 'includes/routeros_api.class.php')) {
    require_once ROOTPATH . 'includes/routeros_api.class.php';
}

$db         = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;
$session_router_id = $_SESSION['router_id'] ?? null;

session_write_close(); 

// Transient caching for traffic polling (prevent hammer on RouterOS API)
$cache_key = 'traffic_cache_' . md5(($_GET['username'] ?? '') . '_' . ($_GET['interface'] ?? '') . '_' . ($_GET['type'] ?? '') . '_' . $company_id);
if (function_exists('apcu_fetch')) {
    $cached = apcu_fetch($cache_key);
    if ($cached !== false) {
        echo $cached;
        exit;
    }
}
$username  = trim($_GET['username'] ?? '');
$interface = trim($_GET['interface'] ?? '');
$conn_type = strtolower($_GET['type'] ?? 'pppoe');

$rx_bps = 0;
$tx_bps = 0;
$monitored_name = '';
$found = false;

// ── MODE A: CUSTOMER SPECIFIC TRAFFIC ──────────────────────────────────
if (!empty($username)) {
    $customer = $db->fetchOne("SELECT * FROM users WHERE company_id = ? AND LOWER(TRIM(username)) = LOWER(?)", [$company_id, strtolower($username)]);
    if (!$customer) {
        $v = $db->fetchOne("SELECT assigned_to FROM vouchers WHERE company_id = ? AND LOWER(TRIM(code)) = LOWER(?)", [$company_id, strtolower($username)]);
        if ($v && !empty($v['assigned_to'])) {
            $username = trim($v['assigned_to']);
            $customer = $db->fetchOne("SELECT * FROM users WHERE company_id = ? AND LOWER(TRIM(username)) = LOWER(?)", [$company_id, strtolower($username)]);
        }
    }

    $active = null;
    if ($conn_type === 'pppoe') {
        $active = $db->fetchOne(
            "SELECT * FROM sync_pppoe_active WHERE company_id = ? AND LOWER(TRIM(name)) = LOWER(?) LIMIT 1",
            [$company_id, strtolower($username)]
        );
    } else {
        $active = $db->fetchOne(
            "SELECT * FROM sync_hotspot_active WHERE company_id = ? AND LOWER(TRIM(user)) = LOWER(?) LIMIT 1",
            [$company_id, strtolower($username)]
        );
        if (!$active) {
            $active = $db->fetchOne(
                "SELECT * FROM sync_hotspot_active WHERE company_id = ? AND LOWER(TRIM(user)) IN
                 (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = ? AND (LOWER(TRIM(assigned_to)) = LOWER(?) OR LOWER(TRIM(used_by)) = LOWER(?))) LIMIT 1",
                [$company_id, $company_id, strtolower($username), strtolower($username)]
            );
        }
    }

    $router_id = $active['router_id'] ?? ($customer['router_id'] ?? $session_router_id);
    $router    = null;
    if ($router_id) {
        $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
    }
    if (!$router) {
        $router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$company_id]);
    }

    if ($router && class_exists('RouterosAPI')) {
        if (($router['health_status'] ?? 'unknown') === 'offline' && !empty($router['last_health_check']) && (time() - strtotime($router['last_health_check'])) < 15) {
            if ($active) {
                $rx_bps = (float)($active['bytes_in'] ?? 0);
                $tx_bps = (float)($active['bytes_out'] ?? 0);
                $monitored_name = "Synced DB Data";
                $found = true;
            }
        } else {
            [$api_ip, $api_port] = function_exists('parseRouterHostPort')
                ? parseRouterHostPort($router['ip_address'], $router['port'] ?? 8728)
                : [trim($router['ip_address']), (int)($router['port'] ?? 8728)];

            $API          = new RouterosAPI();
            $API->timeout = 3;
            $API->port    = $api_port;

            if (@$API->connect($api_ip, $router['username'], $router['password'])) {
                if ($conn_type === 'pppoe') {
                    $pppoe_iface = "<pppoe-" . $username . ">";
                    $stats = $API->comm("/interface/monitor-traffic", [
                        "interface" => $pppoe_iface,
                        "once" => ""
                    ]);

                    if (isset($stats[0]) && !isset($stats[0]['!trap'])) {
                        $data = $stats[0];
                        $rx_bps = (float)($data['rx-bits-per-second'] ?? 0);
                        $tx_bps = (float)($data['tx-bits-per-second'] ?? 0);
                        $monitored_name = $pppoe_iface;
                        $found = true;
                    } else {
                        // Fallback: Check /ppp/active or /interface print for dynamic interface name
                        $ppp_actives = $API->comm("/ppp/active/print", ["?name" => $username]);
                        if (is_array($ppp_actives) && isset($ppp_actives[0]['name'])) {
                            // Check simple queues or dynamic interfaces
                            $user_ip = $ppp_actives[0]['address'] ?? '';
                            if (!empty($user_ip)) {
                                $all_q = $API->comm('/queue/simple/print');
                                if (is_array($all_q)) {
                                    foreach ($all_q as $q) {
                                        $q_target = $q['target'] ?? '';
                                        if (strpos($q_target, $user_ip) !== false) {
                                            if (isset($q['rate'])) {
                                                $rate_parts = explode('/', $q['rate']);
                                                $tx_bps = (float)($rate_parts[0] ?? 0);
                                                $rx_bps = (float)($rate_parts[1] ?? 0);
                                                $monitored_name = "PPPoE Queue (" . $user_ip . ")";
                                                $found = true;
                                                break;
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                } else {
                    $all_hs = $API->comm('/ip/hotspot/active/print');
                    $vouchers = $db->fetchAll(
                        "SELECT code FROM vouchers WHERE company_id = ? AND (LOWER(TRIM(assigned_to)) = LOWER(?) OR LOWER(TRIM(used_by)) = LOWER(?))",
                        [$company_id, strtolower($username), strtolower($username)]
                    );
                    $valid_codes = array_map(function($v){ return strtolower(trim($v['code'])); }, $vouchers);
                    $valid_codes[] = strtolower($username);

                    $hs_item = null;
                    if (is_array($all_hs)) {
                        foreach ($all_hs as $item) {
                            if (in_array(strtolower(trim($item['user'] ?? '')), $valid_codes)) {
                                $hs_item = $item;
                                break;
                            }
                        }
                    }

                    if ($hs_item) {
                        $active_ip = $hs_item['address'] ?? '';
                        if ($active_ip) {
                            $all_q = $API->comm('/queue/simple/print');
                            if (is_array($all_q)) {
                                foreach ($all_q as $q) {
                                    $q_target = $q['target'] ?? '';
                                    if (strpos($q_target, $active_ip) !== false) {
                                        if (isset($q['rate'])) {
                                            $rate_parts = explode('/', $q['rate']);
                                            $tx_bps = (float)($rate_parts[0] ?? 0);
                                            $rx_bps = (float)($rate_parts[1] ?? 0);
                                            $monitored_name = "Hotspot Queue (" . $active_ip . ")";
                                            $found = true;
                                            break;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                $API->disconnect();
            }
        }
    }

    if (!$found && $active) {
        $rx_bps = (float)($active['bytes_in'] ?? 0);
        $tx_bps = (float)($active['bytes_out'] ?? 0);
        $monitored_name = "Synced DB Data";
    }

// ── MODE B: ROUTER INTERFACE TRAFFIC (ether1, ether2, etc.) ────────────
} else {
    $req_router_id = $_GET['router_id'] ?? null;
    $router_id = $req_router_id ?: $session_router_id;
    $router    = null;
    if ($router_id) {
        $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
    }
    if (!$router) {
        $router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$company_id]);
    }

    if ($router) {
        if (($router['health_status'] ?? 'unknown') === 'offline' && !empty($router['last_health_check']) && (time() - strtotime($router['last_health_check'])) < 15) {
            echo json_encode([
                'success'   => true,
                'interface' => !empty($interface) ? $interface : 'ether1',
                'monitored' => !empty($interface) ? $interface : 'ether1',
                'tx'        => 0,
                'rx'        => 0,
                'tx_kbps'   => 0,
                'rx_kbps'   => 0,
                'timestamp' => time()
            ]);
            exit;
        }

        $iface_to_check = !empty($interface) ? preg_replace('/\s*\((Default|Running|Disabled)\)/i', '', $interface) : 'ether1';
        $iface_to_check = trim(htmlspecialchars_decode($iface_to_check));
        $target_iface = $iface_to_check;
        $is_all = empty($target_iface) || in_array(strtolower($target_iface), ['all', 'all interfaces', 'all-interfaces', 'all_interfaces']);

        [$api_ip, $api_port] = function_exists('parseRouterHostPort')
            ? parseRouterHostPort($router['ip_address'], $router['port'] ?? 8728)
            : [trim($router['ip_address']), (int)($router['port'] ?? 8728)];

        if (class_exists('RouterosAPI')) {
            $API          = new RouterosAPI();
            $API->timeout = 2;
            $API->port    = $api_port;

            if (@$API->connect($api_ip, $router['username'], $router['password'])) {
                if ($is_all) {
                    $ifaces = $API->comm("/interface/print");
                    $running_ifaces = [];
                    if (is_array($ifaces)) {
                        foreach ($ifaces as $if) {
                            $if_name = $if['name'] ?? '';
                            if (empty($if_name) || strpos($if_name, '<') !== false) continue;
                            if (isset($if['running']) && strtolower((string)$if['running']) === 'true') {
                                $running_ifaces[] = $if_name;
                            }
                        }
                    }
                    if (!empty($running_ifaces)) {
                        $mon_target = implode(',', array_slice($running_ifaces, 0, 10));
                        $stats = $API->comm("/interface/monitor-traffic", [
                            "interface" => $mon_target,
                            "once" => ""
                        ]);
                        if (is_array($stats)) {
                            foreach ($stats as $st) {
                                if (isset($st['!trap'])) continue;
                                $rx_bps += (float)($st['rx-bits-per-second'] ?? 0);
                                $tx_bps += (float)($st['tx-bits-per-second'] ?? 0);
                            }
                            $monitored_name = 'All Interfaces';
                        }
                    }
                } else {
                    $stats = $API->comm("/interface/monitor-traffic", [
                        "interface" => $target_iface,
                        "once" => ""
                    ]);

                    if ((!isset($stats[0]) || isset($stats[0]['!trap'])) && strtoupper($target_iface) === 'PPPOE') {
                        $stats = $API->comm("/interface/monitor-traffic", [
                            "interface" => "all-ppp",
                            "once" => ""
                        ]);
                        if (isset($stats[0]) && !isset($stats[0]['!trap'])) {
                            $monitored_name = 'all-ppp';
                        }
                    }

                    if (!isset($stats[0]) || isset($stats[0]['!trap'])) {
                        $ifaces = $API->comm("/interface/print");
                        if (is_array($ifaces) && !empty($ifaces)) {
                            $valid_iface = null;
                            foreach ($ifaces as $if) {
                                $if_name = $if['name'] ?? '';
                                if (empty($if_name) || strpos($if_name, '<') !== false) continue;

                                if (strtolower($if_name) === strtolower($target_iface) || strtolower($if_name) === strtolower(htmlspecialchars_decode($target_iface))) {
                                    $valid_iface = $if_name;
                                    break;
                                }
                            }

                            if ($valid_iface) {
                                $stats = $API->comm("/interface/monitor-traffic", [
                                    "interface" => $valid_iface,
                                    "once" => ""
                                ]);
                                $monitored_name = $valid_iface;
                            }
                        }
                    }

                    if (isset($stats[0]) && !isset($stats[0]['!trap'])) {
                        $data = $stats[0];
                        $rx_bps = (float)($data['rx-bits-per-second'] ?? 0);
                        $tx_bps = (float)($data['tx-bits-per-second'] ?? 0);
                        if (empty($monitored_name)) $monitored_name = $target_iface;
                    }
                }
                $API->disconnect();
            }
        }
    }
}

$rx_mbps = round($rx_bps / 1000000, 3);
$tx_mbps = round($tx_bps / 1000000, 3);

$rx_kbps = round($rx_bps / 1000, 1);
$tx_kbps = round($tx_bps / 1000, 1);

$response_json = json_encode([
    'success'   => true,
    'interface' => !empty($interface) ? $interface : ($monitored_name ?: 'ether1'),
    'monitored' => $monitored_name,
    'tx'        => $tx_mbps,
    'rx'        => $rx_mbps,
    'tx_kbps'   => $tx_kbps,
    'rx_kbps'   => $rx_kbps,
    'timestamp' => time()
]);

if (function_exists('apcu_store') && isset($cache_key)) {
    apcu_store($cache_key, $response_json, 1); // 1-second TTL cache
}

echo $response_json;