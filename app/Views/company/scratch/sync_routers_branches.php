<?php
// One-time migration script to sync Routers as Branches 1:1
if (!class_exists('Database')) {
    $db_file = __DIR__ . '/../../../../includes/db.php';
    if (file_exists($db_file)) {
        require_once $db_file;
    }
}

$db = Database::getInstance();

echo "Starting Router <-> Branch 1:1 merge synchronization...\n";

// Fetch all companies
$companies = $db->fetchAll("SELECT id, company_name FROM companies");

foreach ($companies as $c) {
    $company_id = $c['id'];
    echo "Processing Company ID {$company_id} ({$c['company_name']})...\n";

    // 1. Fetch routers for this company
    $routers = $db->fetchAll("SELECT * FROM routers WHERE company_id = ?", [$company_id]);

    foreach ($routers as $r) {
        $router_id = $r['id'];
        $router_name = trim($r['name']);
        $router_ip = $r['ip_address'] ?? '';

        // Check if branch already exists for this router or name
        $existing_branch = null;
        if (!empty($r['branch_id'])) {
            $existing_branch = $db->fetchOne("SELECT id FROM branches WHERE id = ? AND company_id = ?", [$r['branch_id'], $company_id]);
        }
        if (!$existing_branch) {
            $existing_branch = $db->fetchOne("SELECT id FROM branches WHERE name = ? AND company_id = ?", [$router_name, $company_id]);
        }

        if (!$existing_branch) {
            // Create a branch corresponding 1:1 to this router
            $code = 'RTR-' . $router_id;
            $db->exec("INSERT INTO branches (company_id, name, code, address, status) VALUES (?, ?, ?, ?, 'active')", [
                $company_id,
                $router_name,
                $code,
                "Router IP: " . $router_ip
            ]);
            $branch_id = $db->lastInsertId();
            echo "  Created Branch '{$router_name}' (ID: {$branch_id}) for Router ID {$router_id}.\n";
        } else {
            $branch_id = $existing_branch['id'];
        }

        // Link router to branch_id
        $db->exec("UPDATE routers SET branch_id = ? WHERE id = ?", [$branch_id, $router_id]);

        // Auto-assign existing users/customers on this router to this branch
        $db->exec("UPDATE users SET branch_id = ? WHERE company_id = ? AND router_id = ? AND (branch_id IS NULL OR branch_id = 0)", [
            $branch_id, $company_id, $router_id
        ]);
    }
}

echo "Synchronization complete!\n";
