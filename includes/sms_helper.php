<?php
require_once __DIR__ . '/db.php';

class SMSHelper
{
    /**
     * Send an SMS to a recipient
     * 
     * @param int $company_id The ID of the company sending the SMS
     * @param string $recipient The mobile number
     * @param string $message The message content
     * @param string $type The category of SMS (manual, welcome, recharge, alert)
     * @return array ['success' => bool, 'message' => string]
     */
    public static function send($company_id, $recipient, $message, $type = 'manual', $update_log_id = null)
    {
        $db = Database::getInstance();
        $recipient = self::formatNumber($recipient);
 
        // 1. Get Default Active Gateway & Secondary Active Failover Gateways
        $gateways = $db->fetchAll("SELECT * FROM sms_gateways WHERE status = 'active' ORDER BY is_default DESC, id ASC");
        if (empty($gateways)) {
            self::log($company_id, $recipient, $message, null, 'failed', 'No active gateway found', $type, $update_log_id);
            return ['success' => false, 'message' => 'System SMS Gateway error. No active gateways.'];
        }

        // 2. Check Company Balance & Expiry (Bypass for System/Admin)
        $is_system = ($company_id <= 0 || $company_id === null);
        $credit = null;
        
        $credits_required = self::countCredits($message);

        if (!$is_system) {
            // Auto sync expired credits
            self::syncExpiredCredits($company_id);

            $credit = $db->fetchOne("SELECT balance, expiry_date FROM company_sms_credits WHERE company_id = ?", [$company_id]);
            
            // Handle Expiry
            if ($credit && $credit['expiry_date'] && strtotime($credit['expiry_date']) < time()) {
                if ($credit['balance'] > 0) {
                    $db->exec("UPDATE company_sms_credits SET balance = 0 WHERE company_id = ?", [$company_id]);
                    $credit['balance'] = 0;
                }
            }

            if (!$credit || $credit['balance'] < $credits_required) {
                return ['success' => false, 'message' => 'Insufficient SMS Credits (Required: ' . $credits_required . ') or Credits Expired. Please recharge.'];
            }
        }

        // 3. Send SMS via API (Failover Loop over active gateways)
        $last_error_detail = 'Unknown error';
        foreach ($gateways as $gateway) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_URL, $gateway['api_url']);
            curl_setopt($ch, CURLOPT_POST, true);

            // Dynamic parameters from database
            $param_key    = !empty($gateway['param_api_key']) ? $gateway['param_api_key'] : 'key';
            $param_num    = !empty($gateway['param_number']) ? $gateway['param_number'] : 'number';
            $param_msg    = !empty($gateway['param_message']) ? $gateway['param_message'] : 'message';
            $param_sender = !empty($gateway['param_sender_id']) ? $gateway['param_sender_id'] : 'sender_id';

            $is_rest_api = (strpos($gateway['api_url'], '/api/v1') !== false);

            if ($is_rest_api) {
                $post_data = [
                    'mobile_numbers' => [$recipient],
                    'message'        => $message
                ];

                $device_id = trim($gateway['device_id'] ?? '');
                $sender_id = trim($gateway['sender_id'] ?? '');

                $has_device = ($device_id !== '');
                $has_sender = ($sender_id !== '');

                if ($has_device) {
                    $post_data['sims'] = is_numeric($device_id) ? [(int)$device_id] : [$device_id];
                }
                if ($has_sender) {
                    $post_data['sender_ids'] = is_numeric($sender_id) ? [(int)$sender_id] : [$sender_id];
                }

                if (!$has_device && !$has_sender) {
                    $post_data['sims'] = ['*'];
                }

                $post_body = json_encode($post_data);
                $content_type = 'Content-Type: application/json';
            } else {
                $device_param = (isset($gateway['device_id']) && $gateway['device_id'] !== '') ? $gateway['device_id'] : '0';
                $prioritize_param = !empty($gateway['prioritize']) ? (int)$gateway['prioritize'] : 0;

                $post_data = [
                    $param_key    => $gateway['api_key'],
                    $param_num    => $recipient,
                    $param_msg    => $message,
                    'type'        => 'sms',
                    'devices'     => $device_param,
                    'prioritize'  => $prioritize_param
                ];
                if (!empty($gateway['sender_id'])) {
                    $post_data[$param_sender] = $gateway['sender_id'];
                }
                if ($param_key !== 'key') {
                    $post_data['key'] = $gateway['api_key'];
                }
                $post_body = http_build_query($post_data);
                $content_type = 'Content-Type: application/x-www-form-urlencoded';
            }

            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post_body);
            $headers = ['Accept: application/json', $content_type];
            if (!empty($gateway['api_key'])) {
                $headers[] = 'Authorization: Bearer ' . trim($gateway['api_key']);
            }
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($ch);
            curl_close($ch);

            // 4. Handle Response & Body Validation
            $is_success_code = ($http_code >= 200 && $http_code <= 202);
            $resp_text = strtoupper((string)$response);
            
            // Validate response body for hidden API errors even if HTTP Code is 200
            $has_body_error = (
                strpos($resp_text, '"STATUS":"FAILED"') !== false || 
                strpos($resp_text, '"STATUS":"ERROR"') !== false || 
                strpos($resp_text, '"RESPONSE_CODE":1002') !== false ||
                strpos($resp_text, 'INVALID_API_KEY') !== false ||
                strpos($resp_text, 'INVALID API KEY') !== false ||
                strpos($resp_text, 'INSUFFICIENT_BALANCE') !== false ||
                strpos($resp_text, 'INSUFFICIENT BALANCE') !== false ||
                strpos($resp_text, '"ERR_CODE"') !== false
            );

            if ($is_success_code && !$curl_error && !$has_body_error) {
                // Deduct Credits (Only if not system bypass)
                if (!$is_system) {
                    $db->exec("UPDATE company_sms_credits SET balance = balance - ?, total_sent = total_sent + ? WHERE company_id = ?", [$credits_required, $credits_required, $company_id]);
                    
                    // Check for Low Credit Alert (after deduction)
                    $new_balance = ($credit['balance'] - $credits_required);
                    $threshold = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_low_credit_threshold'")['setting_value'] ?? 50;
                    if ($new_balance <= $threshold && $credit['balance'] > $threshold) {
                        self::sendLowCreditAlert($company_id, $new_balance);
                    }
                }

                // Log Success
                self::log($company_id, $recipient, $message, $gateway['name'], 'sent', (string)$response, $type, $update_log_id, $credits_required);
                return ['success' => true, 'message' => 'SMS Sent Successfully via ' . $gateway['name']];
            } else {
                $last_error_detail = $curl_error ?: "HTTP $http_code: " . ($response ?: 'Gateway error');
                self::log($company_id, $recipient, $message, $gateway['name'], 'failed', (string)$last_error_detail, $type, $update_log_id, $credits_required);
            }
        }

        return ['success' => false, 'message' => 'All Gateways Failed. Last Error: ' . $last_error_detail];
    }

    /**
     * Normalizes Bangladeshi phone numbers to the format 8801XXXXXXXXX
     */
    private static function formatNumber($number)
    {
        // Remove all non-numeric characters
        $number = preg_replace('/[^0-9]/', '', (string)$number);

        // If it starts with 880 (13 digits), return clean
        if (strpos($number, '880') === 0 && strlen($number) === 13) {
            return $number;
        }
        // If it starts with 01 (11 digits), prepend 88
        if (strlen($number) == 11 && strpos($number, '0') === 0) {
            $number = '88' . $number;
        }
        // If it starts with 1 (10 digits), prepend 880
        elseif (strlen($number) == 10 && strpos($number, '1') === 0) {
            $number = '880' . $number;
        }

        return $number;
    }

    private static function log($company_id, $recipient, $message, $gateway, $status, $response, $type = 'manual', $update_log_id = null, $cost = 1)
    {
        if ($company_id === null || $company_id < 0) return; // Skip logging only if company_id is null or negative
        
        $db = Database::getInstance();
        if ($update_log_id) {
            $db->exec(
                "UPDATE sms_logs SET status = ?, api_response = ?, gateway_used = ?, sent_at = CURRENT_TIMESTAMP, cost = ? WHERE id = ?",
                [$status, $response, $gateway, $cost, $update_log_id]
            );
        } else {
            $db->exec(
                "INSERT INTO sms_logs (company_id, recipient, message, gateway_used, status, api_response, sms_type, cost) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [$company_id, $recipient, $message, $gateway, $status, $response, $type, $cost]
            );
        }
    }

    /**
     * Send Welcome SMS to a new user
     */
    public static function sendWelcomeSMS($user_id)
    {
        $db = Database::getInstance();
        $user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$user_id]);
        if (!$user || empty($user['phone'])) return;

        $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$user['company_id']]);
        if (!$company || !$company['welcome_sms_enabled'] || empty($company['welcome_sms_template'])) return;

        $welcome_targets = strtolower($company['welcome_sms_targets'] ?? 'both');
        $user_conn = strtolower($user['connection_type'] ?? '');
        if ($welcome_targets !== 'both' && !empty($user_conn) && $user_conn !== $welcome_targets) {
            return;
        }

        $message = $company['welcome_sms_template'];
        $message = str_replace('{name}', $user['fullname'] ?: $user['username'], $message);
        $message = str_replace('{username}', $user['username'], $message);
        $message = str_replace('{password}', $user['password_raw'] ?: '******', $message);
 
        return self::send($user['company_id'], $user['phone'], $message, 'welcome');
    }

    /**
     * Send Recharge Confirmation SMS
     */
    public static function sendRechargeSMS($user_id, $amount, $expiry_date = null, $profile_name = null)
    {
        $db = Database::getInstance();
        $user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$user_id]);
        if (!$user || empty($user['phone'])) return;

        $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$user['company_id']]);
        if (!$company || !$company['recharge_sms_enabled'] || empty($company['recharge_sms_template'])) return;

        $recharge_targets = strtolower($company['recharge_sms_targets'] ?? 'both');
        $user_conn = strtolower($user['connection_type'] ?? '');
        if ($recharge_targets !== 'both' && !empty($user_conn) && $user_conn !== $recharge_targets) {
            return;
        }

        $expiry = $expiry_date ?: ($user['expiry_date'] ? date('d-m-Y', strtotime($user['expiry_date'])) : 'N/A');

        $message = $company['recharge_sms_template'];
        $message = str_replace('{name}', $user['fullname'] ?: $user['username'], $message);
        $message = str_replace('{username}', $user['username'], $message);
        $message = str_replace('{amount}', $amount, $message);
        $message = str_replace('{profile}', $profile_name ?: 'Internet Pack', $message);
        $message = str_replace('{expiry_date}', $expiry, $message);
 
        return self::send($user['company_id'], $user['phone'], $message, 'recharge');
    }

    public static function testGateway($gateway_id, $recipient, $message)
    {
        $db = Database::getInstance();
        $recipient = self::formatNumber($recipient);

        // Get Gateway details
        $gateway = $db->fetchOne("SELECT * FROM sms_gateways WHERE id = ?", [$gateway_id]);
        if (!$gateway) {
            return ['success' => false, 'message' => 'Gateway not found.', 'response' => ''];
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_URL, $gateway['api_url']);
        curl_setopt($ch, CURLOPT_POST, true);

        // Dynamic parameters from database
        $param_key    = !empty($gateway['param_api_key']) ? $gateway['param_api_key'] : 'api_key';
        $param_num    = !empty($gateway['param_number']) ? $gateway['param_number'] : 'number';
        $param_msg    = !empty($gateway['param_message']) ? $gateway['param_message'] : 'message';
        $param_sender = !empty($gateway['param_sender_id']) ? $gateway['param_sender_id'] : 'sender_id';

        $is_rest_api = (strpos($gateway['api_url'], '/api/v1') !== false);

        if ($is_rest_api) {
            $post_data = [
                'mobile_numbers' => [$recipient],
                'message'        => $message
            ];

            $device_id = trim($gateway['device_id'] ?? '');
            $sender_id = trim($gateway['sender_id'] ?? '');

            $has_device = ($device_id !== '');
            $has_sender = ($sender_id !== '');

            if ($has_device) {
                $post_data['sims'] = is_numeric($device_id) ? [(int)$device_id] : [$device_id];
            }
            if ($has_sender) {
                $post_data['sender_ids'] = is_numeric($sender_id) ? [(int)$sender_id] : [$sender_id];
            }

            if (!$has_device && !$has_sender) {
                $post_data['sims'] = ['*'];
            }

            $post_body = json_encode($post_data);
            $content_type = 'Content-Type: application/json';
        } else {
            $post_data = [
                $param_key    => $gateway['api_key'],
                $param_num    => $recipient,
                $param_msg    => $message,
                'type'        => 'sms',
                'devices'     => '0'
            ];
            if (!empty($gateway['sender_id'])) {
                $post_data[$param_sender] = $gateway['sender_id'];
            }
            if ($param_key !== 'key') {
                $post_data['key'] = $gateway['api_key'];
            }
            $post_body = http_build_query($post_data);
            $content_type = 'Content-Type: application/x-www-form-urlencoded';
        }

        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_body);
        $headers = ['Accept: application/json', $content_type];
        if (!empty($gateway['api_key'])) {
            $headers[] = 'Authorization: Bearer ' . trim($gateway['api_key']);
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        $is_success_code = ($http_code >= 200 && $http_code <= 202);
        self::log(0, $recipient, $message, $gateway['name'], ($is_success_code ? 'sent' : 'failed'), 'TEST: ' . (string)$response, 'test');

        if ($is_success_code && !$curl_error) {
            return ['success' => true, 'message' => 'Connection successful!', 'response' => (string)$response];
        } else {
            $error_detail = $curl_error ?: "HTTP $http_code";
            return ['success' => false, 'message' => $error_detail, 'response' => (string)$response];
        }
    }

    /**
     * Send Welcome SMS to a new Company Admin
     */
    public static function sendCompanyWelcomeSMS($company_id, $username, $password)
    {
        $db = Database::getInstance();
        $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
        if (!$company || empty($company['phone'])) return;

        $enabled = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_company_welcome_enabled'")['setting_value'] ?? 'off';
        $template = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_company_welcome_template'")['setting_value'] ?? '';
        $site_name = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")['setting_value'] ?? 'ISP System';

        if ($enabled !== 'on' || empty($template)) return;

        $message = $template;
        $message = str_replace('{company_name}', $company['company_name'], $message);
        $message = str_replace('{username}', $username, $message);
        $message = str_replace('{password}', $password, $message);
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost/isp2.nur-lab.com';
        $login_link = (strpos($host, 'http') === 0) ? $host . '/login' : 'http://' . $host . '/login';
        $message = str_replace('{login_link}', $login_link, $message);
        $message = str_replace('{site_name}', $site_name, $message);

        // Use company_id 1 for system-level notifications to not charge the new company.
        return self::send(1, $company['phone'], $message, 'system_welcome');
    }

    /**
     * Send Subscription Expiry Alert to Company
     */
    public static function sendSubscriptionExpirySMS($company_id, $days_left, $expiry_date)
    {
        $db = Database::getInstance();
        $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
        if (!$company || empty($company['phone'])) return;

        $enabled = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_subscription_expiry_enabled'")['setting_value'] ?? 'off';
        $template = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_subscription_expiry_template'")['setting_value'] ?? '';

        if ($enabled !== 'on' || empty($template)) return;

        $message = $template;
        $message = str_replace('{company_name}', $company['company_name'], $message);
        $message = str_replace('{expiry_date}', $expiry_date, $message);
        $message = str_replace('{days_left}', $days_left, $message);

        return self::send(1, $company['phone'], $message, 'system_expiry');
    }

    /**
     * Send Low Credit Alert to Company
     */
    public static function sendLowCreditAlert($company_id, $balance)
    {
        $db = Database::getInstance();
        $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
        if (!$company || empty($company['phone'])) return;

        $enabled = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_low_credit_enabled'")['setting_value'] ?? 'off';
        $template = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_low_credit_template'")['setting_value'] ?? '';

        if ($enabled !== 'on' || empty($template)) return;

        $message = $template;
        $message = str_replace('{company_name}', $company['company_name'], $message);
        $message = str_replace('{balance}', $balance, $message);

        return self::send(1, $company['phone'], $message, 'system_low_credit');
    }

    /**
     * Send Alert to Super Admin about New Recharge Request
     */
    public static function sendAdminRechargeAlert($request_id)
    {
        $db = Database::getInstance();
        $req = $db->fetchOne("SELECT r.*, c.company_name FROM sms_recharge_requests r JOIN companies c ON r.company_id = c.id WHERE r.id = ?", [$request_id]);
        if (!$req) return;

        $enabled = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_admin_recharge_enabled'")['setting_value'] ?? 'off';
        $admin_num = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_admin_number'")['setting_value'] ?? '';
        $template = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_admin_recharge_template'")['setting_value'] ?? '';

        if ($enabled !== 'on' || empty($admin_num) || empty($template)) return;

        $message = $template;
        $message = str_replace('{company_name}', $req['company_name'], $message);
        $message = str_replace('{amount}', $req['amount'], $message);
        $message = str_replace('{request_id}', $request_id, $message);

        return self::send(1, $admin_num, $message, 'admin_alert');
    }

    /**
     * Send Alert to Super Admin about New Company Registration
     */
    public static function sendRegSuperAdminAlert($company_name, $contact_person, $phone)
    {
        $db = Database::getInstance();
        $enabled = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_reg_superadmin_enabled'")['setting_value'] ?? 'off';
        $admin_num = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_admin_number'")['setting_value'] ?? '';
        $template = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'sms_auto_reg_superadmin_template'")['setting_value'] ?? '';
        $site_name = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")['setting_value'] ?? 'ISP System';

        if ($enabled !== 'on' || empty($admin_num) || empty($template)) return;

        $message = $template;
        $message = str_replace('{company_name}', $company_name, $message);
        $message = str_replace('{contact_person}', $contact_person, $message);
        $message = str_replace('{phone}', $phone, $message);
        $message = str_replace('{site_name}', $site_name, $message);

        return self::send(0, $admin_num, $message, 'admin_reg_alert');
    }

    /**
     * Send Voucher Assignment SMS to Reseller
     */
    public static function sendVoucherAssignSMS($company_id, $reseller_username, $voucher_count, $total_amount, $profiles)
    {
        $db = Database::getInstance();
        
        // Get reseller info
        $reseller = $db->fetchOne("SELECT phone, fullname FROM users WHERE username = ? AND company_id = ? AND role = 'reseller'", [$reseller_username, $company_id]);
        if (!$reseller || empty($reseller['phone'])) return;

        // Get company info and settings
        $company = $db->fetchOne("SELECT company_name, voucher_assign_sms_enabled, voucher_assign_sms_template FROM companies WHERE id = ?", [$company_id]);
        if (!$company) return;

        // Check if automation is enabled
        if (!$company['voucher_assign_sms_enabled'] || empty($company['voucher_assign_sms_template'])) return;

        $message = $company['voucher_assign_sms_template'];
        $message = str_replace('{reseller_name}', $reseller['fullname'] ?: $reseller_username, $message);
        $message = str_replace('{voucher_count}', $voucher_count, $message);
        $message = str_replace('{profiles}', $profiles, $message);
        $message = str_replace('{total_amount}', number_format($total_amount, 2), $message);
        $message = str_replace('{company_name}', $company['company_name'], $message);

        return self::send($company_id, $reseller['phone'], $message, 'voucher_assign');
    }

    /**
     * Send Payment Confirmation SMS to Reseller
     */
    public static function sendResellerPaymentSMS($company_id, $reseller_username, $amount, $method)
    {
        $db = Database::getInstance();
        
        // Get reseller info
        $reseller = $db->fetchOne("SELECT phone, fullname FROM users WHERE username = ? AND company_id = ? AND role = 'reseller'", [$reseller_username, $company_id]);
        if (!$reseller || empty($reseller['phone'])) return;

        // Get company info and settings
        $company = $db->fetchOne("SELECT company_name, reseller_payment_sms_enabled, reseller_payment_sms_template FROM companies WHERE id = ?", [$company_id]);
        if (!$company) return;

        // Check if automation is enabled
        if (!$company['reseller_payment_sms_enabled'] || empty($company['reseller_payment_sms_template'])) return;

        $message = $company['reseller_payment_sms_template'];
        $message = str_replace('{reseller_name}', $reseller['fullname'] ?: $reseller_username, $message);
        $message = str_replace('{amount}', number_format($amount, 2), $message);
        $message = str_replace('{method}', $method, $message);
        $message = str_replace('{company_name}', $company['company_name'], $message);

        return self::send($company_id, $reseller['phone'], $message, 'reseller_payment');
    }

    /**
     * Send Router Offline Alert to Company Admin
     */
    public static function sendRouterOfflineSMS($router_id)
    {
        $db = Database::getInstance();
        $router = $db->fetchOne("SELECT r.*, c.company_name, c.phone as company_phone, c.router_offline_sms_enabled, c.router_offline_sms_template 
                                 FROM routers r 
                                 JOIN companies c ON r.company_id = c.id 
                                 WHERE r.id = ?", [$router_id]);
        
        if (!$router || empty($router['company_phone'])) return;

        if (!$router['router_offline_sms_enabled'] || empty($router['router_offline_sms_template'])) return;

        $message = $router['router_offline_sms_template'];
        $message = str_replace('{router_name}', $router['name'], $message);
        $message = str_replace('{ip}', $router['ip_address'], $message);

        // Send using the company's own ID to charge their SMS credits as requested.
        return self::send($router['company_id'], $router['company_phone'], $message, 'router_offline');
    }

    /**
     * Calculate SMS parts/credits based on message length and language
     */
    public static function countCredits($message)
    {
        $is_unicode = preg_match('/[^\x00-\x7F]/u', $message) || (strlen($message) !== mb_strlen($message, 'UTF-8'));
        $length = mb_strlen($message, 'UTF-8');
        if ($length === 0) return 1;
        
        if ($is_unicode) {
            // GSM 03.38: Single Unicode SMS = 70 chars, Concatenated = 67 chars/part
            return ($length <= 70) ? 1 : (int)ceil($length / 67);
        } else {
            // GSM 03.38: Single ASCII SMS = 160 chars, Concatenated = 153 chars/part
            return ($length <= 160) ? 1 : (int)ceil($length / 153);
        }
    }

    /**
     * Automatically zero-out expired SMS credits
     */
    public static function syncExpiredCredits($company_id = null)
    {
        try {
            $db = Database::getInstance();
            if ($company_id) {
                $db->exec("UPDATE company_sms_credits SET balance = 0 WHERE company_id = ? AND expiry_date IS NOT NULL AND expiry_date < NOW() AND balance > 0", [$company_id]);
            } else {
                $db->exec("UPDATE company_sms_credits SET balance = 0 WHERE expiry_date IS NOT NULL AND expiry_date < NOW() AND balance > 0");
            }
        } catch (\Throwable $e) {}
    }
}
