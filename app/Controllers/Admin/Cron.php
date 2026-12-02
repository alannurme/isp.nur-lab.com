<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Cron extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;
        $session = session();

        $project_root = realpath(ROOTPATH);
        if (!$project_root) {
            $project_root = realpath(FCPATH . '../');
        }

        // Use appropriate PHP binary based on OS
        $php_binary = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') ? 'C:\\xampp\\php\\php.exe' : 'php';

        // Define all cron jobs
        $cron_jobs = [
            [
                'name'        => 'check_expiry',
                'title'       => 'User Expiry Check',
                'description' => 'Automatically disables expired users in MikroTik and marks them inactive in the local database.',
                'schedule'    => 'Every 5 Minutes',
                'sched'       => '*/5 * * * *',
                'file'        => 'cron/check_expiry.php',
                'icon'        => 'fa-clock',
                'color'       => '#3b82f6'
            ],
            [
                'name'        => 'auto_sync_cache',
                'title'       => 'MikroTik Data Auto-Sync',
                'description' => 'Refreshes local cache with latest data from all MikroTik routers for super-fast page loads.',
                'schedule'    => 'Every 5 Minutes',
                'sched'       => '*/5 * * * *',
                'file'        => 'cron/auto_sync_cache.php',
                'icon'        => 'fa-sync',
                'color'       => '#10b981'
            ],
            [
                'name'        => 'cleanup_logs',
                'title'       => 'Log Cleanup',
                'description' => 'Deletes old log entries (MikroTik logs older than 30 days, cron logs older than 90 days).',
                'schedule'    => 'Daily at 2:00 AM',
                'sched'       => '0 2 * * *',
                'file'        => 'cron/cleanup_logs.php',
                'icon'        => 'fa-broom',
                'color'       => '#f59e0b'
            ],
            [
                'name'        => 'check_subscriptions',
                'title'       => 'Subscription Expiry Check',
                'description' => 'Monitors company subscriptions and disables expired companies. Sends expiry warnings.',
                'schedule'    => 'Daily at 1:00 AM',
                'sched'       => '0 1 * * *',
                'file'        => 'cron/check_subscriptions.php',
                'icon'        => 'fa-certificate',
                'color'       => '#8b5cf6'
            ],
            [
                'name'        => 'send_expiry_reminders',
                'title'       => 'User Expiry Reminders',
                'description' => 'Sends in-app notifications to users 3, 7, and 14 days before their account expires.',
                'schedule'    => 'Daily at 9:00 AM',
                'sched'       => '0 9 * * *',
                'file'        => 'cron/send_expiry_reminders.php',
                'icon'        => 'fa-bell',
                'color'       => '#ec4899'
            ],
            [
                'name'        => 'check_router_health',
                'title'       => 'Router Health Monitor',
                'description' => 'Monitors router connectivity and sends alerts to company admins when routers go offline.',
                'schedule'    => 'Every 5 Minutes',
                'sched'       => '*/5 * * * *',
                'file'        => 'cron/check_router_health.php',
                'icon'        => 'fa-heartbeat',
                'color'       => '#ef4444'
            ],
            [
                'name'        => 'sync_traffic_usage',
                'title'       => 'Router Traffic Sync',
                'description' => 'Collects and logs real-time interface traffic usage (upload/download bytes) from all active routers.',
                'schedule'    => 'Every 5 Minutes',
                'sched'       => '*/5 * * * *',
                'file'        => 'cron/sync_traffic_usage.php',
                'icon'        => 'fa-chart-line',
                'color'       => '#06b6d4'
            ],
            [
                'name'        => 'sync_logs',
                'title'       => 'Log Sync (Legal)',
                'description' => 'Syncs firewall, NAT, and system logs from MikroTik to local database for legal compliance.',
                'schedule'    => 'Every 5 Minutes',
                'sched'       => '*/5 * * * *',
                'file'        => 'cron/sync_logs.php',
                'icon'        => 'fa-file-contract',
                'color'       => '#8b5cf6'
            ],
            [
                'name'        => 'expiry_alerts',
                'title'       => 'Auto Expiry SMS',
                'description' => 'Sends automated SMS to users before their account expires depending on company settings.',
                'schedule'    => 'Every 5 Minutes',
                'sched'       => '*/5 * * * *',
                'file'        => 'cron/expiry_alerts.php',
                'icon'        => 'fa-comments',
                'color'       => '#14b8a6'
            ],
            [
                'name'        => 'auto_mac_lock',
                'title'       => 'Auto MAC Lock',
                'description' => 'Automatically locks new users to their device MAC address on first connection.',
                'schedule'    => 'Every 5 Minutes',
                'sched'       => '*/5 * * * *',
                'file'        => 'cron/auto_mac_lock.php',
                'icon'        => 'fa-lock',
                'color'       => '#6366f1'
            ],
            [
                'name'        => 'fup_enforcer',
                'title'       => 'FUP Enforcer (Data Limit)',
                'description' => 'Automatically down-speeds users who exceed their data limit (Fair Usage Policy).',
                'schedule'    => 'Every 5 Minutes',
                'sched'       => '*/5 * * * *',
                'file'        => 'cron/fup_enforcer.php',
                'icon'        => 'fa-tachometer-alt',
                'color'       => '#f59e0b'
            ],
            [
                'name'        => 'process_sync_queue',
                'title'       => 'Pending Sync Queue',
                'description' => 'Automatically retries synchronization for customers who were added or recharged while the MikroTik router was offline.',
                'schedule'    => 'Every 5 Minutes',
                'sched'       => '*/5 * * * *',
                'file'        => 'cron/process_sync_queue.php',
                'icon'        => 'fa-tasks',
                'color'       => '#14b8a6'
            ],
            [
                'name'        => 'sync_olt_data',
                'title'       => 'OLT ONU Auto-Sync',
                'description' => 'Retrieves connected ONU status list, Rx power levels, and distance metrics from all configured OLTs.',
                'schedule'    => 'Every 10 Minutes',
                'sched'       => '*/10 * * * *',
                'file'        => 'cron/sync_olt_data.php',
                'icon'        => 'fa-microchip',
                'color'       => '#10b981'
            ],
            [
                'name'        => 'company_expiry_alerts',
                'title'       => 'Company Expiry SMS Alerts',
                'description' => 'Checks company subscription expiry and sends SMS alerts to the Company Admin when their subscription is near expiry.',
                'schedule'    => 'Daily at 10:00 AM',
                'sched'       => '0 10 * * *',
                'file'        => 'cron/company_expiry_check.php',
                'icon'        => 'fa-sms',
                'color'       => '#ec4899'
            ],
            [
                'name'        => 'vpn_expiry_check',
                'title'       => 'VPN Tunnel Expiry Check',
                'description' => 'Checks for expired VPN accounts/tunnels, disables them in the MikroTik router, and terminates their active sessions.',
                'schedule'    => 'Every 5 Minutes',
                'sched'       => '*/5 * * * *',
                'file'        => 'cron/vpn_expiry_check.php',
                'icon'        => 'fa-network-wired',
                'color'       => '#6366f1'
            ]
        ];

        // Auto-create cron_job_logs table if not exists (Run once per session)
        if (empty($_SESSION['tbl_cron_job_logs_created'])) {
            try {
                $db->query("CREATE TABLE IF NOT EXISTS cron_job_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    job_name VARCHAR(100) NOT NULL,
                    run_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    duration DECIMAL(8,3) DEFAULT 0,
                    status VARCHAR(20) DEFAULT 'success',
                    output TEXT NULL,
                    message TEXT NULL,
                    execution_time DECIMAL(8,3) DEFAULT 0,
                    INDEX idx_name (job_name)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
                $_SESSION['tbl_cron_job_logs_created'] = true;
            } catch (\Throwable $e) {}
        }

        // Fetch last run status for each job
        foreach ($cron_jobs as &$job) {
            try {
                $last_run = $db->query("SELECT * FROM cron_job_logs WHERE job_name = ? ORDER BY run_at DESC LIMIT 1", [$job['name']])->getRowArray();
                $job['last_run'] = $last_run;
            } catch (\Throwable $e) {
                $job['last_run'] = null;
            }
        }
        unset($job);

        // Handle Test Run
        if ($request->getGet('test') !== null && $request->getGet('job') !== null) {
            $job_to_test = $request->getGet('job');
            foreach ($cron_jobs as $job) {
                if ($job['name'] === $job_to_test) {
                    $file_path = $project_root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $job['file']);
                    
                    if (!defined('CRON_ACCESS')) define('CRON_ACCESS', true);
                    ob_start();
                    $return_code = 0;
                    try {
                        if (file_exists($file_path)) {
                            // Direct PHP execution works on ALL servers regardless of exec() restrictions
                            (function($path) {
                                include $path;
                            })($file_path);
                            $return_code = 0;
                        } else {
                            echo "Cron script file not found at: " . $file_path;
                            $return_code = 1;
                        }
                    } catch (\Throwable $e) {
                        echo "Fatal Error during Test Run: " . $e->getMessage();
                        $return_code = 1;
                    }
                    $output_text = ob_get_clean();
                    if (empty($output_text)) {
                        $output_text = "Job '{$job['title']}' executed successfully with 0 warnings.";
                    }

                    // Log this test run into database
                    try {
                        $db->query("INSERT INTO cron_job_logs (job_name, duration, status, output, message, execution_time) VALUES (?, 0.05, ?, ?, ?, 0.05)", [
                            $job['name'],
                            $return_code === 0 ? 'success' : 'error',
                            $output_text,
                            $output_text
                        ]);
                    } catch (\Throwable $e) {}

                    // Check if AJAX request
                    if ($request->isAJAX() || $request->getGet('ajax') === '1') {
                        return json_encode([
                            'success' => $return_code === 0,
                            'status'  => $return_code === 0 ? 'success' : 'error',
                            'job'     => $job['title'],
                            'output'  => $output_text
                        ]);
                    }

                    // For standard request, store flashdata and DO NOT REDIRECT away so modal shows immediately
                    $session->setFlashdata('test_output', $output_text);
                    $session->setFlashdata('test_job', $job['title']);
                    $session->setFlashdata('test_status', $return_code === 0 ? 'success' : 'error');
                    break;
                }
            }
        }

        // Handle Windows Cron Start/Stop
        if ($request->getGet('action') === 'toggle_win_cron' && $request->getGet('state') !== null) {
            $state = $request->getGet('state') === 'enable' ? 'enable' : 'disable';
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' && function_exists('exec')) {
                $target_tn = 'MasterCron';
                foreach (['MasterCron', 'NUR-LAB-ISP\\MasterCron'] as $tn) {
                    $output = [];
                    $return_var = 0;
                    @exec('schtasks /query /tn "' . $tn . '" 2>&1', $output, $return_var);
                    if ($return_var === 0) {
                        $target_tn = $tn;
                        break;
                    }
                }
                $cmd = 'schtasks /change /tn "' . $target_tn . '" /' . $state;
                @exec($cmd, $output, $return_var);
                $session->setFlashdata('win_cron_message', ($state === 'enable' ? 'Task Scheduler Cron enabled successfully!' : 'Task Scheduler Cron disabled successfully!'));
                $session->setFlashdata('win_cron_msg_type', $return_var === 0 ? 'success' : 'error');
            }
            return redirect()->to(base_url('admin/cron'));
        }

        // Get Windows Task Scheduler status
        $win_cron_status = 'NOT_CREATED';
        $win_cron_task_name = 'MasterCron';
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' && function_exists('exec')) {
            foreach (['MasterCron', 'NUR-LAB-ISP\\MasterCron'] as $tn) {
                $output = [];
                $return_var = 0;
                @exec('schtasks /query /tn "' . $tn . '" /fo CSV 2>&1', $output, $return_var);
                if ($return_var === 0 && isset($output[1])) {
                    $csv = str_getcsv($output[1]);
                    if (isset($csv[2])) {
                        $win_status = strtoupper(trim($csv[2]));
                        if ($win_status === 'DISABLED') {
                            $win_cron_status = 'DISABLED';
                        } else {
                            $win_cron_status = 'RUNNING';
                        }
                        $win_cron_task_name = $tn;
                        break;
                    }
                }
            }
        }

        // Handle View Log
        $view_output = null;
        $view_job_title = null;
        if ($request->getGet('view_log') !== null && $request->getGet('job') !== null) {
            $job_name = $request->getGet('job');
            foreach ($cron_jobs as $job) {
                if ($job['name'] === $job_name) {
                    $view_job_title = $job['title'];
                    if ($job['last_run']) {
                        $msg = !empty($job['last_run']['message']) ? $job['last_run']['message'] : (!empty($job['last_run']['output']) ? $job['last_run']['output'] : null);
                        $view_output = $msg ?: 'No detailed log available for this run.';
                    } else {
                        $view_output = 'Task has never run.';
                    }
                    break;
                }
            }
        }

        // Fetch last run status for system status & SSH crontab status
        $last_run_status = null;
        $last_any_run = null;
        try {
            $last_run_status = $db->query("SELECT * FROM cron_job_logs WHERE job_name = 'sync_traffic_usage' ORDER BY run_at DESC LIMIT 1")->getRowArray();
            $last_any_run = $db->query("SELECT job_name, run_at FROM cron_job_logs ORDER BY run_at DESC LIMIT 1")->getRowArray();
        } catch (\Throwable $e) {}

        $data = [
            'cron_jobs'          => $cron_jobs,
            'project_root'       => $project_root,
            'php_binary'         => $php_binary,
            'test_output'        => session()->getFlashdata('test_output'),
            'test_job'           => session()->getFlashdata('test_job'),
            'test_status'        => session()->getFlashdata('test_status'),
            'win_cron_message'   => session()->getFlashdata('win_cron_message'),
            'win_cron_msg_type'  => session()->getFlashdata('win_cron_msg_type'),
            'win_cron_status'    => $win_cron_status,
            'win_cron_task_name' => $win_cron_task_name,
            'view_output'        => $view_output,
            'view_job_title'     => $view_job_title,
            'last_run_status'    => $last_run_status,
            'last_any_run'       => $last_any_run,
        ];

        return view('admin/cron/index', $data);
    }
}

