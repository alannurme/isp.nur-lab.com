<?php
// customer/update_profile.php — 1:1 Migrated to CodeIgniter 4
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$redirect_settings = function_exists('base_url') ? base_url('customer/settings') : 'settings.php';
$redirect_login = function_exists('base_url') ? base_url('login') : '../index.php';

if (!isset($_SESSION['user_logged_in']) || $_SESSION['role'] !== 'customer') {
    header("Location: " . $redirect_login);
    exit;
}

$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists($project_root . 'backup/includes/db.php')) {
        if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
    }
}
if (file_exists($project_root . 'includes/csrf.php')) require_once $project_root . 'includes/csrf.php';
elseif (file_exists($project_root . 'backup/includes/csrf.php')) require_once $project_root . 'backup/includes/csrf.php';

if (class_exists('CSRF') && method_exists('CSRF', 'verifyPost')) {
    CSRF::verifyPost();
}

if (file_exists($project_root . 'includes/routeros_api.class.php')) require_once $project_root . 'includes/routeros_api.class.php';
elseif (file_exists($project_root . 'backup/includes/routeros_api.class.php')) require_once $project_root . 'backup/includes/routeros_api.class.php';

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$company_id = $_SESSION['company_id'];
$username = $_SESSION['username'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . $redirect_settings);
    exit;
}

$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$address = trim($_POST['address'] ?? '');
$new_pass = $_POST['new_password'] ?? '';
$conf_pass = $_POST['confirm_password'] ?? '';
$mac_address = trim($_POST['mac_address'] ?? '');

// Basic Validation
if (empty($fullname) || empty($email)) {
    $_SESSION['error'] = "Full Name and Email are required.";
    header("Location: " . $redirect_settings);
    exit;
}

if (!empty($new_pass) && $new_pass !== $conf_pass) {
    $_SESSION['error'] = "Passwords do not match!";
    header("Location: " . $redirect_settings);
    exit;
}

if (!empty($mac_address)) {
    $mac_address = strtoupper(str_replace('-', ':', $mac_address));
    if (!preg_match('/^([0-9A-F]{2}[:]){5}([0-9A-F]{2})$/', $mac_address)) {
        $_SESSION['error'] = "Invalid MAC Address format. Example: AA:BB:CC:DD:EE:FF";
        header("Location: " . $redirect_settings);
        exit;
    }
}

// Fetch current user details
$current_user = $db->fetchOne("SELECT username, connection_type, mac_address, router_id FROM users WHERE id = ?", [$user_id]);
$type = $current_user['connection_type'] ?? 'hotspot';
$old_mac = $current_user['mac_address'] ?? '';

// 1. Update MikroTik if password or MAC address is changed
$router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
if ($router && class_exists('RouterosAPI')) {
    $API = new RouterosAPI();
    if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
        if (!empty($new_pass) || $mac_address !== $old_mac) {
            if ($type === 'pppoe') {
                $ppp_secret = $API->comm("/ppp/secret/print", ["?name" => $username]);
                if (isset($ppp_secret[0])) {
                    $up_params = [".id" => $ppp_secret[0]['.id']];
                    if (!empty($new_pass)) {
                        $up_params["password"] = $new_pass;
                    }
                    if ($mac_address !== $old_mac) {
                        if (empty($mac_address)) {
                            $API->comm("/ppp/secret/unset", [".id" => $ppp_secret[0]['.id'], "value-name" => "caller-id"]);
                        } else {
                            $up_params["caller-id"] = $mac_address;
                        }
                    }
                    $API->comm("/ppp/secret/set", $up_params);
                    
                    $active = $API->comm("/ppp/active/print", ["?name" => $username]);
                    if (isset($active[0])) {
                        $API->comm("/ppp/active/remove", [".id" => $active[0]['.id']]);
                    }
                }
            } else {
                $hs_user = $API->comm("/ip/hotspot/user/print", ["?name" => $username]);
                if (isset($hs_user[0])) {
                    $up_params = [".id" => $hs_user[0]['.id']];
                    if (!empty($new_pass)) {
                        $up_params["password"] = $new_pass;
                    }
                    if ($mac_address !== $old_mac) {
                        if (empty($mac_address)) {
                            $API->comm("/ip/hotspot/user/unset", [".id" => $hs_user[0]['.id'], "value-name" => "mac-address"]);
                        } else {
                            $up_params["mac-address"] = $mac_address;
                        }
                    }
                    $API->comm("/ip/hotspot/user/set", $up_params);

                    $active = $API->comm("/ip/hotspot/active/print", ["?user" => $username]);
                    if (isset($active[0])) {
                        $API->comm("/ip/hotspot/active/remove", [".id" => $active[0]['.id']]);
                    }
                }
            }
        }
        $API->disconnect();
    }
}

// 2. Update Local DB
$update_sql = "UPDATE users SET fullname = ?, email = ?, address = ?, mac_address = ? ";
$params = [$fullname, $email, $address, $mac_address];

if (!empty($new_pass)) {
    $update_sql .= ", password = ?, password_raw = ? ";
    $params[] = password_hash($new_pass, PASSWORD_DEFAULT);
    $params[] = $new_pass;
}

$update_sql .= "WHERE id = ? AND company_id = ?";
$params[] = $user_id;
$params[] = $company_id;

$db->exec($update_sql, $params);

// 3. Handle KYC Upload (Optional)
if (isset($_POST['kyc_action']) && $_POST['kyc_action'] === 'upload') {
    $customer = $db->fetchOne("SELECT kyc_status, nid_front, nid_back FROM users WHERE id = ?", [$user_id]);
    
    if ($customer && ($customer['kyc_status'] === 'approved' || $customer['kyc_status'] === 'pending')) {
        $_SESSION['error'] = "KYC documents are locked and cannot be updated.";
        header("Location: " . $redirect_settings);
        exit;
    }

    $update_fields = ["kyc_status = 'pending'"];
    $update_params = [];
    
    $upload_dir = $project_root . 'assets/uploads/kyc/company_' . $company_id . '/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    
    $uploaded = false;
    foreach (['nid_front'] as $field) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
            $size = $_FILES[$field]['size'];
            $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
            
            if (!in_array($ext, $allowed)) {
                $_SESSION['error'] = "Invalid file type. Only PDF and Images allowed.";
                header("Location: " . $redirect_settings);
                exit;
            }
            if ($size > 1024 * 1024) {
                $_SESSION['error'] = "File too large. Maximum size is 1MB.";
                header("Location: " . $redirect_settings);
                exit;
            }

            $new_name = 'kyc_' . $user_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES[$field]['tmp_name'], $upload_dir . $new_name)) {
                $update_fields[] = "$field = ?";
                $update_params[] = 'assets/uploads/kyc/company_' . $company_id . '/' . $new_name;
                
                if (!empty($customer[$field]) && file_exists($project_root . $customer[$field])) {
                    @unlink($project_root . $customer[$field]);
                }
                $uploaded = true;
            }
        }
    }

    if ($uploaded) {
        $update_params[] = $user_id;
        $db->exec("UPDATE users SET " . implode(", ", $update_fields) . " WHERE id = ?", $update_params);
        $_SESSION['success'] = "KYC documents submitted successfully for verification!";
    }
}

if (!isset($_SESSION['success'])) {
    $_SESSION['success'] = "Profile updated successfully!";
}
header("Location: " . $redirect_settings);
exit;
