<?php

namespace App\Controllers\Gateways;

use App\Controllers\BaseController;

class Eps extends BaseController
{
    public function callback()
    {
        $db = \Config\Database::connect();
        $request = $this->request;

        $logFile = WRITEPATH . 'logs/eps_callback_fallback.log';
        @file_put_contents($logFile, date('[Y-m-d H:i:s] ') . "EPS Callback Triggered: " . json_encode($request->getGet()) . "\n", FILE_APPEND);

        $merchantTxnId = $request->getGet('merchantTransactionId') ?? null;

        if (!$merchantTxnId) {
            @file_put_contents($logFile, date('[Y-m-d H:i:s] ') . "ERROR: No merchantTransactionId in EPS callback\n", FILE_APPEND);
            return $this->response->setStatusCode(400)->setBody('Invalid request.');
        }

        $payment = $db->table('automated_payments')
            ->where('transaction_id', $merchantTxnId)
            ->get()->getRowArray();

        if (!$payment) {
            @file_put_contents($logFile, date('[Y-m-d H:i:s] ') . "ERROR: Payment record not found for Tx: $merchantTxnId\n", FILE_APPEND);
            return $this->response->setStatusCode(404)->setBody('Transaction not found.');
        }

        if ($payment['status'] === 'completed') {
            return redirect()->to(site_url('customer/recharge') . '?success=' . urlencode('Payment already processed.'));
        }

        if (!class_exists('EPSHelper')) {
            require_once ROOTPATH . 'includes/eps_helper.php';
        }
        if (!class_exists('VoucherHelper')) {
            require_once ROOTPATH . 'includes/voucher_helper.php';
        }
        if (!class_exists('NotificationHelper')) {
            require_once ROOTPATH . 'includes/notification_helper.php';
        }
        if (!class_exists('SettlementHelper')) {
            require_once ROOTPATH . 'includes/settlement_helper.php';
        }

        $payload = json_decode($payment['payload'] ?? '{}', true);
        $useGlobal = $payload['use_global'] ?? 0;
        $targetCompanyId = $useGlobal ? null : $payment['company_id'];

        $verification = \EPSHelper::verifyTransaction($merchantTxnId, $targetCompanyId);

        if ($verification['success']) {
            $db->table('automated_payments')
                ->where('id', $payment['id'])
                ->update([
                    'status'                 => 'completed',
                    'gateway_transaction_id' => $verification['data']['TransactionId'] ?? '',
                    'updated_at'             => date('Y-m-d H:i:s')
                ]);

            $companyId = $payment['company_id'];
            $amount = (float)$payment['amount'];
            $type = $payment['payment_type'];

            if ($type === 'voucher_purchase') {
                $userId = $payload['user_id'];
                $profileId = $payload['profile_id'];

                $result = \VoucherHelper::generateAndActivate($companyId, $userId, $profileId);
                $redirectUrl = site_url('customer/recharge') . ($result['success'] ? '?success=' : '?error=') . urlencode($result['message']);
                return redirect()->to($redirectUrl);
            } elseif ($type === 'reseller_voucher_purchase') {
                $resellerName = $payload['reseller_name'];
                $profileId = $payload['profile_id'];
                $qty = $payload['qty'];
                $items = $payload['items'] ?? null;

                $result = \VoucherHelper::purchaseVouchersForReseller($companyId, $resellerName, $items ?: $profileId, $qty, $amount, $merchantTxnId);
                $redirectUrl = site_url('reseller/purchase_history') . ($result['success'] ? '?success=' : '?error=') . urlencode($result['message']);
                return redirect()->to($redirectUrl);
            } elseif ($type === 'subscription' || $type === 'company_subscription') {
                $packageId = $payload['package_id'] ?? null;
                if ($packageId) {
                    $pkg = $db->table('packages')->where('id', $packageId)->get()->getRowArray();
                    if ($pkg) {
                        require_once ROOTPATH . 'includes/subscription_helper.php';
                        $res = \SubscriptionHelper::createAndActivate($companyId, $packageId, $merchantTxnId, $payload);
                        if ($res['success']) {
                            $company = $db->table('companies')->select('company_name, phone, email, address')->where('id', $companyId)->get()->getRowArray();
                            $customerName = $company['company_name'] ?? 'Company #' . $companyId;

                            $db->table('service_orders')->insert([
                                'customer_name'  => $customerName,
                                'phone'          => $company['phone'] ?? '',
                                'email'          => $company['email'] ?? '',
                                'address'        => $company['address'] ?? '',
                                'service_name'   => 'Subscription',
                                'package_name'   => $pkg['name'],
                                'price'          => $pkg['price'],
                                'payment_method' => 'EPS',
                                'payment_status' => 'Paid',
                                'transaction_id' => $merchantTxnId,
                                'status'         => 'Completed'
                            ]);

                            \NotificationHelper::create(0, 'superadmin', null, 'Subscription Paid', "Subscription {$pkg['name']} paid by $customerName via EPS. Trans ID: $merchantTxnId", 'success');
                        }
                    }
                }
                return redirect()->to(site_url('company/settings/subscription') . '?success=' . urlencode('Subscription updated successfully.'));
            } elseif ($type === 'landing_service') {
                $serviceId = $payload['service_id'] ?? null;
                if ($serviceId) {
                    $svc = $db->table('landing_services')->where('id', $serviceId)->get()->getRowArray();
                    if ($svc) {
                        $company = $db->table('companies')->select('company_name, phone, email, address')->where('id', $companyId)->get()->getRowArray();
                        $customerName = $company['company_name'] ?? 'Company #' . $companyId;

                        $db->table('service_orders')->insert([
                            'customer_name'  => $customerName,
                            'phone'          => $company['phone'] ?? '',
                            'email'          => $company['email'] ?? '',
                            'address'        => $company['address'] ?? '',
                            'service_name'   => $svc['title'],
                            'package_name'   => $svc['title'],
                            'price'          => (float)$svc['price'],
                            'payment_method' => 'EPS',
                            'payment_status' => 'Paid',
                            'transaction_id' => $merchantTxnId,
                            'status'         => 'Pending'
                        ]);

                        \NotificationHelper::create(0, 'superadmin', null, 'Service Ordered & Paid', "Service {$svc['title']} ordered & paid by $customerName. Trans ID: $merchantTxnId", 'success');
                    }
                }
                return redirect()->to(site_url('company/buy_services') . '?success=' . urlencode('Service purchased successfully.'));
            } elseif ($type === 'frontend_landing_service') {
                $orderId = $payload['order_id'] ?? null;
                if ($orderId) {
                    $db->table('service_orders')->where('id', $orderId)->update(['payment_status' => 'Paid']);
                    $order = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();
                    \NotificationHelper::create(0, 'superadmin', null, 'Order Paid', "Payment confirmed for {$order['service_name']} ({$order['package_name']}) from {$order['customer_name']}.", 'success');
                }
                return redirect()->to(site_url('services') . '?pay_status=success');
            } elseif ($type === 'sms_recharge') {
                $smsAmount = (int)($payload['sms_amount'] ?? 0);
                if ($smsAmount > 0) {
                    $chk = $db->table('company_sms_credits')->select('id')->where('company_id', $companyId)->get()->getRowArray();
                    if ($chk) {
                        $db->query("UPDATE company_sms_credits SET balance = balance + ?, total_purchased = total_purchased + ?, expiry_date = DATE_ADD(NOW(), INTERVAL 30 DAY), updated_at = CURRENT_TIMESTAMP WHERE id = ?", [$smsAmount, $smsAmount, $chk['id']]);
                    } else {
                        $db->query("INSERT INTO company_sms_credits (company_id, balance, total_purchased, expiry_date) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))", [$companyId, $smsAmount, $smsAmount]);
                    }

                    $db->table('sms_recharge_requests')->insert([
                        'company_id'         => $companyId,
                        'requested_amount'   => $smsAmount,
                        'status'             => 'approved',
                        'payment_gateway_id' => 0,
                        'transaction_id'     => $merchantTxnId,
                        'notes'              => 'Automated SMS Top-up',
                        'admin_note'         => 'Automated Payment EPS',
                        'updated_at'         => date('Y-m-d H:i:s')
                    ]);

                    $company = $db->table('companies')->select('company_name, phone, email, address')->where('id', $companyId)->get()->getRowArray();
                    $customerName = $company['company_name'] ?? 'Company #' . $companyId;

                    $db->table('service_orders')->insert([
                        'customer_name'  => $customerName,
                        'phone'          => $company['phone'] ?? '',
                        'email'          => $company['email'] ?? '',
                        'address'        => $company['address'] ?? '',
                        'service_name'   => 'SMS Recharge',
                        'package_name'   => $smsAmount . ' Credits',
                        'price'          => $amount,
                        'payment_method' => 'EPS',
                        'payment_status' => 'Paid',
                        'transaction_id' => $merchantTxnId,
                        'status'         => 'Completed'
                    ]);

                    \NotificationHelper::create(0, 'superadmin', null, 'SMS Recharge Paid', "SMS Recharge ($smsAmount credits) paid by $customerName via EPS. Trans ID: $merchantTxnId", 'success');
                }
                return redirect()->to(site_url('company/sms/recharge') . '?success=' . urlencode('SMS balance updated.'));
            } else {
                return redirect()->to(site_url('/') . '?success=' . urlencode('Payment completed.'));
            }

            \SettlementHelper::record($payment['id']);
        } else {
            $statusStr = $verification['data']['Status'] ?? 'failed';
            $db->table('automated_payments')->where('id', $payment['id'])->update([
                'status'     => strtolower($statusStr),
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            $errorMsg = $verification['message'] ?? 'Payment verification failed.';
            return redirect()->to(site_url('customer/recharge') . '?error=' . urlencode($errorMsg));
        }
    }
}
