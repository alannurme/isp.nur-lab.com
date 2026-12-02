<?php

namespace App\Controllers\Reseller;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        $session = session();
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (session('user_id')) {
            $_SESSION['company_id']     = session('company_id');
            $_SESSION['user_logged_in'] = session('user_logged_in');
            $_SESSION['role']           = session('role');
            $_SESSION['user_id']        = session('user_id');
            $_SESSION['username']       = session('username');
        }

        $file = APPPATH . 'Views/reseller/dashboard.php';
        if (!file_exists($file)) {
            $file = APPPATH . 'Views/reseller/dashboard.php';
        }
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['error' => 'File not found']);
    }

    public function revertToCompany()
    {
        $session = session();
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $file = APPPATH . 'Views/reseller/revert_to_company.php';
        if (!file_exists($file)) {
            $file = APPPATH . 'Views/reseller/revert_to_company.php';
        }
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return redirect()->to(base_url('company/resellers'));
    }

    public function _remap($method, ...$params)
    {
        if (method_exists($this, $method)) {
            return call_user_func_array([$this, $method], $params);
        }

        $session = session();
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (session('user_id')) {
            $_SESSION['company_id']     = session('company_id');
            $_SESSION['user_logged_in'] = session('user_logged_in');
            $_SESSION['role']           = session('role');
            $_SESSION['user_id']        = session('user_id');
            $_SESSION['username']       = session('username');
        }

        $cleanMethod = str_replace('.php', '', basename(trim($method)));
        if ($cleanMethod === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $cleanMethod)) {
            return redirect()->to(base_url('reseller/dashboard'));
        }
        $file = APPPATH . 'Views/reseller/' . $cleanMethod . '.php';
        $realFile = realpath($file);
        $realDir = realpath(APPPATH . 'Views/reseller');

        if ($realFile && $realDir && str_starts_with($realFile, $realDir) && is_file($realFile)) {
            chdir(dirname($realFile));
            require $realFile;
            exit;
        }

        return redirect()->to(base_url('reseller/dashboard'));
    }
}
