<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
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

if (file_exists($project_root . 'backup/includes/schema.php')) {
    require_once $project_root . 'backup/includes/schema.php';
} elseif (file_exists(__DIR__ . '/../../includes/schema.php')) {
    require_once __DIR__ . '/../../includes/schema.php';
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
    } elseif (file_exists(__DIR__ . '/../../../includes/routeros_api.class.php')) {
        require_once __DIR__ . '/../../../includes/routeros_api.class.php';
    }
}

$db = Database::getInstance();
if (function_exists('initializeSchema')) {
    initializeSchema();
}

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings ? $settings['setting_value'] : 'NUR LAB ISP';

$success = '';
$error = '';
$generated_users = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qty = (int) $_POST['qty'];
    $user_length = 8; // Default length as per request
    $prefix = $_POST['prefix'];
    $profile_id = $_POST['profile_id'];
    $char_type = $_POST['char_type'] ?? 'mixed'; // numbers, letters, or mixed

    $v_profile = $db->fetchOne("SELECT * FROM voucher_profiles WHERE id = ? AND company_id = ?", [$profile_id, $company_id]);

    if (!$v_profile) {
        $error = "Selected profile not found.";
    } elseif ($qty > 0 && $qty <= 500) {
        $batch_id = "BAT" . strtoupper(substr(md5(time()), 0, 6));

        // Define character sets based on selection
        if ($char_type === 'numbers') {
            $charset = "0123456789";
        } elseif ($char_type === 'letters') {
            $charset = "abcdefghijklmnopqrstuvwxyz";
        } else {
            $charset = "0123456789abcdefghijklmnopqrstuvwxyz";
        }

        $attempts = 0;
        $max_attempts = $qty * 5; // Safety limit to prevent infinite loops
        $consecutive_duplicates = 0;

        for ($i = 0; $i < $qty && $attempts < $max_attempts; $i++) {
            $attempts++;
            
            // More robust random string generation
            $random_str = "";
            $charset_len = strlen($charset);
            for ($j = 0; $j < $user_length; $j++) {
                $random_str .= $charset[random_int(0, $charset_len - 1)];
            }
            
            $username = $prefix . $random_str;
            $password = $username; // Use username as password for simple voucher mode

            try {
                // Ensure a unique code before inserting or rely on database exception
                $db->exec(
                    "INSERT INTO vouchers (company_id, code, password, profile_name, validity, price, selling_price, status, assigned_to, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, 'unused', NULL, ?)",
                    [$company_id, $username, $password, $v_profile['name'], $v_profile['validity'], $v_profile['reseller_price'], $v_profile['price'], $_SESSION['username']]
                );

                $generated_users[] = [
                    'username' => $username,
                    'password' => $password,
                    'profile' => $v_profile['name'],
                    'price' => $v_profile['price'],
                    'validity' => $v_profile['validity'],
                    'timelimit' => $v_profile['validity']
                ];
                $consecutive_duplicates = 0; // Reset on success
            } catch (Exception $e) {
                // Handle duplicate entry (Error 1062)
                if (strpos($e->getMessage(), '1062') !== false || strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $i--; // Decrement to retry THIS voucher number with a NEW code
                    $consecutive_duplicates++;
                    // If too many duplicates at current length, increase length for next attempts
                    if ($consecutive_duplicates >= 5) {
                        $user_length++;
                        $consecutive_duplicates = 0;
                    }
                    continue;
                }
                throw $e;
            }
        }

        // Log in purchase history if needed? Usually for assigning to reseller. 
        // For now, these are just generated in "admin's pool".

        $_SESSION['generated_vouchers'] = $generated_users;
        $success = "Successfully generated $qty vouchers!";
    } else {
        $error = "Quantity must be between 1 and 500.";
    }
}

// Fetch Local Profiles for active branch
$selected_branch_id = $_SESSION['selected_branch_id'] ?? null;
$branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";
$v_profiles = $db->fetchAll("SELECT * FROM voucher_profiles WHERE company_id = ? {$branch_sql}", [$company_id]);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    session_write_close(); // Release session lock early for GET page renders
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? $site_name ?? 'NUR LAB ISP') ?> | Vouchers</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css?v=1.6') : '../../assets/css/dashboard.css?v=1.6' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css?v=1.6') : '../../assets/css/style.css?v=1.6' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        .reseller-form-wrap {
            max-width: 700px;
            margin: 20px auto;
        }
        .reseller-form-header {
            background: #0f172a;
            border: 1px solid var(--glass-border);
            border-bottom: none;
            border-radius: 20px 20px 0 0;
            padding: 32px 36px 28px;
            position: relative;
            overflow: hidden;
        }
        .reseller-form-header::before {
            content: '';
            position: absolute;
            top: -40px; right: -40px;
            width: 180px; height: 180px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .reseller-form-header h2 {
            font-size: 22px;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 4px 0;
        }
        .reseller-form-header p {
            font-size: 13px;
            color: rgba(255,255,255,0.75);
            margin: 0;
        }
        .reseller-form-body {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-top: none;
            border-radius: 0 0 20px 20px;
            padding: 36px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-grid .full-width {
            grid-column: 1 / -1;
        }
        .rf-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 20px;
        }
        .rf-group label {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .rf-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .rf-input-wrap .rf-icon {
            position: absolute;
            left: 14px;
            color: var(--primary);
            font-size: 14px;
            pointer-events: none;
        }
        .rf-input-wrap input,
        .rf-input-wrap select {
            width: 100%;
            padding: 12px 16px 12px 40px;
            background: var(--bg-dark) !important;
            border: 1.5px solid rgba(99, 102, 241, 0.15) !important;
            border-radius: 12px !important;
            color: var(--text-main) !important;
            font-size: 14.5px;
            outline: none;
            box-sizing: border-box;
            transition: all 0.25s;
        }
        .rf-input-wrap input:focus,
        .rf-input-wrap select:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3.5px rgba(99, 102, 241, 0.12) !important;
        }
        .btn-submit-rf {
            background: linear-gradient(135deg, var(--primary), #818cf8);
            border: none;
            border-radius: 12px;
            color: white;
            padding: 14px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            flex: 1;
            font-family: 'Inter', sans-serif;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-submit-rf:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.3);
        }
        .btn-cancel-rf {
            background: var(--bg-dark);
            border: 1.5px solid var(--glass-border);
            border-radius: 12px;
            color: var(--text-muted);
            padding: 14px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.25s;
            flex: 1;
            font-family: 'Inter', sans-serif;
        }
        .btn-cancel-rf:hover {
            border-color: #ef4444;
            color: #ef4444;
        }

        /* ── Alerts ── */
        .hs-alert {
            border-radius: 12px;
            padding: 13px 18px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .hs-alert-success { background: rgba(16,185,129,0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.25); }
        .hs-alert-error   { background: rgba(239,68,68,0.1);  color: #ef4444; border: 1px solid rgba(239,68,68,0.25); }

        /* ── Table Wrap ── */
        .hs-table-wrap {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            overflow: hidden;
            margin-top: 15px;
        }
        .hs-table {
            width: 100%;
            border-collapse: collapse;
        }
        .hs-table th {
            padding: 13px 16px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: var(--text-muted);
            background: var(--bg-dark);
            border-bottom: 1px solid var(--glass-border);
            text-align: left;
        }
        .hs-table td {
            padding: 13px 16px;
            font-size: 13.5px;
            border-bottom: 1px solid rgba(255,255,255,0.04);
        }
        .hs-table tr:last-child td { border-bottom: none; }
    </style>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <div class="reseller-form-wrap">
            <div class="reseller-form-header">
                <h2>Voucher Generator</h2>
                <p>Generate batch hotspot vouchers dynamically for local printing.</p>
            </div>
            <div class="reseller-form-body">
                <?php if ($success): ?>
                    <div class="hs-alert hs-alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success) ?></div>

                    <h3 style="font-size:16px; font-weight:700; margin-bottom:12px; display:flex; align-items:center; gap:8px;">
                        <i class="fas fa-ticket-alt" style="color:var(--primary);"></i> Generated Vouchers
                    </h3>
                    
                    <div class="hs-table-wrap">
                        <table class="hs-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Voucher Code</th>
                                    <th>Profile</th>
                                    <th>Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($generated_users as $idx => $u): ?>
                                    <tr>
                                        <td style="color:var(--text-muted); font-size:12px;"><?= $idx + 1 ?></td>
                                        <td style="font-family: monospace; font-weight: 700; letter-spacing: 1px; color: var(--primary);"><?= htmlspecialchars($u['username']) ?></td>
                                        <td><?= htmlspecialchars($u['profile']) ?></td>
                                        <td><?= htmlspecialchars($u['price']) ?> BDT</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="display: flex; gap: 14px; margin-top: 28px;">
                        <button onclick="window.open('print.php', '_blank')" class="btn-submit-rf">
                            <i class="fas fa-print"></i> Print Vouchers
                        </button>
                        <a href="index.php" class="btn-cancel-rf">Generate More</a>
                    </div>

                <?php else: ?>
                    <?php if ($error): ?>
                        <div class="hs-alert hs-alert-error"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <div style="padding: 12px 16px; background: rgba(99,102,241,0.08); border: 1px solid rgba(99,102,241,0.15); border-radius: 12px; margin-bottom: 20px; font-size: 13px; line-height: 1.5; color: var(--text-muted);">
                        <i class="fas fa-info-circle" style="color: var(--primary); margin-right: 6px;"></i>
                        <strong>Note:</strong> Vouchers generated here are for local printing and will remain <strong>unassigned</strong> in your stock. To issue vouchers to resellers, please add a bill from <a href="../resellers/billing.php" style="color: var(--primary); font-weight: 600; text-decoration: underline;">Reseller Billing</a> instead.
                    </div>

                    <form action="index.php" method="POST">
                        <div class="form-grid">
                            <div class="rf-group">
                                <label>Quantity</label>
                                <div class="rf-input-wrap">
                                    <span class="rf-icon"><i class="fas fa-layer-group"></i></span>
                                    <input type="number" name="qty" value="1" min="1" max="500" required>
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Voucher Profile (Product)</label>
                                <div class="rf-input-wrap">
                                    <span class="rf-icon"><i class="fas fa-box"></i></span>
                                    <select name="profile_id" required>
                                        <option value="">-- Select Product --</option>
                                        <?php foreach ($v_profiles as $vp): ?>
                                            <option value="<?= $vp['id'] ?>"><?= htmlspecialchars($vp['name']) ?> (<?= strtoupper($vp['type']) ?> - <?= $vp['price'] ?> BDT)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Character Type</label>
                                <div class="rf-input-wrap">
                                    <span class="rf-icon"><i class="fas fa-font"></i></span>
                                    <select name="char_type">
                                        <option value="mixed">Mixed (Numbers + Letters)</option>
                                        <option value="numbers">Numbers Only</option>
                                        <option value="letters">Letters Only</option>
                                    </select>
                                </div>
                            </div>
                            <div class="rf-group">
                                <label>Voucher Prefix (optional)</label>
                                <div class="rf-input-wrap">
                                    <span class="rf-icon"><i class="fas fa-signature"></i></span>
                                    <input type="text" name="prefix" placeholder="e.g. user-">
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; gap: 14px; margin-top: 28px;">
                            <button type="submit" class="btn-submit-rf">Generate</button>
                            <a href="../dashboard.php" class="btn-cancel-rf">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>