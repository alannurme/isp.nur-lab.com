<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;

class SystemInfo extends BaseController
{
    use ResponseTrait;

    public function checkOs()
    {
        $os = PHP_OS;
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
        $hasSshpass = false;

        if (!$isWindows) {
            $check = shell_exec("which sshpass");
            $hasSshpass = !empty($check);
        }

        return $this->respond([
            'os'          => $os,
            'is_windows'  => $isWindows,
            'has_sshpass' => $hasSshpass,
            'php_user'    => exec('whoami')
        ]);
    }
}
