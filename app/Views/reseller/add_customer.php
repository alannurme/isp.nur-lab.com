<?php
// reseller/add_customer.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Register Customer";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/header.php')) {
    require_once(APPPATH . 'Views/reseller/header.php');
}

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'includes/sms_helper.php')) {
    require_once $project_root . 'includes/sms_helper.php';
} elseif (file_exists($project_root . 'backup/includes/sms_helper.php')) {
    require_once $project_root . 'backup/includes/sms_helper.php';
}

$active_page = 'add_customer';

if (!$mikrotik_connected) {
    // MikroTik down warning handle
}

$routers = $db_sq->fetchAll("SELECT * FROM routers WHERE company_id = ?", [$company_id]);

if (isset($_POST['save'])) {
    $c_username  = $_POST['name'] ?? '';
    $c_password  = $_POST['password'] ?? '';
    $c_fullname  = $_POST['fullname'] ?? '';
    $c_address   = $_POST['address'] ?? '';
    $c_email     = $_POST['email'] ?? '';
    $c_phone     = $_POST['phone'] ?? '';
    $c_conn_type = $_POST['connection_type'] ?? 'hotspot';
    $c_router_id = $router['id'] ?? null;

    if (!$c_router_id) {
        echo "<script>alert('Error: No active router found. Please contact admin.'); window.history.back();</script>";
        exit;
    }

    // Check Subscription Limits
    $active_sub = $db_sq->fetchOne("SELECT * FROM subscriptions WHERE company_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1", [$company_id]);
    if (!$active_sub) {
        echo "<script>alert('Error: No active subscription found for this company. Cannot add customers.'); window.history.back();</script>";
        exit;
    }

    // 1. Check Total Users Limit
    $total_limit = $active_sub['max_users'];
    $total_count_row = $db_sq->fetchOne("SELECT count(*) as count FROM users WHERE company_id = ? AND role = 'customer'", [$company_id]);
    $total_count = $total_count_row['count'] ?? 0;

    if ($total_limit > 0 && $total_count >= $total_limit) {
        echo "<script>alert('Error: Total User Limit reached! Your company plan allows only $total_limit total customers.'); window.history.back();</script>";
        exit;
    }

    // 2. Check Type Specific Limit
    $type_limit = ($c_conn_type === 'pppoe') ? $active_sub['max_pppoe_users'] : $active_sub['max_hotspot_users'];
    $type_count_row = $db_sq->fetchOne("SELECT count(*) as count FROM users WHERE company_id = ? AND role = 'customer' AND connection_type = ?", [$company_id, $c_conn_type]);
    $type_count = $type_count_row['count'] ?? 0;

    if ($type_limit > 0 && $type_count >= $type_limit) {
        echo "<script>alert('Error: " . strtoupper($c_conn_type) . " Limit reached! Your company plan allows only $type_limit " . strtoupper($c_conn_type) . " users.'); window.history.back();</script>";
        exit;
    }

    // SaaS DB Sync Check
    $dup = $db_sq->fetchOne("SELECT id FROM users WHERE username = ?", [$c_username]);
    if ($dup) {
        echo "<script>alert('Error: Username already exists!'); window.history.back();</script>";
        exit;
    }

    $mt_success = false;
    $mt_error_msg = "";
    if ($c_router_id && isset($API) && $API) {
        $router_info = $db_sq->fetchOne("SELECT * FROM routers WHERE id = ?", [$c_router_id]);
        if ($router_info) {
            $API->port = !empty($router_info['port']) ? $router_info['port'] : 8728;
            if ($API->connect($router_info['ip_address'], $router_info['username'], $router_info['password'])) {
                $comment = "creator:" . $user . "|up-reseller";
                if ($c_conn_type === 'hotspot') {
                    $response = $API->comm("/ip/hotspot/user/add", [
                        "name" => $c_username,
                        "password" => $c_password,
                        "profile" => "default",
                        "disabled" => "yes",
                        "comment" => $comment
                    ]);
                } else {
                    $response = $API->comm("/ppp/secret/add", [
                        "name" => $c_username,
                        "password" => $c_password,
                        "service" => "pppoe",
                        "profile" => "default",
                        "disabled" => "yes",
                        "comment" => $comment
                    ]);
                }

                if (isset($response['!trap'])) {
                    $mt_error_msg = $response['!trap'][0]['message'] ?? "Unknown MikroTik Error";
                } else {
                    $mt_success = true;
                }

                $API->disconnect();
            } else {
                $mt_error_msg = "Could not connect to router.";
            }
        }
    }

    $password_hash = password_hash($c_password, PASSWORD_DEFAULT);
    $created_by = "Reseller: " . ($user ?? 'Unknown');
    $sync_required = $mt_success ? 0 : 1;
    $db_sq->exec(
        "INSERT INTO users (company_id, reseller_id, role, username, password, password_raw, fullname, email, phone, address, status, connection_type, router_id, created_by, sync_required, last_sync_error) VALUES (?, ?, 'customer', ?, ?, ?, ?, ?, ?, ?, 'inactive', ?, ?, ?, ?, ?)",
        [$company_id, $user_id, $c_username, $password_hash, $c_password, $c_fullname, $c_email, $c_phone, $c_address, $c_conn_type, $c_router_id, $created_by, $sync_required, $mt_success ? NULL : $mt_error_msg]
    );

    $new_user_id = $db_sq->lastInsertId();
    if (class_exists('SMSHelper')) {
        try {
            SMSHelper::sendWelcomeSMS($new_user_id);
        } catch (Exception $sms_e) {
            error_log("Failed to send welcome SMS: " . $sms_e->getMessage());
        }
    }

    if ($mt_success) {
        $msg = "Customer registered successfully and synced to MikroTik!";
    } else {
        $msg = "Customer added to local database, but MikroTik sync failed: " . $mt_error_msg;
    }

    $redirect_url = function_exists('base_url') ? base_url('reseller/manage_customers') : 'manage_customers.php';
    echo "<script>alert('" . addslashes($msg) . "'); window.location='" . $redirect_url . "';</script>";
    exit;
}

if (file_exists(__DIR__ . '/layout-header.php')) {
    include('layout-header.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-header.php')) {
    include(APPPATH . 'Views/reseller/layout-header.php');
}
?>

<div class="page-header">
    <h1 class="page-title">Register Customer 👤</h1>
    <p class="page-subtitle">Create a new hotspot account to be recharged later</p>
</div>

<div class="data-card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header">
        <h3 class="card-title">Account Information</h3>
    </div>
    <div class="card-body" style="padding: 24px;">
        <form action="<?= function_exists('base_url') ? base_url('reseller/add_customer') : 'add_customer.php' ?>" method="post" autocomplete="off">
            <div style="margin-bottom: 20px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">Full
                    Name</label>
                <input type="text" name="fullname"
                    style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg); color: var(--text-primary);"
                    placeholder="John Doe" required>
            </div>

            <div style="margin-bottom: 20px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">Address
                    / Notes</label>
                <input type="text" name="address"
                    style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg); color: var(--text-primary);"
                    placeholder="House 12, Road 5, Dhaka">
            </div>

            <div style="margin-bottom: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div>
                    <label
                        style="display: block; font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">Email</label>
                    <input type="email" name="email"
                        style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg); color: var(--text-primary);"
                        placeholder="email@example.com">
                </div>
                <div>
                    <label
                        style="display: block; font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">Phone</label>
                    <input type="text" name="phone"
                        style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg); color: var(--text-primary);"
                        placeholder="017XXX">
                </div>
            </div>

            <div style="margin-bottom: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div>
                    <label
                        style="display: block; font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">Login
                        ID (Username)</label>
                    <input type="text" name="name"
                        style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg); color: var(--text-primary);"
                        placeholder="e.g. user01" required>
                </div>
                <div>
                    <label
                        style="display: block; font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">Login
                        Password</label>
                    <input type="text" name="password"
                        style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg); color: var(--text-primary);"
                        placeholder="1234" required>
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase;">Connection Type</label>
                <select name="connection_type"
                    style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg); color: var(--text-primary); cursor: pointer;">
                    <option value="hotspot" style="background: #1e293b; color: #ffffff;">Hotspot</option>
                    <option value="pppoe" style="background: #1e293b; color: #ffffff;">PPPoE</option>
                </select>
            </div>

            <div
                style="padding: 16px; background: rgba(245, 158, 11, 0.05); border: 1px solid rgba(245, 158, 11, 0.2); border-radius: 12px; margin-bottom: 24px;">
                <div style="display: flex; gap: 12px; align-items: flex-start;">
                    <i class="fa fa-info-circle" style="color: #f59e0b; font-size: 18px; margin-top: 2px;"></i>
                    <p style="margin: 0; font-size: 13px; color: var(--text-muted); line-height: 1.5;">
                        <strong style="color: var(--text-primary);">Account Activation:</strong> The customer will be
                        created in a <b>disabled</b> state. They must be recharged with a voucher to gain access.
                    </p>
                </div>
            </div>

            <div style="display: flex; gap: 12px;">
                <a href="<?= function_exists('base_url') ? base_url('reseller/dashboard') : 'dashboard.php' ?>"
                    style="flex: 1; text-align: center; padding: 14px; border-radius: 12px; border: 1px solid var(--border-color); color: var(--text-primary); text-decoration: none; font-weight: 700; transition: all 0.2s;">CANCEL</a>
                <button type="submit" name="save"
                    style="flex: 2; padding: 14px; background: var(--accent-primary); color: white; border: none; border-radius: 12px; font-weight: 700; font-size: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.2s;">
                    REGISTER CUSTOMER <i class="fa fa-check-circle"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<?php 
if (file_exists(__DIR__ . '/layout-footer.php')) {
    include('layout-footer.php');
} elseif (file_exists(APPPATH . 'Views/reseller/layout-footer.php')) {
    include(APPPATH . 'Views/reseller/layout-footer.php');
}
?>
