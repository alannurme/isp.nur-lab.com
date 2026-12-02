<?php
// cron/cleanup_logs.php
// Deletes old log entries from the database
// Schedule: Daily at 2:00 AM: 0 2 * * * php /path/to/cron/cleanup_logs.php

date_default_timezone_set('Asia/Dhaka');
set_time_limit(3600); // Safety: force-kill if script hangs

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('cleanup_logs.php');
if ($_lock_fp === false) { exit("cleanup_logs: already running.\n"); }

$start_time = microtime(true);
require_once __DIR__ . '/../includes/db.php';

$db = Database::getInstance();
$job_name = 'cleanup_logs';


echo "[" . date('Y-m-d H:i:s') . "] Starting Log Cleanup\n";

try {
    // Delete logs older than 60 days (2 months)
    $deleted_mt_logs = $db->exec("DELETE FROM logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 60 DAY)");

    // Delete cron job logs older than 90 days
    $deleted_cron_logs = $db->exec("DELETE FROM cron_job_logs WHERE run_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");

    // Delete old expiry reminders (older than expiry date + 30 days)
    $deleted_reminders = $db->exec("DELETE FROM expiry_reminders_sent WHERE sent_at < DATE_SUB(NOW(), INTERVAL 60 DAY)");

    // LEGAL: Keep IP Logs for 1 Year (365 Days)
    $deleted_ip_logs = $db->exec("DELETE FROM ip_logs WHERE end_time < DATE_SUB(NOW(), INTERVAL 365 DAY) AND end_time IS NOT NULL");

    // Truncate cron_debug.log if it is too large (> 10MB) to prevent disk space issues
    $debug_log_path = __DIR__ . '/cron_debug.log';
    if (file_exists($debug_log_path) && filesize($debug_log_path) > 10 * 1024 * 1024) {
        $lines = file($debug_log_path);
        if ($lines !== false) {
            $last_lines = array_slice($lines, -1000); // Keep last 1000 lines
            file_put_contents($debug_log_path, implode("", $last_lines));
        } else {
            file_put_contents($debug_log_path, ""); // Clear if unable to read
        }
    }

    // MySQL OPTIMIZE TABLE instead of VACUUM
    // $db->exec("OPTIMIZE TABLE logs, cron_job_logs, expiry_reminders_sent, ip_logs");

    $exec_time = round(microtime(true) - $start_time, 3);
    $message = "Deleted: $deleted_mt_logs MikroTik logs, $deleted_cron_logs cron logs, $deleted_reminders reminders.";

    echo "$message\n";
    echo "Execution time: {$exec_time}s\n";

    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
        [$job_name, $message, $exec_time, date('Y-m-d H:i:s')]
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
?>