<?php
// includes/ZiniPay.php - Gateway wrapper for ZiniPay

class ZiniPay {
    private $apiKey;
    private $apiUrl;

    public function __construct($apiKey, $apiUrl) {
        $this->apiKey = trim($apiKey);
        $this->apiUrl = trim(rtrim($apiUrl, '/'));
    }

    public function initPayment($data) {
        $payload = json_encode([
            "amount"       => (float)$data['amount'],
            "cus_name"     => $data['full_name'] ?? 'Customer',
            "cus_email"    => $data['email'] ?? 'customer@vpn.local',
            "cus_phone"    => $data['phone'] ?? '',
            "redirect_url" => $data['redirect_url'] ?? '',
            "cancel_url"   => $data['cancel_url'] ?? '',
            "webhook_url"  => $data['webhook_url'] ?? '',
            "metadata"     => $data['metadata'] ?? []
        ]);

        $ch = curl_init($this->apiUrl . '/v1/payment/create');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json",
            "zini-api-key: " . $this->apiKey
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        curl_close($ch);

        $resData = json_decode($response, true);

        if (isset($resData['payment_url'])) {
            return [
                'status'      => 'true',
                'payment_url' => $resData['payment_url'],
                'invoice_id'  => $resData['invoice_id'] ?? ''
            ];
        }

        return [
            'status'  => 'false',
            'message' => $resData['message'] ?? 'Gateway connection failed.'
        ];
    }

    public function verifyPayment($invoiceId) {
        $ch = curl_init($this->apiUrl . '/v1/payment/verify');
        $payload = json_encode(['invoice_id' => $invoiceId]);

        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'zini-api-key: ' . $this->apiKey
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        curl_close($ch);

        $resData = json_decode($response, true);
        $resStatus = strtoupper($resData['status'] ?? '');
        $is_success = (isset($resData['success']) && $resData['success'] === true) || $resStatus === 'COMPLETED' || $resStatus === 'SUCCESS';

        if ($is_success) {
            return [
                'status'   => 'COMPLETED',
                'amount'   => $resData['amount'] ?? ($resData['data']['amount'] ?? '0.00'),
                'metadata' => $resData['metadata'] ?? ($resData['data']['metadata'] ?? [])
            ];
        }

        return [
            'status' => 'FAILED'
        ];
    }
}
?>
