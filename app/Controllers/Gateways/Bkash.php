<?php

namespace App\Controllers\Gateways;

use App\Controllers\BaseController;

class Bkash extends BaseController
{
    public function callback()
    {
        $db = \Config\Database::connect();
        $request = $this->request;

        $paymentId = $request->getGet('paymentID') ?? '';
        $status    = $request->getGet('status') ?? '';

        if (!$paymentId) {
            return $this->response->setStatusCode(400)->setBody('Invalid request');
        }

        $payment = $db->table('automated_payments')
            ->where('gateway_transaction_id', $paymentId)
            ->get()->getRowArray();

        if (!$payment) {
            return $this->response->setStatusCode(404)->setBody('Transaction record not found.');
        }

        $companyId = $payment['company_id'];

        if (!class_exists('BkashHelper')) {
            require_once ROOTPATH . 'includes/bkash_helper.php';
        }
        if (!class_exists('NotificationHelper')) {
            require_once ROOTPATH . 'includes/notification_helper.php';
        }
        if (!class_exists('SettlementHelper')) {
            require_once ROOTPATH . 'includes/settlement_helper.php';
        }

        if ($status === 'success') {
            $payload = json_decode($payment['payload'] ?? '{}', true);
            $useGlobal = $payload['use_global'] ?? 0;
            $targetCompanyId = $useGlobal ? null : $companyId;

            $response = \BkashHelper::executePayment($paymentId, $targetCompanyId);

            if (isset($response['transactionStatus']) && $response['transactionStatus'] === 'Completed') {
                $trxId = $response['trxID'];

                $db->table('automated_payments')
                    ->where('id', $payment['id'])
                    ->update([
                        'status'                 => 'completed',
                        'gateway_transaction_id' => $trxId,
                        'updated_at'             => date('Y-m-d H:i:s')
                    ]);

                if ($payment['payment_type'] === 'subscription' || $payment['payment_type'] === 'company_subscription') {
                    $metadata = json_decode($payment['payload'], true);
                    $packageId = $metadata['package_id'] ?? null;

                    if ($packageId) {
                        $pkg = $db->table('packages')->where('id', $packageId)->get()->getRowArray();
                        if ($pkg) {
                            require_once ROOTPATH . 'includes/subscription_helper.php';
                            $metadata['payment_gateway_id'] = 0;
                            $res = \SubscriptionHelper::createAndActivate($companyId, $packageId, $trxId, $metadata);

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
                                    'payment_method' => 'bKash',
                                    'payment_status' => 'Paid',
                                    'transaction_id' => $trxId,
                                    'status'         => 'Completed'
                                ]);

                                \NotificationHelper::create(0, 'superadmin', null, 'Subscription Paid', "Subscription {$pkg['name']} paid by $customerName via bKash. Trans ID: {$trxId}", 'success');
                            }
                        }
                    }
                } elseif ($payment['payment_type'] === 'landing_service') {
                    $metadata = json_decode($payment['payload'], true);
                    $serviceId = $metadata['service_id'] ?? null;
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
                                'payment_method' => 'bKash',
                                'payment_status' => 'Paid',
                                'transaction_id' => $trxId,
                                'status'         => 'Pending'
                            ]);

                            \NotificationHelper::create(0, 'superadmin', null, 'Service Ordered & Paid', "Service {$svc['title']} ordered & paid by $customerName via bKash. Trans ID: {$trxId}", 'success');
                        }
                    }
                } elseif ($payment['payment_type'] === 'frontend_landing_service') {
                    $metadata = json_decode($payment['payload'], true);
                    $orderId = $metadata['order_id'] ?? null;
                    if ($orderId) {
                        $db->table('service_orders')->where('id', $orderId)->update(['payment_status' => 'Paid']);
                        $order = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();
                        \NotificationHelper::create(0, 'superadmin', null, 'Order Paid', "Payment confirmed for {$order['service_name']} ({$order['package_name']}) from {$order['customer_name']}.", 'success');
                    }
                } elseif ($payment['payment_type'] === 'sms_recharge') {
                    $metadata = json_decode($payment['payload'], true);
                    $smsAmount = $metadata['sms_amount'] ?? 0;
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
                            'transaction_id'     => $trxId,
                            'notes'              => 'Automated SMS Top-up',
                            'admin_note'         => 'Automated Payment bKash',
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
                            'price'          => $payment['amount'],
                            'payment_method' => 'bKash',
                            'payment_status' => 'Paid',
                            'transaction_id' => $trxId,
                            'status'         => 'Completed'
                        ]);

                        \NotificationHelper::create(0, 'superadmin', null, 'SMS Recharge Paid', "SMS Recharge ($smsAmount credits) paid by $customerName via bKash. Trans ID: {$trxId}", 'success');
                    }
                } elseif ($payment['payment_type'] === 'voucher_purchase' || $payment['payment_type'] === 'customer_package_recharge') {
                    require_once ROOTPATH . 'includes/voucher_helper.php';
                    $metadata = json_decode($payment['payload'], true);
                    $userId = $metadata['user_id'] ?? null;
                    $profileId = $metadata['profile_id'] ?? null;

                    if ($userId && $profileId) {
                        $res = \VoucherHelper::generateAndActivate($companyId, $userId, $profileId);
                        $statusText = $res['success'] ? 'completed' : 'error';
                        $db->table('automated_payments')->where('id', $payment['id'])->update(['status' => $statusText, 'admin_note' => $res['message']]);
                    }
                } elseif ($payment['payment_type'] === 'reseller_voucher_purchase') {
                    require_once ROOTPATH . 'includes/voucher_helper.php';
                    $metadata = json_decode($payment['payload'], true);
                    $resellerName = $metadata['reseller_name'] ?? null;
                    $profileId = $metadata['profile_id'] ?? null;
                    $qty = (int)($metadata['qty'] ?? 0);
                    $items = $metadata['items'] ?? null;

                    if ($resellerName && ($items || ($profileId && $qty > 0))) {
                        $res = \VoucherHelper::purchaseVouchersForReseller($companyId, $resellerName, $items ?: $profileId, $qty, (float)$payment['amount'], $payment['transaction_id']);
                        $statusText = $res['success'] ? 'completed' : 'error';
                        $db->table('automated_payments')->where('id', $payment['id'])->update(['status' => $statusText, 'admin_note' => $res['message']]);
                    }
                }

                \SettlementHelper::record($payment['id']);

                $redirectUrl = site_url('company/settings/subscription') . '?pay_status=success&tran_id=' . $payment['transaction_id'];
                if ($payment['payment_type'] === 'voucher_purchase' || $payment['payment_type'] === 'customer_package_recharge') {
                    $redirectUrl = site_url('customer/recharge_history') . '?pay_status=success&tran_id=' . $payment['transaction_id'];
                } elseif ($payment['payment_type'] === 'reseller_voucher_purchase') {
                    $redirectUrl = site_url('reseller/purchase_history') . '?pay_status=success&tran_id=' . $payment['transaction_id'];
                }
                return redirect()->to($redirectUrl);
            } else {
                $errorMsg = $response['errorMessage'] ?? 'Execute Failed';
                $db->table('automated_payments')->where('id', $payment['id'])->update([
                    'status'     => 'failed',
                    'admin_note' => $errorMsg
                ]);

                $redirectUrl = ($payment['payment_type'] === 'voucher_purchase' || $payment['payment_type'] === 'customer_package_recharge')
                    ? site_url('customer/recharge_history') . '?pay_status=fail&msg=' . urlencode($errorMsg)
                    : site_url('company/settings/subscription') . '?pay_status=fail&msg=' . urlencode($errorMsg);
                return redirect()->to($redirectUrl);
            }
        } else {
            $db->table('automated_payments')->where('id', $payment['id'])->update(['status' => 'cancelled']);
            $redirectUrl = ($payment['payment_type'] === 'voucher_purchase' || $payment['payment_type'] === 'customer_package_recharge')
                ? site_url('customer/recharge_history') . '?pay_status=cancel'
                : site_url('company/settings/subscription') . '?pay_status=cancel';
            return redirect()->to($redirectUrl);
        }
    }
}
