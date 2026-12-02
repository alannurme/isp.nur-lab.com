<?php
// includes/UddoktaPay.php - Gateway wrapper for standard UddoktaPay

class UddoktaPay {
    private $apiKey;
    private $apiUrl;

    public function __construct($apiKey, $apiUrl) {
        $this->apiKey = trim($apiKey);
        $this->apiUrl = trim(rtrim($apiUrl, '/'));
    }

    public function initPayment($data) {
        $ch = curl_init($this->apiUrl);
        $payload = json_encode($data);
        
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'RT-UDDOKTAPAY-API-KEY: ' . $this->apiKey
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $resData = json_decode($response, true);

        if (isset($resData['payment_url'])) {
            return [
                'status' => 'true',
                'payment_url' => $resData['payment_url'],
                'invoice_id' => $resData['invoice_id'] ?? ''
            ];
        }

        return [
            'status' => 'false',
            'message' => $resData['message'] ?? 'Gateway connection failed.'
        ];
    }

    public function verifyPayment($invoiceId) {
        // e.g. from 'https://sandbox.uddoktapay.com/api/checkout-v2' or '.../api/checkout'
        // to 'https://sandbox.uddoktapay.com/api/verify-payment'
        $verifyUrl = str_replace(['/api/checkout-v2', '/api/checkout'], '/api/verify-payment', $this->apiUrl);
        if (strpos($verifyUrl, '/api/verify-payment') === false) {
            $verifyUrl = rtrim($this->apiUrl, '/') . '/verify-payment';
        }
        
        $ch = curl_init($verifyUrl);
        $payload = json_encode(['invoice_id' => $invoiceId]);
        
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'RT-UDDOKTAPAY-API-KEY: ' . $this->apiKey
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $resData = json_decode($response, true);

        if (isset($resData['status'])) {
            return [
                'status' => strtoupper($resData['status']),
                'amount' => $resData['amount'] ?? '0.00',
                'metadata' => $resData['metadata'] ?? []
            ];
        }

        return [
            'status' => 'FAILED'
        ];
    }
}
?>
