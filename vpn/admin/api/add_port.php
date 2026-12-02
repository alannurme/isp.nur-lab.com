<?php
// vpn/admin/api/add_port.php
require_once '../../../includes/session_config.php';
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: ../../../index.php");
    exit;
}

require_once '../../../includes/db.php';
require_once '../../../includes/RouterosAPI.php';
require_once '../../../company/includes/vpn_helpers.php';
$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vpn_id = (int)($_POST['vpn_id'] ?? 0);
    $private_port = (int)($_POST['private_port'] ?? 0);
    $protocol = $_POST['protocol'] ?? 'tcp';
    $comment = trim($_POST['comment'] ?? 'Port Forward');
    $redirect = $_POST['redirect'] ?? '';

    if ($vpn_id <= 0 || $private_port <= 0 || $private_port > 65535) {
        die("Invalid parameters");
    }

    // Fetch VPN details
    $vpn = $db->fetchOne("
        SELECT v.*, r.ip_address, r.username, r.password, r.api_port, r.pool_range
        FROM vpn_accounts v
        JOIN vpn_routers r ON v.router_id = r.id
        WHERE v.id = ?
    ", [$vpn_id]);

    if (!$vpn) {
        die("VPN account not found");
    }

    // 1. Connect to Router & Find Free Public Port
    $api = new RouterosAPI();
    $api->port = $vpn['api_port'];
    $api->timeout = 5;
    if ($api->connect($vpn['ip_address'], $vpn['username'], $vpn['password'])) {
        
        $allocated_ports = findFreePorts($db->getPdo(), $api, 1);
        if (empty($allocated_ports)) {
            die("No free ports available on the router");
        }
        $public_port = $allocated_ports[0];

        // 2. Add NAT Rule to MikroTik
        $nat_comment = "AUTO_" . $comment . "_" . $vpn['vpn_user'];
        $api->comm("/ip/firewall/nat/add", [
            "chain"        => "dstnat",
            "protocol"     => $protocol,
            "dst-port"     => (string)$public_port,
            "action"       => "dst-nat",
            "to-addresses" => $vpn['vpn_ip'],
            "to-ports"     => (string)$private_port,
            "comment"      => $nat_comment
        ]);

        $api->disconnect();

        // 3. Save to DB
        $db->exec("
            INSERT INTO vpn_port_forwards (vpn_id, public_port, private_port, protocol, comment) 
            VALUES (?, ?, ?, ?, ?)
        ", [$vpn_id, $public_port, $private_port, $protocol, $comment]);

        // Redirect back
        if (empty($redirect)) {
            $redirect = "../../../admin/vpn_manage_vpn.php?id=" . $vpn_id;
        }
        header("Location: " . $redirect . (strpos($redirect, '?') === false ? '?' : '&') . "msg=" . urlencode("New port ($public_port -> $private_port) successfully added on MikroTik."));
        exit;
    } else {
        die("Failed to connect to MikroTik router");
    }
}
?>
