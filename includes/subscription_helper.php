<?php

class SubscriptionHelper {
    private static $db;

    private static function init() {
        if (!self::$db) {
            if (!class_exists('Database')) {
                require_once (defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../') . 'includes/db.php';
            }
            self::$db = Database::getInstance();
        }
    }

    /**
     * Get active subscription for a company.
     */
    /**
     * Get active subscription for a company.
     */
    public static function getActiveSubscription($company_id) {
        self::init();
        if (!$company_id) {
            return null;
        }

        // Fetch the latest active subscription for this company (ordered strictly by id DESC)
        $sub = self::$db->fetchOne("
            SELECT * FROM subscriptions 
            WHERE company_id = ? AND status = 'active'
            ORDER BY id DESC LIMIT 1
        ", [$company_id]);

        if ($sub) {
            return $sub;
        }

        // Fallback: Latest created subscription regardless of status if none is active
        return self::$db->fetchOne("
            SELECT * FROM subscriptions 
            WHERE company_id = ? 
            ORDER BY id DESC LIMIT 1
        ", [$company_id]);
    }

    /**
     * Get current usage counts for a company.
     */
    public static function getUsageCounts($company_id) {
        self::init();
        $counts = self::$db->fetchOne("
            SELECT 
                SUM(CASE WHEN role = 'customer' AND connection_type = 'pppoe' THEN 1 ELSE 0 END) as pppoe_count,
                SUM(CASE WHEN role = 'customer' AND connection_type = 'hotspot' THEN 1 ELSE 0 END) as hotspot_count,
                SUM(CASE WHEN role = 'reseller' THEN 1 ELSE 0 END) as reseller_count,
                SUM(CASE WHEN role = 'customer' THEN 1 ELSE 0 END) as total_customers
            FROM users 
            WHERE company_id = ?", [$company_id]);

        $routers_count = self::$db->fetchOne("
            SELECT COUNT(*) as total FROM routers WHERE company_id = ?
        ", [$company_id])['total'] ?? 0;

        return [
            'pppoe' => (int)($counts['pppoe_count'] ?? 0),
            'hotspot' => (int)($counts['hotspot_count'] ?? 0),
            'resellers' => (int)($counts['reseller_count'] ?? 0),
            'total_customers' => (int)($counts['total_customers'] ?? 0),
            'routers' => (int)$routers_count
        ];
    }

    /**
     * Validate if a company is within its subscription limits.
     * Returns true if within limits, or an array of error messages.
     */
    public static function validateLimits($company_id) {
        $sub = self::getActiveSubscription($company_id);
        
        if (!$sub) {
            return ["No active subscription found. Please purchase a plan."];
        }

        if (isset($sub['status']) && strtolower($sub['status']) !== 'active') {
            return ["Subscription status is " . strtolower($sub['status']) . ". Please renew your plan."];
        }

        // Check expiration only if end_date is specified and valid
        if (!empty($sub['end_date']) && $sub['end_date'] !== '0000-00-00') {
            if (strtotime($sub['end_date'] . ' 23:59:59') < time()) {
                return ["Your subscription expired on " . date('M d, Y', strtotime($sub['end_date'])) . "."];
            }
        }

        $usage = self::getUsageCounts($company_id);
        $over_limit = [];

        if ($sub['max_users'] > 0 && $usage['total_customers'] > $sub['max_users']) {
            $over_limit[] = "Total Users ({$usage['total_customers']} / {$sub['max_users']})";
        }

        if ($sub['max_pppoe_users'] > 0 && $usage['pppoe'] > $sub['max_pppoe_users']) {
            $over_limit[] = "PPPoE Users ({$usage['pppoe']} / {$sub['max_pppoe_users']})";
        }
        
        if ($sub['max_hotspot_users'] > 0 && $usage['hotspot'] > $sub['max_hotspot_users']) {
            $over_limit[] = "Hotspot Users ({$usage['hotspot']} / {$sub['max_hotspot_users']})";
        }
        
        if ($sub['max_resellers'] > 0 && $usage['resellers'] > $sub['max_resellers']) {
            $over_limit[] = "Resellers ({$usage['resellers']} / {$sub['max_resellers']})";
        }
        
        if ($sub['max_routers'] > 0 && $usage['routers'] > $sub['max_routers']) {
            $over_limit[] = "Routers ({$usage['routers']} / {$sub['max_routers']})";
        }

        return empty($over_limit) ? true : $over_limit;
    }

    /**
     * Check if a redirect to subscription page is required.
     */
    public static function enforceSubscriptionGuard() {
        if (session_status() === PHP_SESSION_NONE) {
            if (function_exists('service') && class_exists('CodeIgniter\Config\Services')) {
                try {
                    $ci_session = service('session');
                } catch (\Throwable $e) {}
            }
            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
        }

        if (!isset($_SESSION['user_logged_in']) && !isset($_SESSION['admin_logged_in'])) {
            return;
        }

        $current_script = basename($_SERVER['PHP_SELF'] ?? '');
        $script_path = $_SERVER['SCRIPT_NAME'] ?? '';
        $request_uri = $_SERVER['REQUEST_URI'] ?? '';

        // Skip guard for subscription and payment related pages
        $allowed_keywords = [
            'subscription',
            'manual_payment',
            'automated_payment_process',
            'get_users_for_removal',
            'delete_users_ajax',
            'logout',
            'maintenance',
            'profile',
            'login',
            'ajax_validate_coupon',
            'payment_gateway',
            'recharge_process'
        ];

        foreach ($allowed_keywords as $kw) {
            if (strpos($request_uri, $kw) !== false || strpos($current_script, $kw) !== false || strpos($script_path, $kw) !== false) {
                return;
            }
        }

        // Target panels for subscription enforcement
        $is_company_panel  = (strpos($script_path, '/company/') !== false || strpos($request_uri, '/company/') !== false);
        $is_reseller_panel = (strpos($script_path, '/reseller/') !== false || strpos($request_uri, '/reseller/') !== false);
        $is_staff_panel    = (strpos($script_path, '/staff/') !== false || strpos($request_uri, '/staff/') !== false);
        $is_api_call       = (strpos($script_path, '/api/') !== false || strpos($request_uri, '/api/') !== false);

        if (!$is_company_panel && !$is_reseller_panel && !$is_staff_panel && !$is_api_call) {
             return;
        }

        $is_super_admin_viewing = isset($_SESSION['admin_logged_in']) && isset($_GET['super_admin_view_company_id']);
        if ($is_super_admin_viewing) {
            $company_id = (int)$_GET['super_admin_view_company_id'];
        } else {
            $company_id = $_SESSION['company_id'] ?? null;
        }

        if (!$company_id && isset($_SESSION['user_id'])) {
            self::init();
            $user_row = self::$db->fetchOne("SELECT company_id FROM users WHERE id = ?", [$_SESSION['user_id']]);
            $company_id = $user_row['company_id'] ?? null;
        }

        if (!$company_id) {
            return;
        }

        // Performance Optimization: Cache successful validation in session for 60 seconds
        $now = time();
        $cache_key = 'sub_guard_cache_' . $company_id;
        if (
            isset($_SESSION[$cache_key]) &&
            is_array($_SESSION[$cache_key]) &&
            !empty($_SESSION[$cache_key]['valid']) &&
            ($now - ($_SESSION[$cache_key]['time'] ?? 0) < 60)
        ) {
            return;
        }

        $validation = self::validateLimits($company_id);

        if ($validation === true) {
            $_SESSION[$cache_key] = ['valid' => true, 'time' => $now];
            unset($_SESSION['subscription_expired'], $_SESSION['subscription_expired_company_id'], $_SESSION['subscription_error']);
            return;
        }

        // Invalidate cache if expired or over limits
        unset($_SESSION[$cache_key]);

        if ($validation !== true) {
            $_SESSION['subscription_expired'] = true;
            $_SESSION['subscription_expired_company_id'] = $company_id;

            // If super admin is viewing, don't redirect away
            if ($is_super_admin_viewing) {
                return;
            }

            $msg = is_array($validation) ? implode(", ", $validation) : $validation;

            // Handle API & AJAX requests with HTTP 402
            if ($is_api_call || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest')) {
                if (!headers_sent()) {
                    http_response_code(402);
                    header('Content-Type: application/json');
                }
                echo json_encode([
                    'status' => 'error',
                    'code' => 402,
                    'message' => "Subscription Limit Exceeded or Expired: " . $msg,
                    'redirect' => '/company/settings/subscription'
                ]);
                exit;
            }

            // Reseller panel handling
            if ($is_reseller_panel) {
                $_SESSION['subscription_error'] = "Company Subscription Expired: " . $msg . ". Please contact your administrator.";
                $redirect_url = function_exists('base_url') ? base_url('login') : '/login';
                if (!headers_sent()) {
                    header("Location: " . $redirect_url);
                    exit;
                } else {
                    echo '<script>window.location.href="' . $redirect_url . '";</script>';
                    exit;
                }
            }

            // Staff panel handling
            if ($is_staff_panel) {
                $_SESSION['subscription_error'] = "Company Subscription Expired: " . $msg;
                $redirect_url = function_exists('base_url') ? base_url('login') : '/login';
                if (!headers_sent()) {
                    header("Location: " . $redirect_url);
                    exit;
                } else {
                    echo '<script>window.location.href="' . $redirect_url . '";</script>';
                    exit;
                }
            }

            // Company panel redirect
            $redirect_url = function_exists('base_url') ? base_url('company/settings/subscription') : '/company/settings/subscription';
            
            $_SESSION['subscription_error'] = "Subscription Limit Exceeded: " . $msg;
            if (!headers_sent()) {
                header("Location: " . $redirect_url . "?reason=limit_exceeded");
                exit;
            } else {
                echo '<script>window.location.href="' . $redirect_url . '?reason=limit_exceeded";</script>';
                exit;
            }
        } else {
            $_SESSION['subscription_expired'] = false;
            $_SESSION['subscription_expired_company_id'] = $company_id;
        }
    }

    /**
     * Activate a pending subscription and handle renewal logic.
     */
    public static function activateSubscription($sub_id) {
        self::init();
        $sub = self::$db->fetchOne("SELECT * FROM subscriptions WHERE id = ?", [$sub_id]);
        if (!$sub) return ['success' => false, 'message' => "Subscription not found."];

        $company_id = $sub['company_id'];
        $package_id = $sub['package_id'];

        // 1. Fetch the latest active or recently expired sub to check for package continuity
        $latest_sub = self::$db->fetchOne("
            SELECT * FROM subscriptions 
            WHERE company_id = ? AND status = 'active' AND id != ?
            ORDER BY end_date DESC LIMIT 1
        ", [$company_id, $sub_id]);

        $start_date = date('Y-m-d');
        
        // 2. Smart Renewal / Upgrade Logic
        $pro_rata_discount = 0;
        if ($latest_sub && strtotime($latest_sub['end_date']) > time()) {
            if ($latest_sub['package_id'] == $package_id) {
                // Same Package Renewal: Extend start_date from the end of current subscription
                $start_date = date('Y-m-d', strtotime($latest_sub['end_date']));
            } else {
                // Different Package (Upgrade/Downgrade): Pro-rata adjustment
                $sub_start = strtotime($latest_sub['start_date']);
                $sub_end = strtotime($latest_sub['end_date']);
                $total_duration = max(1, $sub_end - $sub_start);
                $remaining_duration = max(0, $sub_end - time());

                if ($remaining_duration > 0 && $latest_sub['price'] > 0) {
                    $unused_ratio = $remaining_duration / $total_duration;
                    $pro_rata_discount = round($latest_sub['price'] * $unused_ratio, 2);
                }
            }
        }

        // Calculate new end date based on start_date
        $pkg = self::$db->fetchOne("SELECT * FROM packages WHERE id = ?", [$package_id]);
        $duration_days = $pkg ? (int)($pkg['duration_days'] ?? 30) : 30;
        $end_date = date('Y-m-d', strtotime($start_date . " + " . $duration_days . " days"));

        // 3. Mark existing active subscriptions as expired
        self::$db->exec("UPDATE subscriptions SET status = 'expired' WHERE company_id = ? AND status = 'active' AND id != ?", [$company_id, $sub_id]);

        // 4. Update current subscription to active with calculated dates and pro-rata discount
        $existing_discount = floatval($sub['discount'] ?? 0);
        $final_discount = $existing_discount + $pro_rata_discount;

        $update_res = self::$db->exec("
            UPDATE subscriptions SET 
                start_date = ?, 
                end_date = ?, 
                discount = ?,
                status = 'active'
            WHERE id = ?
        ", [$start_date, $end_date, $final_discount, $sub_id]);

        if ($update_res) {
            if (!empty($sub['coupon_code'])) {
                self::$db->exec("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?", [$sub['coupon_code']]);
            }
            // Admin manually approved subscription -> Do NOT include SMS
            self::grantPackageFeatures($sub['company_id'], $sub['package_id'], false, 'manual_admin_approval');
            $msg = "Subscription activated from $start_date to $end_date.";
            if ($pro_rata_discount > 0) {
                $msg .= " Unused ৳" . number_format($pro_rata_discount, 2) . " credit applied as pro-rata discount.";
            }
            return ['success' => true, 'message' => $msg];
        }

        return ['success' => false, 'message' => "Failed to update subscription status."];
    }

    /**
     * Create and activate a subscription for automated payments.
     */
    public static function createAndActivate($company_id, $package_id, $transaction_id, $metadata = []) {
        self::init();
        $pkg = self::$db->fetchOne("SELECT * FROM packages WHERE id = ?", [$package_id]);
        if (!$pkg) return ['success' => false, 'message' => "Package not found."];

        // Idempotency: If this transaction already has an active subscription record, return immediately
        if (!empty($transaction_id)) {
            $existing_sub = self::$db->fetchOne(
                "SELECT id FROM subscriptions WHERE company_id = ? AND transaction_id = ?",
                [$company_id, $transaction_id]
            );
            if ($existing_sub) {
                return ['success' => true, 'message' => "Subscription already processed for transaction {$transaction_id}."];
            }
        }

        // 1. Find latest active subscription excluding current transaction
        $latest_sub = self::$db->fetchOne("
            SELECT * FROM subscriptions 
            WHERE company_id = ? AND status = 'active' AND transaction_id != ?
            ORDER BY end_date DESC, id DESC LIMIT 1
        ", [$company_id, $transaction_id]);

        $today_time = strtotime(date('Y-m-d'));
        $start_date = date('Y-m-d');
        if ($latest_sub && !empty($latest_sub['end_date']) && $latest_sub['end_date'] !== '0000-00-00') {
            $latest_end_time = strtotime($latest_sub['end_date']);
            // Only extend start_date if previous active sub end date is strictly in the future (greater than today)
            if ($latest_end_time > $today_time) {
                $start_date = date('Y-m-d', $latest_end_time);
            }
        }

        // 2. Mark existing active as expired ONLY AFTER finding start_date
        self::$db->exec("UPDATE subscriptions SET status = 'expired' WHERE company_id = ? AND status = 'active'", [$company_id]);

        $period = $metadata['period'] ?? 'monthly';
        $base_price = ($period === 'yearly' && isset($pkg['yearly_price']) && (float)$pkg['yearly_price'] > 0) ? (float) $pkg['yearly_price'] : (float) $pkg['price'];
        
        $coupon_code = $metadata['coupon_code'] ?? null;
        $discount = (float)($metadata['discount'] ?? 0.00);
        $price = $base_price - $discount;

        $duration_days = ($period === 'yearly') ? 365 : (int)($pkg['duration_days'] ?? 30);
        $end_date = date('Y-m-d', strtotime($start_date . " + " . $duration_days . " days"));

        // Preserve custom limit overrides if previous active subscription had higher values set manually by Super Admin
        $max_pppoe = max((int)($pkg['max_pppoe_users'] ?? 0), (int)($latest_sub['max_pppoe_users'] ?? 0));
        $max_hotspot = max((int)($pkg['max_hotspot_users'] ?? 0), (int)($latest_sub['max_hotspot_users'] ?? 0));
        $max_resellers = max((int)($pkg['max_resellers'] ?? 0), (int)($latest_sub['max_resellers'] ?? 0));
        $max_routers = max((int)($pkg['max_routers'] ?? 0), (int)($latest_sub['max_routers'] ?? 0));
        $max_users = max((int)($pkg['max_users'] ?? 0), (int)($latest_sub['max_users'] ?? 0));

        // 3. Insert new record
        $ins = self::$db->exec(
            "INSERT INTO subscriptions (company_id, package_id, plan_name, price, discount, coupon_code, start_date, end_date, status, max_pppoe_users, max_hotspot_users, max_resellers, max_routers, max_users, transaction_id, payment_gateway_id) 
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $company_id, 
                $pkg['id'], 
                $pkg['name'] . ' (' . ucfirst($period) . ')', 
                $price, 
                $discount,
                $coupon_code,
                $start_date, 
                $end_date, 
                'active', 
                $max_pppoe, 
                $max_hotspot, 
                $max_resellers, 
                $max_routers, 
                $max_users,
                $transaction_id,
                $metadata['payment_gateway_id'] ?? null
            ]
        );

        if ($ins) {
            if ($coupon_code) {
                self::$db->exec("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?", [$coupon_code]);
            }
            // Auto payment purchase -> Include package SMS credits strictly once
            self::grantPackageFeatures($company_id, $package_id, true, 'auto_payment', $transaction_id);
            return ['success' => true, 'message' => "Subscription created and activated."];
        }

        return ['success' => false, 'message' => "Failed to create subscription record."];
    }

    /**
     * Parse package features and grant them to the company.
     * 
     * @param int $company_id
     * @param int $package_id
     * @param bool $include_sms Whether to include package SMS credits (True only for auto payments)
     * @param string $source Source context (auto_payment, manual_admin, etc.)
     * @param string|null $transaction_id Unique transaction ID for deduplication
     */
    public static function grantPackageFeatures($company_id, $package_id, $include_sms = false, $source = 'manual_admin', $transaction_id = null) {
        self::init();
        
        // Fetch company details
        $company = self::$db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
        if (!$company) return;

        // If not requested to include SMS (e.g. manual admin assignment or approval), skip SMS granting
        if (!$include_sms) {
            return;
        }

        // 1. Process SMS Credits strictly from package sms_credit column ("Included SMS Credit (Auto Added on Purchase)")
        $pkg_data = self::$db->fetchOne("SELECT * FROM packages WHERE id = ?", [$package_id]);
        $sms_amount = (int)($pkg_data['sms_credit'] ?? 0);

        if ($sms_amount > 0) {
            // Deduplication / Idempotency check:
            // Ensure SMS credit is added strictly once for this transaction
            if (!empty($transaction_id)) {
                $already_granted = self::$db->fetchOne(
                    "SELECT id FROM sms_recharge_requests WHERE company_id = ? AND transaction_id = ?",
                    [$company_id, $transaction_id]
                );
                if ($already_granted) {
                    error_log("SubscriptionHelper: SMS credit already granted for company {$company_id} with transaction {$transaction_id}. Skipping duplicate grant.");
                    return;
                }
            } else {
                // Fallback check: prevent duplicate grants within 5 minutes for the same company and package
                $pkg_name_check = $pkg_data['name'] ?? 'Package';
                $recent_grant = self::$db->fetchOne(
                    "SELECT id FROM sms_recharge_requests WHERE company_id = ? AND notes = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)",
                    [$company_id, "Package Included SMS: {$pkg_name_check}"]
                );
                if ($recent_grant) {
                    error_log("SubscriptionHelper: Duplicate SMS grant prevented for company {$company_id} (recent grant found within 5 minutes).");
                    return;
                }
            }

            $duration_days = $pkg_data ? (int)($pkg_data['duration_days'] ?? 30) : 30;
            if ($duration_days <= 0) $duration_days = 30;

            $existing = self::$db->fetchOne("SELECT * FROM company_sms_credits WHERE company_id = ?", [$company_id]);
            if ($existing) {
                self::$db->exec("
                    UPDATE company_sms_credits 
                    SET balance = balance + ?, 
                        total_purchased = total_purchased + ?, 
                        expiry_date = IF(expiry_date IS NULL OR expiry_date < NOW(), DATE_ADD(NOW(), INTERVAL ? DAY), DATE_ADD(expiry_date, INTERVAL ? DAY)),
                        updated_at = CURRENT_TIMESTAMP 
                    WHERE company_id = ?
                ", [$sms_amount, $sms_amount, $duration_days, $duration_days, $company_id]);
            } else {
                self::$db->exec("
                    INSERT INTO company_sms_credits (company_id, balance, total_purchased, expiry_date, created_at, updated_at) 
                    VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ", [$company_id, $sms_amount, $sms_amount, $duration_days]);
            }

            try {
                $pkg_name = $pkg_data['name'] ?? 'Package';
                $tx_to_save = !empty($transaction_id) ? $transaction_id : ('PKG-AUTO-' . $package_id . '-' . date('ymdHis') . rand(10, 99));
                self::$db->exec("
                    INSERT INTO sms_recharge_requests (company_id, requested_amount, status, notes, admin_note, transaction_id, payment_gateway_id, created_at, updated_at) 
                    VALUES (?, ?, 'approved', ?, ?, ?, 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ", [
                    $company_id,
                    $sms_amount,
                    "Package Included SMS: {$pkg_name}",
                    "Auto-credited via online auto payment package purchase",
                    $tx_to_save
                ]);
            } catch (\Throwable $e) {
                error_log("SubscriptionHelper SMS Recharge Request Log Error: " . $e->getMessage());
            }
        }
    }
}
