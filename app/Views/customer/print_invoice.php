<?php
// customer/print_invoice.php — 1:1 Migrated to CodeIgniter 4
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION["user_logged_in"]) || $_SESSION["role"] != "customer") {
    $redirect_login = function_exists('base_url') ? base_url('login') : '../index.php';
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

$db = Database::getInstance();
$user_id = $_SESSION["user_id"];
$company_id = $_SESSION["company_id"];
$user = $_SESSION["username"];

$sale_id = $_GET['id'] ?? 0;

// Fetch transaction detail
$sale = $db->fetchOne("SELECT * FROM sales WHERE id = ? AND customer = ? AND company_id = ?", [$sale_id, $user, $company_id]);

if (!$sale) {
    echo "<h3>Invoice not found or unauthorized access.</h3>";
    exit;
}

// Fetch customer user details
$customer_user = $db->fetchOne("SELECT * FROM users WHERE id = ? AND company_id = ?", [$user_id, $company_id]);

// Fetch company details
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$site_name = $company['company_name'] ?? 'NUR LAB ISP';
$logo_path = !empty($company['logo']) ? (preg_match('/^https?:\/\//i', $company['logo']) ? $company['logo'] : (function_exists('base_url') ? base_url($company['logo']) : '../' . $company['logo'])) : (function_exists('base_url') ? base_url('assets/img/logo.png') : '../assets/img/logo.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #INV-<?= $sale['id'] ?></title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333;
            margin: 0;
            padding: 40px;
            background-color: #fff;
        }
        .invoice-box {
            max-width: 800px;
            margin: auto;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            padding: 30px;
            border-radius: 8px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #f3f4f6;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .company-logo {
            max-height: 50px;
        }
        .invoice-title {
            font-size: 28px;
            font-weight: 700;
            color: #6366f1;
        }
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 40px;
        }
        .details-block h4 {
            margin: 0 0 8px 0;
            color: #4b5563;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .details-block p {
            margin: 0;
            font-size: 15px;
            line-height: 1.5;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 40px;
        }
        .table th {
            background-color: #f9fafb;
            border-bottom: 2px solid #e5e7eb;
            color: #374151;
            font-weight: 600;
            text-align: left;
            padding: 12px;
            font-size: 14px;
        }
        .table td {
            border-bottom: 1px solid #e5e7eb;
            padding: 12px;
            font-size: 15px;
        }
        .total-section {
            display: flex;
            justify-content: flex-end;
            font-size: 18px;
            font-weight: 700;
            color: #111827;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 12px;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 20px;
        }
        .btn-print {
            background-color: #6366f1;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 20px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        @media print {
            .btn-print {
                display: none;
            }
            body {
                padding: 0;
            }
            .invoice-box {
                border: none;
                box-shadow: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <div style="max-width: 800px; margin: auto; text-align: right;">
        <button class="btn-print" onclick="window.print()">Print Invoice</button>
    </div>

    <div class="invoice-box">
        <div class="header">
            <div>
                <?php if (!empty($company['logo'])): ?>
                    <img src="<?= htmlspecialchars($logo_path) ?>" class="company-logo" alt="Logo">
                <?php else: ?>
                    <h2 style="margin: 0;"><?= htmlspecialchars($site_name) ?></h2>
                <?php endif; ?>
            </div>
            <div class="invoice-title">INVOICE</div>
        </div>

        <div class="details-grid">
            <div class="details-block">
                <h4>Invoiced To:</h4>
                <p><strong>Name:</strong> <?= htmlspecialchars(!empty($customer_user['fullname']) ? $customer_user['fullname'] : $user) ?></p>
                <p><strong>Username:</strong> <?= htmlspecialchars($user) ?></p>
                <?php if (!empty($customer_user['phone'])): ?>
                    <p><strong>Phone:</strong> <?= htmlspecialchars($customer_user['phone']) ?></p>
                <?php endif; ?>
                <p><strong>Client ID:</strong> #<?= htmlspecialchars($user_id) ?></p>
            </div>
            <div class="details-block" style="text-align: right;">
                <h4>Invoice Details:</h4>
                <p><strong>Invoice No:</strong> #INV-<?= $sale['id'] ?></p>
                <p><strong>Date:</strong> <?= date("d M Y H:i A", strtotime($sale['date'])) ?></p>
            </div>
        </div>

        <table class="table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Price</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>ISP Package Subscription Renewal (Profile: <?= htmlspecialchars($sale['profile']) ?>)</td>
                    <td>BDT <?= number_format($sale['price'], 2) ?></td>
                </tr>
            </tbody>
        </table>

        <div class="total-section">
            Total Paid: BDT <?= number_format($sale['price'], 2) ?>
        </div>

        <div class="footer">
            Thank you for choosing <?= htmlspecialchars($site_name) ?>!<br>
            For any queries, please log in to your dashboard and open a Support Ticket.
        </div>
    </div>

</body>
</html>
