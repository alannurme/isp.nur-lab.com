<?php
// includes/facebook_helper.php
require_once __DIR__ . '/db.php';

class FacebookHelper {
    /**
     * Send a message to a user via Facebook Messenger Graph API
     */
    public static function sendMessage($company_id, $recipient_psid, $message_text) {
        $db = Database::getInstance();
        $company = $db->fetchOne("SELECT fb_page_access_token FROM companies WHERE id = ?", [$company_id]);
        
        if (!$company || empty($company['fb_page_access_token'])) {
            return ['success' => false, 'message' => 'Facebook Page Access Token not configured.'];
        }

        $url = "https://graph.facebook.com/v18.0/me/messages?access_token=" . urlencode($company['fb_page_access_token']);
        
        $payload = [
            'messaging_type' => 'RESPONSE',
            'recipient' => ['id' => $recipient_psid],
            'message' => ['text' => $message_text]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $result = json_decode($response, true);
        
        if (isset($result['message_id']) || $http_code === 200) {
            // Find conversation to log
            $conv = $db->fetchOne("SELECT id FROM fb_conversations WHERE company_id = ? AND sender_psid = ?", [$company_id, $recipient_psid]);
            if ($conv) {
                $db->exec("INSERT INTO fb_messages (company_id, conversation_id, message_text, direction, timestamp) VALUES (?, ?, ?, 'outgoing', NOW())", 
                    [$company_id, $conv['id'], $message_text]);
                $db->exec("UPDATE fb_conversations SET last_message = ?, updated_at = NOW() WHERE id = ?", 
                    [$message_text, $conv['id']]);
            }
            return ['success' => true, 'message' => 'Message sent.', 'res' => $result];
        } else {
            return ['success' => false, 'message' => $result['error']['message'] ?? 'Graph API Error (' . $http_code . ')'];
        }
    }

    /**
     * Fetch user details (Name) from Facebook PSID
     */
    public static function getUserDetails($company_id, $psid) {
        $db = Database::getInstance();
        $company = $db->fetchOne("SELECT fb_page_access_token FROM companies WHERE id = ?", [$company_id]);
        if (!$company || empty($company['fb_page_access_token'])) return null;

        $url = "https://graph.facebook.com/v18.0/{$psid}?fields=first_name,last_name,profile_pic&access_token=" . urlencode($company['fb_page_access_token']);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
}
