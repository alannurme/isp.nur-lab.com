<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $session = session();
        $request = $this->request;

        $is_super_admin_viewing = $session->get('admin_logged_in') && $request->getGet('super_admin_view_company_id') !== null;

        if (!$is_super_admin_viewing) {
            $company_id = $session->get('company_id');
            if (!$company_id || $session->get('role') !== 'company_admin') {
                if ($session->get('user_logged_in') && $session->get('company_id')) {
                    $company_id = $session->get('company_id');
                } else {
                    return redirect()->to('/login');
                }
            }
        } else {
            $company_id = (int)$request->getGet('super_admin_view_company_id');
        }

        if (!$is_super_admin_viewing && $company_id) {
            require_once ROOTPATH . 'includes/subscription_helper.php';
            $sub_validation = \SubscriptionHelper::validateLimits($company_id);
            if ($sub_validation !== true) {
                $msg = is_array($sub_validation) ? implode(", ", $sub_validation) : $sub_validation;
                $session->setFlashdata('error', "Subscription issue: " . $msg);
                $redirect_sub = function_exists('base_url') ? base_url('company/settings/subscription') : '/company/settings/subscription';
                return redirect()->to($redirect_sub);
            }
        }

        $company = [];
        try {
            $company = $db->query("SELECT * FROM companies WHERE id = ?", [$company_id])->getRowArray() ?? [];
        } catch (\Throwable $e) {}

        $router_id = $is_super_admin_viewing ? (int)($request->getGet('router_id') ?? 0) : $session->get('router_id');
        $selected_branch_id = $session->get('selected_branch_id');

        if ($selected_branch_id) {
            try {
                $branch_router = $db->query("SELECT id, name FROM routers WHERE company_id = ? AND branch_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$company_id, $selected_branch_id])->getRowArray();
                if ($branch_router) {
                    $router_id = $branch_router['id'];
                }
            } catch (\Throwable $e) {}
        }

        if (!$router_id) {
            try {
                $first_router = $db->query("SELECT id, name FROM routers WHERE company_id = ? AND status = 'enabled' ORDER BY id ASC LIMIT 1", [$company_id])->getRowArray();
                if ($first_router) {
                    $router_id = $first_router['id'];
                    if (!$is_super_admin_viewing) {
                        $session->set([
                            'router_id'   => $router_id,
                            'router_name' => $first_router['name']
                        ]);
                        $user_id = $session->get('user_id');
                        if ($user_id) {
                            $db->query("UPDATE users SET last_router_id = ? WHERE id = ?", [$router_id, $user_id]);
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        // System Settings
        $cache = null;
        $settings = null;
        try {
            $cache = \Config\Services::cache();
            $settings = $cache->get('company_dashboard_settings_' . $company_id);
        } catch (\Throwable $e) {
            $settings = null;
        }

        if (!$settings) {
            $settings = [];
            try {
                $settings_rows = $db->table('settings')->get()->getResultArray();
                foreach ($settings_rows as $row) {
                    if (isset($row['setting_key'])) {
                        $settings[$row['setting_key']] = $row['setting_value'];
                    }
                }
            } catch (\Throwable $e) {}
            if ($cache) {
                try {
                    $cache->save('company_dashboard_settings_' . $company_id, $settings, 3600);
                } catch (\Throwable $e) {}
            }
        }

        $site_name = $settings['site_name'] ?? 'NUR LAB ISP';

        // Router Stats & Defaults
        $cpu_load = "0%";
        $free_memory = "0 MiB";
        $free_hdd = "0 MiB";
        $uptime = "---";
        $board_name = "---";
        $model = "---";
        $version = "---";
        $datetime = date('Y-m-d H:i:s');
        $active_hotspot = 0;
        $active_pppoe = 0;
        $total_hotspot = 0;
        $total_pppoe = 0;
        $router_connected = false;
        $router_data = null;

        if ($router_id) {
            try {
                $router_data = $db->query("SELECT * FROM routers WHERE id = ? AND company_id = ?", [$router_id, $company_id])->getRowArray();
                if ($router_data) {
                    $cached = $db->query("SELECT * FROM router_cache WHERE router_id = ? AND cache_key = 'system_status'", [$router_id])->getRowArray();

                    if ($cached) {
                        $c_data = json_decode($cached['cache_value'], true);
                        $cpu_load = ($c_data['cpu_load'] ?? '0') . "%";
                        $free_memory = ($c_data['free_memory'] ?? '0') . " MiB";
                        $free_hdd = ($c_data['free_hdd'] ?? '0') . " MiB";
                        $uptime = $c_data['uptime'] ?? '---';
                        $board_name = $c_data['board_name'] ?? '---';
                        $model = $c_data['model'] ?? '---';
                        $version = $c_data['version'] ?? '---';
                        $datetime = $c_data['datetime'] ?? $datetime;

                        $live_pp = $db->query("SELECT COUNT(*) as cnt FROM sync_pppoe_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id])->getRowArray();
                        $live_hs = $db->query("SELECT COUNT(*) as cnt FROM sync_hotspot_active WHERE company_id = ? AND router_id = ?", [$company_id, $router_id])->getRowArray();

                        $active_hotspot = (!empty($live_hs['cnt']) && (int)$live_hs['cnt'] > 0) ? (int)$live_hs['cnt'] : ($c_data['active_hotspot'] ?? 0);
                        $active_pppoe   = (!empty($live_pp['cnt']) && (int)$live_pp['cnt'] > 0) ? (int)$live_pp['cnt'] : ($c_data['active_pppoe'] ?? 0);
                        $total_hotspot  = $c_data['total_hotspot'] ?? 0;
                        $total_pppoe    = $c_data['total_pppoe'] ?? 0;
                        $router_connected = (($router_data['health_status'] ?? '') === 'online') || !empty($cached['updated_at']);
                    }
                }
            } catch (\Throwable $e) {}
        }

        // Branch filter for Dashboard (Strict filtering when branch selected)
        $selected_branch_id = $session->get('selected_branch_id');
        $branch_sql = $selected_branch_id ? " AND branch_id = " . (int)$selected_branch_id : "";
        $u_branch_sql = $selected_branch_id ? " AND u.branch_id = " . (int)$selected_branch_id : "";

        // Financial Calculations (Cached for 5s per branch for real-time updates)
        $financesCacheKey = 'company_finances_' . $company_id . '_' . ($selected_branch_id ?: 'all');
        $finances = ($request->getGet('refresh') === '1') ? null : $cache->get($financesCacheKey);

        if (!$finances) {
            $today_ymd       = date('Y-m-d');
            $month_start_ymd = date('Y-m-01');
            $year_start_ymd  = date('Y-01-01');

            $today_start = $today_ymd . ' 00:00:00';
            $month_start = $month_start_ymd . ' 00:00:00';
            $year_start  = $year_start_ymd . ' 00:00:00';

            $reseller_today = 0; $reseller_month = 0; $reseller_year = 0;
            try {
                $res_agg = $db->query("
                    SELECT 
                        SUM(CASE WHEN rp.payment_date >= ? THEN rp.amount ELSE 0 END) as today_sum,
                        SUM(CASE WHEN rp.payment_date >= ? THEN rp.amount ELSE 0 END) as month_sum,
                        SUM(CASE WHEN rp.payment_date >= ? THEN rp.amount ELSE 0 END) as year_sum
                    FROM reseller_payments rp
                    LEFT JOIN users u ON rp.reseller_name = u.username AND rp.company_id = u.company_id
                    WHERE rp.company_id = ? AND rp.payment_date >= ? {$u_branch_sql}",
                    [$today_start, $month_start, $year_start, $company_id, $year_start]
                )->getRowArray();
                $reseller_today = (float)($res_agg['today_sum'] ?? 0);
                $reseller_month = (float)($res_agg['month_sum'] ?? 0);
                $reseller_year  = (float)($res_agg['year_sum'] ?? 0);
            } catch (\Throwable $e) {}

            $admin_direct_today = 0; $admin_direct_month = 0; $admin_direct_year = 0;
            $gateway_today = 0; $gateway_month = 0; $gateway_year = 0;
            $unpaid_today = 0; $unpaid_month = 0; $unpaid_year = 0;

            try {
                $sales_agg = $db->query("
                    SELECT 
                        SUM(CASE WHEN s.reseller LIKE 'Company Admin%' AND s.reversed = 0 AND s.payment_status = 'paid' AND s.date >= ? THEN s.price ELSE 0 END) as admin_today,
                        SUM(CASE WHEN s.reseller LIKE 'Company Admin%' AND s.reversed = 0 AND s.payment_status = 'paid' AND s.date >= ? THEN s.price ELSE 0 END) as admin_month,
                        SUM(CASE WHEN s.reseller LIKE 'Company Admin%' AND s.reversed = 0 AND s.payment_status = 'paid' AND s.date >= ? THEN s.price ELSE 0 END) as admin_year,
                        SUM(CASE WHEN s.reseller = 'SELF' AND s.reversed = 0 AND s.payment_status = 'paid' AND s.date >= ? THEN s.price ELSE 0 END) as gateway_today,
                        SUM(CASE WHEN s.reseller = 'SELF' AND s.reversed = 0 AND s.payment_status = 'paid' AND s.date >= ? THEN s.price ELSE 0 END) as gateway_month,
                        SUM(CASE WHEN s.reseller = 'SELF' AND s.reversed = 0 AND s.payment_status = 'paid' AND s.date >= ? THEN s.price ELSE 0 END) as gateway_year,
                        SUM(CASE WHEN s.payment_status = 'unpaid' AND s.reversed = 0 AND s.date >= ? THEN s.price ELSE 0 END) as unpaid_today,
                        SUM(CASE WHEN s.payment_status = 'unpaid' AND s.reversed = 0 AND s.date >= ? THEN s.price ELSE 0 END) as unpaid_month,
                        SUM(CASE WHEN s.payment_status = 'unpaid' AND s.reversed = 0 AND s.date >= ? THEN s.price ELSE 0 END) as unpaid_year
                    FROM sales s
                    LEFT JOIN users u ON s.customer = u.username AND s.company_id = u.company_id
                    WHERE s.company_id = ? AND s.date >= ? {$u_branch_sql}",
                    [$today_start, $month_start, $year_start, $today_start, $month_start, $year_start, $today_start, $month_start, $year_start, $company_id, $year_start]
                )->getRowArray();

                $admin_direct_today = (float)($sales_agg['admin_today'] ?? 0);
                $admin_direct_month = (float)($sales_agg['admin_month'] ?? 0);
                $admin_direct_year  = (float)($sales_agg['admin_year'] ?? 0);

                $gateway_today = (float)($sales_agg['gateway_today'] ?? 0);
                $gateway_month = (float)($sales_agg['gateway_month'] ?? 0);
                $gateway_year  = (float)($sales_agg['gateway_year'] ?? 0);

                $unpaid_today = (float)($sales_agg['unpaid_today'] ?? 0);
                $unpaid_month = (float)($sales_agg['unpaid_month'] ?? 0);
                $unpaid_year  = (float)($sales_agg['unpaid_year'] ?? 0);
            } catch (\Throwable $e) {}

            $custom_today = 0; $custom_month = 0; $custom_year = 0;
            try {
                $cust_branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";
                $cust_agg = $db->query("
                    SELECT 
                        SUM(CASE WHEN income_date = ? THEN amount ELSE 0 END) as today_sum,
                        SUM(CASE WHEN income_date >= ? THEN amount ELSE 0 END) as month_sum,
                        SUM(CASE WHEN income_date >= ? THEN amount ELSE 0 END) as year_sum
                    FROM custom_earnings 
                    WHERE company_id = ? AND income_date >= ? {$cust_branch_sql}",
                    [$today_ymd, $month_start_ymd, $year_start_ymd, $company_id, $year_start_ymd]
                )->getRowArray();

                $custom_today = (float)($cust_agg['today_sum'] ?? 0);
                $custom_month = (float)($cust_agg['month_sum'] ?? 0);
                $custom_year  = (float)($cust_agg['year_sum'] ?? 0);
            } catch (\Throwable $e) {}

            $expense_today = 0; $expense_month = 0; $expense_year = 0;
            try {
                $exp_branch_sql = $selected_branch_id ? " AND (branch_id = " . (int)$selected_branch_id . " OR branch_id IS NULL)" : "";
                $exp_agg = $db->query("
                    SELECT 
                        SUM(CASE WHEN expense_date = ? THEN amount ELSE 0 END) as today_sum,
                        SUM(CASE WHEN expense_date >= ? THEN amount ELSE 0 END) as month_sum,
                        SUM(CASE WHEN expense_date >= ? THEN amount ELSE 0 END) as year_sum
                    FROM expenses 
                    WHERE company_id = ? AND expense_date >= ? {$exp_branch_sql}",
                    [$today_ymd, $month_start_ymd, $year_start_ymd, $company_id, $year_start_ymd]
                )->getRowArray();

                $expense_today = (float)($exp_agg['today_sum'] ?? 0);
                $expense_month = (float)($exp_agg['month_sum'] ?? 0);
                $expense_year  = (float)($exp_agg['year_sum'] ?? 0);
            } catch (\Throwable $e) {}

            $reseller_due_today = 0; $reseller_due_month = 0;
            try {
                $res_due_agg = $db->query("
                    SELECT 
                        SUM(CASE WHEN ph.date >= ? THEN (ph.total_price - ph.paid_amount) ELSE 0 END) as today_sum,
                        SUM(CASE WHEN ph.date >= ? THEN (ph.total_price - ph.paid_amount) ELSE 0 END) as month_sum
                    FROM purchase_history ph
                    LEFT JOIN users u ON ph.reseller_name = u.username AND ph.company_id = u.company_id
                    WHERE ph.company_id = ? AND ph.date >= ? {$u_branch_sql}",
                    [$today_start, $month_start, $company_id, $month_start]
                )->getRowArray();
                $reseller_due_today = (float)($res_due_agg['today_sum'] ?? 0);
                $reseller_due_month = (float)($res_due_agg['month_sum'] ?? 0);
            } catch (\Throwable $e) {}

            $finances = compact(
                'reseller_today', 'reseller_month', 'reseller_year',
                'admin_direct_today', 'admin_direct_month', 'admin_direct_year',
                'gateway_today', 'gateway_month', 'gateway_year',
                'unpaid_today', 'unpaid_month', 'unpaid_year',
                'custom_today', 'custom_month', 'custom_year',
                'expense_today', 'expense_month', 'expense_year',
                'reseller_due_today', 'reseller_due_month'
            );
            $cache->save($financesCacheKey, $finances, 5);
        } else {
            extract($finances);
        }

        $direct_today = $admin_direct_today + $gateway_today;
        $direct_month = $admin_direct_month + $gateway_month;
        $direct_year  = $admin_direct_year  + $gateway_year;

        $total_today = $reseller_today + $direct_today + $custom_today;
        $total_month = $reseller_month + $direct_month + $custom_month;
        $total_year  = $reseller_year  + $direct_year  + $custom_year;

        $profit_today = $total_today - $expense_today;
        $profit_month = $total_month - $expense_month;
        $profit_year  = $total_year - $expense_year;

        // Subscription stats
        $active_sub = null;
        try {
            $active_sub = $db->query("SELECT * FROM subscriptions WHERE company_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1", [$company_id])->getRowArray();
        } catch (\Throwable $e) {}

        $count_pppoe = 0; $count_hotspot = 0; $count_resellers = 0; $count_total = 0;
        try {
            $counts = $db->query("
                SELECT 
                    SUM(CASE WHEN role = 'customer' AND connection_type = 'pppoe' THEN 1 ELSE 0 END) as pppoe_count,
                    SUM(CASE WHEN role = 'customer' AND connection_type = 'hotspot' THEN 1 ELSE 0 END) as hotspot_count,
                    SUM(CASE WHEN role = 'reseller' THEN 1 ELSE 0 END) as reseller_count,
                    SUM(CASE WHEN role = 'customer' THEN 1 ELSE 0 END) as total_customers
                FROM users 
                WHERE company_id = ? {$branch_sql}", [$company_id]
            )->getRowArray();

            $count_pppoe = $counts['pppoe_count'] ?? 0;
            $count_hotspot = $counts['hotspot_count'] ?? 0;
            $count_resellers = $counts['reseller_count'] ?? 0;
            $count_total = $counts['total_customers'] ?? 0;
        } catch (\Throwable $e) {}

        if ($total_hotspot <= 0) $total_hotspot = $count_hotspot;
        if ($total_pppoe <= 0) $total_pppoe = $count_pppoe;

        // Expiring Soon
        $expiring_soon = [];
        try {
            $expiring_soon = $db->query("
                SELECT username, fullname, connection_type, expiry_date 
                FROM users 
                WHERE company_id = ? 
                AND role = 'customer' 
                AND status = 'active' 
                AND expiry_date IS NOT NULL 
                AND expiry_date >= CURDATE() 
                AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 5 DAY) 
                {$branch_sql}
                ORDER BY expiry_date ASC 
                LIMIT 5", [$company_id]
            )->getResultArray();
        } catch (\Throwable $e) {}

        // Recent Recharges
        $recent_recharges = [];
        try {
            $recent_recharges = $db->query("
                SELECT s.customer, s.profile, s.price, s.date, u.fullname, u.connection_type 
                FROM sales s 
                LEFT JOIN users u ON s.customer = u.username AND s.company_id = u.company_id 
                WHERE s.company_id = ? AND s.reversed = 0 {$u_branch_sql}
                ORDER BY s.date DESC 
                LIMIT 5", [$company_id]
            )->getResultArray();
        } catch (\Throwable $e) {}

        // Staff Info & Attendance
        $actual_role = $session->get('actual_role') ?? '';
        $is_custom_role = in_array($actual_role, ['staff', 'manager']);
        $self_attendance = null;
        $staff_info = null;
        if ($is_custom_role) {
            try {
                $user_id = $session->get('user_id');
                $staff_info = $db->query("SELECT id, name FROM staff WHERE user_id = ? AND company_id = ?", [$user_id, $company_id])->getRowArray();
                if ($staff_info) {
                    $self_attendance = $db->query("SELECT * FROM staff_attendance WHERE staff_id = ? AND date = CURDATE()", [$staff_info['id']])->getRowArray();
                }
            } catch (\Throwable $e) {}
        }

        // Theme colors
        $is_light_mode = false;
        if ($company) {
            $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
            $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
        }
        $chart_grid_color = $is_light_mode ? 'rgba(15, 23, 42, 0.08)' : 'rgba(255, 255, 255, 0.05)';
        $chart_label_color = $is_light_mode ? '#64748b' : '#94a3b8';

        // Popups
        $popups = [];
        try {
            $popups = $db->query("SELECT * FROM system_popups WHERE target_company = 1 AND status = 'active' ORDER BY id DESC")->getResultArray();
        } catch (\Throwable $e) {}

        $data = [
            'company_id'             => $company_id,
            'company'                => $company,
            'site_name'              => $site_name,
            'settings'               => $settings,
            'router_id'              => $router_id,
            'router_data'            => $router_data,
            'router_connected'       => $router_connected,
            'cpu_load'               => $cpu_load,
            'free_memory'            => $free_memory,
            'free_hdd'               => $free_hdd,
            'uptime'                 => $uptime,
            'board_name'             => $board_name,
            'model'                  => $model,
            'version'                => $version,
            'datetime'               => $datetime,
            'active_hotspot'         => $active_hotspot,
            'active_pppoe'           => $active_pppoe,
            'total_hotspot'          => $total_hotspot,
            'total_pppoe'            => $total_pppoe,
            'total_today'            => $total_today,
            'total_month'            => $total_month,
            'total_year'             => $total_year,
            'reseller_today'         => $reseller_today,
            'reseller_month'         => $reseller_month,
            'reseller_year'          => $reseller_year,
            'admin_direct_today'     => $admin_direct_today,
            'admin_direct_month'     => $admin_direct_month,
            'admin_direct_year'      => $admin_direct_year,
            'gateway_today'          => $gateway_today,
            'gateway_month'          => $gateway_month,
            'gateway_year'           => $gateway_year,
            'unpaid_today'           => $unpaid_today,
            'unpaid_month'           => $unpaid_month,
            'unpaid_year'            => $unpaid_year,
            'custom_today'           => $custom_today,
            'custom_month'           => $custom_month,
            'custom_year'            => $custom_year,
            'expense_today'          => $expense_today,
            'expense_month'          => $expense_month,
            'expense_year'           => $expense_year,
            'profit_today'           => $profit_today,
            'profit_month'           => $profit_month,
            'profit_year'            => $profit_year,
            'reseller_due_today'     => $reseller_due_today,
            'reseller_due_month'     => $reseller_due_month,
            'active_sub'             => $active_sub,
            'count_pppoe'            => $count_pppoe,
            'count_hotspot'          => $count_hotspot,
            'count_resellers'        => $count_resellers,
            'count_total'            => $count_total,
            'expiring_soon'          => $expiring_soon,
            'recent_recharges'       => $recent_recharges,
            'popups'                 => $popups,
            'is_super_admin_viewing' => $is_super_admin_viewing,
            'is_custom_role'         => $is_custom_role,
            'staff_info'             => $staff_info,
            'self_attendance'        => $self_attendance,
            'is_light_mode'          => $is_light_mode,
            'chart_grid_color'       => $chart_grid_color,
            'chart_label_color'      => $chart_label_color,
        ];

        return view('company/dashboard', $data);
    }
}
