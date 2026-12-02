<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        return $this->handleFile('dashboard.php');
    }

    public function switchBack()
    {
        return $this->handleFile('switch_back.php');
    }

    public function remap($fileSegment)
    {
        $file = str_replace('.php', '', $fileSegment) . '.php';
        return $this->handleFile($file);
    }

    public function _remap($method, ...$params)
    {
        if ($method === 'index') {
            return $this->handleFile('dashboard.php');
        }

        $target = $method;
        if ($method === 'remap' && !empty($params[0])) {
            $target = $params[0];
        }

        if ($target === 'index' || $target === 'dashboard') {
            return $this->handleFile('dashboard.php');
        }

        $cleanTarget = str_replace('.php', '', $target);
        $snakeTarget = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $cleanTarget));
        if ($cleanTarget === 'initiatePayment' || $cleanTarget === 'initiate_payment') {
            $snakeTarget = 'initiate_payment';
        }

        $file = $cleanTarget . '.php';
        $snakeFile = $snakeTarget . '.php';

        if (file_exists(APPPATH . 'Views/customer/' . $file)) {
            return $this->handleFile($file);
        }
        if (file_exists(APPPATH . 'Views/customer/' . $snakeFile)) {
            return $this->handleFile($snakeFile);
        }

        return $this->index();
    }

    private function handleFile($fileName)
    {
        $session = session();
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (session('user_id')) {
            $_SESSION['user_id']        = session('user_id');
            $_SESSION['username']       = session('username');
            $_SESSION['company_id']     = session('company_id');
            $_SESSION['role']           = session('role');
            $_SESSION['user_logged_in'] = session('user_logged_in');
        }

        $cleanName = str_replace('.php', '', basename(trim($fileName)));
        if ($cleanName === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $cleanName)) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'File not found']);
        }

        $file = APPPATH . 'Views/customer/' . $cleanName . '.php';
        $realFile = realpath($file);
        $realDir = realpath(APPPATH . 'Views/customer');

        if ($realFile && $realDir && str_starts_with($realFile, $realDir) && is_file($realFile)) {
            chdir(dirname($realFile));
            require $realFile;
            exit;
        }

        return $this->response->setStatusCode(404)->setJSON(['error' => 'File not found']);
    }
}
