<?php

namespace App\Libraries\Olt;

class VsolDriver extends BaseOltDriver
{
    /**
     * Get CLI commands specific to V-SOL / VSOL OLTs
     */
    public static function getCliCommands(): array
    {
        return [
            'terminal length 0',
            'show mac dynamic',
            'show mac-address dynamic',
            'show mac address-table',
            'show mac-address-table',
            'show mac address',
            'show onu active',
            'show onu active all',
            'show onu status all',
            'show onu opm-diag all',
            'show onu optical-power all',
            'show ont info all',
            'interface epon 0/1',
            'show onu status',
            'show onu opm-diag',
            'show onu optical-power',
            'exit',
            'interface epon 0/2',
            'show onu status',
            'show onu opm-diag',
            'show onu optical-power',
            'exit',
            'interface epon 0/3',
            'show onu status',
            'show onu opm-diag',
            'show onu optical-power',
            'exit',
            'interface epon 0/4',
            'show onu status',
            'show onu opm-diag',
            'show onu optical-power',
            'exit',
            'interface epon 0/5',
            'show onu status',
            'show onu opm-diag',
            'exit',
            'interface epon 0/6',
            'show onu status',
            'show onu opm-diag',
            'exit',
            'interface epon 0/7',
            'show onu status',
            'show onu opm-diag',
            'exit',
            'interface epon 0/8',
            'show onu status',
            'show onu opm-diag',
            'exit',
            'exit'
        ];
    }
}
