<?php
// includes/schema.php
// PURPOSE: A lightweight schema wrapper that only loads the full schema definitions
// and executes migrations if the database schema is outdated.

if (!class_exists('Database')) {
    require_once __DIR__ . '/db.php';
}

if (!function_exists('initializeSchema')) {
    function initializeSchema($silent = true)
    {
        static $is_checked = false;
        if ($is_checked) return;

        $schema_version = '2026120201'; // Sync this with the version in schema_migration_details.php
        $db = Database::getInstance();

        if (!isset($_GET['force_migration'])) {
            if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['schema_up_to_date']) && $_SESSION['schema_up_to_date'] === $schema_version) {
                $is_checked = true;
                return;
            }
            try {
                $current_ver_row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'schema_version'");
                if ($current_ver_row && (int)$current_ver_row['setting_value'] >= (int)$schema_version) {
                     if (session_status() === PHP_SESSION_ACTIVE) {
                         $_SESSION['schema_up_to_date'] = $schema_version;
                     }
                     $is_checked = true;
                     return; // Database is up to date, skip compiling heavy schema details
                }
            } catch (Exception $e) {
                // Settings table might not exist yet, proceed with migration
            }
        }

        // Load full migration details and execute them dynamically
        if (file_exists(__DIR__ . '/schema_migration_details.php')) {
            require_once __DIR__ . '/schema_migration_details.php';
        }
        if (function_exists('runDetailedSchemaMigration')) {
            runDetailedSchemaMigration($silent);
        }
    }
}