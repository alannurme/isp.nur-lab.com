<?php

namespace App\Libraries;

use App\Libraries\Olt\BaseOltDriver;
use App\Libraries\Olt\EcomDriver;
use App\Libraries\Olt\VsolDriver;
use App\Libraries\Olt\BdcomDriver;
use App\Libraries\Olt\HuaweiDriver;
use App\Libraries\Olt\ZteDriver;
use App\Libraries\Olt\HsgqDriver;
use App\Libraries\Olt\CiscoDriver;
use App\Libraries\Olt\GenericDriver;

class OltClient
{
    /**
     * Ensure driver classes are required if autoloader is not active
     */
    private static function initDrivers()
    {
        $dir = __DIR__ . '/Olt';
        if (is_dir($dir)) {
            foreach (['BaseOltDriver.php', 'EcomDriver.php', 'VsolDriver.php', 'BdcomDriver.php', 'HuaweiDriver.php', 'ZteDriver.php', 'HsgqDriver.php', 'CiscoDriver.php', 'GenericDriver.php'] as $file) {
                $path = $dir . '/' . $file;
                if (file_exists($path)) {
                    require_once $path;
                }
            }
        }
    }

    /**
     * Get appropriate brand driver based on brand string
     * @param string $brand
     * @return string Class name of BaseOltDriver child
     */
    public static function getDriver(string $brand): string
    {
        self::initDrivers();
        $b = strtolower(trim($brand));
        if (strpos($b, 'ecom') !== false || strpos($b, 'cdata') !== false || strpos($b, 'c-data') !== false) {
            return EcomDriver::class;
        } elseif (strpos($b, 'vsol') !== false || strpos($b, 'v-sol') !== false) {
            return VsolDriver::class;
        } elseif (strpos($b, 'bdcom') !== false) {
            return BdcomDriver::class;
        } elseif (strpos($b, 'huawei') !== false) {
            return HuaweiDriver::class;
        } elseif (strpos($b, 'zte') !== false) {
            return ZteDriver::class;
        } elseif (strpos($b, 'hsgq') !== false) {
            return HsgqDriver::class;
        } elseif (strpos($b, 'cisco') !== false) {
            return CiscoDriver::class;
        }

        return GenericDriver::class;
    }

    /**
     * Connect to OLT device via Telnet/SNMP and fetch real ONUs, Optical Power & Distance.
     */
    public static function getRealOnuData($olt)
    {
        @set_time_limit(300);

        $ip        = trim($olt['ip_address'] ?? '');
        $port      = (int)($olt['port'] ?? 23);
        $username  = trim($olt['username'] ?? '');
        $password  = trim($olt['password'] ?? '');
        $protocol  = strtolower(trim($olt['protocol'] ?? 'telnet'));
        $brand     = strtolower(trim($olt['olt_brand'] ?? 'generic'));
        $community = trim($olt['snmp_community'] ?? 'public');

        if (empty($ip)) {
            return ['success' => false, 'error' => 'OLT IP address is missing.'];
        }

        // Fast socket reachability check to prevent PHP thread hanging
        $fpCheck = @fsockopen($ip, $port, $errno, $errstr, 3.5);
        if (!$fpCheck) {
            if ($port != 23) {
                $fp23 = @fsockopen($ip, 23, $eNo, $eStr, 2.5);
                if ($fp23) {
                    @fclose($fp23);
                    return self::fetchViaTelnet($ip, 23, $username, $password, $brand);
                }
            }
            return [
                'success' => false,
                'error'   => "Cannot connect to OLT at $ip:$port. Device is unreachable or offline."
            ];
        }
        @fclose($fpCheck);

        // Check if SNMP protocol or port 161 is configured
        if ($protocol === 'snmp' || $port === 161) {
            return self::fetchViaSnmp($ip, $community);
        }

        // Check if SSH protocol or port 22 is configured
        if ($protocol === 'ssh' || $port === 22) {
            return self::fetchViaSsh($ip, $port, $username, $password, $brand);
        }

        // Default: Telnet CLI Connection
        return self::fetchViaTelnet($ip, $port, $username, $password, $brand);
    }

    /**
     * Execute SSH Session on OLT Device
     */
    private static function fetchViaSsh($ip, $port, $username, $password, $brand, $timeout = 25)
    {
        $driverClass = self::getDriver($brand);
        $commands    = $driverClass::getCliCommands();
        $command_output = '';

        $orig_timeout = ini_get('default_socket_timeout');
        ini_set('default_socket_timeout', '4');

        // 1. Try native PHP ssh2 extension if available
        if (function_exists('ssh2_connect')) {
            try {
                $connection = @ssh2_connect($ip, $port);
                if ($connection && @ssh2_auth_password($connection, $username, $password)) {
                    $shell = @ssh2_shell($connection, 'vt102', null, 120, 40, SSH2_TERM_UNIT_CHARS);
                    if ($shell) {
                        stream_set_timeout($shell, 5);
                        stream_set_blocking($shell, true);

                        // Read initial banner/prompt
                        $initBuf = '';
                        $readStart = microtime(true);
                        while ((microtime(true) - $readStart) < 2.0) {
                            $b = @fread($shell, 4096);
                            if ($b !== false && strlen($b) > 0) {
                                $initBuf .= $b;
                                if (preg_match('/[#>$]/', $b)) break;
                            } else {
                                usleep(50000);
                            }
                        }
                        $command_output .= $initBuf;

                        // Send enable if needed
                        @fwrite($shell, "enable\r\n");
                        sleep(1);
                        @fwrite($shell, $password . "\r\n");
                        sleep(1);

                        foreach ($commands as $cmd) {
                            @fwrite($shell, $cmd . "\r\n");
                            $cmdStart = microtime(true);
                            while ((microtime(true) - $cmdStart) < 4.0) {
                                $buf = @fread($shell, 8192);
                                if ($buf !== false && strlen($buf) > 0) {
                                    $command_output .= $buf;
                                    if (preg_match('/[#>$]\s*$/', $buf)) {
                                        break;
                                    }
                                } else {
                                    usleep(30000);
                                }
                            }
                        }
                        @fclose($shell);
                    }
                }
            } catch (\Throwable $e) {}
        }

        // 2. Fallback to phpseclib SSH2 library
        if (empty(trim($command_output))) {
            $seclib_dir = defined('ROOTPATH') ? ROOTPATH . 'includes/phpseclib' : __DIR__ . '/../../includes/phpseclib';
            if (is_dir($seclib_dir)) {
                set_include_path(get_include_path() . PATH_SEPARATOR . $seclib_dir);
            }
            $seclib_path = $seclib_dir . '/Net/SSH2.php';
            if (file_exists($seclib_path)) {
                require_once $seclib_path;
            }

            if (class_exists('Net_SSH2')) {
                try {
                    $ssh = @new \Net_SSH2($ip, $port, 5);
                    if ($ssh && @$ssh->login($username, $password)) {
                        $ssh->setTimeout(4);
                        
                        // Execute shell commands using stream/write
                        $initPrompt = $ssh->read('/[#>$]/');
                        $command_output .= $initPrompt;

                        $ssh->write("enable\r\n");
                        $eResp = $ssh->read('/(Password:|[#>$])/i');
                        $command_output .= $eResp;

                        if (stripos($eResp, 'Password') !== false) {
                            $ssh->write($password . "\r\n");
                            $pResp = $ssh->read('/[#>$]/');
                            $command_output .= $pResp;
                        }

                        foreach ($commands as $cmd) {
                            $ssh->write($cmd . "\r\n");
                            $chunk = $ssh->read('/[#>$]/');
                            if ($chunk) {
                                $command_output .= $chunk;
                            }
                        }
                    }
                } catch (\Throwable $e) {}
            }
        }

        // Parse CLI output via selected Brand Driver
        $parsed_onus = $driverClass::parseCliOutput($command_output);

        if (!empty($parsed_onus) || !empty(trim($command_output))) {
            return [
                'success' => true,
                'onus'    => $parsed_onus,
                'raw'     => $command_output
            ];
        }

        // 3. Fallback to Telnet if SSH returned no response
        $telnetRes = self::fetchViaTelnet($ip, $port, $username, $password, $brand, $timeout);
        if ($telnetRes['success']) {
            return $telnetRes;
        }
        if ($port != 23) {
            $telnetRes23 = self::fetchViaTelnet($ip, 23, $username, $password, $brand, $timeout);
            if ($telnetRes23['success']) {
                return $telnetRes23;
            }
        }

        ini_set('default_socket_timeout', (string)$orig_timeout);

        return [
            'success' => !empty(trim($command_output)),
            'onus'    => $parsed_onus,
            'error'   => empty(trim($command_output)) ? "No response received from OLT CLI commands on $ip:$port. Check if SSH/Telnet username & password are correct or if device is in enable mode." : null,
            'raw'     => !empty(trim($command_output)) ? $command_output : ($telnetRes['raw'] ?? '')
        ];
    }

    /**
     * Execute Telnet CLI Session on OLT Device
     */
    private static function fetchViaTelnet($ip, $port, $username, $password, $brand, $timeout = 25)
    {
        $fp = @fsockopen($ip, $port, $errno, $errstr, $timeout);
        if (!$fp) {
            return [
                'success' => false, 
                'error'   => "Cannot connect to OLT Telnet server at $ip:$port ($errstr)"
            ];
        }

        stream_set_timeout($fp, $timeout);
        stream_set_blocking($fp, false);

        // Send initial newline to prompt server for login
        @fwrite($fp, "\r\n");
        usleep(100000);

        // Read initial Telnet banner & login prompt
        $output = self::readUntil($fp, ['Username:', 'User name:', 'login:', 'Login:', 'Account:', 'username:', 'User:', 'Password:', 'password:', 'passwd:'], 3.0, false);

        if (preg_match('/(Password|passwd|password)/i', $output)) {
            // Server skipped username and went straight to password prompt
            if (!empty($password)) {
                @fwrite($fp, $password . "\r\n");
                $output .= self::readUntil($fp, ['>', '#', ']'], 3.0, true);
            }
        } else {
            // Send Telnet Username
            if (!empty($username)) {
                @fwrite($fp, $username . "\r\n");
                $output .= self::readUntil($fp, ['Password:', 'password:', 'passwd:', '>', '#', ']'], 3.0, false);
            }

            // Send Telnet Password
            if (!empty($password) && (preg_match('/(Password|passwd|password)/i', $output) || (strpos($output, '#') === false && strpos($output, '>') === false))) {
                @fwrite($fp, $password . "\r\n");
                $output .= self::readUntil($fp, ['>', '#', ']'], 3.0, true);
            }
        }

        // Elevate mode
        @fwrite($fp, "enable\r\n");
        $enableResp = self::readUntil($fp, ['Password:', 'passwd:', '#', '>', ']'], 3.0, true);
        if (stripos($enableResp, 'Password:') !== false || stripos($enableResp, 'passwd:') !== false) {
            @fwrite($fp, $password . "\r\n");
            self::readUntil($fp, ['#', '>', ']'], 3.0, true);
        }

        // Disable screen pagination in Telnet CLI
        @fwrite($fp, "terminal length 0\r\n");
        self::readUntil($fp, ['#', '>', ']'], 0.5, true);
        @fwrite($fp, "screen-length 0 temporary\r\n");
        self::readUntil($fp, ['#', '>', ']'], 0.5, true);
        @fwrite($fp, "undo smart-paging\r\n");
        self::readUntil($fp, ['#', '>', ']'], 0.5, true);

        // Send OLT Telnet CLI commands for brand
        $driverClass    = self::getDriver($brand);
        $commands       = $driverClass::getCliCommands();
        $command_output = '';

        foreach ($commands as $cmd) {
            @fwrite($fp, $cmd . "\r\n");
            $chunk = self::readUntil($fp, ['#', '>', ']', '$'], 2.5, true);
            $command_output .= $chunk;
            if (stripos($chunk, 'More') !== false || stripos($chunk, 'Press') !== false) {
                @fwrite($fp, " ");
                $command_output .= self::readUntil($fp, ['#', '>', ']', '$'], 1.5, true);
            }
        }

        // Parse Telnet CLI response text for ONU details
        $parsed_onus = $driverClass::parseCliOutput($command_output);

        @fwrite($fp, "quit\r\n");
        @fclose($fp);

        return [
            'success' => true,
            'onus'    => $parsed_onus,
            'raw'     => $command_output
        ];
    }

    /**
     * Read from socket stream until one of the expected prompts appears or timeout occurs
     */
    private static function readUntil($fp, array $prompts, $timeoutSec = 4.0, $checkShellPrompt = true)
    {
        $buffer = '';
        $startTime = microtime(true);

        while (!feof($fp) && (microtime(true) - $startTime) < $timeoutSec) {
            $chunk = @fread($fp, 8192);
            if ($chunk === false || $chunk === '') {
                usleep(15000);
                continue;
            }
            $buffer .= $chunk;

            $cleanBuf = trim(preg_replace('/\s+/', ' ', $buffer));
            foreach ($prompts as $p) {
                if (stripos($buffer, $p) !== false || stripos($cleanBuf, $p) !== false) {
                    return $buffer;
                }
            }

            if ($checkShellPrompt && preg_match('/[#>$]\s*$/', $buffer)) {
                return $buffer;
            }
        }

        return $buffer;
    }

    /**
     * Fetch via SNMP if PHP snmp extension is enabled
     */
    private static function fetchViaSnmp($ip, $community)
    {
        if (!function_exists('snmp2_real_walk') && !function_exists('snmpwalk')) {
            return ['success' => false, 'error' => 'PHP SNMP extension is not enabled in php.ini.'];
        }

        $onus = [];
        try {
            // BDCOM / Standard EPON MAC OID: .1.3.6.1.4.1.3320.101.10.1.1.3
            $walk = @snmp2_real_walk($ip, $community, '.1.3.6.1.4.1.3320.101.10.1.1.3');
            if ($walk) {
                foreach ($walk as $oid => $val) {
                    $clean_mac = strtoupper(trim(str_replace(['Hex-STRING:', 'STRING:', '"', ' '], '', $val)));
                    if (strlen($clean_mac) === 12) {
                        $formatted_mac = implode(':', str_split($clean_mac, 2));
                        $onus[$formatted_mac] = [
                            'mac'        => $formatted_mac,
                            'status'     => 'online',
                            'interface'  => 'epon_0/1:' . (count($onus) + 1),
                            'rx_power'   => null,
                            'distance'   => null
                        ];
                    }
                }
            }

            // Optical Power OID: .1.3.6.1.4.1.3320.101.10.5.1.5
            $rx_walk = @snmp2_real_walk($ip, $community, '.1.3.6.1.4.1.3320.101.10.5.1.5');
            if ($rx_walk) {
                $i = 0;
                $keys = array_keys($onus);
                foreach ($rx_walk as $val) {
                    $raw_val = (int)preg_replace('/[^0-9-]/', '', $val);
                    if ($raw_val < 0 && isset($keys[$i])) {
                        $rx_dbm = $raw_val > -100 ? $raw_val : ($raw_val / 10.0);
                        $onus[$keys[$i]]['rx_power'] = (float)number_format($rx_dbm, 2);
                    }
                    $i++;
                }
            }
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'SNMP error: ' . $e->getMessage()];
        }

        return [
            'success' => true,
            'onus'    => array_values($onus)
        ];
    }

    /**
     * Backward-compatible parseCliOutput delegation to GenericDriver
     */
    public static function parseCliOutput($rawText)
    {
        return GenericDriver::parseCliOutput($rawText);
    }
}
