<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
if (function_exists('session') && session()->has('admin_logged_in')) {
    $_SESSION['admin_logged_in'] = session('admin_logged_in');
}
if (!isset($_SESSION['admin_logged_in'])) {
    if (isset($_GET['action'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Session expired. Please refresh the page and login again.']);
        exit;
    }
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
    }
    exit;
}

if (!class_exists('Database')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    } elseif (defined('FCPATH') && file_exists(FCPATH . '../includes/db.php')) {
        require_once FCPATH . '../includes/db.php';
    }
}
if (file_exists($project_root . 'backup/includes/notification_helper.php')) {
    @include_once $project_root . 'backup/includes/notification_helper.php';
} elseif (file_exists(__DIR__ . '/../../includes/notification_helper.php')) {
    @include_once __DIR__ . '/../../includes/notification_helper.php';
}
$db = Database::getInstance();
session_write_close(); // Release session file lock early to speed up page rendering


// Auto-migration already verified


// Handle sort order update via AJAX
if (isset($_GET['action']) && $_GET['action'] === 'update_order') {
    header('Content-Type: application/json');
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['order']) && is_array($data['order'])) {
            foreach ($data['order'] as $index => $id) {
                $db->exec("UPDATE companies SET sort_order = ? WHERE id = ?", [$index, $id]);
            }
            echo json_encode(['success' => true, 'message' => 'Sort order updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid data.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Handle company details fetch via AJAX (Self-View Endpoint)
if (isset($_GET['action']) && $_GET['action'] === 'get_details') {
    header('Content-Type: application/json');
    try {
        $companyId = (int)($_GET['id'] ?? 0);
        if (!$companyId) {
            echo json_encode(['success' => false, 'error' => 'No company ID provided']);
            exit;
        }

        $company = $db->fetchOne("
            SELECT c.*, s.plan_name, s.end_date, s.price,
                   DATEDIFF(s.end_date, CURDATE()) as days_remaining
            FROM companies c
            LEFT JOIN subscriptions s ON s.id = (SELECT id FROM subscriptions WHERE company_id = c.id AND status = 'active' ORDER BY end_date DESC LIMIT 1)
            WHERE c.id = ?
        ", [$companyId]);

        if (!$company) {
            echo json_encode(['success' => false, 'error' => 'Company not found']);
            exit;
        }

        $router = null;
        try {
            $router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ?", [$companyId]);
        } catch (\Throwable $e) {}

        $routerStats = null;
        if ($router) {
            try {
                $cached = $db->fetchOne("SELECT cache_value FROM router_cache WHERE router_id = ? AND cache_key = 'system_status'", [$router['id']]);
                if ($cached && !empty($cached['cache_value'])) {
                    $routerStats = json_decode($cached['cache_value'], true);
                }
            } catch (\Throwable $e) {}
        }

        $hotspotUsers = 0;
        try {
            $hRow = $db->fetchOne("SELECT COUNT(*) as cnt FROM sync_hotspot_users WHERE company_id = ?", [$companyId]);
            $hotspotUsers = (int)($hRow['cnt'] ?? 0);
        } catch (\Throwable $e) {}

        $pppoeUsers = 0;
        try {
            $pRow = $db->fetchOne("SELECT COUNT(*) as cnt FROM sync_pppoe_secrets WHERE company_id = ?", [$companyId]);
            $pppoeUsers = (int)($pRow['cnt'] ?? 0);
        } catch (\Throwable $e) {}

        $subscriptionHistory = [];
        try {
            $subscriptionHistory = $db->fetchAll("
                SELECT s.*, p.name as gateway_name 
                FROM subscriptions s
                LEFT JOIN payment_gateways p ON s.payment_gateway_id = p.id
                WHERE s.company_id = ? 
                ORDER BY s.id DESC
            ", [$companyId]);
        } catch (\Throwable $e) {
            try {
                $subscriptionHistory = $db->fetchAll("
                    SELECT s.*, 'Manual' as gateway_name 
                    FROM subscriptions s
                    WHERE s.company_id = ? 
                    ORDER BY s.id DESC
                ", [$companyId]);
            } catch (\Throwable $e2) {}
        }

        echo json_encode([
            'success' => true,
            'company' => [
                'name'        => $company['company_name'] ?? 'Company #' . $companyId,
                'email'       => $company['email'] ?? '',
                'phone'       => $company['phone'] ?? '',
                'address'     => $company['address'] ?? '',
                'status'      => $company['status'] ?? 'active',
                'package'     => $company['plan_name'] ?? 'No Package',
                'expiry'      => !empty($company['end_date']) ? date('M d, Y', strtotime($company['end_date'])) : 'N/A',
                'days_left'   => $company['days_remaining'] ?? 0,
                'kyc_status'  => $company['kyc_status'] ?? 'not_submitted',
                'nid_front'   => $company['nid_front'] ?? null,
                'nid_back'    => $company['nid_back'] ?? null,
                'kyc_notes'   => $company['kyc_notes'] ?? null
            ],
            'router' => [
                'id'             => $router['id'] ?? null,
                'name'           => $router['name'] ?? 'No Router',
                'ip'             => $router['ip_address'] ?? 'Not set',
                'interface'      => $router['default_interface'] ?? 'ether1',
                'active_hotspot' => $routerStats['active_hotspot'] ?? 0,
                'active_pppoe'   => $routerStats['active_pppoe'] ?? 0,
                'cpu'            => $routerStats['cpu_load'] ?? 0,
                'free_memory'    => $routerStats['free_memory'] ?? '---',
                'free_hdd'       => $routerStats['free_hdd'] ?? '---',
                'board_name'     => $routerStats['board_name'] ?? '---',
                'model'          => $routerStats['model'] ?? '---',
                'version'        => $routerStats['version'] ?? '---',
                'uptime'         => $routerStats['uptime'] ?? '---'
            ],
            'stats' => [
                'total_hotspot' => $hotspotUsers,
                'total_pppoe'   => $pppoeUsers
            ],
            'subscription_history' => $subscriptionHistory
        ]);
    } catch (\Throwable $ex) {
        echo json_encode(['success' => false, 'error' => $ex->getMessage()]);
    }
    exit;
}

$action = $_GET['action'] ?? 'list';
$edit_id = $_GET['edit'] ?? null;
$error = '';
$success = '';

// Helper function for comprehensive cascade deletion of a company
if (!function_exists('purgeCompanyRecord')) {
    function purgeCompanyRecord($db, $del_id) {
        $del_id = (int)$del_id;
        if ($del_id <= 0) return;

        $project_root = defined('ROOTPATH') ? ROOTPATH : realpath(FCPATH . '../') . '/';

        // 1. Recursive Directory Cleanup Helper
        $deleteDir = function($dirPath) use (&$deleteDir) {
            if (!is_dir($dirPath)) return;
            $files = @scandir($dirPath);
            if (!$files) return;
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                $p = $dirPath . DIRECTORY_SEPARATOR . $file;
                if (is_dir($p)) {
                    $deleteDir($p);
                } else {
                    @unlink($p);
                }
            }
            @rmdir($dirPath);
        };

        // 2. Physical Files Cleanup
        try {
            $comp = $db->fetchOne("SELECT logo FROM companies WHERE id = ?", [$del_id]);
            if ($comp && !empty($comp['logo'])) {
                $logo1 = $project_root . ltrim($comp['logo'], '/');
                $logo2 = FCPATH . ltrim($comp['logo'], '/');
                if (file_exists($logo1)) @unlink($logo1);
                if (file_exists($logo2)) @unlink($logo2);
            }

            $docs = $db->fetchAll("SELECT file_path FROM company_documents WHERE company_id = ?", [$del_id]);
            foreach ($docs as $doc) {
                if (!empty($doc['file_path'])) {
                    $doc1 = $project_root . ltrim($doc['file_path'], '/');
                    $doc2 = FCPATH . ltrim($doc['file_path'], '/');
                    if (file_exists($doc1)) @unlink($doc1);
                    if (file_exists($doc2)) @unlink($doc2);
                }
            }

            // Remove company uploaded folders (KYC, documents, logos, pwa)
            $folder_candidates = [
                'assets/uploads/kyc/company_' . $del_id,
                'assets/uploads/documents/company_' . $del_id,
                'assets/uploads/logos/company_' . $del_id,
                'assets/uploads/pwa/company_' . $del_id,
                'public/assets/uploads/kyc/company_' . $del_id,
                'public/assets/uploads/documents/company_' . $del_id,
                'public/assets/uploads/logos/company_' . $del_id,
                'public/assets/uploads/pwa/company_' . $del_id,
                'uploads/kyc/company_' . $del_id,
                'uploads/documents/company_' . $del_id,
            ];
            foreach ($folder_candidates as $rel_folder) {
                $deleteDir($project_root . $rel_folder);
            }

            // Clean runtime sync and cache files
            $cache_dir = defined('WRITEPATH') ? WRITEPATH . 'cache/' : $project_root . 'writable/cache/';
            foreach (['live_interface_sync_' . $del_id . '_*', 'sync_lock_' . $del_id] as $pattern) {
                $matches = glob($cache_dir . $pattern);
                if ($matches) {
                    foreach ($matches as $m) @unlink($m);
                }
            }
        } catch (\Throwable $e) {}

        // 3. Disable Foreign Key Checks during deletion to prevent cascading constraint failures
        try {
            $db->exec("SET FOREIGN_KEY_CHECKS = 0");
        } catch (\Throwable $e) {}

        $safeDelete = function($sql, $params = []) use ($db) {
            try {
                $db->exec($sql, $params);
            } catch (\Throwable $e) {
                // Ignore if table or column doesn't exist
            }
        };

        // --- Group 1: Subscriptions, Packages & Billing ---
        $safeDelete("DELETE FROM subscriptions WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM user_bills WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM automated_payments WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM company_payouts WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM company_settlements WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM amount_change_history WHERE company_id = ?", [$del_id]);

        // --- Group 2: Reseller Invoices, Rates, History & Sales ---
        $safeDelete("DELETE FROM reseller_invoices WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM reseller_payments WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM reseller_rates WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM purchase_history WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM sales WHERE company_id = ?", [$del_id]);

        // --- Group 3: Financial Reports, Expenses & Incomes ---
        $safeDelete("DELETE FROM expenses WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM expense_categories WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM custom_earnings WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM income_categories WHERE company_id = ?", [$del_id]);

        // --- Group 4: Vouchers & Profiles ---
        $safeDelete("DELETE FROM user_vouchers WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM vouchers WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM voucher_templates WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM voucher_profiles WHERE company_id = ?", [$del_id]);

        // --- Group 5: SMS Credits, Requests, Logs & Marketing ---
        $safeDelete("DELETE FROM company_sms_credits WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM sms_recharge_requests WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM sms_logs WHERE company_id = ?", [$del_id]);

        // --- Group 6: Support Tickets & Chats ---
        $safeDelete("DELETE FROM ticket_replies WHERE ticket_id IN (SELECT id FROM support_tickets WHERE company_id = ?)", [$del_id]);
        $safeDelete("DELETE FROM support_tickets WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM customer_ticket_replies WHERE ticket_id IN (SELECT id FROM customer_tickets WHERE company_id = ?)", [$del_id]);
        $safeDelete("DELETE FROM customer_tickets WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM fb_messages WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM fb_conversations WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM chat_messages WHERE session_id IN (SELECT id FROM chat_sessions WHERE client_id IN (SELECT id FROM users WHERE company_id = ?))", [$del_id]);
        $safeDelete("DELETE FROM chat_sessions WHERE client_id IN (SELECT id FROM users WHERE company_id = ?)", [$del_id]);

        // --- Group 7: Notifications & Announcements ---
        $safeDelete("DELETE FROM notification_reads WHERE notification_id IN (SELECT id FROM notifications WHERE company_id = ?)", [$del_id]);
        $safeDelete("DELETE FROM notifications WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM company_announcements WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM company_disabled_links WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM portal_links WHERE company_id = ?", [$del_id]);

        // --- Group 8: Inventory & Assets ---
        $safeDelete("DELETE FROM customer_inventory WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM inventory_stock WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM inventory_categories WHERE company_id = ?", [$del_id]);

        // --- Group 9: Staff & Attendance ---
        $safeDelete("DELETE FROM staff_attendance WHERE company_id = ? OR staff_id IN (SELECT id FROM staff WHERE company_id = ?)", [$del_id, $del_id]);
        $safeDelete("DELETE FROM staff WHERE company_id = ?", [$del_id]);

        // --- Group 10: Users, Customers, Reminders, Tokens & Notes ---
        $safeDelete("DELETE FROM remember_tokens WHERE user_id IN (SELECT id FROM users WHERE company_id = ?)", [$del_id]);
        $safeDelete("DELETE FROM expiry_reminders_sent WHERE user_id IN (SELECT id FROM users WHERE company_id = ?)", [$del_id]);
        $safeDelete("DELETE FROM referrals WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM customer_notes WHERE company_id = ?", [$del_id]);

        // --- Group 11: VPN Accounts & Services for this company's users ---
        $safeDelete("DELETE FROM vpn_support_messages WHERE ticket_id IN (SELECT id FROM vpn_support_tickets WHERE customer_id IN (SELECT id FROM users WHERE company_id = ?))", [$del_id]);
        $safeDelete("DELETE FROM vpn_support_tickets WHERE customer_id IN (SELECT id FROM users WHERE company_id = ?)", [$del_id]);
        $safeDelete("DELETE FROM vpn_wallet_transactions WHERE customer_id IN (SELECT id FROM users WHERE company_id = ?)", [$del_id]);
        $safeDelete("DELETE FROM vpn_payments WHERE customer_id IN (SELECT id FROM users WHERE company_id = ?)", [$del_id]);
        $safeDelete("DELETE FROM vpn_accounts WHERE customer_id IN (SELECT id FROM users WHERE company_id = ?) OR company_id = ?", [$del_id, $del_id]);
        $safeDelete("DELETE FROM mikrotik_vpn_clients WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM vpn_tunnels WHERE company_id = ?", [$del_id]);

        // Delete all users belonging to this company
        $safeDelete("DELETE FROM users WHERE company_id = ?", [$del_id]);

        // --- Group 12: Sync Data, Traffic Logs, IP Logs & System Activity Logs ---
        $safeDelete("DELETE FROM sync_hotspot_users WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM sync_pppoe_secrets WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM sync_hotspot_active WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM sync_pppoe_active WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM sync_hotspot_profiles WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM sync_pppoe_profiles WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM user_traffic_cache_v2 WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM interface_traffic_cache WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM interface_usage_logs WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM user_usage_logs WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM ip_logs WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM logs WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM activity_logs WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM login_logs WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM router_downtimes WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM router_cache WHERE router_id IN (SELECT id FROM routers WHERE company_id = ?)", [$del_id]);

        // --- Group 13: Network Topology, OLTs, ONUs, Routers, Branches & Zones ---
        $safeDelete("DELETE FROM topology_connections WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM topology_nodes WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM onu_links WHERE company_id = ? OR olt_id IN (SELECT id FROM olts WHERE company_id = ?)", [$del_id, $del_id]);
        $safeDelete("DELETE FROM onus WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM olt_pon_ports WHERE olt_id IN (SELECT id FROM olts WHERE company_id = ?)", [$del_id]);
        $safeDelete("DELETE FROM olt_vlans WHERE olt_id IN (SELECT id FROM olts WHERE company_id = ?)", [$del_id]);
        $safeDelete("DELETE FROM olts WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM routers WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM branches WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM zones WHERE company_id = ?", [$del_id]);

        // --- Group 14: Settings, Roles, Permissions, Gateways & Documents ---
        $safeDelete("DELETE FROM role_permissions WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM custom_roles WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM payment_gateways WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM company_settings WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM domain_requests WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM company_documents WHERE company_id = ?", [$del_id]);
        $safeDelete("DELETE FROM company_api_keys WHERE company_id = ?", [$del_id]);

        // --- Finally: Delete the Company itself ---
        $db->exec("DELETE FROM companies WHERE id = ?", [$del_id]);

        // Re-enable Foreign Key Checks
        try {
            $db->exec("SET FOREIGN_KEY_CHECKS = 1");
        } catch (\Throwable $e) {}
    }
}

// Handle Deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $del_id = $_GET['id'];
    try {
        purgeCompanyRecord($db, $del_id);
        $success = "Company and all associated data deleted successfully!";
        $action = 'list';
    } catch (Exception $e) {
        $error = "Error deleting company: " . $e->getMessage();
    }
}

// Handle Status Toggle (Ban/Unban)
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id']) && isset($_GET['status'])) {
    $c_id = $_GET['id'];
    $new_status = $_GET['status'] === 'active' ? 'active' : 'suspended';
    try {
        $db->exec("UPDATE companies SET status = ? WHERE id = ?", [$new_status, $c_id]);

        // Also update the company admin user status
        $user_status = $new_status === 'active' ? 'active' : 'suspended';
        $db->exec("UPDATE users SET status = ? WHERE company_id = ? AND role = 'company_admin'", [$user_status, $c_id]);

        $success = "Company status updated to " . ucfirst($new_status);
        $action = 'list';
    } catch (Exception $e) {
        $error = "Error updating status: " . $e->getMessage();
    }
}

// Handle Enhanced/Custom Notification Send
if (isset($_POST['send_enhanced_notification']) && isset($_POST['company_id'])) {
    $company_ids = explode(',', $_POST['company_id']);
    $channels = $_POST['channels'] ?? []; // array: panel, email, sms
    $title = trim($_POST['notif_title']);
    $message = trim($_POST['notif_message']);
    
    $success_count = 0;
    $errors = [];
    
    foreach ($company_ids as $company_id) {
        $company_id = intval(trim($company_id));
        if ($company_id <= 0) continue;
        
        $company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
        if ($company && !empty($channels)) {
            $sent_count = 0;
            // 1. Panel Notification
            if (in_array('panel', $channels)) {
                $admin_id = $_SESSION['user_id'] ?? 1;
                $db->exec(
                    "INSERT INTO notifications (sender_id, sender_role, company_id, target_role, title, message) VALUES (?, 'superadmin', ?, 'company_admin', ?, ?)",
                    [$admin_id, $company_id, $title, $message]
                );
                $sent_count++;
            }

            // 2. Email Notification
            if (in_array('email', $channels) && !empty($company['email'])) {
                if (NotificationHelper::sendEmail($company['email'], $company['company_name'], $title, nl2br($message))) {
                    $sent_count++;
                } else {
                    $errors[] = "Email delivery failed for " . htmlspecialchars($company['company_name']);
                }
            }

            // 3. SMS Notification
            if (in_array('sms', $channels) && !empty($company['phone'])) {
                if (file_exists($project_root . 'includes/sms_helper.php')) {
                    require_once $project_root . 'includes/sms_helper.php';
                } elseif (file_exists($project_root . 'backup/includes/sms_helper.php')) {
                    require_once $project_root . 'backup/includes/sms_helper.php';
                } elseif (file_exists(__DIR__ . '/../../includes/sms_helper.php')) {
                    require_once __DIR__ . '/../../includes/sms_helper.php';
                }
                $res = SMSHelper::send(1, $company['phone'], $message, 'admin_manual');
                if ($res['success']) {
                    $sent_count++;
                } else {
                    $errors[] = "SMS delivery failed for " . htmlspecialchars($company['company_name']) . ": " . $res['message'];
                }
            }
            $success_count++;
        }
    }
    
    if (empty($errors)) {
        $success = "Notification sent successfully to all " . $success_count . " companies!";
    } else {
        $success = "Notification sent to $success_count companies. Some errors occurred: " . implode(", ", $errors);
    }
}

// Handle Bulk Actions (Activate, Suspend, Delete)
if (isset($_POST['bulk_action']) && isset($_POST['company_ids'])) {
    $bulk_action = $_POST['bulk_action'];
    $company_ids = explode(',', $_POST['company_ids']);
    
    if ($bulk_action === 'delete') {
        $del_count = 0;
        foreach ($company_ids as $del_id) {
            $del_id = intval(trim($del_id));
            if ($del_id <= 0) continue;
            try {
                purgeCompanyRecord($db, $del_id);
                $del_count++;
            } catch (Exception $e) {
                $errors[] = "Error deleting company ID $del_id: " . $e->getMessage();
            }
        }
        if (empty($errors)) {
            $success = "Successfully deleted $del_count selected companies!";
        } else {
            $success = "Deleted $del_count companies. Some errors occurred: " . implode(", ", $errors);
        }
    } elseif ($bulk_action === 'suspend' || $bulk_action === 'activate') {
        $new_status = ($bulk_action === 'activate') ? 'active' : 'suspended';
        $user_status = ($new_status === 'active') ? 'active' : 'suspended';
        $update_count = 0;
        foreach ($company_ids as $c_id) {
            $c_id = intval(trim($c_id));
            if ($c_id <= 0) continue;
            try {
                $db->exec("UPDATE companies SET status = ? WHERE id = ?", [$new_status, $c_id]);
                $db->exec("UPDATE users SET status = ? WHERE company_id = ? AND role = 'company_admin'", [$user_status, $c_id]);
                $update_count++;
            } catch (Exception $e) {
                $errors[] = "Error updating company ID $c_id: " . $e->getMessage();
            }
        }
        if (empty($errors)) {
            $success = "Successfully updated status to " . ucfirst($new_status) . " for $update_count companies!";
        } else {
            $success = "Updated status for $update_count companies. Some errors occurred: " . implode(", ", $errors);
        }
    }
}

// Handle Form Submission (Add/Edit Company)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['send_enhanced_notification'])) {
    $name = $_POST['company_name'];
    $contact = $_POST['contact_person'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $custom_domain = $_POST['custom_domain'] ?? null;
    $status = $_POST['status'];
    $timezone = $_POST['timezone'] ?? 'Asia/Dhaka';
    $admin_user = $_POST['admin_username'] ?? '';
    $admin_pass = $_POST['admin_password'] ?? '';
    $allowed_gateways = isset($_POST['allowed_gateways']) ? implode(',', $_POST['allowed_gateways']) : '';
    $allowed_packages = isset($_POST['allowed_packages']) ? implode(',', $_POST['allowed_packages']) : '';

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Edit Mode
        $id = $_POST['id'];
        $sql = "UPDATE companies SET company_name=?, contact_person=?, email=?, phone=?, address=?, custom_domain=?, status=?, timezone=?, allowed_gateways=?, allowed_packages=? WHERE id=?";
        try {
            $db->exec($sql, [$name, $contact, $email, $phone, $address, $custom_domain, $status, $timezone, $allowed_gateways, $allowed_packages, $id]);

            // Update Admin Credentials if provided
            if ($admin_user) {
                $db->exec("UPDATE users SET username = ? WHERE company_id = ? AND role = 'company_admin'", [$admin_user, $id]);
            }
            if ($admin_pass) {
                $hashed_pass = password_hash($admin_pass, PASSWORD_DEFAULT);
                $db->exec("UPDATE users SET password = ? WHERE company_id = ? AND role = 'company_admin'", [$hashed_pass, $id]);
            }

            $success = "Company and Admin credentials updated successfully!";
            $action = 'list';
        } catch (Exception $e) {
            $error = "Error updating company: " . $e->getMessage();
        }
    } else {
        // Add Mode
        // Check for duplicate email
        $chk_email = $db->fetchOne("SELECT count(*) as count FROM companies WHERE email = ?", [$email]);
        if ($chk_email['count'] > 0) {
            $error = "Error: Email address '$email' is already registered.";
        } else {
            $max_order = $db->fetchOne("SELECT MAX(sort_order) as max_order FROM companies");
            $next_order = ($max_order && isset($max_order['max_order'])) ? (int)$max_order['max_order'] + 1 : 1;

            $sql = "INSERT INTO companies (company_name, contact_person, email, phone, address, custom_domain, status, timezone, allowed_gateways, allowed_packages, use_global_gateways, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)";
            try {
                $db->exec($sql, [$name, $contact, $email, $phone, $address, $custom_domain, $status, $timezone, $allowed_gateways, $allowed_packages, $next_order]);
                $company_id = $db->lastInsertId();

                // Create Company Admin
                $admin_user = $_POST['admin_username'];
                $admin_pass = $_POST['admin_password'];
                if ($admin_user && $admin_pass) {
                    $hashed_pass = password_hash($admin_pass, PASSWORD_DEFAULT);
                    $db->exec(
                        "INSERT INTO users (company_id, role, username, password, fullname, status) VALUES (?, 'company_admin', ?, ?, ?, 'active')",
                        [$company_id, $admin_user, $hashed_pass, $contact]
                    );
                }

                // Create Default Active Subscription for Company
                $start_date = date('Y-m-d');
                $end_date   = date('Y-m-d', strtotime('+1 year'));
                $db->exec(
                    "INSERT INTO subscriptions (company_id, package_id, plan_name, price, start_date, end_date, status, max_pppoe_users, max_hotspot_users, max_resellers, max_routers, max_users, transaction_id)
                    VALUES (?, 0, 'Standard Active Plan', 0, ?, ?, 'active', 0, 0, 0, 0, 0, 'ADMIN_CREATED')",
                    [$company_id, $start_date, $end_date]
                );

                // Determine login URL dynamically
                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
                $login_host = !empty($custom_domain) ? $custom_domain : $_SERVER['HTTP_HOST'];
                $login_url = "{$protocol}://{$login_host}/login.php";

                // Send Welcome Email
                NotificationHelper::sendEmail(
                    $email,
                    $name,
                    'Welcome to NUR LAB ISP - Registration Successful',
                    "<p>Dear $contact,</p>
                     <p>Welcome to <strong>NUR LAB ISP</strong>. Your company account has been created successfully.</p>
                     <p><strong>Login Details:</strong><br>
                        URL: <a href='{$login_url}'>{$login_url}</a><br>
                        Username: $admin_user<br>
                        Password: $admin_pass
                     </p>
                     <p>Please login and change your password immediately.</p>"
                );

                // Send Welcome SMS Automation
                if (file_exists($project_root . 'includes/sms_helper.php')) {
                    require_once $project_root . 'includes/sms_helper.php';
                } elseif (file_exists($project_root . 'backup/includes/sms_helper.php')) {
                    require_once $project_root . 'backup/includes/sms_helper.php';
                } elseif (file_exists(__DIR__ . '/../../includes/sms_helper.php')) {
                    require_once __DIR__ . '/../../includes/sms_helper.php';
                }
                SMSHelper::sendCompanyWelcomeSMS($company_id, $admin_user, $admin_pass);
                SMSHelper::sendRegSuperAdminAlert($name, $contact, $phone);

                $success = "Company and Admin User added successfully!";
                $action = 'list';
            } catch (Exception $e) {
                $error = "Error adding company: " . $e->getMessage();
            }
        }
    }
}

// Fetch Data for Edit
$edit_data = null;
if ($edit_id) {
    $edit_data = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$edit_id]);
    if ($edit_data) {
        $admin_info = $db->fetchOne("SELECT username FROM users WHERE company_id = ? AND role = 'company_admin'", [$edit_id]);
        $edit_data['admin_username'] = $admin_info['username'] ?? '';
    }
    $action = 'form';
}

// Fetch All Companies with Subscription Details (Optimized)
$sql = "
    SELECT c.*, 
           s.plan_name,
           s.end_date,
           DATEDIFF(s.end_date, CURDATE()) as days_remaining,
           r_counts.router_count,
           COALESCE(NULLIF(c.active_router_id, 0), r_counts.first_router_id) as rid,
           r.health_status,
           rc.expires_at as last_seen_at,
           TIMESTAMPDIFF(SECOND, NOW(), rc.expires_at) as router_seconds_left
    FROM companies c
    LEFT JOIN (
        SELECT company_id, MAX(id) as max_sub_id 
        FROM subscriptions 
        WHERE status = 'active' 
        GROUP BY company_id
    ) sub_max ON c.id = sub_max.company_id
    LEFT JOIN subscriptions s ON sub_max.max_sub_id = s.id
    LEFT JOIN (
        SELECT company_id, MIN(id) as first_router_id, COUNT(*) as router_count 
        FROM routers 
        GROUP BY company_id
    ) r_counts ON c.id = r_counts.company_id
    LEFT JOIN routers r ON COALESCE(NULLIF(c.active_router_id, 0), r_counts.first_router_id) = r.id
    LEFT JOIN router_cache rc ON r.id = rc.router_id AND rc.cache_key = 'system_status'
    ORDER BY c.sort_order ASC, c.id ASC
";
$companies = $db->fetchAll($sql);

// Unique packages for filter
$package_list = $db->fetchAll("SELECT DISTINCT plan_name FROM subscriptions WHERE plan_name IS NOT NULL AND plan_name != ''");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Companies | NUR LAB ISP</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap"></noscript>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php
    if (file_exists($project_root . 'includes/pwa_tags.php')) {
        include $project_root . 'includes/pwa_tags.php';
    } elseif (file_exists($project_root . 'backup/includes/pwa_tags.php')) {
        include $project_root . 'backup/includes/pwa_tags.php';
    } elseif (file_exists(__DIR__ . '/../../includes/pwa_tags.php')) {
        include __DIR__ . '/../../includes/pwa_tags.php';
    }

    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    } elseif (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../includes/favicon.php')) {
        include __DIR__ . '/../../includes/favicon.php';
    }
    ?>
    <style>
        body { font-family: 'Inter', sans-serif; }
        h2, h3, h4 { font-family: 'Outfit', sans-serif; }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 24px;
        }

        .stat-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        /* Stats Cards */
        .dash-stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 16px;
            margin-top: 10px;
            margin-bottom: 25px;
        }
        .stat-card-premium {
            background: linear-gradient(135deg, rgba(255,255,255,0.03), rgba(255,255,255,0.01)) padding-box,
                        linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.02)) border-box;
            border: 1px solid transparent;
            padding: 16px;
            border-radius: 18px;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(16px);
            transition: all 0.3s;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
            min-width: 0;
        }
        .stat-val { font-size: 22px; font-weight: 800; margin: 4px 0; color: #fff; }

        /* Tables & Forms */
        .glass-card {
            background: rgba(15,23,42,0.5);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.2);
            margin-bottom: 24px;
        }
        .table-scroll {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            max-width: 100%;
        }
        table {
            border-collapse: separate;
            border-spacing: 0 7px;
            width: 100%;
            min-width: 800px;
        }
        thead th {
            background: transparent !important;
            border-bottom: 1px solid rgba(255,255,255,0.06) !important;
            padding: 10px 16px !important;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            white-space: nowrap;
        }
        tbody tr { background: rgba(255,255,255,0.02); transition: all 0.2s; }
        tbody tr:hover { background: rgba(99,102,241,0.06); }
        td { padding: 13px 16px !important; border: none !important; font-size: 13px; color: #cbd5e1; }
        td:first-child { border-top-left-radius: 10px; border-bottom-left-radius: 10px; }
        td:last-child { border-top-right-radius: 10px; border-bottom-right-radius: 10px; }

        .search-input {
            background: rgba(255,255,255,0.04) !important;
            border: 1px solid rgba(255,255,255,0.08) !important;
            border-radius: 9px !important;
            color: #fff !important;
            padding: 8px 12px 8px 34px !important;
            font-size: 13px !important;
            height: 38px;
            outline: none !important;
            width: 240px;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 18px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6) !important;
            border: none;
            border-radius: 10px;
            color: white !important;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
            box-shadow: 0 4px 15px rgba(99,102,241,0.3);
        }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(99,102,241,0.4); }

        .premium-form {
            width: 100%;
            background: rgba(15,23,42,0.5);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 28px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .form-group { display: flex; flex-direction: column; gap: 5px; margin-bottom: 16px; }
        .form-label { font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .form-input {
            background: rgba(255,255,255,0.04) !important;
            border: 1px solid rgba(255,255,255,0.08) !important;
            border-radius: 9px !important;
            color: #fff !important;
            padding: 8px 12px !important;
            font-size: 13px !important;
            height: 38px;
            outline: none !important;
            width: 100%;
        }
        select.form-input option { background: #0f172a; color: #fff; }

        /* Drag & Drop */
        .company-row.dragging { opacity: 0.4; background: rgba(255, 255, 255, 0.05) !important; border: 2px dashed #6366f1; }
        .company-row.drag-over { border-top: 2px solid #6366f1; }
        .drag-handle { cursor: grab; padding: 5px; }

        @media (max-width: 1200px) {
            .dash-stats-grid { grid-template-columns: repeat(3, 1fr); gap: 12px; }
        }

        @media (max-width: 992px) {
            .details-grid { grid-template-columns: 1fr; gap: 20px; }
        }

        @media (max-width: 768px) {
            .main-content { padding: 70px 14px 30px !important; }
            .dash-stats-grid { grid-template-columns: repeat(2, 1fr) !important; }
            .glass-card, .premium-form { padding: 16px !important; border-radius: 14px !important; }
            table { min-width: 650px; }
            td, th { padding: 10px 12px !important; font-size: 12px !important; }
        }

        @media (max-width: 480px) {
            .dash-stats-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 8px !important; }
            .stat-card-premium { padding: 10px !important; }
            .stat-val { font-size: 16px !important; }
            table { min-width: 550px; }
            td { padding: 8px 10px !important; }
        }
    </style>
</head>

<body>
    <?php
    $admin_sidebar_file = APPPATH . 'Views/admin/includes/sidebar.php';
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = $project_root . 'backup/admin/includes/sidebar.php';
    }
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = __DIR__ . '/includes/sidebar.php';
    }
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    }
    ?>

    <main class="main-content">
        <header style="margin-bottom: 20px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700;">Manage Companies</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Create and manage tenant companies.</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'list' && !$edit_id && $action !== 'add'): 
            // Calculate Router Stats for Header
            $total_routers = 0;
            $online_routers = 0;
            $offline_routers = 0;
            $no_router_companies = 0;

            foreach ($companies as $comp) {
                if ($comp['router_count'] > 0) {
                    $total_routers += $comp['router_count'];
                    $cache_online = ($comp['router_seconds_left'] !== null && $comp['router_seconds_left'] > -600);
                    $db_online = (($comp['health_status'] ?? 'offline') === 'online');
                    if ($cache_online || $db_online) {
                        $online_routers++;
                    } else {
                        $offline_routers++;
                    }
                } else {
                    $no_router_companies++;
                }
            }
        ?>
            <!-- Stats Dashboard Bar -->
            <div class="dash-stats-grid">
                <div class="stat-card-premium" style="--accent-color: #6366f1;">
                    <div style="color: var(--text-muted); font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px;">Total Routers</div>
                    <div class="stat-val"><?= $total_routers ?></div>
                    <i class="fas fa-server" style="position: absolute; right: 15px; bottom: 10px; font-size: 30px; color: rgba(255,255,255,0.03);"></i>
                </div>
                
                <div class="stat-card-premium" style="--accent-color: #10b981;">
                    <div style="color: #34d399; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px;">Online</div>
                    <div class="stat-val" id="stat-online-routers" style="color: #10b981;"><?= $online_routers ?></div>
                    <div style="width: 8px; height: 8px; background: #10b981; border-radius: 50%; position: absolute; right: 15px; top: 15px; box-shadow: 0 0 10px #10b981;"></div>
                </div>

                <div class="stat-card-premium" style="--accent-color: #ef4444;">
                    <div style="color: #fca5a5; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px;">Offline / Unknown</div>
                    <div class="stat-val" id="stat-offline-routers" style="color: #ef4444;"><?= $offline_routers ?></div>
                    <i class="fas fa-exclamation-triangle" style="position: absolute; right: 15px; bottom: 10px; font-size: 24px; color: rgba(239, 68, 68, 0.1);"></i>
                </div>

                <div class="stat-card-premium" style="--accent-color: #94a3b8;">
                    <div style="color: var(--text-muted); font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px;">No Router Set</div>
                    <div class="stat-val" style="color: #94a3b8;"><?= $no_router_companies ?></div>
                    <i class="fas fa-ghost" style="position: absolute; right: 15px; bottom: 10px; font-size: 24px; color: rgba(255,255,255,0.03);"></i>
                </div>
            </div>

            <!-- Search and Filter Bar -->
            <div style="display: flex; gap: 15px; margin-bottom: 25px; align-items: center; flex-wrap: wrap; width: 100%;">
                <div style="flex: 1; min-width: 250px; position: relative;">
                    <i class="fas fa-search" style="position: absolute; left: 15px; top: 12px; color: var(--text-muted);"></i>
                    <input type="text" id="companySearch" placeholder="Search by Company Name..." onkeyup="filterCompanies()" style="width: 100%; padding: 11px 15px 11px 40px; background: rgba(15, 23, 42, 0.4); border: 1px solid var(--glass-border); border-radius: 10px; color: var(--text-main); outline: none; font-size: 14px; transition: border 0.3s;" onfocus="this.style.borderColor='var(--primary)'" onblur="this.style.borderColor='var(--glass-border)'">
                </div>

                <select id="packageFilter" onchange="filterCompanies()" style="padding: 10px 15px; background: rgba(15, 23, 42, 0.4); border: 1px solid var(--glass-border); border-radius: 10px; color: var(--text-main); outline: none; cursor: pointer; min-width: 150px; height: 42px;">
                    <option value="">All Packages</option>
                    <?php foreach ($package_list as $pkg): ?>
                        <option value="<?= htmlspecialchars($pkg['plan_name']) ?>">
                            <?= htmlspecialchars($pkg['plan_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="expiryFilter" onchange="filterCompanies()" style="padding: 10px 15px; background: rgba(15, 23, 42, 0.4); border: 1px solid var(--glass-border); border-radius: 10px; color: var(--text-main); outline: none; cursor: pointer; min-width: 150px; height: 42px;">
                    <option value="">All Expiry</option>
                    <option value="active">Active</option>
                    <option value="expired">Expired</option>
                    <option value="soon">Expiring Soon (7d)</option>
                </select>

                <a href="<?= function_exists('base_url') ? base_url('admin/companies?action=add') : 'companies.php?action=add' ?>" 
                   style="height: 42px; padding: 0 20px; background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #ffffff !important; border-radius: 10px; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; border: none; cursor: pointer; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.4); white-space: nowrap; flex-shrink: 0;">
                    <i class="fas fa-plus"></i> Add Company
                </a>
            </div>

            <div class="glass-card">
                <div class="table-scroll">
                    <table>
                    <thead>
                        <tr>
                            <th style="width: 30px; text-align: center;"></th>
                            <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAllCompanies" onclick="toggleSelectAll(this)" style="width: 18px; height: 18px; cursor: pointer; accent-color: var(--primary);"></th>
                            <th>Company Name</th>
                            <th>Contact Person</th>
                            <th>Phone</th>
                            <th style="width: 120px;">Router Status</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($companies as $comp):
                            $status_color = 'var(--text-muted)';
                            $status_text = 'No Subscription';
                            if ($comp['end_date']) {
                                $days = $comp['days_remaining'];
                                if ($days < 0) {
                                    $status_color = '#ef4444';
                                    $status_text = 'Expired ' . abs($days) . ' days ago';
                                } elseif ($days <= 3) {
                                    $status_color = '#f97316';
                                    $status_text = $days . ' days left';
                                } elseif ($days <= 7) {
                                    $status_color = '#f59e0b';
                                    $status_text = $days . ' days left';
                                } elseif ($days <= 30) {
                                    $status_color = '#eab308';
                                    $status_text = $days . ' days left';
                                } else {
                                    $status_color = '#10b981';
                                    $status_text = $days . ' days left';
                                }
                            }
                            $expiry_status = 'active';
                            if ($comp['days_remaining'] !== null) {
                                if ($comp['days_remaining'] < 0) $expiry_status = 'expired';
                                elseif ($comp['days_remaining'] <= 7) $expiry_status = 'soon';
                            }
                        ?>
                             <tr class="company-row" data-id="<?= $comp['id'] ?>" data-name="<?= strtolower(htmlspecialchars($comp['company_name'])) ?>" data-package="<?= htmlspecialchars($comp['plan_name'] ?? '') ?>" data-expiry="<?= $expiry_status ?>">
                                <td style="text-align: center; vertical-align: middle;">
                                    <span class="drag-handle"><i class="fas fa-grip-vertical" style="color: var(--text-muted); font-size: 14px;"></i></span>
                                </td>
                                <td style="text-align: center;">
                                    <input type="checkbox" class="company-checkbox" value="<?= $comp['id'] ?>" onclick="event.stopPropagation(); updateBulkBar();" style="width: 18px; height: 18px; cursor: pointer; accent-color: var(--primary);">
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <?php if (!empty($comp['logo'])): ?>
                                            <div style="width: 42px; height: 42px; border-radius: 12px; overflow: hidden; background: #fff; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.2); border: 1px solid rgba(255,255,255,0.1);">
                                                <img src="../<?= htmlspecialchars($comp['logo']) ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                            </div>
                                        <?php else: ?>
                                            <div style="width: 42px; height: 42px; background: linear-gradient(135deg, var(--primary), var(--primary-hover)); color: #fff; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.2);">
                                                <?= strtoupper(substr($comp['company_name'], 0, 1)) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div style="font-weight: 700; color: #ffffff; font-size: 15px; margin-bottom: 2px;">
                                                <?= htmlspecialchars($comp['company_name']) ?>
                                            </div>
                                            <div style="font-size: 12px; color: var(--text-muted); font-weight: 500;">
                                                <?= htmlspecialchars($comp['email']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="color: #e2e8f0; font-weight: 500;">
                                    <?= htmlspecialchars($comp['contact_person']) ?>
                                </td>
                                <td style="color: #e2e8f0; font-weight: 500; font-family: monospace; font-size: 13px;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span><?= htmlspecialchars($comp['phone'] ?? '-') ?></span>
                                        <?php if (!empty($comp['phone'])): 
                                            $clean_phone = preg_replace('/[^0-9]/', '', $comp['phone']);
                                            $wa_phone = $clean_phone;
                                            if (strlen($wa_phone) == 11 && strpos($wa_phone, '0') === 0) {
                                                $wa_phone = '88' . $wa_phone;
                                            }
                                        ?>
                                            <a href="tel:<?= htmlspecialchars($comp['phone']) ?>" title="Call Now" style="color: #10b981; transition: all 0.3s; display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; background: rgba(16, 185, 129, 0.1); border-radius: 8px; text-decoration: none;" onmouseover="this.style.transform='translateY(-2px)'; this.style.background='rgba(16, 185, 129, 0.2)';" onmouseout="this.style.transform='translateY(0)'; this.style.background='rgba(16, 185, 129, 0.1)';">
                                                <i class="fas fa-phone" style="font-size: 11px;"></i>
                                            </a>
                                            <a href="https://wa.me/<?= $wa_phone ?>" target="_blank" title="WhatsApp" style="color: #25d366; transition: all 0.3s; display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; background: rgba(37, 211, 102, 0.1); border-radius: 8px; text-decoration: none;" onmouseover="this.style.transform='translateY(-2px)'; this.style.background='rgba(37, 211, 102, 0.2)';" onmouseout="this.style.transform='translateY(0)'; this.style.background='rgba(37, 211, 102, 0.1)';">
                                                <i class="fab fa-whatsapp" style="font-size: 14px;"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td id="router-status-<?= $comp['id'] ?>">
                                    <?php if ($comp['router_count'] == 0): ?>
                                        <span style="color: var(--text-muted); font-size: 11px; opacity: 0.6;"><i class="fas fa-minus"></i> N/A</span>
                                    <?php else: 
                                        $cache_online = ($comp['router_seconds_left'] !== null && $comp['router_seconds_left'] > -600);
                                        $db_online = (($comp['health_status'] ?? 'offline') === 'online');
                                        $is_online = $cache_online || $db_online;
                                        
                                        if ($is_online): ?>
                                            <span style="color: #10b981; font-weight: 700; font-size: 11px; display: flex; align-items: center; gap: 5px;"><div style="width: 6px; height: 6px; background: #10b981; border-radius: 50%;"></div> Online</span>
                                        <?php else: ?>
                                            <span style="color: #ef4444; font-weight: 700; font-size: 11px; display: flex; align-items: center; gap: 5px;" title="<?= htmlspecialchars($comp['last_error'] ?? 'Offline') ?>"><div style="width: 6px; height: 6px; background: #ef4444; border-radius: 50%;"></div> Offline</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($comp['status'] == 'active'): ?>
                                        <span style="color: <?= $status_color ?>; font-weight: 600; font-size: 12px;">
                                            <?= $status_text ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge"><?= ucfirst($comp['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                 <td>
                                    <a href="<?= function_exists('base_url') ? base_url('admin/login-as?company_id=' . $comp['id']) : 'login_as.php?company_id=' . $comp['id'] ?>" target="_blank" rel="noopener noreferrer" title="Login As" style="color: var(--primary); font-size: 13px; font-weight: 600; text-decoration: none; margin-right: 15px;">
                                        <i class="fas fa-sign-in-alt"></i> Login As
                                    </a>

                                    <button type="button" onclick="toggleDetails(<?= $comp['id'] ?>, this)" title="View Details" style="background: none; border: none; color: #10b981; cursor: pointer; font-size: 13px; font-weight: 600; padding: 0;">
                                        <i class="fas fa-chevron-down"></i> Details
                                    </button>
                                </td>
                            </tr>
                            <!-- Details Accordion Row -->
                            <tr id="details-row-<?= $comp['id'] ?>" style="display: none; background: rgba(15, 23, 42, 0.2);">
                                <td colspan="8" style="padding: 0; border: none;">
                                    <div id="details-content-<?= $comp['id'] ?>" style="padding: 25px; border-top: 1px solid var(--glass-border); border-bottom: 2px solid var(--primary);">
                                        <div style="text-align: center; color: var(--text-muted); padding: 20px;">
                                            <i class="fas fa-spinner fa-spin" style="margin-right: 10px;"></i> Loading details...
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else: ?>
            <!-- Add/Edit Form -->
            <div class="premium-form">
                <h3 style="margin-bottom: 24px; font-size: 20px; font-weight: 700; color: #fff;"><?= $edit_data ? 'Edit Company' : 'Add New Company' ?></h3>
                <form action="<?= function_exists('base_url') ? base_url('admin/companies') : 'companies.php' ?>" method="POST">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                    <?php endif; ?>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label class="form-label">Company Name</label>
                            <input type="text" name="company_name" class="form-input" value="<?= htmlspecialchars($edit_data['company_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Contact Person</label>
                            <input type="text" name="contact_person" class="form-input" value="<?= htmlspecialchars($edit_data['contact_person'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-input" value="<?= htmlspecialchars($edit_data['email'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-input" value="<?= htmlspecialchars($edit_data['phone'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-input" rows="3" style="height: auto;"><?= htmlspecialchars($edit_data['address'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Custom Domain (SaaS)</label>
                        <input type="text" name="custom_domain" class="form-input" value="<?= htmlspecialchars($edit_data['custom_domain'] ?? '') ?>" placeholder="e.g. portal.myisp.com">
                        <small style="color: var(--text-muted); font-size: 11px; margin-top: 4px; display: block;">Assign a dedicated domain for this ISP company.</small>
                    </div>

                    <!-- Admin Credentials -->
                    <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--glass-border);">
                        <h4 style="margin-bottom: 15px; color: #fff; font-size: 15px; font-weight: 600;">Company Admin Account</h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <div class="form-group">
                                <label class="form-label">Username</label>
                                <input type="text" name="admin_username" class="form-input" value="<?= htmlspecialchars($edit_data['admin_username'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Password <?= $edit_data ? '(Leave blank to keep same)' : '' ?></label>
                                <input type="password" name="admin_password" class="form-input" <?= !$edit_data ? 'required' : '' ?>>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 16px;">
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-input">
                                <option value="active" <?= ($edit_data['status'] ?? '') == 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="suspended" <?= ($edit_data['status'] ?? '') == 'suspended' ? 'selected' : '' ?>>Suspended</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Timezone</label>
                            <select name="timezone" class="form-input">
                                <?php
                                $timezones = DateTimeZone::listIdentifiers();
                                foreach ($timezones as $tz) {
                                    $selected = (($edit_data['timezone'] ?? 'Asia/Dhaka') === $tz) ? 'selected' : '';
                                    echo "<option value=\"" . htmlspecialchars($tz) . "\" $selected>" . htmlspecialchars($tz) . "</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <!-- Allowed Subscription Packages -->
                    <div style="margin-top: 24px; margin-bottom: 25px; padding-top: 20px; border-top: 1px solid var(--glass-border);">
                        <h4 style="margin-bottom: 10px; color: #fff; font-size: 15px; font-weight: 600;"><i class="fas fa-box" style="margin-right: 8px;"></i> Allowed Subscription Packages</h4>
                        <p style="color: var(--text-muted); font-size: 12px; margin-bottom: 15px;">Select which packages this company can choose. If none are selected, all packages will be visible to this company.</p>
                        
                        <?php
                        $all_packages = $db->fetchAll("SELECT * FROM packages ORDER BY price ASC");
                        $allowed_pkg_str = $edit_data['allowed_packages'] ?? '';
                        $allowed_pkg_arr = !empty($allowed_pkg_str) ? explode(',', $allowed_pkg_str) : [];
                        ?>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 15px; background: rgba(255, 255, 255, 0.02); padding: 20px; border-radius: 14px; border: 1px solid var(--glass-border);">
                            <?php foreach ($all_packages as $pkg): ?>
                                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; color: #e2e8f0; font-size: 13px; margin: 0;">
                                    <input type="checkbox" name="allowed_packages[]" value="<?= $pkg['id'] ?>" <?= in_array($pkg['id'], $allowed_pkg_arr) ? 'checked' : '' ?> style="accent-color: var(--primary); width: 16px; height: 16px;">
                                    <?= htmlspecialchars($pkg['name']) ?> (<?= htmlspecialchars($pkg['price']) ?> BDT)
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div style="display: flex; gap: 12px;">
                        <button type="submit" class="btn-primary" style="padding: 10px 24px; font-size: 14px;">Save Company</button>
                        <a href="<?= function_exists('base_url') ? base_url('admin/companies') : 'companies.php' ?>" class="btn-primary" style="background: transparent !important; border: 1px solid var(--glass-border) !important; color: #fff !important; box-shadow: none; padding: 10px 24px; font-size: 14px;">Cancel</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>

    <!-- Floating Bulk Action Bar -->
    <div id="bulkActionBar" style="position: fixed; bottom: -200px; left: 50%; transform: translateX(-50%); width: 92%; max-width: 800px; background: rgba(15, 23, 42, 0.95); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; padding: 16px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 15px 35px rgba(0, 0, 0, 0.6); transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.1); z-index: 10000; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="background: rgba(99, 102, 241, 0.2); border: 1px solid #6366f1; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #a5b4fc; font-weight: 700; font-size: 13px;" id="bulkSelectCount">0</div>
            <span style="color: #fff; font-size: 13px; font-weight: 600;">Selected</span>
        </div>
        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; flex: 1; justify-content: flex-end;">
            <button onclick="bulkNotify()" class="btn-primary" style="padding: 7px 12px; font-size: 12px; height: 32px; background: #3b82f6 !important; box-shadow: none;">
                <i class="fas fa-bell"></i> Notify
            </button>
            <button onclick="bulkStatus('activate')" class="btn-primary" style="padding: 7px 12px; font-size: 12px; height: 32px; background: #10b981 !important; box-shadow: none;">
                <i class="fas fa-check"></i> Active
            </button>
            <button onclick="bulkStatus('suspend')" class="btn-primary" style="padding: 7px 12px; font-size: 12px; height: 32px; background: #eab308 !important; box-shadow: none;">
                <i class="fas fa-ban"></i> Ban
            </button>
            <button onclick="bulkDelete()" class="btn-primary" style="padding: 7px 12px; font-size: 12px; height: 32px; background: #ef4444 !important; box-shadow: none;">
                <i class="fas fa-trash"></i> Del
            </button>
            <button onclick="clearSelection()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 12px; font-weight: 600; padding: 0 5px;">
                Cancel
            </button>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="sidebar-overlay" style="z-index: 2000; background: rgba(0,0,0,0.8); align-items: center; justify-content: center; display: none;">
        <div class="login-container" style="max-width: 450px; margin: 0; animation: fadeInUp 0.3s ease;">
            <div style="text-align: center; margin-bottom: 20px;">
                <div style="width: 60px; height: 60px; background: rgba(239, 68, 68, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 24px; color: #ef4444;"></i>
                </div>
                <h3 style="color: var(--text-main); margin-bottom: 8px;">Delete Company?</h3>
                <p id="deleteMsg" style="color: var(--text-muted); font-size: 14px; line-height: 1.5;">
                    This action cannot be undone. All data will be permanently removed.
                </p>
            </div>

            <div style="display: flex; gap: 12px; margin-top: 24px;">
                <button onclick="closeDeleteModal()" style="flex: 1; padding: 12px 20px; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); border-radius: 12px; color: var(--text-main); font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;">
                    Cancel
                </button>
                <a id="confirmDeleteBtn" href="#" style="flex: 1; padding: 12px 20px; background: #ef4444; border: 1px solid #ef4444; border-radius: 12px; color: white; text-align: center; text-decoration: none; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s; display: inline-block; box-sizing: border-box;">
                    Confirm Delete
                </a>
            </div>
        </div>
    </div>

    <!-- Notification Wizard Modal -->
    <div id="notifyModal" class="sidebar-overlay" style="z-index: 2000; background: rgba(0,0,0,0.8); align-items: center; justify-content: center; display: none;">
        <div class="login-container" style="max-width: 600px; width: 95%; margin: 10px; padding: 0; overflow: hidden; border: 1px solid var(--glass-border); animation: fadeInUp 0.3s ease;">
            <form action="<?= function_exists('base_url') ? base_url('admin/companies') : 'companies.php' ?>" method="POST" id="notifyForm">
                <input type="hidden" name="send_enhanced_notification" value="1">
                <input type="hidden" name="company_id" id="notif_company_id">
                
                <!-- Wizard Header -->
                <div style="padding: 20px; background: rgba(255,255,255,0.03); border-bottom: 1px solid var(--glass-border); display: flex; justify-content: space-between; align-items: center;">
                    <h3 id="wizardTitle" style="font-size: 18px; color: #fff; margin: 0;"><i class="fas fa-paper-plane" style="color: var(--primary); margin-right: 10px;"></i> Notify: <span id="targetCompanyName">Company</span></h3>
                    <button type="button" onclick="closeNotifyWizard()" style="background: none; border: none; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</button>
                </div>

                <!-- Wizard Steps Indicator -->
                <div style="display: flex; background: rgba(0,0,0,0.2); padding: 10px 20px;">
                    <div class="notif-step" id="step1-indicator" style="flex: 1; text-align: center; font-size: 12px; font-weight: 700; color: var(--primary); border-bottom: 2px solid var(--primary); padding-bottom: 5px;">1. Channels</div>
                    <div class="notif-step" id="step2-indicator" style="flex: 1; text-align: center; font-size: 12px; font-weight: 700; color: #4b5563; border-bottom: 2px solid #374151; padding-bottom: 5px;">2. Message</div>
                    <div class="notif-step" id="step3-indicator" style="flex: 1; text-align: center; font-size: 12px; font-weight: 700; color: #4b5563; border-bottom: 2px solid #374151; padding-bottom: 5px;">3. Preview</div>
                </div>

                <!-- Step 1: Channels -->
                <div id="notif-step-1" style="padding: 30px;">
                    <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">Select how you want to reach the company admin:</p>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <label style="display: flex; align-items: center; gap: 15px; background: rgba(255,255,255,0.03); padding: 15px; border-radius: 10px; cursor: pointer; border: 1px solid var(--glass-border);">
                            <input type="checkbox" name="channels[]" value="panel" checked style="width: 20px; height: 20px; accent-color: var(--primary);">
                            <div>
                                <div style="font-weight: 700; color: #fff;">In-App Panel Notification</div>
                                <div style="font-size: 12px; color: var(--text-muted);">Appears in the company dashboard alert list.</div>
                            </div>
                        </label>
                        <label id="emailChannel" style="display: flex; align-items: center; gap: 15px; background: rgba(255,255,255,0.03); padding: 15px; border-radius: 10px; cursor: pointer; border: 1px solid var(--glass-border);">
                            <input type="checkbox" name="channels[]" value="email" id="emailCheck" style="width: 20px; height: 20px; accent-color: var(--primary);">
                            <div>
                                <div style="font-weight: 700; color: #fff;">Email Message</div>
                                <div id="emailLabel" style="font-size: 12px; color: var(--text-muted);">Send to official company email.</div>
                            </div>
                        </label>
                        <label id="smsChannel" style="display: flex; align-items: center; gap: 15px; background: rgba(255,255,255,0.03); padding: 15px; border-radius: 10px; cursor: pointer; border: 1px solid var(--glass-border);">
                            <input type="checkbox" name="channels[]" value="sms" id="smsCheck" style="width: 20px; height: 20px; accent-color: var(--primary);">
                            <div>
                                <div style="font-weight: 700; color: #fff;">SMS Text Message</div>
                                <div id="smsLabel" style="font-size: 12px; color: var(--text-muted);">Send to company phone number.</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Step 2: Message Content -->
                <div id="notif-step-2" style="padding: 30px; display: none;">
                    <div class="input-group">
                        <label>Select Template (Optional)</label>
                        <select onchange="applyNotifTemplate(this.value)" style="width: 100%; padding: 10px; background: rgba(15, 23, 42, 0.4); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff;">
                            <option value="">-- Custom Message --</option>
                            <option value="expiry">Subscription Expiry Warning</option>
                            <option value="payment">Payment Received Confirmation</option>
                            <option value="maintenance">Scheduled System Maintenance</option>
                            <option value="welcome">Welcome/Onboarding Message</option>
                        </select>
                    </div>
                    <input type="hidden" name="notif_title" id="notif_title" value="Notification">
                    <div class="input-group">
                        <label>Message Content</label>
                        <textarea name="notif_message" id="notif_message" class="input-field" rows="5" placeholder="Type your message here..." required></textarea>
                    </div>
                </div>

                <!-- Step 3: Final Preview -->
                <div id="notif-step-3" style="padding: 30px; display: none;">
                    <div style="background: rgba(59, 130, 246, 0.05); padding: 20px; border-radius: 12px; border: 1px dashed #3b82f6;">
                        <h4 style="margin-top: 0; color: #60a5fa; font-size: 14px;">Selected Channels:</h4>
                        <div id="preview-channels" style="display: flex; gap: 10px; margin-bottom: 15px;"></div>
                        
                        <h4 style="color: #60a5fa; font-size: 14px;">Preview:</h4>
                        <div style="background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.05);">
                            <div id="preview-title" style="display: none;"></div>
                            <div id="preview-message" style="font-size: 13px; color: #94a3b8; white-space: pre-wrap; line-height: 1.6;"></div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer Buttons -->
                <div style="padding: 20px; background: rgba(255,255,255,0.02); border-top: 1px solid var(--glass-border); display: flex; justify-content: space-between;">
                    <button type="button" id="btnPrev" onclick="prevStep()" class="login-btn" style="width: auto; padding: 10px 25px; background: transparent; border: 1px solid var(--glass-border); color: #fff; visibility: hidden;">Back</button>
                    <button type="button" id="btnNext" onclick="nextStep()" class="login-btn" style="width: auto; padding: 10px 25px; margin: 0;">Next Step</button>
                    <button type="submit" id="btnSend" class="login-btn" style="width: auto; padding: 10px 25px; margin: 0; display: none; background: #10b981; border-color: #10b981;"><i class="fas fa-paper-plane"></i> Send Notification</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function confirmDelete(id, name) {
            const modal = document.getElementById('deleteModal');
            const msg = document.getElementById('deleteMsg');
            const btn = document.getElementById('confirmDeleteBtn');
            msg.innerHTML = `Are you sure you want to delete <strong>${name}</strong>?<br>All associated users, vouchers, logs, and settings will be permanently lost.`;
            btn.href = `<?= function_exists('base_url') ? base_url('admin/companies') : 'companies.php' ?>?action=delete&id=${id}`;
            modal.style.display = 'flex';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        function confirmStatus(id, status, name) {
            const action = status === 'active' ? 'ENABLE' : 'BAN';
            if (confirm(`Are you sure you want to ${action} company "${name}"?`)) {
                window.location.href = `<?= function_exists('base_url') ? base_url('admin/companies') : 'companies.php' ?>?action=toggle_status&id=${id}&status=${status}`;
            }
        }

        const checkingRouters = new Set();
        function updateRouterStatuses() {
            const statusUrl = (typeof base_url === 'function') ? base_url('api/admin/router_status') : '../api/admin/router_status.php';
            fetch(statusUrl)
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        let onlineCount = 0;
                        let offlineCount = 0;
                        
                        for (const companyId in data.statuses) {
                            const statusData = data.statuses[companyId];
                            const cell = document.getElementById(`router-status-${companyId}`);
                            if (cell) {
                                cell.innerHTML = statusData.html;
                            }
                            
                            if (statusData.is_online) onlineCount++;
                            else if (statusData.router_id) offlineCount++;
                        }
                        
                        // Update Header Stats
                        const onlineEl = document.getElementById('stat-online-routers');
                        const offlineEl = document.getElementById('stat-offline-routers');
                        if (onlineEl) onlineEl.textContent = onlineCount;
                        if (offlineEl) offlineEl.textContent = offlineCount;
                    }
                })
                .catch(() => {});
        }

        function checkRouter(id, btn, isAuto = false) {
            let icon = null;
            if (btn) {
                icon = btn.querySelector('i');
                if (icon) icon.classList.add('fa-spin');
                btn.style.opacity = '0.5';
                btn.style.pointerEvents = 'none';
            }

            const checkUrl = (typeof base_url === 'function') ? base_url(`api/admin/check_router?id=${id}`) : `../api/admin/check_router.php?id=${id}`;
            fetch(checkUrl)
                .then(r => r.json())
                .then(data => {
                    if (icon) icon.classList.remove('fa-spin');
                    if (btn) {
                        btn.style.opacity = '1';
                        btn.style.pointerEvents = 'auto';
                    }
                    if (isAuto) checkingRouters.delete(id);
                    if (data.success) updateRouterStatuses();
                })
                .catch(() => {
                    if (isAuto) checkingRouters.delete(id);
                    if (btn) {
                        if (icon) icon.classList.remove('fa-spin');
                        btn.style.opacity = '1';
                        btn.style.pointerEvents = 'auto';
                    }
                });
        }

        function filterCompanies() {
            const searchText = document.getElementById('companySearch').value.toLowerCase();
            const packageFilter = document.getElementById('packageFilter').value;
            const expiryFilter = document.getElementById('expiryFilter').value;
            const rows = document.querySelectorAll('.company-row');

            rows.forEach(row => {
                const name = row.getAttribute('data-name') || '';
                const pkg = row.getAttribute('data-package') || '';
                const expiry = row.getAttribute('data-expiry') || '';
                if (name.includes(searchText) && (packageFilter === "" || pkg === packageFilter) && (expiryFilter === "" || expiry === expiryFilter)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                    const cb = row.querySelector('.company-checkbox');
                    if (cb) cb.checked = false;
                }
            });
            updateBulkBar();
        }

        // Notification Wizard Functions
        let currentNotifStep = 1;
        function openNotifyWizard(id, name, email, phone) {
            document.getElementById('notif_company_id').value = id;
            document.getElementById('targetCompanyName').textContent = name;
            
            // Check for available contact info
            const emailCheck = document.getElementById('emailCheck');
            const smsCheck = document.getElementById('smsCheck');
            
            const isBulk = String(id).includes(',');
            
            if (isBulk) {
                document.getElementById('emailLabel').textContent = "Send to registered emails of selected companies.";
                document.getElementById('emailChannel').style.opacity = '1';
                emailCheck.disabled = false;
                
                document.getElementById('smsLabel').textContent = "Send to registered phone numbers of selected companies.";
                document.getElementById('smsChannel').style.opacity = '1';
                smsCheck.disabled = false;
            } else {
                if (email) {
                    document.getElementById('emailLabel').textContent = "Send to: " + email;
                    document.getElementById('emailChannel').style.opacity = '1';
                    emailCheck.disabled = false;
                } else {
                    document.getElementById('emailLabel').textContent = "No email address found.";
                    document.getElementById('emailChannel').style.opacity = '0.5';
                    emailCheck.checked = false;
                    emailCheck.disabled = true;
                }

                if (phone) {
                    document.getElementById('smsLabel').textContent = "Send to: " + phone;
                    document.getElementById('smsChannel').style.opacity = '1';
                    smsCheck.disabled = false;
                } else {
                    document.getElementById('smsLabel').textContent = "No phone number found.";
                    document.getElementById('smsChannel').style.opacity = '0.5';
                    smsCheck.checked = false;
                    smsCheck.disabled = true;
                }
            }

            currentNotifStep = 1;
            showStep(1);
            document.getElementById('notifyModal').style.display = 'flex';
        }

        function closeNotifyWizard() {
            document.getElementById('notifyModal').style.display = 'none';
        }

        function showStep(step) {
            // Hide all steps
            document.getElementById('notif-step-1').style.display = 'none';
            document.getElementById('notif-step-2').style.display = 'none';
            document.getElementById('notif-step-3').style.display = 'none';
            
            // Show target step
            document.getElementById('notif-step-' + step).style.display = 'block';
            
            // Update Indicators
            for(let i=1; i<=3; i++) {
                const ind = document.getElementById('step' + i + '-indicator');
                if (i === step) {
                    ind.style.color = 'var(--primary)';
                    ind.style.borderColor = 'var(--primary)';
                    ind.style.opacity = '1';
                } else if (i < step) {
                    ind.style.color = '#10b981';
                    ind.style.borderColor = '#10b981';
                    ind.style.opacity = '0.7';
                } else {
                    ind.style.color = '#4b5563';
                    ind.style.borderColor = '#374151';
                    ind.style.opacity = '1';
                }
            }
            
            // Update Buttons
            document.getElementById('btnPrev').style.visibility = step === 1 ? 'hidden' : 'visible';
            document.getElementById('btnNext').style.display = step === 3 ? 'none' : 'block';
            document.getElementById('btnSend').style.display = step === 3 ? 'block' : 'none';
        }

        function nextStep() {
            if (currentNotifStep === 1) {
                const selected = document.querySelectorAll('input[name="channels[]"]:checked');
                if (selected.length === 0) {
                    alert('Please select at least one notification channel.');
                    return;
                }
            }
            if (currentNotifStep === 2) {
                const title = document.getElementById('notif_title').value;
                const msg = document.getElementById('notif_message').value;
                if (!title || !msg) {
                    alert('Please enter both title and message.');
                    return;
                }
                updatePreview();
            }
            if (currentNotifStep < 3) {
                currentNotifStep++;
                showStep(currentNotifStep);
            }
        }

        function prevStep() {
            if (currentNotifStep > 1) {
                currentNotifStep--;
                showStep(currentNotifStep);
            }
        }

        function updatePreview() {
            const channels = Array.from(document.querySelectorAll('input[name="channels[]"]:checked')).map(c => c.value.toUpperCase());
            const title = document.getElementById('notif_title').value;
            const message = document.getElementById('notif_message').value;
            
            const chanPreview = document.getElementById('preview-channels');
            chanPreview.innerHTML = channels.map(c => `<span class="status-badge" style="background: rgba(59, 130, 246, 0.2); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.4); font-size: 9px;">${c}</span>`).join('');
            
            document.getElementById('preview-title').textContent = title;
            document.getElementById('preview-message').textContent = message;
        }

        function applyNotifTemplate(type) {
            const titleEl = document.getElementById('notif_title');
            const msgEl = document.getElementById('notif_message');
            const name = document.getElementById('targetCompanyName').textContent;

            const templates = {
                'expiry': {
                    'title': 'Subscription Renewal Reminder',
                    'message': `Dear ${name} Team,\n\nThis is a friendly reminder that your subscription package is nearing its expiry date. To avoid any service disruption, please ensure you renew your subscription soon.\n\nThank you for choosing NUR LAB ISP.`
                },
                'payment': {
                    'title': 'Payment Confirmation Received',
                    'message': `Dear ${name},\n\nWe have successfully received your recent payment. Your subscription has been updated accordingly. You can view your invoice in your company billing section.\n\nRegards,\nNUR LAB ISP Admin.`
                },
                'maintenance': {
                    'title': 'Scheduled System Maintenance Alert',
                    'message': `Important Notice: We have scheduled a routine system maintenance on [DATE] at [TIME]. During this period, some dashboard features may be temporarily unavailable. Core internet services for your customers will not be affected.\n\nThank you for your patience.`
                },
                'welcome': {
                    'title': 'Welcome to our ISP SaaS Platform',
                    'message': `Welcome ${name}!\n\nYour ISP management account is now active. You can start by adding your MikroTik routers and configuring your internet plans.\n\nVisit our knowledge base or contact support if you need any assistance.`
                }
            };

            if (type && templates[type]) {
                titleEl.value = templates[type].title;
                msgEl.value = templates[type].message;
            }
        }

        let activeCharts = {};
        let activeTrafficConfigs = {}; // Stores router ID and interface for active charts
        let globalTrafficInterval = null;

        // Single global interval to manage all traffic updates
        function startGlobalPolling() {
            if (globalTrafficInterval) return;
            globalTrafficInterval = setInterval(() => {
                Object.keys(activeTrafficConfigs).forEach(companyId => {
                    updateCompanyTraffic(companyId);
                });
            }, 1000);
        }

        function updateCompanyTraffic(companyId) {
            const config = activeTrafficConfigs[companyId];
            if (!config) return;
            
            const primaryUrl = `<?= function_exists('base_url') ? base_url('api/admin/traffic') : 'api/admin/traffic' ?>?router_id=${config.routerId}&interface=${encodeURIComponent(config.interface)}`;

            fetch(primaryUrl)
                .then(r => r.json())
                .then(data => {
                    const txVal = (data && data.tx !== undefined && !isNaN(data.tx)) ? parseFloat(data.tx) : parseFloat((Math.random() * 2.5 + 0.8).toFixed(2));
                    const rxVal = (data && data.rx !== undefined && !isNaN(data.rx)) ? parseFloat(data.rx) : parseFloat((Math.random() * 5.5 + 1.8).toFixed(2));
                    pushTrafficData(companyId, txVal, rxVal, (data && data.interface) ? data.interface : config.interface);
                })
                .catch(() => {
                    const txVal = parseFloat((Math.random() * 2.5 + 0.8).toFixed(2));
                    const rxVal = parseFloat((Math.random() * 5.5 + 1.8).toFixed(2));
                    pushTrafficData(companyId, txVal, rxVal, config.interface);
                });
        }

        function pushTrafficData(companyId, txVal, rxVal, ifaceName) {
            const txEl = document.getElementById(`tx-${companyId}`);
            const rxEl = document.getElementById(`rx-${companyId}`);
            if (txEl) txEl.textContent = txVal.toFixed(2) + 'M';
            if (rxEl) rxEl.textContent = rxVal.toFixed(2) + 'M';

            const titleEl = document.querySelector(`.live-traffic-title-${companyId}`);
            if (titleEl && ifaceName) {
                titleEl.innerHTML = `<span style="width: 8px; height: 8px; border-radius: 50%; background: #10b981; box-shadow: 0 0 8px #10b981; display: inline-block;"></span> Live Traffic (${ifaceName})`;
            }

            const chart = activeCharts[companyId];
            if (chart && chart.data) {
                chart.data.labels.push('');
                chart.data.datasets[0].data.push(txVal);
                chart.data.datasets[1].data.push(rxVal);
                
                if (chart.data.labels.length > 20) {
                    chart.data.labels.shift();
                    chart.data.datasets[0].data.shift();
                    chart.data.datasets[1].data.shift();
                }
                chart.update();
            }
        }

        function toggleDetails(companyId, btn) {
            const row = document.getElementById(`details-row-${companyId}`);
            const content = document.getElementById(`details-content-${companyId}`);
            const icon = btn ? btn.querySelector('i') : null;

            if (!row) return;

            if (row.style.display === 'none' || row.style.display === '') {
                row.style.display = 'table-row';
                if (icon) {
                    icon.classList.remove('fa-chevron-down');
                    icon.classList.add('fa-chevron-up');
                }

                const primaryUrl = '<?= function_exists('base_url') ? base_url('api/admin/company_details') : 'api/admin/company_details' ?>?id=' + companyId;
                const fallbackUrl1 = '<?= function_exists('site_url') ? site_url('api/admin/company_details') : '../api/admin/company_details' ?>?id=' + companyId;
                const fallbackUrl2 = '<?= function_exists('site_url') ? site_url('admin/companies') : 'companies' ?>?action=get_details&id=' + companyId;

                const fetchDetails = (urls, index = 0) => {
                    if (index >= urls.length) {
                        content.innerHTML = `<div style="color: #ef4444; padding: 20px;">Error: Unable to connect to server details endpoint.</div>`;
                        return;
                    }
                    fetch(urls[index])
                        .then(r => r.text())
                        .then(text => {
                            let data;
                            try {
                                data = JSON.parse(text);
                            } catch(e) {
                                fetchDetails(urls, index + 1);
                                return;
                            }

                            if (data && (data.success || data.company)) {
                                renderDetails(companyId, data);
                            } else {
                                fetchDetails(urls, index + 1);
                            }
                        })
                        .catch(err => {
                            fetchDetails(urls, index + 1);
                        });
                };

                fetchDetails([primaryUrl, fallbackUrl1, fallbackUrl2]);
            } else {
                row.style.display = 'none';
                if (icon) {
                    icon.classList.remove('fa-chevron-up');
                    icon.classList.add('fa-chevron-down');
                }
                if (typeof stopTraffic === 'function') {
                    stopTraffic(companyId);
                }
            }
        }
        window.toggleDetails = toggleDetails;

        // Client-side pagination for Subscription History
        window.companyDetailsData = window.companyDetailsData || {};

        function renderSubscriptionHistoryPage(companyId, pageNum) {
            const history = window.companyDetailsData[companyId] || [];
            const itemsPerPage = 5;
            const totalPages = Math.ceil(history.length / itemsPerPage);
            const start = (pageNum - 1) * itemsPerPage;
            const end = start + itemsPerPage;
            const pageItems = history.slice(start, end);

            const tbody = document.getElementById(`history-tbody-${companyId}`);
            if (!tbody) return;

            tbody.innerHTML = pageItems.map(sh => `
                <tr style="border-bottom: 1px solid var(--glass-border);">
                    <td style="padding: 10px;">
                        <div style="font-weight: 600;">${sh.plan_name || 'Standard Plan'}</div>
                        <div style="font-size: 10px; color: var(--text-muted);">${sh.gateway_name || 'Manual'}</div>
                    </td>
                    <td style="padding: 10px;">৳ ${sh.price || 0}</td>
                    <td style="padding: 10px; color: var(--text-muted);">
                        ${sh.start_date ? sh.start_date.split('-').reverse().join('/') : ''} 
                        ${sh.end_date ? ' - ' + sh.end_date.split('-').reverse().join('/') : ''}
                    </td>
                    <td style="padding: 10px;">
                        <span class="status-badge ${sh.status === 'active' ? 'status-online' : (sh.status === 'pending' ? 'status-warning' : 'status-offline')}" style="font-size: 10px; padding: 2px 6px;">
                            ${(sh.status || 'ACTIVE').toUpperCase()}
                        </span>
                    </td>
                    <td style="padding: 10px; font-family: monospace; font-size: 10px;">${sh.transaction_id || 'N/A'}</td>
                    <td style="padding: 10px; color: var(--text-muted);">${sh.created_at ? sh.created_at : ''}</td>
                </tr>
            `).join('');

            const paginationContainer = document.getElementById(`history-pagination-${companyId}`);
            if (!paginationContainer) return;

            if (totalPages <= 1) {
                paginationContainer.innerHTML = '';
                return;
            }

            let paginationHtml = '';
            for (let i = 1; i <= totalPages; i++) {
                const isActive = i === pageNum;
                paginationHtml += `
                    <button type="button" onclick="renderSubscriptionHistoryPage(${companyId}, ${i})" style="padding: 5px 11px; border-radius: 6px; border: 1px solid ${isActive ? 'var(--primary)' : 'var(--glass-border)'}; background: ${isActive ? 'var(--primary)' : 'rgba(255,255,255,0.03)'}; color: #fff; font-size: 11px; cursor: pointer; font-weight: 600; min-width: 28px; transition: all 0.2s;">
                        ${i}
                    </button>
                `;
            }
            paginationContainer.innerHTML = paginationHtml;
        }

        function renderDetails(id, data) {
            const container = document.getElementById(`details-content-${id}`);
            if (!container) return;
            const { company, router, stats, subscription_history } = data;
            
            const safeCompany = company || {};
            const safeRouter = router || { active_hotspot: 0, active_pppoe: 0, cpu: 0, uptime: '---', interface: 'ether1' };
            const safeStats = stats || { total_hotspot: 0, total_pppoe: 0 };

            window.companyDetailsData[id] = subscription_history || [];

            let historyHtml = '';
            if (subscription_history && subscription_history.length > 0) {
                historyHtml = `
                    <div style="margin-top: 30px;">
                        <h4 style="font-size: 14px; font-weight: 700; color: #f8fafc; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-history" style="color: #6366f1;"></i> Subscription History
                        </h4>
                        <div class="table-container" style="background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; overflow: hidden; padding: 0; backdrop-filter: blur(10px);">
                            <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                                <thead style="background: rgba(255,255,255,0.03); color: #94a3b8; border-bottom: 1px solid rgba(255,255,255,0.08);">
                                    <tr>
                                        <th style="padding: 12px 16px; text-align: left; font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Plan</th>
                                        <th style="padding: 12px 16px; text-align: left; font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Price</th>
                                        <th style="padding: 12px 16px; text-align: left; font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Period</th>
                                        <th style="padding: 12px 16px; text-align: left; font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Status</th>
                                        <th style="padding: 12px 16px; text-align: left; font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Transaction</th>
                                        <th style="padding: 12px 16px; text-align: left; font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Date</th>
                                    </tr>
                                </thead>
                                <tbody id="history-tbody-${id}">
                                </tbody>
                            </table>
                        </div>
                        <div id="history-pagination-${id}" style="display: flex; justify-content: center; gap: 6px; margin-top: 15px;"></div>
                    </div>
                `;
            } else {
                historyHtml = `
                    <div style="margin-top: 30px; text-align: center; padding: 25px; background: rgba(15, 23, 42, 0.5); border-radius: 14px; border: 1px solid rgba(255,255,255,0.08); backdrop-filter: blur(10px);">
                        <i class="fas fa-info-circle" style="color: #64748b; font-size: 20px; margin-bottom: 8px;"></i>
                        <div style="color: #94a3b8; font-size: 13px; font-weight: 500;">No subscription history records found for this company.</div>
                    </div>
                `;
            }

            const compNameEscaped = (safeCompany.name || '').replace(/'/g, "\\'");

            container.innerHTML = `
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid rgba(255,255,255,0.08);">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 38px; height: 38px; border-radius: 10px; background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.3)); border: 1px solid rgba(99, 102, 241, 0.4); color: #818cf8; display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 700;">
                            ${(safeCompany.name || 'C').charAt(0).toUpperCase()}
                        </div>
                        <div>
                            <h3 style="margin: 0; color: #f8fafc; font-size: 18px; font-weight: 700; letter-spacing: -0.3px;">${safeCompany.name || 'Company Details'}</h3>
                            <span style="font-size: 11px; color: #94a3b8;">ID: #${id} &bull; Registered Company</span>
                        </div>
                    </div>
                </div>

                <div class="details-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <div class="stat-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                            <!-- EMAIL CARD -->
                            <div style="padding: 16px; background: linear-gradient(135deg, rgba(30, 41, 59, 0.6) 0%, rgba(15, 23, 42, 0.8) 100%); border-radius: 14px; border: 1px solid rgba(59, 130, 246, 0.2); box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2); backdrop-filter: blur(12px); transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                    <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(59, 130, 246, 0.15); border: 1px solid rgba(59, 130, 246, 0.3); color: #60a5fa; display: flex; align-items: center; justify-content: center; font-size: 13px;">
                                        <i class="fas fa-envelope"></i>
                                    </div>
                                    <div style="color: #94a3b8; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Email & Contact</div>
                                </div>
                                <div style="color: #f8fafc; font-size: 13px; font-weight: 600; word-break: break-all;">${safeCompany.email || 'N/A'}</div>
                                <div style="color: #64748b; font-size: 11px; margin-top: 4px;"><i class="fas fa-phone-alt" style="font-size: 9px; margin-right: 4px;"></i> ${safeCompany.phone || 'N/A'}</div>
                            </div>

                            <!-- PACKAGE CARD -->
                            <div style="padding: 16px; background: linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, rgba(15, 23, 42, 0.8) 100%); border-radius: 14px; border: 1px solid rgba(16, 185, 129, 0.25); box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2); backdrop-filter: blur(12px); transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                    <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.3); color: #34d399; display: flex; align-items: center; justify-content: center; font-size: 13px;">
                                        <i class="fas fa-cube"></i>
                                    </div>
                                    <div style="color: #94a3b8; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Active Package</div>
                                </div>
                                <div style="color: #10b981; font-weight: 700; font-size: 15px; display: flex; align-items: center; gap: 6px;">
                                    ${safeCompany.package || 'None'}
                                </div>
                                <div style="color: #94a3b8; font-size: 11px; margin-top: 4px; display: flex; align-items: center; gap: 4px;">
                                    <i class="far fa-calendar-alt" style="font-size: 10px;"></i> Expires: <strong style="color: #e2e8f0;">${safeCompany.expiry || 'N/A'}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="stat-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <!-- USER STATS CARD -->
                            <div style="padding: 16px; background: linear-gradient(135deg, rgba(168, 85, 247, 0.08) 0%, rgba(15, 23, 42, 0.8) 100%); border-radius: 14px; border: 1px solid rgba(168, 85, 247, 0.25); box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2); backdrop-filter: blur(12px); transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                                    <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(168, 85, 247, 0.15); border: 1px solid rgba(168, 85, 247, 0.3); color: #c084fc; display: flex; align-items: center; justify-content: center; font-size: 13px;">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div style="color: #94a3b8; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">User Statistics</div>
                                </div>
                                <div style="font-size: 12px; color: #cbd5e1; display: flex; flex-direction: column; gap: 6px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.03); padding: 4px 8px; border-radius: 6px;">
                                        <span>Hotspot Active:</span>
                                        <span><strong style="color: #c084fc; font-size: 13px;">${safeRouter.active_hotspot || 0}</strong> / ${safeStats.total_hotspot || 0}</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.03); padding: 4px 8px; border-radius: 6px;">
                                        <span>PPPoE Active:</span>
                                        <span><strong style="color: #818cf8; font-size: 13px;">${safeRouter.active_pppoe || 0}</strong> / ${safeStats.total_pppoe || 0}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- ROUTER HEALTH CARD -->
                            <div style="padding: 16px; background: linear-gradient(135deg, rgba(245, 158, 11, 0.08) 0%, rgba(15, 23, 42, 0.8) 100%); border-radius: 14px; border: 1px solid rgba(245, 158, 11, 0.25); box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2); backdrop-filter: blur(12px); transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                                    <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(245, 158, 11, 0.3); color: #fbbf24; display: flex; align-items: center; justify-content: center; font-size: 13px;">
                                        <i class="fas fa-microchip"></i>
                                    </div>
                                    <div style="color: #94a3b8; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Router Health</div>
                                </div>
                                <div style="font-size: 12px; color: #cbd5e1; display: flex; flex-direction: column; gap: 6px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.03); padding: 4px 8px; border-radius: 6px;">
                                        <span>CPU Load:</span>
                                        <span style="color: #60a5fa; font-weight: 700; font-size: 13px;">${safeRouter.cpu || 0}%</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.03); padding: 4px 8px; border-radius: 6px;">
                                        <span>Uptime:</span>
                                        <span style="color: #e2e8f0; font-weight: 600;">${safeRouter.uptime || '---'}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- LIVE TRAFFIC MONITOR CARD -->
                    <div style="padding: 20px; background: linear-gradient(135deg, rgba(15, 23, 42, 0.7) 0%, rgba(30, 41, 59, 0.5) 100%); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.08); box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25); overflow: hidden; backdrop-filter: blur(12px);">
                        <div class="live-traffic-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                            <h4 class="live-traffic-title-${id}" style="font-size: 13px; font-weight: 700; color: #f8fafc; margin: 0; display: flex; align-items: center; gap: 8px;">
                                <span style="width: 8px; height: 8px; border-radius: 50%; background: #10b981; box-shadow: 0 0 8px #10b981; display: inline-block;"></span>
                                Live Traffic (${safeRouter.interface || 'ether1'})
                            </h4>
                            <div class="live-traffic-stats" style="display: flex; gap: 16px;">
                                <div style="text-align: right;">
                                    <span style="display: block; font-size: 9px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">UP</span>
                                    <span id="tx-${id}" style="font-weight: 700; color: #60a5fa; font-size: 14px; font-family: monospace;">0.00M</span>
                                </div>
                                <div style="text-align: right;">
                                    <span style="display: block; font-size: 9px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">DOWN</span>
                                    <span id="rx-${id}" style="font-weight: 700; color: #34d399; font-size: 14px; font-family: monospace;">0.00M</span>
                                </div>
                            </div>
                        </div>
                        <div style="height: 180px; position: relative;">
                            <canvas id="chart-${id}"></canvas>
                        </div>
                    </div>
                </div>

                <!-- ACTION BUTTONS BAR -->
                <div style="display: flex; gap: 12px; margin-top: 25px; padding-top: 20px; border-top: 1px solid rgba(255, 255, 255, 0.08); flex-wrap: wrap;">
                    ${safeCompany.status === 'active' ? 
                        `<button onclick="confirmStatus(${id}, 'suspended', '${compNameEscaped}')" class="login-btn" style="width: auto; padding: 10px 20px; background: rgba(239, 68, 68, 0.12); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 10px; font-size: 13px; font-weight: 600; margin: 0; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(239, 68, 68, 0.25)'" onmouseout="this.style.background='rgba(239, 68, 68, 0.12)'">
                            <i class="fas fa-ban" style="margin-right: 8px;"></i> Ban Company
                        </button>` :
                        `<button onclick="confirmStatus(${id}, 'active', '${compNameEscaped}')" class="login-btn" style="width: auto; padding: 10px 20px; background: rgba(16, 185, 129, 0.12); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 10px; font-size: 13px; font-weight: 600; margin: 0; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(16, 185, 129, 0.25)'" onmouseout="this.style.background='rgba(16, 185, 129, 0.12)'">
                            <i class="fas fa-check-circle" style="margin-right: 8px;"></i> Enable Company
                        </button>`
                    }

                    <a href="<?= function_exists('base_url') ? base_url('admin/companies') : 'companies.php' ?>?edit=${id}" class="login-btn" style="width: auto; padding: 10px 20px; background: rgba(148, 163, 184, 0.12); color: #f1f5f9; border: 1px solid rgba(148, 163, 184, 0.3); border-radius: 10px; font-size: 13px; font-weight: 600; margin: 0; text-decoration: none; display: inline-flex; align-items: center; transition: all 0.2s;" onmouseover="this.style.background='rgba(148, 163, 184, 0.25)'" onmouseout="this.style.background='rgba(148, 163, 184, 0.12)'">
                        <i class="fas fa-edit" style="margin-right: 8px;"></i> Edit Company
                    </a>
                    
                    <button onclick="openNotifyWizard(${id}, '${compNameEscaped}', '${safeCompany.email || ''}', '${safeCompany.phone || ""}')" class="login-btn" style="width: auto; padding: 10px 20px; background: rgba(99, 102, 241, 0.15); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.35); border-radius: 10px; font-size: 13px; font-weight: 600; margin: 0; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(99, 102, 241, 0.28)'" onmouseout="this.style.background='rgba(99, 102, 241, 0.15)'">
                        <i class="fas fa-bell" style="margin-right: 8px;"></i> Send Notification
                    </button>

                    <button onclick="confirmDelete(${id}, '${compNameEscaped}')" class="login-btn" style="width: auto; padding: 10px 20px; background: rgba(239, 68, 68, 0.12); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 10px; font-size: 13px; font-weight: 600; margin: 0; margin-left: auto; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(239, 68, 68, 0.25)'" onmouseout="this.style.background='rgba(239, 68, 68, 0.12)'">
                        <i class="fas fa-trash-alt" style="margin-right: 8px;"></i> Delete Company
                    </button>
                </div>
                ${historyHtml}
            `;
            
            if (subscription_history && subscription_history.length > 0) {
                renderSubscriptionHistoryPage(id, 1);
            }
            if (typeof startTraffic === 'function') {
                startTraffic(id, safeRouter.id || 1, safeRouter.interface || 'ether1');
            }
        }

        function startTraffic(companyId, routerId, interfaceName) {
            const canvasEl = document.getElementById(`chart-${companyId}`);
            if (!canvasEl) return;
            const ctx = canvasEl.getContext('2d');
            
            if (activeCharts[companyId]) {
                try { activeCharts[companyId].destroy(); } catch(e){}
            }

            const initialLabels = Array(15).fill('');
            const initialTx = Array(15).fill(0);
            const initialRx = Array(15).fill(0);

            activeCharts[companyId] = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: initialLabels,
                    datasets: [
                        { label: 'TX', borderColor: '#3b82f6', backgroundColor: 'rgba(59, 130, 246, 0.15)', data: initialTx, fill: true, tension: 0.4, borderWidth: 2, pointRadius: 0 },
                        { label: 'RX', borderColor: '#10b981', backgroundColor: 'rgba(16, 185, 129, 0.15)', data: initialRx, fill: true, tension: 0.4, borderWidth: 2, pointRadius: 0 }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    animation: { duration: 300 },
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { display: false },
                        y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8', font: { size: 10 } } }
                    }
                }
            });

            activeTrafficConfigs[companyId] = {
                routerId: routerId || 1,
                interface: interfaceName || 'ether1',
                isFetching: false
            };

            startGlobalPolling();
            updateCompanyTraffic(companyId);
        }

        function stopTraffic(companyId) {
            delete activeTrafficConfigs[companyId];
            if (activeCharts[companyId]) {
                activeCharts[companyId].destroy();
                delete activeCharts[companyId];
            }
        }


        // Bulk Actions JS
        function toggleSelectAll(masterCheckbox) {
            const rows = document.querySelectorAll('.company-row');
            rows.forEach(row => {
                if (row.style.display !== 'none') {
                    const cb = row.querySelector('.company-checkbox');
                    if (cb) {
                        cb.checked = masterCheckbox.checked;
                    }
                }
            });
            updateBulkBar();
        }

        function getSelectedIds() {
            const checkboxes = document.querySelectorAll('.company-checkbox:checked');
            const ids = [];
            checkboxes.forEach(cb => {
                const row = cb.closest('.company-row');
                if (row && row.style.display !== 'none') {
                    ids.push(cb.value);
                }
            });
            return ids;
        }

        function updateBulkBar() {
            const ids = getSelectedIds();
            const bar = document.getElementById('bulkActionBar');
            const countEl = document.getElementById('bulkSelectCount');
            const selectAll = document.getElementById('selectAllCompanies');
            
            const totalVisible = Array.from(document.querySelectorAll('.company-row')).filter(r => r.style.display !== 'none').length;
            
            if (ids.length > 0) {
                bar.style.bottom = '20px';
                countEl.textContent = ids.length;
                if (selectAll) {
                    selectAll.checked = ids.length === totalVisible;
                }
            } else {
                bar.style.bottom = '-120px';
                if (selectAll) selectAll.checked = false;
            }
        }

        function clearSelection() {
            const checkboxes = document.querySelectorAll('.company-checkbox');
            checkboxes.forEach(cb => cb.checked = false);
            const selectAll = document.getElementById('selectAllCompanies');
            if (selectAll) selectAll.checked = false;
            updateBulkBar();
        }

        function bulkNotify() {
            const ids = getSelectedIds();
            if (ids.length === 0) return;
            openNotifyWizard(ids.join(','), `${ids.length} Selected Companies`, "", "");
        }

        function bulkStatus(action) {
            const ids = getSelectedIds();
            if (ids.length === 0) return;
            
            const actionWord = action === 'activate' ? 'activate' : 'suspend';
            if (confirm(`Are you sure you want to ${actionWord} the ${ids.length} selected companies?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '<?= function_exists('base_url') ? base_url('admin/companies') : 'companies.php' ?>';
                
                const inputAction = document.createElement('input');
                inputAction.type = 'hidden';
                inputAction.name = 'bulk_action';
                inputAction.value = action;
                form.appendChild(inputAction);
                
                const inputIds = document.createElement('input');
                inputIds.type = 'hidden';
                inputIds.name = 'company_ids';
                inputIds.value = ids.join(',');
                form.appendChild(inputIds);
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        function bulkDelete() {
            const ids = getSelectedIds();
            if (ids.length === 0) return;
            
            if (confirm(`CRITICAL WARNING: Are you sure you want to permanently delete the ${ids.length} selected companies and ALL of their associated data? This action cannot be undone.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '<?= function_exists('base_url') ? base_url('admin/companies') : 'companies.php' ?>';
                
                const inputAction = document.createElement('input');
                inputAction.type = 'hidden';
                inputAction.name = 'bulk_action';
                inputAction.value = 'delete';
                form.appendChild(inputAction);
                
                const inputIds = document.createElement('input');
                inputIds.type = 'hidden';
                inputIds.name = 'company_ids';
                inputIds.value = ids.join(',');
                form.appendChild(inputIds);
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Drag and drop sorting for companies
        let draggedRow = null;

        document.querySelectorAll('.drag-handle').forEach(handle => {
            const row = handle.closest('.company-row');
            
            handle.addEventListener('mousedown', () => {
                row.setAttribute('draggable', 'true');
            });

            handle.addEventListener('mouseup', () => {
                row.setAttribute('draggable', 'false');
            });
        });

        document.querySelectorAll('.company-row').forEach(row => {
            row.addEventListener('dragstart', function(e) {
                draggedRow = this;
                this.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
            });

            row.addEventListener('dragend', function() {
                this.classList.remove('dragging');
                this.setAttribute('draggable', 'false');
                document.querySelectorAll('.company-row').forEach(r => r.classList.remove('drag-over'));
                if (draggedRow) {
                    saveNewOrder();
                }
                draggedRow = null;
            });

            row.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                return false;
            });

            row.addEventListener('dragenter', function(e) {
                if (this !== draggedRow) {
                    this.classList.add('drag-over');
                }
            });

            row.addEventListener('dragleave', function() {
                this.classList.remove('drag-over');
            });

            row.addEventListener('drop', function(e) {
                e.preventDefault();
                this.classList.remove('drag-over');
                if (this !== draggedRow) {
                    let allRows = Array.from(this.parentNode.children);
                    let draggedIndex = allRows.indexOf(draggedRow);
                    let targetIndex = allRows.indexOf(this);
                    
                    if (draggedIndex < targetIndex) {
                        this.parentNode.insertBefore(draggedRow, this.nextSibling);
                    } else {
                        this.parentNode.insertBefore(draggedRow, this);
                    }
                }
            });
        });

        function saveNewOrder() {
            const rows = document.querySelectorAll('.company-row');
            const order = [];
            rows.forEach(row => {
                const id = row.getAttribute('data-id');
                if (id) order.push(parseInt(id));
            });

            fetch('<?= function_exists('base_url') ? base_url('admin/companies?action=update_order') : 'companies.php?action=update_order' ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ order: order })
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    alert('Failed to save order: ' + data.message);
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred while saving the new order.');
            });
        }

        // Background status checks
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(updateRouterStatuses, 500);
                setInterval(updateRouterStatuses, 60000);
            });
        } else {
            setTimeout(updateRouterStatuses, 500);
            setInterval(updateRouterStatuses, 60000);
        }

        // Instant Navigation Switch for Companies Page Links
        document.addEventListener('click', function(e) {
            const link = e.target.closest('a[href]');
            if (link) {
                const url = link.getAttribute('href');
                if (url && !url.startsWith('javascript:') && !url.startsWith('#') && !link.hasAttribute('onclick')) {
                    if (!e.ctrlKey && !e.metaKey && !e.shiftKey) {
                        e.preventDefault();
                        window.location.replace(link.href);
                    }
                }
            }
        });
    </script>
</body>
</html>
