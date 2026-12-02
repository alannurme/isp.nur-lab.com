<?php
/**
 * Session Configuration
 * This file centralizes session management and extends session lifetime
 * to prevent automatic logout.
 */

require_once __DIR__ . '/db.php';

// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Start and configure the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    if (function_exists('service') && class_exists('CodeIgniter\Config\Services')) {
        try {
            $ci_session = service('session');
        } catch (\Throwable $e) {
            // Fallback to native session if CI session service fails
        }
    }

    if (session_status() === PHP_SESSION_NONE) {
        // Set session lifetime to 1 year (31536000 seconds)
        $session_lifetime = 31536000;

        // Set GC maxlifetime & cookie lifetime
        @ini_set('session.gc_maxlifetime', $session_lifetime);
        @ini_set('session.cookie_lifetime', $session_lifetime);

        // Configure session cookie parameters
        if (PHP_VERSION_ID >= 70300) {
            @session_set_cookie_params([
                'lifetime' => $session_lifetime,
                'path' => '/',
                'domain' => '',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        } else {
            @session_set_cookie_params($session_lifetime, '/; HttpOnly; SameSite=Lax');
        }

        @session_start();
    }
}

// Update last active logout_time in login_logs (Throttled to once every 5 minutes for speed)
if (isset($_SESSION['login_log_id'])) {
    if (empty($_SESSION['last_login_log_update']) || (time() - $_SESSION['last_login_log_update']) > 300) {
        try {
            Database::getInstance()->exec("UPDATE login_logs SET logout_time = NOW() WHERE id = ?", [$_SESSION['login_log_id']]);
            $_SESSION['last_login_log_update'] = time();
        } catch (Exception $e) {
            // Fail silently
        }
    }
}

// Normalize manager/staff roles to company_admin for panel compatibility
if (isset($_SESSION['user_logged_in']) && in_array($_SESSION['role'] ?? '', ['manager', 'staff'])) {
    $_SESSION['actual_role'] = $_SESSION['role'];
    $_SESSION['role'] = 'company_admin';
}

/**
 * Check if a role has permission to access a specific module/feature
 */
function has_role_permission($role, $permission_key) {
    if (empty($role) || $role === 'company_admin') {
        return true;
    }
    
    try {
        $db = Database::getInstance();
        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            return false;
        }
        
        $row = $db->fetchOne(
            "SELECT allowed FROM role_permissions WHERE company_id = ? AND role = ? AND permission_key = ?",
            [$company_id, $role, $permission_key]
        );
        
        if ($row !== null && $row !== false) {
            return (bool)$row['allowed'];
        }
    } catch (Exception $e) {
        // Fallback to default if table/query fails
    }
    
    // Fallback defaults
    $defaults = [
        'manager' => [
            'settings' => false, 'staff' => false, 'billing' => false,
            'resellers' => true, 'customers' => true, 'mikrotik' => true,
            'hotspot' => true, 'pppoe' => true, 'routers' => true, 
            'vouchers' => true, 'sms' => true, 'support' => true,
            'inventory' => true, 'reports' => true, 'documents' => true,
            'network_diagram' => true
        ],
        'staff' => [
            'settings' => false, 'staff' => false, 'billing' => false,
            'resellers' => false, 'customers' => true, 'mikrotik' => false,
            'hotspot' => true, 'pppoe' => true, 'routers' => false, 
            'vouchers' => true, 'sms' => true, 'support' => true,
            'inventory' => true, 'reports' => false, 'documents' => true,
            'network_diagram' => true
        ]
    ];
    
    return $defaults[$role][$permission_key] ?? false;
}

// Central Permission guard for Custom Roles (manager, staff)
if (isset($_SESSION['user_logged_in']) && in_array($_SESSION['actual_role'] ?? '', ['manager', 'staff'])) {
    $script = $_SERVER['SCRIPT_NAME'];
    $actual_role = $_SESSION['actual_role'];
    
    // Map URL folders/patterns to permission keys
    $path_permission_mapping = [
        '/company/settings/' => 'settings',
        '/company/staff/' => 'staff',
        '/company/billing/' => 'billing',
        '/company/resellers/' => 'resellers',
        '/company/customers/' => 'customers',
        '/company/mikrotik/' => 'mikrotik',
        '/company/hotspot/' => 'hotspot',
        '/company/pppoe/' => 'pppoe',
        '/company/routers/' => 'routers',
        '/company/vouchers/' => 'vouchers',
        '/company/sms/' => 'sms',
        '/company/support/' => 'support',
        '/company/notifications/' => 'support',
        '/company/network/inventory.php' => 'inventory',
        '/company/inventory/' => 'inventory',
        '/company/reports/' => 'reports',
        '/company/documents/' => 'documents',
        '/company/network_diagram.php' => 'network_diagram',
        '/company/olt/' => 'olt'
    ];
    
    foreach ($path_permission_mapping as $path_prefix => $perm_key) {
        if (strpos($script, $path_prefix) !== false) {
            if (!has_role_permission($actual_role, $perm_key)) {
                $pos = strpos($script, '/company/');
                $rel_base = '';
                if ($pos !== false) {
                    $sub_path = substr($script, $pos + 9);
                    $depth = substr_count($sub_path, '/');
                    $rel_base = str_repeat('../', $depth);
                }
                header("Location: " . $rel_base . "dashboard.php?error=permission_denied");
                exit;
            }
        }
    }
}

// Set default timezone
if (isset($_SESSION['timezone'])) {
    date_default_timezone_set($_SESSION['timezone']);
    $db_instance = Database::getInstance();
    if (method_exists($db_instance, 'setTimezone')) {
        $db_instance->setTimezone($_SESSION['timezone']);
    }
} else {
    date_default_timezone_set('Asia/Dhaka');
    $db_instance = Database::getInstance();
    if (method_exists($db_instance, 'setTimezone')) {
        $db_instance->setTimezone('Asia/Dhaka');
    }
}
require_once __DIR__ . '/schema.php';
initializeSchema(true);
require_once __DIR__ . '/maintenance_check.php';
require_once __DIR__ . '/subscription_helper.php';

// Enforce Global Subscription Guard
SubscriptionHelper::enforceSubscriptionGuard();

// --- Custom Domain Strict Isolation ---
if (isset($_SESSION['mapped_company_id'])) {
    $mapped_id = (int)$_SESSION['mapped_company_id'];
    
    // 1. Prevent Super Admins on Custom Domains (Except maybe via session bypass, but let's be strict)
    if (isset($_SESSION['admin_logged_in'])) {
        // Fetch main_domain to know where to redirect
        $session_db = Database::getInstance();
        $main_domain_row = $session_db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'main_domain'");
        $main_domain = $main_domain_row['setting_value'] ?? $_SERVER['HTTP_HOST'];
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";

        // If accessed via custom domain, redirect Super Admin to main domain dashboard
        if ($_SERVER['HTTP_HOST'] !== $main_domain) {
            header("Location: {$protocol}://{$main_domain}/admin/dashboard.php");
            exit;
        }
    }

    // 2. Prevent User Cross-Access
    if (isset($_SESSION['user_logged_in'])) {
        if ((int)$_SESSION['company_id'] !== $mapped_id) {
            // Mismatch! User from Company A trying to access Company B domain
            session_destroy();
            header("Location: login.php?error=unauthorized_domain");
            exit;
        }
    }
}
// -------------------------------------

// Auto-login via Remember Me Token
if (!isset($_SESSION['user_logged_in']) && !isset($_SESSION['admin_logged_in']) && !empty($_COOKIE['remember_me'])) {
    try {
        $session_db = Database::getInstance();
        $cookie = $_COOKIE['remember_me'];
        
        if (strpos($cookie, ':') !== false) {
            list($selector, $validator) = explode(':', $cookie, 2);
            $token = $session_db->fetchOne("SELECT * FROM remember_tokens WHERE selector = ?", [$selector]);
            
            if ($token && strtotime($token['expires_at']) > time()) {
                if (hash_equals($token['validator_hash'], hash('sha256', $validator))) {
                    if (!empty($token['admin_id'])) {
                        $admin = $session_db->fetchOne("SELECT * FROM admins WHERE id = ?", [$token['admin_id']]);
                        if ($admin) {
                            $_SESSION['admin_logged_in'] = true;
                            $_SESSION['admin_id'] = $admin['id'];
                            $_SESSION['admin_username'] = $admin['username'];
                            $_SESSION['admin_role'] = $admin['role'] ?? 'superadmin';
                            $_SESSION['admin_email'] = $admin['email'];
                        }
                    } else if (!empty($token['user_id'])) {
                        $user = $session_db->fetchOne("SELECT * FROM users WHERE id = ?", [$token['user_id']]);
                        if ($user) {
                            $_SESSION['user_logged_in'] = true;
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['company_id'] = $user['company_id'];
                            $_SESSION['role'] = in_array($user['role'], ['company_admin', 'manager', 'staff']) ? 'company_admin' : $user['role'];
                            $_SESSION['actual_role'] = $user['role'];
                            $_SESSION['username'] = $user['username'];

                            // Fetch and store timezone
                            $company_tz = $session_db->fetchOne("SELECT timezone FROM companies WHERE id = ?", [$user['company_id']]);
                            $_SESSION['timezone'] = $company_tz['timezone'] ?? 'Asia/Dhaka';
                            date_default_timezone_set($_SESSION['timezone']);

                            // Restore Router Session
                            if (!empty($user['last_router_id'])) {
                                $last_router = $session_db->fetchOne(
                                    "SELECT * FROM routers WHERE id = ? AND company_id = ? AND status = 'enabled'",
                                    [$user['last_router_id'], $user['company_id']]
                                );
                                if ($last_router) {
                                    $_SESSION['router_id'] = $last_router['id'];
                                    $_SESSION['router_name'] = $last_router['name'];
                                }
                            }
                        }
                    }

                    if (isset($_SESSION['admin_logged_in']) || isset($_SESSION['user_logged_in'])) {
                        // Rotate validator to mitigate replay
                        $new_validator = bin2hex(random_bytes(33));
                        $new_validator_hash = hash('sha256', $new_validator);
                        $new_expires = date('Y-m-d H:i:s', time() + (86400 * 365));
                        $session_db->exec("UPDATE remember_tokens SET validator_hash = ?, expires_at = ? WHERE id = ?", [$new_validator_hash, $new_expires, $token['id']]);
                        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
                        setcookie('remember_me', $selector . ':' . $new_validator, [
                            'expires' => time() + (86400 * 365),
                            'path' => '/',
                            'secure' => $secure,
                            'httponly' => true,
                            'samesite' => 'Lax'
                        ]);
                    }
                } else {
                    // Possible token theft, clear it
                    $session_db->exec("DELETE FROM remember_tokens WHERE id = ?", [$token['id']]);
                }
            }
        }
    } catch (Exception $e) {
        // Fail silently if DB not ready
    }
}

// --- Global Router Context Persistence ---
if (!isset($_SESSION['router_id']) && (isset($_SESSION['user_logged_in']) || isset($_SESSION['admin_logged_in']))) {
    try {
        $session_db = Database::getInstance();
        $router_to_restore = null;

        if (isset($_SESSION['user_id'])) {
            $u_id = (int)($_SESSION['user_id'] ?? 0);
            $c_id = (int)($_SESSION['company_id'] ?? 0);
            
            if (!$u_id || !$c_id) {
                // Skip if session data is incomplete
                throw new Exception("Incomplete session data");
            }

            // 1. Check if user has an explicitly assigned router (Customers/Resellers)
            $user_data = $session_db->fetchOne("SELECT router_id, last_router_id FROM users WHERE id = ?", [$u_id]);
            if ($user_data) {
                $target_id = $user_data['router_id'] ?: $user_data['last_router_id'];
                if ($target_id) {
                    $router_to_restore = $session_db->fetchOne("SELECT id, name FROM routers WHERE id = ? AND company_id = ? AND status = 'enabled'", [$target_id, $c_id]);
                }
            }

            // 2. Global Company Default (If user doesn't have a specific one or it's not valid)
            if (!$router_to_restore) {
                $company_data = $session_db->fetchOne("SELECT active_router_id FROM companies WHERE id = ?", [$c_id]);
                if ($company_data && !empty($company_data['active_router_id'])) {
                    $router_to_restore = $session_db->fetchOne("SELECT id, name FROM routers WHERE id = ? AND company_id = ? AND status = 'enabled'", [$company_data['active_router_id'], $c_id]);
                }
            }

            // 3. Fallback: First available router
            if (!$router_to_restore) {
                $router_to_restore = $session_db->fetchOne("SELECT id, name FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$c_id]);
            }

            if ($router_to_restore) {
                $_SESSION['router_id'] = $router_to_restore['id'];
                $_SESSION['router_name'] = $router_to_restore['name'];
            }
        }
    } catch (Exception $e) {
        // Fail silently
    }
}
// ------------------------------------------
