<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class VpnCron extends BaseController
{
    public function checkExpiry()
    {
        if (!defined('CRON_ACCESS')) {
            define('CRON_ACCESS', true);
        }

        $cronFile = ROOTPATH . 'cron/vpn_expiry_check.php';
        if (file_exists($cronFile)) {
            require $cronFile;
        } else {
            echo "VPN Expiry Check script not found at {$cronFile}\n";
        }
    }
}
