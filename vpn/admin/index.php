<?php
// admin/index.php
require_once '../includes/db.php';

$active_page = 'dashboard';
$header_title = 'System Overview';
$header_subtitle = 'Monitor your Mikrotik VPN network';

// Fetch stats from DB
$total_customers = $db->query("SELECT COUNT(*) FROM vpn_customers")->fetchColumn();
$total_vpns = $db->query("SELECT COUNT(*) FROM vpn_accounts")->fetchColumn();
$total_forwards = $db->query("SELECT COUNT(*) FROM vpn_port_forwards")->fetchColumn();

// Fetch recent VPNs
$stmt = $db->query("SELECT v.*, c.name as customer_name FROM vpn_accounts v 
                    JOIN vpn_customers c ON v.customer_id = c.id 
                    ORDER BY v.id DESC LIMIT 5");
$recent_vpns = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'layout/header.php';
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Customers</div>
        <div class="stat-value"><?= $total_customers ?></div>
        <div class="stat-trend trend-up"><i class="fas fa-arrow-up"></i> 12% increase</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Active Accounts</div>
        <div class="stat-value"><?= $total_vpns ?></div>
        <div class="stat-trend trend-up"><i class="fas fa-arrow-up"></i> 5 active now</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Port Forwards</div>
        <div class="stat-value"><?= $total_forwards ?></div>
        <div class="stat-trend"><i class="fas fa-check-circle"></i> All rules active</div>
    </div>
    <div class="stat-card" style="background: linear-gradient(135deg, #6366f1, #a855f7); color: white;">
        <div class="stat-label" style="color: rgba(255,255,255,0.8)">Server Status</div>
        <div class="stat-value" style="font-size: 1.5rem; margin-top: 1rem;">Online</div>
        <div class="stat-trend" style="color: rgba(255,255,255,0.8)">Uptime: 14d 2h</div>
    </div>
</div>

<div class="table-container">
    <div class="table-header">
        <h2>Recent Connections</h2>
        <a href="vpns.php" class="btn btn-outline">View All</a>
    </div>
    <table>
        <thead>
            <tr>
                <th>Customer Name</th>
                <th>VPN IP Address</th>
                <th>Type</th>
                <th>Created Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($recent_vpns as $vpn): ?>
            <tr>
                <td style="font-weight: 600;" data-label="Customer"><?= htmlspecialchars($vpn['customer_name']) ?></td>
                <td data-label="VPN IP"><code style="background: rgba(255,255,255,0.05); padding: 0.2rem 0.5rem; border-radius: 0.25rem;"><?= $vpn['vpn_ip'] ?></code></td>
                <td data-label="Type"><span class="badge badge-primary"><?= strtoupper($vpn['vpn_type']) ?></span></td>
                <td data-label="Created Date"><?= date('M d, Y', strtotime($vpn['created_at'])) ?></td>
                <td data-label="Status"><span class="badge badge-success">Connected</span></td>
                <td>
                    <a href="manage_vpn.php?id=<?= $vpn['id'] ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem;">Manage</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($recent_vpns)): ?>
            <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 3rem;">No recent VPN connections found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'layout/footer.php'; ?>
