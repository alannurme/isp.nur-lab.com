<?php
require_once __DIR__ . '/db.php';

function migrateLegacyInvoices($db)
{
    // Check if there are any legacy records to migrate
    try {
        $legacy_check = $db->fetchOne("SELECT COUNT(*) as count FROM purchase_history WHERE invoice_id IS NULL");
        if (!$legacy_check || (int)$legacy_check['count'] === 0) {
            return;
        }

        $legacy_groups = $db->fetchAll("
            SELECT company_id, reseller_name, batch_id, 
                   SUM(total_price) as total_amount, 
                   SUM(paid_amount) as total_paid,
                   MAX(date) as created_at
            FROM purchase_history 
            WHERE invoice_id IS NULL 
            GROUP BY company_id, reseller_name, batch_id
        ");

        foreach ($legacy_groups as $group) {
            $date_val = $group['created_at'] ?? date("Y-m-d H:i:s");
            $date_str = date("Ymd", strtotime($date_val));
            $invoice_no = "INV-LEG-" . $date_str . "-" . strtoupper(substr(md5(uniqid()), 0, 4));
            $share_token = bin2hex(random_bytes(16));
            $status = ($group['total_paid'] >= $group['total_amount']) ? 'paid' : ($group['total_paid'] > 0 ? 'partial' : 'unpaid');

            // Insert into reseller_invoices
            $db->exec(
                "INSERT INTO reseller_invoices (company_id, reseller_name, invoice_no, total_amount, paid_amount, status, share_token, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [$group['company_id'], $group['reseller_name'], $invoice_no, $group['total_amount'], $group['total_paid'], $status, $share_token, $date_val]
            );
            $invoice_id = $db->lastInsertId();

            // Link old records to new invoice
            $db->exec(
                "UPDATE purchase_history SET invoice_id = ? WHERE company_id = ? AND reseller_name = ? AND batch_id = ?",
                [$invoice_id, $group['company_id'], $group['reseller_name'], $group['batch_id']]
            );
        }
    } catch (Exception $e) {
        error_log("Legacy Invoice Migration Error: " . $e->getMessage());
    }
}

function runDetailedSchemaMigration($silent = true)
{
    $schema_version = '2026120201'; // Replaced ZiniPay with PipraPay (pay.nur-lab.com) & auto-dropped ZiniPay DB fields
    $db = Database::getInstance();

    // Early return if already initialized to the current version
    if (!isset($_GET['force_migration'])) {
        try {
            $current_ver = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'schema_version'");
            if ($current_ver && (int)$current_ver['setting_value'] >= $schema_version) {
                 return;
            }
        } catch (Exception $e) {
            // Settings table probably doesn't exist yet, proceed with initialization
        }
    }
    if (!$silent) {
        echo "<ul style='font-size: 13px; color: #666;'>";
        echo "<li>Starting schema initialization...</li>";
        flush();
    }

    // 1. Super Admin Table
    $db->exec("CREATE TABLE IF NOT EXISTS admins (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(191) NOT NULL UNIQUE,
        password TEXT NOT NULL,
        email TEXT,
        role VARCHAR(255) DEFAULT 'manager', -- superadmin, manager
        photo TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 2. Companies Table
    $adminCols = $db->getTableColumns('admins');
    if (!in_array('role', $adminCols)) {
        $db->exec("ALTER TABLE admins ADD COLUMN role VARCHAR(255) DEFAULT 'manager'");
        // Ensure the initial admin is a superadmin
        $db->exec("UPDATE admins SET role = 'superadmin' WHERE username = 'admin'");
    }
    if (!in_array('photo', $adminCols)) {
        $db->exec("ALTER TABLE admins ADD COLUMN photo TEXT");
    }

    // Remember Tokens Table
    $db->exec("CREATE TABLE IF NOT EXISTS remember_tokens (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        user_id INTEGER,
        admin_id INTEGER,
        selector VARCHAR(255) UNIQUE,
        validator_hash TEXT,
        expires_at DATETIME,
        user_agent TEXT,
        ip TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS companies (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_name TEXT NOT NULL,
        contact_person TEXT,
        email VARCHAR(191) UNIQUE,
        phone TEXT,
        address TEXT,
        status VARCHAR(191) DEFAULT 'active', -- active, suspended
        alert_sms_enabled INTEGER DEFAULT 0,
        alert_sms_hours INTEGER DEFAULT 24,
        alert_sms_template VARCHAR(255) DEFAULT 'Dear Customer, your internet validity will expire in {hours} hours. Please recharge.',
        welcome_sms_enabled INTEGER DEFAULT 0,
        welcome_sms_template TEXT,
        recharge_sms_enabled INTEGER DEFAULT 0,
        recharge_sms_template TEXT,
        alert_sms_targets VARCHAR(50) DEFAULT 'both',
        welcome_sms_targets VARCHAR(50) DEFAULT 'both',
        recharge_sms_targets VARCHAR(50) DEFAULT 'both',
        router_offline_sms_enabled INTEGER DEFAULT 0,
        router_offline_sms_threshold INTEGER DEFAULT 5,
        router_offline_sms_template TEXT,
        timezone VARCHAR(191) DEFAULT 'Asia/Dhaka',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 3. Subscriptions Table
    $db->exec("CREATE TABLE IF NOT EXISTS subscriptions (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        package_id INTEGER, -- Optional link to original package
        plan_name TEXT NOT NULL,
        price DECIMAL(10,2),
        start_date DATE,
        end_date DATE,
        max_users INTEGER DEFAULT 0, -- Total User Limit (Deprecating slowly)
        max_pppoe_users INTEGER DEFAULT 0,
        max_hotspot_users INTEGER DEFAULT 0,
        max_resellers INTEGER DEFAULT 0,
        max_routers INTEGER DEFAULT 0,
        status VARCHAR(191) DEFAULT 'active', -- active, expired, cancelled
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 3.5 Packages Table (New)
    $db->exec("CREATE TABLE IF NOT EXISTS packages (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(191) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        duration_days INTEGER NOT NULL, -- e.g., 30
        max_users INTEGER DEFAULT 0, -- 0 for unlimited
        max_pppoe_users INTEGER DEFAULT 0,
        max_hotspot_users INTEGER DEFAULT 0,
        max_resellers INTEGER DEFAULT 0,
        max_routers INTEGER DEFAULT 0,
        description TEXT,
        duration_unit TEXT, -- day, month, year
        duration_value INTEGER,
        setup_fee DECIMAL(10,2) DEFAULT 0,
        discount DECIMAL(10,2) DEFAULT 0,
        yearly_price DECIMAL(10,2) DEFAULT 0
    )");

    // 3.6 Package Features Table
    $db->exec("CREATE TABLE IF NOT EXISTS package_features (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL
    )");

    // 3.7 Package Feature Mappings Table
    $db->exec("CREATE TABLE IF NOT EXISTS package_feature_mappings (
        package_id INTEGER NOT NULL,
        feature_id INTEGER NOT NULL,
        status VARCHAR(50) DEFAULT 'hide',
        PRIMARY KEY (package_id, feature_id)
    )");

    // 4. Global Settings Table
    $db->exec("CREATE TABLE IF NOT EXISTS settings (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(191) NOT NULL UNIQUE,
        setting_value TEXT
    )");

    // 5. Frontend Sections (New Modular System)
    $db->exec("CREATE TABLE IF NOT EXISTS frontend_sections (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        section_type TEXT NOT NULL, -- hero, about, packages, features, contact
        title TEXT,
        subtitle TEXT,
        content TEXT, -- JSON blob for granular settings
        bg_image TEXT,
        sort_order INTEGER DEFAULT 0,
        is_active INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // --- MIGRATIONS ---
    // Check if 'package_id' exists in subscriptions
    $cols = $db->getTableColumns('subscriptions');
    $has_package_id = in_array('package_id', $cols);
    $has_max_users = in_array('max_users', $cols);

    if (!$has_package_id) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN package_id INTEGER");
    }
    if (!$has_max_users) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN max_users INTEGER DEFAULT 0");
    }

    // New granular limits for subscriptions
    if (!in_array('max_pppoe_users', $cols)) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN max_pppoe_users INTEGER DEFAULT 0");
    }
    if (!in_array('max_hotspot_users', $cols)) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN max_hotspot_users INTEGER DEFAULT 0");
    }
    if (!in_array('max_resellers', $cols)) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN max_resellers INTEGER DEFAULT 0");
    }
    if (!in_array('transaction_id', $cols)) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN transaction_id TEXT");
    }
    if (!in_array('payment_gateway_id', $cols)) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN payment_gateway_id INTEGER");
    }
    if (!in_array('notes', $cols)) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN notes TEXT");
    }
    if (!in_array('created_at', $cols)) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN created_at DATETIME");
    }
    if (!in_array('max_routers', $cols)) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN max_routers INTEGER DEFAULT 0");
    }
    if (!in_array('setup_fee', $cols)) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN setup_fee DECIMAL(10,2) DEFAULT 0.00");
    }

    // Packages Table Migrations
    $pkgCols = $db->getTableColumns('packages');
    if (!in_array('duration_unit', $pkgCols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN duration_unit TEXT");
    }
    if (!in_array('duration_value', $pkgCols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN duration_value INTEGER");
        // Backfill duration_value from duration_days if possible
        $db->exec("UPDATE packages SET duration_value = duration_days WHERE duration_unit = 'day' OR duration_unit IS NULL");
    }
    if (!in_array('setup_fee', $pkgCols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN setup_fee DECIMAL(10,2) DEFAULT 0");
    }
    if (!in_array('discount', $pkgCols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN discount DECIMAL(10,2) DEFAULT 0");
    }
    if (!in_array('yearly_price', $pkgCols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN yearly_price DECIMAL(10,2) DEFAULT 0");
    }

    // 10. Landing FAQs Table
    $db->exec("CREATE TABLE IF NOT EXISTS landing_faqs (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        question TEXT NOT NULL,
        answer TEXT NOT NULL,
        sort_order INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 11. Landing Features Table
    $db->exec("CREATE TABLE IF NOT EXISTS landing_features (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        icon TEXT NOT NULL,
        title TEXT NOT NULL,
        description TEXT NOT NULL,
        sort_order INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    if (!in_array('discount', $cols)) {
        $db->exec("ALTER TABLE subscriptions ADD COLUMN discount DECIMAL(10,2) DEFAULT 0.00");
    }
    // ------------------

    // 5. Users Table (Multi-Tenant)
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        reseller_id INTEGER DEFAULT 0, -- 0 or the user_id of the reseller
        role VARCHAR(191) NOT NULL, -- admin (company), manager, reseller, customer
        username VARCHAR(191) NOT NULL,
        password TEXT NOT NULL,
        password_raw TEXT,
        fullname TEXT,
        email TEXT,
        phone TEXT,
        balance DECIMAL(10,2) DEFAULT 0.00,
        status VARCHAR(191) DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");



    // --- Migration for Users Table ---
    $userCols = $db->getTableColumns('users');
    if (!in_array('reseller_id', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN reseller_id INTEGER DEFAULT 0");
    }
    if (!in_array('balance', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN balance DECIMAL(10,2) DEFAULT 0.00");
    }
    if (!in_array('password_raw', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN password_raw TEXT");
    }

    // New Fields for Customers
    if (!in_array('fullname', $userCols))
        $db->exec("ALTER TABLE users ADD COLUMN fullname TEXT");
    if (!in_array('phone', $userCols))
        $db->exec("ALTER TABLE users ADD COLUMN phone TEXT");
    if (!in_array('address', $userCols))
        $db->exec("ALTER TABLE users ADD COLUMN address TEXT");
    if (!in_array('connection_type', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN connection_type VARCHAR(191)"); // hotspot or pppoe
    }
    
    // Standardize role column to VARCHAR - skipping MODIFY for SQLite compatibility
    if (!in_array('router_id', $userCols))
        $db->exec("ALTER TABLE users ADD COLUMN router_id INTEGER");
    if (!in_array('expiry_date', $userCols))
        $db->exec("ALTER TABLE users ADD COLUMN expiry_date DATETIME");
    if (!in_array('microtik_id', $userCols))
        $db->exec("ALTER TABLE users ADD COLUMN microtik_id TEXT");
    if (!in_array('last_router_id', $userCols))
        $db->exec("ALTER TABLE users ADD COLUMN last_router_id INTEGER");
    if (!in_array('created_by', $userCols))
        $db->exec("ALTER TABLE users ADD COLUMN created_by TEXT");
    if (!in_array('mac_address', $userCols))
        $db->exec("ALTER TABLE users ADD COLUMN mac_address TEXT");
    if (!in_array('sync_required', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN sync_required TINYINT DEFAULT 0");
    }
    if (!in_array('last_sync_error', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN last_sync_error TEXT");
    }
    if (!in_array('last_attempted_mac', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN last_attempted_mac VARCHAR(191)");
    }
    if (!in_array('kyc_status', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN kyc_status VARCHAR(191) DEFAULT 'none'"); // none, pending, verified, rejected
    }
    if (!in_array('nid_front', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN nid_front TEXT");
    }
    if (!in_array('nid_back', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN nid_back TEXT");
    }
    if (!in_array('kyc_notes', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN kyc_notes TEXT");
    }
    if (!in_array('last_online', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN last_online DATETIME");
    }


    // ---------------------------------

    // 6. Routers Table (MikroTik)
    $db->exec("CREATE TABLE IF NOT EXISTS routers (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        name VARCHAR(191) NOT NULL,
        ip_address TEXT NOT NULL,
        username VARCHAR(191) NOT NULL,
        password TEXT NOT NULL,
        port INTEGER DEFAULT 8728,
        default_interface TEXT,
        status VARCHAR(191) DEFAULT 'enabled',
        health_status VARCHAR(191) DEFAULT 'unknown',
        last_health_check DATETIME,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    $routerCols = $db->getTableColumns('routers');
    if (!in_array('last_health_check', $routerCols)) {
        $db->exec("ALTER TABLE routers ADD COLUMN last_health_check DATETIME");
    }
    if (!in_array('default_interface', $routerCols)) {
        $db->exec("ALTER TABLE routers ADD COLUMN default_interface TEXT");
    }
    if (!in_array('health_status', $routerCols)) {
        $db->exec("ALTER TABLE routers ADD COLUMN health_status VARCHAR(191) DEFAULT 'unknown'");
    }
    if (!in_array('last_error', $routerCols)) {
        $db->exec("ALTER TABLE routers ADD COLUMN last_error TEXT");
    }
    if (!in_array('pppoe_expired_action', $routerCols)) {
        $db->exec("ALTER TABLE routers ADD COLUMN pppoe_expired_action VARCHAR(50) DEFAULT 'disable'");
    }
    if (!in_array('pppoe_expired_profile', $routerCols)) {
        $db->exec("ALTER TABLE routers ADD COLUMN pppoe_expired_profile VARCHAR(100) DEFAULT ''");
    }

    // 5.5 Staff Table
    $db->exec("CREATE TABLE IF NOT EXISTS staff (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        name VARCHAR(191) NOT NULL,
        designation VARCHAR(191),
        phone TEXT,
        email TEXT,
        salary DECIMAL(10,2) DEFAULT 0.00,
        joining_date DATE,
        status VARCHAR(191) DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 5.6 Staff Attendance Table
    $db->exec("CREATE TABLE IF NOT EXISTS staff_attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INT NOT NULL,
        staff_id INT NOT NULL,
        date DATE NOT NULL,
        status VARCHAR(50) NOT NULL,
        latitude VARCHAR(100) DEFAULT NULL,
        longitude VARCHAR(100) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (staff_id) REFERENCES staff(id),
        UNIQUE KEY uq_staff_date (company_id, staff_id, date)
    )");

    try {
        $saCols = $db->getTableColumns('staff_attendance');
        if (!in_array('latitude', $saCols)) {
            $db->exec("ALTER TABLE staff_attendance ADD COLUMN latitude VARCHAR(100) DEFAULT NULL");
        }
        if (!in_array('longitude', $saCols)) {
            $db->exec("ALTER TABLE staff_attendance ADD COLUMN longitude VARCHAR(100) DEFAULT NULL");
        }
    } catch (Exception $e) {}

    // 6.5 OLTs Table
    $db->exec("CREATE TABLE IF NOT EXISTS olts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        name VARCHAR(191) NOT NULL,
        ip_address VARCHAR(191) NOT NULL,
        snmp_community VARCHAR(191),
        brand VARCHAR(191),
        status VARCHAR(191) DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 6.6 Branches Table
    $db->exec("CREATE TABLE IF NOT EXISTS branches (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INT NOT NULL,
        name VARCHAR(191) NOT NULL,
        code VARCHAR(50) DEFAULT NULL,
        phone VARCHAR(50) DEFAULT NULL,
        email VARCHAR(191) DEFAULT NULL,
        address TEXT DEFAULT NULL,
        status VARCHAR(50) DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
    )");

    try {
        $uCols = $db->getTableColumns('users');
        if (!in_array('branch_id', $uCols)) {
            $db->exec("ALTER TABLE users ADD COLUMN branch_id INT DEFAULT NULL");
        }
        $rCols = $db->getTableColumns('routers');
        if (!in_array('branch_id', $rCols)) {
            $db->exec("ALTER TABLE routers ADD COLUMN branch_id INT DEFAULT NULL");
        }
        $oCols = $db->getTableColumns('olts');
        if (!in_array('branch_id', $oCols)) {
            $db->exec("ALTER TABLE olts ADD COLUMN branch_id INT DEFAULT NULL");
        }
    } catch (Exception $e) {}

    // 7. Hotspot Sales (Vouchers)
    $db->exec("CREATE TABLE IF NOT EXISTS user_vouchers (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        username VARCHAR(191) NOT NULL,
        plan_name TEXT,
        price DECIMAL(10,2) DEFAULT 0.00,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 4. Voucher Profiles (Packages)
    $db->exec("CREATE TABLE IF NOT EXISTS voucher_profiles (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        name VARCHAR(191) NOT NULL,
        price DECIMAL(15,2) NOT NULL,
        reseller_price DECIMAL(15,2) DEFAULT 0.00,
        validity VARCHAR(50) NOT NULL, -- e.g. '30'
        validity_unit VARCHAR(20) DEFAULT 'days', -- e.g. 'days', 'months'
        mikrotik_profile VARCHAR(191) NOT NULL,
        type VARCHAR(191) NOT NULL,
        
        -- Bandwidth & Burst Settings
        base_speed VARCHAR(100) DEFAULT NULL,
        burst_limit VARCHAR(100) DEFAULT NULL,
        burst_threshold VARCHAR(100) DEFAULT NULL,
        burst_time VARCHAR(50) DEFAULT NULL,
        
        -- FUP Settings
        fup_limit DECIMAL(15,2) DEFAULT 0, -- Limit in GB
        fup_profile VARCHAR(191) DEFAULT NULL, -- Failover profile
        
        show_in_portal TINYINT DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    $vpCols = $db->getTableColumns('voucher_profiles');
    if (!in_array('reseller_price', $vpCols)) {
        $db->exec("ALTER TABLE voucher_profiles ADD COLUMN reseller_price DECIMAL(15,2) DEFAULT 0.00");
        $db->exec("UPDATE voucher_profiles SET reseller_price = price");
    }
    if (!in_array('validity_unit', $vpCols)) {
        $db->exec("ALTER TABLE voucher_profiles ADD COLUMN validity_unit VARCHAR(20) DEFAULT 'days'");
    }

    // 8. PPPoE Bills/Payments
    $db->exec("CREATE TABLE IF NOT EXISTS user_bills (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        username VARCHAR(191) NOT NULL,
        plan_name TEXT,
        amount DECIMAL(10,2) DEFAULT 0.00,
        type VARCHAR(255) DEFAULT 'monthly', -- monthly, installation, etc.
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 9. Logs Table (Traffic & System Logs)
    $db->exec("CREATE TABLE IF NOT EXISTS logs (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        router_id INTEGER,
        log_type VARCHAR(191), -- 'traffic', 'system', 'event'
        interface_name TEXT,
        tx_bytes BIGINT,
        rx_bytes BIGINT,
        cpu_load TEXT,
        memory_usage TEXT,
        event_message TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (router_id) REFERENCES routers(id)
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS user_traffic_cache_v2 (
        username VARCHAR(191) NOT NULL,
        mac_address VARCHAR(191) NOT NULL DEFAULT '',
        company_id INT NOT NULL,
        last_bytes_in BIGINT DEFAULT 0,
        last_bytes_out BIGINT DEFAULT 0,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (username, mac_address, company_id)
    )");

    try {
        $cacheCols = $db->getTableColumns('user_traffic_cache_v2');
        if (!in_array('mac_address', $cacheCols)) {
            $db->exec("ALTER TABLE user_traffic_cache_v2 DROP PRIMARY KEY");
            $db->exec("ALTER TABLE user_traffic_cache_v2 ADD COLUMN mac_address VARCHAR(191) NOT NULL DEFAULT '' AFTER username");
            $db->exec("ALTER TABLE user_traffic_cache_v2 ADD PRIMARY KEY (username, mac_address, company_id)");
        }
    } catch (Exception $e) {
        error_log("Migration Error for user_traffic_cache_v2: " . $e->getMessage());
    }

    // 10. Vouchers Table (Inventory for Resellers)
    $db->exec("CREATE TABLE IF NOT EXISTS vouchers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INT NOT NULL,
        code VARCHAR(191) NOT NULL UNIQUE,
        password TEXT,
        profile_name TEXT,
        validity TEXT,
        price DECIMAL(10,2) DEFAULT 0.00,
        selling_price DECIMAL(10,2) DEFAULT 0.00,
        assigned_to TEXT,
        batch_number VARCHAR(191),
        status VARCHAR(191) DEFAULT 'unused',
        used_by TEXT,
        used_at DATETIME,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // --- Migration for Vouchers Table ---
    $vouchCols = $db->getTableColumns('vouchers');
    if (!in_array('password', $vouchCols))
        $db->exec("ALTER TABLE vouchers ADD COLUMN password TEXT");
    if (!in_array('validity', $vouchCols))
        $db->exec("ALTER TABLE vouchers ADD COLUMN validity TEXT");
    if (!in_array('used_by', $vouchCols))
        $db->exec("ALTER TABLE vouchers ADD COLUMN used_by TEXT");
    if (!in_array('used_at', $vouchCols))
        $db->exec("ALTER TABLE vouchers ADD COLUMN used_at DATETIME");
    if (!in_array('created_by', $vouchCols))
        $db->exec("ALTER TABLE vouchers ADD COLUMN created_by TEXT");
    if (!in_array('batch_number', $vouchCols))
        $db->exec("ALTER TABLE vouchers ADD COLUMN batch_number TEXT");

    // 11. Sales Table (Reseller Sales History)
    $db->exec("CREATE TABLE IF NOT EXISTS sales (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        reseller VARCHAR(191) NOT NULL,
        customer TEXT,
        profile TEXT,
        price DECIMAL(10,2) DEFAULT 0.00,
        cost_price DECIMAL(10,2) DEFAULT 0.00,
        service_type VARCHAR(50) DEFAULT 'hotspot', -- hotspot or pppoe
        voucher_code TEXT,
        comment TEXT,
        date DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // --- Migration for Sales Table ---
    $s_cols = $db->getTableColumns('sales');
    if (!in_array('voucher_code', $s_cols))
        $db->exec("ALTER TABLE sales ADD COLUMN voucher_code TEXT");
    if (!in_array('cost_price', $s_cols))
        $db->exec("ALTER TABLE sales ADD COLUMN cost_price DECIMAL(10,2) DEFAULT 0.00");
    if (!in_array('service_type', $s_cols)) {
        if ($db->exec("ALTER TABLE sales ADD COLUMN service_type VARCHAR(50) DEFAULT 'hotspot'") !== false) {
            // Backfill service_type from voucher_profiles if names match
            $db->exec("UPDATE sales s JOIN voucher_profiles vp ON s.profile = vp.name AND s.company_id = vp.company_id SET s.service_type = vp.type");
        }
    }
    if (!in_array('assigned_to', $s_cols))
        $db->exec("ALTER TABLE sales ADD COLUMN assigned_to VARCHAR(191) DEFAULT NULL");
    if (!in_array('selling_price', $s_cols))
        $db->exec("ALTER TABLE sales ADD COLUMN selling_price DECIMAL(10,2) DEFAULT 0.00");
    if (!in_array('reversed', $s_cols))
        $db->exec("ALTER TABLE sales ADD COLUMN reversed TINYINT(1) DEFAULT 0");
    if (!in_array('reversed_by', $s_cols))
        $db->exec("ALTER TABLE sales ADD COLUMN reversed_by VARCHAR(191) DEFAULT NULL");
    if (!in_array('reversed_at', $s_cols))
        $db->exec("ALTER TABLE sales ADD COLUMN reversed_at DATETIME DEFAULT NULL");
    if (!in_array('reversal_reason', $s_cols))
        $db->exec("ALTER TABLE sales ADD COLUMN reversal_reason TEXT DEFAULT NULL");

    // 12. Purchase History Table (Admin assigning vouchers to resellers)
    $db->exec("CREATE TABLE IF NOT EXISTS purchase_history (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        reseller_name VARCHAR(191) NOT NULL,
        batch_id TEXT,
        voucher_count INTEGER DEFAULT 0,
        profile_name TEXT,
        total_price DECIMAL(10,2) DEFAULT 0.00,
        paid_amount DECIMAL(10,2) DEFAULT 0.00,
        payment_status VARCHAR(191) DEFAULT 'unpaid', -- unpaid, partial, paid
        last_payment_date DATETIME,
        date DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $ph_cols = $db->getTableColumns('purchase_history');
    if (!in_array('paid_amount', $ph_cols))
        $db->exec("ALTER TABLE purchase_history ADD COLUMN paid_amount DECIMAL(10,2) DEFAULT 0.00");
    if (!in_array('payment_status', $ph_cols))
        $db->exec("ALTER TABLE purchase_history ADD COLUMN payment_status VARCHAR(191) DEFAULT 'unpaid'");
    if (!in_array('last_payment_date', $ph_cols))
        $db->exec("ALTER TABLE purchase_history ADD COLUMN last_payment_date DATETIME");
    if (!in_array('invoice_id', $ph_cols))
        $db->exec("ALTER TABLE purchase_history ADD COLUMN invoice_id INTEGER");

    // 12.b Reseller Invoices Table
    $db->exec("CREATE TABLE IF NOT EXISTS reseller_invoices (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        reseller_name VARCHAR(191) NOT NULL,
        invoice_no VARCHAR(100) NOT NULL UNIQUE,
        total_amount DECIMAL(10,2) DEFAULT 0.00,
        paid_amount DECIMAL(10,2) DEFAULT 0.00,
        status VARCHAR(50) DEFAULT 'unpaid',
        share_token VARCHAR(100) UNIQUE,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");


    // --- Migration for Companies Table ---
    $c_cols = $db->getTableColumns('companies');
    if (!in_array('logo', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN logo TEXT");
    }
    if (!in_array('pwa_name', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN pwa_name TEXT");
    }
    if (!in_array('pwa_short_name', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN pwa_short_name TEXT");
    }
    if (!in_array('pwa_theme_color', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN pwa_theme_color VARCHAR(255) DEFAULT '#6366f1'");
    }
    if (!in_array('pwa_background_color', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN pwa_background_color VARCHAR(255) DEFAULT '#0f172a'");
    }
    if (!in_array('pwa_icon', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN pwa_icon TEXT");
    }
    if (!in_array('is_demo', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN is_demo INTEGER DEFAULT 0");
    }
    if (!in_array('panel_text_color', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN panel_text_color VARCHAR(255) DEFAULT '#f8fafc'");
    }
    if (!in_array('panel_primary_color', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN panel_primary_color VARCHAR(255) DEFAULT '#6366f1'");
    }
    if (!in_array('panel_sidebar_bg', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN panel_sidebar_bg VARCHAR(255) DEFAULT '#0f172a'");
    }
    if (!in_array('panel_sidebar_text_color', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN panel_sidebar_text_color VARCHAR(255) DEFAULT '#94a3b8'");
    }
    if (!in_array('panel_bg_color', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN panel_bg_color VARCHAR(255) DEFAULT '#0f172a'");
    }
    if (!in_array('panel_card_bg', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN panel_card_bg VARCHAR(255) DEFAULT '#171f2d'");
    }
    if (!in_array('panel_text_muted', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN panel_text_muted VARCHAR(255) DEFAULT '#cbd5e1'");
    }
    if (!in_array('panel_accent_color', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN panel_accent_color VARCHAR(255) DEFAULT '#10b981'");
    }
    if (!in_array('uddoktapay_api_key', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN uddoktapay_api_key TEXT");
    }
    if (!in_array('uddoktapay_api_url', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN uddoktapay_api_url TEXT");
    }
    if (!in_array('uddoktapay_status', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN uddoktapay_status VARCHAR(50) DEFAULT 'disabled'");
    }
    if (!in_array('piprapay_api_key', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN piprapay_api_key TEXT");
    }
    if (!in_array('piprapay_api_url', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN piprapay_api_url TEXT");
    }
    if (!in_array('piprapay_status', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN piprapay_status VARCHAR(50) DEFAULT 'disabled'");
    }
    // Remove obsolete ZiniPay columns if present
    foreach (['zinipay_api_key', 'zinipay_api_url', 'zinipay_status'] as $zcol) {
        if (in_array($zcol, $c_cols)) {
            try { $db->exec("ALTER TABLE companies DROP COLUMN `$zcol`"); } catch (Exception $e) {}
        }
    }
    if (!in_array('aamarpay_store_id', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN aamarpay_store_id TEXT");
    }
    if (!in_array('aamarpay_signature_key', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN aamarpay_signature_key TEXT");
    }
    if (!in_array('aamarpay_api_url', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN aamarpay_api_url TEXT");
    }
    if (!in_array('aamarpay_status', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN aamarpay_status VARCHAR(50) DEFAULT 'disabled'");
    }
    if (!in_array('aamarpay_mode', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN aamarpay_mode VARCHAR(50) DEFAULT 'sandbox'");
    }
    if (!in_array('active_router_id', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN active_router_id INTEGER DEFAULT 0");
    }
    if (!in_array('timezone', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN timezone VARCHAR(191) DEFAULT 'Asia/Dhaka'");
    }
    if (!in_array('allowed_gateways', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN allowed_gateways TEXT DEFAULT ''");
    }

    // bKash
    if (!in_array('bkash_status', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN bkash_status VARCHAR(50) DEFAULT 'disabled'");
    }
    if (!in_array('bkash_app_key', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN bkash_app_key TEXT");
    }
    if (!in_array('bkash_app_secret', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN bkash_app_secret TEXT");
    }
    if (!in_array('bkash_username', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN bkash_username TEXT");
    }
    if (!in_array('bkash_password', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN bkash_password TEXT");
    }
    if (!in_array('bkash_mode', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN bkash_mode VARCHAR(50) DEFAULT 'sandbox'");
    }

    // SSLCommerz
    if (!in_array('sslcommerz_status', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN sslcommerz_status VARCHAR(50) DEFAULT 'disabled'");
    }
    if (!in_array('sslcommerz_store_id', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN sslcommerz_store_id TEXT");
    }
    if (!in_array('sslcommerz_store_password', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN sslcommerz_store_password TEXT");
    }
    if (!in_array('sslcommerz_mode', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN sslcommerz_mode VARCHAR(50) DEFAULT 'sandbox'");
    }
    if (!in_array('eps_merchant_id', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN eps_merchant_id TEXT");
    }
    if (!in_array('eps_store_id', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN eps_store_id TEXT");
    }
    if (!in_array('eps_username', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN eps_username TEXT");
    }
    if (!in_array('eps_password', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN eps_password TEXT");
    }
    if (!in_array('eps_hash_key', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN eps_hash_key TEXT");
    }
    if (!in_array('eps_status', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN eps_status VARCHAR(50) DEFAULT 'disabled'");
    }
    if (!in_array('eps_mode', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN eps_mode VARCHAR(50) DEFAULT 'sandbox'");
    }
    if (!in_array('paystation_status', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN paystation_status VARCHAR(50) DEFAULT 'disabled'");
    }
    if (!in_array('paystation_merchant_id', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN paystation_merchant_id TEXT");
    }
    if (!in_array('paystation_password', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN paystation_password TEXT");
    }

    // --- WhatsApp Settings Migration ---
    if (!in_array('whatsapp_status', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN whatsapp_status VARCHAR(191) DEFAULT 'disabled'");
    }
    if (!in_array('whatsapp_instance_id', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN whatsapp_instance_id VARCHAR(255)");
    }
    if (!in_array('whatsapp_token', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN whatsapp_token TEXT");
    }
    if (!in_array('whatsapp_template_welcome', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN whatsapp_template_welcome TEXT");
    }
    if (!in_array('whatsapp_template_expiry', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN whatsapp_template_expiry TEXT");
    }

    // --- Facebook Page Settings ---
    if (!in_array('facebook_page_url', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN facebook_page_url TEXT");
    }
    if (!in_array('facebook_messenger_status', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN facebook_messenger_status VARCHAR(50) DEFAULT 'disabled'");
    }

    // --- Facebook Messenger API Settings ---
    if (!in_array('fb_page_access_token', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN fb_page_access_token TEXT");
    }
    if (!in_array('fb_verify_token', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN fb_verify_token TEXT");
    }
    if (!in_array('fb_page_id', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN fb_page_id VARCHAR(255)");
    }
    if (!in_array('fb_app_id', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN fb_app_id VARCHAR(255)");
    }
    if (!in_array('fb_app_secret', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN fb_app_secret TEXT");
    }

    // --- Referral Settings ---
    if (!in_array('referral_reward_amount', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN referral_reward_amount DECIMAL(10,2) DEFAULT 0");
    }

    // New granular limits for packages
    $p_cols = $db->getTableColumns('packages');
    if (!in_array('max_pppoe_users', $p_cols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN max_pppoe_users INTEGER DEFAULT 0");
    }
    if (!in_array('max_hotspot_users', $p_cols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN max_hotspot_users INTEGER DEFAULT 0");
    }
    if (!in_array('max_resellers', $p_cols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN max_resellers INTEGER DEFAULT 0");
    }
    if (!in_array('max_routers', $p_cols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN max_routers INTEGER DEFAULT 0");
    }

    // --- Migration for Company Auto-SMS ---
    if (!in_array('alert_sms_enabled', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN alert_sms_enabled INTEGER DEFAULT 0");
    }
    if (!in_array('alert_sms_hours', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN alert_sms_hours INTEGER DEFAULT 24");
    }
    if (!in_array('alert_sms_template', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN alert_sms_template VARCHAR(255) DEFAULT 'Dear Customer, your internet validity will expire in {hours} hours. Please recharge.'");
    }
    if (!in_array('welcome_sms_enabled', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN welcome_sms_enabled INTEGER DEFAULT 0");
    }
    if (!in_array('welcome_sms_template', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN welcome_sms_template TEXT");
    }
    if (!in_array('recharge_sms_enabled', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN recharge_sms_enabled INTEGER DEFAULT 0");
    }
    if (!in_array('recharge_sms_template', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN recharge_sms_template TEXT");
    }
    if (!in_array('alert_sms_targets', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN alert_sms_targets VARCHAR(50) DEFAULT 'both'");
    }
    if (!in_array('welcome_sms_targets', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN welcome_sms_targets VARCHAR(50) DEFAULT 'both'");
    }
    if (!in_array('recharge_sms_targets', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN recharge_sms_targets VARCHAR(50) DEFAULT 'both'");
    }
    // --- Migration for Reseller SMS Automation ---
    if (!in_array('voucher_assign_sms_enabled', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN voucher_assign_sms_enabled INTEGER DEFAULT 0");
    }
    if (!in_array('voucher_assign_sms_template', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN voucher_assign_sms_template TEXT");
    }
    if (!in_array('reseller_payment_sms_enabled', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN reseller_payment_sms_enabled INTEGER DEFAULT 0");
    }
    if (!in_array('reseller_payment_sms_template', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN reseller_payment_sms_template TEXT");
    }
    if (!in_array('custom_domain', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN custom_domain VARCHAR(255)");
    }
    if (!in_array('router_offline_sms_template', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN router_offline_sms_template TEXT");
        $db->exec("UPDATE companies SET router_offline_sms_template = 'Router {router_name} ({ip}) is offline! Please check immediately.' WHERE router_offline_sms_template IS NULL");
    }
    if (!in_array('router_offline_sms_threshold', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN router_offline_sms_threshold INTEGER DEFAULT 5");
    }

    // --- Migration for Due Line Disabling & Disconnect SMS ---
    if (!in_array('due_auto_disable_enabled', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN due_auto_disable_enabled INTEGER DEFAULT 0");
    }
    if (!in_array('due_auto_disable_days', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN due_auto_disable_days INTEGER DEFAULT 0");
    }
    if (!in_array('due_disable_sms_enabled', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN due_disable_sms_enabled INTEGER DEFAULT 0");
    }
    if (!in_array('due_disable_sms_template', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN due_disable_sms_template TEXT");
        $db->exec("UPDATE companies SET due_disable_sms_template = 'Dear {name}, your internet line ({username}) has been temporarily disabled due to an unpaid bill of {due_amount} BDT. Please pay your bill to restore service. - {company_name}' WHERE due_disable_sms_template IS NULL");
    }
    if (!in_array('due_disable_sms_targets', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN due_disable_sms_targets VARCHAR(50) DEFAULT 'both'");
    }

    // --- Migration for User Alert Tracking & Wallet ---
    if (!in_array('due_disabled_at', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN due_disabled_at DATETIME");
    }
    if (!in_array('due_disable_sms_sent_at', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN due_disable_sms_sent_at DATETIME");
    }
    if (!in_array('alert_sent_expiry_date', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN alert_sent_expiry_date DATETIME");
    }
    if (!in_array('use_global_gateways', $c_cols)) {
        $db->exec("ALTER TABLE companies ADD COLUMN use_global_gateways TINYINT DEFAULT 1");
    }
    if (!in_array('wallet_balance', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN wallet_balance DECIMAL(15,2) DEFAULT 0");
    }
    if (!in_array('referral_code', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN referral_code VARCHAR(50) UNIQUE");
    }
    if (!in_array('lat', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN lat VARCHAR(50)");
    }
    if (!in_array('lng', $userCols)) {
        $db->exec("ALTER TABLE users ADD COLUMN lng VARCHAR(50)");
    }

    // Add duration_unit and duration_value for proper month/year calculation
    if (!in_array('duration_unit', $p_cols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN duration_unit VARCHAR(255) DEFAULT 'day'");
    }
    if (!in_array('duration_value', $p_cols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN duration_value INTEGER DEFAULT 30");
    }
    if (!in_array('setup_fee', $p_cols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN setup_fee DECIMAL(10,2) DEFAULT 0.00");
    }
    if (!in_array('discount', $p_cols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN discount DECIMAL(10,2) DEFAULT 0.00");
    }
    if (!in_array('yearly_price', $p_cols)) {
        $db->exec("ALTER TABLE packages ADD COLUMN yearly_price DECIMAL(10,2) DEFAULT 0.00");
    }

    // Migrate existing packages to use duration_unit and duration_value
    $existing_packages = $db->fetchAll("SELECT id, duration_days FROM packages WHERE duration_unit IS NULL OR duration_unit = 'day'");
    foreach ($existing_packages as $pkg) {
        $days = $pkg['duration_days'];
        $unit = 'day';
        $value = $days;

        if ($days % 365 == 0 && $days >= 365) {
            $unit = 'year';
            $value = $days / 365;
        } elseif ($days % 30 == 0 && $days >= 30) {
            $unit = 'month';
            $value = $days / 30;
        }

        $db->exec("UPDATE packages SET duration_unit = ?, duration_value = ? WHERE id = ?", [$unit, $value, $pkg['id']]);
    }
    // ---------------------------------
    // ---------------------------------

    // 12.5 Reseller Payments Table
    $db->exec("CREATE TABLE IF NOT EXISTS reseller_payments (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        reseller_name TEXT NOT NULL,
        purchase_history_id INTEGER,
        amount DECIMAL(10,2) NOT NULL,
        payment_method TEXT,
        payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        notes TEXT,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (purchase_history_id) REFERENCES purchase_history(id)
    )");

    // 12.6 Referrals Table
    $db->exec("CREATE TABLE IF NOT EXISTS referrals (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        referrer_id INTEGER NOT NULL,
        referred_id INTEGER, -- Nullable until signup
        referral_code VARCHAR(50) NOT NULL,
        status VARCHAR(50) DEFAULT 'pending', -- pending, completed
        reward_amount DECIMAL(10,2) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (referrer_id) REFERENCES users(id),
        FOREIGN KEY (referred_id) REFERENCES users(id)
    )");

    // 13. Voucher Templates Table (Custom templates for printing)
    $db->exec("CREATE TABLE IF NOT EXISTS voucher_templates (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        template_name VARCHAR(255) DEFAULT 'Default',
        template_content TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 14. Voucher Profiles Table (The 'Products')
    $db->exec("CREATE TABLE IF NOT EXISTS voucher_profiles (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        name TEXT NOT NULL,
        price DECIMAL(10,2) DEFAULT 0.00,
        validity TEXT, -- e.g. 1d, 30d
        mikrotik_profile TEXT,
        type VARCHAR(255) DEFAULT 'hotspot', -- hotspot, pppoe
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Insert Default Settings if not exist
    $chk = $db->fetchOne("SELECT count(*) as count FROM settings");
    if ($chk['count'] == 0) {
        $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES 
            ('site_name', 'NUR LAB ISP'),
            ('copyright_text', '© 2025 NUR LAB ISP CORE. All rights reserved.'),
            ('logo_path', 'assets/img/logo.png'),
            ('favicon_path', 'assets/img/favicon.png'),
            ('smtp_host', ''),
            ('smtp_port', '587'),
            ('smtp_user', ''),
            ('smtp_pass', ''),
            ('smtp_encryption', 'tls'),
            ('smtp_from_email', ''),
            ('smtp_from_name', 'NUR LAB ISP'),
            ('maintenance_mode', 'off'),
            ('hero_title', 'Reliable Internet Solutions for Your Business'),
            ('hero_subtitle', 'Experience high-speed connectivity with NUR LAB ISP. Professional support and flexible plans tailored for you.'),
            ('hero_image_path', 'assets/img/hero-bg.jpg'),
            ('contact_email', 'support@nurlab.isp'),
            ('contact_phone', '+880 1234 567890'),
            ('contact_address', '123 ISP Street, Tech City, Bangladesh'),
            ('about_title', 'About Our ISP'),
            ('about_content', 'We provide the fastest and most reliable internet services in the region. Our mission is to empower businesses and individuals with next-generation connectivity.')
        ");
    } else {
        // Ensure new keys exist for existing installations
        $defaults = [
            'logo_path' => 'assets/img/logo.png',
            'favicon_path' => 'assets/img/favicon.png',
            'smtp_host' => '',
            'smtp_port' => '587',
            'smtp_user' => '',
            'smtp_pass' => '',
            'smtp_encryption' => 'tls',
            'smtp_from_email' => '',
            'smtp_from_name' => 'NUR LAB ISP',
            'hero_title' => 'Reliable Internet Solutions for Your Business',
            'hero_subtitle' => 'Experience high-speed connectivity with NUR LAB ISP. Professional support and flexible plans tailored for you.',
            'contact_email' => 'support@nurlab.isp',
            'contact_phone' => '+880 1234 567890',
            'contact_address' => '123 ISP Street, Tech City, Bangladesh',
            'about_title' => 'About Our ISP',
            'about_content' => 'We provide the fastest and most reliable internet services in the region. Our mission is to empower businesses and individuals with next-generation connectivity.',
            'company_eps_gateway_enabled' => 'on',
            'company_uddoktapay_gateway_enabled' => 'on',
            'company_bkash_gateway_enabled' => 'on',
            'company_aamarpay_gateway_enabled' => 'on',
            'company_sslcommerz_gateway_enabled' => 'on',
            'company_paystation_gateway_enabled' => 'on',
            'company_piprapay_gateway_enabled' => 'on',
            'uddoktapay_api_key' => '',
            'uddoktapay_api_url' => '',
            'uddoktapay_status' => 'disabled',
            'piprapay_api_key' => '',
            'piprapay_api_url' => '',
            'piprapay_status' => 'disabled',
            'aamarpay_status' => 'disabled',
            'aamarpay_store_id' => '',
            'aamarpay_signature_key' => '',
            'aamarpay_api_url' => 'https://secure.aamarpay.com/index.php',
            'paystation_merchant_id' => '',
            'paystation_password' => '',
            'paystation_api_url' => 'https://api.paystation.com.bd',
            'paystation_status' => 'disabled',
            'manual_payment_status' => 'on',
            'gateway_commission' => '10'
        ];
        foreach ($defaults as $key => $val) {
            $db->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $val]);
        }
    }

    // Remove obsolete ZiniPay settings from DB automatically
    try {
        $db->exec("DELETE FROM settings WHERE setting_key LIKE 'zinipay_%' OR setting_key = 'company_zinipay_gateway_enabled'");
        $db->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('piprapay_api_key', ''), ('piprapay_api_url', ''), ('piprapay_status', 'disabled'), ('company_piprapay_gateway_enabled', 'on')");
    } catch (Exception $e) {}

    // Remove obsolete .git directory & git config files on live server automatically
    try {
        $rootDir = defined('ROOTPATH') ? rtrim(ROOTPATH, '/\\') : realpath(__DIR__ . '/..');
        if ($rootDir && is_dir($rootDir)) {
            $gitDir = $rootDir . DIRECTORY_SEPARATOR . '.git';
            if (is_dir($gitDir)) {
                $it = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($gitDir, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::CHILD_FIRST
                );
                foreach ($it as $fileinfo) {
                    if ($fileinfo->isDir()) {
                        @rmdir($fileinfo->getRealPath());
                    } else {
                        @chmod($fileinfo->getRealPath(), 0777);
                        @unlink($fileinfo->getRealPath());
                    }
                }
                @rmdir($gitDir);
            }
            foreach ([
                '.gitignore',
                '.gitattributes',
                'sync_update.php',
                'update.sh',
                'app/Controllers/Admin/ZinipaySettings.php',
                'app/Views/admin/zinipay_settings.php',
                'app/Controllers/Gateways/Zinipay.php',
                'includes/ZiniPay.php',
                'includes/zinipay_helper.php'
            ] as $gf) {
                $gPath = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $gf);
                if (file_exists($gPath)) {
                    @unlink($gPath);
                }
            }
        }
    } catch (\Throwable $e) {}

    $db->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        email TEXT NOT NULL,
        token TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Insert Default Admin if not exist
    $adminChk = $db->fetchOne("SELECT count(*) as count FROM admins");
    if ($adminChk['count'] == 0) {
        // Default password: admin (hashed) - simplified for demo, in prod use password_hash
        // password_hash('admin', PASSWORD_DEFAULT)
        $pass = password_hash('admin', PASSWORD_DEFAULT);
        $db->exec("INSERT INTO admins (username, password, email, role) VALUES ('admin', '$pass', 'admin@nurlab.isp', 'superadmin')");
    }

    // 15. Payment Gateways Table (Manual payments)
    $db->exec("CREATE TABLE IF NOT EXISTS payment_gateways (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        name TEXT NOT NULL, -- bKash, Nagad, etc.
        account_number TEXT NOT NULL,
        account_type VARCHAR(255) DEFAULT 'Personal', -- Personal, Agent, Merchant
        bank_name TEXT,
        account_holder_name TEXT,
        routing_number TEXT,
        swift_code TEXT,
        instructions TEXT,
        status VARCHAR(191) DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Migration: Add bank-related columns if missing (for existing DBs)
    $existingPgCols = $db->getTableColumns('payment_gateways');
    $colsToAdd = [
        'bank_name' => "ALTER TABLE payment_gateways ADD COLUMN bank_name TEXT",
        'account_holder_name' => "ALTER TABLE payment_gateways ADD COLUMN account_holder_name TEXT",
        'routing_number' => "ALTER TABLE payment_gateways ADD COLUMN routing_number TEXT",
        'swift_code' => "ALTER TABLE payment_gateways ADD COLUMN swift_code TEXT",
        'qr_code' => "ALTER TABLE payment_gateways ADD COLUMN qr_code TEXT"
    ];
    foreach ($colsToAdd as $col => $sql) {
        if (!in_array($col, $existingPgCols)) {
            try {
                $db->exec($sql);
            } catch (Exception $e) {
                // ignore if column addition fails (race/exists)
            }
        }
    }

    // 16. Company Documents Table
    $db->exec("CREATE TABLE IF NOT EXISTS company_documents (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        file_name TEXT NOT NULL,
        file_path TEXT NOT NULL,
        file_type TEXT,
        file_size INTEGER,
        uploaded_by TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 16.b Remember Me Tokens Table
    $db->exec("CREATE TABLE IF NOT EXISTS remember_tokens (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        user_id INTEGER, -- nullable: user account
        admin_id INTEGER, -- nullable: admin account
        selector VARCHAR(191) NOT NULL UNIQUE,
        validator_hash TEXT NOT NULL,
        expires_at DATETIME NOT NULL,
        user_agent TEXT,
        ip TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (admin_id) REFERENCES admins(id)
    )");

    // 17. Support Tickets Table
    $db->exec("CREATE TABLE IF NOT EXISTS support_tickets (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        subject TEXT NOT NULL,
        message TEXT NOT NULL,
        status VARCHAR(191) DEFAULT 'open', -- open, pending, closed
        priority VARCHAR(255) DEFAULT 'normal', -- low, normal, high, urgent
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 18. Ticket Replies Table
    $db->exec("CREATE TABLE IF NOT EXISTS ticket_replies (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        ticket_id INTEGER NOT NULL,
        sender_id INTEGER NOT NULL,
        sender_role VARCHAR(191) NOT NULL, -- superadmin, company_admin
        message TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (ticket_id) REFERENCES support_tickets(id)
    )");

    // 19. Automated Payments Tracking
    $db->exec("CREATE TABLE IF NOT EXISTS automated_payments (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NULL DEFAULT NULL,
        transaction_id VARCHAR(191) UNIQUE NOT NULL,
        gateway_transaction_id TEXT,
        amount DECIMAL(10,2) NOT NULL,
        payment_type TEXT NOT NULL, -- subscription, sms_recharge, landing_service, frontend_landing_service
        status VARCHAR(191) DEFAULT 'pending', -- pending, completed, failed
        gateway_name VARCHAR(255) DEFAULT 'uddoktapay',
        payload TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL
    )");

    // 19.5 Company Payouts (Super Admin paying Tenants)
    $db->exec("CREATE TABLE IF NOT EXISTS company_payouts (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_method VARCHAR(255), -- Bank, bKash, Cash, etc.
        transaction_id VARCHAR(255), -- Reference ID for manual payout
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 20. Sync Cache Tables (For Fast Loading)
    $db->exec("CREATE TABLE IF NOT EXISTS mac_vendors (
    mac_prefix VARCHAR(8) PRIMARY KEY,
    vendor_name VARCHAR(255) NOT NULL,
    last_updated DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$db->exec("CREATE TABLE IF NOT EXISTS sync_hotspot_users (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        router_id INTEGER NOT NULL,
        mikrotik_id TEXT,
        name VARCHAR(191),
        password TEXT,
        profile TEXT,
        mac_address TEXT,
        uptime TEXT,
        bytes_in BIGINT DEFAULT 0,
        bytes_out BIGINT DEFAULT 0,
        comment TEXT,
        disabled INTEGER DEFAULT 0,
        last_synced DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS sync_pppoe_secrets (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        router_id INTEGER NOT NULL,
        mikrotik_id TEXT,
        name VARCHAR(191),
        password TEXT,
        profile TEXT,
        service TEXT,
        local_address TEXT,
        remote_address TEXT,
        data_left BIGINT DEFAULT 0, -- For limits
        comment TEXT,
        disabled INTEGER DEFAULT 0,
        last_synced DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS sync_hotspot_active (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        router_id INTEGER NOT NULL,
        mikrotik_id TEXT,
        user TEXT,
        address TEXT,
        mac_address TEXT,
        uptime TEXT,
        session_time_left TEXT,
        bytes_in BIGINT DEFAULT 0,
        bytes_out BIGINT DEFAULT 0,
        login_by TEXT,
        last_synced DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $hotspotActiveCols = $db->getTableColumns('sync_hotspot_active');
    if (!in_array('host_name', $hotspotActiveCols)) {
        $db->exec("ALTER TABLE sync_hotspot_active ADD COLUMN host_name TEXT");
    }

    $db->exec("CREATE TABLE IF NOT EXISTS sync_pppoe_active (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        router_id INTEGER NOT NULL,
        mikrotik_id TEXT,
        name TEXT,
        service TEXT,
        caller_id TEXT,
        address TEXT,
        uptime TEXT,
        bytes_in BIGINT DEFAULT 0,
        bytes_out BIGINT DEFAULT 0,
        encoding TEXT,
        last_synced DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pppoeActiveCols = $db->getTableColumns('sync_pppoe_active');
    if (!in_array('host_name', $pppoeActiveCols)) {
        $db->exec("ALTER TABLE sync_pppoe_active ADD COLUMN host_name TEXT");
    }
    if (!in_array('bytes_in', $pppoeActiveCols)) {
        $db->exec("ALTER TABLE sync_pppoe_active ADD COLUMN bytes_in BIGINT DEFAULT 0 AFTER uptime");
    }
    if (!in_array('bytes_out', $pppoeActiveCols)) {
        $db->exec("ALTER TABLE sync_pppoe_active ADD COLUMN bytes_out BIGINT DEFAULT 0 AFTER bytes_in");
    }

    $db->exec("CREATE TABLE IF NOT EXISTS sync_hotspot_profiles (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        router_id INTEGER NOT NULL,
        mikrotik_id TEXT,
        name VARCHAR(191),
        shared_users VARCHAR(50) DEFAULT '1',
        rate_limit VARCHAR(191),
        last_synced DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS sync_pppoe_profiles (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        router_id INTEGER NOT NULL,
        mikrotik_id TEXT,
        name VARCHAR(191),
        local_address VARCHAR(191),
        remote_address VARCHAR(191),
        rate_limit VARCHAR(191),
        last_synced DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 21. User Usage Logs (Historical)
    $db->exec("CREATE TABLE IF NOT EXISTS user_usage_logs (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        username VARCHAR(191) NOT NULL,
        usage_date DATE NOT NULL,
        bytes_in BIGINT DEFAULT 0, -- Upload
        bytes_out BIGINT DEFAULT 0, -- Download
        total_bytes BIGINT DEFAULT 0,
        UNIQUE(company_id, username, usage_date)
    )");

    $db->createIndex('idx_usage_user_date', 'user_usage_logs', 'company_id, username, usage_date');

    // 19.5 Router Cache (For system stats, interface lists, etc.)
    $db->exec("CREATE TABLE IF NOT EXISTS router_cache (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        router_id INTEGER NOT NULL,
        cache_key VARCHAR(191) NOT NULL,
        cache_value TEXT,
        expires_at DATETIME,
        UNIQUE(router_id, cache_key)
    )");

    // 20. Cron Job Logs (Track cron execution)
    $db->exec("CREATE TABLE IF NOT EXISTS cron_job_logs (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        job_name VARCHAR(191) NOT NULL,
        status TEXT NOT NULL, -- success, error
        message TEXT,
        execution_time REAL, -- seconds
        run_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 21. Expiry Reminders Sent (Track which reminders were sent to avoid duplicates)
    $db->exec("CREATE TABLE IF NOT EXISTS expiry_reminders_sent (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        user_id INTEGER NOT NULL,
        reminder_type VARCHAR(191) NOT NULL, -- '3day', '7day', '14day'
        sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(user_id, reminder_type)
    )");

    // 22. Notifications Table
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER, -- NULL for global/superadmin
        sender_id INTEGER NOT NULL, -- Who sent it
        sender_role VARCHAR(191) NOT NULL, -- superadmin, company_admin
        target_role VARCHAR(255) DEFAULT 'all', -- all, company_admin, reseller, customer
        target_user_id INTEGER DEFAULT 0, -- 0 for all
        title TEXT NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(255) DEFAULT 'info', -- info, success, warning, error (NEW)
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Check and add type column if missing (Migration)
    $notifCols = $db->getTableColumns('notifications');
    if (!in_array('type', $notifCols)) {
        $db->exec("ALTER TABLE notifications ADD COLUMN type VARCHAR(255) DEFAULT 'info'");
    }

    // 20. Notification Reads Table
    $db->exec("CREATE TABLE IF NOT EXISTS notification_reads (
        notification_id INTEGER NOT NULL,
        user_id INTEGER NOT NULL,
        user_role VARCHAR(191) NOT NULL,
        read_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (notification_id, user_id, user_role)
    )");

    // 23. Frontend Pages Table
    $db->exec("CREATE TABLE IF NOT EXISTS frontend_pages (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        title TEXT NOT NULL,
        slug VARCHAR(191) NOT NULL UNIQUE,
        content TEXT,
        status VARCHAR(191) DEFAULT 'published', -- published, draft
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 24. Frontend Menus Table
    $db->exec("CREATE TABLE IF NOT EXISTS frontend_menus (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        label TEXT NOT NULL,
        link_type VARCHAR(255) DEFAULT 'internal', -- internal, external, page
        link_url TEXT,
        page_id INTEGER,
        sort_order INTEGER DEFAULT 0,
        parent_id INTEGER DEFAULT 0,
        FOREIGN KEY (page_id) REFERENCES frontend_pages(id)
    )");

    // 25. Network Topology Tables (NEW)
    $db->exec("CREATE TABLE IF NOT EXISTS topology_nodes (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        label TEXT NOT NULL,
        type TEXT NOT NULL, -- mikrotik, olt, splitter, onu, switch, etc.
        x INTEGER DEFAULT 0,
        y INTEGER DEFAULT 0,
        metadata TEXT, -- JSON blob for extra details like ports, ip, etc.
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 26. IP Session Logs (AAA - Legal Compliance)
    // Tracks which user held which IP at what time
    $db->exec("CREATE TABLE IF NOT EXISTS ip_logs (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        router_id INTEGER NOT NULL,
        username VARCHAR(191) NOT NULL,
        framed_ip_address VARCHAR(191) NOT NULL,
        mac_address TEXT,
        caller_id TEXT, -- For PPPoE
        service_type TEXT, -- pppoe, hotspot
        start_time DATETIME DEFAULT CURRENT_TIMESTAMP,
        end_time DATETIME,
        termination_cause TEXT,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (router_id) REFERENCES routers(id)
    )");


    $db->exec("CREATE TABLE IF NOT EXISTS topology_connections (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        from_node_id INTEGER NOT NULL,
        to_node_id INTEGER NOT NULL,
        connection_type VARCHAR(255) DEFAULT 'fiber', -- fiber, ether
        color VARCHAR(255) DEFAULT '#97c2fc',
        metadata TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (from_node_id) REFERENCES topology_nodes(id),
        FOREIGN KEY (to_node_id) REFERENCES topology_nodes(id)
    )");

    // Migration: Add metadata to topology_connections if missing
    $topoCols = $db->getTableColumns('topology_connections');
    if (!in_array('metadata', $topoCols)) {
        $db->exec("ALTER TABLE topology_connections ADD COLUMN metadata TEXT");
    }

    // Migration: Add metadata to topology_nodes if missing (just in case)
    $topoNodeCols = $db->getTableColumns('topology_nodes');
    if (!in_array('metadata', $topoNodeCols)) {
        $db->exec("ALTER TABLE topology_nodes ADD COLUMN metadata TEXT");
    }

    // 27. Activity Logs (User Actions)
    $db->exec("CREATE TABLE IF NOT EXISTS activity_logs (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        user_id INTEGER NOT NULL,
        user_role VARCHAR(191) NOT NULL, -- company_admin, manager, reseller
        action TEXT NOT NULL, -- add, update, delete
        target_type TEXT NOT NULL, -- user, router, package, etc.
        target_id INTEGER,
        description TEXT,
        ip_address TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $activityLogsCols = $db->getTableColumns('activity_logs');
    if (!in_array('login_log_id', $activityLogsCols)) {
        $db->exec("ALTER TABLE activity_logs ADD COLUMN login_log_id INTEGER");
    }


    // 28. Login Logs (Login History)
    $db->exec("CREATE TABLE IF NOT EXISTS login_logs (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER,
        user_id INTEGER NOT NULL,
        user_role VARCHAR(191) NOT NULL,
        username TEXT,
        ip_address TEXT,
        device_info TEXT,
        status VARCHAR(191) DEFAULT 'success', -- success, failed
        login_time DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $loginLogsCols = $db->getTableColumns('login_logs');
    if (!in_array('logout_time', $loginLogsCols)) {
        $db->exec("ALTER TABLE login_logs ADD COLUMN logout_time DATETIME");
    }


    // 29. SMS Gateways (Super Admin)
    $db->exec("CREATE TABLE IF NOT EXISTS sms_gateways (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        name TEXT NOT NULL,          -- e.g. 'Twilio', 'GreenWeb', 'Alpha'
        api_url TEXT NOT NULL,       -- Endpoint URL
        api_key TEXT NOT NULL,       -- API Key / Token
        sender_id TEXT,              -- Sender ID / Masking
        status VARCHAR(191) DEFAULT 'inactive', -- active, inactive
        is_default INTEGER DEFAULT 0, -- 1 = Default Gateway
        gateway_type VARCHAR(50) DEFAULT 'generic', -- generic, custom
        device_id TEXT,
        param_api_key VARCHAR(100) DEFAULT 'api_key',
        param_number VARCHAR(100) DEFAULT 'number',
        param_message VARCHAR(100) DEFAULT 'message',
        param_sender_id VARCHAR(100) DEFAULT 'sender_id'
    )");

    // 30. Company SMS Credits
    $db->exec("CREATE TABLE IF NOT EXISTS company_sms_credits (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL UNIQUE,
        balance INTEGER DEFAULT 0, -- Available SMS Count
        total_purchased INTEGER DEFAULT 0,
        total_sent INTEGER DEFAULT 0,
        expiry_date DATETIME, -- End of 30-day validity
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 31. SMS Logs (History)
    $db->exec("CREATE TABLE IF NOT EXISTS sms_logs (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        recipient TEXT NOT NULL,
        message TEXT NOT NULL,
        cost INTEGER DEFAULT 1,     -- Credit Cost per SMS
        gateway_used TEXT,          -- Which gateway sent it
        status VARCHAR(191) DEFAULT 'pending', -- pending, sent, failed
        api_response TEXT,          -- Raw response from Gateway
        sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        sms_type VARCHAR(50) DEFAULT 'manual' -- manual, welcome, recharge, alert
    )");

    $smsLogCols = $db->getTableColumns('sms_logs');
    if (!in_array('sms_type', $smsLogCols)) {
        $db->exec("ALTER TABLE sms_logs ADD COLUMN sms_type VARCHAR(50) DEFAULT 'manual'");
    }

    // Migration: Drop foreign key constraint on sms_logs if it exists
    try {
        $db->exec("ALTER TABLE sms_logs DROP FOREIGN KEY sms_logs_ibfk_1");
    } catch (Exception $e) {
        // FK doesn't exist or already dropped
    }


    // Migration for sms_gateways
    $gwCols = $db->getTableColumns('sms_gateways');
    if (!in_array('gateway_type', $gwCols)) {
        $db->exec("ALTER TABLE sms_gateways ADD COLUMN gateway_type VARCHAR(50) DEFAULT 'generic'");
    }
    if (!in_array('device_id', $gwCols)) {
        $db->exec("ALTER TABLE sms_gateways ADD COLUMN device_id TEXT");
    }
    if (!in_array('param_api_key', $gwCols)) {
        $db->exec("ALTER TABLE sms_gateways ADD COLUMN param_api_key VARCHAR(100) DEFAULT 'api_key'");
    }
    if (!in_array('param_number', $gwCols)) {
        $db->exec("ALTER TABLE sms_gateways ADD COLUMN param_number VARCHAR(100) DEFAULT 'number'");
    }
    if (!in_array('param_message', $gwCols)) {
        $db->exec("ALTER TABLE sms_gateways ADD COLUMN param_message VARCHAR(100) DEFAULT 'message'");
    }
    if (!in_array('param_sender_id', $gwCols)) {
        $db->exec("ALTER TABLE sms_gateways ADD COLUMN param_sender_id VARCHAR(100) DEFAULT 'sender_id'");
    }

    // Migration for company_sms_credits
    $smsCreditCols = $db->getTableColumns('company_sms_credits');
    if (!in_array('expiry_date', $smsCreditCols)) {
        $db->exec("ALTER TABLE company_sms_credits ADD COLUMN expiry_date DATETIME");
    }

    // Migration for sms_recharge_requests
    $smsReqCols = $db->getTableColumns('sms_recharge_requests');
    if (!in_array('payment_gateway_id', $smsReqCols)) {
        $db->exec("ALTER TABLE sms_recharge_requests ADD COLUMN payment_gateway_id INTEGER");
    }
    if (!in_array('transaction_id', $smsReqCols)) {
        $db->exec("ALTER TABLE sms_recharge_requests ADD COLUMN transaction_id VARCHAR(255)");
    }
    if (!in_array('notes', $smsReqCols)) {
        $db->exec("ALTER TABLE sms_recharge_requests ADD COLUMN notes TEXT");
    }

    // 32. SMS Recharge Requests
    $db->exec("CREATE TABLE IF NOT EXISTS sms_recharge_requests (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        requested_amount INTEGER NOT NULL,
        payment_gateway_id INTEGER,
        transaction_id VARCHAR(255),
        notes TEXT,
        status VARCHAR(191) DEFAULT 'pending', -- pending, approved, rejected
        admin_note TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");


    // 33. Marketing: Leads
    $db->exec("CREATE TABLE IF NOT EXISTS leads (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        name TEXT NOT NULL,
        email TEXT,
        phone TEXT,
        source TEXT, -- Website, Referral, Cold Call
        status VARCHAR(191) DEFAULT 'new', -- new, contacted, converted, lost
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 34. Marketing: Campaigns
    $db->exec("CREATE TABLE IF NOT EXISTS marketing_campaigns (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        subject TEXT NOT NULL,
        body TEXT NOT NULL,
        target_audience VARCHAR(255) DEFAULT 'leads', -- leads, customers, all
        status VARCHAR(191) DEFAULT 'draft', -- draft, sent
        sent_at DATETIME,
        total_recipients INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 35. Marketing: Templates
    $db->exec("CREATE TABLE IF NOT EXISTS marketing_templates (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        name TEXT NOT NULL,
        subject TEXT,
        body TEXT,
        last_updated DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 36. Expense Categories
    $db->exec("CREATE TABLE IF NOT EXISTS expense_categories (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        name VARCHAR(255) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 37. Expenses
    $db->exec("CREATE TABLE IF NOT EXISTS expenses (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        category_id INTEGER,
        amount DECIMAL(15,2) NOT NULL,
        description TEXT,
        expense_date DATE NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (category_id) REFERENCES expense_categories(id)
    )");

    // 38. Custom Earnings
    $db->exec("CREATE TABLE IF NOT EXISTS income_categories (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        name VARCHAR(255) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS custom_earnings (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        category_id INTEGER,
        amount DECIMAL(15,2) NOT NULL,
        description TEXT,
        income_date DATE NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (category_id) REFERENCES income_categories(id)
    )");

    // Indices for Custom Earnings
    $db->createIndex("idx_income_company", "custom_earnings", "company_id");
    $db->createIndex("idx_income_date", "custom_earnings", "income_date");
    $db->createIndex("idx_income_cats_company", "income_categories", "company_id");

    // 38. Inventory Stock
    $db->exec("CREATE TABLE IF NOT EXISTS inventory_stock (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        brand VARCHAR(100),
        model VARCHAR(100),
        serial_no VARCHAR(100) UNIQUE,
        status VARCHAR(191) DEFAULT 'in_stock',
        purchase_date DATE,
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // --- Migration for Inventory Stock Table ---
    $invCols = $db->getTableColumns('inventory_stock');
    if (!in_array('type', $invCols)) {
        $db->exec("ALTER TABLE inventory_stock ADD COLUMN type VARCHAR(191)");
    }
    if (!in_array('category', $invCols)) {
        $db->exec("ALTER TABLE inventory_stock ADD COLUMN category VARCHAR(191)");
    }
    if (!in_array('barcode', $invCols)) {
        $db->exec("ALTER TABLE inventory_stock ADD COLUMN barcode VARCHAR(191)");
    }
    if (!in_array('quantity', $invCols)) {
        $db->exec("ALTER TABLE inventory_stock ADD COLUMN quantity INTEGER DEFAULT 0");
    }
    if (!in_array('unit', $invCols)) {
        $db->exec("ALTER TABLE inventory_stock ADD COLUMN unit VARCHAR(50)");
    }
    if (!in_array('min_quantity', $invCols)) {
        $db->exec("ALTER TABLE inventory_stock ADD COLUMN min_quantity INTEGER DEFAULT 0");
    }
    if (!in_array('supplier', $invCols)) {
        $db->exec("ALTER TABLE inventory_stock ADD COLUMN supplier VARCHAR(191)");
    }
    if (!in_array('price', $invCols)) {
        $db->exec("ALTER TABLE inventory_stock ADD COLUMN price DECIMAL(10,2) DEFAULT 0.00");
    }

    // 38.5 Inventory Categories Table
    $db->exec("CREATE TABLE IF NOT EXISTS inventory_categories (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        name VARCHAR(255) NOT NULL,
        icon VARCHAR(255) DEFAULT 'fa-tag',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    try {
        $catCols = $db->getTableColumns('inventory_categories');
        if (!in_array('icon', $catCols)) {
            $db->exec("ALTER TABLE inventory_categories ADD COLUMN icon VARCHAR(255) DEFAULT 'fa-tag'");
        }
    } catch (Exception $e) {
        error_log("Failed to add icon column: " . $e->getMessage());
    }

    // Migrate existing categories
    try {
        $db->exec("INSERT INTO inventory_categories (company_id, name)
                   SELECT DISTINCT company_id, category 
                   FROM inventory_stock 
                   WHERE category IS NOT NULL AND category != '' 
                   AND NOT EXISTS (
                       SELECT 1 FROM inventory_categories 
                       WHERE inventory_categories.company_id = inventory_stock.company_id 
                       AND inventory_categories.name = inventory_stock.category
                   )");
    } catch (Exception $e) {
        error_log("Failed to seed inventory_categories: " . $e->getMessage());
    }

    // 39. Customer Inventory (Assignment)
    $db->exec("CREATE TABLE IF NOT EXISTS customer_inventory (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        user_id INTEGER NULL,
        stock_id INTEGER NOT NULL,
        quantity INTEGER DEFAULT 1,
        sale_price DECIMAL(10,2) DEFAULT 0.00,
        type VARCHAR(50) DEFAULT 'sold',
        assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        notes TEXT,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (stock_id) REFERENCES inventory_stock(id)
    )");

    $custInvCols = $db->getTableColumns('customer_inventory');
    if (!in_array('quantity', $custInvCols)) {
        $db->exec("ALTER TABLE customer_inventory ADD COLUMN quantity INTEGER DEFAULT 1");
    }
    if (!in_array('sale_price', $custInvCols)) {
        $db->exec("ALTER TABLE customer_inventory ADD COLUMN sale_price DECIMAL(10,2) DEFAULT 0.00");
    }
    if (!in_array('type', $custInvCols)) {
        $db->exec("ALTER TABLE customer_inventory ADD COLUMN type VARCHAR(50) DEFAULT 'sold'");
    }
    if (!in_array('customer_name', $custInvCols)) {
        $db->exec("ALTER TABLE customer_inventory ADD COLUMN customer_name VARCHAR(255) NULL");
    }
    if (!in_array('customer_phone', $custInvCols)) {
        $db->exec("ALTER TABLE customer_inventory ADD COLUMN customer_phone VARCHAR(50) NULL");
    }
    if (!in_array('payment_status', $custInvCols)) {
        $db->exec("ALTER TABLE customer_inventory ADD COLUMN payment_status VARCHAR(50) DEFAULT 'paid'");
    }
    if (!in_array('invoice_no', $custInvCols)) {
        $db->exec("ALTER TABLE customer_inventory ADD COLUMN invoice_no VARCHAR(255) NULL");
    }
    
    // Ensure user_id allows NULL
    try {
        $db->exec("ALTER TABLE customer_inventory MODIFY user_id INTEGER NULL");
    } catch (Exception $e) {
        error_log("Failed to modify user_id to nullable: " . $e->getMessage());
    }

    // Populate missing invoice numbers for legacy sales
    try {
        $legacy_sells = $db->fetchAll("
            SELECT DISTINCT DATE_FORMAT(assigned_at, '%Y-%m-%d %H:%i') as minute_key, assigned_at, user_id, customer_name, customer_phone 
            FROM customer_inventory 
            WHERE invoice_no IS NULL
        ");
        foreach ($legacy_sells as $sell) {
            $inv_no = "INV-LEG-" . date('YmdHi', strtotime($sell['assigned_at'])) . "-" . strtoupper(substr(md5(($sell['user_id'] ?: 0) . '_' . ($sell['customer_name'] ?: '')), 0, 4));
            
            $update_sql = "UPDATE customer_inventory SET invoice_no = ? WHERE DATE_FORMAT(assigned_at, '%Y-%m-%d %H:%i') = ? AND invoice_no IS NULL";
            $params = [$inv_no, $sell['minute_key']];
            
            if ($sell['user_id']) {
                $update_sql .= " AND user_id = ?";
                $params[] = $sell['user_id'];
            } else {
                $update_sql .= " AND user_id IS NULL";
                if ($sell['customer_name']) {
                    $update_sql .= " AND customer_name = ?";
                    $params[] = $sell['customer_name'];
                } else {
                    $update_sql .= " AND customer_name IS NULL";
                }
                if ($sell['customer_phone']) {
                    $update_sql .= " AND customer_phone = ?";
                    $params[] = $sell['customer_phone'];
                } else {
                    $update_sql .= " AND customer_phone IS NULL";
                }
            }
            $db->exec($update_sql, $params);
        }
    } catch (Exception $e) {
        error_log("Failed to migrate legacy customer_inventory invoice numbers: " . $e->getMessage());
    }

    // 40. Referrals
    $db->exec("CREATE TABLE IF NOT EXISTS referrals (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        referrer_id INTEGER NOT NULL,
        referred_id INTEGER,
        reward_amount DECIMAL(10,2) DEFAULT 0,
        status VARCHAR(191) DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (referrer_id) REFERENCES users(id),
        FOREIGN KEY (referred_id) REFERENCES users(id)
    )");

    // 41. Service Orders Table (Specialized Services)
    $db->exec("CREATE TABLE IF NOT EXISTS service_orders (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        customer_name VARCHAR(255) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        email VARCHAR(255),
        address TEXT,
        service_name VARCHAR(255) NOT NULL,
        package_name VARCHAR(255) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        payment_method VARCHAR(191),
        payment_status VARCHAR(50) DEFAULT 'Pending', -- Pending, Paid, Failed
        transaction_id VARCHAR(255),
        status VARCHAR(50) DEFAULT 'Pending', -- Order status: Pending, Contacted, Completed, Cancelled
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Migration for service_orders payment columns
    $svcOrderCols = $db->getTableColumns('service_orders');
    if (!in_array('payment_method', $svcOrderCols)) {
        $db->exec("ALTER TABLE service_orders ADD COLUMN payment_method VARCHAR(191)");
    }
    if (!in_array('payment_status', $svcOrderCols)) {
        $db->exec("ALTER TABLE service_orders ADD COLUMN payment_status VARCHAR(50) DEFAULT 'Pending'");
    }
    if (!in_array('transaction_id', $svcOrderCols)) {
        $db->exec("ALTER TABLE service_orders ADD COLUMN transaction_id VARCHAR(255)");
    }

    // 42. Landing Specialized Services
    $db->exec("CREATE TABLE IF NOT EXISTS landing_services (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        period VARCHAR(100) DEFAULT 'One Time',
        tagline VARCHAR(100), -- e.g. REMOTE SERVICE, PHYSICAL VISIT
        icon VARCHAR(100),
        features TEXT, -- JSON array of features
        sort_order INTEGER DEFAULT 0,
        button_color VARCHAR(20) DEFAULT '#ff8a65',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    // 43. Domain Requests Table (For SaaS White-label)
    $db->exec("CREATE TABLE IF NOT EXISTS domain_requests (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        requested_domain VARCHAR(255) NOT NULL,
        status VARCHAR(50) DEFAULT 'pending', -- pending, approved, rejected
        admin_notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
    )");

    if (!$silent) {
        echo "<li>Tables created/updated.</li>";
        flush();
    }

    // --- CONSOLIDATED INDICES (at the end to ensure tables exist) ---
    if (!$silent) {
        echo "<li>Creating indices (this may take a while)...</li>";
        flush();
    }
    $db->createIndex("idx_logs_company_date", "logs", "company_id, created_at");
    $db->createIndex("idx_logs_type", "logs", "log_type");
    $db->createIndex("idx_logs_router", "logs", "router_id");
    $db->createIndex("idx_logs_created_at", "logs", "created_at");

    $db->createIndex("idx_users_company", "users", "company_id");
    $db->createIndex("idx_users_username", "users", "username");
    $db->createIndex("idx_users_reseller", "users", "reseller_id");
    $db->createIndex("idx_users_router", "users", "router_id");
    $db->createIndex("idx_users_role", "users", "role");
    $db->createIndex("idx_users_status", "users", "status");
    $db->createIndex("idx_users_company_role", "users", "company_id, role");

    $db->createIndex("idx_vouchers_company", "vouchers", "company_id");
    $db->createIndex("idx_vouchers_status", "vouchers", "status");
    $db->createIndex("idx_vouchers_batch", "vouchers", "batch_number");
    $db->createIndex("idx_vouchers_company_price", "vouchers", "company_id, selling_price");

    $db->createIndex("idx_sales_company", "sales", "company_id");
    $db->createIndex("idx_sales_reseller", "sales", "reseller");
    $db->createIndex("idx_sales_date", "sales", "date");

    $db->createIndex("idx_routers_company", "routers", "company_id");
    $db->createIndex("idx_routers_status", "routers", "status");
    $db->createIndex("idx_routers_company_status", "routers", "company_id, status");

    $db->createIndex("idx_subscriptions_company", "subscriptions", "company_id");
    $db->createIndex("idx_subscriptions_status", "subscriptions", "status");
    $db->createIndex("idx_subscriptions_end_date", "subscriptions", "end_date");
    $db->createIndex("idx_subscriptions_company_status", "subscriptions", "company_id, status");

    $db->createIndex("idx_user_bills_company", "user_bills", "company_id");
    $db->createIndex("idx_user_bills_date", "user_bills", "created_at");
    $db->createIndex("idx_user_bills_optimized", "user_bills", "company_id, created_at");

    $db->createIndex("idx_purchase_history_company", "purchase_history", "company_id");
    $db->createIndex("idx_purchase_history_date", "purchase_history", "date");
    $db->createIndex("idx_purchase_history_optimized", "purchase_history", "company_id, voucher_count, date");

    $db->createIndex("idx_sync_hu_router", "sync_hotspot_users", "router_id");
    $db->createIndex("idx_sync_hu_name", "sync_hotspot_users", "name");
    $db->createIndex("idx_sync_hotspot_users", "sync_hotspot_users", "router_id, company_id");

    $db->createIndex("idx_sync_ps_router", "sync_pppoe_secrets", "router_id");
    $db->createIndex("idx_sync_ps_name", "sync_pppoe_secrets", "name");
    $db->createIndex("idx_sync_pppoe_secrets", "sync_pppoe_secrets", "router_id, company_id");

    $db->createIndex("idx_cron_logs_job", "cron_job_logs", "job_name, run_at DESC");

    $db->createIndex("idx_companies_status", "companies", "status");
    $db->createIndex("idx_companies_is_demo", "companies", "is_demo");

    $db->createIndex("idx_ip_logs_user", "ip_logs", "username");
    $db->createIndex("idx_ip_logs_ip", "ip_logs", "framed_ip_address");
    $db->createIndex("idx_ip_logs_time", "ip_logs", "start_time, end_time");

    $db->createIndex("idx_frontend_pages_slug", "frontend_pages", "slug");
    $db->createIndex("idx_frontend_menus_order", "frontend_menus", "sort_order");

    $db->createIndex("idx_activity_logs_company", "activity_logs", "company_id");
    $db->createIndex("idx_activity_logs_date", "activity_logs", "created_at");

    $db->createIndex("idx_login_logs_company", "login_logs", "company_id");
    $db->createIndex("idx_login_logs_user", "login_logs", "user_id");
    $db->createIndex("idx_login_logs_date", "login_logs", "login_time");

    $db->createIndex("idx_sms_logs_company", "sms_logs", "company_id");
    $db->createIndex("idx_sms_logs_date", "sms_logs", "sent_at");

    $db->createIndex("idx_sms_requests_company", "sms_recharge_requests", "company_id");

    $db->createIndex("idx_expenses_company", "expenses", "company_id");
    $db->createIndex("idx_expenses_date", "expenses", "expense_date");
    $db->createIndex("idx_expense_cats_company", "expense_categories", "company_id");

    $db->createIndex("idx_inventory_company", "inventory_stock", "company_id");
    $db->createIndex("idx_inventory_status", "inventory_stock", "status");
    $db->createIndex("idx_cust_inv_user", "customer_inventory", "user_id");
    $db->createIndex("idx_referrals_referrer", "referrals", "referrer_id");
    $db->createIndex("idx_referrals_company", "referrals", "company_id");

    // Performance Indices (Added for Optimization)
    $db->createIndex("idx_rp_company_date", "reseller_payments", "company_id, payment_date");
    $db->createIndex("idx_sales_company_reseller_date", "sales", "company_id, reseller, date");

    // Migration: Add payment_status to sales table
    $salesCols = $db->getTableColumns('sales');
    if (!in_array('payment_status', $salesCols)) {
        $db->exec("ALTER TABLE sales ADD COLUMN payment_status VARCHAR(50) DEFAULT 'paid'");
    }

    // --- Migration for Voucher Profiles (Advanced Bandwidth & FUP) ---
    $vp_cols = $db->getTableColumns('voucher_profiles');
    if (!in_array('base_speed', $vp_cols)) {
        $db->exec("ALTER TABLE voucher_profiles ADD COLUMN base_speed VARCHAR(100) DEFAULT NULL");
    }
    if (!in_array('burst_limit', $vp_cols)) {
        $db->exec("ALTER TABLE voucher_profiles ADD COLUMN burst_limit VARCHAR(100) DEFAULT NULL");
    }
    if (!in_array('burst_threshold', $vp_cols)) {
        $db->exec("ALTER TABLE voucher_profiles ADD COLUMN burst_threshold VARCHAR(100) DEFAULT NULL");
    }
    if (!in_array('burst_time', $vp_cols)) {
        $db->exec("ALTER TABLE voucher_profiles ADD COLUMN burst_time VARCHAR(50) DEFAULT NULL");
    }
    if (!in_array('fup_limit', $vp_cols)) {
        $db->exec("ALTER TABLE voucher_profiles ADD COLUMN fup_limit DECIMAL(15,2) DEFAULT 0");
    }
    if (!in_array('fup_profile', $vp_cols)) {
        $db->exec("ALTER TABLE voucher_profiles ADD COLUMN fup_profile VARCHAR(191) DEFAULT NULL");
    }
    if (!in_array('show_in_portal', $vp_cols)) {
        $db->exec("ALTER TABLE voucher_profiles ADD COLUMN show_in_portal TINYINT DEFAULT 1");
    }

    // Covering Indices for Dashboard Stats
    $db->createIndex("idx_subscriptions_status_price", "subscriptions", "status, price");
    $db->createIndex("idx_users_stats", "users", "company_id, role, connection_type");


    // 14. Facebook Conversations Table
    $db->exec("CREATE TABLE IF NOT EXISTS fb_conversations (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        sender_psid VARCHAR(255) NOT NULL,
        sender_name VARCHAR(255),
        last_message TEXT,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // 15. Facebook Messages Table
    $db->exec("CREATE TABLE IF NOT EXISTS fb_messages (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        conversation_id INTEGER NOT NULL,
        message_text TEXT,
        direction VARCHAR(191) NOT NULL,
        timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (conversation_id) REFERENCES fb_conversations(id)
    )");

    // 21. Company Settlements Table
    $db->exec("CREATE TABLE IF NOT EXISTS company_settlements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INT NOT NULL,
        payment_id INT NOT NULL,
        total_amount DECIMAL(15,2) NOT NULL,
        commission_amount DECIMAL(15,2) NOT NULL,
        settlement_amount DECIMAL(15,2) NOT NULL,
        status VARCHAR(50) DEFAULT 'pending', -- pending, paid
        paid_at DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX (company_id),
        INDEX (payment_id),
        INDEX (status)
    )");

    // 16. Router Downtimes Tracking
    $db->exec("CREATE TABLE IF NOT EXISTS router_downtimes (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        router_id INTEGER NOT NULL,
        offline_time DATETIME NOT NULL,
        online_time DATETIME DEFAULT NULL,
        duration_minutes INTEGER DEFAULT NULL,
        last_error TEXT,
        sms_sent TINYINT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (router_id) REFERENCES routers(id),
        INDEX idx_downtime_router (router_id),
        INDEX idx_downtime_company (company_id),
        INDEX idx_downtime_online_time (online_time),
        INDEX idx_downtime_offline_time (offline_time)
    )");

    // Migration for router_downtimes
    $rdCols = $db->getTableColumns('router_downtimes');
    if (!in_array('last_error', $rdCols)) {
        $db->exec("ALTER TABLE router_downtimes ADD COLUMN last_error TEXT");
    }
    if (!in_array('sms_sent', $rdCols)) {
        $db->exec("ALTER TABLE router_downtimes ADD COLUMN sms_sent TINYINT DEFAULT 0");
    }
    if (!in_array('offline_time', $rdCols)) {
         // This index is useful for reporting
         $db->createIndex("idx_downtime_offline_time", "router_downtimes", "offline_time");
    }

    // 16. VPS Servers Table (REMOVED)
    // $db->exec("CREATE TABLE IF NOT EXISTS vps_servers (
    //     id INT PRIMARY KEY AUTO_INCREMENT,
    //     name VARCHAR(191) NOT NULL,
    //     ip_address VARCHAR(191) NOT NULL,
    //     ssh_port INTEGER DEFAULT 22,
    //     ssh_user VARCHAR(191) DEFAULT 'root',
    //     ssh_password TEXT,
    //     ssh_key TEXT,
    //     vpn_type VARCHAR(191) DEFAULT 'l2tp',
    //     status VARCHAR(191) DEFAULT 'active',
    //     created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    // )");

    // 17. VPN Tunnels (REMOVED)
    // $db->exec("CREATE TABLE IF NOT EXISTS vpn_tunnels (
    //     id INT PRIMARY KEY AUTO_INCREMENT,
    //     vps_id INTEGER NOT NULL,
    //     company_id INTEGER NOT NULL,
    //     username VARCHAR(191) NOT NULL,
    //     password TEXT NOT NULL,
    //     remote_port INTEGER,
    //     api_port INTEGER,
    //     web_port INTEGER,
    //     rdp_port INTEGER,
    //     smb_port INTEGER,
    //     pc_name VARCHAR(191),
    //     internal_ip VARCHAR(191),
    //     status VARCHAR(191) DEFAULT 'active',
    //     expiry_date DATETIME,
    //     created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    //     FOREIGN KEY (vps_id) REFERENCES vps_servers(id),
    //     FOREIGN KEY (company_id) REFERENCES companies(id)
    // )");

    // OLTs Table
    $db->exec("CREATE TABLE IF NOT EXISTS olts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        ip_address VARCHAR(255) NOT NULL,
        username VARCHAR(100) NULL,
        password VARCHAR(255) NULL,
        port INT DEFAULT 23,
        protocol VARCHAR(50) DEFAULT 'telnet',
        snmp_community VARCHAR(100) DEFAULT 'public',
        olt_brand VARCHAR(100) DEFAULT 'generic',
        status VARCHAR(50) DEFAULT 'enabled',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    $oltCols = $db->getTableColumns('olts');
    if (!empty($oltCols)) {
        if (!in_array('protocol', $oltCols)) {
            $db->exec("ALTER TABLE olts ADD COLUMN protocol VARCHAR(50) DEFAULT 'telnet'");
        }
        if (!in_array('port', $oltCols)) {
            $db->exec("ALTER TABLE olts ADD COLUMN port INT DEFAULT 23");
        }
        if (!in_array('username', $oltCols)) {
            $db->exec("ALTER TABLE olts ADD COLUMN username VARCHAR(100) NULL");
        }
        if (!in_array('password', $oltCols)) {
            $db->exec("ALTER TABLE olts ADD COLUMN password VARCHAR(255) NULL");
        }
        if (!in_array('snmp_community', $oltCols)) {
            $db->exec("ALTER TABLE olts ADD COLUMN snmp_community VARCHAR(100) DEFAULT 'public'");
        }
        if (!in_array('olt_brand', $oltCols)) {
            $db->exec("ALTER TABLE olts ADD COLUMN olt_brand VARCHAR(100) DEFAULT 'generic'");
        }
        if (!in_array('status', $oltCols)) {
            $db->exec("ALTER TABLE olts ADD COLUMN status VARCHAR(50) DEFAULT 'enabled'");
        }
    }

    // --- Performance Indexes ---
    $db->createIndex('idx_users_comp_role_status', 'users', 'company_id, role, status');
    $db->createIndex('idx_users_username_comp', 'users', 'username, company_id');
    $db->createIndex('idx_sales_comp_date', 'sales', 'company_id, date');
    $db->createIndex('idx_reseller_payments_comp_date', 'reseller_payments', 'company_id, payment_date');
    $db->createIndex('idx_expenses_comp_date', 'expenses', 'company_id, expense_date');
    $db->createIndex('idx_sync_hotspot_router', 'sync_hotspot_users', 'router_id');
    $db->createIndex('idx_sync_pppoe_router', 'sync_pppoe_secrets', 'router_id');
    $db->createIndex("idx_logs_comp_created", "logs", "company_id, created_at");
    $db->createIndex('idx_router_cache_key_expires', 'router_cache', 'cache_key, expires_at');
    $db->createIndex('idx_users_comp_reseller_role', 'users', 'company_id, reseller_id, role');
    $db->createIndex('idx_vouchers_comp_assigned_status', 'vouchers', 'company_id, assigned_to(191), status');
    $db->createIndex('idx_users_comp_res_role_status', 'users', 'company_id, reseller_id, role, status');
    $db->createIndex('idx_sales_reseller_report', 'sales', 'reseller, company_id, date');


    // Notification Indexes
    $db->createIndex("idx_notifications_comp_target", "notifications", "company_id, target_role");
    $db->createIndex("idx_notifications_sender", "notifications", "sender_role, sender_id");
    $db->createIndex("idx_notifications_created", "notifications", "created_at");
    $db->createIndex("idx_notif_reads_user_role", "notification_reads", "user_id, user_role");

    // Create Customer Support Tickets Tables
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS customer_tickets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            customer_id INT NOT NULL,
            customer_username VARCHAR(191) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            status VARCHAR(50) DEFAULT 'open',
            priority VARCHAR(50) DEFAULT 'normal',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
            FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $db->exec("CREATE TABLE IF NOT EXISTS customer_ticket_replies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ticket_id INT NOT NULL,
            sender_id INT NOT NULL,
            sender_role VARCHAR(50) NOT NULL,
            sender_name VARCHAR(191) NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (ticket_id) REFERENCES customer_tickets(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (Exception $e) {
        error_log("Failed to create customer ticket tables: " . $e->getMessage());
    }
    // Create Reseller Custom Rates Table
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS reseller_rates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            reseller_username VARCHAR(191) NOT NULL,
            profile_id INT NOT NULL,
            custom_price DECIMAL(10, 2) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_reseller_profile (company_id, reseller_username, profile_id),
            FOREIGN KEY (company_id) REFERENCES companies(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (Exception $e) {
        error_log("Failed to create reseller rates table: " . $e->getMessage());
    }

    // Create Company Announcements Table
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS company_announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            text TEXT NOT NULL,
            target_type VARCHAR(50) DEFAULT 'all', -- all, reseller, customer
            status VARCHAR(10) DEFAULT 'on',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (Exception $e) {
        error_log("Failed to create company announcements table: " . $e->getMessage());
    }

    // Create Portal Links (Useful Websites) Table
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS portal_links (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NULL, -- NULL means global / super admin link
            title VARCHAR(255) NOT NULL,
            url VARCHAR(255) NOT NULL,
            icon VARCHAR(50) DEFAULT 'fa-globe',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (Exception $e) {
        error_log("Failed to create portal_links table: " . $e->getMessage());
    }

    // Create Company Disabled Links Table (Allows companies to hide global links)
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS company_disabled_links (
            company_id INT NOT NULL,
            link_id INT NOT NULL,
            PRIMARY KEY (company_id, link_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
            FOREIGN KEY (link_id) REFERENCES portal_links(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (Exception $e) {
        error_log("Failed to create company_disabled_links table: " . $e->getMessage());
    }

    // Create Amount Change History Table
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS amount_change_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            type VARCHAR(50) NOT NULL, -- earning, expense
            record_id INT NOT NULL,
            old_amount DECIMAL(15, 2) NOT NULL,
            new_amount DECIMAL(15, 2) NOT NULL,
            changed_by_username VARCHAR(191) NOT NULL,
            changed_by_role VARCHAR(191) NOT NULL,
            changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (Exception $e) {
        error_log("Failed to create amount_change_history table: " . $e->getMessage());
    }

    // Create Coupons Table
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS coupons (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(191) NOT NULL UNIQUE,
            type VARCHAR(50) NOT NULL, -- percentage, fixed
            value DECIMAL(10, 2) NOT NULL,
            min_purchase DECIMAL(10, 2) DEFAULT 0.00,
            max_uses INT DEFAULT 0, -- 0 = unlimited
            used_count INT DEFAULT 0,
            expiry_date DATE DEFAULT NULL,
            status VARCHAR(50) DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (Exception $e) {
        error_log("Failed to create coupons table: " . $e->getMessage());
    }

    // Add coupon_code to subscriptions table if not exists
    try {
        $subCols = $db->getTableColumns('subscriptions');
        if (!in_array('coupon_code', $subCols)) {
            $db->exec("ALTER TABLE subscriptions ADD COLUMN coupon_code VARCHAR(191) DEFAULT NULL");
        }
    } catch (Exception $e) {
        error_log("Failed to add coupon_code column to subscriptions: " . $e->getMessage());
    }

    // Add targeting columns to coupons table if not exist
    try {
        $couponCols = $db->getTableColumns('coupons');
        if (!in_array('target_type', $couponCols)) {
            $db->exec("ALTER TABLE coupons ADD COLUMN target_type VARCHAR(50) DEFAULT 'all'");
        }
        if (!in_array('target_companies', $couponCols)) {
            $db->exec("ALTER TABLE coupons ADD COLUMN target_companies TEXT DEFAULT NULL");
        }
        if (!in_array('package_target_type', $couponCols)) {
            $db->exec("ALTER TABLE coupons ADD COLUMN package_target_type VARCHAR(50) DEFAULT 'all'");
        }
        if (!in_array('target_packages', $couponCols)) {
            $db->exec("ALTER TABLE coupons ADD COLUMN target_packages TEXT DEFAULT NULL");
        }
        if (!in_array('is_secret', $couponCols)) {
            $db->exec("ALTER TABLE coupons ADD COLUMN is_secret TINYINT DEFAULT 0");
        }
    } catch (Exception $e) {
        error_log("Failed to add target columns to coupons table: " . $e->getMessage());
    }

    // Migrate Legacy Invoices
    migrateLegacyInvoices($db);

    // Cleanup any invalid inventory stock statuses (where quantity > 0 but status was 'sold')
    try {
        $db->exec("UPDATE inventory_stock SET status = 'in_stock' WHERE quantity > 0 AND status = 'sold'");
    } catch (Exception $e) {
        error_log("Failed to auto-correct inventory stock status: " . $e->getMessage());
    }

    // Resolve duplicate username constraint by dropping global unique index on username
    // and adding unique index per company + username.
    try {
        $db->exec("ALTER TABLE users DROP INDEX idx_users_username_unique");
    } catch (Exception $e) {
        // Might not exist or SQLite doesn't use DROP INDEX with ALTER TABLE
        try {
            $db->exec("DROP INDEX idx_users_username_unique");
        } catch (Exception $e2) {
            // Ignore
        }
    }

    try {
        $db->exec("CREATE UNIQUE INDEX idx_users_company_username_unique ON users (company_id, username)");
    } catch (Exception $e) {
        error_log("Failed to create idx_users_company_username_unique: " . $e->getMessage());
    }

    if (!$silent) {
        echo "<li>Schema initialization complete!</li>";
        echo "</ul>";
        flush();
    }

    // Update or Insert the schema version
    try {
        $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('schema_version', ?) 
                   ON DUPLICATE KEY UPDATE setting_value = ?", [$schema_version, $schema_version]);
    } catch (Exception $e) {
        // Silently fail or log to error log
        error_log("Schema Update Error: " . $e->getMessage());
    }
}
?>