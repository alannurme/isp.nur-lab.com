<?php

namespace App\Controllers\Gateways;

use App\Controllers\BaseController;

class Piprapay extends BaseController
{
    public function callback()
    {
        $db = \Config\Database::connect();
        $request = $this->request;

        $logDir = WRITEPATH . 'logs/';
        $hitLog = $logDir . 'piprapay_hit.log';
        @file_put_contents($hitLog, date('[Y-m-d H:i:s] ') . $request->getMethod() . " hit from CI4 PipraPay Callback\n", FILE_APPEND);

        $rawBody = $request->getBody();
        $ppLog = $logDir . 'piprapay.log';
        @file_put_contents($ppLog, date('[Y-m-d H:i:s] ') . $rawBody . PHP_EOL, FILE_APPEND);

        $data = json_decode($rawBody, true);
        if (!$data && !empty($request->getPost())) {
            $data = $request->getPost();
        }
        if (!$data && !empty($request->getGet())) {
            $data = $request->getGet();
        }
        if (isset($data['metadata']) && is_string($data['metadata'])) {
            $data['metadata'] = json_decode($data['metadata'], true) ?: [];
        }

        if (!$data) {
            return $this->response->setStatusCode(400)->setBody('Invalid JSON or Empty Request');
        }

        $ppId   = $data['pp_id'] ?? $data['transaction_ref'] ?? $data['invoice_id'] ?? '';
        $status = strtoupper($data['status'] ?? $data['pp_status'] ?? '');

        if (!class_exists('PipraPayHelper')) {
            require_once ROOTPATH . 'includes/piprapay_helper.php';
        }
        if (!class_exists('NotificationHelper')) {
            require_once ROOTPATH . 'includes/notification_helper.php';
        }
        if (!class_exists('SettlementHelper')) {
            require_once ROOTPATH . 'includes/settlement_helper.php';
        }

        $meta = $data['metadata'] ?? [];
        $ourTxId = $meta['transaction_id'] ?? $ppId;

        $payment = null;
        if (!empty($ourTxId)) {
            $payment = $db->table('automated_payments')->where('transaction_id', $ourTxId)->get()->getRowArray();
        }
        if (!$payment && !empty($ppId)) {
            $payment = $db->table('automated_payments')->where('gateway_transaction_id', $ppId)->get()->getRowArray();
        }

        $payload = json_decode($payment['payload'] ?? '{}', true) ?: [];
        $useGlobal = $payload['use_global'] ?? $meta['use_global'] ?? 1;
        $verifyCompanyId = $useGlobal ? null : ($payment['company_id'] ?? $meta['company_id'] ?? null);

        // Always verify directly against pay.nur-lab.com /api/verify-payment
        $vRes = !empty($ppId) ? \PipraPayHelper::verifyPayment($ppId, $verifyCompanyId) : ['success' => false];

        if (!$vRes || empty($vRes['success'])) {
            @file_put_contents($logDir . 'piprapay_error.log', date('[Y-m-d H:i:s] ') . "Verification Failed for pp_id=$ppId tx=$ourTxId. Response: " . json_encode($vRes) . PHP_EOL, FILE_APPEND);
            return $this->response->setStatusCode(401)->setBody('Verification Failed');
        }

        $status = 'COMPLETED';
        $data['amount'] = $vRes['amount'];
        $data['transaction_id'] = $vRes['transaction_id'] ?? $ppId;
        if (!empty($vRes['metadata'])) {
            $meta = array_merge($meta, $vRes['metadata']);
            $data['metadata'] = $meta;
        }

        $actualTxId = $meta['transaction_id'] ?? $ourTxId;
        if (!$payment && !empty($actualTxId)) {
            $payment = $db->table('automated_payments')->where('transaction_id', $actualTxId)->get()->getRowArray();
        }

        if ($status === 'COMPLETED' || $status === 'SUCCESS') {
            if (!$payment) {
                $companyId = !empty($meta['company_id']) ? (int)$meta['company_id'] : 0;
                if ($companyId <= 0) {
                    $fallbackComp = $db->table('companies')->select('id')->orderBy('id', 'ASC')->get()->getRowArray();
                    $companyId = $fallbackComp ? (int)$fallbackComp['id'] : 1;
                }
                $amount = (float)($data['amount'] ?? 0);
                $type = $meta['type'] ?? 'unknown';

                $db->table('automated_payments')->insert([
                    'company_id'             => $companyId,
                    'transaction_id'         => $actualTxId,
                    'amount'                 => $amount,
                    'payment_type'           => $type,
                    'status'                 => 'completed',
                    'gateway_transaction_id' => $data['transaction_id'] ?? $ppId,
                    'payload'                => $rawBody ?: json_encode($data)
                ]);
                $paymentId = $db->insertID();
                $payment = [
                    'id'           => $paymentId,
                    'company_id'   => $companyId,
                    'amount'       => $amount,
                    'payment_type' => $type,
                    'payload'      => json_encode($meta)
                ];
            } else {
                if ($payment['status'] === 'completed') {
                    $metadata = json_decode($payment['payload'] ?? '{}', true) ?: [];
                    $type = $payment['payment_type'] ?? $metadata['type'] ?? 'unknown';
                    if ($type === 'subscription' || $type === 'company_subscription') {
                        $subExists = $db->table('subscriptions')->where('transaction_id', $actualTxId)->get()->getRowArray();
                        if (!$subExists && !empty($metadata['package_id'])) {
                            require_once ROOTPATH . 'includes/subscription_helper.php';
                            \SubscriptionHelper::createAndActivate($payment['company_id'], $metadata['package_id'], $actualTxId, $metadata);
                        }
                    } elseif ($type === 'sms_recharge' || $type === 'company_sms_recharge') {
                        $alreadyLogged = $db->table('sms_recharge_requests')->where('transaction_id', $actualTxId)->get()->getRowArray();
                        if (!$alreadyLogged) {
                            $smsAmount = (int)($metadata['sms_amount'] ?? 0);
                            if ($smsAmount > 0) {
                                $chk = $db->table('company_sms_credits')->select('id')->where('company_id', $payment['company_id'])->get()->getRowArray();
                                if ($chk) {
                                    $db->query("UPDATE company_sms_credits SET balance = balance + ?, total_purchased = total_purchased + ?, expiry_date = DATE_ADD(NOW(), INTERVAL 30 DAY), updated_at = CURRENT_TIMESTAMP WHERE id = ?", [$smsAmount, $smsAmount, $chk['id']]);
                                } else {
                                    $db->query("INSERT INTO company_sms_credits (company_id, balance, total_purchased, expiry_date) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))", [$payment['company_id'], $smsAmount, $smsAmount]);
                                }
                                $db->table('sms_recharge_requests')->insert([
                                    'company_id'       => $payment['company_id'],
                                    'requested_amount' => $smsAmount,
                                    'status'           => 'approved',
                                    'transaction_id'   => $actualTxId,
                                    'admin_note'       => 'Auto-verified via online payment (NurPay IPN)'
                                ]);
                            }
                        }
                    }
                    return $this->response->setBody('Success: Already processed.');
                }

                $db->table('automated_payments')
                    ->where('id', $payment['id'])
                    ->update([
                        'status'                 => 'completed',
                        'gateway_transaction_id' => $data['transaction_id'] ?? $ppId,
                        'payload'                => $rawBody ?: json_encode($data),
                        'updated_at'             => date('Y-m-d H:i:s')
                    ]);
            }

            $companyId = $payment['company_id'];
            $amount    = (float)$payment['amount'];
            $type      = $payment['payment_type'];

            $payloadData = json_decode($payment['payload'] ?? '{}', true) ?: [];
            $metadata = $meta;
            if (empty($metadata)) {
                $metadata = isset($payloadData['metadata']) ? (is_string($payloadData['metadata']) ? (json_decode($payloadData['metadata'], true) ?: []) : $payloadData['metadata']) : $payloadData;
            } else {
                $metadata = array_merge($payloadData, $metadata);
            }
            if (!empty($metadata['type'])) {
                $type = $metadata['type'];
            }

            if ($type === 'subscription' || $type === 'company_subscription') {
                $packageId = $metadata['package_id'] ?? null;

                if ($packageId) {
                    $pkg = $db->table('packages')->where('id', $packageId)->get()->getRowArray();
                    if ($pkg) {
                        $period = $metadata['period'] ?? 'monthly';
                        $price = ($period === 'yearly' && isset($pkg['yearly_price']) && (float)$pkg['yearly_price'] > 0) ? (float)$pkg['yearly_price'] : (float)$pkg['price'];

                        require_once ROOTPATH . 'includes/subscription_helper.php';
                        $metadata['payment_gateway_id'] = 0;
                        $res = \SubscriptionHelper::createAndActivate($companyId, $packageId, $actualTxId, $metadata);

                        if ($res['success']) {
                            $company = $db->table('companies')->select('company_name, phone, email, address')->where('id', $companyId)->get()->getRowArray();
                            $customerName = $company['company_name'] ?? 'Company #' . $companyId;

                            $db->table('service_orders')->insert([
                                'customer_name'  => $customerName,
                                'phone'          => $company['phone'] ?? '',
                                'email'          => $company['email'] ?? '',
                                'address'        => $company['address'] ?? '',
                                'service_name'   => 'Subscription',
                                'package_name'   => $pkg['name'] . ' (' . ucfirst($period) . ')',
                                'price'          => $price,
                                'payment_method' => 'NurPay (PipraPay)',
                                'payment_status' => 'Paid',
                                'transaction_id' => $actualTxId,
                                'status'         => 'Completed'
                            ]);

                            \NotificationHelper::create(0, 'superadmin', null, 'Subscription Paid', "Subscription {$pkg['name']} paid by $customerName via NurPay. Trans ID: $actualTxId", 'success');
                        }
                    }
                }
            } elseif ($type === 'landing_service') {
                $serviceId = $meta['service_id'] ?? null;
                if (!$serviceId && !empty($payment['payload'])) {
                    $savedPayload = json_decode($payment['payload'], true);
                    $serviceId = $savedPayload['service_id'] ?? ($savedPayload['metadata']['service_id'] ?? null);
                }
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
                            'payment_method' => 'NurPay (PipraPay)',
                            'payment_status' => 'Paid',
                            'transaction_id' => $actualTxId,
                            'status'         => 'Pending'
                        ]);

                        \NotificationHelper::create(0, 'superadmin', null, 'Service Ordered & Paid', "Service {$svc['title']} ordered & paid by $customerName. Trans ID: $actualTxId", 'success');
                    }
                }
            } elseif ($type === 'frontend_landing_service') {
                $savedPayload = json_decode($payment['payload'], true);
                $orderId = $savedPayload['order_id'] ?? null;
                if ($orderId) {
                    $db->table('service_orders')->where('id', $orderId)->update(['payment_status' => 'Paid']);
                    $order = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();
                    \NotificationHelper::create(0, 'superadmin', null, 'Order Paid', "Payment confirmed for {$order['service_name']} ({$order['package_name']}) from {$order['customer_name']}.", 'success');
                }
            } elseif ($type === 'sms_recharge') {
                $smsAmount = (int)($meta['sms_amount'] ?? 0);
                if ($smsAmount <= 0 && !empty($payment['payload'])) {
                    $savedPayload = json_decode($payment['payload'], true);
                    $smsAmount = (int)($savedPayload['sms_amount'] ?? ($savedPayload['metadata']['sms_amount'] ?? 0));
                }

                if ($smsAmount <= 0) {
                    return $this->response->setStatusCode(400)->setBody('Error: Missing SMS amount.');
                }

                $chk = $db->table('company_sms_credits')->select('id')->where('company_id', $companyId)->get()->getRowArray();
                if ($chk) {
                    $db->query("UPDATE company_sms_credits SET balance = balance + ?, total_purchased = total_purchased + ?, expiry_date = DATE_ADD(NOW(), INTERVAL 30 DAY), updated_at = CURRENT_TIMESTAMP WHERE id = ?", [$smsAmount, $smsAmount, $chk['id']]);
                } else {
                    $db->query("INSERT INTO company_sms_credits (company_id, balance, total_purchased, expiry_date) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))", [$companyId, $smsAmount, $smsAmount]);
                }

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
                    'payment_method' => 'NurPay (PipraPay)',
                    'payment_status' => 'Paid',
                    'transaction_id' => $actualTxId,
                    'status'         => 'Completed'
                ]);

                $db->table('sms_recharge_requests')->insert([
                    'company_id'         => $companyId,
                    'requested_amount'   => $smsAmount,
                    'status'             => 'approved',
                    'payment_gateway_id' => 0,
                    'transaction_id'     => $actualTxId,
                    'notes'              => 'Automated SMS Top-up',
                    'admin_note'         => 'Automated Payment NurPay (PipraPay)',
                    'updated_at'         => date('Y-m-d H:i:s')
                ]);

                \NotificationHelper::create(0, 'superadmin', null, 'SMS Recharge Paid', "SMS Recharge ($smsAmount credits) for $customerName via NurPay. Trans ID: $actualTxId", 'success');
                \SettlementHelper::record($payment['id']);
            } elseif ($type === 'voucher_purchase' || $type === 'customer_package_recharge') {
                require_once ROOTPATH . 'includes/voucher_helper.php';
                $payloadData = json_decode($payment['payload'] ?? '{}', true);
                $metadata = isset($payloadData['user_id']) ? $payloadData : ($payloadData['metadata'] ?? []);

                $userId = $metadata['user_id'] ?? null;
                $profileId = $metadata['profile_id'] ?? null;

                if ($userId && $profileId) {
                    $res = \VoucherHelper::generateAndActivate($companyId, $userId, $profileId);
                    if (!$res['success']) {
                        $db->table('automated_payments')->where('id', $payment['id'])->update(['status' => 'failed']);
                    }
                }
                \SettlementHelper::record($payment['id']);
            } elseif ($type === 'reseller_voucher_purchase') {
                require_once ROOTPATH . 'includes/voucher_helper.php';
                $payloadData = json_decode($payment['payload'] ?? '{}', true);
                $metadata = isset($payloadData['reseller_name']) ? $payloadData : ($payloadData['metadata'] ?? []);

                $resellerName = $metadata['reseller_name'] ?? null;
                $profileId = $metadata['profile_id'] ?? null;
                $qty = (int)($metadata['qty'] ?? 0);
                $items = $metadata['items'] ?? null;

                if ($resellerName && ($items || ($profileId && $qty > 0))) {
                    $res = \VoucherHelper::purchaseVouchersForReseller($companyId, $resellerName, $items ?: $profileId, $qty, $amount, $actualTxId);
                    if (!$res['success']) {
                        $db->table('automated_payments')->where('id', $payment['id'])->update(['status' => 'failed']);
                    }
                }
                \SettlementHelper::record($payment['id']);
            }

            return $this->response->setBody('Success: Payment processed.');
        }

        return $this->response->setBody('Fail: Payment status ' . ($status ?: 'unknown'));
    }
}
