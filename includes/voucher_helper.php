<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/routeros_api.class.php';
require_once __DIR__ . '/sms_helper.php';


class VoucherHelper
{
    /**
     * Generate and Activate a voucher for a user from a profile
     * 
     * @param int $company_id
     * @param int $user_id
     * @param int $profile_id
     * @return array ['success' => bool, 'message' => string]
     */
    public static function generateAndActivate($company_id, $user_id, $profile_id)
    {
        $db = Database::getInstance();
        $log_file = dirname(__DIR__) . '/gateways/data/fallback_log.txt';
        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "VoucherHelper::generateAndActivate ENTRY: Comp=$company_id, User=$user_id, Prof=$profile_id\n", FILE_APPEND);
        
        try {
            // 1. Fetch User
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Step 1: Fetching user...\n", FILE_APPEND);
            $user = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ?", [$user_id, $company_id]);
            if (!$user) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "ERROR: User NOT found!\n", FILE_APPEND);
                return ['success' => false, 'message' => 'User not found.'];
            }
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "User found: {$user['username']}\n", FILE_APPEND);
     
            // 2. Fetch Profile
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Step 2: Fetching profile...\n", FILE_APPEND);
            $profile = $db->fetchOne("SELECT * FROM voucher_profiles WHERE id = ? AND company_id = ?", [$profile_id, $company_id]);
            if (!$profile) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "ERROR: Profile NOT found!\n", FILE_APPEND);
                return ['success' => false, 'message' => 'Profile not found.'];
            }
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Profile found: {$profile['name']}\n", FILE_APPEND);
    
            // 3. Generate Voucher Code
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Step 3: Generating voucher code...\n", FILE_APPEND);
            $code = self::generateUniqueCode($company_id);
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Generated code: $code\n", FILE_APPEND);
    
            // 4. Create Voucher Record
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Step 4: Creating voucher record...\n", FILE_APPEND);
            $db->exec(
                "INSERT INTO vouchers (company_id, code, profile_name, validity, selling_price, status, assigned_to, batch_number, created_at) 
                 VALUES (?, ?, ?, ?, ?, 'unused', ?, ?, CURRENT_TIMESTAMP)",
                [
                    $company_id,
                    $code,
                    $profile['name'],
                    $profile['validity'],
                    $profile['price'],
                    $user['username'],
                    'AUTO-PAY-' . date('Ymd')
                ]
            );
            
            $voucher_id = $db->lastInsertId();
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Voucher created with ID: $voucher_id\n", FILE_APPEND);
            $voucher = ['id' => $voucher_id, 'code' => $code, 'profile_name' => $profile['name'], 'validity' => $profile['validity'], 'selling_price' => $profile['price']];
    
            // 5. Activate it (MikroTik Sync)
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Step 5: Calling activateVoucher...\n", FILE_APPEND);
            $result = self::activateVoucher($company_id, $user['username'], $voucher);
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Activation result: " . json_encode($result) . "\n", FILE_APPEND);
            return $result;
        } catch (Exception $e) {
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "EXCEPTION: " . $e->getMessage() . "\n", FILE_APPEND);
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "TRACE: " . $e->getTraceAsString() . "\n", FILE_APPEND);
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Internal: Generate a unique voucher code
     */
    private static function generateUniqueCode($company_id)
    {
        $db = Database::getInstance();
        $length = 8;
        $attempts = 0;
        
        while (true) {
            $attempts++;
            if ($attempts > 10) {
                $length++;
                $attempts = 0;
            }
            
            $min = pow(10, $length - 1);
            $max = pow(10, $length) - 1;
            $code = random_int($min, $max);
            
            $exists = $db->fetchOne("SELECT id FROM vouchers WHERE code = ? AND company_id = ?", [$code, $company_id]);
            if (!$exists) return $code;
        }
    }

    /**
     * Activate an existing voucher for a user
     */
    public static function activateVoucher($company_id, $username, $voucher)
    {
        $db = Database::getInstance();
        $API = new RouterosAPI();
        $log_file = dirname(__DIR__) . '/gateways/data/fallback_log.txt';

        try {
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "activateVoucher: Starting for user $username\n", FILE_APPEND);

            // Fetch customer record to get router_id
            $customer = $db->fetchOne("SELECT * FROM users WHERE username = ? AND company_id = ?", [$username, $company_id]);
            
            // Check if customer was recharged within last 5 minutes (prevent duplicate/fraudulent recharges)
            $five_minutes_ago = date("Y-m-d H:i:s", strtotime("-5 minutes"));
            $recent_recharge = $db->fetchOne("SELECT * FROM sales WHERE customer = ? AND company_id = ? AND date >= ? ORDER BY id DESC LIMIT 1", [
                $username,
                $company_id,
                $five_minutes_ago
            ]);

            if ($recent_recharge) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "ERROR: Customer was recharged within last 5 minutes\n", FILE_APPEND);
                return ['success' => false, 'message' => 'You were recharged less than 5 minutes ago. Please wait before activating another voucher.'];
            }
            
            // Fetch router - Use customer's router_id first, fallback to default enabled router
            $router_id = $customer['router_id'] ?? null;
            if (!empty($router_id)) {
                $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
            }
            
            // If no router found or router_id is empty, fall back to default enabled router
            if (!$router) {
                $router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
                if ($router && $customer && empty($router_id)) {
                    // Update customer's router_id for future use
                    $db->exec("UPDATE users SET router_id = ? WHERE id = ?", [$router['id'], $customer['id']]);
                }
            }
            
            if (!$router) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "ERROR: No active router for Comp=$company_id\n", FILE_APPEND);
                return ['success' => false, 'message' => 'No active router found for this company.'];
            }
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Router found: {$router['ip_address']}:{$router['port']}\n", FILE_APPEND);
    
            $router_port = !empty($router['port']) ? $router['port'] : 8728;
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Checking reachability: {$router['ip_address']}:$router_port\n", FILE_APPEND);
            $probeHost = function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address'];
            $socket = @fsockopen($probeHost, $router_port, $errno, $errstr, 2);
            $API->port = $router_port;
            if (!$socket || !$API->connect($router['ip_address'], $router['username'], $router['password'])) {
                if ($socket) fclose($socket);
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "ERROR: MT Connection FAILED (Unreachable or Refused)!\n", FILE_APPEND);
                return ['success' => false, 'message' => 'Could not connect to MikroTik router (Timeout/Unreachable).'];
            }
            if ($socket) fclose($socket);
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "MT Connected successfully\n", FILE_APPEND);
    
            // Identify Profile Mapping
            $v_profile = $db->fetchOne("SELECT * FROM voucher_profiles WHERE name = ? AND company_id = ?", [$voucher['profile_name'], $company_id]);
            $mt_profile = $v_profile ? $v_profile['mikrotik_profile'] : $voucher['profile_name'];
            $v_type = $v_profile['type'] ?? 'hotspot';
            $validity = $voucher['validity'];
    
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Profile mapping: {$voucher['profile_name']} -> $mt_profile (Type: $v_type)\n", FILE_APPEND);
    
            $path = ($v_type === 'pppoe') ? "/ppp/secret" : "/ip/hotspot/user";
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Checking if user exists in MT at path: $path\n", FILE_APPEND);
            $get_mt = $API->comm($path . "/print", ["?name" => $username]);
    
            $final_comment = "Exp: [DATE] | Activated via Auto-Pay | V: " . $voucher['code'];
    
            if (isset($get_mt[0])) {
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "User exists in MT, updating...\n", FILE_APPEND);
            $update_data = [
                ".id" => $get_mt[0]['.id'],
                "profile" => $mt_profile,
                "disabled" => "no",
                "comment" => $final_comment
            ];

            // Add Rate Limit (Burst) if defined
            if (!empty($v_profile['base_speed'])) {
                $rate_limit = $v_profile['base_speed'];
                if (!empty($v_profile['burst_limit'])) {
                    $rate_limit .= " " . $v_profile['burst_limit'] . " " . ($v_profile['burst_threshold'] ?: '0/0') . " " . ($v_profile['burst_time'] ?: '0/0');
                }
                $update_data['rate-limit'] = $rate_limit;
            }

            // Add FUP Limit (Data Quota)
            if (!empty($v_profile['fup_limit']) && $v_profile['fup_limit'] > 0) {
                // Convert GB to Bytes
                $bytes = $v_profile['fup_limit'] * 1024 * 1024 * 1024;
                $update_data['limit-bytes-total'] = $bytes;
            }

            $response = $API->comm($path . "/set", $update_data);
            $API->comm($path . "/enable", [".id" => $get_mt[0]['.id']]);
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "User updated in MT\n", FILE_APPEND);
        } else {
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "User does not exist in MT, creating...\n", FILE_APPEND);
            $add_data = [
                "name" => trim($username),
                "password" => "", // Or use a default/last known password if available
                "profile" => $mt_profile,
                "disabled" => "no",
                "comment" => "Re-added: " . $final_comment
            ];

            // Add Rate Limit (Burst) if defined
            if (!empty($v_profile['base_speed'])) {
                $rate_limit = $v_profile['base_speed'];
                if (!empty($v_profile['burst_limit'])) {
                    $rate_limit .= " " . $v_profile['burst_limit'] . " " . ($v_profile['burst_threshold'] ?: '0/0') . " " . ($v_profile['burst_time'] ?: '0/0');
                }
                $add_data['rate-limit'] = $rate_limit;
            }

            // Add FUP Limit (Data Quota)
            if (!empty($v_profile['fup_limit']) && $v_profile['fup_limit'] > 0) {
                $bytes = $v_profile['fup_limit'] * 1024 * 1024 * 1024;
                $add_data['limit-bytes-total'] = $bytes;
            }

            if ($v_type === 'pppoe') $add_data["service"] = "pppoe";
            $response = $API->comm($path . "/add", $add_data);
                if (!isset($response['!trap'])) {
                    $API->comm($path . "/enable", ["numbers" => trim($username)]);
                }
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "User created in MT\n", FILE_APPEND);
            }
    
            if (isset($response['!trap'])) {
                $error_msg = $response['!trap'][0]['message'] ?? 'Unknown Error';
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "ERROR: MikroTik Error: $error_msg\n", FILE_APPEND);
                $API->disconnect();
                return ['success' => false, 'message' => 'MikroTik Error: ' . $error_msg];
            }
    
            // Kick connection
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Kicking active connection...\n", FILE_APPEND);
            if ($v_type === 'hotspot') {
                $activeH = $API->comm("/ip/hotspot/active/print", ["?user" => $username]);
                foreach ($activeH as $act) $API->comm("/ip/hotspot/active/remove", [".id" => $act['.id']]);
            } else {
                $activeP = $API->comm("/ppp/active/print", ["?name" => $username]);
                foreach ($activeP as $act) $API->comm("/ppp/active/remove", [".id" => $act['.id']]);
            }
    
            // Calculate Expiry
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Calculating expiry date...\n", FILE_APPEND);
            $customer = $db->fetchOne("SELECT * FROM users WHERE username = ? AND company_id = ?", [$username, $company_id]);
            $current_expiry = ($customer && $customer['expiry_date']) ? strtotime($customer['expiry_date']) : time();
            $base_time = ($current_expiry > time()) ? $current_expiry : time();
    
            $unit = substr($validity, -1);
            $val = (int) substr($validity, 0, -1);
            $seconds = 0;
            switch($unit) {
                case 'd': $seconds = $val * 86400; break;
                case 'h': $seconds = $val * 3600; break;
                case 'm': $seconds = $val * 60; break;
                case 'w': $seconds = $val * 604800; break;
                case 'M': 
                    // Calendar Month Logic
                    $new_expiry_ts = strtotime("+$val month", $base_time);
                    $seconds = $new_expiry_ts - $base_time;
                    break;
                default: $seconds = $val * 86400; // Default to days
            }
    
            $new_expiry_ts = $base_time + $seconds;
            $new_expiry_str = date("Y-m-d H:i:s", $new_expiry_ts);
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "New expiry: $new_expiry_str\n", FILE_APPEND);
    
            // Finalize DB
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Updating database records...\n", FILE_APPEND);
            $db->exec("UPDATE vouchers SET status = 'used', used_by = ?, used_at = ? WHERE id = ?", [$username, date("Y-m-d H:i:s"), $voucher['id']]);
            $db->exec("UPDATE users SET status = 'active', expiry_date = ?, connection_type = ?, router_id = ? WHERE username = ? AND company_id = ?", [
                $new_expiry_str, $v_type, $router['id'], $username, $company_id
            ]);
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "User status updated to active, expiry set\n", FILE_APPEND);
    
            // Update comment in MT
            $API->comm($path . "/set", [
                ".id" => $get_mt[0]['.id'] ?? ($response ?: $username), 
                "comment" => str_replace("[DATE]", date("Y-m-d", $new_expiry_ts), $final_comment)
            ]);
    
            // Log Sale
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Recording sale...\n", FILE_APPEND);
            $db->exec("INSERT INTO sales (company_id, reseller, customer, profile, price, voucher_code, comment, date) VALUES (?, 'SELF', ?, ?, ?, ?, ?, ?)", [
                $company_id, $username, $voucher['profile_name'], $voucher['selling_price'], $voucher['code'], "Auto-Pay activation until " . date("Y-m-d", $new_expiry_ts), date("Y-m-d H:i:s")
            ]);
    
            $API->disconnect();
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "SUCCESS: Activated until " . date("Y-m-d", $new_expiry_ts) . "\n", FILE_APPEND);

            // --- Phase 4: Renewal Notification ---
            $notif_cfg = $db->fetchAll("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('customer_notify_renew', 'tpl_customer_renew', 'site_name')");
            $cfg = [];
            foreach ($notif_cfg as $r) { $cfg[$r['setting_key']] = $r['setting_value']; }

            if (($cfg['customer_notify_renew'] ?? 'off') === 'on' && !empty($customer['email'])) {
                $s_name = $cfg['site_name'] ?? 'ISP Service';
                $data = [
                    'fullname' => $customer['fullname'] ?? $username,
                    'username' => $username,
                    'expiry_date' => date('d M Y h:i A', $new_expiry_ts),
                    'site_name' => $s_name
                ];

                $tpl = $cfg['tpl_customer_renew'] ?? '';
                if (empty($tpl)) {
                    $body = "<p>Dear {fullname},</p>
                             <p>Your internet service account at <strong>{site_name}</strong> has been successfully renewed.</p>
                             <p>New Expiry Date: {expiry_date}</p>
                             <p>Thank you for staying with us!</p>";
                } else {
                    $body = nl2br($tpl);
                }

                require_once __DIR__ . '/notification_helper.php';
                NotificationHelper::sendEmail(
                    $customer['email'],
                    $customer['fullname'] ?? $username,
                    'Service Renewed - ' . $s_name,
                    NotificationHelper::parseTemplate($body, $data)
                );
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Renewal email sent to {$customer['email']}\n", FILE_APPEND);
            }

            // --- Phase 5: SMS Notification ---
            SMSHelper::sendRechargeSMS($customer['id'], $voucher['selling_price'], $new_expiry_str, $voucher['profile_name']);

            return ['success' => true, 'message' => 'Activated until ' . date("Y-m-d", $new_expiry_ts), 'expiry' => $new_expiry_str];
        } catch (Exception $e) {
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "EXCEPTION in activateVoucher: " . $e->getMessage() . "\n", FILE_APPEND);
            if (isset($API) && $API) $API->disconnect();
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Automated reseller purchase via payment gateway
     */
    public static function purchaseVouchersForReseller($company_id, $reseller_username, $profile_id, $qty, $amount, $txn_id)
    {
        $db = Database::getInstance();
        $log_file = dirname(__DIR__) . '/gateways/data/fallback_log.txt';
        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "purchaseVouchersForReseller ENTRY: Comp=$company_id, Reseller=$reseller_username, Amt=$amount, Txn=$txn_id\n", FILE_APPEND);
        
        try {
            $db->beginTransaction();

            $items = [];
            if (is_array($profile_id)) {
                $items = $profile_id;
            } else {
                $items[] = [
                    'profile_id' => $profile_id,
                    'qty' => $qty
                ];
            }

            // 1. Create Reseller Invoice
            $invoice_no = "INV-" . date("Ymd") . "-" . strtoupper(substr(md5(uniqid()), 0, 4));
            $share_token = bin2hex(random_bytes(16));
            
            $db->exec(
                "INSERT INTO reseller_invoices (company_id, reseller_name, invoice_no, total_amount, paid_amount, status, share_token) VALUES (?, ?, ?, ?, ?, 'paid', ?)",
                [$company_id, $reseller_username, $invoice_no, $amount, $amount, $share_token]
            );
            $invoice_id = $db->lastInsertId();

            // 2. Create Reseller Payment record
            $db->exec("INSERT INTO reseller_payments (company_id, reseller_name, notes, amount, payment_method) VALUES (?, ?, ?, ?, ?)", [
                $company_id,
                $reseller_username,
                "Automated purchase via Online Gateway. Gateway Txn ID: " . $txn_id,
                $amount,
                "Online Gateway"
            ]);

            $total_vouchers_count = 0;

            foreach ($items as $item) {
                $item_prof_id = $item['profile_id'];
                $item_qty = (int)$item['qty'];
                if ($item_qty <= 0) continue;

                // Fetch Profile
                $profile = $db->fetchOne("SELECT * FROM voucher_profiles WHERE id = ? AND company_id = ?", [$item_prof_id, $company_id]);
                if (!$profile) {
                    throw new Exception("Profile ID $item_prof_id not found");
                }

                $batch_id = "AUTOPAY-" . strtoupper(substr(md5(time() . rand(0, 9999)), 0, 6));
                
                // Generate and Insert Vouchers
                for ($i = 0; $i < $item_qty; $i++) {
                    $code = null;
                    $attempts = 0;
                    while ($attempts < 20) {
                        $attempts++;
                        $chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
                        $gen_code = "";
                        for ($j = 0; $j < 8; $j++) {
                            $gen_code .= $chars[random_int(0, strlen($chars) - 1)];
                        }
                        $exists = $db->fetchOne("SELECT id FROM vouchers WHERE code = ? AND company_id = ?", [$gen_code, $company_id]);
                        if (!$exists) {
                            $code = $gen_code;
                            break;
                        }
                    }
                    if (!$code) {
                        $code = random_int(10000000, 99999999);
                    }

                    $db->exec(
                        "INSERT INTO vouchers (company_id, code, password, profile_name, validity, price, selling_price, status, assigned_to, created_by, created_at) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, 'unused', ?, 'Online Gateway', CURRENT_TIMESTAMP)",
                        [
                            $company_id,
                            $code,
                            $code,
                            $profile['name'],
                            $profile['validity'],
                            $profile['reseller_price'],
                            $profile['price'],
                            $reseller_username
                        ]
                    );
                }

                $item_total_price = (float)$profile['reseller_price'] * $item_qty;
                $total_vouchers_count += $item_qty;

                // Create Purchase History entry for this profile batch
                $db->exec(
                    "INSERT INTO purchase_history (company_id, reseller_name, batch_id, voucher_count, profile_name, total_price, paid_amount, payment_status, invoice_id) VALUES (?, ?, ?, ?, ?, ?, ?, 'paid', ?)",
                    [$company_id, $reseller_username, $batch_id, $item_qty, $profile['name'], $item_total_price, $item_total_price, $invoice_id]
                );
            }

            $db->commit();
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "purchaseVouchersForReseller SUCCESS: Invoice ID=$invoice_id\n", FILE_APPEND);
            return ['success' => true, 'message' => "Successfully purchased $total_vouchers_count vouchers."];
        } catch (Exception $e) {
            if ($db->getPdo()->inTransaction()) {
                $db->rollBack();
            }
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "purchaseVouchersForReseller FAILED: " . $e->getMessage() . "\n", FILE_APPEND);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
