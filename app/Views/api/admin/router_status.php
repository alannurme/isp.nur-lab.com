<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$project_root = defined('ROOTPATH') ? ROOTPATH : realpath(FCPATH . '../') . '/';
if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists(__DIR__ . '/../../includes/db.php')) {
        require_once __DIR__ . '/../../includes/db.php';
    }
}
if (!class_exists('RouterosAPI')) {
    if (file_exists($project_root . 'includes/routeros_api.class.php')) {
        require_once $project_root . 'includes/routeros_api.class.php';
    } elseif (file_exists($project_root . 'includes/RouterosAPI.php')) {
        require_once $project_root . 'includes/RouterosAPI.php';
    } elseif (file_exists(__DIR__ . '/../../includes/routeros_api.class.php')) {
        require_once __DIR__ . '/../../includes/routeros_api.class.php';
    }
}
$db = Database::getInstance();

$companies = $db->fetchAll("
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
");

$results = [];
$check_queue = [];

foreach ($companies as $comp) {
    $is_online = false;
    if ($comp['router_count'] == 0) {
        $status_html = '<span style="color: var(--text-muted); font-size: 12px;"><i class="fas fa-times-circle"></i> No Router</span>';
    } else {
        // Check BOTH cache and persistent status
        $cache_online = ($comp['router_seconds_left'] !== null && $comp['router_seconds_left'] > -600);
        $db_online = ($comp['health_status'] === 'online');
        
        $is_online = $cache_online || $db_online;

        if ($is_online) {
             $status_html = '<span style="color: #10b981; font-weight: 600; font-size: 11px;"><i class="fas fa-signal"></i> Online</span>';
        } else {
            $last_seen = $comp['last_seen_at'] ? date('H:i', strtotime($comp['last_seen_at']) - 600) : 'Never';
            
            // Extract Error if available
            $error_text = "";
            if ($comp['cache_data']) {
                $cdata = json_decode($comp['cache_data'], true);
                if (isset($cdata['success']) && $cdata['success'] === false && isset($cdata['error'])) {
                    $error_text = $cdata['error'];
                }
            }
            if (!$error_text && !empty($comp['last_error'])) {
                $error_text = $comp['last_error'];
            }

            $status_html = '<span style="color: #ef4444; font-weight: 600; font-size: 11px;" title="' . htmlspecialchars($error_text) . '"><i class="fas fa-unlink"></i> Offline</span>';
            // Details are now only available via the Diagnostic button or tooltip
        }

            // If offline and has a router, flag it for an automatic check if it hasn't been checked recently
            // Actually, we'll let the frontend handle the "recently" part to keep the API stateless
            if ($comp['router_id']) {
                $check_queue[] = $comp['router_id'];
            }

        // Add manual refresh button
            if ($comp['router_id']) {
                $status_html .= ' <a href="javascript:void(0)" onclick="checkRouter(' . $comp['router_id'] . ', this)" title="Refresh Status" style="color: var(--primary); font-size: 10px; margin-left: 5px;"><i class="fas fa-sync-alt"></i></a>';
            }

        // Status icons and info are complete
    }

    $results[$comp['id']] = [
        'html' => $status_html,
        'is_online' => $is_online,
        'router_id' => $comp['router_id']
    ];
}

echo json_encode(['success' => true, 'statuses' => $results, 'check_queue' => $check_queue]);
?>