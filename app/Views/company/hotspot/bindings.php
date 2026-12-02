<?php
// company/hotspot/bindings.php
$company  = $company ?? [];
$router   = $router ?? [];
$bindings = $bindings ?? [];
$servers  = $servers ?? [];
$success  = $success ?? null;
$error    = $error ?? null;
$current_page = 'bindings';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'Company') ?> | IP Bindings</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>
    <main class="main-content">
        <header style="margin-bottom: 24px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; color: #fff;">IP Bindings</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin-top: 4px;">Bypass or block specific MAC/IP addresses on <strong><?= htmlspecialchars($router['name'] ?? 'Router') ?></strong>.</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2); font-weight: 500;">
                <i class="fas fa-check-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #f87171; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2); font-weight: 500;">
                <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Add Binding Form -->
        <section class="table-container" style="margin-bottom: 30px; background: var(--card-bg, rgba(15, 23, 42, 0.75)); border: 1px solid var(--glass-border); border-radius: 16px; padding: 24px; box-shadow: 0 8px 32px rgba(0,0,0,0.08);">
            <h3 style="font-size: 18px; font-weight: 700; color: #fff; margin-bottom: 20px;"><i class="fas fa-plus-circle" style="color: #6366f1; margin-right: 8px;"></i> Add New IP Binding</h3>
            <form action="<?= function_exists('base_url') ? base_url('company/hotspot/bindings') : 'index.php' ?>" method="POST"
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; align-items: end;">
                <input type="hidden" name="add_binding" value="1">
                
                <div class="input-group" style="margin-bottom: 0;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">MAC Address</label>
                    <input type="text" name="mac_address" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff; font-family: monospace;" placeholder="00:11:22:33:44:55">
                </div>

                <div class="input-group" style="margin-bottom: 0;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">IP Address (Address)</label>
                    <input type="text" name="address" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff; font-family: monospace;" placeholder="192.168.88.50">
                </div>

                <div class="input-group" style="margin-bottom: 0;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">To Address (Optional)</label>
                    <input type="text" name="to_address" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff; font-family: monospace;" placeholder="192.168.88.50">
                </div>

                <div class="input-group" style="margin-bottom: 0;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Hotspot Server</label>
                    <select name="server" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15, 23, 42, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: white;">
                        <option value="all">all (Default)</option>
                        <?php foreach ($servers as $srv): ?>
                            <?php if (!empty($srv['name']) && $srv['name'] !== 'all'): ?>
                                <option value="<?= htmlspecialchars($srv['name']) ?>"><?= htmlspecialchars($srv['name']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="input-group" style="margin-bottom: 0;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Type</label>
                    <select name="type" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15, 23, 42, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: white;">
                        <option value="bypassed">Bypassed (Fast)</option>
                        <option value="regular">Regular</option>
                        <option value="blocked">Blocked</option>
                    </select>
                </div>

                <div class="input-group" style="margin-bottom: 0;">
                    <label style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #94a3b8;">Comment</label>
                    <input type="text" name="comment" class="input-field" style="width: 100%; padding: 10px 14px; background: rgba(15,23,42,0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;" placeholder="Owner name etc.">
                </div>

                <button type="submit" class="login-btn" style="height: 42px; margin-top: 0; background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <i class="fas fa-plus"></i> Add Binding
                </button>
            </form>
        </section>

        <section class="table-container" style="background: var(--card-bg, rgba(15, 23, 42, 0.75)); border: 1px solid var(--glass-border); border-radius: 16px; padding: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.08);">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--glass-border);">
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">MAC Address</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">IP Address</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">To Address</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Server</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Type</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Comment</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($bindings) > 0): ?>
                        <?php foreach ($bindings as $b): ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.03);">
                                <td style="padding: 16px 18px; font-weight: 600; color: #fff; font-family: monospace;"><?= htmlspecialchars($b['mac-address'] ?? 'Any') ?></td>
                                <td style="padding: 16px 18px; font-weight: 600; color: #38bdf8; font-family: monospace;"><?= htmlspecialchars($b['address'] ?? '-') ?></td>
                                <td style="padding: 16px 18px; font-weight: 600; color: #cbd5e1; font-family: monospace;"><?= htmlspecialchars($b['to-address'] ?? '-') ?></td>
                                <td style="padding: 16px 18px; color: #a5b4fc; font-weight: 500;"><?= htmlspecialchars($b['server'] ?? 'all') ?></td>
                                <td style="padding: 16px 18px;">
                                    <?php if (($b['type'] ?? '') == 'bypassed'): ?>
                                        <span class="status-badge"
                                            style="background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2);">Bypassed</span>
                                    <?php elseif (($b['type'] ?? '') == 'blocked'): ?>
                                        <span class="status-badge"
                                            style="background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2);">Blocked</span>
                                    <?php else: ?>
                                        <span class="status-badge"
                                            style="background: rgba(148, 163, 184, 0.1); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.2);">Regular</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 16px 18px; color: #cbd5e1;"><?= htmlspecialchars($b['comment'] ?? '-') ?></td>
                                <td style="padding: 16px 18px; text-align: right;">
                                    <a href="<?= function_exists('base_url') ? base_url('company/hotspot/bindings?action=delete&uid=' . urlencode($b['.id'] ?? '')) : 'index.php?action=delete&uid=' . urlencode($b['.id'] ?? '') ?>" style="color: #ef4444; padding: 6px 10px; border-radius: 6px; background: rgba(239,68,68,0.1); text-decoration: none;"
                                        title="Delete Binding" onclick="return confirm('Are you sure you want to delete this binding?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 3rem; font-style: italic;">
                                <i class="fas fa-link" style="display: block; font-size: 2rem; margin-bottom: 0.8rem; opacity: 0.3;"></i>
                                No IP bindings found on router.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>

</html>