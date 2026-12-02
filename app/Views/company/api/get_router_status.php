<?php
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['company_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];

$routers = $db->fetchAll("
    SELECT r.id,
           r.name,
           r.status,
           r.health_status,
           r.last_error,
           rc.expires_at as last_seen_at,
           TIMESTAMPDIFF(SECOND, NOW(), rc.expires_at) as router_seconds_left
    FROM routers r
    LEFT JOIN router_cache rc ON r.id = rc.router_id AND rc.cache_key = 'system_status'
    WHERE r.company_id = ?
", [$company_id]);

$results = [];

foreach ($routers as $r) {
    if (($r['status'] ?? 'enabled') === 'disabled') {
        $status_html = '<span style="color: #64748b; font-size: 13px;"><i class="fas fa-ban"></i> Disabled</span>';
        $is_online = false;
    } else {
        $cache_online = ($r['router_seconds_left'] !== null && $r['router_seconds_left'] > -600);
        $db_online = (($r['health_status'] ?? 'offline') === 'online');
        
        $is_online = $cache_online || $db_online;
        
        if ($is_online) {
            $status_html = '<span style="color: #10b981; font-weight: 600; font-size: 13px;"><i class="fas fa-signal"></i> Online</span>';
        } else {
            $error_text = $r['last_error'] ?? "";
            
            $status_html = '<span style="color: #ef4444; font-weight: 600; font-size: 13px;" title="' . htmlspecialchars($error_text) . '"><i class="fas fa-unlink"></i> Offline</span>';
            if ($r['last_seen_at']) {
                $last_seen = date('H:i', strtotime($r['last_seen_at']) - 600);
                $status_html .= '<span style="display: block; font-size: 10px; color: #fca5a5;">Seen: ' . $last_seen . '</span>';
            }
        }
        
        $status_html .= ' <a href="javascript:void(0)" onclick="checkRouter(' . $r['id'] . ', this)" title="Refresh Status" style="color: var(--primary); font-size: 12px; margin-left: 8px;"><i class="fas fa-sync-alt"></i></a>';
    }
    
    $results[$r['id']] = [
        'html' => $status_html,
        'is_online' => $is_online
    ];
}

echo json_encode(['success' => true, 'statuses' => $results]);