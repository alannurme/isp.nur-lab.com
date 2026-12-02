<?php
// reseller/manage_customers.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Customer List";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/header.php')) {
    require_once(APPPATH . 'Views/reseller/header.php');
}

$active_page = 'manage_customers';
$mikrotik_connected_global = $mikrotik_connected;

// Filters and Search
$search = trim($_GET['search'] ?? '');
$filter_type = $_GET['type'] ?? 'all';
$filter_status = $_GET['status'] ?? 'all';

// Stats Logic (Local DB)
$total_customers = $db_sq->fetchOne("SELECT COUNT(*) as count FROM users WHERE company_id = ? AND reseller_id = ? AND role = 'customer'", [$company_id, $user_id])['count'] ?? 0;
$active_customers = $db_sq->fetchOne("SELECT COUNT(*) as count FROM users WHERE company_id = ? AND reseller_id = ? AND role = 'customer' AND status = 'active' AND expiry_date > NOW()", [$company_id, $user_id])['count'] ?? 0;
$expiring_soon = $db_sq->fetchOne("SELECT COUNT(*) as count FROM users WHERE company_id = ? AND reseller_id = ? AND role = 'customer' AND expiry_date > NOW() AND expiry_date <= DATE_ADD(NOW(), INTERVAL 3 DAY)", [$company_id, $user_id])['count'] ?? 0;

// Pagination Logic
$limit = 50;
$p_num = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($p_num - 1) * $limit;

// Build Filtered Query
$where = "company_id = ? AND reseller_id = ? AND role = 'customer'";
$params = [$company_id, $user_id];

if ($search) {
    $where .= " AND (username LIKE ? OR fullname LIKE ? OR phone LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}

if ($filter_type !== 'all') {
    $where .= " AND connection_type = ?";
    $params[] = $filter_type;
}

if ($filter_status === 'active') {
    $where .= " AND status = 'active' AND expiry_date > NOW()";
} elseif ($filter_status === 'expired') {
    $where .= " AND (status != 'active' OR expiry_date <= NOW())";
}

// Get Total Filtered Rows for Pagination
$total_filtered = $db_sq->fetchOne("SELECT count(*) as total FROM users WHERE $where", $params)['total'] ?? 0;
$total_pages = ceil($total_filtered / $limit);

// Fetch Customers
$sql = "
    SELECT u.*
    FROM users u 
    WHERE $where 
    ORDER BY u.id DESC 
    LIMIT $limit OFFSET $offset
";
$customers = $db_sq->fetchAll($sql, $params);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    session_write_close();
}

// Bulk load current profiles
if (!empty($customers)) {
    $usernames = array_column($customers, 'username');
    $placeholders = implode(',', array_fill(0, count($usernames), '?'));
    
    $profiles_rs = $db_sq->fetchAll("
        SELECT s1.customer, s1.profile 
        FROM sales s1
        WHERE s1.company_id = ? 
        AND s1.customer IN ($placeholders)
        AND s1.id = (SELECT MAX(s2.id) FROM sales s2 WHERE s2.customer = s1.customer AND s2.company_id = s1.company_id)
    ", array_merge([$company_id], $usernames));

    $profile_map = [];
    foreach ($profiles_rs as $p) {
        $profile_map[$p['customer']] = $p['profile'];
    }

    foreach ($customers as &$c) {
        $c['current_profile'] = $profile_map[$c['username']] ?? null;
    }
}

if (file_exists(__DIR__ . '/layout-header.php')) {
    include('layout-header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-header.php')) {
    include(APPPATH . 'Views/reseller/layout-header.php');
}
?>

<!-- MikroTik Status Alert -->
<?php if (!$mikrotik_connected_global): ?>
<div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); padding: 12px 20px; border-radius: 12px; margin-bottom: 24px; display: flex; align-items: center; gap: 12px;">
    <i class="fa fa-exclamation-triangle" style="color: #ef4444; font-size: 18px;"></i>
    <div style="flex: 1;">
        <div style="color: #ef4444; font-weight: 700; font-size: 14px;">Router Disconnected</div>
        <div style="color: var(--text-muted); font-size: 12px;">Changes made here will be queued and synchronized once the router is back online.</div>
    </div>
</div>
<?php endif; ?>

<div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h1 class="page-title">My Customers 👤</h1>
        <p class="page-subtitle">Manage and monitor your customer base effortlessly</p>
    </div>
    <a href="<?= function_exists('base_url') ? base_url('reseller/add_customer') : 'add_customer.php' ?>" class="btn-primary"
        style="padding: 12px 24px; text-decoration: none; border-radius: 12px; display: flex; align-items: center; gap: 10px; background: linear-gradient(135deg, var(--accent-primary), var(--accent-secondary)); box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);">
        <i class="fa fa-user-plus"></i> <span>NEW CUSTOMER</span>
    </a>
</div>

<!-- Stats Row -->
<div class="stats-grid" style="margin-bottom: 30px;">
    <div class="stat-card" style="padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
            <div style="background: rgba(99, 102, 241, 0.1); width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--accent-primary);">
                <i class="fa fa-users"></i>
            </div>
            <span style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Total Customers</span>
        </div>
        <div style="font-size: 28px; font-weight: 800; color: var(--text-primary);"><?= $total_customers ?></div>
    </div>

    <div class="stat-card" style="padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
            <div style="background: rgba(16, 185, 129, 0.1); width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--accent-success);">
                <i class="fa fa-check-circle"></i>
            </div>
            <span style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Active Now</span>
        </div>
        <div style="font-size: 28px; font-weight: 800; color: var(--accent-success);"><?= $active_customers ?></div>
    </div>

    <div class="stat-card" style="padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
            <div style="background: rgba(245, 158, 11, 0.1); width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--accent-warning);">
                <i class="fa fa-clock-o"></i>
            </div>
            <span style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Expiring Soon</span>
        </div>
        <div style="font-size: 28px; font-weight: 800; color: var(--accent-warning);"><?= $expiring_soon ?></div>
    </div>
</div>

<!-- Filters Card -->
<div class="data-card" style="margin-bottom: 24px; padding: 20px;">
    <form method="GET" action="<?= function_exists('base_url') ? base_url('reseller/manage_customers') : '' ?>" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; align-items: end;">
        <div class="form-group" style="margin: 0;">
            <label style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px; display: block;">Search Customer</label>
            <div style="position: relative;">
                <i class="fa fa-search" style="position: absolute; left: 14px; top: 14px; color: var(--text-muted);"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name, Phone, or Username..." 
                       style="width: 100%; padding: 12px 12px 12px 40px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: 10px; color: var(--text-primary); font-size: 14px;">
            </div>
        </div>

        <div class="form-group" style="margin: 0;">
            <label style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px; display: block;">Connection Type</label>
            <select name="type" style="width: 100%; padding: 12px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: 10px; color: var(--text-primary); font-size: 14px; cursor: pointer;">
                <option value="all" <?= $filter_type == 'all' ? 'selected' : '' ?>>All Patterns</option>
                <option value="pppoe" <?= $filter_type == 'pppoe' ? 'selected' : '' ?>>PPPoE Clients</option>
                <option value="hotspot" <?= $filter_type == 'hotspot' ? 'selected' : '' ?>>Hotspot Users</option>
            </select>
        </div>

        <div class="form-group" style="margin: 0;">
            <label style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px; display: block;">Sub. Status</label>
            <select name="status" style="width: 100%; padding: 12px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: 10px; color: var(--text-primary); font-size: 14px; cursor: pointer;">
                <option value="all" <?= $filter_status == 'all' ? 'selected' : '' ?>>All Statuses</option>
                <option value="active" <?= $filter_status == 'active' ? 'selected' : '' ?>>Active Only</option>
                <option value="expired" <?= $filter_status == 'expired' ? 'selected' : '' ?>>Expired / Inactive</option>
            </select>
        </div>

        <div style="display: flex; gap: 8px;">
            <button type="submit" class="btn-primary" style="flex: 1; padding: 12px 20px; border-radius: 10px; font-weight: 700; border: none; cursor: pointer; color: white; background: var(--accent-primary);">
                <i class="fa fa-filter"></i> APPLY
            </button>
            <a href="<?= function_exists('base_url') ? base_url('reseller/manage_customers') : 'manage_customers.php' ?>" style="padding: 12px 20px; background: var(--bg-elevated); color: var(--text-primary); text-decoration: none; border-radius: 10px; border: 1px solid var(--border-color); font-size: 14px;"><i class="fa fa-refresh"></i></a>
        </div>
    </form>
</div>

<div class="data-card">
    <div class="card-header" style="background: rgba(255,255,255,0.01); border-bottom: 1px solid var(--border-color);">
        <h3 class="card-title">
            <i class="fa fa-users" style="margin-right: 10px; color: var(--accent-primary);"></i>
            Customer Directory (<?= $total_filtered ?>)
        </h3>
    </div>

    <div class="card-body" style="padding: 0;">
        <div class="table-wrapper">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th style="padding-left: 24px;">CUSTOMER IDENTITY</th>
                        <th class="hide-mobile">USERNAME</th>
                        <th class="hide-tablet">CURRENT PLAN</th>
                        <th>EXPIRATION</th>
                        <th class="hide-mobile">STATUS</th>
                        <th style="text-align: right; padding-right: 24px;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 100px 20px;">
                                <div style="background: var(--bg-elevated); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                                    <i class="fa fa-search-minus" style="font-size: 32px; color: var(--text-muted);"></i>
                                </div>
                                <h3 style="color: var(--text-primary); margin-bottom: 8px;">No Results Found</h3>
                                <p style="color: var(--text-muted); font-size: 14px; max-width: 300px; margin: 0 auto;">We couldn't find any customers matching your current filters. Try adjusting your search or filters.</p>
                                <a href="<?= function_exists('base_url') ? base_url('reseller/manage_customers') : 'manage_customers.php' ?>" style="display: inline-block; margin-top: 20px; color: var(--accent-primary); font-weight: 700; text-decoration: none;">Clear all filters</a>
                            </td>
                        </tr>
                    <?php else:
                        foreach ($customers as $c):
                            $expired = $c['expiry_date'] && strtotime($c['expiry_date']) < time();
                            $is_pppoe = ($c['connection_type'] === 'pppoe');
                            $fullname = htmlspecialchars($c['fullname'] ?: $c['username']);
                            ?>
                            <tr style="transition: background 0.2s;">
                                <td style="padding-left: 24px;">
                                    <div style="display: flex; align-items: center; gap: 16px;">
                                        <div style="background: <?= $is_pppoe ? 'rgba(16, 185, 129, 0.1)' : 'rgba(99, 102, 241, 0.1)' ?>; width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: <?= $is_pppoe ? 'var(--accent-success)' : 'var(--accent-primary)' ?>; font-size: 18px;">
                                            <i class="fa <?= $is_pppoe ? 'fa-server' : 'fa-wifi' ?>"></i>
                                        </div>
                                        <div>
                                            <div style="font-weight: 700; color: var(--text-primary); font-size: 14px; margin-bottom: 2px;">
                                                <?= $fullname ?>
                                            </div>
                                            <div style="font-size: 11px; color: var(--text-muted); font-weight: 600;">
                                                <i class="fa fa-phone" style="margin-right: 4px;"></i> <?= htmlspecialchars($c['phone'] ?: 'No Phone') ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="hide-mobile">
                                    <span style="font-family: 'JetBrains Mono', monospace; font-size: 13px; font-weight: 600; color: var(--text-secondary); background: var(--bg-elevated); padding: 4px 8px; border-radius: 6px;">
                                        <?= htmlspecialchars($c['username'] ?? '') ?>
                                    </span>
                                </td>
                                <td class="hide-tablet">
                                    <div style="font-weight: 700; color: var(--text-primary); font-size: 13px; margin-bottom: 2px;">
                                        <?= htmlspecialchars($c['current_profile'] ?: 'No Recent Pack') ?>
                                    </div>
                                    <span class="badge" style="font-size: 9px; padding: 2px 6px; background: rgba(255,255,255,0.05); border: 1px solid var(--border-color); color: var(--text-muted);">
                                        <?= strtoupper(htmlspecialchars($c['connection_type'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-size: 13px; font-weight: 700; color: <?= $expired ? '#ef4444' : 'var(--text-primary)' ?>;">
                                        <?= $c['expiry_date'] ? date("d M, Y", strtotime($c['expiry_date'])) : 'Never Expire' ?>
                                    </div>
                                    <div style="font-size: 10px; color: var(--text-muted); font-weight: 600;">
                                        <?= $c['expiry_date'] ? date("h:i A", strtotime($c['expiry_date'])) : '--:--' ?>
                                    </div>
                                </td>
                                <td class="hide-mobile">
                                    <?php if ($expired || $c['status'] == 'inactive'): ?>
                                        <div style="display: flex; align-items: center; gap: 6px; color: #ef4444; font-size: 11px; font-weight: 800;">
                                            <span style="width: 8px; height: 8px; border-radius: 50%; background: #ef4444; box-shadow: 0 0 8px #ef4444;"></span> EXPIRED
                                        </div>
                                    <?php else: ?>
                                        <div style="display: flex; align-items: center; gap: 6px; color: #10b981; font-size: 11px; font-weight: 800;">
                                            <span style="width: 8px; height: 8px; border-radius: 50%; background: #10b981; box-shadow: 0 0 8px #10b981;"></span> ACTIVE
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right; padding-right: 24px;">
                                    <div style="display: flex; justify-content: flex-end; align-items: center; gap: 8px;">
                                        <button class="back-btn-responsive" onclick="syncToMikrotik('<?= htmlspecialchars($c['username']) ?>', this)"
                                                title="Sync to MikroTik"
                                                style="width: 36px; height: 36px; background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;">
                                            <i class="fa fa-refresh"></i>
                                        </button>
                                        <button class="back-btn-responsive" onclick="window.location.href='<?= function_exists('base_url') ? base_url('reseller/recharge?user=' . $c['username']) : 'recharge.php?user=' . $c['username'] ?>'"
                                                style="padding: 10px 20px; background: var(--accent-primary); color: white; border: none; border-radius: 12px; font-size: 13px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 10px; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); box-shadow: 0 4px 15px rgba(99, 102, 241, 0.25);">
                                            <span class="btn-text">RECHARGE</span> <i class="fa fa-bolt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <?php if ($total_pages > 1): ?>
        <div style="display: flex; justify-content: center; align-items: center; gap: 12px; padding: 30px; border-top: 1px solid var(--border-color);">
            <?php 
                $query_params = $_GET;
                function getPageUrl($p, $params) {
                    $params['page'] = $p;
                    $base = function_exists('base_url') ? base_url('reseller/manage_customers') : '';
                    return $base . '?' . http_build_query($params);
                }
            ?>
            
            <?php if ($p_num > 1): ?>
                <a href="<?= getPageUrl($p_num - 1, $query_params) ?>" style="width: 40px; height: 40px; background: var(--bg-elevated); color: var(--text-primary); text-decoration: none; border-radius: 12px; border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; transition: 0.2s;"><i class="fa fa-chevron-left"></i></a>
            <?php endif; ?>
            
            <div style="background: var(--bg-elevated); padding: 8px 16px; border-radius: 12px; border: 1px solid var(--border-color); font-size: 13px; font-weight: 700; color: var(--text-primary);">
                Page <?= $p_num ?> <span style="color: var(--text-muted); font-weight: 500; margin: 0 4px;">of</span> <?= $total_pages ?>
            </div>
            
            <?php if ($p_num < $total_pages): ?>
                <a href="<?= getPageUrl($p_num + 1, $query_params) ?>" style="width: 40px; height: 40px; background: var(--bg-elevated); color: var(--text-primary); text-decoration: none; border-radius: 12px; border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; transition: 0.2s;"><i class="fa fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Sync Progress Modal -->
<div id="syncModal" class="wizard-overlay" style="display: none; align-items: center; justify-content: center; z-index: 9999;">
    <div class="wizard-modal" style="max-width: 450px; width: 90%;">
        <div class="wizard-header" style="justify-content: center; padding: 20px;">
            <h3 class="card-title" style="margin: 0;"><i class="fa fa-refresh" style="color: #10b981; margin-right: 10px;"></i>MikroTik Sync</h3>
        </div>
        <div class="wizard-body" style="padding: 30px 20px; text-align: center;">
            <div id="sync-processing">
                <i class="fa fa-refresh fa-spin" style="font-size: 48px; color: #10b981; margin-bottom: 20px;"></i>
                <h4 style="margin-bottom: 10px;">Synchronizing Customer...</h4>
                <p style="color: var(--text-muted); font-size: 13px;">Please wait while we update this customer on your MikroTik router.</p>
            </div>
            <div id="sync-result" style="display: none;">
                <div id="sync-success-icon"><i class="fa fa-check-circle" style="font-size: 64px; color: #10b981; margin-bottom: 20px;"></i></div>
                <div id="sync-error-icon" style="display: none;"><i class="fa fa-times-circle" style="font-size: 64px; color: #ef4444; margin-bottom: 20px;"></i></div>
                <h3 id="sync-status-title" style="margin-bottom: 10px;">Completed!</h3>
                <p id="sync-message" style="color: var(--text-muted); font-size: 13px; margin-bottom: 20px;"></p>
                <button onclick="closeSyncModal()" style="width: 100%; padding: 12px; background: var(--bg-elevated); color: var(--text-primary); border: 1px solid var(--border-color); border-radius: 8px; font-weight: 700; cursor: pointer;">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    function syncToMikrotik(username, btn) {
        if (!username) return;
        
        const modal = document.getElementById('syncModal');
        const processing = document.getElementById('sync-processing');
        const result = document.getElementById('sync-result');
        const icon = btn ? btn.querySelector('i') : null;

        modal.style.display = 'flex';
        processing.style.display = 'block';
        result.style.display = 'none';
        
        if (icon) icon.classList.add('fa-spin');

        $.ajax({
            url: '<?= function_exists("base_url") ? base_url("backup/reseller/api/sync_customers.php") : "api/sync_customers.php" ?>',
            method: 'POST',
            data: { username: username },
            dataType: 'json',
            success: function(res) {
                processing.style.display = 'none';
                result.style.display = 'block';
                
                if (res.success && res.stats.synced > 0) {
                    document.getElementById('sync-status-title').innerText = "Sync Completed!";
                    document.getElementById('sync-status-title').style.color = "";
                    document.getElementById('sync-success-icon').style.display = 'block';
                    document.getElementById('sync-error-icon').style.display = 'none';
                    document.getElementById('sync-message').innerText = "Customer '" + username + "' has been successfully synchronized.";
                } else if (res.success && res.stats.errors > 0) {
                    document.getElementById('sync-status-title').innerText = "Sync Alert";
                    document.getElementById('sync-status-title').style.color = "#f59e0b";
                    document.getElementById('sync-success-icon').style.display = 'none';
                    document.getElementById('sync-error-icon').style.display = 'block';
                    document.getElementById('sync-error-icon').querySelector('i').style.color = "#f59e0b";
                    document.getElementById('sync-message').innerText = res.error_details ? res.error_details[0] : "There was a problem syncing this customer.";
                } else {
                    document.getElementById('sync-status-title').innerText = "Sync Failed";
                    document.getElementById('sync-status-title').style.color = "#ef4444";
                    document.getElementById('sync-success-icon').style.display = 'none';
                    document.getElementById('sync-error-icon').style.display = 'block';
                    document.getElementById('sync-error-icon').querySelector('i').style.color = "#ef4444";
                    document.getElementById('sync-message').innerText = res.error || "An error occurred during synchronization.";
                }
            },
            error: function() {
                processing.style.display = 'none';
                result.style.display = 'block';
                document.getElementById('sync-status-title').innerText = "System Error";
                document.getElementById('sync-status-title').style.color = "#ef4444";
                document.getElementById('sync-success-icon').style.display = 'none';
                document.getElementById('sync-error-icon').style.display = 'block';
                document.getElementById('sync-message').innerText = "Could not reach the server. Please try again later.";
            },
            complete: function() {
                if (icon) icon.classList.remove('fa-spin');
            }
        });
    }

    function closeSyncModal() {
        document.getElementById('syncModal').style.display = 'none';
    }
</script>

<?php 
if (file_exists(__DIR__ . '/layout-footer.php')) {
    include('layout-footer.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-footer.php')) {
    include(APPPATH . 'Views/reseller/layout-footer.php');
}
?>
