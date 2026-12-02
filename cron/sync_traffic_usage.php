<?php
// cron/sync_traffic_usage.php
// Collects traffic usage stats for all active routers and companies to ensure stats are updated even when offline.

date_default_timezone_set('Asia/Dhaka');
set_time_limit(55); // Safety: force-kill if script hangs

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('sync_traffic_usage.php');
if ($_lock_fp === false) { exit("sync_traffic_usage: already running.\n"); }

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/routeros_api.class.php';

$db = Database::getInstance();
$start_time = microtime(true);
$job_name = 'sync_traffic_usage';


try {
    // --- BATCH ROUND-ROBIN LOGIC FOR TRAFFIC SYNC (Online routers only) ---
    $all_routers = $db->fetchAll("SELECT * FROM routers WHERE status = 'enabled' AND (health_status IS NULL OR health_status = 'online') ORDER BY id ASC");
    
    if (empty($all_routers)) {
        echo "No enabled routers found for traffic sync.\n";
        return;
    }

    $total_routers = count($all_routers);
    $BATCH_SIZE = 4; // Process max 4 routers per run

    // Get current offset from settings table
    $offset_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sync_traffic_offset'");
    $offset = isset($offset_row['setting_value']) ? (int)$offset_row['setting_value'] : 0;

    if ($offset >= $total_routers) $offset = 0;

    // Slice the batch
    $batch = [];
    for ($i = 0; $i < $BATCH_SIZE; $i++) {
        $idx = ($offset + $i) % $total_routers;
        $batch[] = $all_routers[$idx];
    }

    // Save next offset
    $next_offset = ($offset + $BATCH_SIZE) % $total_routers;
    $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('sync_traffic_offset', ?)
               ON DUPLICATE KEY UPDATE setting_value = ?", [$next_offset, $next_offset]);

    echo "Traffic Sync Batch: processing routers " . ($offset + 1) . "–" . min($offset + $BATCH_SIZE, $total_routers) . " of $total_routers\n";
    
    $routers = $batch;
    $today_date = date('Y-m-d');
    $now_time = date('Y-m-d H:i:s');
    
    foreach ($routers as $router) {
        $router_id = $router['id'];
        $company_id = $router['company_id'];
        
        $API = new RouterosAPI();
        $API->timeout = 4; // 4s timeout for IPv4/IPv6 traffic sync
        $API->attempts = 2;
        $API->ignore_session_cache = true;
        if (isset($router['port']) && !empty($router['port'])) {
            $API->port = $router['port'];
        }
        
        echo "Connecting to Router ID: $router_id at " . $router['ip_address'] . "...\n";
        if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
            $interfaces = $API->comm("/interface/print", [".proplist" => "name,rx-byte,tx-byte"]);
            
            if (is_array($interfaces)) {
                $db->beginTransaction();
                try {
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
                            
                            // Prevent massive spikes if sync was offline for too long (limit to 24 hours)
                            if (time() - $last_update <= 86400) {
                                if ($rx >= $last_in) $delta_in = $rx - $last_in;
                                else $delta_in = $rx;
                                
                                if ($tx >= $last_out) $delta_out = $tx - $last_out;
                                else $delta_out = $tx;
                            }
                        }
                        
                        $delta_total = $delta_in + $delta_out;
                        
                        if ($delta_total > 0) {
                            $db->exec("INSERT INTO interface_usage_logs (company_id, router_id, interface_name, usage_date, bytes_in, bytes_out, total_bytes) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?)
                                       ON DUPLICATE KEY UPDATE 
                                       bytes_in = bytes_in + VALUES(bytes_in), 
                                       bytes_out = bytes_out + VALUES(bytes_out), 
                                       total_bytes = total_bytes + VALUES(total_bytes)", 
                                       [$company_id, $router_id, $name, $today_date, $delta_in, $delta_out, $delta_total]);
                        }
                        
                        // Save to cache
                        $db->exec("INSERT INTO interface_traffic_cache (company_id, router_id, interface_name, last_bytes_in, last_bytes_out, updated_at) 
                                   VALUES (?, ?, ?, ?, ?, ?) 
                                   ON DUPLICATE KEY UPDATE last_bytes_in = ?, last_bytes_out = ?, updated_at = ?",
                                   [$company_id, $router_id, $name, $rx, $tx, $now_time, $rx, $tx, $now_time]);
                    }
                    $db->commit();
                    echo "Successfully synced traffic for Router ID: $router_id (Company ID: $company_id)\n";
                } catch (Exception $e) {
                    $db->rollBack();
                    echo "Error syncing Router ID: $router_id: " . $e->getMessage() . "\n";
                }
            }
            $API->disconnect();
        } else {
            echo "Failed to connect to Router ID: $router_id at " . $router['ip_address'] . "\n";
        }
        
        // Sleep for 50ms between routers to prevent high CPU load on the server
        usleep(50000);
    }
    
    $exec_time = round(microtime(true) - $start_time, 3);
    $msg = "Traffic sync complete.";
    echo "$msg\n";
    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
        [$job_name, $msg, $exec_time, date('Y-m-d H:i:s')]
    );
} catch (Exception $e) {
    $exec_time = round(microtime(true) - $start_time, 3);
    $error_msg = "Critical error in traffic sync cron: " . $e->getMessage();
    echo $error_msg . "\n";
    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'error', ?, ?, ?)",
        [$job_name, $error_msg, $exec_time, date('Y-m-d H:i:s')]
    );
}
