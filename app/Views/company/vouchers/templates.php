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

$db = Database::getInstance();

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);

$success = '';
$error = '';

// Handle Saving
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_template'])) {
    $template_content = $_POST['template_content'];

    // Check if template exists
    $existing = $db->fetchOne("SELECT id FROM voucher_templates WHERE company_id = ?", [$company_id]);

    if ($existing) {
        $db->exec("UPDATE voucher_templates SET template_content = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?", [$template_content, $existing['id']]);
    } else {
        $db->exec("INSERT INTO voucher_templates (company_id, template_content) VALUES (?, ?)", [$company_id, $template_content]);
    }
    $success = "Template saved successfully!";
}

// Fetch Current Template
$template = $db->fetchOne("SELECT * FROM voucher_templates WHERE company_id = ?", [$company_id]);
$template_content = $template ? $template['template_content'] : "";

// Default Example if empty (User's requested snippet)
if (empty($template_content)) {
    $template_content = '<?php
$price_num = (float)$getprice;
$bg = "";
if ($price_num == 18 || $price_num == 20) {
    $bg = "../../assets/uploads/documents/company_3/img_1767096404_8179.png";
} elseif ($price_num == 0) {
    $bg = "../../assets/uploads/documents/company_3/img_1767096398_4974.png";
} elseif ($price_num == 47) {
    $bg = "../../assets/uploads/documents/company_3/img_1767096410_2546.png";
} elseif ($price_num == 70) {
    $bg = "../../assets/uploads/documents/company_3/img_1767096423_4634.png";
} elseif ($price_num == 100) {
    $bg = "../../assets/uploads/documents/company_3/img_1767096431_5154.png";
} elseif ($price_num == 145) {
    $bg = "../../assets/uploads/documents/company_3/img_1767096442_2775.png";
} elseif ($price_num == 195) {
    $bg = "../../assets/uploads/documents/company_3/img_1767096450_4462.png";
} elseif ($price_num == 500) {
    $bg = "../../assets/uploads/documents/company_3/img_1767096462_1777.png";
}

// 2x18 Layout: 95mm x 15mm
$net = "width: 95mm; height: 15mm; position: relative; overflow: hidden; display: block; margin: 0 auto;";
if ($bg) {
    $net .= " background: url(\'$bg\') no-repeat; background-size: contain; border: none;";
} else {
    $net .= " border: 1px solid #ccc; padding: 2px; height: 15mm;";
}
?>

<div style="margin-bottom: 0px;">
    <div class="voucher" style="<?php echo $net ?>">
        <!-- Code area: Adjusted for 15mm height -->
        <div style="position: absolute; left: 2mm; top: 5.5mm; width: 23mm; text-align: center;">
            <div style="font-weight:bold; font-size:14px; color:#000; font-family: Arial, sans-serif; letter-spacing: -0.5px;">
                <?php echo $username; ?>
            </div>
            <?php if ($v_opsi != "up") { ?>
                <div style="font-size:7px; color:#333; margin-top: -3px;">P:<?php echo $password; ?></div>
            <?php } ?>
        </div>
    </div>
</div>';
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    session_write_close(); // Release session lock early for GET page renders
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name']) ?> | Voucher Template</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css?v=1.6') : '../../assets/css/dashboard.css?v=1.6' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css?v=1.6') : '../../assets/css/style.css?v=1.6' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <style>
        .editor-container {
            background: var(--bg-elevated);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 24px;
            margin-bottom: 24px;
        }

        .code-textarea {
            width: 100%;
            height: 500px;
            background: #1e1e1e;
            color: #d4d4d4;
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #333;
            font-size: 14px;
            line-height: 1.5;
            resize: vertical;
        }

        .instructions {
            background: rgba(99, 102, 241, 0.1);
            border-left: 4px solid var(--accent-primary);
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 0 8px 8px 0;
        }

        .instructions ul {
            margin: 10px 0 0 20px;
            font-size: 13px;
            color: var(--text-muted);
        }
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
</head>

<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>

    <main class="main-content">
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700;">Voucher Template Editor</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Customize the appearance of your printed vouchers.
                </p>
            </div>
        </header>

        <?php if ($success): ?>
            <div
                style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <div class="editor-container">
            <div class="instructions">
                <strong><i class="fas fa-info-circle"></i> Supported Variables:</strong>
                <ul>
                    <li><code>$username</code>: Voucher username</li>
                    <li><code>$password</code>: Voucher password</li>
                    <li><code>$profile</code>: Hotspot profile name</li>
                    <li><code>$price</code>: Voucher price</li>
                    <li><code>$validity</code>: Profile validity</li>
                    <li><code>$timelimit</code>: Time limit (e.g. 1h, 1d)</li>
                </ul>
            </div>

            <form action="templates.php" method="POST">
                <textarea name="template_content" class="code-textarea"
                    spellcheck="false"><?= htmlspecialchars($template_content) ?></textarea>

                <div style="margin-top: 20px; display: flex; gap: 12px;">
                    <button type="submit" name="save_template" class="login-btn" style="width: auto; padding: 0 30px;">
                        <i class="fas fa-save" style="margin-right: 8px;"></i> Save Template
                    </button>
                    <a href="index.php" class="login-btn"
                        style="background: transparent; border: 1px solid var(--glass-border); text-align: center; text-decoration: none; width: auto; padding: 0 20px; display: flex; align-items: center; justify-content: center;">
                        Back to Generator
                    </a>
                </div>
            </form>
        </div>
    </main>
</body>

</html>