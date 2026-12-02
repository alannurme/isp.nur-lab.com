<?php
// cron/company_expiry_check.php
// PURPOSE: Check company subscription expiry and send alerts to Company Admin.
// Schedule: Daily at 10:00 AM: 0 10 * * * php /path/to/cron/company_expiry_check.php

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('company_expiry_check.php');
if ($_lock_fp === false) { exit("company_expiry_check: already running.\n"); }

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sms_helper.php';

$db = Database::getInstance();

// Self-healing database migration for missing column
try {
    $columns = $db->getTableColumns('companies');
    if (!in_array('last_expiry_alert_sent', $columns)) {
        $db->exec("ALTER TABLE companies ADD COLUMN last_expiry_alert_sent VARCHAR(191) DEFAULT NULL");
    }
} catch (Exception $e) {
    // Silent fail
}

$start_time = microtime(true);

// 1. Fetch Global Settings
$enabled = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_subscription_expiry_enabled'")['setting_value'] ?? 'off';
$days_before = (int) ($db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_subscription_expiry_days'")['setting_value'] ?? 3);

if ($enabled !== 'on') {
    exit("Company Expiry Alerts are disabled globally.\n");
}

echo "[ " . date('Y-m-d H:i:s') . " ] Checking Company Subscription Expiry Alerts...\n";

// 2. Fetch companies whose subscription ends in exactly X days
// We use a "sent" flag to avoid duplicate alerts. 
// However, the `companies` table doesn't have an `alert_sent_at`.
// Let's check `subscriptions` table.

$sql = "
    SELECT c.id, c.company_name, c.phone, s.end_date, DATEDIFF(s.end_date, NOW()) as days_left
    FROM companies c
    JOIN subscriptions s ON c.id = s.company_id
    WHERE s.status = 'active'
    AND c.phone IS NOT NULL AND c.phone != ''
    AND DATEDIFF(s.end_date, NOW()) = ?
    AND (c.last_expiry_alert_sent IS NULL OR c.last_expiry_alert_sent != s.end_date)
";

$companies_to_alert = $db->fetchAll($sql, [$days_before]);
$total_sent = 0;

foreach ($companies_to_alert as $comp) {
    echo " - Alerting {$comp['company_name']} ({$comp['days_left']} days left)\n";
    $res = SMSHelper::sendSubscriptionExpirySMS($comp['id'], $comp['days_left'], $comp['end_date']);
    
    if ($res['success']) {
        $total_sent++;
        // Update companies table to mark alert as sent for this expiry period
        // We need the column if it doesn't exist
        $db->exec("UPDATE companies SET last_expiry_alert_sent = ? WHERE id = ?", [$comp['end_date'], $comp['id']]);
    }
}

// Log execution
$execution_time = round(microtime(true) - $start_time, 2);
$db->exec(
    "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, NOW())",
    ['company_expiry_alerts', "Sent $total_sent alerts.", $execution_time]
);

echo "[ " . date('Y-m-d H:i:s') . " ] Finished. Total Sent: $total_sent\n";
?>
