<?php
// admin/api/run_cron.php
require_once __DIR__ . '/../../includes/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

header('Content-Type: application/json');

try {
    // Capture the output of the cron script using output buffering
    ob_start();
    
    // Include the main cron check script
    include __DIR__ . '/../../api/cron_check_expiry.php';
    
    $output = ob_get_clean();
    
    // Split output into an array of clean lines
    $lines = explode("\n", trim($output));
    $clean_lines = [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed !== '') {
            $clean_lines[] = $trimmed;
        }
    }
    
    // Fetch updated stats to return to UI immediately
    $settings_stmt = $db->query("SELECT * FROM vpn_settings WHERE `key` IN ('cron_last_run', 'cron_last_processed', 'cron_last_status')");
    $stats = [];
    if ($settings_stmt) {
        while($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
            $stats[$row['key']] = $row['value'];
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Cron job executed successfully',
        'logs' => $clean_lines,
        'stats' => [
            'last_run' => $stats['cron_last_run'] ?? date('Y-m-d H:i:s'),
            'last_processed' => (int)($stats['cron_last_processed'] ?? 0),
            'last_status' => $stats['cron_last_status'] ?? 'success'
        ]
    ]);
} catch (Exception $e) {
    if (ob_get_length()) {
        ob_end_clean();
    }
    echo json_encode([
        'success' => false,
        'message' => 'Execution failed: ' . $e->getMessage(),
        'logs' => ['Error: ' . $e->getMessage()]
    ]);
}
?>
