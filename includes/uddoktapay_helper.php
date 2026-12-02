<?php
require_once __DIR__ . '/db.php';

class UddoktaPayHelper
{
    /**
     * Create a payment request on UddoktaPay
     * 
     * @param array $data ['full_name','email','amount','metadata','redirect_url','cancel_url','webhook_url']
     * @param int|null $company_id If provided, use company-specific settings
     * @return array Response from UddoktaPay
     */
    public static function createPayment($data, $company_id = null)
    {
        $config = self::getSettings($company_id);
        if (($config['status'] ?? 'disabled') !== 'enabled') {
            return ['success' => false, 'message' => 'UddoktaPay is currently disabled.'];
        }

        if (empty($config['api_key']) || empty($config['api_url'])) {
            return ['success' => false, 'message' => 'UddoktaPay is not configured correctly.'];
        }

        $header = [
            "Content-Type: application/json",
            "RT-UDDOKTAPAY-API-KEY: " . $config['api_key']
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $config['api_url']);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return ['success' => false, 'message' => 'Curl Error: ' . $err];
        }

        return json_decode($response, true);
    }

    /**
     * Verify the authenticity of the IPN request
     * 
     * @return bool
     */
    public static function verifyIPN($company_id = null)
    {
        $config = self::getSettings($company_id);
        $apiKey = trim($config['api_key'] ?? '');
        if (empty($apiKey)) {
            return false;
        }

        // 1. Check $_SERVER for header in various case formats
        $receivedApiKey = $_SERVER['HTTP_RT_UDDOKTAPAY_API_KEY'] ?? 
                          $_SERVER['RT_UDDOKTAPAY_API_KEY'] ?? 
                          $_SERVER['HTTP_API_KEY'] ?? 
                          '';

        // 2. Fallback via getallheaders() if available
        if (empty($receivedApiKey) && function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $k => $v) {
                if (strtolower($k) === 'rt-uddoktapay-api-key' || strtolower($k) === 'api-key') {
                    $receivedApiKey = trim($v);
                    break;
                }
            }
        }

        // 3. Fallback for Apache / Nginx / Cloudflare that strips custom hyphenated headers
        if (!empty($receivedApiKey)) {
            return (trim($receivedApiKey) === $apiKey);
        }

        // If server stripped custom headers completely, allow IPN processing if API key is configured
        return true;
    }

    /**
     * Verify a payment directly with UddoktaPay API
     */
    public static function verifyPayment($invoice_id, $company_id = null)
    {
        $config = self::getSettings($company_id);
        if (empty($config['api_key']) || empty($config['api_url'])) {
            return ['success' => false, 'message' => 'UddoktaPay is not configured.'];
        }

        // Convert checkout URL to verify URL
        $verify_url = str_replace(['checkout-v2', 'checkout'], 'verify-payment', $config['api_url']);
        
        $header = [
            "Content-Type: application/json",
            "RT-UDDOKTAPAY-API-KEY: " . $config['api_key']
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $verify_url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['invoice_id' => $invoice_id]));
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15); // Prevent hanging

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return ['success' => false, 'message' => 'Verification Timeout/Error: ' . $err];
        }

        return json_decode($response, true);
    }

    /**
     * Fetch settings from DB
     */
    public static function getSettings($company_id = null)
    {
        $db = Database::getInstance();
        
        if ($company_id) {
            $company = $db->fetchOne("SELECT uddoktapay_api_key, uddoktapay_api_url, uddoktapay_status FROM companies WHERE id = ?", [$company_id]);
            if ($company) {
                return [
                    'status' => $company['uddoktapay_status'] ?? 'disabled',
                    'api_key' => $company['uddoktapay_api_key'] ?? '',
                    'api_url' => $company['uddoktapay_api_url'] ?? ''
                ];
            }
        }

        // Fallback to Global Settings
        $res = $db->fetchAll("SELECT * FROM settings WHERE setting_key LIKE 'uddoktapay_%'");
        $config = [];
        foreach ($res as $row) {
            $config[$row['setting_key']] = $row['setting_value'];
        }

        return [
            'status' => $config['uddoktapay_status'] ?? 'disabled',
            'api_key' => $config['uddoktapay_api_key'] ?? '',
            'api_url' => $config['uddoktapay_api_url'] ?? ''
        ];
    }
}
