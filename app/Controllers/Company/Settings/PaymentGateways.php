<?php

namespace App\Controllers\Company\Settings;

use App\Controllers\BaseController;

class PaymentGateways extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request ?? \Config\Services::request();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        if (strtolower($request->getMethod()) === 'post' || !empty($_POST)) {
            $gateway_name = $request->getPost('gateway_name') ?? '';

            try {
                if ($gateway_name === 'eps') {
                    $db->query("UPDATE companies SET eps_status = ?, eps_mode = ?, eps_merchant_id = ?, eps_store_id = ?, eps_username = ?, eps_password = ?, eps_hash_key = ? WHERE id = ?", [
                        $request->getPost('eps_status') ?? 'disabled', $request->getPost('eps_mode') ?? 'sandbox',
                        $request->getPost('eps_merchant_id') ?? '', $request->getPost('eps_store_id') ?? '',
                        $request->getPost('eps_username') ?? '', $request->getPost('eps_password') ?? '',
                        $request->getPost('eps_hash_key') ?? '', $company_id
                    ]);
                } elseif ($gateway_name === 'uddoktapay') {
                    $db->query("UPDATE companies SET uddoktapay_status = ?, uddoktapay_api_key = ?, uddoktapay_api_url = ? WHERE id = ?", [
                        $request->getPost('uddoktapay_status') ?? 'disabled',
                        $request->getPost('uddoktapay_api_key') ?? '',
                        $request->getPost('uddoktapay_api_url') ?? '',
                        $company_id
                    ]);
                } elseif ($gateway_name === 'piprapay') {
                    if ($request->getPost('test_piprapay_payment')) {
                        if (!class_exists('PipraPayHelper')) {
                            require_once ROOTPATH . 'includes/piprapay_helper.php';
                        }
                        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
                        $host = $_SERVER['HTTP_HOST'] ?? 'isp.nur-lab.com';
                        $returnUrl = $scheme . '://' . $host . '/company/settings/payment_gateways?pp_test_return=1';
                        $res = \PipraPayHelper::createPayment([
                            'customerName'  => $session->get('username') ?? 'Company Test',
                            'customerEmail' => 'billing@isp.nur-lab.com',
                            'customerPhone' => '01700000000',
                            'amount'        => 10,
                            'currency'      => 'BDT',
                            'redirect_url'  => $returnUrl,
                            'metadata'      => ['type' => 'company_test_payment', 'company_id' => $company_id, 'amount' => 10]
                        ], $company_id);
                        if (!empty($res['payment_url'])) {
                            return redirect()->to($res['payment_url']);
                        }
                        $session->setFlashdata('error', 'PipraPay Test Failed: ' . ($res['message'] ?? 'Unable to connect.'));
                        return redirect()->to('/company/settings/payment_gateways');
                    }
                    $db->query("UPDATE companies SET piprapay_status = ?, piprapay_api_key = ?, piprapay_api_url = ? WHERE id = ?", [
                        $request->getPost('piprapay_status') ?? 'disabled',
                        trim($request->getPost('piprapay_api_key') ?? ''),
                        rtrim(trim($request->getPost('piprapay_api_url') ?? ''), '/'),
                        $company_id
                    ]);
                } elseif ($gateway_name === 'bkash') {
                    $db->query("UPDATE companies SET bkash_status = ?, bkash_mode = ?, bkash_app_key = ?, bkash_app_secret = ?, bkash_username = ?, bkash_password = ? WHERE id = ?", [
                        $request->getPost('bkash_status') ?? 'disabled', $request->getPost('bkash_mode') ?? 'sandbox',
                        $request->getPost('bkash_app_key') ?? '', $request->getPost('bkash_app_secret') ?? '',
                        $request->getPost('bkash_username') ?? '', $request->getPost('bkash_password') ?? '',
                        $company_id
                    ]);
                } elseif ($gateway_name === 'aamarpay') {
                    $db->query("UPDATE companies SET aamarpay_status = ?, aamarpay_mode = ?, aamarpay_store_id = ?, aamarpay_signature_key = ?, aamarpay_api_url = ? WHERE id = ?", [
                        $request->getPost('aamarpay_status') ?? 'disabled', $request->getPost('aamarpay_mode') ?? 'sandbox',
                        $request->getPost('aamarpay_store_id') ?? '', $request->getPost('aamarpay_signature_key') ?? '',
                        $request->getPost('aamarpay_api_url') ?? '', $company_id
                    ]);
                } elseif ($gateway_name === 'sslcommerz') {
                    $db->query("UPDATE companies SET sslcommerz_status = ?, sslcommerz_mode = ?, sslcommerz_store_id = ?, sslcommerz_store_password = ? WHERE id = ?", [
                        $request->getPost('sslcommerz_status') ?? 'disabled', $request->getPost('sslcommerz_mode') ?? 'sandbox',
                        $request->getPost('sslcommerz_store_id') ?? '', $request->getPost('sslcommerz_store_password') ?? '',
                        $company_id
                    ]);
                } elseif ($gateway_name === 'paystation') {
                    $db->query("UPDATE companies SET paystation_status = ?, paystation_merchant_id = ?, paystation_password = ? WHERE id = ?", [
                        $request->getPost('paystation_status') ?? 'disabled',
                        $request->getPost('paystation_merchant_id') ?? '',
                        $request->getPost('paystation_password') ?? '',
                        $company_id
                    ]);
                } elseif ($gateway_name === 'piprapay' || $gateway_name === 'nurlabpay') {
                    $status = $request->getPost('nurlabpay_status') ?? $request->getPost('piprapay_status') ?? 'disabled';
                    $api_key = $request->getPost('nurlabpay_api_key') ?? $request->getPost('piprapay_api_key') ?? '';
                    $api_url = $request->getPost('nurlabpay_api_url') ?? $request->getPost('piprapay_api_url') ?? '';
                    $db->query("UPDATE companies SET piprapay_status = ?, piprapay_api_key = ?, piprapay_api_url = ?, nurlabpay_status = ?, nurlabpay_api_key = ?, nurlabpay_api_url = ? WHERE id = ?", [
                        $status, $api_key, $api_url, $status, $api_key, $api_url, $company_id
                    ]);
                } elseif ($gateway_name === 'preference') {
                    $use_global = $request->getPost('use_global_gateways') ? 1 : 0;
                    $db->query("UPDATE companies SET use_global_gateways = ? WHERE id = ?", [$use_global, $company_id]);
                }

                $session->setFlashdata('success', 'Payment gateway settings updated successfully!');
            } catch (\Throwable $e) {
                $session->setFlashdata('error', 'Error updating payment gateway: ' . $e->getMessage());
            }

            return redirect()->to(base_url('company/settings/payment_gateways'));
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $data = [
            'company' => $company,
        ];

        return view('company/settings/payment_gateways', $data);
    }
}
