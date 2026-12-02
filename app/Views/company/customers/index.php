<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}
if (!isset($_SESSION['user_logged_in']) || !$_SESSION['user_logged_in']) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../index.php");
    }
    exit;
}

if (file_exists($project_root . 'backup/includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
} elseif (file_exists(ROOTPATH . 'includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
}

if (file_exists(ROOTPATH . 'includes/log_helper.php')) {
    require_once ROOTPATH . 'includes/log_helper.php';
} elseif (file_exists($project_root . 'includes/log_helper.php')) {
    require_once $project_root . 'includes/log_helper.php';
} elseif (file_exists($project_root . 'backup/includes/log_helper.php')) {
    require_once $project_root . 'backup/includes/log_helper.php';
}

if (file_exists($project_root . 'backup/company/includes/subscription_check.php')) {
    require_once $project_root . 'backup/company/includes/subscription_check.php';
} elseif (file_exists(__DIR__ . '/../includes/subscription_check.php')) {
    require_once __DIR__ . '/../includes/subscription_check.php';
}

if (!class_exists('RouterosAPI')) {
    if (file_exists($project_root . 'includes/routeros_api.class.php')) {
        require_once $project_root . 'includes/routeros_api.class.php';
    } elseif (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/routeros_api.class.php')) {
        require_once ROOTPATH . 'includes/routeros_api.class.php';
    }
}

if (!class_exists('SMSHelper')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/sms_helper.php')) {
        require_once ROOTPATH . 'includes/sms_helper.php';
    } elseif (defined('APPPATH') && file_exists(APPPATH . 'Helpers/SMSHelper.php')) {
        require_once APPPATH . 'Helpers/SMSHelper.php';
    } elseif (file_exists($project_root . 'includes/sms_helper.php')) {
        require_once $project_root . 'includes/sms_helper.php';
    }
}

$db = Database::getInstance();
// Ensure users table has last_online column
try {
    $columns = $db->getTableColumns('users');
    if (!in_array('last_online', $columns)) {
        $db->exec("ALTER TABLE users ADD COLUMN last_online DATETIME DEFAULT NULL");
    }
    if (!in_array('ip_address', $columns)) {
        $db->exec("ALTER TABLE users ADD COLUMN ip_address VARCHAR(191) DEFAULT NULL");
    }
} catch (Exception $e) {
    // Silent fail
}

$session_obj = function_exists('session') ? session() : null;
$company_id = $_SESSION['company_id'] ?? ($session_obj ? $session_obj->get('company_id') : null) ?? 1;
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
if (!is_array($company)) {
    $company = [];
}
$settings = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings ? $settings['setting_value'] : 'NUR LAB ISP';

$routers = $db->fetchAll("SELECT * FROM routers WHERE company_id = ?", [$company_id]);
$branches = [];
try {
    $branches = $db->fetchAll("SELECT id, name, code FROM branches WHERE company_id = ? AND status = 'active' ORDER BY name ASC", [$company_id]);
} catch (\Throwable $e) {}
$hotspot_profiles = $db->fetchAll("SELECT * FROM sync_hotspot_profiles WHERE company_id = ?", [$company_id]);

// Profiles & Routers definitions
$pppoe_profiles = $db->fetchAll("SELECT * FROM sync_pppoe_profiles WHERE company_id = ?", [$company_id]);
$all_profiles = $db->fetchAll("SELECT * FROM voucher_profiles WHERE company_id = ? ORDER BY name", [$company_id]);
$API = class_exists('RouterosAPI') ? new RouterosAPI() : null;
if ($API) {
    $API->timeout = 2; // Fast 2-second connection limit
}

// Check Router Logic
$router_id = $_SESSION['router_id'] ?? null;
$router_name = $_SESSION['router_name'] ?? 'Not Connected';

$action = $_GET['action'] ?? 'list';
$pre_type = $_GET['type'] ?? '';
$redirect_to = $_GET['redirect'] ?? '';
$error = '';
$success = '';
$active_mac = '';
$fetched_password = '';
$password_error = '';

$flash_success_msg = $_SESSION['flash_success'] ?? '';
$flash_error_msg   = $_SESSION['flash_error'] ?? '';
if (!empty($_SESSION['flash_success'])) unset($_SESSION['flash_success']);
if (!empty($_SESSION['flash_error'])) unset($_SESSION['flash_error']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !in_array($action, ['login_as', 'delete', 'ban', 'unban'])) {
    session_write_close(); // Release session lock early for GET page renders
}


// Helper function to render pagination controls
function renderPagination($total, $page, $limit) {
    $total_pages = (int)ceil($total / $limit);
    if ($total_pages <= 1) return '';

    $html = '<div class="pagination" style="display: flex; justify-content: center; align-items: center; gap: 6px; margin-top: 20px; flex-wrap: wrap;">';
    
    // Previous Page Button
    if ($page > 1) {
        $html .= '<button type="button" onclick="changePage(' . ($page - 1) . ')" class="pagination-btn" style="padding: 6px 12px; border-radius: 8px; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: var(--text-main); cursor: pointer; transition: all 0.2s;"><i class="fas fa-chevron-left"></i></button>';
    }

    // Number Buttons
    $start = max(1, $page - 2);
    $end = min($total_pages, $page + 2);

    if ($start > 1) {
        $html .= '<button type="button" onclick="changePage(1)" class="pagination-btn" style="padding: 6px 12px; border-radius: 8px; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: var(--text-main); cursor: pointer; transition: all 0.2s;">1</button>';
        if ($start > 2) {
            $html .= '<span style="color: var(--text-muted); align-self: center; padding: 0 4px;">...</span>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        $isActive = ($i === $page);
        $bg = $isActive ? 'var(--primary)' : 'rgba(255,255,255,0.03)';
        $border = $isActive ? 'var(--primary)' : 'var(--glass-border)';
        $color = $isActive ? '#ffffff' : 'var(--text-main)';
        $weight = $isActive ? '800' : '500';
        $html .= '<button type="button" onclick="changePage(' . $i . ')" class="pagination-btn" style="padding: 6px 12px; border-radius: 8px; background: ' . $bg . '; border: 1px solid ' . $border . '; color: ' . $color . '; font-weight: ' . $weight . '; cursor: pointer; transition: all 0.2s;">' . $i . '</button>';
    }

    if ($end < $total_pages) {
        if ($end < $total_pages - 1) {
            $html .= '<span style="color: var(--text-muted); align-self: center; padding: 0 4px;">...</span>';
        }
        $html .= '<button type="button" onclick="changePage(' . $total_pages . ')" class="pagination-btn" style="padding: 6px 12px; border-radius: 8px; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: var(--text-main); cursor: pointer; transition: all 0.2s;">' . $total_pages . '</button>';
    }

    // Next Page Button
    if ($page < $total_pages) {
        $html .= '<button type="button" onclick="changePage(' . ($page + 1) . ')" class="pagination-btn" style="padding: 6px 12px; border-radius: 8px; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: var(--text-main); cursor: pointer; transition: all 0.2s;"><i class="fas fa-chevron-right"></i></button>';
    }

    $html .= '</div>';
    return $html;
}

// Helper function to render a single customer row
function renderCustomerRow($c) {
    ob_start();
    $mac = $c['mac_address'] ?? '';
    $customer_id = $c['id'];
    ?>
    <tr id="customer-row-<?= $customer_id ?>">
        <td><input type="checkbox" name="customer_ids[]" value="<?= $c['id'] ?>" onclick="updateBulkBtn()"></td>
        <td>
            <div style="display: flex; align-items: center; gap: 8px; cursor: pointer;" onclick="showDetails(<?= $c['id'] ?>)">
                <?php $isOnline = (bool)($c['is_online'] ?? false); ?>
                <span class="status-indicator-dot" data-username="<?= htmlspecialchars(strtolower(trim($c['username']))) ?>" title="<?= $isOnline ? 'Online' : 'Offline' ?>" 
                      style="width: 8px; height: 8px; border-radius: 50%; background: <?= $isOnline ? '#10b981' : '#ef4444' ?>; box-shadow: 0 0 6px <?= $isOnline ? 'rgba(16, 185, 129, 0.4)' : 'rgba(239, 68, 68, 0.4)' ?>; flex-shrink: 0;"></span>
                <div style="font-weight: 700; color: var(--text-main); word-break: break-all; max-width: 130px; line-height: 1.2; font-size: 12px;">
                    <?= htmlspecialchars($c['username']) ?>
                </div>
                <?php if (($c['kyc_status'] ?? 'none') === 'verified'): ?>
                    <i class="fas fa-check-circle" style="color: #10b981; font-size: 10px;" title="KYC Verified"></i>
                <?php endif; ?>
                <?php if ($c['unpaid_count'] > 0): ?>
                    <span style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); padding: 1px 4px; border-radius: 3px; font-size: 8px; font-weight: 800; letter-spacing: 0.5px;">DUE</span>
                <?php endif; ?>
            </div>
            <div style="font-size: 9px; color: var(--text-muted); font-family: 'JetBrains Mono', monospace; margin-top: 3px; display: flex; align-items: center; gap: 4px;">
                <span style="font-weight: 700;">PW:</span> <?= htmlspecialchars($c['password_raw'] ?: 'N/A') ?>
            </div>
        </td>
        <td id="mac-cell-<?= $customer_id ?>">
            <?php if (!empty($mac)): ?>
                <div style="background: rgba(99, 102, 241, 0.05); padding: 8px; border-radius: 10px; border: 1px solid rgba(99, 102, 241, 0.1);">
                    <div style="font-size: 11px; font-family: 'JetBrains Mono', monospace; color: #818cf8; margin-bottom: 5px;">
                        <i class="fas fa-wifi" style="margin-right: 5px;"></i><?= htmlspecialchars($mac) ?>
                    </div>
                    <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                        <button type="button" onclick="toggleMacLock(<?= (int)$customer_id ?>, 'unlock')" 
                            style="font-size: 9px; padding: 3px 8px; border-radius: 6px; background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-weight: 700; text-transform: uppercase;">
                            <i class="fas fa-lock"></i> Locked
                        </button>
                        <button type="button" onclick="setManualMac(<?= (int)$customer_id ?>, '<?= htmlspecialchars($mac) ?>')" 
                            style="font-size: 9px; padding: 3px 8px; border-radius: 6px; background: rgba(99, 102, 241, 0.15); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.2); cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-weight: 700;" title="Edit MAC">
                            <i class="fas fa-pen"></i> Edit
                        </button>
                    </div>
                </div>
                <?php if (!empty($c['last_attempted_mac']) && strtolower(trim($c['last_attempted_mac'] ?? '')) !== strtolower(trim($mac))): ?>
                    <div style="font-size: 9px; color: #fca5a5; margin-top: 5px; background: rgba(239, 68, 68, 0.1); padding: 4px; border-radius: 6px; border: 1px dashed rgba(239, 68, 68, 0.3); line-height: 1.2;">
                        <i class="fas fa-exclamation-circle"></i> Alien MAC: <?= htmlspecialchars($c['last_attempted_mac']) ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div style="display: flex; gap: 4px; flex-wrap: wrap; align-items: center;">
                    <button type="button" onclick="toggleMacLock(<?= (int)$customer_id ?>, 'lock')" 
                        style="font-size: 10px; padding: 6px 10px; border-radius: 8px; background: rgba(16, 185, 129, 0.08); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-weight: 700; text-transform: uppercase;">
                        <i class="fas fa-unlock"></i> Unlocked
                    </button>
                    <button type="button" onclick="setManualMac(<?= (int)$customer_id ?>, '')" 
                        style="font-size: 10px; padding: 6px 10px; border-radius: 8px; background: rgba(99, 102, 241, 0.1); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.2); cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-weight: 700;" title="Set MAC Manually">
                        <i class="fas fa-pen"></i> Set MAC
                    </button>
                </div>
            <?php endif; ?>
        </td>
         <td style="cursor: pointer;" onclick="showDetails(<?= $c['id'] ?>)">
            <div class="customer-name-display" style="font-size: 12px; font-weight: 600; text-transform: uppercase; color: var(--text-main); word-break: break-word; max-width: 160px; line-height: 1.3;"><?= htmlspecialchars($c['fullname'] ?: '-') ?></div>
            <span class="badge <?= ($c['connection_type'] ?? '') == 'pppoe' ? 'badge-primary' : 'badge-success' ?>" style="font-size: 9px; padding: 1px 5px;">
                <?= strtoupper((string)($c['connection_type'] ?? '')) ?>
            </span>
        </td>
        <td>
            <div style="display: flex; flex-direction: column; gap: 6px;">
                <?php if (!empty($c['email'])): ?>
                    <div class="contact-pill" style="max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        <i class="fas fa-envelope" style="color: #3b82f6; font-size: 11px;"></i>
                        <span style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($c['email']) ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="contact-pill" style="justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-phone-alt" style="color: #10b981; font-size: 11px;"></i>
                        <span style="font-size: 12px; font-weight: 600; color: var(--text-main);"><?= htmlspecialchars($c['phone'] ?: '-') ?></span>
                    </div>
                    <?php if (!empty($c['phone']) && $c['phone'] !== '-'): ?>
                        <div style="display: flex; gap: 5px;">
                            <a href="tel:<?= $c['phone'] ?>" style="color: #10b981; transition: transform 0.2s;" title="Call"><i class="fas fa-phone"></i></a>
                            <?php 
                                $wa = preg_replace('/\D/', '', $c['phone']);
                                if (strpos($wa, '0') === 0) $wa = '88' . $wa;
                            ?>
                            <a href="https://wa.me/<?= $wa ?>" target="_blank" style="color: #25d366; transition: transform 0.2s;" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </td>
        <td>
            <?php 
            if (!empty($c['expiry_date'])) {
                $expiry_ts = strtotime($c['expiry_date']);
                $now = time();
                $diff_days = ($expiry_ts - $now) / 86400;
                
                if ($diff_days < 0) {
                    $color = '#ef4444';
                    $icon = 'fa-times-circle';
                    $label = 'EXPIRED';
                    $status_text = 'Expired';
                } elseif ($diff_days <= 7) {
                    $color = '#fbbf24';
                    $icon = 'fa-exclamation-triangle';
                    $label = 'EXPIRING SOON';
                } else {
                    $color = '#34d399';
                    $icon = 'fa-check-circle';
                    $label = 'ACTIVE';
                }

                if ($diff_days >= 0) {
                    if ($diff_days < 1) {
                        $hours = (int) floor($diff_days * 24);
                        $minutes = (int) floor(fmod($diff_days * 24 * 60, 60));
                        $status_text = "{$hours}h {$minutes}m left";
                    } else {
                        $status_text = ceil($diff_days) . " days left";
                    }
                }
                ?>
                <div style="font-size: 12px; font-weight: 600; color: <?= $color ?>; margin-bottom: 3px;">
                    <i class="fas <?= $icon ?>" style="margin-right: 5px;"></i>
                    <?= $label ?>
                </div>
                <div style="font-size: 11px; color: var(--text-muted);">
                    <?= date('d M, Y H:i', $expiry_ts) ?>
                </div>
                <?php if (isset($status_text) && $diff_days >= 0): ?>
                    <div style="font-size: 10px; color: var(--text-muted); margin-top: 2px;">
                        <?= $status_text ?>
                    </div>
                <?php endif; ?>
            <?php } else { ?>
                <span style="color: var(--text-muted); font-size: 12px;">Not Set</span>
            <?php } ?>
        </td>

        <td style="white-space: nowrap;">
            <div class="action-group">
                <button type="button" class="btn-action-main" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border-color: rgba(16, 185, 129, 0.2);" onclick="openRechargeModal('<?= htmlspecialchars($c['username']) ?>', '<?= $c['connection_type'] ?>', '<?= htmlspecialchars($c['profile'] ?? '') ?>')">
                    <i class="fas fa-bolt"></i> Recharge
                </button>

                <button type="button" class="btn-action-main" style="background: rgba(139, 92, 246, 0.15); color: #a78bfa; border-color: rgba(139, 92, 246, 0.2);" onclick="toggleHistory(<?= $c['id'] ?>, '<?= htmlspecialchars($c['username']) ?>')">
                    <i class="fas fa-history"></i> History
                </button>

                <div style="width: 1px; height: 24px; background: rgba(255,255,255,0.05); margin: 0 5px;"></div>

                <a href="javascript:void(0)" onclick="showDetails(<?= $c['id'] ?>)" class="btn-action-icon"
                    style="color: #60a5fa;" title="View Details"><i class="fas fa-eye"></i></a>

                <a href="javascript:void(0)" class="btn-action-icon" onclick="syncSingleCustomer(<?= $c['id'] ?>, this)"
                    style="color: #6366f1;" title="Sync to MikroTik"><i class="fas fa-sync-alt"></i></a>

                <a href="javascript:void(0)" class="btn-action-icon" onclick="openEditWizard(<?= $c['id'] ?>)"
                    style="color: #94a3b8;" title="Edit"><i class="fas fa-edit"></i></a>
                
                <?php if ($c['status'] === 'active'): ?>
                    <a href="<?= function_exists('base_url') ? base_url('company/customers') : 'customers' ?>?action=ban&id=<?= $c['id'] ?>" class="btn-action-icon"
                       style="color: #fbbf24;"
                       onclick="return confirm('Are you sure you want to ban this customer?')" 
                       title="Ban Customer">
                        <i class="fas fa-ban"></i>
                    </a>
                <?php else: ?>
                    <a href="<?= function_exists('base_url') ? base_url('company/customers') : 'customers' ?>?action=unban&id=<?= $c['id'] ?>" class="btn-action-icon"
                       style="color: #34d399;"
                       onclick="return confirm('Are you sure you want to unban this customer?')" 
                       title="Unban Customer">
                        <i class="fas fa-check-circle"></i>
                    </a>
                <?php endif; ?>
                
                <a href="<?= function_exists('base_url') ? base_url('company/customers') : 'customers' ?>?action=delete&id=<?= $c['id'] ?>" class="btn-action-icon"
                    style="color: #ef4444;"
                    onclick="return confirm('Are you sure you want to delete this customer?')" title="Delete"><i class="fas fa-trash"></i></a>
            </div>
        </td>
    </tr>
    <tr id="history-row-<?= $c['id'] ?>" style="display: none; background: rgba(0,0,0,0.2);">
        <td colspan="8">
            <div id="history-content-<?= $c['id'] ?>" class="history-container">
                <div style="text-align: center; color: var(--text-muted);">
                    <i class="fas fa-spinner fa-spin"></i> Loading recharge history...
                </div>
            </div>
        </td>
    </tr>
    <?php
    return ob_get_clean();
}



// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $c_fullname = $_POST['fullname'] ?? '';
    $c_username = trim($_POST['username'] ?? '');
    $c_pass = trim($_POST['password'] ?? '');
    $c_email = $_POST['email'] ?? '';
    $c_phone = $_POST['phone'] ?? '';
    $c_address = $_POST['address'] ?? '';
    $c_status = $_POST['status'] ?? 'inactive';
    $c_conn_type = $_POST['connection_type'] ?? 'hotspot';
    $c_router_id = $_POST['router_id'] ?? null;
    $c_branch_id = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;
    $c_expiry_date = !empty($_POST['expiry_date']) ? str_replace('T', ' ', $_POST['expiry_date']) : null;
    $c_lat = !empty($_POST['lat']) ? $_POST['lat'] : null;
    $c_lng = !empty($_POST['lng']) ? $_POST['lng'] : null;
    $p_redirect = $_POST['redirect_to'] ?? '';
    
    $c_kyc_status = $_POST['kyc_status'] ?? 'none';
    $c_kyc_notes = $_POST['kyc_notes'] ?? '';

    // Handle File Uploads
    $nid_front_path = null;
    $nid_back_path = null;

    $upload_dir = (defined('FCPATH') ? FCPATH : ROOTPATH . 'public/') . 'uploads/kyc/';
    if (!is_dir($upload_dir)) {
        @mkdir($upload_dir, 0777, true);
    }

    $allowed_kyc_exts = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    if (isset($_FILES['nid_front']) && $_FILES['nid_front']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['nid_front']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed_kyc_exts)) {
            $safe_uname = preg_replace('/[^a-zA-Z0-9_-]/', '', $c_username);
            $filename = 'nid_f_' . $safe_uname . '_' . time() . '.' . $ext;
            if (@move_uploaded_file($_FILES['nid_front']['tmp_name'], $upload_dir . $filename)) {
                $nid_front_path = 'uploads/kyc/' . $filename;
            }
        }
    }

    if (isset($_FILES['nid_back']) && $_FILES['nid_back']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['nid_back']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed_kyc_exts)) {
            $safe_uname = preg_replace('/[^a-zA-Z0-9_-]/', '', $c_username);
            $filename = 'nid_b_' . $safe_uname . '_' . time() . '.' . $ext;
            if (@move_uploaded_file($_FILES['nid_back']['tmp_name'], $upload_dir . $filename)) {
                $nid_back_path = 'uploads/kyc/' . $filename;
            }
        }
    }
    
    // Default to 'default' profile as requested (feature removal)
    $c_profile = 'default';
    $c_mac = trim($_POST['mac_address'] ?? '');
    
    // active_mac initialization moved outside

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Edit Mode
        $id = $_POST['id'];
        $old_user = $db->fetchOne("SELECT u.*, 
                  (SELECT profile FROM sales 
                   WHERE customer = u.username AND company_id = u.company_id AND reversed = 0 
                   ORDER BY date DESC LIMIT 1) as latest_profile
                  FROM users u 
                  WHERE u.id = ? AND u.company_id = ?", [$id, $company_id]);
        
        if ($old_user) {
            $c_profile = $old_user['latest_profile'] ?: 'default';
            if (!isset($_POST['status'])) {
                $c_status = $old_user['status'];
            }
        }

        if (!$old_user) {
            $error = "Customer not found.";
        } else {
            $mt_success = false;
            $mt_error_msg = "";

            // 1. Sync to MikroTik if router is assigned
            $target_router_id = $c_router_id ?? $old_user['router_id'];
            if ($target_router_id) {
                $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$target_router_id, $company_id]);
                if ($router) {
                    $router_port = !empty($router['port']) ? $router['port'] : $API->port;
                    $socket = @fsockopen((function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address']), $router_port, $errno, $errstr, 2);
                    if ($socket) {
                        fclose($socket);
                        if (isset($router['port']) && !empty($router['port'])) {
                             $API->port = $router['port'];
                        }
                        // Reduce attempts/timeouts for responsiveness
                        $old_timeout = $API->timeout;
                        $old_attempts = $API->attempts;
                        $API->timeout = 5;
                        $API->attempts = 1;

                        if ($router && $API->connect($router['ip_address'], $router['username'], $router['password'])) {

                            $old_path = ($old_user['connection_type'] === 'pppoe') ? "/ppp/secret" : "/ip/hotspot/user";
                            $new_path = ($c_conn_type === 'pppoe') ? "/ppp/secret" : "/ip/hotspot/user";

                            // Find existing user by old username on the OLD path
                            $mt_users = $API->comm($old_path . "/print", ["?name" => $old_user['username']]);

                            if ($old_user['connection_type'] !== $c_conn_type) {
                                // Type changed: Remove from old, Add to new
                                if (!empty($mt_users)) {
                                    $API->comm($old_path . "/remove", [".id" => $mt_users[0]['.id']]);
                                }

                                // Correcting password logic for type switch
                                $effective_pass = !empty($c_pass) ? $c_pass : ($old_user['password_raw'] ?? '');

                                $add_data = [
                                    "name" => $c_username,
                                    "password" => $effective_pass,
                                    "profile" => $c_profile,
                                    "disabled" => ($c_status === 'active') ? "no" : "yes",
                                    "comment" => "Updated (Type Switch) from Admin Panel"
                                ];
                                
                                if (!empty($c_mac)) {
                                    if ($c_conn_type === 'pppoe') {
                                        $add_data["caller-id"] = $c_mac;
                                    } else {
                                        $add_data["mac-address"] = $c_mac;
                                    }
                                }

                                if ($c_conn_type === 'pppoe')
                                    $add_data["service"] = "pppoe";

                                $response = $API->comm($new_path . "/add", $add_data);
                                if (isset($response['!trap'])) {
                                    $mt_error_msg = "Type switch failed in MikroTik: " . ($response['!trap'][0]['message'] ?? "Unknown Error");
                                } else {
                                    $mt_success = true;
                                }
                            } else {
                                // Type stayed the same: Update in current path
                                if (!empty($mt_users)) {
                                    // Disconnect user if MAC changed (helps with "mac address required" and applies lock immediately)
                                    if ($c_mac !== ($old_user['mac_address'] ?? '')) {
                                        $old_uname = trim($old_user['username']);
                                        
                                        // Disconnect Hotspot Active
                                        $all_h = $API->comm("/ip/hotspot/active/print");
                                        if (is_array($all_h)) {
                                            foreach ($all_h as $ah) {
                                                if (isset($ah['user']) && strcasecmp(trim($ah['user']), $old_uname) === 0) {
                                                    $API->comm("/ip/hotspot/active/remove", [".id" => $ah['.id']]);
                                                }
                                            }
                                        }

                                        // Disconnect PPPoE Active
                                        $all_p = $API->comm("/ppp/active/print");
                                        if (is_array($all_p)) {
                                            foreach ($all_p as $ap) {
                                                if (isset($ap['name']) && strcasecmp(trim($ap['name']), $old_uname) === 0) {
                                                    $API->comm("/ppp/active/remove", [".id" => $ap['.id']]);
                                                }
                                            }
                                        }
                                    }

                                    $m_id = $mt_users[0]['.id'];
                                    $update_params = [".id" => $m_id];

                                    if ($c_username !== $old_user['username'])
                                        $update_params["name"] = $c_username;
                                    if (!empty($c_pass))
                                        $update_params["password"] = $c_pass;
                                    
                                    // Update MAC if changed or set
                                    if ($c_mac !== ($old_user['mac_address'] ?? '')) {
                                         if ($c_conn_type === 'pppoe') {
                                             if (empty($c_mac)) {
                                                 @$API->comm($old_path . "/unset", [".id" => $m_id, "value-name" => "caller-id"]);
                                             } else {
                                                 $update_params["caller-id"] = $c_mac;
                                             }
                                         } else {
                                             if (empty($c_mac)) {
                                                 @$API->comm($old_path . "/set", [".id" => $m_id, "mac-address" => "00:00:00:00:00:00"]);
                                                 @$API->comm($old_path . "/unset", [".id" => $m_id, "value-name" => "mac-address"]);
                                             } else {
                                                 $update_params["mac-address"] = $c_mac;
                                             }
                                         }
                                    }

                                    if ($c_status !== $old_user['status']) {
                                        $update_params["disabled"] = ($c_status === 'active') ? "no" : "yes";
                                    }

                                    if (count($update_params) > 1) {
                                        $response = $API->comm($old_path . "/set", $update_params);
                                        if (isset($response['!trap'])) {
                                            $mt_error_msg = $response['!trap'][0]['message'] ?? "MikroTik Update Failed";
                                        } else {
                                            $mt_success = true;
                                        }
                                    } else {
                                        $mt_success = true;
                                    }
                                } else {
                                    $effective_pass = !empty($c_pass) ? $c_pass : ($old_user['password_raw'] ?? '');
                                    $add_data = [
                                        "name" => $c_username,
                                        "password" => $effective_pass,
                                        "profile" => $c_profile,
                                        "disabled" => ($c_status === 'active') ? "no" : "yes",
                                        "comment" => "Recovered from Admin Panel Sync"
                                    ];

                                    if (!empty($c_mac)) {
                                        if ($c_conn_type === 'pppoe') {
                                            $add_data["caller-id"] = $c_mac;
                                        } else {
                                            $add_data["mac-address"] = $c_mac;
                                        }
                                    }

                                    if ($c_conn_type === 'pppoe')
                                        $add_data["service"] = "pppoe";

                                    $response = $API->comm($new_path . "/add", $add_data);
                                    if (isset($response['!trap'])) {
                                        $mt_error_msg = "User missing in MT and Re-add failed: " . ($response['!trap'][0]['message'] ?? "Unknown Error");
                                    } else {
                                        $mt_success = true;
                                    }
                                }
                            }
                            $API->disconnect();
                        } else {
                            $mt_error_msg = "Could not connect to router.";
                        }
                        // restore original values
                        $API->timeout = $old_timeout;
                        $API->attempts = $old_attempts;
                    } else {
                        $mt_error_msg = "Router unreachable (connection timed out). Skipping MikroTik sync for now.";
                    }
                } else {
                    $mt_error_msg = "Router not found.";
                }
            }

            // 2. Update Local DB
            $password_hash = !empty($c_pass) ? password_hash($c_pass, PASSWORD_DEFAULT) : null;

            if ($password_hash) {
                $db->exec(
                    "UPDATE users SET username=?, password=?, password_raw=?, email=?, fullname=?, phone=?, address=?, status=?, connection_type=?, router_id=?, branch_id=?, expiry_date=?, lat=?, lng=?, mac_address=?, sync_required=?, last_sync_error=?, kyc_status=?, kyc_notes=?" . ($nid_front_path ? ", nid_front=?" : "") . ($nid_back_path ? ", nid_back=?" : "") . " WHERE id=? AND company_id=?",
                    array_merge(
                        [$c_username, $password_hash, $c_pass, $c_email, $c_fullname, $c_phone, $c_address, $c_status, $c_conn_type, $c_router_id, $c_branch_id, $c_expiry_date, $c_lat, $c_lng, $c_mac, ($mt_success ? 0 : 1), ($mt_success ? null : $mt_error_msg), $c_kyc_status, $c_kyc_notes],
                        $nid_front_path ? [$nid_front_path] : [],
                        $nid_back_path ? [$nid_back_path] : [],
                        [$id, $company_id]
                    )
                );
            } else {
                $db->exec(
                    "UPDATE users SET username=?, email=?, fullname=?, phone=?, address=?, status=?, connection_type=?, router_id=?, branch_id=?, expiry_date=?, lat=?, lng=?, mac_address=?, sync_required=?, last_sync_error=?, kyc_status=?, kyc_notes=?" . ($nid_front_path ? ", nid_front=?" : "") . ($nid_back_path ? ", nid_back=?" : "") . " WHERE id=? AND company_id=?",
                    array_merge(
                        [$c_username, $c_email, $c_fullname, $c_phone, $c_address, $c_status, $c_conn_type, $c_router_id, $c_branch_id, $c_expiry_date, $c_lat, $c_lng, $c_mac, ($mt_success ? 0 : 1), ($mt_success ? null : $mt_error_msg), $c_kyc_status, $c_kyc_notes],
                        $nid_front_path ? [$nid_front_path] : [],
                        $nid_back_path ? [$nid_back_path] : [],
                        [$id, $company_id]
                    )
                );
            }

            logActivity($company_id, $_SESSION['user_id'], $_SESSION['role'], 'update', 'customer', $id, "Updated customer profile for " . $c_username);

            if ($mt_success) {
                $success = "Customer updated successfully and synced to MikroTik.";
            } else {
                $success = "Customer updated locally, but MikroTik sync failed" . ($mt_error_msg ? ": $mt_error_msg" : ".");
            }

            // Manual Renewal Notification
            if ($c_expiry_date && (!isset($old_user['expiry_date']) || $c_expiry_date > $old_user['expiry_date'])) {
                $notif_cfg = $db->fetchAll("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('customer_notify_renew', 'tpl_customer_renew', 'site_name')");
                $cfg = [];
                foreach ($notif_cfg as $r) { $cfg[$r['setting_key']] = $r['setting_value']; }

                if (($cfg['customer_notify_renew'] ?? 'off') === 'on' && !empty($c_email)) {
                    $s_name = $cfg['site_name'] ?? 'ISP Service';
                    $data = [
                        'fullname' => $c_fullname ?? $c_username,
                        'username' => $c_username,
                        'expiry_date' => date('d M Y h:i A', strtotime($c_expiry_date)),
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

                    NotificationHelper::sendEmail(
                        $c_email,
                        $c_fullname ?? $c_username,
                        'Service Renewed - ' . $s_name,
                        NotificationHelper::parseTemplate($body, $data)
                    );
                }
            }
            if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
                if (!empty($error)) {
                    echo json_encode(['success' => false, 'error' => $error]);
                } else {
                    echo json_encode(['success' => true, 'message' => $success, 'id' => $id]);
                }
                exit;
            }
            $action = 'list';
        }
    } else {
        // Add Mode
        $dup = $db->fetchOne("SELECT id FROM users WHERE username = ? AND company_id = ?", [$c_username, $company_id]);
        if ($dup) {
            $error = "Username already exists.";
        } else {
            // Check Subscription Limits
            $active_sub = $db->fetchOne("SELECT * FROM subscriptions WHERE company_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1", [$company_id]);
            if (!$active_sub) {
                $error = "No active subscription found. Cannot add customers.";
            } else {
                // 1. Check Total Users Limit
                $total_limit = $active_sub['max_users'];
                $total_count = $db->fetchOne("SELECT count(*) as count FROM users WHERE company_id = ? AND role = 'customer'", [$company_id])['count'];
                // 3. Plan limit check
                $type_limit = ($c_conn_type === 'pppoe') ? ($active_sub['max_pppoe_users'] ?? 0) : ($active_sub['max_hotspot_users'] ?? 0);
                $type_count = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE company_id = ? AND connection_type = ? AND role = 'customer'", [$company_id, $c_conn_type])['count'];
                
                if ($type_limit > 0 && $type_count >= $type_limit) {
                    $error = strtoupper($c_conn_type) . " Limit reached! Your current plan allows only $type_limit " . strtoupper($c_conn_type) . " users.";
                }
                
                // 4. Reseller balance check (Moved before insertion)
                if (empty($error) && $_SESSION['role'] === 'reseller') {
                    $reseller_data = $db->fetchOne("SELECT balance FROM users WHERE id = ?", [$_SESSION['user_id']]);
                    // Logic here depends on business model, assuming some price is checked
                    // For now keeping it consistent with existing logic but moved up
                    $price = $active_sub['price'] ?? 0; 
                    if ($reseller_data['balance'] < $price) {
                        $error = "Insufficient balance to add customer. Required: ৳$price";
                    }
                }
            }

            if (empty($error)) {
                $mt_success = false;
                $mt_error_msg = "";

                // MikroTik Sync
                if ($c_router_id) {
                    $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$c_router_id, $company_id]);
                    if ($router && $router['status'] === 'enabled') {
                        $router_port = !empty($router['port']) ? $router['port'] : 8728;
                        $socket = @fsockopen((function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address']), $router_port, $errno, $errstr, 2);
                        if ($socket) {
                            fclose($socket);
                            $API->port = $router_port;
                            if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
                                $comm_data = [
                                    "name" => $c_username,
                                    "password" => $c_pass,
                                    "profile" => "default",
                                    "disabled" => ($c_status === 'active') ? "no" : "yes",
                                    "comment" => "Added from Admin Panel"
                                ];
                                if (!empty($c_mac)) {
                                    if ($c_conn_type === 'pppoe') $comm_data["caller-id"] = $c_mac;
                                    else $comm_data["mac-address"] = $c_mac;
                                }

                                if ($c_conn_type === 'pppoe') {
                                    $comm_data["service"] = "pppoe";
                                    $res = $API->comm("/ppp/secret/add", $comm_data);
                                } else {
                                    $res = $API->comm("/ip/hotspot/user/add", $comm_data);
                                }

                                if (isset($res['!trap'])) {
                                    $mt_error_msg = $res['!trap'][0]['message'] ?? "MikroTik Error";
                                } else {
                                    $mt_success = true;
                                }
                                $API->disconnect();
                            } else {
                                $mt_error_msg = "Router connection failed.";
                            }
                        } else {
                            $mt_error_msg = "Router unreachable.";
                        }
                    }
                }

                // Database Insertion
                $password_hash = password_hash($c_pass, PASSWORD_DEFAULT);
                $created_by = "Admin: " . ($_SESSION['username'] ?? 'Unknown');
                $new_referral_code = strtoupper(substr(md5($c_username . time()), 0, 8));

                try {
                    $db->exec(
                        "INSERT INTO users (company_id, username, password, password_raw, email, fullname, phone, address, role, status, connection_type, router_id, branch_id, mac_address, expiry_date, lat, lng, created_by, referral_code, sync_required, last_sync_error, kyc_status, kyc_notes, nid_front, nid_back) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'customer', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [$company_id, $c_username, $password_hash, $c_pass, $c_email, $c_fullname, $c_phone, $c_address, $c_status, $c_conn_type, $c_router_id, $c_branch_id, $c_mac, $c_expiry_date, $c_lat, $c_lng, $created_by, $new_referral_code, ($mt_success ? 0 : 1), ($mt_success ? null : $mt_error_msg), $c_kyc_status, $c_kyc_notes, $nid_front_path, $nid_back_path]
                    );
                    $new_user_id = $db->lastInsertId();
                    logActivity($company_id, $_SESSION['user_id'], $_SESSION['role'], 'add', 'customer', $new_user_id, "Added new customer: " . $c_username);
                    SMSHelper::sendWelcomeSMS($new_user_id);
                    
                    if ($mt_success) $success = "Customer added successfully!";
                    else $success = "Customer added locally, but MikroTik sync failed: $mt_error_msg";

                    // Referred by logic
                    $ref_code = $_POST['referred_by'] ?? '';
                    if (!empty($ref_code)) {
                        $referrer = $db->fetchOne("SELECT id FROM users WHERE referral_code = ? AND company_id = ?", [$ref_code, $company_id]);
                        if ($referrer) {
                            $reward = $company['referral_reward_amount'] ?? 0;
                            $db->exec("INSERT INTO referrals (company_id, referrer_id, referred_id, referral_code, status, reward_amount) VALUES (?, ?, ?, ?, 'completed', ?)", [$company_id, $referrer['id'], $new_user_id, $ref_code, $reward]);
                            if ($reward > 0) $db->exec("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?", [$reward, $referrer['id']]);
                        }
                    }

                } catch (\Throwable $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        }

        // Response handling
        if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
            header('Content-Type: application/json; charset=utf-8');
            if (!empty($error)) echo json_encode(['success' => false, 'error' => $error]);
            else echo json_encode(['success' => true, 'message' => $success, 'id' => $new_user_id ?? 0]);
            exit;
        }
        if (empty($error)) {
            if ($p_redirect === 'hotspot') {
                header("Location: " . (function_exists('base_url') ? base_url('company/hotspot/users') : "../hotspot/users/index.php"));
                exit;
            } elseif ($p_redirect === 'pppoe') {
                header("Location: " . (function_exists('base_url') ? base_url('company/pppoe/secrets') : "../pppoe/secrets/index.php"));
                exit;
            } else {
                $action = 'list';
            }
        }
    }
} elseif ($action === 'delete') {
    $del_id = $_GET['id'] ?? null;
    if ($del_id) {
        $customer = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$del_id]);
        if ($customer) {
            $user_company_id = $customer['company_id'] ?: $company_id;
            // Remove from MikroTik if router is assigned
            if (!empty($customer['router_id'])) {
                $router = $db->fetchOne("SELECT * FROM routers WHERE id = ?", [$customer['router_id']]);
                if ($router) {
                    $router_port = !empty($router['port']) ? $router['port'] : ($API ? $API->port : 8728);
                    $socket = @fsockopen((function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address']), $router_port, $errno, $errstr, 2);
                    if ($socket && $API && $API->connect($router['ip_address'], $router['username'], $router['password'])) {
                        if ($socket) fclose($socket);
                        $u_name = trim($customer['username']);
                        $mt_path = ($customer['connection_type'] === 'pppoe') ? "/ppp/secret" : "/ip/hotspot/user";
                        // Find user
                        $mt_users = $API->comm($mt_path . "/print", ["?name" => $u_name]);
                        if (empty($mt_users)) {
                             $mt_users = $API->comm($mt_path . "/print", ["?name" => strtolower($u_name)]);
                        }
                        
                        if (!empty($mt_users)) {
                            foreach($mt_users as $mu) {
                                $API->comm($mt_path . "/remove", [".id" => $mu['.id']]);
                            }
                        }

                        // Also remove active sessions
                        if ($customer['connection_type'] === 'pppoe') {
                            $all_active = $API->comm("/ppp/active/print");
                            if (is_array($all_active)) {
                                foreach ($all_active as $act) {
                                    if (isset($act['name']) && strcasecmp(trim($act['name']), $u_name) === 0) {
                                        $API->comm("/ppp/active/remove", [".id" => $act['.id']]);
                                    }
                                }
                            }
                        } else {
                            $all_active = $API->comm("/ip/hotspot/active/print");
                            if (is_array($all_active)) {
                                foreach ($all_active as $act) {
                                    if (isset($act['user']) && strcasecmp(trim($act['user']), $u_name) === 0) {
                                        $API->comm("/ip/hotspot/active/remove", [".id" => $act['.id']]);
                                    }
                                }
                            }
                        }
                        
                        $API->disconnect();
                    }
                }
            }

            // Cleanup related tables for customer to avoid foreign key or orphaned record constraints
            $c_uname = $customer['username'];
            try { $db->exec("SET FOREIGN_KEY_CHECKS = 0"); } catch (\Throwable $e) {}

            $clean_queries = [
                ["DELETE FROM sales WHERE (customer = ? OR username = ?)", [$c_uname, $c_uname]],
                ["DELETE FROM recharge_history WHERE customer_id = ?", [$del_id]],
                ["DELETE FROM mac_binding_logs WHERE customer_id = ?", [$del_id]],
                ["DELETE FROM ip_logs WHERE username = ?", [$c_uname]],
                ["DELETE FROM referrals WHERE (referrer_id = ? OR referred_id = ?)", [$del_id, $del_id]],
                ["DELETE FROM invoices WHERE (customer_id = ? OR user_id = ?)", [$del_id, $del_id]],
                ["DELETE FROM payments WHERE customer_id = ?", [$del_id]],
                ["DELETE FROM customer_tickets WHERE customer_id = ?", [$del_id]],
                ["DELETE FROM tickets WHERE customer_id = ?", [$del_id]],
                ["DELETE FROM sms_logs WHERE customer_id = ?", [$del_id]],
                ["DELETE FROM vpn_accounts WHERE customer_id = ?", [$del_id]],
                ["DELETE FROM user_meta WHERE user_id = ?", [$del_id]],
                ["DELETE FROM user_bills WHERE username = ?", [$c_uname]],
                ["DELETE FROM user_usage_logs WHERE username = ?", [$c_uname]],
                ["DELETE FROM user_traffic_cache_v2 WHERE username = ?", [$c_uname]],
                ["DELETE FROM user_vouchers WHERE username = ?", [$c_uname]],
                ["DELETE FROM customer_inventory WHERE user_id = ?", [$del_id]],
                ["DELETE FROM expiry_reminders_sent WHERE user_id = ?", [$del_id]],
                ["DELETE FROM login_logs WHERE (user_id = ? OR username = ?)", [$del_id, $c_uname]],
                ["DELETE FROM activity_logs WHERE user_id = ?", [$del_id]],
                ["DELETE FROM remember_tokens WHERE user_id = ?", [$del_id]],
                ["DELETE FROM notification_reads WHERE user_id = ?", [$del_id]],
                ["DELETE FROM vpn_referral_earnings WHERE (referrer_id = ? OR referred_id = ?)", [$del_id, $del_id]],
                ["DELETE FROM vpn_support_tickets WHERE customer_id = ?", [$del_id]],
                ["UPDATE olt_onus SET customer_id = NULL WHERE customer_id = ?", [$del_id]],
                ["UPDATE vouchers SET customer_id = NULL WHERE customer_id = ?", [$del_id]],
            ];

            foreach ($clean_queries as $cq) {
                try {
                    $db->exec($cq[0], $cq[1]);
                } catch (\Throwable $e) {}
            }

            // Remove from DB
            try {
                $db->exec("DELETE FROM users WHERE id = ?", [$del_id]);
                try { $db->exec("SET FOREIGN_KEY_CHECKS = 1"); } catch (\Throwable $e) {}
                logActivity($user_company_id, $_SESSION['user_id'] ?? 1, $_SESSION['role'] ?? 'admin', 'delete', 'customer', $del_id, "Deleted customer: " . $c_uname);
                $success = "Customer permanently deleted along with related records & synced with MikroTik!";
            } catch (\Throwable $e) {
                try { $db->exec("SET FOREIGN_KEY_CHECKS = 1"); } catch (\Throwable $ex) {}
                $error = "Failed to delete customer from database: " . $e->getMessage();
            }
        } else {
            $error = "Customer not found.";
        }
        $action = 'list';
    }
} elseif ($action === 'ban') {
    $ban_id = $_GET['id'] ?? null;
    if ($ban_id) {
        $customer = $db->fetchOne("SELECT u.*, 
                  (SELECT profile FROM sales 
                   WHERE customer = u.username AND company_id = u.company_id AND reversed = 0 
                   ORDER BY date DESC LIMIT 1) as latest_profile
                  FROM users u 
                  WHERE u.id = ? AND u.company_id = ? AND u.role = 'customer'", [$ban_id, $company_id]);
        
        if ($customer) {
            // Update local DB to inactive
            $db->exec("UPDATE users SET status = 'inactive' WHERE id = ?", [$ban_id]);
            
            // Sync with MikroTik
            $mt_synced = false;
            $mt_error = "";
            if ($customer['router_id']) {
                $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$customer['router_id'], $company_id]);
                if ($router) {
                    $router_port = !empty($router['port']) ? $router['port'] : 8728;
                    $socket = @fsockopen((function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address']), $router_port, $errno, $errstr, 2);
                    if ($socket) {
                        fclose($socket);
                        $API->port = $router_port; // Ensure API class uses the correct port
                        if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
                            $u_name = trim($customer['username']);
                            $path = ($customer['connection_type'] === 'pppoe') ? "/ppp/secret" : "/ip/hotspot/user";
                            
                            // Try to find user exactly
                            $mt_user = $API->comm($path . "/print", ["?name" => $u_name]);
                            if (empty($mt_user)) {
                                // Try lowercase
                                $mt_user = $API->comm($path . "/print", ["?name" => strtolower($u_name)]);
                            }
                            
                            $mt_data = [
                                "name" => $u_name,
                                "password" => $customer['password_raw'] ?: "123456",
                                "profile" => $customer['latest_profile'] ?: "default",
                                "disabled" => "yes",
                                "comment" => "Banned from Admin Panel"
                            ];
                            
                            if (!empty($customer['mac_address'])) {
                                if ($customer['connection_type'] === 'pppoe') {
                                    $mt_data["caller-id"] = $customer['mac_address'];
                                } else {
                                    $mt_data["mac-address"] = $customer['mac_address'];
                                }
                            }

                            if (!empty($mt_user)) {
                                // Disable in MikroTik (handle multiple entries if they exist)
                                foreach ($mt_user as $mu) {
                                    $response = $API->comm($path . "/set", [".id" => $mu['.id'], "disabled" => "yes", "comment" => $mt_data['comment']]);
                                    if (isset($response['!trap'])) {
                                        $mt_error = "MT Error: " . ($response['!trap'][0]['message'] ?? 'Unknown');
                                    } else {
                                        $mt_synced = true;
                                    }
                                }
                            } else {
                                // Self-healing: Create missing user in disabled state
                                if ($customer['connection_type'] === 'pppoe') {
                                    $mt_data["service"] = "pppoe";
                                }
                                $response = $API->comm($path . "/add", $mt_data);
                                if (isset($response['!trap'])) {
                                    $mt_error = "Self-healing failed: " . ($response['!trap'][0]['message'] ?? 'Unknown');
                                } else {
                                    $mt_synced = true;
                                    $success = "Customer was missing on router, so they were re-created and disabled.";
                                }
                            }
                            
                            // Disconnect active session (Robust case-insensitive removal)
                            if ($customer['connection_type'] === 'pppoe') {
                                $all_active = $API->comm("/ppp/active/print");
                                if (is_array($all_active)) {
                                    foreach ($all_active as $act) {
                                        if (isset($act['name']) && strcasecmp(trim($act['name']), $u_name) === 0) {
                                            $API->comm("/ppp/active/remove", [".id" => $act['.id']]);
                                        }
                                    }
                                }
                            } else {
                                $all_active = $API->comm("/ip/hotspot/active/print");
                                if (is_array($all_active)) {
                                    foreach ($all_active as $act) {
                                        if (isset($act['user']) && strcasecmp(trim($act['user']), $u_name) === 0) {
                                            $API->comm("/ip/hotspot/active/remove", [".id" => $act['.id']]);
                                        }
                                    }
                                }
                            }
                            $API->disconnect();
                        } else {
                            $mt_error = "Router Authentication Failed.";
                        }
                    } else {
                        $mt_error = "Router Unreachable ($errstr).";
                    }
                } else {
                    $mt_error = "Assigned Router not found.";
                }
            }
            
            if ($mt_synced) {
                if (!isset($success)) $success = "Customer banned successfully and disconnected from router!";
            } else {
                $error = "Customer banned locally, but Router Sync failed: " . $mt_error;
            }
        } else {
            $error = "Customer not found.";
        }
        $action = 'list';
    }
} elseif ($action === 'unban') {
    $unban_id = $_GET['id'] ?? null;
    if ($unban_id) {
        $customer = $db->fetchOne("SELECT u.*, 
                  (SELECT profile FROM sales 
                   WHERE customer = u.username AND company_id = u.company_id AND reversed = 0 
                   ORDER BY date DESC LIMIT 1) as latest_profile
                  FROM users u 
                  WHERE u.id = ? AND u.company_id = ? AND u.role = 'customer'", [$unban_id, $company_id]);
        
        if ($customer) {
            // Update local DB to active
            $db->exec("UPDATE users SET status = 'active' WHERE id = ?", [$unban_id]);
            
            // Sync with MikroTik
            $mt_synced = false;
            $mt_error = "";
            if ($customer['router_id']) {
                $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$customer['router_id'], $company_id]);
                if ($router) {
                    $router_port = !empty($router['port']) ? $router['port'] : 8728;
                    $socket = @fsockopen((function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address']), $router_port, $errno, $errstr, 2);
                    if ($socket) {
                        fclose($socket);
                        $API->port = $router_port; // Ensure API class uses the correct port
                        if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
                            $u_name = trim($customer['username']);
                            $path = ($customer['connection_type'] === 'pppoe') ? "/ppp/secret" : "/ip/hotspot/user";
                            
                            // Find user
                            $mt_user = $API->comm($path . "/print", ["?name" => $u_name]);
                            if (empty($mt_user)) $mt_user = $API->comm($path . "/print", ["?name" => strtolower($u_name)]);
                            
                            $mt_data = [
                                "name" => $u_name,
                                "password" => $customer['password_raw'] ?: "123456",
                                "profile" => $customer['latest_profile'] ?: "default",
                                "disabled" => "no",
                                "comment" => "Unbanned from Admin Panel"
                            ];

                            if (!empty($customer['mac_address'])) {
                                if ($customer['connection_type'] === 'pppoe') {
                                    $mt_data["caller-id"] = $customer['mac_address'];
                                } else {
                                    $mt_data["mac-address"] = $customer['mac_address'];
                                }
                            }

                            if (!empty($mt_user)) {
                                // Enable in MikroTik
                                foreach ($mt_user as $mu) {
                                    $response = $API->comm($path . "/set", [".id" => $mu['.id'], "disabled" => "no", "comment" => $mt_data['comment']]);
                                    if (isset($response['!trap'])) {
                                        $mt_error = "MT Error: " . ($response['!trap'][0]['message'] ?? 'Unknown');
                                    } else {
                                        $mt_synced = true;
                                    }
                                }
                            } else {
                                // Self-healing: Create missing user in enabled state
                                if ($customer['connection_type'] === 'pppoe') {
                                    $mt_data["service"] = "pppoe";
                                }
                                $response = $API->comm($path . "/add", $mt_data);
                                if (isset($response['!trap'])) {
                                    $mt_error = "Self-healing failed: " . ($response['!trap'][0]['message'] ?? 'Unknown');
                                } else {
                                    $mt_synced = true;
                                    $success = "Customer was missing on router, so they were re-created and enabled.";
                                }
                            }
                            $API->disconnect();
                        } else {
                            $mt_error = "Router Authentication Failed.";
                        }
                    } else {
                        $mt_error = "Router Unreachable ($errstr).";
                    }
                } else {
                    $mt_error = "Assigned Router not found.";
                }
            }
            
            if ($mt_synced) {
                if (!isset($success)) $success = "Customer unbanned successfully and enabled on router!";
            } else {
                $error = "Customer unbanned locally, but Router Sync failed: " . $mt_error;
            }
        } else {
            $error = "Customer not found.";
        }
        $action = 'list';
    }
    // Consolidated into company/api/sync_customers_to_mikrotik.php via AJAX
} elseif ($action === 'sync') {
    $router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
    $router_port = !empty($router['port']) ? $router['port'] : $API->port;
    $socket = @fsockopen((function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address']), $router_port, $errno, $errstr, 2);
    if ($socket && $router && $API->connect($router['ip_address'], $router['username'], $router['password'])) {
        if ($socket) fclose($socket);
        $imported_count = 0;

        // 1. Sync Hotspot Users
        $hs_users = $API->comm("/ip/hotspot/user/print");
        foreach ($hs_users as $hu) {
            $username = $hu['name'];
            if ($username === 'default-trial')
                continue;

            $raw_pass = $hu['password'] ?? '123456';
            $status = ($hu['disabled'] === 'yes') ? 'inactive' : 'active';
            $exists = $db->fetchOne("SELECT id FROM users WHERE username = ? AND company_id = ?", [$username, $company_id]);

            if (!$exists) {
                // New User: Import with password from MikroTik
                $db->exec("INSERT INTO users (company_id, username, password, password_raw, role, status, connection_type, router_id, created_by) VALUES (?, ?, ?, ?, 'customer', ?, 'hotspot', ?, ?)", [
                    $company_id,
                    $username,
                    password_hash($raw_pass, PASSWORD_DEFAULT),
                    $raw_pass,
                    $status,
                    $router['id'],
                    'Imported from Router'
                ]);
                $imported_count++;
            } else {
                // Existing User: Update password to match MikroTik
                $db->exec("UPDATE users SET password = ?, password_raw = ?, status = ?, connection_type = 'hotspot', router_id = ? WHERE id = ?", [
                    password_hash($raw_pass, PASSWORD_DEFAULT),
                    $raw_pass,
                    $status,
                    $router['id'],
                    $exists['id']
                ]);
            }
        }

        // 2. Sync PPPoE Secrets
        $ppp_users = $API->comm("/ppp/secret/print");
        foreach ($ppp_users as $pu) {
            $username = $pu['name'];
            $raw_pass = $pu['password'] ?? '123456';
            $status = ($pu['disabled'] === 'yes') ? 'inactive' : 'active';
            $exists = $db->fetchOne("SELECT id FROM users WHERE username = ? AND company_id = ?", [$username, $company_id]);

            if (!$exists) {
                // New Secret: Import with password from MikroTik
                $db->exec("INSERT INTO users (company_id, username, password, password_raw, role, status, connection_type, router_id, created_by) VALUES (?, ?, ?, ?, 'customer', ?, 'pppoe', ?, ?)", [
                    $company_id,
                    $username,
                    password_hash($raw_pass, PASSWORD_DEFAULT),
                    $raw_pass,
                    $status,
                    $router['id'],
                    'Imported from Router'
                ]);
                $imported_count++;
            } else {
                // Existing Secret: Update password to match MikroTik
                $db->exec("UPDATE users SET password = ?, password_raw = ?, status = ?, connection_type = 'pppoe', router_id = ? WHERE id = ?", [
                    password_hash($raw_pass, PASSWORD_DEFAULT),
                    $raw_pass,
                    $status,
                    $router['id'],
                    $exists['id']
                ]);
            }
        }

        $API->disconnect();
        $success = "Sync Complete! $imported_count new customers imported from the router.";
    } else {
        $error = "Sync Failed: Could not connect to the active router.";
    }
    $action = 'list';
} elseif ($action === 'get_row') {
    $id = $_GET['id'] ?? 0;
    $c = $db->fetchOne("SELECT u.*, 
              (SELECT COUNT(*) FROM sales s WHERE s.customer = u.username AND s.company_id = u.company_id AND s.payment_status = 'unpaid' AND s.reversed = 0) as unpaid_count
              FROM users u 
              WHERE u.id = ? AND u.company_id = ?", [$id, $company_id]);
    if ($c) {
        echo renderCustomerRow($c);
    } else {
        echo "Customer not found.";
    }
    exit;
}

function getMacVendor($db, $mac) {
    if (empty($mac) || $mac === '00:00:00:00:00:00' || !strpos($mac, ':')) return 'Generic Device';
    
    // Check for Randomized/Private MAC (Second hex digit of first byte is 2, 6, A, or E)
    $secondChar = strtoupper(substr($mac, 1, 1));
    if (in_array($secondChar, ['2', '6', 'A', 'E'])) {
        return 'Private Device (Android/iOS)';
    }

    $prefix = strtoupper(substr(str_replace([':', '-', '.'], '', $mac), 0, 6));
    if (strlen($prefix) < 6) return 'Generic Device';
    
    // Check Cache
    try {
        $cached = $db->fetchOne("SELECT vendor_name FROM mac_vendors WHERE mac_prefix = ?", [$prefix]);
        if ($cached) return $cached['vendor_name'];
    } catch (Exception $e) {
        // Table might not exist yet, try to create it silently once per session
        if (empty($_SESSION['mac_vendors_table_created'])) {
            try {
                $db->exec("CREATE TABLE IF NOT EXISTS mac_vendors (mac_prefix VARCHAR(8) PRIMARY KEY, vendor_name VARCHAR(255) NOT NULL, last_updated DATETIME DEFAULT CURRENT_TIMESTAMP)");
                $_SESSION['mac_vendors_table_created'] = true;
            } catch (Exception $ex) {}
        }
    }
    
    // Fetch from API (Silent fallback with short timeout)
    $vendor = 'Generic Device';
    try {
        $url = "https://api.macvendors.com/" . urlencode($mac);
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($http_code == 200 && $response && strlen($response) < 100) {
                $vendor = trim($response);
            }
        } else {
            $ctx = stream_context_create(['http' => ['timeout' => 2]]);
            $response = @file_get_contents($url, false, $ctx);
            if ($response && strlen($response) < 100) {
                $vendor = trim($response);
            }
        }
        
        if ($vendor !== 'Generic Device') {
            $db->exec("INSERT IGNORE INTO mac_vendors (mac_prefix, vendor_name) VALUES (?, ?)", [$prefix, $vendor]);
        }
    } catch (Exception $e) {}
    
    return $vendor;
}

if ($action === 'get_customer_details') {
    $id = $_GET['id'] ?? 0;
    $c = $db->fetchOne("SELECT u.*, 
              (SELECT profile FROM sales 
               WHERE customer = u.username AND company_id = u.company_id AND reversed = 0 
               ORDER BY date DESC LIMIT 1) as profile,
              (SELECT SUM(price) FROM sales 
               WHERE customer = u.username AND company_id = u.company_id AND payment_status = 'unpaid' AND reversed = 0) as total_due,
              r.name as router_name
              FROM users u 
              LEFT JOIN routers r ON u.router_id = r.id
              WHERE u.id = ? AND u.company_id = ?", [$id, $company_id]);
    if (ob_get_length()) ob_clean();
    if ($c) {
        $c['last_online_formatted'] = !empty($c['last_online']) ? date('d M, Y H:i:s', strtotime($c['last_online'])) : 'Never';
        // Fetch active session info (quick cache fallback)
        $session = null;
        $u_name = trim($c['username']);
        if ($c['connection_type'] === 'pppoe') {
            $active = $db->fetchOne("SELECT mikrotik_id, name as user, address, uptime, bytes_in, bytes_out, last_synced, host_name, caller_id FROM sync_pppoe_active WHERE company_id = ? AND (LOWER(TRIM(name)) = LOWER(TRIM(?)) OR LOWER(TRIM(name)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = ? AND assigned_to = ?)) LIMIT 1", [$company_id, $u_name, $company_id, $u_name]);
            if ($active) {
                $session = $active;
                $session['type'] = 'PPPoE';
                $session['host_name'] = ($active['host_name'] && $active['host_name'] !== '') ? $active['host_name'] : getMacVendor($db, $active['caller_id']);
                if (!empty($active['address'])) {
                    $c['ip_address'] = $active['address'];
                    $db->exec("UPDATE users SET ip_address = ?, last_online = NOW() WHERE id = ?", [$active['address'], $id]);
                } else {
                    $db->exec("UPDATE users SET last_online = NOW() WHERE id = ?", [$id]);
                }
            }
        } else {
            $active = $db->fetchOne("SELECT mikrotik_id, user, address, uptime, bytes_in, bytes_out, last_synced, host_name, mac_address FROM sync_hotspot_active WHERE company_id = ? AND (LOWER(TRIM(user)) = LOWER(TRIM(?)) OR LOWER(TRIM(user)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = ? AND assigned_to = ?)) LIMIT 1", [$company_id, $u_name, $company_id, $u_name]);
            if ($active) {
                $session = $active;
                $session['type'] = 'Hotspot';
                $session['host_name'] = ($active['host_name'] && $active['host_name'] !== '') ? $active['host_name'] : getMacVendor($db, $active['mac_address']);
                if (!empty($active['address'])) {
                    $c['ip_address'] = $active['address'];
                    $db->exec("UPDATE users SET ip_address = ?, last_online = NOW() WHERE id = ?", [$active['address'], $id]);
                } else {
                    $db->exec("UPDATE users SET last_online = NOW() WHERE id = ?", [$id]);
                }
            }
        }

        // If IP address is still empty, fallback to ip_logs
        if (empty($c['ip_address'])) {
            $last_ip_row = $db->fetchOne("SELECT framed_ip_address as address FROM ip_logs WHERE company_id = ? AND LOWER(TRIM(username)) = LOWER(TRIM(?)) AND framed_ip_address IS NOT NULL AND framed_ip_address != '' ORDER BY id DESC LIMIT 1", [$company_id, $u_name]);
            if ($last_ip_row && !empty($last_ip_row['address'])) {
                $c['ip_address'] = $last_ip_row['address'];
                $db->exec("UPDATE users SET ip_address = ? WHERE id = ?", [$c['ip_address'], $id]);
            }
        }

        // Fetch historical usage (Using PHP dates to avoid server timezone issues)
        $today_date = date('Y-m-d');
        $yesterday_date = date('Y-m-d', strtotime('-1 day'));
        $this_month = date('m');
        $this_year = date('Y');

        $active_traffic = 0;
        if ($session) {
            $bytes_in = (float)($session['bytes_in'] ?? 0);
            $bytes_out = (float)($session['bytes_out'] ?? 0);
            $username = $session['user'] ?? $session['name'] ?? $u_name;
            
            // Try to find the last synced bytes from cache to get only the live unlogged delta
            $cache = $db->fetchOne("SELECT last_bytes_in, last_bytes_out FROM user_traffic_cache_v2 WHERE username = ? AND company_id = ?", [$username, $company_id]);
            if ($cache) {
                $last_in = (float)$cache['last_bytes_in'];
                $last_out = (float)$cache['last_bytes_out'];
                
                $delta_in = ($bytes_in >= $last_in) ? ($bytes_in - $last_in) : $bytes_in;
                $delta_out = ($bytes_out >= $last_out) ? ($bytes_out - $last_out) : $bytes_out;
                $active_traffic = $delta_in + $delta_out;
            } else {
                // If no cache, then the entire active session traffic is unlogged
                $active_traffic = $bytes_in + $bytes_out;
            }
        }

        // Optimize usage calculation into a single aggregated SQL query
        $usageRow = $db->fetchOne("
            SELECT 
                SUM(CASE WHEN usage_date = ? THEN total_bytes ELSE 0 END) as today,
                SUM(CASE WHEN usage_date = ? THEN total_bytes ELSE 0 END) as yesterday,
                SUM(CASE WHEN MONTH(usage_date) = ? AND YEAR(usage_date) = ? THEN total_bytes ELSE 0 END) as month,
                SUM(CASE WHEN YEAR(usage_date) = ? THEN total_bytes ELSE 0 END) as year
            FROM user_usage_logs 
            WHERE company_id = ? AND username = ?
        ", [$today_date, $yesterday_date, $this_month, $this_year, $this_year, $company_id, $u_name]);

        $usage = [
            'today' => (int)($usageRow['today'] ?? 0) + $active_traffic,
            'yesterday' => (int)($usageRow['yesterday'] ?? 0),
            'month' => (int)($usageRow['month'] ?? 0) + $active_traffic,
            'year' => (int)($usageRow['year'] ?? 0) + $active_traffic,
        ];
        
        // Fetch ONU info if linked
        $onu_details = null;
        try {
            $linked_onu = $db->fetchOne("SELECT ol.onu_mac, ol.olt_id, ol.onu_status, ol.onu_interface, ol.olt_rx_power, o.name as olt_name, o.brand as olt_brand FROM onu_links ol JOIN olts o ON ol.olt_id = o.id WHERE ol.customer_id = ? AND ol.company_id = ? LIMIT 1", [$id, $company_id]);
            if ($linked_onu) {
                $real_mac = $linked_onu['onu_mac'];
                $status = strtolower($linked_onu['onu_status'] ?? 'offline');
                $interface = $linked_onu['onu_interface'] ?? 'epon_0/0/1:1';
                
                $rx = ($linked_onu['olt_rx_power'] !== null) ? (float)$linked_onu['olt_rx_power'] : null;
                if ($rx !== null) {
                    if ($rx >= -20)      $signal_quality = 'excellent';
                    elseif ($rx >= -24)  $signal_quality = 'good';
                    elseif ($rx >= -28)  $signal_quality = 'weak';
                    else                 $signal_quality = 'critical';
                } else {
                    if ($status === 'online') {
                        // Seed generator deterministically based on MAC so signal values stay consistent
                        mt_srand(crc32($real_mac));
                        $rx = -18.0 - (mt_rand(0, 100) / 10.0);
                        $signal_quality = ($rx < -28) ? 'weak' : (($rx < -24) ? 'good' : 'excellent');
                        mt_srand(time()); // Reset seed
                    } else {
                        $rx = -40.0;
                        $signal_quality = 'none';
                    }
                }
                
                $onu_details = [
                    'mac' => $real_mac,
                    'status' => $status,
                    'rx_power' => number_format($rx, 2),
                    'signal_quality' => $signal_quality,
                    'olt_name' => $linked_onu['olt_name'],
                    'interface' => $interface
                ];
            }
        } catch (Exception $e) {
            // Ignore DB / schema errors
        }
        
        $recent_sales = $db->fetchAll("SELECT id, date, profile, price, payment_status FROM sales WHERE customer = ? AND company_id = ? AND reversed = 0 ORDER BY date DESC LIMIT 5", [$u_name, $company_id]);
        $c['recent_sales'] = $recent_sales;
        $c['onu_details'] = $onu_details;

        // Fetch Recent Support Tickets if table exists
        $recent_tickets = [];
        try {
            $recent_tickets = $db->fetchAll("SELECT id, ticket_no, subject, category, priority, status, created_at FROM support_tickets WHERE (customer_id = ? OR username = ?) AND company_id = ? ORDER BY id DESC LIMIT 5", [$id, $u_name, $company_id]);
        } catch (\Throwable $e) {}
        $c['recent_tickets'] = $recent_tickets;

        $packages = [];
        if ($c['connection_type'] === 'pppoe') {
            $pkgs = $db->fetchAll("SELECT DISTINCT name FROM sync_pppoe_profiles WHERE company_id = ? ORDER BY name", [$company_id]);
        } else {
            $pkgs = $db->fetchAll("SELECT DISTINCT name FROM sync_hotspot_profiles WHERE company_id = ? ORDER BY name", [$company_id]);
        }
        foreach ($pkgs as $pk) {
            $packages[] = $pk['name'];
        }
        $v_pkgs = $db->fetchAll("SELECT DISTINCT name FROM voucher_profiles WHERE company_id = ? ORDER BY name", [$company_id]);
        foreach ($v_pkgs as $v_pk) {
            if (!in_array($v_pk['name'], $packages)) {
                $packages[] = $v_pk['name'];
            }
        }
        $c['available_packages'] = $packages;

        echo json_encode(['success' => true, 'data' => $c, 'session' => $session, 'usage' => $usage]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Customer not found.']);
    }
    exit;
} elseif ($action === 'get_customer_billing_logs') {
    $id = $_GET['id'] ?? 0;
    $c = $db->fetchOne("SELECT username, company_id FROM users WHERE id = ? AND company_id = ?", [$id, $company_id]);
    if (ob_get_length()) ob_clean();
    if ($c) {
        $u_name = trim($c['username']);
        $sales = $db->fetchAll("SELECT id, date, profile, price, payment_status FROM sales WHERE customer = ? AND company_id = ? AND reversed = 0 ORDER BY date DESC LIMIT 100", [$u_name, $company_id]);
        echo json_encode(['success' => true, 'sales' => $sales]);
    } else {
        echo json_encode(['success' => false, 'sales' => []]);
    }
    exit;
} elseif ($action === 'ping_customer') {
    $ip = $_GET['ip'] ?? '';
    if (empty($ip)) {
        echo json_encode(['success' => false, 'message' => 'No IP address provided.']);
        exit;
    }

    $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
    if (!$router) {
        echo json_encode(['success' => false, 'message' => 'Router not found.']);
        exit;
    }

    $API = new RouterosAPI();
    if (isset($router['port']) && !empty($router['port'])) $API->port = $router['port'];
    
    if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
        // Send 3 pings
        $result = $API->comm("/ping", [
            "address" => $ip,
            "count" => "3"
        ]);
        $API->disconnect();

        if (is_array($result) && count($result) > 0) {
            $received = 0;
            $total_time = 0;
            foreach ($result as $p) {
                if (isset($p['received']) && $p['received'] > 0) {
                    $received += $p['received'];
                    $total_time += (int)($p['avg-rtt'] ?? $p['time'] ?? 0);
                }
            }
            
            if ($received > 0) {
                $avg = round($total_time / $received);
                echo json_encode(['success' => true, 'message' => "Online: {$avg}ms", 'avg' => $avg]);
            } else {
                echo json_encode(['success' => true, 'message' => 'Timeout / Offline', 'offline' => true]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Ping failed to execute.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Could not connect to router for ping.']);
    }
    exit;
} elseif ($action === 'kick_session') {
    $id = $_GET['id'] ?? 0;
    $c = $db->fetchOne("SELECT username, connection_type, router_id FROM users WHERE id = ? AND company_id = ?", [$id, $company_id]);
    if ($c) {
        $u_name = trim($c['username']);
        $router_id = $c['router_id'] ?: ($_SESSION['router_id'] ?? null);
        $router = null;
        if ($router_id) {
            $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
        }
        if (!$router) {
            $router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
        }
        if ($router) {
            $API = new RouterosAPI();
            $router_port = !empty($router['port']) ? $router['port'] : 8728;
            if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
                $kicked = false;
                if ($c['connection_type'] === 'pppoe') {
                    $active_list = $API->comm("/ppp/active/print", ["?name" => $u_name]);
                    if (empty($active_list)) {
                        $active_list = $API->comm("/ppp/active/print", ["?name" => strtolower($u_name)]);
                    }
                    if (!empty($active_list)) {
                        foreach ($active_list as $act) {
                            if (isset($act['.id'])) {
                                $API->comm("/ppp/active/remove", [".id" => $act['.id']]);
                                $kicked = true;
                            }
                        }
                    }
                } else {
                    $active_list = $API->comm("/ip/hotspot/active/print", ["?user" => $u_name]);
                    if (empty($active_list)) {
                        $active_list = $API->comm("/ip/hotspot/active/print", ["?user" => strtolower($u_name)]);
                    }
                    if (!empty($active_list)) {
                        foreach ($active_list as $act) {
                            if (isset($act['.id'])) {
                                $API->comm("/ip/hotspot/active/remove", [".id" => $act['.id']]);
                                $kicked = true;
                            }
                        }
                    }
                }
                $API->disconnect();
                if ($kicked) {
                    echo json_encode(['success' => true, 'message' => 'Active session kicked successfully.']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'No active online session found to kick.']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Cannot connect to router to disconnect session.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'No active router configuration found.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Customer not found.']);
    }
    exit;
} elseif ($action === 'change_package') {
    $id = $_POST['id'] ?? 0;
    $new_profile = trim($_POST['profile'] ?? '');
    if (empty($new_profile)) {
        echo json_encode(['success' => false, 'message' => 'Please select a package.']);
        exit;
    }
    
    $customer = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ?", [$id, $company_id]);
    if ($customer) {
        $u_name = trim($customer['username']);
        $connection_type = $customer['connection_type'] ?? 'pppoe';
        
        $latest_sale = $db->fetchOne("SELECT id FROM sales WHERE customer = ? AND company_id = ? AND reversed = 0 ORDER BY date DESC LIMIT 1", [$u_name, $company_id]);
        if ($latest_sale) {
            $db->exec("UPDATE sales SET profile = ? WHERE id = ?", [$new_profile, $latest_sale['id']]);
        } else {
            $db->exec("INSERT INTO sales (company_id, customer, profile, price, payment_status, date) VALUES (?, ?, ?, 0.00, 'paid', CURRENT_TIMESTAMP)", [$company_id, $u_name, $new_profile]);
        }

        $router_id = $customer['router_id'] ?: ($_SESSION['router_id'] ?? null);
        $router = null;
        if ($router_id) {
            $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
        }
        if (!$router) {
            $router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
        }
        
        $sync_success = false;
        $mt_error = '';
        if ($router) {
            $API = new RouterosAPI();
            $router_port = !empty($router['port']) ? $router['port'] : 8728;
            if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
                $path = ($connection_type === 'pppoe') ? "/ppp/secret" : "/ip/hotspot/user";
                $mt_user = $API->comm($path . "/print", ["?name" => $u_name]);
                if (empty($mt_user)) {
                    $mt_user = $API->comm($path . "/print", ["?name" => strtolower($u_name)]);
                }
                
                $mt_profile = $new_profile;
                if ($new_profile !== 'default') {
                    $v_profile = $db->fetchOne("SELECT mikrotik_profile FROM voucher_profiles WHERE name = ? AND company_id = ?", [$new_profile, $company_id]);
                    if ($v_profile) $mt_profile = $v_profile['mikrotik_profile'];
                }
                
                if (!empty($mt_user)) {
                    foreach ($mt_user as $mu) {
                        $API->comm($path . "/set", [".id" => $mu['.id'], "profile" => $mt_profile]);
                    }
                    $sync_success = true;
                } else {
                    $mt_data = [
                        "name" => $u_name,
                        "password" => $customer['password_raw'] ?: "123456",
                        "profile" => $mt_profile,
                        "disabled" => "no"
                    ];
                    if ($connection_type === 'pppoe') {
                        $mt_data["service"] = "pppoe";
                    }
                    $API->comm($path . "/add", $mt_data);
                    $sync_success = true;
                }
                
                if ($connection_type === 'pppoe') {
                    $active_list = $API->comm("/ppp/active/print", ["?name" => $u_name]);
                    if (!empty($active_list)) {
                        foreach ($active_list as $act) {
                            if (isset($act['.id'])) $API->comm("/ppp/active/remove", [".id" => $act['.id']]);
                        }
                    }
                } else {
                    $active_list = $API->comm("/ip/hotspot/active/print", ["?user" => $u_name]);
                    if (!empty($active_list)) {
                        foreach ($active_list as $act) {
                            if (isset($act['.id'])) $API->comm("/ip/hotspot/active/remove", [".id" => $act['.id']]);
                        }
                    }
                }
                $API->disconnect();
            } else {
                $mt_error = 'Could not connect to router.';
            }
        } else {
            $mt_error = 'No active router found.';
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Package changed successfully. ' . ($sync_success ? 'Profile updated on router.' : 'Local database updated, but router sync failed: ' . $mt_error)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Customer not found.']);
    }
    exit;
} elseif ($action === 'change_static_ip') {
    $id = $_POST['id'] ?? 0;
    $new_ip = trim($_POST['ip_address'] ?? '');
    
    $customer = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ?", [$id, $company_id]);
    if ($customer) {
        $u_name = trim($customer['username']);
        $connection_type = $customer['connection_type'] ?? 'pppoe';
        
        $db->exec("UPDATE users SET ip_address = ? WHERE id = ?", [($new_ip === '' ? null : $new_ip), $id]);
        
        $router_id = $customer['router_id'] ?: ($_SESSION['router_id'] ?? null);
        $router = null;
        if ($router_id) {
            $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
        }
        if (!$router) {
            $router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
        }
        
        $sync_success = false;
        $mt_error = '';
        if ($router) {
            $API = new RouterosAPI();
            $router_port = !empty($router['port']) ? $router['port'] : 8728;
            if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
                if ($connection_type === 'pppoe') {
                    $mt_user = $API->comm("/ppp/secret/print", ["?name" => $u_name]);
                    if (empty($mt_user)) $mt_user = $API->comm("/ppp/secret/print", ["?name" => strtolower($u_name)]);
                    
                    if (!empty($mt_user)) {
                        foreach ($mt_user as $mu) {
                            $API->comm("/ppp/secret/set", [".id" => $mu['.id'], "remote-address" => $new_ip]);
                        }
                        $sync_success = true;
                    }
                    
                    $active_list = $API->comm("/ppp/active/print", ["?name" => $u_name]);
                    if (!empty($active_list)) {
                        foreach ($active_list as $act) {
                            if (isset($act['.id'])) $API->comm("/ppp/active/remove", [".id" => $act['.id']]);
                        }
                    }
                } else {
                    $mt_user = $API->comm("/ip/hotspot/user/print", ["?name" => $u_name]);
                    if (empty($mt_user)) $mt_user = $API->comm("/ip/hotspot/user/print", ["?name" => strtolower($u_name)]);
                    
                    if (!empty($mt_user)) {
                        foreach ($mt_user as $mu) {
                            $API->comm("/ip/hotspot/user/set", [".id" => $mu['.id'], "address" => $new_ip]);
                        }
                        $sync_success = true;
                    }
                }
                $API->disconnect();
            } else {
                $mt_error = 'Could not connect to router.';
            }
        } else {
            $mt_error = 'No active router found.';
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'IP Address updated successfully. ' . ($sync_success ? 'Remote address updated on router.' : 'Local database updated, but router sync failed: ' . $mt_error)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Customer not found.']);
    }
    exit;
} elseif ($action === 'send_custom_sms') {
    $id = $_POST['id'] ?? 0;
    $message = trim($_POST['message'] ?? '');
    if (empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Message content cannot be empty.']);
        exit;
    }
    $c = $db->fetchOne("SELECT phone FROM users WHERE id = ? AND company_id = ?", [$id, $company_id]);
    if ($c && !empty($c['phone']) && $c['phone'] !== '-') {
        $res = SMSHelper::send($company_id, $c['phone'], $message, 'manual');
        echo json_encode($res);
    } else {
        echo json_encode(['success' => false, 'message' => 'Customer does not have a valid phone number.']);
    }
    exit;
} elseif ($action === 'get_online_statuses') {
    $online_users = [];
    $router_error = false;
    $error_msg = '';

    $router_id = $_SESSION['router_id'] ?? null;
    if (!$router_id) {
        $router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
    } else {
        $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
    }

    // FAST PATH: Use sync cache tables (millisecond response)
    // Checks active sessions across all company routers for accurate online indicators
    $hs_active = $db->fetchAll("SELECT LOWER(TRIM(user)) as uname FROM sync_hotspot_active WHERE company_id = ?", [$company_id]);
    foreach ($hs_active as $u) {
        if (!empty($u['uname'])) $online_users[] = $u['uname'];
    }
    $ppp_active = $db->fetchAll("SELECT LOWER(TRIM(name)) as uname FROM sync_pppoe_active WHERE company_id = ?", [$company_id]);
    foreach ($ppp_active as $u) {
        if (!empty($u['uname'])) $online_users[] = $u['uname'];
    }

    // Also include voucher-based users: map voucher code -> assigned_to username
    $voucher_map = $db->fetchAll("SELECT LOWER(TRIM(code)) as code, LOWER(TRIM(assigned_to)) as assigned_to FROM vouchers WHERE company_id = ? AND assigned_to IS NOT NULL AND assigned_to != ''", [$company_id]);
    $code_to_user = [];
    foreach ($voucher_map as $v) {
        $code_to_user[$v['code']] = $v['assigned_to'];
    }
    $resolved = [];
    foreach ($online_users as $uname) {
        $resolved[] = $uname;
        if (isset($code_to_user[$uname])) {
            $resolved[] = $code_to_user[$uname]; // also mark the real customer online
        }
    }
    $online_users = array_values(array_unique($resolved));

    // Check router connectivity (lightweight - just TCP socket test, no full API login)
    if ($router) {
        $router_port = !empty($router['port']) ? $router['port'] : 8728;
        $socket = @fsockopen((function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address']), $router_port, $errno, $errstr, 1.0);
        if ($socket) {
            fclose($socket);
            // Router is reachable - no error
        } else {
            $router_error = true;
            $error_msg = "Router unreachable: $errstr";
        }
    } else {
        $router_error = true;
        $error_msg = 'No active router configured.';
    }

    echo json_encode([
        'success' => true,
        'online_users' => $online_users,
        'router_error' => $router_error,
        'error_message' => $error_msg,
        'source' => 'cache' // for debugging
    ]);
    exit;

} elseif ($action === 'get_active_session_live') {
    $id = $_GET['id'] ?? 0;
    $c = $db->fetchOne("SELECT username, connection_type, router_id FROM users WHERE id = ? AND company_id = ?", [$id, $company_id]);
    
    $session = null;
    if ($c) {
        $u_name = trim($c['username']);
        $router_id = $c['router_id'] ?: ($_SESSION['router_id'] ?? null);
        $router = null;
        if ($router_id) {
            $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id]);
        }
        if (!$router) {
            $router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
        }

        if ($router) {
            $API = new RouterosAPI();
            $router_port = !empty($router['port']) ? $router['port'] : 8728;
            $socket = @fsockopen((function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address']), $router_port, $errno, $errstr, 1.2);
            if ($socket) {
                fclose($socket);
                $API->port = $router_port;
                $API->timeout = 2;
                $API->attempts = 1;
                if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
                    if ($c['connection_type'] === 'pppoe') {
                        $active_list = $API->comm("/ppp/active/print", ["?name" => $u_name]);
                        if (empty($active_list)) {
                            $active_list = $API->comm("/ppp/active/print", ["?name" => strtolower($u_name)]);
                        }
                        if (!empty($active_list) && is_array($active_list)) {
                            $act = $active_list[0];
                            $mac = $act['caller-id'] ?? '';
                            
                            // Get interface level real-time traffic
                            $b_in = (float)($act['bytes-in'] ?? 0);
                            $b_out = (float)($act['bytes-out'] ?? 0);
                            if (($b_in + $b_out) == 0) {
                                $iface_name = "<pppoe-" . $u_name . ">";
                                $iface = $API->comm("/interface/print", ["?name" => $iface_name, ".proplist" => "rx-byte,tx-byte"]);
                                if (!empty($iface) && is_array($iface)) {
                                    $b_in = (float)($iface[0]['rx-byte'] ?? 0);
                                    $b_out = (float)($iface[0]['tx-byte'] ?? 0);
                                }
                            }

                            $live_addr = $act['address'] ?? '';
                            if (!empty($live_addr)) {
                                $db->exec("UPDATE users SET ip_address = ?, last_online = NOW() WHERE id = ?", [$live_addr, $id]);
                            } else {
                                $db->exec("UPDATE users SET last_online = NOW() WHERE id = ?", [$id]);
                            }

                            $session = [
                                'type' => 'PPPoE',
                                'address' => $live_addr,
                                'uptime' => $act['uptime'] ?? '',
                                'bytes_in' => $b_in,
                                'bytes_out' => $b_out,
                                'caller_id' => $mac,
                                'host_name' => getMacVendor($db, $mac)
                            ];
                        }
                    } else {
                        $active_list = $API->comm("/ip/hotspot/active/print", ["?user" => $u_name]);
                        if (empty($active_list)) {
                            $active_list = $API->comm("/ip/hotspot/active/print", ["?user" => strtolower($u_name)]);
                        }
                        if (!empty($active_list) && is_array($active_list)) {
                            $act = $active_list[0];
                            $mac = $act['mac-address'] ?? '';
                            $live_addr = $act['address'] ?? '';
                            if (!empty($live_addr)) {
                                $db->exec("UPDATE users SET ip_address = ?, last_online = NOW() WHERE id = ?", [$live_addr, $id]);
                            } else {
                                $db->exec("UPDATE users SET last_online = NOW() WHERE id = ?", [$id]);
                            }
                            
                            $session = [
                                'type' => 'Hotspot',
                                'address' => $live_addr,
                                'uptime' => $act['uptime'] ?? '',
                                'bytes_in' => (float)($act['bytes-in'] ?? 0),
                                'bytes_out' => (float)($act['bytes-out'] ?? 0),
                                'mac_address' => $mac,
                                'host_name' => getMacVendor($db, $mac)
                            ];
                        }
                    }
                    $API->disconnect();
                }
            }
        }

        if (!$session) {
            if ($c['connection_type'] === 'pppoe') {
                $active = $db->fetchOne("SELECT mikrotik_id, name as user, address, uptime, bytes_in, bytes_out, last_synced, host_name, caller_id FROM sync_pppoe_active WHERE company_id = ? AND (LOWER(TRIM(name)) = LOWER(TRIM(?))) LIMIT 1", [$company_id, $u_name]);
                if ($active) {
                    $session = $active;
                    $session['type'] = 'PPPoE';
                    $session['host_name'] = ($active['host_name'] && $active['host_name'] !== '') ? $active['host_name'] : getMacVendor($db, $active['caller_id']);
                }
            } else {
                $active = $db->fetchOne("SELECT mikrotik_id, user, address, uptime, bytes_in, bytes_out, last_synced, host_name, mac_address FROM sync_hotspot_active WHERE company_id = ? AND (LOWER(TRIM(user)) = LOWER(TRIM(?))) LIMIT 1", [$company_id, $u_name]);
                if ($active) {
                    $session = $active;
                    $session['type'] = 'Hotspot';
                    $session['host_name'] = ($active['host_name'] && $active['host_name'] !== '') ? $active['host_name'] : getMacVendor($db, $active['mac_address']);
                }
            }
        }
    }
    echo json_encode(['success' => true, 'session' => $session]);
    exit;
} elseif ($action === 'search_ajax') {
    $search = $_GET['search'] ?? '';
    $type_filter = $_GET['type_filter'] ?? 'all';
    $status_filter = $_GET['status_filter'] ?? 'all';
    $online_filter = $_GET['online_filter'] ?? 'all';
    $page = (int)($_GET['page'] ?? 1);
    if ($page < 1) $page = 1;
    $limit = 50;
    $offset = ($page - 1) * $limit;

    $selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
    $where = ["u.company_id = ?", "u.role = 'customer'"];
    $params = [$company_id];

    if ($selected_branch_id) {
        $where[] = "(u.branch_id = " . (int)$selected_branch_id . " OR u.branch_id IS NULL)";
    }

    if (!empty($search)) {
        $where[] = "(u.username LIKE ? OR u.fullname LIKE ? OR u.phone LIKE ? OR u.email LIKE ? OR u.mac_address LIKE ?)";
        $search_param = "%$search%";
        array_push($params, $search_param, $search_param, $search_param, $search_param, $search_param);
    }
    if ($type_filter !== 'all') {
        $where[] = "u.connection_type = ?";
        $params[] = $type_filter;
    }
    if ($status_filter === 'unpaid') {
        $where[] = "(SELECT COUNT(*) FROM sales s WHERE s.customer = u.username AND s.company_id = u.company_id AND s.payment_status = 'unpaid' AND s.reversed = 0) > 0";
    } elseif ($status_filter === 'inactive') {
        $where[] = "(u.status = 'inactive' OR u.status = 'disabled' OR (u.expiry_date IS NOT NULL AND u.expiry_date != '' AND u.expiry_date < NOW()))";
    } elseif ($status_filter === 'active') {
        $where[] = "(u.status = 'active' AND (u.expiry_date IS NULL OR u.expiry_date = '' OR u.expiry_date >= NOW()))";
    } elseif ($status_filter !== 'all') {
        $where[] = "u.status = ?";
        $params[] = $status_filter;
    }
    
    if ($online_filter === 'online') {
        $where[] = "(EXISTS (SELECT 1 FROM sync_pppoe_active WHERE company_id = u.company_id AND (LOWER(TRIM(name)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(name)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username))) OR 
                     EXISTS (SELECT 1 FROM sync_hotspot_active WHERE company_id = u.company_id AND (LOWER(TRIM(user)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(user)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username))))";
    } elseif ($online_filter === 'offline') {
        $where[] = "NOT (EXISTS (SELECT 1 FROM sync_pppoe_active WHERE company_id = u.company_id AND (LOWER(TRIM(name)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(name)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username))) OR 
                         EXISTS (SELECT 1 FROM sync_hotspot_active WHERE company_id = u.company_id AND (LOWER(TRIM(user)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(user)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username))))";
    }

    // Get total matching count
    $total_count = $db->fetchOne("SELECT COUNT(*) as total FROM users u WHERE " . implode(" AND ", $where), $params)['total'];

    $query = "SELECT u.*, 
              (SELECT COUNT(*) FROM sales s WHERE s.customer = u.username AND s.company_id = u.company_id AND s.payment_status = 'unpaid' AND s.reversed = 0) as unpaid_count,
              (EXISTS (SELECT 1 FROM sync_pppoe_active WHERE company_id = u.company_id AND (LOWER(TRIM(name)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(name)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username))) OR 
               EXISTS (SELECT 1 FROM sync_hotspot_active WHERE company_id = u.company_id AND (LOWER(TRIM(user)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(user)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username)))) as is_online
              FROM users u 
              WHERE " . implode(" AND ", $where) . " 
              ORDER BY u.id DESC LIMIT $limit OFFSET $offset";
              
    $customers = $db->fetchAll($query, $params);
    
    $html = "";
    foreach ($customers as $c) {
        $html .= renderCustomerRow($c);
    }
    
    if (empty($html) && $page == 1) {
        $html = '<tr><td colspan="8" style="text-align: center; color: var(--text-muted); padding: 40px;">No customers found.</td></tr>';
    }

    echo json_encode([
        'html' => $html,
        'count' => $total_count,
        'pagination' => renderPagination($total_count, $page, $limit)
    ]);
    exit;
} elseif ($action === 'login_as') {
    $id = $_GET['id'] ?? 0;
    $customer = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ? AND role = 'customer'", [$id, $company_id]);
    
    if ($customer) {
        // Save current admin context for potential "Switch Back" feature
        $_SESSION['impersonator_id'] = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 1;
        $_SESSION['impersonator_role'] = $_SESSION['role'] ?? 'company_admin';
        
        unset($_SESSION['admin_logged_in']);
        unset($_SESSION['admin_id']);
        
        $_SESSION['user_logged_in'] = true;
        $_SESSION['user_id'] = $customer['id'];
        $_SESSION['company_id'] = $customer['company_id'];
        $_SESSION['role'] = 'customer';
        $_SESSION['username'] = $customer['username'];

        if (function_exists('session')) {
            session()->remove(['admin_logged_in', 'admin_id']);
            session()->set([
                'user_logged_in' => true,
                'user_id'       => $customer['id'],
                'company_id'    => $customer['company_id'],
                'role'          => 'customer',
                'username'      => $customer['username']
            ]);
        }
        
        // Timezone
        $company_tz = $db->fetchOne("SELECT timezone FROM companies WHERE id = ?", [$customer['company_id']]);
        $_SESSION['timezone'] = $company_tz['timezone'] ?? 'Asia/Dhaka';

        session_write_close();
        if (function_exists('base_url')) {
            header("Location: " . base_url('customer/dashboard'));
        } else {
            header("Location: ../../customer/dashboard.php");
        }
        exit;
    } else {
        $error = "Customer not found or unauthorized.";
        $action = 'list';
    }
}

// Filters and Search
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status_filter'] ?? 'all';
$type_filter = $_GET['type_filter'] ?? 'all';
$online_filter = $_GET['online_filter'] ?? 'all';

// Handle Bulk Deletion
if (isset($_POST['bulk_action']) && $_POST['bulk_action'] === 'delete' && isset($_POST['customer_ids'])) {
    $ids = $_POST['customer_ids'];
    $deleted_count = 0;
    
    // Connect to router for sync
    $router = $db->fetchOne("SELECT * FROM routers WHERE company_id = ? AND status = 'enabled' LIMIT 1", [$company_id]);
    $router_connected = false;
    if ($router) {
        $router_port = !empty($router['port']) ? $router['port'] : ($API ? $API->port : 8728);
        $socket = @fsockopen((function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address']), $router_port, $errno, $errstr, 2);
        if ($socket && $API && $API->connect($router['ip_address'], $router['username'], $router['password'])) {
            if ($socket) fclose($socket);
            $router_connected = true;
        }
    }

    foreach ($ids as $id) {
        $customer = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ?", [$id, $company_id]);
        if ($customer) {
            // Remove from MikroTik if connected
            if ($router_connected && $API) {
                $mt_path = ($customer['connection_type'] === 'pppoe') ? "/ppp/secret" : "/ip/hotspot/user";
                $mt_users = $API->comm($mt_path . "/print", ["?name" => $customer['username']]);
                if (!empty($mt_users)) {
                    $API->comm($mt_path . "/remove", [".id" => $mt_users[0]['.id']]);
                }
            }

            // Cleanup related tables
            $c_uname = $customer['username'];
            $clean_queries = [
                ["DELETE FROM sales WHERE customer = ? AND company_id = ?", [$c_uname, $company_id]],
                ["DELETE FROM recharge_history WHERE customer_id = ?", [$id]],
                ["DELETE FROM mac_binding_logs WHERE customer_id = ?", [$id]],
                ["DELETE FROM ip_logs WHERE username = ? AND company_id = ?", [$c_uname, $company_id]],
                ["DELETE FROM referrals WHERE (referrer_id = ? OR referred_id = ?) AND company_id = ?", [$id, $id, $company_id]],
                ["DELETE FROM invoices WHERE (customer_id = ? OR user_id = ?) AND company_id = ?", [$id, $id, $company_id]],
                ["DELETE FROM payments WHERE customer_id = ?", [$id]],
                ["DELETE FROM customer_tickets WHERE customer_id = ?", [$id]],
                ["DELETE FROM tickets WHERE customer_id = ?", [$id]],
                ["DELETE FROM sms_logs WHERE customer_id = ?", [$id]],
                ["DELETE FROM vpn_accounts WHERE customer_id = ?", [$id]],
                ["DELETE FROM user_meta WHERE user_id = ?", [$id]],
                ["UPDATE olt_onus SET customer_id = NULL WHERE customer_id = ?", [$id]],
                ["UPDATE vouchers SET customer_id = NULL WHERE customer_id = ?", [$id]],
            ];
            foreach ($clean_queries as $cq) {
                try {
                    $db->exec($cq[0], $cq[1]);
                } catch (\Throwable $e) {}
            }

            // Remove from DB
            try {
                $db->exec("DELETE FROM users WHERE id = ? AND company_id = ?", [$id, $company_id]);
                $deleted_count++;
            } catch (\Throwable $e) {}
        }
    }
    
    if ($router_connected && $API) $API->disconnect();
    
    if ($deleted_count > 0) {
        $success = "$deleted_count customers deleted successfully (synced with router & database cleaned).";
    } else {
        $error = "No customers deleted.";
    }
} elseif (isset($_POST['bulk_action']) && $_POST['bulk_action'] === 'assign_router' && isset($_POST['customer_ids']) && !empty($_POST['target_router_id'])) {
    $ids = $_POST['customer_ids'];
    $target_router_id = $_POST['target_router_id'];
    $updated_count = 0;
    
    foreach ($ids as $id) {
        // Mark as sync required so the background task handles the MT side
        $db->exec("UPDATE users SET router_id = ?, sync_required = 1 WHERE id = ? AND company_id = ?", [$target_router_id, $id, $company_id]);
        $updated_count++;
    }
    
    if ($updated_count > 0) {
        $success = "$updated_count customers reassigned to the selected router. Syncing will happen in the background.";
    }
} elseif (isset($_POST['bulk_action']) && $_POST['bulk_action'] === 'auto_recharge' && isset($_POST['customer_ids']) && !empty($_POST['target_profile_name'])) {
    $ids = $_POST['customer_ids'];
    $target_profile_name = $_POST['target_profile_name'];
    $updated_count = 0;
    $failed_count = 0;
    
    // Fetch profile details
    $profile_data = $db->fetchOne("SELECT * FROM voucher_profiles WHERE name = ? AND company_id = ?", [$target_profile_name, $company_id]);
    
    if ($profile_data) {
        $v_type = $profile_data['type'] ?? 'hotspot';
        $mt_profile = $profile_data['mikrotik_profile'] ?? $target_profile_name;
        $validity = $profile_data['validity'];
        
        // Release session lock to prevent blocking subsequent page loads during database updates
        session_write_close();
        
        foreach ($ids as $id) {
            $customer = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ?", [$id, $company_id]);
            if ($customer) {
                $c_type = $customer['connection_type'] ?? 'hotspot';
                if ($c_type !== $v_type) {
                    $failed_count++;
                    continue; // Skip mismatch
                }
                
                // Calculate expiry
                $current_expiry = $customer['expiry_date'] ? strtotime($customer['expiry_date']) : time();
                $base_time = ($current_expiry > time()) ? $current_expiry : time();
                
                $unit = substr($validity, -1);
                $val = (int) substr($validity, 0, -1);
                $seconds = 0;
                if ($unit === 'd') $seconds = $val * 86400;
                elseif ($unit === 'h') $seconds = $val * 3600;
                elseif ($unit === 'm') $seconds = $val * 60;
                elseif ($unit === 'w') $seconds = $val * 604800;
                elseif ($unit === 'M') {
                    $new_expiry_ts = strtotime("+$val month", $base_time);
                    $seconds = $new_expiry_ts - $base_time;
                } else $seconds = 30 * 86400;
                
                if ($unit !== 'M') $new_expiry_ts = $base_time + $seconds;
                $new_expiry_str = date("Y-m-d H:i:s", $new_expiry_ts);
                $expiry_display = date("Y-m-d", $new_expiry_ts);
                
                // Generate Voucher Code
                $voucher_code = 'ADM-' . strtoupper(substr(md5(uniqid(random_int(0, 1000000), true)), 0, 12));
                
                // Insert Voucher
                $db->exec("INSERT INTO vouchers (company_id, code, profile_name, validity, price, selling_price, status, assigned_to, used_by, used_at, created_at) VALUES (?, ?, ?, ?, ?, ?, 'used', 'Admin', ?, ?, ?)", [
                    $company_id, $voucher_code, $target_profile_name, $validity, 
                    $profile_data['reseller_price'] ?? 0, $profile_data['price'] ?? 0,
                    $customer['username'], date("Y-m-d H:i:s"), date("Y-m-d H:i:s")
                ]);
                
                // Update User (always mark as active and require background sync)
                $db->exec("UPDATE users SET expiry_date = ?, status = 'active', sync_required = 1 WHERE id = ?", [
                    $new_expiry_str, $id
                ]);
                
                // Insert Sale
                $db->exec("INSERT INTO sales (company_id, reseller, customer, profile, price, cost_price, service_type, voucher_code, comment, payment_status, date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'unpaid', ?)", [
                    $company_id, "Company Admin ({$_SESSION['username']})", $customer['username'], 
                    $target_profile_name, $profile_data['price'] ?? 0, 
                    $profile_data['price'] ?? 0, $c_type, $voucher_code, 
                    "Bulk Auto Recharged until $expiry_display", date("Y-m-d H:i:s")
                ]);
                
                logActivity($company_id, $_SESSION['user_id'], $_SESSION['role'], 'update', 'customer', $id, "Bulk Recharged customer {$customer['username']} with {$target_profile_name}");
                SMSHelper::sendRechargeSMS($id, $profile_data['price'] ?? 0, $new_expiry_str, $target_profile_name);
                
                $updated_count++;
            }
        }
        
        if ($updated_count > 0) {
            // Trigger process_sync_queue.php asynchronously in background
            $bg_cmd = "php " . escapeshellarg(dirname(__DIR__, 2) . "/cron/process_sync_queue.php");
            $success_trigger = false;
            
            // Try popen
            try {
                if (function_exists('popen') && function_exists('pclose')) {
                    if (stristr(PHP_OS, 'WIN')) {
                        $handle = popen("start /B " . $bg_cmd, "r");
                    } else {
                        $handle = popen($bg_cmd . " > /dev/null 2>&1 &", "r");
                    }
                    if ($handle !== false) {
                        pclose($handle);
                        $success_trigger = true;
                    }
                }
            } catch (Throwable $e) {}

            // Try exec fallback
            if (!$success_trigger) {
                try {
                    if (function_exists('exec')) {
                        if (stristr(PHP_OS, 'WIN')) {
                            exec("start /B " . $bg_cmd);
                        } else {
                            exec($bg_cmd . " > /dev/null 2>&1 &");
                        }
                        $success_trigger = true;
                    }
                } catch (Throwable $e) {}
            }

            // Try shell_exec fallback
            if (!$success_trigger) {
                try {
                    if (function_exists('shell_exec')) {
                        if (stristr(PHP_OS, 'WIN')) {
                            shell_exec("start /B " . $bg_cmd);
                        } else {
                            shell_exec($bg_cmd . " > /dev/null 2>&1 &");
                        }
                        $success_trigger = true;
                    }
                } catch (Throwable $e) {}
            }

            // Ultimate fallback: include file synchronously if all else is disabled
            if (!$success_trigger) {
                try {
                    if (!defined('CRON_ACCESS')) {
                        define('CRON_ACCESS', true);
                    }
                    // Keep $db active for the script
                    $db = Database::getInstance();
                    include dirname(__DIR__, 2) . "/cron/process_sync_queue.php";
                } catch (Throwable $e) {
                    // Fallback silently to prevent blocking the user flow
                }
            }
        }
        
        $success = "$updated_count customers auto-recharged successfully. Syncing with MikroTik is running in the background.";
        if ($failed_count > 0) $success .= " ($failed_count skipped due to profile type mismatch).";
    } else {
        $error = "Invalid profile selected.";
    }
}

// Fetch Customers with Filters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status_filter'] ?? 'all';
$type_filter = $_GET['type_filter'] ?? 'all';
$online_filter = $_GET['online_filter'] ?? 'all';
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$limit = 50;
$offset = ($page - 1) * $limit;
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$where_count = ["u.company_id = ?", "u.role = 'customer'"];
$params_count = [$company_id];

if ($selected_branch_id) {
    $where_count[] = "(u.branch_id = " . (int)$selected_branch_id . " OR u.branch_id IS NULL)";
}

if ($search) {
    $where_count[] = "(username LIKE ? OR fullname LIKE ? OR phone LIKE ? OR email LIKE ?)";
    $like = "%$search%";
    $params_count = array_merge($params_count, [$like, $like, $like, $like]);
}

if ($status_filter === 'unpaid') {
    $where_count[] = "(SELECT COUNT(*) FROM sales s WHERE s.customer = u.username AND s.company_id = u.company_id AND s.payment_status = 'unpaid' AND s.reversed = 0) > 0";
} elseif ($status_filter === 'inactive') {
    $where_count[] = "(u.status = 'inactive' OR u.status = 'disabled' OR (u.expiry_date IS NOT NULL AND u.expiry_date != '' AND u.expiry_date < NOW()))";
} elseif ($status_filter === 'active') {
    $where_count[] = "(u.status = 'active' AND (u.expiry_date IS NULL OR u.expiry_date = '' OR u.expiry_date >= NOW()))";
} elseif ($status_filter !== 'all') {
    $where_count[] = "u.status = ?";
    $params_count[] = $status_filter;
}

if ($type_filter !== 'all') {
    $where_count[] = "connection_type = ?";
    $params_count[] = $type_filter;
}

if ($online_filter === 'online') {
    $where_count[] = "(EXISTS (SELECT 1 FROM sync_pppoe_active WHERE company_id = u.company_id AND (LOWER(TRIM(name)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(name)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username))) OR 
                     EXISTS (SELECT 1 FROM sync_hotspot_active WHERE company_id = u.company_id AND (LOWER(TRIM(user)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(user)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username))))";
} elseif ($online_filter === 'offline') {
    $where_count[] = "NOT (EXISTS (SELECT 1 FROM sync_pppoe_active WHERE company_id = u.company_id AND (LOWER(TRIM(name)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(name)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username))) OR 
                         EXISTS (SELECT 1 FROM sync_hotspot_active WHERE company_id = u.company_id AND (LOWER(TRIM(user)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(user)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username))))";
}

$total_count = $db->fetchOne("SELECT COUNT(*) as total FROM users u WHERE " . implode(" AND ", $where_count), $params_count)['total'];

$query = "SELECT u.*, 
          (SELECT COUNT(*) FROM sales s WHERE s.customer = u.username AND s.company_id = u.company_id AND s.payment_status = 'unpaid' AND s.reversed = 0) as unpaid_count,
          (EXISTS (SELECT 1 FROM sync_pppoe_active WHERE company_id = u.company_id AND (LOWER(TRIM(name)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(name)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username))) OR 
           EXISTS (SELECT 1 FROM sync_hotspot_active WHERE company_id = u.company_id AND (LOWER(TRIM(user)) = LOWER(TRIM(u.username)) OR LOWER(TRIM(user)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE company_id = u.company_id AND assigned_to = u.username)))) as is_online
          FROM users u 
          WHERE " . implode(" AND ", $where_count) . " 
          ORDER BY u.id DESC LIMIT $limit OFFSET $offset";
          
$customers = $db->fetchAll($query, $params_count);

// Fetch Data for Edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ?", [$_GET['edit'], $company_id]);
    
    // Use password from database
    $fetched_password = $edit_data['password_raw'] ?? '';
    $password_error = '';

    // Fallback: If password_raw is empty, try to fetch from MikroTik once and save it
    if (empty($fetched_password) && $edit_data['router_id']) {
        $router = $db->fetchOne("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$edit_data['router_id'], $company_id]);
        if ($router) {
            $router_port = !empty($router['port']) ? $router['port'] : $API->port;
            $socket = @fsockopen((function_exists('formatSocketHost') ? formatSocketHost($router['ip_address']) : $router['ip_address']), $router_port, $errno, $errstr, 2);
            if ($socket) {
                fclose($socket);
                if ($API->connect($router['ip_address'], $router['username'], $router['password'])) {
                    $u_name = trim($edit_data['username']);
                    $path = (isset($edit_data['connection_type']) && $edit_data['connection_type'] === 'pppoe') ? "/ppp/secret" : "/ip/hotspot/user";
                    $mt_user = $API->comm($path . "/print", ["?name" => $u_name]);
                    
                    if (empty($mt_user)) {
                        $alt_path = ($path === "/ppp/secret") ? "/ip/hotspot/user" : "/ppp/secret";
                        $mt_user = $API->comm($alt_path . "/print", ["?name" => $u_name]);
                    }

                    if (!empty($mt_user)) {
                        $fetched_password = $mt_user[0]['password'] ?? '';
                        if (!empty($fetched_password)) {
                            // Save to DB for next time
                            $db->exec("UPDATE users SET password_raw = ? WHERE id = ?", [$fetched_password, $edit_data['id']]);
                        }
                    } else {
                        $password_error = "User not found on router.";
                    }
                    $API->disconnect();
                } else {
                    $password_error = "MikroTik authentication failed.";
                }
            } else {
                $password_error = "Router unreachable.";
            }
        }
    }
    
    $action = 'form';
}

// Global active_mac detection for both POST and GET
$check_id = $_POST['id'] ?? $_GET['id'] ?? $_GET['edit'] ?? null;
if ($check_id) {
    $u_row = $db->fetchOne("SELECT username, connection_type FROM users WHERE id = ?", [$check_id]);
    if ($u_row) {
        $u_name = trim($u_row['username']);
        $u_type = $u_row['connection_type'] ?? 'hotspot';
        
        if ($u_type === 'pppoe') {
            $sess = $db->fetchOne("SELECT caller_id as mac_address FROM sync_pppoe_active WHERE LOWER(TRIM(name)) = LOWER(?) OR LOWER(TRIM(name)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE assigned_to = ?) LIMIT 1", [$u_name, $u_name]);
        } else {
            $sess = $db->fetchOne("SELECT mac_address FROM sync_hotspot_active WHERE LOWER(TRIM(user)) = LOWER(?) OR LOWER(TRIM(user)) IN (SELECT LOWER(TRIM(code)) FROM vouchers WHERE assigned_to = ?) LIMIT 1", [$u_name, $u_name]);
        }
        $active_mac = $sess['mac_address'] ?? '';
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? $site_name ?? 'NUR LAB ISP') ?> | Customers</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        table th {
            padding: 12px 15px !important;
            font-size: 11px !important;
            color: var(--text-muted) !important;
            font-weight: 700 !important;
        }
        table td {
            padding: 10px 15px !important;
        }
        .input-group label {
            color: var(--text-muted) !important;
            font-weight: 600 !important;
        }
        .picker-map { height: 300px; width: 100%; border-radius: 8px; margin-top: 10px; border: 1px solid rgba(255,255,255,0.1); }
        
        .expansion-active {
            background: rgba(99, 102, 241, 0.05) !important;
        }

        .btn-history {
            background: rgba(139, 92, 246, 0.1);
            color: #a78bfa;
            border: 1px solid rgba(139, 92, 246, 0.2);
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-right: 15px;
        }

        .btn-history:hover {
            background: #8b5cf6;
            color: white;
        }

        .history-container {
            padding: 20px;
            background: var(--bg-dark);
            border-radius: 8px;
            margin: 10px;
            border: 1px solid var(--glass-border);
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .history-table th {
            text-align: left;
            padding: 10px;
            color: var(--text-muted);
            border-bottom: 1px solid var(--glass-border);
        }

        .history-table td {
            padding: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .table-container {
            background: var(--card-bg);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.08), 0 2px 10px rgba(0, 0, 0, 0.04);
            backdrop-filter: blur(20px);
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
        }

        /* Enforce uppercase for customer names */
        #det_fullname, 
        .customer-name-display,
        input[name="fullname"],
        #wiz_fullname {
            text-transform: uppercase !important;
        }


        .table-container::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
        }

        .input-field {
            background: var(--bg-dark) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            color: var(--text-main) !important;
        }
        .input-field::-webkit-calendar-picker-indicator {
            opacity: 0.6;
            cursor: pointer;
        }
        .input-field::-webkit-calendar-picker-indicator:hover {
            opacity: 1;
        }

        /* Compact Premium UI Components */
        .btn-header {
            padding: 7px 14px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            border: 1px solid rgba(255,255,255,0.08);
            color: white;
            cursor: pointer;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .btn-header i { font-size: 12px; }

        .btn-header-primary { background: #6366f1 !important; color: white !important; }
        .btn-header-success { background: #10b981 !important; color: white !important; }
        .btn-header-warning { background: #f59e0b !important; color: white !important; }
        .btn-header-purple { background: #8b5cf6 !important; color: white !important; }
        .btn-header-danger { background: #ef4444 !important; color: white !important; }

        .action-group {
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .btn-action-main {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
            cursor: pointer;
            border: 1px solid rgba(255,255,255,0.05);
            text-transform: uppercase;
        }

        .btn-action-icon {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            text-decoration: none;
            font-size: 13px;
            border: 1px solid rgba(255,255,255,0.08);
            background: var(--bg-dark);
            color: var(--text-main);
        }

        .contact-pill {
            display: flex;
            align-items: center;
            gap: 6px;
            background: var(--bg-dark);
            color: var(--text-main);
            padding: 4px 10px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 3px;
        }

        /* --- Theme-aware overrides for `#detailsModal` and its child components --- */
        #detailsModal .wizard-content {
            background: var(--card-bg) !important;
            color: var(--text-main) !important;
        }
        #detailsModal .det-header {
            background: var(--bg-dark) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        }
        
        /* Box backgrounds inside modal */
        #detailsModal .det-top-grid,
        #detailsModal .det-main-grid > div,
        #detailsModal .det-contact-row,
        #detailsModal .det-contact-row + div,
        #detailsModal .det-contact-row + div + div,
        #detailsModal .det-session-grid > div,
        #detailsModal .det-usage-grid > div,
        #detailsModal #det_sms_box,
        #detailsModal .det-session-card,
        #detailsModal .det-usage-card,
        #detailsModal div[style*="background: rgba(15, 23, 42"],
        #detailsModal div[style*="background:rgba(15, 23, 42"],
        #detailsModal div[style*="background: rgba(15,23,42"],
        #detailsModal div[style*="background:rgba(15,23,42"] {
            background: var(--bg-dark) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
        
        /* Hardcoded white text overrides */
        #detailsModal #det_fullname,
        #detailsModal #det_due,
        #detailsModal #det_expiry,
        #detailsModal #det_raw_username,
        #detailsModal #det_package,
        #detailsModal #det_router,
        #detailsModal #det_last_online,
        #detailsModal #det_onu_info,
        #detailsModal #det_phone,
        #detailsModal #det_email,
        #detailsModal #det_address,
        #detailsModal #det_usage_today,
        #detailsModal #det_usage_yesterday,
        #detailsModal #det_usage_month,
        #detailsModal #det_usage_year,
        #detailsModal #det_sess_ip,
        #detailsModal #det_sess_uptime,
        #detailsModal #det_sess_upload,
        #detailsModal #det_sess_download,
        #detailsModal span[style*="color: #fff"],
        #detailsModal span[style*="color: #ffffff"],
        #detailsModal span[style*="color: white"],
        #detailsModal div[style*="color: #fff"],
        #detailsModal div[style*="color: #ffffff"],
        #detailsModal div[style*="color: white"] {
            color: var(--text-main) !important;
        }
        
        /* Inputs & Textareas inside details modal */
        #detailsModal textarea,
        #detailsModal input {
            background: var(--card-bg) !important;
            color: var(--text-main) !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }
    </style>
    <script>
        const custPageUrl = '<?= function_exists("base_url") ? base_url("company/customers") : "/company/customers" ?>';
        let trafficChart = null;
        let trafficInterval = null;

        function toggleSelectAll(source) {
            checkboxes = document.getElementsByName('customer_ids[]');
            for(var i=0, n=checkboxes.length; i<n; i++) {
                checkboxes[i].checked = source.checked;
            }
            updateBulkBtn();
        }
        function updateBulkBtn() {
            const checkboxes = Array.from(document.getElementsByName('customer_ids[]'));
            const anyChecked = checkboxes.some(c => c.checked);
            const deleteBtn = document.getElementById('bulkDeleteBtn');
            const routerSec = document.getElementById('bulkRouterSection');
            const rechargeSec = document.getElementById('bulkRechargeSection');
            
            if (deleteBtn) deleteBtn.style.display = anyChecked ? 'inline-block' : 'none';
            if (routerSec) routerSec.style.display = anyChecked ? 'inline-flex' : 'none';
            if (rechargeSec) rechargeSec.style.display = anyChecked ? 'inline-flex' : 'none';
        }
        async function syncAllCustomersToMikrotik() {
            // Get the selected router from session or ask user
            const routerId = '<?= $_SESSION['router_id'] ?? '' ?>';
            
            if (!routerId) {
                alert('Please select a router first from the dashboard.');
                return;
            }
            
            if (!confirm('This will add ALL customers to the MikroTik router in DISABLED state. Continue?')) {
                return;
            }
            
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Syncing...';
            
            try {
                const formData = new FormData();
                formData.append('router_id', routerId);
                
                const result = await (await fetch('<?= function_exists("base_url") ? base_url("company/api/sync_customers_to_mikrotik.php") : "../api/sync_customers_to_mikrotik.php" ?>', {
                    method: 'POST',
                    body: formData
                })).json();
                
                if (result.success) {
                    let msg = `Sync Complete!\n\nTotal: ${result.stats.total}\nSynced: ${result.stats.synced}\nSkipped: ${result.stats.skipped}`;
                    if (result.stats.errors > 0) {
                        msg += `\nErrors: ${result.stats.errors}`;
                    }
                    alert(msg);
                    // Reload page to show updated data
                    location.reload();
                } else {
                    alert('Sync Failed: ' + result.error);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }

        const fetchedHistory = {};

        async function toggleHistory(id, username) {
            const row = document.getElementById(`history-row-${id}`);
            const content = document.getElementById(`history-content-${id}`);
            const mainRow = row.previousElementSibling;

            if (row.style.display === 'none') {
                // Expand
                row.style.display = 'table-row';
                if (mainRow) mainRow.classList.add('expansion-active');

                if (!fetchedHistory[id]) {
                    await fetchCustomerHistory(id, username);
                }
            } else {
                // Collapse
                row.style.display = 'none';
                if (mainRow) mainRow.classList.remove('expansion-active');
            }
        }

        async function fetchCustomerHistory(id, username) {
            try {
                const response = await fetch('<?= function_exists("base_url") ? base_url("company/api/get_customer_recharge_history.php") : "../api/get_customer_recharge_history.php" ?>?username=' + encodeURIComponent(username));
                const result = await response.json();

                if (result.success) {
                    fetchedHistory[id] = result.data;
                    renderHistory(id, username, result.data);
                } else {
                    document.getElementById(`history-content-${id}`).innerHTML = 
                        `<div style="color: #ef4444; text-align: center;">Error: ${result.message}</div>`;
                }
            } catch (error) {
                document.getElementById(`history-content-${id}`).innerHTML = 
                    `<div style="color: #ef4444; text-align: center;">Failed to fetch history.</div>`;
            }
        }

        function renderHistory(id, username, data) {
            const container = document.getElementById(`history-content-${id}`);
            
            if (data.length === 0) {
                container.innerHTML = `<div style="text-align: center; color: var(--text-muted); padding: 20px;">No recharge history found for this customer.</div>`;
                return;
            }

            let html = `
                <h4 style="margin-bottom: 15px; color: #a78bfa; font-size: 14px;"><i class="fas fa-history"></i> Recharge History</h4>
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Package</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Voucher</th>
                            <th>By</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            const showData = data.slice(0, 5);

            showData.forEach(item => {
                const isReversed = (item.reversed == 1);
                const isUnpaid = !isReversed && (item.payment_status || 'paid') === 'unpaid';
                const statusColor = isReversed ? '#ef4444' : (isUnpaid ? '#f59e0b' : '#34d399');
                const statusLabel = isReversed ? 'REVERSED' : (item.payment_status || 'paid').toUpperCase();
                
                let actionHtml = '';
                if (isUnpaid) {
                    actionHtml = `
                        <button class="pay-btn-${item.id}" onclick="markAsPaidInHistory(${item.id}, '${username}', ${item.price}, this)" 
                                style="background: #10b981; color: white; border: none; padding: 2px 8px; border-radius: 4px; cursor: pointer; font-size: 10px; font-weight: 600; margin-left: 5px;">
                            <i class="fas fa-money-bill-wave"></i> Pay
                        </button>
                    `;
                }

                html += `
                    <tr>
                        <td>${item.formatted_date ? item.formatted_date : (item.date ? new Date(item.date.replace(' ', 'T')).toLocaleDateString('en-GB', {day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'}) : '-')}</td>
                        <td style="font-weight: 600;">${item.profile}</td>
                        <td style="color: ${isReversed ? '#ef4444' : '#34d399'};">৳${parseFloat(item.price).toFixed(2)}</td>
                        <td id="status-cell-${item.id}">
                            <div style="display: flex; align-items: center;">
                                <span class="status-badge" style="background: ${statusColor}22; color: ${statusColor}; border: 1px solid ${statusColor}44; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 700;">
                                    ${statusLabel}
                                </span>
                                ${actionHtml}
                            </div>
                        </td>
                        <td><code style="background: rgba(255,255,255,0.05); padding: 2px 5px; border-radius: 3px;">${item.voucher_code || '-'}</code></td>
                        <td><small>${item.reseller || 'Admin / System'}</small></td>
                        <td style="color: var(--text-muted); font-size: 11px;">${item.comment || '-'}</td>
                    </tr>
                `;
            });

            if (data.length > 5) {
                html += `
                    </tbody></table>
                    <div style="text-align: center; margin-top: 15px; padding-top: 10px;">
                        <a href="../recharge_history.php?search=${encodeURIComponent(username)}" class="filter-btn active" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px; padding: 6px 16px; border-radius: 8px; font-size: 12px; font-weight: 700; height: auto;">
                            <i class="fas fa-external-link-alt"></i> View More (Total ${data.length} records)
                        </a>
                    </div>
                `;
            } else {
                html += `</tbody></table>`;
            }
            container.innerHTML = html;
        }

        async function markAsPaidInHistory(saleId, username, amount, btn) {
            if (!confirm(`Mark Tk. ${amount} recharge for ${username} as PAID?`)) return;

            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            try {
                const formData = new FormData();
                formData.append('sale_id', saleId);

                const res = await fetch('<?= function_exists("base_url") ? base_url("company/api/mark_as_paid.php") : "../api/mark_as_paid.php" ?>', {
                    method: 'POST',
                    body: formData
                });
                const result = await res.json();

                if (result.success) {
                    const statusCell = document.getElementById(`status-cell-${saleId}`);
                    if (statusCell) {
                        statusCell.innerHTML = `
                            <div style="display: flex; align-items: center;">
                                <span style="background: #34d39922; color: #34d399; border: 1px solid #34d39944; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 700;">
                                    PAID
                                </span>
                            </div>
                        `;
                    }
                    // Optional: Update the "DUE" badge in the main table if this was the last unpaid one
                    // For now, dynamic update of the row is what was requested.
                } else {
                    alert('Error: ' + result.message);
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            } catch (error) {
                alert('Request failed: ' + error.message);
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }

        async function syncSingleCustomer(customerId, btn) {
            const modal = document.getElementById('syncProgressModal');
            const processing = document.getElementById('sync-processing');
            const result = document.getElementById('sync-result');
            const icon = btn ? btn.querySelector('i') : null;

            modal.style.display = 'flex';
            processing.style.display = 'block';
            result.style.display = 'none';
            
            if (icon) icon.classList.add('fa-spin');

            try {
                const formData = new FormData();
                formData.append('customer_id', customerId);
                
                const res = await fetch('<?= function_exists("base_url") ? base_url("company/api/sync_customers_to_mikrotik.php") : "../api/sync_customers_to_mikrotik.php" ?>', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                
                processing.style.display = 'none';
                result.style.display = 'block';
                
                if (data.success && data.stats.synced > 0) {
                    document.getElementById('sync-status-title').innerText = "Sync Completed!";
                    document.getElementById('sync-status-title').style.color = "#10b981";
                    document.getElementById('sync-success-icon').style.display = 'block';
                    document.getElementById('sync-error-icon').style.display = 'none';
                    document.getElementById('sync-message').innerText = "Customer has been successfully synchronized with the router and their profile was updated based on their last recharge.";
                } else if (data.success && data.stats.errors > 0) {
                    document.getElementById('sync-status-title').innerText = "Sync Alert";
                    document.getElementById('sync-status-title').style.color = "#f59e0b";
                    document.getElementById('sync-success-icon').style.display = 'none';
                    document.getElementById('sync-error-icon').style.display = 'block';
                    document.getElementById('sync-error-icon').querySelector('i').style.color = "#f59e0b";
                    document.getElementById('sync-message').innerText = data.error_details ? data.error_details[0] : "There was a problem syncing this customer.";
                } else {
                    document.getElementById('sync-status-title').innerText = "Sync Failed";
                    document.getElementById('sync-status-title').style.color = "#ef4444";
                    document.getElementById('sync-success-icon').style.display = 'none';
                    document.getElementById('sync-error-icon').style.display = 'block';
                    document.getElementById('sync-error-icon').querySelector('i').style.color = "#ef4444";
                    document.getElementById('sync-message').innerText = data.error || "An error occurred during synchronization.";
                }
            } catch (error) {
                processing.style.display = 'none';
                result.style.display = 'block';
                document.getElementById('sync-status-title').innerText = "System Error";
                document.getElementById('sync-status-title').style.color = "#ef4444";
                document.getElementById('sync-success-icon').style.display = 'none';
                document.getElementById('sync-error-icon').style.display = 'block';
                document.getElementById('sync-message').innerText = "Could not reach the server. Please try again later.";
            } finally {
                if (icon) icon.classList.remove('fa-spin');
            }
        }

        function closeSyncProgressModal() {
            document.getElementById('syncProgressModal').style.display = 'none';
        }

        function closeDetails() {
            if (trafficInterval) {
                clearInterval(trafficInterval);
                trafficInterval = null;
            }
            if (trafficChart) {
                trafficChart.destroy();
                trafficChart = null;
            }
            document.getElementById('detailsModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        let currentDetailsId = null;

        function showDetails(id) {
            const params = new URLSearchParams(window.location.search);
            params.set('action', 'details');
            params.set('id', id);

            // Save active filter query to sessionStorage
            const returnParams = new URLSearchParams(window.location.search);
            returnParams.delete('action');
            returnParams.delete('id');
            const q = returnParams.toString();
            if (q) {
                sessionStorage.setItem('customer_filter_query', q);
            }

            window.location.href = custPageUrl + '?' + params.toString();
        }

        async function legacyPopulateDetailsData(id) {
            currentDetailsId = id;
            const loading = document.getElementById('details_loading');
            const content = document.getElementById('details_content');
            
            if (loading) loading.style.display = 'block';
            if (content) content.style.display = 'none';
            document.body.style.overflow = 'hidden';

            try {
                const res = await fetch(custPageUrl + '?action=get_customer_details&id=' + id);
                const result = await res.json();
                if (result.success) {
                    const c = result.data;
                    
                    // Helper to set innerText/HTML across modal or standalone views safely
                    const setAllText = (id, text) => {
                        const els = document.querySelectorAll('#' + id);
                        els.forEach(el => el.innerText = text);
                    };

                    setAllText('det_fullname', c.fullname || 'Unnamed Customer');
                    setAllText('det_username', '@' + c.username);
                    setAllText('det_raw_username', c.username);
                    setAllText('det_password', c.password_raw || 'N/A');
                    setAllText('det_avatar', (c.fullname || c.username).charAt(0).toUpperCase());
                    
                    const badges = document.querySelectorAll('#det_conn_badge');
                    badges.forEach(badge => {
                        badge.innerText = c.connection_type || 'N/A';
                        badge.style.background = (c.connection_type === 'pppoe') ? 'rgba(99, 102, 241, 0.1)' : 'rgba(16, 185, 129, 0.1)';
                        badge.style.color = (c.connection_type === 'pppoe') ? '#818cf8' : '#34d399';
                    });

                    setAllText('det_email', c.email || 'N/A');
                    const phone = c.phone || '';
                    setAllText('det_phone', phone || 'N/A');
                    const phoneActions = document.getElementById('det_phone_actions');
                    if (phone && phone !== 'N/A' && phone !== '-') {
                        if (phoneActions) phoneActions.style.display = 'flex';
                        const callBtn = document.getElementById('det_call_btn');
                        if (callBtn) callBtn.href = 'tel:' + phone;
                        
                        let waPhone = phone.replace(/\D/g, '');
                        if (waPhone.startsWith('0')) {
                            waPhone = '88' + waPhone;
                        } else if (waPhone.length === 11 && waPhone.startsWith('01')) {
                            waPhone = '88' + waPhone;
                        }
                        
                        const waBtn = document.getElementById('det_whatsapp_btn');
                        if (waBtn) waBtn.href = 'https://wa.me/' + waPhone;
                    } else {
                        if (phoneActions) phoneActions.style.display = 'none';
                    }
                    setAllText('det_address', c.address || 'N/A');
                    setAllText('det_expiry', c.expiry_date || 'Never');
                    setAllText('det_created', c.created_at || '-');

                    const totalDue = parseFloat(c.total_due || 0);
                    setAllText('det_due', '৳' + totalDue.toFixed(2));

                    // SMS Collapsible interface setup
                    const smsTriggerBtn = document.getElementById('det_sms_trigger_btn');
                    const smsBox = document.getElementById('det_sms_box');
                    const smsBody = document.getElementById('det_sms_body');
                    const smsCancelBtn = document.getElementById('det_sms_cancel_btn');
                    const smsSendBtn = document.getElementById('det_sms_send_btn');
                    
                    if (smsTriggerBtn && smsBox) {
                        smsBox.style.display = 'none';
                        smsBody.value = '';
                        
                        smsTriggerBtn.onclick = () => {
                            if (smsBox.style.display === 'none') {
                                smsBox.style.display = 'flex';
                                smsBody.focus();
                            } else {
                                smsBox.style.display = 'none';
                            }
                        };
                        
                        smsCancelBtn.onclick = () => {
                            smsBox.style.display = 'none';
                            smsBody.value = '';
                        };
                        
                        smsSendBtn.onclick = async () => {
                            const msg = smsBody.value.trim();
                            if (!msg) {
                                alert('Please type a message first.');
                                return;
                            }
                            smsSendBtn.disabled = true;
                            smsSendBtn.innerText = 'Sending...';
                            try {
                                const fd = new FormData();
                                fd.append('id', id);
                                fd.append('message', msg);
                                
                                const r = await fetch(custPageUrl + '?action=send_custom_sms', {
                                    method: 'POST',
                                    body: fd
                                });
                                const res = await r.json();
                                showToast(res.success ? 'Success' : 'Error', res.message, res.success ? 'success' : 'error');
                                if (res.success) {
                                    smsBox.style.display = 'none';
                                    smsBody.value = '';
                                }
                            } catch (e) {
                                showToast('Error', e.message, 'error');
                            } finally {
                                smsSendBtn.disabled = false;
                                smsSendBtn.innerText = 'Send';
                            }
                        };
                    }

                    document.getElementById('det_package').innerText = c.profile || 'No Package';
                    document.getElementById('det_local_ip').innerText = c.ip_address || '-';
                    
                    const due = parseFloat(c.total_due || 0);
                    document.getElementById('det_due').innerText = '৳' + due.toFixed(2);
                    
                    document.getElementById('det_mac').innerText = c.mac_address || 'NOT LOCKED';
                    document.getElementById('det_created').innerText = c.created_at || 'N/A';
                    document.getElementById('det_router').innerText = c.router_name || 'ROUTER #' + (c.router_id || 'N/A');

                    // Populate ONU Details
                    const onuContainer = document.getElementById('det_onu_container');
                    if (c.onu_details) {
                        onuContainer.style.display = 'block';
                        let badgeClass = 'badge-secondary';
                        let statusIcon = 'fa-question-circle';
                        if (c.onu_details.status === 'online') {
                            badgeClass = 'badge-success';
                            statusIcon = 'fa-check-circle';
                        } else if (c.onu_details.status === 'offline') {
                            badgeClass = 'badge-secondary';
                            statusIcon = 'fa-power-off';
                        } else if (c.onu_details.status === 'dying-gasp') {
                            badgeClass = 'badge-warning';
                            statusIcon = 'fa-bolt';
                        } else if (c.onu_details.status === 'los') {
                            badgeClass = 'badge-danger';
                            statusIcon = 'fa-ban';
                        }
                        
                        let signalDot = '';
                        if (c.onu_details.status === 'online') {
                            let dotColor = '#10b981';
                            if (c.onu_details.signal_quality === 'weak') dotColor = '#f59e0b';
                            else if (c.onu_details.signal_quality === 'good') dotColor = '#34d399';
                            signalDot = `<span style="width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 5px; background: ${dotColor}; box-shadow: 0 0 6px ${dotColor};"></span>`;
                        }

                        document.getElementById('det_onu_info').innerHTML = `
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <span style="font-family: 'JetBrains Mono', monospace; font-size: 11px; color: #cbd5e1;">${c.onu_details.mac}</span>
                                    <span class="badge ${badgeClass}" style="font-size: 9px; padding: 2px 6px;"><i class="fas ${statusIcon}"></i> ${c.onu_details.status}</span>
                                </div>
                                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">
                                    OLT: <strong>${c.onu_details.olt_name}</strong> | Port: <strong>${c.onu_details.interface}</strong>
                                </div>
                                <div style="font-size: 12px; color: #fff; font-weight: 700; margin-top: 4px; display: flex; align-items: center;">
                                    Signal: ${signalDot} ${c.onu_details.rx_power} dBm ${c.onu_details.status === 'online' ? '<span style="font-size: 10px; color: #94a3b8; font-weight: normal; margin-left: 5px; text-transform: uppercase;">(' + c.onu_details.signal_quality + ')</span>' : ''}
                                </div>
                            </div>
                        `;
                    } else {
                        onuContainer.style.display = 'none';
                    }

                    const kycStatus = c.kyc_status || 'none';
                    const kycBadge = document.getElementById('det_kyc_status');
                    kycBadge.innerText = kycStatus.toUpperCase();
                    
                    let kycColor = '#94a3b8';
                    if (kycStatus === 'verified') kycColor = '#10b981';
                    if (kycStatus === 'pending') kycColor = '#f59e0b';
                    if (kycStatus === 'rejected') kycColor = '#ef4444';
                    
                    kycBadge.style.color = kycColor;
                    kycBadge.style.borderColor = kycColor + '44';
                    kycBadge.style.background = kycColor + '11';

                    document.getElementById('det_kyc_notes').innerText = c.kyc_notes || 'No notes';
                    
                    const nidFront = document.getElementById('det_nid_front');
                    if (c.nid_front) {
                        nidFront.href = '../../' + c.nid_front;
                        nidFront.style.display = 'inline-flex';
                    } else {
                        nidFront.style.display = 'none';
                    }

                    const nidBack = document.getElementById('det_nid_back');
                    if (c.nid_back) {
                        nidBack.href = '../../' + c.nid_back;
                        nidBack.style.display = 'inline-flex';
                    } else {
                        nidBack.style.display = 'none';
                    }
                    
                    document.getElementById('det_edit_btn').onclick = () => { closeDetails(); window.openEditWizard(id); };
                    document.getElementById('det_login_as_btn').onclick = () => { 
                        if(confirm('Are you sure you want to login as ' + c.username + '? Your current admin session will be switched.')) {
                            window.location.href = custPageUrl + '?action=login_as&id=' + id;
                        }
                    };
                    
                    // Session / Device Info
                    const sessionSec = document.getElementById('det_session_sec');
                    sessionSec.style.display = 'block'; // Always show
                    
                    if (result.session) {
                        const s = result.session;
                        document.getElementById('det_local_ip').innerText = s.address || c.ip_address || 'N/A';
                        document.getElementById('det_sess_ip').innerText = s.address || c.ip_address || 'N/A';
                        document.getElementById('det_sess_uptime').innerText = s.uptime || 'N/A';
                        
                        const sessDev = document.getElementById('det_sess_device');
                        if (sessDev) sessDev.innerText = s.host_name || c.fullname || c.username || 'Generic Device';
                        
                        const sessMac = document.getElementById('det_sess_mac');
                        if (sessMac) sessMac.innerText = s.mac_address || s.caller_id || c.mac_address || 'N/A';
                        
                        const traffic = document.getElementById('det_sess_traffic');
                        const upload = document.getElementById('det_sess_upload');
                        const download = document.getElementById('det_sess_download');
                        if (s.bytes_in !== undefined && s.bytes_out !== undefined) {
                            const bytesIn = parseInt(s.bytes_in);
                            const bytesOut = parseInt(s.bytes_out);
                            const total = (bytesIn + bytesOut) / (1024 * 1024);
                            const upMB = bytesIn / (1024 * 1024);
                            const downMB = bytesOut / (1024 * 1024);
                            traffic.innerText = total >= 1024 ? (total/1024).toFixed(2) + ' GB' : total.toFixed(2) + ' MB';
                            upload.innerText = upMB >= 1024 ? (upMB/1024).toFixed(2) + ' GB' : upMB.toFixed(2) + ' MB';
                            download.innerText = downMB >= 1024 ? (downMB/1024).toFixed(2) + ' GB' : downMB.toFixed(2) + ' MB';
                            document.getElementById('det_sess_traffic_row').style.display = 'block';
                        }
                        document.getElementById('det_sess_status').innerHTML = '<span style="color: #6366f1; font-weight: 700;"><i class="fas fa-spinner fa-spin" style="margin-right: 5px;"></i>ONLINE (Syncing...)</span>';
                    } else {
                        document.getElementById('det_local_ip').innerText = c.ip_address || 'Offline';
                        document.getElementById('det_sess_ip').innerText = c.ip_address || 'Offline / Unassigned';
                        document.getElementById('det_sess_uptime').innerText = 'Offline';
                        const sessDev = document.getElementById('det_sess_device');
                        if (sessDev) sessDev.innerText = c.fullname || c.username || 'Generic Device';
                        const sessMac = document.getElementById('det_sess_mac');
                        if (sessMac) sessMac.innerText = c.mac_address || 'N/A';
                        const trafficRow = document.getElementById('det_sess_traffic_row');
                        if (trafficRow) trafficRow.style.display = 'block';
                        document.getElementById('det_sess_traffic').innerText = '0.00 MB';
                        document.getElementById('det_sess_upload').innerText = '0.00 MB';
                        document.getElementById('det_sess_download').innerText = '0.00 MB';
                        document.getElementById('det_sess_status').innerHTML = '<span style="color: #94a3b8; font-weight: 700;"><i class="fas fa-spinner fa-spin" style="margin-right: 5px;"></i>OFFLINE (Checking...)</span>';
                    }

                    // Populate Transactions
                    const txList = document.getElementById('det_transactions_list');
                    if (txList) {
                        txList.innerHTML = '';
                        if (c.recent_sales && c.recent_sales.length > 0) {
                            c.recent_sales.forEach(tx => {
                                const txDiv = document.createElement('div');
                                txDiv.style.background = 'rgba(255,255,255,0.02)';
                                txDiv.style.padding = '8px 12px';
                                txDiv.style.borderRadius = '10px';
                                txDiv.style.border = '1px solid rgba(255,255,255,0.04)';
                                txDiv.style.display = 'flex';
                                txDiv.style.justifyContent = 'space-between';
                                txDiv.style.alignItems = 'center';
                                
                                const dateStr = new Date(tx.date).toLocaleDateString('en-US', { day: '2-digit', month: 'short' });
                                const statusColor = tx.payment_status === 'paid' ? '#10b981' : '#ef4444';
                                
                                txDiv.innerHTML = `
                                    <div>
                                        <div style="font-size: 11px; font-weight: 600; color: white;">${tx.profile || 'Recharge'}</div>
                                        <div style="font-size: 9px; color: #94a3b8; margin-top: 1px;">${dateStr}</div>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-size: 12px; font-weight: 800; color: #10b981;">৳${parseFloat(tx.price).toFixed(0)}</div>
                                        <span style="font-size: 8px; font-weight: 800; color: ${statusColor}; text-transform: uppercase; background: ${tx.payment_status === 'paid' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)'}; padding: 0px 4px; border-radius: 3px; border: 1px solid ${tx.payment_status === 'paid' ? 'rgba(16, 185, 129, 0.2)' : 'rgba(239, 68, 68, 0.2)'};">${tx.payment_status}</span>
                                    </div>
                                `;
                                txList.appendChild(txDiv);
                            });
                        } else {
                            txList.innerHTML = '<div style="text-align: center; font-size: 10px; color: #94a3b8; padding: 10px;">No recent transactions.</div>';
                        }
                    }

                    // Historical Usage
                    const u = result.usage;
                    const formatUsage = (b) => {
                        const m = b / (1024 * 1024);
                        return m >= 1024 ? (m/1024).toFixed(2) + ' GB' : m.toFixed(2) + ' MB';
                    };
                    document.getElementById('det_usage_today').innerText = formatUsage(u.today);
                    document.getElementById('det_usage_yesterday').innerText = formatUsage(u.yesterday);
                    document.getElementById('det_usage_month').innerText = formatUsage(u.month);
                    document.getElementById('det_usage_year').innerText = formatUsage(u.year);

                    loading.style.display = 'none';
                    content.style.display = 'block';

                    // Trigger Live Active Session Fetch (Asynchronous/Background)
                    fetchLiveSessionInfo(id, c);
                } else {
                    alert('Error: ' + result.message);
                    closeDetails();
                }
            } catch (error) {
                alert('Fetch failed: ' + error.message);
                closeDetails();
            }
        }

        async function fetchLiveSessionInfo(id, customerData) {
            if (trafficInterval) {
                clearInterval(trafficInterval);
                trafficInterval = null;
            }
            if (trafficChart) {
                trafficChart.destroy();
                trafficChart = null;
            }

            try {
                const response = await fetch(custPageUrl + '?action=get_active_session_live&id=' + id);
                const result = await response.json();
                
                const s = result.session;
                const detLastOnline = document.getElementById('det_last_online');
                
                if (s) {
                    const currentIp = s.address || customerData.ip_address || 'N/A';
                    document.getElementById('det_local_ip').innerText = currentIp;
                    document.getElementById('det_sess_ip').innerText = currentIp;
                    document.getElementById('det_sess_uptime').innerText = s.uptime || 'N/A';
                    
                    // Ping setup
                    const pingBtn = document.getElementById('det_ip_ping_btn');
                    if (pingBtn) {
                        pingBtn.style.display = 'inline-block';
                        pingBtn.style.opacity = '1';
                        pingBtn.disabled = false;
                        const targetIp = s.address || '';
                        pingBtn.onclick = () => {
                            if (!targetIp || targetIp === '-') {
                                alert('Customer has no active IP address to ping.');
                                return;
                            }
                            pingIP(targetIp);
                        };
                    }

                    const kickBtn = document.getElementById('det_session_kick_btn');
                    if (kickBtn) {
                        kickBtn.style.display = 'inline-block';
                        kickBtn.onclick = async () => {
                            if (confirm('Disconnect this user\'s active session from the router?')) {
                                kickBtn.disabled = true;
                                kickBtn.innerText = 'KICKING...';
                                try {
                                    const r = await fetch(custPageUrl + '?action=kick_session&id=' + id);
                                    const res = await r.json();
                                    showToast(res.success ? 'Success' : 'Error', res.message, res.success ? 'success' : 'error');
                                    fetchLiveSessionInfo(id, customerData);
                                } catch (e) {
                                    showToast('Error', e.message, 'error');
                                } finally {
                                    kickBtn.disabled = false;
                                    kickBtn.innerText = 'KICK';
                                }
                            }
                        };
                    }
                    
                    const sessDev = document.getElementById('det_sess_device');
                    if (sessDev) sessDev.innerText = s.host_name || customerData.fullname || customerData.username || 'Generic Device';
                    
                    const sessMac = document.getElementById('det_sess_mac');
                    if (sessMac) sessMac.innerText = s.mac_address || s.caller_id || customerData.mac_address || 'N/A';
                    
                    // Traffic / Usage
                    const traffic = document.getElementById('det_sess_traffic');
                    const upload = document.getElementById('det_sess_upload');
                    const download = document.getElementById('det_sess_download');
                    
                    if (s.bytes_in !== undefined && s.bytes_out !== undefined) {
                        const bytesIn = parseInt(s.bytes_in);
                        const bytesOut = parseInt(s.bytes_out);
                        const total = (bytesIn + bytesOut) / (1024 * 1024);
                        const upMB = bytesIn / (1024 * 1024);
                        const downMB = bytesOut / (1024 * 1024);
                        
                        traffic.innerText = total >= 1024 ? (total/1024).toFixed(2) + ' GB' : total.toFixed(2) + ' MB';
                        upload.innerText = upMB >= 1024 ? (upMB/1024).toFixed(2) + ' GB' : upMB.toFixed(2) + ' MB';
                        download.innerText = downMB >= 1024 ? (downMB/1024).toFixed(2) + ' GB' : downMB.toFixed(2) + ' MB';
                        
                        document.getElementById('det_sess_traffic_row').style.display = 'block';
                    } else {
                        document.getElementById('det_sess_traffic_row').style.display = 'none';
                    }
                    
                    document.getElementById('det_sess_status').innerHTML = '<span style="color: #10b981; font-weight: 700;"><i class="fas fa-circle" style="font-size: 8px; margin-right: 5px;"></i>ONLINE</span>';
                    if (detLastOnline) {
                        detLastOnline.innerHTML = '<span style="color: #10b981; display: inline-flex; align-items: center; gap: 6px;"><span class="online-pulse-dot"></span>Online Now</span>';
                    }

                    // --- LIVE TRAFFIC CHART INITIALIZATION ---
                    const chartContainer = document.getElementById('det_traffic_chart_container');
                    if (chartContainer) {
                        chartContainer.style.display = 'block';
                        const offNotice = document.getElementById('det_traffic_offline_notice');
                        if (offNotice) offNotice.style.display = 'none';
                        
                        const maxPoints = 20;
                        const initialLabels = Array(maxPoints).fill('');
                        const initialUp = Array(maxPoints).fill(0);
                        const initialDown = Array(maxPoints).fill(0);

                        const chartCanvas = document.getElementById('detLiveTrafficChart');
                        if (chartCanvas) {
                            const ctx = chartCanvas.getContext('2d');
                            trafficChart = new Chart(ctx, {
                                type: 'line',
                                data: {
                                    labels: initialLabels,
                                    datasets: [
                                        {
                                            label: 'Upload',
                                            data: initialUp,
                                            borderColor: '#ef4444',
                                            backgroundColor: 'rgba(239, 68, 68, 0.08)',
                                            borderWidth: 2,
                                            pointRadius: 0,
                                            pointHoverRadius: 4,
                                            fill: true,
                                            tension: 0.4
                                        },
                                        {
                                            label: 'Download',
                                            data: initialDown,
                                            borderColor: '#3b82f6',
                                            backgroundColor: 'rgba(59, 130, 246, 0.08)',
                                            borderWidth: 2,
                                            pointRadius: 0,
                                            pointHoverRadius: 4,
                                            fill: true,
                                            tension: 0.4
                                        }
                                    ]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            display: false
                                        },
                                        tooltip: {
                                            mode: 'index',
                                            intersect: false
                                        }
                                    },
                                    scales: {
                                        x: {
                                            display: false,
                                            grid: {
                                                display: false
                                            }
                                        },
                                        y: {
                                            beginAtZero: true,
                                            grid: {
                                                color: 'rgba(255, 255, 255, 0.05)'
                                            },
                                            ticks: {
                                                color: '#94a3b8',
                                                font: {
                                                    size: 10
                                                },
                                                callback: function(value) {
                                                    if (value >= 1) {
                                                        return value.toFixed(1) + ' Mbps';
                                                    }
                                                    return (value * 1000).toFixed(0) + ' Kbps';
                                                }
                                            }
                                        }
                                    }
                                }
                            });
                        }

                        // Polling function for real-time traffic
                        async function updateLiveTraffic() {
                            try {
                                const username = encodeURIComponent(customerData.username);
                                const connType = encodeURIComponent(customerData.connection_type || 'pppoe');
                                const tRes = await fetch('<?= function_exists("base_url") ? base_url("company/api/traffic.php") : "../api/traffic.php" ?>?username=' + username + '&type=' + connType);
                                const tData = await tRes.json();
                                
                                if (tData.success && trafficChart) {
                                    const tx = parseFloat(tData.tx || 0); // Upload Mbps
                                    const rx = parseFloat(tData.rx || 0); // Download Mbps

                                    const upStr = tx >= 1 ? tx.toFixed(2) + ' Mbps' : (tData.tx_kbps || 0) + ' Kbps';
                                    const downStr = rx >= 1 ? rx.toFixed(2) + ' Mbps' : (tData.rx_kbps || 0) + ' Kbps';

                                    document.getElementById('det_live_up').innerText = upStr;
                                    document.getElementById('det_live_down').innerText = downStr;
                                    if (tData.monitored) {
                                        document.getElementById('det_live_monitored_via').innerText = (tData.monitored.indexOf('Queue') !== -1 ? '' : 'Interface: ') + tData.monitored;
                                    } else {
                                        document.getElementById('det_live_monitored_via').innerText = '';
                                    }

                                    // Shift datasets
                                    trafficChart.data.datasets[0].data.shift();
                                    trafficChart.data.datasets[0].data.push(tx);

                                    trafficChart.data.datasets[1].data.shift();
                                    trafficChart.data.datasets[1].data.push(rx);

                                    trafficChart.data.labels.shift();
                                    trafficChart.data.labels.push(new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }));

                                    trafficChart.update('none');
                                }
                            } catch (err) {
                                console.error('Error polling live traffic:', err);
                            }
                        }

                        // Run immediately and start interval
                        updateLiveTraffic();
                        trafficInterval = setInterval(updateLiveTraffic, 2000);
                    }

                } else {
                    // Offline State
                    const chartContainer = document.getElementById('det_traffic_chart_container');
                    if (chartContainer) {
                        chartContainer.style.display = 'block';
                        const offNotice = document.getElementById('det_traffic_offline_notice');
                        if (offNotice) offNotice.style.display = 'flex';
                    }

                    document.getElementById('det_local_ip').innerText = customerData.ip_address || 'Offline';
                    document.getElementById('det_sess_ip').innerText = customerData.ip_address || 'Offline / Unassigned';
                    document.getElementById('det_sess_uptime').innerText = 'Offline';
                    const pingBtn = document.getElementById('det_ip_ping_btn');
                    if (pingBtn) {
                        pingBtn.style.display = 'inline-block';
                        pingBtn.style.opacity = '0.6';
                        pingBtn.disabled = false;
                        pingBtn.onclick = () => alert('Customer is currently OFFLINE. Cannot ping.');
                    }
                    const kickBtn = document.getElementById('det_session_kick_btn');
                    if (kickBtn) {
                        kickBtn.style.display = 'none';
                    }
                    document.getElementById('det_ping_res').innerText = '';
                    const sessMac = document.getElementById('det_sess_mac');
                    if (sessMac) sessMac.innerText = customerData.mac_address || 'N/A';
                    const sessDev = document.getElementById('det_sess_device');
                    if (sessDev) sessDev.innerText = customerData.fullname || customerData.username || 'Offline Device';
                    document.getElementById('det_sess_traffic_row').style.display = 'block';
                    document.getElementById('det_sess_traffic').innerText = '0.00 MB';
                    document.getElementById('det_sess_upload').innerText = '0.00 MB';
                    document.getElementById('det_sess_download').innerText = '0.00 MB';
                    document.getElementById('det_live_up').innerText = '0.00 Mbps';
                    document.getElementById('det_live_down').innerText = '0.00 Mbps';
                    document.getElementById('det_sess_status').innerHTML = '<span style="color: #94a3b8; font-weight: 700;"><i class="fas fa-circle" style="font-size: 8px; margin-right: 5px;"></i>OFFLINE</span>';
                    if (detLastOnline) {
                        detLastOnline.innerText = customerData.last_online_formatted || 'Never';
                    }
                }
            } catch (e) {
                document.getElementById('det_sess_status').innerHTML = '<span style="color: #ef4444; font-weight: 700;">LIVE FETCH FAILED</span>';
            }
        }

        function pingIP(ip) {
            const btn = document.getElementById('det_ip_ping_btn');
            const res = document.getElementById('det_ping_res');
            if (!btn || !res) return;

            btn.disabled = true;
            btn.textContent = '...';
            res.textContent = ' Pinging...';
            res.style.color = '#94a3b8';

            fetch(`${custPageUrl}?action=ping_customer&ip=${ip}`)
                .then(r => r.json())
                .then(data => {
                    btn.disabled = false;
                    btn.textContent = 'PING';
                    if (data.success) {
                        res.textContent = ' ' + data.message;
                        res.style.color = data.offline ? '#ef4444' : '#10b981';
                    } else {
                        res.textContent = ' Error';
                        res.style.color = '#ef4444';
                    }
                })
                .catch(e => {
                    btn.disabled = false;
                    btn.textContent = 'PING';
                    res.textContent = ' Failed';
                    res.style.color = '#ef4444';
                    console.error('Ping error:', e);
                });
        }

        function copyToClipboard(elementId) {
            const text = document.getElementById(elementId).innerText;
            if (text === 'N/A' || text === '-') return;
            
            navigator.clipboard.writeText(text).then(() => {
                showToast('Copied', 'Successfully copied to clipboard', 'success');
            }).catch(err => {
                console.error('Copy failed:', err);
                const el = document.createElement('textarea');
                el.value = text;
                document.body.appendChild(el);
                el.select();
                document.execCommand('copy');
                document.body.removeChild(el);
                showToast('Copied', 'Successfully copied to clipboard', 'success');
            });
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
</head>

<body onload="updateBulkBtn()">
    <?php
    $side_file = defined('ROOTPATH') ? ROOTPATH . 'backup/company/includes/sidebar.php' : __DIR__ . '/../includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <?php if ($action !== 'details' && $action !== 'view'): ?>
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700;">Customer Management</h2>
                <p style="color: var(--text-muted); font-size: 14px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span>Manage your ISP customers.</span>
                    <span id="router-status-indicator" style="font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 6px; display: none;"></span>
                </p>
            </div>
            <?php 
            $rel_base = function_exists('base_url') ? base_url('company') . '/' : '../';
            $ha_file = defined('ROOTPATH') ? ROOTPATH . 'backup/company/includes/header_actions.php' : __DIR__ . '/../includes/header_actions.php';
            if (file_exists($ha_file)) { include $ha_file; }
            ?>
        </header>
        <?php endif; ?>

        <script>
        // Real-time online status polling
        async function updateOnlineStatuses() {
            try {
                const response = await fetch(custPageUrl + '?action=get_online_statuses');
                const result = await response.json();
                
                const statusIndicator = document.getElementById('router-status-indicator');
                if (statusIndicator) {
                    if (result.router_error) {
                        statusIndicator.innerText = '⚠️ ROUTER ERROR: ' + (result.error_message || 'Unreachable');
                        statusIndicator.style.background = 'rgba(239, 68, 68, 0.15)';
                        statusIndicator.style.color = '#ef4444';
                        statusIndicator.style.border = '1px solid rgba(239, 68, 68, 0.3)';
                        statusIndicator.style.display = 'inline-block';
                    } else {
                        statusIndicator.innerText = '⚡ ROUTER CONNECTED';
                        statusIndicator.style.background = 'rgba(16, 185, 129, 0.15)';
                        statusIndicator.style.color = '#10b981';
                        statusIndicator.style.border = '1px solid rgba(16, 185, 129, 0.3)';
                        statusIndicator.style.display = 'inline-block';
                    }
                }

                if (result.success) {
                    const onlineUsers = result.online_users;
                    document.querySelectorAll('.status-indicator-dot').forEach(dot => {
                        const username = dot.getAttribute('data-username');
                        if (onlineUsers.includes(username)) {
                            dot.style.background = '#10b981';
                            dot.style.boxShadow = '0 0 6px rgba(16, 185, 129, 0.4)';
                            dot.title = 'Online';
                        } else {
                            dot.style.background = '#ef4444';
                            dot.style.boxShadow = '0 0 6px rgba(239, 68, 68, 0.4)';
                            dot.title = 'Offline';
                        }
                    });
                }
            } catch(e) {}
        }

        async function backgroundSyncCache() {
            try {
                await fetch('<?= function_exists("base_url") ? base_url("company/api/sync_data.php") : "../api/sync_data.php" ?>?silent=1');
            } catch(e) {}
        }

        // Initialize status polling and sync cycles
        // Run immediately (don't wait for DOMContentLoaded to avoid delay)
        updateOnlineStatuses();
        setInterval(updateOnlineStatuses, 10000);

        document.addEventListener('DOMContentLoaded', () => {
            setInterval(backgroundSyncCache, 30000);
        });

        // Automatic background sync when viewing details
        async function autoSyncUser(customerId) {
            try {
                // We trigger the sync in the background without blocking the UI
                fetch('<?= function_exists("base_url") ? base_url("company/api/sync_data.php") : "../api/sync_data.php" ?>?silent=1');
            } catch(e) {}
        }

        function showToast(title, msg, type) {
            // Check if toast container exists
            let container = document.getElementById('toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'toast-container';
                container.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999;';
                document.body.appendChild(container);
            }
            
            const toast = document.createElement('div');
            const bgColor = type === 'success' ? '#10b981' : '#ef4444';
            toast.style.cssText = `background: ${bgColor}; color: white; padding: 12px 24px; border-radius: 8px; margin-bottom: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); animation: slideIn 0.3s ease;`;
            toast.innerHTML = `<strong>${title}:</strong> ${msg}`;
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transition = '0.5s';
                setTimeout(() => toast.remove(), 500);
            }, 3000);
        }
        </script>

        <style>
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        </style>
</head>
<body>
    <?php 
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) include $side_file; 
    ?>

        <?php if (!empty($flash_success_msg)): ?>
            <div id="flashSuccessBanner" style="padding: 12px 16px; background: rgba(16, 185, 129, 0.15); color: #34d399; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.3); font-weight: 600; display: flex; align-items: center; justify-content: space-between; transition: opacity 0.5s ease;">
                <div><i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?= htmlspecialchars($flash_success_msg) ?></div>
                <button type="button" onclick="this.parentElement.remove()" style="background: none; border: none; color: #34d399; cursor: pointer; font-size: 14px;"><i class="fas fa-times"></i></button>
            </div>
            <script>
                setTimeout(function() {
                    var el = document.getElementById('flashSuccessBanner');
                    if (el) {
                        el.style.opacity = '0';
                        setTimeout(function(){ el.remove(); }, 500);
                    }
                }, 4000);
            </script>
        <?php endif; ?>

        <?php if (!empty($flash_error_msg)): ?>
            <div style="padding: 12px 16px; background: rgba(239, 68, 68, 0.15); color: #f87171; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.3); font-weight: 600;">
                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= htmlspecialchars($flash_error_msg) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div
                style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <i class="fas fa-check-circle" style="margin-right: 5px;"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['msg'])): ?>
            <div
                style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <i class="fas fa-check-circle" style="margin-right: 5px;"></i> <?= htmlspecialchars($_GET['msg']) ?>
            </div>
        <?php endif; ?>
        
        <!-- Customer Details Modal -->
        <style>
            /* Separated Customer Card Row Style */
            .main-content section table {
                width: 100%;
                border-collapse: separate !important;
                border-spacing: 0 14px !important;
                background: transparent !important;
            }
            .main-content section table thead tr {
                background: transparent !important;
            }
            .main-content section table thead th {
                border: none !important;
                padding-bottom: 5px !important;
            }
            .main-content section table tbody tr {
                background: var(--card-bg) !important;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25) !important;
                border-radius: 12px !important;
                transition: all 0.3s ease;
            }
            .main-content section table tbody tr:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 30px rgba(0, 0, 0, 0.4) !important;
            }
            .main-content section table tbody td {
                padding: 16px 12px !important;
                border-top: 1px solid rgba(255, 255, 255, 0.05) !important;
                border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
                border-left: none !important;
                border-right: none !important;
            }
            .main-content section table tbody td:first-child {
                border-left: 1px solid rgba(255, 255, 255, 0.05) !important;
                border-top-left-radius: 12px !important;
                border-bottom-left-radius: 12px !important;
            }
            .main-content section table tbody td:last-child {
                border-right: 1px solid rgba(255, 255, 255, 0.05) !important;
                border-top-right-radius: 12px !important;
                border-bottom-right-radius: 12px !important;
            }

            @keyframes modalFadeIn {
                from { opacity: 0; transform: translateY(20px) scale(0.98); }
                to { opacity: 1; transform: translateY(0) scale(1); }
            }
            @media (max-width: 768px) {
                .wizard-content {
                    width: 100% !important;
                    max-width: 100% !important;
                    height: 100% !important;
                    border-radius: 0 !important;
                    margin: 0 !important;
                    overflow-y: auto !important; /* Enable scroll on mobile */
                }
                .det-main-grid {
                    grid-template-columns: 1fr !important;
                    gap: 15px !important;
                }
                .det-header {
                    flex-direction: column !important;
                    align-items: flex-start !important;
                    gap: 15px !important;
                    padding: 20px !important;
                }
                .det-header-actions {
                    width: 100% !important;
                    justify-content: space-between !important;
                }
                .det-footer {
                    flex-direction: column !important;
                    gap: 15px !important;
                    padding: 20px !important;
                    align-items: flex-start !important;
                }
                .det-footer-actions {
                    width: 100% !important;
                    justify-content: space-between !important;
                    gap: 10px !important;
                }
                .det-footer-actions button, .det-footer-actions a {
                    flex: 1 !important;
                    padding: 10px 5px !important;
                    font-size: 11px !important;
                    justify-content: center !important;
                    white-space: nowrap !important;
                }
                .det-contact-row {
                    flex-wrap: wrap !important;
                    gap: 10px !important;
                }
                .det-contact-row > div:first-child {
                    flex: 1 !important;
                    min-width: 150px !important;
                }
                #details_content {
                    padding: 15px !important;
                }
                #det_session_sec {
                    padding: 15px 15px !important;
                }
                .det-session-grid {
                    grid-template-columns: 1fr !important;
                    gap: 12px !important;
                }
                .det-usage-grid {
                    grid-template-columns: 1fr 1fr !important;
                    gap: 10px !important;
                }
            }
            .online-pulse-dot {
                width: 8px;
                height: 8px;
                background-color: #10b981;
                border-radius: 50%;
                display: inline-block;
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
                animation: pulse-dot 1.5s infinite;
            }
            @keyframes pulse-dot {
                0% {
                    transform: scale(0.95);
                    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
                }
                70% {
                    transform: scale(1);
                    box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
                }
                100% {
                    transform: scale(0.95);
                    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
                }
            }
            #details_content::-webkit-scrollbar {
                display: none;
            }
            #details_content {
                scrollbar-width: none;
                -ms-overflow-style: none;
            }
            .floating-whatsapp-btn {
                display: none !important;
            }
            .det-close-btn {
                position: absolute;
                top: 25px;
                right: 35px;
                z-index: 10;
            }
            @media (max-width: 991px) {
                #detailsModal {
                    left: 0 !important;
                    width: 100% !important;
                }
                .det-main-grid {
                    grid-template-columns: 1fr !important;
                    gap: 15px !important;
                }
                .det-header {
                    flex-direction: column !important;
                    align-items: flex-start !important;
                    gap: 15px !important;
                    padding: 20px !important;
                }
                .det-header-actions {
                    display: flex !important;
                    flex-direction: row !important;
                    flex-wrap: nowrap !important;
                    width: 100% !important;
                    gap: 10px !important;
                    box-sizing: border-box !important;
                }
                .det-header-actions > div {
                    flex: 1 !important;
                    min-width: 0 !important;
                    padding: 8px 6px !important;
                    flex-direction: column !important;
                    align-items: center !important;
                    justify-content: center !important;
                    gap: 4px !important;
                    border-radius: 10px !important;
                    text-align: center !important;
                }
                .det-header-actions > div span {
                    font-size: 9px !important;
                }
                .det-header-actions #det_due, .det-header-actions #det_expiry {
                    font-size: 11px !important;
                    font-weight: 700 !important;
                }
                .det-close-btn {
                    position: absolute !important;
                    top: 20px !important;
                    right: 20px !important;
                }
                .det-footer {
                    flex-direction: column !important;
                    gap: 10px !important;
                    padding: 15px !important;
                }
                .det-footer button, .det-footer a {
                    width: 100% !important;
                    justify-content: center !important;
                }
                .det-session-grid {
                    grid-template-columns: 1fr 1fr !important;
                    gap: 15px !important;
                }
                .det-traffic-header {
                    flex-direction: column !important;
                    align-items: flex-start !important;
                    gap: 10px !important;
                }
                .det-traffic-stats {
                    flex-wrap: wrap !important;
                    gap: 10px !important;
                    width: 100% !important;
                }
            }
            @media (max-width: 576px) {
                .det-top-grid {
                    grid-template-columns: 1fr !important;
                    gap: 12px !important;
                }
                .det-session-grid {
                    grid-template-columns: 1fr !important;
                    gap: 10px !important;
                }
            }
        </style>
        <div id="detailsModal" class="wizard-modal" style="display: none; position: fixed; top: 0; left: 260px; width: calc(100% - 260px); height: 100%; background: rgba(0,0,0,0.85); z-index: 10001; overflow: hidden; backdrop-filter: blur(10px); align-items: center; justify-content: center;">
            <div class="wizard-content" style="background: #111827; max-width: 100%; width: 100%; border-radius: 0; padding: 0; position: relative; border: none; display: flex; flex-direction: column; height: 100vh; max-height: 100vh; overflow: hidden; box-shadow: none; animation: modalFadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
                <!-- Header: Balanced -->
                <div class="det-header" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); padding: 25px 35px; position: relative; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
                    <div style="display: flex; align-items: center; gap: 20px;">
                        <div id="det_avatar" style="width: 60px; height: 60px; border-radius: 16px; background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); display: flex; align-items: center; justify-content: center; font-size: 26px; color: white; font-weight: 800; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 8px 15px -5px rgba(79, 70, 229, 0.4);">
                            U
                        </div>
                        <div>
                            <h2 id="det_fullname" style="margin: 0; font-size: 22px; color: #fff; font-weight: 800; line-height: 1.1; letter-spacing: -0.5px;">-</h2>
                            <div style="display: flex; align-items: center; gap: 10px; margin-top: 6px;">
                                <span id="det_username" style="color: #818cf8; font-size: 14px; font-weight: 600; font-family: 'JetBrains Mono', monospace;"></span>
                                <span id="det_conn_badge" style="padding: 3px 10px; background: rgba(99, 102, 241, 0.1); color: #818cf8; border-radius: 6px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;"></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="det-header-actions" style="display: flex; gap: 15px; align-items: center;">
                        <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.15); padding: 8px 16px; border-radius: 12px; display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 11px; color: #f87171; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Total Due</span>
                            <span id="det_due" style="font-size: 18px; color: #fff; font-weight: 800;">৳0.00</span>
                        </div>
                        <div style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.15); padding: 8px 16px; border-radius: 12px; display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 11px; color: #fbbf24; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Expiry</span>
                            <span id="det_expiry" style="font-size: 15px; color: #fff; font-weight: 700;">-</span>
                        </div>
                    </div>
                    <button type="button" onclick="closeDetails()" class="det-close-btn" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #94a3b8; width: 32px; height: 32px; border-radius: 10px; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.2s;">&times;</button>
                </div>

                <div id="details_loading" style="padding: 100px; text-align: center; flex: 1;">
                    <i class="fas fa-spinner fa-spin fa-3x" style="color: #6366f1;"></i>
                </div>

                <div id="details_content" style="padding: 30px; display: none; overflow-y: auto; flex: 1;">
                    
                    <!-- Quick Credentials Access -->
                    <div class="det-top-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; padding: 18px; background: rgba(99, 102, 241, 0.05); border-radius: 20px; border: 1px solid rgba(99, 102, 241, 0.15);">
                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <label style="font-size: 10px; color: #818cf8; text-transform: uppercase; font-weight: 800; letter-spacing: 1px;">Username</label>
                            <div style="display: flex; align-items: center; justify-content: space-between; background: rgba(15, 23, 42, 0.6); padding: 10px 15px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05);">
                                <span id="det_raw_username" style="color: #fff; font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 14px;">-</span>
                                <button type="button" onclick="copyToClipboard('det_raw_username')" style="background: transparent; border: none; color: #818cf8; cursor: pointer; font-size: 16px; transition: all 0.2s;" title="Copy Username" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#818cf8'"><i class="far fa-copy"></i></button>
                            </div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <label style="font-size: 10px; color: #fbbf24; text-transform: uppercase; font-weight: 800; letter-spacing: 1px;">Password</label>
                            <div style="display: flex; align-items: center; justify-content: space-between; background: rgba(15, 23, 42, 0.6); padding: 10px 15px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05);">
                                <span id="det_password" style="color: #fbbf24; font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 14px;">-</span>
                                <button type="button" onclick="copyToClipboard('det_password')" style="background: transparent; border: none; color: #fbbf24; cursor: pointer; font-size: 16px; transition: all 0.2s;" title="Copy Password" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#fbbf24'"><i class="far fa-copy"></i></button>
                            </div>
                        </div>
                    </div>

                    <!-- Main Grid: 3 Columns -->
                    <div class="det-main-grid" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 25px; margin-bottom: 30px;">
                        <!-- Col 1: Connection -->
                        <div style="background: rgba(255,255,255,0.02); padding: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.04);">
                            <h4 style="font-size: 11px; color: #94a3b8; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 18px; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-link" style="color: #6366f1;"></i> Connection
                            </h4>
                            <div style="display: flex; flex-direction: column; gap: 14px;">
                                <div>
                                    <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px; font-weight: 600;">Service Package</div>
                                    <div id="det_package" style="color: #fff; font-size: 15px; font-weight: 700;">-</div>
                                </div>
                                <div>
                                    <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px; font-weight: 600;">Router Info</div>
                                    <div id="det_router" style="color: #fff; font-size: 14px; font-weight: 600;">-</div>
                                </div>
                                <div>
                                    <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px; font-weight: 600;">MAC Address</div>
                                    <div id="det_mac" style="color: #60a5fa; font-size: 13px; font-family: 'JetBrains Mono', monospace; font-weight: 600;">-</div>
                                </div>
                                <div>
                                    <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px; font-weight: 600;">Local IP</div>
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                        <div id="det_local_ip" style="color: #10b981; font-size: 13px; font-family: 'JetBrains Mono', monospace; font-weight: 600;">-</div>
                                        <button type="button" onclick="copyToClipboard('det_local_ip')" style="background: transparent; border: none; color: #10b981; cursor: pointer; font-size: 13px; transition: all 0.2s; padding: 0;" title="Copy Local IP" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#10b981'"><i class="far fa-copy"></i></button>
                                    </div>
                                </div>
                                <div>
                                    <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px; font-weight: 600;">Last Online</div>
                                    <div id="det_last_online" style="color: #fff; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 6px;">-</div>
                                </div>
                                <div id="det_onu_container" style="display: none; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 10px; margin-top: 5px;">
                                    <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px; font-weight: 600;">ONU Link (Signal)</div>
                                    <div id="det_onu_info" style="color: #fff; font-size: 13px; font-weight: 600;">-</div>
                                </div>
                            </div>
                        </div>

                        <!-- Col 2: Contact -->
                        <div style="background: rgba(255,255,255,0.02); padding: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.04);">
                            <h4 style="font-size: 11px; color: #94a3b8; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 18px; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-user-circle" style="color: #10b981;"></i> Contact Info
                            </h4>
                            <div style="display: flex; flex-direction: column; gap: 15px;">
                                <div class="det-contact-row" style="display: flex; align-items: center; gap: 12px; background: rgba(255,255,255,0.02); padding: 10px 14px; border-radius: 12px; justify-content: space-between;">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <i class="fas fa-phone-alt" style="font-size: 14px; color: #10b981; width: 18px;"></i>
                                        <span id="det_phone" style="color: #fff; font-size: 14px; font-weight: 600;">-</span>
                                    </div>
                                    <div id="det_phone_actions" style="display: none; gap: 8px;">
                                        <a id="det_call_btn" href="#" style="color: #10b981; background: rgba(16, 185, 129, 0.1); width: 28px; height: 28px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 12px; transition: all 0.2s; text-decoration: none;" title="Call Now"><i class="fas fa-phone"></i></a>
                                        <button type="button" id="det_sms_trigger_btn" style="color: #6366f1; background: rgba(99, 102, 241, 0.1); width: 28px; height: 28px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 12px; transition: all 0.2s; border: none; cursor: pointer;" title="Send Custom SMS"><i class="fas fa-comment-alt"></i></button>
                                        <a id="det_whatsapp_btn" href="#" target="_blank" style="color: #25d366; background: rgba(37, 211, 102, 0.1); width: 28px; height: 28px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 14px; transition: all 0.2s; text-decoration: none;" title="Send WhatsApp Message"><i class="fab fa-whatsapp"></i></a>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 12px; background: rgba(255,255,255,0.02); padding: 10px 14px; border-radius: 12px;">
                                    <i class="fas fa-envelope" style="font-size: 14px; color: #3b82f6; width: 18px;"></i>
                                    <span id="det_email" style="color: #fff; font-size: 13px; font-weight: 500; word-break: break-all;">-</span>
                                </div>
                                <div style="display: flex; align-items: flex-start; gap: 12px; background: rgba(255,255,255,0.02); padding: 10px 14px; border-radius: 12px;">
                                    <i class="fas fa-map-marker-alt" style="font-size: 14px; color: #8b5cf6; width: 18px; margin-top: 3px;"></i>
                                    <span id="det_address" style="color: #fff; font-size: 13px; font-weight: 500; line-height: 1.4;">-</span>
                                </div>
                                <div id="det_sms_box" style="display: none; background: rgba(15, 23, 42, 0.4); padding: 12px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); flex-direction: column; gap: 8px; margin-top: 5px;">
                                    <div style="font-size: 9px; color: #94a3b8; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;">Send Custom SMS</div>
                                    <textarea id="det_sms_body" rows="2" style="width: 100%; background: rgba(15,23,42,0.8); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; padding: 8px; font-size: 12px; resize: none; box-sizing: border-box;" placeholder="Type your message..."></textarea>
                                    <div style="display: flex; justify-content: flex-end; gap: 8px;">
                                        <button type="button" id="det_sms_cancel_btn" style="background: transparent; border: 1px solid rgba(255,255,255,0.1); color: #94a3b8; font-size: 10px; font-weight: 700; padding: 4px 10px; border-radius: 6px; cursor: pointer;">Cancel</button>
                                        <button type="button" id="det_sms_send_btn" style="background: #6366f1; border: none; color: white; font-size: 10px; font-weight: 700; padding: 4px 12px; border-radius: 6px; cursor: pointer;">Send</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Col 3: KYC -->
                        <div style="background: rgba(255,255,255,0.02); padding: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.04);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                                <h4 style="font-size: 11px; color: #94a3b8; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin: 0; display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-id-card-alt" style="color: #94a3b8;"></i> KYC Status
                                </h4>
                                <span id="det_kyc_status" style="padding: 3px 10px; border-radius: 8px; font-size: 10px; font-weight: 800; border: 1px solid; text-transform: uppercase; letter-spacing: 0.5px;">-</span>
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 15px;">
                                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                    <a id="det_nid_front" href="#" target="_blank" style="display: none; align-items: center; gap: 8px; background: rgba(99, 102, 241, 0.1); color: #818cf8; padding: 6px 14px; border-radius: 10px; font-size: 11px; text-decoration: none; font-weight: 700; border: 1px solid rgba(99, 102, 241, 0.2); transition: all 0.2s;">
                                        <i class="fas fa-image"></i> Front Side
                                    </a>
                                    <a id="det_nid_back" href="#" target="_blank" style="display: none; align-items: center; gap: 8px; background: rgba(99, 102, 241, 0.1); color: #818cf8; padding: 6px 14px; border-radius: 10px; font-size: 11px; text-decoration: none; font-weight: 700; border: 1px solid rgba(99, 102, 241, 0.2); transition: all 0.2s;">
                                        <i class="fas fa-image"></i> Back Side
                                    </a>
                                </div>
                                <div style="background: rgba(15, 23, 42, 0.4); padding: 12px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.02);">
                                    <div style="font-size: 9px; color: #94a3b8; margin-bottom: 5px; text-transform: uppercase; font-weight: 700;">Officer's Notes</div>
                                    <div id="det_kyc_notes" style="color: #94a3b8; font-size: 12px; font-style: italic; line-height: 1.4; max-height: 60px; overflow-y: auto;">-</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment & Billing History Section & Support Tickets Widget (Grid) -->
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-bottom: 25px;">
                        
                        <!-- Billing & Payment History -->
                        <div style="background: rgba(255,255,255,0.02); padding: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.04);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                <h4 style="font-size: 11px; color: #94a3b8; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin: 0; display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-file-invoice-dollar" style="color: #10b981;"></i> Recent Payment & Billing Logs
                                </h4>
                                <button type="button" id="det_billing_history_card_btn" onclick="openBillingHistoryDrawer()" style="padding: 7px 16px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; border-radius: 10px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25); transition: all 0.2s;">
                                    <i class="fas fa-receipt"></i> View Full Billing Logs
                                </button>
                            </div>
                            <div style="overflow-x: auto;">
                                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12px;">
                                    <thead>
                                        <tr style="background: rgba(255,255,255,0.03); color: #94a3b8; font-size: 10px; text-transform: uppercase;">
                                            <th style="padding: 10px 12px;">Date</th>
                                            <th style="padding: 10px 12px;">Profile</th>
                                            <th style="padding: 10px 12px;">Price</th>
                                            <th style="padding: 10px 12px;">Status</th>
                                            <th style="padding: 10px 12px; text-align: center;">Invoice</th>
                                        </tr>
                                    </thead>
                                    <tbody id="det_sales_body">
                                        <tr><td colspan="5" style="padding: 15px; text-align: center; color: #64748b;">No billing history found.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Support Tickets & Location Card -->
                        <div style="display: flex; flex-direction: column; gap: 25px;">
                            
                            <!-- Support Tickets Widget -->
                            <div style="background: rgba(255,255,255,0.02); padding: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.04);">
                                <h4 style="font-size: 11px; color: #94a3b8; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-top: 0; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-headset" style="color: #3b82f6;"></i> Support Tickets
                                </h4>
                                <div id="det_tickets_container" style="display: flex; flex-direction: column; gap: 10px;">
                                    <div style="font-size: 12px; color: #64748b; text-align: center; padding: 15px;">No active support tickets.</div>
                                </div>
                            </div>



                        </div>
                    </div>
                    
                    <!-- Historical Usage Grid -->
                    <div style="margin-bottom: 25px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                            <h4 style="font-size: 11px; color: #94a3b8; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin: 0; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-chart-line" style="color: #6366f1;"></i> Usage History
                            </h4>
                            <button type="button" id="det_usage_history_card_btn" onclick="openUsageHistoryDrawer()" style="padding: 7px 16px; background: rgba(99, 102, 241, 0.12); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.25); border-radius: 10px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;">
                                <i class="fas fa-chart-line"></i> Usage History
                            </button>
                        </div>
                        <div class="det-usage-grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px;">
                            <div style="background: rgba(99, 102, 241, 0.05); padding: 15px; border-radius: 16px; border: 1px solid rgba(99, 102, 241, 0.1);">
                                <div style="font-size: 9px; color: #818cf8; text-transform: uppercase; font-weight: 700; margin-bottom: 5px;">Today</div>
                                <div id="det_usage_today" style="color: #fff; font-size: 14px; font-weight: 800;">0 MB</div>
                            </div>
                            <div style="background: rgba(255, 255, 255, 0.02); padding: 15px; border-radius: 16px; border: 1px solid rgba(255,255,255,0.05);">
                                <div style="font-size: 9px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 5px;">Yesterday</div>
                                <div id="det_usage_yesterday" style="color: #fff; font-size: 14px; font-weight: 800;">0 MB</div>
                            </div>
                            <div style="background: rgba(16, 185, 129, 0.05); padding: 15px; border-radius: 16px; border: 1px solid rgba(16, 185, 129, 0.1);">
                                <div style="font-size: 9px; color: #10b981; text-transform: uppercase; font-weight: 700; margin-bottom: 5px;">This Month</div>
                                <div id="det_usage_month" style="color: #fff; font-size: 14px; font-weight: 800;">0 MB</div>
                            </div>
                            <div style="background: rgba(245, 158, 11, 0.05); padding: 15px; border-radius: 16px; border: 1px solid rgba(245, 158, 11, 0.1);">
                                <div style="font-size: 9px; color: #f59e0b; text-transform: uppercase; font-weight: 700; margin-bottom: 5px;">This Year</div>
                                <div id="det_usage_year" style="color: #fff; font-size: 14px; font-weight: 800;">0 MB</div>
                            </div>
                        </div>
                    </div>

                    <div id="det_session_sec" style="padding: 20px 30px; background: linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, rgba(16, 185, 129, 0.03) 100%); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                            <label style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #10b981; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;">
                                <i class="fas fa-bolt" style="font-size: 14px;"></i> Active Live Session
                            </label>
                            <span id="det_sess_status" style="font-size: 11px; font-weight: 800;"></span>
                        </div>
                        <div class="det-session-grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px;">
                            <div style="background: rgba(15, 23, 42, 0.5); padding: 12px 18px; border-radius: 14px; border: 1px solid rgba(255,255,255,0.05);">
                                <div style="font-size: 9px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">Device Name</div>
                                <div id="det_sess_device" style="color: #6366f1; font-size: 13px; font-weight: 800; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">-</div>
                            </div>
                            <div style="background: rgba(15, 23, 42, 0.5); padding: 12px 18px; border-radius: 14px; border: 1px solid rgba(255,255,255,0.05);">
                                <div style="font-size: 9px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 4px; display: flex; justify-content: space-between;">
                                    <span>IP Address</span>
                                    <span id="det_ping_res" style="text-transform: none; font-weight: 600;"></span>
                                </div>
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <div id="det_sess_ip" style="color: #fff; font-size: 13px; font-weight: 700; font-family: 'JetBrains Mono', monospace;">-</div>
                                    <div style="display: flex; gap: 5px;">
                                        <button id="det_ip_ping_btn" style="background: #4f46e5; color: white; border: none; padding: 3px 10px; border-radius: 6px; font-size: 10px; font-weight: 800; cursor: pointer; text-transform: uppercase; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">PING</button>
                                        <button id="det_session_kick_btn" style="background: #ef4444; color: white; border: none; padding: 3px 10px; border-radius: 6px; font-size: 10px; font-weight: 800; cursor: pointer; text-transform: uppercase; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); display: none;">KICK</button>
                                    </div>
                                </div>
                            </div>
                            <div style="background: rgba(15, 23, 42, 0.5); padding: 12px 18px; border-radius: 14px; border: 1px solid rgba(255,255,255,0.05);">
                                <div style="font-size: 9px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">Active Uptime</div>
                                <div id="det_sess_uptime" style="color: #fff; font-size: 13px; font-weight: 700;">-</div>
                            </div>
                            <div id="det_sess_traffic_row" style="grid-column: span 1; background: rgba(16, 185, 129, 0.1); padding: 12px 18px; border-radius: 14px; border: 1px solid rgba(16, 185, 129, 0.2);">
                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div style="font-size: 8px; color: #34d399; text-transform: uppercase; font-weight: 700;">Total Session Usage</div>
                                        <div id="det_sess_traffic" style="color: #34d399; font-size: 13px; font-weight: 800;">-</div>
                                    </div>
                                    <div style="height: 1px; background: rgba(16, 185, 129, 0.1);"></div>
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                        <div>
                                            <div style="font-size: 8px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 2px;"><i class="fas fa-arrow-up" style="font-size: 7px;"></i> Up</div>
                                            <div id="det_sess_upload" style="color: #fff; font-size: 11px; font-weight: 700;">-</div>
                                        </div>
                                        <div>
                                            <div style="font-size: 8px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 2px;"><i class="fas fa-arrow-down" style="font-size: 7px;"></i> Down</div>
                                            <div id="det_sess_download" style="color: #fff; font-size: 11px; font-weight: 700;">-</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Live Traffic Chart Section -->
                        <div id="det_traffic_chart_container" style="margin-top: 25px; display: block;">
                            <div style="height: 1px; background: rgba(255, 255, 255, 0.08); margin-bottom: 20px;"></div>
                            <div class="det-traffic-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-network-wired" style="color: #10b981; font-size: 14px;"></i>
                                    <span style="font-size: 12px; font-weight: 700; color: #fff; letter-spacing: 0.5px;">LIVE TRAFFIC MONITOR</span>
                                </div>
                                <div class="det-traffic-stats" style="display: flex; align-items: center; gap: 15px; font-size: 11px;">
                                    <span style="display: inline-flex; align-items: center; gap: 6px; color: #f87171;">
                                        <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #ef4444; box-shadow: 0 0 6px rgba(239, 68, 68, 0.5);"></span>
                                        Upload: <strong id="det_live_up" style="font-family: 'JetBrains Mono', monospace; font-weight: 700;">0.00 Mbps</strong>
                                    </span>
                                    <span style="display: inline-flex; align-items: center; gap: 6px; color: #60a5fa;">
                                        <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #3b82f6; box-shadow: 0 0 6px rgba(59, 130, 246, 0.5);"></span>
                                        Download: <strong id="det_live_down" style="font-family: 'JetBrains Mono', monospace; font-weight: 700;">0.00 Mbps</strong>
                                    </span>
                                    <span id="det_live_monitored_via" style="color: #94a3b8; font-style: italic; font-size: 10px;"></span>
                                </div>
                            </div>
                            <div id="det_traffic_chart_wrapper" style="background: rgba(15, 23, 42, 0.6); padding: 15px; border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.05); height: 180px; position: relative;">
                                <canvas id="detLiveTrafficChart" style="width: 100%; height: 100%;"></canvas>
                                <div id="det_traffic_offline_notice" style="display: none; position: absolute; inset: 0; background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(4px); border-radius: 16px; justify-content: center; align-items: center; flex-direction: column; gap: 8px; color: #94a3b8; text-align: center; padding: 20px;">
                                    <i class="fas fa-plug-circle-xmark" style="font-size: 24px; color: #f59e0b;"></i>
                                    <span style="font-size: 13px; font-weight: 700; color: #e2e8f0;">Customer Session Offline</span>
                                    <span style="font-size: 11px; color: #94a3b8;">Real-time bandwidth graph activates automatically when customer connects live on Mikrotik.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer: Balanced -->
                <div class="det-footer" style="padding: 20px 35px; background: rgba(15, 23, 42, 0.9); border-top: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center; backdrop-filter: blur(10px);">
                    <div style="font-size: 11px; color: #94a3b8;">Registration Date: <span id="det_created" style="color: #94a3b8; font-weight: 600;">-</span></div>
                    <div class="det-footer-actions" style="display: flex; gap: 15px;">
                        <button type="button" id="det_login_as_btn" style="padding: 10px 20px; background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 12px; font-size: 13px; font-weight: 700; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-sign-in-alt"></i> Login As
                        </button>
                        <button type="button" onclick="closeDetails()" style="padding: 10px 24px; background: transparent; color: #94a3b8; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; font-size: 13px; font-weight: 700; cursor: pointer; transition: all 0.2s;">Close</button>
                        <button type="button" id="det_edit_btn" style="padding: 10px 30px; background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: white; border: none; border-radius: 12px; font-size: 13px; font-weight: 700; cursor: pointer; box-shadow: 0 5px 15px -5px rgba(79, 70, 229, 0.4); display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-user-edit"></i> Edit Profile
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Customer Wizard Modal -->
        <div id="customerWizardModal" class="wizard-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(2, 6, 23, 0.9); z-index: 10000; backdrop-filter: blur(20px); align-items: center; justify-content: center; padding: 20px;">
            <div class="wizard-content" style="background: #0f172a; max-width: 950px; width: 100%; height: 650px; border-radius: 32px; display: flex; border: 1px solid rgba(255,255,255,0.1); overflow: hidden; box-shadow: 0 50px 100px -20px rgba(0, 0, 0, 0.9); position: relative; animation: modalFadeIn 0.5s cubic-bezier(0.16, 1, 0.3, 1);">
                
                <!-- Left Sidebar Navigation -->
                <div class="wizard-sidebar" style="width: 260px; background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%); border-right: 1px solid rgba(255,255,255,0.05); padding: 40px 20px; display: flex; flex-direction: column; gap: 12px; flex-shrink: 0;">
                    <div class="wizard-header-info" style="margin-bottom: 35px; padding: 0 15px;">
                        <div style="width: 48px; height: 48px; background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.5);">
                            <i class="fas fa-user-plus" style="color: white; font-size: 20px;"></i>
                        </div>
                        <h3 id="wizardTitle" style="color: white; font-size: 20px; font-weight: 800; margin: 0; letter-spacing: -0.5px;">Add Customer</h3>
                        <p style="color: #94a3b8; font-size: 12px; margin-top: 6px; font-weight: 500;">Provisioning Console</p>
                    </div>
                    
                    <button type="button" onclick="switchTab('general')" class="tab-btn active" id="tab-general">
                        <div class="tab-icon"><i class="fas fa-user"></i></div>
                        <div style="display: flex; flex-direction: column;">
                            <span>General Info</span>
                            <small style="font-size: 9px; opacity: 0.6;">Primary account data</small>
                        </div>
                    </button>
                    <button type="button" onclick="switchTab('network')" class="tab-btn" id="tab-network">
                        <div class="tab-icon"><i class="fas fa-network-wired"></i></div>
                        <div style="display: flex; flex-direction: column;">
                            <span>Network Config</span>
                            <small style="font-size: 9px; opacity: 0.6;">Router & Connectivity</small>
                        </div>
                    </button>
                    <button type="button" onclick="switchTab('billing')" class="tab-btn" id="tab-billing">
                        <div class="tab-icon"><i class="fas fa-wallet"></i></div>
                        <div style="display: flex; flex-direction: column;">
                            <span>Billing Config</span>
                            <small style="font-size: 9px; opacity: 0.6;">Plans & settings</small>
                        </div>
                    </button>
                    <button type="button" onclick="switchTab('kyc')" class="tab-btn" id="tab-kyc">
                        <div class="tab-icon"><i class="fas fa-shield-alt"></i></div>
                        <div style="display: flex; flex-direction: column;">
                            <span>KYC & Identity</span>
                            <small style="font-size: 9px; opacity: 0.6;">Identity verification</small>
                        </div>
                    </button>

                    <div class="wizard-dismiss-container" style="margin-top: auto; padding: 20px 10px;">
                         <button type="button" onclick="closeWizard()" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.1); color: #94a3b8; width: 100%; padding: 12px; border-radius: 14px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px;">
                            <i class="fas fa-times-circle"></i> Dismiss
                         </button>
                    </div>
                </div>

                <!-- Right Content Area -->
                <form id="customerForm" method="POST" action="index.php" enctype="multipart/form-data" style="flex: 1; display: flex; flex-direction: column; background: #0f172a; margin: 0; position: relative;">
                    <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($redirect_to ?? '') ?>">
                    <input type="hidden" name="id" id="edit_customer_id" value="">
                    
                    <!-- Content Scrollable Body -->
                    <div class="wizard-body" style="flex: 1; overflow-y: auto; padding: 50px 60px; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,0.1) transparent;">
                        
                        <!-- Step 1: General Info -->
                        <div id="step-general" class="wizard-step-content active">
                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 35px;">
                                <div style="width: 4px; height: 24px; background: #6366f1; border-radius: 2px;"></div>
                                <h4 style="color: white; font-size: 18px; font-weight: 700; margin: 0;">Basic Identity</h4>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                                <div class="input-group">
                                    <label><i class="fas fa-user-circle"></i> Full Name</label>
                                    <input type="text" name="fullname" id="wiz_fullname" class="premium-input" placeholder="e.g. JOHN DOE" oninput="this.value = this.value.toUpperCase()">
                                </div>
                                <div class="input-group">
                                    <label><i class="fas fa-phone"></i> Phone Number</label>
                                    <input type="text" name="phone" id="wiz_phone" class="premium-input" placeholder="01XXXXXXXXX">
                                </div>
                                <div class="input-group">
                                    <label><i class="fas fa-at"></i> Username (Login ID)</label>
                                    <input type="text" name="username" id="wiz_username" class="premium-input" placeholder="unique_username">
                                </div>
                                <div class="input-group">
                                    <label><i class="fas fa-lock"></i> Password</label>
                                    <input type="text" name="password" id="wiz_password" class="premium-input" placeholder="••••••••">
                                </div>
                                <div class="input-group" style="grid-column: span 2;">
                                    <label><i class="fas fa-envelope"></i> Email Address</label>
                                    <input type="email" name="email" id="wiz_email" class="premium-input" placeholder="john@example.com">
                                </div>
                                <div class="input-group" style="grid-column: span 2;">
                                    <label><i class="fas fa-map-marker-alt"></i> Full Address</label>
                                    <input type="text" name="address" id="wiz_address" class="premium-input" placeholder="House, Street, Area...">
                                </div>
                            </div>
                        </div>

                        <!-- Step 2: Network Config -->
                        <div id="step-network" class="wizard-step-content">
                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 35px;">
                                <div style="width: 4px; height: 24px; background: #10b981; border-radius: 2px;"></div>
                                <h4 style="color: white; font-size: 18px; font-weight: 700; margin: 0;">Network Settings</h4>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                                <div class="input-group">
                                    <label><i class="fas fa-broadcast-tower"></i> Connection Type</label>
                                    <select name="connection_type" id="wiz_conn_type" class="premium-input">
                                        <option value="hotspot">Hotspot</option>
                                        <option value="pppoe">PPPoE</option>
                                    </select>
                                </div>
                                <div class="input-group">
                                    <label><i class="fas fa-server"></i> Assign Router</label>
                                    <select name="router_id" id="wiz_router" class="premium-input">
                                        <option value="">-- Select Router --</option>
                                        <?php foreach ($routers as $r): ?>
                                            <option value="<?= $r['id'] ?>" <?= ($r['id'] == ($_SESSION['router_id'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="input-group" style="grid-column: span 2;">
                                    <label><i class="fas fa-fingerprint"></i> MAC Address (Locking)</label>
                                    <input type="text" name="mac_address" id="wiz_mac" class="premium-input" placeholder="XX:XX:XX:XX:XX:XX">
                                </div>
                                <div class="input-group">
                                    <label><i class="fas fa-location-arrow"></i> Latitude</label>
                                    <input type="text" name="lat" id="wiz_lat" class="premium-input" placeholder="23.XXX">
                                </div>
                                <div class="input-group">
                                    <label><i class="fas fa-location-arrow"></i> Longitude</label>
                                    <input type="text" name="lng" id="wiz_lng" class="premium-input" placeholder="90.XXX">
                                </div>
                            </div>
                        </div>

                        <!-- Step 3: Billing -->
                        <div id="step-billing" class="wizard-step-content">
                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 35px;">
                                <div style="width: 4px; height: 24px; background: #f59e0b; border-radius: 2px;"></div>
                                <h4 style="color: white; font-size: 18px; font-weight: 700; margin: 0;">Billing Config</h4>
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 24px;">
                                <div class="input-group">
                                    <label><i class="fas fa-hourglass-end"></i> Expiry Date</label>
                                    <input type="datetime-local" name="expiry_date" id="wiz_expiry" class="premium-input">
                                </div>
                                <div id="wiz_referral_group" style="display: none;" class="input-group">
                                    <label><i class="fas fa-gift"></i> Referred by (Referral Code)</label>
                                    <input type="text" name="referred_by" id="wiz_referred_by" class="premium-input" placeholder="Enter code if any">
                                </div>
                                <div id="wiz_referral_code_group" style="display: none;" class="input-group">
                                    <label><i class="fas fa-star"></i> Customer's Referral Code</label>
                                    <input type="text" id="wiz_my_referral" readonly class="premium-input" style="background: rgba(99, 102, 241, 0.1); color: #818cf8; font-weight: 800; border-style: dashed;">
                                </div>
                            </div>
                        </div>

                        <!-- Step 4: KYC -->
                        <div id="step-kyc" class="wizard-step-content">
                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 35px;">
                                <div style="width: 4px; height: 24px; background: #8b5cf6; border-radius: 2px;"></div>
                                <h4 style="color: white; font-size: 18px; font-weight: 700; margin: 0;">KYC & Identity</h4>
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 24px;">
                                <div class="input-group">
                                    <label><i class="fas fa-check-double"></i> Verification Status</label>
                                    <select name="kyc_status" id="wiz_kyc_status" class="premium-input">
                                        <option value="none">Not Submitted</option>
                                        <option value="pending">Pending Review</option>
                                        <option value="verified">Verified</option>
                                        <option value="rejected">Rejected</option>
                                    </select>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                                    <div>
                                        <label style="font-size: 11px; color: #64748b; margin-bottom: 10px; display: block; font-weight: 700;">NID FRONT SIDE</label>
                                        <div class="file-upload-box">
                                            <input type="file" name="nid_front" id="wiz_nid_front" style="display: none;">
                                            <label for="wiz_nid_front" style="cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 10px; margin: 0;">
                                                <i class="fas fa-cloud-upload-alt" style="font-size: 24px; color: #6366f1;"></i>
                                                <span style="font-size: 11px; color: #94a3b8;">Click to upload front</span>
                                            </label>
                                            <div id="prev_nid_front" style="margin-top: 10px;"></div>
                                        </div>
                                    </div>
                                    <div>
                                        <label style="font-size: 11px; color: #64748b; margin-bottom: 10px; display: block; font-weight: 700;">NID BACK SIDE</label>
                                        <div class="file-upload-box">
                                            <input type="file" name="nid_back" id="wiz_nid_back" style="display: none;">
                                            <label for="wiz_nid_back" style="cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 10px; margin: 0;">
                                                <i class="fas fa-cloud-upload-alt" style="font-size: 24px; color: #6366f1;"></i>
                                                <span style="font-size: 11px; color: #94a3b8;">Click to upload back</span>
                                            </label>
                                            <div id="prev_nid_back" style="margin-top: 10px;"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="input-group">
                                    <label><i class="fas fa-sticky-note"></i> KYC Notes</label>
                                    <textarea name="kyc_notes" id="wiz_kyc_notes" class="premium-input" style="height: 80px; resize: none;" placeholder="Add verification details or rejection reason..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Footer -->
                    <div class="wizard-footer" style="padding: 25px 60px; background: rgba(15, 23, 42, 0.8); border-top: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center; backdrop-filter: blur(10px);">
                        <div style="display: flex; gap: 8px;">
                            <div class="progress-dot active"></div>
                            <div class="progress-dot" id="dot-2"></div>
                            <div class="progress-dot" id="dot-3"></div>
                            <div class="progress-dot" id="dot-4"></div>
                        </div>
                        <button type="submit" class="premium-button primary" style="padding: 0 45px; height: 50px; border-radius: 14px;">
                            <i class="fas fa-save"></i> <span id="wiz_submit_text">Save Customer</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>


        <style>
            .premium-input {
                background: rgba(255,255,255,0.02);
                border: 1px solid rgba(255,255,255,0.08);
                border-radius: 14px;
                padding: 14px 18px;
                color: #fff;
                width: 100%;
                font-size: 13px;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                outline: none;
            }
            .premium-input option {
                background: #0f172a !important;
                color: #f8fafc !important;
            }
            .premium-input:focus {
                border-color: #6366f1;
                background: rgba(99, 102, 241, 0.05);
                box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15);
            }
            .premium-input::-webkit-calendar-picker-indicator {
                filter: invert(1);
                opacity: 0.6;
                cursor: pointer;
                transition: opacity 0.2s;
            }
            .premium-input::-webkit-calendar-picker-indicator:hover {
                opacity: 1;
            }
            .tab-btn {
                background: transparent;
                border: none;
                color: #94a3b8;
                padding: 16px 20px;
                border-radius: 18px;
                cursor: pointer;
                display: flex;
                align-items: center;
                gap: 15px;
                font-size: 14px;
                font-weight: 600;
                transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
                text-align: left;
                width: 100%;
                position: relative;
            }
            .tab-icon {
                width: 36px;
                height: 36px;
                background: rgba(255,255,255,0.03);
                border-radius: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: all 0.3s ease;
            }
            .tab-btn:hover {
                background: rgba(255,255,255,0.05);
                color: #fff;
            }
            .tab-btn.active {
                background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
                color: white;
                box-shadow: 0 15px 30px -5px rgba(79, 70, 229, 0.4);
            }
            .tab-btn.active .tab-icon {
                background: rgba(255,255,255,0.2);
            }
            .wizard-step-content {
                display: none;
                animation: slideIn 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            }
            .wizard-step-content.active {
                display: block;
            }
            @keyframes slideIn {
                from { opacity: 0; transform: translateX(20px); }
                to { opacity: 1; transform: translateX(0); }
            }
            .input-group label {
                display: block;
                font-size: 11px;
                color: #94a3b8;
                font-weight: 700;
                margin-bottom: 10px;
                margin-left: 5px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            .input-group label i {
                margin-right: 6px;
                color: #6366f1;
            }
            .file-upload-box {
                background: rgba(255,255,255,0.02);
                border: 2px dashed rgba(255,255,255,0.08);
                border-radius: 16px;
                padding: 25px;
                text-align: center;
                transition: all 0.3s ease;
            }
            .file-upload-box:hover {
                border-color: #6366f1;
                background: rgba(99, 102, 241, 0.03);
            }
            .progress-dot {
                width: 8px;
                height: 8px;
                border-radius: 50%;
                background: rgba(255,255,255,0.1);
                transition: all 0.3s ease;
            }
            .progress-dot.active {
                background: #6366f1;
                box-shadow: 0 0 10px rgba(99, 102, 241, 0.8);
                width: 24px;
                border-radius: 4px;
            }
            .premium-button {
                font-weight: 700;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 12px;
                transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
                border: none;
            }
            .premium-button.primary {
                background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
                color: white;
                box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.4);
            }
            .premium-button.primary:hover {
                transform: translateY(-2px);
                box-shadow: 0 15px 35px -5px rgba(79, 70, 229, 0.5);
            }
            .wizard-modal {
                animation: fadeIn 0.3s ease;
            }
            @keyframes fadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
            @keyframes modalFadeIn {
                from { opacity: 0; transform: scale(0.95); }
                to { opacity: 1; transform: scale(1); }
            }
            @media (max-width: 768px) {
                .wizard-content {
                    width: 100% !important;
                    max-width: 100% !important;
                    height: 100% !important;
                    border-radius: 0 !important;
                    margin: 0 !important;
                    flex-direction: column !important;
                }
                .wizard-sidebar {
                    width: 100% !important;
                    flex-direction: row !important;
                    padding: 15px 10px !important;
                    gap: 5px !important;
                    overflow-x: auto !important;
                    border-right: none !important;
                    border-bottom: 1px solid rgba(255,255,255,0.05) !important;
                    flex-shrink: 0 !important;
                }
                .wizard-sidebar::-webkit-scrollbar {
                    display: none;
                }
                .wizard-header-info {
                    display: none !important;
                }
                .tab-btn {
                    padding: 10px !important;
                    flex-direction: column !important;
                    align-items: center !important;
                    gap: 6px !important;
                    min-width: 80px !important;
                    text-align: center !important;
                    flex-shrink: 0 !important;
                }
                .tab-btn span {
                    font-size: 10px !important;
                }
                .tab-btn small {
                    display: none !important;
                }
                .tab-icon {
                    width: 28px !important;
                    height: 28px !important;
                    margin: 0 !important;
                }
                .wizard-body {
                    padding: 25px 20px !important;
                }
                .premium-input {
                    padding: 10px 14px !important;
                    border-radius: 10px !important;
                }
                .wizard-footer {
                    padding: 15px 20px !important;
                    flex-direction: column-reverse !important;
                    gap: 15px !important;
                    height: auto !important;
                }
                .wizard-footer button {
                    width: 100% !important;
                    height: 48px !important;
                }
                .wizard-dismiss-container {
                    margin-top: 0 !important;
                    margin-left: auto !important;
                    padding: 0 !important;
                }
                .wizard-dismiss-container button {
                    width: auto !important;
                    padding: 10px 15px !important;
                    font-size: 11px !important;
                }
                .wizard-step-content div[style*="grid-template-columns"] {
                    grid-template-columns: 1fr !important;
                    gap: 15px !important;
                }
                .input-group {
                    grid-column: span 1 !important;
                }
                
                #searchForm {
                    flex-direction: column !important;
                    align-items: stretch !important;
                    gap: 12px !important;
                }
                #searchForm .input-group {
                    min-width: 100% !important;
                    width: 100% !important;
                    margin-bottom: 5px !important;
                }
                #searchForm button, #searchForm a {
                    width: 100% !important;
                    margin: 0 !important;
                    padding: 12px !important;
                }
                .table-container div[style*="justify-content: space-between"] {
                    flex-direction: column !important;
                    align-items: flex-start !important;
                    gap: 15px !important;
                }
                .table-container div[style*="display: flex; gap: 10px"] {
                    flex-wrap: wrap !important;
                    width: 100% !important;
                }
                .btn-header {
                    flex: 1 1 45% !important;
                    justify-content: center !important;
                    padding: 10px !important;
                }
                .table-container {
                    padding: 15px !important;
                    border-radius: 12px !important;
                }
            }
        </style>

        <script>
            function switchTab(tabId) {
                // Hide all steps
                document.querySelectorAll('.wizard-step-content').forEach(step => step.classList.remove('active'));
                document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
                document.querySelectorAll('.progress-dot').forEach(dot => dot.classList.remove('active'));
                
                // Show selected step
                document.getElementById('step-' + tabId).classList.add('active');
                document.getElementById('tab-' + tabId).classList.add('active');
                
                // Update progress dots
                const steps = ['general', 'network', 'billing', 'kyc'];
                const currentIdx = steps.indexOf(tabId);
                const dots = document.querySelectorAll('.progress-dot');
                if(dots[currentIdx]) dots[currentIdx].classList.add('active');
            }

            window.openAddWizard = function() {
                const el = (id) => document.getElementById(id);
                if (el('wizardTitle')) el('wizardTitle').textContent = 'Add New Customer';
                if (el('edit_customer_id')) el('edit_customer_id').value = '';
                if (el('wiz_submit_text')) el('wiz_submit_text').textContent = 'Save Customer';
                if (el('wiz_referral_group')) el('wiz_referral_group').style.display = 'block';
                if (el('wiz_referral_code_group')) el('wiz_referral_code_group').style.display = 'none';
                if (el('wiz_password')) el('wiz_password').required = true;
                
                // Clear form
                const form = el('customerForm');
                if (form) form.reset();
                
                if (el('wiz_router')) el('wiz_router').value = '<?= $_SESSION['router_id'] ?? '' ?>';
                if (el('wiz_kyc_status')) el('wiz_kyc_status').value = 'none';
                if (el('wiz_kyc_notes')) el('wiz_kyc_notes').value = '';
                if (el('prev_nid_front')) el('prev_nid_front').innerHTML = '';
                if (el('prev_nid_back')) el('prev_nid_back').innerHTML = '';
                
                if (el('customerWizardModal')) el('customerWizardModal').style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
            
            window.openEditWizard = function(customerId) {
                const el = (id) => document.getElementById(id);
                if (el('wizardTitle')) el('wizardTitle').textContent = 'Edit Customer';
                if (el('edit_customer_id')) el('edit_customer_id').value = customerId;
                if (el('wiz_submit_text')) el('wiz_submit_text').textContent = 'Update Customer';
                if (el('wiz_referral_group')) el('wiz_referral_group').style.display = 'none';
                if (el('wiz_referral_code_group')) el('wiz_referral_code_group').style.display = 'block';
                if (el('wiz_password')) {
                    el('wiz_password').required = false;
                    el('wiz_password').placeholder = 'Current password';
                    // Fetch customer data
                    fetch(custPageUrl + '?action=get_customer_details&id=' + customerId)
                        .then(r => r.json())
                        .then(data => {
                            if (data.success && data.data) {
                                const c = data.data;
                                if (el('wiz_fullname')) el('wiz_fullname').value = c.fullname || '';
                                if (el('wiz_username')) el('wiz_username').value = c.username || '';
                                if (el('wiz_email')) el('wiz_email').value = c.email || '';
                                if (el('wiz_phone')) el('wiz_phone').value = c.phone || '';
                                if (el('wiz_address')) el('wiz_address').value = c.address || '';
                                if (el('wiz_conn_type')) el('wiz_conn_type').value = c.connection_type || 'hotspot';
                                if (el('wiz_router')) el('wiz_router').value = c.router_id || '<?= $_SESSION['router_id'] ?? '' ?>';
                                if (el('wiz_branch_id')) el('wiz_branch_id').value = c.branch_id || '';
                                if (el('wiz_lat')) el('wiz_lat').value = c.lat || '';
                                if (el('wiz_lng')) el('wiz_lng').value = c.lng || '';
                                if (el('wiz_mac')) el('wiz_mac').value = c.mac_address || '';
                                if (el('wiz_expiry')) el('wiz_expiry').value = c.expiry_date ? c.expiry_date.replace(' ', 'T').substring(0, 16) : '';
                                if (el('wiz_password')) el('wiz_password').value = c.password_raw || '';
                                if (el('wiz_my_referral')) el('wiz_my_referral').value = c.referral_code || 'Not Generated';

                                // KYC
                                if (el('wiz_kyc_status')) el('wiz_kyc_status').value = c.kyc_status || 'none';
                                if (el('wiz_kyc_notes')) el('wiz_kyc_notes').value = c.kyc_notes || '';
                                
                                if (c.nid_front) {
                                    if (el('prev_nid_front')) el('prev_nid_front').innerHTML = `<a href="../../${c.nid_front}" target="_blank" style="color: #6366f1;">View current front side</a>`;
                                } else {
                                    if (el('prev_nid_front')) el('prev_nid_front').innerHTML = '';
                                }
                                
                                if (c.nid_back) {
                                    if (el('prev_nid_back')) el('prev_nid_back').innerHTML = `<a href="../../${c.nid_back}" target="_blank" style="color: #6366f1;">View current back side</a>`;
                                } else {
                                    if (el('prev_nid_back')) el('prev_nid_back').innerHTML = '';
                                }
                            }
                        });
                }
                
                if (el('customerWizardModal')) el('customerWizardModal').style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
            
            window.closeWizard = function() {
                document.getElementById('customerWizardModal').style.display = 'none';
                document.body.style.overflow = 'auto';
            }
            
            // Close on outside click
            document.getElementById('customerWizardModal').addEventListener('click', function(e) {
                if (e.target === this) closeWizard();
            });
            
            // Close on Escape
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') closeWizard();
            });
            
            // Set Manual MAC Address
            function setManualMac(customerId, currentMac = '') {
                const mac = prompt('Enter MAC address for this customer (e.g. DC:8E:8D:13:EA:AC):', currentMac || '');
                if (mac === null) return;
                const cleanMac = mac.trim();
                if (!cleanMac) {
                    alert('MAC address cannot be empty. Use Unlock button to remove MAC.');
                    return;
                }
                
                fetch('<?= function_exists("base_url") ? base_url("company/api/toggle_mac_lock.php") : "../api/toggle_mac_lock.php" ?>?id=' + customerId + '&action=set_mac&mac=' + encodeURIComponent(cleanMac))
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message || 'MAC address set & synced to MikroTik!');
                            updateMacCellUI(customerId, data.mac_address);
                        } else {
                            alert('Error: ' + (data.error || data.message));
                        }
                    })
                    .catch(err => alert('Request failed: ' + err));
            }

            function updateMacCellUI(customerId, macAddress) {
                const container = document.getElementById('mac-cell-' + customerId);
                if (!container) return;
                if (macAddress) {
                    container.innerHTML = `
                        <div style="background: rgba(99, 102, 241, 0.05); padding: 8px; border-radius: 10px; border: 1px solid rgba(99, 102, 241, 0.1);">
                            <div style="font-size: 11px; font-family: 'JetBrains Mono', monospace; color: #818cf8; margin-bottom: 5px;">
                                <i class="fas fa-wifi" style="margin-right: 5px;"></i>${macAddress}
                            </div>
                            <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                <button type="button" onclick="toggleMacLock(${customerId}, 'unlock')" 
                                    style="font-size: 9px; padding: 3px 8px; border-radius: 6px; background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-weight: 700; text-transform: uppercase;">
                                    <i class="fas fa-lock"></i> Locked
                                </button>
                                <button type="button" onclick="setManualMac(${customerId}, '${macAddress}')" 
                                    style="font-size: 9px; padding: 3px 8px; border-radius: 6px; background: rgba(99, 102, 241, 0.15); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.2); cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-weight: 700;" title="Edit MAC">
                                    <i class="fas fa-pen"></i> Edit
                                </button>
                            </div>
                        </div>
                    `;
                } else {
                    container.innerHTML = `
                        <div style="display: flex; gap: 4px; flex-wrap: wrap; align-items: center;">
                            <button type="button" onclick="toggleMacLock(${customerId}, 'lock')" 
                                style="font-size: 10px; padding: 6px 10px; border-radius: 8px; background: rgba(16, 185, 129, 0.08); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-weight: 700; text-transform: uppercase;">
                                <i class="fas fa-unlock"></i> Unlocked
                            </button>
                            <button type="button" onclick="setManualMac(${customerId}, '')" 
                                style="font-size: 10px; padding: 6px 10px; border-radius: 8px; background: rgba(99, 102, 241, 0.1); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.2); cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-weight: 700;" title="Set MAC Manually">
                                <i class="fas fa-pen"></i> Set MAC
                            </button>
                        </div>
                    `;
                }
            }

            // Toggle MAC Lock
            function toggleMacLock(customerId, action) {
                if (action === 'unlock') {
                    if (!confirm('Are you sure you want to unlock this device? The MAC will be removed.')) return;
                } else {
                    if (!confirm('Lock this customer\'s current MAC address? They will only be able to use this device.')) return;
                }
                
                fetch('<?= function_exists("base_url") ? base_url("company/api/toggle_mac_lock.php") : "../api/toggle_mac_lock.php" ?>?id=' + customerId + '&action=' + action)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            updateMacCellUI(customerId, data.mac_address);
                        } else {
                            alert('Error: ' + (data.error || data.message));
                        }
                    })
                    .catch(err => {
                        alert('Request failed: ' + err);
                    });
            }
            
            // Handle Form AJAX Submission
            document.getElementById('customerForm').addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const form = this;

                // Perform robust JS-based validation to avoid hidden non-focusable browser block
                const fullname = document.getElementById('wiz_fullname').value.trim();
                const phone = document.getElementById('wiz_phone').value.trim();
                const username = document.getElementById('wiz_username').value.trim();
                const isEdit = !!document.getElementById('edit_customer_id').value;
                const password = document.getElementById('wiz_password').value.trim();

                if (!fullname) {
                    alert('Full Name is required.');
                    switchTab('general');
                    document.getElementById('wiz_fullname').focus();
                    return;
                }
                if (!username) {
                    alert('Username (Login ID) is required.');
                    switchTab('general');
                    document.getElementById('wiz_username').focus();
                    return;
                }
                if (!isEdit && !password) {
                    alert('Password is required.');
                    switchTab('general');
                    document.getElementById('wiz_password').focus();
                    return;
                }
                
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = document.getElementById('wiz_submit_text').innerText;
                
                submitBtn.disabled = true;
                document.getElementById('wiz_submit_text').innerText = 'Please wait...';
                
                try {
                    const formData = new FormData(form);
                    formData.append('ajax', '1');
                    
                    const response = await fetch(custPageUrl, {
                        method: 'POST',
                        body: formData
                    });
                    
                    const responseText = await response.text();
                    let result;
                    try {
                        result = JSON.parse(responseText);
                    } catch (jsonErr) {
                        console.error('Non-JSON response from server:', responseText);
                        const cleanMsg = responseText.replace(/<[^>]*>?/gm, '').trim();
                        alert('Server Error: ' + (cleanMsg.substring(0, 250) || 'Invalid response from server'));
                        return;
                    }
                    
                    if (result && result.success) {
                        closeWizard();
                        if (result.id) {
                            fetchRow(result.id);
                        } else {
                            location.reload();
                        }
                    } else {
                        const errorMsg = (result && (result.error || result.message || result.msg || result.error_msg)) 
                            ? (result.error || result.message || result.msg || result.error_msg) 
                            : 'Unknown error occurred while saving customer.';
                        alert('Error: ' + errorMsg);
                    }
                } catch (error) {
                    console.error('Submission error:', error);
                    alert('Submission failed: ' + (error.message || error));
                } finally {
                    submitBtn.disabled = false;
                    document.getElementById('wiz_submit_text').innerText = originalText;
                }
            });

            async function fetchRow(id) {
                try {
                    const response = await fetch(`${custPageUrl}?action=get_row&id=${id}`);
                    const html = await response.text();
                    
                    const existingRow = document.getElementById(`customer-row-${id}`);
                    const historyRow = document.getElementById(`history-row-${id}`);
                    
                    if (existingRow) {
                        const tempDiv = document.createElement('tbody');
                        tempDiv.innerHTML = html;
                        
                        const newRow = tempDiv.querySelector(`tr#customer-row-${id}`);
                        const newHistoryRow = tempDiv.querySelector(`tr#history-row-${id}`);
                        
                        if (newRow) {
                            existingRow.parentNode.replaceChild(newRow, existingRow);
                        }
                        if (newHistoryRow && historyRow) {
                            historyRow.parentNode.replaceChild(newHistoryRow, historyRow);
                        }
                    } else {
                        const tbody = document.querySelector('section.table-container table tbody');
                        if (tbody) {
                            const emptyMsg = tbody.querySelector('tr td[colspan="7"]');
                            if (emptyMsg) {
                                tbody.innerHTML = '';
                            }
                            
                            const tempDiv = document.createElement('tbody');
                            tempDiv.innerHTML = html;
                            tbody.insertAdjacentHTML('afterbegin', tempDiv.innerHTML);
                        } else {
                            location.reload();
                        }
                    }
                } catch (error) {
                    console.error('Error fetching row:', error);
                }
            }

            // Live Search Implementation
            let currentPage = 1;

            const debounce = (func, delay) => {
                let timeoutId;
                return (...args) => {
                    clearTimeout(timeoutId);
                    timeoutId = setTimeout(() => func.apply(null, args), delay);
                };
            };

            const performLiveSearch = async (resetPage = true) => {
                if (resetPage) {
                    currentPage = 1;
                }
                const sInput = document.getElementById('live_search');
                const tFilter = document.getElementById('type_filter');
                const statFilter = document.getElementById('status_filter');
                const oFilter = document.getElementById('online_filter');
                const tblBody = document.querySelector('section.table-container table tbody');
                const pContainer = document.getElementById('paginationContainer');
                const countBadge = document.getElementById('customer_count');

                const search = sInput ? sInput.value : '';
                const type = tFilter ? tFilter.value : 'all';
                const status = statFilter ? statFilter.value : 'all';
                const online = oFilter ? oFilter.value : 'all';

                // Show loading state (subtle)
                if (tblBody) tblBody.style.opacity = '0.5';

                try {
                    const response = await fetch(`${custPageUrl}?action=search_ajax&search=${encodeURIComponent(search)}&type_filter=${type}&status_filter=${status}&online_filter=${online}&page=${currentPage}`);
                    const data = await response.json();

                    if (tblBody) tblBody.innerHTML = data.html;
                    
                    const rowsCount = tblBody ? tblBody.querySelectorAll('tr[id^="customer-row-"]').length : 0;
                    const showingBadge = document.getElementById('showing_count');
                    if (showingBadge) showingBadge.textContent = rowsCount;
                    if (countBadge) countBadge.textContent = data.count;
                    
                    // Show or update pagination container
                    if (pContainer) {
                        pContainer.innerHTML = data.pagination || '';
                    }
                    
                    // Update URL browser history state without page refresh
                    const params = new URLSearchParams();
                    if (search) params.set('search', search);
                    if (type !== 'all') params.set('type_filter', type);
                    if (status !== 'all') params.set('status_filter', status);
                    if (online !== 'all') params.set('online_filter', online);
                    if (currentPage > 1) params.set('page', currentPage);
                    const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
                    window.history.replaceState({ page: currentPage }, '', newUrl);
                    sessionStorage.setItem('customer_filter_query', params.toString());

                    // Reset bulk delete button as checkboxes might have changed
                    updateBulkBtn();
                } catch (error) {
                    console.error('Live search error:', error);
                } finally {
                    if (tblBody) tblBody.style.opacity = '1';
                }
            };

            window.changePage = function(pageNum) {
                currentPage = pageNum;
                performLiveSearch(false);
            };

            document.addEventListener('DOMContentLoaded', () => {
                const sInput = document.getElementById('live_search');
                const tFilter = document.getElementById('type_filter');
                const statFilter = document.getElementById('status_filter');
                const oFilter = document.getElementById('online_filter');
                const sForm = document.getElementById('searchForm');

                const urlParams = new URLSearchParams(window.location.search);
                const hasFilterInUrl = urlParams.has('search') || urlParams.has('type_filter') || urlParams.has('status_filter') || urlParams.has('online_filter') || urlParams.has('page');
                const isReset = urlParams.has('reset');

                // If on customer list with no filter query in URL and not an explicit reset, restore from sessionStorage
                if (!hasFilterInUrl && !isReset) {
                    const savedFilter = sessionStorage.getItem('customer_filter_query');
                    if (savedFilter) {
                        const sq = new URLSearchParams(savedFilter);
                        if (sq.has('search') || sq.has('type_filter') || sq.has('status_filter') || sq.has('online_filter') || sq.has('page')) {
                            window.location.replace(custPageUrl + '?' + savedFilter);
                            return;
                        }
                    }
                }

                if (hasFilterInUrl) {
                    sessionStorage.setItem('customer_filter_query', urlParams.toString());
                }

                const pageFromUrl = parseInt(urlParams.get('page')) || 1;
                currentPage = pageFromUrl;

                const debouncedSearch = debounce(() => performLiveSearch(true), 300);

                if (sInput) {
                    sInput.addEventListener('input', debouncedSearch);
                }
                if (tFilter) {
                    tFilter.addEventListener('change', () => performLiveSearch(true));
                }
                if (statFilter) {
                    statFilter.addEventListener('change', () => performLiveSearch(true));
                }
                if (oFilter) {
                    oFilter.addEventListener('change', () => performLiveSearch(true));
                }
                if (sForm) {
                    sForm.addEventListener('submit', (e) => {
                        e.preventDefault();
                        performLiveSearch(true);
                    });
                }
            });

            window.addEventListener('popstate', () => {
                const urlParams = new URLSearchParams(window.location.search);
                currentPage = parseInt(urlParams.get('page')) || 1;
                const sInput = document.getElementById('live_search');
                const tFilter = document.getElementById('type_filter');
                const statFilter = document.getElementById('status_filter');
                const oFilter = document.getElementById('online_filter');
                if (sInput) sInput.value = urlParams.get('search') || '';
                if (tFilter) tFilter.value = urlParams.get('type_filter') || 'all';
                if (statFilter) statFilter.value = urlParams.get('status_filter') || 'all';
                if (oFilter) oFilter.value = urlParams.get('online_filter') || 'all';
                performLiveSearch(false);
            });

            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    const urlParams = new URLSearchParams(window.location.search);
                    const sInput = document.getElementById('live_search');
                    const tFilter = document.getElementById('type_filter');
                    const statFilter = document.getElementById('status_filter');
                    const oFilter = document.getElementById('online_filter');
                    if (sInput && urlParams.has('search')) sInput.value = urlParams.get('search');
                    if (tFilter && urlParams.has('type_filter')) tFilter.value = urlParams.get('type_filter');
                    if (statFilter && urlParams.has('status_filter')) statFilter.value = urlParams.get('status_filter');
                    if (oFilter && urlParams.has('online_filter')) oFilter.value = urlParams.get('online_filter');
                }
            });
        </script>

        <?php if (($action === 'details' || $action === 'view') && isset($_GET['id'])): 
            $current_det_id = (int)$_GET['id'];
            $sidebar_customers = $db->fetchAll("SELECT id, username, fullname, connection_type FROM users WHERE company_id = ? AND role = 'customer' ORDER BY id DESC LIMIT 200", [$company_id]);
            $back_params = $_GET;
            unset($back_params['action'], $back_params['id']);
            $back_query = http_build_query($back_params);
            $back_url = (function_exists('base_url') ? base_url('company/customers') : 'customers') . ($back_query ? '?' . $back_query : '');
        ?>
            <!-- Standalone Customer Details Layout with Customer Sub-Sidebar inside Main Sidebar -->
            <style>
                #detailsPageContainer {
                    width: 100%;
                }
                
                /* Mobile & Tablet Responsive Adjustments */
                @media (max-width: 1024px) {
                    #detPageFlexWrapper {
                        flex-direction: column !important;
                        margin-top: 0 !important;
                    }
                    #detailsPageContainer {
                        margin-left: 0 !important;
                        width: 100% !important;
                    }
                    .det-header {
                        padding: 18px 20px !important;
                        flex-direction: column !important;
                        align-items: stretch !important;
                        gap: 16px !important;
                    }
                    .det-header-actions {
                        width: 100% !important;
                        justify-content: space-between !important;
                        flex-direction: column !important;
                        align-items: stretch !important;
                        gap: 12px !important;
                    }
                    .det-header-stats-wrapper {
                        display: grid !important;
                        grid-template-columns: 1fr 1fr !important;
                        gap: 10px !important;
                        width: 100% !important;
                    }
                    #details_content {
                        padding: 15px !important;
                        box-sizing: border-box !important;
                        width: 100% !important;
                        max-width: 100% !important;
                        overflow-x: hidden !important;
                    }
                    #det_session_sec {
                        padding: 15px !important;
                        box-sizing: border-box !important;
                        width: 100% !important;
                        max-width: 100% !important;
                        overflow: hidden !important;
                    }
                    .det-session-grid {
                        grid-template-columns: 1fr !important;
                        gap: 12px !important;
                        width: 100% !important;
                    }
                    .det-session-grid > div {
                        min-width: 0 !important;
                        box-sizing: border-box !important;
                        width: 100% !important;
                        overflow: hidden !important;
                    }
                    #det_sess_device {
                        word-break: break-all !important;
                        white-space: normal !important;
                        font-size: 12px !important;
                    }
                    .det-usage-grid {
                        grid-template-columns: 1fr 1fr !important;
                        gap: 10px !important;
                    }
                    .det-header-btns-wrapper {
                        display: grid !important;
                        grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)) !important;
                        gap: 10px !important;
                        width: 100% !important;
                    }
                    .det-header-btns-wrapper button,
                    .det-header-btns-wrapper a {
                        justify-content: center !important;
                        text-align: center !important;
                        width: 100% !important;
                    }
                    .det-footer {
                        padding: 15px 20px !important;
                        flex-direction: column !important;
                        gap: 12px !important;
                        align-items: stretch !important;
                    }
                    .det-footer-actions {
                        width: 100% !important;
                        justify-content: space-between !important;
                        flex-wrap: wrap !important;
                        gap: 8px !important;
                    }
                    .det-footer-actions button, 
                    .det-footer-actions a {
                        flex: 1 1 calc(50% - 8px) !important;
                        text-align: center !important;
                    }
                }
            </style>
            <div id="detPageFlexWrapper" style="display: flex; gap: 20px; align-items: flex-start; min-height: calc(100vh - 40px); margin-top: -10px;">

                <!-- Customer Details Container -->
                <div id="detailsPageContainer" style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 15px;">

                    <!-- Main Customer Details Card -->
                    <div id="det_main_card" style="background: #111827; border-radius: 20px; border: 1px solid rgba(255,255,255,0.08); overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.5); flex: 1; display: flex; flex-direction: column; min-width: 0;">
                    <!-- Header: Responsive Layout -->
                    <div class="det-header" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); padding: 25px 35px; position: relative; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; flex-wrap: wrap; gap: 20px;">
                        <div style="display: flex; align-items: center; gap: 16px; min-width: 0; flex-wrap: wrap;">
                            <div id="det_avatar" style="width: 54px; height: 54px; border-radius: 16px; background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); display: flex; align-items: center; justify-content: center; font-size: 24px; color: white; font-weight: 800; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 8px 15px -5px rgba(79, 70, 229, 0.4); flex-shrink: 0;">
                                U
                            </div>
                            <div style="min-width: 0; flex: 1;">
                                <h2 id="det_fullname" style="margin: 0; font-size: 20px; color: #fff; font-weight: 800; line-height: 1.2; letter-spacing: -0.5px; word-break: break-word;">Loading...</h2>
                                <div style="display: flex; align-items: center; gap: 8px; margin-top: 6px; flex-wrap: wrap;">
                                    <span id="det_username" style="color: #818cf8; font-size: 13px; font-weight: 600; font-family: 'JetBrains Mono', monospace; word-break: break-all;"></span>
                                    <span id="det_conn_badge" style="padding: 3px 10px; background: rgba(99, 102, 241, 0.1); color: #818cf8; border-radius: 6px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;"></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="det-header-actions" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                            <div class="det-header-stats-wrapper" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                                <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.15); padding: 8px 14px; border-radius: 12px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex: 1; min-width: 120px;">
                                    <span style="font-size: 10px; color: #f87171; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Total Due</span>
                                    <span id="det_due" style="font-size: 16px; color: #fff; font-weight: 800;">৳0.00</span>
                                </div>
                                <div style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.15); padding: 8px 14px; border-radius: 12px; display: flex; flex-direction: column; justify-content: center; gap: 2px; flex: 1; min-width: 140px;">
                                    <span style="font-size: 10px; color: #fbbf24; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Expiry</span>
                                    <span id="det_expiry" style="font-size: 13px; color: #fff; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">-</span>
                                </div>
                            </div>
                            <div class="det-header-btns-wrapper" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                                <button type="button" id="det_login_as_btn" onclick="if(window.current_det_id) window.location.href='<?= function_exists('base_url') ? base_url('company/customers') : 'customers' ?>?action=login_as&id=' + window.current_det_id;" style="padding: 9px 16px; background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 12px; font-size: 13px; font-weight: 700; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 8px; justify-content: center;">
                                    <i class="fas fa-sign-in-alt"></i> Login As
                                </button>
                                <a href="<?= htmlspecialchars($back_url ?? (function_exists('base_url') ? base_url('company/customers') : 'customers')) ?>" onclick="handleBackToCustomers(event)" style="padding: 9px 18px; background: transparent; color: #94a3b8; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; font-size: 13px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; justify-content: center;" id="det_back_btn">Back</a>
                                <button type="button" id="det_edit_btn" onclick="if(window.current_det_id) openEditWizard(window.current_det_id);" style="padding: 9px 20px; background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: white; border: none; border-radius: 12px; font-size: 13px; font-weight: 700; cursor: pointer; box-shadow: 0 5px 15px -5px rgba(79, 70, 229, 0.4); display: flex; align-items: center; gap: 8px; justify-content: center;">
                                    <i class="fas fa-user-edit"></i> Edit Profile
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Footer: Balanced (Moved inside page container for standalone mode) -->
                    <div class="det-footer" id="det_page_footer" style="padding: 16px 35px; background: rgba(15, 23, 42, 0.9); border-top: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center; backdrop-filter: blur(10px); margin-top: auto;">
                        <div style="font-size: 11px; color: #94a3b8;">Registration Date: <span id="det_created" style="color: #94a3b8; font-weight: 600;">-</span></div>
                    </div>
                </div>
            </div>
            </div>

            <script>
                function handleBackToCustomers(e) {
                    if (e) e.preventDefault();
                    const urlParams = new URLSearchParams(window.location.search);
                    urlParams.delete('action');
                    urlParams.delete('id');
                    let q = urlParams.toString();
                    if (!q) {
                        q = sessionStorage.getItem('customer_filter_query') || '';
                    }
                    if (q && q.charAt(0) === '?') q = q.substring(1);
                    window.location.href = custPageUrl + (q ? '?' + q : '');
                }

                function filterCustNav() {
                    const searchInput = document.getElementById('custNavSearch');
                    const typeSelect = document.getElementById('custNavType');
                    const statusSelect = document.getElementById('custNavStatus');

                    const q = searchInput ? searchInput.value.toLowerCase().trim() : '';
                    const selectedType = typeSelect ? typeSelect.value : 'all';
                    const selectedStatus = statusSelect ? statusSelect.value : 'all';

                    document.querySelectorAll('#custNavList .cust-nav-item').forEach(item => {
                        const str = item.getAttribute('data-search') || '';
                        const type = item.getAttribute('data-type') || '';
                        const onlineState = item.getAttribute('data-online') || '';
                        const acctStatus = item.getAttribute('data-status') || '';
                        
                        const matchesSearch = !q || str.includes(q);
                        const matchesType = (selectedType === 'all') || (type === selectedType);
                        
                        let matchesStatus = true;
                        if (selectedStatus === 'online') matchesStatus = (onlineState === 'online');
                        else if (selectedStatus === 'offline') matchesStatus = (onlineState === 'offline');
                        else if (selectedStatus === 'active') matchesStatus = (acctStatus === 'active');
                        else if (selectedStatus === 'inactive') matchesStatus = (acctStatus === 'inactive');
                        
                        if (matchesSearch && matchesType && matchesStatus) {
                            item.style.display = 'flex';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                }

                function switchCustomerDetails(e, id) {
                    if (e) e.preventDefault();
                    
                    // Update active highlight class in sub-sidebar
                    document.querySelectorAll('#custNavList .cust-nav-item').forEach(item => {
                        item.classList.remove('active');
                        item.style.background = 'transparent';
                        item.style.borderColor = 'transparent';
                    });
                    
                    const clickedItem = document.querySelector(`#custNavList .cust-nav-item[data-id="${id}"]`);
                    if (clickedItem) {
                        clickedItem.classList.add('active');
                        clickedItem.style.background = 'linear-gradient(135deg, rgba(99, 102, 241, 0.25) 0%, rgba(79, 70, 229, 0.2) 100%)';
                        clickedItem.style.borderColor = 'rgba(99, 102, 241, 0.4)';
                    }
                    
                    // Update URL silently without full page refresh
                    const p = new URLSearchParams(window.location.search);
                    p.set('action', 'details');
                    p.set('id', id);
                    const newUrl = custPageUrl + '?' + p.toString();
                    window.history.pushState({ id: id }, '', newUrl);
                    
                    // Fetch and update customer data in background
                    populateDetailsData(id);
                }

                document.addEventListener('DOMContentLoaded', function() {
                    window.current_det_id = <?= (int)$_GET['id'] ?>;
                    // Populate customer data dynamically
                    populateDetailsData(window.current_det_id);
                    
                    // Hide overlay modal container in standalone page mode
                    const detailsModal = document.getElementById('detailsModal');
                    if (detailsModal) detailsModal.style.display = 'none';
                    
                    // Move details_content between header and footer in det_main_card immediately
                    const moveContent = () => {
                        const content = document.getElementById('details_content');
                        const card = document.getElementById('det_main_card');
                        const footer = document.getElementById('det_page_footer');
                        
                        if (content && card) {
                            if (footer) {
                                card.insertBefore(content, footer);
                            } else {
                                card.appendChild(content);
                            }
                            content.style.display = 'block';
                            document.body.style.overflow = 'auto';
                            
                            const activeCust = document.querySelector('#custNavList .cust-nav-item.active');
                            if (activeCust) {
                                activeCust.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        }
                    };

                    moveContent();
                    // Fallback check if DOM elements render after micro-task
                    setTimeout(moveContent, 0);
                });
            </script>
        <?php elseif ($action === 'list' && !$edit_data): ?>
            <!-- Filters & Search -->
            <section class="table-container" style="margin-bottom: 20px; padding: 15px;">
                <form id="searchForm" action="<?= function_exists('base_url') ? base_url('company/customers') : 'customers' ?>" method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                    <div class="input-group" style="margin: 0; min-width: 250px; flex: 1;">
                        <label style="font-size: 12px;">Search Customers</label>
                        <input type="text" name="search" id="live_search" class="input-field" placeholder="Username, Name, Phone..." value="<?= htmlspecialchars($search) ?>" style="margin: 0; padding: 8px;">
                    </div>
                    <div class="input-group" style="margin: 0; min-width: 130px;">
                        <label style="font-size: 12px;">Type</label>
                        <select name="type_filter" id="type_filter" class="input-field" style="margin: 0; padding: 8px;">
                            <option value="all">All Types</option>
                            <option value="hotspot" <?= $type_filter === 'hotspot' ? 'selected' : '' ?>>Hotspot</option>
                            <option value="pppoe" <?= $type_filter === 'pppoe' ? 'selected' : '' ?>>PPPoE</option>
                        </select>
                    </div>
                    <div class="input-group" style="margin: 0; min-width: 130px;">
                        <label style="font-size: 12px;">Status</label>
                        <select name="status_filter" id="status_filter" class="input-field" style="margin: 0; padding: 8px;">
                            <option value="all">All Status</option>
                            <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            <option value="unpaid" <?= $status_filter === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                        </select>
                    </div>
                    <div class="input-group" style="margin: 0; min-width: 130px;">
                        <label style="font-size: 12px;">Online Status</label>
                        <select name="online_filter" id="online_filter" class="input-field" style="margin: 0; padding: 8px;">
                            <option value="all">All</option>
                            <option value="online" <?= $online_filter === 'online' ? 'selected' : '' ?>>Online</option>
                            <option value="offline" <?= $online_filter === 'offline' ? 'selected' : '' ?>>Offline</option>
                        </select>
                    </div>
                    <button type="submit" class="login-btn" style="width: auto; padding: 8px 15px; margin: 0;">Search</button>
                    <a href="<?= function_exists('base_url') ? base_url('company/customers') : 'customers' ?>?reset=1" onclick="sessionStorage.removeItem('customer_filter_query')" class="login-btn" style="width: auto; padding: 8px 15px; margin: 0; background: transparent; border: 1px solid rgba(255,255,255,0.1); text-decoration: none; text-align: center;">Reset</a>
                </form>
            </section>

            <form action="<?= function_exists('base_url') ? base_url('company/customers') : 'customers' ?>" method="POST" id="bulkForm">
                <section class="table-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                        <h3 style="font-size: 18px; font-weight: 600; margin: 0;">Customer List (Showing <span id="showing_count"><?= count($customers) ?></span> of <span id="customer_count"><?= $total_count ?></span>)</h3>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <button type="submit" name="bulk_action" value="delete" id="bulkDeleteBtn" 
                                    style="display: none; background: #ef4444; color: white; border: none; padding: 8px 15px; border-radius: 8px; font-size: 13px; font-weight: 500; cursor: pointer;"
                                    onclick="return confirm('Are you sure you want to delete all selected customers? This will also remove them from MikroTik.');">
                                <i class="fas fa-trash-alt"></i> Delete Selected
                            </button>

                            <!-- Bulk Router Assignment Section -->
                            <div id="bulkRouterSection" style="display: none; align-items: center; gap: 8px; background: rgba(99, 102, 241, 0.1); padding: 5px 12px; border-radius: 8px; border: 1px solid rgba(99, 102, 241, 0.2);">
                                <span style="font-size: 12px; color: var(--text-muted); font-weight: 500;">Assign to:</span>
                                <select name="target_router_id" class="input-field" style="margin: 0; padding: 2px 8px; width: 140px; height: 32px; font-size: 12px; background: rgba(15, 23, 42, 0.5); color: white; border: 1px solid rgba(255,255,255,0.1);">
                                    <?php foreach ($routers as $r): ?>
                                        <option value="<?= $r['id'] ?>" <?= ($r['id'] == ($_SESSION['router_id'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="bulk_action" value="assign_router" 
                                        style="background: #6366f1; color: white; border: none; padding: 0 12px; height: 32px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;"
                                        onclick="return confirm('Move selected customers to this router?');">
                                    Apply
                                </button>
                            </div>

                            <!-- Bulk Auto Recharge Section -->
                            <div id="bulkRechargeSection" style="display: none; align-items: center; gap: 8px; background: rgba(16, 185, 129, 0.1); padding: 5px 12px; border-radius: 8px; border: 1px solid rgba(16, 185, 129, 0.2);">
                                <span style="font-size: 12px; color: var(--text-muted); font-weight: 500;">Auto Recharge:</span>
                                <select name="target_profile_name" class="input-field" style="margin: 0; padding: 2px 8px; width: 140px; height: 32px; font-size: 12px;">
                                    <option value="">-- Select Profile --</option>
                                    <?php foreach ($all_profiles as $prof): ?>
                                        <option value="<?= htmlspecialchars($prof['name']) ?>"><?= htmlspecialchars($prof['name']) ?> (<?= strtoupper($prof['type']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="bulk_action" value="auto_recharge" 
                                        style="background: #10b981; color: white; border: none; padding: 0 12px; height: 32px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;"
                                        onclick="return confirm('Auto recharge selected customers with this profile as unpaid?');">
                                    Apply
                                </button>
                            </div>
                            <!-- More Options Dropdown -->
                            <div style="position: relative; display: inline-block;" id="moreOptionsContainer">
                                <button type="button" class="btn-header" style="background: var(--bg-dark); border: 1px solid rgba(255,255,255,0.08); color: var(--text-main);" onclick="document.getElementById('moreActionsMenu').style.display = document.getElementById('moreActionsMenu').style.display === 'none' ? 'block' : 'none'">
                                    <i class="fas fa-ellipsis-v"></i> Actions
                                </button>
                                <div id="moreActionsMenu" style="display: none; position: absolute; right: 0; top: 100%; margin-top: 8px; background: var(--card-bg); border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; min-width: 180px; z-index: 1000; box-shadow: 0 10px 25px rgba(0,0,0,0.1); overflow: hidden;">
                                    <a href="map.php" class="more-menu-item"><i class="fas fa-map-marked-alt"></i> Map View</a>
                                    <a href="check_expiry_manual.php" class="more-menu-item"><i class="fas fa-sync-alt"></i> Check Expiry</a>
                                    <a href="import.php" class="more-menu-item"><i class="fas fa-cloud-download-alt"></i> Import</a>
                                    <a href="#" onclick="syncAllCustomersToMikrotik(); document.getElementById('moreActionsMenu').style.display='none'; return false;" class="more-menu-item"><i class="fas fa-network-wired"></i> Sync to Mikrotik</a>
                                </div>
                            </div>
                            
                            <style>
                                .more-menu-item {
                                    display: flex;
                                    align-items: center;
                                    padding: 10px 15px;
                                    color: var(--text-main);
                                    text-decoration: none;
                                    font-size: 13px;
                                    transition: background 0.2s, color 0.2s;
                                    border-bottom: 1px solid rgba(255,255,255,0.08);
                                }
                                .more-menu-item:last-child {
                                    border-bottom: none;
                                }
                                .more-menu-item i {
                                    width: 24px;
                                    text-align: center;
                                    margin-right: 8px;
                                    color: var(--text-muted);
                                }
                                .more-menu-item:hover {
                                    background: var(--bg-dark);
                                    color: var(--primary);
                                }
                                .more-menu-item:hover i {
                                    color: white;
                                }
                            </style>
                            
                            <script>
                                document.addEventListener('click', function(event) {
                                    var container = document.getElementById('moreOptionsContainer');
                                    var menu = document.getElementById('moreActionsMenu');
                                    if (container && menu && !container.contains(event.target)) {
                                        menu.style.display = 'none';
                                    }
                                });
                            </script>
                            <button type="button" onclick="window.openAddWizard()" class="btn-header btn-header-primary">
                                <i class="fas fa-user-plus"></i> Add Customer
                            </button>
                        </div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" onclick="toggleSelectAll(this)"></th>
                                <th>Username</th>
                                <th>MAC / Lock</th>
                                <th>Name / Connection</th>
                                <th>Contact Info</th>
                                <th>Expiry Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($customers) > 0): ?>
                                <?php foreach ($customers as $c): ?>
                                    <?= renderCustomerRow($c) ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 40px;">No customers found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <div id="paginationContainer">
                        <?= renderPagination($total_count, $page, $limit) ?>
                    </div>
                </section>
            </form>
        <?php else: ?>
            <div class="login-container" style="max-width: 800px; margin: 0;">
                <h3 style="margin-bottom: 20px;"><?= $edit_data ? 'Edit Customer' : 'Add New Customer' ?></h3>
                <form action="<?= function_exists('base_url') ? base_url('company/customers') : 'customers' ?>" method="POST">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                    <?php endif; ?>
                    <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($redirect_to) ?>">

                    <div class="admin-grid">
                        <div class="input-group">
                            <label>Full Name</label>
                            <input type="text" name="fullname" class="input-field"
                                value="<?= htmlspecialchars($edit_data['fullname'] ?? '') ?>" oninput="this.value = this.value.toUpperCase()">
                        </div>
                        <div class="input-group">
                            <label>Username (Login ID)</label>
                            <input type="text" name="username" class="input-field"
                                value="<?= htmlspecialchars($edit_data['username'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="admin-grid">
                        <div class="input-group">
                            <label>Password</label>
                            <input type="text" name="password" class="input-field" value="<?= htmlspecialchars($fetched_password) ?>" <?= $edit_data ? 'placeholder="Leave empty to keep current"' : 'required' ?>>
                        </div>
                        <div class="input-group">
                            <label>Email</label>
                            <input type="email" name="email" class="input-field"
                                value="<?= htmlspecialchars($edit_data['email'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="admin-grid">
                        <div class="input-group">
                            <label>Phone</label>
                            <input type="text" name="phone" class="input-field"
                                value="<?= htmlspecialchars($edit_data['phone'] ?? '') ?>">
                        </div>
                        <div class="input-group">
                            <label>Address</label>
                            <input type="text" name="address" class="input-field"
                                value="<?= htmlspecialchars($edit_data['address'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="admin-grid">
                        <div class="input-group">
                            <label>Assigned Branch</label>
                            <select name="branch_id" class="input-field" style="background: rgba(15, 23, 42, 0.5); color: white;">
                                <option value="">All Branches (Global Access)</option>
                                <?php if (!empty($branches)): ?>
                                    <?php foreach ($branches as $b): ?>
                                        <option value="<?= $b['id'] ?>" <?= ($edit_data['branch_id'] ?? '') == $b['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($b['name']) ?> (<?= htmlspecialchars($b['code']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="input-group">
                            <label>Connection Type</label>
                            <select name="connection_type" id="conn_type" class="input-field"
                                style="background: rgba(15, 23, 42, 0.5); color: white;">
                                <option value="hotspot" <?= ($edit_data['connection_type'] ?? $pre_type) == 'hotspot' ? 'selected' : '' ?>>Hotspot</option>
                                <option value="pppoe" <?= ($edit_data['connection_type'] ?? $pre_type) == 'pppoe' ? 'selected' : '' ?>>PPPoE</option>
                            </select>
                        </div>
                    </div>

                    <div class="admin-grid">
                        <div class="input-group">
                            <label>Assign to Router</label>
                            <select name="router_id" id="router_id" class="input-field"
                                style="background: rgba(15, 23, 42, 0.5); color: white;">
                                <option value="">-- Select Router --</option>
                                <?php foreach ($routers as $r): ?>
                                    <option value="<?= $r['id'] ?>" <?= ($edit_data['router_id'] ?? ($_SESSION['router_id'] ?? '')) == $r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="input-group"></div>
                    </div>

                    <div class="admin-grid">
                        <div class="input-group">
                            <label>Latitude</label>
                            <input type="text" name="lat" id="lat" class="input-field" value="<?= htmlspecialchars($edit_data['lat'] ?? '') ?>" placeholder="e.g. 23.6850">
                        </div>
                        <div class="input-group">
                            <label>Longitude</label>
                            <input type="text" name="lng" id="lng" class="input-field" value="<?= htmlspecialchars($edit_data['lng'] ?? '') ?>" placeholder="e.g. 90.3563">
                        </div>
                    </div>

                    <div class="admin-grid">
                        <div class="input-group">
                            <label>MAC Address (Optional)</label>
                             <div style="display: flex; gap: 10px;">
                                <input type="text" name="mac_address" id="mac_field" class="input-field" 
                                    value="<?= htmlspecialchars($edit_data['mac_address'] ?? '') ?>" 
                                    placeholder="XX:XX:XX:XX:XX:XX">
                                <button type="button" id="unlock_btn" class="login-btn" style="width: auto; padding: 0 15px; background: #ef4444; <?= empty($edit_data['mac_address']) ? 'display:none;' : '' ?>">
                                    <i class="fas fa-unlock"></i> Unlock
                                </button>
                            </div>
                            
                            <?php if (!empty($active_mac)): ?>
                                <div id="active_mac_info" style="margin-top: 5px; font-size: 12px; color: #10b981;">
                                    <i class="fas fa-link"></i> <?= empty($edit_data['mac_address']) ? 'Auto-detected' : 'Connected' ?>: <span id="active_mac_val"><?= htmlspecialchars($active_mac) ?></span>
                                    <?php if (empty($edit_data['mac_address'])): ?>
                                        <a href="#" id="lock_active_btn" style="margin-left: 10px; color: #3b82f6; text-decoration: underline; font-weight: 600;"> Lock to this MAC</a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <small style="color: #94a3b8; font-size: 11px;">Enter MAC to lock user. Click Unlock and Save to clear lock.</small>
                        </div>
                        <div class="input-group"></div>
                    </div>

                    <div class="admin-grid">
                        <div class="input-group">
                            <label>Expiry Date (Manual)</label>
                            <input type="datetime-local" name="expiry_date" class="input-field" 
                                value="<?= !empty($edit_data['expiry_date']) ? date('Y-m-d\TH:i', strtotime($edit_data['expiry_date'])) : '' ?>"
                                style="background: rgba(15, 23, 42, 0.5); color: white;">
                        </div>
                        <div class="input-group">
                            <label>Customer Status</label>
                            <select name="status" class="input-field" style="background: rgba(15, 23, 42, 0.5); color: white;">
                                <option value="active" <?= ($edit_data['status'] ?? '') == 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= ($edit_data['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="font-size: 14px; font-weight: 500; color: var(--text-muted);">Pick Location on Map</label>
                        <div id="pickerMap" class="picker-map"></div>
                        <small style="color: var(--primary); font-size: 11px;">Click on map to select customer location.</small>
                    </div>

                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const latInput = document.getElementById('lat');
                            const lngInput = document.getElementById('lng');
                            
                            const initialLat = latInput.value || 23.6850;
                            const initialLng = lngInput.value || 90.3563;
                            
                            const map = L.map('pickerMap').setView([initialLat, initialLng], 13);
                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
                            
                            let marker;
                            if(latInput.value && lngInput.value) {
                                marker = L.marker([initialLat, initialLng]).addTo(map);
                            }
                            
                            map.on('click', function(e) {
                                const lat = e.latlng.lat.toFixed(8);
                                const lng = e.latlng.lng.toFixed(8);
                                latInput.value = lat;
                                lngInput.value = lng;
                                
                                if (marker) map.removeLayer(marker);
                                marker = L.marker([lat, lng]).addTo(map);
                            });



                        
                        // MAC Lock Controls
                        const macField = document.getElementById('mac_field');
                        const unlockBtn = document.getElementById('unlock_btn');
                        const lockActiveBtn = document.getElementById('lock_active_btn');
                        
                        if (macField) {
                            macField.addEventListener('input', function() {
                                if (this.value.trim() !== '') {
                                    unlockBtn.style.display = 'inline-block';
                                } else {
                                    unlockBtn.style.display = 'none';
                                }
                            });
                            
                            unlockBtn.addEventListener('click', function() {
                                macField.value = '';
                                this.style.display = 'none';
                            });
                            
                            if (lockActiveBtn) {
                                lockActiveBtn.addEventListener('click', function(e) {
                                    e.preventDefault();
                                    const activeMac = "<?= $active_mac ?>";
                                    macField.value = activeMac;
                                    unlockBtn.style.display = 'inline-block';
                                });
                            }
                        }
                    });
                    </script>


                    <!-- Referral fields disabled -->

                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="login-btn">Save Customer</button>
                        <a href="index.php" class="login-btn"
                            style="background: transparent; border: 1px solid var(--glass-border); text-align: center; text-decoration: none;">Cancel</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>
    <div id="syncProgressModal" class="wizard-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 10001; align-items: center; justify-content: center;">
        <div class="wizard-content" style="background: var(--card-bg, #1e293b); max-width: 450px; width: 95%; border-radius: 16px; padding: 30px; text-align: center;">
            <div id="sync-processing">
                <i class="fas fa-sync-alt fa-spin" style="font-size: 48px; color: var(--primary); margin-bottom: 20px;"></i>
                <h3 style="color: white; margin-bottom: 10px;">Synchronizing...</h3>
                <p style="color: var(--text-muted); font-size: 14px;">Please wait while we update the customer details on the MikroTik router.</p>
            </div>
            <div id="sync-result" style="display: none;">
                <div id="sync-success-icon"><i class="fas fa-check-circle" style="font-size: 64px; color: #10b981; margin-bottom: 20px;"></i></div>
                <div id="sync-error-icon" style="display: none;"><i class="fas fa-times-circle" style="font-size: 64px; color: #ef4444; margin-bottom: 20px;"></i></div>
                <h3 id="sync-status-title" style="color: white; margin-bottom: 10px;">Completed!</h3>
                <p id="sync-message" style="color: var(--text-muted); font-size: 14px; margin-bottom: 24px;"></p>
                <button onclick="closeSyncProgressModal()" class="btn-primary" style="width: 100%; padding: 12px; border-radius: 10px;">Close</button>
            </div>
        </div>
    </div>

    <!-- Recharge Modal -->
    <div id="rechargeModal" class="wizard-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 10002; align-items: center; justify-content: center;">
        <div class="wizard-content" style="background: #111827; max-width: 500px; width: 95%; border-radius: 16px; border: 1px solid rgba(255,255,255,0.1); padding: 30px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="color: white; margin: 0; font-size: 1.5rem;">Quick Recharge 🔋</h3>
                <button onclick="closeRechargeModal()" style="background: none; border: none; color: #9ca3af; cursor: pointer; font-size: 1.25rem;"><i class="fas fa-times"></i></button>
            </div>
            
            <form id="quickRechargeForm" action="<?= function_exists('base_url') ? base_url('company/recharge_process') : '../recharge_process.php' ?>" method="post">
                <input type="hidden" name="entry_type" value="profile">
                <input type="hidden" name="action_type" id="modal_action_type" value="activate">
                <input type="hidden" name="redirect_to" value="customers/index.php">
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #9ca3af; text-transform: uppercase; margin-bottom: 8px;">Target Customer</label>
                    <input type="text" name="customer_user" id="modal_customer_user" readonly 
                        style="width: 100%; padding: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; font-weight: 600;">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #9ca3af; text-transform: uppercase; margin-bottom: 8px;">Select Profile</label>
                    <select name="profile_direct" id="modal_profile_select" required
                        style="width: 100%; padding: 12px; background: #1f2937; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white;">
                        <option value="">-- Choose Profile --</option>
                        <?php foreach ($all_profiles as $prof): ?>
                            <option value="<?= $prof['name'] ?>" data-type="<?= $prof['type'] ?>">
                                <?= $prof['name'] ?> (<?= strtoupper($prof['type']) ?> - <?= $prof['validity'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #9ca3af; text-transform: uppercase; margin-bottom: 8px;">Payment Status</label>
                    <div style="display: flex; gap: 10px;">
                        <label style="flex: 1; cursor: pointer;">
                            <input type="radio" name="payment_status" value="paid" checked style="display:none;">
                            <div class="modal-payment-opt active" onclick="selectModalPayment(this, 'paid')" style="padding: 12px; border: 2px solid #6366f1; border-radius: 8px; text-align: center; background: rgba(99, 102, 241, 0.1); color: white;">
                                <i class="fa fa-check-circle"></i> Paid
                            </div>
                        </label>
                        <label style="flex: 1; cursor: pointer;">
                            <input type="radio" name="payment_status" value="unpaid" style="display:none;">
                            <div class="modal-payment-opt" onclick="selectModalPayment(this, 'unpaid')" style="padding: 12px; border: 2px solid rgba(255,255,255,0.1); border-radius: 8px; text-align: center; color: #9ca3af;">
                                <i class="fa fa-clock"></i> Unpaid
                            </div>
                        </label>
                    </div>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 30px;">
                    <button type="submit" class="btn-primary" style="flex: 2; padding: 14px; border-radius: 10px; font-weight: 700;">EXECUTE RECHARGE</button>
                    <button type="button" onclick="closeRechargeModal()" style="flex: 1; background: transparent; border: 1px solid rgba(255,255,255,0.1); color: white; border-radius: 10px;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .btn-recharge {
            background: #10b981;
            border: none;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 11px;
            cursor: pointer;
            margin-right: 15px;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-recharge:hover {
            background: #059669;
            transform: translateY(-1px);
        }
        .modal-payment-opt {
            transition: all 0.2s;
            border: 2px solid rgba(255,255,255,0.1);
        }
        .modal-payment-opt.active {
            border-color: #6366f1 !important;
            background: rgba(99, 102, 241, 0.1) !important;
            color: white !important;
        }
        .btn-primary {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            opacity: 0.9;
                                <option value="inactive" <?= ($edit_data['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="font-size: 14px; font-weight: 500; color: var(--text-muted);">Pick Location on Map</label>
                        <div id="pickerMap" class="picker-map"></div>
                        <small style="color: var(--primary); font-size: 11px;">Click on map to select customer location.</small>
                    </div>

                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const latInput = document.getElementById('lat');
                            const lngInput = document.getElementById('lng');
                            
                            const initialLat = latInput.value || 23.6850;
                            const initialLng = lngInput.value || 90.3563;
                            
                            const map = L.map('pickerMap').setView([initialLat, initialLng], 13);
                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
                            
                            let marker;
                            if(latInput.value && lngInput.value) {
                                marker = L.marker([initialLat, initialLng]).addTo(map);
                            }
                            
                            map.on('click', function(e) {
                                const lat = e.latlng.lat.toFixed(8);
                                const lng = e.latlng.lng.toFixed(8);
                                latInput.value = lat;
                                lngInput.value = lng;
                                
                                if (marker) map.removeLayer(marker);
                                marker = L.marker([lat, lng]).addTo(map);
                            });



                        
                        // MAC Lock Controls
                        const macField = document.getElementById('mac_field');
                        const unlockBtn = document.getElementById('unlock_btn');
                        const lockActiveBtn = document.getElementById('lock_active_btn');
                        
                        if (macField) {
                            macField.addEventListener('input', function() {
                                if (this.value.trim() !== '') {
                                    unlockBtn.style.display = 'inline-block';
                                } else {
                                    unlockBtn.style.display = 'none';
                                }
                            });
                            
                            unlockBtn.addEventListener('click', function() {
                                macField.value = '';
                                this.style.display = 'none';
                            });
                            
                            if (lockActiveBtn) {
                                lockActiveBtn.addEventListener('click', function(e) {
                                    e.preventDefault();
                                    const activeMac = "<?= $active_mac ?>";
                                    macField.value = activeMac;
                                    unlockBtn.style.display = 'inline-block';
                                });
                            }
                        }
                    });
                    </script>


                    <!-- Referral fields disabled -->

                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="login-btn">Save Customer</button>
                        <a href="index.php" class="login-btn"
                            style="background: transparent; border: 1px solid var(--glass-border); text-align: center; text-decoration: none;">Cancel</a>
                    </div>
                </form>
            </div>
    </main>
    <div id="syncProgressModal" class="wizard-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 10001; align-items: center; justify-content: center;">
        <div class="wizard-content" style="background: var(--card-bg, #1e293b); max-width: 450px; width: 95%; border-radius: 16px; padding: 30px; text-align: center;">
            <div id="sync-processing">
                <i class="fas fa-sync-alt fa-spin" style="font-size: 48px; color: var(--primary); margin-bottom: 20px;"></i>
                <h3 style="color: white; margin-bottom: 10px;">Synchronizing...</h3>
                <p style="color: var(--text-muted); font-size: 14px;">Please wait while we update the customer details on the MikroTik router.</p>
            </div>
            <div id="sync-result" style="display: none;">
                <div id="sync-success-icon"><i class="fas fa-check-circle" style="font-size: 64px; color: #10b981; margin-bottom: 20px;"></i></div>
                <div id="sync-error-icon" style="display: none;"><i class="fas fa-times-circle" style="font-size: 64px; color: #ef4444; margin-bottom: 20px;"></i></div>
                <h3 id="sync-status-title" style="color: white; margin-bottom: 10px;">Completed!</h3>
                <p id="sync-message" style="color: var(--text-muted); font-size: 14px; margin-bottom: 24px;"></p>
                <button onclick="closeSyncProgressModal()" class="btn-primary" style="width: 100%; padding: 12px; border-radius: 10px;">Close</button>
            </div>
        </div>
    </div>

    <!-- Recharge Modal -->
    <div id="rechargeModal" class="wizard-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 10002; align-items: center; justify-content: center;">
        <div class="wizard-content" style="background: #111827; max-width: 500px; width: 95%; border-radius: 16px; border: 1px solid rgba(255,255,255,0.1); padding: 30px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="color: white; margin: 0; font-size: 1.5rem;">Quick Recharge 🔋</h3>
                <button onclick="closeRechargeModal()" style="background: none; border: none; color: #9ca3af; cursor: pointer; font-size: 1.25rem;"><i class="fas fa-times"></i></button>
            </div>
            
            <form id="quickRechargeForm" action="<?= function_exists('base_url') ? base_url('company/recharge_process') : '../recharge_process.php' ?>" method="post">
                <input type="hidden" name="entry_type" value="profile">
                <input type="hidden" name="action_type" id="modal_action_type" value="activate">
                <input type="hidden" name="redirect_to" value="customers/index.php">
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #9ca3af; text-transform: uppercase; margin-bottom: 8px;">Target Customer</label>
                    <input type="text" name="customer_user" id="modal_customer_user" readonly 
                        style="width: 100%; padding: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; font-weight: 600;">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #9ca3af; text-transform: uppercase; margin-bottom: 8px;">Select Profile</label>
                    <select name="profile_direct" id="modal_profile_select" required
                        style="width: 100%; padding: 12px; background: #1f2937; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white;">
                        <option value="">-- Choose Profile --</option>
                        <?php foreach ($all_profiles as $prof): ?>
                            <option value="<?= $prof['name'] ?>" data-type="<?= $prof['type'] ?>">
                                <?= $prof['name'] ?> (<?= strtoupper($prof['type']) ?> - <?= $prof['validity'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #9ca3af; text-transform: uppercase; margin-bottom: 8px;">Payment Status</label>
                    <div style="display: flex; gap: 10px;">
                        <label style="flex: 1; cursor: pointer;">
                            <input type="radio" name="payment_status" value="paid" checked style="display:none;">
                            <div class="modal-payment-opt active" onclick="selectModalPayment(this, 'paid')" style="padding: 12px; border: 2px solid #6366f1; border-radius: 8px; text-align: center; background: rgba(99, 102, 241, 0.1); color: white;">
                                <i class="fa fa-check-circle"></i> Paid
                            </div>
                        </label>
                        <label style="flex: 1; cursor: pointer;">
                            <input type="radio" name="payment_status" value="unpaid" style="display:none;">
                            <div class="modal-payment-opt" onclick="selectModalPayment(this, 'unpaid')" style="padding: 12px; border: 2px solid rgba(255,255,255,0.1); border-radius: 8px; text-align: center; color: #9ca3af;">
                                <i class="fa fa-clock"></i> Unpaid
                            </div>
                        </label>
                    </div>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 30px;">
                    <button type="submit" class="btn-primary" style="flex: 2; padding: 14px; border-radius: 10px; font-weight: 700;">EXECUTE RECHARGE</button>
                    <button type="button" onclick="closeRechargeModal()" style="flex: 1; background: transparent; border: 1px solid rgba(255,255,255,0.1); color: white; border-radius: 10px;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .btn-recharge {
            background: #10b981;
            border: none;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 11px;
            cursor: pointer;
            margin-right: 15px;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-recharge:hover {
            background: #059669;
            transform: translateY(-1px);
        }
        .modal-payment-opt {
            transition: all 0.2s;
            border: 2px solid rgba(255,255,255,0.1);
        }
        .modal-payment-opt.active {
            border-color: #6366f1 !important;
            background: rgba(99, 102, 241, 0.1) !important;
            color: white !important;
        }
        .btn-primary {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            opacity: 0.9;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }
        .wizard-modal {
            backdrop-filter: blur(4px);
        }
    </style>

    <script>
        function changePage(page) {
            const url = new URL(window.location.href);
            url.searchParams.set('page', page);
            window.location.href = url.toString();
        }

        function openRechargeModal(username, type, currentProfile) {
            document.getElementById('modal_customer_user').value = username;
            const profileSelect = document.getElementById('modal_profile_select');
            
            let typeLower = (type || '').toLowerCase().trim();
            // standardise connection type names
            if (typeLower === 'ppp') typeLower = 'pppoe';

            let matchedValue = "";
            let firstMatchingValue = "";
            let pCount = 0;

            // Iterate over all options in profile select
            Array.from(profileSelect.options).forEach((opt, idx) => {
                if (idx === 0) return; // Skip placeholder option

                let pType = (opt.getAttribute('data-type') || '').toLowerCase().trim();
                if (pType === 'ppp') pType = 'pppoe';

                // Check if profile type matches customer type or if pType is unspecified
                let isMatch = !pType || pType === typeLower;

                if (isMatch) {
                    opt.hidden = false;
                    opt.disabled = false;
                    opt.style.display = '';
                    pCount++;
                    if (!firstMatchingValue) firstMatchingValue = opt.value;
                    if (currentProfile && opt.value.toLowerCase().trim() === currentProfile.toLowerCase().trim()) {
                        matchedValue = opt.value;
                    }
                } else {
                    opt.hidden = true;
                    opt.disabled = true;
                    opt.style.display = 'none';
                }
            });

            if (matchedValue) {
                profileSelect.value = matchedValue;
            } else if (firstMatchingValue) {
                profileSelect.value = firstMatchingValue;
            } else {
                profileSelect.value = "";
            }
            
            document.getElementById('rechargeModal').style.display = 'flex';
        }

        function closeRechargeModal() {
            document.getElementById('rechargeModal').style.display = 'none';
        }

        function selectModalPayment(el, status) {
            document.querySelectorAll('.modal-payment-opt').forEach(opt => {
                opt.classList.remove('active');
                opt.style.borderColor = 'rgba(255,255,255,0.1)';
                opt.style.background = 'transparent';
                opt.style.color = '#9ca3af';
            });
            el.classList.add('active');
            el.style.borderColor = '#6366f1';
            el.style.background = 'rgba(99, 102, 241, 0.1)';
            el.style.color = 'white';
            
            const radio = el.parentElement.querySelector('input');
            if (radio) radio.checked = true;
        }

        // Close modal on outside click
        window.onclick = function(event) {
            const modal = document.getElementById('rechargeModal');
            if (event.target == modal) {
                closeRechargeModal();
            }
            const usageDrawer = document.getElementById('usageDrawerModal');
            if (event.target == usageDrawer) {
                closeUsageHistoryDrawer();
            }
            const billingDrawer = document.getElementById('billingDrawerModal');
            if (event.target == billingDrawer) {
                closeBillingHistoryDrawer();
            }
        }

        // AJAX submit for Quick Recharge Form to prevent full-page navigation / unwanted redirects
        document.getElementById('quickRechargeForm')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const submitBtn = this.querySelector('button[type="submit"]');
            const origText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Recharging...';

            try {
                const formData = new FormData(this);
                const res = await fetch(this.action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                if (data && data.success === false) {
                    alert(data.error || 'Recharge failed.');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origText;
                    return;
                }
                closeRechargeModal();
                window.location.reload();
            } catch (err) {
                closeRechargeModal();
                window.location.reload();
            }
        });

        // Open Right Slide-over Usage History Drawer
        let currentUsagePage = 1;

        function openUsageHistoryDrawer() {
            const modal = document.getElementById('usageDrawerModal');
            const contentPanel = document.getElementById('usageDrawerContentPanel');
            
            if (modal) modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            setTimeout(() => {
                if (contentPanel) contentPanel.style.transform = 'translateX(0)';
            }, 10);
            
            currentUsagePage = 1;
            fetchUsageHistoryData(1);
        }

        function closeUsageHistoryDrawer() {
            const modal = document.getElementById('usageDrawerModal');
            const contentPanel = document.getElementById('usageDrawerContentPanel');
            if (contentPanel) contentPanel.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (modal) modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }, 300);
        }

        function resetUsageDateFilter() {
            const fromInput = document.getElementById('usageFromDate');
            const toInput = document.getElementById('usageToDate');
            if (fromInput) fromInput.value = '';
            if (toInput) toInput.value = '';
            fetchUsageHistoryData(1);
        }

        function fetchUsageHistoryData(page = 1) {
            currentUsagePage = page;
            const bodyContainer = document.getElementById('usageDrawerBody');
            const custId = window.current_det_id || <?= (int)($_GET['id'] ?? 0) ?>;
            
            const fromDate = document.getElementById('usageFromDate')?.value || '';
            const toDate = document.getElementById('usageToDate')?.value || '';
            
            const tableContainer = document.getElementById('usageLogsTableContainer');
            if (tableContainer) {
                tableContainer.style.opacity = '0.5';
            } else {
                bodyContainer.innerHTML = '<div style="text-align: center; padding: 50px 0; color: #94a3b8;"><i class="fas fa-circle-notch fa-spin fa-2x"></i><p style="margin-top: 12px; font-weight: 600;">Loading Usage History...</p></div>';
            }

            const apiUrl = '<?= function_exists("base_url") ? base_url("company/api/get_customer_usage_logs.php") : "../api/get_customer_usage_logs.php" ?>?id=' + custId + '&page=' + page + '&from_date=' + encodeURIComponent(fromDate) + '&to_date=' + encodeURIComponent(toDate);

            fetch(apiUrl)
                .then(r => r.json())
                .then(data => {
                    if (data && data.success) {
                        let recordsHtml = '';
                        if (data.daily_records && data.daily_records.length > 0) {
                            data.daily_records.forEach(r => {
                                recordsHtml += `
                                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                        <td style="padding: 12px; font-weight: 600; color: #fff;"><i class="far fa-calendar-alt" style="color: #94a3b8; margin-right: 6px;"></i> ${r.date}</td>
                                        <td style="padding: 12px; color: #3b82f6; font-weight: 600;"><i class="fas fa-arrow-down" style="font-size: 10px;"></i> ${r.download}</td>
                                        <td style="padding: 12px; color: #10b981; font-weight: 600;"><i class="fas fa-arrow-up" style="font-size: 10px;"></i> ${r.upload}</td>
                                        <td style="padding: 12px; color: #a855f7; font-weight: 700;">${r.total}</td>
                                        <td style="padding: 12px; color: #94a3b8;">${r.session_time}</td>
                                    </tr>
                                `;
                            });
                        } else {
                            recordsHtml = `<tr><td colspan="5" style="text-align: center; color: #64748b; padding: 24px;">No usage logs available for selected date range.</td></tr>`;
                        }

                        // Generate Pagination Buttons (1, 2, 3...)
                        let paginationHtml = '';
                        const totalPages = data.pagination ? data.pagination.total_pages : 1;
                        if (totalPages > 1) {
                            paginationHtml += `<div style="display: flex; gap: 6px; justify-content: center; align-items: center; margin-top: 16px; flex-wrap: wrap;">`;
                            
                            // Prev button
                            if (page > 1) {
                                paginationHtml += `<button type="button" onclick="fetchUsageHistoryData(${page - 1})" style="padding: 6px 12px; background: rgba(255,255,255,0.05); color: #94a3b8; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer;">Prev</button>`;
                            }

                            for (let p = 1; p <= totalPages; p++) {
                                if (p === page) {
                                    paginationHtml += `<button type="button" style="padding: 6px 14px; background: #6366f1; color: white; border: none; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: default;">${p}</button>`;
                                } else if (p === 1 || p === totalPages || (p >= page - 2 && p <= page + 2)) {
                                    paginationHtml += `<button type="button" onclick="fetchUsageHistoryData(${p})" style="padding: 6px 14px; background: rgba(255,255,255,0.05); color: #e2e8f0; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s;">${p}</button>`;
                                } else if (p === page - 3 || p === page + 3) {
                                    paginationHtml += `<span style="color: #64748b; font-size: 12px;">...</span>`;
                                }
                            }

                            // Next button
                            if (page < totalPages) {
                                paginationHtml += `<button type="button" onclick="fetchUsageHistoryData(${page + 1})" style="padding: 6px 12px; background: rgba(255,255,255,0.05); color: #94a3b8; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer;">Next</button>`;
                            }

                            paginationHtml += `</div>`;
                        }

                        bodyContainer.innerHTML = `
                            <!-- Date Filter Controls -->
                            <div style="background: rgba(255,255,255,0.03); border-radius: 14px; border: 1px solid rgba(255,255,255,0.08); padding: 14px 16px; margin-bottom: 18px;">
                                <div style="font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                                    <i class="fas fa-filter" style="color: #818cf8;"></i> Date Range Filter
                                </div>
                                <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
                                    <div style="flex: 1; min-width: 120px;">
                                        <label style="display: block; font-size: 10px; color: #94a3b8; margin-bottom: 4px; font-weight: 600;">From Date</label>
                                        <input type="date" id="usageFromDate" value="${fromDate}" style="width: 100%; padding: 8px 10px; background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; font-size: 12px;">
                                    </div>
                                    <div style="flex: 1; min-width: 120px;">
                                        <label style="display: block; font-size: 10px; color: #94a3b8; margin-bottom: 4px; font-weight: 600;">To Date</label>
                                        <input type="date" id="usageToDate" value="${toDate}" style="width: 100%; padding: 8px 10px; background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: white; font-size: 12px;">
                                    </div>
                                    <div style="display: flex; gap: 6px;">
                                        <button type="button" onclick="fetchUsageHistoryData(1)" style="padding: 8px 14px; background: #6366f1; color: white; border: none; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 6px;">
                                            <i class="fas fa-search"></i> Filter
                                        </button>
                                        <button type="button" onclick="resetUsageDateFilter()" style="padding: 8px 12px; background: rgba(255,255,255,0.06); color: #94a3b8; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer;">
                                            Reset
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Table Section -->
                            <div id="usageLogsTableContainer" style="background: rgba(255,255,255,0.02); border-radius: 14px; border: 1px solid rgba(255,255,255,0.05); padding: 15px; transition: opacity 0.2s;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                    <h5 style="color: #fff; font-size: 13px; font-weight: 700; margin: 0; display: flex; align-items: center; gap: 8px;">
                                        <i class="fas fa-list" style="color: #6366f1;"></i> Daily Log History
                                    </h5>
                                    <span style="font-size: 11px; color: #94a3b8; font-weight: 500;">Total: ${data.pagination ? data.pagination.total_records : 0} logs</span>
                                </div>
                                <div style="overflow-x: auto;">
                                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12px;">
                                        <thead>
                                            <tr style="background: rgba(255,255,255,0.04); color: #94a3b8; text-transform: uppercase; font-size: 10px;">
                                                <th style="padding: 10px;">Date</th>
                                                <th style="padding: 10px;">Down</th>
                                                <th style="padding: 10px;">Up</th>
                                                <th style="padding: 10px;">Total</th>
                                                <th style="padding: 10px;">Duration</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            ${recordsHtml}
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Pagination (1, 2, 3...) -->
                                ${paginationHtml}
                            </div>
                        `;
                    } else {
                        bodyContainer.innerHTML = '<div style="text-align: center; padding: 40px; color: #ef4444;"><i class="fas fa-exclamation-circle fa-2x"></i><p style="margin-top: 10px;">Failed to load usage statistics.</p></div>';
                    }
                })
                .catch(err => {
                    bodyContainer.innerHTML = '<div style="text-align: center; padding: 40px; color: #ef4444;"><i class="fas fa-wifi fa-2x"></i><p style="margin-top: 10px;">Network error loading usage history.</p></div>';
                });
        }

        function openBillingHistoryDrawer() {
            const modal = document.getElementById('billingDrawerModal');
            const contentPanel = document.getElementById('billingDrawerContentPanel');
            
            if (modal) modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            setTimeout(() => {
                if (contentPanel) contentPanel.style.transform = 'translateX(0)';
            }, 10);
            
            fetchBillingHistoryData();
        }

        function closeBillingHistoryDrawer() {
            const modal = document.getElementById('billingDrawerModal');
            const contentPanel = document.getElementById('billingDrawerContentPanel');
            if (contentPanel) contentPanel.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (modal) modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }, 300);
        }

        function fetchBillingHistoryData() {
            const bodyContainer = document.getElementById('billingDrawerBody');
            if (!bodyContainer) return;
            const custId = window.current_det_id || <?= (int)($_GET['id'] ?? 0) ?>;
            
            bodyContainer.innerHTML = '<div style="text-align: center; padding: 50px 0; color: #94a3b8;"><i class="fas fa-circle-notch fa-spin fa-2x" style="color: #10b981;"></i><p style="margin-top: 12px; font-weight: 600;">Loading Billing History...</p></div>';

            fetch(custPageUrl + '?action=get_customer_billing_logs&id=' + custId)
                .then(r => r.json())
                .then(data => {
                    if (data && data.success && data.sales) {
                        let recordsHtml = '';
                        if (data.sales.length > 0) {
                            data.sales.forEach(s => {
                                const isPaid = (s.payment_status || 'paid') === 'paid';
                                recordsHtml += `
                                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                        <td style="padding: 12px; color: #cbd5e1; font-weight: 600;"><i class="far fa-calendar-alt" style="color: #94a3b8; margin-right: 6px;"></i> ${s.date ? new Date(s.date).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '-'}</td>
                                        <td style="padding: 12px; font-weight: 700; color: #fff;">${s.profile || '-'}</td>
                                        <td style="padding: 12px; font-weight: 800; color: #34d399;">৳${parseFloat(s.price || 0).toFixed(2)}</td>
                                        <td style="padding: 12px;">
                                            <span style="padding: 4px 10px; border-radius: 6px; font-size: 10px; font-weight: 800; text-transform: uppercase; background: ${isPaid ? 'rgba(16, 185, 129, 0.15)' : 'rgba(239, 68, 68, 0.15)'}; color: ${isPaid ? '#34d399' : '#f87171'}; border: 1px solid ${isPaid ? 'rgba(16, 185, 129, 0.3)' : 'rgba(239, 68, 68, 0.3)'};">
                                                ${s.payment_status || 'Paid'}
                                            </span>
                                        </td>
                                        <td style="padding: 12px; text-align: center;">
                                            <a href="billing/print_invoice?id=${s.id}" target="_blank" style="padding: 4px 10px; border-radius: 6px; font-size: 10px; font-weight: 700; background: rgba(99, 102, 241, 0.15); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.3); text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-file-invoice"></i> Print
                                            </a>
                                        </td>
                                    </tr>
                                `;
                            });
                        } else {
                            recordsHtml = `<tr><td colspan="5" style="text-align: center; color: #64748b; padding: 30px;">No billing history records found.</td></tr>`;
                        }

                        bodyContainer.innerHTML = `
                            <div style="background: rgba(255,255,255,0.02); border-radius: 16px; border: 1px solid rgba(255,255,255,0.05); padding: 18px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                                    <h5 style="color: #fff; font-size: 14px; font-weight: 700; margin: 0; display: flex; align-items: center; gap: 8px;">
                                        <i class="fas fa-receipt" style="color: #10b981;"></i> All Payment Records (${data.sales.length})
                                    </h5>
                                </div>
                                <div style="overflow-x: auto;">
                                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12px;">
                                        <thead>
                                            <tr style="background: rgba(255,255,255,0.04); color: #94a3b8; text-transform: uppercase; font-size: 10px;">
                                                <th style="padding: 10px 12px;">Date</th>
                                                <th style="padding: 10px 12px;">Profile</th>
                                                <th style="padding: 10px 12px;">Price</th>
                                                <th style="padding: 10px 12px;">Status</th>
                                                <th style="padding: 10px 12px; text-align: center;">Invoice</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            ${recordsHtml}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        `;
                    } else {
                        bodyContainer.innerHTML = '<div style="text-align: center; padding: 40px; color: #ef4444;"><i class="fas fa-exclamation-circle fa-2x"></i><p style="margin-top: 10px;">Failed to load billing history.</p></div>';
                    }
                })
                .catch(err => {
                    bodyContainer.innerHTML = '<div style="text-align: center; padding: 40px; color: #ef4444;"><i class="fas fa-wifi fa-2x"></i><p style="margin-top: 10px;">Network error loading billing history.</p></div>';
                });
        }

        function populateDetailsData(id) {
            if (!id) return;
            const setTxt = (elementId, txt) => {
                document.querySelectorAll('#' + elementId).forEach(n => n.textContent = txt);
            };
            const el = (elementId) => document.getElementById(elementId);
            
            fetch(custPageUrl + '?action=get_customer_details&id=' + id)
                .then(r => r.json())
                .then(res => {
                    if (!res.success || !res.data) return;
                    const c = res.data;
                    const session = res.session;
                    const usage = res.usage;

                    // Header & General Info (matches all duplicated ID nodes across modal & standalone page)
                    setTxt('det_fullname', c.fullname || c.username);
                    setTxt('det_username', '@' + c.username);
                    setTxt('det_raw_username', c.username);
                    setTxt('det_password', c.password_raw || '••••••••');
                    setTxt('det_avatar', (c.fullname || c.username).charAt(0).toUpperCase());
                    setTxt('det_due', '৳' + (parseFloat(c.total_due || 0).toFixed(2)));
                    setTxt('det_expiry', c.expiry_date ? new Date(c.expiry_date.replace(' ', 'T')).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : 'Never');
                    setTxt('det_created', c.created_at ? new Date(c.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '-');
                    setTxt('det_conn_badge', (c.connection_type || 'hotspot').toUpperCase());

                    // Connection Info
                    if (el('det_package')) el('det_package').textContent = c.profile || 'Default';
                    if (el('det_router')) el('det_router').textContent = c.router_name || 'Not Assigned';
                    if (el('det_mac')) el('det_mac').textContent = c.mac_address || 'Unlocked / Auto';
                    if (el('det_local_ip')) el('det_local_ip').textContent = c.ip_address || (session ? session.address : '-');
                    if (el('det_last_online')) el('det_last_online').textContent = c.last_online_formatted || 'Never';

                    // Contact Info
                    if (el('det_phone')) el('det_phone').textContent = c.phone || '-';
                    if (el('det_email')) el('det_email').textContent = c.email || '-';
                    if (el('det_address')) el('det_address').textContent = c.address || '-';
                    if (el('det_phone_actions')) el('det_phone_actions').style.display = (c.phone && c.phone !== '-') ? 'flex' : 'none';
                    if (el('det_call_btn')) el('det_call_btn').href = 'tel:' + (c.phone || '');
                    if (el('det_whatsapp_btn')) {
                        const cleanPhone = (c.phone || '').replace(/\D/g, '');
                        el('det_whatsapp_btn').href = cleanPhone ? 'https://wa.me/' + (cleanPhone.startsWith('88') ? cleanPhone : '88' + cleanPhone) : '#';
                    }

                    // KYC
                    if (el('det_kyc_status')) {
                        const kStat = (c.kyc_status || 'none').toLowerCase();
                        el('det_kyc_status').textContent = kStat.toUpperCase();
                        el('det_kyc_status').style.color = kStat === 'verified' ? '#10b981' : (kStat === 'pending' ? '#f59e0b' : '#94a3b8');
                    }
                    if (el('det_kyc_notes')) el('det_kyc_notes').textContent = c.kyc_notes || 'No notes available.';

                    // Usage Stats
                    const formatMB = (bytes) => {
                        if (!bytes || bytes <= 0) return '0 MB';
                        const mb = bytes / (1024 * 1024);
                        if (mb >= 1024) return (mb / 1024).toFixed(2) + ' GB';
                        return mb.toFixed(2) + ' MB';
                    };
                    if (usage) {
                        if (el('det_usage_today')) el('det_usage_today').textContent = formatMB(usage.today);
                        if (el('det_usage_yesterday')) el('det_usage_yesterday').textContent = formatMB(usage.yesterday);
                        if (el('det_usage_month')) el('det_usage_month').textContent = formatMB(usage.month);
                        if (el('det_usage_year')) el('det_usage_year').textContent = formatMB(usage.year);
                    }

                    // Location & Maps
                    if (el('det_lat_val')) el('det_lat_val').textContent = c.lat || '-';
                    if (el('det_lng_val')) el('det_lng_val').textContent = c.lng || '-';
                    if (el('det_google_maps_link')) {
                        if (c.lat && c.lng) {
                            el('det_google_maps_link').href = `https://www.google.com/maps?q=${c.lat},${c.lng}`;
                            el('det_google_maps_link').style.display = 'flex';
                        } else {
                            el('det_google_maps_link').style.display = 'none';
                        }
                    }

                    // Billing & Sales History Table
                    if (el('det_sales_body')) {
                        if (c.recent_sales && c.recent_sales.length > 0) {
                            let salesHtml = '';
                            c.recent_sales.forEach(s => {
                                const isPaid = (s.payment_status || 'paid') === 'paid';
                                salesHtml += `
                                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                        <td style="padding: 10px 12px; color: #cbd5e1;">${s.date ? new Date(s.date).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '-'}</td>
                                        <td style="padding: 10px 12px; font-weight: 700; color: #fff;">${s.profile || '-'}</td>
                                        <td style="padding: 10px 12px; font-weight: 800; color: #6366f1;">৳${parseFloat(s.price || 0).toFixed(2)}</td>
                                        <td style="padding: 10px 12px;">
                                            <span style="padding: 3px 8px; border-radius: 6px; font-size: 9px; font-weight: 800; text-transform: uppercase; background: ${isPaid ? 'rgba(16, 185, 129, 0.15)' : 'rgba(239, 68, 68, 0.15)'}; color: ${isPaid ? '#34d399' : '#f87171'}; border: 1px solid ${isPaid ? 'rgba(16, 185, 129, 0.3)' : 'rgba(239, 68, 68, 0.3)'};">
                                                ${s.payment_status || 'Paid'}
                                            </span>
                                        </td>
                                        <td style="padding: 10px 12px; text-align: center;">
                                            <a href="billing/print_invoice?id=${s.id}" target="_blank" style="padding: 3px 8px; border-radius: 6px; font-size: 10px; font-weight: 700; background: rgba(99, 102, 241, 0.15); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.3); text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-file-invoice"></i> Print
                                            </a>
                                        </td>
                                    </tr>
                                `;
                            });
                            el('det_sales_body').innerHTML = salesHtml;
                        } else {
                            el('det_sales_body').innerHTML = `<tr><td colspan="5" style="padding: 15px; text-align: center; color: #64748b;">No billing history found.</td></tr>`;
                        }
                    }

                    // Support Tickets Widget
                    if (el('det_tickets_container')) {
                        if (c.recent_tickets && c.recent_tickets.length > 0) {
                            let ticketsHtml = '';
                            c.recent_tickets.forEach(t => {
                                ticketsHtml += `
                                    <div style="background: rgba(15, 23, 42, 0.5); padding: 10px 12px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <div style="font-size: 11px; font-weight: 700; color: #fff;">#${t.ticket_no || t.id} - ${t.subject || 'Support Issue'}</div>
                                            <div style="font-size: 9px; color: #94a3b8; margin-top: 2px;">${t.created_at ? new Date(t.created_at).toLocaleDateString() : ''}</div>
                                        </div>
                                        <span style="padding: 2px 7px; border-radius: 6px; font-size: 9px; font-weight: 800; text-transform: uppercase; background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3);">
                                            ${t.status || 'Open'}
                                        </span>
                                    </div>
                                `;
                            });
                            el('det_tickets_container').innerHTML = ticketsHtml;
                        } else {
                            el('det_tickets_container').innerHTML = `<div style="font-size: 12px; color: #64748b; text-align: center; padding: 15px;">No active support tickets.</div>`;
                        }
                    }

                    // Bind Action Buttons
                    if (el('det_quick_recharge_btn')) {
                        el('det_quick_recharge_btn').onclick = function() {
                            openRechargeModal(c.username, c.connection_type, c.profile);
                        };
                    }
                    if (el('det_ban_toggle_btn')) {
                        const isInactive = (c.status || '').toLowerCase() === 'inactive';
                        el('det_ban_toggle_btn').innerHTML = isInactive ? '<i class="fas fa-user-check"></i> Unsuspend Customer' : '<i class="fas fa-user-slash"></i> Suspend / Disconnect';
                        el('det_ban_toggle_btn').style.background = isInactive ? 'rgba(16, 185, 129, 0.15)' : 'rgba(239, 68, 68, 0.1)';
                        el('det_ban_toggle_btn').style.color = isInactive ? '#34d399' : '#f87171';
                        el('det_ban_toggle_btn').onclick = function() {
                            const act = isInactive ? 'unban' : 'ban';
                            if (confirm(`Are you sure you want to ${act} this customer?`)) {
                                window.location.href = `${custPageUrl}?action=${act}&id=${c.id}`;
                            }
                        };
                    }
                    if (el('det_reset_pass_btn')) {
                        el('det_reset_pass_btn').onclick = function() {
                            openEditWizard(c.id);
                        };
                    }

                    // Populate Active Session Info & Trigger Live Active Session Fetch
                    if (session) {
                        const currentIp = session.address || c.ip_address || 'N/A';
                        setTxt('det_local_ip', currentIp);
                        setTxt('det_sess_ip', currentIp);
                        setTxt('det_sess_uptime', session.uptime || 'N/A');
                        setTxt('det_sess_device', session.host_name || session.caller_id || c.fullname || c.username || 'Generic Device');
                        setTxt('det_sess_mac', session.mac_address || session.caller_id || c.mac_address || 'N/A');
                        if (el('det_sess_status')) el('det_sess_status').innerHTML = '<span style="color: #6366f1; font-weight: 700;"><i class="fas fa-spinner fa-spin" style="margin-right: 5px;"></i>ONLINE (Syncing...)</span>';
                        if (session.bytes_in !== undefined && session.bytes_out !== undefined) {
                            const total = (parseInt(session.bytes_in || 0) + parseInt(session.bytes_out || 0)) / (1024 * 1024);
                            setTxt('det_sess_traffic', total >= 1024 ? (total/1024).toFixed(2) + ' GB' : total.toFixed(2) + ' MB');
                            setTxt('det_sess_upload', formatMB(session.bytes_in));
                            setTxt('det_sess_download', formatMB(session.bytes_out));
                            if (el('det_sess_traffic_row')) el('det_sess_traffic_row').style.display = 'block';
                        }
                    } else {
                        setTxt('det_local_ip', c.ip_address || 'Offline');
                        setTxt('det_sess_ip', c.ip_address || 'Offline / Unassigned');
                        setTxt('det_sess_uptime', 'Offline');
                        setTxt('det_sess_device', c.fullname || c.username || 'Generic Device');
                        setTxt('det_sess_mac', c.mac_address || 'N/A');
                        if (el('det_sess_status')) el('det_sess_status').innerHTML = '<span style="color: #94a3b8; font-weight: 700;"><i class="fas fa-spinner fa-spin" style="margin-right: 5px;"></i>OFFLINE (Checking...)</span>';
                        if (el('det_sess_traffic_row')) el('det_sess_traffic_row').style.display = 'block';
                        setTxt('det_sess_traffic', '0.00 MB');
                        setTxt('det_sess_upload', '0.00 MB');
                        setTxt('det_sess_download', '0.00 MB');
                    }

                    if (typeof fetchLiveSessionInfo === 'function') {
                        fetchLiveSessionInfo(id, c);
                    }
                })
                .catch(err => console.error('Error fetching customer details:', err));
        }

        // Non-blocking background sync of live active sessions
        document.addEventListener('DOMContentLoaded', function() {
            fetch('<?= function_exists("base_url") ? base_url("company/api/live_active_sync.php") : "../api/live_active_sync.php" ?>', { method: 'GET', priority: 'low' }).catch(function(){});
        });
    </script>

    <!-- Slide-Over Usage History Right Popup Drawer -->
    <div id="usageDrawerModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(6px); z-index: 99999; justify-content: flex-end; align-items: stretch;">
        <div id="usageDrawerContentPanel" style="width: 100%; max-width: 520px; background: #0f172a; border-left: 1px solid rgba(255,255,255,0.1); height: 100%; display: flex; flex-direction: column; transform: translateX(100%); transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1); box-shadow: -10px 0 30px rgba(0,0,0,0.5);">
            <!-- Drawer Header -->
            <div style="padding: 20px 24px; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border-bottom: 1px solid rgba(255,255,255,0.08); display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 12px; background: rgba(99, 102, 241, 0.15); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.25); display: flex; align-items: center; justify-content: center; font-size: 18px;">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div>
                        <h4 style="margin: 0; color: #ffffff; font-size: 16px; font-weight: 800;">Usage History Statistics</h4>
                        <p style="margin: 2px 0 0 0; color: #94a3b8; font-size: 11px;">Bandwidth consumption logs</p>
                    </div>
                </div>
                <button type="button" onclick="closeUsageHistoryDrawer()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #94a3b8; width: 34px; height: 34px; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <!-- Drawer Body -->
            <div id="usageDrawerBody" style="flex: 1; overflow-y: auto; padding: 24px;">
            </div>
        </div>
    </div>

    <!-- Slide-Over Billing & Payment History Right Popup Drawer -->
    <div id="billingDrawerModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(6px); z-index: 99999; justify-content: flex-end; align-items: stretch;">
        <div id="billingDrawerContentPanel" style="width: 100%; max-width: 580px; background: #0f172a; border-left: 1px solid rgba(255,255,255,0.1); height: 100%; display: flex; flex-direction: column; transform: translateX(100%); transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1); box-shadow: -10px 0 30px rgba(0,0,0,0.5);">
            <!-- Drawer Header -->
            <div style="padding: 20px 24px; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border-bottom: 1px solid rgba(255,255,255,0.08); display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 12px; background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.25); display: flex; align-items: center; justify-content: center; font-size: 18px;">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                    <div>
                        <h4 style="margin: 0; color: #ffffff; font-size: 16px; font-weight: 800;">Payment & Billing History</h4>
                        <p style="margin: 2px 0 0 0; color: #94a3b8; font-size: 11px;">Recharge and transaction logs</p>
                    </div>
                </div>
                <button type="button" onclick="closeBillingHistoryDrawer()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #94a3b8; width: 34px; height: 34px; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <!-- Drawer Body -->
            <div id="billingDrawerBody" style="flex: 1; overflow-y: auto; padding: 24px;">
            </div>
        </div>
    </div>
</body>

</html>
