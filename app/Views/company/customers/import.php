<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager' && $_SESSION['role'] !== 'staff')) {
    if (!isset($_SESSION['admin_logged_in'])) {
        header("Location: " . (function_exists('base_url') ? base_url('login') : "../index.php"));
        exit;
    }
}

if (!class_exists('Database')) {
    require_once ROOTPATH . 'includes/db.php';
}
$db = Database::getInstance();
$company_id = $_SESSION['company_id'] ?? 1;
$routers = $db->fetchAll("SELECT id, name, ip_address, status FROM routers WHERE company_id = ? ORDER BY id DESC", [$company_id]);
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$total_customers = $db->fetchOne("SELECT COUNT(*) as cnt FROM users WHERE company_id = ? AND role = 'customer'", [$company_id])['cnt'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'ISP') ?> | Import Customers</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css?v=1.6') : '../../assets/css/dashboard.css?v=1.6' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css?v=1.6') : '../../assets/css/style.css?v=1.6' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        body, input, button, select, textarea, h1, h2, h3, h4, h5, h6, p, span, div, a, label {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        /* ── Page Hero Header ── */
        .hs-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 28px 32px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
        }
        .hs-hero::before {
            content: '';
            position: absolute;
            top: -60px; right: -60px;
            width: 240px; height: 240px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.2) 0%, rgba(0,0,0,0) 70%);
            border-radius: 50%;
        }
        .hs-hero-left h1 {
            font-size: 24px;
            font-weight: 800;
            color: #ffffff;
            margin: 0 0 6px 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .hs-hero-left p {
            font-size: 13.5px;
            color: rgba(255, 255, 255, 0.7);
            margin: 0;
        }
        .hs-hero-badge {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 8px 16px;
            font-size: 12.5px;
            font-weight: 700;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* ── Metric Cards Grid ── */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }
        .metric-card {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            backdrop-filter: blur(16px);
        }
        .metric-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .metric-val {
            font-size: 20px;
            font-weight: 800;
            color: #ffffff;
        }
        .metric-lbl {
            font-size: 12.5px;
            color: #94a3b8;
            margin-top: 2px;
        }

        /* ── Main Form Card ── */
        .dash-card {
            background: rgba(15, 23, 42, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 28px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(16px);
        }
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 18px;
            margin-bottom: 24px;
        }
        .card-header h3 {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 24px;
        }
        .form-label {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            color: #f1f5f9;
            margin-bottom: 10px;
        }
        .form-control {
            width: 100%;
            padding: 13px 18px;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            color: #ffffff;
            font-size: 14px;
            outline: none;
            box-sizing: border-box;
            transition: all 0.2s;
        }
        .form-control:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }
        .form-control option {
            background: #0f172a;
            color: #ffffff;
        }

        /* ── Import Option Cards ── */
        .option-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
        }
        .option-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .option-card:hover {
            border-color: rgba(99, 102, 241, 0.4);
            background: rgba(99, 102, 241, 0.06);
            transform: translateY(-2px);
        }
        .option-card.selected {
            border-color: #6366f1;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.15) 0%, rgba(79, 70, 229, 0.08) 100%);
            box-shadow: 0 4px 20px rgba(99, 102, 241, 0.25);
        }
        .option-card input {
            display: none;
        }
        .option-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .btn-submit {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #ffffff;
            border: none;
            padding: 15px 30px;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            transition: all 0.2s;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }
        .btn-submit:hover {
            opacity: 0.95;
            transform: translateY(-1px);
        }

        .result-box {
            display: none;
            padding: 20px;
            border-radius: 14px;
            margin-top: 24px;
            font-size: 14px;
            animation: fadeIn 0.3s ease-in-out;
        }
        .result-success {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #34d399;
        }
        .result-error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #f87171;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) include $side_file;
    ?>

    <main class="main-content">
        <div style="max-width: 1050px; margin: 0 auto;">

            <!-- Hero Banner Header -->
            <div class="hs-hero">
                <div class="hs-hero-left">
                    <h1><i class="fas fa-file-import" style="color: #6366f1;"></i> MikroTik Customer Import & Sync</h1>
                    <p>Import PPPoE Secrets & Hotspot Users directly from your connected MikroTik Routers into Database.</p>
                </div>
                <div class="hs-hero-badge">
                    <i class="fas fa-microchip" style="color: #10b981;"></i> RouterOS API Sync Enabled
                </div>
            </div>

            <!-- Metrics Overview Cards -->
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-icon" style="background: rgba(99, 102, 241, 0.15); color: #6366f1;">
                        <i class="fas fa-server"></i>
                    </div>
                    <div>
                        <div class="metric-val"><?= count($routers) ?></div>
                        <div class="metric-lbl">Configured Routers</div>
                    </div>
                </div>

                <div class="metric-card">
                    <div class="metric-icon" style="background: rgba(16, 185, 129, 0.15); color: #10b981;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="metric-val"><?= number_format($total_customers) ?></div>
                        <div class="metric-lbl">Existing Database Users</div>
                    </div>
                </div>

                <div class="metric-card">
                    <div class="metric-icon" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b;">
                        <i class="fas fa-network-wired"></i>
                    </div>
                    <div>
                        <div class="metric-val">PPPoE & Hotspot</div>
                        <div class="metric-lbl">Supported Protocols</div>
                    </div>
                </div>

                <div class="metric-card">
                    <div class="metric-icon" style="background: rgba(14, 165, 233, 0.15); color: #0ea5e9;">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div>
                        <div class="metric-val">Auto-Sync</div>
                        <div class="metric-lbl">Duplicate Protection</div>
                    </div>
                </div>
            </div>

            <!-- Import Form Card -->
            <div class="dash-card">
                <div class="card-header">
                    <h3><i class="fas fa-cogs" style="color: #6366f1;"></i> Configure Import Options</h3>
                </div>

                <form id="importForm">
                    <div class="form-group">
                        <label class="form-label" for="router_id"><i class="fas fa-server" style="color: #3b82f6;"></i> Select Target MikroTik Router</label>
                        <select name="router_id" id="router_id" class="form-control" required>
                            <option value="">-- Select Router --</option>
                            <?php foreach ($routers as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?> (<?= htmlspecialchars($r['ip_address']) ?>) - <?= strtoupper($r['status'] ?? 'ENABLED') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-layer-group" style="color: #10b981;"></i> Choose User Import Type</label>
                        <div class="option-grid">
                            <label class="option-card selected" onclick="selectCard(this)">
                                <input type="radio" name="import_type" value="pppoe" checked>
                                <div class="option-icon" style="background: rgba(99, 102, 241, 0.15); color: #6366f1;">
                                    <i class="fas fa-network-wired"></i>
                                </div>
                                <div>
                                    <div style="font-weight: 700; font-size: 14.5px; color: #ffffff;">PPPoE Secrets</div>
                                    <div style="font-size: 12.5px; color: #94a3b8; margin-top: 2px;">Fetch /ppp/secret users & profiles</div>
                                </div>
                            </label>

                            <label class="option-card" onclick="selectCard(this)">
                                <input type="radio" name="import_type" value="hotspot">
                                <div class="option-icon" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b;">
                                    <i class="fas fa-wifi"></i>
                                </div>
                                <div>
                                    <div style="font-weight: 700; font-size: 14.5px; color: #ffffff;">Hotspot Users</div>
                                    <div style="font-size: 12.5px; color: #94a3b8; margin-top: 2px;">Fetch /ip/hotspot/user credentials</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="btnSubmit">
                        <i class="fas fa-cloud-download-alt"></i> Start Import & Sync Users Now
                    </button>
                </form>

                <div id="resultBox" class="result-box"></div>
            </div>

        </div>
    </main>

    <script>
        function selectCard(card) {
            document.querySelectorAll('.option-card').forEach(c => c.classList.remove('selected'));
            card.classList.add('selected');
            card.querySelector('input').checked = true;
        }

        document.getElementById('importForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const btn = document.getElementById('btnSubmit');
            const resultBox = document.getElementById('resultBox');

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connecting to Router & Synchronizing Users...';
            resultBox.style.display = 'none';

            const formData = new FormData(this);
            formData.append('action', 'import_mikrotik');

            const currentSearch = window.location.search;
            const targetUrl = '<?= function_exists('base_url') ? base_url('company/import') : 'import.php' ?>' + currentSearch;

            fetch(targetUrl, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-cloud-download-alt"></i> Start Import & Sync Users Now';
                resultBox.style.display = 'block';

                if (data.status === 'success') {
                    resultBox.className = 'result-box result-success';
                    resultBox.innerHTML = `
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <i class="fas fa-check-circle" style="font-size: 24px;"></i>
                            <div>
                                <strong style="font-size: 16px;">${data.message}</strong>
                                <div style="margin-top: 4px; color: #a7f3d0;">
                                    Newly Imported: <strong>${data.details.imported}</strong> | Updated Existing: <strong>${data.details.updated}</strong> | Total Processed: <strong>${data.details.total}</strong>
                                </div>
                            </div>
                        </div>`;
                } else {
                    resultBox.className = 'result-box result-error';
                    resultBox.innerHTML = `<i class="fas fa-exclamation-triangle"></i> <strong>Error:</strong> ${data.message}`;
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-cloud-download-alt"></i> Start Import & Sync Users Now';
                resultBox.style.display = 'block';
                resultBox.className = 'result-box result-error';
                resultBox.innerHTML = '<i class="fas fa-exclamation-triangle"></i> <strong>Error:</strong> Request failed. Please check network connection.';
            });
        });
    </script>
</body>
</html>