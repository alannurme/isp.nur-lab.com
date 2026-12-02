<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
header('Content-Type: application/json');

if (empty($_SESSION['admin_logged_in'])) {
    echo json_encode(['error' => 'Unauthorized access. Super admin required.']);
    exit;
}

if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
$db = Database::getInstance();

$company_id = $_GET['id'] ?? null;
if (!$company_id) {
    echo json_encode(['error' => 'No company ID provided']);
    exit;
}

// Fetch Company & Subscription
$company = $db->fetchOne("
    SELECT c.*, s.plan_name, s.end_date, s.price,
           DATEDIFF(s.end_date, CURDATE()) as days_remaining
    FROM companies c
    LEFT JOIN subscriptions s ON s.id = (SELECT id FROM subscriptions WHERE company_id = c.id AND status = 'active' ORDER BY end_date DESC LIMIT 1)
    WHERE c.id = ?
", [$company_id]);

if (!$company) {
    echo json_encode(['error' => 'Company not found']);
    exit;
}

// Fetch Router Details
$router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? LIMIT 1", [$company_id]);
$router_stats = null;

if ($router) {
    $cache_key = 'system_status';
    $cached = $db->fetchOne("SELECT * FROM router_cache WHERE router_id = ? AND cache_key = ?", [$router['id'], $cache_key]);
    if ($cached) {
        $router_stats = json_decode($cached['cache_value'], true);
    }
}

// Fetch Counts (Local DB) - Using sync tables for better accuracy
$hotspot_users = $db->fetchOne("SELECT COUNT(*) as count FROM sync_hotspot_users WHERE company_id = ?", [$company_id]);
$pppoe_users = $db->fetchOne("SELECT COUNT(*) as count FROM sync_pppoe_secrets WHERE company_id = ?", [$company_id]);

// Fetch Subscription History
$subscription_history = $db->fetchAll("
    SELECT s.*, p.name as gateway_name 
    FROM subscriptions s
    LEFT JOIN payment_gateways p ON s.payment_gateway_id = p.id
    WHERE s.company_id = ? 
    ORDER BY s.id DESC
", [$company_id]);

$res_data = [
    'success' => true,
    'company' => [
        'name' => $company['company_name'],
        'email' => $company['email'],
        'phone' => $company['phone'],
        'address' => $company['address'],
        'status' => $company['status'],
        'package' => $company['plan_name'] ?? 'No Package',
        'expiry' => $company['end_date'] ? date('M d, Y', strtotime($company['end_date'])) : 'N/A',
        'days_left' => $company['days_remaining'] ?? 0,
        'kyc_status' => $company['kyc_status'] ?? 'not_submitted',
        'nid_front' => $company['nid_front'] ?? null,
        'nid_back' => $company['nid_back'] ?? null,
        'kyc_notes' => $company['kyc_notes'] ?? null
    ],
    'router' => [
        'id' => $router['id'] ?? null,
        'name' => $router['name'] ?? 'No Router',
        'ip' => $router['ip_address'] ?? 'Not set',
        'interface' => $router['default_interface'] ?? 'ether1',
        'active_hotspot' => $router_stats['active_hotspot'] ?? 0,
        'active_pppoe' => $router_stats['active_pppoe'] ?? 0,
        'cpu' => $router_stats['cpu_load'] ?? 0,
        'free_memory' => $router_stats['free_memory'] ?? '---',
        'free_hdd' => $router_stats['free_hdd'] ?? '---',
        'board_name' => $router_stats['board_name'] ?? '---',
        'model' => $router_stats['model'] ?? '---',
        'version' => $router_stats['version'] ?? '---',
        'uptime' => $router_stats['uptime'] ?? '---'
    ],
    'stats' => [
        'total_hotspot' => $hotspot_users['count'] ?? 0,
        'total_pppoe' => $pppoe_users['count'] ?? 0
    ],
    'subscription_history' => $subscription_history
];

if (ob_get_length()) ob_clean();
echo json_encode($res_data);
?>