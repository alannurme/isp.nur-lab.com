<?php
// admin/add_router.php
require_once '../includes/db.php';

$active_page = 'vpn_routers';
$header_title = 'Add New Router';
$header_subtitle = 'Connect a new Mikrotik server to the system';

include 'layout/header.php';
?>

<div class="table-container" style="max-width: 600px;">
    <h2>Router Configuration</h2>
    <form action="../api/manage_router.php?action=add" method="POST" style="margin-top: 1.5rem;">
        <div class="form-group">
            <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">Router Name</label>
            <input type="text" name="name" placeholder="e.g. Core Mikrotik" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
        </div>
        <div class="form-group" style="margin-top: 1rem;">
            <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">IP Address</label>
            <input type="text" name="ip_address" placeholder="e.g. 103.x.x.x" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
        </div>
        <div class="form-group" style="margin-top: 1rem;">
            <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">API Username</label>
            <input type="text" name="username" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
        </div>
        <div class="form-group" style="margin-top: 1rem;">
            <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">API Port</label>
            <input type="number" name="api_port" value="8728" style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
        </div>
        <div class="form-group" style="margin-top: 1rem;">
            <label style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">API Password</label>
            <div style="position: relative; display: flex; align-items: center;">
                <input type="password" id="router_password" name="password" style="width: 100%; padding: 0.75rem; padding-right: 2.5rem; border-radius: 0.5rem; background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
                <i class="fas fa-eye" id="toggle_password_btn" style="position: absolute; right: 15px; cursor: pointer; color: var(--text-muted);" onclick="togglePasswordVisibility('router_password', this)"></i>
            </div>
        </div>
        
        <div style="margin-top: 2rem; display: flex; gap: 1rem;">
            <button type="submit" class="btn btn-primary">Save Router</button>
            <a href="routers.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<script>
function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
        btn.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        btn.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>

<?php include 'layout/footer.php'; ?>
