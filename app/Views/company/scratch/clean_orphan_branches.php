<?php
// Script to cleanup extra default Demo ISP branch that doesn't have a matching router
if (!class_exists('Database')) {
    $db_file = __DIR__ . '/../../../../includes/db.php';
    if (file_exists($db_file)) {
        require_once $db_file;
    }
}

$db = Database::getInstance();

echo "Cleaning up extra branches without matching routers...\n";

// Fetch all branches
$branches = $db->fetchAll("SELECT * FROM branches");

foreach ($branches as $b) {
    $branch_id = $b['id'];
    $company_id = $b['company_id'];

    // Check if any router is using this branch_id
    $router = $db->fetchOne("SELECT id FROM routers WHERE branch_id = ? AND company_id = ?", [$branch_id, $company_id]);

    if (!$router) {
        // If there's at least 1 router in this company, re-link records from orphan branch to active router's branch or delete orphan branch
        $active_router = $db->fetchOne("SELECT id, branch_id FROM routers WHERE company_id = ? AND branch_id IS NOT NULL LIMIT 1", [$company_id]);
        
        if ($active_router && $active_router['branch_id']) {
            $target_branch_id = $active_router['branch_id'];
            $db->exec("UPDATE users SET branch_id = ? WHERE branch_id = ?", [$target_branch_id, $branch_id]);
            $db->exec("UPDATE olts SET branch_id = ? WHERE branch_id = ?", [$target_branch_id, $branch_id]);
            $db->exec("UPDATE staff SET branch_id = ? WHERE branch_id = ?", [$target_branch_id, $branch_id]);
            $db->exec("DELETE FROM branches WHERE id = ?", [$branch_id]);
            echo "Deleted orphan branch ID {$branch_id} ('{$b['name']}') and re-linked records to Branch ID {$target_branch_id}.\n";
        }
    }
}

echo "Cleanup complete!\n";
