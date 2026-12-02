<?php
// vpn/api/manage_vpn.php
// Handles sync, update_expiry, delete, and edit for VPN accounts

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$project_root = dirname(dirname(__DIR__));
require_once $project_root . '/includes/db.php';

if (!class_exists('RouterosAPI')) {
    $apiPath = $project_root . '/includes/routeros_api.class.php';
    if (file_exists($apiPath)) {
        require_once $apiPath;
    } elseif (file_exists($project_root . '/includes/RouterosAPI.php')) {
        require_once $project_root . '/includes/RouterosAPI.php';
    }
}

$db = Database::getInstance();

// Auto-check and ensure 'status' column exists in vpn_accounts
try {
    $hasStatus = $db->fetchOne("SHOW COLUMNS FROM vpn_accounts LIKE 'status'");
    if (empty($hasStatus)) {
        $db->query("ALTER TABLE vpn_accounts ADD COLUMN status VARCHAR(50) NOT NULL DEFAULT 'active' AFTER vpn_type");
    }
} catch (\Throwable $e) {}

$action = $_REQUEST['action'] ?? '';
$id = (int)($_REQUEST['id'] ?? 0);
$redirect = $_REQUEST['redirect'] ?? '';

// Helper to redirect back cleanly
$sendRedirect = function($type, $msg) use ($redirect) {
    if (!empty($redirect)) {
        $sep = (strpos($redirect, '?') === false) ? '?' : '&';
        header("Location: " . $redirect . $sep . $type . "=" . urlencode($msg));
    } else {
        header("Location: ../admin/vpns.php?" . $type . "=" . urlencode($msg));
    }
    exit;
};

if ($id <= 0 && $action !== 'add') {
    $sendRedirect('error', 'Invalid VPN account ID.');
}

// ─────────────────────────────────────────────────────────────────
// ACTION: SYNC (Recreate / Resync VPN Secret, Peer, and NAT to MikroTik)
// ─────────────────────────────────────────────────────────────────
if ($action === 'sync') {
    $vpn = $db->fetchOne("
        SELECT v.*, r.ip_address, r.username AS r_user, r.password AS r_pass, r.api_port, r.name AS router_name
        FROM vpn_accounts v
        JOIN vpn_routers r ON v.router_id = r.id
        WHERE v.id = ?
    ", [$id]);

    if (!$vpn) {
        $sendRedirect('error', 'VPN account not found.');
    }

    $is_expired = (!empty($vpn['expiry_date']) && strtotime($vpn['expiry_date']) < time());
    $disabled_str = $is_expired ? 'yes' : 'no';
    $status_str = $is_expired ? 'expired' : 'active';
    $comment_str = $is_expired ? ('Expired: ' . date('Y-m-d H:i')) : ('Active ' . date('Y-m-d'));

    if (!class_exists('RouterosAPI')) {
        $sendRedirect('error', 'RouterosAPI class not found on server.');
    }

    $api = new \RouterosAPI();
    $api->port = !empty($vpn['api_port']) ? (int)$vpn['api_port'] : 8728;
    $api->timeout = 7;

    if (!$api->connect($vpn['ip_address'], $vpn['r_user'], $vpn['r_pass'])) {
        $sendRedirect('error', "Could not connect to MikroTik router ({$vpn['ip_address']}:{$api->port}): " . ($api->error_str ?? 'Timeout'));
    }

    $user = trim($vpn['vpn_user']);
    $pass = $vpn['vpn_pass'];
    $ip   = trim($vpn['vpn_ip'] ?? '');
    $type = strtolower($vpn['vpn_type'] ?? 'ovpn');

    // 1. Sync PPP Secret (for ovpn, l2tp, pptp, sstp)
    if ($type !== 'wireguard') {
        $existing = $api->comm("/ppp/secret/print", ["?name" => $user]);
        if (is_array($existing) && count($existing) > 0) {
            // Update existing secret
            $api->comm("/ppp/secret/set", [
                ".id"            => $existing[0]['.id'],
                "password"       => $pass,
                "remote-address" => $ip,
                "service"        => $type ?: 'any',
                "disabled"       => $disabled_str,
                "comment"        => $comment_str
            ]);
        } else {
            // Add new secret
            // Check if profile 'vpn_profile' exists, else fallback to 'default'
            $profiles = $api->comm("/ppp/profile/print", ["?name" => "vpn_profile"]);
            $profile = (!empty($profiles) && isset($profiles[0]['.id'])) ? "vpn_profile" : "default";

            $api->comm("/ppp/secret/add", [
                "name"           => $user,
                "password"       => $pass,
                "remote-address" => $ip,
                "service"        => $type ?: 'any',
                "profile"        => $profile,
                "disabled"       => $disabled_str,
                "comment"        => $comment_str
            ]);
        }

        // If expired, terminate active connection
        if ($is_expired) {
            $act = $api->comm("/ppp/active/print", ["?name" => $user]);
            if (is_array($act)) {
                foreach ($act as $a) {
                    if (isset($a['.id'])) {
                        $api->comm("/ppp/active/remove", [".id" => $a['.id']]);
                    }
                }
            }
        }
    }

    // 2. Sync WireGuard Peer
    if ($type === 'wireguard' || !empty($vpn['client_public_key'])) {
        $wgPeers = $api->comm("/interface/wireguard/peers/print");
        $foundPeer = false;
        if (is_array($wgPeers)) {
            foreach ($wgPeers as $p) {
                $matchUser = (isset($p['comment']) && strpos($p['comment'], $user) !== false);
                $matchIp   = (!empty($ip) && isset($p['allowed-address']) && strpos($p['allowed-address'], $ip) !== false);
                if ($matchUser || $matchIp) {
                    $foundPeer = true;
                    $api->comm("/interface/wireguard/peers/set", [
                        ".id"      => $p['.id'],
                        "disabled" => $disabled_str
                    ]);
                }
            }
        }

        if (!$foundPeer && !empty($vpn['client_public_key'])) {
            $wgIfaces = $api->comm("/interface/wireguard/print");
            $wgIfaceName = !empty($wgIfaces[0]['name']) ? $wgIfaces[0]['name'] : 'wg_vpn';
            $api->comm("/interface/wireguard/peers/add", [
                "interface"       => $wgIfaceName,
                "allowed-address" => $ip . "/32",
                "public-key"      => trim($vpn['client_public_key']),
                "disabled"        => $disabled_str,
                "comment"         => "VPN_" . $user
            ]);
        }
    }

    // 3. Sync NAT Port Forwarding Rules
    $ports = $db->fetchAll("SELECT * FROM vpn_port_forwards WHERE vpn_id = ?", [$id]);
    if (!empty($ports)) {
        $natRules = $api->comm("/ip/firewall/nat/print");
        foreach ($ports as $pf) {
            $pubPort  = (int)$pf['public_port'];
            $privPort = (int)$pf['private_port'];
            $proto    = strtolower($pf['protocol'] ?? 'tcp');
            $comment  = !empty($pf['comment']) ? $pf['comment'] : 'Port';
            $natComment = "AUTO_" . $comment . "_" . $user;

            $foundNat = false;
            if (is_array($natRules)) {
                foreach ($natRules as $rule) {
                    $matchComment = (isset($rule['comment']) && strpos($rule['comment'], $user) !== false);
                    $matchDstPort = (isset($rule['dst-port']) && (int)$rule['dst-port'] === $pubPort);
                    if ($matchComment && $matchDstPort) {
                        $foundNat = true;
                        $api->comm("/ip/firewall/nat/set", [
                            ".id"          => $rule['.id'],
                            "disabled"     => $disabled_str,
                            "to-addresses" => $ip,
                            "to-ports"     => (string)$privPort
                        ]);
                        break;
                    }
                }
            }

            if (!$foundNat && $pubPort > 0 && $privPort > 0) {
                $api->comm("/ip/firewall/nat/add", [
                    "chain"        => "dstnat",
                    "protocol"     => $proto,
                    "dst-port"     => (string)$pubPort,
                    "action"       => "dst-nat",
                    "to-addresses" => $ip,
                    "to-ports"     => (string)$privPort,
                    "disabled"     => $disabled_str,
                    "comment"      => $natComment
                ]);
            }
        }
    }

    $api->disconnect();

    // Update database status safely
    try {
        $db->query("UPDATE vpn_accounts SET status = ? WHERE id = ?", [$status_str, $id]);
    } catch (\Throwable $e) {
        try {
            $db->query("ALTER TABLE vpn_accounts ADD COLUMN status VARCHAR(50) NOT NULL DEFAULT 'active'");
            $db->query("UPDATE vpn_accounts SET status = ? WHERE id = ?", [$status_str, $id]);
        } catch (\Throwable $e2) {}
    }

    $sendRedirect('msg', "সফলভাবে MikroTik রাউটারে সিঙ্ক করা হয়েছে (" . ($is_expired ? 'Expired/Disabled' : 'Active') . ")!");
}

// ─────────────────────────────────────────────────────────────────
// ACTION: UPDATE_EXPIRY (Date picker change)
// ─────────────────────────────────────────────────────────────────
if ($action === 'update_expiry') {
    $expiry_date_input = $_POST['expiry_date'] ?? '';
    if (empty($expiry_date_input)) {
        $sendRedirect('error', 'Please provide a valid expiry date.');
    }

    $new_expiry = date('Y-m-d 23:59:59', strtotime($expiry_date_input));
    $is_expired = strtotime($new_expiry) < time();
    $status_str = $is_expired ? 'expired' : 'active';
    $disabled_str = $is_expired ? 'yes' : 'no';

    try {
        $db->query("UPDATE vpn_accounts SET expiry_date = ?, status = ? WHERE id = ?", [$new_expiry, $status_str, $id]);
    } catch (\Throwable $e) {
        try {
            $db->query("ALTER TABLE vpn_accounts ADD COLUMN status VARCHAR(50) NOT NULL DEFAULT 'active'");
            $db->query("UPDATE vpn_accounts SET expiry_date = ?, status = ? WHERE id = ?", [$new_expiry, $status_str, $id]);
        } catch (\Throwable $e2) {
            $db->query("UPDATE vpn_accounts SET expiry_date = ? WHERE id = ?", [$new_expiry, $id]);
        }
    }

    // Apply change directly to MikroTik
    $vpn = $db->fetchOne("
        SELECT v.*, r.ip_address, r.username AS r_user, r.password AS r_pass, r.api_port
        FROM vpn_accounts v
        JOIN vpn_routers r ON v.router_id = r.id
        WHERE v.id = ?
    ", [$id]);

    if ($vpn && class_exists('RouterosAPI')) {
        $api = new \RouterosAPI();
        $api->port = !empty($vpn['api_port']) ? (int)$vpn['api_port'] : 8728;
        $api->timeout = 6;
        if ($api->connect($vpn['ip_address'], $vpn['r_user'], $vpn['r_pass'])) {
            $user = trim($vpn['vpn_user']);
            $ip   = trim($vpn['vpn_ip'] ?? '');

            // 1. PPP Secret
            $sec = $api->comm("/ppp/secret/print", ["?name" => $user]);
            if (is_array($sec) && count($sec) > 0) {
                $api->comm("/ppp/secret/set", [
                    ".id"      => $sec[0]['.id'],
                    "disabled" => $disabled_str,
                    "comment"  => $is_expired ? ('Expired: ' . date('Y-m-d H:i')) : ('Active ' . date('Y-m-d'))
                ]);
            }

            // 2. Kill Active PPP Session if expired
            if ($is_expired) {
                $act = $api->comm("/ppp/active/print", ["?name" => $user]);
                if (is_array($act)) {
                    foreach ($act as $a) {
                        if (isset($a['.id'])) {
                            $api->comm("/ppp/active/remove", [".id" => $a['.id']]);
                        }
                    }
                }
            }

            // 3. WireGuard Peer
            $wgPeers = $api->comm("/interface/wireguard/peers/print");
            if (is_array($wgPeers)) {
                foreach ($wgPeers as $p) {
                    $matchUser = (isset($p['comment']) && strpos($p['comment'], $user) !== false);
                    $matchIp   = (!empty($ip) && isset($p['allowed-address']) && strpos($p['allowed-address'], $ip) !== false);
                    if ($matchUser || $matchIp) {
                        $api->comm("/interface/wireguard/peers/set", [
                            ".id"      => $p['.id'],
                            "disabled" => $disabled_str
                        ]);
                    }
                }
            }

            // 4. NAT rules
            $natRules = $api->comm("/ip/firewall/nat/print");
            if (is_array($natRules)) {
                foreach ($natRules as $rule) {
                    $matchUser = (isset($rule['comment']) && strpos($rule['comment'], $user) !== false);
                    $matchIp   = (!empty($ip) && isset($rule['to-addresses']) && $rule['to-addresses'] === $ip);
                    if ($matchUser || $matchIp) {
                        $api->comm("/ip/firewall/nat/set", [
                            ".id"      => $rule['.id'],
                            "disabled" => $disabled_str
                        ]);
                    }
                }
            }

            $api->disconnect();
        }
    }

    $sendRedirect('msg', "মেয়াদ সফলভাবে " . date('d M Y', strtotime($new_expiry)) . " পর্যন্ত আপডেট করা হয়েছে!");
}

// ─────────────────────────────────────────────────────────────────
// ACTION: DELETE (Delete VPN account from DB & MikroTik)
// ─────────────────────────────────────────────────────────────────
if ($action === 'delete') {
    $vpn = $db->fetchOne("
        SELECT v.*, r.ip_address, r.username AS r_user, r.password AS r_pass, r.api_port
        FROM vpn_accounts v
        JOIN vpn_routers r ON v.router_id = r.id
        WHERE v.id = ?
    ", [$id]);

    if ($vpn && class_exists('RouterosAPI')) {
        $api = new \RouterosAPI();
        $api->port = !empty($vpn['api_port']) ? (int)$vpn['api_port'] : 8728;
        $api->timeout = 6;
        if ($api->connect($vpn['ip_address'], $vpn['r_user'], $vpn['r_pass'])) {
            $user = trim($vpn['vpn_user']);
            $ip   = trim($vpn['vpn_ip'] ?? '');

            // 1. Remove WireGuard Peer
            $wgPeers = $api->comm("/interface/wireguard/peers/print");
            if (is_array($wgPeers)) {
                foreach ($wgPeers as $p) {
                    $matchUser = (isset($p['comment']) && strpos($p['comment'], $user) !== false);
                    $matchIp   = (!empty($ip) && isset($p['allowed-address']) && strpos($p['allowed-address'], $ip) !== false);
                    if ($matchUser || $matchIp) {
                        $api->comm("/interface/wireguard/peers/remove", [".id" => $p['.id']]);
                    }
                }
            }

            // 2. Remove PPP Secret
            $sec = $api->comm("/ppp/secret/print", ["?name" => $user]);
            if (is_array($sec)) {
                foreach ($sec as $s) {
                    if (isset($s['.id'])) {
                        $api->comm("/ppp/secret/remove", [".id" => $s['.id']]);
                    }
                }
            }

            // 3. Drop active session
            $act = $api->comm("/ppp/active/print", ["?name" => $user]);
            if (is_array($act)) {
                foreach ($act as $a) {
                    if (isset($a['.id'])) {
                        $api->comm("/ppp/active/remove", [".id" => $a['.id']]);
                    }
                }
            }

            // 4. Remove NAT Rules
            $natRules = $api->comm("/ip/firewall/nat/print");
            if (is_array($natRules)) {
                foreach ($natRules as $rule) {
                    $matchUser = (isset($rule['comment']) && strpos($rule['comment'], $user) !== false);
                    $matchIp   = (!empty($ip) && isset($rule['to-addresses']) && $rule['to-addresses'] === $ip);
                    if ($matchUser || $matchIp) {
                        $api->comm("/ip/firewall/nat/remove", [".id" => $rule['.id']]);
                    }
                }
            }

            $api->disconnect();
        }
    }

    $db->query("DELETE FROM vpn_port_forwards WHERE vpn_id = ?", [$id]);
    $db->query("DELETE FROM vpn_accounts WHERE id = ?", [$id]);

    $sendRedirect('msg', "VPN অ্যাকাউন্ট এবং MikroTik থেকে সফলভাবে মুছে ফেলা হয়েছে।");
}

// ─────────────────────────────────────────────────────────────────
// ACTION: EDIT (Update Password or Credentials)
// ─────────────────────────────────────────────────────────────────
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $vpn = $db->fetchOne("
        SELECT v.*, r.ip_address, r.username AS r_user, r.password AS r_pass, r.api_port
        FROM vpn_accounts v
        JOIN vpn_routers r ON v.router_id = r.id
        WHERE v.id = ?
    ", [$id]);

    if (!$vpn) {
        $sendRedirect('error', 'VPN account not found.');
    }

    $new_pass = trim($_POST['vpn_pass'] ?? '');
    if (!empty($new_pass)) {
        $db->query("UPDATE vpn_accounts SET vpn_pass = ? WHERE id = ?", [$new_pass, $id]);

        if (class_exists('RouterosAPI')) {
            $api = new \RouterosAPI();
            $api->port = !empty($vpn['api_port']) ? (int)$vpn['api_port'] : 8728;
            $api->timeout = 6;
            if ($api->connect($vpn['ip_address'], $vpn['r_user'], $vpn['r_pass'])) {
                $sec = $api->comm("/ppp/secret/print", ["?name" => $vpn['vpn_user']]);
                if (is_array($sec) && count($sec) > 0) {
                    $api->comm("/ppp/secret/set", [
                        ".id"      => $sec[0]['.id'],
                        "password" => $new_pass
                    ]);
                }
                $api->disconnect();
            }
        }
    }

    $sendRedirect('msg', 'VPN credentials updated successfully.');
}

$sendRedirect('error', 'Unknown action.');

