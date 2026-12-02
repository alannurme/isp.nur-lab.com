<?php

namespace App\Controllers;

use App\Models\AdminModel;
use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        $session = session();

        // Redirect if already logged in
        if ($session->get('admin_logged_in')) {
            return redirect()->to('/admin/dashboard');
        }
        if ($session->get('user_logged_in')) {
            $role = $session->get('actual_role') ?? $session->get('role') ?? '';
            return $this->redirectUserByRole($role);
        }

        $db = \Config\Database::connect();
        $settings = null;
        $cache = null;

        try {
            $cache = \Config\Services::cache();
            $settings = $cache->get('auth_login_settings_cache');
        } catch (\Throwable $e) {
            $settings = null;
        }

        if (!$settings) {
            $settings_rows = $db->table('settings')->get()->getResultArray();
            $settings = [];
            foreach ($settings_rows as $row) {
                if (isset($row['setting_key'])) {
                    $settings[$row['setting_key']] = $row['setting_value'];
                }
            }
            if ($cache) {
                try {
                    $cache->save('auth_login_settings_cache', $settings, 3600);
                } catch (\Throwable $e) {}
            }
        }

        // Check Company Custom Domain
        $rawHost = strtolower(trim(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]));
        $cleanHost = preg_replace('/^www\./i', '', $rawHost);

        $customCompany = null;
        if (!empty($cleanHost) && $cleanHost !== 'localhost' && $cleanHost !== '127.0.0.1') {
            $customCompany = $db->table('companies')
                ->groupStart()
                    ->where('custom_domain', $rawHost)
                    ->orWhere('custom_domain', $cleanHost)
                    ->orWhere('custom_domain', 'www.' . $cleanHost)
                ->groupEnd()
                ->get()->getRowArray();
        }

        $site_name      = $customCompany ? $customCompany['company_name'] : ($settings['site_name'] ?? 'NUR LAB ISP');
        $logo_path      = ($customCompany && !empty($customCompany['logo'])) ? $customCompany['logo'] : ($settings['logo_path'] ?? 'assets/img/logo.png');
        $copyright_text = $customCompany ? ('© ' . date('Y') . ' ' . $customCompany['company_name'] . '. All rights reserved.') : ($settings['copyright_text'] ?? '© ' . date('Y') . ' NUR LAB ISP CORE. All rights reserved.');

        $data = [
            'site_name'      => $site_name,
            'logo_path'      => $logo_path,
            'favicon_path'   => $settings['favicon_path'] ?? 'assets/img/favicon.png',
            'copyright_text' => $copyright_text,
            'company'        => $customCompany,
            'error'          => session()->getFlashdata('error')
        ];

        return view('auth/login', $data);
    }

    public function processLogin()
    {
        $session  = session();
        $username = trim($this->request->getPost('username') ?? '');
        $password = trim($this->request->getPost('password') ?? '');

        if (empty($username) || empty($password)) {
            return redirect()->back()->withInput()->with('error', 'Username and password are required.');
        }

        // Anti-Brute-Force Rate Limiting (Max 6 attempts per minute per IP)
        $throttler = service('throttler');
        $ip = $this->request->getIPAddress();
        if ($throttler->check(md5('login_' . $ip), 6, MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Too many login attempts. Please wait 1 minute before trying again.');
        }

        $adminModel = new AdminModel();
        $userModel  = new UserModel();

        // 1. Check Super Admin Login
        $admin = $adminModel->findByUsername($username);
        if ($admin && password_verify($password, $admin['password'])) {
            $sess_data = [
                'admin_logged_in' => true,
                'admin_id'        => $admin['id'],
                'admin_username'  => $admin['username'],
                'admin_role'      => $admin['role'] ?? 'superadmin',
                'role'            => 'superadmin',
                'admin_email'     => $admin['email']
            ];
            $session->set($sess_data);
            foreach ($sess_data as $k => $v) {
                $_SESSION[$k] = $v;
            }

            // Handle Remember Me cookie token
            if ($this->request->getPost('remember')) {
                $this->setRememberCookie(['admin_id' => $admin['id']]);
            }

            return redirect()->to('/admin/dashboard');
        }

        // 2. Check User (Company Admin, Reseller, Customer, Staff)
        $user = $userModel->findByUsername($username);
        if ($user) {
            $user_role = strtolower($user['role'] ?? '');
            if ($user_role !== 'customer' && $user['status'] !== 'active') {
                return redirect()->back()->withInput()->with('error', 'Account is inactive. Please contact administrator.');
            }

            if (password_verify($password, $user['password'])) {
                $is_company_staff = !in_array(strtolower($user['role']), ['reseller', 'customer']);
                $sess_data = [
                    'user_logged_in' => true,
                    'user_id'        => $user['id'],
                    'company_id'     => $user['company_id'],
                    'branch_id'      => $user['branch_id'] ?? null,
                    'role'           => $is_company_staff ? 'company_admin' : $user['role'],
                    'actual_role'    => $user['role'],
                    'username'       => $user['username']
                ];
                $session->set($sess_data);
                foreach ($sess_data as $k => $v) {
                    $_SESSION[$k] = $v;
                }

                // Handle Remember Me cookie token
                if ($this->request->getPost('remember')) {
                    $this->setRememberCookie(['user_id' => $user['id']]);
                }

                return $this->redirectUserByRole($user['role']);
            }
        }

        return redirect()->back()->withInput()->with('error', 'Invalid username or password.');
    }

    private function setRememberCookie(array $params)
    {
        try {
            $db = \Config\Database::connect();
            $selector = bin2hex(random_bytes(12));
            $validator = bin2hex(random_bytes(33));
            $validator_hash = hash('sha256', $validator);
            $expires_at = date('Y-m-d H:i:s', time() + (86400 * 365)); // 1 year

            $db->table('remember_tokens')->insert([
                'selector'       => $selector,
                'validator_hash' => $validator_hash,
                'admin_id'       => $params['admin_id'] ?? null,
                'user_id'        => $params['user_id'] ?? null,
                'expires_at'     => $expires_at,
                'created_at'     => date('Y-m-d H:i:s')
            ]);

            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            setcookie('remember_me', $selector . ':' . $validator, [
                'expires'  => time() + (86400 * 365),
                'path'     => '/',
                'secure'   => $secure,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        } catch (\Throwable $e) {
            // Fail silently
        }
    }

    public function logout()
    {
        if (!empty($_COOKIE['remember_me'])) {
            try {
                $db = \Config\Database::connect();
                $cookie = $_COOKIE['remember_me'];
                if (strpos($cookie, ':') !== false) {
                    list($selector, $validator) = explode(':', $cookie, 2);
                    $db->table('remember_tokens')->where('selector', $selector)->delete();
                }
            } catch (\Throwable $e) {}

            setcookie('remember_me', '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }

        $session = session();
        $session->destroy();

        return redirect()->to('/login')->with('success', 'Successfully logged out.');
    }

    public function register()
    {
        $db = \Config\Database::connect();
        
        $settings_rows = $db->table('settings')->get()->getResultArray();
        $settings = [];
        foreach ($settings_rows as $row) {
            if (isset($row['setting_key'])) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }

        $packages = $db->table('packages')->orderBy('price', 'ASC')->get()->getResultArray();
        $package_id = $this->request->getGet('package_id');

        $data = [
            'site_name'    => $settings['site_name'] ?? 'NUR LAB ISP',
            'packages'     => $packages,
            'package_id'   => $package_id,
            'error'        => session()->getFlashdata('error'),
            'success'      => session()->getFlashdata('success')
        ];

        return view('auth/register', $data);
    }

    public function processRegister()
    {
        $db = \Config\Database::connect();

        $company_name   = trim($this->request->getPost('company_name') ?? '');
        $contact_person = trim($this->request->getPost('contact_person') ?? '');
        $email          = trim($this->request->getPost('email') ?? '');
        $phone          = trim($this->request->getPost('phone') ?? '');
        $address        = trim($this->request->getPost('address') ?? '');
        $username       = trim($this->request->getPost('username') ?? '');
        $password       = trim($this->request->getPost('password') ?? '');
        $pkg_id         = (int)($this->request->getPost('package_id') ?? 0);

        if (empty($company_name) || empty($email) || empty($username) || empty($password) || empty($pkg_id)) {
            return redirect()->back()->withInput()->with('error', 'Please fill in all required fields.');
        }

        // Verify Phone OTP
        $verified_phone = session()->get('register_otp_verified_phone');
        if (empty($phone) || $verified_phone !== $phone) {
            return redirect()->back()->withInput()->with('error', 'Please send and verify OTP for your phone number before registering.');
        }

        // Check duplicate company email
        $chk_email = $db->table('companies')->where('email', $email)->countAllResults();
        if ($chk_email > 0) {
            return redirect()->back()->withInput()->with('error', 'This email is already registered.');
        }

        // Check duplicate username
        $chk_user = $db->table('users')->where('username', $username)->countAllResults();
        if ($chk_user > 0) {
            return redirect()->back()->withInput()->with('error', 'This username is already taken.');
        }

        $db->transStart();

        // 1. Create Company
        $max_row = $db->table('companies')->selectMax('sort_order', 'max_order')->get()->getRowArray();
        $next_order = isset($max_row['max_order']) ? (int)$max_row['max_order'] + 1 : 1;

        $db->table('companies')->insert([
            'company_name'         => $company_name,
            'contact_person'       => $contact_person,
            'email'                => $email,
            'phone'                => $phone,
            'address'              => $address,
            'status'               => 'active',
            'allowed_gateways'     => '',
            'use_global_gateways'  => 1,
            'sort_order'           => $next_order
        ]);
        $company_id = $db->insertID();

        // 2. Create Admin User
        $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
        $db->table('users')->insert([
            'company_id'   => $company_id,
            'role'         => 'company_admin',
            'username'     => $username,
            'password'     => $hashed_pass,
            'password_raw' => $password,
            'fullname'     => $contact_person,
            'status'       => 'active'
        ]);

        // 3. Create Subscription
        $pkg = $db->table('packages')->where('id', $pkg_id)->get()->getRowArray();
        if ($pkg) {
            $include_setup    = $this->request->getPost('include_setup') ? 1 : 0;
            $setup_fee_amount = $include_setup ? ($pkg['setup_fee'] ?? 0) : 0;
            $total_price      = $pkg['price'] + $setup_fee_amount;

            $duration_days = (int)($pkg['duration_days'] ?? 30);
            if ($duration_days <= 0) { $duration_days = 30; }
            $start_date = date('Y-m-d');
            $end_date   = date('Y-m-d', strtotime("+{$duration_days} days"));

            $db->table('subscriptions')->insert([
                'company_id'        => $company_id,
                'package_id'        => $pkg['id'],
                'plan_name'         => $pkg['name'],
                'price'             => $total_price,
                'setup_fee'         => $setup_fee_amount,
                'discount'          => $pkg['discount'] ?? 0,
                'status'            => 'active',
                'start_date'        => $start_date,
                'end_date'          => $end_date,
                'max_pppoe_users'   => $pkg['max_pppoe_users'] ?? 0,
                'max_hotspot_users' => $pkg['max_hotspot_users'] ?? 0,
                'max_resellers'     => $pkg['max_resellers'] ?? 0,
                'max_routers'       => $pkg['max_routers'] ?? 0,
                'max_users'         => $pkg['max_users'] ?? 0,
                'created_at'        => date('Y-m-d H:i:s')
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Registration failed. Please try again.');
        }

        session()->remove('register_otp_verified_phone');
        return redirect()->to('/register')->with('success', 'Registration successful! Your account is active. You can now login.');
    }

    public function sendRegisterOtp()
    {
        $phone = trim($this->request->getPost('phone') ?? '');
        if (empty($phone)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Please enter a valid phone number.']);
        }

        // Generate 6-digit OTP
        $otp = (string)rand(100000, 999999);

        // Store OTP in session with timestamp (valid for 5 mins)
        session()->set('register_otp', [
            'phone'      => $phone,
            'otp'        => $otp,
            'expires_at' => time() + 300
        ]);

        $message = "Your OTP for ISP Registration is: {$otp}. Valid for 5 minutes.";
        $send_result = \App\Helpers\SMSHelper::send(1, $phone, $message, 'otp');

        // Fallback for development if SMS gateway is not configured / fails
        if (!$send_result['success']) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'OTP sent to mobile! (Demo OTP: ' . $otp . ')'
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'OTP has been sent to your phone number.'
        ]);
    }

    public function verifyRegisterOtp()
    {
        $phone = trim($this->request->getPost('phone') ?? '');
        $otp   = trim($this->request->getPost('otp') ?? '');

        $session_otp = session()->get('register_otp');

        if (empty($session_otp) || $session_otp['phone'] !== $phone) {
            return $this->response->setJSON(['success' => false, 'message' => 'Please request a new OTP for this phone number.']);
        }

        if (time() > $session_otp['expires_at']) {
            session()->remove('register_otp');
            return $this->response->setJSON(['success' => false, 'message' => 'OTP has expired. Please request a new one.']);
        }

        if ($session_otp['otp'] !== $otp) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid OTP code. Please try again.']);
        }

        // OTP Verified successfully
        session()->set('register_otp_verified_phone', $phone);
        session()->remove('register_otp');

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Phone number verified successfully!'
        ]);
    }

    public function forgotPassword()
    {
        $db = \Config\Database::connect();
        $settings_rows = $db->table('settings')->get()->getResultArray();
        $settings = [];
        foreach ($settings_rows as $row) {
            if (isset($row['setting_key'])) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }

        $data = [
            'site_name'    => $settings['site_name'] ?? 'NUR LAB ISP',
            'logo_path'    => $settings['logo_path'] ?? 'assets/img/logo.png',
            'favicon_path' => $settings['favicon_path'] ?? 'assets/img/favicon.png',
            'settings'     => $settings,
            'error'        => session()->getFlashdata('error'),
            'success'      => session()->getFlashdata('success')
        ];

        return view('auth/forgot_password', $data);
    }

    public function processForgotPassword()
    {
        $email = trim($this->request->getPost('email') ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('error', 'Please enter a valid email address.');
        }

        $db = \Config\Database::connect();
        $user = $db->table('admins')->select('id, username')->where('email', $email)->get()->getRowArray();
        if (!$user) {
            $user = $db->table('users')->select('id, username')->where('email', $email)->get()->getRowArray();
        }

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $db->table('password_resets')->insert([
                'email'      => $email,
                'token'      => $token,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }

        return redirect()->to('/forgot-password')->with('success', 'If an account exists with this email, a reset link has been created.');
    }

    public function resetPassword()
    {
        $token = $this->request->getGet('token');
        $db = \Config\Database::connect();
        
        $settings_rows = $db->table('settings')->get()->getResultArray();
        $settings = [];
        foreach ($settings_rows as $row) {
            if (isset($row['setting_key'])) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }

        $reset = null;
        $valid_token = false;
        if (!empty($token)) {
            $reset = $db->table('password_resets')->where('token', $token)->get()->getRowArray();
            if ($reset) {
                $valid_token = true;
            }
        }

        $data = [
            'site_name'    => $settings['site_name'] ?? 'NUR LAB ISP',
            'logo_path'    => $settings['logo_path'] ?? 'assets/img/logo.png',
            'favicon_path' => $settings['favicon_path'] ?? 'assets/img/favicon.png',
            'settings'     => $settings,
            'token'        => $token,
            'valid_token'  => $valid_token,
            'error'        => session()->getFlashdata('error') ?? ($valid_token ? null : 'Invalid or missing token.'),
            'success'      => session()->getFlashdata('success')
        ];

        return view('auth/reset_password', $data);
    }

    public function processResetPassword()
    {
        $token = $this->request->getGet('token');
        $password = $this->request->getPost('password');
        $confirm_password = $this->request->getPost('confirm_password');

        if (empty($token)) {
            return redirect()->to('/forgot-password')->with('error', 'Invalid token.');
        }

        if (strlen($password) < 6) {
            return redirect()->back()->with('error', 'Password must be at least 6 characters.');
        }
        if ($password !== $confirm_password) {
            return redirect()->back()->with('error', 'Passwords do not match.');
        }

        $db = \Config\Database::connect();
        $reset = $db->table('password_resets')->where('token', $token)->get()->getRowArray();

        if (!$reset) {
            return redirect()->to('/forgot-password')->with('error', 'Token has expired or is invalid.');
        }

        $email = $reset['email'];
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $isAdmin = $db->table('admins')->where('email', $email)->countAllResults();
        if ($isAdmin > 0) {
            $db->table('admins')->where('email', $email)->update(['password' => $hashed]);
        } else {
            $db->table('users')->where('email', $email)->update(['password' => $hashed]);
        }

        $db->table('password_resets')->where('email', $email)->delete();

        return redirect()->to('/login')->with('success', 'Password reset successfully! You can now login.');
    }

    public function expired()
    {
        $session = session();
        $db = \Config\Database::connect();
        
        $settings_rows = $db->table('settings')->get()->getResultArray();
        $settings = [];
        foreach ($settings_rows as $row) {
            if (isset($row['setting_key'])) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }

        $dashboard_url = 'login';
        if ($session->get('admin_logged_in')) {
            $dashboard_url = 'admin/dashboard';
        } elseif ($session->get('user_logged_in')) {
            $role = $session->get('actual_role') ?? $session->get('role');
            switch (strtolower($role)) {
                case 'reseller':
                    $dashboard_url = 'reseller/dashboard';
                    break;
                case 'customer':
                    $dashboard_url = 'customer/dashboard';
                    break;
                default:
                    $dashboard_url = 'company/dashboard';
                    break;
            }
        }

        $data = [
            'site_name'     => $settings['site_name'] ?? 'NUR LAB ISP',
            'favicon_path'  => $settings['favicon_path'] ?? 'assets/img/favicon.png',
            'dashboard_url' => $dashboard_url
        ];

        return view('auth/expired', $data);
    }

    private function redirectUserByRole(string $role)
    {
        switch (strtolower($role)) {
            case 'reseller':
                return redirect()->to('/reseller/dashboard');
            case 'customer':
                return redirect()->to('/customer/dashboard');
            default:
                return redirect()->to('/company/dashboard');
        }
    }
}


