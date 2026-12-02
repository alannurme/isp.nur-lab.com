<?php
if (!class_exists('Database')) {
    $db_file = __DIR__ . '/../../../../includes/db.php';
    if (file_exists($db_file)) {
        require_once $db_file;
    }
}

$db = Database::getInstance();
$company_id = 1;

$name = "Dhanmondi Branch";
$ip = "192.168.88.1";
$user = "admin";
$pass = "password123";
$port = 8728;
$status = "enabled";
$branch_code = "BR-DHAKA-02";
$branch_phone = "+8801811223344";
$branch_email = "dhanmondi@isp.com";
$branch_address = "House 12, Road 5, Dhanmondi, Dhaka";

// 1. Insert Router
$db->exec("INSERT INTO routers (company_id, name, ip_address, username, password, port, status) VALUES (?, ?, ?, ?, ?, ?, ?)", [
    $company_id, $name, $ip, $user, $pass, $port, $status
]);
$new_router_id = $db->lastInsertId();

// 2. Insert Branch 1:1
$db->exec("INSERT INTO branches (company_id, name, code, phone, email, address, status) VALUES (?, ?, ?, ?, ?, ?, 'active')", [
    $company_id, $name, $branch_code, $branch_phone, $branch_email, $branch_address
]);
$branch_id = $db->lastInsertId();

// 3. Link Router to Branch
$db->exec("UPDATE routers SET branch_id = ? WHERE id = ?", [$branch_id, $new_router_id]);

echo "Successfully added Router ID {$new_router_id} with Branch ID {$branch_id} ({$name})!\n";
