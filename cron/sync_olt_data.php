<?php
// cron/sync_olt_data.php
// PURPOSE: Background OLT sync to fetch ONU list, optical power, and distance automatically
// Schedule: Every 10 minutes: */10 * * * * php /path/to/cron/sync_olt_data.php

date_default_timezone_set('Asia/Dhaka');
set_time_limit(570); // Safety: force-kill if script hangs
$start_time = microtime(true);

require_once __DIR__ . '/cron_lock.php';
$_lock_fp = acquireCronLock('sync_olt_data.php');
if ($_lock_fp === false) { exit("sync_olt_data: already running.\n"); }

define('OLT_SYNC_CRON', true);

$project_root = realpath(__DIR__ . '/../');
if (file_exists($project_root . '/includes/db.php')) {
    require_once $project_root . '/includes/db.php';
}

if (!class_exists('Database')) {
    exit("Database class not loaded.\n");
}

$db = Database::getInstance();
$job_name = 'sync_olt_data';

echo "[" . date('Y-m-d H:i:s') . "] Starting Background OLT Auto-Sync\n";

try {
    $olts = $db->fetchAll("SELECT * FROM olts WHERE status = 'enabled'");
    if (empty($olts)) {
        echo "No enabled OLTs found.\n";
        exit;
    }

    $total_synced = 0;
    foreach ($olts as $olt) {
        $olt_id     = (int)$olt['id'];
        $company_id = (int)$olt['company_id'];
        $olt_name   = $olt['name'] ?? 'OLT';
        $olt_ip     = $olt['ip_address'] ?? '';

        echo "Syncing OLT: {$olt_name} ({$olt_ip})...\n";

        // Fast 1s socket pre-check to skip offline OLTs instantly
        $port = (int)($olt['telnet_port'] ?? $olt['snmp_port'] ?? $olt['port'] ?? 23);
        $fp = @fsockopen($olt_ip, $port, $errno, $errstr, 1);
        if (!$fp) {
            echo "  x OLT Offline/Unreachable ($olt_ip:$port)\n";
            continue;
        }
        fclose($fp);

        // Call unified OltClient library
        $result = \App\Libraries\OltClient::getRealOnuData($olt);

        if (!$result['success']) {
            echo "  x OLT Connection Error: " . ($result['error'] ?? 'Unreachable') . "\n";
            continue;
        }

        $discovered_macs = [];
        foreach ($discovered_onus as $d_onu) {
            $mac       = strtoupper(trim($d_onu['mac'] ?? ''));
            $iface     = $d_onu['interface'] ?? 'epon0/1:1';
            $status    = $d_onu['status'] ?? 'online';
            $rx_power  = $d_onu['rx_power'] ?? null;
            $tx_power  = $d_onu['tx_power'] ?? null;
            $temp      = $d_onu['temperature'] ?? null;
            $distance  = $d_onu['distance'] ?? null;
            $voltage   = $d_onu['voltage'] ?? null;

            if (empty($mac)) continue;
            $discovered_macs[] = $mac;

            $existing = $db->fetchOne("SELECT id, olt_rx_power, olt_tx_power, olt_temperature, olt_distance, olt_voltage FROM onu_links WHERE onu_mac = ?", [$mac]);
            if ($existing) {
                $final_rx   = ($rx_power !== null) ? $rx_power : $existing['olt_rx_power'];
                $final_tx   = ($tx_power !== null) ? $tx_power : $existing['olt_tx_power'];
                $final_temp = ($temp !== null)     ? $temp     : $existing['olt_temperature'];
                $final_dist = ($distance !== null) ? $distance : $existing['olt_distance'];
                $final_volt = ($voltage !== null)  ? $voltage  : $existing['olt_voltage'];

                $db->exec(
                    "UPDATE onu_links SET olt_id = ?, company_id = ?, onu_status = ?, onu_interface = ?, olt_rx_power = ?, olt_tx_power = ?, olt_temperature = ?, olt_distance = ?, olt_voltage = ?, updated_at = NOW() WHERE id = ?",
                    [$olt_id, $company_id, $status, $iface, $final_rx, $final_tx, $final_temp, $final_dist, $final_volt, $existing['id']]
                );
            } else {
                $db->exec(
                    "INSERT INTO onu_links (company_id, olt_id, onu_mac, onu_interface, onu_status, olt_rx_power, olt_tx_power, olt_temperature, olt_distance, olt_voltage) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$company_id, $olt_id, $mac, $iface, $status, $rx_power, $tx_power, $temp, $distance, $voltage]
                );
            }
        }

        if (!empty($discovered_macs)) {
            $placeholders = implode(',', array_fill(0, count($discovered_macs), '?'));
            $params = array_merge([$company_id, $olt_id], $discovered_macs);
            $db->exec("UPDATE onu_links SET onu_status = 'offline', updated_at = NOW() WHERE company_id = ? AND olt_id = ? AND onu_mac NOT IN ($placeholders)", $params);
        }

        $total_synced++;
    }

    $exec_time = round(microtime(true) - $start_time, 3);
    $message = "Successfully auto-synced $total_synced OLTs.";
    echo "$message\nExecution time: {$exec_time}s\n";

    $db->exec(
        "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'success', ?, ?, ?)",
        [$job_name, $message, $exec_time, date('Y-m-d H:i:s')]
    );

} catch (Exception $e) {
    $exec_time = round(microtime(true) - $start_time, 3);
    $error_msg = "Error during OLT background sync: " . $e->getMessage();
    echo "$error_msg\n";
    try {
        $db->exec(
            "INSERT INTO cron_job_logs (job_name, status, message, execution_time, run_at) VALUES (?, 'error', ?, ?, ?)",
            [$job_name, $error_msg, $exec_time, date('Y-m-d H:i:s')]
        );
    } catch (\Throwable $ex) {}
}
