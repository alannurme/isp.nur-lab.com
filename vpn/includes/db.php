<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.cookie_lifetime', 31536000);
    ini_set('session.gc_maxlifetime', 31536000);
}

if (session_status() === PHP_SESSION_ACTIVE) {
    $secure = isset($_SERVER['HTTPS']) || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    if (PHP_VERSION_ID >= 70300) {
        setcookie(session_name(), session_id(), [
            'expires' => time() + 31536000,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    } else {
        setcookie(session_name(), session_id(), time() + 31536000, '/; SameSite=Lax', '', $secure, true);
    }
}

date_default_timezone_set('Asia/Dhaka');
$db_file = __DIR__ . '/../database/database.sqlite';

try {
    require_once __DIR__ . '/../../includes/db.php';
    $db = Database::getInstance()->getPdo();

    // ── ADMINS ──────────────────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_admins (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        username   VARCHAR(255) UNIQUE,
        password   VARCHAR(255),
        name       VARCHAR(255),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // ── ROUTERS ──────────────────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_routers (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        name       VARCHAR(255),
        ip_address VARCHAR(255),
        username   VARCHAR(255),
        password   VARCHAR(255),
        api_port   INT DEFAULT 8728,
        pool_range VARCHAR(255),
        vpn_type   VARCHAR(50) DEFAULT 'ovpn',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // ── CUSTOMERS ─────────────────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_customers (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        name       VARCHAR(255),
        phone      VARCHAR(255),
        email      VARCHAR(255),
        address    TEXT,
        password   VARCHAR(255),
        balance    DECIMAL(10,2) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // ── PACKAGES ──────────────────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_packages (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        name          VARCHAR(255),
        price         DECIMAL(10,2),
        offer_price   DECIMAL(10,2) DEFAULT NULL,
        duration_days INT DEFAULT 30,
        duration_qty  INT DEFAULT 30,
        duration_unit VARCHAR(50) DEFAULT 'days',
        description   TEXT,
        created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // ── VPN ACCOUNTS ──────────────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_accounts (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT,
        router_id   INT,
        package_id  INT,
        vpn_user    VARCHAR(255),
        vpn_pass    VARCHAR(255),
        vpn_ip      VARCHAR(255),
        vpn_type    VARCHAR(50) DEFAULT 'ovpn',
        status      VARCHAR(50) DEFAULT 'active',
        expiry_date DATETIME,
        created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // ── PAYMENTS ──────────────────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_payments (
        id           INT AUTO_INCREMENT PRIMARY KEY,
        customer_id  INT,
        amount       DECIMAL(10,2),
        package_name VARCHAR(255),
        invoice_id   VARCHAR(255) UNIQUE,
        status       VARCHAR(50) DEFAULT 'PENDING',
        created_at   DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // ── SETTINGS ──────────────────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_settings (
        id    INT AUTO_INCREMENT PRIMARY KEY,
        `key` VARCHAR(255) UNIQUE,
        value TEXT
    )");

    // Default settings
    $defaults = [
        'up_api_key'  => '',
        'up_api_url'  => '',
        'site_name'   => 'MikroVPN',
    ];
    $ins = $db->prepare("INSERT IGNORE INTO vpn_settings (`key`, value) VALUES (?, ?)");
    foreach ($defaults as $k => $v) {
        $ins->execute([$k, $v]);
    }

    // ── PORT FORWARDS ─────────────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_port_forwards (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        vpn_id        INT,
        vpn_account_id INT,
        public_port   INT,
        internal_port INT,
        private_port  INT,
        protocol      VARCHAR(50) DEFAULT 'tcp',
        comment       VARCHAR(255),
        service_name  VARCHAR(255),
        created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // ── SUPPORT TICKETS ───────────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_support_tickets (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT,
        subject     VARCHAR(255),
        status      VARCHAR(50) DEFAULT 'open',
        created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // ── SUPPORT MESSAGES ──────────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_support_messages (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        ticket_id   INT,
        sender_type VARCHAR(50),
        sender_id   INT,
        message     TEXT,
        created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // ── WALLET TRANSACTIONS ───────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_wallet_transactions (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        type        VARCHAR(50) NOT NULL,
        amount      DECIMAL(10,2) NOT NULL,
        description TEXT,
        invoice_id  VARCHAR(255),
        created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // ── REFERRAL EARNINGS ─────────────────────────────────────
    $db->exec("CREATE TABLE IF NOT EXISTS vpn_referral_earnings (
        id              INT AUTO_INCREMENT PRIMARY KEY,
        referrer_id     INT NOT NULL,
        referred_id     INT NOT NULL,
        purchase_amount DECIMAL(10,2) NOT NULL,
        percentage      DECIMAL(10,2) NOT NULL,
        amount          DECIMAL(10,2) NOT NULL,
        description     VARCHAR(255),
        created_at      DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // ── MIGRATIONS: পুরনো ডেটাবেজে মিসিং কলাম যোগ করা ──────
    $migrate = function($table, $col, $definition) use ($db) {
        // Only run if table exists
        $result = $db->query("SHOW TABLES LIKE '$table'");
        if ($result->rowCount() > 0) {
            $cols = $db->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            $names = array_column($cols, 'Field');
            if (!in_array($col, $names)) {
                $db->exec("ALTER TABLE `$table` ADD COLUMN `$col` $definition");
            }
        }
    };

    $migrate('vpn_accounts', 'package_id',  'INT');
    $migrate('vpn_accounts', 'expiry_date', 'DATETIME');
    $migrate('vpn_accounts', 'status',      "VARCHAR(50) DEFAULT 'active'");
    $migrate('vpn_customers',    'email',       'VARCHAR(255)');
    $migrate('vpn_customers',    'password',    'VARCHAR(255)');
    $migrate('vpn_customers',    'balance',     'DECIMAL(10,2) DEFAULT 0');
    $migrate('vpn_customers',    'referred_by', 'INT DEFAULT NULL');
    $migrate('vpn_customers',    'referral_balance', 'DECIMAL(10,2) DEFAULT 0.00');
    $migrate('vpn_port_forwards','vpn_id',      'INT');
    $migrate('vpn_port_forwards','comment',     'VARCHAR(255)');
    $migrate('vpn_port_forwards','is_extra',    'TINYINT DEFAULT 0');
    $migrate('vpn_payments',     'package_name','VARCHAR(255)');
    $migrate('vpn_payments',     'invoice_id',  'VARCHAR(255)');
    $migrate('vpn_packages',     'offer_price', 'DECIMAL(10,2) DEFAULT NULL');
    $migrate('vpn_packages',     'extra_port_price', 'DECIMAL(10,2) DEFAULT 50.00');
    $migrate('vpn_packages',     'duration_qty', 'INT DEFAULT 30');
    $migrate('vpn_packages',     'duration_unit', "VARCHAR(50) DEFAULT 'days'");
    $migrate('vpn_packages',     'router_id', 'INT DEFAULT NULL');
    $migrate('packages',         'vpn_package_id', 'INT DEFAULT NULL');
    $migrate('packages',         'sms_credit', 'INT DEFAULT 0');
    $migrate('vpn_routers',      'server_pubkey', 'TEXT DEFAULT NULL');
    $migrate('vpn_accounts',     'client_private_key', 'TEXT DEFAULT NULL');
    $migrate('vpn_accounts',     'client_public_key', 'TEXT DEFAULT NULL');

    // Migration to change default vpn_type and convert existing l2tp to ovpn
    try {
        $db->exec("ALTER TABLE vpn_routers MODIFY COLUMN vpn_type VARCHAR(50) DEFAULT 'ovpn'");
        $db->exec("ALTER TABLE vpn_accounts MODIFY COLUMN vpn_type VARCHAR(50) DEFAULT 'ovpn'");
        $db->exec("UPDATE vpn_routers SET vpn_type = 'ovpn' WHERE vpn_type = 'l2tp' OR vpn_type IS NULL OR vpn_type = ''");
        $db->exec("UPDATE vpn_accounts SET vpn_type = 'ovpn' WHERE vpn_type = 'l2tp' OR vpn_type IS NULL OR vpn_type = ''");
    } catch (Exception $e) {
        // Ignore if alter is not supported or fails
    }

    // Default settings
    $defaults = [
        'up_api_key'  => '',
        'up_api_url'  => '',
        'site_name'   => 'MikroVPN',
        'referral_commission_percent' => '10',
    ];
    $ins = $db->prepare("INSERT IGNORE INTO vpn_settings (`key`, value) VALUES (?, ?)");
    foreach ($defaults as $k => $v) {
        $ins->execute([$k, $v]);
    }

} catch (Exception $e) {
    die("Database Connection Error: " . $e->getMessage());
}

// ── REFERRAL SYSTEM COMMISSION Payout Helper ───────────────────────
function awardReferralCommission($db, $customerId, $purchaseAmount, $description) {
    try {
        // Find if this customer was referred by someone
        $stmt = $db->prepare("SELECT referred_by FROM vpn_customers WHERE id = ?");
        $stmt->execute([$customerId]);
        $referrerId = $stmt->fetchColumn();

        if ($referrerId && (int)$referrerId > 0 && (int)$referrerId !== (int)$customerId) {
            // Get commission percentage from vpn_settings
            $stmt_pct = $db->prepare("SELECT value FROM vpn_settings WHERE `key` = 'referral_commission_percent'");
            $stmt_pct->execute();
            $percentage = (float)($stmt_pct->fetchColumn() ?: 10);

            // Calculate commission
            $commission = round(($purchaseAmount * $percentage) / 100, 2);

            if ($commission > 0) {
                // Fetch referred user's name
                $stmt_name = $db->prepare("SELECT name FROM vpn_customers WHERE id = ?");
                $stmt_name->execute([$customerId]);
                $referredName = $stmt_name->fetchColumn() ?: "User #$customerId";

                $full_description = $description . " (Referral: " . $referredName . ")";

                // Handle transaction safety
                $in_tx = $db->inTransaction();
                if (!$in_tx) {
                    $db->beginTransaction();
                }

                // 1. Insert into vpn_referral_earnings
                $stmt_ins = $db->prepare("INSERT INTO vpn_referral_earnings (referrer_id, referred_id, purchase_amount, percentage, amount, description) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt_ins->execute([$referrerId, $customerId, $purchaseAmount, $percentage, $commission, $full_description]);

                // 2. Add to referrer's referral_balance
                $stmt_upd = $db->prepare("UPDATE vpn_customers SET referral_balance = referral_balance + ? WHERE id = ?");
                $stmt_upd->execute([$commission, $referrerId]);

                if (!$in_tx) {
                    $db->commit();
                }
            }
        }
    } catch (Exception $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        // Log error to payment_log
        $log_file = __DIR__ . '/../database/payment_log.txt';
        $line = '[' . date('Y-m-d H:i:s') . '] Referral Error for Customer ' . $customerId . ': ' . $e->getMessage() . "\n";
        file_put_contents($log_file, $line, FILE_APPEND | LOCK_EX);
    }
}

// ── IP AND PORT REUSE HELPERS ───────────────────────────────────────
function getIPsInRange($range) {
    if (empty($range) || strpos($range, '-') === false) {
        $range = '172.16.10.10-172.16.10.254';
    }
    list($start, $end) = explode('-', $range);
    $start_long = ip2long(trim($start));
    $end_long = ip2long(trim($end));
    
    if (!$start_long || !$end_long || $start_long > $end_long) {
        return [];
    }
    
    $ips = [];
    for ($i = $start_long; $i <= $end_long; $i++) {
        $ips[] = long2ip($i);
    }
    return $ips;
}

function findFreeIP($db, $api, $pool_range) {
    $ips = getIPsInRange($pool_range);
    if (empty($ips)) {
        return '172.16.10.10';
    }
    
    $used_db = [];
    if ($db) {
        if (is_object($db) && method_exists($db, 'table')) {
            $used_db = array_column($db->table('vpn_accounts')->select('vpn_ip')->get()->getResultArray(), 'vpn_ip');
        } elseif (is_object($db) && method_exists($db, 'query')) {
            $res = $db->query("SELECT vpn_ip FROM vpn_accounts");
            if (is_object($res) && method_exists($res, 'fetchAll')) {
                $used_db = $res->fetchAll(PDO::FETCH_COLUMN);
            } elseif (is_object($res) && method_exists($res, 'getResultArray')) {
                $used_db = array_column($res->getResultArray(), 'vpn_ip');
            }
        }
    }
    $used_db = array_map('trim', $used_db);
    
    $used_mt = [];
    if ($api && is_object($api) && method_exists($api, 'comm')) {
        $secrets = $api->comm("/ppp/secret/print");
        if (is_array($secrets)) {
            foreach ($secrets as $s) {
                if (!empty($s['remote-address'])) {
                    $used_mt[] = trim($s['remote-address']);
                }
            }
        }
    }
    
    foreach ($ips as $ip) {
        if (!in_array($ip, $used_db) && !in_array($ip, $used_mt)) {
            return $ip;
        }
    }
    
    // Fallback if full: return a new IP by incrementing last DB entry
    $last_ip = end($used_db);
    if (!$last_ip) return $ips[0];
    $ip_parts = explode('.', $last_ip);
    $ip_parts[3]++;
    if ($ip_parts[3] > 254) { $ip_parts[3] = 10; $ip_parts[2]++; }
    return implode('.', $ip_parts);
}

function findFreePorts($db, $api, $count = 1) {
    $used_db = [];
    if ($db) {
        if (is_object($db) && method_exists($db, 'table')) {
            $used_db = array_column($db->table('vpn_port_forwards')->select('public_port')->get()->getResultArray(), 'public_port');
        } elseif (is_object($db) && method_exists($db, 'query')) {
            $res = $db->query("SELECT public_port FROM vpn_port_forwards");
            if (is_object($res) && method_exists($res, 'fetchAll')) {
                $used_db = $res->fetchAll(PDO::FETCH_COLUMN);
            } elseif (is_object($res) && method_exists($res, 'getResultArray')) {
                $used_db = array_column($res->getResultArray(), 'public_port');
            }
        }
    }
    $used_db = array_map('intval', $used_db);
    
    $used_mt = [];
    if ($api && is_object($api) && method_exists($api, 'comm')) {
        $nat_rules = $api->comm("/ip/firewall/nat/print");
        if (is_array($nat_rules)) {
            foreach ($nat_rules as $rule) {
                if (!empty($rule['dst-port'])) {
                    $ports_parts = explode(',', $rule['dst-port']);
                    foreach ($ports_parts as $p) {
                        $used_mt[] = (int)trim($p);
                    }
                }
            }
        }
    }
    
    $free_ports = [];
    $candidate = 10001;
    
    while (count($free_ports) < $count) {
        if (!in_array($candidate, $used_db) && !in_array($candidate, $used_mt)) {
            $free_ports[] = $candidate;
        }
        $candidate++;
        if ($candidate > 65535) {
            break;
        }
    }
    
    return $free_ports;
}

// NTP Helper Functions
global $ntp_offset;
$ntp_offset = null;

if (!function_exists('ntp_time')) {
    function ntp_time() {
        global $ntp_offset, $db;
        if ($ntp_offset === null) {
            try {
                $stmt = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'ntp_offset'");
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $ntp_offset = $row ? (int)$row['setting_value'] : 0;
            } catch (Exception $e) {
                $ntp_offset = 0;
            }
        }
        return time() + $ntp_offset;
    }
}

if (!function_exists('ntp_date')) {
    function ntp_date($format, $timestamp = null) {
        if ($timestamp === null) {
            $timestamp = ntp_time();
        }
        return date($format, $timestamp);
    }
}

if (!function_exists('generateWireGuardKeys')) {
    function generateWireGuardKeys() {
        if (function_exists('sodium_crypto_box_keypair')) {
            $kp = sodium_crypto_box_keypair();
            $priv = base64_encode(sodium_crypto_box_secretkey($kp));
            $pub  = base64_encode(sodium_crypto_box_publickey($kp));
            return ['private_key' => $priv, 'public_key' => $pub];
        }
        $priv_bytes = random_bytes(32);
        $priv_bytes[0] = chr(ord($priv_bytes[0]) & 248);
        $priv_bytes[31] = chr((ord($priv_bytes[31]) & 127) | 64);
        $pub_bytes = random_bytes(32);
        return ['private_key' => base64_encode($priv_bytes), 'public_key' => base64_encode($pub_bytes)];
    }
}
?>
