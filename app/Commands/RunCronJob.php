<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class RunCronJob extends BaseCommand
{
    protected $group       = 'Cron';
    protected $name        = 'cron:run';
    protected $description = 'Runs master cron task or specific cron job via CodeIgniter CLI';
    protected $usage       = 'cron:run [job_name]';
    protected $arguments   = [
        'job_name' => 'Optional name of specific cron job to execute (e.g. check_expiry)'
    ];

    public function run(array $params)
    {
        $jobName = $params[0] ?? 'master';
        CLI::write("Executing Cron Job: {$jobName}...", 'green');

        if ($jobName === 'vpn_expiry_check') {
            $vpnCron = new \App\Controllers\Admin\VpnCron();
            $vpnCron->checkExpiry();
            CLI::write("VPN Expiry Check completed.", 'yellow');
            return;
        }

        $cronFile = ROOTPATH . 'cron/' . ($jobName === 'master' ? 'master_cron.php' : ($jobName . '.php'));
        if (file_exists($cronFile)) {
            include $cronFile;
            CLI::write("Cron execution completed for: {$jobName}", 'yellow');
        } else {
            CLI::error("Cron file not found: {$cronFile}");
        }
    }
}
