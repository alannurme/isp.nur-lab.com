<?php

namespace App\Libraries\Olt;

abstract class BaseOltDriver
{
    /**
     * Get CLI commands specific to the OLT brand
     * @return array
     */
    abstract public static function getCliCommands(): array;

    /**
     * Normalize interface strings for uniform comparison
     * e.g., 'epon_0/1:1', 'epon 0/1:1', 'EPON0/1:1', '0/1:1' -> '0/1:1'
     */
    public static function normalizeInterface(string $iface): string
    {
        $clean = strtolower(trim($iface));
        if (preg_match('/(?:epon|gpon|gpon-olt|epon-olt|pon)?[_-]?\s*(\d+[\/\d]*)\s*[:\s\/]\s*(\d+)/i', $clean, $m)) {
            return $m[1] . ':' . $m[2];
        }
        return preg_replace('/[^a-z0-9:\/]/', '', $clean);
    }

    /**
     * Parse raw CLI text from Telnet/SSH output for ONU details
     * @param string $rawText
     * @return array
     */
    public static function parseCliOutput(string $rawText): array
    {
        $onus = [];          // Keyed by normalized MAC address or normalized interface
        $interfaceMap = [];  // Maps normalized interface (e.g. '0/1:1') => MAC
        $lines = explode("\n", $rawText);
        $current_port = '0/1';
        $current_interface = 'epon0/1:1';

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // Ignore header lines or prompts
            if (preg_match('/^(CPU|GE\d+|GE0\/|V1600|BDCOM|HUAWEI|ZTE|ECOM|OLT|User|Password|Login)/i', $line) && !preg_match('/EPON|GPON|PON|onu|mac/i', $line)) {
                continue;
            }

            // Track active PON port context (e.g. "Port: epon0/1", "interface epon 0/1", "Port: 0/1")
            if (preg_match('/(?:port|interface)\s*[:\s]?\s*(?:epon|gpon|gpon-olt|epon-olt|pon)?[_-]?\s*(\d+[\/\d]*)\b/i', $line, $portMatch)) {
                $current_port = $portMatch[1];
            }

            $extracted_interface = null;
            if (preg_match('/((?:epon|gpon|gpon-olt|epon-olt|pon)[_-]?\s*\d+[\/\d]*)\s*[:\s\/]\s*(\d+)/i', $line, $ifMatchPair)) {
                $extracted_interface = str_replace(' ', '', strtolower($ifMatchPair[1])) . ':' . $ifMatchPair[2];
                $current_interface = $extracted_interface;
            } elseif (preg_match('/^\s*(\d+\/\d+)\s+(\d+)\s+\d+\s+([0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2})/i', $line, $tableMatch)) {
                $extracted_interface = 'epon0/' . $tableMatch[1] . ':' . $tableMatch[2];
                $current_interface = $extracted_interface;
            } elseif (preg_match('/(?:^|\s)(\d+[\/\d]*)\s*:\s*(\d+)\b/i', $line, $numMatchPair)) {
                $extracted_interface = 'epon' . $numMatchPair[1] . ':' . $numMatchPair[2];
                $current_interface = $extracted_interface;
            }

            // Extract MAC Address
            $mac = null;
            if (preg_match('/([0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2}[:-][0-9a-fA-F]{2})/i', $line, $macMatch)) {
                $mac = strtoupper(str_replace('-', ':', $macMatch[1]));
            } elseif (preg_match('/([0-9a-fA-F]{4}:[0-9a-fA-F]{4}:[0-9a-fA-F]{4})/i', $line, $macMatch)) {
                $clean = str_replace(':', '', $macMatch[1]);
                $mac = strtoupper(implode(':', str_split($clean, 2)));
            } elseif (preg_match('/([0-9a-fA-F]{4}\.[0-9a-fA-F]{4}\.[0-9a-fA-F]{4})/i', $line, $macMatch)) {
                $clean = str_replace('.', '', $macMatch[1]);
                $mac = strtoupper(implode(':', str_split($clean, 2)));
            } elseif (preg_match('/([0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4})/i', $line, $macMatch)) {
                $clean = str_replace('-', '', $macMatch[1]);
                $mac = strtoupper(implode(':', str_split($clean, 2)));
            } elseif (preg_match('/\b([A-Z0-9]{4}-?[A-Z0-9]{8,12})\b/i', $line, $macMatch)) {
                $cand = strtoupper($macMatch[1]);
                if (preg_match('/^(VSOL|HWTC|ZTEG|ECOM|BDCM|GPON|VSOL|V-SOL)[A-Z0-9_-]+/i', $cand) || strlen(preg_replace('/[^0-9A-F]/', '', $cand)) >= 12) {
                    $clean = preg_replace('/[^0-9A-F]/', '', $cand);
                    if (strlen($clean) === 12) {
                        $mac = strtoupper(implode(':', str_split($clean, 2)));
                    } else {
                        $mac = $cand;
                    }
                }
            } elseif (preg_match('/\b([0-9a-fA-F]{12})\b/i', $line, $macMatch)) {
                $clean = strtoupper($macMatch[1]);
                if ($clean !== '000000000000' && $clean !== 'FFFFFFFFFFFF') {
                    $mac = implode(':', str_split($clean, 2));
                }
            }

            // Extract Rx Optical Power: Any negative number between -3.0 and -48.0
            $rx_power = null;
            if (preg_match('/(-\d{1,2}(?:\.\d{1,4})?)/', $line, $rxMatch)) {
                $val = (float)$rxMatch[1];
                if ($val < -3.0 && $val > -48.0) {
                    $rx_power = round($val, 2);
                }
            }

            // Extract Distance: Any number followed by m/meters or explicit distance column
            $distance = null;
            if (preg_match('/(\d{1,5})\s*(?:m|meters|meter)\b/i', $line, $distMatch)) {
                $distance = (int)$distMatch[1];
            }

            // Extract Tx Power & Temp & Voltage if present
            $tx_power = null;
            if (preg_match('/tx(?:\s+power)?\s*[:=]?\s*(\d+(?:\.\d+)?)/i', $line, $txMatch)) {
                $tx_power = round((float)$txMatch[1], 2);
            }
            $temp = null;
            if (preg_match('/(\d{1,2}(?:\.\d+)?)\s*(?:C|°C|degree)/i', $line, $tMatch)) {
                $temp = round((float)$tMatch[1], 1);
            }
            $voltage = null;
            if (preg_match('/(\d\.\d{1,2})\s*V\b/i', $line, $vMatch)) {
                $voltage = round((float)$vMatch[1], 2);
            }

            // Status indicators
            $is_explicit_offline = (bool)preg_match('/\b(offline|down|los|lost|dereg|deregistered|inactive|power-off|dying-gasp|unreg|unregistered)\b/i', $line);
            $is_explicit_online  = (bool)preg_match('/\b(online|registered|reg|bound|working|enable|ready)\b/i', $line);

            if ($rx_power !== null && $rx_power < -5 && $rx_power > -38) {
                $status = 'online';
            } elseif ($is_explicit_offline && !$is_explicit_online) {
                $status = 'offline';
            } else {
                $status = 'online';
            }

            // 1. If MAC is present on line, register/update ONU record
            if ($mac) {
                $normIface = self::normalizeInterface($current_interface);
                $interfaceMap[$normIface] = $mac;

                if (!isset($onus[$mac])) {
                    $onus[$mac] = [
                        'mac'         => $mac,
                        'interface'   => $current_interface,
                        'status'      => $status,
                        'rx_power'    => $rx_power,
                        'tx_power'    => $tx_power,
                        'temperature' => $temp,
                        'distance'    => $distance,
                        'voltage'     => $voltage
                    ];
                } else {
                    if (!empty($current_interface) && (empty($onus[$mac]['interface']) || strpos($onus[$mac]['interface'], ':') === false)) {
                        $onus[$mac]['interface'] = $current_interface;
                    }
                    if ($rx_power !== null && $rx_power < 0 && $rx_power > -38) {
                        $onus[$mac]['rx_power'] = $rx_power;
                        $onus[$mac]['status']   = 'online';
                    } elseif ($rx_power !== null) {
                        $onus[$mac]['rx_power'] = $rx_power;
                    }

                    if ($distance !== null) $onus[$mac]['distance'] = $distance;
                    if ($tx_power !== null) $onus[$mac]['tx_power'] = $tx_power;
                    if ($temp !== null) $onus[$mac]['temperature'] = $temp;
                    if ($voltage !== null) $onus[$mac]['voltage'] = $voltage;

                    if ($is_explicit_online) {
                        $onus[$mac]['status'] = 'online';
                    } elseif ($is_explicit_offline && ($onus[$mac]['rx_power'] === null || $onus[$mac]['rx_power'] <= -38)) {
                        $onus[$mac]['status'] = 'offline';
                    }
                }
            }

            // 2. If line has Port & ONU ID index (e.g. "3  7  -18.45  2.15" or "0/3  7  -18.45") or interface without MAC
            $targetInterface = $extracted_interface;
            if (!$targetInterface && preg_match('/^\s*(\d+(?:\/\d+)?)\s+(\d+)\s+(-\d+(?:\.\d+)?|\d+m?|\d+\.\d+)/i', $line, $rowMatch)) {
                $portPart = $rowMatch[1];
                $onuIndex = $rowMatch[2];
                if (strpos($portPart, '/') === false) {
                    $targetInterface = 'epon0/' . $portPart . ':' . $onuIndex;
                } else {
                    $targetInterface = 'epon' . $portPart . ':' . $onuIndex;
                }
            }

            if ($targetInterface) {
                $normTarget = self::normalizeInterface($targetInterface);
                $targetMac = $interfaceMap[$normTarget] ?? null;

                if (!$targetMac) {
                    foreach ($onus as $m => $oData) {
                        if (self::normalizeInterface($oData['interface']) === $normTarget) {
                            $targetMac = $m;
                            break;
                        }
                    }
                }

                if ($targetMac && isset($onus[$targetMac])) {
                    if ($rx_power !== null) {
                        $onus[$targetMac]['rx_power'] = $rx_power;
                        if ($rx_power < -5 && $rx_power > -38) {
                            $onus[$targetMac]['status'] = 'online';
                        }
                    }
                    if ($distance !== null && $distance > 10) $onus[$targetMac]['distance'] = $distance;
                    if ($tx_power !== null) $onus[$targetMac]['tx_power'] = $tx_power;
                    if ($temp !== null) $onus[$targetMac]['temperature'] = $temp;
                    if ($voltage !== null) $onus[$targetMac]['voltage'] = $voltage;
                }
            }
        }

        return array_values($onus);
    }
}
