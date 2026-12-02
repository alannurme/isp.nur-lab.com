<?php
date_default_timezone_set('Asia/Dhaka');

/**
 * MySQL Database Connection Class
 * Migrated from SQLite to MySQL for better performance and scalability
 */
if (!class_exists('Database')) {
class Database
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        // MySQL Configuration
        $host = '127.0.0.1';
        $dbname = 'isp';
        $username = 'root';
        $password = 'Al04@95annur';
        $charset = 'utf8mb4';

        try {
            $dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => true,
            ];

            // Fix for PHP 8.5+ Deprecation: Use namespaced constant if available
            if (PHP_VERSION_ID >= 80500 && defined('Pdo\Mysql::ATTR_INIT_COMMAND')) {
                $options[\Pdo\Mysql::ATTR_INIT_COMMAND] = "SET time_zone = '+06:00'";
            } else {
                // Fallback for older versions or if new constant not yet active
                $options[1002] = "SET time_zone = '+06:00'"; // 1002 is \PDO::MYSQL_ATTR_INIT_COMMAND
            }

            $this->pdo = new PDO($dsn, $username, $password, $options);

            // Dynamically set system-wide timezone from settings table (Cached in session)
            if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['system_timezone'])) {
                date_default_timezone_set($_SESSION['system_timezone']);
            } else {
                try {
                    $stmt = $this->pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'system_timezone'");
                    $tz = $stmt->fetchColumn() ?: 'Asia/Dhaka';
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        $_SESSION['system_timezone'] = $tz;
                    }
                    date_default_timezone_set($tz);
                } catch (Exception $e) {
                    date_default_timezone_set('Asia/Dhaka');
                }
            }
        } catch (PDOException $e) {
            error_log("Database Connection Failed: " . $e->getMessage());
            throw new Exception("MySQL Connection Failed: " . $e->getMessage());
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getTableColumns($table)
    {
        // MySQL uses SHOW COLUMNS
        $stmt = $this->pdo->query("SHOW COLUMNS FROM $table");
        $cols = $stmt->fetchAll();
        return array_column($cols, 'Field');
    }

    public function query($sql, $params = [])
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function prepare($sql)
    {
        return $this->pdo->prepare($sql);
    }

    /**
     * Safely create index, ignoring if it already exists
     */
    public function createIndex($indexName, $table, $columns)
    {
        try {
            // MySQL does NOT support CREATE INDEX IF NOT EXISTS
            $this->pdo->exec("CREATE INDEX $indexName ON $table ($columns)");
        } catch (PDOException $e) {
            // Error code 1061 is "Duplicate key name" in MySQL
            if ($e->errorInfo[1] != 1061) {
                throw $e;
            }
        }
    }

    public function fetchAll($sql, $params = [])
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function fetchOne($sql, $params = [])
    {
        return $this->query($sql, $params)->fetch();
    }

    public function lastInsertId()
    {
        return $this->pdo->lastInsertId();
    }

    public function exec($sql, $params = [])
    {
        return $this->query($sql, $params)->rowCount();
    }

    public function beginTransaction()
    {
        return $this->pdo->beginTransaction();
    }

    public function inTransaction()
    {
        return $this->pdo->inTransaction();
    }

    public function commit()
    {
        if ($this->pdo->inTransaction()) {
            return $this->pdo->commit();
        }
        return false;
    }

    public function rollBack()
    {
        try {
            if ($this->pdo->inTransaction()) {
                return $this->pdo->rollBack();
            }
        } catch (PDOException $e) {
            error_log("Database Rollback Warning: " . $e->getMessage());
        }
        return false;
    }

    public function getPdo()
    {
        return $this->pdo;
    }

    public function setTimezone($timezone)
    {
        if (!$this->pdo) return;
        try {
            $dt = new DateTime("now", new DateTimeZone($timezone));
            $offset = $dt->format("P");
            $this->pdo->exec("SET time_zone = '$offset'");
        } catch (Exception $e) {
            error_log("Failed to set MySQL timezone: " . $e->getMessage());
        }
    }
}
}

// NTP Helper Functions
global $ntp_offset;
$ntp_offset = null;

if (!function_exists('ntp_time')) {
    function ntp_time() {
        global $ntp_offset;
        if ($ntp_offset === null) {
            try {
                $db = Database::getInstance();
                $row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'ntp_offset'");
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

if (!function_exists('formatSocketHost')) {
    function formatSocketHost($ip) {
        $clean = trim((string)$ip, " \t\n\r\0\x0B[]");
        if (strpos($clean, ':') !== false && filter_var($clean, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return '[' . $clean . ']';
        }
        return $clean;
    }
}

if (!function_exists('parseRouterHostPort')) {
    function parseRouterHostPort($ip, $defaultPort = 8728) {
        $ip = trim((string)$ip);
        $port = (int)($defaultPort ?: 8728);
        // Bracketed IPv6 with optional port: [2001:db8::1]:8728
        if (preg_match('/^\[([^\]]+)\](?::(\d+))?$/', $ip, $m)) {
            return [$m[1], !empty($m[2]) ? (int)$m[2] : $port];
        }
        // Raw IPv6 (contains >=2 colons, valid IPv6)
        if (substr_count($ip, ':') >= 2 && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return [$ip, $port];
        }
        // IPv4 or hostname with :port
        if (strpos($ip, ':') !== false) {
            [$h, $p] = explode(':', $ip, 2);
            return [trim($h), is_numeric($p) ? (int)$p : $port];
        }
        return [$ip, $port];
    }
}
?>
