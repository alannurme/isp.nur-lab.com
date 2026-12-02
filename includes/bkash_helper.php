<?php

class BkashHelper {
    private static $baseUrl = [
        'sandbox' => 'https://checkout.sandbox.bka.sh/v1.2.0-beta',
        'live'    => 'https://checkout.pay.bka.sh/v1.2.0-beta'
    ];

    public static function getSettings($company_id) {
        $db = Database::getInstance();
        return $db->fetchOne("SELECT bkash_status as status, bkash_app_key as app_key, bkash_app_secret as app_secret, bkash_username as username, bkash_password as password, bkash_mode as mode FROM companies WHERE id = ?", [$company_id]);
    }

    private static function getHeaders($config) {
        $token = self::grantToken($config);
        if (!$token) return false;
        
        return [
            'Content-Type: application/json',
            'Authorization: ' . $token,
            'X-APP-Key: ' . $config['app_key']
        ];
    }

    public static function grantToken($config) {
        $mode = $config['mode'] ?? 'sandbox';
        $url = self::$baseUrl[$mode] . "/checkout/token/grant";
        
        $body = [
            'app_key' => $config['app_key'],
            'app_secret' => $config['app_secret']
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'username: ' . $config['username'],
            'password: ' . $config['password']
        ]);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $result = curl_exec($ch);
        curl_close($ch);
        
        $response = json_decode($result, true);
        return $response['id_token'] ?? false;
    }

    public static function createPayment($data, $company_id) {
        $config = self::getSettings($company_id);
        if (!$config || $config['status'] !== 'enabled') {
            return ['status' => false, 'message' => 'bKash is not enabled.'];
        }

        $headers = self::getHeaders($config);
        if (!$headers) return ['status' => false, 'message' => 'Failed to generate bKash token.'];

        $mode = $config['mode'] ?? 'sandbox';
        $url = self::$baseUrl[$mode] . "/checkout/payment/create";

        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
        $callback_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . "/gateways/bkash_callback.php";

        $body = [
            'amount' => $data['amount'],
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $data['invoice_id'],
            'callbackURL' => $callback_url
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $result = curl_exec($ch);
        curl_close($ch);
        
        $response = json_decode($result, true);
        
        if (isset($response['bkashURL'])) {
            return [
                'status' => true,
                'payment_url' => $response['bkashURL'],
                'paymentID' => $response['paymentID']
            ];
        }

        return [
            'status' => false, 
            'message' => $response['errorMessage'] ?? 'Failed to create bKash payment.'
        ];
    }

    public static function executePayment($paymentID, $company_id) {
        $config = self::getSettings($company_id);
        $headers = self::getHeaders($config);
        if (!$headers) return ['status' => false, 'message' => 'Auth failed'];

        $mode = $config['mode'] ?? 'sandbox';
        $url = self::$baseUrl[$mode] . "/checkout/payment/execute/" . $paymentID;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $result = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($result, true);
    }
}
