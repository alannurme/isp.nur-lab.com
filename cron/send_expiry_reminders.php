<?php
// cron/send_expiry_reminders.php
// Sends notifications to users before their accounts expire
// Schedule: Daily at 9:00 AM: 0 9 * * * php /path/to/cron/send_expiry_reminders.php

date_default_timezone_set('Asia/Dhaka');
set_time_limit(3600); // Safety: force-kill if script hangs

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('send_expiry_reminders.php');
if ($_lock_fp === false) { exit("send_expiry_reminders: already running.\n"); }

$start_time = microtime(true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notification_helper.php';

$db = Database::getInstance();
$job_name = 'send_expiry_reminders';


echo "[" . date('Y-m-d H:i:s') . "] Starting Expiry Reminders\n";

try {
    $companies = $db->fetchAll("SELECT id, timezone, company_name FROM companies");
    $total_reminders = 0;
    $reminder_counts = ['3day' => 0, '7day' => 0, '14day' => 0];

    foreach ($companies as $company) {
        $company_id = $company['id'];
        $timezone = $company['timezone'] ?? 'Asia/Dhaka';
        
        date_default_timezone_set($timezone);
        if (method_exists($db, 'setTimezone')) {
            $db->setTimezone($timezone);
        }

        $reminders = [
            '14day' => ['days' => 14, 'title' => '14-Day Expiry Warning', 'message' => 'Your account will expire in 14 days. Please recharge to continue your service.'],
            '7day' => ['days' => 7, 'title' => '7-Day Expiry Warning', 'message' => 'Your account will expire in 7 days. Please recharge soon to avoid service interruption.'],
            '3day' => ['days' => 3, 'title' => 'Urgent: Account Expiring Soon', 'message' => 'Your account will expire in 3 days! Recharge immediately to ensure uninterrupted service.']
        ];

        foreach ($reminders as $type => $config) {
            $days = $config['days'];
            $sql = "SELECT u.* FROM users u 
                    WHERE u.status = 'active' 
                    AND u.company_id = ?
                    AND u.expiry_date BETWEEN DATE_ADD(NOW(), INTERVAL {$days} DAY) AND DATE_ADD(NOW(), INTERVAL " . ($days + 1) . " DAY)
                    AND NOT EXISTS (
                        SELECT 1 FROM expiry_reminders_sent ers 
                        WHERE ers.user_id = u.id AND ers.reminder_type = ?
                    )";

            $users = $db->fetchAll($sql, [$company_id, $type]);

            foreach ($users as $user) {
                NotificationHelper::create(
                    $user['id'],
                    $user['role'],
                    $user['company_id'],
                    $config['title'],
                    $config['message'],
                    'warning'
                );

                $db->exec("INSERT IGNORE INTO expiry_reminders_sent (user_id, reminder_type) VALUES (?, ?)", [$user['id'], $type]);
                $reminder_counts[$type]++;
                $total_reminders++;
                echo "  ✓ Sent {$days}-day reminder to: {$user['username']} (Company: {$company['company_name']})\n";
            }
        }
    }

    // Clean up old reminder records for users who have recharged
    $db->exec("DELETE FROM expiry_reminders_sent WHERE user_id IN (
        SELECT id FROM users WHERE expiry_date > DATE_ADD(NOW(), INTERVAL 30 DAY)
    )");

    $exec_time = round(microtime(true) - $start_time, 3);
    $message = "Sent reminders: {$reminder_counts['14day']} (14-day), {$reminder_counts['7day']} (7-day), {$reminder_counts['3day']} (3-day).";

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