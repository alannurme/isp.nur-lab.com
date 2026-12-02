<?php
// Centralized Favicon Include
// Automatically fetches and renders favicon from settings

// Determine relative path based on current location
$favicon_req_uri = $_SERVER['REQUEST_URI'];
$favicon_rel = '';

if (strpos($favicon_req_uri, '/company/') !== false) {
    // Count depth for company subdirectories
    $script_path = $_SERVER['SCRIPT_NAME'];
    $pos = strpos($script_path, '/company/');
    if ($pos !== false) {
        $sub_path = substr($script_path, $pos + 9);
        $depth = substr_count($sub_path, '/');
        $favicon_rel = str_repeat('../', $depth + 1);
    } else {
        $favicon_rel = '../';
    }
} elseif (strpos($favicon_req_uri, '/reseller/') !== false) {
    $favicon_rel = '../';
} elseif (strpos($favicon_req_uri, '/customer/') !== false) {
    $favicon_rel = '../';
}

// Fetch favicon (or Company Logo) dynamically
$favicon_path = 'assets/img/favicon.png'; // Default fallback

// Check if current request is inside Admin Panel
$is_admin_page = (strpos($favicon_req_uri, '/admin/') !== false) || (strpos($favicon_req_uri, '/admin') !== false) || (!empty($_SESSION['admin_logged_in']) && empty($_SESSION['company_id']));

if (class_exists('Database')) {
    $favicon_db = Database::getInstance();
    
    // For non-admin pages, check if logged in under a specific company
    $comp_id = $_SESSION['company_id'] ?? null;
    if ($comp_id && !$is_admin_page) {
        $comp_row = $favicon_db->fetchOne("SELECT logo FROM companies WHERE id = ?", [$comp_id]);
        if (!empty($comp_row['logo'])) {
            $favicon_path = $comp_row['logo'];
        }
    }

    // For admin pages or fallback, use system settings favicon_path / logo_path
    if ($favicon_path === 'assets/img/favicon.png' || $is_admin_page) {
        $favicon_row = $favicon_db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'favicon_path'");
        if (!$favicon_row || empty($favicon_row['setting_value'])) {
            $favicon_row = $favicon_db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'logo_path'");
        }
        if ($favicon_row && !empty($favicon_row['setting_value'])) {
            $favicon_path = $favicon_row['setting_value'];
        }
    }
}

$fav_url = function_exists('base_url') ? base_url($favicon_path) : ($favicon_rel . htmlspecialchars($favicon_path));
// Output favicon link tag
echo '<link rel="icon" type="image/png" href="' . $fav_url . '?v=' . time() . '">';
?>