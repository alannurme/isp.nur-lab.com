<?php
// cron/check_expiry.php
// This script should be run every 5 minutes via cron job or scheduler
// e.g. */5 * * * * php /path/to/cron/check_expiry.php

date_default_timezone_set('Asia/Dhaka');
set_time_limit(270); // Safety: force-kill if script hangs

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('check_expiry.php');
if ($_lock_fp === false) { exit("check_expiry: already running.\n"); }

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/schema.php';
require_once __DIR__ . '/../includes/routeros_api.class.php';
require_once __DIR__ . '/../includes/notification_helper.php';
require_once __DIR__ . '/../includes/sms_helper.php';

$db = Database::getInstance();
if (function_exists('initializeSchema')) {
    initializeSchema();
}

$start_time = microtime(true);
$job_name = 'check_expiry';


try {
    $companies = $db->fetchAll("SELECT id, company_name, timezone, due_auto_disable_enabled, due_auto_disable_days, due_disable_sms_enabled, due_disable_sms_template, due_disable_sms_targets FROM companies");
    $total_processed = 0;
    $total_restored = 0;
    $routers_cache = [];
    $notif_cfg = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'customer_notify_expiry'");
    $notify_enabled = (($notif_cfg['setting_value'] ?? 'off') === 'on');

    foreach ($companies as $company) {
        $company_id = $company['id'];
        $timezone = $company['timezone'] ?? 'Asia/Dhaka';
        
        // Set context for this company
        date_default_timezone_set($timezone);
        if (method_exists($db, 'setTimezone')) {
            $db->setTimezone($timezone);
        }

        $now = ntp_date('Y-m-d H:i:s');

        // 1. Check standard expired customers whose expiry_date has passed
        $sql = "SELECT u.*, 0 as is_due_disable, 0.00 as total_due FROM users u 
                WHERE u.company_id = ? AND u.role = 'customer' 
                AND u.expiry_date IS NOT NULL AND u.expiry_date != '' AND u.expiry_date <= ? 
                AND (u.status = 'active' OR u.sync_required = 1)";
        $expired_users = $db->fetchAll($sql, [$company_id, $now]);

        // 2. Check overdue due customers if due_auto_disable_enabled is ON
        $due_users = [];
        if (!empty($company['due_auto_disable_enabled'])) {
            $grace_days = max(0, (int)($company['due_auto_disable_days'] ?? 0));
            $target_type = $company['due_disable_sms_targets'] ?? 'both';
            $type_sql = "";
            if ($target_type === 'pppoe') {
                $type_sql = " AND u.connection_type = 'pppoe'";
            } elseif ($target_type === 'hotspot') {
                $type_sql = " AND u.connection_type = 'hotspot'";
            }

            // Find active customers with unpaid sales exceeding grace days
            $due_sql = "SELECT u.*, 
                               1 as is_due_disable,
                               MIN(s.date) as oldest_due_date,
                               COALESCE(SUM(s.price), 0) as total_due
                        FROM users u
                        JOIN sales s ON s.customer = u.username AND s.company_id = u.company_id
                        WHERE u.company_id = ? 
                          AND u.role = 'customer'
                          AND u.status = 'active'
                          {$type_sql}
                          AND s.payment_status = 'unpaid' 
                          AND s.reversed = 0
                        GROUP BY u.id
                        HAVING oldest_due_date <= DATE_SUB(?, INTERVAL {$grace_days} DAY)";
            $due_users = $db->fetchAll($due_sql, [$company_id, $now]);
        }

        // 3. Find customers who were previously due-disabled but have now paid all dues
        $paid_restore_users = $db->fetchAll(
            "SELECT u.* 
             FROM users u 
             WHERE u.company_id = ? 
               AND u.role = 'customer' 
               AND u.due_disabled_at IS NOT NULL
               AND (u.expiry_date IS NULL OR u.expiry_date > ?)
               AND (SELECT COALESCE(SUM(s.price), 0) FROM sales s WHERE s.customer = u.username AND s.company_id = u.company_id AND s.payment_status = 'unpaid' AND s.reversed = 0) = 0",
            [$company_id, $now]
        );

        // Merge users to disable (prevent duplicates by ID)
        $users_to_disable = [];
        foreach ($expired_users as $u) {
            $users_to_disable[$u['id']] = $u;
        }
        foreach ($due_users as $u) {
            if (!isset($users_to_disable[$u['id']])) {
                $users_to_disable[$u['id']] = $u;
            } else {
                $users_to_disable[$u['id']]['is_due_disable'] = 1;
                $users_to_disable[$u['id']]['total_due'] = $u['total_due'];
                $users_to_disable[$u['id']]['oldest_due_date'] = $u['oldest_due_date'];
            }
        }

        if (count($users_to_disable) === 0 && count($paid_restore_users) === 0) continue;

        // Group users by router
        $users_by_router = [];
        $users_no_router = [];
        foreach ($users_to_disable as $u) {
            if (!empty($u['router_id'])) {
                $users_by_router[$u['router_id']]['disable'][] = $u;
            } else {
                $users_no_router['disable'][] = $u;
            }
        }
        foreach ($paid_restore_users as $u) {
            if (!empty($u['router_id'])) {
                $users_by_router[$u['router_id']]['restore'][] = $u;
            } else {
                $users_no_router['restore'][] = $u;
            }
        }

        // Process users without router
        if (!empty($users_no_router['disable'])) {
            echo "Processing " . count($users_no_router['disable']) . " user(s) to disable without router for Company: " . ($company['company_name'] ?? $company_id) . "\n";
            foreach ($users_no_router['disable'] as $user) {
                $due_clause = !empty($user['is_due_disable']) ? ", due_disabled_at = '$now'" : "";
                $db->exec("UPDATE users SET status = 'inactive', sync_required = 0 $due_clause WHERE id = ?", [$user['id']]);
                echo "  Marked Inactive in DB: {$user['username']} (No Router Assigned)\n";
                $total_processed++;

                // Send SMS if due disable
                if (!empty($user['is_due_disable']) && !empty($company['due_disable_sms_enabled']) && !empty($user['phone'])) {
                    $last_sms = $user['due_disable_sms_sent_at'] ?? null;
                    if (empty($last_sms) || strtotime($last_sms) < strtotime($user['oldest_due_date'])) {
                        $tpl = !empty($company['due_disable_sms_template']) ? $company['due_disable_sms_template'] : 'Dear {name}, your internet line ({username}) has been temporarily disabled due to an unpaid bill of {due_amount} BDT. Please pay your bill to restore service. - {company_name}';
                        $sms_text = str_replace([
                            '{name}', '{username}', '{due_amount}', '{company_name}', '{phone}', '{expiry_date}'
                        ], [
                            $user['fullname'] ?: $user['username'],
                            $user['username'],
                            number_format((float)($user['total_due'] ?? 0), 2),
                            $company['company_name'] ?? 'ISP Service',
                            $user['phone'],
                            !empty($user['expiry_date']) ? date('d M Y', strtotime($user['expiry_date'])) : 'N/A'
                        ], $tpl);

                        $sms_res = SMSHelper::send($company_id, $user['phone'], $sms_text, 'due_disconnection');
                        if (!empty($sms_res['success'])) {
                            echo "  [SMS Sent] Due Disconnection notice to {$user['username']} ({$user['phone']})\n";
                            $db->exec("UPDATE users SET due_disable_sms_sent_at = ? WHERE id = ?", [$now, $user['id']]);
                        }
                    }
                }
            }
        }
        if (!empty($users_no_router['restore'])) {
            echo "Processing " . count($users_no_router['restore']) . " paid user(s) to restore without router for Company: " . ($company['company_name'] ?? $company_id) . "\n";
            foreach ($users_no_router['restore'] as $user) {
                $db->exec("UPDATE users SET status = 'active', due_disabled_at = NULL, due_disable_sms_sent_at = NULL, sync_required = 0 WHERE id = ?", [$user['id']]);
                echo "  Marked Active in DB: {$user['username']} (Bill Paid)\n";
                $total_restored++;
            }
        }

        // Check each router before processing users
        foreach ($users_by_router as $router_id => $r_group) {
            $r_disable_users = $r_group['disable'] ?? [];
            $r_restore_users = $r_group['restore'] ?? [];
            $total_router_users = count($r_disable_users) + count($r_restore_users);
            if ($total_router_users === 0) continue;

            if (!isset($routers_cache[$router_id])) {
                $r_data = $db->fetchOne("SELECT r.*, c.is_demo FROM routers r JOIN companies c ON r.company_id = c.id WHERE r.id = ?", [$router_id]);
                if ($r_data) {
                    $custom_port = !empty($r_data['port']) ? (int)$r_data['port'] : 8728;
                    $is_demo = (bool)($r_data['is_demo'] ?? 0);

                    // 1. First ping / TCP probe the router to check if online
                    $is_online = false;
                    if ($is_demo) {
                        $is_online = true;
                    } else {
                        $probe_host = function_exists('formatSocketHost') ? formatSocketHost($r_data['ip_address']) : $r_data['ip_address'];
                        $socket = @fsockopen($probe_host, $custom_port, $errno, $errstr, 2);
                        if ($socket) {
                            fclose($socket);
                            $is_online = true;
                        }
                    }

                    if ($is_online) {
                        $api = new RouterosAPI();
                        $api->port = $custom_port;
                        $api->is_demo = $is_demo;
                        $api->timeout = 4;
                        if ($api->connect($r_data['ip_address'], $r_data['username'], $r_data['password'])) {
                            $routers_cache[$router_id] = $api;
                        } else {
                            echo "  Router {$r_data['name']} ({$r_data['ip_address']}) ping/socket OK but API login failed.\n";
                            $routers_cache[$router_id] = false;
                        }
                    } else {
                        echo "  Router {$r_data['name']} ({$r_data['ip_address']}) is OFFLINE / unreachable (Port: $custom_port). Skipping $total_router_users user(s) for next queue run.\n";
                        $routers_cache[$router_id] = false;
                    }
                } else {
                    $routers_cache[$router_id] = false;
                }
            }

            $API = $routers_cache[$router_id] ?? false;

            // If router is offline or unreachable, DO NOT process now.
            // Leave them for the next cron run when router is back online.
            if (!$API) {
                continue;
            }

            // Pre-fetch active sessions once per router for robust case-insensitive matching
            $router_ppp_active = null;
            $router_hotspot_active = null;

            // Process Disables
            if (!empty($r_disable_users)) {
                echo "Processing " . count($r_disable_users) . " user(s) to disable on online router (ID: $router_id)\n";

                foreach ($r_disable_users as $user) {
                    $username = trim($user['username']);
                    $user_id = $user['id'];
                    $due_clause = !empty($user['is_due_disable']) ? ", due_disabled_at = '$now'" : "";

                    // Mark inactive in DB
                    $db->exec("UPDATE users SET status = 'inactive', sync_required = 1 $due_clause WHERE id = ?", [$user_id]);
                    echo "  Marked Inactive in DB: $username\n";

                    $conn_type = strtolower($user['connection_type'] ?? 'pppoe');
                    $is_ppp = ($conn_type === 'pppoe' || $conn_type === 'ppp');
                    $path = $is_ppp ? "/ppp/secret" : "/ip/hotspot/user";
                    $act_path = $is_ppp ? "/ppp/active" : "/ip/hotspot/active";
                    $act_key = $is_ppp ? "name" : "user";
                    
                    // 1. Disable Secret/User (Robust check)
                    $mt_items = $API->comm($path . "/print", ["?name" => $username]);
                    if (empty($mt_items)) {
                        $mt_items = $API->comm($path . "/print", ["?name" => strtolower($username)]);
                    }
                    
                    $mt_synced = false;
                    $comment_msg = !empty($user['is_due_disable']) ? "Due Disabled: " . date('Y-m-d H:i') : "Expired: " . date('Y-m-d H:i');
                    if (is_array($mt_items) && count($mt_items) > 0) {
                        foreach ($mt_items as $item) {
                            $API->comm($path . "/set", [
                                ".id" => $item['.id'], 
                                "disabled" => "yes", 
                                "comment" => $comment_msg
                            ]);
                        }
                        $mt_synced = true;
                    }

                    if ($mt_synced) {
                        echo "  Disabled MikroTik User: $username ($conn_type)\n";
                    } else {
                        echo "  User not found in MikroTik: $username\n";
                    }

                    // 2. Kill Active Sessions (Robust case-insensitive removal)
                    if ($is_ppp) {
                        if ($router_ppp_active === null) {
                            $router_ppp_active = $API->comm("/ppp/active/print");
                        }
                        $active_pool = $router_ppp_active;
                    } else {
                        if ($router_hotspot_active === null) {
                            $router_hotspot_active = $API->comm("/ip/hotspot/active/print");
                        }
                        $active_pool = $router_hotspot_active;
                    }

                    if (is_array($active_pool)) {
                        foreach ($active_pool as $act) {
                            if (isset($act[$act_key]) && isset($act['.id']) && strcasecmp(trim($act[$act_key]), $username) === 0) {
                                $API->comm($act_path . "/remove", [".id" => $act['.id']]);
                                echo "  Terminated Active Session: $username\n";
                            }
                        }
                    }
                    // If sync was successful, clear the sync_required flag
                    if ($mt_synced) {
                        $db->exec("UPDATE users SET sync_required = 0, last_sync_error = NULL WHERE id = ?", [$user_id]);
                    } else {
                        $db->exec("UPDATE users SET last_sync_error = ? WHERE id = ?", ["User not found on router during expiry/disable", $user_id]);
                    }

                    $total_processed++;

                    // Send SMS if due disable
                    if (!empty($user['is_due_disable']) && !empty($company['due_disable_sms_enabled']) && !empty($user['phone'])) {
                        $last_sms = $user['due_disable_sms_sent_at'] ?? null;
                        if (empty($last_sms) || strtotime($last_sms) < strtotime($user['oldest_due_date'])) {
                            $tpl = !empty($company['due_disable_sms_template']) ? $company['due_disable_sms_template'] : 'Dear {name}, your internet line ({username}) has been temporarily disabled due to an unpaid bill of {due_amount} BDT. Please pay your bill to restore service. - {company_name}';
                            $sms_text = str_replace([
                                '{name}', '{username}', '{due_amount}', '{company_name}', '{phone}', '{expiry_date}'
                            ], [
                                $user['fullname'] ?: $user['username'],
                                $user['username'],
                                number_format((float)($user['total_due'] ?? 0), 2),
                                $company['company_name'] ?? 'ISP Service',
                                $user['phone'],
                                !empty($user['expiry_date']) ? date('d M Y', strtotime($user['expiry_date'])) : 'N/A'
                            ], $tpl);

                            $sms_res = SMSHelper::send($company_id, $user['phone'], $sms_text, 'due_disconnection');
                            if (!empty($sms_res['success'])) {
                                echo "  [SMS Sent] Due Disconnection notice to {$user['username']} ({$user['phone']})\n";
                                $db->exec("UPDATE users SET due_disable_sms_sent_at = ? WHERE id = ?", [$now, $user['id']]);
                            }
                        }
                    } elseif ($notify_enabled && !empty($user['email'])) {
                        $data = [
                            'fullname' => $user['fullname'] ?? $user['username'],
                            'username' => $user['username'],
                            'expiry_date' => date('d M Y h:i A', strtotime($user['expiry_date'])),
                            'site_name' => 'ISP Service'
                        ];
                        NotificationHelper::sendEmail(
                            $user['email'],
                            $user['fullname'] ?? $user['username'],
                            'Internet Service Expired',
                            "<p>Dear {$data['fullname']}, Your service has expired on {$data['expiry_date']}. Please recharge.</p>"
                        );
                    }
                }
            }

            // Process Restores (Paid customers)
            if (!empty($r_restore_users)) {
                echo "Processing " . count($r_restore_users) . " paid user(s) to restore on online router (ID: $router_id)\n";

                foreach ($r_restore_users as $user) {
                    $username = trim($user['username']);
                    $user_id = $user['id'];

                    // Mark active in DB
                    $db->exec("UPDATE users SET status = 'active', due_disabled_at = NULL, due_disable_sms_sent_at = NULL, sync_required = 0 WHERE id = ?", [$user_id]);
                    echo "  Marked Active in DB: $username (Bill Paid)\n";

                    $conn_type = strtolower($user['connection_type'] ?? 'pppoe');
                    $path = ($conn_type === 'pppoe' || $conn_type === 'ppp') ? "/ppp/secret" : "/ip/hotspot/user";

                    // Enable Secret/User
                    $mt_items = $API->comm($path . "/print", ["?name" => $username]);
                    if (empty($mt_items)) {
                        $mt_items = $API->comm($path . "/print", ["?name" => strtolower($username)]);
                    }
                    if (is_array($mt_items) && count($mt_items) > 0) {
                        foreach ($mt_items as $item) {
                            $API->comm($path . "/set", [
                                ".id" => $item['.id'], 
                                "disabled" => "no", 
                                "comment" => "Restored: " . date('Y-m-d H:i')
                            ]);
                        }
                        echo "  Enabled MikroTik User: $username ($conn_type)\n";
                    }

                    $total_restored++;
                }
            }
        }
    }

    // Close connections
    foreach ($routers_cache as $api) {
        if ($api) $api->disconnect();
    }

    $exec_time = round(microtime(true) - $start_time, 3);
    $final_msg = "Expiry check complete. Disabled $total_processed users, Restored $total_restored paid users.";
    echo "$final_msg\n";

    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
        [$job_name, $final_msg, $exec_time, date('Y-m-d H:i:s')]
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