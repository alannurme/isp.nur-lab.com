<?php

namespace App\Controllers\Company\Settings;

use App\Controllers\BaseController;

class Subscription extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request ?? \Config\Services::request();

        $company_id = $session->get('company_id');
        if (!$company_id) {
            return redirect()->to('/login');
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        // Fetch Subscription Info
        $subscription = [];
        try {
            $subscription = $db->query("SELECT s.*, p.name as package_name FROM subscriptions s LEFT JOIN packages p ON s.package_id = p.id WHERE s.company_id = ? AND s.status = 'active' ORDER BY s.id DESC LIMIT 1", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        // Fetch All Packages
        $packages = [];
        try {
            $packages = $db->query("SELECT * FROM packages WHERE status = 'active' ORDER BY price ASC")->getResultArray() ?? [];
        } catch (\Throwable $e) {}

        // Fetch Usage Counts
        $count_pppoe = 0;
        $count_hotspot = 0;
        $count_resellers = 0;
        $count_routers = 0;
        try {
            $counts = $db->query("SELECT 
                SUM(CASE WHEN role = 'customer' AND connection_type = 'pppoe' THEN 1 ELSE 0 END) as pppoe_cnt,
                SUM(CASE WHEN role = 'customer' AND connection_type = 'hotspot' THEN 1 ELSE 0 END) as hotspot_cnt,
                SUM(CASE WHEN role = 'reseller' THEN 1 ELSE 0 END) as reseller_cnt
                FROM users WHERE company_id = ?", [$company_id])->getRowArray();
            $count_pppoe = (int)($counts['pppoe_cnt'] ?? 0);
            $count_hotspot = (int)($counts['hotspot_cnt'] ?? 0);
            $count_resellers = (int)($counts['reseller_cnt'] ?? 0);
            $count_routers = (int)($db->query("SELECT COUNT(*) as total FROM routers WHERE company_id = ?", [$company_id])->getRowArray()['total'] ?? 0);
        } catch (\Throwable $e) {}

        $data = [
            'company'         => $company,
            'subscription'    => $subscription,
            'packages'        => $packages,
            'count_pppoe'     => $count_pppoe,
            'count_hotspot'   => $count_hotspot,
            'count_resellers' => $count_resellers,
            'count_routers'   => $count_routers,
        ];

        return view('company/settings/subscription', $data);
    }

    public function validateCoupon()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request ?? \Config\Services::request();

        $company_id = $session->get('company_id');
        $code = strtoupper(trim($request->getPost('coupon_code') ?? ''));
        $package_id = (int)$request->getPost('package_id');
        $period = $request->getPost('period') ?? 'monthly';

        if (empty($code) || !$package_id) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid parameters.']);
        }

        $coupon = $db->query("SELECT * FROM coupons WHERE UPPER(code) = ? AND status = 'active'", [$code])->getRowArray();
        if (!$coupon) {
            return $this->response->setJSON(['success' => false, 'message' => 'Coupon not found or inactive.']);
        }

        $today = date('Y-m-d');
        if (!empty($coupon['expiry_date']) && $coupon['expiry_date'] < $today) {
            return $this->response->setJSON(['success' => false, 'message' => 'Coupon expired.']);
        }

        if ((int)$coupon['max_uses'] > 0 && (int)$coupon['used_count'] >= (int)$coupon['max_uses']) {
            return $this->response->setJSON(['success' => false, 'message' => 'Coupon maximum limit reached.']);
        }

        // Scope validation
        if (($coupon['target_type'] ?? 'all') !== 'all') {
            $allowed_comp = array_filter(array_map('trim', explode(',', $coupon['target_companies'] ?? '')));
            if (!in_array((string)$company_id, $allowed_comp)) {
                return $this->response->setJSON(['success' => false, 'message' => 'Coupon not applicable for your company.']);
            }
        }

        if (($coupon['package_target_type'] ?? 'all') !== 'all') {
            $allowed_pkg = array_filter(array_map('trim', explode(',', $coupon['target_packages'] ?? '')));
            if (!in_array((string)$package_id, $allowed_pkg)) {
                return $this->response->setJSON(['success' => false, 'message' => 'Coupon not applicable for this package.']);
            }
        }

        $pkg = $db->query("SELECT * FROM packages WHERE id = ?", [$package_id])->getRowArray();
        if (!$pkg) {
            return $this->response->setJSON(['success' => false, 'message' => 'Package not found.']);
        }

        $base_price = ($period === 'yearly' && isset($pkg['yearly_price']) && (float)$pkg['yearly_price'] > 0) ? (float)$pkg['yearly_price'] : (float)$pkg['price'];
        
        $discount = 0.00;
        if (($coupon['type'] ?? 'percentage') === 'percentage') {
            $discount = $base_price * ((float)$coupon['value'] / 100);
        } else {
            $discount = (float)$coupon['value'];
        }
        $discount = min($discount, $base_price);
        $payable = max(0, $base_price - $discount);

        return $this->response->setJSON([
            'success' => true,
            'code' => $coupon['code'],
            'discount' => round($discount, 2),
            'payable' => round($payable, 2),
            'message' => 'Coupon applied successfully!'
        ]);
    }
}
