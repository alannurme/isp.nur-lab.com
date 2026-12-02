<?php

namespace App\Libraries\Olt;

class HsgqDriver extends BaseOltDriver
{
    /**
     * Get CLI commands specific to HSGQ brand OLTs
     */
    public static function getCliCommands(): array
    {
        return [
            'terminal length 0',
            'show mac',
            'show mac-address',
            'show onu active',
            'show onu status',
            'show onu optical-info',
            'show onu distance'
        ];
    }
}
