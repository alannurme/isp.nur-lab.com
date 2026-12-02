<?php
// company/mikrotik/interfaces.php
$router     = $router ?? [];
$interfaces = $interfaces ?? [];
$success    = $success ?? null;
$error      = $error ?? null;
$current_page = 'interfaces.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interfaces | MikroTik Manager</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        .iface-card {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 1.8rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            width: 100%;
        }
        .iface-card:hover {
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
        }
        .iface-table {
            width: 100%;
            border-collapse: collapse;
        }
        .iface-table th {
            padding: 14px 18px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #94a3b8;
            border-bottom: 1px solid var(--glass-border);
            text-align: left;
            letter-spacing: 0.5px;
        }
        .iface-table td {
            padding: 16px 18px;
            font-size: 0.9rem;
            color: #cbd5e1;
            border-bottom: 1px solid rgba(255,255,255,0.03);
        }
        .iface-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s ease;
            text-decoration: none;
            border: none;
        }
        .iface-btn-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%) !important;
            color: #fff !important;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2) !important;
        }
        .iface-btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.3) !important;
        }
        .iface-action-btn {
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
        .iface-action-btn:hover {
            background: rgba(255,255,255,0.05);
        }
        .iface-action-edit:hover {
            color: #fbbf24;
        }
        .iface-action-toggle-on {
            color: #ef4444;
        }
        .iface-action-toggle-on:hover {
            background: rgba(239, 68, 68, 0.08);
        }
        .iface-action-toggle-off {
            color: #10b981;
        }
        .iface-action-toggle-off:hover {
            background: rgba(16, 185, 129, 0.08);
        }
        .iface-input {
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
        .iface-input:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.15) !important;
        }
        .iface-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        /* Custom modal styles */
        .iface-modal {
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
        .iface-modal.active {
            display: flex;
            opacity: 1;
        }
        .iface-modal-box {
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
        .iface-modal.active .iface-modal-box {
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
                    <a href="<?= function_exists('base_url') ? base_url('company/routers') : '../routers' ?>" style="color: #94a3b8; text-decoration: none; margin-right: 12px;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#94a3b8'"><i class="fas fa-arrow-left"></i></a>
                    Interface Management
                </h2>
                <p style="color: var(--text-muted); font-size: 14px; margin-top: 4px;">Monitor status, edit properties, and control system network interfaces on router <strong><?= htmlspecialchars($router['name'] ?? '') ?></strong></p>
            </div>
            <?php if (file_exists(APPPATH . 'Views/company/includes/header_actions.php')) include APPPATH . 'Views/company/includes/header_actions.php'; ?>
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

        <div style="width: 100%;">
            <!-- Interfaces Table Card -->
            <div class="iface-card">
                <h3 class="dns-form-title" style="margin-bottom: 1.5rem; font-size: 18px; font-weight: 700; color: #f8fafc;"><i class="fas fa-network-wired" style="color: #38bdf8; margin-right: 8px;"></i> Router Interfaces</h3>
                <div style="overflow-x: auto;">
                    <table class="iface-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Type</th>
                                <th>MAC Address</th>
                                <th>MTU</th>
                                <th>Status</th>
                                <th>Running</th>
                                <th>RX (MB)</th>
                                <th>TX (MB)</th>
                                <th>Comment</th>
                                <th style="text-align: right; width: 120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($interfaces) > 0): ?>
                                <?php foreach ($interfaces as $iface): ?>
                                    <tr>
                                        <td style="font-weight: 700; color: #fff;"><?= htmlspecialchars($iface['name'] ?? '') ?></td>
                                        <td>
                                            <span style="background: rgba(255,255,255,0.05); padding: 4px 8px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; color: #cbd5e1; border: 1px solid var(--glass-border);">
                                                <?= htmlspecialchars($iface['type'] ?? '-') ?>
                                            </span>
                                        </td>
                                        <td style="font-family: monospace; font-size: 0.85rem; color: #94a3b8;">
                                            <?= htmlspecialchars($iface['mac-address'] ?? '-') ?>
                                        </td>
                                        <td style="font-weight: 600;"><?= htmlspecialchars($iface['mtu'] ?? '-') ?></td>
                                        <td>
                                            <?php if (($iface['disabled'] ?? 'false') === 'false'): ?>
                                                <span style="background: rgba(16, 185, 129, 0.1); color: #34d399; font-size: 0.8rem; font-weight: 700; padding: 4px 10px; border-radius: 6px; border: 1px solid rgba(16, 185, 129, 0.2);"><i class="fas fa-check-circle"></i> Enabled</span>
                                            <?php else: ?>
                                                <span style="background: rgba(239, 68, 68, 0.1); color: #f87171; font-size: 0.8rem; font-weight: 700; padding: 4px 10px; border-radius: 6px; border: 1px solid rgba(239, 68, 68, 0.2);"><i class="fas fa-times-circle"></i> Disabled</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (($iface['running'] ?? 'false') === 'true'): ?>
                                                <span style="color: #10b981; font-weight: 700;"><i class="fas fa-link"></i> Link Up</span>
                                            <?php else: ?>
                                                <span style="color: #64748b; font-weight: 500;"><i class="fas fa-unlink"></i> Link Down</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-family: monospace; font-size: 0.85rem; color: #38bdf8;">
                                            <?= isset($iface['rx-byte']) ? round((float)$iface['rx-byte'] / 1048576, 2) : '0' ?>
                                        </td>
                                        <td style="font-family: monospace; font-size: 0.85rem; color: #a5b4fc;">
                                            <?= isset($iface['tx-byte']) ? round((float)$iface['tx-byte'] / 1048576, 2) : '0' ?>
                                        </td>
                                        <td style="font-size: 0.85rem; color: #94a3b8; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            <?= htmlspecialchars($iface['comment'] ?? '-') ?>
                                        </td>
                                        <td style="text-align: right;">
                                            <div style="display: inline-flex; gap: 8px; align-items: center;">
                                                <!-- Edit interface name & comment -->
                                                <button onclick="openEditModal('<?= htmlspecialchars(addslashes($iface['.id'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($iface['name'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($iface['comment'] ?? '')) ?>')" class="iface-action-btn iface-action-edit" title="Edit Interface">
                                                    <i class="fas fa-edit"></i>
                                                </button>

                                                <!-- Toggle Enable/Disable status -->
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to change this interface status?')">
                                                    <input type="hidden" name="action" value="toggle">
                                                    <input type="hidden" name="interface_id" value="<?= htmlspecialchars($iface['.id'] ?? '') ?>">
                                                    <input type="hidden" name="current_status" value="<?= htmlspecialchars($iface['disabled'] ?? 'false') ?>">
                                                    <?php if (($iface['disabled'] ?? 'false') === 'false'): ?>
                                                        <button type="submit" class="iface-action-btn iface-action-toggle-on" title="Disable Interface">
                                                            <i class="fas fa-toggle-on" style="font-size: 1.25rem;"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="submit" class="iface-action-btn iface-action-toggle-off" title="Enable Interface">
                                                            <i class="fas fa-toggle-off" style="font-size: 1.25rem;"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" style="text-align: center; padding: 3rem; color: #64748b; font-style: italic;">
                                        <i class="fas fa-network-wired" style="display: block; font-size: 2rem; margin-bottom: 0.8rem; opacity: 0.3;"></i>
                                        No interfaces found on router
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit Interface Modal -->
    <div id="editModal" class="iface-modal">
        <div class="iface-modal-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">
                <h3 style="color: #fff; font-size: 1.2rem; font-weight: 700; margin: 0;"><i class="fas fa-edit" style="color: #fbbf24; margin-right: 8px;"></i> Edit Interface</h3>
                <button onclick="closeEditModal()" style="background: none; border: none; color: #94a3b8; font-size: 1.4rem; cursor: pointer;">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="interface_id" id="editIfaceId">
                
                <div style="margin-bottom: 1.2rem;">
                    <label class="iface-label">Interface Name</label>
                    <input type="text" name="name" id="editIfaceName" class="iface-input" required>
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <label class="iface-label">Comment / Description</label>
                    <input type="text" name="comment" id="editIfaceComment" class="iface-input" placeholder="e.g. WAN, Local LAN, etc.">
                </div>
                
                <div style="display: flex; gap: 12px; justify-content: flex-end;">
                    <button type="button" onclick="closeEditModal()" class="iface-btn" style="background: rgba(255,255,255,0.05); color: #cbd5e1; border: 1px solid var(--glass-border); margin: 0;">Cancel</button>
                    <button type="submit" class="iface-btn iface-btn-primary" style="margin: 0;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, name, comment) {
            document.getElementById('editIfaceId').value = id;
            document.getElementById('editIfaceName').value = name;
            document.getElementById('editIfaceComment').value = comment;
            document.getElementById('editModal').classList.add('active');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        window.onclick = function(event) {
            const editModal = document.getElementById('editModal');
            if (event.target === editModal) {
                closeEditModal();
            }
        }
    </script>
</body>

</html>