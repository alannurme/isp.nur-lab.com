<?php
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['company_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!class_exists('Database')) {
    if (file_exists(ROOTPATH . 'includes/db.php')) {
        require_once ROOTPATH . 'includes/db.php';
    }
}

$db = Database::getInstance();
$company_id = $_SESSION['company_id'];

$company = $db->fetchOne("SELECT panel_bg_color FROM companies WHERE id = ?", [$company_id]);
if (!$company) {
    echo json_encode(['success' => false, 'error' => 'Company not found']);
    exit;
}

$current_bg = $company['panel_bg_color'] ?? '#0f172a';
$is_light = in_array($current_bg, ['#f8fafc', '#fafafa', '#ffffff']);

if ($is_light) {
    $db->exec("UPDATE companies SET 
        panel_primary_color = '#6366f1',
        panel_text_color = '#f8fafc',
        panel_sidebar_bg = '#0f172a',
        panel_sidebar_text_color = '#94a3b8',
        panel_bg_color = '#0f172a',
        panel_card_bg = '#171f2d',
        panel_text_muted = '#cbd5e1',
        panel_accent_color = '#10b981'
    WHERE id = ?", [$company_id]);
} else {
    $db->exec("UPDATE companies SET 
        panel_primary_color = '#6366f1',
        panel_text_color = '#0f172a',
        panel_sidebar_bg = '#0f172a',
        panel_sidebar_text_color = '#94a3b8',
        panel_bg_color = '#f8fafc',
        panel_card_bg = '#ffffff',
        panel_text_muted = '#64748b',
        panel_accent_color = '#10b981'
    WHERE id = ?", [$company_id]);
}

echo json_encode(['success' => true]);