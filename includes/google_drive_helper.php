<?php
require_once __DIR__ . '/db.php';

class GoogleDriveUploader
{
    private $clientId;
    private $clientSecret;
    private $refreshToken;
    private $folderId;

    public function __construct()
    {
        $db = Database::getInstance();
        $settings = $db->fetchAll("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'google_%' OR setting_key = 'cloud_backup_enabled'");

        $config = [];
        foreach ($settings as $row) {
            $config[$row['setting_key']] = $row['setting_value'];
        }

        if (($config['cloud_backup_enabled'] ?? 'off') !== 'on') {
            throw new Exception("Cloud backup is disabled.");
        }

        $this->clientId = $config['google_client_id'] ?? '';
        $this->clientSecret = $config['google_client_secret'] ?? '';
        $this->refreshToken = $config['google_refresh_token'] ?? '';
        $this->folderId = $config['google_folder_id'] ?? '';

        if (empty($this->clientId) || empty($this->clientSecret) || empty($this->refreshToken)) {
            throw new Exception("Missing Google Drive credentials.");
        }
    }

    private function getAccessToken()
    {
        $url = 'https://oauth2.googleapis.com/token';
        $params = [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'refresh_token' => $this->refreshToken,
            'grant_type' => 'refresh_token'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Enable only if certificates are missing

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true);

        if ($httpCode !== 200 || isset($data['error'])) {
            throw new Exception("Failed to refresh token: " . ($data['error_description'] ?? $response));
        }

        return $data['access_token'];
    }

    public function uploadFile($filePath, $mimeType = 'application/zip')
    {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: $filePath");
        }

        $accessToken = $this->getAccessToken();
        $fileSize = filesize($filePath);
        $fileName = basename($filePath);

        $url = 'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart';

        $metadata = [
            'name' => $fileName,
            'mimeType' => $mimeType
        ];

        if (!empty($this->folderId)) {
            $metadata['parents'] = [$this->folderId];
        }

        $boundary = '-------' . md5(mt_rand() . microtime());
        $delimiter = "\r\n--" . $boundary . "\r\n";
        $endDelimiter = "\r\n--" . $boundary . "--\r\n";

        $body = $delimiter .
            'Content-Type: application/json; charset=UTF-8' . "\r\n\r\n" .
            json_encode($metadata) .
            $delimiter .
            'Content-Type: ' . $mimeType . "\r\n" .
            'Content-Transfer-Encoding: binary' . "\r\n\r\n" .
            file_get_contents($filePath) .
            $endDelimiter;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $accessToken",
            "Content-Type: multipart/related; boundary=$boundary",
            "Content-Length: " . strlen($body)
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true);

        if ($httpCode !== 200) {
            throw new Exception("Drive Upload Failed (HTTP $httpCode): " . $response);
        }

        return $data['id']; // Returns File ID
    }
}
?>