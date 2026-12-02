<?php
/**
 * Log Helper - Manages System Activity and Login Logs
 */

require_once __DIR__ . '/db.php';

if (!function_exists('logLogin')) {
    function logLogin($company_id, $user_id, $user_role, $username, $status = 'success', $device_info = null) {
        $db = Database::getInstance();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $agent = $device_info ?: ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Device');
        
        $db->exec("INSERT INTO login_logs (company_id, user_id, user_role, username, ip_address, device_info, status, login_time) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())", [
            $company_id,
            $user_id,
            $user_role,
            $username,
            $ip,
            $agent,
            $status
        ]);
        return $db->lastInsertId();
    }
}

if (!function_exists('logActivity')) {
    function logActivity($company_id, $user_id, $user_role, $action, $target_type, $target_id, $description) {
        $db = Database::getInstance();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $login_log_id = $_SESSION['login_log_id'] ?? null;
        
        $db->exec("INSERT INTO activity_logs (company_id, user_id, user_role, action, target_type, target_id, description, ip_address, login_log_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())", [
            $company_id,
            $user_id,
            $user_role,
            $action,
            $target_type,
            $target_id,
            $description,
            $ip,
            $login_log_id
        ]);
    }
}
?>
