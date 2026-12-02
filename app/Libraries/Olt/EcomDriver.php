<?php

namespace App\Libraries\Olt;

/**
 * Get CLI commands specific to ECOM & C-DATA OLTs (e.g. C-DATA FD1104 / FD1208 / ECOM E04EP / E08EP etc.)
 */
class EcomDriver extends BaseOltDriver
{
    /**
     * Get CLI commands specific to ECOM & C-DATA OLTs
     */
    public static function getCliCommands(): array
    {
        return [
            'terminal length 0',
            'show epon active-onu',
            'show epon optical-transceiver-diagnosis',
            'show epon onu distance',
            'config',
            'show ont info all',
            'show ont basic-info 0/1 1 all',
            'show ont basic-info 0/1 2 all',
            'show ont basic-info 0/1 3 all',
            'show ont basic-info 0/1 4 all',
            'show ont basic-info 0/2 1 all',
            'show ont basic-info 0/2 2 all',
            'show ont basic-info 0/2 3 all',
            'show ont basic-info 0/2 4 all',
            'show ont basic-info 0/3 1 all',
            'show ont basic-info 0/3 2 all',
            'show ont basic-info 0/3 3 all',
            'show ont basic-info 0/3 4 all',
            'show ont basic-info 0/4 1 all',
            'show ont basic-info 0/4 2 all',
            'show ont basic-info 0/4 3 all',
            'show ont basic-info 0/4 4 all',
            'interface epon 0/1',
            'show ont optical-info 1 all',
            'show ont optical-info 2 all',
            'show ont optical-info 3 all',
            'show ont optical-info 4 all',
            'exit',
            'interface epon 0/2',
            'show ont optical-info 1 all',
            'show ont optical-info 2 all',
            'show ont optical-info 3 all',
            'show ont optical-info 4 all',
            'exit',
            'interface epon 0/3',
            'show ont optical-info 1 all',
            'show ont optical-info 2 all',
            'show ont optical-info 3 all',
            'show ont optical-info 4 all',
            'exit',
            'interface epon 0/4',
            'show ont optical-info 1 all',
            'show ont optical-info 2 all',
            'show ont optical-info 3 all',
            'show ont optical-info 4 all',
            'exit',
            'exit',
            'exit'
        ];
    }

    /**
     * Parse CLI output to extract ONT details including distance and optical power
     */
    public static function parseCliOutput(string $rawText): array
    {
        $onus = parent::parseCliOutput($rawText);

        $lines = explode("\n", $rawText);

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // 1. Parse optical-info line:
            // e.g. "0/1  1  1    00:11:41:18:3a:93     3.31         2.06       -12.08        20.00         41.00"
            if (preg_match('/^\s*\d+\/\d+\s+(\d+)\s+(\d+)\s+([0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2})\s+(\d+\.\d+)\s+(-\d+\.\d+|\d+\.\d+)\s+(-\d+\.\d+)\s+(\d+\.\d+)\s+(\d+\.\d+)/i', $line, $mOpt)) {
                $mac  = strtoupper(str_replace('-', ':', $mOpt[3]));
                $v    = (float)$mOpt[4];
                $tx   = (float)$mOpt[5];
                $rx   = (float)$mOpt[6];
                $bias = (float)$mOpt[7];
                $temp = (float)$mOpt[8];

                foreach ($onus as $i => $o) {
                    if (strtoupper($o['mac']) === $mac) {
                        $onus[$i]['rx_power']    = round($rx, 2);
                        $onus[$i]['tx_power']    = round($tx, 2);
                        $onus[$i]['voltage']     = round($v, 2);
                        $onus[$i]['temperature'] = round($temp, 1);
                        $onus[$i]['status']      = 'online';
                    }
                }
            }

            // 2. Parse basic-info line:
            // e.g. "0/1  1  1   00:11:41:18:3A:93 HGU   1395      1:01:59:16  010H"
            // or "0/1  1  2   FC:E3:3C:CF:07:26 SFU   1288      1:02:18:03  010H"
            if (preg_match('/([0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2})\s+(?:HGU|SFU|ONU|[A-Z0-9_-]+)\s+(\d+)\b/i', $line, $mBase)) {
                $mac  = strtoupper(str_replace('-', ':', $mBase[1]));
                $dist = (int)$mBase[2];

                $found = false;
                foreach ($onus as $i => $o) {
                    if (strtoupper($o['mac']) === $mac) {
                        $onus[$i]['distance'] = $dist;
                        $found = true;
                    }
                }
                if (!$found) {
                    $onus[] = [
                        'mac'         => $mac,
                        'interface'   => 'epon0/1',
                        'status'      => 'online',
                        'rx_power'    => null,
                        'tx_power'    => null,
                        'temperature' => null,
                        'distance'    => $dist,
                        'voltage'     => null
                    ];
                }
            }
        }

        // If an ONU has valid Rx optical power reading or non-zero distance, ensure status is online
        foreach ($onus as $i => $o) {
            if (isset($o['rx_power']) && $o['rx_power'] !== null && $o['rx_power'] < 0) {
                $onus[$i]['status'] = 'online';
            }
        }

        return $onus;
    }
}

