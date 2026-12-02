<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        $session = session();
        $db = \Config\Database::connect();

        // Check if request is coming from a Company Custom Domain
        $rawHost = strtolower(trim(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]));
        $cleanHost = preg_replace('/^www\./i', '', $rawHost);

        if (!empty($cleanHost) && $cleanHost !== 'localhost' && $cleanHost !== '127.0.0.1') {
            $customCompany = $db->table('companies')
                ->groupStart()
                    ->where('custom_domain', $rawHost)
                    ->orWhere('custom_domain', $cleanHost)
                    ->orWhere('custom_domain', 'www.' . $cleanHost)
                ->groupEnd()
                ->get()->getRowArray();

            if ($customCompany) {
                return redirect()->to('/login');
            }
        }

        $cache = \Config\Services::cache();
        $cacheKey = 'homepage_data_cache_' . md5($cleanHost);
        $data = $cache->get($cacheKey);

        if (!is_array($data)) {
            // 1. Fetch Global Settings
            $settings_rows = $db->table('settings')->get()->getResultArray();
            $settings = [];
            foreach ($settings_rows as $row) {
                if (isset($row['setting_key'])) {
                    $settings[$row['setting_key']] = $row['setting_value'];
                }
            }

            $site_name = $settings['site_name'] ?? 'NUR-LAB ISP';
            $primary_color = $settings['landing_primary_color'] ?? '#3b82f6';
            $logo_url = !empty($settings['logo_path']) ? $settings['logo_path'] : (!empty($settings['landing_logo_url']) ? $settings['landing_logo_url'] : 'assets/img/logo.png');
            $favicon_path = $settings['favicon_path'] ?? 'assets/img/favicon.png';
            $hero_title = $settings['hero_title'] ?? 'Best MikroTik Billing & ISP Management Software for Bangladesh';
            $hero_subtitle = $settings['hero_subtitle'] ?? 'Complete ISP automation solution with MikroTik integration. Manage PPPoE/Hotspot users, automated billing, real-time bandwidth monitoring, and customer management.';
            $hero_cta_text = $settings['hero_cta_text'] ?? 'View Pricing & Plans';
            $remote_vpn_url = $settings['remote_vpn_url'] ?? 'https://vpn.nur-lab.com/';
            $remote_vpn_status = $settings['remote_vpn_status'] ?? 'on';

            // 2. Fetch Services
            $landing_services = [];
            try {
                $landing_services = $db->table('landing_services')->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray();
            } catch (\Throwable $e) {
                log_message('error', 'Home::index landing_services fetch error: ' . $e->getMessage());
            }

            // 3. Fetch Packages & Features
            $packages = [];
            try {
                $packages = $db->table('packages')->orderBy('price', 'ASC')->get()->getResultArray();
            } catch (\Throwable $e) {
                log_message('error', 'Home::index packages fetch error: ' . $e->getMessage());
            }

            $package_features = [];
            try {
                $builder = $db->table('package_feature_mappings m');
                $builder->select('m.*, f.name as feature_name');
                $builder->join('package_features f', 'm.feature_id = f.id');
                $builder->orderBy('f.id', 'ASC');
                $mappings_raw = $builder->get()->getResultArray();

                foreach ($mappings_raw as $m) {
                    $package_features[$m['package_id']][] = [
                        'name' => $m['feature_name'],
                        'status' => $m['status']
                    ];
                }
            } catch (\Throwable $e) {
                log_message('error', 'Home::index package_features fetch error: ' . $e->getMessage());
            }

            // 4. Fetch FAQs, Testimonials, Slides & Features
            $db_faqs = [];
            try {
                $db_faqs = $db->table('landing_faqs')->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray();
            } catch (\Throwable $e) {
                log_message('error', 'Home::index landing_faqs fetch error: ' . $e->getMessage());
            }

            $landing_testimonials = [];
            try {
                $landing_testimonials = $db->table('landing_testimonials')->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray();
            } catch (\Throwable $e) {
                log_message('error', 'Home::index landing_testimonials fetch error: ' . $e->getMessage());
            }

            $demo_slides = [];
            try {
                $demo_slides = $db->table('landing_demo_slides')->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray();
            } catch (\Throwable $e) {
                log_message('error', 'Home::index landing_demo_slides fetch error: ' . $e->getMessage());
            }

            $hero_slides = [];
            try {
                $hero_slides = $db->table('landing_hero_slides')->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray();
            } catch (\Throwable $e) {
                log_message('error', 'Home::index landing_hero_slides fetch error: ' . $e->getMessage());
            }

            $db_features = [];
            try {
                $db_features = $db->table('landing_features')->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray();
            } catch (\Throwable $e) {
                log_message('error', 'Home::index landing_features fetch error: ' . $e->getMessage());
            }

            // SEO Defaults
            $seo_title = $settings['seo_home_title'] ?? ("Best ISP Software Bangladesh 2026 | MikroTik Billing & Management - " . $site_name);
            $seo_desc = $settings['seo_home_description'] ?? "Bangladesh's #1 MikroTik billing and ISP management software. Automated PPPoE/Hotspot user management, bkash/Nagat payment gateway integration, real-time bandwidth monitoring & reseller billing.";
            $seo_keys = $settings['seo_home_keywords'] ?? "isp billing software, mikrotik billing, isp management, bangladesh isp software";

            $css_ver = file_exists(FCPATH . 'assets/css/landing_premium.css') ? filemtime(FCPATH . 'assets/css/landing_premium.css') : '2.0';
            $fav_ver = file_exists(FCPATH . $favicon_path) ? filemtime(FCPATH . $favicon_path) : '2.0';

            $data = [
                'settings' => $settings,
                'site_name' => $site_name,
                'primary_color' => $primary_color,
                'logo_url' => $logo_url,
                'logo_path' => $logo_url,
                'favicon_path' => $favicon_path,
                'hero_title' => $hero_title,
                'hero_subtitle' => $hero_subtitle,
                'hero_cta_text' => $hero_cta_text,
                'remote_vpn_url' => $remote_vpn_url,
                'remote_vpn_status' => $remote_vpn_status,
                'landing_services' => $landing_services,
                'packages' => $packages,
                'package_features' => $package_features,
                'db_faqs' => $db_faqs,
                'landing_testimonials' => $landing_testimonials,
                'demo_slides' => $demo_slides,
                'hero_slides' => $hero_slides,
                'db_features' => $db_features,
                'seo_title' => $seo_title,
                'seo_desc' => $seo_desc,
                'seo_keys' => $seo_keys,
                'css_ver' => $css_ver,
                'fav_ver' => $fav_ver
            ];

            // Cache data for 1 hour (3600 seconds)
            $cache->save($cacheKey, $data, 3600);
        }

        return view('welcome_message', $data);
    }
}
