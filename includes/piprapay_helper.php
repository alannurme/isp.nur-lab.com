<?php
require_once __DIR__ . '/db.php';

class PipraPayHelper
{
    /**
     * Fetch settings from DB (can be company-specific or global super-admin settings)
     */
    public static function getSettings($company_id = null)
    {
        $db = Database::getInstance();

        if ($company_id) {
            try {
                $company = $db->fetchOne("SELECT piprapay_api_key, piprapay_api_url, piprapay_status FROM companies WHERE id = ?", [$company_id]);
                if ($company) {
                    return [
                        'status' => $company['piprapay_status'] ?? 'disabled',
                        'api_key' => $company['piprapay_api_key'] ?? '',
                        'api_url' => $company['piprapay_api_url'] ?? ''
                    ];
                }
            } catch (\Throwable $e) {}
        }

        // Fallback to Global Settings
        $res = $db->fetchAll("SELECT * FROM settings WHERE setting_key LIKE 'piprapay_%'");
        $config = [];
        foreach ($res as $row) {
            $config[$row['setting_key']] = $row['setting_value'];
        }

        return [
            'status' => $config['piprapay_status'] ?? 'disabled',
            'api_key' => $config['piprapay_api_key'] ?? '',
            'api_url' => $config['piprapay_api_url'] ?? ''
        ];
    }

    /**
     * Create a payment request on pay.nur-lab.com (PipraPay V3)
     *
     * @param array $data ['customerName','customerEmail','customerPhone','amount','metadata','redirect_url','webhook_url']
     * @param int|null $company_id If provided, use company-specific settings
     * @return array Response with payment_url & pp_id
     */
    public static function createPayment($data, $company_id = null)
    {
        $config = self::getSettings($company_id);
        if (($config['status'] ?? 'disabled') !== 'enabled') {
            return ['success' => false, 'message' => 'PipraPay (pay.nur-lab.com) is currently disabled.'];
        }

        if (empty($config['api_key']) || empty($config['api_url'])) {
            return ['success' => false, 'message' => 'PipraPay API URL or API key is not configured.'];
        }

        $baseUrl = rtrim($config['api_url'], '/');
        if (!preg_match('#/api$#i', $baseUrl)) {
            $baseUrl .= '/api';
        }
        $url = $baseUrl . '/checkout/redirect';

        $header = [
            "Content-Type: application/json",
            "MHS-PIPRAPAY-API-KEY: " . $config['api_key']
        ];

        // Deduce webhook_url if not provided
        $webhook_url = $data['webhook_url'] ?? '';
        if (empty($webhook_url) && !empty($data['redirect_url'])) {
            $parsed = parse_url($data['redirect_url']);
            $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
            $path = $parsed['path'] ?? '';
            $base_path = preg_replace('/(\/company\/.*|\/customer\/.*|\/reseller\/.*)/', '', $path);
            $webhook_url = ($parsed['scheme'] ?? 'https') . '://' . ($parsed['host'] ?? '') . $port . rtrim($base_path, '/') . '/gateways/piprapay/callback';
        }

        $redirect_url = $data['redirect_url'] ?? $data['return_url'] ?? '';

        // Auto-fix protocol to https on live/non-localhost servers
        $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['SERVER_PORT'] ?? '') == 443
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || (($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on');

        if ($is_https) {
            $redirect_url = preg_replace('/^http:\/\//i', 'https://', $redirect_url);
            $webhook_url  = preg_replace('/^http:\/\//i', 'https://', $webhook_url);
        }

        $cus_email = !empty($data['customerEmail']) ? $data['customerEmail'] : (!empty($data['email']) ? $data['email'] : 'customer@isp.nur-lab.com');
        $cus_phone = !empty($data['customerPhone']) ? $data['customerPhone'] : (!empty($data['phone']) ? $data['phone'] : '01700000000');
        $cus_name  = !empty($data['customerName']) ? $data['customerName'] : (!empty($data['full_name']) ? $data['full_name'] : 'Customer');

        $payload = [
            'full_name'     => $cus_name,
            'email_address' => $cus_email,
            'mobile_number' => $cus_phone,
            'amount'        => (float)$data['amount'],
            'currency'      => $data['currency'] ?? 'BDT',
            'return_url'    => $redirect_url,
            'webhook_url'   => $webhook_url,
            'metadata'      => $data['metadata'] ?? []
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return ['success' => false, 'message' => 'Curl Error: ' . $err];
        }

        $resData = json_decode($response, true);
        if (!empty($resData['pp_url']) && !empty($resData['pp_id'])) {
            return [
                'status'      => true,
                'success'     => true,
                'payment_url' => $resData['pp_url'],
                'pp_id'       => $resData['pp_id'],
                'invoice_id'  => $resData['pp_id']
            ];
        }

        // Log failure details
        if (!is_dir(__DIR__ . '/../gateways/data')) {
            @mkdir(__DIR__ . '/../gateways/data', 0777, true);
        }
        @file_put_contents(
            __DIR__ . '/../gateways/data/piprapay_error.txt',
            date('[Y-m-d H:i:s] ') . "Create payment failed. URL: $url Response: " . $response . " Payload: " . json_encode($payload) . PHP_EOL,
            FILE_APPEND
        );

        $errMsg = $resData['error']['message'] ?? $resData['message'] ?? 'Failed to create PipraPay checkout session.';
        return [
            'success' => false,
            'message' => $errMsg
        ];
    }

    /**
     * Verify payment directly via pay.nur-lab.com /api/verify-payment
     *
     * @param string $pp_id The PipraPay payment ref (pp_id / transaction_ref)
     * @param int|null $company_id If provided, use company-specific settings
     * @return array
     */
    public static function verifyPayment($pp_id, $company_id = null)
    {
        $config = self::getSettings($company_id);
        if (empty($config['api_key']) || empty($config['api_url'])) {
            return ['success' => false, 'message' => 'PipraPay API URL or API key is not configured.'];
        }

        if (empty($pp_id)) {
            return ['success' => false, 'message' => 'Missing payment ID (pp_id).'];
        }

        $baseUrl = rtrim($config['api_url'], '/');
        if (!preg_match('#/api$#i', $baseUrl)) {
            $baseUrl .= '/api';
        }
        $verifyUrl = $baseUrl . '/verify-payment';
        $header = [
            "Content-Type: application/json",
            "MHS-PIPRAPAY-API-KEY: " . $config['api_key']
        ];
        $payload = [
            'pp_id' => $pp_id
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $verifyUrl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return ['success' => false, 'message' => 'Verify Curl Error: ' . $err];
        }

        $resData = json_decode($response, true);
        $status = strtolower($resData['status'] ?? '');

        if ($status === 'completed' || $status === 'success' || $status === 'paid') {
            $metadata = [];
            if (!empty($resData['metadata'])) {
                $metadata = is_string($resData['metadata']) ? (json_decode($resData['metadata'], true) ?: []) : $resData['metadata'];
            }
            return [
                'status'         => 'SUCCESS',
                'success'        => true,
                'pp_id'          => $resData['pp_id'] ?? $pp_id,
                'transaction_id' => $resData['transaction_id'] ?? $pp_id,
                'payment_method' => $resData['gateway'] ?? 'PipraPay',
                'sender'         => $resData['sender'] ?? '',
                'amount'         => (float)($resData['amount'] ?? 0),
                'metadata'       => $metadata
            ];
        }

        return [
            'success' => false,
            'status'  => $resData['status'] ?? 'PENDING',
            'message' => $resData['error']['message'] ?? $resData['message'] ?? 'Payment not completed yet.'
        ];
    }
}
