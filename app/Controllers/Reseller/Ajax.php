<?php

namespace App\Controllers\Reseller;

use App\Controllers\BaseController;

class Ajax extends BaseController
{
    public function aload()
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

        $file = APPPATH . 'Views/reseller/aload.php';
        if (file_exists($file)) {
            chdir(dirname($file));
            require $file;
            exit;
        }

        return $this->response->setJSON(['status' => 'error']);
    }

    public function checkCustomer()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $reseller_id = $session->get('user_id');
        $company_id = $session->get('company_id');

        if (!$reseller_id || $session->get('role') !== 'reseller') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $username = trim($request->getPost('username') ?? '');

        if (empty($username)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Empty username']);
        }

        $user = $db->query("SELECT id, username, fullname, connection_type FROM users WHERE username = ? AND company_id = ? AND role = 'customer'", [$username, $company_id])->getRowArray();

        if ($user) {
            return $this->response->setJSON([
                'status'   => 'found',
                'type'     => $user['connection_type'] ?? 'hotspot',
                'fullname' => $user['fullname'] ?? 'Unknown'
            ]);
        } else {
            return $this->response->setJSON(['status' => 'not_found']);
        }
    }
}
