<?php
// admin/tickets.php
require_once '../includes/db.php';

$active_page = 'tickets';
$header_title = 'Support Tickets';
$header_subtitle = 'Resolve customer questions and manage support threads';

include 'layout/header.php';

$filter = $_GET['status'] ?? 'all';

// Build SQL query based on filters
$sql = "SELECT t.*, c.name as customer_name, c.phone as customer_phone 
        FROM vpn_support_tickets t 
        JOIN vpn_customers c ON t.customer_id = c.id";

if ($filter === 'open') {
    $sql .= " WHERE t.status = 'open'";
} elseif ($filter === 'replied') {
    $sql .= " WHERE t.status = 'replied'";
} elseif ($filter === 'closed') {
    $sql .= " WHERE t.status = 'closed'";
}

$sql .= " ORDER BY t.updated_at DESC, t.id DESC";

$stmt = $db->query($sql);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    .badge {
        padding: 0.35rem 0.75rem;
        border-radius: 0.75rem;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        display: inline-block;
    }
    .badge-open {
        background: rgba(245, 158, 11, 0.1);
        color: #f59e0b;
        border: 1px solid rgba(245, 158, 11, 0.2);
    }
    .badge-replied {
        background: rgba(59, 130, 246, 0.1);
        color: #3b82f6;
        border: 1px solid rgba(59, 130, 246, 0.2);
    }
    .badge-closed {
        background: rgba(239, 68, 68, 0.1);
        color: #ef4444;
        border: 1px solid rgba(239, 68, 68, 0.2);
    }

    .filter-tabs {
        display: flex;
        gap: 0.75rem;
        margin-bottom: 2rem;
        flex-wrap: wrap;
    }
    
    .tab-btn {
        padding: 0.6rem 1.25rem;
        border-radius: 0.75rem;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        text-decoration: none;
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.05);
        color: var(--text-muted);
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .tab-btn:hover {
        background: rgba(255, 255, 255, 0.06);
        color: white;
    }
    
    .tab-btn.active {
        background: rgba(99, 102, 241, 0.1);
        border-color: var(--primary);
        color: var(--primary);
    }
</style>

<!-- Filter Tabs -->
<div class="filter-tabs">
    <a href="tickets.php?status=all" class="tab-btn <?= $filter === 'all' ? 'active' : '' ?>">
        <i class="fas fa-list"></i> All Tickets
    </a>
    <a href="tickets.php?status=open" class="tab-btn <?= $filter === 'open' ? 'active' : '' ?>">
        <i class="fas fa-exclamation-circle" style="color: #f59e0b;"></i> Open / Pending
    </a>
    <a href="tickets.php?status=replied" class="tab-btn <?= $filter === 'replied' ? 'active' : '' ?>">
        <i class="fas fa-reply" style="color: #3b82f6;"></i> Replied
    </a>
    <a href="tickets.php?status=closed" class="tab-btn <?= $filter === 'closed' ? 'active' : '' ?>">
        <i class="fas fa-check-circle" style="color: #10b981;"></i> Closed / Resolved
    </a>
</div>

<div class="table-container">
    <div class="table-header">
        <h2>Customer Inquiries</h2>
    </div>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Subject</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Last Update</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $t): 
                    $badgeClass = 'badge-open';
                    $statusText = 'Open';
                    if ($t['status'] === 'replied') {
                        $badgeClass = 'badge-replied';
                        $statusText = 'Replied';
                    } elseif ($t['status'] === 'closed') {
                        $badgeClass = 'badge-closed';
                        $statusText = 'Closed';
                    }
                ?>
                <tr>
                    <td style="font-family: monospace; font-weight: 700; color: var(--primary);" data-label="ID">#<?= str_pad($t['id'], 5, '0', STR_PAD_LEFT) ?></td>
                    <td data-label="Customer">
                        <div style="font-weight: 700; color: white; font-size: 0.9rem;"><?= htmlspecialchars($t['customer_name']) ?></div>
                        <div style="font-size: 0.75rem; color: var(--text-muted);"><i class="fas fa-phone-alt" style="font-size: 0.65rem;"></i> <?= htmlspecialchars($t['customer_phone']) ?></div>
                    </td>
                    <td data-label="Subject">
                        <a href="ticket_detail.php?id=<?= $t['id'] ?>" style="font-weight: 600; color: white; text-decoration: none; transition: color 0.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='white'">
                            <?= htmlspecialchars($t['subject']) ?>
                        </a>
                    </td>
                    <td data-label="Status"><span class="badge <?= $badgeClass ?>"><?= $statusText ?></span></td>
                    <td data-label="Created"><span style="font-size: 0.85rem; color: var(--text-muted);"><?= date('M d, Y H:i', strtotime($t['created_at'])) ?></span></td>
                    <td data-label="Last Update"><span style="font-size: 0.85rem; color: var(--text-muted);"><?= date('M d, Y H:i', strtotime($t['updated_at'])) ?></span></td>
                    <td style="text-align: right;">
                        <a href="ticket_detail.php?id=<?= $t['id'] ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; font-size: 0.8rem; border-radius: 6px; border-color: var(--primary); color: var(--primary); display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas fa-reply"></i> Reply
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($tickets)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 5rem 0;">
                        <i class="fas fa-ticket-alt" style="font-size: 3rem; opacity: 0.15; margin-bottom: 1.5rem; display: block;"></i>
                        <div style="font-size: 1.1rem; font-weight: 600; color: white;">No Support Tickets Found</div>
                        <div style="font-size: 0.85rem; margin-top: 6px; color: var(--text-muted);">There are no support tickets in this category.</div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'layout/footer.php'; ?>
