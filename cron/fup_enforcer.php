<?php
// cron/fup_enforcer.php
// PURPOSE: Automated Down-speeding (FUP) for users who exceed their data limit.
// Schedule: Every 5 minutes: */5 * * * * php /path/to/cron/fup_enforcer.php

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('fup_enforcer.php');
if ($_lock_fp === false) { exit("fup_enforcer: already running.\n"); }

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/routeros_api.class.php';

$db = Database::getInstance();
$API = new RouterosAPI();
$start_time = microtime(true);
$job_name = 'fup_enforcer';

echo "--- FUP Enforcer Started: " . date('Y-m-d H:i:s') . " ---\n";

try {
    // 1. Fetch all enabled routers
    $routers = $db->fetchAll("SELECT r.*, c.id as company_id FROM routers r JOIN companies c ON r.company_id = c.id WHERE r.status = 'enabled'");
    $processed_routers = 0;
    $fup_applied_count = 0;

    foreach ($routers as $router) {
        echo "Processing Router: {$router['name']} ({$router['ip_address']})...\n";
        
        if (isset($router['port']) && !empty($router['port'])) $API->port = $router['port'];
        
        if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
            $processed_routers++;
            // Fetch all voucher profiles for this company that have FUP enabled
            $fup_profiles = $db->fetchAll("SELECT * FROM voucher_profiles WHERE company_id = ? AND fup_limit > 0 AND fup_profile IS NOT NULL", [$router['company_id']]);
            
            if (empty($fup_profiles)) {
                echo "  No FUP profiles defined for this company. Skipping.\n";
                $API->disconnect();
                continue;
            }

            // Map profiles for quick lookup
            $profile_map = [];
            foreach ($fup_profiles as $fp) $profile_map[$fp['mikrotik_profile']] = $fp;

            // Paths to check
            $types = ['pppoe' => '/ppp/secret', 'hotspot' => '/ip/hotspot/user'];

            foreach ($types as $type => $path) {
                $mt_users = $API->comm($path . "/print");
                
                foreach ($mt_users as $user) {
                    // We only care about users who have a limit set and are in one of our tracked profiles
                    if (isset($user['limit-bytes-total']) && $user['limit-bytes-total'] > 0 && isset($profile_map[$user['profile']])) {
                        
                        $limit = $user['limit-bytes-total'];
                        $used = ($user['bytes-in'] ?? 0) + ($user['bytes-out'] ?? 0);
                        
                        if ($used >= $limit) {
                            $username = $user['name'];
                            $fup_target_profile = $profile_map[$user['profile']]['fup_profile'];
                            
                            echo "  [Enforce FUP] User: $username | Used: " . round($used/1024/1024/1024, 2) . "GB / " . round($limit/1024/1024/1024, 2) . "GB\n";
                            echo "    Moving to Fallback Profile: $fup_target_profile\n";
                            
                            // 1. Change profile, remove limit, and reset counters
                            $API->comm($path . "/set", [
                                ".id" => $user['.id'],
                                "profile" => $fup_target_profile,
                                "limit-bytes-total" => 0, // Unset limit for FUP profile
                                "comment" => ($user['comment'] ?? '') . " | FUP Triggered " . date('Y-m-d')
                            ]);
                            
                            if ($type === 'hotspot') {
                                $active = $API->comm("/ip/hotspot/active/print", ["?user" => $username]);
                                foreach ($active as $act) $API->comm("/ip/hotspot/active/remove", [".id" => $act['.id']]);
                            } else {
                                $active = $API->comm("/ppp/active/print", ["?name" => $username]);
                                foreach ($active as $act) $API->comm("/ppp/active/remove", [".id" => $act['.id']]);
                            }
                            
                            echo "    User kicked. FUP applied.\n";
                            $fup_applied_count++;
                        }
                    }
                }
            }
            
            $API->disconnect();
        } else {
            echo "  Failed to connect to router.\n";
        }
    }

    echo "--- FUP Enforcer Finished ---\n";
    $exec_time = round(microtime(true) - $start_time, 3);
    $msg = "FUP Enforcer finished. Applied to $fup_applied_count users across $processed_routers routers.";
    
    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
        [$job_name, $msg, $exec_time, date('Y-m-d H:i:s')]
    );

} catch (Exception $e) {
    echo "FUP Enforcer Error: " . $e->getMessage() . "\n";
    $exec_time = round(microtime(true) - $start_time, 3);
    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'error', ?, ?, ?)",
        [$job_name, "Error: " . $e->getMessage(), $exec_time, date('Y-m-d H:i:s')]
    );
}
