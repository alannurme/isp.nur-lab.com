<?php
// cron/check_router_health.php
// Monitors router connectivity and alerts admins — Optimized to prevent CPU overload
// Schedule: Every 1 minute: */1 * * * * php /path/to/cron/check_router_health.php

date_default_timezone_set('Asia/Dhaka');
set_time_limit(55); // Safety: force-kill if script hangs

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('check_router_health.php');
if ($_lock_fp === false) { exit("check_router_health: already running.\n"); }

$start_time = microtime(true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/schema.php';
initializeSchema();

require_once __DIR__ . '/../includes/routeros_api.class.php';
require_once __DIR__ . '/../includes/notification_helper.php';
require_once __DIR__ . '/../includes/sms_helper.php';

$db = Database::getInstance();
$job_name = 'check_router_health';

echo "[" . date('Y-m-d H:i:s') . "] Starting Router Health Check\n";

try {
    $now_db = date('Y-m-d H:i:s');
    $routers = $db->fetchAll("SELECT r.*, c.is_demo, c.router_offline_sms_threshold FROM routers r JOIN companies c ON r.company_id = c.id WHERE r.status = 'enabled'");

    if (empty($routers)) {
        $message = "No enabled routers to check.";
        echo "$message\n";
        $db->exec("INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
            [$job_name, $message, round(microtime(true) - $start_time, 3), date('Y-m-d H:i:s')]);
        releaseCronLock($_lock_fp);
        return;
    }

    $online_count = 0;
    $offline_count = 0;

    foreach ($routers as $router) {
        echo "Checking router: {$router['name']} ({$router['ip_address']})\n";

        $API = new RouterosAPI();
        $API->is_demo = (bool)$router['is_demo'];

        if ($API->is_demo) {
            $is_online = true;
            $last_error_msg = null;
        } else {
            $max_retries = 2;
            $is_online = false;
            $last_error_msg = "Unknown error";
            $custom_port = !empty($router['port']) ? $router['port'] : 8728;

            $API->disable_backup_failover = true;
            for ($i = 1; $i <= $max_retries; $i++) {
                // Connection Attempt with 2.5s Timeout (IPv4 & IPv6 compatible)
                $probe_host = function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address'];
                $fp = @fsockopen($probe_host, $custom_port, $errno, $errstr, 2.5);
                if ($fp) {
                    fclose($fp);
                    $API->port = $custom_port;
                    $API->timeout = 3;
                    $API->attempts = 1;
                    $API->ignore_session_cache = true;
                    if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
                        $is_online = true;
                        $last_error_msg = null;
                        break;
                    } else {
                        $last_error_msg = "API Auth Failed: " . ($API->error_str ?? "Unknown");
                    }
                } else {
                    $last_error_msg = "TCP Connection Failed (Port $custom_port): $errstr";
                }
                
                if ($i < $max_retries) {
                    usleep(100000); // 100ms delay between retries
                }
            }

            if (!$is_online && !empty($router['backup_endpoints'])) {
                $backups = json_decode($router['backup_endpoints'], true);
                if (is_array($backups)) {
                    foreach ($backups as $bk) {
                        $bk_ip = trim((string)($bk['ip'] ?? ''));
                        if ($bk_ip === '') continue;
                        $bk_port = (int)($bk['port'] ?? 8728);
                        if ($bk_port <= 0 || $bk_port > 65535) $bk_port = 8728;
                        $probe_host = function_exists('formatSocketHost') ? formatSocketHost($bk_ip) : $bk_ip;
                        $fp = @fsockopen($probe_host, $bk_port, $errno, $errstr, 2.5);
                        if ($fp) {
                            fclose($fp);
                            $API->port = $bk_port;
                            $API->timeout = 3;
                            $API->attempts = 1;
                            $API->ignore_session_cache = true;
                            if ($API->connect($bk_ip, $router['username'], $router['password'])) {
                                $is_online = true;
                                $last_error_msg = null;
                                break;
                            }
                        }
                    }
                }
            }
        }

        if ($is_online) {
            $online_count++;
            echo "  ✓ Router is online\n";

            $db->exec("UPDATE routers SET last_health_check = ?, health_status = 'online', last_error = NULL WHERE id = ?", [$now_db, $router['id']]);

            $open_downtime = $db->fetchOne("SELECT id FROM router_downtimes WHERE router_id = ? AND online_time IS NULL ORDER BY id DESC LIMIT 1", [$router['id']]);
            if ($open_downtime) {
                $db->exec("UPDATE router_downtimes SET online_time = ?, duration_minutes = TIMESTAMPDIFF(MINUTE, offline_time, ?) WHERE id = ?", [$now_db, $now_db, $open_downtime['id']]);
            }

            try {
                $res = $API->comm("/system/resource/print");
                if (isset($res[0])) {
                    $resource = $res[0];
                    $cpu_load = $resource['cpu-load'] ?? '0';
                    $free_memory = isset($resource['free-memory']) ? number_format(($resource['free-memory'] / 1024 / 1024), 2) : '0';
                    $free_hdd = isset($resource['free-hdd-space']) ? number_format(($resource['free-hdd-space'] / 1024 / 1024), 2) : '0';
                    $uptime = $resource['uptime'] ?? '---';
                    $version = $resource['version'] ?? 'N/A';
                    $board_name = $resource['board-name'] ?? 'Unknown';

                    $hs_active = $API->comm("/ip/hotspot/active/print");
                    $ppp_active = $API->comm("/ppp/active/print");

                    if (is_array($hs_active)) {
                        try {
                            $db->exec("DELETE FROM sync_hotspot_active WHERE router_id = ?", [$router['id']]);
                            if (!empty($hs_active)) {
                                $v_strs = [];
                                $params = [];
                                foreach ($hs_active as $s) {
                                    $u = trim($s['user'] ?? '');
                                    $mac = trim($s['mac-address'] ?? '');
                                    if (!empty($u) || !empty($mac)) {
                                        $v_strs[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                                        array_push($params, $router['company_id'], $router['id'], $s['.id'] ?? '', $u, $s['address'] ?? '', $mac, $s['uptime'] ?? '', $s['login-by'] ?? '', (float)($s['bytes-in'] ?? 0), (float)($s['bytes-out'] ?? 0));
                                    }
                                }
                                if (!empty($v_strs)) {
                                    $db->exec("INSERT INTO sync_hotspot_active (company_id, router_id, mikrotik_id, user, address, mac_address, uptime, login_by, bytes_in, bytes_out, last_synced) VALUES " . implode(',', $v_strs), $params);
                                }
                            }
                        } catch (\Throwable $e) {}
                    }

                    if (is_array($ppp_active)) {
                        try {
                            $db->exec("DELETE FROM sync_pppoe_active WHERE router_id = ?", [$router['id']]);
                            if (!empty($ppp_active)) {
                                $v_strs = [];
                                $params = [];
                                foreach ($ppp_active as $s) {
                                    $u = trim($s['name'] ?? '');
                                    $mac = trim($s['caller-id'] ?? '');
                                    if (!empty($u)) {
                                        $v_strs[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                                        array_push($params, $router['company_id'], $router['id'], $s['.id'] ?? '', $u, $s['service'] ?? '', $mac, $s['address'] ?? '', $s['uptime'] ?? '', (float)($s['bytes-in'] ?? 0), (float)($s['bytes-out'] ?? 0));
                                    }
                                }
                                if (!empty($v_strs)) {
                                    $db->exec("INSERT INTO sync_pppoe_active (company_id, router_id, mikrotik_id, name, service, caller_id, address, uptime, bytes_in, bytes_out, last_synced) VALUES " . implode(',', $v_strs), $params);
                                }
                            }
                        } catch (\Throwable $e) {}
                    }

                    $count_h = is_array($hs_active) ? count($hs_active) : ($db->fetchOne("SELECT COUNT(*) as c FROM sync_hotspot_active WHERE router_id = ?", [$router['id']])['c'] ?? 0);
                    $count_p = is_array($ppp_active) ? count($ppp_active) : ($db->fetchOne("SELECT COUNT(*) as c FROM sync_pppoe_active WHERE router_id = ?", [$router['id']])['c'] ?? 0);

                    $cache_data = [
                        'success' => true,
                        'cpu_load' => $cpu_load,
                        'free_memory' => $free_memory,
                        'free_hdd' => $free_hdd,
                        'uptime' => $uptime,
                        'version' => $version,
                        'board_name' => $board_name,
                        'last_check' => date('Y-m-d H:i:s'),
                        'datetime' => date('M d, Y h:i:s A'),
                        'active_hotspot' => (int)$count_h,
                        'active_pppoe' => (int)$count_p
                    ];

                    $expires_at = date('Y-m-d H:i:s', time() + 5);
                    $db->exec("REPLACE INTO router_cache (router_id, cache_key, cache_value, expires_at) VALUES (?, 'system_status', ?, ?)", [
                        $router['id'],
                        json_encode($cache_data),
                        $expires_at
                    ]);
                }
            } catch (Exception $e) {
                echo "  ⚠ Failed to update resource cache: " . $e->getMessage() . "\n";
            }

            $API->disconnect();
        } else {
            $recent_cache = $db->fetchOne("SELECT id FROM router_cache WHERE router_id = ? AND cache_key = 'system_status' AND expires_at > NOW()", [$router['id']]);
            
            if ($recent_cache && ($router['health_status'] ?? 'unknown') === 'online') {
                 $online_count++;
                 echo "  ⚠ Connection temporary drop, using cached Online status.\n";
            } else {
                $offline_count++;
                echo "  ✗ Router is offline! Reason: $last_error_msg\n";

                $db->exec("UPDATE routers SET health_status = 'offline', last_error = ?, last_health_check = ? WHERE id = ?", [$last_error_msg, $now_db, $router['id']]);

                if (($router['health_status'] ?? 'unknown') !== 'offline') {
                    $open_downtime = $db->fetchOne("SELECT id FROM router_downtimes WHERE router_id = ? AND online_time IS NULL", [$router['id']]);
                    if (!$open_downtime) {
                        $db->exec("INSERT INTO router_downtimes (company_id, router_id, offline_time, last_error) VALUES (?, ?, ?, ?)", [$router['company_id'], $router['id'], $now_db, $last_error_msg]);
                    }

                    // Alert Admin
                    $company_id = $router['company_id'];
                    $alert_msg = "Router '{$router['name']}' ({$router['ip_address']}) is OFFLINE. Reason: $last_error_msg";
                    NotificationHelper::create($company_id, 'company_admin', null, 'Router Offline Alert', $alert_msg, 'danger');

                    // Check SMS
                    try {
                        if (!empty($router['contact_no'])) {
                            $last_sms = $db->fetchOne("SELECT created_at FROM sms_history WHERE company_id = ? AND recipient = ? AND message LIKE '%OFFLINE%' ORDER BY id DESC LIMIT 1", [$company_id, $router['contact_no']]);
                            $should_sms = true;
                            if ($last_sms) {
                                $diff = time() - strtotime($last_sms['created_at']);
                                $threshold = (int)($router['router_offline_sms_threshold'] ?? 60) * 60;
                                if ($diff < $threshold) {
                                    $should_sms = false;
                                }
                            }

                            if ($should_sms) {
                                $sms_msg = "Alert: Router '{$router['name']}' is OFFLINE. System is checking connection. - Nur-Lab ISP";
                                SMSHelper::send($company_id, $router['contact_no'], $sms_msg);
                            }
                        }
                    } catch (\Throwable $e) {
                        // Suppress error if sms_history table is missing or SMS fails
                    }
                }
            }
        }
        // Sleep 50ms between routers to prevent high CPU load on system
        usleep(50000);
    }

    $exec_time = round(microtime(true) - $start_time, 3);
    $message = "Checked routers: $online_count online, $offline_count offline.";
    echo "$message\n";
    $db->exec("INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
        [$job_name, $message, $exec_time, date('Y-m-d H:i:s')]);

} catch (Exception $e) {
    $exec_time = round(microtime(true) - $start_time, 3);
    $error_msg = "Error: " . $e->getMessage();
    echo "$error_msg\n";
    $db->exec("INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'error', ?, ?, ?)",
        [$job_name, $error_msg, $exec_time, date('Y-m-d H:i:s')]);
}

releaseCronLock($_lock_fp);