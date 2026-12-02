<?php
// cron/auto_mac_lock.php
// Auto MAC Lock Script: locks users to their device MAC address on first connection
// Supports both Hotspot and PPPoE connections
// Schedule: Every 5 minutes: run every 5 min via crontab

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('auto_mac_lock.php');
if ($_lock_fp === false) { exit("auto_mac_lock: already running.\n"); }

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/routeros_api.class.php';
require_once __DIR__ . '/../includes/log_helper.php';

$db = Database::getInstance();
$total_locked = 0;
global $log_messages;
$log_messages = [];

function logMsg($msg) {
    global $log_messages;
    $timestamp = date('Y-m-d H:i:s');
    $formatted = "[$timestamp] $msg";
    echo $formatted . "\n";
    $log_messages[] = $formatted;
}

logMsg("Auto MAC Lock process started.");

// Get all active and online routers for active companies (skipping offline to prevent blocking)
$routers = $db->fetchAll("SELECT r.* FROM routers r JOIN companies c ON r.company_id = c.id WHERE c.status = 'active' AND r.status = 'enabled' AND (r.health_status IS NULL OR r.health_status = 'online')");

foreach ($routers as $router) {
    $company_id = $router['company_id'];
    
    // Fetch company timezone
    $company = $db->fetchOne("SELECT timezone FROM companies WHERE id = ?", [$company_id]);
    $timezone = $company['timezone'] ?? 'Asia/Dhaka';
    date_default_timezone_set($timezone);
    if (method_exists($db, 'setTimezone')) {
        $db->setTimezone($timezone);
    }
    
    // Skip if MikroTik credentials not configured
    if (empty($router['ip_address']) || empty($router['username'])) {
        logMsg("[Router: {$router['name']}] Skipping - Missing credentials.");
        continue;
    }
    
    logMsg("[Router: {$router['name']} | Co ID: $company_id] Connecting to {$router['ip_address']}...");
    
    // Connect to MikroTik
    $api = new RouterosAPI();
    $api->debug = false;
    
    if (isset($router['port']) && !empty($router['port'])) {
        $api->port = $router['port'];
    }
    
    if (!$api->connect($router['ip_address'], $router['username'], $router['password'])) {
        logMsg("[Router: {$router['name']}] Failed to connect to MikroTik.");
        continue;
    }
    
    // ================== HOTSPOT PROCESSING ==================
    logMsg("[Co ID: $company_id] Checking Hotspot active sessions...");
    
    $hotspot_sessions = $api->comm('/ip/hotspot/active/print');
    
    if (is_array($hotspot_sessions) && count($hotspot_sessions) > 0) {
        logMsg("[Co ID: $company_id] Found " . count($hotspot_sessions) . " active hotspot sessions.");
        
        foreach ($hotspot_sessions as $session) {
            $username = isset($session['user']) ? trim($session['user']) : '';
            $mac = isset($session['mac-address']) ? trim($session['mac-address']) : '';
            
            if (empty($username) || empty($mac)) continue;
            
            // Search for this user in our database (case-insensitive and trimmed)
            $user = $db->fetchOne(
                "SELECT id, mac_address, connection_type FROM users WHERE TRIM(username) = ? AND company_id = ?",
                [$username, $company_id]
            );
            
            if (!$user) continue;
            
            // If user already has a MAC lock, skip
            if (!empty($user['mac_address']) && trim($user['mac_address']) !== '') {
                continue;
            }
            
            logMsg("[Co ID: $company_id] Found Hotspot user to lock: $username -> $mac");
            
            // Update database
            $db->exec(
                "UPDATE users SET mac_address = ?, connection_type = 'hotspot' WHERE id = ?",
                [$mac, $user['id']]
            );
            
            // Add to audit trail
            logActivity($company_id, 0, 'system', 'update', 'customer', $user['id'], "Auto-locked Hotspot user ($username) to MAC: $mac on first connect.");
            
            // Update MikroTik Hotspot User
            try {
                $hotspot_users = $api->comm('/ip/hotspot/user/print', ["?name" => $username]);
                
                if (is_array($hotspot_users) && count($hotspot_users) > 0) {
                    $user_id = $hotspot_users[0]['.id'];
                    
                    // Set MAC address
                    $api->comm('/ip/hotspot/user/set', [
                        ".id" => $user_id,
                        "mac-address" => $mac
                    ]);
                    
                    logMsg("[Co ID: $company_id] ✓ Locked $username to $mac in MikroTik Hotspot.");
                    $total_locked++;
                } else {
                    logMsg("[Co ID: $company_id] ! User $username not found in MikroTik Hotspot user list.");
                }
            } catch (Exception $e) {
                logMsg("[Co ID: $company_id] Error updating MikroTik Hotspot: " . $e->getMessage());
            }
        }
    } else {
        logMsg("[Co ID: $company_id] No active hotspot sessions.");
    }
    
    // ================== PPPOE PROCESSING ==================
    logMsg("[Co ID: $company_id] Checking PPPoE active sessions...");
    
    $pppoe_sessions = $api->comm('/ppp/active/print');
    
    if (is_array($pppoe_sessions) && count($pppoe_sessions) > 0) {
        logMsg("[Co ID: $company_id] Found " . count($pppoe_sessions) . " active PPPoE sessions.");
        
        foreach ($pppoe_sessions as $session) {
            $username = isset($session['name']) ? trim($session['name']) : '';
            $caller_id = isset($session['caller-id']) ? trim($session['caller-id']) : '';
            
            if (empty($username) || empty($caller_id)) continue;
            
            // Search for this user in our database (case-insensitive and trimmed)
            $user = $db->fetchOne(
                "SELECT id, mac_address, connection_type FROM users WHERE TRIM(username) = ? AND company_id = ?",
                [$username, $company_id]
            );
            
            if (!$user) continue;
            
            // If user already has a MAC lock, skip
            if (!empty($user['mac_address']) && trim($user['mac_address']) !== '') {
                continue;
            }
            
            logMsg("[Co ID: $company_id] Found PPPoE user to lock: $username -> $caller_id");
            
            // Update database
            $db->exec(
                "UPDATE users SET mac_address = ?, connection_type = 'pppoe' WHERE id = ?",
                [$caller_id, $user['id']]
            );
            
            // Add to audit trail
            logActivity($company_id, 0, 'system', 'update', 'customer', $user['id'], "Auto-locked PPPoE user ($username) to MAC: $caller_id on first connect.");
            
            // Update MikroTik PPPoE Secret
            try {
                $pppoe_secrets = $api->comm('/ppp/secret/print', ["?name" => $username]);
                
                if (is_array($pppoe_secrets) && count($pppoe_secrets) > 0) {
                    $user_id = $pppoe_secrets[0]['.id'];
                    
                    // Set Caller ID (MAC lock for PPPoE)
                    $api->comm('/ppp/secret/set', [
                        ".id" => $user_id,
                        "caller-id" => $caller_id
                    ]);
                    
                    logMsg("[Co ID: $company_id] ✓ Locked $username to $caller_id in MikroTik PPPoE.");
                    $total_locked++;
                } else {
                    logMsg("[Co ID: $company_id] ! User $username not found in MikroTik PPPoE secret list.");
                }
            } catch (Exception $e) {
                logMsg("[Co ID: $company_id] Error updating MikroTik PPPoE: " . $e->getMessage());
            }
        }
    } else {
        logMsg("[Co ID: $company_id] No active PPPoE sessions.");
    }
    
    $api->disconnect();
    logMsg("[Router: {$router['name']}] Done.");
}

logMsg("Auto MAC Lock process completed. Total locked: $total_locked");

// Save logs to database
$final_log = implode("\n", $log_messages);
$db->exec("INSERT INTO cron_job_logs (job_name, status, message, run_at) VALUES ('auto_mac_lock', 'success', ?, NOW())", [$final_log]);
