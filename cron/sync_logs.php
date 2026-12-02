<?php
// cron/sync_logs.php
// Collects MikroTik logs, traffic stats, and system resources for all active routers
// Schedule: Every 5 minutes: */5 * * * * php /path/to/cron/sync_logs.php

date_default_timezone_set('Asia/Dhaka');
set_time_limit(270); // Safety: force-kill if script hangs

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('sync_logs.php');
if ($_lock_fp === false) { exit("sync_logs: already running.\n"); }

$start_time = microtime(true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/routeros_api.class.php';

$db = Database::getInstance();
$job_name = 'sync_logs';


echo "[" . date('Y-m-d H:i:s') . "] Starting Background Log Sync\n";

try {
    // Fetch all enabled routers
    $routers = $db->fetchAll("SELECT * FROM routers WHERE status = 'enabled'");

    if (empty($routers)) {
        $message = "No enabled routers found for log collection.";
        echo "$message\n";
        $db->exec(
            "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
            [$job_name, $message, round(microtime(true) - $start_time, 3), date('Y-m-d H:i:s')]
        );
        return;
    }

    $total_events = 0;
    $total_traffic = 0;
    $total_system = 0;
    $errors = [];

    /* Log collection disabled to reduce server load as per user request
    foreach ($routers as $router) {
        // ... (truncated for snippet)
    }
    */
    $message = "Log collection disabled as per system optimization.";
    echo "$message\n";
    
    // Cleanup old logs (Moved to 0 logic for now)
    // $deleted = $db->exec("DELETE FROM logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");

    $exec_time = round(microtime(true) - $start_time, 3);
    $message = "Synced $total_events events, $total_traffic traffic points, $total_system system points.";
    if (!empty($errors))
        $message .= " Errors: " . implode(", ", $errors);

    echo "$message\n";
    echo "Execution time: {$exec_time}s\n";

    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
        [$job_name, $message, $exec_time, date('Y-m-d H:i:s')]
    );

} catch (Exception $e) {
    $exec_time = round(microtime(true) - $start_time, 3);
    $error_msg = "Critical error: " . $e->getMessage();
    echo "$error_msg\n";
    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'error', ?, ?, ?)",
        [$job_name, $error_msg, $exec_time, date('Y-m-d H:i:s')]
    );
}
