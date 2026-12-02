<?php
/**
 * Global Notification Helper
 */

class NotificationHelper
{
    public static function getUnreadCount($user_id, $user_role, $company_id = null)
    {
        $db = Database::getInstance();

        // Notifications targeting the role OR all OR specific user
        $sql = "SELECT COUNT(*) as unread FROM notifications n 
                LEFT JOIN notification_reads nr ON n.id = nr.notification_id 
                   AND nr.user_id = ? AND nr.user_role = ?
                WHERE nr.read_at IS NULL ";

        if ($user_role === 'superadmin') {
            $sql .= " AND n.target_role = 'superadmin'";
            $params = [$user_id, $user_role];
        } elseif ($user_role === 'customer') {
            $sql .= " AND (n.target_role = 'customer' OR n.target_user_id = ?) 
                      AND (n.company_id IS NULL OR n.company_id = ?)";
            $params = [$user_id, $user_role, $user_id, $company_id];
        } else {
            // Check role targets and specific user targets within company context
            $sql .= " AND (n.target_role = 'all' OR n.target_role = ? OR n.target_user_id = ?) 
                      AND (n.company_id IS NULL OR n.company_id = ?)";
            $params = [$user_id, $user_role, $user_role, $user_id, $company_id];
        }

        $res = $db->fetchOne($sql, $params);
        return $res['unread'] ?? 0;
    }

    public static function getLatest($user_id, $user_role, $company_id = null, $limit = 5)
    {
        $db = Database::getInstance();

        $sql = "SELECT n.*, nr.read_at FROM notifications n 
                LEFT JOIN notification_reads nr ON n.id = nr.notification_id 
                   AND nr.user_id = ? AND nr.user_role = ? ";

        if ($user_role === 'superadmin') {
            $sql .= " WHERE n.target_role = 'superadmin'";
            $params = [$user_id, $user_role];
        } elseif ($user_role === 'customer') {
            $sql .= " WHERE (n.target_role = 'customer' OR n.target_user_id = ?) 
                      AND (n.company_id IS NULL OR n.company_id = ?)";
            $params = [$user_id, $user_role, $user_id, $company_id];
        } else {
            $sql .= " WHERE (n.target_role = 'all' OR n.target_role = ? OR n.target_user_id = ?) 
                      AND (n.company_id IS NULL OR n.company_id = ?)";
            $params = [$user_id, $user_role, $user_role, $user_id, $company_id];
        }

        $sql .= " ORDER BY n.created_at DESC LIMIT " . (int) $limit;
        return $db->fetchAll($sql, $params);
    }

    public static function markAsRead($notification_id, $user_id, $user_role)
    {
        $db = Database::getInstance();
        $db->exec("INSERT IGNORE INTO notification_reads (notification_id, user_id, user_role) VALUES (?, ?, ?)", [
            $notification_id,
            $user_id,
            $user_role
        ]);
    }

    public static function batchMarkAsRead($notification_ids, $user_id, $user_role)
    {
        if (empty($notification_ids)) return;
        $db = Database::getInstance();
        $pdo = $db->getPdo();
        
        $placeholders = implode(',', array_fill(0, count($notification_ids), '(?, ?, ?, NOW())'));
        $sql = "INSERT IGNORE INTO notification_reads (notification_id, user_id, user_role, read_at) VALUES " . $placeholders;
        
        $params = [];
        foreach ($notification_ids as $id) {
            $params[] = $id;
            $params[] = $user_id;
            $params[] = $user_role;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    public static function markAllAsRead($user_id, $user_role, $company_id = null)
    {
        $db = Database::getInstance();
        $pdo = $db->getPdo();

        // We want to find all notifications that this user HAS NOT read yet, and create a read entry for them
        $sql = "INSERT IGNORE INTO notification_reads (notification_id, user_id, user_role, read_at)
                SELECT n.id, ?, ?, NOW()
                FROM notifications n
                LEFT JOIN notification_reads nr ON n.id = nr.notification_id 
                   AND nr.user_id = ? AND nr.user_role = ?
                WHERE nr.read_at IS NULL ";

        if ($user_role === 'superadmin') {
            $sql .= " AND n.target_role = 'superadmin'";
            $params = [$user_id, $user_role, $user_id, $user_role];
        } elseif ($user_role === 'customer') {
            $sql .= " AND (n.target_role = 'customer' OR n.target_user_id = ?) 
                      AND (n.company_id IS NULL OR n.company_id = ?)";
            $params = [$user_id, $user_role, $user_id, $user_role, $user_id, $company_id];
        } else {
            $sql .= " AND (n.target_role = 'all' OR n.target_role = ? OR n.target_user_id = ?) 
                      AND (n.company_id IS NULL OR n.company_id = ?)";
            $params = [$user_id, $user_role, $user_id, $user_role, $user_role, $user_id, $company_id];
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    public static function create($target_user_id, $target_role, $company_id, $title, $message, $type = 'info', $sender_id = 0, $sender_role = 'system')
    {
        $db = Database::getInstance();
        // Insert notification
        $db->exec(
            "INSERT INTO notifications (company_id, sender_id, sender_role, target_user_id, target_role, title, message, type, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())",
            [$company_id, $sender_id, $sender_role, $target_user_id, $target_role, $title, $message, $type]
        );

        // Forward to Telegram if configured
        try {
            // Skip Router Offline alert notifications to Telegram as requested
            if (stripos($title, 'Router Offline') !== false) {
                return;
            }

            $status_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'telegram_status'");
            if ($status_row && $status_row['setting_value'] === 'on') {
                $token_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'telegram_bot_token'");
                $chat_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'telegram_chat_id'");
                
                $bot_token = $token_row ? trim($token_row['setting_value']) : '';
                $chat_id = $chat_row ? trim($chat_row['setting_value']) : '';
                
                if (!empty($bot_token) && !empty($chat_id)) {
                    $emoji = '🔔';
                    if ($type === 'danger' || $type === 'error') $emoji = '🚨';
                    elseif ($type === 'warning') $emoji = '⚠️';
                    elseif ($type === 'success') $emoji = '✅';

                    $telegram_text = "{$emoji} *Notification: {$title}*\n\n" . strip_tags($message);
                    
                    $url = "https://api.telegram.org/bot" . urlencode($bot_token) . "/sendMessage";
                    $post_fields = [
                        'chat_id' => $chat_id,
                        'text' => $telegram_text,
                        'parse_mode' => 'Markdown'
                    ];
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_POST, TRUE);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_fields));
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                    curl_exec($ch);
                    curl_close($ch);
                }
            }
        } catch (Exception $e) {
            // Ignore to prevent blocking the main process
        }
    }

    public static function parseTemplate($template, $data)
    {
        foreach ($data as $key => $value) {
            $template = str_replace('{' . $key . '}', $value, $template);
        }
        return $template;
    }

    public static function sendEmail($to_email, $to_name, $subject, $body)
    {
        $db = Database::getInstance();
        // Fetch SMTP Settings
        $rows = $db->fetchAll("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'smtp_%' OR setting_key = 'site_name'");
        $config = [];
        foreach ($rows as $r) {
            $config[$r['setting_key']] = $r['setting_value'];
        }

        if (empty($config['smtp_host'])) {
            error_log("NotificationHelper: SMTP host not configured.");
            return false;
        }

        require_once __DIR__ . '/SimpleSMTP.php';

        try {
            $smtp = new SimpleSMTP(
                $config['smtp_host'],
                $config['smtp_port'],
                $config['smtp_user'],
                $config['smtp_pass'],
                $config['smtp_encryption']
            );

            $fromEmail = $config['smtp_from_email'] ?? $config['smtp_user'];
            $fromName = $config['smtp_from_name'] ?? ($config['site_name'] ?? 'ISP System');

            // Wrap body in a nice HTML template
            $htmlBody = "
            <html>
            <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                    <div style='text-align: center; margin-bottom: 20px;'>
                        <h2 style='color: #2563eb;'>$fromName</h2>
                    </div>
                    <div style='background: #f8fafc; padding: 20px; border-radius: 8px;'>
                        $body
                    </div>
                    <div style='margin-top: 20px; font-size: 12px; color: #666; text-align: center;'>
                        &copy; " . date('Y') . " $fromName. All rights reserved.
                    </div>
                </div>
            </body>
            </html>";

            return $smtp->send($to_email, $subject, $htmlBody, $fromEmail, $fromName);

        } catch (Exception $e) {
            error_log("NotificationHelper Email Error: " . $e->getMessage());
            return false;
        }
    }
}
