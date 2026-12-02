<?php
// admin/vpns.php
require_once '../includes/db.php';

$active_page = 'vpns';
$header_title = 'VPN Accounts';
$header_subtitle = 'Manage customer VPN connections';

// Handle Assign Customer POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign_customer') {
    $vpn_id = (int)($_POST['vpn_id'] ?? 0);
    $cust_id = (int)($_POST['customer_id'] ?? 0);
    if ($vpn_id > 0 && $cust_id > 0) {
        $upd = $db->prepare("UPDATE vpn_accounts SET customer_id = ? WHERE id = ?");
        if ($upd->execute([$cust_id, $vpn_id])) {
            header("Location: vpns.php?msg=" . urlencode("কাস্টমার সফলভাবে অ্যাসাইন করা হয়েছে।"));
            exit;
        } else {
            header("Location: vpns.php?error=" . urlencode("কাস্টমার অ্যাসাইন করতে ব্যর্থ হয়েছে।"));
            exit;
        }
    }
}

// Fetch VPNs with customer (LEFT JOIN for unassigned) and router names
$stmt = $db->query("SELECT v.*, c.name as customer_name, r.name as router_name, r.ip_address, r.api_port,
                    (SELECT GROUP_CONCAT(CONCAT(comment, ':', public_port)) FROM vpn_port_forwards WHERE vpn_id = v.id) as public_ports
                    FROM vpn_accounts v 
                    LEFT JOIN vpn_customers c ON v.customer_id = c.id 
                    JOIN vpn_routers r ON v.router_id = r.id 
                    ORDER BY v.expiry_date ASC, v.id DESC");
$vpns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch customers and routers for the form
$customers = $db->query("SELECT * FROM vpn_customers")->fetchAll(PDO::FETCH_ASSOC);
$routers = $db->query("SELECT * FROM vpn_routers")->fetchAll(PDO::FETCH_ASSOC);

// Handle Import from Router POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_from_router') {
    require_once '../includes/RouterosAPI.php';
    $import_count = 0;
    
    foreach ($routers as $r) {
        $api = new RouterosAPI();
        $api->port = $r['api_port'];
        $api->timeout = 5;
        if ($api->connect($r['ip_address'], $r['username'], $r['password'])) {
            $secrets = $api->comm("/ppp/secret/print");
            $nat_rules = $api->comm("/ip/firewall/nat/print");
            
            if (is_array($secrets)) {
                // Find all existing users in DB for this router
                $stmt_existing = $db->prepare("SELECT vpn_user FROM vpn_accounts WHERE router_id = ?");
                $stmt_existing->execute([$r['id']]);
                $existing_vpns = $stmt_existing->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($secrets as $sec) {
                    if (!isset($sec['name'])) continue;
                    
                    $user = $sec['name'];
                    $pass = $sec['password'] ?? '';
                    $ip = $sec['remote-address'] ?? '';
                    $type = $sec['service'] ?? 'any';
                    
                    // If doesn't exist in DB, insert it
                    if (!in_array($user, $existing_vpns)) {
                        $expiry_date = date('Y-m-d H:i:s', strtotime("+30 days")); // Default 30 days expiry
                        $ins = $db->prepare("INSERT INTO vpn_accounts (customer_id, router_id, vpn_user, vpn_pass, vpn_ip, vpn_type, expiry_date, created_at) VALUES (NULL, ?, ?, ?, ?, ?, ?, NOW())");
                        $ins->execute([$r['id'], $user, $pass, $ip, $type, $expiry_date]);
                        $vpn_id = $db->lastInsertId();
                        $import_count++;
                        
                        // Import corresponding NAT rules/port forwards
                        if (is_array($nat_rules)) {
                            foreach ($nat_rules as $rule) {
                                if (isset($rule['comment']) && strpos($rule['comment'], $user) !== false) {
                                    $comment_parts = explode('_', $rule['comment']);
                                    $port_name = $comment_parts[1] ?? 'Port';
                                    
                                    $public_port = isset($rule['dst-port']) ? intval($rule['dst-port']) : 0;
                                    $private_port = isset($rule['to-ports']) ? intval($rule['to-ports']) : 0;
                                    $protocol = $rule['protocol'] ?? 'tcp';
                                    
                                    if ($public_port > 0 && $private_port > 0) {
                                        $ins_port = $db->prepare("INSERT INTO vpn_port_forwards (vpn_id, public_port, private_port, protocol, comment) VALUES (?, ?, ?, ?, ?)");
                                        $ins_port->execute([$vpn_id, $public_port, $private_port, $protocol, $port_name]);
                                    }
                                }
                            }
                        }
                    }
                }
            }
            $api->disconnect();
        }
    }
    
    // Fetch refreshed VPNs list after import
    $stmt = $db->query("SELECT v.*, c.name as customer_name, r.name as router_name, r.ip_address, r.api_port,
                        (SELECT GROUP_CONCAT(CONCAT(comment, ':', public_port)) FROM vpn_port_forwards WHERE vpn_id = v.id) as public_ports
                        FROM vpn_accounts v 
                        LEFT JOIN vpn_customers c ON v.customer_id = c.id 
                        JOIN vpn_routers r ON v.router_id = r.id 
                        ORDER BY v.expiry_date ASC, v.id DESC");
    $vpns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header("Location: vpns.php?msg=" . urlencode("Successfully imported {$import_count} VPN(s) from router."));
    exit;
}

// Fetch Mikrotik Secrets Count
$mikrotik_total = 0;
require_once '../includes/RouterosAPI.php';
foreach ($routers as $r) {
    $api = new RouterosAPI();
    $api->port = $r['api_port'];
    $api->timeout = 2; // Keep timeout short to prevent server freeze
    if ($api->connect($r['ip_address'], $r['username'], $r['password'])) {
        $secrets = $api->comm("/ppp/secret/print");
        if (is_array($secrets)) {
            foreach ($secrets as $s) {
                if (isset($s['name'])) {
                    $mikrotik_total++;
                }
            }
        }
        $api->disconnect();
    }
}

include 'layout/header.php';
?>

<?php if (isset($_GET['msg'])): ?>
    <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid var(--accent); color: var(--accent); padding: 1rem; border-radius: 0.8rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-check-circle"></i>
        <span><?= htmlspecialchars($_GET['msg']) ?></span>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); padding: 1rem; border-radius: 0.8rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-exclamation-circle"></i>
        <span><?= htmlspecialchars($_GET['error']) ?></span>
    </div>
<?php endif; ?>

<div class="table-container">
    <div class="table-header">
        <h2>Active VPN Accounts <span style="font-size: 0.85rem; font-weight: 600; background: rgba(99, 102, 241, 0.15); color: #a5b4fc; padding: 6px 12px; border-radius: 99px; margin-left: 10px; border: 1px solid rgba(99,102,241,0.25); display: inline-flex; align-items: center; gap: 6px;"><i class="fas fa-server" style="font-size:0.75rem;"></i> Mikrotik: <?= $mikrotik_total ?></span></h2>
        <div style="display: flex; gap: 10px; align-items: center;">
            <form action="" method="POST" style="margin: 0;">
                <button type="submit" name="action" value="import_from_router" class="btn btn-outline" style="color: var(--accent); border-color: var(--accent); gap: 6px;"><i class="fas fa-sync"></i> Import from Router</button>
            </form>
            <button class="btn btn-primary" onclick="openModal('addVpnModal')"><i class="fas fa-plus"></i> Create New VPN</button>
        </div>
    </div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Customer</th>
                <th>Router</th>
                <th>IP Address</th>
                <th>Remote Port</th>
                <th>Created</th>
                <th>Expires</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($vpns as $v): ?>
            <tr>
                <td data-label="ID"><?= $v['id'] ?></td>
                <td style="font-weight: 600;" data-label="Customer">
                    <?php if(!empty($v['customer_name'])): ?>
                        <?= htmlspecialchars($v['customer_name']) ?>
                    <?php else: ?>
                        <span class="badge" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b; padding: 4px 8px; border-radius: 6px; font-size: 0.75rem; display: inline-block; margin-bottom: 6px;"><i class="fas fa-exclamation-triangle"></i> Unassigned</span>
                        <form action="" method="POST" style="display: flex; gap: 6px; align-items: center; width: 100%; min-width: 170px;">
                            <input type="hidden" name="action" value="assign_customer">
                            <input type="hidden" name="vpn_id" value="<?= $v['id'] ?>">
                            <select name="customer_id" class="form-control" required style="padding: 4px 8px; font-size: 0.75rem; height: 30px; line-height: 1; flex: 1;">
                                <option value="">-- Assign --</option>
                                <?php foreach($customers as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary" style="padding: 4px 10px; font-size: 0.75rem; line-height: 1; height: 30px; font-weight: 700; box-shadow: none;">Assign</button>
                        </form>
                    <?php endif; ?>
                </td>
                <td data-label="Router">
                    <div style="font-weight: 600; color: white;"><?= htmlspecialchars($v['router_name']) ?></div>
                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= $v['ip_address'] ?>:<?= $v['api_port'] ?></div>
                </td>
                <td data-label="IP Address"><code><?= $v['vpn_ip'] ?></code></td>
                <td data-label="Remote Port">
                    <?php if($v['public_ports']): ?>
                        <div style="display: flex; flex-direction: column; gap: 8px; min-width: 220px;">
                            <?php 
                            $p_list = explode(',', $v['public_ports']);
                            foreach($p_list as $p_item): 
                                $p_parts = explode(':', $p_item);
                                $p_name = $p_parts[0] ?? 'Port';
                                $p_val = $p_parts[1] ?? '';
                                
                                $color = '#6366f1'; // Default blue
                                if($p_name == 'Winbox') $color = '#10b981'; // Green
                                if($p_name == 'API') $color = '#f59e0b'; // Amber
                                if($p_name == 'Web') $color = '#8b5cf6'; // Purple
                                
                                $full_address = $v['ip_address'] . ':' . $p_val;
                            ?>
                                <div style="background: rgba(0, 0, 0, 0.3); padding: 0.75rem; border-radius: 0.75rem; border: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
                                    <div style="min-width: 0; flex: 1; text-align: left;">
                                        <div style="color: <?= $color ?>; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 2px;"><?= htmlspecialchars($p_name) ?></div>
                                        <div style="color: white; font-weight: 700; font-family: monospace; font-size: 0.85rem; word-break: break-all;">
                                            <?= htmlspecialchars($full_address) ?>
                                        </div>
                                    </div>
                                    <button onclick="copyToClipboard('<?= htmlspecialchars($full_address) ?>')" style="width: 28px; height: 28px; background: rgba(255,255,255,0.05); border: none; border-radius: 6px; color: #94a3b8; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; flex-shrink: 0;" title="Copy to Clipboard">
                                        <i class="fas fa-copy" style="font-size: 0.8rem;"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <a href="manage_ports.php" class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.75rem; color: var(--text-muted); border-color: rgba(255,255,255,0.1);"><i class="fas fa-plus"></i> Add Port</a>
                    <?php endif; ?>
                </td>
                <td data-label="Created"><?= $v['created_at'] ? date('M d, Y', strtotime($v['created_at'])) : 'Recently' ?></td>
                <td data-label="Expires">
                    <?php if($v['expiry_date']): 
                         $exp = strtotime($v['expiry_date']);
                         $now = time();
                         $diff = $exp - $now;
                         $color = 'var(--text-muted)';
                         if($diff < 0) $color = 'var(--danger)';
                         elseif($diff < 86400 * 3) $color = '#f59e0b'; // 3 days warning
                    ?>
                        <span style="color: <?= $color ?>; font-weight: 500;">
                            <?= date('M d, Y', $exp) ?>
                            <?php if($diff < 0): ?>
                                <div style="font-size: 0.65rem; color: var(--danger);">EXPIRED</div>
                            <?php endif; ?>
                        </span>
                    <?php else: ?>
                        <span style="color: var(--text-muted);">N/A</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="../api/script.php?id=<?= $v['id'] ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: var(--accent); border-color: var(--accent);"><i class="fas fa-code"></i> Script</a>
                    <a href="manage_vpn.php?id=<?= $v['id'] ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: var(--primary); border-color: var(--primary);"><i class="fas fa-edit"></i></a>
                    <a href="../api/manage_vpn.php?action=delete&id=<?= $v['id'] ?>" onclick="return confirm('Are you sure you want to delete this VPN? It will also be removed from Mikrotik.')" class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: var(--danger); border-color: var(--danger);"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($vpns)): ?>
            <tr><td colspan="8" style="text-align: center; color: var(--text-muted); padding: 3rem;">No VPN accounts found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add VPN Modal -->
<div id="addVpnModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h2 style="color: white; margin: 0;">Create VPN Account</h2>
            <button onclick="closeModal('addVpnModal')" class="btn btn-outline" style="padding: 0.2rem 0.5rem; color: white; border: none; font-size: 1.5rem;">&times;</button>
        </div>
        <form action="../api/create_vpn.php" method="POST">
            <div class="form-group">
                <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Select Customer</label>
                <select name="customer_id" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
                    <?php foreach($customers as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-top: 1rem;">
                <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Select Router</label>
                <select name="router_id" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
                    <?php foreach($routers as $r): ?>
                    <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?> (<?= strtoupper($r['vpn_type'] ?: 'OVPN') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-top: 1rem;">
                <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Expiry (Days)</label>
                <input type="number" name="expiry_days" value="30" min="1" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
            </div>
            
            <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 1.5rem; background: rgba(255,255,255,0.05); padding: 0.75rem; border-radius: 0.5rem;">
                <i class="fas fa-info-circle"></i> Username, Password, and IP will be automatically generated.
            </p>

            <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-primary">Generate VPN Now</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('addVpnModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
.modal {
    display: none; 
    position: fixed; 
    z-index: 99999; 
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.7);
    backdrop-filter: blur(5px);
    align-items: center;
    justify-content: center;
}
.modal.active {
    display: flex;
}
.modal-content {
    background: #1e293b;
    padding: 2.5rem;
    border-radius: 1.5rem;
    width: 90%;
    border: 1px solid rgba(255,255,255,0.1);
    box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
}
</style>

<script>
function openModal(id) { 
    document.getElementById(id).classList.add('active');
}
function closeModal(id) { 
    document.getElementById(id).classList.remove('active');
}
function copyToClipboard(text) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => {
            alert('Copied to clipboard!');
        }).catch(() => {
            fallbackCopy(text);
        });
    } else {
        fallbackCopy(text);
    }
}
function fallbackCopy(text) {
    const ta = document.createElement("textarea");
    ta.value = text;
    ta.style.position = "fixed";
    ta.style.top = "0";
    ta.style.left = "0";
    ta.style.opacity = "0";
    document.body.appendChild(ta);
    ta.focus();
    ta.select();
    try {
        const ok = document.execCommand('copy');
        if (ok) alert('Copied to clipboard!');
        else alert('Failed to copy automatically.');
    } catch(e) {
        alert('Failed to copy automatically.');
    }
    document.body.removeChild(ta);
}
</script>

<?php include 'layout/footer.php'; ?>
