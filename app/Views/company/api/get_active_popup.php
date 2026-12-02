<?php
// app/Views/company/api/get_active_popup.php — Return active popup notifications for hotspot/portal
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$db = \Config\Database::connect();

// Ensure system_popups table exists
$db->query("CREATE TABLE IF NOT EXISTS system_popups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    link_url VARCHAR(255) NULL,
    target_company TINYINT(1) DEFAULT 1,
    target_reseller TINYINT(1) DEFAULT 1,
    target_customer TINYINT(1) DEFAULT 1,
    target_hotspot TINYINT(1) DEFAULT 1,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$popups = $db->query("SELECT id, title, image_path, link_url FROM system_popups WHERE target_hotspot = 1 AND status = 'active' ORDER BY id DESC")->getResultArray();

$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . ($_SERVER['HTTP_HOST'] ?? 'localhost');

$formatted_popups = [];
foreach ($popups as $p) {
    $img_path = ltrim($p['image_path'], '/');
    $formatted_popups[] = [
        'id' => $p['id'],
        'title' => $p['title'],
        'image_path' => $img_path,
        'image_url' => $base_url . '/' . $img_path,
        'link_url' => $p['link_url'] ?? ''
    ];
}

echo json_encode([
    'status' => 'success',
    'popups' => $formatted_popups
]);
exit;
