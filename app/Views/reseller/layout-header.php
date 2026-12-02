<?php
// Modern Layout Header - Include after header.php
?>

<!-- Modern Navbar -->
<nav class="modern-navbar">
    <div style="display: flex; align-items: center; gap: 16px;">
        <button class="nav-icon-btn menu-toggle" id="menuToggle">
            <i class="fa fa-bars"></i>
        </button>
        <a href="<?= function_exists('base_url') ? base_url('reseller/dashboard') : 'dashboard.php' ?>" class="navbar-brand">
            <img src="<?= function_exists('base_url') ? base_url($logo_path ?? 'assets/img/logo.png') : '../' . ($logo_path ?? 'assets/img/logo.png') ?>" alt="Logo" width="40" height="40" style="object-fit: cover; border-radius: 8px;">
        </a>

        <!-- PWA Install Button (Hidden by default) -->
        <button id="pwaInstallBtn" class="nav-icon-btn pwa-install-btn" style="display: none; color: var(--primary);"
            title="Install App" onclick="installPWA()">
            <i class="fa fa-download"></i>
        </button>

        <!-- Router Status Indicator -->
        <div class="router-status"
            style="display: flex; align-items: center; gap: 8px; padding: 6px 12px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 20px;">
            <div
                style="width: 8px; height: 8px; border-radius: 50%; background: #10b981; box-shadow: 0 0 8px #10b981; animation: pulse 2s infinite;">
            </div>
            <span class="status-text"
                style="font-size: 11px; font-weight: 700; color: #10b981; text-transform: uppercase; letter-spacing: 0.5px;">Router Online</span>
        </div>
    </div>

    <div class="navbar-actions">
        <?php if (isset($_SESSION['impersonator'])): ?>
            <a href="<?= function_exists('base_url') ? base_url('process/back_to_admin') : '../process/back_to_admin.php' ?>" class="btn btn-sm bg-success back-btn-responsive"
                style="display: flex; align-items: center; gap: 8px; border-radius: 20px; padding: 6px 16px; margin-right: 10px; font-weight: 600;">
                <i class="fa fa-undo"></i> <span class="btn-text">Back to Admin</span>
            </a>
        <?php elseif (isset($_SESSION['original_company_user_id'])): ?>
            <a href="<?= function_exists('base_url') ? base_url('reseller/revert_to_company') : 'revert_to_company.php' ?>" class="btn btn-sm bg-warning back-btn-responsive"
                style="display: flex; align-items: center; gap: 8px; border-radius: 20px; padding: 6px 16px; margin-right: 10px; font-weight: 600; color: #1e293b; background: #fbbf24; text-decoration: none;">
                <i class="fa fa-arrow-left"></i> <span class="btn-text">Back to Company Admin</span>
            </a>
        <?php endif; ?>

        <!-- Cache Clear Button (Mobile Only) -->
        <button onclick="clearAppCache()" class="nav-icon-btn hide-desktop" title="Clear Cache" style="color: var(--accent-warning);">
            <i class="fa fa-refresh"></i>
        </button>

        <a href="<?= function_exists('base_url') ? base_url('logout') : '../admin/logout.php' ?>" class="nav-icon-btn" title="Logout">
            <i class="fa fa-power-off"></i>
        </a>
    </div>
</nav>

<script>
    async function clearAppCache() {
        if (!confirm('Clear mobile app cache and refresh?')) return;
        
        localStorage.clear();
        sessionStorage.clear();
        
        if ('caches' in window) {
            try {
                const cacheNames = await caches.keys();
                await Promise.all(cacheNames.map(name => caches.delete(name)));
            } catch (e) {
                console.error("Cache purge error:", e);
            }
        }
        
        window.location.href = window.location.pathname + '?refresh=' + Date.now();
    }
</script>

<!-- Modern Sidebar -->
<aside class="modern-sidebar" id="sidebar">
    <div class="sidebar-profile">
        <div class="profile-avatar">
            <?= strtoupper(substr($user ?? 'RE', 0, 2)) ?>
        </div>
        <div class="profile-name"><?= ucfirst($user ?? 'Reseller') ?></div>
        <div class="profile-role">Premium Reseller</div>
    </div>

    <nav class="sidebar-menu">
        <a href="<?= function_exists('base_url') ? base_url('reseller/dashboard') : 'dashboard.php' ?>" class="menu-item <?= (($active_page ?? '') == 'dashboard') ? 'active' : '' ?>">
            <i class="fa fa-th-large"></i>
            <span>Dashboard</span>
        </a>
        <a href="<?= function_exists('base_url') ? base_url('reseller/recharge') : 'recharge.php' ?>" class="menu-item <?= (($active_page ?? '') == 'recharge') ? 'active' : '' ?>">
            <i class="fa fa-bolt"></i>
            <span>Recharge</span>
        </a>
        <a href="<?= function_exists('base_url') ? base_url('reseller/inventory') : 'inventory.php' ?>" class="menu-item <?= (($active_page ?? '') == 'inventory') ? 'active' : '' ?>">
            <i class="fa fa-archive"></i>
            <span>Inventory</span>
        </a>
        <a href="<?= function_exists('base_url') ? base_url('reseller/history') : 'history.php' ?>" class="menu-item <?= (($active_page ?? '') == 'history') ? 'active' : '' ?>">
            <i class="fa fa-history"></i>
            <span>Sales History</span>
        </a>
        <a href="<?= function_exists('base_url') ? base_url('reseller/reports') : 'reports.php' ?>" class="menu-item <?= (($active_page ?? '') == 'reports') ? 'active' : '' ?>">
            <i class="fa fa-line-chart"></i>
            <span>Financial Reports</span>
        </a>
        <a href="<?= function_exists('base_url') ? base_url('reseller/purchase_history') : 'purchase_history.php' ?>" class="menu-item <?= (($active_page ?? '') == 'purchase_history') ? 'active' : '' ?>">
            <i class="fa fa-shopping-cart"></i>
            <span>Purchase History</span>
        </a>
        <div style="border-top: 1px solid rgba(255,255,255,0.05); margin: 8px 16px;"></div>
        <a href="<?= function_exists('base_url') ? base_url('reseller/add_customer') : 'add_customer.php' ?>" class="menu-item <?= (($active_page ?? '') == 'add_customer') ? 'active' : '' ?>">
            <i class="fa fa-user-plus"></i>
            <span>Register Customer</span>
        </a>
        <a href="<?= function_exists('base_url') ? base_url('reseller/settings') : 'settings.php' ?>" class="menu-item <?= (($active_page ?? '') == 'settings') ? 'active' : '' ?>">
            <i class="fa fa-cog"></i>
            <span>Account Settings</span>
        </a>
        <a href="<?= function_exists('base_url') ? base_url('reseller/manage_customers') : 'manage_customers.php' ?>" class="menu-item <?= (($active_page ?? '') == 'manage_customers') ? 'active' : '' ?>">
            <i class="fa fa-users"></i>
            <span>Customer List</span>
        </a>
        <a href="javascript:void(0)" onclick="installPWA()" class="menu-item pwa-install-btn" style="background: linear-gradient(135deg, rgba(139, 92, 246, 0.15) 0%, rgba(124, 58, 237, 0.15) 100%); border: 1px solid rgba(139, 92, 246, 0.3); color: #a78bfa; margin-top: 10px;">
            <i class="fas fa-download" style="color: #8b5cf6;"></i>
            <span>Install App (PWA)</span>
        </a>
    </nav>
</aside>

<!-- Main Content -->
<main class="main-content">

    <script>
        // Live Monitoring Logic
        function updateRouterStatus() {
            $.ajax({
                url: '<?= function_exists("base_url") ? base_url("reseller/aload") : "aload.php" ?>?load=stats',
                method: 'GET',
                dataType: 'json',
                timeout: 15000, 
                success: function (data) {
                    const statusDiv = document.querySelector('.router-status');
                    if (statusDiv) {
                        const dot = statusDiv.querySelector('div');
                        const text = statusDiv.querySelector('span');

                        if (data && data.connected) {
                            statusDiv.style.background = 'rgba(16, 185, 129, 0.1)';
                            statusDiv.style.borderColor = 'rgba(16, 185, 129, 0.3)';
                            dot.style.background = '#10b981';
                            dot.style.boxShadow = '0 0 8px #10b981';
                            text.innerText = 'Router Online';
                            text.style.color = '#10b981';
                        } else {
                            statusDiv.style.background = 'rgba(239, 68, 68, 0.1)';
                            statusDiv.style.borderColor = 'rgba(239, 68, 68, 0.3)';
                            dot.style.background = '#ef4444';
                            dot.style.boxShadow = '0 0 8px #ef4444';
                            text.innerText = 'Router Offline';
                            text.style.color = '#ef4444';
                        }
                    }

                    $(document).trigger('statsUpdated', data);
                },
                error: function (xhr, status, error) {
                    console.error("Stats fetch error:", status, error);
                    const statusDiv = document.querySelector('.router-status');
                    if (statusDiv) {
                        const text = statusDiv.querySelector('span');
                        if (text && text.innerText !== 'Router Online') {
                            const dot = statusDiv.querySelector('div');
                            statusDiv.style.background = 'rgba(239, 68, 68, 0.1)';
                            statusDiv.style.borderColor = 'rgba(239, 68, 68, 0.3)';
                            dot.style.background = '#ef4444';
                            dot.style.boxShadow = '0 0 8px #ef4444';
                            text.innerText = 'Service Error';
                            text.style.color = '#ef4444';
                        }
                    }

                    $(document).trigger('statsUpdated', { connected: false, error: true });
                }
            });
        }

        $(document).ready(function () {
            function startPoll() {
                updateRouterStatus();
                setTimeout(startPoll, 25000); 
            }
            setTimeout(startPoll, 1000);
        });
    </script>
