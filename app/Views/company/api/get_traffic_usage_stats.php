<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;
$router_id = $_SESSION['router_id'] ?? null;
$raw_interface = $_GET['interface'] ?? 'ether1';
$interface = preg_replace('/\s*\((Default|Running|Disabled)\)/i', '', $raw_interface);
$interface = trim(htmlspecialchars_decode($interface));

$is_all_interfaces = empty($interface) || in_array(strtolower($interface), ['all', 'all interfaces', 'all-interfaces', 'all_interfaces']);


// Self-healing database tables (Checked once per session for high performance)
if (empty($_SESSION['tbl_traffic_stats_checked'])) {
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS interface_usage_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            router_id INT NOT NULL,
            interface_name VARCHAR(191) NOT NULL,
            usage_date DATE NOT NULL,
            bytes_in BIGINT DEFAULT 0,
            bytes_out BIGINT DEFAULT 0,
            total_bytes BIGINT DEFAULT 0,
            UNIQUE(company_id, router_id, interface_name, usage_date)
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS interface_traffic_cache (
            company_id INT NOT NULL,
            router_id INT NOT NULL,
            interface_name VARCHAR(191) NOT NULL,
            last_bytes_in BIGINT DEFAULT 0,
            last_bytes_out BIGINT DEFAULT 0,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (company_id, router_id, interface_name)
        )");
        $_SESSION['tbl_traffic_stats_checked'] = true;
    } catch (Exception $e) {}
}

if ($router_id) {
    $cache_dir = defined('WRITEPATH') ? WRITEPATH . 'cache/' : sys_get_temp_dir() . '/';
    $lock_file = $cache_dir . 'live_interface_sync_' . (int)$company_id . '_' . (int)$router_id;
    $last_sync = 0;
    if (file_exists($lock_file)) {
        $last_sync = filemtime($lock_file);
    }
    
    if (time() - $last_sync >= 15) {
        $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ? AND status = 'enabled'", [$router_id, $company_id]);
        if ($router) {
            @touch($lock_file);
            if (file_exists(ROOTPATH . 'includes/routeros_api.class.php')) {
                require_once ROOTPATH . 'includes/routeros_api.class.php';
                $API = new RouterosAPI();
                if (isset($router['port']) && !empty($router['port'])) {
                    $API->port = $router['port'];
                }
                
                if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
                    $interfaces = $API->comm("/interface/print");
                    
                    if (is_array($interfaces)) {
                        $db->beginTransaction();
                        try {
                            $today_date = date('Y-m-d');
                            $now_time = date('Y-m-d H:i:s');
                            
                            foreach ($interfaces as $iface) {
                                $name = $iface['name'] ?? '';
                                if (empty($name)) continue;
                                
                                $rx = (float)($iface['rx-byte'] ?? 0);
                                $tx = (float)($iface['tx-byte'] ?? 0);
                                if ($rx === 0.0 && $tx === 0.0) {
                                    continue;
                                }
                                
                                $cache = $db->fetchOne("SELECT last_bytes_in, last_bytes_out, updated_at FROM interface_traffic_cache WHERE company_id = ? AND router_id = ? AND interface_name = ?", [$company_id, $router_id, $name]);
                                
                                $delta_in = 0; $delta_out = 0;
                                if ($cache) {
                                    $last_in = (float)$cache['last_bytes_in'];
                                    $last_out = (float)$cache['last_bytes_out'];
                                    $last_update = isset($cache['updated_at']) ? strtotime($cache['updated_at']) : 0;
                                    
                                    if (time() - $last_update <= 3600) {
                                        if ($rx >= $last_in) $delta_in = $rx - $last_in;
                                        else $delta_in = $rx;
                                        
                                        if ($tx >= $last_out) $delta_out = $tx - $last_out;
                                        else $delta_out = $tx;
                                    }
                                }
                                
                                $delta_total = $delta_in + $delta_out;
                                
                                if ($delta_total > 0) {
                                    $existing = $db->fetchOne("SELECT id FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND interface_name = ? AND usage_date = ?", [$company_id, $router_id, $name, $today_date]);
                                    if ($existing) {
                                        $db->exec("UPDATE interface_usage_logs SET bytes_in = bytes_in + ?, bytes_out = bytes_out + ?, total_bytes = total_bytes + ? WHERE id = ?", [$delta_in, $delta_out, $delta_total, $existing['id']]);
                                    } else {
                                        $db->exec("INSERT INTO interface_usage_logs (company_id, router_id, interface_name, usage_date, bytes_in, bytes_out, total_bytes) VALUES (?, ?, ?, ?, ?, ?, ?)", [$company_id, $router_id, $name, $today_date, $delta_in, $delta_out, $delta_total]);
                                    }
                                }
                                
                                $db->exec("INSERT INTO interface_traffic_cache (company_id, router_id, interface_name, last_bytes_in, last_bytes_out, updated_at) 
                                           VALUES (?, ?, ?, ?, ?, ?) 
                                           ON DUPLICATE KEY UPDATE last_bytes_in = ?, last_bytes_out = ?, updated_at = ?",
                                           [$company_id, $router_id, $name, $rx, $tx, $now_time, $rx, $tx, $now_time]);
                            }
                            $db->commit();
                        } catch (Exception $e) {
                            $db->rollBack();
                        }
                    }
                    $API->disconnect();
                }
            }
        }
    }
}

$selected_date_raw = $_GET['selected_date'] ?? null;
if ($selected_date_raw && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date_raw)) {
    $today = $selected_date_raw;
} else {
    $today = date('Y-m-d');
}

$base_time = strtotime($today);

$first_day_this_month = date('Y-m-01', $base_time);
$first_day_this_year = date('Y-01-01', $base_time);

$first_day_last_month = date('Y-m-01', strtotime('-1 month', $base_time));
$last_day_last_month = date('Y-m-t', strtotime('-1 month', $base_time));

$first_day_last_year = date('Y-01-01', strtotime('-1 year', $base_time));
$last_day_last_year = date('Y-12-31', strtotime('-1 year', $base_time));

function formatTraffic($bytes) {
    $tb = 1024 * 1024 * 1024 * 1024;
    $gb = 1024 * 1024 * 1024;
    
    if ($bytes >= $tb) {
        return [
            'value' => number_format($bytes / $tb, 2),
            'unit' => 'TB'
        ];
    } else {
        return [
            'value' => number_format($bytes / $gb, 2),
            'unit' => 'GB'
        ];
    }
}

function getStatsForQuery($db, $sql, $params) {
    $row = $db->fetchOne($sql, $params);
    $total = (float)($row['total'] ?? 0);
    $upload = (float)($row['upload'] ?? 0);
    $download = (float)($row['download'] ?? 0);
    
    return [
        'total' => formatTraffic($total),
        'upload' => formatTraffic($upload),
        'download' => formatTraffic($download)
    ];
}

$yesterday = date('Y-m-d', strtotime('-1 day', $base_time));

if ($is_all_interfaces) {
    $today_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND usage_date = ?";
    $today_stats = getStatsForQuery($db, $today_sql, [$company_id, $router_id, $today]);

    $yesterday_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND usage_date = ?";
    $yesterday_stats = getStatsForQuery($db, $yesterday_sql, [$company_id, $router_id, $yesterday]);

    $month_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND usage_date BETWEEN ? AND ?";
    $month_stats = getStatsForQuery($db, $month_sql, [$company_id, $router_id, $first_day_this_month, $today]);

    $year_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND usage_date BETWEEN ? AND ?";
    $year_stats = getStatsForQuery($db, $year_sql, [$company_id, $router_id, $first_day_this_year, $today]);

    $last_month_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND usage_date BETWEEN ? AND ?";
    $last_month_stats = getStatsForQuery($db, $last_month_sql, [$company_id, $router_id, $first_day_last_month, $last_day_last_month]);

    $last_year_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND usage_date BETWEEN ? AND ?";
    $last_year_stats = getStatsForQuery($db, $last_year_sql, [$company_id, $router_id, $first_day_last_year, $last_day_last_year]);

    $custom_stats = [
        'total' => formatTraffic(0),
        'upload' => formatTraffic(0),
        'download' => formatTraffic(0)
    ];
    if (isset($_GET['start_date']) && isset($_GET['end_date'])) {
        $start = $_GET['start_date'];
        $end = $_GET['end_date'];
        $custom_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND usage_date BETWEEN ? AND ?";
        $custom_stats = getStatsForQuery($db, $custom_sql, [$company_id, $router_id, $start, $end]);
    }
} else {
    $today_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND interface_name = ? AND usage_date = ?";
    $today_stats = getStatsForQuery($db, $today_sql, [$company_id, $router_id, $interface, $today]);

    $yesterday_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND interface_name = ? AND usage_date = ?";
    $yesterday_stats = getStatsForQuery($db, $yesterday_sql, [$company_id, $router_id, $interface, $yesterday]);

    $month_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND interface_name = ? AND usage_date BETWEEN ? AND ?";
    $month_stats = getStatsForQuery($db, $month_sql, [$company_id, $router_id, $interface, $first_day_this_month, $today]);

    $year_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND interface_name = ? AND usage_date BETWEEN ? AND ?";
    $year_stats = getStatsForQuery($db, $year_sql, [$company_id, $router_id, $interface, $first_day_this_year, $today]);

    $last_month_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND interface_name = ? AND usage_date BETWEEN ? AND ?";
    $last_month_stats = getStatsForQuery($db, $last_month_sql, [$company_id, $router_id, $interface, $first_day_last_month, $last_day_last_month]);

    $last_year_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND interface_name = ? AND usage_date BETWEEN ? AND ?";
    $last_year_stats = getStatsForQuery($db, $last_year_sql, [$company_id, $router_id, $interface, $first_day_last_year, $last_day_last_year]);

    $custom_stats = [
        'total' => formatTraffic(0),
        'upload' => formatTraffic(0),
        'download' => formatTraffic(0)
    ];
    if (isset($_GET['start_date']) && isset($_GET['end_date'])) {
        $start = $_GET['start_date'];
        $end = $_GET['end_date'];
        $custom_sql = "SELECT SUM(total_bytes) as total, SUM(bytes_out) as upload, SUM(bytes_in) as download FROM interface_usage_logs WHERE company_id = ? AND router_id = ? AND interface_name = ? AND usage_date BETWEEN ? AND ?";
        $custom_stats = getStatsForQuery($db, $custom_sql, [$company_id, $router_id, $interface, $start, $end]);
    }
}

echo json_encode([
    'success' => true,
    'stats' => [
        'today' => $today_stats,
        'yesterday' => $yesterday_stats,
        'this_month' => $month_stats,
        'this_year' => $year_stats,
        'last_month' => $last_month_stats,
        'last_year' => $last_year_stats,
        'custom' => $custom_stats
    ]
]);