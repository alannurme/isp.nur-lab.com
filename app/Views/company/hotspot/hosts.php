<?php
// company/hotspot/hosts.php
$company  = $company ?? [];
$router   = $router ?? [];
$hosts    = $hosts ?? [];
$success  = $success ?? null;
$error    = $error ?? null;
$current_page = 'hosts';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'Company') ?> | Hotspot Hosts</title>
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
            margin-right: 4px;
        }
        .status-online {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
    </style>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>
    <main class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 15px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; color: #fff;">Hotspot Hosts</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin-top: 4px;">View hotspot host table on <strong><?= htmlspecialchars($router['name'] ?? 'Router') ?></strong>.</p>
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

        <section class="table-container" style="background: var(--card-bg, rgba(15, 23, 42, 0.75)); border: 1px solid var(--glass-border); border-radius: 16px; padding: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.08);">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--glass-border);">
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Address</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">MAC Address</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">To Address</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Server</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Uptime</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Flag</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($hosts) > 0): ?>
                        <?php foreach ($hosts as $h): ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.03);">
                                <td style="padding: 16px 18px; font-weight: 600; color: #fff; font-family: monospace;"><?= htmlspecialchars($h['address'] ?? '') ?></td>
                                <td style="padding: 16px 18px; font-family: monospace; color: #cbd5e1;"><?= htmlspecialchars($h['mac-address'] ?? '') ?></td>
                                <td style="padding: 16px 18px; font-family: monospace; color: #94a3b8;"><?= htmlspecialchars($h['to-address'] ?? '-') ?></td>
                                <td style="padding: 16px 18px; color: #cbd5e1;"><?= htmlspecialchars($h['server'] ?? '-') ?></td>
                                <td style="padding: 16px 18px; color: #94a3b8; font-size: 0.85rem;"><?= htmlspecialchars($h['uptime'] ?? '-') ?></td>
                                <td style="padding: 16px 18px;">
                                    <?php if (isset($h['authorized']) && $h['authorized'] == 'true'): ?>
                                        <span class="status-badge status-online"><i class="fas fa-check-circle" style="margin-right: 4px;"></i> Authorized</span>
                                    <?php else: ?>
                                        <span class="status-badge"
                                            style="background: rgba(148, 163, 184, 0.1); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.2);">Guest</span>
                                    <?php endif; ?>
                                    <?php if (isset($h['bypassed']) && $h['bypassed'] == 'true'): ?>
                                        <span class="status-badge"
                                            style="background: rgba(99, 102, 241, 0.1); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.2);">Bypassed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 3rem; font-style: italic;">
                                <i class="fas fa-network-wired" style="display: block; font-size: 2rem; margin-bottom: 0.8rem; opacity: 0.3;"></i>
                                No hosts found on router.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>

</html>