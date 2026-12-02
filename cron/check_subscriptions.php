<?php
// cron/check_subscriptions.php
// Checks for expiring/expired company subscriptions and disables them
// Schedule: Daily at 1:00 AM: 0 1 * * * php /path/to/cron/check_subscriptions.php

date_default_timezone_set('Asia/Dhaka');
set_time_limit(3600); // Safety: force-kill if script hangs

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('check_subscriptions.php');
if ($_lock_fp === false) { exit("check_subscriptions: already running.\n"); }

$start_time = microtime(true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notification_helper.php';

$db = Database::getInstance();
$job_name = 'check_subscriptions';


echo "[" . date('Y-m-d H:i:s') . "] Starting Subscription Check\n";

try {
    // Zero-out expired SMS credits
    $expired_sms = $db->exec("UPDATE company_sms_credits SET balance = 0 WHERE expiry_date IS NOT NULL AND expiry_date < NOW() AND balance > 0");
    if ($expired_sms > 0) {
        echo "Expired SMS credits zeroed out for {$expired_sms} company records.\n";
    }

    // Find expired subscriptions
    $expired_subs = $db->fetchAll("SELECT * FROM subscriptions WHERE status = 'active' AND end_date < CURDATE()");

    if (empty($expired_subs)) {
        echo "No expired subscriptions found.\n";
    } else {
        echo "Found " . count($expired_subs) . " expired subscriptions.\n";
    }

    foreach ($expired_subs as $sub) {
        // Mark subscription as inactive
        $db->exec("UPDATE subscriptions SET status = 'expired' WHERE id = ?", [$sub['id']]);

        // Notify company admin
        $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$sub['company_id']]);
        $admin_user = $db->fetchOne("SELECT * FROM users WHERE company_id = ? AND role = 'company_admin' LIMIT 1", [$sub['company_id']]);

        if ($admin_user) {
            NotificationHelper::create(
                $admin_user['id'],
                'company_admin',
                $sub['company_id'],
                'Subscription Expired',
                "Your subscription has expired. Please renew to continue using the system.",
                'warning'
            );

            // Send Email
            NotificationHelper::sendEmail(
                $admin_user['email'],
                $admin_user['username'],
                'Your Subscription Has Expired',
                "<p>Dear {$admin_user['username']},</p>
                 <p>Your subscription for company <strong>{$company['company_name']}</strong> has <strong>expired</strong>.</p>
                 <p>Plan: {$sub['plan_name']}<br>Expired On: " . date('d M Y', strtotime($sub['end_date'])) . "</p>
                 <p>Please renew your subscription immediately to restore full access to your panel.</p>
                 <p><a href='http://isp.nur-lab.com/company/settings/subscription.php'>Renew Subscription</a></p>"
            );
        }

        echo "  ✓ Expired subscription for company: {$company['company_name']}\n";
    }

    // Find subscriptions expiring in EXACTLY 3 days (critical warning)
    $expiring_3days = $db->fetchAll("SELECT * FROM subscriptions WHERE status = 'active' AND DATEDIFF(end_date, NOW()) = 3");

    foreach ($expiring_3days as $sub) {
        $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$sub['company_id']]);
        $admin_user = $db->fetchOne("SELECT * FROM users WHERE company_id = ? AND role = 'company_admin' LIMIT 1", [$sub['company_id']]);

        if ($admin_user) {
            NotificationHelper::create(
                $admin_user['id'],
                'company_admin',
                $sub['company_id'],
                '⚠️ URGENT: Subscription Expires in 3 Days',
                "Your subscription for package '{$sub['plan_name']}' will expire on " . date('M d, Y', strtotime($sub['end_date'])) . ". Please renew immediately to avoid service interruption!",
                'critical'
            );

            // Send Email
            NotificationHelper::sendEmail(
                $admin_user['email'],
                $admin_user['username'],
                'URGENT: Subscription Expires in 3 Days',
                "<p>Dear {$admin_user['username']},</p>
                 <p>This is an urgent reminder that your subscription for <strong>{$company['company_name']}</strong> will expire in <strong>3 days</strong>.</p>
                 <p>Plan: {$sub['plan_name']}<br>Expires On: " . date('d M Y', strtotime($sub['end_date'])) . "</p>
                 <p>Please renew your subscription to avoid any service interruption.</p>
                 <p><a href='http://isp.nur-lab.com/company/settings/subscription.php'>Renew Now</a></p>"
            );
        }

        echo "  🔴 CRITICAL: 3 days until expiry for: {$company['company_name']}\n";
    }

    // Find subscriptions expiring in 7 days (warning)
    $expiring_soon = $db->fetchAll("SELECT * FROM subscriptions WHERE status = 'active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)");

    foreach ($expiring_soon as $sub) {
        $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$sub['company_id']]);
        $admin_user = $db->fetchOne("SELECT * FROM users WHERE company_id = ? AND role = 'company_admin' LIMIT 1", [$sub['company_id']]);

        if ($admin_user) {
            $days_left = ceil((strtotime($sub['end_date']) - time()) / 86400);
            NotificationHelper::create(
                $admin_user['id'],
                'company_admin',
                $sub['company_id'],
                'Subscription Expiring Soon',
                "Your subscription will expire in $days_left days. Please renew to avoid service interruption.",
                'warning'
            );

            // Send Email
            NotificationHelper::sendEmail(
                $admin_user['email'],
                $admin_user['username'],
                'Subscription Expiring Soon',
                "<p>Dear {$admin_user['username']},</p>
                 <p>Your subscription for <strong>{$company['company_name']}</strong> will expire in <strong>$days_left days</strong>.</p>
                 <p>Plan: {$sub['plan_name']}<br>Expires On: " . date('d M Y', strtotime($sub['end_date'])) . "</p>
                 <p>We recommend renewing early to ensure seamless service.</p>
                 <p><a href='http://isp.nur-lab.com/company/settings/subscription.php'>Renew Subscription</a></p>"
            );
        }

        echo "  ⚠ Subscription expiring soon for: {$company['company_name']}\n";
    }

    $exec_time = round(microtime(true) - $start_time, 3);
    $message = "Processed " . count($expired_subs) . " expired, " . count($expiring_3days) . " critical (3-day), and " . count($expiring_soon) . " expiring (7-day) subscriptions.";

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