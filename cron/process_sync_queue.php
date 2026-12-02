<?php
// cron/process_sync_queue.php
// PURPOSE: Process pending customer syncs to MikroTik (queued when router was offline)
// Schedule: Every 5 minutes: */5 * * * * php /path/to/cron/process_sync_queue.php

date_default_timezone_set('Asia/Dhaka');
set_time_limit(270); // Safety: force-kill if script hangs

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('process_sync_queue.php');
if ($_lock_fp === false) { exit("process_sync_queue: already running.\n"); }

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/routeros_api.class.php';

$db = Database::getInstance();
$start_time = microtime(true);
$job_name = 'process_sync_queue';


echo "[" . date('Y-m-d H:i:s') . "] Starting Pending Sync Queue Processing\n";

try {
    // 1. Fetch all users with sync_required = 1
    $pending_users = $db->fetchAll("SELECT * FROM users WHERE sync_required = 1 AND role = 'customer' AND router_id IS NOT NULL");

    if (empty($pending_users)) {
        echo "No pending syncs found.\n";
        $exec_time = round(microtime(true) - $start_time, 3);
        $db->exec(
            "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
            [$job_name, 'No pending syncs found.', $exec_time, date('Y-m-d H:i:s')]
        );
        return;
    }

    echo "Found " . count($pending_users) . " users with pending syncs.\n";

    // 2. Group by router_id
    $by_router = [];
    foreach ($pending_users as $user) {
        $by_router[$user['router_id']][] = $user;
    }

    $processed_count = 0;
    $failed_count = 0;

    foreach ($by_router as $router_id => $users) {
        // Fetch router details
        $router = $db->fetchOne("SELECT * FROM routers WHERE id = ?", [$router_id]);
        if (!$router) {
            echo "Skipping Router ID $router_id (Not found)\n";
            continue;
        }

        echo "Connecting to Router: {$router['name']} ({$router['ip_address']})\n";

        $API = new RouterosAPI();
        if (isset($router['port']) && !empty($router['port'])) {
            $API->port = $router['port'];
        }
        $API->timeout = 3; // Reduced to 3s to prevent cron blocking

        if (!$API->connect($router['ip_address'], $router['username'], $router['password'])) {
            echo "  ✗ Connection failed for {$router['name']}. Skipping for now.\n";
            continue;
        }

        // Get existing users to handle updates correctly
        $mikrotik_hotspot_users = $API->comm("/ip/hotspot/user/print", [".proplist" => ".id,name"]);
        $mikrotik_pppoe_secrets = $API->comm("/ppp/secret/print", [".proplist" => ".id,name"]);

        $hotspot_map = [];
        foreach ($mikrotik_hotspot_users as $u) {
            if (!empty($u['name'])) {
                $hotspot_map[strtolower($u['name'])] = $u['.id'];
            }
        }
        $pppoe_map = [];
        foreach ($mikrotik_pppoe_secrets as $s) {
            if (!empty($s['name'])) {
                $pppoe_map[strtolower($s['name'])] = $s['.id'];
            }
        }

        $now = ntp_date('Y-m-d H:i:s');

        foreach ($users as $user) {
            $username = trim($user['username']);
            $password = $user['password_raw'] ?? '';
            $conn_type = $user['connection_type'] ?? 'hotspot';
            
            // Get latest profile from sales
            $sale = $db->fetchOne("SELECT profile FROM sales WHERE customer = ? AND company_id = ? AND reversed = 0 ORDER BY date DESC LIMIT 1", [$username, $user['company_id']]);
            $friendly_profile = $sale ? $sale['profile'] : 'default';

            // ROBUST PROFILE MAPPING & FALLBACK
            $profile = $friendly_profile;
            $cache_table = ($conn_type === 'pppoe') ? 'sync_pppoe_profiles' : 'sync_hotspot_profiles';
            
            // 1. Try to map from voucher_profiles
            $vp = $db->fetchOne("SELECT mikrotik_profile FROM voucher_profiles WHERE (name = ? OR mikrotik_profile = ?) AND company_id = ?", [$friendly_profile, $friendly_profile, $user['company_id']]);
            if ($vp) {
                $profile = $vp['mikrotik_profile'];
            }

            // 2. Fetch actual profiles on this router from cache
            $router_profiles = $db->fetchAll("SELECT name FROM $cache_table WHERE router_id = ?", [$router_id]);
            $valid_names = array_column($router_profiles, 'name');
            $valid_names_lower = array_map('strtolower', $valid_names);

            // 3. Validate and Find Match
            if (!in_array($profile, $valid_names)) {
                // Try case-insensitive
                $idx = array_search(strtolower($profile), $valid_names_lower);
                if ($idx !== false) {
                    $profile = $valid_names[$idx];
                } else {
                    // Start Fallback Logic
                    if ($friendly_profile === 'default' && $conn_type === 'pppoe') {
                        $check_profile = $db->fetchOne("SELECT profile FROM sync_pppoe_secrets WHERE router_id = ? LIMIT 1", [$router_id]);
                        if ($check_profile) {
                            $profile = $check_profile['profile'];
                        }
                    }

                    // If still invalid, try 'default' if it exists on router
                    if (!in_array($profile, $valid_names)) {
                        if (in_array('default', $valid_names)) {
                            $profile = 'default';
                        } elseif (!empty($valid_names)) {
                            // Last resort: pick the first available profile
                            $profile = $valid_names[0];
                        }
                    }
                    echo "  ℹ Note: Mapping profile '$friendly_profile' -> '$profile' for $username (Original not found on router)\n";
                }
            }

            $mac = !empty($user['mac_address']) ? $user['mac_address'] : '';
            
            // Calculate disabled status
            $is_expired = (!empty($user['expiry_date']) && $user['expiry_date'] < $now);
            $disabled = ($user['status'] === 'active' && !$is_expired) ? "no" : "yes";


            $user_lower = strtolower($username);
            $exists_on_mt = ($conn_type === 'pppoe') ? isset($pppoe_map[$user_lower]) : isset($hotspot_map[$user_lower]);
            $mt_id = $exists_on_mt ? (($conn_type === 'pppoe') ? $pppoe_map[$user_lower] : $hotspot_map[$user_lower]) : null;

            $mt_data = [
                "name" => $username,
                "password" => $password,
                "profile" => $profile,
                "disabled" => $disabled,
                "comment" => "Background Sync - " . date('Y-m-d H:i:s')
            ];

            if (!empty($mac)) {
                if ($conn_type === 'pppoe') {
                    $mt_data["caller-id"] = $mac;
                } else {
                    $mt_data["mac-address"] = $mac;
                }
            }

            try {
                if ($exists_on_mt) {
                    $mt_data[".id"] = $mt_id;
                    $path = ($conn_type === 'hotspot') ? "/ip/hotspot/user/set" : "/ppp/secret/set";
                    $response = $API->comm($path, $mt_data);
                } else {
                    if ($conn_type === 'hotspot') {
                        $response = $API->comm("/ip/hotspot/user/add", $mt_data);
                    } else {
                        $mt_data["service"] = "pppoe";
                        $response = $API->comm("/ppp/secret/add", $mt_data);
                    }
                }

                if (isset($response['!trap'])) {
                    $error_msg = $response['!trap'][0]['message'] ?? 'Unknown error';
                    
                    // Specific mapping for common MikroTik errors to make them user-friendly
                    if (strpos($error_msg, "no such profile") !== false) {
                        $error_msg = "Profile Error: Router does not have profile '$profile' (mapped from '$friendly_profile'). Please check router configuration.";
                    }
                    
                    $db->exec("UPDATE users SET last_sync_error = ? WHERE id = ?", ["MT: " . $error_msg, $user['id']]);
                    echo "  ✗ Failed for $username: $error_msg\n";
                    $failed_count++;
                } else {
                    // Success!
                    
                    // Kill active session if we just disabled them or if they are expired
                    if ($disabled === "yes" || $is_expired) {
                        $act_path = ($conn_type === 'hotspot') ? "/ip/hotspot/active" : "/ppp/active";
                        $act_key = ($conn_type === 'hotspot') ? "user" : "name";
                        
                        $actives = $API->comm($act_path . "/print", ["?$act_key" => $username]);
                        if (empty($actives)) $actives = $API->comm($act_path . "/print", ["?$act_key" => strtolower($username)]);
                        
                        foreach ($actives as $act) {
                            $API->comm($act_path . "/remove", [".id" => $act['.id']]);
                        }
                    }

                    $db->exec("UPDATE users SET sync_required = 0, last_sync_error = NULL WHERE id = ?", [$user['id']]);
                    echo "  ✓ Synced $username\n";
                    $processed_count++;
                }
            } catch (Exception $e) {
                $error_msg = $e->getMessage();
                $db->exec("UPDATE users SET last_sync_error = ? WHERE id = ?", ["SYS: " . $error_msg, $user['id']]);
                echo "  ⚠ Exception for $username: $error_msg\n";
                $failed_count++;
            }
        }

        $API->disconnect();
    }

    $exec_time = round(microtime(true) - $start_time, 3);
    $msg = "Sync queue processed. Success: $processed_count, Failed: $failed_count.";
    echo "$msg\n";

    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
        [$job_name, $msg, $exec_time, date('Y-m-d H:i:s')]
    );

} catch (Exception $e) {
    $exec_time = round(microtime(true) - $start_time, 3);
    $error_msg = "Error: " . $e->getMessage();
    echo "$error_msg\n";
    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'error', ?, ?, ?)",
        [$job_name, $error_msg, $exec_time, date('Y-m-d H:i:s')]
    );
}
