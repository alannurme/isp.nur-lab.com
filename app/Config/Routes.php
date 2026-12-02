<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Authentication Routes
$routes->get('/login', 'Auth::login');
$routes->post('/login', 'Auth::processLogin');
$routes->get('/register', 'Auth::register');
$routes->post('/register', 'Auth::processRegister');
$routes->post('/send-register-otp', 'Auth::sendRegisterOtp');
$routes->post('/verify-register-otp', 'Auth::verifyRegisterOtp');
$routes->get('/forgot-password', 'Auth::forgotPassword');
$routes->post('/forgot-password', 'Auth::processForgotPassword');
$routes->get('/reset-password', 'Auth::resetPassword');
$routes->post('/reset-password', 'Auth::processResetPassword');
$routes->get('/expired', 'Auth::expired');
$routes->get('/logout', 'Auth::logout');

// Legacy & Public Convenience Routes
$routes->get('login.php', 'Auth::login');
$routes->get('register.php', 'Auth::register');
$routes->post('register.php', 'Auth::processRegister');
$routes->addRedirect('forgot_password.php', 'forgot-password');
$routes->addRedirect('reset_password.php', 'reset-password');
$routes->addRedirect('expired.php', 'expired');
$routes->addRedirect('admin/live-chat', 'admin/whatsapp');
$routes->addRedirect('admin/live_chat', 'admin/whatsapp');
$routes->addRedirect('admin/frontend.php', 'admin/cms/landing');
$routes->match(['get', 'post'], 'companies', 'Admin\Companies::index');
$routes->match(['get', 'post'], 'companies.php', 'Admin\Companies::index');
$routes->match(['get', 'post'], 'admin/companies', 'Admin\Companies::index');
$routes->match(['get', 'post'], 'admin/companies.php', 'Admin\Companies::index');
$routes->match(['get', 'post'], 'App/Controllers/Admin/Companies/index', 'Admin\Companies::index');

// Public Help & Services Routes
$routes->match(['get', 'post'], 'help.php', 'Admin\Tutorials::index');
$routes->match(['get', 'post'], 'help', 'Admin\Tutorials::index');
$routes->match(['get', 'post'], 'services.php', 'Company\BuyServices::index');
$routes->match(['get', 'post'], 'services', 'Company\BuyServices::index');
$routes->match(['get', 'post'], 'service_order_process.php', 'Company\AutomatedPaymentProcess::index');
$routes->match(['get', 'post'], 'service_order_process', 'Company\AutomatedPaymentProcess::index');
$routes->match(['get', 'post'], 'recharge_process.php', 'Company\Recharge::process');
$routes->match(['get', 'post'], 'recharge_process', 'Company\Recharge::process');
$routes->match(['get', 'post'], 'api/toggle_mac_lock.php', 'Company\Api::handle/toggle_mac_lock.php');
$routes->match(['get', 'post'], 'api/toggle_mac_lock', 'Company\Api::handle/toggle_mac_lock.php');
$routes->match(['get', 'post'], 'api/(:segment)', 'Company\Api::handle/$1');

// Gateway Callbacks
$routes->match(['get', 'post'], 'gateways/bkash_callback.php', 'Gateways\Bkash::callback');
$routes->match(['get', 'post'], 'gateways/bkash_callback', 'Gateways\Bkash::callback');
$routes->match(['get', 'post'], 'gateways/eps_callback.php', 'Gateways\Eps::callback');
$routes->match(['get', 'post'], 'gateways/eps_callback', 'Gateways\Eps::callback');
$routes->match(['get', 'post'], 'gateways/uddoktapay_callback.php', 'Gateways\Uddoktapay::callback');
$routes->match(['get', 'post'], 'gateways/uddoktapay_callback', 'Gateways\Uddoktapay::callback');
$routes->match(['get', 'post'], 'gateways/piprapay/callback', 'Gateways\Piprapay::callback');
$routes->match(['get', 'post'], 'gateways/piprapay_callback.php', 'Gateways\Piprapay::callback');
$routes->match(['get', 'post'], 'gateways/piprapay_callback', 'Gateways\Piprapay::callback');
$routes->match(['get', 'post'], 'admin/vpn/api/manage_router.php', 'Admin\VpnRouters::manage');
$routes->match(['get', 'post'], 'admin/vpn/api/manage_router', 'Admin\VpnRouters::manage');
$routes->match(['get', 'post'], 'vpn/api/manage_router.php', 'Admin\VpnRouters::manage');
$routes->match(['get', 'post'], 'vpn/api/manage_router', 'Admin\VpnRouters::manage');
$routes->match(['get', 'post'], 'admin/vpn/api/setup_server.php', 'Admin\VpnRouters::setupServer');
$routes->match(['get', 'post'], 'admin/vpn/api/setup_server', 'Admin\VpnRouters::setupServer');
$routes->match(['get', 'post'], 'vpn/api/setup_server.php', 'Admin\VpnRouters::setupServer');
$routes->match(['get', 'post'], 'vpn/api/setup_server', 'Admin\VpnRouters::setupServer');
$routes->match(['get', 'post'], 'admin/vpn/api/add_package.php', 'Admin\VpnPackages::addPackage');
$routes->match(['get', 'post'], 'admin/vpn/api/add_package', 'Admin\VpnPackages::addPackage');
$routes->match(['get', 'post'], 'vpn/api/add_package.php', 'Admin\VpnPackages::addPackage');
$routes->match(['get', 'post'], 'vpn/api/add_package', 'Admin\VpnPackages::addPackage');
$routes->match(['get', 'post'], 'admin/vpn/api/edit_package.php', 'Admin\VpnPackages::editPackage');
$routes->match(['get', 'post'], 'admin/vpn/api/edit_package', 'Admin\VpnPackages::editPackage');
$routes->match(['get', 'post'], 'vpn/api/edit_package.php', 'Admin\VpnPackages::editPackage');
$routes->match(['get', 'post'], 'vpn/api/edit_package', 'Admin\VpnPackages::editPackage');
$routes->match(['get', 'post'], 'admin/vpn/api/delete_package.php', 'Admin\VpnPackages::deletePackage');
$routes->match(['get', 'post'], 'admin/vpn/api/delete_package', 'Admin\VpnPackages::deletePackage');
$routes->match(['get', 'post'], 'vpn/api/delete_package.php', 'Admin\VpnPackages::deletePackage');
$routes->match(['get', 'post'], 'vpn/api/delete_package', 'Admin\VpnPackages::deletePackage');
$routes->match(['get', 'post'], 'admin/vpn/vpn_test_router.php', 'Admin\VpnRouters::testRouter');
$routes->match(['get', 'post'], 'admin/vpn/vpn_test_router', 'Admin\VpnRouters::testRouter');
$routes->match(['get', 'post'], 'vpn/api/cron_check_expiry.php', 'Admin\VpnCron::checkExpiry');
$routes->match(['get', 'post'], 'vpn/api/cron_check_expiry', 'Admin\VpnCron::checkExpiry');
$routes->match(['get', 'post'], 'vpn/api/manage_vpn.php', function() {
    require ROOTPATH . 'vpn/api/manage_vpn.php';
    exit;
});
$routes->match(['get', 'post'], 'vpn/api/manage_vpn', function() {
    require ROOTPATH . 'vpn/api/manage_vpn.php';
    exit;
});
$routes->match(['get', 'post'], 'vpn/api/manage_customer.php', function() {
    require ROOTPATH . 'vpn/api/manage_customer.php';
    exit;
});
$routes->match(['get', 'post'], 'vpn/api/manage_customer', function() {
    require ROOTPATH . 'vpn/api/manage_customer.php';
    exit;
});
$routes->match(['get', 'post'], 'company/vpn_delete_vpn.php', 'Company\VpnMyVpns::delete');
$routes->match(['get', 'post'], 'company/vpn_delete_vpn', 'Company\VpnMyVpns::delete');
$routes->match(['get', 'post'], 'company/vpn/delete', 'Company\VpnMyVpns::delete');
$routes->match(['get', 'post'], 'company/vpn/api/script', 'Company\VpnMyVpns::script');
$routes->match(['get', 'post'], 'company/vpn/api/script.php', 'Company\VpnMyVpns::script');
$routes->match(['get', 'post'], 'vpn/admin/api/adjust_balance.php', 'Admin\VpnAdminApi::adjustBalance');
$routes->match(['get', 'post'], 'vpn/admin/api/adjust_balance', 'Admin\VpnAdminApi::adjustBalance');
$routes->match(['get', 'post'], 'vpn/admin/api/run_cron.php', 'Admin\VpnAdminApi::runCron');
$routes->match(['get', 'post'], 'vpn/admin/api/run_cron', 'Admin\VpnAdminApi::runCron');
$routes->match(['get', 'post'], 'vpn/admin/api/save_settings.php', 'Admin\VpnAdminApi::saveSettings');
$routes->match(['get', 'post'], 'vpn/admin/api/save_settings', 'Admin\VpnAdminApi::saveSettings');

// Direct VPN Admin Routes
$routes->group('vpn/admin', function ($routes) {
    $routes->match(['get', 'post'], 'customers.php', 'Admin\VpnCustomers::index');
    $routes->match(['get', 'post'], 'customers', 'Admin\VpnCustomers::index');
    $routes->match(['get', 'post'], 'vpn_customers.php', 'Admin\VpnCustomers::index');
    $routes->match(['get', 'post'], 'index.php', 'Admin\VpnDashboard::index');
    $routes->match(['get', 'post'], 'dashboard.php', 'Admin\VpnDashboard::index');
    $routes->match(['get', 'post'], 'dashboard', 'Admin\VpnDashboard::index');
    $routes->match(['get', 'post'], 'edit_customer.php', 'Admin\VpnEditCustomer::index');
    $routes->match(['get', 'post'], 'vpn_edit_customer.php', 'Admin\VpnEditCustomer::index');
    $routes->match(['get', 'post'], 'vpn-edit-customer', 'Admin\VpnEditCustomer::index');
    $routes->match(['get', 'post'], 'customers/edit', 'Admin\VpnEditCustomer::index');
    $routes->match(['get', 'post'], 'manage_balance.php', 'Admin\VpnManageBalance::index');
    $routes->match(['get', 'post'], 'vpn_manage_balance.php', 'Admin\VpnManageBalance::index');
    $routes->match(['get', 'post'], 'vpn-manage-balance', 'Admin\VpnManageBalance::index');
    $routes->match(['get', 'post'], 'customers/balance', 'Admin\VpnManageBalance::index');
    $routes->match(['get', 'post'], 'active_sessions.php', 'Admin\VpnActiveSessions::index');
    $routes->match(['get', 'post'], 'active-sessions', 'Admin\VpnActiveSessions::index');
    $routes->match(['get', 'post'], 'get-active-sessions', 'Admin\VpnActiveSessions::getActiveSessions');
    $routes->post('kick-session', 'Admin\VpnActiveSessions::kickSession');
    $routes->match(['get', 'post'], 'income.php', 'Admin\VpnIncome::index');
    $routes->match(['get', 'post'], 'earnings.php', 'Admin\VpnIncome::index');
    $routes->match(['get', 'post'], 'income', 'Admin\VpnIncome::index');
    $routes->match(['get', 'post'], 'tunnels.php', 'Admin\VpnTunnels::index');
    $routes->match(['get', 'post'], 'vpns.php', 'Admin\VpnTunnels::index');
    $routes->match(['get', 'post'], 'tunnels', 'Admin\VpnTunnels::index');
    $routes->match(['get', 'post'], 'routers.php', 'Admin\VpnRouters::index');
    $routes->match(['get', 'post'], 'routers', 'Admin\VpnRouters::index');
    $routes->match(['get', 'post'], 'add_router.php', 'Admin\VpnAddRouter::index');
    $routes->match(['get', 'post'], 'vpn_add_router.php', 'Admin\VpnAddRouter::index');
    $routes->match(['get', 'post'], 'vpn-add-router', 'Admin\VpnAddRouter::index');
    $routes->match(['get', 'post'], 'packages.php', 'Admin\VpnPackages::index');
    $routes->match(['get', 'post'], 'packages', 'Admin\VpnPackages::index');
    $routes->match(['get', 'post'], 'settings.php', 'Admin\VpnSettings::index');
    $routes->match(['get', 'post'], 'settings', 'Admin\VpnSettings::index');
    $routes->match(['get', 'post'], 'cron_settings.php', 'Admin\VpnCronSettings::index');
    $routes->match(['get', 'post'], 'cron-settings', 'Admin\VpnCronSettings::index');
});

// Company Admin Routes
$routes->group('company', function ($routes) {
    $routes->get('dashboard', 'Company\Dashboard::index');
    $routes->post('dashboard', 'Company\Dashboard::index');
    $routes->get('dashboard.php', 'Company\Dashboard::index');
    $routes->post('dashboard.php', 'Company\Dashboard::index');
    $routes->match(['get', 'post'], 'index.php', 'Company\Dashboard::index');
    $routes->match(['get', 'post'], 'automated_payment_process', 'Company\AutomatedPaymentProcess::index');
    $routes->match(['get', 'post'], 'automated_payment_process.php', 'Company\AutomatedPaymentProcess::index');

    // Routers Routes
    $routes->match(['get', 'post'], 'routers', 'Company\\Routers::index');
    $routes->match(['get', 'post'], 'routers/index.php', 'Company\\Routers::index');
    $routes->match(['get', 'post'], 'routers/(:segment)', 'Company\\Routers::$1');

    // Company API routes
    $routes->match(['get', 'post'], 'api/(:segment)', 'Company\\Api::handle/$1');

    // Customers Routes
    $routes->match(['get', 'post'], 'customers', 'Company\Customers::index');
    $routes->match(['get', 'post'], 'customers/index.php', 'Company\Customers::index');
    $routes->match(['get', 'post'], 'import', 'Company\Customers::import');
    $routes->match(['get', 'post'], 'import.php', 'Company\Customers::import');
    $routes->match(['get', 'post'], 'customers/import', 'Company\Customers::import');
    $routes->match(['get', 'post'], 'customers/import.php', 'Company\Customers::import');

    // Recharge Routes
    $routes->match(['get', 'post'], 'recharge', 'Company\Recharge::index');
    $routes->match(['get', 'post'], 'recharge.php', 'Company\Recharge::index');
    $routes->match(['get', 'post'], 'recharge_process', 'Company\Recharge::process');
    $routes->match(['get', 'post'], 'recharge_process.php', 'Company\Recharge::process');
    $routes->match(['get', 'post'], 'recharge_reverse_process', 'Company\Recharge::reverseProcess');
    $routes->match(['get', 'post'], 'recharge_reverse_process.php', 'Company\Recharge::reverseProcess');
    $routes->match(['get', 'post'], 'ajax_check_customer', 'Company\Recharge::checkCustomer');
    $routes->match(['get', 'post'], 'ajax_check_customer.php', 'Company\Recharge::checkCustomer');

    // Support Routes
    $routes->match(['get', 'post'], 'support', 'Company\\Support::index');
    $routes->match(['get', 'post'], 'support/index.php', 'Company\\Support::index');
    $routes->match(['get', 'post'], 'support/customer_tickets', 'Company\\Support::customer_tickets');
    $routes->match(['get', 'post'], 'support/customer_tickets.php', 'Company\\Support::customer_tickets');
    $routes->match(['get', 'post'], 'support/(:segment)', 'Company\\Support::$1');
    $routes->match(['get', 'post'], 'support/(:segment).php', 'Company\\Support::$1');

// Direct API Routes
$routes->match(['get', 'post'], 'api/admin/company_details.php', 'Api\Admin\Routers::companyDetails');
$routes->match(['get', 'post'], 'api/admin/company_details', 'Api\Admin\Routers::companyDetails');
$routes->match(['get', 'post'], 'api/admin/router_status.php', 'Api\Admin\Routers::status');
$routes->match(['get', 'post'], 'api/admin/router_status', 'Api\Admin\Routers::status');
$routes->match(['get', 'post'], 'api/admin/check_router.php', 'Api\Admin\Routers::check');
$routes->match(['get', 'post'], 'api/admin/check_router', 'Api\Admin\Routers::check');
$routes->match(['get', 'post'], 'api/admin/traffic.php', 'Api\Admin\Routers::traffic');
$routes->match(['get', 'post'], 'api/admin/traffic', 'Api\Admin\Routers::traffic');

// API Routes
$routes->group('api', function ($routes) {
    $routes->match(['get', 'post'], 'admin/check_os.php', 'Api\Admin\SystemInfo::checkOs');
    $routes->match(['get', 'post'], 'admin/check_os', 'Api\Admin\SystemInfo::checkOs');
    $routes->match(['get', 'post'], 'admin/get_notifications.php', 'Api\Admin\Notifications::getNotifications');
    $routes->match(['get', 'post'], 'admin/get_notifications', 'Api\Admin\Notifications::getNotifications');
    $routes->match(['get', 'post'], 'admin/company_details.php', 'Api\Admin\Routers::companyDetails');
    $routes->match(['get', 'post'], 'admin/company_details', 'Api\Admin\Routers::companyDetails');
    $routes->match(['get', 'post'], 'admin/router_status.php', 'Api\Admin\Routers::status');
    $routes->match(['get', 'post'], 'admin/router_status', 'Api\Admin\Routers::status');
    $routes->match(['get', 'post'], 'admin/check_router.php', 'Api\Admin\Routers::check');
    $routes->match(['get', 'post'], 'admin/check_router', 'Api\Admin\Routers::check');
    $routes->match(['get', 'post'], 'admin/traffic.php', 'Api\Admin\Routers::traffic');
    $routes->match(['get', 'post'], 'admin/traffic', 'Api\Admin\Routers::traffic');
    $routes->match(['get', 'post'], 'admin/topology.php', 'Api\Admin\Topology::handle');
    $routes->match(['get', 'post'], 'admin/topology', 'Api\Admin\Topology::handle');
    $routes->match(['get', 'post'], 'adjust_reseller_balance.php', 'Api\Reseller::adjustBalance');
    $routes->match(['get', 'post'], 'adjust_reseller_balance', 'Api\Reseller::adjustBalance');
    $routes->match(['get', 'post'], 'get_reseller_details.php', 'Api\Reseller::getDetails');
    $routes->match(['get', 'post'], 'get_reseller_details', 'Api\Reseller::getDetails');
    $routes->match(['get', 'post'], 'process_reseller_payment.php', 'Api\Reseller::processPayment');
    $routes->match(['get', 'post'], 'process_reseller_payment', 'Api\Reseller::processPayment');
    $routes->match(['get', 'post'], 'delete_reseller_payment.php', 'Api\Reseller::deletePayment');
    $routes->match(['get', 'post'], 'delete_reseller_payment', 'Api\Reseller::deletePayment');
});

    $routes->match(['get', 'post'], 'buy_services', 'Company\\BuyServices::index');
    $routes->match(['get', 'post'], 'buy_services.php', 'Company\\BuyServices::index');

    // VPN Buy Package & Renew Routes
    $routes->match(['get', 'post'], 'vpn/buy_package', 'Company\\VpnBuyPackage::index');
    $routes->match(['get', 'post'], 'vpn/buy_package.php', 'Company\\VpnBuyPackage::index');
    $routes->match(['get', 'post'], 'vpn/buy-package', 'Company\\VpnBuyPackage::index');
    $routes->match(['get', 'post'], 'vpn_buy_package.php', 'Company\\VpnBuyPackage::index');
    $routes->match(['get', 'post'], 'vpn/renew_process', 'Company\\VpnRenewProcess::index');
    $routes->match(['get', 'post'], 'vpn/renew_process.php', 'Company\\VpnRenewProcess::index');
    $routes->match(['get', 'post'], 'vpn_renew_process', 'Company\\VpnRenewProcess::index');
    $routes->match(['get', 'post'], 'vpn_renew_process.php', 'Company\\VpnRenewProcess::index');
    $routes->match(['get', 'post'], 'vpn_order_port', 'Company\\VpnOrderPort::index');
    $routes->match(['get', 'post'], 'vpn_order_port.php', 'Company\\VpnOrderPort::index');
    $routes->match(['get', 'post'], 'vpn/order_port', 'Company\\VpnOrderPort::index');
    $routes->match(['get', 'post'], 'vpn/order_port.php', 'Company\\VpnOrderPort::index');

    // Resellers Routes
    $routes->match(['get', 'post'], 'resellers', 'Company\\Resellers::index');
    $routes->match(['get', 'post'], 'resellers/index.php', 'Company\\Resellers::index');
    $routes->match(['get', 'post'], 'resellers/billing', 'Company\\Resellers::billing');
    $routes->match(['get', 'post'], 'resellers/billing.php', 'Company\\Resellers::billing');

    // Vouchers Routes
    $routes->match(['get', 'post'], 'vouchers', 'Company\\Vouchers::index');
    $routes->match(['get', 'post'], 'vouchers/index.php', 'Company\\Vouchers::index');
    $routes->match(['get', 'post'], 'vouchers/profiles', 'Company\\Vouchers::profiles');
    $routes->match(['get', 'post'], 'vouchers/profiles.php', 'Company\\Vouchers::profiles');
    $routes->match(['get', 'post'], 'vouchers/templates', 'Company\\Vouchers::templates');
    $routes->match(['get', 'post'], 'vouchers/templates.php', 'Company\\Vouchers::templates');
    $routes->match(['get', 'post'], 'vouchers/stock', 'Company\\Vouchers::stock');
    $routes->match(['get', 'post'], 'vouchers/stock.php', 'Company\\Vouchers::stock');
    $routes->match(['get', 'post'], 'vouchers/history', 'Company\\Vouchers::history');
    $routes->match(['get', 'post'], 'vouchers/history.php', 'Company\\Vouchers::history');
    $routes->match(['get', 'post'], 'vouchers/unassigned', 'Company\\Vouchers::unassigned');
    $routes->match(['get', 'post'], 'vouchers/unassigned.php', 'Company\\Vouchers::unassigned');
    $routes->match(['get', 'post'], 'vouchers/print', 'Company\\Vouchers::print');
    $routes->match(['get', 'post'], 'vouchers/print.php', 'Company\\Vouchers::print');

    // Recharge Routes
    $routes->match(['get', 'post'], 'recharge', 'Company\\Recharge::index');
    $routes->match(['get', 'post'], 'recharge.php', 'Company\\Recharge::index');
    $routes->match(['get', 'post'], 'recharge_history', 'Company\\RechargeHistory::index');
    $routes->match(['get', 'post'], 'recharge_history.php', 'Company\\RechargeHistory::index');

    // SMS Routes
    $routes->match(['get', 'post'], 'sms/recharge', 'Company\\Sms::recharge');
    $routes->match(['get', 'post'], 'sms/recharge.php', 'Company\\Sms::recharge');
    $routes->match(['get', 'post'], 'sms/send', 'Company\\Sms::send');
    $routes->match(['get', 'post'], 'sms/send.php', 'Company\\Sms::send');
    $routes->match(['get', 'post'], 'sms/send', 'Company\\Sms::send');
    $routes->match(['get', 'post'], 'sms/send.php', 'Company\\Sms::send');
    $routes->match(['get', 'post'], 'sms/logs', 'Company\\Sms::logs');
    $routes->match(['get', 'post'], 'sms/logs.php', 'Company\\Sms::logs');
    $routes->match(['get', 'post'], 'sms/automation', 'Company\\Sms::automation');
    $routes->match(['get', 'post'], 'sms/automation.php', 'Company\\Sms::automation');

    // Staff Routes
    $routes->match(['get', 'post'], 'staff', 'Company\\Staff::index');
    $routes->match(['get', 'post'], 'staff/index.php', 'Company\\Staff::index');

    // Resellers Routes
    $routes->match(['get', 'post'], 'resellers', 'Company\Resellers::index');
    $routes->match(['get', 'post'], 'resellers/index', 'Company\Resellers::index');
    $routes->match(['get', 'post'], 'resellers/index.php', 'Company\Resellers::index');
    $routes->match(['get', 'post'], 'resellers/custom_rates', 'Company\Resellers::custom_rates');
    $routes->match(['get', 'post'], 'resellers/custom_rates.php', 'Company\Resellers::custom_rates');
    $routes->match(['get', 'post'], 'resellers/login_as', 'Company\Resellers::login_as');
    $routes->match(['get', 'post'], 'resellers/login_as.php', 'Company\Resellers::login_as');
    $routes->match(['get', 'post'], 'resellers/view_invoice', 'Company\Resellers::view_invoice');
    $routes->match(['get', 'post'], 'resellers/view_invoice.php', 'Company\Resellers::view_invoice');

    // Network Diagram Routes
    $routes->match(['get', 'post'], 'network_diagram', 'Company\\NetworkDiagram::index');
    $routes->match(['get', 'post'], 'network_diagram.php', 'Company\\NetworkDiagram::index');

    // Inventory Routes
    $routes->match(['get', 'post'], 'inventory', 'Company\\Inventory::index');
    $routes->match(['get', 'post'], 'inventory/index.php', 'Company\\Inventory::index');
    $routes->match(['get', 'post'], 'inventory/products', 'Company\\Inventory::products');
    $routes->match(['get', 'post'], 'inventory/products.php', 'Company\\Inventory::products');
    $routes->match(['get', 'post'], 'inventory/categories', 'Company\\Inventory::categories');
    $routes->match(['get', 'post'], 'inventory/categories.php', 'Company\\Inventory::categories');
    $routes->match(['get', 'post'], 'inventory/sells', 'Company\\Inventory::sells');
    $routes->match(['get', 'post'], 'inventory/sells.php', 'Company\\Inventory::sells');
    $routes->match(['get', 'post'], 'inventory/reports', 'Company\\Inventory::reports');
    $routes->match(['get', 'post'], 'inventory/reports.php', 'Company\\Inventory::reports');
    $routes->match(['get', 'post'], 'inventory/view_sale_invoice', 'Company\\Inventory::view_sale_invoice');
    $routes->match(['get', 'post'], 'inventory/view_sale_invoice.php', 'Company\\Inventory::view_sale_invoice');

    // Billing Routes
    $routes->match(['get', 'post'], 'billing/custom_earnings', 'Company\\Billing::custom_earnings');
    $routes->match(['get', 'post'], 'billing/custom_earnings.php', 'Company\\Billing::custom_earnings');
    $routes->match(['get', 'post'], 'billing/expenses', 'Company\\Billing::expenses');
    $routes->match(['get', 'post'], 'billing/expenses.php', 'Company\\Billing::expenses');
    $routes->match(['get', 'post'], 'billing/payments', 'Company\\Billing::payments');
    $routes->match(['get', 'post'], 'billing/payments.php', 'Company\\Billing::payments');
    $routes->match(['get', 'post'], 'billing/payments/index', 'Company\\Billing::payments');
    $routes->match(['get', 'post'], 'billing/payments/index.php', 'Company\\Billing::payments');
    $routes->match(['get', 'post'], 'billing/settings', 'Company\\Billing::settings');
    $routes->match(['get', 'post'], 'billing/settings.php', 'Company\\Billing::settings');
    $routes->match(['get', 'post'], 'billing/settings/index', 'Company\\Billing::settings');
    $routes->match(['get', 'post'], 'billing/settings/index.php', 'Company\\Billing::settings');
    $routes->match(['get', 'post'], 'billing/invoices', 'Company\\Billing::invoices');
    $routes->match(['get', 'post'], 'billing/invoices.php', 'Company\\Billing::invoices');
    $routes->match(['get', 'post'], 'billing/invoices/index', 'Company\\Billing::invoices');
    $routes->match(['get', 'post'], 'billing/invoices/index.php', 'Company\\Billing::invoices');
    $routes->match(['get', 'post'], 'billing/print_invoice', 'Company\\Billing::print_invoice');
    $routes->match(['get', 'post'], 'billing/print_invoice.php', 'Company\\Billing::print_invoice');
    $routes->match(['get', 'post'], 'print_invoice', 'Company\\Billing::print_invoice');
    $routes->match(['get', 'post'], 'print_invoice.php', 'Company\\Billing::print_invoice');

    // Reports Routes
    $routes->match(['get', 'post'], 'reports', 'Company\\Reports::index');
    $routes->match(['get', 'post'], 'reports/index.php', 'Company\\Reports::index');
    $routes->match(['get', 'post'], 'reports/income_report', 'Company\\Reports::income_report');
    $routes->match(['get', 'post'], 'reports/income_report.php', 'Company\\Reports::income_report');
    $routes->match(['get', 'post'], 'reports/sales_report', 'Company\\Reports::sales_report');
    $routes->match(['get', 'post'], 'reports/sales_report.php', 'Company\\Reports::sales_report');
    $routes->match(['get', 'post'], 'reports/activity_report', 'Company\\Reports::activity_report');
    $routes->match(['get', 'post'], 'reports/activity_report.php', 'Company\\Reports::activity_report');
    $routes->match(['get', 'post'], 'reports/login_report', 'Company\\Reports::login_report');
    $routes->match(['get', 'post'], 'reports/login_report.php', 'Company\\Reports::login_report');
    $routes->match(['get', 'post'], 'reports/reseller_purchases', 'Company\\Reports::reseller_purchases');
    $routes->match(['get', 'post'], 'reports/reseller_purchases.php', 'Company\\Reports::reseller_purchases');
    $routes->match(['get', 'post'], 'reports/router_offline_report', 'Company\\Reports::router_offline_report');
    $routes->match(['get', 'post'], 'reports/router_offline_report.php', 'Company\\Reports::router_offline_report');
    $routes->match(['get', 'post'], 'reports/ip_logs', 'Company\\Reports::ip_logs');
    $routes->match(['get', 'post'], 'reports/ip_logs.php', 'Company\\Reports::ip_logs');
    $routes->match(['get', 'post'], 'reports/(:segment)', 'Company\\Reports::$1');
    $routes->match(['get', 'post'], 'reports/(:segment).php', 'Company\\Reports::$1');
    $routes->match(['get', 'post'], 'sales_report', 'Company\\Reports::sales_report');
    $routes->match(['get', 'post'], 'sales_report.php', 'Company\\Reports::sales_report');
    $routes->match(['get', 'post'], 'activity_report', 'Company\\Reports::activity_report');
    $routes->match(['get', 'post'], 'activity_report.php', 'Company\\Reports::activity_report');
    $routes->match(['get', 'post'], 'login_report', 'Company\\Reports::login_report');
    $routes->match(['get', 'post'], 'login_report.php', 'Company\\Reports::login_report');
    $routes->match(['get', 'post'], 'income_report', 'Company\\Reports::income_report');
    $routes->match(['get', 'post'], 'income_report.php', 'Company\\Reports::income_report');
    $routes->match(['get', 'post'], 'reseller_purchases', 'Company\\Reports::reseller_purchases');
    $routes->match(['get', 'post'], 'reseller_purchases.php', 'Company\\Reports::reseller_purchases');
    $routes->match(['get', 'post'], 'router_offline_report', 'Company\\Reports::router_offline_report');
    $routes->match(['get', 'post'], 'router_offline_report.php', 'Company\\Reports::router_offline_report');

    // Billing Routes
    $routes->match(['get', 'post'], 'billing/custom_earnings', 'Company\\Billing::custom_earnings');
    $routes->match(['get', 'post'], 'billing/custom_earnings.php', 'Company\\Billing::custom_earnings');
    $routes->match(['get', 'post'], 'billing/expenses', 'Company\\Billing::expenses');
    $routes->match(['get', 'post'], 'billing/expenses.php', 'Company\\Billing::expenses');
    $routes->match(['get', 'post'], 'billing/payments', 'Company\\Billing::payments');
    $routes->match(['get', 'post'], 'billing/payments/index', 'Company\\Billing::payments');
    $routes->match(['get', 'post'], 'billing/payments/index.php', 'Company\\Billing::payments');
    $routes->match(['get', 'post'], 'billing/settings', 'Company\\Billing::settings');
    $routes->match(['get', 'post'], 'billing/settings/index', 'Company\\Billing::settings');
    $routes->match(['get', 'post'], 'billing/settings/index.php', 'Company\\Billing::settings');
    // VPN Routes
    $routes->match(['get', 'post'], 'vpn_dashboard', 'Company\VpnDashboard::index');
    $routes->match(['get', 'post'], 'vpn_dashboard.php', 'Company\VpnDashboard::index');
    $routes->match(['get', 'post'], 'vpn/dashboard', 'Company\VpnDashboard::index');
    $routes->match(['get', 'post'], 'vpn/my-vpns', 'Company\VpnMyVpns::index');
    $routes->match(['get', 'post'], 'vpn_my_vpns', 'Company\VpnMyVpns::index');
    $routes->match(['get', 'post'], 'vpn_my_vpns.php', 'Company\VpnMyVpns::index');
    $routes->match(['get', 'post'], 'vpn/api/script', 'Company\VpnMyVpns::script');
    $routes->match(['get', 'post'], 'vpn/api/script.php', 'Company\VpnMyVpns::script');
    $routes->match(['get', 'post'], 'vpn/order-port', 'Company\VpnOrderPort::index');
    $routes->match(['get', 'post'], 'vpn_order_port', 'Company\VpnOrderPort::index');
    $routes->match(['get', 'post'], 'vpn_order_port.php', 'Company\VpnOrderPort::index');
    $routes->match(['get', 'post'], 'vpn/wallet', 'Company\VpnWallet::index');
    $routes->match(['get', 'post'], 'vpn_wallet', 'Company\VpnWallet::index');
    $routes->match(['get', 'post'], 'vpn_wallet.php', 'Company\VpnWallet::index');
    $routes->match(['get', 'post'], 'vpn/manage_port', 'Company\VpnMyVpns::managePort');
    $routes->match(['get', 'post'], 'vpn/manage_port.php', 'Company\VpnMyVpns::managePort');
    $routes->match(['get', 'post'], 'vpn_manage_port.php', 'Company\VpnMyVpns::managePort');
    $routes->match(['get', 'post'], 'vpn/payments', 'Company\VpnPayments::index');
    $routes->match(['get', 'post'], 'vpn_payments', 'Company\VpnPayments::index');
    // MikroTik Module Routes
    $routes->match(['get', 'post'], 'mikrotik/interfaces', 'Company\Mikrotik\Interfaces::index');
    $routes->match(['get', 'post'], 'mikrotik/interfaces.php', 'Company\Mikrotik\Interfaces::index');
    $routes->match(['get', 'post'], 'mikrotik/routes', 'Company\Mikrotik\Routes::index');
    $routes->match(['get', 'post'], 'mikrotik/routes.php', 'Company\Mikrotik\Routes::index');
    $routes->match(['get', 'post'], 'mikrotik/dns', 'Company\Mikrotik\Dns::index');
    $routes->match(['get', 'post'], 'mikrotik/dns.php', 'Company\Mikrotik\Dns::index');
    $routes->match(['get', 'post'], 'mikrotik/pools', 'Company\Mikrotik\Pools::index');
    $routes->match(['get', 'post'], 'mikrotik/pools.php', 'Company\Mikrotik\Pools::index');
    $routes->match(['get', 'post'], 'mikrotik/terminal', 'Company\Mikrotik\Terminal::index');
    $routes->match(['get', 'post'], 'mikrotik/terminal.php', 'Company\Mikrotik\Terminal::index');
    $routes->post('mikrotik/terminal-api', 'Company\Mikrotik\Terminal::api');
    $routes->post('mikrotik/terminal_api.php', 'Company\Mikrotik\Terminal::api');

    // Hotspot Module Routes
    $routes->match(['get', 'post'], 'hotspot/active', 'Company\Hotspot\Active::index');
    $routes->match(['get', 'post'], 'hotspot/active/index.php', 'Company\Hotspot\Active::index');
    $routes->match(['get', 'post'], 'hotspot/users', 'Company\Hotspot\Users::index');
    $routes->match(['get', 'post'], 'hotspot/users/index.php', 'Company\Hotspot\Users::index');
    $routes->match(['get', 'post'], 'hotspot/users/add', 'Company\Hotspot\Users::add');
    $routes->match(['get', 'post'], 'hotspot/users/add.php', 'Company\Hotspot\Users::add');
    $routes->match(['get', 'post'], 'hotspot/users/edit', 'Company\Hotspot\Users::edit');
    $routes->match(['get', 'post'], 'hotspot/users/edit.php', 'Company\Hotspot\Users::edit');
    $routes->match(['get', 'post'], 'hotspot/profiles', 'Company\Hotspot\Profiles::index');
    $routes->match(['get', 'post'], 'hotspot/profiles/index.php', 'Company\Hotspot\Profiles::index');
    $routes->match(['get', 'post'], 'hotspot/profiles/add', 'Company\Hotspot\Profiles::add');
    $routes->match(['get', 'post'], 'hotspot/profiles/add.php', 'Company\Hotspot\Profiles::add');
    $routes->match(['get', 'post'], 'hotspot/profiles/edit', 'Company\Hotspot\Profiles::edit');
    $routes->match(['get', 'post'], 'hotspot/profiles/edit.php', 'Company\Hotspot\Profiles::edit');
    $routes->match(['get', 'post'], 'hotspot/hosts', 'Company\Hotspot\Hosts::index');
    $routes->match(['get', 'post'], 'hotspot/hosts/index.php', 'Company\Hotspot\Hosts::index');
    $routes->match(['get', 'post'], 'hotspot/bindings', 'Company\Hotspot\Bindings::index');
    $routes->match(['get', 'post'], 'hotspot/bindings/index.php', 'Company\Hotspot\Bindings::index');
    $routes->match(['get', 'post'], 'hotspot/cookies', 'Company\Hotspot\Cookies::index');
    $routes->match(['get', 'post'], 'hotspot/cookies/index.php', 'Company\Hotspot\Cookies::index');
    $routes->match(['get', 'post'], 'hotspot/download_template', 'Company\Hotspot\DownloadTemplate::index');
    $routes->match(['get', 'post'], 'hotspot/download_template.php', 'Company\Hotspot\DownloadTemplate::index');
    $routes->match(['get', 'post'], 'hotspot/preview', 'Company\Hotspot\DownloadTemplate::preview');
    $routes->match(['get', 'post'], 'hotspot/preview.php', 'Company\Hotspot\DownloadTemplate::preview');
    $routes->match(['get', 'post'], 'hotspot/edit_template', 'Company\Hotspot\DownloadTemplate::editTemplate');
    $routes->match(['get', 'post'], 'hotspot/edit_template.php', 'Company\Hotspot\DownloadTemplate::editTemplate');
    $routes->match(['get', 'post'], 'pppoe/active', 'Company\Pppoe\Active::index');
    $routes->match(['get', 'post'], 'pppoe/active/index.php', 'Company\Pppoe\Active::index');
    $routes->match(['get', 'post'], 'pppoe/secrets', 'Company\Pppoe\Secrets::index');
    $routes->match(['get', 'post'], 'pppoe/secrets/index.php', 'Company\Pppoe\Secrets::index');
    $routes->match(['get', 'post'], 'pppoe/secrets/add', 'Company\Pppoe\Secrets::add');
    $routes->match(['get', 'post'], 'pppoe/secrets/add.php', 'Company\Pppoe\Secrets::add');
    $routes->match(['get', 'post'], 'pppoe/profiles', 'Company\Pppoe\Profiles::index');
    $routes->match(['get', 'post'], 'pppoe/profiles/index.php', 'Company\Pppoe\Profiles::index');
    $routes->match(['get', 'post'], 'pppoe/profiles/add', 'Company\Pppoe\Profiles::add');
    $routes->match(['get', 'post'], 'pppoe/profiles/add.php', 'Company\Pppoe\Profiles::add');
    $routes->match(['get', 'post'], 'olt', 'Company\Olt::index');
    $routes->match(['get', 'post'], 'olt/index.php', 'Company\Olt::index');
    $routes->match(['get', 'post'], 'olt/onus', 'Company\Olt\Onus::index');
    $routes->match(['get', 'post'], 'olt/onus.php', 'Company\Olt\Onus::index');
    $routes->match(['get', 'post'], 'buy_services', 'Company\BuyServices::index');
    $routes->match(['get', 'post'], 'buy_services.php', 'Company\BuyServices::index');
    $routes->match(['get', 'post'], 'resellers', 'Company\Resellers::index');
    $routes->match(['get', 'post'], 'resellers/index.php', 'Company\Resellers::index');
    $routes->match(['get', 'post'], 'resellers/billing', 'Company\Resellers::billing');
    $routes->match(['get', 'post'], 'resellers/billing.php', 'Company\Resellers::billing');
    $routes->match(['get', 'post'], 'vouchers', 'Company\Vouchers::index');
    $routes->match(['get', 'post'], 'vouchers/index.php', 'Company\Vouchers::index');
    $routes->match(['get', 'post'], 'vouchers/profiles', 'Company\Vouchers\Profiles::index');
    $routes->match(['get', 'post'], 'vouchers/profiles.php', 'Company\Vouchers\Profiles::index');
    $routes->match(['get', 'post'], 'vouchers/templates', 'Company\Vouchers::templates');
    $routes->match(['get', 'post'], 'vouchers/templates.php', 'Company\Vouchers::templates');
    $routes->match(['get', 'post'], 'vouchers/stock', 'Company\Vouchers::stock');
    $routes->match(['get', 'post'], 'vouchers/stock.php', 'Company\Vouchers::stock');
    $routes->match(['get', 'post'], 'vouchers/history', 'Company\Vouchers::history');
    $routes->match(['get', 'post'], 'vouchers/history.php', 'Company\Vouchers::history');
    $routes->match(['get', 'post'], 'vouchers/unassigned', 'Company\Vouchers::unassigned');
    $routes->match(['get', 'post'], 'vouchers/unassigned.php', 'Company\Vouchers::unassigned');
    $routes->match(['get', 'post'], 'recharge', 'Company\Recharge::index');
    $routes->match(['get', 'post'], 'recharge.php', 'Company\Recharge::index');
    $routes->match(['get', 'post'], 'recharge_process', 'Company\Recharge::process');
    $routes->match(['get', 'post'], 'recharge_process.php', 'Company\Recharge::process');
    $routes->match(['get', 'post'], 'ajax_check_customer', 'Company\Recharge::checkCustomer');
    $routes->match(['get', 'post'], 'ajax_check_customer.php', 'Company\Recharge::checkCustomer');
    $routes->match(['get', 'post'], 'recharge_history', 'Company\RechargeHistory::index');
    $routes->match(['get', 'post'], 'recharge_history.php', 'Company\RechargeHistory::index');
    $routes->match(['get', 'post'], 'staff', 'Company\Staff::index');
    $routes->match(['get', 'post'], 'staff/index.php', 'Company\Staff::index');
    $routes->match(['get', 'post'], 'staff/attendance', 'Company\Staff::attendance');
    $routes->match(['get', 'post'], 'staff/attendance.php', 'Company\Staff::attendance');
    $routes->match(['get', 'post'], 'staff/attendance_report', 'Company\Staff::attendanceReport');
    $routes->match(['get', 'post'], 'staff/attendance_report.php', 'Company\Staff::attendanceReport');
    $routes->match(['get', 'post'], 'staff/salary', 'Company\Staff::salary');
    $routes->match(['get', 'post'], 'staff/salary.php', 'Company\Staff::salary');
    $routes->match(['get', 'post'], 'staff/revert_to_admin', 'Company\Staff::revertToAdmin');
    $routes->match(['get', 'post'], 'staff/revert_to_admin.php', 'Company\Staff::revertToAdmin');
    $routes->match(['get', 'post'], 'network_diagram', 'Company\NetworkDiagram::index');
    $routes->match(['get', 'post'], 'network_diagram.php', 'Company\NetworkDiagram::index');
    $routes->match(['get', 'post'], 'reports', 'Company\Reports::index');
    $routes->match(['get', 'post'], 'reports/index.php', 'Company\Reports::index');
    $routes->match(['get', 'post'], 'reports/ip_logs', 'Company\Reports::ip_logs');
    $routes->match(['get', 'post'], 'reports/ip_logs.php', 'Company\Reports::ip_logs');
    $routes->match(['get', 'post'], 'tools/ipv4_subnet', 'Company\Tools::ipv4_subnet');
    $routes->match(['get', 'post'], 'tools/ipv4_subnet.php', 'Company\Tools::ipv4_subnet');
    $routes->match(['get', 'post'], 'tools/ipv6_subnet', 'Company\Tools::ipv6_subnet');
    $routes->match(['get', 'post'], 'tools/ipv6_subnet.php', 'Company\Tools::ipv6_subnet');
    $routes->match(['get', 'post'], 'tools/fiber_loss', 'Company\Tools::fiber_loss');
    $routes->match(['get', 'post'], 'tools/fiber_loss.php', 'Company\Tools::fiber_loss');
    $routes->match(['get', 'post'], 'tools/splitter_calc', 'Company\Tools::splitter_calc');
    $routes->match(['get', 'post'], 'tools/splitter_calc.php', 'Company\Tools::splitter_calc');
    $routes->match(['get', 'post'], 'tools/pon_planner', 'Company\Tools::pon_planner');
    $routes->match(['get', 'post'], 'tools/pon_planner.php', 'Company\Tools::pon_planner');
    $routes->match(['get', 'post'], 'tools/onu_rx_power_estimator', 'Company\Tools::onu_rx_power_estimator');
    $routes->match(['get', 'post'], 'tools/onu_rx_power_estimator.php', 'Company\Tools::onu_rx_power_estimator');
    $routes->match(['get', 'post'], 'tools/unit_converter', 'Company\Tools::unit_converter');
    $routes->match(['get', 'post'], 'tools/unit_converter.php', 'Company\Tools::unit_converter');
    $routes->match(['get', 'post'], 'tools/bandwidth_calc', 'Company\Tools::bandwidth_calc');
    $routes->match(['get', 'post'], 'tools/bandwidth_calc.php', 'Company\Tools::bandwidth_calc');
    $routes->match(['get', 'post'], 'tools/mac_lookup', 'Company\Tools::mac_lookup');
    $routes->match(['get', 'post'], 'tools/mac_lookup.php', 'Company\Tools::mac_lookup');
    $routes->match(['get', 'post'], 'tools/ip_generator', 'Company\Tools::ip_generator');
    $routes->match(['get', 'post'], 'tools/ip_generator.php', 'Company\Tools::ip_generator');
    $routes->match(['get', 'post'], 'tools/dns_lookup', 'Company\Tools::dns_lookup');
    $routes->match(['get', 'post'], 'tools/dns_lookup.php', 'Company\Tools::dns_lookup');
    $routes->match(['get', 'post'], 'tools/dns_propagation', 'Company\Tools::dns_propagation');
    $routes->match(['get', 'post'], 'tools/dns_propagation.php', 'Company\Tools::dns_propagation');
    $routes->match(['get', 'post'], 'tools/whois_lookup', 'Company\Tools::whois_lookup');
    $routes->match(['get', 'post'], 'tools/whois_lookup.php', 'Company\Tools::whois_lookup');
    $routes->match(['get', 'post'], 'tools/reverse_dns', 'Company\Tools::reverse_dns');
    $routes->match(['get', 'post'], 'tools/reverse_dns.php', 'Company\Tools::reverse_dns');
    $routes->match(['get', 'post'], 'tools/asn_lookup', 'Company\Tools::asn_lookup');
    $routes->match(['get', 'post'], 'tools/asn_lookup.php', 'Company\Tools::asn_lookup');
    $routes->match(['get', 'post'], 'tools/whats_my_ip', 'Company\Tools::whats_my_ip');
    $routes->match(['get', 'post'], 'tools/whats_my_ip.php', 'Company\Tools::whats_my_ip');
    $routes->match(['get', 'post'], 'tools/ping_test', 'Company\Tools::ping_test');
    $routes->match(['get', 'post'], 'tools/ping_test.php', 'Company\Tools::ping_test');
    $routes->match(['get', 'post'], 'tools/traceroute', 'Company\Tools::traceroute');
    $routes->match(['get', 'post'], 'tools/traceroute.php', 'Company\Tools::traceroute');
    $routes->match(['get', 'post'], 'tools/ssl_checker', 'Company\Tools::ssl_checker');
    $routes->match(['get', 'post'], 'tools/ssl_checker.php', 'Company\Tools::ssl_checker');
    $routes->match(['get', 'post'], 'tools/website_checker', 'Company\Tools::website_checker');
    $routes->match(['get', 'post'], 'tools/website_checker.php', 'Company\Tools::website_checker');
    $routes->match(['get', 'post'], 'tools/http_tester', 'Company\Tools::http_tester');
    $routes->match(['get', 'post'], 'tools/http_tester.php', 'Company\Tools::http_tester');
    $routes->match(['get', 'post'], 'tools/smtp_tester', 'Company\Tools::smtp_tester');
    $routes->match(['get', 'post'], 'tools/smtp_tester.php', 'Company\Tools::smtp_tester');
    $routes->match(['get', 'post'], 'tools/mikrotik_queue', 'Company\Tools::mikrotik_queue');
    $routes->match(['get', 'post'], 'tools/mikrotik_queue.php', 'Company\Tools::mikrotik_queue');
    $routes->match(['get', 'post'], 'tools/mikrotik_pcq', 'Company\Tools::mikrotik_pcq');
    $routes->match(['get', 'post'], 'tools/mikrotik_pcq.php', 'Company\Tools::mikrotik_pcq');
    $routes->match(['get', 'post'], 'tools/mikrotik_firewall', 'Company\Tools::mikrotik_firewall');
    $routes->match(['get', 'post'], 'tools/mikrotik_firewall.php', 'Company\Tools::mikrotik_firewall');
    $routes->match(['get', 'post'], 'tools/mikrotik_nat', 'Company\Tools::mikrotik_nat');
    $routes->match(['get', 'post'], 'tools/mikrotik_nat.php', 'Company\Tools::mikrotik_nat');
    $routes->match(['get', 'post'], 'tools/mangle_rule_generator', 'Company\Tools::mangle_rule_generator');
    $routes->match(['get', 'post'], 'tools/mangle_rule_generator.php', 'Company\Tools::mangle_rule_generator');
    $routes->match(['get', 'post'], 'tools/mikrotik_script_scheduler', 'Company\Tools::mikrotik_script_scheduler');
    $routes->match(['get', 'post'], 'tools/mikrotik_script_scheduler.php', 'Company\Tools::mikrotik_script_scheduler');
    $routes->match(['get', 'post'], 'tools/mikrotik_hotspot', 'Company\Tools::mikrotik_hotspot');
    $routes->match(['get', 'post'], 'tools/mikrotik_hotspot.php', 'Company\Tools::mikrotik_hotspot');
    $routes->match(['get', 'post'], 'tools/mikrotik_pppoe', 'Company\Tools::mikrotik_pppoe');
    $routes->match(['get', 'post'], 'tools/mikrotik_pppoe.php', 'Company\Tools::mikrotik_pppoe');
    $routes->match(['get', 'post'], 'tools/mikrotik_dhcp', 'Company\Tools::mikrotik_dhcp');
    $routes->match(['get', 'post'], 'tools/mikrotik_dhcp.php', 'Company\Tools::mikrotik_dhcp');
    $routes->match(['get', 'post'], 'tools/mikrotik_wireguard', 'Company\Tools::mikrotik_wireguard');
    $routes->match(['get', 'post'], 'tools/mikrotik_wireguard.php', 'Company\Tools::mikrotik_wireguard');
    $routes->match(['get', 'post'], 'tools/mikrotik_address_list', 'Company\Tools::mikrotik_address_list');
    $routes->match(['get', 'post'], 'tools/mikrotik_address_list.php', 'Company\Tools::mikrotik_address_list');
    $routes->match(['get', 'post'], 'tools/port_lookup', 'Company\Tools::port_lookup');
    $routes->match(['get', 'post'], 'tools/port_lookup.php', 'Company\Tools::port_lookup');
    $routes->match(['get', 'post'], 'tools/protocol_numbers', 'Company\Tools::protocol_numbers');
    $routes->match(['get', 'post'], 'tools/protocol_numbers.php', 'Company\Tools::protocol_numbers');
    $routes->match(['get', 'post'], 'tools/http_status', 'Company\Tools::http_status');
    $routes->match(['get', 'post'], 'tools/http_status.php', 'Company\Tools::http_status');
    $routes->match(['get', 'post'], 'tools/dns_records', 'Company\Tools::dns_records');
    $routes->match(['get', 'post'], 'tools/dns_records.php', 'Company\Tools::dns_records');
    $routes->match(['get', 'post'], 'tools/subnet_cheat_sheet', 'Company\Tools::subnet_cheat_sheet');
    $routes->match(['get', 'post'], 'tools/subnet_cheat_sheet.php', 'Company\Tools::subnet_cheat_sheet');
    $routes->match(['get', 'post'], 'tools/linux_commands', 'Company\Tools::linux_commands');
    $routes->match(['get', 'post'], 'tools/linux_commands.php', 'Company\Tools::linux_commands');
    $routes->match(['get', 'post'], 'tools/mikrotik_commands', 'Company\Tools::mikrotik_commands');
    $routes->match(['get', 'post'], 'tools/mikrotik_commands.php', 'Company\Tools::mikrotik_commands');

    $routes->match(['get', 'post'], 'support', 'Company\Support::index');
    $routes->match(['get', 'post'], 'support/index', 'Company\Support::index');
    $routes->match(['get', 'post'], 'support/index.php', 'Company\Support::index');
    $routes->match(['get', 'post'], 'support/customer_tickets', 'Company\Support::customer_tickets');
    $routes->match(['get', 'post'], 'support/customer_tickets.php', 'Company\Support::customer_tickets');

    $routes->match(['get', 'post'], 'announcement', 'Company\Announcement::index');
    $routes->match(['get', 'post'], 'announcement/index', 'Company\Announcement::index');
    $routes->match(['get', 'post'], 'announcement/index.php', 'Company\Announcement::index');

    $routes->match(['get', 'post'], 'documents', 'Company\Documents::index');
    $routes->match(['get', 'post'], 'documents/index', 'Company\Documents::index');
    $routes->match(['get', 'post'], 'documents/index.php', 'Company\Documents::index');

    $routes->match(['get', 'post'], 'settings/portal_links', 'Company\Settings\PortalLinks::index');
    $routes->match(['get', 'post'], 'settings/portal_links.php', 'Company\Settings\PortalLinks::index');

    $routes->match(['get', 'post'], 'settings/general', 'Company\Settings\General::index');
    $routes->match(['get', 'post'], 'settings/general.php', 'Company\Settings\General::index');

    $routes->match(['get', 'post'], 'settings/roles', 'Company\Settings\Roles::index');
    $routes->match(['get', 'post'], 'settings/roles.php', 'Company\Settings\Roles::index');

    $routes->match(['get', 'post'], 'settings/payment_gateways', 'Company\Settings\PaymentGateways::index');
    $routes->match(['get', 'post'], 'settings/payment_gateways.php', 'Company\Settings\PaymentGateways::index');

    $routes->match(['get', 'post'], 'settings/pwa', 'Company\Settings\Pwa::index');
    $routes->match(['get', 'post'], 'settings/pwa.php', 'Company\Settings\Pwa::index');

    $routes->match(['get', 'post'], 'settings/subscription', 'Company\Settings\Subscription::index');
    $routes->match(['get', 'post'], 'settings/subscription.php', 'Company\Settings\Subscription::index');
    $routes->match(['get', 'post'], 'settings/ajax_validate_coupon', 'Company\Settings\Subscription::validateCoupon');
    $routes->match(['get', 'post'], 'settings/ajax_validate_coupon.php', 'Company\Settings\Subscription::validateCoupon');

    $routes->match(['get', 'post'], 'settings/settlements', 'Company\Settings\Settlements::index');
    $routes->match(['get', 'post'], 'settings/settlements.php', 'Company\Settings\Settlements::index');

    $routes->match(['get', 'post'], 'settings/users', 'Company\Settings\Users::index');
    $routes->match(['get', 'post'], 'settings/users.php', 'Company\Settings\Users::index');
});

// Reseller Portal Routes
$routes->group('reseller', function ($routes) {
    $routes->match(['get', 'post'], '/', 'Reseller\Dashboard::index');
    $routes->match(['get', 'post'], 'index.php', 'Reseller\Dashboard::index');
    $routes->match(['get', 'post'], 'dashboard', 'Reseller\Dashboard::index');
    $routes->match(['get', 'post'], 'dashboard.php', 'Reseller\Dashboard::index');
    $routes->match(['get', 'post'], 'revert_to_company', 'Reseller\Dashboard::revertToCompany');
    $routes->match(['get', 'post'], 'revert_to_company.php', 'Reseller\Dashboard::revertToCompany');
    $routes->match(['get', 'post'], 'recharge', 'Reseller\Recharge::index');
    $routes->match(['get', 'post'], 'recharge.php', 'Reseller\Recharge::index');
    $routes->match(['get', 'post'], 'recharge_process', 'Reseller\Recharge::process');
    $routes->match(['get', 'post'], 'recharge_process.php', 'Reseller\Recharge::process');
    $routes->match(['get', 'post'], 'ajax_check_customer', 'Reseller\Ajax::checkCustomer');
    $routes->match(['get', 'post'], 'ajax_check_customer.php', 'Reseller\Ajax::checkCustomer');
    $routes->match(['get', 'post'], 'aload', 'Reseller\Ajax::aload');
    $routes->match(['get', 'post'], 'aload.php', 'Reseller\Ajax::aload');
    $routes->match(['get', 'post'], 'inventory', 'Reseller\Inventory::index');
    $routes->match(['get', 'post'], 'inventory.php', 'Reseller\Inventory::index');
    $routes->match(['get', 'post'], 'history', 'Reseller\History::index');
    $routes->match(['get', 'post'], 'history.php', 'Reseller\History::index');
    $routes->match(['get', 'post'], 'reports', 'Reseller\Reports::index');
    $routes->match(['get', 'post'], 'reports.php', 'Reseller\Reports::index');
    $routes->match(['get', 'post'], 'purchase_history', 'Reseller\PurchaseHistory::index');
    $routes->match(['get', 'post'], 'purchase_history.php', 'Reseller\PurchaseHistory::index');
    $routes->match(['get', 'post'], 'initiate_payment', 'Reseller\PurchaseHistory::initiatePayment');
    $routes->match(['get', 'post'], 'initiate_payment.php', 'Reseller\PurchaseHistory::initiatePayment');
    $routes->match(['get', 'post'], 'add_customer', 'Reseller\AddCustomer::index');
    $routes->match(['get', 'post'], 'add_customer.php', 'Reseller\AddCustomer::index');
    $routes->match(['get', 'post'], 'settings', 'Reseller\Settings::index');
    $routes->match(['get', 'post'], 'settings.php', 'Reseller\Settings::index');
    $routes->match(['get', 'post'], 'manage_customers', 'Reseller\ManageCustomers::index');
    $routes->match(['get', 'post'], 'manage_customers.php', 'Reseller\ManageCustomers::index');
    $routes->match(['get', 'post'], '(:segment)', 'Reseller\Dashboard::remap/$1');
});

// Customer Portal Routes
$routes->group('customer', function ($routes) {
    $routes->match(['get', 'post'], 'dashboard', 'Customer\Dashboard::index');
    $routes->match(['get', 'post'], 'dashboard.php', 'Customer\Dashboard::index');
    $routes->match(['get', 'post'], 'switch_back', 'Customer\Dashboard::switchBack');
    $routes->match(['get', 'post'], 'switch_back.php', 'Customer\Dashboard::switchBack');
    $routes->match(['get', 'post'], 'initiate_payment', 'Customer\Dashboard::remap/initiate_payment.php');
    $routes->match(['get', 'post'], 'initiate_payment.php', 'Customer\Dashboard::remap/initiate_payment.php');
    $routes->match(['get', 'post'], '(:segment)', 'Customer\Dashboard::remap/$1');
});

// Admin Routes
$routes->group('admin', ['filter' => 'auth:superadmin'], function ($routes) {
    $routes->get('dashboard', 'Admin\Dashboard::index');
    $routes->post('dashboard', 'Admin\Dashboard::index');

    // Companies Routes
    $routes->match(['get', 'post'], 'companies', 'Admin\Companies::index');
    $routes->match(['get', 'post'], 'companies.php', 'Admin\Companies::index');
    // VPN Routes
    $routes->get('vpn/dashboard', 'Admin\Vpn::dashboard');
    $routes->match(['get', 'post'], 'vpn/income', 'Admin\VpnIncome::index');
    $routes->match(['get', 'post'], 'vpn/tunnels', 'Admin\VpnTunnels::index');
    $routes->get('vpn/active-sessions', 'Admin\VpnActiveSessions::index');
    $routes->get('vpn/get-active-sessions', 'Admin\VpnActiveSessions::getActiveSessions');
    $routes->post('vpn/kick-session', 'Admin\VpnActiveSessions::kickSession');
    $routes->match(['get', 'post'], 'vpn/customers', 'Admin\VpnCustomers::index');
    $routes->match(['get', 'post'], 'vpn/vpn_edit_customer.php', 'Admin\VpnEditCustomer::index');
    $routes->match(['get', 'post'], 'vpn/vpn-edit-customer', 'Admin\VpnEditCustomer::index');
    $routes->match(['get', 'post'], 'vpn/customers/edit', 'Admin\VpnEditCustomer::index');
    $routes->match(['get', 'post'], 'vpn/vpn_manage_balance.php', 'Admin\VpnManageBalance::index');
    $routes->match(['get', 'post'], 'vpn/vpn-manage-balance', 'Admin\VpnManageBalance::index');
    $routes->match(['get', 'post'], 'vpn/customers/balance', 'Admin\VpnManageBalance::index');
    $routes->get('vpn/customers/delete/(:num)', 'Admin\VpnCustomers::delete/$1');
    $routes->match(['get', 'post'], 'vpn/routers', 'Admin\VpnRouters::index');
    $routes->match(['get', 'post'], 'vpn/routers/add', 'Admin\VpnAddRouter::index');
    $routes->match(['get', 'post'], 'vpn/vpn_add_router.php', 'Admin\VpnAddRouter::index');
    $routes->match(['get', 'post'], 'vpn/vpn_edit_router.php', 'Admin\VpnEditRouter::index');
    $routes->match(['get', 'post'], 'vpn/vpn-add-router', 'Admin\VpnAddRouter::index');
    $routes->match(['get', 'post'], 'vpn/routers/edit', 'Admin\VpnEditRouter::index');
    $routes->post('vpn/routers/store', 'Admin\VpnRouters::store');
    $routes->get('vpn/routers/edit/(:num)', 'Admin\VpnRouters::edit/$1');
    $routes->post('vpn/routers/update/(:num)', 'Admin\VpnRouters::update/$1');
    $routes->get('vpn/routers/delete/(:num)', 'Admin\VpnRouters::delete/$1');
    $routes->get('vpn/routers/test/(:num)', 'Admin\VpnRouters::testRouter/$1');
    $routes->match(['get', 'post'], 'vpn/setup-vps', 'Admin\VpnRouters::setupVps');
    $routes->match(['get', 'post'], 'vpn/packages', 'Admin\VpnPackages::index');
    $routes->get('vpn/packages/delete/(:num)', 'Admin\VpnPackages::delete/$1');
    $routes->match(['get', 'post'], 'vpn/settings.php', 'Admin\VpnSettings::index');
    $routes->match(['get', 'post'], 'vpn/settings', 'Admin\VpnSettings::index');
    $routes->match(['get', 'post'], 'vpn-settings', 'Admin\VpnSettings::index');
    // Domain Requests Routes
    $routes->match(['get', 'post'], 'domain-requests', 'Admin\DomainRequests::index');
    // Main Packages Routes
    $routes->match(['get', 'post'], 'packages', 'Admin\Packages::index');
    // Subscriptions Routes
    $routes->match(['get', 'post'], 'subscriptions', 'Admin\Subscriptions::index');
    $routes->match(['get', 'post'], 'subscriptions.php', 'Admin\Subscriptions::index');
    // Coupons Routes
    $routes->match(['get', 'post'], 'coupons', 'Admin\Coupons::index');
    // Services Shop Routes
    $routes->get('services/add', 'Admin\Services::add');
    $routes->match(['get', 'post'], 'services', 'Admin\Services::index');
    // Service Orders Routes
    $routes->match(['get', 'post'], 'service-orders', 'Admin\ServiceOrders::index');
    // Platform Earnings Routes
    $routes->match(['get', 'post'], 'earnings', 'Admin\Earnings::index');
    // Company Settlements Routes
    $routes->match(['get', 'post'], 'settlements', 'Admin\Settlements::index');
    // Manual Payment Gateways Routes
    $routes->match(['get', 'post'], 'payment-gateways', 'Admin\PaymentGateways::index');
    // UddoktaPay Automated Gateway Routes
    $routes->match(['get', 'post'], 'uddoktapay-settings', 'Admin\UddoktapaySettings::index');
    // PipraPay (pay.nur-lab.com) Automated Gateway Routes
    $routes->match(['get', 'post'], 'piprapay-settings', 'Admin\PiprapaySettings::index');
    // Staff & Admin Users Routes
    $routes->get('staff/add', 'Admin\Staff::add');
    $routes->match(['get', 'post'], 'staff', 'Admin\Staff::index');
    // Support Tickets Routes
    $routes->get('support-tickets', 'Admin\SupportTickets::index');
    $routes->match(['get', 'post'], 'support-tickets/view/(:num)', 'Admin\SupportTickets::view/$1');
    // System Announcements Routes
    $routes->match(['get', 'post'], 'announcements', 'Admin\Announcements::index');
    // SMS Settings Routes
    $routes->match(['get', 'post'], 'sms-settings', 'Admin\SmsSettings::index');
    $routes->match(['get', 'post'], 'sms_settings.php', 'Admin\SmsSettings::index');
    // SMS Recharge Requests Routes
    $routes->match(['get', 'post'], 'sms-requests', 'Admin\SmsRequests::index');
    // SMS Activity Logs Routes
    $routes->match(['get', 'post'], 'sms-logs', 'Admin\SmsLogs::index');
    // SMS Automations Routes
    $routes->match(['get', 'post'], 'sms-automations', 'Admin\SmsAutomations::index');
    // Notification Center Routes
    $routes->match(['get', 'post'], 'notifications', 'Admin\Notifications::index');
    // Frontend CMS Routes
    $routes->match(['get', 'post'], 'cms/landing', 'Admin\CmsLanding::index');
    $routes->match(['get', 'post'], 'cms/slides', 'Admin\CmsLanding::slides');
    $routes->match(['get', 'post'], 'cms/features', 'Admin\CmsLanding::features');
    $routes->match(['get', 'post'], 'cms/services', 'Admin\CmsLanding::services');
    $routes->match(['get', 'post'], 'cms/testimonials', 'Admin\CmsLanding::testimonials');
    $routes->match(['get', 'post'], 'cms/faqs', 'Admin\CmsLanding::faqs');
    $routes->match(['get', 'post'], 'cms/footer', 'Admin\CmsLanding::footer');
    $routes->match(['get', 'post'], 'cms/seo', 'Admin\CmsLanding::seo');
    // System Popups Routes
    $routes->match(['get', 'post'], 'cms/popups', 'Admin\CmsPopups::index');
    // Media Library Routes
    $routes->match(['get', 'post'], 'media-library', 'Admin\MediaLibrary::index');
    // Tutorial Videos Routes
    $routes->match(['get', 'post'], 'tutorials', 'Admin\Tutorials::index');
    // Global Portal Links & System Settings Routes
    $routes->match(['get', 'post'], 'settings', 'Admin\Settings::index');
    $routes->match(['get', 'post'], 'active-sessions', 'Admin\AdminActiveSessions::index');
    $routes->match(['get', 'post'], 'active-sessions/terminate/(:any)', 'Admin\AdminActiveSessions::terminate/$1');
    $routes->match(['get', 'post'], 'profile', 'Admin\Profile::index');
    $routes->match(['get', 'post'], 'general-settings', 'Admin\GeneralSettings::index');
    $routes->match(['get', 'post'], 'smtp-settings', 'Admin\SmtpSettings::index');
    $routes->match(['get', 'post'], 'notification-settings', 'Admin\NotificationSettings::index');
    $routes->match(['get', 'post'], 'ntp-settings', 'Admin\NtpSettings::index');
    // Project File Manager Routes
    $routes->match(['get', 'post'], 'file-manager', 'Admin\FileManager::index');
    // System Update Routes
    $routes->match(['get', 'post'], 'system-update', 'Admin\SystemUpdate::index');
    // Server Status & System Diagnostics Routes
    $routes->match(['get', 'post'], 'server-status', 'Admin\ServerStatus::index');
    // Live Chat Routes
    $routes->match(['get', 'post'], 'live-chat', 'Admin\LiveChat::index');
    $routes->match(['get', 'post'], 'live-chat/api', 'Admin\LiveChat::api');
    // Telegram Chat Routes
    $routes->match(['get', 'post'], 'telegram-chat', 'Admin\TelegramChat::index');
    // WhatsApp Support Routes
    $routes->match(['get', 'post'], 'whatsapp', 'Admin\WhatsApp::index');
    // Tawk.to Chat Widget Routes
    $routes->match(['get', 'post'], 'tawkto', 'Admin\Tawkto::index');
    // System Cron Jobs Routes
    $routes->match(['get', 'post'], 'cron', 'Admin\Cron::index');
    $routes->match(['get', 'post'], 'cron.php', 'Admin\Cron::index');
    $routes->match(['get', 'post'], 'vpn_cron_settings.php', 'Admin\VpnCronSettings::index');
    $routes->match(['get', 'post'], 'vpn-cron-settings', 'Admin\VpnCronSettings::index');
    // Login As & Revert Routes
    $routes->match(['get', 'post'], 'login_as.php', 'Admin\LoginAs::index');
    $routes->match(['get', 'post'], 'login-as', 'Admin\LoginAs::index');
    $routes->match(['get', 'post'], 'revert_to_admin.php', 'Admin\LoginAs::revert');
    $routes->match(['get', 'post'], 'revert_to_admin', 'Admin\LoginAs::revert');
    $routes->match(['get', 'post'], 'revert-to-admin', 'Admin\LoginAs::revert');
    $routes->match(['get', 'post'], 'companies/revert', 'Admin\LoginAs::revert');
    // Admin Logout Routes
    $routes->match(['get', 'post'], 'logout', 'Auth::logout');
    $routes->match(['get', 'post'], 'logout.php', 'Auth::logout');
});

$routes->match(['get', 'post'], 'admin/revert_to_admin.php', 'Admin\LoginAs::revert');
$routes->match(['get', 'post'], 'admin/revert_to_admin', 'Admin\LoginAs::revert');
$routes->match(['get', 'post'], 'admin/companies/revert', 'Admin\LoginAs::revert');

$routes->match(['get', 'post'], 'api/admin/(:segment)', 'Admin\Api::handle/$1');
$routes->match(['get', 'post'], 'company/api/(:any)', 'Company\Api::handle/$1');
$routes->match(['get', 'post'], 'company/api/(:segment)', 'Company\Api::handle/$1');

// Company Panel Routes Group
$routes->group('company', function ($routes) {
    $routes->match(['get', 'post'], 'dashboard', 'Company\Dashboard::index');
    $routes->match(['get', 'post'], 'dashboard.php', 'Company\Dashboard::index');
    $routes->match(['get', 'post'], 'resellers', 'Company\Resellers::index');
    $routes->match(['get', 'post'], 'resellers.php', 'Company\Resellers::index');
    $routes->match(['get', 'post'], 'resellers/billing', 'Company\Resellers::billing');
    $routes->match(['get', 'post'], 'resellers/custom_rates', 'Company\Resellers::custom_rates');
    $routes->match(['get', 'post'], 'resellers/login_as', 'Company\Resellers::login_as');
    $routes->match(['get', 'post'], 'customers', 'Company\Customers::index');
    $routes->match(['get', 'post'], 'customers.php', 'Company\Customers::index');
    $routes->match(['get', 'post'], 'routers', 'Company\Routers::index');
    $routes->match(['get', 'post'], 'routers.php', 'Company\Routers::index');
    $routes->match(['get', 'post'], 'branches', 'Company\Branches::index');
    $routes->match(['get', 'post'], 'branches.php', 'Company\Branches::index');
    $routes->match(['get', 'post'], 'billing', 'Company\Billing::index');
    $routes->match(['get', 'post'], 'billing.php', 'Company\Billing::index');
    $routes->match(['get', 'post'], 'recharge', 'Company\Recharge::index');
    $routes->match(['get', 'post'], 'recharge.php', 'Company\Recharge::index');
    $routes->match(['get', 'post'], 'recharge_history', 'Company\RechargeHistory::index');
    $routes->match(['get', 'post'], 'recharge_history.php', 'Company\RechargeHistory::index');
    $routes->match(['get', 'post'], 'reports', 'Company\Reports::index');
    $routes->match(['get', 'post'], 'reports.php', 'Company\Reports::index');
    $routes->match(['get', 'post'], 'inventory', 'Company\Inventory::index');
    $routes->match(['get', 'post'], 'inventory.php', 'Company\Inventory::index');
    $routes->match(['get', 'post'], 'staff', 'Company\Staff::index');
    $routes->match(['get', 'post'], 'staff.php', 'Company\Staff::index');
    $routes->match(['get', 'post'], 'support', 'Company\Support::index');
    $routes->match(['get', 'post'], 'support.php', 'Company\Support::index');
    $routes->match(['get', 'post'], 'tools', 'Company\Tools::index');
    $routes->match(['get', 'post'], 'tools.php', 'Company\Tools::index');
    $routes->match(['get', 'post'], 'vouchers', 'Company\Vouchers::index');
    $routes->match(['get', 'post'], 'vouchers.php', 'Company\Vouchers::index');
    $routes->match(['get', 'post'], 'documents', 'Company\Documents::index');
    $routes->match(['get', 'post'], 'documents.php', 'Company\Documents::index');
    $routes->match(['get', 'post'], 'network_diagram', 'Company\NetworkDiagram::index');
    $routes->match(['get', 'post'], 'network_diagram.php', 'Company\NetworkDiagram::index');
    $routes->match(['get', 'post'], 'olt', 'Company\Olt::index');
    $routes->match(['get', 'post'], 'olt.php', 'Company\Olt::index');
    $routes->match(['get', 'post'], 'announcement', 'Company\Announcement::index');
    $routes->match(['get', 'post'], 'announcement.php', 'Company\Announcement::index');
    $routes->match(['get', 'post'], 'sms', 'Company\Sms::index');
    $routes->match(['get', 'post'], 'sms.php', 'Company\Sms::index');
    $routes->match(['get', 'post'], 'api/(:segment)', 'Company\Api::handle/$1');
    $routes->match(['get', 'post'], 'buy_services', 'Company\BuyServices::index');
    $routes->match(['get', 'post'], 'buy_services.php', 'Company\BuyServices::index');

    // VPN Routes
    $routes->match(['get', 'post'], 'vpn_dashboard', 'Company\VpnDashboard::index');
    $routes->match(['get', 'post'], 'vpn_dashboard.php', 'Company\VpnDashboard::index');
    $routes->match(['get', 'post'], 'vpn/dashboard', 'Company\VpnDashboard::index');

    $routes->match(['get', 'post'], 'vpn_my_vpns', 'Company\VpnMyVpns::index');
    $routes->match(['get', 'post'], 'vpn_my_vpns.php', 'Company\VpnMyVpns::index');
    $routes->match(['get', 'post'], 'vpn/my_vpns', 'Company\VpnMyVpns::index');
    $routes->match(['get', 'post'], 'vpn/my-vpns', 'Company\VpnMyVpns::index');

    $routes->match(['get', 'post'], 'vpn_renew_process', 'Company\VpnRenewProcess::index');
    $routes->match(['get', 'post'], 'vpn_renew_process.php', 'Company\VpnRenewProcess::index');
    $routes->match(['get', 'post'], 'vpn/renew_process', 'Company\VpnRenewProcess::index');
    $routes->match(['get', 'post'], 'vpn/renew_process.php', 'Company\VpnRenewProcess::index');

    $routes->match(['get', 'post'], 'vpn_buy_package', 'Company\VpnBuyPackage::index');
    $routes->match(['get', 'post'], 'vpn_buy_package.php', 'Company\VpnBuyPackage::index');
    $routes->match(['get', 'post'], 'vpn/buy_package', 'Company\VpnBuyPackage::index');
    $routes->match(['get', 'post'], 'vpn/buy-package', 'Company\VpnBuyPackage::index');

    $routes->match(['get', 'post'], 'vpn_order_port', 'Company\VpnOrderPort::index');
    $routes->match(['get', 'post'], 'vpn_order_port.php', 'Company\VpnOrderPort::index');
    $routes->match(['get', 'post'], 'vpn/order_port', 'Company\VpnOrderPort::index');
    $routes->match(['get', 'post'], 'vpn/order-port', 'Company\VpnOrderPort::index');

    $routes->match(['get', 'post'], 'vpn_payments', 'Company\VpnPayments::index');
    $routes->match(['get', 'post'], 'vpn_payments.php', 'Company\VpnPayments::index');
    $routes->match(['get', 'post'], 'vpn/payments', 'Company\VpnPayments::index');

    $routes->match(['get', 'post'], 'vpn_wallet', 'Company\VpnWallet::index');
    $routes->match(['get', 'post'], 'vpn_wallet.php', 'Company\VpnWallet::index');
    $routes->match(['get', 'post'], 'vpn/wallet', 'Company\VpnWallet::index');
    $routes->match(['get', 'post'], 'vpn/wallet.php', 'Company\VpnWallet::index');

    // Mikrotik Subfolder Routes
    $routes->match(['get', 'post'], 'mikrotik/interfaces', 'Company\Mikrotik\Interfaces::index');
    $routes->match(['get', 'post'], 'mikrotik/interfaces.php', 'Company\Mikrotik\Interfaces::index');
    $routes->match(['get', 'post'], 'mikrotik/dns', 'Company\Mikrotik\Dns::index');
    $routes->match(['get', 'post'], 'mikrotik/dns.php', 'Company\Mikrotik\Dns::index');
    $routes->match(['get', 'post'], 'mikrotik/pools', 'Company\Mikrotik\Pools::index');
    $routes->match(['get', 'post'], 'mikrotik/pools.php', 'Company\Mikrotik\Pools::index');
    $routes->match(['get', 'post'], 'mikrotik/routes', 'Company\Mikrotik\Routes::index');
    $routes->match(['get', 'post'], 'mikrotik/routes.php', 'Company\Mikrotik\Routes::index');
    $routes->match(['get', 'post'], 'mikrotik/terminal', 'Company\Mikrotik\Terminal::index');
    $routes->match(['get', 'post'], 'mikrotik/terminal.php', 'Company\Mikrotik\Terminal::index');

    // Hotspot Subfolder Routes
    $routes->match(['get', 'post'], 'hotspot/active', 'Company\Hotspot\Active::index');
    $routes->match(['get', 'post'], 'hotspot/active.php', 'Company\Hotspot\Active::index');

    $routes->match(['get', 'post'], 'hotspot/bindings', 'Company\Hotspot\Bindings::index');
    $routes->match(['get', 'post'], 'hotspot/bindings/index.php', 'Company\Hotspot\Bindings::index');
    $routes->match(['get', 'post'], 'hotspot/bindings/add', 'Company\Hotspot\Bindings::add');
    $routes->match(['get', 'post'], 'hotspot/bindings/add.php', 'Company\Hotspot\Bindings::add');
    $routes->match(['get', 'post'], 'hotspot/bindings/edit', 'Company\Hotspot\Bindings::edit');
    $routes->match(['get', 'post'], 'hotspot/bindings/edit.php', 'Company\Hotspot\Bindings::edit');

    $routes->match(['get', 'post'], 'hotspot/cookies', 'Company\Hotspot\Cookies::index');
    $routes->match(['get', 'post'], 'hotspot/cookies.php', 'Company\Hotspot\Cookies::index');
    $routes->match(['get', 'post'], 'hotspot/download_template', 'Company\Hotspot\DownloadTemplate::index');
    $routes->match(['get', 'post'], 'hotspot/download_template.php', 'Company\Hotspot\DownloadTemplate::index');
    $routes->match(['get', 'post'], 'hotspot/preview', 'Company\Hotspot\DownloadTemplate::preview');
    $routes->match(['get', 'post'], 'hotspot/preview.php', 'Company\Hotspot\DownloadTemplate::preview');
    $routes->match(['get', 'post'], 'hotspot/edit_template', 'Company\Hotspot\DownloadTemplate::editTemplate');
    $routes->match(['get', 'post'], 'hotspot/edit_template.php', 'Company\Hotspot\DownloadTemplate::editTemplate');
    $routes->match(['get', 'post'], 'hotspot/hosts', 'Company\Hotspot\Hosts::index');
    $routes->match(['get', 'post'], 'hotspot/hosts.php', 'Company\Hotspot\Hosts::index');

    $routes->match(['get', 'post'], 'hotspot/profiles', 'Company\Hotspot\Profiles::index');
    $routes->match(['get', 'post'], 'hotspot/profiles/index.php', 'Company\Hotspot\Profiles::index');
    $routes->match(['get', 'post'], 'hotspot/profiles/add', 'Company\Hotspot\Profiles::add');
    $routes->match(['get', 'post'], 'hotspot/profiles/add.php', 'Company\Hotspot\Profiles::add');
    $routes->match(['get', 'post'], 'hotspot/profiles/edit', 'Company\Hotspot\Profiles::edit');
    $routes->match(['get', 'post'], 'hotspot/profiles/edit.php', 'Company\Hotspot\Profiles::edit');

    $routes->match(['get', 'post'], 'hotspot/users', 'Company\Hotspot\Users::index');
    $routes->match(['get', 'post'], 'hotspot/users/index.php', 'Company\Hotspot\Users::index');
    $routes->match(['get', 'post'], 'hotspot/users/add', 'Company\Hotspot\Users::add');
    $routes->match(['get', 'post'], 'hotspot/users/add.php', 'Company\Hotspot\Users::add');
    $routes->match(['get', 'post'], 'hotspot/users/edit', 'Company\Hotspot\Users::edit');
    $routes->match(['get', 'post'], 'hotspot/users/edit.php', 'Company\Hotspot\Users::edit');

    // PPPoE Subfolder Routes
    $routes->match(['get', 'post'], 'pppoe/active', 'Company\Pppoe\Active::index');
    $routes->match(['get', 'post'], 'pppoe/active.php', 'Company\Pppoe\Active::index');

    $routes->match(['get', 'post'], 'pppoe/profiles', 'Company\Pppoe\Profiles::index');
    $routes->match(['get', 'post'], 'pppoe/profiles/index.php', 'Company\Pppoe\Profiles::index');
    $routes->match(['get', 'post'], 'pppoe/profiles/add', 'Company\Pppoe\Profiles::add');
    $routes->match(['get', 'post'], 'pppoe/profiles/add.php', 'Company\Pppoe\Profiles::add');
    $routes->match(['get', 'post'], 'pppoe/profiles/edit', 'Company\Pppoe\Profiles::edit');
    $routes->match(['get', 'post'], 'pppoe/profiles/edit.php', 'Company\Pppoe\Profiles::edit');

    $routes->match(['get', 'post'], 'pppoe/secrets', 'Company\Pppoe\Secrets::index');
    $routes->match(['get', 'post'], 'pppoe/secrets/index.php', 'Company\Pppoe\Secrets::index');
    $routes->match(['get', 'post'], 'pppoe/secrets/add', 'Company\Pppoe\Secrets::add');
    $routes->match(['get', 'post'], 'pppoe/secrets/add.php', 'Company\Pppoe\Secrets::add');
    $routes->match(['get', 'post'], 'pppoe/secrets/edit', 'Company\Pppoe\Secrets::edit');
    $routes->match(['get', 'post'], 'pppoe/secrets/edit.php', 'Company\Pppoe\Secrets::edit');

    // OLT Subfolder Routes
    $routes->match(['get', 'post'], 'olt/onus', 'Company\Olt\Onus::index');
    $routes->match(['get', 'post'], 'olt/onus.php', 'Company\Olt\Onus::index');

    // Settings Subfolder Routes
    $routes->match(['get', 'post'], 'settings/general', 'Company\Settings\General::index');
    $routes->match(['get', 'post'], 'settings/general.php', 'Company\Settings\General::index');
    $routes->match(['get', 'post'], 'settings/payment_gateways', 'Company\Settings\PaymentGateways::index');
    $routes->match(['get', 'post'], 'settings/payment_gateways.php', 'Company\Settings\PaymentGateways::index');
    $routes->match(['get', 'post'], 'settings/portal_links', 'Company\Settings\PortalLinks::index');
    $routes->match(['get', 'post'], 'settings/portal_links.php', 'Company\Settings\PortalLinks::index');
    $routes->match(['get', 'post'], 'settings/pwa', 'Company\Settings\Pwa::index');
    $routes->match(['get', 'post'], 'settings/pwa.php', 'Company\Settings\Pwa::index');
    $routes->match(['get', 'post'], 'settings/roles', 'Company\Settings\Roles::index');
    $routes->match(['get', 'post'], 'settings/roles.php', 'Company\Settings\Roles::index');
    $routes->match(['get', 'post'], 'settings/settlements', 'Company\Settings\Settlements::index');
    $routes->match(['get', 'post'], 'settings/settlements.php', 'Company\Settings\Settlements::index');
    $routes->match(['get', 'post'], 'settings/subscription', 'Company\Settings\Subscription::index');
    $routes->match(['get', 'post'], 'settings/subscription.php', 'Company\Settings\Subscription::index');
    $routes->match(['get', 'post'], 'settings/users', 'Company\Settings\Users::index');
    $routes->match(['get', 'post'], 'settings/users.php', 'Company\Settings\Users::index');
    $routes->match(['get', 'post'], 'sms/recharge', 'Company\Sms::recharge');
    $routes->match(['get', 'post'], 'sms/recharge.php', 'Company\Sms::recharge');
    $routes->match(['get', 'post'], 'sms/send', 'Company\Sms::send');
    $routes->match(['get', 'post'], 'sms/send.php', 'Company\Sms::send');
    $routes->match(['get', 'post'], 'sms/logs', 'Company\Sms::logs');
    $routes->match(['get', 'post'], 'sms/logs.php', 'Company\Sms::logs');
    $routes->match(['get', 'post'], 'sms/automation', 'Company\Sms::automation');
    $routes->match(['get', 'post'], 'sms/automation.php', 'Company\Sms::automation');
});

// Customer Portal Routes
$routes->group('customer', function ($routes) {
    $routes->match(['get', 'post'], 'dashboard', 'Customer\Dashboard::index');
    $routes->match(['get', 'post'], 'dashboard.php', 'Customer\Dashboard::index');
    $routes->match(['get', 'post'], 'index.php', 'Customer\Dashboard::index');
    $routes->match(['get', 'post'], 'switch_back', 'Customer\Dashboard::switchBack');
    $routes->match(['get', 'post'], 'switch_back.php', 'Customer\Dashboard::switchBack');
    $routes->match(['get', 'post'], '(:segment)', 'Customer\Dashboard::_remap/$1');
    $routes->match(['get', 'post'], '(:segment).php', 'Customer\Dashboard::_remap/$1');
});

// Reseller Portal Routes
$routes->group('reseller', function ($routes) {
    $routes->match(['get', 'post'], 'dashboard', 'Reseller\Dashboard::index');
    $routes->match(['get', 'post'], 'dashboard.php', 'Reseller\Dashboard::index');
    $routes->match(['get', 'post'], 'index.php', 'Reseller\Dashboard::index');
    $routes->match(['get', 'post'], 'revert_to_company', 'Reseller\Dashboard::revertToCompany');
    $routes->match(['get', 'post'], 'revert_to_company.php', 'Reseller\Dashboard::revertToCompany');
    $routes->match(['get', 'post'], '(:segment)', 'Reseller\Dashboard::_remap/$1');
    $routes->match(['get', 'post'], '(:segment).php', 'Reseller\Dashboard::_remap/$1');
});

// Legacy Admin Redirection
$routes->addRedirect('admin/companies.php', 'admin/companies');
$routes->addRedirect('admin/dashboard.php', 'admin/dashboard');
$routes->addRedirect('admin/packages.php', 'admin/packages');
$routes->addRedirect('admin/subscriptions.php', 'admin/subscriptions');
$routes->addRedirect('admin/coupons.php', 'admin/coupons');
$routes->addRedirect('admin/earnings.php', 'admin/earnings');
$routes->addRedirect('admin/settlements.php', 'admin/settlements');
$routes->addRedirect('admin/payment_gateways.php', 'admin/payment-gateways');
$routes->addRedirect('admin/uddoktapay_settings.php', 'admin/uddoktapay-settings');
$routes->addRedirect('admin/piprapay_settings.php', 'admin/piprapay-settings');
$routes->addRedirect('admin/staff.php', 'admin/staff');
$routes->addRedirect('admin/support_tickets.php', 'admin/support-tickets');
$routes->addRedirect('admin/support_view.php', 'admin/support-tickets/view');
$routes->addRedirect('admin/announcement.php', 'admin/announcements');
$routes->addRedirect('admin/sms_requests.php', 'admin/sms-requests');
$routes->addRedirect('admin/sms_logs.php', 'admin/sms-logs');
$routes->addRedirect('admin/sms_automations.php', 'admin/sms-automations');
$routes->addRedirect('admin/sms_settings.php', 'admin/sms-settings');
$routes->addRedirect('admin/notifications.php', 'admin/notifications');
$routes->addRedirect('admin/cms_landing.php', 'admin/cms/landing');
$routes->addRedirect('admin/cms_slides.php', 'admin/cms/landing?tab=hero_slides');
$routes->addRedirect('admin/cms_features.php', 'admin/cms/landing?tab=features');
$routes->addRedirect('admin/cms_testimonials.php', 'admin/cms/landing?tab=testimonials');
$routes->addRedirect('admin/cms_faqs.php', 'admin/cms/landing?tab=faqs');
$routes->addRedirect('admin/cms_footer.php', 'admin/cms/landing?tab=footer');
$routes->addRedirect('admin/cms_seo.php', 'admin/cms/landing?tab=seo');
$routes->addRedirect('admin/cms_popups.php', 'admin/cms/popups');
$routes->addRedirect('admin/media_library.php', 'admin/media-library');
$routes->addRedirect('admin/tutorials.php', 'admin/tutorials');
$routes->addRedirect('admin/portal_links.php', 'admin/portal-links');
$routes->addRedirect('admin/settings.php', 'admin/settings');
$routes->addRedirect('admin/system_setting.php', 'admin/settings');
$routes->addRedirect('admin/system-settings', 'admin/settings');
$routes->addRedirect('admin/file_manager.php', 'admin/file-manager');
$routes->addRedirect('admin/system_update.php', 'admin/system-update');
$routes->addRedirect('admin/live_chat.php', 'admin/live-chat');
$routes->addRedirect('admin/telegram_chat.php', 'admin/telegram-chat');
$routes->addRedirect('admin/whatsapp.php', 'admin/whatsapp');
$routes->addRedirect('admin/tawkto.php', 'admin/tawkto');
$routes->addRedirect('admin/cron.php', 'admin/cron');
$routes->addRedirect('admin/service_list.php', 'admin/services');
$routes->addRedirect('admin/service_orders.php', 'admin/service-orders');
$routes->addRedirect('admin/domain_requests.php', 'admin/domain-requests');
$routes->addRedirect('admin/vpn_dashboard.php', 'admin/vpn/dashboard');
$routes->addRedirect('admin/vpn_income.php', 'admin/vpn/income');
$routes->addRedirect('admin/vpn_tunnels.php', 'admin/vpn/tunnels');
$routes->addRedirect('admin/vpn_active_sessions.php', 'admin/vpn/active-sessions');
$routes->addRedirect('admin/vpn_customers.php', 'admin/vpn/customers');
$routes->addRedirect('admin/vpn_routers.php', 'admin/vpn/routers');
$routes->addRedirect('admin/vpn_packages.php', 'admin/vpn/packages');
$routes->addRedirect('admin/vpn_add_router.php', 'admin/vpn/routers/add');
$routes->addRedirect('admin/vpn_edit_router.php', 'admin/vpn/routers/edit');
$routes->addRedirect('admin/announcement', 'admin/announcements');
$routes->addRedirect('admin/vpn-dashboard', 'admin/vpn/dashboard');
$routes->addRedirect('admin/vpn-tunnels', 'admin/vpn/tunnels');
$routes->addRedirect('admin/vpn-customers', 'admin/vpn/customers');
$routes->addRedirect('admin/vpn-packages', 'admin/vpn/packages');
$routes->addRedirect('admin/vpn-settings', 'admin/vpn/settings');

$routes->addRedirect('admin/vpn/vpn_dashboard.php', 'admin/vpn/dashboard');
$routes->addRedirect('admin/vpn/vpn_income.php', 'admin/vpn/income');
$routes->addRedirect('admin/vpn/vpn_tunnels.php', 'admin/vpn/tunnels');
$routes->addRedirect('admin/vpn/vpn_active_sessions.php', 'admin/vpn/active-sessions');
$routes->addRedirect('admin/vpn/vpn_customers.php', 'admin/vpn/customers');
$routes->addRedirect('admin/vpn/vpn_routers.php', 'admin/vpn/routers');
$routes->addRedirect('admin/vpn/vpn_packages.php', 'admin/vpn/packages');
$routes->addRedirect('admin/vpn/vpn_settings.php', 'admin/vpn/settings');



$routes->addRedirect('company/sms-recharge', 'company/sms/recharge');

$routes->addRedirect('admin', 'admin/dashboard');



