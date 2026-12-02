<?php
// admin/manage_ports.php
require_once '../includes/db.php';

$active_page = 'ports';
$header_title = 'Port Forwarding (NAT)';
$header_subtitle = 'Forward router ports to VPN customers';

// Fetch all port rules
$stmt = $db->query("SELECT p.*, v.vpn_user, v.vpn_ip, r.name as router_name, r.ip_address as router_ip 
                    FROM vpn_port_forwards p 
                    JOIN vpn_accounts v ON p.vpn_id = v.id 
                    JOIN vpn_routers r ON v.router_id = r.id 
                    ORDER BY p.id DESC");
$ports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch VPN accounts for the dropdown
$vpns = $db->query("SELECT v.*, c.name as customer_name FROM vpn_accounts v JOIN vpn_customers c ON v.customer_id = c.id")->fetchAll(PDO::FETCH_ASSOC);

include 'layout/header.php';
?>

<div class="table-container">
    <div class="table-header">
        <h2>Active Port Forwarding Rules</h2>
        <button class="btn btn-primary" onclick="openModal('addPortModal')"><i class="fas fa-plus"></i> Add New Rule</button>
    </div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>VPN User</th>
                <th>Router</th>
                <th>Public Port</th>
                <th>Private Port</th>
                <th>Protocol</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($ports as $p): ?>
            <tr>
                <td><?= $p['id'] ?></td>
                <td>
                    <div style="font-weight: 600;"><?= htmlspecialchars($p['vpn_user']) ?></div>
                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= $p['vpn_ip'] ?></div>
                </td>
                <td><?= htmlspecialchars($p['router_name']) ?></td>
                <td><span class="badge badge-primary"><?= $p['public_port'] ?></span></td>
                <td><span class="badge badge-outline"><?= $p['private_port'] ?></span></td>
                <td><?= strtoupper($p['protocol']) ?></td>
                <td><span class="badge badge-success">Active</span></td>
                <td>
                    <a href="../api/manage_ports.php?action=delete&id=<?= $p['id'] ?>" class="btn btn-outline" style="color: var(--danger); border-color: var(--danger); padding: 0.4rem 0.8rem;" onclick="return confirm('Delete this NAT rule?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Port Modal -->
<div id="addPortModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h2 style="color: white; margin: 0;">Add NAT Rule</h2>
            <button onclick="closeModal('addPortModal')" class="btn btn-outline" style="padding: 0.2rem 0.5rem; color: white; border: none; font-size: 1.5rem;">&times;</button>
        </div>
        <form action="../api/add_port.php" method="POST">
            <div class="form-group">
                <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Select VPN User</label>
                <select name="vpn_id" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
                    <?php foreach($vpns as $v): ?>
                    <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['vpn_user']) ?> (<?= $v['customer_name'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                <div class="form-group">
                    <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Public Port</label>
                    <input type="number" name="public_port" placeholder="e.g. 10001" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
                </div>
                <div class="form-group">
                    <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Private Port</label>
                    <input type="number" name="private_port" value="8291" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
                </div>
            </div>
            <div class="form-group" style="margin-top: 1rem;">
                <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Protocol</label>
                <select name="protocol" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;">
                    <option value="tcp">TCP</option>
                    <option value="udp">UDP</option>
                </select>
            </div>
            <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-primary">Add Rule</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('addPortModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
.modal { display: none; position: fixed; z-index: 99999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); backdrop-filter: blur(5px); align-items: center; justify-content: center; }
.modal.active { display: flex; }
.modal-content { background: #1e293b; padding: 2.5rem; border-radius: 1.5rem; width: 90%; border: 1px solid rgba(255,255,255,0.1); }
</style>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
</script>

<?php include 'layout/footer.php'; ?>
