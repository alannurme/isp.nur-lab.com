<?php
class DatabaseBackup
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function backup($outputFile)
    {
        $handle = fopen($outputFile, 'w');
        if (!$handle) {
            throw new Exception("Cannot open file for writing: $outputFile");
        }

        // Get tables (SQLite compatible)
        $tables = [];
        $result = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
        while ($row = $result->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }

        // Disable foreign key checks
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($handle, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
        fwrite($handle, "SET time_zone = \"+00:00\";\n\n");

        foreach ($tables as $table) {
            $this->dumpTable($handle, $table);
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
    }

    private function dumpTable($handle, $table)
    {
        // Drop table if exists
        fwrite($handle, "DROP TABLE IF EXISTS `$table`;\n");

        // Create table structure (SQLite compatible)
        $result = $this->pdo->query("SELECT sql FROM sqlite_master WHERE type='table' AND name = '$table'")->fetch(PDO::FETCH_NUM);
        fwrite($handle, $result[0] . ";\n\n");

        // Dump data
        $rows = $this->pdo->query("SELECT * FROM `$table`");
        $rows->setFetchMode(PDO::FETCH_ASSOC);

        while ($row = $rows->fetch()) {
            $columns = array_keys($row);
            $values = array_values($row);

            $escapedValues = array_map(function ($value) {
                if ($value === null) {
                    return 'NULL';
                }
                return $this->pdo->quote($value);
            }, $values);

            $sql = "INSERT INTO `$table` (`" . implode("`, `", $columns) . "`) VALUES (" . implode(", ", $escapedValues) . ");\n";
            fwrite($handle, $sql);
        }
        fwrite($handle, "\n\n");
    }
}
