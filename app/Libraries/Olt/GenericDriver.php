<?php

namespace App\Libraries\Olt;

class GenericDriver extends BaseOltDriver
{
    /**
     * Get CLI commands for Generic / OEM OLTs
     */
    public static function getCliCommands(): array
    {
        return [
            'terminal length 0',
            'show mac dynamic',
            'show mac-address dynamic',
            'show mac address-table',
            'show mac-address-table',
            'show onu active all',
            'show onu status all',
            'show onu optical-power all',
            'show onu optical-info all',
            'show onu distance all',
            'configure terminal',
            'interface epon 0/1',
            'show ont info all',
            'show onu status',
            'show onu opm-diag',
            'interface epon 0/2',
            'show ont info all',
            'show onu status',
            'show onu opm-diag',
            'interface epon 0/3',
            'show ont info all',
            'show onu status',
            'show onu opm-diag',
            'interface epon 0/4',
            'show ont info all',
            'show onu status',
            'show onu opm-diag',
            'exit',
            'exit'
        ];
    }
}
