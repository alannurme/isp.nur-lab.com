<?php
// cron/expiry_alerts.php
// Sends automated SMS alerts before user accounts expire
// Schedule: Every 5 minutes: */5 * * * * php /path/to/cron/expiry_alerts.php

// Set infinite execution time
set_time_limit(0);

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('expiry_alerts.php');
if ($_lock_fp === false) { exit("expiry_alerts: already running.\n"); }

// Adjust path to root
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sms_helper.php';

$db = Database::getInstance();

$start_time = microtime(true);
echo "[ " . date('Y-m-d H:i:s') . " ] Starting Expiry Alert Check...\n";

// 1. Fetch Companies with Automation Enabled (SMS or WhatsApp)
$companies = $db->fetchAll("SELECT id, timezone, alert_sms_enabled, alert_sms_hours, alert_sms_template, alert_sms_targets FROM companies WHERE alert_sms_enabled = 1");

$total_sent = 0;

foreach ($companies as $comp) {
    try {
        $cid = $comp['id'];
        $timezone = $comp['timezone'] ?? 'Asia/Dhaka';
        
        // Set timezone context for this company
        date_default_timezone_set($timezone);
        if (method_exists($db, 'setTimezone')) {
            $db->setTimezone($timezone);
        }

        $hours = (int) $comp['alert_sms_hours'];
        $template = $comp['alert_sms_template'];
        $target = $comp['alert_sms_targets'] ?? 'both';
        $target_sql = "";
        if ($target === 'pppoe') {
            $target_sql = " AND connection_type = 'pppoe'";
        } elseif ($target === 'hotspot') {
            $target_sql = " AND connection_type = 'hotspot'";
        }

        // Calculate cutoff time
        // We want users whose expiry is coming within X hours
        // i.e., Expiry BETWEEN NOW AND (NOW + X Hours)
        // AND alert_sent_expiry_date IS DISTINCT FROM expiry_date (handle nulls too)

        // MySQL uses NOW()
        // Assuming expiry_date is stored in same TZ as app. Let's assume consistent datetimes.

        // Logic:
        // Expiry Date <= (Now + Hours)
        // Expiry Date > Now (Still active)
        // (alert_sent_expiry_date IS NULL OR alert_sent_expiry_date != expiry_date)

        $sql = "
            SELECT id, username, phone, fullname, expiry_date 
            FROM users 
            WHERE company_id = ? 
            AND status = 'active'
            AND phone IS NOT NULL 
            AND phone != ''
            " . $target_sql . "
            AND expiry_date IS NOT NULL 
            AND expiry_date <= DATE_ADD(NOW(), INTERVAL " . intval($hours) . " HOUR)
            AND expiry_date >= NOW()
            AND (alert_sent_expiry_date IS NULL OR alert_sent_expiry_date != expiry_date)
            LIMIT 100
        ";
        // Process in chunks of 50 per company per run to avoid timeouts if many

        $candidates = $db->fetchAll($sql, [$cid]);

        foreach ($candidates as $user) {
            $sms_sent = false;
            $wa_sent = false;

            // --- SMS ALERT ---
            if ($comp['alert_sms_enabled'] == 1) {
                $msg = $template;
                $msg = str_replace('{name}', $user['fullname'] ?: $user['username'], $msg);
                $msg = str_replace('{expiry_date}', date('d M Y h:i A', strtotime($user['expiry_date'])), $msg);
                $msg = str_replace('{hours}', $hours, $msg);

                $res = SMSHelper::send($cid, $user['phone'], $msg, 'alert');
                if ($res['success']) {
                    $sms_sent = true;
                    echo " - SMS Sent to {$user['username']} ($cid)\n";
                }
            }



            if ($sms_sent || $wa_sent) {
                $total_sent++;
            }
            // Mark as attempted/processed for this expiry date to prevent infinite 5-minute cron loops
            $db->exec("UPDATE users SET alert_sent_expiry_date = ? WHERE id = ?", [$user['expiry_date'], $user['id']]);
        }

    } catch (Exception $e) {
        echo "Error processing company $cid: " . $e->getMessage() . "\n";
    }
}

// Log execution
$execution_time = round(microtime(true) - $start_time, 2);
$db->exec(
    "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, NOW())",
    ['expiry_alerts', "Sent $total_sent alerts.", $execution_time]
);

echo "[ " . date('Y-m-d H:i:s') . " ] Finished. Total Sent: $total_sent\n";
?>