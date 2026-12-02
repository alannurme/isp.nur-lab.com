<?php
// admin/manage_vpn.php
require_once '../includes/db.php';

$id = $_GET['id'] ?? 0;
// Fetch VPN with Customer and Router details
$stmt = $db->prepare("SELECT v.*, c.name as customer_name, c.email as customer_email, r.name as router_name, r.ip_address as router_ip 
                      FROM vpn_accounts v 
                      JOIN vpn_customers c ON v.customer_id = c.id 
                      JOIN vpn_routers r ON v.router_id = r.id
                      WHERE v.id = :id");
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$vpn = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vpn) die("Account not found");

$active_page = 'vpns';
$header_title = 'Manage Account';
$header_subtitle = 'Administration for ' . htmlspecialchars($vpn['vpn_user']);

// Fetch ports for this VPN
$pstmt = $db->prepare("SELECT * FROM vpn_port_forwards WHERE vpn_id = ?");
$pstmt->execute([$id]);
$ports = $pstmt->fetchAll(PDO::FETCH_ASSOC);

include 'layout/header.php';
?>

<div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 2rem;">
    <!-- Main Management Area -->
    <div class="main-col">
        <!-- Connection Info Card -->
        <div class="card" style="margin-bottom: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h3 class="card-title" style="margin-bottom: 0;"><i class="fas fa-shield-alt"></i> Connection Credentials</h3>
                <span class="badge badge-success" style="padding: 0.5rem 1rem;">ACTIVE</span>
            </div>
            
            <form action="../api/manage_vpn.php?action=edit" method="POST">
                <input type="hidden" name="id" value="<?= $vpn['id'] ?>">
                <input type="hidden" name="customer_id" value="<?= htmlspecialchars($vpn['customer_id']) ?>">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                    <div class="form-group">
                        <label class="form-label">VPN Username</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($vpn['vpn_user']) ?>" readonly style="opacity: 0.7;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">VPN Password</label>
                        <div style="position: relative;">
                            <input type="password" name="vpn_pass" id="vpnPass" class="form-control" value="<?= htmlspecialchars($vpn['vpn_pass']) ?>" required>
                            <button type="button" onclick="togglePass()" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #94a3b8; cursor: pointer;">
                                <i class="fas fa-eye" id="passIcon"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1.5rem;">
                    <div class="form-group">
                        <label class="form-label">Assigned Static IP</label>
                        <input type="text" name="vpn_ip" class="form-control" value="<?= htmlspecialchars($vpn['vpn_ip']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control" value="<?= $vpn['expiry_date'] ? date('Y-m-d', strtotime($vpn['expiry_date'])) : '' ?>" required>
                    </div>
                </div>

                <div style="margin-top: 2.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <button type="submit" class="btn btn-primary" style="padding: 0.8rem 2rem;"><i class="fas fa-save"></i> Update Credentials</button>
                    <a href="api/login_as.php?id=<?= $vpn['customer_id'] ?>" class="btn btn-outline" style="padding: 0.8rem 1.5rem;"><i class="fas fa-user-secret"></i> Login As Customer</a>
                    <a href="../api/manage_vpn.php?action=sync&id=<?= $vpn['id'] ?>" class="btn btn-outline" style="padding: 0.8rem 1.5rem; background: rgba(16, 185, 129, 0.1) !important; color: #34d399 !important; border-color: rgba(16, 185, 129, 0.2) !important;"><i class="fas fa-sync"></i> Sync to MikroTik</a>
                </div>
            </form>
        </div>

        <!-- Port Forwards Card -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h3 class="card-title" style="margin-bottom: 0;"><i class="fas fa-network-wired"></i> Port Forwarding (NAT)</h3>
                <a href="manage_ports.php?vpn_id=<?= $id ?>" class="btn btn-outline btn-sm" style="font-size: 0.8rem;"><i class="fas fa-plus"></i> Add Port</a>
            </div>
            
            <div class="table-container" style="background: none; padding: 0; box-shadow: none; margin: 0;">
                <table>
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Internal Port</th>
                            <th>Public Port</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($ports as $p): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['comment']) ?></strong></td>
                            <td><code><?= $p['private_port'] ?></code></td>
                            <td><code style="color: var(--primary);"><?= $p['public_port'] ?></code></td>
                            <td>
                                <a href="api/delete_port.php?id=<?= $p['id'] ?>" class="btn btn-outline" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.1); padding: 0.3rem 0.6rem;"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($ports)): ?>
                        <tr><td colspan="4" style="text-align: center; color: var(--text-muted); padding: 2rem;">No ports configured for this account.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Sidebar Stats/Info -->
    <div class="side-col">
        <div class="card" style="margin-bottom: 2rem;">
            <h3 class="card-title"><i class="fas fa-user-circle"></i> Customer Profile</h3>
            <div style="text-align: center; margin-bottom: 1.5rem;">
                <div style="width: 80px; height: 80px; background: rgba(99, 102, 241, 0.1); color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-size: 2rem;">
                    <?= strtoupper(substr($vpn['customer_name'], 0, 1)) ?>
                </div>
                <h4 style="font-size: 1.2rem; margin-bottom: 0.2rem;"><?= htmlspecialchars($vpn['customer_name']) ?></h4>
                <p style="color: var(--text-muted); font-size: 0.85rem;"><?= htmlspecialchars($vpn['customer_email']) ?></p>
            </div>
            <div style="border-top: 1px solid rgba(255,255,255,0.05); padding-top: 1.5rem;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.8rem;">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">Account ID</span>
                    <span style="font-weight: 600;">#<?= $vpn['id'] ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.8rem;">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">Created On</span>
                    <span style="font-weight: 600;"><?= date('M d, Y', strtotime($vpn['created_at'])) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.8rem;">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">Expiry Date</span>
                    <?php 
                        $exp = strtotime($vpn['expiry_date']);
                        $now = time();
                        $diff = $exp - $now;
                        $color = 'white';
                        if($diff < 0) $color = 'var(--danger)';
                        elseif($diff < 86400 * 3) $color = '#f59e0b';
                    ?>
                    <span style="font-weight: 600; color: <?= $color ?>;"><?= $vpn['expiry_date'] ? date('M d, Y', $exp) : 'N/A' ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">Protocol</span>
                    <span class="badge badge-primary">OVPN</span>
                </div>
            </div>
        </div>

        <div class="card">
            <h3 class="card-title"><i class="fas fa-info-circle"></i> Quick Help</h3>
            <p style="color: var(--text-muted); font-size: 0.9rem; line-height: 1.6;">
                Use the <strong>"Login As"</strong> button to view the customer's dashboard exactly as they see it. This is helpful for verifying port forwarding status or connection scripts.
            </p>
            <div style="background: rgba(245, 158, 11, 0.05); border-left: 3px solid #f59e0b; padding: 1rem; border-radius: 8px; margin-top: 1.5rem;">
                <p style="color: #f59e0b; font-size: 0.85rem; font-weight: 600;"><i class="fas fa-exclamation-triangle"></i> Security Tip</p>
                <p style="color: #cbd5e1; font-size: 0.8rem; margin-top: 5px;">Changing the Static IP might require the customer to update their connection profile.</p>
            </div>
        </div>
    </div>
</div>

<script>
function togglePass() {
    const p = document.getElementById('vpnPass');
    const i = document.getElementById('passIcon');
    if (p.type === 'password') {
        p.type = 'text';
        i.classList.remove('fa-eye');
        i.classList.add('fa-eye-slash');
    } else {
        p.type = 'password';
        i.classList.remove('fa-eye-slash');
        i.classList.add('fa-eye');
    }
}
</script>

<?php include 'layout/footer.php'; ?>
