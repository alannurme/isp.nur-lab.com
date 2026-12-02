<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Skip check for maintenance.php itself to avoid loops
if (basename($_SERVER['PHP_SELF']) === 'maintenance.php') {
    return;
}

// Skip check for admin pages
if (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) {
    return;
}

// Skip check for certain public files
$skip_check = ['login.php', 'logout.php', 'forgot_password.php', 'reset_password.php', 'register.php'];
if (in_array(basename($_SERVER['PHP_SELF']), $skip_check)) {
    return;
}

require_once __DIR__ . '/db.php';
$maintenance_db = Database::getInstance();
$m_chk = $maintenance_db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'maintenance_mode'");

if ($m_chk && $m_chk['setting_value'] === 'on') {
    // Check if the current user is a Super Admin
    // Super Admins should NEVER be locked out
    $is_super_admin = isset($_SESSION['admin_logged_in']) && isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin';

    if (!$is_super_admin) {
        // Find the absolute root path to maintenance.php
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        
        // Use the script name to determine the base path
        // For example, if script is /isp/company/dashboard.php, and we know maintenance.php is in /isp/
        // We can use dirname(dirname($_SERVER['SCRIPT_NAME'])) or similar, but it's easier to use a relative path with enough levels.
        
        $script_name = $_SERVER['SCRIPT_NAME']; // e.g. /isp/company/index.php
        $dir = dirname($script_name); // e.g. /isp/company
        $depth = substr_count(trim($dir, '/'), '/');
        
        // This is still tricky if it's not at the domain root.
        // Let's use a simpler but more robust way for this specific project structure.
        $redirect_path = 'maintenance.php';
        if (strpos($script_name, '/admin/') !== false) {
             // Admin pages are usually not protected anyway, but if they were:
             $redirect_path = '../maintenance.php';
        } elseif (strpos($script_name, '/company/') !== false || strpos($script_name, '/reseller/') !== false || strpos($script_name, '/customer/') !== false) {
            // Check depth within these folders
            $parts = explode('/', trim($script_name, '/'));
            $company_idx = array_search('company', $parts);
            $reseller_idx = array_search('reseller', $parts);
            $customer_idx = array_search('customer', $parts);
            
            $idx = ($company_idx !== false) ? $company_idx : (($reseller_idx !== false) ? $reseller_idx : $customer_idx);
            
            if ($idx !== false) {
                $up_levels = count($parts) - $idx - 1;
                $redirect_path = str_repeat('../', $up_levels + 1) . 'maintenance.php';
            }
        }

        header("Location: " . $redirect_path);
        exit;
    }
}
