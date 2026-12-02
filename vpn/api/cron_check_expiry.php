<?php
// vpn/api/cron_check_expiry.php
// Bridge endpoint for VPN expiry check (invoked via Web, CLI crontab, or Admin UI)

if (!defined('CRON_ACCESS')) define('CRON_ACCESS', true);

// Run the unified VPN expiry check script
require_once __DIR__ . '/../../cron/vpn_expiry_check.php';

