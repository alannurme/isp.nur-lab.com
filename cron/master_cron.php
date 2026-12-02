<?php
// cron/master_cron.php
// Orchestrates all jobs SEQUENTIALLY. Runs once and exits.
// Crontab / aaPanel Scheduler: Run every 5 minutes: */5 * * * *

date_default_timezone_set('Asia/Dhaka');
set_time_limit(240); // Max 4 minutes safety limit

// ── Lock: only ONE master instance at a time ──────────────────────────────
$lock_file = sys_get_temp_dir() . '/isp_master_cron.lock';
$fp = @fopen($lock_file, 'c');
if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) {
    exit("master_cron: already running.\n");
}

require_once __DIR__ . '/../includes/db.php';
$db = Database::getInstance();

$php_bin  = PHP_BINARY ?: '/usr/bin/php';
$cron_dir = __DIR__;

// ── Job definitions (All 1-min jobs changed to 5-min intervals) ───────────
$jobs = [
    // Changed from 1-min to 5-min
    ['name' => 'sync_traffic_usage',   'file' => 'sync_traffic_usage.php',   'interval_min' => 5,    'timeout_sec' => 50],
    ['name' => 'check_router_health',  'file' => 'check_router_health.php',  'interval_min' => 5,    'timeout_sec' => 50],
    
    // Regular 5-minute jobs
    ['name' => 'check_expiry',         'file' => 'check_expiry.php',         'interval_min' => 5,    'timeout_sec' => 120],
    ['name' => 'auto_mac_lock',        'file' => 'auto_mac_lock.php',        'interval_min' => 5,    'timeout_sec' => 120],
    ['name' => 'auto_sync_cache',      'file' => 'auto_sync_cache.php',      'interval_min' => 5,    'timeout_sec' => 120],
    ['name' => 'sync_logs',            'file' => 'sync_logs.php',            'interval_min' => 5,    'timeout_sec' => 120],
    ['name' => 'expiry_alerts',        'file' => 'expiry_alerts.php',        'interval_min' => 5,    'timeout_sec' => 120],
    ['name' => 'fup_enforcer',         'file' => 'fup_enforcer.php',         'interval_min' => 5,    'timeout_sec' => 120],
    ['name' => 'process_sync_queue',   'file' => 'process_sync_queue.php',   'interval_min' => 5,    'timeout_sec' => 120],
    ['name' => 'vpn_expiry_check',     'file' => 'vpn_expiry_check.php',     'interval_min' => 5,    'timeout_sec' => 120],
    
    // 10-minute jobs
    ['name' => 'sync_olt_data',        'file' => 'sync_olt_data.php',        'interval_min' => 10,   'timeout_sec' => 180],
    
    // Daily jobs
    ['name' => 'check_subscriptions',  'file' => 'check_subscriptions.php',  'interval_min' => 1440, 'timeout_sec' => 300],
    ['name' => 'send_expiry_reminders','file' => 'send_expiry_reminders.php','interval_min' => 1440, 'timeout_sec' => 300],
    ['name' => 'cleanup_logs',         'file' => 'cleanup_logs.php',         'interval_min' => 1440, 'timeout_sec' => 300],
    ['name' => 'company_expiry_alerts','file' => 'company_expiry_check.php', 'interval_min' => 1440, 'timeout_sec' => 300],
];

echo "[" . date('Y-m-d H:i:s') . "] Master cron started\n";

$now = time();

// 1. Batch fetch last run times for all jobs in a single query
$last_runs = [];
try {
    $rows = $db->fetchAll("SELECT job_name, MAX(run_at) as last_run FROM cron_job_logs GROUP BY job_name");
    foreach ($rows as $r) {
        $last_runs[$r['job_name']] = !empty($r['last_run']) ? strtotime($r['last_run']) : 0;
    }
} catch (Throwable $e) {}

foreach ($jobs as $job) {
    // Safety check: If lock file is older than 10 minutes, delete it to prevent orphan locks
    $lfile = sys_get_temp_dir() . '/isp_cron_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', basename($job['file'])) . '.lock';
    if (file_exists($lfile) && (time() - @filemtime($lfile) > 600)) {
        @unlink($lfile);
    }
}

// 2. Process each job sequentially
foreach ($jobs as $job) {
    $last_run   = $last_runs[$job['name']] ?? 0;
    $elapsed    = $now - $last_run;
    $interval_s = $job['interval_min'] * 60;

    // Leeway to align with 5-minute schedule
    if ($job['interval_min'] >= 5) {
        $interval_s -= 15;
    }

    if ($elapsed < $interval_s) {
        continue; // Not due yet
    }

    $script = $cron_dir . '/' . $job['file'];
    if (!file_exists($script)) {
        echo "  MISSING {$job['file']}\n";
        continue;
    }

    echo "  RUN  {$job['name']}... ";
    $t0 = microtime(true);

    if (PHP_OS_FAMILY === 'Linux') {
        $cmd = "timeout {$job['timeout_sec']} nice -n 10 {$php_bin} " . escapeshellarg($script) . " 2>&1";
    } else {
        $cmd = '"' . $php_bin . '" ' . escapeshellarg($script) . ' 2>&1';
    }

    $output   = shell_exec($cmd);
    $duration = round(microtime(true) - $t0, 2);
    echo "{$duration}s\n";

    if (PHP_OS_FAMILY === 'Linux' && $duration >= $job['timeout_sec']) {
        echo "  WARN {$job['name']} was killed by timeout ({$job['timeout_sec']}s)\n";
    }

    // Small pause between sequential jobs to let CPU breathe
    usleep(50000);
}

echo "[" . date('Y-m-d H:i:s') . "] Master cron finished.\n";

// Release lock
flock($fp, LOCK_UN);
fclose($fp);
