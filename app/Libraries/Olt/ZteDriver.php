<?php

namespace App\Libraries\Olt;

class ZteDriver extends BaseOltDriver
{
    /**
     * Get CLI commands specific to ZTE Corporation OLTs (C300, C320, C600)
     */
    public static function getCliCommands(): array
    {
        return [
            'terminal length 0',
            'show gpon onu state',
            'show gpon onu profile',
            'show pon power olt-rx gpon-olt_1/1/1',
            'show pon power olt-rx gpon-olt_1/1/2',
            'show gpon onu distance gpon-olt_1/1/1',
            'show gpon onu distance gpon-olt_1/1/2'
        ];
    }

    /**
     * Parse ZTE C300 / C320 GPON CLI output
     */
    public static function parseCliOutput(string $rawText): array
    {
        $onus = parent::parseCliOutput($rawText);
        $lines = explode("\n", $rawText);

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // ZTE GPON ONU state line parsing:
            // e.g. "gpon-onu_1/1/1:1  working  ZTEG12345678  ready"
            if (preg_match('/(gpon-onu_\d+\/\d+\/\d+:\d+)\s+(working|offLine|dyingGasp|los|logging)\s+([A-Z0-9]{12,16})/i', $line, $mState)) {
                $iface = $mState[1];
                $rawStatus = strtolower($mState[2]);
                $sn = strtoupper($mState[3]);

                $status = 'offline';
                if ($rawStatus === 'working') $status = 'online';
                elseif ($rawStatus === 'dyinggasp') $status = 'dying-gasp';
                elseif ($rawStatus === 'los') $status = 'los';

                $normIface = self::normalizeInterface($iface);
                $found = false;
                foreach ($onus as $i => $o) {
                    if (self::normalizeInterface($o['onu_interface'] ?? $o['interface'] ?? '') === $normIface) {
                        $onus[$i]['status'] = $status;
                        $onus[$i]['mac'] = $sn;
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

            // ZTE PON power line parsing:
            // e.g. "gpon-onu_1/1/1:1   -21.34 (dBm)"
            if (preg_match('/(gpon-onu_\d+\/\d+\/\d+:\d+)\s+(-\d+\.\d+|\d+\.\d+)\s*\(?dBm\)?/i', $line, $mPwr)) {
                $iface = $mPwr[1];
                $rx = (float)$mPwr[2];
                $normIface = self::normalizeInterface($iface);

                foreach ($onus as $i => $o) {
                    if (self::normalizeInterface($o['onu_interface'] ?? $o['interface'] ?? '') === $normIface) {
                        $onus[$i]['rx_power'] = round($rx, 2);
                        if ($rx < 0) $onus[$i]['status'] = 'online';
                    }
                }
            }
        }

        return $onus;
    }
}
