<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    header("Location: " . (function_exists('base_url') ? base_url('login') : "../index.php"));
    exit;
}

$fav_file = ROOTPATH . 'includes/favicon.php';
$side_file = APPPATH . 'Views/company/includes/sidebar.php';
$ha_file = APPPATH . 'Views/company/includes/header_actions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'ISP') ?> | Api - Create Manual Reseller Bill</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists($fav_file)) include $fav_file; ?>
    <style>
        body, input, button, select, textarea, h1, h2, h3, h4, h5, h6, p, span, div, a, label, table, th, td {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        i, .fa, .fas, .far, .fal, .fab {
            font-family: "Font Awesome 6 Free", "Font Awesome 6 Brands", "FontAwesome" !important;
        }
        .dash-card {
            background: var(--card-bg, rgba(15, 23, 42, 0.75));
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(16px);
        }
    </style>
</head>
<body>
    <?php if (file_exists($side_file)) include $side_file; ?>

    <main class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 800; margin: 0; color: var(--text-main, #f8fafc);">Api - Create Manual Reseller Bill</h2>
                <p style="color: var(--text-muted, #94a3b8); font-size: 13px; margin: 4px 0 0 0;">ISP Management Module</p>
            </div>
            <?php if (file_exists($ha_file)) include $ha_file; ?>
        </header>

        <div class="dash-card">
            <h3 style="font-size: 16px; font-weight: 700; margin: 0 0 12px 0; color: var(--text-main, #f8fafc);">
                <i class="fas fa-layer-group" style="color: #6366f1;"></i> Api - Create Manual Reseller Bill Overview
            </h3>
            <p style="color: var(--text-muted, #94a3b8); font-size: 13px;">Module loaded successfully.</p>
        </div>
    </main>
</body>
</html>