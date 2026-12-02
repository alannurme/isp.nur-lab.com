<?php
// vpn/admin/api/delete_port.php
require_once '../../../includes/session_config.php';
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: ../../../index.php");
    exit;
}

require_once '../../../includes/db.php';
require_once '../../../includes/RouterosAPI.php';
$db = Database::getInstance();

$id = $_GET['id'] ?? 0;
if ($id <= 0) {
    die("Invalid ID");
}

// Fetch port forward record
$port_data = $db->fetchOne("
    SELECT p.*, v.vpn_ip, v.vpn_user, v.id as vpn_id,
           r.ip_address as r_ip, r.username as r_user, r.password as r_pass, r.api_port
    FROM vpn_port_forwards p
    JOIN vpn_accounts v ON p.vpn_id = v.id
    JOIN vpn_routers r ON v.router_id = r.id
    WHERE p.id = ?
", [$id]);

if ($port_data) {
    // 1. Remove from MikroTik Router
    $api = new RouterosAPI();
    $api->port = $port_data['api_port'];
    if ($api->connect($port_data['r_ip'], $port_data['r_user'], $port_data['r_pass'])) {
        // Find NAT rule by comment or matching dst-port and to-addresses
        $comment = "AUTO_" . ($port_data['comment'] ?? 'Winbox') . "_" . $port_data['vpn_user'];
        $nat_rules = $api->comm("/ip/firewall/nat/print", [
            "?comment" => $comment
        ]);
        
        // Fallback search if comment not found
        if (empty($nat_rules)) {
            $nat_rules = $api->comm("/ip/firewall/nat/print", [
                "?dst-port" => (string)$port_data['public_port'],
                "?protocol" => $port_data['protocol'],
                "?to-addresses" => $port_data['vpn_ip']
            ]);
        }

        if (is_array($nat_rules)) {
            foreach ($nat_rules as $rule) {
                if (isset($rule['.id'])) {
                    $api->comm("/ip/firewall/nat/remove", [".id" => $rule['.id']]);
                }
            }
        }
        $api->disconnect();
    }

    // 2. Delete from DB
    $db->exec("DELETE FROM vpn_port_forwards WHERE id = ?", [$id]);
    
    // Redirect back
    $redirect = $_GET['redirect'] ?? '';
    if (!empty($redirect)) {
        header("Location: " . $redirect . (strpos($redirect, '?') === false ? '?' : '&') . "msg=" . urlencode("Port deleted successfully."));
    } else {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        if (strpos($ref, 'admin/vpn_manage_vpn.php') !== false) {
            header("Location: ../../../admin/vpn_manage_vpn.php?id=" . $port_data['vpn_id'] . "&msg=" . urlencode("Port deleted successfully."));
        } else {
            header("Location: ../manage_vpn.php?id=" . $port_data['vpn_id'] . "&msg=" . urlencode("Port deleted successfully."));
        }
    }
    exit;
} else {
    die("Port forward not found");
}
?>
