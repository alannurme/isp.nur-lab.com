<?php
header('Content-Type: application/json; charset=utf-8');

if (!class_exists('Database')) {
    if (file_exists(__DIR__ . '/includes/db.php')) {
        require_once __DIR__ . '/includes/db.php';
    } elseif (file_exists(__DIR__ . '/../includes/db.php')) {
        require_once __DIR__ . '/../includes/db.php';
    }
}

$type = $_GET['type'] ?? 'customer';
$company_id = (int)($_GET['id'] ?? 0);

if ($company_id <= 0 && session_status() === PHP_SESSION_ACTIVE) {
    $company_id = (int)($_SESSION['company_id'] ?? 0);
}

$db = null;
if (class_exists('Database')) {
    try {
        $db = Database::getInstance();
    } catch (\Throwable $e) {}
}

// Fetch Global Settings
$settings = [];
if ($db) {
    try {
        $settings_rows = $db->fetchAll("SELECT setting_key, setting_value FROM settings");
        foreach ($settings_rows as $s) {
            $settings[$s['setting_key']] = $s['setting_value'];
        }
    } catch (\Throwable $e) {}
}
$site_name = $settings['site_name'] ?? 'NUR LAB ISP';
$site_logo = !empty($settings['logo_path']) ? $settings['logo_path'] : 'assets/img/logo.png';

// Fetch Company Info
$company = null;
if ($company_id > 0 && $db) {
    try {
        $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
    } catch (\Throwable $e) {}
}

$company_name = $company['company_name'] ?? $site_name;
$company_logo = !empty($company['logo']) ? $company['logo'] : $site_logo;

$root_dir = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/';
if (!preg_match('/^https?:\/\//i', $company_logo) && !file_exists($root_dir . ltrim($company_logo, '/')) && !file_exists(__DIR__ . '/' . ltrim($company_logo, '/'))) {
    $company_logo = 'assets/img/logo.png';
}
if (!file_exists($root_dir . ltrim($site_logo, '/')) && !file_exists(__DIR__ . '/' . ltrim($site_logo, '/'))) {
    $site_logo = 'assets/img/logo.png';
}

$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443;
$protocol = $is_https ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];

$script_dir = dirname($_SERVER['SCRIPT_NAME']);
$script_dir = str_replace('\\', '/', $script_dir);
if (basename($script_dir) === 'public') {
    $script_dir = dirname($script_dir);
}
$base_path = rtrim($protocol . "://" . $host . $script_dir, '/');

if ($type === 'admin') {
    $name = $site_name . ' - Super Admin';
    $short_name = 'Super Admin';
    $start_url = $base_path . '/admin/dashboard';
    $scope = $base_path . '/admin/';
    $theme_color = '#6366f1';
    $bg_color = '#0f172a';
    $icon_file = $site_logo;
} elseif ($type === 'company') {
    $name = $company_name . ' - Company Admin';
    $short_name = $company_name . ' Admin';
    $start_url = $base_path . '/company/dashboard';
    $scope = $base_path . '/company/';
    $theme_color = '#10b981';
    $bg_color = '#0f172a';
    $icon_file = $company_logo;
} elseif ($type === 'reseller') {
    $name = $company_name . ' - Reseller Portal';
    $short_name = $company_name . ' Reseller';
    $start_url = $base_path . '/reseller/dashboard';
    $scope = $base_path . '/reseller/';
    $theme_color = '#8b5cf6';
    $bg_color = '#0f172a';
    $icon_file = $company_logo;
} else { // customer
    $name = $company_name . ' - Customer Care';
    $short_name = $company_name;
    $start_url = $base_path . '/customer/dashboard';
    $scope = $base_path . '/customer/';
    $theme_color = '#3b82f6';
    $bg_color = '#0f172a';
    $icon_file = $company_logo;
}

$icon_path = $base_path . '/' . ltrim($icon_file, '/');

$manifest = [
    'name' => $name,
    'short_name' => $short_name,
    'description' => 'Official App for ' . $company_name,
    'start_url' => $start_url,
    'display' => 'standalone',
    'orientation' => 'portrait',
    'background_color' => $bg_color,
    'theme_color' => $theme_color,
    'scope' => $scope,
    'icons' => [
        [
            'src' => $icon_path,
            'sizes' => '192x192',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ],
        [
            'src' => $icon_path,
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ]
    ]
];

echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
exit;
