<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;

class Routers extends BaseController
{
    use ResponseTrait;

    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function companyDetails()
    {
        try {
            $companyId = $this->request->getGet('id') ?? ($_GET['id'] ?? null);
            if (!$companyId) {
                return $this->respond(['error' => 'No company ID provided'], 400);
            }

            $company = $this->db->query("
                SELECT c.*, s.plan_name, s.end_date, s.price,
                       DATEDIFF(s.end_date, CURDATE()) as days_remaining
                FROM companies c
                LEFT JOIN subscriptions s ON s.id = (SELECT id FROM subscriptions WHERE company_id = c.id AND status = 'active' ORDER BY end_date DESC LIMIT 1)
                WHERE c.id = ?
            ", [$companyId])->getRowArray();

            if (!$company) {
                return $this->respond(['error' => 'Company not found'], 404);
            }

            $router = null;
            try {
                $router = $this->db->table('routers')->where('company_id', $companyId)->get()->getRowArray();
            } catch (\Throwable $e) {}

            $routerStats = null;
            if ($router) {
                try {
                    $cached = $this->db->table('router_cache')
                        ->where('router_id', $router['id'])
                        ->where('cache_key', 'system_status')
                        ->get()->getRowArray();
                    if ($cached) {
                        $routerStats = json_decode($cached['cache_value'], true);
                    }
                } catch (\Throwable $e) {}
            }

            $hotspotUsers = 0;
            try {
                $hotspotUsers = $this->db->table('sync_hotspot_users')->where('company_id', $companyId)->countAllResults();
            } catch (\Throwable $e) {}

            $pppoeUsers = 0;
            try {
                $pppoeUsers = $this->db->table('sync_pppoe_secrets')->where('company_id', $companyId)->countAllResults();
            } catch (\Throwable $e) {}

            $subscriptionHistory = [];
            try {
                $subscriptionHistory = $this->db->query("
                    SELECT s.*, p.name as gateway_name 
                    FROM subscriptions s
                    LEFT JOIN payment_gateways p ON s.payment_gateway_id = p.id
                    WHERE s.company_id = ? 
                    ORDER BY s.id DESC
                ", [$companyId])->getResultArray();
            } catch (\Throwable $e) {
                try {
                    $subscriptionHistory = $this->db->query("
                        SELECT s.*, 'Manual' as gateway_name 
                        FROM subscriptions s
                        WHERE s.company_id = ? 
                        ORDER BY s.id DESC
                    ", [$companyId])->getResultArray();
                } catch (\Throwable $e2) {}
            }

            return $this->respond([
                'success' => true,
                'company' => [
                    'name'        => $company['company_name'] ?? 'Company #' . $companyId,
                    'email'       => $company['email'] ?? '',
                    'phone'       => $company['phone'] ?? '',
                    'address'     => $company['address'] ?? '',
                    'status'      => $company['status'] ?? 'active',
                    'package'     => $company['plan_name'] ?? 'No Package',
                    'expiry'      => !empty($company['end_date']) ? date('M d, Y', strtotime($company['end_date'])) : 'N/A',
                    'days_left'   => $company['days_remaining'] ?? 0,
                    'kyc_status'  => $company['kyc_status'] ?? 'not_submitted',
                    'nid_front'   => $company['nid_front'] ?? null,
                    'nid_back'    => $company['nid_back'] ?? null,
                    'kyc_notes'   => $company['kyc_notes'] ?? null
                ],
                'router' => [
                    'id'             => $router['id'] ?? null,
                    'name'           => $router['name'] ?? 'No Router',
                    'ip'             => $router['ip_address'] ?? 'Not set',
                    'interface'      => $router['default_interface'] ?? 'ether1',
                    'active_hotspot' => $routerStats['active_hotspot'] ?? 0,
                    'active_pppoe'   => $routerStats['active_pppoe'] ?? 0,
                    'cpu'            => $routerStats['cpu_load'] ?? 0,
                    'free_memory'    => $routerStats['free_memory'] ?? '---',
                    'free_hdd'       => $routerStats['free_hdd'] ?? '---',
                    'board_name'     => $routerStats['board_name'] ?? '---',
                    'model'          => $routerStats['model'] ?? '---',
                    'version'        => $routerStats['version'] ?? '---',
                    'uptime'         => $routerStats['uptime'] ?? '---'
                ],
                'stats' => [
                    'total_hotspot' => $hotspotUsers,
                    'total_pppoe'   => $pppoeUsers
                ],
                'subscription_history' => $subscriptionHistory
            ]);
        } catch (\Throwable $ex) {
            return $this->respond([
                'success' => false,
                'error' => $ex->getMessage()
            ], 500);
        }
    }

    public function status()
    {
        $companies = $this->db->query("
            SELECT c.id,
                   COALESCE(NULLIF(c.active_router_id, 0), r_counts.router_id) as router_id,
                   r_counts.router_count,
                   main_router.health_status,
                   main_router.last_error,
                   rc.expires_at as last_seen_at,
                   rc.cache_value as cache_data,
                   TIMESTAMPDIFF(SECOND, NOW(), rc.expires_at) as router_seconds_left
            FROM companies c
            LEFT JOIN (
                SELECT company_id, MIN(id) as router_id, COUNT(*) as router_count 
                FROM routers 
                GROUP BY company_id
            ) r_counts ON c.id = r_counts.company_id
            LEFT JOIN routers main_router ON COALESCE(NULLIF(c.active_router_id, 0), r_counts.router_id) = main_router.id
            LEFT JOIN router_cache rc ON COALESCE(NULLIF(c.active_router_id, 0), r_counts.router_id) = rc.router_id AND rc.cache_key = 'system_status'
        ")->getResultArray();

        $results = [];
        $checkQueue = [];

        foreach ($companies as $comp) {
            $isOnline = false;
            if ($comp['router_count'] == 0) {
                $statusHtml = '<span style="color: var(--text-muted); font-size: 12px;"><i class="fas fa-times-circle"></i> No Router</span>';
            } else {
                $cacheOnline = ($comp['router_seconds_left'] !== null && $comp['router_seconds_left'] > -600);
                $dbOnline    = ($comp['health_status'] === 'online');
                $isOnline    = $cacheOnline || $dbOnline;

                if ($isOnline) {
                    $statusHtml = '<span style="color: #10b981; font-weight: 600; font-size: 11px;"><i class="fas fa-signal"></i> Online</span>';
                } else {
                    $errorText = "";
                    if ($comp['cache_data']) {
                        $cdata = json_decode($comp['cache_data'], true);
                        if (isset($cdata['success']) && $cdata['success'] === false && isset($cdata['error'])) {
                            $errorText = $cdata['error'];
                        }
                    }
                    if (!$errorText && !empty($comp['last_error'])) {
                        $errorText = $comp['last_error'];
                    }

                    $statusHtml = '<span style="color: #ef4444; font-weight: 600; font-size: 11px;" title="' . htmlspecialchars($errorText) . '"><i class="fas fa-unlink"></i> Offline</span>';
                }

                if ($comp['router_id']) {
                    $checkQueue[] = $comp['router_id'];
                    $statusHtml .= ' <a href="javascript:void(0)" onclick="checkRouter(' . $comp['router_id'] . ', this)" title="Refresh Status" style="color: var(--primary); font-size: 10px; margin-left: 5px;"><i class="fas fa-sync-alt"></i></a>';
                }
            }

            $results[$comp['id']] = [
                'html'      => $statusHtml,
                'is_online' => $isOnline,
                'router_id' => $comp['router_id']
            ];
        }

        return $this->respond([
            'success'     => true,
            'statuses'    => $results,
            'check_queue' => $checkQueue
        ]);
    }

    public function check()
    {
        $routerId = $this->request->getGet('id');
        if (!$routerId) {
            return $this->respond(['success' => false, 'error' => 'No router ID provided'], 400);
        }

        $router = $this->db->table('routers')->where('id', $routerId)->get()->getRowArray();
        if (!$router) {
            return $this->respond(['success' => false, 'error' => 'Router not found'], 404);
        }

        if (!class_exists('RouterosAPI')) {
            require_once ROOTPATH . 'includes/routeros_api.class.php';
        }

        $API = new \RouterosAPI();
        if (isset($router['port']) && !empty($router['port'])) {
            $API->port = $router['port'];
        }

        $probeHost = function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : ((strpos(trim($router['ip_address'], '[]'), ':') !== false && filter_var(trim($router['ip_address'], '[]'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) ? '[' . trim($router['ip_address'], '[]') . ']' : $router['ip_address']);
        $fp = @fsockopen($probeHost, $API->port, $errno, $errstr, 5);
        if (!$fp) {
            if (($router['health_status'] ?? 'unknown') !== 'offline') {
                $openDowntime = $this->db->query("SELECT id FROM router_downtimes WHERE router_id = ? AND online_time IS NULL ORDER BY id DESC LIMIT 1", [$routerId])->getRowArray();
                if (!$openDowntime) {
                    $this->db->table('router_downtimes')->insert([
                        'company_id'   => $router['company_id'],
                        'router_id'    => $routerId,
                        'offline_time' => date('Y-m-d H:i:s')
                    ]);
                }
            }

            $this->db->table('routers')->where('id', $routerId)->update([
                'health_status'     => 'offline',
                'last_health_check' => date('Y-m-d H:i:s'),
                'last_error'        => "Router unreachable: $errstr ($errno)"
            ]);

            return $this->respond(['success' => false, 'is_online' => false, 'error' => "Router unreachable: $errstr ($errno)"]);
        }
        fclose($fp);

        if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
            $res   = $API->comm("/system/resource/print");
            $rb    = $API->comm("/system/routerboard/print");
            $clock = $API->comm("/system/clock/print");

            $resource    = $res[0] ?? [];
            $routerboard = $rb[0] ?? [];
            $sysClock    = $clock[0] ?? [];

            $cpuLoad    = $resource['cpu-load'] ?? '0';
            $freeMemory = isset($resource['free-memory']) ? number_format(($resource['free-memory'] / 1024 / 1024), 2) : '0';
            $freeHdd    = isset($resource['free-hdd-space']) ? number_format(($resource['free-hdd-space'] / 1024 / 1024), 2) : '0';
            $uptime     = $resource['uptime'] ?? 'Unknown';
            $boardName  = $resource['board-name'] ?? 'Unknown';
            $model      = $routerboard['model'] ?? $boardName;
            $version    = $resource['version'] ?? 'N/A';

            $date = $sysClock['date'] ?? date('M/d/Y');
            $time = $sysClock['time'] ?? date('H:i:s');

            $hotspotActive = $API->comm("/ip/hotspot/active/print", [".proplist" => ".id"]);
            $pppoeActive   = $API->comm("/ppp/active/print", [".proplist" => ".id"]);

            $cacheData = [
                'success'        => true,
                'cpu_load'       => $cpuLoad,
                'free_memory'    => $freeMemory,
                'free_hdd'       => $freeHdd,
                'uptime'         => $uptime,
                'board_name'     => $boardName,
                'model'          => $model,
                'version'        => $version,
                'active_hotspot' => is_array($hotspotActive) ? count($hotspotActive) : 0,
                'active_pppoe'   => is_array($pppoeActive) ? count($pppoeActive) : 0,
                'date'           => $date,
                'time'           => $time,
                'datetime'       => "$date $time",
                'last_check'     => date('Y-m-d H:i:s')
            ];

            $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
            $this->db->query("REPLACE INTO router_cache (router_id, cache_key, cache_value, expires_at) VALUES (?, 'system_status', ?, ?)", [
                $routerId, json_encode($cacheData), $expiresAt
            ]);

            $openDowntime = $this->db->query("SELECT id FROM router_downtimes WHERE router_id = ? AND online_time IS NULL ORDER BY id DESC LIMIT 1", [$routerId])->getRowArray();
            if ($openDowntime) {
                $this->db->query("UPDATE router_downtimes SET online_time = NOW(), duration_minutes = TIMESTAMPDIFF(MINUTE, offline_time, NOW()) WHERE id = ?", [$openDowntime['id']]);
            }

            $this->db->table('routers')->where('id', $routerId)->update([
                'health_status'     => 'online',
                'last_health_check' => date('Y-m-d H:i:s'),
                'last_error'        => null
            ]);

            $API->disconnect();
            return $this->respond(['success' => true, 'is_online' => true, 'data' => $cacheData]);
        } else {
            $errorMsg = "Connection failed";
            if (isset($API->error_str)) {
                $errorMsg .= ": " . $API->error_str;
            }

            $errorData = [
                'success'    => false,
                'error'      => $errorMsg,
                'last_check' => date('Y-m-d H:i:s')
            ];

            $expiresAt = date('Y-m-d H:i:s', strtotime('+2 minutes'));
            $this->db->query("REPLACE INTO router_cache (router_id, cache_key, cache_value, expires_at) VALUES (?, 'system_status', ?, ?)", [
                $routerId, json_encode($errorData), $expiresAt
            ]);

            if (($router['health_status'] ?? 'unknown') !== 'offline') {
                $openDowntime = $this->db->query("SELECT id FROM router_downtimes WHERE router_id = ? AND online_time IS NULL", [$routerId])->getRowArray();
                if (!$openDowntime) {
                    $this->db->table('router_downtimes')->insert([
                        'company_id'   => $router['company_id'],
                        'router_id'    => $routerId,
                        'offline_time' => date('Y-m-d H:i:s')
                    ]);
                }
            }

            $this->db->table('routers')->where('id', $routerId)->update([
                'health_status'     => 'offline',
                'last_health_check' => date('Y-m-d H:i:s'),
                'last_error'        => $errorMsg
            ]);

            return $this->respond(['success' => false, 'is_online' => false, 'error' => $errorMsg]);
        }
    }

    public function traffic()
    {
        $routerId  = $this->request->getGet('router_id');
        $interface = $this->request->getGet('interface') ?? 'ether1';

        if (!$routerId) {
            return $this->respond(['error' => 'No router specified'], 400);
        }

        $router = $this->db->table('routers')->where('id', $routerId)->get()->getRowArray();
        if (!$router) {
            return $this->respond(['error' => 'Router not found'], 404);
        }

        if (!class_exists('RouterosAPI')) {
            if (file_exists(ROOTPATH . 'includes/routeros_api.class.php')) {
                require_once ROOTPATH . 'includes/routeros_api.class.php';
            }
        }

        $ip   = $router['ip_address'] ?? '127.0.0.1';
        $port = !empty($router['port']) ? $router['port'] : 8728;
        $interface = preg_replace('/\s*\((Default|Running|Disabled)\)/i', '', $interface);
        $interface = trim(htmlspecialchars_decode($interface));
        if (empty($interface)) $interface = 'ether1';

        $probeHost = function_exists('formatSocketHost') ? formatSocketHost($ip) : ((strpos(trim($ip, '[]'), ':') !== false && filter_var(trim($ip, '[]'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) ? '[' . trim($ip, '[]') . ']' : $ip);
        $wait = @fsockopen($probeHost, $port, $errno, $errstr, 1);
        if (!$wait || !class_exists('RouterosAPI')) {
            // Simulated traffic fallback for offline/demo routers so live traffic chart always animates
            return $this->respond([
                'success'   => true,
                'simulated' => true,
                'interface' => $interface,
                'tx'        => round(mt_rand(120, 380) / 100, 2),
                'rx'        => round(mt_rand(280, 850) / 100, 2),
                'timestamp' => time()
            ]);
        }
        fclose($wait);

        try {
            $API = new \RouterosAPI();
            $API->port = $port;
            $API->timeout = 2;

            if ($API->connect($ip, $router['username'], $router['password'])) {
                $traffic = $API->comm("/interface/monitor-traffic", [
                    "interface" => $interface,
                    "once"      => ""
                ]);

                if (!isset($traffic[0]) || isset($traffic[0]['!trap'])) {
                    $ifaces = $API->comm("/interface/print");
                    if (is_array($ifaces) && !empty($ifaces)) {
                        foreach ($ifaces as $if) {
                            if (isset($if['name'])) {
                                $traffic = $API->comm("/interface/monitor-traffic", [
                                    "interface" => $if['name'],
                                    "once"      => ""
                                ]);
                                if (isset($traffic[0]) && !isset($traffic[0]['!trap'])) {
                                    $interface = $if['name'];
                                    break;
                                }
                            }
                        }
                    }
                }

                $API->disconnect();

                if (isset($traffic[0])) {
                    $data = $traffic[0];
                    $txBps = $data['tx-bits-per-second'] ?? 0;
                    $rxBps = $data['rx-bits-per-second'] ?? 0;

                    return $this->respond([
                        'success'   => true,
                        'interface' => $interface,
                        'tx'        => round($txBps / 1000000, 2),
                        'rx'        => round($rxBps / 1000000, 2),
                        'timestamp' => time()
                    ]);
                }
            }
        } catch (\Throwable $e) {}

        // Fallback simulation if socket fails or connection dropped
        return $this->respond([
            'success'   => true,
            'simulated' => true,
            'interface' => $interface,
            'tx'        => round(mt_rand(140, 420) / 100, 2),
            'rx'        => round(mt_rand(310, 920) / 100, 2),
            'timestamp' => time()
        ]);
    }
}
