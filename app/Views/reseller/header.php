<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["user_logged_in"]) || $_SESSION["role"] != "reseller") {
    $login_target = function_exists('base_url') ? base_url('login') : '../index.php';
    header("Location: " . $login_target);
    exit;
}

$user_id = $_SESSION["user_id"] ?? 1;
$user = $_SESSION["username"] ?? 'reseller';
$company_id = $_SESSION["company_id"] ?? 1;

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (file_exists($project_root . 'includes/schema.php')) {
    require_once $project_root . 'includes/schema.php';
} elseif (file_exists($project_root . 'backup/includes/schema.php')) {
    require_once $project_root . 'backup/includes/schema.php';
}

if (file_exists($project_root . 'includes/routeros_api.class.php')) {
    require_once $project_root . 'includes/routeros_api.class.php';
} elseif (file_exists($project_root . 'backup/includes/routeros_api.class.php')) {
    require_once $project_root . 'backup/includes/routeros_api.class.php';
}

$db_sq = Database::getInstance();

if (function_exists('initializeSchema')) {
    initializeSchema();
}

// Ensure correct timezone context
$comp_tz = $db_sq->fetchOne("SELECT timezone FROM companies WHERE id = ?", [$company_id]);
$tz = !empty($comp_tz['timezone']) ? $comp_tz['timezone'] : (!empty($_SESSION['timezone']) ? $_SESSION['timezone'] : 'Asia/Dhaka');
date_default_timezone_set($tz);
if (method_exists($db_sq, 'setTimezone')) {
    $db_sq->setTimezone($tz);
}

$API = class_exists('RouterosAPI') ? new RouterosAPI() : null;
if ($API) {
    $API->debug = false;
}

$mikrotik_connected = true; 

// Fetch the reseller's assigned router (Cached in Session)
if (!isset($_SESSION['reseller_router_cache'])) {
    $reseller_user = $db_sq->fetchOne("SELECT router_id FROM users WHERE id = ?", [$user_id]);
    $reseller_router_id = $reseller_user['router_id'] ?? null;

    $router = null;
    if (!empty($reseller_router_id)) {
        $router = $db_sq->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ? AND status = 'enabled'", [$reseller_router_id, $company_id]);
    }

    if (!$router) {
        $router = $db_sq->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
    }
    $_SESSION['reseller_router_cache'] = $router;
} else {
    $router = $_SESSION['reseller_router_cache'];
}

if (!isset($_SESSION['brand_cache']) || isset($_GET['refresh_brand'])) {
    $company_info = $db_sq->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
    $is_demo = $company_info['is_demo'] ?? 0;
    
    $global_site_name_row = $db_sq->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
    $global_site_name = $global_site_name_row['setting_value'] ?? 'NUR LAB ISP';
    
    $global_logo_row = $db_sq->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'logo_path'");
    $global_logo = $global_logo_row['setting_value'] ?? 'assets/img/logo.png';
    
    $site_name = (!empty($company_info['company_name'])) ? $company_info['company_name'] : $global_site_name;
    $logo_path = (!empty($company_info['logo'])) ? $company_info['logo'] : $global_logo;

    $_SESSION['brand_cache'] = [
        'site_name' => $site_name,
        'logo_path' => $logo_path,
        'copyright_text' => '© ' . date('Y') . ' ' . $site_name,
        'is_demo' => $is_demo
    ];
}

$brand = $_SESSION['brand_cache'];
$site_name = $brand['site_name'];
$logo_path = $brand['logo_path'];
$is_demo = $brand['is_demo'];
if ($API) {
    $API->is_demo = (bool) $is_demo;
}

if (!isset($mpage)) {
    $mpage = "Reseller Panel";
}

$reseller_data = $db_sq->fetchOne("SELECT balance FROM users WHERE id = ?", [$user_id]);
$balance = $reseller_data['balance'] ?? 0.00;
?>
<!DOCTYPE html>
<html data-theme="dark">

<head>
    <title><?= htmlspecialchars($site_name); ?> - <?= htmlspecialchars($mpage); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    
    <!-- PWA Performance: Preconnect to Font CDNs -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    
    <!-- Modern Typography -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/reseller_style.css') : 'style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/reseller_mobile.css') : 'mobile-enhancements.css' ?>">
    
    <?php 
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    } elseif (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    }
    ?>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <?php 
    if (file_exists($project_root . 'includes/pwa_tags.php')) {
        include $project_root . 'includes/pwa_tags.php';
    } elseif (file_exists($project_root . 'backup/includes/pwa_tags.php')) {
        include $project_root . 'backup/includes/pwa_tags.php';
    }
    ?>
</head>

<body>
