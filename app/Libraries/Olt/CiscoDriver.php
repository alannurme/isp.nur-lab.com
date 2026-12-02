<?php

namespace App\Libraries\Olt;

class CiscoDriver extends BaseOltDriver
{
    /**
     * Get CLI commands specific to Cisco Systems OLTs/Switches
     */
    public static function getCliCommands(): array
    {
        return [
            'terminal length 0',
            'show mac address-table',
            'show mac-address-table',
            'show interfaces status'
        ];
    }
}
