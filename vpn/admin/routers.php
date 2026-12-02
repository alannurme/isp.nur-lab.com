<?php
// admin/routers.php
require_once '../includes/db.php';

$active_page = 'vpn_routers';
$header_title = 'All Routers';
$header_subtitle = 'Manage your main Mikrotik servers';

$stmt = $db->query("SELECT * FROM vpn_routers ORDER BY id DESC");
$routers = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'layout/header.php';
?>

<div class="table-container">
    <div class="table-header">
        <h2>Router List</h2>
        <a href="add_router.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New</a>
    </div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Router Name</th>
                <th>IP Address</th>
                <th>API Port</th>
                <th>API User</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($routers as $r): ?>
            <tr>
                <td data-label="ID"><?= $r['id'] ?></td>
                <td style="font-weight: 600;" data-label="Router Name"><?= htmlspecialchars($r['name']) ?></td>
                <td data-label="IP Address"><code><?= $r['ip_address'] ?></code></td>
                <td data-label="API Port"><span class="badge badge-primary"><?= $r['api_port'] ?></span></td>
                <td data-label="API User"><?= htmlspecialchars($r['username']) ?></td>
                <td data-label="Status"><span class="badge badge-success">Online</span></td>
                <td>
                    <button class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: #8b5cf6; border-color: #8b5cf6;" onclick="openSyncModal(<?= $r['id'] ?>)">
                        <i class="fas fa-sync"></i> Sync
                    </button>
                    <button class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: #10b981; border-color: #10b981;" onclick="testRouter(<?= $r['id'] ?>)">
                        <i class="fas fa-plug"></i> Test
                    </button>
                    <button class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: #f59e0b; border-color: #f59e0b;" onclick="openSetupWizard(<?= $r['id'] ?>)">
                        <i class="fas fa-server"></i> Setup Server
                    </button>
                    <a href="edit_router.php?id=<?= $r['id'] ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: var(--primary); border-color: var(--primary);">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="../api/manage_router.php?action=delete&id=<?= $r['id'] ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; color: var(--danger); border-color: var(--danger);" onclick="return confirm('Delete this router?')">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($routers)): ?>
            <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 3rem;">No routers found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Test Results Modal -->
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
    padding: 2rem;
    border-radius: 1rem;
    width: 90%;
    max-width: 700px;
    border: 1px solid rgba(255,255,255,0.1);
    box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
    position: relative;
}
</style>

<div id="testModal" class="modal">
    <div class="modal-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h2 style="color: white; margin: 0;">Router Connectivity Test</h2>
            <button onclick="closeModal('testModal')" class="btn btn-outline" style="padding: 0.2rem 0.5rem; color: white; border: none; font-size: 1.5rem;">&times;</button>
        </div>
        <div id="test-results" style="background: #000; padding: 1.25rem; border-radius: 0.5rem; font-family: monospace; font-size: 0.875rem; max-height: 400px; overflow-y: auto; white-space: pre-wrap; color: #10b981; border: 1px solid rgba(255,255,255,0.1);">
            Initializing test...
        </div>
        <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
            <button class="btn btn-primary" onclick="closeModal('testModal')">Close</button>
        </div>
    </div>
</div>

<div id="setupServerModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h2 style="color: white; margin: 0;">VPN Server Setup Wizard</h2>
            <button onclick="closeModal('setupServerModal')" class="btn btn-outline" style="padding: 0.2rem 0.5rem; color: white; border: none; font-size: 1.5rem;">&times;</button>
        </div>
        <form action="../api/setup_server.php" method="POST">
            <input type="hidden" name="router_id" id="setup_router_id">
            <div class="form-group">
                <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Pool Name</label>
                <input type="text" name="pool_name" id="setup_pool_name" value="vpn_pool_ovpn" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
            </div>
            <div class="form-group" style="margin-top: 1rem;">
                <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">IP Range</label>
                <input type="text" name="pool_range" id="setup_pool_range" value="172.16.10.10-172.16.10.254" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
            </div>
            <div class="form-group" style="margin-top: 1rem;">
                <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Select VPN Type</label>
                <select name="vpn_type" id="setup_vpn_type" onchange="updatePoolAndRange(this)" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;">
                    <option value="ovpn" selected>OpenVPN Server</option>
                    <option value="wireguard">WireGuard Server</option>
                    <option value="l2tp">L2TP Server</option>
                    <option value="pptp">PPTP Server</option>
                </select>
            </div>
            <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-primary">Start Installation</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('setupServerModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div id="syncVpnModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h2 style="color: white; margin: 0;">Sync VPNs to Router</h2>
            <button onclick="closeModal('syncVpnModal')" class="btn btn-outline" style="padding: 0.2rem 0.5rem; color: white; border: none; font-size: 1.5rem;">&times;</button>
        </div>
        <form id="syncVpnForm" action="../api/sync_vpns.php" method="POST">
            <input type="hidden" name="router_id" id="sync_router_id">
            
            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">
                Select customers below. Their VPN profiles (PPP secret, IP, Ports) will be recreated in this Mikrotik router. Old configurations for these VPNs will be replaced.
            </p>

            <div style="margin-bottom: 1rem; padding: 0.5rem; background: rgba(255,255,255,0.05); border-radius: 0.5rem;">
                <label style="display: flex; align-items: center; gap: 10px; color: white; cursor: pointer; font-weight: 600;">
                    <input type="checkbox" id="sync_select_all" onchange="toggleAllSyncCustomers(this)"> Select All Customers
                </label>
            </div>

            <div id="sync_customer_list" style="max-height: 250px; overflow-y: auto; display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem; padding-right: 10px;">
                <div style="color: var(--text-muted); text-align: center; padding: 1rem;">Loading customers...</div>
            </div>

            <div id="sync_progress" style="display: none; background: rgba(139, 92, 246, 0.1); border: 1px solid rgba(139, 92, 246, 0.3); color: #c4b5fd; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem; text-align: center;">
                <i class="fas fa-spinner fa-spin" style="margin-right: 5px;"></i> Syncing VPNs... Please do not close this window.
            </div>

            <div style="display: flex; gap: 1rem;">
                <button type="submit" id="btn_start_sync" class="btn btn-primary" style="background: #8b5cf6; border-color: #8b5cf6; flex: 1; justify-content: center;">
                    <i class="fas fa-sync"></i> Start Sync
                </button>
                <button type="button" class="btn btn-outline" onclick="closeModal('syncVpnModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
async function testRouter(id) {
    const resultDiv = document.getElementById('test-results');
    resultDiv.innerHTML = "Connecting to router API... Please wait.\n";
    openModal('testModal');

    try {
        const response = await fetch(`../api/test_router.php?id=${id}`);
        const text = await response.text();
        resultDiv.textContent = text;
    } catch (error) {
        resultDiv.textContent = "Error executing test request: " + error;
    }
}

function openModal(id) { 
    document.getElementById(id).classList.add('active');
}
function updatePoolAndRange(selectElem) {
    var form = selectElem.form || selectElem.closest('form');
    var type = selectElem.value;
    var poolInput = form.querySelector('input[name="pool_name"]');
    var rangeInput = form.querySelector('input[name="pool_range"]');
    
    if (!poolInput || !rangeInput) return;
    
    if (type === 'wireguard') {
        poolInput.value = 'vpn_pool_wireguard';
        rangeInput.value = '172.16.12.10-172.16.12.254';
    } else if (type === 'l2tp') {
        poolInput.value = 'vpn_pool_l2tp';
        rangeInput.value = '172.16.11.10-172.16.11.254';
    } else if (type === 'pptp') {
        poolInput.value = 'vpn_pool_pptp';
        rangeInput.value = '172.16.13.10-172.16.13.254';
    } else { // ovpn
        poolInput.value = 'vpn_pool_ovpn';
        rangeInput.value = '172.16.10.10-172.16.10.254';
    }
}

function openSetupWizard(id) {
    document.getElementById('setup_router_id').value = id;
    var select = document.getElementById('setup_vpn_type');
    if (select) updatePoolAndRange(select);
    openModal('setupServerModal');
}

async function openSyncModal(routerId) {
    document.getElementById('sync_router_id').value = routerId;
    document.getElementById('sync_select_all').checked = false;
    document.getElementById('sync_progress').style.display = 'none';
    document.getElementById('btn_start_sync').disabled = false;
    
    const listDiv = document.getElementById('sync_customer_list');
    listDiv.innerHTML = '<div style="color: var(--text-muted); text-align: center; padding: 1rem;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    
    openModal('syncVpnModal');

    try {
        const res = await fetch(`../api/get_router_vpns.php?router_id=${routerId}`);
        const data = await res.json();
        
        if (data.success) {
            if (data.customers.length === 0) {
                listDiv.innerHTML = '<div style="color: var(--danger); text-align: center; padding: 1rem;">No active VPNs found on this router.</div>';
                document.getElementById('btn_start_sync').disabled = true;
            } else {
                let html = '';
                data.customers.forEach(c => {
                    html += `
                        <label style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 1rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); border-radius: 0.5rem; cursor: pointer; transition: 0.2s;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <input type="checkbox" name="customer_ids[]" value="${c.id}" class="sync-customer-cb" style="width: 1.1rem; height: 1.1rem; accent-color: #8b5cf6;">
                                <span style="color: white; font-weight: 500;">${c.name}</span>
                            </div>
                            <span style="background: rgba(255,255,255,0.1); font-size: 0.75rem; padding: 2px 8px; border-radius: 10px; color: var(--text-muted);">${c.vpn_count} VPN(s)</span>
                        </label>
                    `;
                });
                listDiv.innerHTML = html;
            }
        } else {
            listDiv.innerHTML = `<div style="color: var(--danger); padding: 1rem;">Error: ${data.message}</div>`;
        }
    } catch (e) {
        listDiv.innerHTML = `<div style="color: var(--danger); padding: 1rem;">Failed to load customers.</div>`;
    }
}

function toggleAllSyncCustomers(masterCb) {
    const cbs = document.querySelectorAll('.sync-customer-cb');
    cbs.forEach(cb => cb.checked = masterCb.checked);
}

document.getElementById('syncVpnForm').addEventListener('submit', function(e) {
    const checked = document.querySelectorAll('.sync-customer-cb:checked');
    if (checked.length === 0) {
        e.preventDefault();
        alert('Please select at least one customer to sync.');
        return;
    }
    
    document.getElementById('sync_progress').style.display = 'block';
    document.getElementById('btn_start_sync').disabled = true;
    document.getElementById('btn_start_sync').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Syncing...';
});
</script>

<?php include 'layout/footer.php'; ?>
