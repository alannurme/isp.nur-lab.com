<?php
// company/branches/index.php
$company   = $company ?? [];
$site_name = $site_name ?? 'NUR LAB ISP';
$branches  = $branches ?? [];
$success   = $success ?? null;
$error     = $error ?? null;
$current_page = 'branches';

$total_branches = count($branches);
$active_branches = 0;
$total_branch_customers = 0;
foreach ($branches as $b) {
    if (($b['status'] ?? '') === 'active') $active_branches++;
    $total_branch_customers += (int)($b['total_customers'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? $site_name) ?> | Branch Management</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            z-index: 10000;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .modal-card {
            background: var(--card-bg, #0f172a);
            border: 1px solid var(--glass-border, rgba(255,255,255,0.15));
            border-radius: 20px;
            width: 100%;
            max-width: 580px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            animation: slideUp 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .branch-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .branch-badge.active {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.25);
        }

        .branch-badge.inactive {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.25);
        }

        .action-btn {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .action-btn:hover {
            color: #fff;
            background: rgba(99, 102, 241, 0.2);
            border-color: rgba(99, 102, 241, 0.4);
        }
    </style>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>

    <main class="main-content">
        <header>
            <div>
                <h2 style="font-size: 24px; font-weight: 700; margin: 0; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-code-branch" style="color: #6366f1;"></i> Branch Management
                </h2>
                <p style="color: var(--text-muted); font-size: 13px; margin: 4px 0 0 0;">Manage multiple offices, sub-branches, and assign branch-specific assets.</p>
            </div>
            <?php if (file_exists(APPPATH . 'Views/company/includes/header_actions.php')) include APPPATH . 'Views/company/includes/header_actions.php'; ?>
        </header>

        <?php if ($success): ?>
            <div style="padding: 14px 18px; background: rgba(16, 185, 129, 0.12); color: #34d399; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(16, 185, 129, 0.25); display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-check-circle" style="font-size: 16px;"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="padding: 14px 18px; background: rgba(239, 68, 68, 0.12); color: #fca5a5; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(239, 68, 68, 0.25); display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-exclamation-circle" style="font-size: 16px;"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Stats Overview -->
        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); margin-bottom: 30px;">
            <div class="stat-card">
                <div class="label"><i class="fas fa-building" style="color: #818cf8; margin-right: 6px;"></i> Total Branches</div>
                <div class="value"><?= $total_branches ?></div>
            </div>
            <div class="stat-card">
                <div class="label"><i class="fas fa-check-circle" style="color: #34d399; margin-right: 6px;"></i> Active Branches</div>
                <div class="value" style="color: #34d399;"><?= $active_branches ?></div>
            </div>
            <div class="stat-card">
                <div class="label"><i class="fas fa-users" style="color: #fbbf24; margin-right: 6px;"></i> Total Branch Clients</div>
                <div class="value" style="color: #fbbf24;"><?= $total_branch_customers ?></div>
            </div>
        </div>

        <!-- Main Branches Table Container -->
        <section class="table-container" style="background: var(--card-bg, rgba(15, 23, 42, 0.75)); border: 1px solid var(--glass-border); border-radius: 18px; padding: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
                <div style="position: relative; flex: 1; min-width: 260px; max-width: 400px;">
                    <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 13px;"></i>
                    <input type="text" id="branchSearch" placeholder="Search by Branch Name, Code, Phone..." class="input-field" style="padding-left: 38px; width: 100%;">
                </div>

                <button onclick="openBranchModal()" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #ffffff; padding: 10px 20px; font-weight: 600; font-size: 13px; border: none; border-radius: 10px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.35); transition: all 0.25s ease;">
                    <i class="fas fa-plus-circle"></i> Add New Branch
                </button>
            </div>

            <div class="table-scroll">
                <table id="branchesTable">
                    <thead>
                        <tr>
                            <th>Branch Name</th>
                            <th>Code</th>
                            <th>Contact Phone</th>
                            <th>Address</th>
                            <th style="text-align: center;">Assigned Assets</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($branches)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fas fa-code-branch" style="font-size: 40px; opacity: 0.2; margin-bottom: 12px; display: block;"></i>
                                    No branches created yet. Click "Add New Branch" to create your first sub-office.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($branches as $b): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 600; color: var(--text-main); font-size: 14px;"><?= htmlspecialchars($b['name']) ?></div>
                                        <?php if (!empty($b['email'])): ?>
                                            <div style="font-size: 12px; color: var(--text-muted);"><i class="fas fa-envelope" style="font-size: 10px; margin-right: 4px;"></i><?= htmlspecialchars($b['email']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span style="font-family: monospace; background: rgba(99, 102, 241, 0.1); color: #818cf8; padding: 3px 8px; border-radius: 6px; font-size: 12px; font-weight: 600;">
                                            <?= htmlspecialchars($b['code'] ?? 'BR-' . $b['id']) ?>
                                        </span>
                                    </td>
                                    <td style="color: var(--text-muted); font-size: 13px;">
                                        <?= !empty($b['phone']) ? htmlspecialchars($b['phone']) : 'N/A' ?>
                                    </td>
                                    <td style="color: var(--text-muted); font-size: 13px; max-width: 220px; white-space: normal;">
                                        <?= !empty($b['address']) ? htmlspecialchars($b['address']) : 'N/A' ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <div style="display: inline-flex; gap: 12px; font-size: 12px; font-weight: 500;">
                                            <span title="Customers" style="color: #fbbf24;"><i class="fas fa-users" style="margin-right: 4px;"></i><?= $b['total_customers'] ?></span>
                                            <span title="Routers" style="color: #818cf8;"><i class="fas fa-router" style="margin-right: 4px;"></i><?= $b['total_routers'] ?></span>
                                            <span title="OLTs" style="color: #34d399;"><i class="fas fa-server" style="margin-right: 4px;"></i><?= $b['total_olts'] ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="<?= function_exists('base_url') ? base_url('company/branches?action=toggle_status&id=' . $b['id']) : 'index.php?action=toggle_status&id=' . $b['id'] ?>" class="branch-badge <?= strtolower($b['status']) === 'active' ? 'active' : 'inactive' ?>" style="text-decoration: none;" title="Click to toggle status">
                                            <i class="fas <?= strtolower($b['status']) === 'active' ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
                                            <?= ucfirst($b['status']) ?>
                                        </a>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: flex; gap: 6px; justify-content: flex-end;">
                                            <button onclick='editBranch(<?= json_encode($b) ?>)' class="action-btn" title="Edit Branch">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="<?= function_exists('base_url') ? base_url('company/branches?action=delete&id=' . $b['id']) : 'index.php?action=delete&id=' . $b['id'] ?>" class="action-btn" style="color: #ef4444;" title="Delete Branch" onclick="return confirm('Are you sure you want to delete this branch? Assigned assets will revert to unassigned.');">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Modal: Add/Edit Branch -->
        <div id="branchModal" class="modal-overlay">
            <div class="modal-card">
                <div style="padding: 20px 24px; border-bottom: 1px solid var(--glass-border); display: flex; justify-content: space-between; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(99, 102, 241, 0.15); display: flex; align-items: center; justify-content: center; color: #818cf8;">
                            <i class="fas fa-code-branch"></i>
                        </div>
                        <h3 id="modalTitle" style="margin: 0; font-size: 16px; font-weight: 600; color: var(--text-main);">Add New Branch</h3>
                    </div>
                    <button onclick="closeBranchModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 18px;"><i class="fas fa-times"></i></button>
                </div>

                <form action="<?= function_exists('base_url') ? base_url('company/branches') : 'index.php' ?>" method="POST" style="padding: 24px;">
                    <input type="hidden" name="id" id="branch_id_input" value="">

                    <div class="admin-grid" style="margin-bottom: 18px;">
                        <div class="form-group" style="margin: 0;">
                            <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Branch Name *</label>
                            <input type="text" name="name" id="branch_name_input" class="input-field" placeholder="e.g. Uttara Branch" required style="width: 100%;">
                        </div>
                        <div class="form-group" style="margin: 0;">
                            <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Branch Code</label>
                            <input type="text" name="code" id="branch_code_input" class="input-field" placeholder="e.g. BR-UTTARA" style="width: 100%;">
                        </div>
                    </div>

                    <div class="admin-grid" style="margin-bottom: 18px;">
                        <div class="form-group" style="margin: 0;">
                            <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Contact Phone</label>
                            <input type="text" name="phone" id="branch_phone_input" class="input-field" placeholder="e.g. +8801700000000" style="width: 100%;">
                        </div>
                        <div class="form-group" style="margin: 0;">
                            <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Contact Email</label>
                            <input type="email" name="email" id="branch_email_input" class="input-field" placeholder="e.g. uttara@isp.com" style="width: 100%;">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 18px;">
                        <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Office Address</label>
                        <textarea name="address" id="branch_address_input" class="input-field" rows="2" placeholder="e.g. House #12, Road #4, Sector #3, Uttara, Dhaka" style="width: 100%; resize: vertical;"></textarea>
                    </div>

                    <div class="form-group" style="margin-bottom: 24px;">
                        <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500; color: var(--text-muted);">Status</label>
                        <select name="status" id="branch_status_input" class="input-field" style="width: 100%;">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 12px;">
                        <button type="button" onclick="closeBranchModal()" style="background: rgba(255,255,255,0.06); border: 1px solid var(--glass-border); color: var(--text-muted); padding: 10px 20px; border-radius: 10px; cursor: pointer; font-size: 13px; font-weight: 500;">Cancel</button>
                        <button type="submit" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #ffffff; padding: 10px 22px; font-weight: 600; font-size: 13px; border: none; border-radius: 10px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.35);">
                            <i class="fas fa-save"></i> Save Branch
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        function openBranchModal() {
            document.getElementById('modalTitle').textContent = "Add New Branch";
            document.getElementById('branch_id_input').value = "";
            document.getElementById('branch_name_input').value = "";
            document.getElementById('branch_code_input').value = "";
            document.getElementById('branch_phone_input').value = "";
            document.getElementById('branch_email_input').value = "";
            document.getElementById('branch_address_input').value = "";
            document.getElementById('branch_status_input').value = "active";
            document.getElementById('branchModal').style.display = 'flex';
        }

        function editBranch(data) {
            document.getElementById('modalTitle').textContent = "Edit Branch Configuration";
            document.getElementById('branch_id_input').value = data.id || "";
            document.getElementById('branch_name_input').value = data.name || "";
            document.getElementById('branch_code_input').value = data.code || "";
            document.getElementById('branch_phone_input').value = data.phone || "";
            document.getElementById('branch_email_input').value = data.email || "";
            document.getElementById('branch_address_input').value = data.address || "";
            document.getElementById('branch_status_input').value = data.status || "active";
            document.getElementById('branchModal').style.display = 'flex';
        }

        function closeBranchModal() {
            document.getElementById('branchModal').style.display = 'none';
        }

        // Live Table Search Filter
        document.getElementById('branchSearch').addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('#branchesTable tbody tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    </script>
</body>

</html>
