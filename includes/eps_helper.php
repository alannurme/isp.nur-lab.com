<?php
require_once __DIR__ . '/db.php';

class EPSHelper {
    private static $sandbox_url = "https://sandboxpgapi.eps.com.bd/v1";
    private static $live_url = "https://pgapi.eps.com.bd/v1"; // Assuming standard production URL structure

    public static function getConfig($company_id = null) {
        $db = Database::getInstance();
        
        if ($company_id) {
            $company = $db->fetchOne("SELECT eps_status, eps_mode, eps_merchant_id, eps_store_id, eps_username, eps_password, eps_hash_key FROM companies WHERE id = ?", [$company_id]);
            if ($company) {
                return [
                    'eps_status' => $company['eps_status'] ?? 'disabled',
                    'eps_mode' => $company['eps_mode'] ?? 'sandbox',
                    'eps_merchant_id' => $company['eps_merchant_id'] ?? '',
                    'eps_store_id' => $company['eps_store_id'] ?? '',
                    'eps_username' => $company['eps_username'] ?? '',
                    'eps_password' => $company['eps_password'] ?? '',
                    'eps_hash_key' => $company['eps_hash_key'] ?? ''
                ];
            }
        }

        // Fallback to Global Settings
        $settings_rows = $db->fetchAll("SELECT * FROM settings WHERE setting_key LIKE 'eps_%'");
        $config = [];
        foreach ($settings_rows as $row) {
            $config[$row['setting_key']] = $row['setting_value'];
        }
        return $config;
    }

    public static function getBaseUrl($company_id = null) {
        $config = self::getConfig($company_id);
        return (($config['eps_mode'] ?? 'sandbox') === 'live') ? self::$live_url : self::$sandbox_url;
    }

    private static function log($message) {
        $log_file = __DIR__ . '/../gateways/data/eps_log.txt';
        if (!is_dir(dirname($log_file))) mkdir(dirname($log_file), 0777, true);
        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . $message . "\n", FILE_APPEND);
    }

    /**
     * Mechanism for Hash:
     * Step 1: Encode Hash Key using UTF8.
     * Step 2: Create HMACSHA512 using encoded data.
     * Step 3: Compute Hash using created hmac and UserID or Other Key
     * Step 4: Return Base64 string of Hash
     */
    public static function createHash($data, $company_id = null) {
        $config = self::getConfig($company_id);
        $key = $config['eps_hash_key'] ?? '';
        
        // Step 1 & 2 & 3: Create HMAC-SHA512 using $key and $data
        $hash = hash_hmac('sha512', $data, $key, true);
        
        // Step 4: Return Base64 string
        return base64_encode($hash);
    }

    public static function getToken($company_id = null) {
        $token_key = 'eps_token' . ($company_id ? '_' . $company_id : '');
        $expiry_key = 'eps_token_expiry' . ($company_id ? '_' . $company_id : '');

        // Check session cache
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (isset($_SESSION[$token_key]) && isset($_SESSION[$expiry_key]) && time() < $_SESSION[$expiry_key]) {
            return $_SESSION[$token_key];
        }

        $config = self::getConfig($company_id);
        $baseUrl = self::getBaseUrl($company_id);
        $username = $config['eps_username'] ?? '';
        $password = $config['eps_password'] ?? '';

        $hash = self::createHash($username, $company_id);

        $ch = curl_init($baseUrl . "/Auth/GetToken");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'userName' => $username,
            'password' => $password
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'x-hash: ' . $hash
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $resData = json_decode($response, true);
        if ($httpCode === 200 && isset($resData['token'])) {
            $_SESSION[$token_key] = $resData['token'];
            // Expire date usually looks like "2024-03-31T16:27:23.3751441"
            $_SESSION[$expiry_key] = isset($resData['expireDate']) ? strtotime($resData['expireDate']) - 60 : time() + 3600;
            return $resData['token'];
        }

        self::log("GetToken Failed: " . $response);
        return false;
    }

    public static function initializePayment($params, $company_id = null) {
        $token = self::getToken($company_id);
        if (!$token) return ['success' => false, 'message' => 'Failed to authenticate with EPS.'];

        $baseUrl = self::getBaseUrl($company_id);
        $config = self::getConfig($company_id);

        // merchantTransactonId should be unique
        $merchantTransactionId = $params['merchantTransactionId'];
        $hash = self::createHash($merchantTransactionId, $company_id);

        $body = [
            'merchantId' => $config['eps_merchant_id'],
            'storeId' => $config['eps_store_id'],
            'CustomerOrderId' => $params['orderId'],
            'merchantTransactionId' => $merchantTransactionId,
            'transactionTypeId' => 1, // 1 for Web
            'totalAmount' => (float)$params['amount'],
            'successUrl' => $params['successUrl'],
            'failUrl' => $params['failUrl'],
            'cancelUrl' => $params['cancelUrl'],
            'customerName' => $params['customerName'],
            'customerEmail' => $params['customerEmail'],
            'customerAddress' => $params['customerAddress'],
            'customerCity' => $params['customerCity'] ?? 'Dhaka',
            'customerState' => $params['customerState'] ?? 'Dhaka',
            'customerPostcode' => $params['customerPostcode'] ?? '1000',
            'customerCountry' => $params['customerCountry'] ?? 'BD',
            'customerPhone' => $params['customerPhone'],
            'productName' => $params['productName'] ?? 'Internet Recharge',
            'noOfItem' => "1",
            'productProfile' => "general",
            'productCategory' => "Internet"
        ];

        $ch = curl_init($baseUrl . "/EPSEngine/InitializeEPS");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
            'x-hash: ' . $hash
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $resData = json_decode($response, true);
        if (isset($resData['RedirectURL']) && !empty($resData['RedirectURL'])) {
            return [
                'success' => true,
                'redirect_url' => $resData['RedirectURL'],
                'transaction_id' => $resData['TransactionId'] ?? ''
            ];
        }

        self::log("Initialize Failed for Tx $merchantTransactionId: " . $response);
        return [
            'success' => false, 
            'message' => $resData['ErrorMessage'] ?? 'EPS Initialization failed.'
        ];
    }

    public static function verifyTransaction($merchantTransactionId, $company_id = null) {
        $token = self::getToken($company_id);
        if (!$token) return ['success' => false, 'message' => 'Failed to authenticate with EPS.'];

        $baseUrl = self::getBaseUrl($company_id);
        $hash = self::createHash($merchantTransactionId, $company_id);

        $url = $baseUrl . "/EPSEngine/CheckMerchantTransactionStatus?merchantTransactionId=" . urlencode($merchantTransactionId);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $token,
            'x-hash: ' . $hash
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $resData = json_decode($response, true);
        if (isset($resData['Status']) && strtoupper($resData['Status']) === 'SUCCESS') {
            return [
                'success' => true,
                'amount' => $resData['TotalAmount'],
                'data' => $resData
            ];
        }

        self::log("Verification Failed for Tx $merchantTransactionId: " . $response);
        return ['success' => false, 'message' => $resData['ErrorMessage'] ?? 'Verification failed.', 'data' => $resData];
    }
}
