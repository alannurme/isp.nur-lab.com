<?php

namespace App\Libraries\Olt;

class BdcomDriver extends BaseOltDriver
{
    /**
     * Get CLI commands specific to BDCOM OLTs (EPON & GPON)
     */
    public static function getCliCommands(): array
    {
        return [
            'terminal length 0',
            'show epon active-onu',
            'show epon inactive-onu',
            'show epon onu-information',
            'show epon optical-transceiver-diagnosis',
            'show epon onu-ctc-optical-transceiver-diagnosis',
            'show epon onu distance',
            'show gpon onu state',
            'show gpon onu profile',
            'show gpon optical-transceiver-diagnosis',
            'show gpon onu distance'
        ];
    }

    /**
     * Parse BDCOM CLI output
     */
    public static function parseCliOutput(string $rawText): array
    {
        $onus = parent::parseCliOutput($rawText);
        $lines = explode("\n", $rawText);

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // BDCOM optical transceiver diagnosis line parsing
            // e.g. "epon0/1:1   -18.42(dBm)  2.15(dBm)  42.5(C)  3.28(V)  1250(m)"
            if (preg_match('/((?:epon|gpon)[_-]?\s*\d+[\/\d]*:\d+)\s+(-\d+\.\d+|\d+\.\d+)(?:\(dBm\))?\s+(\d+\.\d+)(?:\(dBm\))?\s+(\d+\.\d+)?(?:\(C\))?\s+(\d+\.\d+)?(?:\(V\))?\s+(\d+)?(?:\(m\))?/i', $line, $m)) {
                $iface = self::normalizeInterface($m[1]);
                $rx = (float)$m[2];
                $tx = isset($m[3]) ? (float)$m[3] : null;
                $temp = isset($m[4]) ? (float)$m[4] : null;
                $volt = isset($m[5]) ? (float)$m[5] : null;
                $dist = isset($m[6]) ? (int)$m[6] : null;

                foreach ($onus as $i => $o) {
                    if (self::normalizeInterface($o['onu_interface'] ?? $o['interface'] ?? '') === $iface) {
                        $onus[$i]['rx_power'] = round($rx, 2);
                        if ($tx !== null) $onus[$i]['tx_power'] = round($tx, 2);
                        if ($temp !== null) $onus[$i]['temperature'] = round($temp, 1);
                        if ($volt !== null) $onus[$i]['voltage'] = round($volt, 2);
                        if ($dist !== null && $dist > 0) $onus[$i]['distance'] = $dist;
                        if ($rx < 0) $onus[$i]['status'] = 'online';
                    }
                }
            }
        }

        return $onus;
    }
}
