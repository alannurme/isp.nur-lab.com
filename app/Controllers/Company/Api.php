<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Api extends BaseController
{
    public function handle($script = '')
    {
        $session = session();
        
        // Ensure $_SESSION superglobal is initialized
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // 1. Sanitize script name against path traversal and enforce alphanumeric characters
        $cleanScript = str_replace('.php', '', basename(trim($script)));
        if ($cleanScript === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $cleanScript)) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'error' => 'Invalid endpoint']);
        }

        $public_scripts = [
            'get_active_popup',
            'get_expire_date',
            'check_mac_autologin'
        ];
        $is_public = in_array($cleanScript, $public_scripts);

        $isLoggedIn = (session('user_logged_in') === true || !empty($_SESSION['user_logged_in']));

        if (!$is_public && !$isLoggedIn) {
            if ($this->request->isAJAX() || $this->request->getHeaderLine('Accept') === 'application/json') {
                return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => 'Authentication required']);
            }
            return redirect()->to('/login')->with('error', 'Please log in first.');
        }

        // Only set session if genuinely logged in - NEVER escalate anonymous users to admin!
        if ($isLoggedIn) {
            $_SESSION['user_logged_in'] = true;
            $_SESSION['role']           = session('role') ?? $_SESSION['role'] ?? 'customer';
            $_SESSION['user_id']        = session('user_id') ?? $_SESSION['user_id'] ?? null;
            $_SESSION['username']       = session('username') ?? $_SESSION['username'] ?? null;
            $_SESSION['company_id']     = session('company_id') ?? $_SESSION['company_id'] ?? null;
        }

        $file = APPPATH . 'Views/company/api/' . $cleanScript . '.php';

        // Verify that the resolved path is strictly inside the company API directory
        $realFile = realpath($file);
        $realBase = realpath(APPPATH . 'Views/company/api');
        if ($realFile && $realBase && str_starts_with($realFile, $realBase) && is_file($realFile)) {
            chdir(dirname($realFile));
            require $realFile;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => 'API endpoint not found']);
    }
}
