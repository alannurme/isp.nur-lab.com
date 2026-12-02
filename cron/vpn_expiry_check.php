<?php
// cron/vpn_expiry_check.php
// Checks for expired VPN accounts, disables or removes them from MikroTik, and handles auto-renewals.

if (!defined('CRON_ACCESS')) define('CRON_ACCESS', true);

date_default_timezone_set('Asia/Dhaka');
set_time_limit(240);

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('vpn_expiry_check.php');
if ($_lock_fp === false) {
    exit("vpn_expiry_check: already running.\n");
}

require_once __DIR__ . '/../includes/db.php';

$start_time = microtime(true);
$countDisabled = 0;
$countRenewed  = 0;
$countDeleted  = 0;
$routers_cache = [];

try {
    $db = Database::getInstance();

    // Ensure 'status' column exists in vpn_accounts on any database
    try {
        $hasStatus = $db->fetchOne("SHOW COLUMNS FROM vpn_accounts LIKE 'status'");
        if (empty($hasStatus)) {
            $db->query("ALTER TABLE vpn_accounts ADD COLUMN status VARCHAR(50) NOT NULL DEFAULT 'active' AFTER vpn_type");
        }
    } catch (\Throwable $e) {}

    if (!class_exists('RouterosAPI')) {
        $apiPath = __DIR__ . '/../includes/routeros_api.class.php';
        if (file_exists($apiPath)) {
            require_once $apiPath;
        } elseif (file_exists(__DIR__ . '/../includes/RouterosAPI.php')) {
            require_once __DIR__ . '/../includes/RouterosAPI.php';
        }
    }

    echo "[" . date('Y-m-d H:i:s') . "] Starting VPN expiry check...\n";

    $now = date('Y-m-d H:i:s');
    $sql = "SELECT v.*, 
                   r.name AS router_name, r.ip_address, r.username AS r_user, r.password AS r_pass, r.api_port,
                   p.price AS package_price, p.offer_price AS package_offer_price, p.duration_days, p.name AS package_name,
                   c.balance AS customer_balance, c.name AS customer_name
            FROM vpn_accounts v 
            JOIN vpn_routers r ON v.router_id = r.id 
            LEFT JOIN vpn_customers c ON v.customer_id = c.id
            LEFT JOIN vpn_packages p ON v.package_id = p.id
            WHERE v.expiry_date IS NOT NULL AND v.expiry_date <= ?";

    $expiredVpns = $db->fetchAll($sql, [$now]);
    echo "Found " . count($expiredVpns) . " expired VPN account(s).\n";

    // Helper to get cached RouterOS API connection
    $getRouterApi = function($routerId, $ip, $user, $pass, $port) use (&$routers_cache) {
        if (array_key_exists($routerId, $routers_cache)) {
            return $routers_cache[$routerId];
        }

        if (!class_exists('RouterosAPI')) {
            $routers_cache[$routerId] = false;
            return false;
        }

        $api = new \RouterosAPI();
        $api->port = !empty($port) ? (int)$port : 8728;
        $api->timeout = 6;

        if ($api->connect($ip, $user, $pass)) {
            $routers_cache[$routerId] = $api;
            return $api;
        } else {
            echo "  [WARN] Could not connect to router ID {$routerId} ({$ip}:{$port}): " . ($api->error_str ?? 'timeout') . "\n";
            $routers_cache[$routerId] = false;
            return false;
        }
    };

    foreach ($expiredVpns as $vpn) {
        $expiryTime   = strtotime($vpn['expiry_date']);
        $sevenDaysAgo = time() - (7 * 24 * 60 * 60);
        $user         = trim($vpn['vpn_user']);
        $ip           = trim($vpn['vpn_ip'] ?? '');
        $routerApi    = $getRouterApi($vpn['router_id'], $vpn['ip_address'], $vpn['r_user'], $vpn['r_pass'], $vpn['api_port']);

        // ─────────────────────────────────────────────────────────────────
        // CASE 1: Expired > 7 days ago -> REMOVE completely from MT & DB
        // ─────────────────────────────────────────────────────────────────
        if ($expiryTime < $sevenDaysAgo) {
            echo "  Processing >7 days expired removal for: {$user}\n";

            if ($routerApi) {
                // 1. Remove WireGuard Peer
                $wgPeers = $routerApi->comm("/interface/wireguard/peers/print");
                if (is_array($wgPeers)) {
                    foreach ($wgPeers as $peer) {
                        $matchUser = (isset($peer['comment']) && strpos($peer['comment'], $user) !== false);
                        $matchIp   = (!empty($ip) && isset($peer['allowed-address']) && strpos($peer['allowed-address'], $ip) !== false);
                        if ($matchUser || $matchIp) {
                            $routerApi->comm("/interface/wireguard/peers/remove", [".id" => $peer['.id']]);
                            echo "    Removed WireGuard peer for: {$user}\n";
                        }
                    }
                }

                // 2. Remove PPP Secret
                $sec = $routerApi->comm("/ppp/secret/print", ["?name" => $user]);
                if (is_array($sec)) {
                    foreach ($sec as $s) {
                        if (isset($s['.id'])) {
                            $routerApi->comm("/ppp/secret/remove", [".id" => $s['.id']]);
                            echo "    Removed PPP secret for: {$user}\n";
                        }
                    }
                }

                // 3. Kick Active PPP Sessions
                $act = $routerApi->comm("/ppp/active/print", ["?name" => $user]);
                if (is_array($act)) {
                    foreach ($act as $a) {
                        if (isset($a['.id'])) {
                            $routerApi->comm("/ppp/active/remove", [".id" => $a['.id']]);
                            echo "    Kicked active PPP session for: {$user}\n";
                        }
                    }
                }

                // 4. Remove NAT port forwards
                $natRules = $routerApi->comm("/ip/firewall/nat/print");
                if (is_array($natRules)) {
                    foreach ($natRules as $rule) {
                        $matchUser = (isset($rule['comment']) && strpos($rule['comment'], $user) !== false);
                        $matchIp   = (!empty($ip) && isset($rule['to-addresses']) && $rule['to-addresses'] === $ip);
                        if ($matchUser || $matchIp) {
                            $routerApi->comm("/ip/firewall/nat/remove", [".id" => $rule['.id']]);
                            echo "    Removed NAT rule for: {$user}\n";
                        }
                    }
                }
            }

            // Clean database records
            $db->query("DELETE FROM vpn_port_forwards WHERE vpn_id = ?", [$vpn['id']]);
            $db->query("DELETE FROM vpn_accounts WHERE id = ?", [$vpn['id']]);
            echo "    Deleted VPN account from DB: {$user}\n";
            $countDeleted++;
            continue;
        }

        // ─────────────────────────────────────────────────────────────────
        // CASE 2: Check for Auto-Renewal
        // ─────────────────────────────────────────────────────────────────
        $hasPackage = !empty($vpn['package_id']) && !empty($vpn['package_name']) && !empty($vpn['customer_id']);
        $price = 0;
        $days  = 30;

        if ($hasPackage) {
            $price = (float)$vpn['package_price'];
            if (!empty($vpn['package_offer_price']) && (float)$vpn['package_offer_price'] > 0) {
                $price = (float)$vpn['package_offer_price'];
            }
            $days = (int)($vpn['duration_days'] ?? 30);
            if ($days <= 0) $days = 30;

            // Extra port calculations
            $extra_ports_row = $db->fetchOne("SELECT COUNT(*) as cnt FROM vpn_port_forwards WHERE vpn_id = ? AND is_extra = 1", [$vpn['id']]);
            $extra_ports = (int)($extra_ports_row['cnt'] ?? 0);
            $all_ports_row = $db->fetchOne("SELECT COUNT(*) as cnt FROM vpn_port_forwards WHERE vpn_id = ?", [$vpn['id']]);
            $total_ports = (int)($all_ports_row['cnt'] ?? 0);
            if ($extra_ports === 0 && $total_ports > 2) {
                $extra_ports = $total_ports - 2;
            }
            $extra_port_price = 50.00;
            $price += ($extra_ports * $extra_port_price);
        }

        $customerBalance = (float)($vpn['customer_balance'] ?? 0);

        if ($hasPackage && $customerBalance >= $price && $price > 0) {
            // Auto-renew successfully
            $newBalance = $customerBalance - $price;
            $newExpiry  = date('Y-m-d H:i:s', strtotime("+{$days} days", strtotime($vpn['expiry_date'])));
            if (strtotime($newExpiry) <= time()) {
                $newExpiry = date('Y-m-d H:i:s', strtotime("+{$days} days"));
            }

            $db->query("UPDATE vpn_customers SET balance = ? WHERE id = ?", [$newBalance, $vpn['customer_id']]);
            try {
                $db->query("UPDATE vpn_accounts SET expiry_date = ?, status = 'active' WHERE id = ?", [$newExpiry, $vpn['id']]);
            } catch (\Throwable $e) {
                $db->query("UPDATE vpn_accounts SET expiry_date = ? WHERE id = ?", [$newExpiry, $vpn['id']]);
            }

            try {
                $db->query("INSERT INTO vpn_wallet_transactions (customer_id, type, amount, description, invoice_id, created_at) VALUES (?, 'debit', ?, ?, ?, NOW())", [
                    $vpn['customer_id'],
                    $price,
                    "Auto-renewed VPN {$user} for {$days} days",
                    'RENEW-' . strtoupper(bin2hex(random_bytes(4)))
                ]);
            } catch (\Throwable $e) {}

            // Re-enable in MikroTik
            if ($routerApi) {
                // PPP Secret
                $sec = $routerApi->comm("/ppp/secret/print", ["?name" => $user]);
                if (is_array($sec)) {
                    foreach ($sec as $s) {
                        if (isset($s['.id'])) {
                            $routerApi->comm("/ppp/secret/set", [".id" => $s['.id'], "disabled" => "no"]);
                        }
                    }
                }

                // WireGuard Peer
                $wgPeers = $routerApi->comm("/interface/wireguard/peers/print");
                if (is_array($wgPeers)) {
                    foreach ($wgPeers as $p) {
                        $matchUser = (isset($p['comment']) && strpos($p['comment'], $user) !== false);
                        $matchIp   = (!empty($ip) && isset($p['allowed-address']) && strpos($p['allowed-address'], $ip) !== false);
                        if ($matchUser || $matchIp) {
                            $routerApi->comm("/interface/wireguard/peers/set", [".id" => $p['.id'], "disabled" => "no"]);
                        }
                    }
                }

                // NAT rules
                $natRules = $routerApi->comm("/ip/firewall/nat/print");
                if (is_array($natRules)) {
                    foreach ($natRules as $rule) {
                        $matchUser = (isset($rule['comment']) && strpos($rule['comment'], $user) !== false);
                        $matchIp   = (!empty($ip) && isset($rule['to-addresses']) && $rule['to-addresses'] === $ip);
                        if ($matchUser || $matchIp) {
                            $routerApi->comm("/ip/firewall/nat/set", [".id" => $rule['.id'], "disabled" => "no"]);
                        }
                    }
                }
            }

            echo "  Auto-renewed VPN: {$user} until {$newExpiry} (Deducted {$price} BDT)\n";
            $countRenewed++;
        } else {
            // ─────────────────────────────────────────────────────────────
            // CASE 3: No balance / no package -> DISABLE immediately in MT
            // ─────────────────────────────────────────────────────────────
            if ($routerApi) {
                // 1. Disable PPP Secret
                $sec = $routerApi->comm("/ppp/secret/print", ["?name" => $user]);
                if (is_array($sec)) {
                    foreach ($sec as $s) {
                        if (isset($s['.id'])) {
                            $routerApi->comm("/ppp/secret/set", [
                                ".id" => $s['.id'], 
                                "disabled" => "yes",
                                "comment" => "Expired: " . date('Y-m-d H:i')
                            ]);
                            echo "  Disabled PPP Secret in MikroTik: {$user}\n";
                        }
                    }
                }

                // 2. Kill Active PPP Sessions
                $act = $routerApi->comm("/ppp/active/print", ["?name" => $user]);
                if (is_array($act)) {
                    foreach ($act as $a) {
                        if (isset($a['.id'])) {
                            $routerApi->comm("/ppp/active/remove", [".id" => $a['.id']]);
                            echo "  Kicked active session for: {$user}\n";
                        }
                    }
                }

                // 3. Disable WireGuard Peer
                $wgPeers = $routerApi->comm("/interface/wireguard/peers/print");
                if (is_array($wgPeers)) {
                    foreach ($wgPeers as $p) {
                        $matchUser = (isset($p['comment']) && strpos($p['comment'], $user) !== false);
                        $matchIp   = (!empty($ip) && isset($p['allowed-address']) && strpos($p['allowed-address'], $ip) !== false);
                        if ($matchUser || $matchIp) {
                            $routerApi->comm("/interface/wireguard/peers/set", [".id" => $p['.id'], "disabled" => "yes"]);
                            echo "  Disabled WireGuard Peer in MikroTik: {$user}\n";
                        }
                    }
                }

                // 4. Disable NAT port forward rules
                $natRules = $routerApi->comm("/ip/firewall/nat/print");
                if (is_array($natRules)) {
                    foreach ($natRules as $rule) {
                        $matchUser = (isset($rule['comment']) && strpos($rule['comment'], $user) !== false);
                        $matchIp   = (!empty($ip) && isset($rule['to-addresses']) && $rule['to-addresses'] === $ip);
                        if ($matchUser || $matchIp) {
                            $routerApi->comm("/ip/firewall/nat/set", [".id" => $rule['.id'], "disabled" => "yes"]);
                        }
                    }
                }
            }

            try {
                $db->query("UPDATE vpn_accounts SET status = 'expired' WHERE id = ?", [$vpn['id']]);
            } catch (\Throwable $e) {}
            echo "  Marked expired in DB & disabled on router: {$user}\n";
            $countDisabled++;
        }
    }

    // Disconnect all open router connections
    foreach ($routers_cache as $api) {
        if ($api && method_exists($api, 'disconnect')) {
            $api->disconnect();
        }
    }

    $exec_time = round(microtime(true) - $start_time, 3);
    $final_msg = "VPN expiry check complete. Disabled: {$countDisabled}, Auto-renewed: {$countRenewed}, Removed: {$countDeleted}";
    echo "{$final_msg} (Duration: {$exec_time}s)\n";

    // Write to cron_job_logs
    try {
        $db->query(
            "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
            ['vpn_expiry_check', $final_msg, $exec_time, date('Y-m-d H:i:s')]
        );
    } catch (\Throwable $e) {}

    // Update vpn_settings
    try {
        $ins = $db->prepare("INSERT INTO vpn_settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
        $ins->execute(['cron_last_run', date('Y-m-d H:i:s')]);
        $ins->execute(['cron_last_processed', $countDisabled]);
        $ins->execute(['cron_last_status', 'success']);
    } catch (\Throwable $e) {}

} catch (\Throwable $ex) {
    $exec_time = round(microtime(true) - $start_time, 3);
    $error_msg = "VPN Expiry Check Exception: " . $ex->getMessage();
    echo "{$error_msg}\n";

    // Disconnect routers if any
    foreach ($routers_cache as $api) {
        if ($api && method_exists($api, 'disconnect')) {
            @$api->disconnect();
        }
    }

    try {
        $db = Database::getInstance();
        $db->query(
            "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'error', ?, ?, ?)",
            ['vpn_expiry_check', $error_msg, $exec_time, date('Y-m-d H:i:s')]
        );
        $ins = $db->prepare("INSERT INTO vpn_settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
        $ins->execute(['cron_last_run', date('Y-m-d H:i:s')]);
        $ins->execute(['cron_last_status', 'error']);
    } catch (\Throwable $e) {}
}
