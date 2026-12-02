<?php
// cron/auto_sync_cache.php
// Auto-syncs MikroTik data to local cache — BATCH mode (round-robin per run)
// Schedule: */5 * * * * /usr/bin/php /path/to/cron/auto_sync_cache.php

date_default_timezone_set('Asia/Dhaka');
set_time_limit(240); // Safety cap — normally finishes in < 30s with batch

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('auto_sync_cache.php');
if ($_lock_fp === false) { exit("auto_sync_cache: already running.\n"); }

$start_time = microtime(true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/routeros_api.class.php';
require_once __DIR__ . '/../includes/notification_helper.php';

$db = Database::getInstance();
$job_name   = 'auto_sync_cache';
$BATCH_SIZE = 3; // Process 3 routers per run — change to 2 if still heavy

// Ensure tables exist (self-healing)
try {
    $db->exec("CREATE TABLE IF NOT EXISTS user_usage_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INT NOT NULL,
        username VARCHAR(191) NOT NULL,
        usage_date DATE NOT NULL,
        bytes_in BIGINT DEFAULT 0,
        bytes_out BIGINT DEFAULT 0,
        total_bytes BIGINT DEFAULT 0,
        UNIQUE(company_id, username, usage_date)
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS user_traffic_cache_v2 (
        username VARCHAR(191) NOT NULL,
        mac_address VARCHAR(191) NOT NULL DEFAULT '',
        company_id INT NOT NULL,
        last_bytes_in BIGINT DEFAULT 0,
        last_bytes_out BIGINT DEFAULT 0,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (username, mac_address, company_id)
    )");
} catch (Exception $e) {}


// Traffic Helper Function
function logTrafficUsage($db, $company_id, $username, $bytes_in, $bytes_out, $mac_address = '') {
    static $user_cache = [];
    if (!$username || (!$bytes_in && !$bytes_out)) return;
    
    $clean_username = strtolower(trim($username));
    $cache_key = $company_id . '|' . $clean_username;
    
    if (!isset($user_cache[$cache_key])) {
        // Always find the canonical username from the users table first
        $user = $db->fetchOne("SELECT username FROM users WHERE company_id = ? AND LOWER(TRIM(username)) = LOWER(TRIM(?))", [$company_id, $username]);
        if (!$user) {
            // Fallback: Check if the username is a voucher code assigned to a customer
            $voucher = $db->fetchOne("SELECT assigned_to FROM vouchers WHERE company_id = ? AND LOWER(TRIM(code)) = LOWER(TRIM(?))", [$company_id, $username]);
            if ($voucher && !empty($voucher['assigned_to'])) {
                $user_cache[$cache_key] = $voucher['assigned_to'];
            } else {
                $user_cache[$cache_key] = false;
            }
        } else {
            $user_cache[$cache_key] = $user['username']; 
        }
    }
    
    if ($user_cache[$cache_key] === false) {
        return;
    }
    $username = $user_cache[$cache_key];
    
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');
    
    // Get last known counters from router for this user (cached by username and MAC)
    $cache = $db->fetchOne("SELECT last_bytes_in, last_bytes_out FROM user_traffic_cache_v2 WHERE username = ? AND mac_address = ? AND company_id = ?", [$username, $mac_address, $company_id]);
    
    $delta_in = 0;
    $delta_out = 0;
    
    if ($cache) {
        $last_in = (float)$cache['last_bytes_in'];
        $last_out = (float)$cache['last_bytes_out'];
        
        // Calculate Delta (Current - Last)
        if ($bytes_in >= $last_in) {
            $delta_in = $bytes_in - $last_in;
        } else {
            // Router rebooted or counter reset: cap maximum initial delta to 1GB to prevent fake spikes
            $delta_in = ($bytes_in > 0 && $bytes_in < 1073741824) ? $bytes_in : 0;
        }
        
        if ($bytes_out >= $last_out) {
            $delta_out = $bytes_out - $last_out;
        } else {
            // Router rebooted or counter reset: cap maximum initial delta to 1GB to prevent fake spikes
            $delta_out = ($bytes_out > 0 && $bytes_out < 1073741824) ? $bytes_out : 0;
        }
    } else {
        // First time seeing this user session
        $delta_in = 0; // Don't log current total as daily delta on first run to avoid spike
        $delta_out = 0;
    }
    
    $delta_total = $delta_in + $delta_out;
    
    if ($delta_total > 0) {
        // Update or Insert Daily Log
        $existing = $db->fetchOne("SELECT id FROM user_usage_logs WHERE company_id = ? AND username = ? AND usage_date = ?", [$company_id, $username, $today]);
        if ($existing) {
            $db->exec("UPDATE user_usage_logs SET 
                       bytes_in = bytes_in + ?, 
                       bytes_out = bytes_out + ?, 
                       total_bytes = total_bytes + ? 
                       WHERE id = ?", [$delta_in, $delta_out, $delta_total, $existing['id']]);
        } else {
            $db->exec("INSERT INTO user_usage_logs (company_id, username, usage_date, bytes_in, bytes_out, total_bytes) 
                       VALUES (?, ?, ?, ?, ?, ?)", [$company_id, $username, $today, $delta_in, $delta_out, $delta_total]);
        }
    }
                
    // Update Cache for next comparison
    $db->exec("INSERT INTO user_traffic_cache_v2 (username, mac_address, company_id, last_bytes_in, last_bytes_out, updated_at) 
               VALUES (?, ?, ?, ?, ?, ?) 
               ON DUPLICATE KEY UPDATE last_bytes_in = ?, last_bytes_out = ?, updated_at = ?", 
               [$username, $mac_address, $company_id, $bytes_in, $bytes_out, $now, $bytes_in, $bytes_out, $now]);
}

echo "[" . date('Y-m-d H:i:s') . "] Starting Auto Sync Cache (BATCH mode)\n";

try {
    // --- BATCH ROUND-ROBIN LOGIC (Online routers only) ---
    // Fetch ALL enabled and online routers ordered by id (consistent order each run)
    $all_routers = $db->fetchAll("SELECT r.*, c.is_demo FROM routers r JOIN companies c ON r.company_id = c.id WHERE r.status = 'enabled' AND (r.health_status IS NULL OR r.health_status = 'online') ORDER BY r.id ASC");

    if (empty($all_routers)) {
        $message = "No enabled routers found.";
        echo "$message\n";
        $db->exec("INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
            [$job_name, $message, round(microtime(true) - $start_time, 3), date('Y-m-d H:i:s')]);
        releaseCronLock($_lock_fp);
        exit;
    }

    $total_routers = count($all_routers);

    // Read saved offset from settings table
    $offset_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'auto_sync_cache_offset'");
    $offset = isset($offset_row['setting_value']) ? (int)$offset_row['setting_value'] : 0;

    // Clamp offset in case routers were removed
    if ($offset >= $total_routers) $offset = 0;

    // Slice the batch (wraps around if needed)
    $batch = [];
    for ($i = 0; $i < $BATCH_SIZE; $i++) {
        $idx = ($offset + $i) % $total_routers;
        $batch[] = $all_routers[$idx];
    }

    // Save next offset for the following run
    $next_offset = ($offset + $BATCH_SIZE) % $total_routers;
    $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('auto_sync_cache_offset', ?)
               ON DUPLICATE KEY UPDATE setting_value = ?", [$next_offset, $next_offset]);

    echo "Batch: routers " . ($offset + 1) . "–" . min($offset + $BATCH_SIZE, $total_routers) . " of $total_routers (next offset: $next_offset)\n";

    // Use $batch instead of all routers for this run
    $routers = $batch;
    // --- END BATCH LOGIC ---

    $total_synced = 0;
    $errors = [];

    foreach ($routers as $router) {
        $router_id = $router['id'];
        $company_id = $router['company_id'];
        $auto_locked_hotspot = [];

        $auto_locked_pppoe = [];

        echo "Syncing router: {$router['name']} ({$router['ip_address']})\n";

        $API = new RouterosAPI();
        $API->timeout = 2; // Fast 2s timeout for cron to prevent blocking
        $API->attempts = 1; // Fail fast on offline routers
        if (isset($router['port']) && !empty($router['port'])) {
            $API->port = $router['port'];
        }
        $API->is_demo = (bool) ($router['is_demo'] ?? 0);

        if (!$API->connect($router['ip_address'], $router['username'], $router['password'])) {
            $errors[] = "Failed to connect to router {$router['name']}";
            echo "  ✗ Connection failed\n";
            continue;
        }

        // Start Transaction for this router
        $db->beginTransaction();

        // 1. Sync Hotspot Users
        $hotspot_users = $API->comm("/ip/hotspot/user/print");
        $db->exec("DELETE FROM sync_hotspot_users WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);

        if (is_array($hotspot_users) && !empty($hotspot_users)) {
            $chunks = array_chunk($hotspot_users, 100);
            foreach ($chunks as $chunk) {
                $sql = "INSERT INTO sync_hotspot_users 
                (company_id, router_id, mikrotik_id, name, password, profile, mac_address, uptime, bytes_in, bytes_out, comment, disabled, last_synced)
                VALUES ";
                $params = [];
                $value_strings = [];
                foreach ($chunk as $u) {
                    $disabled = isset($u['disabled']) && $u['disabled'] === 'true' ? 1 : 0;
                    $value_strings[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    array_push($params,
                        $company_id,
                        $router_id,
                        $u['.id'] ?? '',
                        $u['name'] ?? '',
                        $u['password'] ?? '',
                        $u['profile'] ?? 'default',
                        $u['mac-address'] ?? '',
                        $u['uptime'] ?? '0s',
                        $u['bytes-in'] ?? 0,
                        $u['bytes-out'] ?? 0,
                        $u['comment'] ?? '',
                        $disabled
                    );
                }
                $sql .= implode(', ', $value_strings);
                $db->exec($sql, $params);
            }
        }

        // 2. Sync PPPoE Secrets
        $secrets = $API->comm("/ppp/secret/print");
        $db->exec("DELETE FROM sync_pppoe_secrets WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);

        if (is_array($secrets) && !empty($secrets)) {
            $chunks = array_chunk($secrets, 100);
            foreach ($chunks as $chunk) {
                $sql = "INSERT INTO sync_pppoe_secrets 
                (company_id, router_id, mikrotik_id, name, password, profile, service, local_address, remote_address, comment, disabled, last_synced)
                VALUES ";
                $params = [];
                $value_strings = [];
                foreach ($chunk as $s) {
                    $disabled = isset($s['disabled']) && $s['disabled'] === 'true' ? 1 : 0;
                    $value_strings[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    array_push($params,
                        $company_id,
                        $router_id,
                        $s['.id'] ?? '',
                        $s['name'] ?? '',
                        $s['password'] ?? '',
                        $s['profile'] ?? 'default',
                        $s['service'] ?? 'any',
                        $s['local-address'] ?? '',
                        $s['remote-address'] ?? '',
                        $s['comment'] ?? '',
                        $disabled
                    );
                }
                $sql .= implode(', ', $value_strings);
                $db->exec($sql, $params);
            }
        }

        // 3. Sync Active Sessions (Hotspot) with Auto-Lock
        $active_hotspot = $API->comm("/ip/hotspot/active/print");
        $db->exec("DELETE FROM sync_hotspot_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);

        // Get all users with locked MAC (any connection_type that has MAC set)
        $locked_hotspot = [];
        $lh_result = $db->fetchAll("SELECT username, mac_address, connection_type FROM users WHERE company_id = ? AND mac_address IS NOT NULL AND mac_address != ''", [$company_id]);
        foreach ($lh_result as $lu) {
            if (!empty($lu['username']) && !empty($lu['mac_address'])) {
                $locked_hotspot[strtolower(trim($lu['username']))] = [
                    'mac' => strtolower(trim($lu['mac_address'])),
                    'type' => $lu['connection_type'] ?? ''
                ];
            }
        }

        // 3 & 4. Sync Active Sessions with Interface-level Traffic Tracking
        $active_hotspot = $API->comm("/ip/hotspot/active/print");
        $active_ppp = $API->comm("/ppp/active/print");
        
        // Fetch all interfaces to get REAL traffic counters
        $interfaces = $API->comm("/interface/print", [".proplist" => "name,rx-byte,tx-byte,comment"]);
        $iface_map = [];
        if (is_array($interfaces)) {
            foreach ($interfaces as $iface) {
                $iface_map[$iface['name']] = [
                    'rx' => (float)($iface['rx-byte'] ?? 0),
                    'tx' => (float)($iface['tx-byte'] ?? 0)
                ];
            }
        }

        // --- Handle Hotspot ---
        $db->exec("DELETE FROM sync_hotspot_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);
        if (is_array($active_hotspot) && !empty($active_hotspot)) {
            $chunks = array_chunk($active_hotspot, 100);
            foreach ($chunks as $chunk) {
                $sql = "INSERT INTO sync_hotspot_active
                (company_id, router_id, mikrotik_id, user, address, mac_address, uptime, session_time_left, bytes_in, bytes_out, login_by, last_synced)
                VALUES ";
                $params = [];
                $value_strings = [];
                foreach ($chunk as $a) {
                    $username = $a['user'] ?? '';
                    $session_id = $a['.id'] ?? '';
                    $b_in = (float)($a['bytes-in'] ?? 0);
                    $b_out = (float)($a['bytes-out'] ?? 0);
                    $value_strings[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    array_push($params,
                        $company_id, $router_id, $session_id, $username, $a['address'] ?? '', $a['mac-address'] ?? '', 
                        $a['uptime'] ?? '0s', $a['session-time-left'] ?? '', $b_in, $b_out, $a['login-by'] ?? ''
                    );
                }
                $sql .= implode(', ', $value_strings);
                $db->exec($sql, $params);
            }

            foreach ($active_hotspot as $a) {
                $username = $a['user'] ?? '';
                $b_in = (float)($a['bytes-in'] ?? 0);
                $b_out = (float)($a['bytes-out'] ?? 0);
                if (!empty($a['address'])) {
                    $db->exec("UPDATE users SET ip_address = ?, last_online = NOW() WHERE company_id = ? AND LOWER(TRIM(username)) = LOWER(TRIM(?))", [
                        $a['address'], $company_id, $username
                    ]);
                } else {
                    $db->exec("UPDATE users SET last_online = NOW() WHERE company_id = ? AND LOWER(TRIM(username)) = LOWER(TRIM(?))", [
                        $company_id, $username
                    ]);
                }
                logTrafficUsage($db, $company_id, $username, $b_in, $b_out, $a['mac-address'] ?? '');
            }
        }

        // --- Handle PPPoE ---
        $db->exec("DELETE FROM sync_pppoe_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id]);
        if (is_array($active_ppp) && !empty($active_ppp)) {
            $chunks = array_chunk($active_ppp, 100);
            foreach ($chunks as $chunk) {
                $sql = "INSERT INTO sync_pppoe_active
                (company_id, router_id, mikrotik_id, name, service, caller_id, address, uptime, bytes_in, bytes_out, encoding, last_synced)
                VALUES ";
                $params = [];
                $value_strings = [];
                foreach ($chunk as $p) {
                    $username = $p['name'] ?? '';
                    $session_id = $p['.id'] ?? '';
                    $iface_name = "<pppoe-" . $username . ">";
                    $b_in = (float)($p['bytes-in'] ?? 0);
                    $b_out = (float)($p['bytes-out'] ?? 0);
                    if (($b_in + $b_out) == 0 && isset($iface_map[$iface_name])) {
                        $b_in = $iface_map[$iface_name]['rx'];
                        $b_out = $iface_map[$iface_name]['tx'];
                    }
                    $value_strings[] = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    array_push($params,
                        $company_id, $router_id, $session_id, $username, $p['service'] ?? '', $p['caller-id'] ?? '', 
                        $p['address'] ?? '', $p['uptime'] ?? '', $b_in, $b_out, $p['encoding'] ?? ''
                    );
                }
                $sql .= implode(', ', $value_strings);
                $db->exec($sql, $params);
            }

            foreach ($active_ppp as $p) {
                $username = $p['name'] ?? '';
                $b_in = (float)($p['bytes-in'] ?? 0);
                $b_out = (float)($p['bytes-out'] ?? 0);
                $iface_name = "<pppoe-" . $username . ">";
                if (($b_in + $b_out) == 0 && isset($iface_map[$iface_name])) {
                    $b_in = $iface_map[$iface_name]['rx'];
                    $b_out = $iface_map[$iface_name]['tx'];
                }
                if (!empty($p['address'])) {
                    $db->exec("UPDATE users SET ip_address = ?, last_online = NOW() WHERE company_id = ? AND LOWER(TRIM(username)) = LOWER(TRIM(?))", [
                        $p['address'], $company_id, $username
                    ]);
                } else {
                    $db->exec("UPDATE users SET last_online = NOW() WHERE company_id = ? AND LOWER(TRIM(username)) = LOWER(TRIM(?))", [
                        $company_id, $username
                    ]);
                }
                logTrafficUsage($db, $company_id, $username, $b_in, $b_out, $p['caller-id'] ?? '');
            }
        }

        /* -----------------------------------------------------
           5. LEGAL LOGGING: Record IP Allocation History
           This tracks "Which User used Which IP" over time.
           ----------------------------------------------------- */

        // A. Log Hotspot Sessions
        foreach ($active_hotspot as $a) {
            $user = $a['user'] ?? '';
            $ip = $a['address'] ?? '';
            $mac = $a['mac-address'] ?? '';

            if (!$user || !$ip)
                continue;

            // Check if this session is already currently open in logs
            $open_session = $db->fetchOne(
                "SELECT id FROM ip_logs 
                 WHERE company_id = ? AND router_id = ? AND username = ? AND framed_ip_address = ? AND end_time IS NULL 
                 ORDER BY id DESC LIMIT 1",
                [$company_id, $router_id, $user, $ip]
            );

            if (!$open_session) {
                $db->exec(
                    "INSERT INTO ip_logs (company_id, router_id, username, framed_ip_address, mac_address, service_type, start_time)
                     VALUES (?, ?, ?, ?, ?, 'hotspot', NOW())",
                    [$company_id, $router_id, $user, $ip, $mac]
                );
            }
        }

        // B. Log PPPoE Sessions
        foreach ($active_ppp as $p) {
            $user = $p['name'] ?? '';
            $ip = $p['address'] ?? ''; // Framed IP
            $mac = $p['caller-id'] ?? ''; // Caller ID usually MAC

            if (!$user || !$ip)
                continue;

            $open_session = $db->fetchOne(
                "SELECT id FROM ip_logs 
                 WHERE company_id = ? AND router_id = ? AND username = ? AND framed_ip_address = ? AND end_time IS NULL 
                 ORDER BY id DESC LIMIT 1",
                [$company_id, $router_id, $user, $ip]
            );

            if (!$open_session) {
                $db->exec(
                    "INSERT INTO ip_logs (company_id, router_id, username, framed_ip_address, mac_address, caller_id, service_type, start_time)
                     VALUES (?, ?, ?, ?, ?, ?, 'pppoe', NOW())",
                    [$company_id, $router_id, $user, $ip, $mac, $mac]
                );
            }
        }

        // C. Clean up closed sessions

        // C.1 Close Hotspot Logs
        $open_hotspot_logs = $db->fetchAll("SELECT id, username, framed_ip_address FROM ip_logs WHERE company_id = ? AND router_id = ? AND service_type = 'hotspot' AND end_time IS NULL", [$company_id, $router_id]);
        $active_hs_map = [];
        foreach ($active_hotspot as $a) {
            $active_hs_map[$a['user'] . '|' . $a['address']] = true;
        }
        foreach ($open_hotspot_logs as $log) {
            $key = $log['username'] . '|' . $log['framed_ip_address'];
            if (!isset($active_hs_map[$key])) {
                $db->exec("UPDATE ip_logs SET end_time = NOW(), termination_cause = 'Session ended' WHERE id = ?", [$log['id']]);
            }
        }

        // C.2 Close PPPoE Logs
        $open_pppoe_logs = $db->fetchAll("SELECT id, username, framed_ip_address FROM ip_logs WHERE company_id = ? AND router_id = ? AND service_type = 'pppoe' AND end_time IS NULL", [$company_id, $router_id]);
        $active_ppp_map = [];
        foreach ($active_ppp as $p) {
            $active_ppp_map[$p['name'] . '|' . $p['address']] = true;
        }
        foreach ($open_pppoe_logs as $log) {
            $key = $log['username'] . '|' . $log['framed_ip_address'];
            if (!isset($active_ppp_map[$key])) {
                $db->exec("UPDATE ip_logs SET end_time = NOW(), termination_cause = 'Session ended' WHERE id = ?", [$log['id']]);
            }
        }

        // D. Sync Interface Traffic Stats in the background
        $today_date = date('Y-m-d');
        $now_time = date('Y-m-d H:i:s');
        foreach ($interfaces as $iface) {
            $name = $iface['name'] ?? '';
            if (empty($name)) continue;
            
            $rx = (float)($iface['rx-byte'] ?? 0);
            $tx = (float)($iface['tx-byte'] ?? 0);
            if ($rx === 0.0 && $tx === 0.0) {
                continue;
            }
            
            // Check cache
            $cache = $db->fetchOne("SELECT last_bytes_in, last_bytes_out, updated_at FROM interface_traffic_cache WHERE company_id = ? AND router_id = ? AND interface_name = ?", [$company_id, $router_id, $name]);
            
            $delta_in = 0; $delta_out = 0;
            if ($cache) {
                $last_in = (float)$cache['last_bytes_in'];
                $last_out = (float)$cache['last_bytes_out'];
                $last_update = isset($cache['updated_at']) ? strtotime($cache['updated_at']) : 0;
                
                // Prevent massive traffic spikes if the sync was offline or disabled for a long time (> 1 hour)
                if (time() - $last_update <= 3600) {
                    if ($rx >= $last_in) $delta_in = $rx - $last_in;
                    else $delta_in = $rx; // reset
                    
                    if ($tx >= $last_out) $delta_out = $tx - $last_out;
                    else $delta_out = $tx; // reset
                }
            }
            
            $delta_total = $delta_in + $delta_out;
            
            if ($delta_total > 0) {
                $existing = $db->fetchOne("SELECT id FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND interface_name = ? AND usage_date = ?", [$company_id, $router_id, $name, $today_date]);
                if ($existing) {
                    $db->exec("UPDATE interface_usage_logs SET bytes_in = bytes_in + ?, bytes_out = bytes_out + ?, total_bytes = total_bytes + ? WHERE id = ?", [$delta_in, $delta_out, $delta_total, $existing['id']]);
                } else {
                    $db->exec("INSERT INTO interface_usage_logs (company_id, router_id, interface_name, usage_date, bytes_in, bytes_out, total_bytes) VALUES (?, ?, ?, ?, ?, ?, ?)", [$company_id, $router_id, $name, $today_date, $delta_in, $delta_out, $delta_total]);
                }
            }
            
            // Save to cache
            $db->exec("INSERT INTO interface_traffic_cache (company_id, router_id, interface_name, last_bytes_in, last_bytes_out, updated_at) 
                       VALUES (?, ?, ?, ?, ?, ?) 
                       ON DUPLICATE KEY UPDATE last_bytes_in = ?, last_bytes_out = ?, updated_at = ?",
                       [$company_id, $router_id, $name, $rx, $tx, $now_time, $rx, $tx, $now_time]);
        }

        $API->disconnect();
        $db->commit();
        $total_synced++;
        echo "  ✓ Synced successfully\n";
        
        // Send notification for auto-locked users
        if (!empty($auto_locked_hotspot) || !empty($auto_locked_pppoe)) {
            $msg_parts = [];
            if (!empty($auto_locked_hotspot)) {
                $msg_parts[] = "Hotspot: " . implode(", ", $auto_locked_hotspot);
            }
            if (!empty($auto_locked_pppoe)) {
                $msg_parts[] = "PPPoE: " . implode(", ", $auto_locked_pppoe);
            }
            $notif_msg = "Auto-Lock: " . implode(" | ", $msg_parts) . " - unauthorized session disconnected.";
            NotificationHelper::create($company_id, 'company_admin', null, 'Auto-Lock Alert', $notif_msg, 'warning');
            echo "  🔔 Notification sent for auto-locked users\n";
        }
        $auto_locked_hotspot = [];
        $auto_locked_pppoe = [];
    }

    $exec_time = round(microtime(true) - $start_time, 3);
    $message = "Synced $total_synced routers successfully.";
    if (!empty($errors)) {
        $message .= " Errors: " . implode(", ", $errors);
    }

    echo "$message\n";
    echo "Execution time: {$exec_time}s\n";

    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
        [$job_name, $message, $exec_time, date('Y-m-d H:i:s')]
    );

} catch (Exception $e) {
    if ($db)
        $db->rollBack();
    $exec_time = round(microtime(true) - $start_time, 3);
    $error_msg = "Error: " . $e->getMessage();
    echo "$error_msg\n";
    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'error', ?, ?, ?)",
        [$job_name, $error_msg, $exec_time, date('Y-m-d H:i:s')]
    );
}
?>