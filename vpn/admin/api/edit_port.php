<?php
// vpn/admin/api/edit_port.php
require_once '../../../includes/session_config.php';
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: ../../../index.php");
    exit;
}

require_once '../../../includes/db.php';
require_once '../../../includes/RouterosAPI.php';
$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $private_port = (int)($_POST['private_port'] ?? 0);
    $protocol = $_POST['protocol'] ?? 'tcp';
    $comment = trim($_POST['comment'] ?? 'Port Forward');
    $redirect = $_POST['redirect'] ?? '';

    if ($id <= 0 || $private_port <= 0 || $private_port > 65535) {
        die("Invalid parameters");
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

    if (!$port_data) {
        die("Port forward not found");
    }

    // 1. Update on MikroTik Router
    $api = new RouterosAPI();
    $api->port = $port_data['api_port'];
    $api->timeout = 5;
    if ($api->connect($port_data['r_ip'], $port_data['r_user'], $port_data['r_pass'])) {
        
        // Find existing NAT rule by comment or matching dst-port and to-addresses
        $old_comment = "AUTO_" . ($port_data['comment'] ?? 'Winbox') . "_" . $port_data['vpn_user'];
        $nat_rules = $api->comm("/ip/firewall/nat/print", [
            "?comment" => $old_comment
        ]);
        
        if (empty($nat_rules)) {
            $nat_rules = $api->comm("/ip/firewall/nat/print", [
                "?dst-port" => (string)$port_data['public_port'],
                "?protocol" => $port_data['protocol'],
                "?to-addresses" => $port_data['vpn_ip']
            ]);
        }

        // Remove old NAT rule
        if (is_array($nat_rules)) {
            foreach ($nat_rules as $rule) {
                if (isset($rule['.id'])) {
                    $api->comm("/ip/firewall/nat/remove", [".id" => $rule['.id']]);
                }
            }
        }

        // Add new NAT rule with updated details
        $new_comment = "AUTO_" . $comment . "_" . $port_data['vpn_user'];
        $api->comm("/ip/firewall/nat/add", [
            "chain"        => "dstnat",
            "protocol"     => $protocol,
            "dst-port"     => (string)$port_data['public_port'],
            "action"       => "dst-nat",
            "to-addresses" => $port_data['vpn_ip'],
            "to-ports"     => (string)$private_port,
            "comment"      => $new_comment
        ]);

        $api->disconnect();
    }

    // 2. Update DB
    $db->exec("
        UPDATE vpn_port_forwards 
        SET private_port = ?, protocol = ?, comment = ? 
        WHERE id = ?
    ", [$private_port, $protocol, $comment, $id]);

    // Redirect back
    if (empty($redirect)) {
        $redirect = "../../../admin/vpn_manage_vpn.php?id=" . $port_data['vpn_id'];
    }
    header("Location: " . $redirect . (strpos($redirect, '?') === false ? '?' : '&') . "msg=" . urlencode("Port updated successfully on MikroTik & DB."));
    exit;
}
?>
