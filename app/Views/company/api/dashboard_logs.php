<?php
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}
if (file_exists(ROOTPATH . 'includes/routeros_api.class.php')) {
    require_once ROOTPATH . 'includes/routeros_api.class.php';
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;
$router_id = $_SESSION['router_id'] ?? null;
session_write_close();

$type = $_GET['type'] ?? 'all';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

$logsCacheKey = 'company_dash_logs_' . $company_id . '_' . ($router_id ?: 0) . '_' . preg_replace('/[^a-z0-9_]/i', '', $type) . '_' . $limit;
if (function_exists('cache')) {
    try {
        $cachedLogs = cache()->get($logsCacheKey);
        if (!empty($cachedLogs)) {
            echo $cachedLogs;
            exit;
        }
    } catch (\Throwable $e) {}
}

$where = ["l.company_id = ?"];
$params = [$company_id];

if ($type === 'hotspot') {
    $where[] = "l.log_type = 'event'";
    $where[] = "(l.interface_name LIKE '%hotspot%' OR l.event_message LIKE '%hotspot%')";
} elseif ($type === 'pppoe') {
    $where[] = "l.log_type = 'event'";
    $where[] = "(l.interface_name LIKE '%pppoe%' OR l.event_message LIKE '%pppoe%')";
} else {
    $where[] = "l.log_type = 'event'";
}

$where_clause = implode(' AND ', $where);

try {
    $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ? AND status = 'enabled'", [$router_id, $company_id]);
    $processed_logs = [];

    if ($router && class_exists('RouterosAPI')) {
        $API = new RouterosAPI();
        if (isset($router['port'])) $API->port = $router['port'];
        
        if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
            $raw_logs = $API->comm("/log/print", [
                ".proplist" => "time,message",
                "?buffer" => "memory"
            ]);

            if (is_array($raw_logs)) {
                for ($i = count($raw_logs) - 1; $i >= 0; $i--) {
                    $msg = $raw_logs[$i]['message'] ?? '';
                    $msg_lower = strtolower($msg);
                    
                    $log_entry = [
                        'time' => $raw_logs[$i]['time'] ?? date('H:i:s'),
                        'user_ip' => '-',
                        'message' => $msg
                    ];

                    if (preg_match('/(\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3})/', $msg, $matches)) {
                        $log_entry['user_ip'] = $matches[1];
                    }
                    if (preg_match('/user\s+"?([^"\s]+)"?/', $msg, $matches)) {
                        $log_entry['user_ip'] = $matches[1] . ($log_entry['user_ip'] !== '-' ? " (".$log_entry['user_ip'].")" : "");
                    }

                    $match = false;
                    if ($type === 'hotspot' && strpos($msg_lower, 'hotspot') !== false) {
                        $match = true;
                    } elseif ($type === 'pppoe' && (strpos($msg_lower, 'pppoe') !== false || strpos($msg_lower, 'ppp') !== false)) {
                        $match = true;
                    } elseif ($type === 'all') {
                        $match = true;
                    }

                    if ($match) {
                        $processed_logs[] = $log_entry;
                    }
                    
                    if (count($processed_logs) >= $limit) break;
                }
            }
            $API->disconnect();
        }
    }

    if (empty($processed_logs)) {
        $query = "SELECT l.id, l.created_at, l.event_message, l.interface_name 
                  FROM logs l 
                  WHERE $where_clause 
                  ORDER BY l.created_at DESC 
                  LIMIT $limit";
        
        $logs = $db->fetchAll($query, $params);
        $processed_logs = array_map(function ($log) {
            $message = $log['event_message'] ?? '';
            $user_ip = '-';
            if (preg_match('/(\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3})/', $message, $matches)) {
                $user_ip = $matches[1];
            }
            $username = '-';
            if (preg_match('/user\s+"?([^"\s]+)"?\s+logged in/', $message, $matches)) {
                $username = $matches[1];
            } else if (preg_match('/<[a-z]+-([^>]+)>:/', $message, $matches)) {
                $username = $matches[1];
            } else if (preg_match('/user\s+"?([^"\s]+)"?/', $message, $matches)) {
                $username = $matches[1];
            }

            $display_user = $username !== '-' ? $username . ($user_ip !== '-' ? " ($user_ip)" : "") : $user_ip;

            return [
                'id' => $log['id'] ?? 0,
                'time' => date('H:i:s', strtotime($log['created_at'])),
                'user_ip' => $display_user,
                'message' => $message
            ];
        }, $logs);
    }

    $out = json_encode(['success' => true, 'data' => $processed_logs]);
    if (function_exists('cache')) {
        try { cache()->save($logsCacheKey, $out, 15); } catch (\Throwable $e) {}
    }
    echo $out;
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}