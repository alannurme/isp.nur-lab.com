<?php
// includes/dropbox_helper.php
require_once __DIR__ . '/db.php';

class DropboxUploader
{
    private $appKey;
    private $appSecret;
    private $refreshToken;
    private $folderPath;

    public function __construct()
    {
        $db = Database::getInstance();
        $settings = $db->fetchAll("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'dropbox_%' OR setting_key = 'cloud_backup_enabled'");

        $config = [];
        foreach ($settings as $row) {
            $config[$row['setting_key']] = $row['setting_value'];
        }

        if (($config['cloud_backup_enabled'] ?? 'off') !== 'on') {
            throw new Exception("Cloud backup is disabled.");
        }

        $this->appKey = $config['dropbox_app_key'] ?? '';
        $this->appSecret = $config['dropbox_app_secret'] ?? '';
        $this->refreshToken = $config['dropbox_refresh_token'] ?? '';
        $this->folderPath = $config['dropbox_folder_path'] ?? '';

        if (empty($this->appKey) || empty($this->appSecret) || empty($this->refreshToken)) {
            throw new Exception("Missing Dropbox credentials.");
        }
    }

    private function getAccessToken()
    {
        $url = 'https://api.dropbox.com/oauth2/token';
        $params = [
            'grant_type' => 'refresh_token',
            'refresh_token' => $this->refreshToken,
            'client_id' => $this->appKey,
            'client_secret' => $this->appSecret
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true);

        if ($httpCode !== 200 || isset($data['error'])) {
            throw new Exception("Failed to refresh Dropbox token: " . ($data['error_description'] ?? $response));
        }

        return $data['access_token'];
    }

    public function uploadFile($filePath)
    {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: $filePath");
        }

        $accessToken = $this->getAccessToken();
        $fileName = basename($filePath);
        $dropboxPath = ($this->folderPath ? '/' . trim($this->folderPath, '/') : '') . '/' . $fileName;

        $url = 'https://content.dropboxapi.com/2/files/upload';
        
        $arg = [
            'path' => $dropboxPath,
            'mode' => 'overwrite',
            'autorename' => true,
            'mute' => false,
            'strict_conflict' => false
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $accessToken",
            "Dropbox-API-Arg: " . json_encode($arg),
            "Content-Type: application/octet-stream"
        ]);
        
        // Use stream for large files
        $fileSize = filesize($filePath);
        $stream = fopen($filePath, 'r');
        curl_setopt($ch, CURLOPT_INFILE, $stream);
        curl_setopt($ch, CURLOPT_INFILESIZE, $fileSize);
        curl_setopt($ch, CURLOPT_UPLOAD, true);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($stream);

        $data = json_decode($response, true);

        if ($httpCode !== 200) {
            throw new Exception("Dropbox Upload Failed (HTTP $httpCode): " . $response);
        }

        return $data['id'] ?? $dropboxPath; // Returns ID or Path
    }
}
