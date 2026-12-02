<?php
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}

$db = Database::getInstance();
$user_id = $_SESSION['user_id'] ?? 0;
$company_id = $_SESSION['company_id'] ?? 0;

$staff = $db->fetchOne("SELECT id FROM staff WHERE user_id = ? AND company_id = ?", [$user_id, $company_id]);
if (!$staff) {
    echo json_encode(['success' => false, 'message' => 'No staff account associated with this user.']);
    exit;
}

$staff_id = $staff['id'];
$date = date('Y-m-d');
$status = $_POST['status'] ?? 'present';
$latitude = $_POST['latitude'] ?? null;
$longitude = $_POST['longitude'] ?? null;

if (!in_array($status, ['present', 'absent', 'leave'])) {
    $status = 'present';
}

try {
    $db->exec("DELETE FROM staff_attendance WHERE staff_id = ? AND date = ?", [$staff_id, $date]);
    
    $db->exec(
        "INSERT INTO staff_attendance (company_id, staff_id, date, status, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?)",
        [$company_id, $staff_id, $date, $status, $latitude, $longitude]
    );
    
    echo json_encode(['success' => true, 'message' => 'Attendance marked successfully!']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}