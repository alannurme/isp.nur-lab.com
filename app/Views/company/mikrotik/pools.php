<?php
// company/mikrotik/pools.php
$router       = $router ?? [];
$pools        = $pools ?? [];
$success      = $success ?? null;
$error        = $error ?? null;
$current_page = 'pools.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IP Pools | MikroTik Manager</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        .pool-card {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 1.8rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            width: 100%;
        }
        .pool-card:hover {
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
        }
        .pool-form-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .pool-input {
            width: 100%;
            background: rgba(15, 23, 42, 0.3) !important;
            border: 1px solid var(--glass-border) !important;
            color: #fff !important;
            padding: 12px 16px !important;
            border-radius: 10px !important;
            font-size: 0.9rem !important;
            margin-top: 6px !important;
            transition: all 0.2s ease;
        }
        .pool-input:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.15) !important;
        }
        .pool-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .pool-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 22px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s ease;
            text-decoration: none;
            border: none;
        }
        .pool-btn-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%) !important;
            color: #fff !important;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2) !important;
        }
        .pool-btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.3) !important;
        }
        .pool-table {
            width: 100%;
            border-collapse: collapse;
        }
        .pool-table th {
            padding: 14px 18px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #94a3b8;
            border-bottom: 1px solid var(--glass-border);
            text-align: left;
            letter-spacing: 0.5px;
        }
        .pool-table td {
            padding: 16px 18px;
            font-size: 0.9rem;
            color: #cbd5e1;
            border-bottom: 1px solid rgba(255,255,255,0.03);
        }
        .pool-action-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: #94a3b8;
            padding: 6px;
            font-size: 1rem;
            border-radius: 6px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .pool-action-btn:hover {
            background: rgba(255,255,255,0.05);
        }
        .pool-action-edit:hover {
            color: #fbbf24;
        }
        .pool-action-delete:hover {
            color: #ef4444;
        }
        /* Custom modal styles */
        .pool-modal {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(8px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.25s ease;
        }
        .pool-modal.active {
            display: flex;
            opacity: 1;
        }
        .pool-modal-box {
            background: #1e293b;
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            width: 100%;
            max-width: 480px;
            padding: 2rem;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
            transform: scale(0.95);
            transition: transform 0.25s ease;
        }
        .pool-modal.active .pool-modal-box {
            transform: scale(1);
        }
    </style>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>

    <main class="main-content">
        <header style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <div>
                <h2 style="font-size: 26px; font-weight: 700; background: linear-gradient(135deg, #fff 0%, #a5b4fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    <a href="<?= function_exists('base_url') ? base_url('company/mikrotik/interfaces') : 'interfaces.php' ?>" style="color: #94a3b8; text-decoration: none; margin-right: 12px;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#94a3b8'"><i class="fas fa-arrow-left"></i></a>
                    IP Pools
                </h2>
                <p style="color: var(--text-muted); font-size: 14px; margin-top: 4px;">Manage IP address pools for DHCP, PPPoE and Hotspot services on router <strong><?= htmlspecialchars($router['name'] ?? '') ?></strong></p>
            </div>
            
            <button onclick="openAddModal()" class="pool-btn pool-btn-primary">
                <i class="fas fa-plus-circle"></i> Create IP Pool
            </button>
        </header>

        <?php if ($success): ?>
            <div style="padding: 14px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 10px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2); font-weight: 500;">
                <i class="fas fa-check-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="padding: 14px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 10px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2); font-weight: 500;">
                <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div style="margin-top: 1.5rem; width: 100%;">
            <!-- Pools Table Card (Full Width) -->
            <div class="pool-card">
                <h3 class="pool-form-title" style="margin-bottom: 1.5rem; font-size: 18px; font-weight: 700; color: #fff;"><i class="fas fa-water" style="color: #38bdf8; margin-right: 8px;"></i> Active IP Pools</h3>
                <div style="overflow-x: auto;">
                    <table class="pool-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>IP Ranges</th>
                                <th style="text-align: right; width: 100px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($pools) > 0): ?>
                                <?php foreach ($pools as $pool): ?>
                                    <tr>
                                        <td style="font-weight: 700; color: #fff;"><?= htmlspecialchars($pool['name'] ?? '') ?></td>
                                        <td>
                                            <code style="background: rgba(56, 189, 248, 0.1); padding: 4px 8px; border-radius: 6px; color: #38bdf8; font-family: monospace; font-size: 0.85rem;">
                                                <?= htmlspecialchars($pool['ranges'] ?? '-') ?>
                                            </code>
                                        </td>
                                        <td style="text-align: right;">
                                            <div style="display: inline-flex; gap: 8px;">
                                                <button onclick="openEditModal('<?= htmlspecialchars(addslashes($pool['.id'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($pool['name'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($pool['ranges'] ?? '')) ?>')" class="pool-action-btn pool-action-edit" title="Edit IP Pool">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this IP Pool?')">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="pool_id" value="<?= htmlspecialchars($pool['.id'] ?? '') ?>">
                                                    <button type="submit" class="pool-action-btn pool-action-delete" title="Delete IP Pool">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 3rem; color: #64748b; font-style: italic;">
                                        <i class="fas fa-water" style="display: block; font-size: 2rem; margin-bottom: 0.8rem; opacity: 0.3;"></i>
                                        No IP pools found on router
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Add Pool Modal -->
    <div id="addModal" class="pool-modal">
        <div class="pool-modal-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">
                <h3 style="color: #fff; font-size: 1.2rem; font-weight: 700; margin: 0;"><i class="fas fa-plus-circle" style="color: #6366f1; margin-right: 8px;"></i> Create IP Pool</h3>
                <button onclick="closeAddModal()" style="background: none; border: none; color: #94a3b8; font-size: 1.4rem; cursor: pointer;">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div style="margin-bottom: 1.2rem;">
                    <label class="pool-label">Pool Name</label>
                    <input type="text" name="name" class="pool-input" placeholder="e.g. pool-pppoe" required>
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <label class="pool-label">IP Ranges</label>
                    <input type="text" name="ranges" class="pool-input" placeholder="e.g. 192.168.10.10-192.168.10.250" required>
                    <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 6px; line-height: 1.4;">Format: 192.168.10.10-192.168.10.250 (Separate multiple ranges with commas)</small>
                </div>
                
                <div style="display: flex; gap: 12px; justify-content: flex-end;">
                    <button type="button" onclick="closeAddModal()" class="pool-btn" style="background: rgba(255,255,255,0.05); color: #cbd5e1; border: 1px solid var(--glass-border); margin: 0;">Cancel</button>
                    <button type="submit" class="pool-btn pool-btn-primary" style="margin: 0;">Add Pool</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Pool Modal -->
    <div id="editModal" class="pool-modal">
        <div class="pool-modal-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">
                <h3 style="color: #fff; font-size: 1.2rem; font-weight: 700; margin: 0;"><i class="fas fa-edit" style="color: #fbbf24; margin-right: 8px;"></i> Edit IP Pool</h3>
                <button onclick="closeEditModal()" style="background: none; border: none; color: #94a3b8; font-size: 1.4rem; cursor: pointer;">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="pool_id" id="editPoolId">
                
                <div style="margin-bottom: 1.2rem;">
                    <label class="pool-label">Pool Name</label>
                    <input type="text" name="name" id="editPoolName" class="pool-input" required>
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <label class="pool-label">IP Ranges</label>
                    <input type="text" name="ranges" id="editPoolRanges" class="pool-input" required>
                </div>
                
                <div style="display: flex; gap: 12px; justify-content: flex-end;">
                    <button type="button" onclick="closeEditModal()" class="pool-btn" style="background: rgba(255,255,255,0.05); color: #cbd5e1; border: 1px solid var(--glass-border); margin: 0;">Cancel</button>
                    <button type="submit" class="pool-btn pool-btn-primary" style="margin: 0;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            const modal = document.getElementById('addModal');
            modal.classList.add('active');
        }

        function closeAddModal() {
            const modal = document.getElementById('addModal');
            modal.classList.remove('active');
        }

        function openEditModal(id, name, ranges) {
            document.getElementById('editPoolId').value = id;
            document.getElementById('editPoolName').value = name;
            document.getElementById('editPoolRanges').value = ranges;
            
            const modal = document.getElementById('editModal');
            modal.classList.add('active');
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            modal.classList.remove('active');
        }

        window.onclick = function(event) {
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');
            if (event.target === addModal) {
                closeAddModal();
            }
            if (event.target === editModal) {
                closeEditModal();
            }
        }
    </script>
</body>

</html>