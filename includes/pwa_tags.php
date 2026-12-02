<?php
// Dynamic PWA Header tags for Admin, Company, Reseller, Customer
$pwa_req_uri = $_SERVER['REQUEST_URI'] ?? '';
$pwa_rel = '';
$pwa_type = 'admin';

if (strpos($pwa_req_uri, '/company/') !== false) {
    $pwa_rel = '../';
    $pwa_type = 'company';
} elseif (strpos($pwa_req_uri, '/reseller/') !== false) {
    $pwa_rel = '../';
    $pwa_type = 'reseller';
} elseif (strpos($pwa_req_uri, '/customer/') !== false) {
    $pwa_rel = '../';
    $pwa_type = 'customer';
} elseif (strpos($pwa_req_uri, '/admin/') !== false) {
    $pwa_rel = '../';
    $pwa_type = 'admin';
}

// Calculate base path
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
$base_path = str_replace(['/company', '/reseller', '/customer', '/admin'], '', dirname($script_name));
$base_path = rtrim(str_replace('\\', '/', $base_path), '/');

// Build dynamic manifest URL with company_id
$comp_id = 0;
if (session_status() === PHP_SESSION_ACTIVE) {
    if (isset($_SESSION['company_id']) && (int)$_SESSION['company_id'] > 0) {
        $comp_id = (int)$_SESSION['company_id'];
    }
}
if ($comp_id <= 0 && isset($company_id) && (int)$company_id > 0) {
    $comp_id = (int)$company_id;
}
if ($comp_id <= 0 && isset($company['id']) && (int)$company['id'] > 0) {
    $comp_id = (int)$company['id'];
}

$full_manifest_url = $pwa_rel . 'manifest.php?type=' . $pwa_type . '&id=' . $comp_id . '&v=2.3';
$pwa_js_url = $pwa_rel . 'assets/js/pwa.js?v=2.3';
$instant_nav_js_url = $pwa_rel . 'assets/js/instant_nav.js?v=1.0';
?>
<script>
    window.PWA_BASE_PATH = '<?= $base_path ?>';
    window.PWA_TYPE = '<?= $pwa_type ?>';
    window.PWA_COMPANY_ID = '<?= $comp_id ?>';
</script>
<link rel="manifest" href="<?= $full_manifest_url ?>">
<meta name="theme-color" content="<?= $pwa_type === 'company' ? '#10b981' : ($pwa_type === 'reseller' ? '#8b5cf6' : ($pwa_type === 'customer' ? '#3b82f6' : '#6366f1')) ?>">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($company['company_name'] ?? 'NUR LAB ISP') ?>">
<script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.getRegistrations().then(function(registrations) {
            for (let registration of registrations) {
                registration.unregister();
            }
        });
    }
</script>
<script src="<?= $pwa_js_url ?>" defer></script>
<script src="<?= $instant_nav_js_url ?>" defer></script>