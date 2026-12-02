<?php
// company/mikrotik/dns.php
$router         = $router ?? [];
$dns_config     = $dns_config ?? null;
$static_entries = $static_entries ?? [];
$success        = $success ?? null;
$error          = $error ?? null;
$current_page   = 'dns.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DNS Settings | MikroTik Manager</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        .dns-card {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 1.8rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            width: 100%;
        }
        .dns-card:hover {
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
        }
        .dns-form-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .dns-input {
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
        .dns-input:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.15) !important;
        }
        .dns-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .dns-btn {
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
        .dns-btn-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%) !important;
            color: #fff !important;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2) !important;
        }
        .dns-btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.3) !important;
        }
        .dns-btn-outline {
            background: rgba(255, 255, 255, 0.03) !important;
            border: 1px solid var(--glass-border) !important;
            color: #e2e8f0 !important;
        }
        .dns-btn-outline:hover {
            background: rgba(255, 255, 255, 0.08) !important;
            color: #fff !important;
            transform: translateY(-1px);
        }
        .dns-table {
            width: 100%;
            border-collapse: collapse;
        }
        .dns-table th {
            padding: 14px 18px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #94a3b8;
            border-bottom: 1px solid var(--glass-border);
            text-align: left;
            letter-spacing: 0.5px;
        }
        .dns-table td {
            padding: 16px 18px;
            font-size: 0.9rem;
            color: #cbd5e1;
            border-bottom: 1px solid rgba(255,255,255,0.03);
        }
        .dns-action-btn {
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
        .dns-action-btn:hover {
            background: rgba(255,255,255,0.05);
        }
        .dns-action-edit:hover {
            color: #fbbf24;
        }
        .dns-action-delete:hover {
            color: #ef4444;
        }
        /* Custom modal styles */
        .dns-modal {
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
        .dns-modal.active {
            display: flex;
            opacity: 1;
        }
        .dns-modal-box {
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
        .dns-modal.active .dns-modal-box {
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
                    DNS Settings
                </h2>
                <p style="color: var(--text-muted); font-size: 14px; margin-top: 4px;">Configure MikroTik DNS cache servers and static IP mappings for router <strong><?= htmlspecialchars($router['name'] ?? '') ?></strong></p>
            </div>
            
            <div style="display: flex; gap: 12px;">
                <button onclick="openConfigModal()" class="dns-btn dns-btn-outline">
                    <i class="fas fa-sliders-h"></i> DNS Configuration
                </button>
                <button onclick="openAddModal()" class="dns-btn dns-btn-primary">
                    <i class="fas fa-plus-circle"></i> Create Static DNS
                </button>
            </div>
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

        <!-- Active DNS Servers Info Banner -->
        <?php if ($dns_config): ?>
            <div class="dns-card" style="margin-bottom: 1.5rem; padding: 1.2rem 1.8rem; background: rgba(99, 102, 241, 0.05); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="background: rgba(99, 102, 241, 0.1); padding: 12px; border-radius: 12px; color: #a5b4fc; font-size: 1.4rem;">
                        <i class="fas fa-server"></i>
                    </div>
                    <div>
                        <div class="dns-label" style="font-size: 0.75rem;">Active DNS Servers</div>
                        <div style="color: #fff; font-weight: 700; font-size: 1.05rem; margin-top: 2px;">
                            <?= htmlspecialchars($dns_config['servers'] ?: 'No servers configured') ?>
                        </div>
                    </div>
                </div>
                <div>
                    <span class="dns-label" style="font-size: 0.75rem; margin-right: 8px;">Allow Remote Requests:</span>
                    <?php if (isset($dns_config['allow-remote-requests']) && $dns_config['allow-remote-requests'] === 'yes'): ?>
                        <span style="background: rgba(16, 185, 129, 0.1); color: #34d399; font-size: 0.8rem; font-weight: 700; padding: 4px 10px; border-radius: 6px; border: 1px solid rgba(16, 185, 129, 0.2);"><i class="fas fa-check-circle"></i> Enabled</span>
                    <?php else: ?>
                        <span style="background: rgba(239, 68, 68, 0.1); color: #f87171; font-size: 0.8rem; font-weight: 700; padding: 4px 10px; border-radius: 6px; border: 1px solid rgba(239, 68, 68, 0.2);"><i class="fas fa-times-circle"></i> Disabled</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div style="width: 100%;">
            <!-- Static DNS Table Card (Full Width) -->
            <div class="dns-card">
                <h3 class="dns-form-title" style="margin-bottom: 1.5rem; font-size: 18px; font-weight: 700; color: #fff;"><i class="fas fa-list" style="color: #38bdf8; margin-right: 8px;"></i> Static DNS Entries</h3>
                <div style="overflow-x: auto;">
                    <table class="dns-table">
                        <thead>
                            <tr>
                                <th>Domain Name</th>
                                <th>IP Address</th>
                                <th style="text-align: right; width: 100px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($static_entries) > 0): ?>
                                <?php foreach ($static_entries as $entry): ?>
                                    <tr>
                                        <td style="font-weight: 700; color: #fff;"><?= htmlspecialchars($entry['name'] ?? '') ?></td>
                                        <td>
                                            <code style="background: rgba(56, 189, 248, 0.1); padding: 4px 8px; border-radius: 6px; color: #38bdf8; font-family: monospace; font-size: 0.85rem;">
                                                <?= htmlspecialchars($entry['address'] ?? '-') ?>
                                            </code>
                                        </td>
                                        <td style="text-align: right;">
                                            <div style="display: inline-flex; gap: 8px;">
                                                <button onclick="openEditModal('<?= htmlspecialchars(addslashes($entry['.id'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($entry['name'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($entry['address'] ?? '')) ?>')" class="dns-action-btn dns-action-edit" title="Edit DNS Entry">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this static DNS entry?')">
                                                    <input type="hidden" name="action" value="delete_static">
                                                    <input type="hidden" name="entry_id" value="<?= htmlspecialchars($entry['.id'] ?? '') ?>">
                                                    <button type="submit" class="dns-action-btn dns-action-delete" title="Delete DNS Entry">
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
                                        <i class="fas fa-project-diagram" style="display: block; font-size: 2rem; margin-bottom: 0.8rem; opacity: 0.3;"></i>
                                        No static DNS entries found on router
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Configure DNS Servers Modal -->
    <div id="configModal" class="dns-modal">
        <div class="dns-modal-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">
                <h3 style="color: #fff; font-size: 1.2rem; font-weight: 700; margin: 0;"><i class="fas fa-sliders-h" style="color: #a5b4fc; margin-right: 8px;"></i> DNS Settings</h3>
                <button onclick="closeConfigModal()" style="background: none; border: none; color: #94a3b8; font-size: 1.4rem; cursor: pointer;">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="update_servers">
                
                <div style="margin-bottom: 1.2rem;">
                    <label class="dns-label">DNS Servers (comma-separated)</label>
                    <input type="text" name="servers" class="dns-input" value="<?= htmlspecialchars($dns_config['servers'] ?? '8.8.8.8,8.8.4.4') ?>" placeholder="e.g. 8.8.8.8,8.8.4.4" required>
                    <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 6px;">Multiple servers can be separated by commas.</small>
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: flex; align-items: center; gap: 12px; cursor: pointer; color: #cbd5e1; font-weight: 500; font-size: 0.9rem;">
                        <input type="checkbox" name="allow_remote" style="width: 18px; height: 18px; accent-color: #6366f1;" <?= (isset($dns_config['allow-remote-requests']) && $dns_config['allow-remote-requests'] === 'yes') ? 'checked' : '' ?>>
                        <span>Allow Remote Requests</span>
                    </label>
                </div>
                
                <div style="display: flex; gap: 12px; justify-content: flex-end;">
                    <button type="button" onclick="closeConfigModal()" class="dns-btn" style="background: rgba(255,255,255,0.05); color: #cbd5e1; border: 1px solid var(--glass-border); margin: 0;">Cancel</button>
                    <button type="submit" class="dns-btn dns-btn-primary" style="margin: 0;">Save DNS</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Static DNS Entry Modal -->
    <div id="addModal" class="dns-modal">
        <div class="dns-modal-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">
                <h3 style="color: #fff; font-size: 1.2rem; font-weight: 700; margin: 0;"><i class="fas fa-plus-circle" style="color: #6366f1; margin-right: 8px;"></i> Create Static DNS</h3>
                <button onclick="closeAddModal()" style="background: none; border: none; color: #94a3b8; font-size: 1.4rem; cursor: pointer;">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="add_static">
                
                <div style="margin-bottom: 1.2rem;">
                    <label class="dns-label">Domain Name</label>
                    <input type="text" name="name" class="dns-input" placeholder="e.g. router.local" required>
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <label class="dns-label">IP Address</label>
                    <input type="text" name="address" class="dns-input" placeholder="e.g. 192.168.88.1" required>
                </div>
                
                <div style="display: flex; gap: 12px; justify-content: flex-end;">
                    <button type="button" onclick="closeAddModal()" class="dns-btn" style="background: rgba(255,255,255,0.05); color: #cbd5e1; border: 1px solid var(--glass-border); margin: 0;">Cancel</button>
                    <button type="submit" class="dns-btn dns-btn-primary" style="margin: 0;">Add Entry</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Static DNS Modal -->
    <div id="editModal" class="dns-modal">
        <div class="dns-modal-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">
                <h3 style="color: #fff; font-size: 1.2rem; font-weight: 700; margin: 0;"><i class="fas fa-edit" style="color: #fbbf24; margin-right: 8px;"></i> Edit Static DNS</h3>
                <button onclick="closeEditModal()" style="background: none; border: none; color: #94a3b8; font-size: 1.4rem; cursor: pointer;">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="edit_static">
                <input type="hidden" name="entry_id" id="editEntryId">
                
                <div style="margin-bottom: 1.2rem;">
                    <label class="dns-label">Domain Name</label>
                    <input type="text" name="name" id="editEntryName" class="dns-input" required>
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <label class="dns-label">IP Address</label>
                    <input type="text" name="address" id="editEntryAddress" class="dns-input" required>
                </div>
                
                <div style="display: flex; gap: 12px; justify-content: flex-end;">
                    <button type="button" onclick="closeEditModal()" class="dns-btn" style="background: rgba(255,255,255,0.05); color: #cbd5e1; border: 1px solid var(--glass-border); margin: 0;">Cancel</button>
                    <button type="submit" class="dns-btn dns-btn-primary" style="margin: 0;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openConfigModal() {
            document.getElementById('configModal').classList.add('active');
        }
        function closeConfigModal() {
            document.getElementById('configModal').classList.remove('active');
        }

        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }
        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function openEditModal(id, name, address) {
            document.getElementById('editEntryId').value = id;
            document.getElementById('editEntryName').value = name;
            document.getElementById('editEntryAddress').value = address;
            document.getElementById('editModal').classList.add('active');
        }
        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        window.onclick = function(event) {
            const configModal = document.getElementById('configModal');
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');
            if (event.target === configModal) closeConfigModal();
            if (event.target === addModal) closeAddModal();
            if (event.target === editModal) closeEditModal();
        }
    </script>
</body>

</html>