<?php
// includes/restore_helper.php
class SystemRestore
{
    private $pdo;
    private $rootPath;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->rootPath = realpath(__DIR__ . '/../');
    }

    public function restoreFromZip($zipFilePath)
    {
        if (!file_exists($zipFilePath)) {
            throw new Exception("Backup file not found.");
        }

        $tempDir = $this->rootPath . DIRECTORY_SEPARATOR . 'temp_restore_' . time();
        if (!mkdir($tempDir)) {
            throw new Exception("Could not create temporary directory for restoration.");
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($zipFilePath) === TRUE) {
                // 1. Extract to temp directory
                $zip->extractTo($tempDir);
                $zip->close();

                // 2. Restore Database (if database.sql exists)
                $sqlFile = $tempDir . DIRECTORY_SEPARATOR . 'database.sql';
                if (file_exists($sqlFile)) {
                    $this->importSql($sqlFile);
                }

                // 3. Restore Files (Copy from temp to root, excluding the backups folder)
                $this->recursiveCopy($tempDir, $this->rootPath);

                // Cleanup temp dir
                $this->recursiveDelete($tempDir);
                return true;
            } else {
                throw new Exception("Could not open ZIP file.");
            }
        } catch (Exception $e) {
            $this->recursiveDelete($tempDir);
            throw $e;
        }
    }

    private function importSql($sqlFile)
    {
        $sql = file_get_contents($sqlFile);
        if ($sql === false) {
            throw new Exception("Could not read database.sql from backup.");
        }

        // Disable foreign key checks for clean restore
        $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        
        // Split by semicolon and execute (basic approach)
        // For very large SQL files, this might need a line-by-line execution
        $queries = explode(";\n", $sql);
        foreach ($queries as $query) {
            $query = trim($query);
            if (!empty($query)) {
                $this->pdo->exec($query);
            }
        }
        
        $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    }

    private function recursiveCopy($src, $dst)
    {
        $dir = opendir($src);
        @mkdir($dst);
        while (false !== ($file = readdir($dir))) {
            if (($file != '.') && ($file != '..')) {
                if (is_dir($src . '/' . $file)) {
                    // Skip 'backups' folder to avoid recursive nightmare or deleting current backups
                    if ($file === 'backups' || $file === 'temp_restore') continue;
                    $this->recursiveCopy($src . '/' . $file, $dst . '/' . $file);
                } else {
                    // Skip the database.sql file itself
                    if ($file === 'database.sql') continue;
                    copy($src . '/' . $file, $dst . '/' . $file);
                }
            }
        }
        closedir($dir);
    }

    private function recursiveDelete($dir)
    {
        if (!is_dir($dir)) return;
        $files = array_diff(scandir($dir), array('.', '..'));
        foreach ($files as $file) {
            (is_dir("$dir/$file")) ? $this->recursiveDelete("$dir/$file") : unlink("$dir/$file");
        }
        return rmdir($dir);
    }
}
