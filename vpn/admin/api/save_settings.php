<?php
// admin/api/save_settings.php
require_once '../../includes/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

$upload_dir = '../../uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Determine redirection target
$redirect_page = 'settings.php';
if (isset($_POST['redirect'])) {
    $redirect_page = $_POST['redirect'];
    unset($_POST['redirect']);
}

// Handle POST settings
foreach ($_POST as $key => $value) {
    $stmt = $db->prepare("INSERT INTO vpn_settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?");
    $stmt->execute([$key, $value, $value]);
}

// Handle File Uploads (e.g. up_logo, site_logo)
foreach ($_FILES as $field => $file) {
    if (!empty($file['name']) && $file['error'] === UPLOAD_ERR_OK) {
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'ico'];
        if (in_array($file_ext, $allowed)) {
            $file_name = $field . '_' . time() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            $db_path = 'uploads/' . $file_name;

            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                // Update database with new file path
                $stmt = $db->prepare("INSERT INTO vpn_settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?");
                $stmt->execute([$field, $db_path, $db_path]);
            }
        }
    }
}

header("Location: " . $redirect_page . (strpos($redirect_page, '?') === false ? '?' : '&') . "success=1");
exit;
?>
