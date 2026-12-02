<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../../';
if (file_exists($project_root . 'includes/session_config.php')) {
    require_once $project_root . 'includes/session_config.php';
} elseif (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
}

if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../../index.php");
    }
    exit;
}

if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}

if (file_exists($project_root . 'backup/includes/schema.php')) {
    require_once $project_root . 'backup/includes/schema.php';
    if (function_exists('initializeSchema')) {
        initializeSchema();
    }
}

if (!class_exists('CSRF')) {
    if (file_exists($project_root . 'includes/csrf.php')) {
        require_once $project_root . 'includes/csrf.php';
    } elseif (file_exists($project_root . 'backup/includes/csrf.php')) {
        require_once $project_root . 'backup/includes/csrf.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? null;
if (!$company_id) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../../index.php");
    }
    exit;
}

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

if (isset($_SESSION['subscription_error'])) {
    $error = $_SESSION['subscription_error'];
    unset($_SESSION['subscription_error']);
}

// Fetch Current Usage Counts for Limit Validation
$counts = $db->fetchOne("
    SELECT 
        SUM(CASE WHEN role = 'customer' AND connection_type = 'pppoe' THEN 1 ELSE 0 END) as pppoe_count,
        SUM(CASE WHEN role = 'customer' AND connection_type = 'hotspot' THEN 1 ELSE 0 END) as hotspot_count,
        SUM(CASE WHEN role = 'reseller' THEN 1 ELSE 0 END) as reseller_count,
        SUM(CASE WHEN role = 'customer' THEN 1 ELSE 0 END) as total_customers
    FROM users 
    WHERE company_id = ?", [$company_id]);

$count_pppoe = $counts['pppoe_count'] ?? 0;
$count_hotspot = $counts['hotspot_count'] ?? 0;
$count_resellers = $counts['reseller_count'] ?? 0;
$count_total = $counts['total_customers'] ?? 0;
$count_routers = $db->fetchOne("SELECT COUNT(*) as total FROM routers WHERE company_id = ?", [$company_id])['total'] ?? 0;

// Fetch Active Coupons valid for this company
$today = date('Y-m-d');
$active_coupons_raw = $db->fetchAll("
    SELECT * FROM coupons 
    WHERE status = 'active' 
      AND is_secret = 0
      AND (expiry_date IS NULL OR expiry_date >= ?)
    ORDER BY id DESC
", [$today]);

$valid_coupons = [];
foreach ($active_coupons_raw as $c) {
    if ($c['target_type'] === 'all') {
        $valid_coupons[] = $c;
    } else {
        $allowed = explode(',', $c['target_companies'] ?? '');
        if (in_array($company_id, $allowed)) {
            $valid_coupons[] = $c;
        }
    }
}

// Handle Free Package Instant Activation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activate_free'])) {
    if (class_exists('CSRF') && !CSRF::validateToken($_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token. Please refresh the page.";
    } else {
        $package_id = $_POST['package_id'];
        $period = $_POST['period'] ?? 'monthly';
        
        $pkg = $db->fetchOne("SELECT * FROM packages WHERE id = ?", [$package_id]);
        if ($pkg) {
            $price = ($period === 'yearly') ? (float)($pkg['yearly_price'] ?? 0) : (float)$pkg['price'];
            
            if ($price == 0) {
                // Validate Limits
                $over_limit = [];
                if ($pkg['max_pppoe_users'] > 0 && $count_pppoe > $pkg['max_pppoe_users']) $over_limit[] = "PPPoE Users ({$count_pppoe} > {$pkg['max_pppoe_users']})";
                if ($pkg['max_hotspot_users'] > 0 && $count_hotspot > $pkg['max_hotspot_users']) $over_limit[] = "Hotspot Users ({$count_hotspot} > {$pkg['max_hotspot_users']})";
                if ($pkg['max_resellers'] > 0 && $count_resellers > $pkg['max_resellers']) $over_limit[] = "Resellers ({$count_resellers} > {$pkg['max_resellers']})";
                if ($pkg['max_routers'] > 0 && $count_routers > $pkg['max_routers']) $over_limit[] = "Routers ({$count_routers} > {$pkg['max_routers']})";
                
                if (!empty($over_limit)) {
                    $error = "Cannot activate free plan. Your current usage exceeds the plan limits: " . implode(", ", $over_limit);
                } else {
                    // Activate Immediately
                    $sub = $db->fetchOne("SELECT * FROM subscriptions WHERE company_id = ?", [$company_id]);
                    $start_date = date('Y-m-d');
                    if ($sub && $sub['status'] === 'active') {
                        if ($sub['package_id'] == $package_id) {
                            $current_end = strtotime($sub['end_date']);
                            if ($current_end > time()) $start_date = date('Y-m-d', $current_end);
                        } else {
                            // Different package - expire the old one to switch immediately
                            $db->exec("UPDATE subscriptions SET status = 'expired' WHERE id = ?", [$sub['id']]);
                        }
                    }
                    
                    $duration = ($period === 'yearly') ? 365 : ($pkg['duration_days'] ?: 30);
                    $end_date = date('Y-m-d', strtotime($start_date . " + " . $duration . " days"));
                    
                    if ($sub) {
                        $db->exec("UPDATE subscriptions SET package_id = ?, plan_name = ?, price = ?, start_date = ?, end_date = ?, status = 'active', max_pppoe_users = ?, max_hotspot_users = ?, max_resellers = ?, max_routers = ?, max_users = ?, transaction_id = 'FREE_RENEW', payment_gateway_id = 0 WHERE id = ?",
                            [$pkg['id'], $pkg['name'], 0, $start_date, $end_date, $pkg['max_pppoe_users'], $pkg['max_hotspot_users'], $pkg['max_resellers'], $pkg['max_routers'], $pkg['max_users'], $sub['id']]
                        );
                    } else {
                        $db->exec("INSERT INTO subscriptions (company_id, package_id, plan_name, price, start_date, end_date, status, max_pppoe_users, max_hotspot_users, max_resellers, max_routers, max_users, transaction_id, payment_gateway_id) VALUES (?, ?, ?, 0, ?, ?, 'active', ?, ?, ?, ?, ?, 'FREE_RENEW', 0)",
                            [$company_id, $pkg['id'], $pkg['name'], $start_date, $end_date, $pkg['max_pppoe_users'], $pkg['max_hotspot_users'], $pkg['max_resellers'], $pkg['max_routers'], $pkg['max_users']]
                        );
                    }
                    $success = "Free plan activated successfully!";
                }
            } else {
                $error = "This is not a free package.";
            }
        } else {
            $error = "Invalid package selected.";
        }
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'expired') {
    $error = "Your subscription has expired or is invalid. Please purchase a new plan to continue using the services.";
}

if (isset($_GET['pay_status'])) {
    if ($_GET['pay_status'] === 'success' || $_GET['pay_status'] === 'pending') {
        $success = "Payment successful! Your subscription has been updated automatically.";
        
        // --- Passive Verification Fallback (UddoktaPay & PipraPay) ---
        if (!empty($_GET['tran_id'])) {
            $tran_id = $_GET['tran_id'];
            
            $check_pay = $db->fetchOne("SELECT * FROM automated_payments WHERE transaction_id = ?", [$tran_id]);
            
            $already_applied = $db->fetchOne("SELECT id FROM subscriptions WHERE transaction_id = ?", [$tran_id]);
            if (!$already_applied) {
                $gateway_name = $check_pay['gateway_name'] ?? 'piprapay';
                $v_res = null;
                $is_valid = false;
            
                if ($gateway_name === 'piprapay' || $gateway_name === 'nurlabpay') {
                    if (file_exists($project_root . 'includes/piprapay_helper.php')) {
                        require_once $project_root . 'includes/piprapay_helper.php';
                    } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/piprapay_helper.php')) {
                        require_once ROOTPATH . 'includes/piprapay_helper.php';
                    } elseif (file_exists(__DIR__ . '/../../../includes/piprapay_helper.php')) {
                        require_once __DIR__ . '/../../../includes/piprapay_helper.php';
                    }
                    if (class_exists('PipraPayHelper')) {
                        $pay_record = $db->fetchOne("SELECT gateway_transaction_id, payload, company_id FROM automated_payments WHERE transaction_id = ?", [$tran_id]);
                        $pp_id = $_GET['transaction_ref'] ?? $pay_record['gateway_transaction_id'] ?? $tran_id;
                        $payload = json_decode($pay_record['payload'] ?? '{}', true) ?: [];
                        $use_global = $payload['use_global'] ?? 1;
                        $target_company_id = $use_global ? null : ($pay_record['company_id'] ?? null);
                        
                        $v_res = PipraPayHelper::verifyPayment($pp_id, $target_company_id);
                    }
                    $v_status = strtolower($v_res['status'] ?? '');
                    if ($v_res && ($v_status === 'completed' || $v_status === 'success')) {
                        $is_valid = true;
                        $meta = $v_res['metadata'] ?? [];
                        if (is_string($meta)) {
                            $meta = json_decode($meta, true) ?: [];
                        }
                        $amount_paid = (float)($v_res['amount'] ?? 0);
                        $gateway_tx_id = $v_res['transaction_id'] ?? $pp_id;
                    }
                } else {
                    if (file_exists($project_root . 'includes/uddoktapay_helper.php')) {
                        require_once $project_root . 'includes/uddoktapay_helper.php';
                    } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/uddoktapay_helper.php')) {
                        require_once ROOTPATH . 'includes/uddoktapay_helper.php';
                    }
                    if (class_exists('UddoktaPayHelper')) {
                        $v_res = UddoktaPayHelper::verifyPayment($tran_id);
                        if ($v_res && (strtoupper($v_res['status'] ?? '') === 'COMPLETED' || strtoupper($v_res['status'] ?? '') === 'SUCCESS')) {
                            $is_valid = true;
                            $meta = $v_res['metadata'] ?? [];
                            $amount_paid = (float)($v_res['amount'] ?? 0);
                            $gateway_tx_id = $v_res['transaction_id'] ?? '';
                        }
                    }
                }
                
                if ($is_valid) {
                    $p_comp_id = $meta['company_id'] ?? $company_id;
                    $p_type = $meta['type'] ?? 'subscription';
                    
                    $orig_payload = json_decode($check_pay['payload'] ?? '{}', true) ?: [];
                    $merged_payload = array_merge($orig_payload, is_array($v_res) ? $v_res : []);
                    if ($check_pay) {
                        $db->exec("UPDATE automated_payments SET status = 'completed', gateway_transaction_id = ?, payload = ?, updated_at = CURRENT_TIMESTAMP WHERE transaction_id = ?", [
                            $gateway_tx_id, json_encode($merged_payload), $tran_id
                        ]);
                    }
                    
                    if ($p_type === 'subscription' || $p_type === 'company_subscription') {
                        $saved_payload = json_decode($check_pay['payload'] ?? '{}', true) ?: [];
                        $package_id = $meta['package_id'] ?? $saved_payload['package_id'] ?? null;
                        if ($package_id) {
                            $sub_metadata = array_merge($saved_payload, $meta);
                            $sub_metadata['payment_gateway_id'] = 0;
                            if (file_exists($project_root . 'includes/subscription_helper.php')) {
                                require_once $project_root . 'includes/subscription_helper.php';
                            } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/subscription_helper.php')) {
                                require_once ROOTPATH . 'includes/subscription_helper.php';
                            }
                            if (class_exists('SubscriptionHelper')) {
                                SubscriptionHelper::createAndActivate($p_comp_id, $package_id, $tran_id, $sub_metadata);
                            }
                        }
                    }
                }
            } else {
                // Subscription row already exists for this transaction -> ensure it is marked active
                $sub_row = $db->fetchOne("SELECT * FROM subscriptions WHERE id = ?", [$already_applied['id']]);
                if ($sub_row && $sub_row['status'] !== 'active') {
                    $db->exec("UPDATE subscriptions SET status = 'active' WHERE id = ?", [$sub_row['id']]);
                }
            }
        }
    } elseif ($_GET['pay_status'] === 'cancel') {
        $error = "Payment was cancelled or failed.";
    }
}

// Handle Purchase Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy_package'])) {
    if (class_exists('CSRF') && !CSRF::validateToken($_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token. Please refresh the page.";
    } else {
        $package_id = $_POST['package_id'];
        $gateway_id = $_POST['gateway_id'];
        $transaction_id = trim($_POST['transaction_id']);
        $notes = trim($_POST['notes']);
        $coupon_code = strtoupper(trim($_POST['coupon_code'] ?? ''));
        $period = $_POST['period'] ?? 'monthly';

        if (empty($transaction_id)) {
            $error = "Transaction ID is required for verification.";
        } else {
            $pkg = $db->fetchOne("SELECT * FROM packages WHERE id = ?", [$package_id]);
            if ($pkg) {
                $base_price = ($period === 'yearly' && (float)($pkg['yearly_price'] ?? 0) > 0) ? (float)$pkg['yearly_price'] : ($period === 'yearly' ? (float)$pkg['price'] * 12 : (float)$pkg['price']);
                $discount = 0.00;
                if (!empty($coupon_code)) {
                    $coupon = $db->fetchOne("SELECT * FROM coupons WHERE code = ? AND status = 'active'", [$coupon_code]);
                    if ($coupon) {
                        $expired = $coupon['expiry_date'] && strtotime($coupon['expiry_date'] . ' 23:59:59') < time();
                        $maxed = $coupon['max_uses'] > 0 && $coupon['used_count'] >= $coupon['max_uses'];
                        
                        $target_ok = true;
                        if ($coupon['target_type'] !== 'all') {
                            $allowed_companies = explode(',', $coupon['target_companies'] ?? '');
                            if (!in_array($company_id, $allowed_companies)) {
                                $target_ok = false;
                            }
                        }
                        
                        $package_target_ok = true;
                        if (($coupon['package_target_type'] ?? 'all') !== 'all') {
                            $allowed_packages = explode(',', $coupon['target_packages'] ?? '');
                            if (!in_array($package_id, $allowed_packages)) {
                                $package_target_ok = false;
                            }
                        }
                        
                        if (!$expired && !$maxed && $target_ok && $package_target_ok) {
                            if ($coupon['type'] === 'percentage') {
                                $discount = $base_price * ((float)$coupon['value'] / 100);
                            } else {
                                $discount = (float)$coupon['value'];
                            }
                            $discount = min($discount, $base_price);
                        }
                    }
                }
                $final_price = $base_price - $discount;

                $db->exec("INSERT INTO subscriptions (
                    company_id, package_id, plan_name, price, discount, coupon_code,
                    max_pppoe_users, max_hotspot_users, max_resellers, max_routers, max_users,
                    transaction_id, payment_gateway_id, notes, status, created_at, start_date, end_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?)", [
                    $company_id,
                    $pkg['id'],
                    $pkg['name'] . ' (' . ucfirst($period) . ')',
                    $final_price,
                    $discount,
                    !empty($coupon_code) ? $coupon_code : null,
                    $pkg['max_pppoe_users'],
                    $pkg['max_hotspot_users'],
                    $pkg['max_resellers'],
                    $pkg['max_routers'],
                    $pkg['max_users'],
                    $transaction_id,
                    $gateway_id,
                    $notes,
                    date('Y-m-d H:i:s'),
                    date('Y-m-d'),
                    date('Y-m-d', strtotime("+ " . ($period === 'yearly' ? '365' : ($pkg['duration_days'] ?: '30')) . " days"))
                ]);
                $success = "Subscription request submitted successfully! It is now pending approval.";
                
                // --- Super Admin Notification ---
                if (file_exists($project_root . 'backup/includes/notification_helper.php')) {
                    require_once $project_root . 'backup/includes/notification_helper.php';
                    if (class_exists('NotificationHelper')) {
                        NotificationHelper::create(0, 'superadmin', null, 'New Subscription Purchase', "Company #{$company_id} requested {$pkg['name']} plan. Transaction ID: $transaction_id", 'info');
                    }
                }
            } else {
                $error = "Invalid package selected.";
            }
        }
    }
}

// Fetch Active Subscription
if (file_exists($project_root . 'includes/subscription_helper.php')) {
    require_once $project_root . 'includes/subscription_helper.php';
}
if (class_exists('SubscriptionHelper')) {
    $subscription = SubscriptionHelper::getActiveSubscription($company_id);
} else {
    $subscription = $db->fetchOne("
        SELECT * FROM subscriptions 
        WHERE company_id = ? AND status = 'active' 
        ORDER BY id DESC LIMIT 1
    ", [$company_id]);
}

// Fetch Pending Subscriptions
$pending_subs = $db->fetchAll("
    SELECT s.*, COALESCE(p.name, ap.gateway_name) as gateway_name 
    FROM subscriptions s
    LEFT JOIN payment_gateways p ON s.payment_gateway_id = p.id
    LEFT JOIN automated_payments ap ON s.transaction_id = ap.transaction_id
    WHERE s.company_id = ? AND s.status = 'pending' 
    ORDER BY s.id DESC
", [$company_id]);

// Fetch Available Packages
$company_info = $db->fetchOne("SELECT allowed_packages FROM companies WHERE id = ?", [$company_id]);
$allowed_pkg_str = $company_info['allowed_packages'] ?? '';
if (!empty($allowed_pkg_str)) {
    $allowed_pkg_ids = array_filter(array_map('intval', explode(',', $allowed_pkg_str)));
    if (!empty($allowed_pkg_ids)) {
        $in_clause = implode(',', $allowed_pkg_ids);
        $packages = $db->fetchAll("SELECT * FROM packages WHERE id IN ($in_clause) ORDER BY price ASC");
    } else {
        $packages = $db->fetchAll("SELECT * FROM packages ORDER BY price ASC");
    }
} else {
    $packages = $db->fetchAll("SELECT * FROM packages ORDER BY price ASC");
}

// Fetch package features mappings
$mappings_raw = $db->fetchAll("SELECT m.*, f.name as feature_name FROM package_feature_mappings m JOIN package_features f ON m.feature_id = f.id ORDER BY f.id ASC");
$package_features = [];
foreach ($mappings_raw as $m) {
    $package_features[$m['package_id']][] = [
        'name' => $m['feature_name'],
        'status' => $m['status']
    ];
}

// Fetch Subscription History
$subscription_history = $db->fetchAll("
    SELECT s.*, COALESCE(p.name, ap.gateway_name) as gateway_name 
    FROM subscriptions s
    LEFT JOIN payment_gateways p ON s.payment_gateway_id = p.id
    LEFT JOIN automated_payments ap ON s.transaction_id = ap.transaction_id
    WHERE s.company_id = ? 
    ORDER BY s.id DESC
", [$company_id]);

// Fetch Manual Payment Gateways
$payment_gateways = $db->fetchAll("SELECT * FROM payment_gateways WHERE status = 'active'");
$manual_pay_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'manual_payment_status'");
$manual_payment_enabled = ($manual_pay_row['setting_value'] ?? 'on') === 'on';

// Fetch Company Info
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

$settings_site = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings_site ? $settings_site['setting_value'] : 'NUR LAB ISP';

$up_status_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'uddoktapay_status'");
$up_enabled = ($up_status_row && $up_status_row['setting_value'] === 'enabled');

$ap_status_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'aamarpay_status'");
$ap_enabled = ($ap_status_row && $ap_status_row['setting_value'] === 'enabled');

$ps_status_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'paystation_status'");
$ps_enabled = ($ps_status_row && $ps_status_row['setting_value'] === 'enabled');

$pp_status_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'piprapay_status'");
if (!$pp_status_row || empty($pp_status_row['setting_value'])) {
    $pp_status_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'nurlabpay_status'");
}
$pp_enabled = ($pp_status_row && $pp_status_row['setting_value'] === 'enabled');

$any_auto_enabled = ($up_enabled || $ap_enabled || $ps_enabled || $pp_enabled);

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription & Billing | <?= htmlspecialchars($site_name) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=1.6') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.6') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    if (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/favicon.php')) {
        include __DIR__ . '/../../../includes/favicon.php';
    }
    ?>
    <style>
        /* ── Filter & Billing Toggle Buttons ── */
        .filter-btn {
            padding: 8px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            background: rgba(15, 23, 42, 0.3);
            border: 1px solid var(--glass-border);
            transition: all 0.2s;
        }
        .filter-btn.active,
        .filter-btn:hover {
            background: var(--primary);
            color: white !important;
            border-color: var(--primary);
        }

        /* ── Glass Panel Wrapper ── */
        .glass-panel-wrapper {
            background: rgba(15, 23, 42, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 28px;
            overflow: hidden;
            backdrop-filter: blur(20px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
            margin-bottom: 30px;
            padding: 35px;
        }

        .subscription-card {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.5) 0%, rgba(15, 23, 42, 0.6) 100%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 28px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .limit-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }
        .limit-card {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 18px;
            padding: 22px;
            text-align: center;
            transition: all 0.3s ease;
        }
        .limit-card:hover {
            background: rgba(99, 102, 241, 0.05);
            border-color: rgba(99, 102, 241, 0.2);
            transform: translateY(-2px);
        }
        .limit-card h4 {
            font-size: 11px;
            color: var(--text-muted);
            text-transform: uppercase;
            margin: 0 0 10px 0;
            font-weight: 800;
            letter-spacing: 0.8px;
        }
        .limit-card p {
            font-size: 24px;
            font-weight: 800;
            margin: 0;
            color: #fff;
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #ffffff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .package-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 28px;
            margin-bottom: 40px;
        }
        .package-card {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.3) 0%, rgba(15, 23, 42, 0.45) 100%);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 24px;
            padding: 32px;
            display: flex;
            flex-direction: column;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        .package-card:hover {
            transform: translateY(-6px);
            border-color: rgba(99, 102, 241, 0.4);
            box-shadow: 0 20px 40px rgba(99, 102, 241, 0.12);
        }
        .package-price {
            font-size: 38px;
            font-weight: 800;
            color: #fff;
            margin: 20px 0 6px 0;
            font-family: 'Outfit', sans-serif;
            display: flex;
            align-items: baseline;
            gap: 4px;
        }
        .package-price .price-amount {
            background: linear-gradient(135deg, #a5b4fc 0%, #6366f1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .package-limits {
            list-style: none;
            padding: 0;
            margin: 0 0 28px 0;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 12px;
            border-top: 1px solid rgba(255,255,255,0.06);
            padding-top: 20px;
        }
        .package-limits li {
            font-size: 14px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .package-limits li i {
            font-size: 16px;
        }

        .buy-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: white !important;
            border: none;
            border-radius: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            text-decoration: none;
            font-size: 14px;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.2);
        }
        .buy-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.4);
            filter: brightness(1.1);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0; top: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(10px);
        }
        .modal-content {
            background: #151f32;
            margin: 8vh auto;
            padding: 35px;
            width: 95%;
            max-width: 520px;
            max-height: 84vh;
            overflow-y: auto;
            border-radius: 28px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.5);
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .glass-panel-wrapper {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05) !important;
        }
        .subscription-card {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%) !important;
            border: 1px solid rgba(0, 0, 0, 0.06) !important;
            box-shadow: 0 5px 20px rgba(0,0,0,0.02) !important;
        }
        .limit-card, .package-card, .modal-content {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.06) !important;
        }
        .limit-card p {
            background: none !important;
            -webkit-text-fill-color: initial !important;
            color: #0f172a !important;
        }
        .package-price .price-amount {
            background: none !important;
            -webkit-text-fill-color: initial !important;
            color: #4f46e5 !important;
        }
        .package-price {
            color: #0f172a !important;
        }
        .input-field {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.25) !important;
            color: #0f172a !important;
        }
        .modal-content h3, .modal-content label {
            color: #0f172a !important;
        }
        .limit-card p {
            color: #0f172a !important;
        }
        table tr {
            border-bottom: 1px solid rgba(0,0,0,0.05) !important;
        }
        th {
            background: rgba(0, 0, 0, 0.02) !important;
            color: #475569 !important;
        }
        td {
            color: #334155 !important;
        }
        <?php else: ?>
        .glass-panel-wrapper {
            background: rgba(15, 23, 42, 0.45) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
        }
        .subscription-card, .limit-card, .package-card {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.3) 0%, rgba(15, 23, 42, 0.45) 100%) !important;
            border: 1px solid rgba(255, 255, 255, 0.06) !important;
        }
        .modal-content {
            background: #151f32 !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        #couponModal > div {
            animation: modalFadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        <?php endif; ?>
    </style>
    <script>
        // High-priority early definition
        window.currentPeriod = 'monthly';
        window.activeCoupon = '';

        window.selectCoupon = function(code) {
            var input = document.getElementById('globalCouponCode');
            if (input) {
                input.value = code;
                window.applyGlobalCoupon(code);
            }
        };

        window.openCouponModal = function() {
            var modal = document.getElementById('couponModal');
            if (modal) {
                modal.style.display = 'flex';
            }
        };

        window.closeCouponModal = function() {
            var modal = document.getElementById('couponModal');
            if (modal) {
                modal.style.display = 'none';
            }
        };

        window.copyCouponCode = function(code, btn) {
            navigator.clipboard.writeText(code).then(function() {
                var originalHTML = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
                btn.style.borderColor = '#10b981';
                btn.style.color = '#10b981';
                setTimeout(function() {
                    btn.innerHTML = originalHTML;
                    btn.style.borderColor = 'rgba(255, 255, 255, 0.08)';
                    btn.style.color = '#fff';
                }, 1500);
            }).catch(function(err) {
                console.error('Could not copy text: ', err);
            });
        };
 
        window.toggleSubscriptionHistory = function(btn) {
            var container = document.getElementById('subscriptionHistoryContainer');
            if (container) {
                if (container.style.display === 'none') {
                    container.style.display = 'block';
                    btn.innerHTML = '<i class="far fa-eye-slash"></i> Hide History';
                } else {
                    container.style.display = 'none';
                    btn.innerHTML = '<i class="far fa-eye"></i> Show History';
                }
            }
        };

        window.switchBillingPeriod = function(period) {
            window.currentPeriod = period;
            
            var toggleButtons = document.querySelectorAll('.filter-btn');
            var packageCards = document.querySelectorAll('.package-card');
            
            // Update buttons visually
            for (var i = 0; i < toggleButtons.length; i++) {
                var btn = toggleButtons[i];
                if ((btn.id === 'btn-monthly' && period === 'monthly') || (btn.id === 'btn-yearly' && period === 'yearly')) {
                    btn.classList.add('active');
                    btn.style.background = 'var(--primary)';
                    btn.style.color = 'white';
                } else {
                    btn.classList.remove('active');
                    btn.style.background = 'transparent';
                    btn.style.color = 'var(--text-muted)';
                }
            }

            // Update cards
            for (var j = 0; j < packageCards.length; j++) {
                var card = packageCards[j];
                var priceAmount = card.querySelector('.price-amount');
                var periodLabel = card.querySelector('.period-label');

                var mPrice = card.getAttribute('data-monthly-price');
                var yPrice = card.getAttribute('data-yearly-price');
                var currentPrice = (period === 'monthly') ? parseFloat(mPrice) : parseFloat(yPrice);

                if (priceAmount) priceAmount.innerText = currentPrice.toLocaleString();
                if (periodLabel) periodLabel.innerText = (period === 'monthly') ? 'Per Month' : 'Per Year';

                // Reset original price decorations
                var origSpan = card.querySelector('.original-price-strike');
                if (origSpan) origSpan.remove();

                // Update Free Forms and Payment Buttons
                var freeForms = card.querySelectorAll('.free-activate-form');
                var paymentButtons = card.querySelectorAll('.payment-buttons-wrapper');
                
                for (var f = 0; f < freeForms.length; f++) {
                    freeForms[f].style.display = (currentPrice === 0) ? 'block' : 'none';
                    var periodInput = freeForms[f].querySelector('.period-input');
                    if (periodInput) periodInput.value = period;
                }
                
                for (var p = 0; p < paymentButtons.length; p++) {
                    paymentButtons[p].style.display = (currentPrice > 0) ? 'block' : 'none';
                    // Update links inside payment buttons
                    var payLinks = paymentButtons[p].querySelectorAll('.buy-btn');
                    for (var l = 0; l < payLinks.length; l++) {
                        var link = payLinks[l];
                        var href = link.getAttribute('href');
                        if (href) {
                            var cleanHref = href.replace(/[?&]period=[^&]+/, "").replace(/[?&]coupon_code=[^&]+/, "");
                            var sep = cleanHref.indexOf('?') !== -1 ? "&" : "?";
                            var newHref = cleanHref + sep + "period=" + period;
                            if (window.activeCoupon) {
                                newHref += "&coupon_code=" + window.activeCoupon;
                            }
                            link.href = newHref;
                        }
                    }
                }
            }

            // Re-apply coupon if present
            if (window.activeCoupon) {
                window.applyGlobalCoupon(window.activeCoupon);
            }
        };

        window.applyGlobalCoupon = function(code) {
            var msgDiv = document.getElementById('globalCouponMessage');
            if (!msgDiv) return;

            var packageCards = document.querySelectorAll('.package-card');
            var successCount = 0;
            var processedCount = 0;

            if (packageCards.length === 0) return;

            packageCards.forEach(function(card) {
                var pkgId = card.getAttribute('data-package-id');
                
                var formData = new FormData();
                formData.append('coupon_code', code);
                formData.append('package_id', pkgId);
                formData.append('period', window.currentPeriod);

                fetch('<?= function_exists("base_url") ? base_url("company/settings/ajax_validate_coupon") : "settings/ajax_validate_coupon" ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    processedCount++;
                    if (data.success) {
                        successCount++;
                        // Update UI on card
                        var priceAmount = card.querySelector('.price-amount');
                        var mPrice = card.getAttribute('data-monthly-price');
                        var yPrice = card.getAttribute('data-yearly-price');
                        var originalVal = (window.currentPeriod === 'monthly') ? parseFloat(mPrice) : parseFloat(yPrice);
                        
                        // If not already showing original price strike, add it
                        var priceParent = priceAmount.parentNode;
                        var origSpan = priceParent.querySelector('.original-price-strike');
                        if (!origSpan) {
                            origSpan = document.createElement('span');
                            origSpan.className = 'original-price-strike';
                            origSpan.style.fontSize = '14px';
                            origSpan.style.color = 'var(--text-muted)';
                            origSpan.style.textDecoration = 'line-through';
                            origSpan.style.marginRight = '10px';
                            priceParent.insertBefore(origSpan, priceAmount);
                        }
                        origSpan.innerText = '৳ ' + originalVal.toLocaleString();
                        priceAmount.innerText = parseFloat(data.payable).toLocaleString();

                        // Update payment links to include coupon
                        var payLinks = card.querySelectorAll('.payment-buttons-wrapper .buy-btn');
                        payLinks.forEach(function(link) {
                            var href = link.getAttribute('href');
                            if (href) {
                                var cleanHref = href.replace(/[?&]coupon_code=[^&]+/, "");
                                var sep = cleanHref.indexOf('?') !== -1 ? "&" : "?";
                                link.href = cleanHref + sep + "coupon_code=" + code;
                            }
                        });
                    }

                    // Once all cards are checked, show final status
                    if (processedCount === packageCards.length) {
                        msgDiv.style.display = 'block';
                        if (successCount > 0) {
                            window.activeCoupon = code;
                            msgDiv.textContent = 'Coupon ' + code + ' applied successfully!';
                            msgDiv.style.color = '#10b981';
                        } else {
                            window.activeCoupon = '';
                            msgDiv.textContent = 'Invalid coupon or criteria not met.';
                            msgDiv.style.color = '#ef4444';
                            // Reset pricing
                            window.switchBillingPeriod(window.currentPeriod);
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    processedCount++;
                });
            });
        };
    </script>
</head>
<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (!file_exists($side_file)) {
        $side_file = $project_root . 'backup/company/includes/sidebar.php';
    }
    if (!file_exists($side_file)) {
        $side_file = __DIR__ . '/../../includes/sidebar.php';
    }
    if (file_exists($side_file)) {
        include $side_file;
    }
    ?>

    <main class="main-content">
        <!-- Header -->
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; gap: 20px; flex-wrap: wrap;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; margin:0 0 4px 0;">Subscription & Billing</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin:0;">Review limits, choose packages and view billing history logs.</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div style="padding: 14px 20px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 12px; color: #10b981; margin-bottom: 24px; font-weight:600; font-size:13.5px;">
                <i class="fas fa-check-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="padding: 16px 20px; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 12px; color: #ef4444; margin-bottom: 24px; font-weight:600; font-size:13.5px;">
                <div style="display: flex; align-items: center; margin-bottom: 10px;">
                    <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($error) ?>
                </div>
                
                <?php if (strpos($error, 'Subscription Limit Exceeded') !== false): ?>
                    <div style="margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap;">
                        <?php if (strpos($error, 'Hotspot Users') !== false): ?>
                            <a href="javascript:void(0)" onclick="openRemovalWizard('hotspot')" class="buy-btn" style="width: auto; padding: 8px 15px; font-size: 13px;">
                                <i class="fas fa-users-cog"></i> Manage Hotspot Users
                            </a>
                        <?php endif; ?>
                        
                        <?php if (strpos($error, 'PPPoE Users') !== false): ?>
                            <a href="javascript:void(0)" onclick="openRemovalWizard('pppoe')" class="buy-btn" style="width: auto; padding: 8px 15px; font-size: 13px;">
                                <i class="fas fa-users-cog"></i> Manage PPPoE Users
                            </a>
                        <?php endif; ?>
                        
                        <?php if (strpos($error, 'Total Users') !== false): ?>
                            <a href="<?= base_url('company/customers') ?>" class="buy-btn" style="width: auto; padding: 8px 15px; font-size: 13px;">
                                <i class="fas fa-users"></i> Manage All Users
                            </a>
                        <?php endif; ?>

                        <?php if (strpos($error, 'Resellers') !== false): ?>
                            <a href="<?= base_url('company/resellers') ?>" class="buy-btn" style="width: auto; padding: 8px 15px; font-size: 13px;">
                                <i class="fas fa-user-tie"></i> Manage Resellers
                            </a>
                        <?php endif; ?>

                        <?php if (strpos($error, 'Routers') !== false): ?>
                            <a href="<?= base_url('company/routers') ?>" class="buy-btn" style="width: auto; padding: 8px 15px; font-size: 13px;">
                                <i class="fas fa-server"></i> Manage Routers
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="glass-panel-wrapper" style="padding: 15px !important; margin-bottom: 15px !important;">
            <div class="subscription-card" style="padding: 12px 18px; border-radius: 12px; background: rgba(30, 41, 59, 0.25); border: 1px solid rgba(255, 255, 255, 0.08);">
                <?php if ($subscription): ?>
                    <div style="display: grid; grid-template-columns: 1.2fr 2fr; gap: 20px; align-items: center; flex-wrap: wrap;">
                        <!-- Left: Plan Details -->
                        <div style="border-right: 1px solid rgba(255, 255, 255, 0.08); padding-right: 20px; text-align: left;">
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                <span class="status-badge status-online" style="font-weight: 700; font-size: 11px; letter-spacing: 0.5px; background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 4px 8px; border-radius: 6px;">ACTIVE PLAN</span>
                            </div>
                            <h3 style="font-size: 22px; font-weight: 800; margin:0 0 2px 0; color: #fff;"><?= htmlspecialchars($subscription['plan_name']) ?></h3>
                            <p style="color: var(--text-muted); font-size: 13px; margin: 0 0 12px 0; font-weight: 500;">৳ <?= number_format($subscription['price']) ?> / Per Period</p>
                            
                            <div style="background: rgba(239, 68, 68, 0.05); border: 1px solid rgba(239, 68, 68, 0.15); border-radius: 10px; padding: 6px 12px; display: inline-flex; align-items: center; gap: 8px;">
                                <i class="far fa-calendar-alt" style="color: #f87171; font-size: 15px;"></i>
                                <div style="text-align: left;">
                                    <span style="font-size: 9px; color: var(--text-muted); font-weight: 700; display: block; text-transform: uppercase; letter-spacing: 0.5px;">Expires On</span>
                                    <span style="font-size: 13px; font-weight: 700; color: #f87171;"><?= date('M d, Y', strtotime($subscription['end_date'])) ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Limits & Usage Progress Bars -->
                        <div style="display: flex; flex-direction: column; gap: 10px; text-align: left;">
                            <!-- PPPoE Users -->
                            <?php
                            $max_pppoe = (int)$subscription['max_pppoe_users'];
                            $pppoe_pct = $max_pppoe > 0 ? min(100, round(($count_pppoe / $max_pppoe) * 100)) : 0;
                            ?>
                            <div>
                                <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 600; margin-bottom: 3px; color: #e2e8f0;">
                                    <span style="display: flex; align-items: center; gap: 6px;"><i class="fas fa-network-wired" style="color: #818cf8; width: 16px;"></i> PPPoE Users</span>
                                    <span style="color: var(--text-muted);"><strong style="color: #fff;"><?= $count_pppoe ?></strong> / <?= $max_pppoe == 0 ? 'Unlimited' : $max_pppoe ?> (<?= $max_pppoe == 0 ? '0%' : $pppoe_pct.'%' ?>)</span>
                                </div>
                                <div style="background: rgba(255,255,255,0.05); height: 6px; border-radius: 4px; overflow: hidden; border: 1px solid rgba(255,255,255,0.03);">
                                    <div style="width: <?= $max_pppoe == 0 ? '0%' : $pppoe_pct.'%' ?>; background: linear-gradient(90deg, #818cf8 0%, #6366f1 100%); height: 100%; border-radius: 4px; transition: width 0.4s ease;"></div>
                                </div>
                            </div>

                            <!-- Hotspot Users -->
                            <?php
                            $max_hotspot = (int)$subscription['max_hotspot_users'];
                            $hotspot_pct = $max_hotspot > 0 ? min(100, round(($count_hotspot / $max_hotspot) * 100)) : 0;
                            ?>
                            <div>
                                <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 600; margin-bottom: 3px; color: #e2e8f0;">
                                    <span style="display: flex; align-items: center; gap: 6px;"><i class="fas fa-wifi" style="color: #34d399; width: 16px;"></i> Hotspot Users</span>
                                    <span style="color: var(--text-muted);"><strong style="color: #fff;"><?= $count_hotspot ?></strong> / <?= $max_hotspot == 0 ? 'Unlimited' : $max_hotspot ?> (<?= $max_hotspot == 0 ? '0%' : $hotspot_pct.'%' ?>)</span>
                                </div>
                                <div style="background: rgba(255,255,255,0.05); height: 6px; border-radius: 4px; overflow: hidden; border: 1px solid rgba(255,255,255,0.03);">
                                    <div style="width: <?= $max_hotspot == 0 ? '0%' : $hotspot_pct.'%' ?>; background: linear-gradient(90deg, #34d399 0%, #10b981 100%); height: 100%; border-radius: 4px; transition: width 0.4s ease;"></div>
                                </div>
                            </div>

                            <!-- Resellers -->
                            <?php
                            $max_res = (int)$subscription['max_resellers'];
                            $res_pct = $max_res > 0 ? min(100, round(($count_resellers / $max_res) * 100)) : 0;
                            ?>
                            <div>
                                <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 600; margin-bottom: 3px; color: #e2e8f0;">
                                    <span style="display: flex; align-items: center; gap: 6px;"><i class="fas fa-users" style="color: #fbbf24; width: 16px;"></i> Resellers</span>
                                    <span style="color: var(--text-muted);"><strong style="color: #fff;"><?= $count_resellers ?></strong> / <?= $max_res == 0 ? 'Unlimited' : $max_res ?> (<?= $max_res == 0 ? '0%' : $res_pct.'%' ?>)</span>
                                </div>
                                <div style="background: rgba(255,255,255,0.05); height: 6px; border-radius: 4px; overflow: hidden; border: 1px solid rgba(255,255,255,0.03);">
                                    <div style="width: <?= $max_res == 0 ? '0%' : $res_pct.'%' ?>; background: linear-gradient(90deg, #fbbf24 0%, #f59e0b 100%); height: 100%; border-radius: 4px; transition: width 0.4s ease;"></div>
                                </div>
                            </div>

                            <!-- Routers -->
                            <?php
                            $max_routers_limit = (int)$subscription['max_routers'];
                            $routers_pct = $max_routers_limit > 0 ? min(100, round(($count_routers / $max_routers_limit) * 100)) : 0;
                            ?>
                            <div>
                                <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 600; margin-bottom: 3px; color: #e2e8f0;">
                                    <span style="display: flex; align-items: center; gap: 6px;"><i class="fas fa-server" style="color: #f472b6; width: 16px;"></i> Routers & Branches</span>
                                    <span style="color: var(--text-muted);"><strong style="color: #fff;"><?= $count_routers ?></strong> / <?= $max_routers_limit == 0 ? 'Unlimited' : $max_routers_limit ?> (<?= $max_routers_limit == 0 ? '0%' : $routers_pct.'%' ?>)</span>
                                </div>
                                <div style="background: rgba(255,255,255,0.05); height: 6px; border-radius: 4px; overflow: hidden; border: 1px solid rgba(255,255,255,0.03);">
                                    <div style="width: <?= $max_routers_limit == 0 ? '0%' : $routers_pct.'%' ?>; background: linear-gradient(90deg, #f472b6 0%, #ec4899 100%); height: 100%; border-radius: 4px; transition: width 0.4s ease;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 25px 20px;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 32px; color: #ef4444; margin-bottom: 12px;"></i>
                        <h3 style="font-size: 16px; font-weight: 700; color: #ef4444; margin:0 0 4px 0;">No Active Subscription</h3>
                        <p style="color: var(--text-muted); font-size:12.5px; margin:0;">Browse the packages below to get started or renew your service.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pending Subscriptions -->
            <?php if (count($pending_subs) > 0): ?>
                <h3 style="font-size: 16px; font-weight: 700; margin: 32px 0 16px 0; color:var(--text-main);"><i class="fas fa-clock" style="color: #f59e0b; margin-right: 8px;"></i> Pending Purchases</h3>
                <div style="overflow-x: auto; margin-bottom: 32px; border-radius:12px; border:1px solid var(--glass-border);">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13.5px;">
                        <thead>
                            <tr style="background: rgba(0,0,0,0.02); color: var(--text-muted);">
                                <th style="padding: 12px 20px; text-align: left; font-weight:700;">Plan</th>
                                <th style="padding: 12px 20px; text-align: left; font-weight:700;">Price</th>
                                <th style="padding: 12px 20px; text-align: left; font-weight:700;">Payment Method</th>
                                <th style="padding: 12px 20px; text-align: left; font-weight:700;">Transaction ID</th>
                                <th style="padding: 12px 20px; text-align: left; font-weight:700;">Requested</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_subs as $ps): ?>
                                <tr style="border-bottom: 1px solid var(--glass-border);">
                                    <td style="padding: 12px 20px; font-weight: 600;"><?= htmlspecialchars($ps['plan_name']) ?></td>
                                    <td style="padding: 12px 20px;">৳ <?= number_format($ps['price']) ?></td>
                                    <td style="padding: 12px 20px;"><?= htmlspecialchars($ps['gateway_name'] ?? 'Manual') ?></td>
                                    <td style="padding: 12px 20px; color: #10b981; font-family:monospace;"><?= htmlspecialchars($ps['transaction_id'] ?? 'N/A') ?></td>
                                    <td style="padding: 12px 20px; color: var(--text-muted);">
                                        <?= ($ps['created_at'] ?? null) ? date('M d, H:i', strtotime($ps['created_at'])) : 'Pending' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Choose Your Plan -->
            <h3 style="font-size: 16px; font-weight: 700; margin: 25px 0 15px 0; color:var(--text-main);"><i class="fas fa-th-large" style="color: #6366f1; margin-right: 8px;"></i> Choose Your Plan</h3>

            <!-- Unified Control Panel: Billing Cycle & Promo Code -->
            <div style="background: rgba(30, 41, 59, 0.4); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 12px; padding: 12px 18px; margin-bottom: 20px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 15px; text-align: left;">
                <!-- Billing Toggle -->
                <div style="display: flex; align-items: center; gap: 12px; flex-shrink: 0;">
                    <span style="font-size: 14px; font-weight: 600; color: var(--text-muted);">Billing Cycle:</span>
                    <div style="background: rgba(255,255,255,0.03); padding: 4px; border-radius: 12px; display: inline-flex; gap: 4px; border: 1px solid rgba(255,255,255,0.08);">
                        <a href="javascript:void(0)" class="filter-btn active" id="btn-monthly" onclick="switchBillingPeriod('monthly')" style="padding: 6px 16px; border-radius: 9px; font-size: 13px; font-weight: 600; text-decoration: none; color: #fff; transition: all 0.2s;">Monthly</a>
                        <a href="javascript:void(0)" class="filter-btn" id="btn-yearly" onclick="switchBillingPeriod('yearly')" style="padding: 6px 16px; border-radius: 9px; font-size: 13px; font-weight: 600; text-decoration: none; color: var(--text-muted); transition: all 0.2s;">Yearly</a>
                    </div>
                </div>

                <!-- Coupon Input -->
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; flex-grow: 1; justify-content: flex-end; max-width: 800px;">
                    <span style="font-size: 14px; font-weight: 600; color: var(--text-muted);">Promo Code:</span>
                    <div style="display: flex; gap: 8px; width: 100%; max-width: 580px;">
                        <input type="text" id="globalCouponCode" placeholder="Enter Coupon Code" class="input-field" style="text-transform: uppercase; text-align: center; border-radius: 12px; height: 42px; margin-bottom: 0; flex-grow: 1;">
                        <button type="button" id="applyGlobalCouponBtn" onclick="applyGlobalCoupon(document.getElementById('globalCouponCode').value)" class="buy-btn" style="width: auto; padding: 0 20px; white-space: nowrap; height: 42px; border-radius: 12px;">Apply Coupon</button>
                        <?php if (count($valid_coupons) > 0): ?>
                            <button type="button" onclick="openCouponModal()" class="buy-btn" style="width: auto; padding: 0 15px; white-space: nowrap; height: 42px; border-radius: 12px; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.25); color: #fbbf24; font-weight: 700; transition: all 0.2s;" onmouseover="this.style.background='rgba(245, 158, 11, 0.15)'" onmouseout="this.style.background='rgba(245, 158, 11, 0.08)'">
                                <i class="fas fa-tags"></i> View Coupons
                            </button>
                        <?php endif; ?>
                    </div>
                    <div id="globalCouponMessage" style="font-size: 13px; font-weight: 600; display: none; width: 100%; text-align: right; margin-top: 4px;"></div>
                </div>
            </div>

            <?php if (count($valid_coupons) > 0): ?>
                <!-- Glassmorphic Coupon Modal -->
                <div id="couponModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.65); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); z-index: 99999; justify-content: center; align-items: center; padding: 20px;">
                    <div style="background: rgba(15, 23, 42, 0.95); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; max-width: 500px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); overflow: hidden; display: flex; flex-direction: column;">
                        <!-- Modal Header -->
                        <div style="padding: 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); display: flex; justify-content: space-between; align-items: center;">
                            <h4 style="margin: 0; font-size: 18px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-tags" style="color: #fbbf24;"></i> Available Coupons
                            </h4>
                            <button type="button" onclick="closeCouponModal()" style="background: transparent; border: none; color: #94a3b8; cursor: pointer; font-size: 20px; line-height: 1;"><i class="fas fa-times"></i></button>
                        </div>
                        <!-- Modal Body -->
                        <div style="padding: 20px; max-height: 380px; overflow-y: auto; display: flex; flex-direction: column; gap: 12px;">
                            <?php foreach ($valid_coupons as $vc): ?>
                                <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 12px; padding: 15px; display: flex; justify-content: space-between; align-items: center; gap: 15px;">
                                    <div style="text-align: left;">
                                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                            <span style="font-family: monospace; font-size: 14px; font-weight: 700; color: #fbbf24; background: rgba(245, 158, 11, 0.1); padding: 3px 8px; border-radius: 6px; border: 1px dashed rgba(245, 158, 11, 0.3); letter-spacing: 0.5px;"><?= htmlspecialchars($vc['code']) ?></span>
                                            <span style="font-size: 11px; font-weight: 600; color: #10b981; background: rgba(16, 185, 129, 0.1); padding: 2px 6px; border-radius: 4px;">ACTIVE</span>
                                        </div>
                                        <p style="margin: 0; font-size: 13px; color: #cbd5e1; font-weight: 500;">
                                            Save <?= $vc['type'] === 'percentage' ? number_format($vc['value']).'%' : '৳'.number_format($vc['value']) ?> on targeted plans!
                                        </p>
                                    </div>
                                    <div style="display: flex; gap: 8px; flex-shrink: 0;">
                                        <!-- Copy Button -->
                                        <button type="button" onclick="copyCouponCode('<?= htmlspecialchars(addslashes($vc['code'])) ?>', this)" style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.08); color: #fff; padding: 8px 12px; border-radius: 10px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 5px;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'">
                                            <i class="far fa-copy"></i> Copy
                                        </button>
                                        <!-- Apply Button -->
                                        <button type="button" onclick="selectCoupon('<?= htmlspecialchars(addslashes($vc['code'])) ?>'); closeCouponModal();" style="background: #6366f1; border: none; color: #fff; padding: 8px 12px; border-radius: 10px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);" onmouseover="this.style.background='#4f46e5'" onmouseout="this.style.background='#6366f1'">
                                            Apply
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="package-grid">
                <?php foreach ($packages as $pkg): ?>
                    <?php
                    $duration_unit = $pkg['duration_unit'] ?? 'month';
                    $duration_value = $pkg['duration_value'] ?? 1;

                    if ($duration_unit === 'year') {
                        $yearly_price = ((float)($pkg['yearly_price'] ?? 0) > 0) ? $pkg['yearly_price'] : $pkg['price'];
                        $monthly_price = round($yearly_price / 12);
                    } elseif ($duration_unit === 'month') {
                        $monthly_price = $pkg['price'];
                        $yearly_price = ((float)($pkg['yearly_price'] ?? 0) > 0) ? $pkg['yearly_price'] : ($pkg['price'] * 12);
                    } else {
                        $monthly_price = $pkg['price'];
                        $yearly_price = ((float)($pkg['yearly_price'] ?? 0) > 0) ? $pkg['yearly_price'] : ($pkg['price'] * 12);
                    }
                    ?>
                    <div class="package-card" data-package-id="<?= $pkg['id'] ?>" data-monthly-price="<?= $monthly_price ?>" data-yearly-price="<?= $yearly_price ?>">
                        <h4 style="font-size: 17px; font-weight: 700; margin:0;"><?= htmlspecialchars($pkg['name']) ?></h4>
                        <div class="package-price">৳ <span class="price-amount"><?= number_format($monthly_price) ?></span></div>
                        <p style="color: var(--text-muted); font-size: 12px; margin:0 0 16px 0; font-weight:600;"><span class="period-label">Per Month</span></p>

                        <?php if (!empty($pkg['description'])): ?>
                            <p style="font-size: 12.5px; color: var(--text-muted); margin:0 0 20px 0; line-height: 1.4;"><?= htmlspecialchars($pkg['description']) ?></p>
                        <?php endif; ?>

                        <ul class="package-limits">
                            <li><i class="fas fa-check-circle" style="color:#10b981;"></i> <?= $pkg['max_pppoe_users'] == 0 ? 'Unlimited' : $pkg['max_pppoe_users'] ?> PPPoE Users</li>
                            <li><i class="fas fa-check-circle" style="color:#10b981;"></i> <?= $pkg['max_hotspot_users'] == 0 ? 'Unlimited' : $pkg['max_hotspot_users'] ?> Hotspot Users</li>
                            <li><i class="fas fa-check-circle" style="color:#10b981;"></i> <?= $pkg['max_resellers'] == 0 ? 'Unlimited' : $pkg['max_resellers'] ?> Resellers</li>
                            <?php if (!empty($pkg['sms_credit']) && (int)$pkg['sms_credit'] > 0): ?>
                                <li>
                                    <i class="fas fa-comment-dots" style="color:#38bdf8;"></i> <?= number_format($pkg['sms_credit']) ?> SMS Included 
                                    <span style="font-size:10px; background:rgba(56,189,248,0.15); color:#38bdf8; padding:1px 6px; border-radius:10px; margin-left:4px; font-weight:600;">Auto Payment</span>
                                </li>
                            <?php endif; ?>
                            <?php if (isset($package_features[$pkg['id']])): ?>
                                <?php foreach ($package_features[$pkg['id']] as $feat): ?>
                                    <?php if ($feat['status'] === 'hide') continue; ?>
                                    <li>
                                        <?php if ($feat['status'] === 'tick'): ?>
                                            <i class="fas fa-check-circle" style="color: #10b981;"></i>
                                        <?php else: ?>
                                            <i class="fas fa-times-circle" style="color: #ef4444;"></i>
                                        <?php endif; ?>
                                        <?= htmlspecialchars($feat['name']) ?>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>

                        <div class="purchase-actions">
                            <form action="<?= base_url('company/settings/subscription') ?>" method="POST" class="free-activate-form" data-pkg-id="<?= $pkg['id'] ?>" style="display: <?= ($monthly_price == 0) ? 'block' : 'none' ?>;">
                                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                                <input type="hidden" name="package_id" value="<?= $pkg['id'] ?>">
                                <input type="hidden" name="period" value="monthly" class="period-input">
                                <button type="submit" name="activate_free" class="buy-btn" style="width:100%; background: #10b981; border:none; cursor:pointer;">
                                    <i class="fas fa-magic"></i> Activate Free Plan
                                </button>
                            </form>

                            <div class="payment-buttons-wrapper" style="display: <?= ($monthly_price > 0) ? 'block' : 'none' ?>; margin-top: 10px;">
                                <?php if ($manual_payment_enabled && !$any_auto_enabled): ?>
                                    <a href="javascript:void(0)" onclick="showManualPayModal(<?= $pkg['id'] ?>, '<?= htmlspecialchars(addslashes($pkg['name'])) ?>', '<?= $monthly_price ?>')" class="buy-btn manual-pay-btn">
                                        <i class="fas fa-wallet"></i> Manual Pay
                                    </a>
                                <?php endif; ?>

                                <?php if ($up_enabled): ?>
                                    <a href="<?= base_url('company/automated_payment_process') ?>?type=subscription&package_id=<?= $pkg['id'] ?>&period=monthly" class="buy-btn" style="margin-top: 10px; background: #10b981;"><i class="fas fa-bolt"></i> Pay with UddoktaPay</a>
                                <?php endif; ?>

                                <?php if ($ap_enabled): ?>
                                    <a href="<?= base_url('company/automated_payment_process') ?>?type=subscription&package_id=<?= $pkg['id'] ?>&period=monthly" class="buy-btn" style="margin-top:10px; background: #ff9900;"><i class="fas fa-credit-card"></i> Pay with AamarPay</a>
                                <?php endif; ?>

                                <?php if ($ps_enabled): ?>
                                    <a href="<?= base_url('company/automated_payment_process') ?>?type=subscription&package_id=<?= $pkg['id'] ?>&gateway=paystation&period=monthly" class="buy-btn" style="margin-top:10px; background: #9333ea;"><i class="fas fa-wallet"></i> Pay with Paystation</a>
                                <?php endif; ?>

                                <?php if ($pp_enabled): ?>
                                    <a href="<?= base_url('company/automated_payment_process') ?>?type=subscription&package_id=<?= $pkg['id'] ?>&gateway=nurlabpay&period=monthly" class="buy-btn" style="margin-top:10px; background: #5f38f9;"><i class="fas fa-wallet"></i> Pay with Pipra Pay</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Payment Instructions -->
            <?php if (count($payment_gateways) > 0): ?>
                <div style="margin-top: 40px; padding-top: 24px; border-top:1px solid var(--glass-border);">
                    <h3 style="font-size: 16px; font-weight: 700; margin:0 0 16px 0; color:var(--text-main);"><i class="fas fa-wallet" style="margin-right: 8px;"></i> Official Payment Methods</h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
                        <?php foreach ($payment_gateways as $gw): ?>
                            <div class="limit-card" style="text-align:left;">
                                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
                                    <div style="width: 36px; height: 36px; background: var(--primary); border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink:0;">
                                        <i class="fas fa-money-bill-wave" style="color: white; font-size: 16px;"></i>
                                    </div>
                                    <div>
                                        <p style="font-weight: 700; font-size:13.5px; margin:0; color:var(--text-main);"><?= htmlspecialchars($gw['name']) ?></p>
                                        <p style="font-size: 11px; color: var(--text-muted); margin:0;"><?= htmlspecialchars($gw['account_type']) ?> Account</p>
                                    </div>
                                </div>
                                <p style="font-size: 16px; font-weight: 800; color: var(--primary); margin: 8px 0 0 0;"><?= htmlspecialchars($gw['account_number']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Subscription History -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin: 40px 0 16px 0;">
                <h3 style="font-size: 16px; font-weight: 700; margin: 0; color:var(--text-main);"><i class="fas fa-history" style="color: var(--primary); margin-right: 8px;"></i> Subscription History</h3>
                <button type="button" onclick="toggleSubscriptionHistory(this)" style="background: rgba(99, 102, 241, 0.1); border: 1px solid rgba(99, 102, 241, 0.25); color: #818cf8; padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(99, 102, 241, 0.15)'" onmouseout="this.style.background='rgba(99, 102, 241, 0.1)'">
                    <i class="far fa-eye"></i> Show History
                </button>
            </div>
            
            <div id="subscriptionHistoryContainer" style="display: none; overflow-x: auto; border-radius:12px; border:1px solid var(--glass-border);">
                <table style="width: 100%; border-collapse: collapse; font-size: 13.5px;">
                    <thead>
                        <tr style="background: rgba(0,0,0,0.02); color: var(--text-muted);">
                            <th style="padding: 12px 20px; text-align: left; font-weight:700;">Plan</th>
                            <th style="padding: 12px 20px; text-align: left; font-weight:700;">Price</th>
                            <th style="padding: 12px 20px; text-align: left; font-weight:700;">Period</th>
                            <th style="padding: 12px 20px; text-align: left; font-weight:700;">Status</th>
                            <th style="padding: 12px 20px; text-align: left; font-weight:700;">Transaction ID</th>
                            <th style="padding: 12px 20px; text-align: left; font-weight:700;">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subscription_history)): ?>
                            <tr>
                                <td colspan="6" style="padding: 30px; text-align: center; color: var(--text-muted);">No history found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($subscription_history as $sh): ?>
                                <tr style="border-bottom: 1px solid var(--glass-border);">
                                    <td style="padding: 12px 20px;">
                                        <div style="font-weight: 600; color:var(--text-main);"><?= htmlspecialchars($sh['plan_name']) ?></div>
                                        <div style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($sh['gateway_name'] ?? 'Manual') ?></div>
                                    </td>
                                    <td style="padding: 12px 20px; font-weight:600;">৳ <?= number_format($sh['price']) ?></td>
                                    <td style="padding: 12px 20px;">
                                        <?php if ($sh['start_date'] && $sh['end_date']): ?>
                                            <?= date('M d, Y', strtotime($sh['start_date'])) ?> - <?= date('M d, Y', strtotime($sh['end_date'])) ?>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted);">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 12px 20px;">
                                        <?php
                                        $status_class = '';
                                        $status_label = strtoupper($sh['status']);
                                        if ($sh['status'] === 'active') {
                                            $status_class = 'status-online';
                                        } elseif ($sh['status'] === 'pending') {
                                            $status_class = 'status-warning';
                                            $status_label = 'PENDING';
                                        } elseif ($sh['status'] === 'expired') {
                                            $status_class = 'status-offline';
                                        } else {
                                            $status_class = 'status-offline';
                                        }
                                        ?>
                                        <span class="status-badge <?= $status_class ?>" style="font-size: 11px;">
                                            <?= $status_label ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px 20px; font-family: monospace; font-size: 12px;">
                                        <?= htmlspecialchars($sh['transaction_id'] ?? 'N/A') ?>
                                    </td>
                                    <td style="padding: 12px 20px; color: var(--text-muted);">
                                        <?= ($sh['created_at'] ?? null) ? date('M d, Y', strtotime($sh['created_at'])) : ($sh['start_date'] ? date('M d, Y', strtotime($sh['start_date'])) : 'N/A') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Purchase Modal -->
    <div id="buyModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 id="modalTitle" style="font-size: 20px; font-weight: 700; margin:0;">Purchase Plan</h3>
                <i class="fas fa-times" style="cursor: pointer; color: var(--text-muted);" onclick="closeModal()"></i>
            </div>

            <form action="<?= base_url('company/settings/subscription') ?>" method="POST">
                <?php if (class_exists('CSRF')) echo CSRF::tokenField(); ?>
                <input type="hidden" name="package_id" id="modalPkgId">
                <input type="hidden" name="period" id="modalPeriod" value="monthly">
                <input type="hidden" name="coupon_code" id="modalCouponCode" value="">
                <div class="form-group" style="margin-bottom:16px;">
                    <label style="font-size:12px; font-weight:600;">Selected Package</label>
                    <input type="text" id="modalPkgName" class="input-field" readonly style="opacity: 0.7; border-radius:10px;">
                </div>
                <div class="form-group" style="margin-bottom:16px;">
                    <label style="font-size:12px; font-weight:600;">Amount to Pay</label>
                    <input type="text" id="modalPkgPrice" class="input-field" readonly style="opacity: 0.7; font-weight: 700; color: #10b981; border-radius:10px;">
                </div>
                <div class="form-group" style="margin-bottom:16px;">
                    <label style="font-size:12px; font-weight:600;">Payment Method Used</label>
                    <select name="gateway_id" class="input-field" required style="border-radius:10px; height:42px;">
                        <option value="">-- Select a Gateway --</option>
                        <?php foreach ($payment_gateways as $gw): ?>
                            <option value="<?= $gw['id'] ?>"><?= htmlspecialchars($gw['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="gatewayInfo" class="form-group" style="display:none; background: rgba(99, 102, 241, 0.05); padding: 15px; border-radius: 12px; border: 1px dashed rgba(99, 102, 241, 0.2); margin-bottom: 16px;">
                    <p style="margin: 0 0 6px 0; font-size: 13px; font-weight: 600;">Account Number: <span id="gatewayAccount" style="color:#6366f1; font-weight:700;"></span> <i class="far fa-copy" id="copyGatewayAccount" style="cursor:pointer; margin-left:6px;" title="Copy"></i></p>
                    <div id="gatewayBankNameRow" style="display:none; font-size:12px; color:var(--text-muted);">Bank Name: <span id="gatewayBankName" style="color:#fff;"></span></div>
                    <div id="gatewayAccountHolderRow" style="display:none; font-size:12px; color:var(--text-muted);">Account Holder: <span id="gatewayAccountHolder" style="color:#fff;"></span></div>
                    <div id="gatewayRoutingRow" style="display:none; font-size:12px; color:var(--text-muted);">Routing No: <span id="gatewayRouting" style="color:#fff;"></span> <i class="far fa-copy" id="copyGatewayRouting" style="cursor:pointer; margin-left:6px;" title="Copy"></i></div>
                    <div id="gatewaySwiftRow" style="display:none; font-size:12px; color:var(--text-muted);">Swift Code: <span id="gatewaySwift" style="color:#fff;"></span></div>
                    <p id="gatewayInstructions" style="margin: 6px 0 0 0; font-size: 12px; color: var(--text-muted); line-height: 1.4;"></p>
                    <div id="gatewayQRRow" style="display:none; margin-top:10px; text-align:center;">
                        <img id="gatewayQR" src="" style="max-width:140px; border-radius:8px; border:1px solid rgba(255,255,255,0.1);">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:16px;">
                    <label style="font-size:12px; font-weight:600;">Transaction ID (TrxID)</label>
                    <input type="text" name="transaction_id" class="input-field" placeholder="e.g. 9J87X12Z" required style="border-radius:10px;">
                </div>
                <div class="form-group" style="margin-bottom:20px;">
                    <label style="font-size:12px; font-weight:600;">Additional Notes (Optional)</label>
                    <textarea name="notes" class="input-field" rows="2" placeholder="Account phone number or payment details..." style="border-radius:10px;"></textarea>
                </div>
                <div style="font-size:12px; color:#f59e0b; background:rgba(245,158,11,0.08); border:1px solid rgba(245,158,11,0.2); padding:10px 14px; border-radius:8px; margin-bottom:16px; line-height:1.4;">
                    <i class="fas fa-info-circle"></i> <strong>Notice:</strong> Package included SMS is only available when purchased via <strong>Auto Payment</strong>. Manual payments approved by admin will not include SMS credits.
                </div>
                <div style="display: flex; gap: 12px;">
                    <button type="button" onclick="closeModal()" class="filter-btn" style="flex:1; justify-content:center;">Cancel</button>
                    <button type="submit" name="buy_package" class="buy-btn" style="flex:1; justify-content:center;">Submit Request</button>
                </div>
            </form>
        </div>
    </div>

    <!-- User Removal Wizard Modal -->
    <div id="removalWizardModal" class="modal">
        <div class="modal-content" style="max-width:600px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 id="wizardTitle" style="font-size: 18px; font-weight: 700; margin:0;">Manage Users</h3>
                <i class="fas fa-times" style="cursor: pointer; color: var(--text-muted);" onclick="closeRemovalWizard()"></i>
            </div>
            <div style="margin-bottom:15px; display:flex; gap:10px;">
                <input type="text" id="wizardSearch" class="input-field" placeholder="Search by name, username or IP..." onkeyup="fetchWizardUsers()" style="border-radius:10px; margin:0;">
                <button type="button" onclick="fetchWizardUsers()" class="filter-btn" style="padding:0 15px;"><i class="fas fa-search"></i></button>
            </div>
            <div id="wizardUserList" style="max-height:300px; overflow-y:auto; border:1px solid var(--glass-border); border-radius:12px; padding:10px; margin-bottom:20px;">
                <div style="text-align:center; padding:20px;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <button type="button" onclick="closeRemovalWizard()" class="filter-btn">Close</button>
                <button type="button" id="wizardDeleteBtn" onclick="deleteSelectedWizardUsers()" class="buy-btn" style="width:auto; padding:8px 20px; background:#ef4444;"><i class="fas fa-trash"></i> Delete Selected</button>
            </div>
        </div>
    </div>

    <script>
        const paymentGatewaysData = <?= json_encode($payment_gateways) ?>;

        function showManualPayModal(id, name, price) {
            document.getElementById('modalPkgId').value = id;
            document.getElementById('modalPkgName').value = name;
            document.getElementById('modalPkgPrice').value = '৳ ' + parseFloat(price).toLocaleString();
            document.getElementById('modalPeriod').value = window.currentPeriod;
            document.getElementById('modalCouponCode').value = window.activeCoupon;
            document.getElementById('buyModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('buyModal').style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', function() {
            var gatewaySelect = document.querySelector('select[name="gateway_id"]');
            if (gatewaySelect) {
                gatewaySelect.addEventListener('change', function() {
                    var selectedId = this.value;
                    var gatewayInfoDiv = document.getElementById('gatewayInfo');
                    
                    if (selectedId) {
                        var selectedGateway = null;
                        for (var i = 0; i < paymentGatewaysData.length; i++) {
                            if (paymentGatewaysData[i].id == selectedId) {
                                selectedGateway = paymentGatewaysData[i];
                                break;
                            }
                        }

                        if (selectedGateway) {
                            document.getElementById('gatewayAccount').textContent = selectedGateway.account_number || '';
                            document.getElementById('gatewayInstructions').textContent = selectedGateway.instructions || '';
                            document.getElementById('gatewayBankName').textContent = selectedGateway.bank_name || '';
                            document.getElementById('gatewayAccountHolder').textContent = selectedGateway.account_holder_name || '';
                            document.getElementById('gatewayRouting').textContent = selectedGateway.routing_number || '';
                            document.getElementById('gatewaySwift').textContent = selectedGateway.swift_code || '';

                            gatewayInfoDiv.style.display = 'block';

                            if (selectedGateway.account_type === 'Bank') {
                                document.getElementById('gatewayBankNameRow').style.display = 'block';
                                document.getElementById('gatewayAccountHolderRow').style.display = 'block';
                                document.getElementById('gatewayRoutingRow').style.display = 'flex';
                                document.getElementById('gatewaySwiftRow').style.display = 'block';
                            } else {
                                document.getElementById('gatewayBankNameRow').style.display = 'none';
                                document.getElementById('gatewayAccountHolderRow').style.display = 'none';
                                document.getElementById('gatewayRoutingRow').style.display = 'none';
                                document.getElementById('gatewaySwiftRow').style.display = 'none';
                            }

                            // QR Code
                            var gatewayQRRow = document.getElementById('gatewayQRRow');
                            if (selectedGateway.qr_code && selectedGateway.qr_code.trim() !== '') {
                                document.getElementById('gatewayQR').src = '<?= base_url() ?>' + selectedGateway.qr_code;
                                gatewayQRRow.style.display = 'block';
                            } else {
                                gatewayQRRow.style.display = 'none';
                            }
                        }
                    } else {
                        gatewayInfoDiv.style.display = 'none';
                    }
                });
            }

            // Copy buttons initialization
            var copyAccBtn = document.getElementById('copyGatewayAccount');
            if (copyAccBtn) {
                copyAccBtn.addEventListener('click', function() {
                    var val = document.getElementById('gatewayAccount').textContent;
                    navigator.clipboard.writeText(val).then(function() {
                        alert('Copied!');
                    });
                });
            }

            var copyRoutBtn = document.getElementById('copyGatewayRouting');
            if (copyRoutBtn) {
                copyRoutBtn.addEventListener('click', function() {
                    var val = document.getElementById('gatewayRouting').textContent;
                    navigator.clipboard.writeText(val).then(function() {
                        alert('Copied!');
                    });
                });
            }
        });

        // --- User Removal Wizard JS ---
        let wizardType = 'hotspot';
        function openRemovalWizard(type) {
            wizardType = type;
            document.getElementById('wizardTitle').innerText = 'Manage ' + type.toUpperCase() + ' Users';
            document.getElementById('removalWizardModal').style.display = 'block';
            fetchWizardUsers();
        }

        function closeRemovalWizard() {
            document.getElementById('removalWizardModal').style.display = 'none';
        }

        async function fetchWizardUsers() {
            const listDiv = document.getElementById('wizardUserList');
            const search = document.getElementById('wizardSearch').value;
            listDiv.innerHTML = '<div style="text-align:center; padding:20px;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
            
            try {
                const response = await fetch(`<?= base_url('api/get_users_for_removal') ?>?type=${wizardType}&search=${encodeURIComponent(search)}`);
                const result = await response.json();
                
                if (result.success) {
                    if (result.users.length === 0) {
                        listDiv.innerHTML = '<div style="text-align:center; padding:20px; color:var(--text-muted);">No users found.</div>';
                        return;
                    }
                    
                    let html = '<table style="width:100%; font-size:13px; border-collapse: collapse;">';
                    html += '<tr style="border-bottom:1px solid var(--glass-border); text-align:left;"><th style="padding:10px;"><input type="checkbox" onclick="toggleWizardSelectAll(this)"></th><th style="padding:10px;">Username</th><th style="padding:10px;">Name</th></tr>';
                    result.users.forEach(u => {
                        html += `<tr style="border-bottom:1px solid rgba(255,255,255,0.05);">
                                    <td style="padding:10px;"><input type="checkbox" name="wizard_users[]" value="${u.id}" class="wizard-check"></td>
                                    <td style="padding:10px; font-weight:600;">${u.username}</td>
                                    <td style="padding:10px; color:var(--text-muted);">${u.fullname || '-'}</td>
                                 </tr>`;
                    });
                    html += '</table>';
                    listDiv.innerHTML = html;
                } else {
                    listDiv.innerHTML = '<div style="color:#ef4444; padding:20px;">' + (result.message || 'Error loading users.') + '</div>';
                }
            } catch (e) {
                listDiv.innerHTML = '<div style="color:#ef4444; padding:20px;">Error: ' + e.message + '</div>';
            }
        }

        function toggleWizardSelectAll(master) {
            document.querySelectorAll('.wizard-check').forEach(cb => cb.checked = master.checked);
        }

        async function deleteSelectedWizardUsers() {
            const checkboxes = document.querySelectorAll('.wizard-check:checked');
            if (checkboxes.length === 0) {
                alert('Please select at least one user.');
                return;
            }
            
            if (!confirm(`Are you sure you want to delete ${checkboxes.length} users? This will also remove them from MikroTik if synced.`)) return;
            
            const ids = Array.from(checkboxes).map(cb => cb.value);
            const btn = document.getElementById('wizardDeleteBtn');
            const originalText = btn.innerHTML;
            
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
            
            try {
                const response = await fetch('<?= base_url('api/delete_users_ajax') ?>', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({user_ids: ids})
                });
                const result = await response.json();
                if (result.success) {
                    alert(result.message);
                    fetchWizardUsers();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (e) {
                alert('Request failed');
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }
        <?php if (isset($_GET['pay_status'])): ?>
        if (window.history.replaceState) {
            const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
            window.history.replaceState({path: cleanUrl}, '', cleanUrl);
        }
        <?php endif; ?>
    </script>
</body>
</html>