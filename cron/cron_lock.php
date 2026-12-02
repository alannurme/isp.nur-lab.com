<?php
// cron/cron_lock.php
// Shared lock helper for standalone cron scripts
// Prevents the same cron job from running concurrently

/**
 * Try to acquire an exclusive lock for a cron job.
 * @param string $scriptName  e.g. 'check_expiry.php'
 * @return resource|null|false
 *   - resource : lock acquired, pass to releaseCronLock()
 *   - null     : could not open lock file (permission issue) — proceed anyway
 *   - false    : another instance is already running — caller should exit()
 */
function acquireCronLock($scriptName)
{
    $safe = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', basename($scriptName));
    $lock_file = sys_get_temp_dir() . '/isp_cron_' . $safe . '.lock';

    // Auto-clear stale lock files older than 10 minutes (600 seconds)
    if (file_exists($lock_file) && (time() - @filemtime($lock_file) > 600)) {
        @unlink($lock_file);
    }

    $fp = @fopen($lock_file, 'c');
    if (!$fp) {
        // Permission issue — log and let the script run without a lock
        $ts = date('Y-m-d H:i:s');
        @file_put_contents(sys_get_temp_dir() . '/isp_cron_debug.log',
            "[$ts] $scriptName | Warning: Cannot open lock file (permission?). Running without lock.\n",
            FILE_APPEND);
        return null;
    }

    if (!flock($fp, LOCK_EX | LOCK_NB)) {
        fclose($fp);
        return false; // Already running
    }

    return $fp;
}

/**
 * Release a previously acquired lock.
 * @param resource|null $fp  Return value of acquireCronLock()
 */
function releaseCronLock($fp)
{
    if ($fp) {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}
