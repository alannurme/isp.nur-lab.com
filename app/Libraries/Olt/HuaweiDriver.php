<?php

namespace App\Libraries\Olt;

class HuaweiDriver extends BaseOltDriver
{
    /**
     * Get CLI commands specific to Huawei SmartAX / MA5600 / MA5800 OLTs
     */
    public static function getCliCommands(): array
    {
        return [
            'undo smart-paging',
            'config',
            'display ont info summary 0/0',
            'display ont info summary 0/1',
            'display ont info summary 0/2',
            'display ont optical-info 0/0 all',
            'display ont optical-info 0/1 all',
            'display ont optical-info 0/2 all',
            'display ont distance 0/0 all',
            'display ont distance 0/1 all',
            'display mac-address pon'
        ];
    }

    /**
     * Parse Huawei SmartAX CLI output
     */
    public static function parseCliOutput(string $rawText): array
    {
        $onus = parent::parseCliOutput($rawText);
        $lines = explode("\n", $rawText);

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // Huawei ONT optical info parsing:
            // e.g. "0/0/1  0  -19.45  2.10  41.2  3.30"
            if (preg_match('/^(\d+\/\d+\/\d+)\s+(\d+)\s+(-\d+\.\d+|\d+\.\d+)\s+(\d+\.\d+)\s+(\d+\.\d+)\s+(\d+\.\d+)/i', $line, $m)) {
                $iface = 'gpon-olt_' . $m[1] . ':' . $m[2];
                $rx = (float)$m[3];
                $tx = (float)$m[4];
                $temp = (float)$m[5];
                $volt = (float)$m[6];

                $normIface = self::normalizeInterface($iface);
                foreach ($onus as $i => $o) {
                    if (self::normalizeInterface($o['onu_interface'] ?? $o['interface'] ?? '') === $normIface) {
                        $onus[$i]['rx_power'] = round($rx, 2);
                        $onus[$i]['tx_power'] = round($tx, 2);
                        $onus[$i]['temperature'] = round($temp, 1);
                        $onus[$i]['voltage'] = round($volt, 2);
                        if ($rx < 0) $onus[$i]['status'] = 'online';
                    }
                }
            }

            // Huawei ONT summary line parsing (Status: online/offline/dying-gasp/los):
            // e.g. "0/0/1  0  4857544312345678  online  active"
            if (preg_match('/^(\d+\/\d+\/\d+)\s+(\d+)\s+([A-Z0-9]{12,16})\s+(online|offline|dying-gasp|los|initial)/i', $line, $mSum)) {
                $iface = 'gpon-olt_' . $mSum[1] . ':' . $mSum[2];
                $sn = strtoupper($mSum[3]);
                $status = strtolower($mSum[4]);
                if ($status === 'initial') $status = 'offline';

                $normIface = self::normalizeInterface($iface);
                $found = false;
                foreach ($onus as $i => $o) {
                    if (self::normalizeInterface($o['onu_interface'] ?? $o['interface'] ?? '') === $normIface) {
                        $onus[$i]['status'] = $status;
                        $found = true;
                    }
                }
                if (!$found) {
                    $onus[] = [
                        'mac'           => $sn,
                        'interface'     => $iface,
                        'onu_interface' => $iface,
                        'status'        => $status,
                        'rx_power'      => null,
                        'tx_power'      => null,
                        'temperature'   => null,
                        'distance'      => null,
                        'voltage'       => null
                    ];
                }
            }
        }

        return $onus;
    }
}
